<?php
include "../db.php";
requireAdmin();

if ($_SERVER["REQUEST_METHOD"] === "POST" && ($_POST["action"] ?? "") === "delete") {
    $pid = intval($_POST["post_id"] ?? 0);
    if ($pid) $conn->query("DELETE FROM posts WHERE post_id=$pid");
    header("Location: posts.php?msg=ok:Post deleted.");
    exit;
}

$msg    = $_GET["msg"]    ?? "";
$search = trim($_GET["search"] ?? "");
$filter = $_GET["filter"] ?? "all";

$where = [];
if ($search !== "") {
    $s = $conn->real_escape_string($search);
    $where[] = "(p.content LIKE '%$s%' OR u.username LIKE '%$s%')";
}
if ($filter !== "all") {
    $f = $conn->real_escape_string($filter);
    $where[] = "p.post_type='$f'";
}
$wsql = $where ? "WHERE " . implode(" AND ", $where) : "";

$per_page    = 15;
$page        = max(1, intval($_GET["page"] ?? 1));
$offset      = ($page - 1) * $per_page;
$total       = (int)$conn->query("SELECT COUNT(*) AS c FROM posts p JOIN users u ON p.user_id=u.user_id $wsql")->fetch_assoc()["c"];
$total_pages = (int)ceil($total / $per_page) ?: 1;
$posts       = $conn->query("SELECT p.post_id,p.content,p.post_type,p.image_path,p.created_at,u.username,u.user_id,(SELECT COUNT(*) FROM comments c WHERE c.post_id=p.post_id) AS cc,(SELECT COUNT(*) FROM reactions r WHERE r.post_id=p.post_id AND r.reaction_type='like') AS lk FROM posts p JOIN users u ON p.user_id=u.user_id $wsql ORDER BY p.post_id DESC LIMIT $per_page OFFSET $offset")->fetch_all(MYSQLI_ASSOC);
$tl = ["general" => "📢 General", "event" => "📅 Event", "marketplace" => "🛒 Marketplace", "study_group" => "👥 Study Group"];

$page_title = "Manage Posts";
$active_nav = "posts";
include "layout.php";
?>

<?php if ($msg !== ""): [$t, $m] = explode(":", $msg, 2); ?>
    <div class="adm-alert <?= $t === 'ok' ? 'ok' : 'err' ?>"><?= $t === 'ok' ? '✅' : '⚠️' ?> <?= htmlspecialchars($m) ?></div>
<?php endif; ?>

<div class="sec">
    <form method="GET" style="display:flex;gap:8px;flex-wrap:wrap;padding:13px 16px;border-bottom:1px solid var(--border);background:rgba(255,255,255,0.015);">
        <input class="adm-input" name="search" placeholder="Search content or author..." value="<?= htmlspecialchars($search) ?>" style="flex:1;min-width:200px;">
        <select class="adm-select" name="filter">
            <option value="all" <?= $filter === "all"        ? "selected" : "" ?>>All Types</option>
            <option value="general" <?= $filter === "general"    ? "selected" : "" ?>>📢 General</option>
            <option value="event" <?= $filter === "event"      ? "selected" : "" ?>>📅 Events</option>
            <option value="marketplace" <?= $filter === "marketplace" ? "selected" : "" ?>>🛒 Marketplace</option>
            <option value="study_group" <?= $filter === "study_group" ? "selected" : "" ?>>👥 Study Groups</option>
        </select>
        <button type="submit" class="ab ab-blue" style="padding:8px 14px;font-size:12px;">🔍 Search</button>
        <a href="posts.php" class="ab ab-yellow" style="padding:8px 14px;font-size:12px;">✕ Clear</a>
    </form>
    <div style="padding:7px 16px;font-size:12px;color:var(--sub);border-bottom:1px solid var(--border);"><?= $total ?> post<?= $total !== 1 ? "s" : "" ?> found</div>
    <table class="at">
        <thead>
            <tr>
                <th>#</th>
                <th>Author</th>
                <th>Content</th>
                <th>Type</th>
                <th>💬</th>
                <th>👍</th>
                <th>Img</th>
                <th>Date</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($posts as $p): ?>
                <tr>
                    <td style="color:var(--sub)"><?= $p["post_id"] ?></td>
                    <td><a href="../profile.php?id=<?= $p["user_id"] ?>" target="_blank" style="color:var(--blue);font-weight:600;"><?= htmlspecialchars($p["username"]) ?></a></td>
                    <td style="color:var(--sub);max-width:260px;">
                        <div style="overflow:hidden;text-overflow:ellipsis;white-space:nowrap;max-width:260px;" title="<?= htmlspecialchars($p["content"]) ?>"><?= htmlspecialchars(substr($p["content"], 0, 70)) ?></div>
                    </td>
                    <td><span class="b b-<?= $p["post_type"] ?>"><?= $tl[$p["post_type"]] ?? $p["post_type"] ?></span></td>
                    <td style="color:var(--sub);text-align:center;"><?= $p["cc"] ?></td>
                    <td style="color:var(--sub);text-align:center;"><?= $p["lk"] ?></td>
                    <td><?php if ($p["image_path"]): ?><a href="../<?= htmlspecialchars($p["image_path"]) ?>" target="_blank"><img src="../<?= htmlspecialchars($p["image_path"]) ?>" style="width:34px;height:34px;object-fit:cover;border-radius:5px;border:1px solid var(--border);"></a><?php else: ?><span style="color:var(--dim);">—</span><?php endif; ?></td>
                    <td style="color:var(--sub);font-size:12px;"><?= date("M j, Y", strtotime($p["created_at"])) ?></td>
                    <td>
                        <form method="POST" style="display:inline" onsubmit="return confirm('Delete this post and all its comments?')">
                            <input type="hidden" name="action" value="delete"><input type="hidden" name="post_id" value="<?= $p["post_id"] ?>">
                            <button type="submit" class="ab ab-red">🗑 Delete</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <?php if ($total_pages > 1): ?>
        <div class="pag">
            <?php if ($page > 1): ?><a href="?page=<?= $page - 1 ?>&search=<?= urlencode($search) ?>&filter=<?= $filter ?>">← Prev</a><?php endif; ?>
            <?php for ($i = 1; $i <= $total_pages; $i++): ?><?php if ($i === $page): ?><span class="cur"><?= $i ?></span><?php else: ?><a href="?page=<?= $i ?>&search=<?= urlencode($search) ?>&filter=<?= $filter ?>"><?= $i ?></a><?php endif; ?><?php endfor; ?>
            <?php if ($page < $total_pages): ?><a href="?page=<?= $page + 1 ?>&search=<?= urlencode($search) ?>&filter=<?= $filter ?>">Next →</a><?php endif; ?>
        </div>
    <?php endif; ?>
</div>

</div><!-- /content -->
</div><!-- /main -->
<div class="toast" id="toast"></div>
</body>

</html>