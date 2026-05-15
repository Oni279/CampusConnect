<?php
include "../db.php";
requireAdmin();

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $action = $_POST["action"] ?? "";
    if ($action === "add") {
        $name = trim($_POST["location_name"] ?? "");
        if ($name !== "") {
            $stmt = $conn->prepare("INSERT IGNORE INTO locations(location_name) VALUES(?)");
            $stmt->bind_param("s", $name);
            $stmt->execute();
            $msg = $stmt->affected_rows > 0 ? "ok:Location added." : "error:Already exists.";
        } else {
            $msg = "error:Name cannot be empty.";
        }
    } elseif ($action === "delete") {
        $lid = intval($_POST["location_id"] ?? 0);
        if ($lid) $conn->query("DELETE FROM locations WHERE location_id=$lid");
        $msg = "ok:Location deleted.";
    } else {
        $msg = "error:Unknown action.";
    }
    header("Location: locations.php?msg=" . urlencode($msg ?? "error:Failed."));
    exit;
}

$msg    = $_GET["msg"]    ?? "";
$search = trim($_GET["search"] ?? "");
$s      = $conn->real_escape_string($search);
$where  = $search !== "" ? "WHERE location_name LIKE '%$s%'" : "";
$locations = $conn->query("SELECT * FROM locations $where ORDER BY location_name ASC")->fetch_all(MYSQLI_ASSOC);

$page_title = "Manage Locations";
$active_nav = "locations";
include "layout.php";
?>

<?php if ($msg !== ""): [$t, $m] = explode(":", $msg, 2); ?>
    <div class="adm-alert <?= $t === 'ok' ? 'ok' : 'err' ?>"><?= $t === 'ok' ? '✅' : '⚠️' ?> <?= htmlspecialchars($m) ?></div>
<?php endif; ?>

<div style="display:grid;grid-template-columns:290px 1fr;gap:16px;">
    <div class="sec" style="height:fit-content;">
        <div class="sec-head">
            <div class="sec-title">➕ Add New Location</div>
        </div>
        <div class="sec-body">
            <form method="POST">
                <input type="hidden" name="action" value="add">
                <label class="m-lbl">Location Name</label>
                <input class="adm-input" name="location_name" placeholder="e.g. CUET, Chittagong" style="width:100%;margin-bottom:12px;" required>
                <button type="submit" class="adm-btn" style="width:100%;">➕ Add Location</button>
            </form>
            <div style="margin-top:12px;padding-top:12px;border-top:1px solid var(--border);font-size:12px;color:var(--sub);">
                Total: <strong style="color:var(--text)"><?= count($locations) ?></strong> locations
            </div>
        </div>
    </div>
    <div class="sec">
        <form method="GET" style="display:flex;gap:8px;padding:13px 16px;border-bottom:1px solid var(--border);background:rgba(255,255,255,0.015);">
            <input class="adm-input" name="search" placeholder="Search locations..." value="<?= htmlspecialchars($search) ?>" style="flex:1;">
            <button type="submit" class="ab ab-blue" style="padding:8px 14px;font-size:12px;">🔍</button>
            <a href="locations.php" class="ab ab-yellow" style="padding:8px 14px;font-size:12px;">✕</a>
        </form>
        <table class="at">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Location Name</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($locations as $loc): ?>
                    <tr>
                        <td style="color:var(--sub)"><?= $loc["location_id"] ?></td>
                        <td>
                            <div style="display:flex;align-items:center;gap:7px;"><span>📍</span><strong><?= htmlspecialchars($loc["location_name"]) ?></strong></div>
                        </td>
                        <td>
                            <form method="POST" style="display:inline" onsubmit="return confirm('Delete this location?')">
                                <input type="hidden" name="action" value="delete"><input type="hidden" name="location_id" value="<?= $loc["location_id"] ?>">
                                <button type="submit" class="ab ab-red">🗑 Delete</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (empty($locations)): ?>
                    <tr>
                        <td colspan="3" style="text-align:center;color:var(--sub);padding:28px;">No locations found.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

</div><!-- /content -->
</div><!-- /main -->
<div class="toast" id="toast"></div>
</body>

</html>