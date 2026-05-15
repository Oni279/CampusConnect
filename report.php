<?php
include "db.php";
requireLogin();

// ── Fetch report data ──
$total_users    = $conn->query("SELECT COUNT(*) AS c FROM users WHERE verified=1")->fetch_assoc()["c"];
$total_posts    = $conn->query("SELECT COUNT(*) AS c FROM posts")->fetch_assoc()["c"];
$total_comments = $conn->query("SELECT COUNT(*) AS c FROM comments")->fetch_assoc()["c"];
$total_reactions = $conn->query("SELECT COUNT(*) AS c FROM reactions")->fetch_assoc()["c"];

// Posts per type
$type_stats = $conn->query(
    "SELECT post_type, COUNT(*) AS total FROM posts GROUP BY post_type ORDER BY total DESC"
)->fetch_all(MYSQLI_ASSOC);

// Top 10 most active users
$top_users = $conn->query(
    "SELECT u.username,
            COUNT(DISTINCT p.post_id)    AS posts,
            COUNT(DISTINCT c.comment_id) AS comments
     FROM users u
     LEFT JOIN posts    p ON p.user_id = u.user_id
     LEFT JOIN comments c ON c.user_id = u.user_id
     WHERE u.verified = 1
     GROUP BY u.user_id
     ORDER BY posts DESC, comments DESC
     LIMIT 10"
)->fetch_all(MYSQLI_ASSOC);

// Recent 10 posts
$recent_posts = $conn->query(
    "SELECT p.post_id, p.content, p.post_type, p.created_at, u.username,
            (SELECT COUNT(*) FROM reactions r WHERE r.post_id=p.post_id AND r.reaction_type='like') AS likes,
            (SELECT COUNT(*) FROM comments  c WHERE c.post_id=p.post_id) AS comments
     FROM posts p JOIN users u ON p.user_id=u.user_id
     ORDER BY p.created_at DESC LIMIT 10"
)->fetch_all(MYSQLI_ASSOC);

// Monthly post trend (last 6 months)
$monthly = $conn->query(
    "SELECT DATE_FORMAT(created_at,'%b %Y') AS month, COUNT(*) AS total
     FROM posts
     WHERE created_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
     GROUP BY DATE_FORMAT(created_at,'%Y-%m')
     ORDER BY created_at ASC"
)->fetch_all(MYSQLI_ASSOC);

$generated = date("F j, Y  g:i A");
$reporter  = htmlspecialchars($_SESSION["username"]);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>CampusConnect — Analytics Report</title>
    <link href="https://fonts.googleapis.com/css2?family=Syne:wght@700;800&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
    <style>
        /* ── Screen styles ── */
        :root {
            --primary: #1e3a5f;
            --accent: #3b8ef3;
            --accent2: #7c3aed;
            --light: #f0f4ff;
            --border: #d1d9e6;
            --muted: #6b7a99;
            --success: #16a34a;
            --warning: #d97706;
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: 'DM Sans', sans-serif;
            background: #e8edf5;
            color: #1a2340;
            font-size: 14px;
        }

        /* Toolbar (hidden when printing) */
        .toolbar {
            background: var(--primary);
            padding: 14px 32px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            position: sticky;
            top: 0;
            z-index: 100;
        }

        .toolbar-title {
            color: #fff;
            font-family: 'Syne', sans-serif;
            font-size: 18px;
        }

        .btn-print {
            background: var(--accent);
            color: #fff;
            border: none;
            padding: 10px 24px;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            font-family: 'DM Sans', sans-serif;
        }

        .btn-print:hover {
            background: #2563eb;
        }

        /* Report page */
        .page {
            width: 210mm;
            min-height: 297mm;
            margin: 30px auto;
            background: #fff;
            box-shadow: 0 4px 40px rgba(0, 0, 0, 0.15);
            padding: 0;
        }

        /* Cover header */
        .report-header {
            background: linear-gradient(135deg, var(--primary) 0%, #2d5986 60%, var(--accent2) 100%);
            color: #fff;
            padding: 40px 48px 36px;
        }

        .report-logo {
            font-family: 'Syne', sans-serif;
            font-size: 13px;
            letter-spacing: .2em;
            text-transform: uppercase;
            opacity: .7;
            margin-bottom: 12px;
        }

        .report-title {
            font-family: 'Syne', sans-serif;
            font-size: 32px;
            font-weight: 800;
            line-height: 1.2;
            margin-bottom: 8px;
        }

        .report-subtitle {
            font-size: 15px;
            opacity: .8;
            margin-bottom: 24px;
        }

        .report-meta {
            display: flex;
            gap: 32px;
            font-size: 13px;
            opacity: .75;
        }

        .report-meta span strong {
            display: block;
            font-size: 12px;
            opacity: .7;
            font-weight: 400;
            margin-bottom: 2px;
        }

        /* Body */
        .report-body {
            padding: 36px 48px;
        }

        /* Section */
        .section {
            margin-bottom: 36px;
        }

        .section-title {
            font-family: 'Syne', sans-serif;
            font-size: 16px;
            font-weight: 700;
            color: var(--primary);
            border-bottom: 2px solid var(--accent);
            padding-bottom: 8px;
            margin-bottom: 18px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        /* KPI Cards */
        .kpi-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 14px;
        }

        .kpi-card {
            background: var(--light);
            border-radius: 10px;
            padding: 18px 16px;
            text-align: center;
            border: 1px solid var(--border);
            position: relative;
            overflow: hidden;
        }

        .kpi-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 3px;
            background: linear-gradient(90deg, var(--accent), var(--accent2));
        }

        .kpi-number {
            font-family: 'Syne', sans-serif;
            font-size: 32px;
            font-weight: 800;
            color: var(--primary);
        }

        .kpi-label {
            font-size: 12px;
            color: var(--muted);
            margin-top: 4px;
            font-weight: 500;
            text-transform: uppercase;
            letter-spacing: .05em;
        }

        /* Tables */
        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 13px;
        }

        thead tr {
            background: var(--primary);
            color: #fff;
        }

        thead th {
            padding: 10px 14px;
            text-align: left;
            font-weight: 600;
            font-size: 12px;
            letter-spacing: .04em;
        }

        tbody tr:nth-child(even) {
            background: #f7f9fc;
        }

        tbody tr:hover {
            background: #eef2ff;
        }

        tbody td {
            padding: 9px 14px;
            border-bottom: 1px solid var(--border);
            color: #1a2340;
        }

        .badge {
            display: inline-block;
            padding: 2px 10px;
            border-radius: 99px;
            font-size: 11px;
            font-weight: 600;
        }

        .badge-general {
            background: #dbeafe;
            color: #1d4ed8;
        }

        .badge-event {
            background: #fef3c7;
            color: #92400e;
        }

        .badge-marketplace {
            background: #dcfce7;
            color: #166534;
        }

        .badge-study_group {
            background: #ede9fe;
            color: #5b21b6;
        }

        /* Bar chart */
        .bar-chart {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        .bar-row {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .bar-label {
            width: 100px;
            font-size: 12px;
            color: var(--muted);
            text-align: right;
            flex-shrink: 0;
        }

        .bar-track {
            flex: 1;
            background: #e8edf5;
            border-radius: 99px;
            height: 20px;
            overflow: hidden;
        }

        .bar-fill {
            height: 100%;
            border-radius: 99px;
            background: linear-gradient(90deg, var(--accent), var(--accent2));
            transition: width 1s ease;
            display: flex;
            align-items: center;
            padding-left: 10px;
        }

        .bar-value {
            font-size: 11px;
            color: #fff;
            font-weight: 600;
        }

        /* Post type pie-style summary */
        .type-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 12px;
        }

        .type-card {
            background: var(--light);
            border: 1px solid var(--border);
            border-radius: 8px;
            padding: 14px 16px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .type-name {
            font-size: 13px;
            font-weight: 600;
            color: var(--primary);
        }

        .type-count {
            font-family: 'Syne', sans-serif;
            font-size: 22px;
            font-weight: 800;
            color: var(--accent);
        }

        /* Footer */
        .report-footer {
            background: var(--light);
            border-top: 2px solid var(--border);
            padding: 16px 48px;
            display: flex;
            justify-content: space-between;
            font-size: 11px;
            color: var(--muted);
        }

        /* ── Print styles ── */
        @media print {
            body {
                background: #fff;
            }

            .toolbar {
                display: none !important;
            }

            .page {
                margin: 0;
                box-shadow: none;
                width: 100%;
            }

            .bar-fill {
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }

            thead tr {
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }

            .report-header {
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }

            .kpi-card::before {
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
        }
    </style>
</head>

<body>

    <!-- Print Toolbar -->
    <div class="toolbar">
        <span class="toolbar-title">📊 CampusConnect — Analytics Report</span>
        <div style="display:flex;gap:10px;align-items:center;">
            <span style="color:rgba(255,255,255,0.6);font-size:13px;">Generated: <?= $generated ?></span>
            <button class="btn-print" onclick="window.print()">🖨 Print / Save as PDF</button>
            <a href="home.php" style="color:rgba(255,255,255,0.7);font-size:13px;text-decoration:none;">← Back</a>
        </div>
    </div>

    <!-- Report Page -->
    <div class="page">

        <!-- Header -->
        <div class="report-header">
            <div class="report-logo">CampusConnect Platform</div>
            <div class="report-title">Analytics &amp; Activity Report</div>
            <div class="report-subtitle">Comprehensive overview of platform usage, posts, and user engagement</div>
            <div class="report-meta">
                <div><span><strong>Generated By</strong><?= $reporter ?></span></div>
                <div><span><strong>Date &amp; Time</strong><?= $generated ?></span></div>
                <div><span><strong>Report Type</strong>Full Platform Summary</span></div>
            </div>
        </div>

        <div class="report-body">

            <!-- KPI Section -->
            <div class="section">
                <div class="section-title">📈 Key Metrics</div>
                <div class="kpi-grid">
                    <div class="kpi-card">
                        <div class="kpi-number"><?= $total_users ?></div>
                        <div class="kpi-label">Verified Users</div>
                    </div>
                    <div class="kpi-card">
                        <div class="kpi-number"><?= $total_posts ?></div>
                        <div class="kpi-label">Total Posts</div>
                    </div>
                    <div class="kpi-card">
                        <div class="kpi-number"><?= $total_comments ?></div>
                        <div class="kpi-label">Comments</div>
                    </div>
                    <div class="kpi-card">
                        <div class="kpi-number"><?= $total_reactions ?></div>
                        <div class="kpi-label">Reactions</div>
                    </div>
                </div>
            </div>

            <!-- Post Types -->
            <div class="section">
                <div class="section-title">📂 Posts by Category</div>
                <div class="type-grid">
                    <?php
                    $type_labels = ["general" => "📢 General", "event" => "📅 Events", "marketplace" => "🛒 Marketplace", "study_group" => "👥 Study Groups"];
                    foreach ($type_stats as $ts):
                        $label = $type_labels[$ts["post_type"]] ?? ucfirst($ts["post_type"]);
                    ?>
                        <div class="type-card">
                            <div class="type-name"><?= $label ?></div>
                            <div class="type-count"><?= $ts["total"] ?></div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Monthly Trend -->
            <?php if (!empty($monthly)): ?>
                <div class="section">
                    <div class="section-title">📅 Monthly Post Activity (Last 6 Months)</div>
                    <?php
                    $max_monthly = max(array_column($monthly, "total")) ?: 1;
                    ?>
                    <div class="bar-chart">
                        <?php foreach ($monthly as $m):
                            $pct = round(($m["total"] / $max_monthly) * 100);
                        ?>
                            <div class="bar-row">
                                <div class="bar-label"><?= $m["month"] ?></div>
                                <div class="bar-track">
                                    <div class="bar-fill" style="width:<?= $pct ?>%">
                                        <span class="bar-value"><?= $m["total"] ?></span>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Top Users -->
            <div class="section">
                <div class="section-title">🏆 Top 10 Most Active Users</div>
                <table>
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Username</th>
                            <th>Posts</th>
                            <th>Comments</th>
                            <th>Total Activity</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($top_users as $i => $u): ?>
                            <tr>
                                <td><?= $i + 1 ?></td>
                                <td><strong><?= htmlspecialchars($u["username"]) ?></strong></td>
                                <td><?= $u["posts"] ?></td>
                                <td><?= $u["comments"] ?></td>
                                <td><strong><?= $u["posts"] + $u["comments"] ?></strong></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <!-- Recent Posts -->
            <div class="section">
                <div class="section-title">🕐 Recent 10 Posts</div>
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Author</th>
                            <th>Content Preview</th>
                            <th>Type</th>
                            <th>👍</th>
                            <th>💬</th>
                            <th>Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recent_posts as $rp): ?>
                            <tr>
                                <td><?= $rp["post_id"] ?></td>
                                <td><strong><?= htmlspecialchars($rp["username"]) ?></strong></td>
                                <td><?= htmlspecialchars(substr($rp["content"], 0, 50)) ?>...</td>
                                <td><span class="badge badge-<?= $rp["post_type"] ?>"><?= ucfirst(str_replace("_", " ", $rp["post_type"])) ?></span></td>
                                <td><?= $rp["likes"] ?></td>
                                <td><?= $rp["comments"] ?></td>
                                <td><?= date("M j, Y", strtotime($rp["created_at"])) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

        </div><!-- /report-body -->

        <!-- Footer -->
        <div class="report-footer">
            <span>CampusConnect — University Social Platform</span>
            <span>Generated by: <?= $reporter ?> &nbsp;|&nbsp; <?= $generated ?></span>
            <span>CONFIDENTIAL — For Academic Use Only</span>
        </div>

    </div><!-- /page -->

</body>

</html>