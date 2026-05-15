<?php
ob_start();
include "db.php";
ob_clean();
requireLogin();

header("Content-Type: application/json");

$uid    = $_SESSION["user_id"];
$action = $_POST["action"] ?? "";

function uploadImage(string $field, string $prefix): ?string {
    if (empty($_FILES[$field]["name"]) || $_FILES[$field]["error"] !== UPLOAD_ERR_OK) return null;
    $allowed = ["image/jpeg","image/png","image/gif","image/webp"];
    $finfo   = finfo_open(FILEINFO_MIME_TYPE);
    $mime    = finfo_file($finfo, $_FILES[$field]["tmp_name"]);
    finfo_close($finfo);
    if (!in_array($mime, $allowed)) return null;
    $upload_dir = __DIR__ . DIRECTORY_SEPARATOR . "uploads" . DIRECTORY_SEPARATOR;
    if (!is_dir($upload_dir)) mkdir($upload_dir, 0755, true);
    $ext  = strtolower(pathinfo($_FILES[$field]["name"], PATHINFO_EXTENSION));
    $name = $prefix . "_" . uniqid("", true) . "." . $ext;
    if (move_uploaded_file($_FILES[$field]["tmp_name"], $upload_dir . $name)) {
        return "uploads/" . $name;
    }
    return null;
}

if ($action === "update_info") {
    $bio        = trim($_POST["bio"]        ?? "");
    $department = trim($_POST["department"] ?? "");
    $student_id = trim($_POST["student_id"] ?? "");
    $phone      = trim($_POST["phone"]      ?? "");
    $website    = trim($_POST["website"]    ?? "");
    $location   = trim($_POST["location"]   ?? "");

    $stmt = $conn->prepare(
        "UPDATE users SET bio=?, department=?, student_id=?, phone=?, website=?, location=? WHERE user_id=?"
    );
    $stmt->bind_param("ssssssi", $bio, $department, $student_id, $phone, $website, $location, $uid);
    echo json_encode(["ok" => $stmt->execute(), "error" => $conn->error]);
    exit;
}

if ($action === "upload_avatar") {
    $path = uploadImage("avatar", "avatar");
    if (!$path) { echo json_encode(["ok"=>false,"error"=>"Invalid image"]); exit; }
    $old = $conn->query("SELECT avatar FROM users WHERE user_id=$uid")->fetch_assoc()["avatar"] ?? null;
    if ($old && file_exists(__DIR__."/".$old)) @unlink(__DIR__."/".$old);
    $stmt = $conn->prepare("UPDATE users SET avatar=? WHERE user_id=?");
    $stmt->bind_param("si", $path, $uid);
    $stmt->execute();
    echo json_encode(["ok"=>true,"path"=>$path]);
    exit;
}

if ($action === "upload_cover") {
    $path = uploadImage("cover", "cover");
    if (!$path) { echo json_encode(["ok"=>false,"error"=>"Invalid image"]); exit; }
    $old = $conn->query("SELECT cover_photo FROM users WHERE user_id=$uid")->fetch_assoc()["cover_photo"] ?? null;
    if ($old && file_exists(__DIR__."/".$old)) @unlink(__DIR__."/".$old);
    $stmt = $conn->prepare("UPDATE users SET cover_photo=? WHERE user_id=?");
    $stmt->bind_param("si", $path, $uid);
    $stmt->execute();
    echo json_encode(["ok"=>true,"path"=>$path]);
    exit;
}

echo json_encode(["ok"=>false,"error"=>"Unknown action"]);