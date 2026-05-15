<?php
include "db.php";
header("Content-Type: application/json");
requireLogin();

$post_id = intval($_POST["post_id"] ?? 0);
$score   = intval($_POST["score"] ?? 0);
$user_id = $_SESSION["user_id"];

if (!$post_id || $score < 1 || $score > 5) {
    echo json_encode(["ok" => false, "error" => "Invalid input"]);
    exit;
}

// INSERT or UPDATE (one rating per user per post)
$stmt = $conn->prepare(
    "INSERT INTO ratings(post_id,user_id,score) VALUES(?,?,?)
     ON DUPLICATE KEY UPDATE score=VALUES(score)"
);
$stmt->bind_param("iii", $post_id, $user_id, $score);
$stmt->execute();

// Recalculate average
$avg = $conn->prepare("SELECT AVG(score) AS avg_score, COUNT(*) AS total FROM ratings WHERE post_id=?");
$avg->bind_param("i", $post_id);
$avg->execute();
$row = $avg->get_result()->fetch_assoc();

echo json_encode([
    "ok"        => true,
    "avg"       => round(floatval($row["avg_score"]), 1),
    "total"     => intval($row["total"]),
]);
