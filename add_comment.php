<?php
ob_start();
include "db.php";
ob_clean();

header("Content-Type: application/json");
requireLogin();

$post_id = intval($_POST["post_id"] ?? 0);
$content = trim($_POST["content"] ?? "");
$user_id = $_SESSION["user_id"];

if (!$post_id || $content === "") {
    echo json_encode(["ok" => false, "error" => "Missing fields"]);
    exit;
}

$stmt = $conn->prepare("INSERT INTO comments(post_id,user_id,content) VALUES(?,?,?)");
$stmt->bind_param("iis", $post_id, $user_id, $content);

if ($stmt->execute()) {
    $cid = $conn->insert_id;
    $q   = $conn->prepare(
        "SELECT c.comment_id, c.content, c.created_at, u.username
         FROM comments c JOIN users u ON c.user_id=u.user_id
         WHERE c.comment_id=?"
    );
    $q->bind_param("i", $cid);
    $q->execute();
    $row = $q->get_result()->fetch_assoc();
    echo json_encode(["ok" => true, "comment" => $row]);
} else {
    echo json_encode(["ok" => false, "error" => "DB error: " . $conn->error]);
}
