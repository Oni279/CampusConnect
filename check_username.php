<?php
include "db.php";
header("Content-Type: application/json");

$username = trim($_GET["username"] ?? "");

if (strlen($username) < 3) {
    echo json_encode(["exists" => false, "error" => "Too short"]);
    exit;
}

$stmt = $conn->prepare("SELECT user_id FROM users WHERE username=?");
$stmt->bind_param("s", $username);
$stmt->execute();
$stmt->store_result();

echo json_encode(["exists" => $stmt->num_rows > 0]);
