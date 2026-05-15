<?php
include "../db.php";
requireAdmin();
$page_title = "Dashboard";
$active_nav = "dashboard";

$total_users     = (int)$conn->query("SELECT COUNT(*) AS c FROM users WHERE role='user'")->fetch_assoc()["c"];
$banned_users    = (int)$conn->query("SELECT COUNT(*) AS c FROM users WHERE is_banned=1")->fetch_assoc()["c"];
$unverified      = (int)$conn->query("SELECT COUNT(*) AS c FROM users WHERE verified=0 AND role='user'")->fetch_assoc()["c"];
$total_posts     = (int)$conn->query("SELECT COUNT(*) AS c FROM posts")->fetch_assoc()["c"];
$total_comments  = (int)$conn->query("SELECT COUNT(*) AS c FROM comments")->fetch_assoc()["c"];
$total_reactions = (int)$conn->query("SELECT COUNT(*) AS c FROM reactions")->fetch_assoc()["c"];

$type_stats  = $conn->query("SELECT post_type, COUNT(*) AS total FROM posts GROUP BY post_type ORDER BY total DESC")->fetch_all(MYSQLI_ASSOC);
$monthly     = $conn->query("SELECT DATE_FORMAT(created_at,'%b') AS mo, COUNT(*) AS total FROM posts WHERE created_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH) GROUP BY DATE_FORMAT(created_at,'%Y-%m') ORDER BY created_at ASC")->fetch_all(MYSQLI_ASSOC);
$recent_users = $conn->query("SELECT user_id,username,email,role,is_banned,verified,avatar,created_at FROM users ORDER BY created_at DESC LIMIT 6")->fetch_all(MYSQLI_ASSOC);
$recent_posts = $conn->query("SELECT p.post_id,p.content,p.post_type,p.created_at,u.username FROM posts p JOIN users u ON p.user_id=u.user_id ORDER BY p.post_id DESC LIMIT 6")->fetch_all(MYSQLI_ASSOC);

$tl = ["general" => "📢 General", "event" => "📅 Event", "marketplace" => "🛒 Marketplace", "study_group" => "👥 Study Group"];
$tc = ["general" => "#60a5fa", "event" => "#fbbf24", "marketplace" => "#4ade80", "study_group" => "#c084fc"];

include "layout.php";
?>

<!-- STAT CARDS -->
<div class="stat-grid">
    <div class="sc blue">
        <div class="sc-ico blue">👥</div>
        <div><span class="sc-num"><?= $total_users ?></span>
            <div class="sc-lbl">Total Users</div>
        </div>
    </div>
    <div class="sc green">
        <div class="sc-ico green">📢</div>
        <div><span class="sc-num"><?= $total_posts ?></span>
            <div class="sc-lbl">Total Posts</div>
        </div>
    </div>
    <div class="sc yellow">
        <div class="sc-ico yellow">💬</div>
        <div><span class="sc-num"><?= $total_comments ?></span>
            <div class="sc-lbl">Comments</div>
        </div>
    </div>
    <div class="sc purple">
        <div class="sc-ico purple">👍</div>
        <div><span class="sc-num"><?= $total_reactions ?></span>
            <div class="sc-lbl">Reactions</div>
        </div>
    </div>
    <div class="sc red">
        <div class="sc-ico red">🚫</div>
        <div><span class="sc-num" style="color:var(--red)"><?= $banned_users ?></span>
            <div class="sc-lbl">Banned</div>
        </div>
    </div>
    <div class="sc yellow">
        <div class="sc-ico yellow">⏳</div>
        <div><span class="sc-num" style="color:var(--yellow)"><?= $unverified ?></span>
            <div class="sc-lbl">Unverified</div>
        </div>
    </div>
</div>

<!-- CHARTS -->
<div class="g2" style="margin-bottom:16px;">
    <div class="sec">
        <div class="sec-head">
            <div class="sec-title">📂 Posts by Category</div>
            <a href="posts.php" class="ab ab-blue">View All →</a>
        </div>
        <div class="sec-body">
            <?php if (empty($type_stats)): ?>
                <p style="color:var(--sub);font-size:13px;text-align:center;padding:20px 0;">No posts yet.</p>
            <?php endif; ?>
            <?php
            $mx = max(array_column($type_stats, "total") ?: [1]);
            foreach ($type_stats as $ts):
                $p = round(($ts["total"] / $mx) * 100);
                $c = $tc[$ts["post_type"]] ?? "#8a9bbf";
            ?>
                <div style="margin-bottom:13px;">
                    <div style="display:flex;justify-content:space-between;font-size:13px;margin-bottom:5px;">
                        <span><?= $tl[$ts["post_type"]] ?? $ts["post_type"] ?></span>
                        <span style="color:<?= $c ?>;font-weight:600;"><?= $ts["total"] ?></span>
                    </div>
                    <div class="prog">
                        <div class="prog-f" style="width:<?= $p ?>%;background:<?= $c ?>;"></div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <div class="sec">
        <div class="sec-head">
            <div class="sec-title">📅 Monthly Posts</div>
            <span style="font-size:11px;color:var(--sub);">Last 6 months</span>
        </div>
        <div class="sec-body">
            <?php if (empty($monthly)): ?>
                <p style="color:var(--sub);font-size:13px;text-align:center;padding:20px 0;">No data yet.</p>
            <?php endif; ?>
            <?php
            $mx2 = max(array_column($monthly, "total") ?: [1]);
            foreach ($monthly as $m):
                $p = round(($m["total"] / $mx2) * 100);
            ?>
                <div style="display:flex;align-items:center;gap:10px;margin-bottom:11px;">
                    <div style="width:32px;font-size:12px;color:var(--sub);text-align:right;flex-shrink:0;"><?= $m["mo"] ?></div>
                    <div class="prog" style="flex:1;">
                        <div class="prog-f" style="width:<?= $p ?>%;background:linear-gradient(90deg,var(--blue),var(--purple));min-width:<?= $m["total"] > 0 ? '28px' : '0' ?>;display:flex;align-items:center;padding-left:7px;">
                            <?php if ($p > 12): ?><span style="font-size:10px;color:#fff;font-weight:600;"><?= $m["total"] ?></span><?php endif; ?>
                        </div>
                    </div>
                    <?php if ($p <= 12): ?><span style="font-size:11px;color:var(--sub);min-width:18px;"><?= $m["total"] ?></span><?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<!-- RECENT USERS -->
<div class="sec" style="margin-bottom:16px;">
    <div class="sec-head">
        <div class="sec-title">👥 Recent Users</div>
        <a href="users.php" class="ab ab-blue">Manage All →</a>
    </div>
    <table class="at">
        <thead>
            <tr>
                <th>User</th>
                <th>Email</th>
                <th>Role</th>
                <th>Status</th>
                <th>Joined</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($recent_users as $u): ?>
                <tr>
                    <td>
                        <div style="display:flex;align-items:center;gap:8px;">
                            <div class="u-av"><?php if ($u["avatar"]): ?><img src="../<?= htmlspecialchars($u["avatar"]) ?>" alt=""><?php else: ?><?= strtoupper(substr($u["username"], 0, 1)) ?><?php endif; ?></div>
                            <strong><?= htmlspecialchars($u["username"]) ?></strong>
                        </div>
                    </td>
                    <td style="color:var(--sub);font-size:12px;"><?= htmlspecialchars($u["email"]) ?></td>
                    <td><span class="b b-<?= $u["role"] ?>"><?= ucfirst($u["role"]) ?></span></td>
                    <td>
                        <?php if ($u["is_banned"]): ?><span class="b b-banned">🚫 Banned</span>
                        <?php elseif (!$u["verified"]): ?><span class="b b-unverified">⏳ Unverified</span>
                        <?php else: ?><span class="b b-active">✅ Active</span><?php endif; ?>
                    </td>
                    <td style="color:var(--sub);font-size:12px;"><?= date("M j, Y", strtotime($u["created_at"])) ?></td>
                    <td><a href="users.php?search=<?= urlencode($u["username"]) ?>" class="ab ab-blue">Manage</a></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<!-- RECENT POSTS -->
<div class="sec">
    <div class="sec-head">
        <div class="sec-title">📢 Recent Posts</div>
        <a href="posts.php" class="ab ab-blue">Manage All →</a>
    </div>
    <table class="at">
        <thead>
            <tr>
                <th>Author</th>
                <th>Content</th>
                <th>Type</th>
                <th>Date</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($recent_posts as $rp): ?>
                <tr>
                    <td><strong><?= htmlspecialchars($rp["username"]) ?></strong></td>
                    <td style="color:var(--sub);max-width:280px;">
                        <div style="overflow:hidden;text-overflow:ellipsis;white-space:nowrap;max-width:280px;"><?= htmlspecialchars(substr($rp["content"], 0, 80)) ?></div>
                    </td>
                    <td><span class="b b-<?= $rp["post_type"] ?>"><?= $tl[$rp["post_type"]] ?? $rp["post_type"] ?></span></td>
                    <td style="color:var(--sub);font-size:12px;"><?= date("M j, Y", strtotime($rp["created_at"])) ?></td>
                    <td>
                        <form method="POST" action="posts.php" style="display:inline" onsubmit="return confirm('Delete this post?')">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="post_id" value="<?= $rp["post_id"] ?>">
                            <button type="submit" class="ab ab-red">🗑 Delete</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

</div><!-- /content -->
</div><!-- /main -->
<div class="toast" id="toast"></div>
</body>

</html>