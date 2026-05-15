<?php
include "db.php";
header("Content-Type: application/json");
requireLogin();

$post_id = intval($_POST["post_id"] ?? 0);
$type    = $_POST["type"] ?? "";
$user_id = $_SESSION["user_id"];

if (!$post_id || !in_array($type, ["like", "dislike"])) {
    echo json_encode(["ok" => false, "error" => "Invalid input"]);
    exit;
}

// Check if reaction already exists
$chk = $conn->prepare("SELECT reaction_id, reaction_type FROM reactions WHERE post_id=? AND user_id=?");
$chk->bind_param("ii", $post_id, $user_id);
$chk->execute();
$existing = $chk->get_result()->fetch_assoc();

if ($existing) {
    if ($existing["reaction_type"] === $type) {
        // Same reaction -> toggle off (remove)
        $del = $conn->prepare("DELETE FROM reactions WHERE reaction_id=?");
        $del->bind_param("i", $existing["reaction_id"]);
        $del->execute();
    } else {
        // Different reaction -> switch
        $upd = $conn->prepare("UPDATE reactions SET reaction_type=? WHERE reaction_id=?");
        $upd->bind_param("si", $type, $existing["reaction_id"]);
        $upd->execute();
    }
} else {
    // New reaction
    $ins = $conn->prepare("INSERT INTO reactions(post_id,user_id,reaction_type) VALUES(?,?,?)");
    $ins->bind_param("iis", $post_id, $user_id, $type);
    $ins->execute();
}

// Return updated counts
$counts = $conn->prepare(
    "SELECT
        SUM(reaction_type='like')    AS likes,
        SUM(reaction_type='dislike') AS dislikes
     FROM reactions WHERE post_id=?"
);
$counts->bind_param("i", $post_id);
$counts->execute();
$row = $counts->get_result()->fetch_assoc();

echo json_encode([
    "ok"       => true,
    "likes"    => intval($row["likes"]),
    "dislikes" => intval($row["dislikes"]),
]);
