<?php
// ══════════════════════════════════════════
//  CampusConnect — Database Configuration
// ══════════════════════════════════════════

// ────────────────────────────────────────
//  STEP 1: Choose your environment
//  Set to "local" for XAMPP
//  Set to "live"  when deploying online
// ────────────────────────────────────────
$environment = "local"; // change to "live" when deploying


// ────────────────────────────────────────
//  STEP 2: Local XAMPP credentials
//  No need to change these for XAMPP
// ────────────────────────────────────────
$local = [
    "host" => "localhost",
    "user" => "root",
    "pass" => "",             // XAMPP default is empty password
    "db"   => "campusconnect"
];


// ────────────────────────────────────────
//  STEP 3: Live server credentials
//  Fill these when deploying online
//
//  HOW TO GET THESE:
//  1. Login to your hosting (infinityfree etc)
//  2. Go to Control Panel → MySQL Databases
//  3. Create database and copy details below
// ────────────────────────────────────────
$live = [
    "host" => "sql.infinityfree.com",   // paste your host here
    "user" => "if0_xxxxxxxx",           // paste your username here
    "pass" => "your_password",          // paste your password here
    "db"   => "if0_xxxxxxxx_campus",    // paste your database name here
];


// ── Auto-select credentials ──
$config = ($environment === "live") ? $live : $local;

// ── Connect ──
$conn = new mysqli(
    $config["host"],
    $config["user"],
    $config["pass"],
    $config["db"]
);

if ($conn->connect_error) {
    http_response_code(500);
    die("Database connection failed: " . $conn->connect_error);
}

$conn->set_charset("utf8mb4");

// ── Start session ──
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ── Helper: escape strings ──
function esc(mysqli $conn, string $val): string
{
    return $conn->real_escape_string($val);
}

// ── Helper: redirect to login if not logged in ──
function requireLogin(): void
{
    if (empty($_SESSION["user_id"])) {
        header("Location: login.php");
        exit;
    }
}

// ── Helper: redirect to admin_login if not admin ──
//    Works from both root AND admin/ subfolder
function requireAdmin(): void
{
    if (empty($_SESSION["user_id"]) || ($_SESSION["role"] ?? "") !== "admin") {
        // Detect if we're inside the admin/ subfolder
        $script = $_SERVER["SCRIPT_FILENAME"] ?? "";
        if (strpos($script, DIRECTORY_SEPARATOR . "admin" . DIRECTORY_SEPARATOR) !== false) {
            header("Location: ../admin_login.php");
        } else {
            header("Location: admin_login.php");
        }
        exit;
    }
}
