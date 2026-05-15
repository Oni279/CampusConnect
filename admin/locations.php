<?php
include "../db.php";
requireAdmin();

$msg = "";

// Add location
if ($_SERVER["REQUEST_METHOD"] === "POST" && ($_POST["action"] ?? "") === "add") {
    $name = trim($_POST["location_name"] ?? "");
    if ($name) {
        $stmt = $conn->prepare("INSERT IGNORE INTO locations(location_name) VALUES(?)");
        $stmt->bind_param("s", $name);
        $stmt->execute();
        $msg = $stmt->affected_rows > 0 ? "ok:Location added successfully." : "error:Location already exists.";
    } else {
        $msg = "error:Location name cannot be empty.";
    }
    header("Location: locations.php?msg=" . urlencode($msg));
    exit;
}

// Delete location
if ($_SERVER["REQUEST_METHOD"] === "POST" && ($_POST["action"] ?? "") === "delete") {
    $lid = intval($_POST["location_id"] ?? 0);
    if ($lid) $conn->query("DELETE FROM locations WHERE location_id=$lid");
    header("Location: locations.php?msg=" . urlencode("ok:Location deleted."));
    exit;
}

$msg    = $_GET["msg"] ?? "";
$search = trim($_GET["search"] ?? "");
$where  = $search ? "WHERE location_name LIKE '%" . $conn->real_escape_string($search) . "%'" : "";
$locations = $conn->query("SELECT * FROM locations $where ORDER BY location_name ASC")->fetch_all(MYSQLI_ASSOC);

$page_title = "Manage Locations";
$active_nav = "locations";
include "layout.php";
?>

<?php if ($msg): [$type, $text] = explode(":", $msg, 2); ?>
    <div class="admin-alert <?= $type === 'ok' ? 'success' : 'error' ?>"><?= $type === 'ok' ? '✅' : '⚠️' ?> <?= htmlspecialchars($text) ?></div>
<?php endif; ?>

<div style="display:grid;grid-template-columns:320px 1fr;gap:20px;">

    <!-- Add Location -->
    <div class="section-card" style="height:fit-content;">
        <div class="section-head">
            <div class="section-title">➕ Add New Location</div>
        </div>
        <form method="POST" style="padding:20px;">
            <input type="hidden" name="action" value="add">
            <div style="margin-bottom:14px;">
                <label style="font-size:11px;font-weight:600;color:var(--muted);text-transform:uppercase;letter-spacing:.07em;display:block;margin-bottom:6px;">Location Name</label>
                <input class="admin-input" name="location_name" placeholder="e.g. CUET, Chittagong" style="width:100%;" required>
            </div>
            <button type="submit" class="act-btn btn-success" style="width:100%;padding:10px;justify-content:center;">➕ Add Location</button>
        </form>
        <div style="padding:0 20px 16px;font-size:12px;color:var(--muted);">
            Total locations: <strong style="color:var(--text)"><?= count($locations) ?></strong>
        </div>
    </div>

    <!-- Location List -->
    <div class="section-card">
        <form method="GET" style="display:flex;gap:10px;padding:16px 20px;border-bottom:1px solid var(--border);">
            <input class="admin-input" name="search" placeholder="Search locations..." value="<?= htmlspecialchars($search) ?>" style="flex:1;">
            <button type="submit" class="act-btn btn-info" style="padding:8px 16px;">🔍 Search</button>
            <a href="locations.php" class="act-btn btn-warn" style="padding:8px 16px;">✕ Clear</a>
        </form>

        <table class="admin-table">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Location Name</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($locations as $loc): ?>
                    <tr>
                        <td style="color:var(--muted)"><?= $loc["location_id"] ?></td>
                        <td>
                            <div style="display:flex;align-items:center;gap:8px;">
                                <span style="font-size:16px;">📍</span>
                                <strong><?= htmlspecialchars($loc["location_name"]) ?></strong>
                            </div>
                        </td>
                        <td>
                            <form method="POST" style="display:inline" onsubmit="return confirm('Delete this location?')">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="location_id" value="<?= $loc["location_id"] ?>">
                                <button class="act-btn btn-danger" type="submit">🗑 Delete</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (empty($locations)): ?>
                    <tr>
                        <td colspan="3" style="text-align:center;color:var(--muted);padding:30px;">No locations found.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

</div>
</div>
</body>

</html>