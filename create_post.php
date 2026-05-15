<?php
include "db.php";
requireLogin();

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: home.php");
    exit;
}

$content   = trim($_POST["content"] ?? "");
$date      = $_POST["event_date"] ?? null;
$yt        = trim($_POST["youtube_url"] ?? "");
$loc       = trim($_POST["location_text"] ?? "");
$post_type = $_POST["post_type"] ?? "general";

if (empty($content)) {
    header("Location: home.php?error=empty_post");
    exit;
}

$date      = ($date && $date !== "") ? $date : null;
$yt        = $yt !== "" ? $yt : null;
$loc       = $loc !== "" ? $loc : null;
$post_type = in_array($post_type, ["general", "event", "marketplace", "study_group"]) ? $post_type : "general";

// ── Handle image upload ──
$image_path = null;
if (!empty($_FILES["image"]["name"]) && $_FILES["image"]["error"] === UPLOAD_ERR_OK) {

    $allowed = ["image/jpeg", "image/png", "image/gif", "image/webp"];
    $finfo   = finfo_open(FILEINFO_MIME_TYPE);
    $mime    = finfo_file($finfo, $_FILES["image"]["tmp_name"]);
    finfo_close($finfo);

    if (!in_array($mime, $allowed)) {
        header("Location: home.php?error=invalid_image");
        exit;
    }

    // Auto-create uploads/ folder if it doesn't exist
    $upload_dir = __DIR__ . DIRECTORY_SEPARATOR . "uploads" . DIRECTORY_SEPARATOR;
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0755, true);
    }

    $ext      = strtolower(pathinfo($_FILES["image"]["name"], PATHINFO_EXTENSION));
    $filename = "img_" . uniqid("", true) . "." . $ext;
    $dest     = $upload_dir . $filename;

    if (move_uploaded_file($_FILES["image"]["tmp_name"], $dest)) {
        $image_path = "uploads/" . $filename;
    }
}

$uid  = $_SESSION["user_id"];
$stmt = $conn->prepare(
    "INSERT INTO posts(user_id,content,image_path,event_date,youtube_url,location_text,post_type)
     VALUES(?,?,?,?,?,?,?)"
);
$stmt->bind_param("issssss", $uid, $content, $image_path, $date, $yt, $loc, $post_type);
$stmt->execute();

header("Location: home.php");
exit;
