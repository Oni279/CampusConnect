<?php
include "../db.php";
requireAdmin();

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $action  = $_POST["action"]  ?? "";
    $user_id = intval($_POST["user_id"] ?? 0);
    if ($user_id === (int)$_SESSION["user_id"]) {
        header("Location: users.php?msg=error:Cannot act on your own account.");
        exit;
    }
    $msg = "error:Unknown action.";
    switch ($action) {
        case "ban":
            $conn->query("UPDATE users SET is_banned=1 WHERE user_id=$user_id AND role!='admin'");
            $msg = "ok:User banned.";
            break;
        case "unban":
            $conn->query("UPDATE users SET is_banned=0 WHERE user_id=$user_id");
            $msg = "ok:User unbanned.";
            break;
        case "verify":
            $conn->query("UPDATE users SET verified=1 WHERE user_id=$user_id");
            $msg = "ok:User verified.";
            break;
        case "make_admin":
            $conn->query("UPDATE users SET role='admin' WHERE user_id=$user_id");
            $msg = "ok:Promoted to admin.";
            break;
        case "remove_admin":
            $conn->query("UPDATE users SET role='user' WHERE user_id=$user_id");
            $msg = "ok:Admin role removed.";
            break;
        case "delete":
            $conn->query("DELETE FROM users WHERE user_id=$user_id AND role!='admin'");
            $msg = "ok:User deleted.";
            break;
    }
    header("Location: users.php?msg=" . urlencode($msg));
    exit;
}

$msg    = $_GET["msg"]    ?? "";
$search = trim($_GET["search"] ?? "");
$filter = $_GET["filter"] ?? "all";

$where = [];
if ($search !== "") {
    $s = $conn->real_escape_string($search);
    $where[] = "(username LIKE '%$s%' OR email LIKE '%$s%')";
}
if ($filter === "banned")     $where[] = "is_banned=1";
if ($filter === "unverified") $where[] = "verified=0";
if ($filter === "admin")      $where[] = "role='admin'";
if ($filter === "user")       $where[] = "role='user'";
$wsql = $where ? "WHERE " . implode(" AND ", $where) : "";

$per_page    = 15;
$page        = max(1, intval($_GET["page"] ?? 1));
$offset      = ($page - 1) * $per_page;
$total       = (int)$conn->query("SELECT COUNT(*) AS c FROM users $wsql")->fetch_assoc()["c"];
$total_pages = (int)ceil($total / $per_page) ?: 1;
$users       = $conn->query("SELECT u.*, (SELECT COUNT(*) FROM posts WHERE user_id=u.user_id) AS post_count FROM users u $wsql ORDER BY user_id DESC LIMIT $per_page OFFSET $offset")->fetch_all(MYSQLI_ASSOC);

$page_title = "Manage Users";
$active_nav = "users";
include "layout.php";
?>

<?php if ($msg !== ""): [$t, $m] = explode(":", $msg, 2); ?>
    <div class="adm-alert <?= $t === 'ok' ? 'ok' : 'err' ?>"><?= $t === 'ok' ? '✅' : '⚠️' ?> <?= htmlspecialchars($m) ?></div>
<?php endif; ?>

<div class="sec">
    <form method="GET" style="display:flex;gap:8px;flex-wrap:wrap;padding:13px 16px;border-bottom:1px solid var(--border);background:rgba(255,255,255,0.015);">
        <input class="adm-input" name="search" placeholder="Search username or email..." value="<?= htmlspecialchars($search) ?>" style="flex:1;min-width:200px;">
        <select class="adm-select" name="filter">
            <option value="all" <?= $filter === "all"       ? "selected" : "" ?>>All Users</option>
            <option value="user" <?= $filter === "user"      ? "selected" : "" ?>>Users Only</option>
            <option value="admin" <?= $filter === "admin"     ? "selected" : "" ?>>Admins Only</option>
            <option value="banned" <?= $filter === "banned"    ? "selected" : "" ?>>Banned</option>
            <option value="unverified" <?= $filter === "unverified" ? "selected" : "" ?>>Unverified</option>
        </select>
        <button type="submit" class="ab ab-blue" style="padding:8px 14px;font-size:12px;">🔍 Search</button>
        <a href="users.php" class="ab ab-yellow" style="padding:8px 14px;font-size:12px;">✕ Clear</a>
    </form>
    <div style="padding:7px 16px;font-size:12px;color:var(--sub);border-bottom:1px solid var(--border);">
        <?= $total ?> user<?= $total !== 1 ? "s" : "" ?> found
    </div>
    <table class="at">
        <thead>
            <tr>
                <th>User</th>
                <th>Email</th>
                <th>Role</th>
                <th>Status</th>
                <th>Posts</th>
                <th>Joined</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($users as $u): ?>
                <tr>
                    <td>
                        <div style="display:flex;align-items:center;gap:8px;">
                            <div class="u-av"><?php if ($u["avatar"]): ?><img src="../<?= htmlspecialchars($u["avatar"]) ?>" alt=""><?php else: ?><?= strtoupper(substr($u["username"], 0, 1)) ?><?php endif; ?></div>
                            <div>
                                <div style="font-weight:600;"><?= htmlspecialchars($u["username"]) ?></div>
                                <?php if ($u["department"]): ?><div style="font-size:11px;color:var(--sub);"><?= htmlspecialchars($u["department"]) ?></div><?php endif; ?>
                            </div>
                        </div>
                    </td>
                    <td style="color:var(--sub);font-size:12px;"><?= htmlspecialchars($u["email"]) ?></td>
                    <td><span class="b b-<?= $u["role"] ?>"><?= ucfirst($u["role"]) ?></span></td>
                    <td>
                        <?php if ($u["is_banned"]): ?><span class="b b-banned">🚫 Banned</span>
                        <?php elseif (!$u["verified"]): ?><span class="b b-unverified">⏳ Unverified</span>
                        <?php else: ?><span class="b b-active">✅ Active</span><?php endif; ?>
                    </td>
                    <td style="color:var(--sub);text-align:center;"><?= $u["post_count"] ?></td>
                    <td style="color:var(--sub);font-size:12px;"><?= date("M j, Y", strtotime($u["created_at"])) ?></td>
                    <td>
                        <?php if ((int)$u["user_id"] !== (int)$_SESSION["user_id"]): ?>
                            <div style="display:flex;gap:4px;flex-wrap:wrap;">
                                <?php if (!$u["verified"]): ?>
                                    <form method="POST" style="display:inline"><input type="hidden" name="action" value="verify"><input type="hidden" name="user_id" value="<?= $u["user_id"] ?>"><button class="ab ab-green" type="submit">✅ Verify</button></form>
                                <?php endif; ?>
                                <?php if ($u["role"] !== "admin"): ?>
                                    <?php if ($u["is_banned"]): ?>
                                        <form method="POST" style="display:inline"><input type="hidden" name="action" value="unban"><input type="hidden" name="user_id" value="<?= $u["user_id"] ?>"><button class="ab ab-green" type="submit">🔓 Unban</button></form>
                                    <?php else: ?>
                                        <form method="POST" style="display:inline" onsubmit="return confirm('Ban <?= htmlspecialchars($u["username"]) ?>?')"><input type="hidden" name="action" value="ban"><input type="hidden" name="user_id" value="<?= $u["user_id"] ?>"><button class="ab ab-yellow" type="submit">🚫 Ban</button></form>
                                    <?php endif; ?>
                                    <form method="POST" style="display:inline" onsubmit="return confirm('Promote to admin?')"><input type="hidden" name="action" value="make_admin"><input type="hidden" name="user_id" value="<?= $u["user_id"] ?>"><button class="ab ab-blue" type="submit">⬆ Admin</button></form>
                                    <form method="POST" style="display:inline" onsubmit="return confirm('Delete permanently?')"><input type="hidden" name="action" value="delete"><input type="hidden" name="user_id" value="<?= $u["user_id"] ?>"><button class="ab ab-red" type="submit">🗑</button></form>
                                <?php else: ?>
                                    <form method="POST" style="display:inline" onsubmit="return confirm('Remove admin role?')"><input type="hidden" name="action" value="remove_admin"><input type="hidden" name="user_id" value="<?= $u["user_id"] ?>"><button class="ab ab-yellow" type="submit">⬇ Demote</button></form>
                                <?php endif; ?>
                            </div>
                        <?php else: ?><span style="font-size:11px;color:var(--dim);">(You)</span><?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <?php if ($total_pages > 1): ?>
        <div class="pag">
            <?php if ($page > 1): ?><a href="?page=<?= $page - 1 ?>&search=<?= urlencode($search) ?>&filter=<?= $filter ?>">← Prev</a><?php endif; ?>
            <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                <?php if ($i === $page): ?><span class="cur"><?= $i ?></span><?php else: ?><a href="?page=<?= $i ?>&search=<?= urlencode($search) ?>&filter=<?= $filter ?>"><?= $i ?></a><?php endif; ?>
            <?php endfor; ?>
            <?php if ($page < $total_pages): ?><a href="?page=<?= $page + 1 ?>&search=<?= urlencode($search) ?>&filter=<?= $filter ?>">Next →</a><?php endif; ?>
        </div>
    <?php endif; ?>
</div>

</div><!-- /content -->
</div><!-- /main -->
<div class="toast" id="toast"></div>
</body>

</html>