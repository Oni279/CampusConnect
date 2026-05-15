<?php
// ══════════════════════════════════════════
//  CampusConnect — RESTful API
//  Base URL: /campusconnect/api.php
//
//  ENDPOINTS:
//  GET    api.php?resource=posts               — list posts (paginated)
//  GET    api.php?resource=posts&id={id}       — single post
//  POST   api.php?resource=posts               — create post (auth)
//  DELETE api.php?resource=posts&id={id}       — delete post (auth)
//
//  GET    api.php?resource=comments&id={postId} — list comments
//  POST   api.php?resource=comments             — add comment (auth)
//
//  GET    api.php?resource=users&id={id}       — user profile
//
//  POST   api.php?resource=reactions           — like/dislike (auth)
//  POST   api.php?resource=ratings             — rate post (auth)
//
//  POST   api.php?resource=auth&action=login   — login
//  POST   api.php?resource=auth&action=logout  — logout
// ══════════════════════════════════════════

include "db.php";

// ── CORS & Headers ─────────────────────────
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, DELETE, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");

if ($_SERVER["REQUEST_METHOD"] === "OPTIONS") {
    http_response_code(200);
    exit;
}

// ── Helper Functions ───────────────────────
function respond(int $code, array $data): void
{
    http_response_code($code);
    echo json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    exit;
}

function success(array $data, int $code = 200): void
{
    respond($code, array_merge(["success" => true], $data));
}

function fail(string $message, int $code = 400): void
{
    respond($code, ["success" => false, "error" => $message]);
}

function requireAuth(): void
{
    if (empty($_SESSION["user_id"])) fail("Authentication required.", 401);
}

function body(): array
{
    $raw = file_get_contents("php://input");
    $json = $raw ? json_decode($raw, true) : null;
    return is_array($json) ? $json : $_POST;
}

// ── Route Parameters ───────────────────────
$method   = $_SERVER["REQUEST_METHOD"];
$resource = trim($_GET["resource"] ?? "");
$id       = isset($_GET["id"]) ? intval($_GET["id"]) : null;
$action   = trim($_GET["action"] ?? "");

if (!$resource) {
    success([
        "message" => "CampusConnect REST API v1.0",
        "endpoints" => [
            "GET  api.php?resource=posts"                        => "List posts",
            "GET  api.php?resource=posts&id={id}"               => "Get single post",
            "POST api.php?resource=posts"                        => "Create post (auth)",
            "DELETE api.php?resource=posts&id={id}"             => "Delete post (auth)",
            "GET  api.php?resource=comments&id={postId}"        => "Get comments",
            "POST api.php?resource=comments"                     => "Add comment (auth)",
            "GET  api.php?resource=users&id={id}"               => "Get user profile",
            "POST api.php?resource=reactions"                    => "Like/dislike (auth)",
            "POST api.php?resource=ratings"                      => "Rate post (auth)",
            "POST api.php?resource=auth&action=login"           => "Login",
            "POST api.php?resource=auth&action=logout"          => "Logout",
        ]
    ]);
}

// ══════════════════════════════════════════
//  AUTH
// ══════════════════════════════════════════
if ($resource === "auth") {

    // POST — Login
    if ($method === "POST" && $action === "login") {
        $b        = body();
        $username = trim($b["username"] ?? "");
        $password = $b["password"] ?? "";

        if (!$username || !$password) fail("Username and password required.");

        $stmt = $conn->prepare("SELECT user_id, username, password, verified FROM users WHERE username=?");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();

        if (!$user || !password_verify($password, $user["password"]))
            fail("Invalid credentials.", 401);
        if (!$user["verified"])
            fail("Account not verified.", 403);

        session_regenerate_id(true);
        $_SESSION["user_id"]  = $user["user_id"];
        $_SESSION["username"] = $user["username"];

        success([
            "message" => "Login successful",
            "user"    => ["user_id" => $user["user_id"], "username" => $user["username"]]
        ]);
    }

    // POST — Logout
    if ($method === "POST" && $action === "logout") {
        requireAuth();
        session_destroy();
        success(["message" => "Logged out successfully"]);
    }

    fail("Unknown auth action. Use ?action=login or ?action=logout", 404);
}

// ══════════════════════════════════════════
//  POSTS
// ══════════════════════════════════════════
if ($resource === "posts") {

    // GET all posts
    if ($method === "GET" && !$id) {
        $page     = max(1, intval($_GET["page"] ?? 1));
        $per_page = min(20, max(1, intval($_GET["per_page"] ?? 5)));
        $offset   = ($page - 1) * $per_page;
        $type     = $_GET["type"] ?? "all";
        $allowed  = ["all", "general", "event", "marketplace", "study_group"];
        $where    = (in_array($type, $allowed) && $type !== "all")
            ? "WHERE p.post_type='" . esc($conn, $type) . "'" : "";

        $total = $conn->query("SELECT COUNT(*) AS c FROM posts p $where")->fetch_assoc()["c"];
        $rows  = $conn->query(
            "SELECT p.post_id, p.content, p.image_path, p.event_date,
                    p.youtube_url, p.location_text, p.post_type, p.created_at,
                    u.user_id, u.username,
                    (SELECT COUNT(*) FROM reactions r WHERE r.post_id=p.post_id AND r.reaction_type='like')    AS likes,
                    (SELECT COUNT(*) FROM reactions r WHERE r.post_id=p.post_id AND r.reaction_type='dislike') AS dislikes,
                    (SELECT ROUND(AVG(score),1) FROM ratings rt WHERE rt.post_id=p.post_id) AS avg_rating,
                    (SELECT COUNT(*) FROM comments c WHERE c.post_id=p.post_id) AS comment_count
             FROM posts p JOIN users u ON p.user_id=u.user_id
             $where ORDER BY p.post_id DESC
             LIMIT $per_page OFFSET $offset"
        )->fetch_all(MYSQLI_ASSOC);

        success([
            "data"       => $rows,
            "pagination" => [
                "page"        => $page,
                "per_page"    => $per_page,
                "total"       => intval($total),
                "total_pages" => (int)ceil($total / $per_page)
            ]
        ]);
    }

    // GET single post
    if ($method === "GET" && $id) {
        $stmt = $conn->prepare(
            "SELECT p.*, u.username,
                    (SELECT COUNT(*) FROM reactions r WHERE r.post_id=p.post_id AND r.reaction_type='like')    AS likes,
                    (SELECT COUNT(*) FROM reactions r WHERE r.post_id=p.post_id AND r.reaction_type='dislike') AS dislikes,
                    (SELECT ROUND(AVG(score),1) FROM ratings rt WHERE rt.post_id=p.post_id) AS avg_rating,
                    (SELECT COUNT(*) FROM comments c WHERE c.post_id=p.post_id) AS comment_count
             FROM posts p JOIN users u ON p.user_id=u.user_id WHERE p.post_id=?"
        );
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $post = $stmt->get_result()->fetch_assoc();
        if (!$post) fail("Post not found.", 404);
        success(["data" => $post]);
    }

    // POST create post
    if ($method === "POST") {
        requireAuth();
        $b         = body();
        $content   = trim($b["content"] ?? "");
        $post_type = $b["post_type"] ?? "general";
        $event_date = $b["event_date"] ?? null;
        $youtube   = $b["youtube_url"] ?? null;
        $location  = $b["location_text"] ?? null;

        if (!$content) fail("content is required.");
        $allowed_types = ["general", "event", "marketplace", "study_group"];
        if (!in_array($post_type, $allowed_types)) $post_type = "general";

        $uid  = $_SESSION["user_id"];
        $stmt = $conn->prepare(
            "INSERT INTO posts(user_id,content,post_type,event_date,youtube_url,location_text)
             VALUES(?,?,?,?,?,?)"
        );
        $stmt->bind_param("isssss", $uid, $content, $post_type, $event_date, $youtube, $location);
        if (!$stmt->execute()) fail("Failed to create post.", 500);

        success(["message" => "Post created successfully", "post_id" => $conn->insert_id], 201);
    }

    // DELETE post
    if ($method === "DELETE" && $id) {
        requireAuth();
        $uid = $_SESSION["user_id"];

        $chk = $conn->prepare("SELECT user_id FROM posts WHERE post_id=?");
        $chk->bind_param("i", $id);
        $chk->execute();
        $post = $chk->get_result()->fetch_assoc();

        if (!$post)                   fail("Post not found.", 404);
        if ($post["user_id"] != $uid) fail("You can only delete your own posts.", 403);

        $del = $conn->prepare("DELETE FROM posts WHERE post_id=?");
        $del->bind_param("i", $id);
        $del->execute();
        success(["message" => "Post deleted successfully"]);
    }
}

// ══════════════════════════════════════════
//  COMMENTS
// ══════════════════════════════════════════
if ($resource === "comments") {

    // GET comments for a post
    if ($method === "GET" && $id) {
        $stmt = $conn->prepare(
            "SELECT c.comment_id, c.content, c.created_at, u.username
             FROM comments c JOIN users u ON c.user_id=u.user_id
             WHERE c.post_id=? ORDER BY c.created_at ASC"
        );
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        success(["data" => $rows, "total" => count($rows)]);
    }

    // POST add comment
    if ($method === "POST") {
        requireAuth();
        $b       = body();
        $post_id = intval($b["post_id"] ?? 0);
        $content = trim($b["content"] ?? "");
        $uid     = $_SESSION["user_id"];

        if (!$post_id || !$content) fail("post_id and content are required.");

        $stmt = $conn->prepare("INSERT INTO comments(post_id,user_id,content) VALUES(?,?,?)");
        $stmt->bind_param("iis", $post_id, $uid, $content);
        if (!$stmt->execute()) fail("Failed to add comment.", 500);

        success(["message" => "Comment added", "comment_id" => $conn->insert_id], 201);
    }
}

// ══════════════════════════════════════════
//  USERS
// ══════════════════════════════════════════
if ($resource === "users" && $id) {
    if ($method === "GET") {
        $stmt = $conn->prepare(
            "SELECT user_id, username, created_at,
                    (SELECT COUNT(*) FROM posts    WHERE user_id=u.user_id) AS post_count,
                    (SELECT COUNT(*) FROM comments WHERE user_id=u.user_id) AS comment_count
             FROM users u WHERE user_id=? AND verified=1"
        );
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();
        if (!$user) fail("User not found.", 404);
        success(["data" => $user]);
    }
}

// ══════════════════════════════════════════
//  REACTIONS
// ══════════════════════════════════════════
if ($resource === "reactions" && $method === "POST") {
    requireAuth();
    $b       = body();
    $post_id = intval($b["post_id"] ?? 0);
    $type    = $b["type"] ?? "";
    $uid     = $_SESSION["user_id"];

    if (!$post_id || !in_array($type, ["like", "dislike"]))
        fail("post_id and type (like or dislike) are required.");

    $chk = $conn->prepare("SELECT reaction_id, reaction_type FROM reactions WHERE post_id=? AND user_id=?");
    $chk->bind_param("ii", $post_id, $uid);
    $chk->execute();
    $existing = $chk->get_result()->fetch_assoc();

    if ($existing) {
        if ($existing["reaction_type"] === $type) {
            $conn->prepare("DELETE FROM reactions WHERE reaction_id=?")->bind_param("i", $existing["reaction_id"]);
            $conn->prepare("DELETE FROM reactions WHERE reaction_id=?")->execute();
            // simpler:
            $conn->query("DELETE FROM reactions WHERE reaction_id={$existing['reaction_id']}");
            $action = "removed";
        } else {
            $conn->query("UPDATE reactions SET reaction_type='$type' WHERE reaction_id={$existing['reaction_id']}");
            $action = "switched";
        }
    } else {
        $ins = $conn->prepare("INSERT INTO reactions(post_id,user_id,reaction_type) VALUES(?,?,?)");
        $ins->bind_param("iis", $post_id, $uid, $type);
        $ins->execute();
        $action = "added";
    }

    $row = $conn->query(
        "SELECT SUM(reaction_type='like') AS likes, SUM(reaction_type='dislike') AS dislikes
         FROM reactions WHERE post_id=$post_id"
    )->fetch_assoc();

    success(["action" => $action, "likes" => intval($row["likes"]), "dislikes" => intval($row["dislikes"])]);
}

// ══════════════════════════════════════════
//  RATINGS
// ══════════════════════════════════════════
if ($resource === "ratings" && $method === "POST") {
    requireAuth();
    $b       = body();
    $post_id = intval($b["post_id"] ?? 0);
    $score   = intval($b["score"] ?? 0);
    $uid     = $_SESSION["user_id"];

    if (!$post_id || $score < 1 || $score > 5)
        fail("post_id and score (1-5) are required.");

    $stmt = $conn->prepare(
        "INSERT INTO ratings(post_id,user_id,score) VALUES(?,?,?)
         ON DUPLICATE KEY UPDATE score=VALUES(score)"
    );
    $stmt->bind_param("iii", $post_id, $uid, $score);
    $stmt->execute();

    $row = $conn->query(
        "SELECT ROUND(AVG(score),1) AS avg, COUNT(*) AS total FROM ratings WHERE post_id=$post_id"
    )->fetch_assoc();

    success(["message" => "Rating saved", "avg_score" => floatval($row["avg"]), "total" => intval($row["total"])]);
}

// ── 404 Fallback ───────────────────────────
fail("Endpoint '$resource' not found. Visit api.php for available endpoints.", 404);
