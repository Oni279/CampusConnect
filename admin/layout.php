<?php
$page_title = $page_title ?? "Admin";
$active_nav = $active_nav ?? "dashboard";
global $conn;
$unverified_count = (int)$conn->query("SELECT COUNT(*) AS c FROM users WHERE verified=0 AND role='user'")->fetch_assoc()["c"];
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title><?= htmlspecialchars($page_title) ?> — CampusConnect Admin</title>
    <link href="https://fonts.googleapis.com/css2?family=Syne:wght@600;700;800&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0
        }

        :root {
            --bg: #020609;
            --surface: #060a10;
            --card: rgba(255, 255, 255, 0.03);
            --border: rgba(255, 255, 255, 0.07);
            --border2: rgba(255, 255, 255, 0.04);
            --red: #ef4444;
            --red2: #dc2626;
            --blue: #3b8ef3;
            --green: #22c55e;
            --yellow: #f59e0b;
            --purple: #7c3aed;
            --text: #f0f4ff;
            --sub: #8a9bbf;
            --dim: #3a4560;
            --r: 10px;
            --sw: 228px;
        }

        body {
            font-family: 'DM Sans', sans-serif;
            background: var(--bg);
            color: var(--text);
            min-height: 100vh;
            display: flex;
            font-size: 14px;
        }

        a {
            color: var(--blue);
            text-decoration: none;
        }

        /* SIDEBAR */
        .sb {
            width: var(--sw);
            flex-shrink: 0;
            background: var(--surface);
            border-right: 1px solid var(--border);
            position: fixed;
            top: 0;
            left: 0;
            height: 100vh;
            display: flex;
            flex-direction: column;
            overflow-y: auto;
            z-index: 200;
        }

        .sb-brand {
            padding: 18px 16px 14px;
            border-bottom: 1px solid var(--border);
            display: flex;
            align-items: center;
            gap: 10px;
            flex-shrink: 0;
        }

        .sb-icon {
            width: 34px;
            height: 34px;
            background: linear-gradient(135deg, var(--red), #b91c1c);
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 16px;
            flex-shrink: 0;
            box-shadow: 0 0 16px rgba(239, 68, 68, 0.25);
        }

        .sb-name {
            font-family: 'Syne', sans-serif;
            font-size: 14px;
            font-weight: 800;
            line-height: 1.1;
        }

        .sb-role {
            font-size: 10px;
            color: var(--red);
            text-transform: uppercase;
            letter-spacing: .1em;
            font-weight: 600;
        }

        .sb-grp {
            padding: 12px 10px 2px;
        }

        .sb-lbl {
            font-size: 10px;
            font-weight: 700;
            color: var(--dim);
            text-transform: uppercase;
            letter-spacing: .12em;
            padding: 0 8px;
            margin-bottom: 3px;
        }

        .sb-a {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 8px 10px;
            border-radius: 8px;
            font-size: 13px;
            color: var(--sub);
            text-decoration: none;
            transition: all .15s;
            margin-bottom: 1px;
        }

        .sb-a:hover {
            background: rgba(239, 68, 68, 0.08);
            color: var(--text);
        }

        .sb-a.on {
            background: rgba(239, 68, 68, 0.12);
            color: var(--red);
            font-weight: 600;
        }

        .sb-a .ic {
            width: 16px;
            text-align: center;
            font-size: 14px;
            flex-shrink: 0;
        }

        .sb-a .badge {
            margin-left: auto;
            background: var(--blue);
            color: #fff;
            border-radius: 99px;
            padding: 1px 6px;
            font-size: 10px;
            font-weight: 700;
        }

        .sb-a .rbadge {
            margin-left: auto;
            background: var(--red);
            color: #fff;
            border-radius: 99px;
            padding: 1px 6px;
            font-size: 10px;
            font-weight: 700;
        }

        .sb-foot {
            margin-top: auto;
            padding: 12px 10px;
            border-top: 1px solid var(--border);
            flex-shrink: 0;
        }

        .sb-user {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 9px 10px;
            background: rgba(239, 68, 68, 0.07);
            border: 1px solid rgba(239, 68, 68, 0.15);
            border-radius: 8px;
            margin-bottom: 8px;
        }

        .sb-av {
            width: 28px;
            height: 28px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--red), var(--purple));
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 800;
            font-size: 11px;
            flex-shrink: 0;
        }

        .sb-uname {
            font-size: 12px;
            font-weight: 600;
        }

        .sb-urole {
            font-size: 10px;
            color: var(--red);
            text-transform: uppercase;
            letter-spacing: .06em;
        }

        .sb-logout {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            width: 100%;
            padding: 7px;
            background: rgba(239, 68, 68, 0.07);
            border: 1px solid rgba(239, 68, 68, 0.15);
            border-radius: 8px;
            color: var(--red);
            font-size: 12px;
            font-weight: 600;
            text-decoration: none;
            transition: background .2s;
        }

        .sb-logout:hover {
            background: rgba(239, 68, 68, 0.18);
        }

        /* MAIN */
        .main {
            margin-left: var(--sw);
            flex: 1;
            display: flex;
            flex-direction: column;
            min-height: 100vh;
        }

        .topbar {
            background: rgba(2, 6, 9, 0.95);
            backdrop-filter: blur(14px);
            border-bottom: 1px solid var(--border);
            padding: 0 22px;
            height: 50px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            position: sticky;
            top: 0;
            z-index: 100;
            flex-shrink: 0;
        }

        .topbar-title {
            font-family: 'Syne', sans-serif;
            font-size: 16px;
            font-weight: 700;
        }

        .topbar-btns {
            display: flex;
            align-items: center;
            gap: 7px;
        }

        .topbar-btn {
            font-size: 12px;
            color: var(--sub);
            padding: 5px 10px;
            border: 1px solid var(--border);
            border-radius: 6px;
            text-decoration: none;
            transition: all .15s;
        }

        .topbar-btn:hover {
            border-color: var(--blue);
            color: var(--blue);
        }

        .topbar-btn.danger {
            color: var(--red);
            border-color: rgba(239, 68, 68, 0.25);
        }

        .topbar-btn.danger:hover {
            background: rgba(239, 68, 68, 0.08);
        }

        .content {
            padding: 22px;
            flex: 1;
        }

        /* STAT CARDS */
        .stat-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(185px, 1fr));
            gap: 13px;
            margin-bottom: 22px;
        }

        .sc {
            background: var(--card);
            border: 1px solid var(--border);
            border-radius: var(--r);
            padding: 16px 18px;
            display: flex;
            align-items: center;
            gap: 13px;
            transition: all .2s;
            position: relative;
            overflow: hidden;
        }

        .sc::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 2px;
        }

        .sc.red::before {
            background: linear-gradient(90deg, var(--red), #f87171);
        }

        .sc.blue::before {
            background: linear-gradient(90deg, var(--blue), #60a5fa);
        }

        .sc.green::before {
            background: linear-gradient(90deg, var(--green), #4ade80);
        }

        .sc.yellow::before {
            background: linear-gradient(90deg, var(--yellow), #fbbf24);
        }

        .sc.purple::before {
            background: linear-gradient(90deg, var(--purple), #a78bfa);
        }

        .sc:hover {
            background: rgba(255, 255, 255, 0.05);
            border-color: rgba(255, 255, 255, 0.12);
            transform: translateY(-1px);
        }

        .sc-ico {
            width: 42px;
            height: 42px;
            border-radius: 9px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 19px;
            flex-shrink: 0;
        }

        .sc-ico.red {
            background: rgba(239, 68, 68, 0.1);
        }

        .sc-ico.blue {
            background: rgba(59, 142, 243, 0.1);
        }

        .sc-ico.green {
            background: rgba(34, 197, 94, 0.1);
        }

        .sc-ico.yellow {
            background: rgba(245, 158, 11, 0.1);
        }

        .sc-ico.purple {
            background: rgba(124, 58, 237, 0.1);
        }

        .sc-num {
            font-family: 'Syne', sans-serif;
            font-size: 26px;
            font-weight: 800;
            line-height: 1;
            display: block;
            margin-bottom: 2px;
        }

        .sc-lbl {
            font-size: 12px;
            color: var(--sub);
        }

        /* SECTION */
        .sec {
            background: var(--card);
            border: 1px solid var(--border);
            border-radius: var(--r);
            overflow: hidden;
            margin-bottom: 16px;
        }

        .sec-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 13px 16px;
            border-bottom: 1px solid var(--border);
            background: rgba(255, 255, 255, 0.015);
        }

        .sec-title {
            font-family: 'Syne', sans-serif;
            font-size: 14px;
            font-weight: 700;
        }

        .sec-body {
            padding: 16px;
        }

        /* TABLE */
        .at {
            width: 100%;
            border-collapse: collapse;
            font-size: 13px;
        }

        .at th {
            padding: 9px 14px;
            text-align: left;
            font-size: 10px;
            font-weight: 700;
            color: var(--sub);
            text-transform: uppercase;
            letter-spacing: .08em;
            border-bottom: 1px solid var(--border);
            background: rgba(255, 255, 255, 0.015);
        }

        .at td {
            padding: 10px 14px;
            border-bottom: 1px solid var(--border2);
            vertical-align: middle;
        }

        .at tr:last-child td {
            border-bottom: none;
        }

        .at tbody tr:hover td {
            background: rgba(255, 255, 255, 0.018);
        }

        /* BADGES */
        .b {
            display: inline-flex;
            align-items: center;
            gap: 3px;
            padding: 2px 8px;
            border-radius: 99px;
            font-size: 11px;
            font-weight: 600;
        }

        .b-admin {
            background: rgba(239, 68, 68, 0.12);
            color: var(--red);
        }

        .b-user {
            background: rgba(59, 142, 243, 0.12);
            color: var(--blue);
        }

        .b-active {
            background: rgba(34, 197, 94, 0.12);
            color: var(--green);
        }

        .b-banned {
            background: rgba(239, 68, 68, 0.1);
            color: var(--red);
            border: 1px solid rgba(239, 68, 68, 0.2);
        }

        .b-unverified {
            background: rgba(245, 158, 11, 0.1);
            color: var(--yellow);
        }

        .b-general {
            background: rgba(59, 142, 243, 0.1);
            color: #60a5fa;
        }

        .b-event {
            background: rgba(245, 158, 11, 0.1);
            color: #fbbf24;
        }

        .b-marketplace {
            background: rgba(34, 197, 94, 0.1);
            color: #4ade80;
        }

        .b-study_group {
            background: rgba(124, 58, 237, 0.1);
            color: #c084fc;
        }

        /* ACTION BUTTONS */
        .ab {
            display: inline-flex;
            align-items: center;
            gap: 3px;
            padding: 4px 9px;
            border-radius: 6px;
            font-size: 11px;
            font-weight: 600;
            cursor: pointer;
            border: 1px solid transparent;
            font-family: 'DM Sans', sans-serif;
            transition: all .15s;
        }

        .ab:hover {
            transform: translateY(-1px);
            opacity: .85;
        }

        .ab-red {
            background: rgba(239, 68, 68, 0.1);
            color: var(--red);
            border-color: rgba(239, 68, 68, 0.2);
        }

        .ab-green {
            background: rgba(34, 197, 94, 0.1);
            color: var(--green);
            border-color: rgba(34, 197, 94, 0.2);
        }

        .ab-yellow {
            background: rgba(245, 158, 11, 0.1);
            color: var(--yellow);
            border-color: rgba(245, 158, 11, 0.2);
        }

        .ab-blue {
            background: rgba(59, 142, 243, 0.1);
            color: var(--blue);
            border-color: rgba(59, 142, 243, 0.2);
        }

        /* FORM */
        .adm-input,
        .adm-select,
        .adm-ta {
            background: rgba(255, 255, 255, 0.04);
            border: 1px solid var(--border);
            border-radius: 8px;
            color: var(--text);
            padding: 9px 12px;
            font-size: 13px;
            font-family: 'DM Sans', sans-serif;
            transition: border-color .2s;
        }

        .adm-input:focus,
        .adm-ta:focus {
            outline: none;
            border-color: var(--red);
        }

        .adm-select {
            background: var(--surface);
        }

        .adm-ta {
            resize: vertical;
            min-height: 75px;
        }

        .adm-btn {
            background: linear-gradient(135deg, var(--red), var(--red2));
            border: none;
            border-radius: 8px;
            color: #fff;
            padding: 10px 20px;
            font-size: 13px;
            font-weight: 600;
            font-family: 'DM Sans', sans-serif;
            cursor: pointer;
            transition: opacity .2s;
        }

        .adm-btn:hover {
            opacity: .88;
        }

        .m-lbl {
            font-size: 11px;
            font-weight: 600;
            color: var(--sub);
            text-transform: uppercase;
            letter-spacing: .07em;
            display: block;
            margin-bottom: 5px;
        }

        /* ALERTS */
        .adm-alert {
            padding: 10px 14px;
            border-radius: 8px;
            font-size: 13px;
            margin-bottom: 16px;
            display: flex;
            align-items: flex-start;
            gap: 7px;
        }

        .adm-alert.ok {
            background: rgba(34, 197, 94, 0.07);
            border: 1px solid rgba(34, 197, 94, 0.2);
            color: #86efac;
        }

        .adm-alert.err {
            background: rgba(239, 68, 68, 0.07);
            border: 1px solid rgba(239, 68, 68, 0.2);
            color: #fca5a5;
        }

        /* PAGINATION */
        .pag {
            display: flex;
            gap: 5px;
            padding: 12px 16px;
            flex-wrap: wrap;
        }

        .pag a,
        .pag span {
            padding: 5px 10px;
            border-radius: 6px;
            border: 1px solid var(--border);
            font-size: 12px;
            color: var(--sub);
            text-decoration: none;
            transition: all .15s;
        }

        .pag a:hover {
            border-color: var(--red);
            color: var(--red);
        }

        .pag .cur {
            background: var(--red);
            border-color: var(--red);
            color: #fff;
        }

        /* PROGRESS */
        .prog {
            background: rgba(255, 255, 255, 0.06);
            border-radius: 99px;
            height: 6px;
            overflow: hidden;
        }

        .prog-f {
            height: 100%;
            border-radius: 99px;
            transition: width .5s ease;
        }

        /* AVATAR */
        .u-av {
            width: 30px;
            height: 30px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--blue), var(--purple));
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 12px;
            color: #fff;
            flex-shrink: 0;
            overflow: hidden;
        }

        .u-av img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        /* GRID */
        .g2 {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 16px;
        }

        .g3 {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 16px;
        }
    </style>
</head>

<body>

    <div class="sb">
        <div class="sb-brand">
            <div class="sb-icon">🛡️</div>
            <div>
                <div class="sb-name">CampusConnect</div>
                <div class="sb-role">Admin Panel</div>
            </div>
        </div>

        <div class="sb-grp">
            <div class="sb-lbl">Overview</div>
            <a href="dashboard.php" class="sb-a <?= $active_nav === 'dashboard' ? 'on' : '' ?>"><span class="ic">📊</span> Dashboard</a>
        </div>

        <div class="sb-grp">
            <div class="sb-lbl">Manage</div>
            <a href="users.php" class="sb-a <?= $active_nav === 'users' ? 'on' : '' ?>">
                <span class="ic">👥</span> Users
                <?php if ($unverified_count > 0): ?><span class="badge"><?= $unverified_count ?></span><?php endif; ?>
            </a>
            <a href="posts.php" class="sb-a <?= $active_nav === 'posts' ? 'on' : '' ?>"><span class="ic">📢</span> Posts</a>
            <a href="comments.php" class="sb-a <?= $active_nav === 'comments' ? 'on' : '' ?>"><span class="ic">💬</span> Comments</a>
            <a href="locations.php" class="sb-a <?= $active_nav === 'locations' ? 'on' : '' ?>"><span class="ic">📍</span> Locations</a>
        </div>

        <div class="sb-grp">
            <div class="sb-lbl">Admins</div>
            <a href="create_admin.php" class="sb-a <?= $active_nav === 'create_admin' ? 'on' : '' ?>"><span class="ic">🛡️</span> Manage Admins</a>
        </div>

        <div class="sb-grp">
            <div class="sb-lbl">Site</div>
            <a href="../home.php" target="_blank" class="sb-a"><span class="ic">🌐</span> View Site</a>
            <a href="../report.php" target="_blank" class="sb-a"><span class="ic">📄</span> Report</a>
        </div>

        <div class="sb-foot">
            <div class="sb-user">
                <div class="sb-av"><?= strtoupper(substr($_SESSION["username"], 0, 1)) ?></div>
                <div>
                    <div class="sb-uname"><?= htmlspecialchars($_SESSION["username"]) ?></div>
                    <div class="sb-urole">Administrator</div>
                </div>
            </div>
            <a href="../logout.php" class="sb-logout">🚪 Sign Out</a>
        </div>
    </div>

    <div class="main">
        <div class="topbar">
            <div class="topbar-title"><?= htmlspecialchars($page_title) ?></div>
            <div class="topbar-btns">
                <a href="../home.php" class="topbar-btn" target="_blank">🌐 View Site</a>
                <a href="../report.php" class="topbar-btn" target="_blank">📄 Report</a>
                <a href="../logout.php" class="topbar-btn danger">🚪 Logout</a>
            </div>
        </div>
        <div class="content">