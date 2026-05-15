<?php
// No whitespace before this tag — critical for clean JSON output
ob_start(); // buffer any accidental output
include "db.php";
ob_clean(); // discard anything db.php may have printed

header("Content-Type: application/json");

$post_id = intval($_GET["post_id"] ?? 0);
if (!$post_id) {
    echo json_encode([]);
    exit;
}

$stmt = $conn->prepare(
    "SELECT c.comment_id, c.content, c.created_at, u.username
     FROM comments c
     JOIN users u ON c.user_id = u.user_id
     WHERE c.post_id = ?
     ORDER BY c.created_at ASC"
);

if (!$stmt) {
    echo json_encode(["error" => $conn->error]);
    exit;
}

$stmt->bind_param("i", $post_id);
$stmt->execute();
$rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

echo json_encode($rows);
