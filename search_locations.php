<?php
include "db.php";
header("Content-Type: application/json");

$q = trim($_GET["q"] ?? "");
if (strlen($q) < 1) {
    echo json_encode([]);
    exit;
}

$like = "%" . $q . "%";
$stmt = $conn->prepare("SELECT location_name FROM locations WHERE location_name LIKE ? LIMIT 6");
$stmt->bind_param("s", $like);
$stmt->execute();
$rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

echo json_encode(array_column($rows, "location_name"));
