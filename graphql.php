<?php
// ══════════════════════════════════════════
//  CampusConnect — GraphQL Endpoint
//  URL: /campusconnect/graphql.php
//
//  Send POST request with JSON body:
//  { "query": "{ posts { post_id content username } }" }
//
//  Or visit graphql.php in browser for
//  the interactive GraphQL playground.
// ══════════════════════════════════════════

include "db.php";
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST, GET, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");

if ($_SERVER["REQUEST_METHOD"] === "OPTIONS") {
    http_response_code(200);
    exit;
}

// ── If browser GET request → show playground ──
if ($_SERVER["REQUEST_METHOD"] === "GET") {
    header("Content-Type: text/html");
    echo getPlayground();
    exit;
}

// ── Parse incoming GraphQL query ──
$raw   = file_get_contents("php://input");
$input = json_decode($raw, true);

if (!$input || empty($input["query"])) {
    echo json_encode(["errors" => [["message" => "No query provided"]]]);
    exit;
}

$query     = trim($input["query"]);
$variables = $input["variables"] ?? [];

// ── Simple GraphQL Parser & Executor ──
// Supports: query { ... } and mutation { ... }

try {
    $result = executeQuery($query, $variables, $conn);
    echo json_encode(["data" => $result], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
} catch (Exception $e) {
    echo json_encode(["errors" => [["message" => $e->getMessage()]]]);
}

// ══════════════════════════════════════════
//  QUERY EXECUTOR
// ══════════════════════════════════════════
function executeQuery(string $query, array $vars, mysqli $conn): array
{

    // Detect operation type
    $isQuery    = preg_match('/^\s*(?:query\b|{)/', $query);
    $isMutation = preg_match('/^\s*mutation\b/', $query);

    // Strip outer wrapper
    $body = preg_replace('/^\s*(?:query|mutation)\s*\w*\s*/', '', $query);
    $body = trim($body, " \t\n\r{}");

    $result = [];

    // ── posts ──────────────────────────────
    if (preg_match('/\bposts\b\s*(?:\(([^)]*)\))?\s*\{([^}]+)\}/s', $body, $m)) {
        $args   = parseArgs($m[1] ?? "", $vars);
        $fields = parseFields($m[2]);
        $result["posts"] = resolvePosts($conn, $fields, $args);
    }

    // ── post(id: X) ────────────────────────
    if (preg_match('/\bpost\s*\(([^)]+)\)\s*\{([^}]+)\}/s', $body, $m)) {
        $args   = parseArgs($m[1], $vars);
        $fields = parseFields($m[2]);
        $result["post"] = resolvePost($conn, $fields, $args);
    }

    // ── users ──────────────────────────────
    if (preg_match('/\busers\b\s*(?:\(([^)]*)\))?\s*\{([^}]+)\}/s', $body, $m)) {
        $args   = parseArgs($m[1] ?? "", $vars);
        $fields = parseFields($m[2]);
        $result["users"] = resolveUsers($conn, $fields, $args);
    }

    // ── user(id: X) ────────────────────────
    if (preg_match('/\buser\s*\(([^)]+)\)\s*\{([^}]+)\}/s', $body, $m)) {
        $args   = parseArgs($m[1], $vars);
        $fields = parseFields($m[2]);
        $result["user"] = resolveUser($conn, $fields, $args);
    }

    // ── comments(postId: X) ────────────────
    if (preg_match('/\bcomments\s*\(([^)]+)\)\s*\{([^}]+)\}/s', $body, $m)) {
        $args   = parseArgs($m[1], $vars);
        $fields = parseFields($m[2]);
        $result["comments"] = resolveComments($conn, $fields, $args);
    }

    // ── stats ──────────────────────────────
    if (preg_match('/\bstats\b\s*\{([^}]+)\}/s', $body, $m)) {
        $fields = parseFields($m[1]);
        $result["stats"] = resolveStats($conn, $fields);
    }

    // ── MUTATION: createPost ───────────────
    if ($isMutation && preg_match('/\bcreatePost\s*\(([^)]+)\)\s*\{([^}]+)\}/s', $body, $m)) {
        requireAuthGQL();
        $args   = parseArgs($m[1], $vars);
        $fields = parseFields($m[2]);
        $result["createPost"] = mutateCreatePost($conn, $args, $fields);
    }

    // ── MUTATION: addComment ───────────────
    if ($isMutation && preg_match('/\baddComment\s*\(([^)]+)\)\s*\{([^}]+)\}/s', $body, $m)) {
        requireAuthGQL();
        $args   = parseArgs($m[1], $vars);
        $fields = parseFields($m[2]);
        $result["addComment"] = mutateAddComment($conn, $args, $fields);
    }

    if (empty($result)) {
        throw new Exception("Unknown query field. Available: posts, post(id), users, user(id), comments(postId), stats, mutations: createPost, addComment");
    }

    return $result;
}

// ── Resolvers ──────────────────────────────

function resolvePosts(mysqli $conn, array $fields, array $args): array
{
    $limit  = isset($args["limit"])  ? intval($args["limit"])  : 10;
    $offset = isset($args["offset"]) ? intval($args["offset"]) : 0;
    $type   = isset($args["type"])   ? $conn->real_escape_string($args["type"]) : null;
    $where  = $type ? "WHERE p.post_type='$type'" : "";

    $rows = $conn->query(
        "SELECT p.post_id, p.content, p.post_type, p.image_path, p.event_date,
                p.youtube_url, p.location_text, p.created_at, u.username, u.user_id,
                (SELECT COUNT(*) FROM reactions r WHERE r.post_id=p.post_id AND r.reaction_type='like')    AS likes,
                (SELECT COUNT(*) FROM reactions r WHERE r.post_id=p.post_id AND r.reaction_type='dislike') AS dislikes,
                (SELECT ROUND(AVG(score),1) FROM ratings rt WHERE rt.post_id=p.post_id) AS avg_rating,
                (SELECT COUNT(*) FROM comments c WHERE c.post_id=p.post_id) AS comment_count
         FROM posts p JOIN users u ON p.user_id=u.user_id
         $where ORDER BY p.post_id DESC LIMIT $limit OFFSET $offset"
    )->fetch_all(MYSQLI_ASSOC);

    return array_map(fn($r) => filterFields($r, $fields), $rows);
}

function resolvePost(mysqli $conn, array $fields, array $args): ?array
{
    $id = intval($args["id"] ?? 0);
    if (!$id) throw new Exception("post requires id argument");

    $stmt = $conn->prepare(
        "SELECT p.post_id, p.content, p.post_type, p.image_path, p.event_date,
                p.youtube_url, p.location_text, p.created_at, u.username, u.user_id,
                (SELECT COUNT(*) FROM reactions r WHERE r.post_id=p.post_id AND r.reaction_type='like')    AS likes,
                (SELECT COUNT(*) FROM reactions r WHERE r.post_id=p.post_id AND r.reaction_type='dislike') AS dislikes,
                (SELECT ROUND(AVG(score),1) FROM ratings rt WHERE rt.post_id=p.post_id) AS avg_rating,
                (SELECT COUNT(*) FROM comments c WHERE c.post_id=p.post_id) AS comment_count
         FROM posts p JOIN users u ON p.user_id=u.user_id WHERE p.post_id=?"
    );
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    return $row ? filterFields($row, $fields) : null;
}

function resolveUsers(mysqli $conn, array $fields, array $args): array
{
    $limit = isset($args["limit"]) ? intval($args["limit"]) : 10;
    $rows  = $conn->query(
        "SELECT u.user_id, u.username, u.created_at,
                (SELECT COUNT(*) FROM posts    p WHERE p.user_id=u.user_id) AS post_count,
                (SELECT COUNT(*) FROM comments c WHERE c.user_id=u.user_id) AS comment_count
         FROM users u WHERE u.verified=1 ORDER BY u.user_id DESC LIMIT $limit"
    )->fetch_all(MYSQLI_ASSOC);
    return array_map(fn($r) => filterFields($r, $fields), $rows);
}

function resolveUser(mysqli $conn, array $fields, array $args): ?array
{
    $id = intval($args["id"] ?? 0);
    if (!$id) throw new Exception("user requires id argument");

    $stmt = $conn->prepare(
        "SELECT u.user_id, u.username, u.created_at,
                (SELECT COUNT(*) FROM posts    p WHERE p.user_id=u.user_id) AS post_count,
                (SELECT COUNT(*) FROM comments c WHERE c.user_id=u.user_id) AS comment_count
         FROM users u WHERE u.user_id=? AND u.verified=1"
    );
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    return $row ? filterFields($row, $fields) : null;
}

function resolveComments(mysqli $conn, array $fields, array $args): array
{
    $post_id = intval($args["postId"] ?? $args["post_id"] ?? 0);
    if (!$post_id) throw new Exception("comments requires postId argument");

    $stmt = $conn->prepare(
        "SELECT c.comment_id, c.content, c.created_at, u.username, u.user_id
         FROM comments c JOIN users u ON c.user_id=u.user_id
         WHERE c.post_id=? ORDER BY c.created_at ASC"
    );
    $stmt->bind_param("i", $post_id);
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    return array_map(fn($r) => filterFields($r, $fields), $rows);
}

function resolveStats(mysqli $conn, array $fields): array
{
    $data = [
        "total_users"     => (int)$conn->query("SELECT COUNT(*) AS c FROM users WHERE verified=1")->fetch_assoc()["c"],
        "total_posts"     => (int)$conn->query("SELECT COUNT(*) AS c FROM posts")->fetch_assoc()["c"],
        "total_comments"  => (int)$conn->query("SELECT COUNT(*) AS c FROM comments")->fetch_assoc()["c"],
        "total_reactions" => (int)$conn->query("SELECT COUNT(*) AS c FROM reactions")->fetch_assoc()["c"],
        "total_ratings"   => (int)$conn->query("SELECT COUNT(*) AS c FROM ratings")->fetch_assoc()["c"],
    ];
    return filterFields($data, $fields);
}

function mutateCreatePost(mysqli $conn, array $args, array $fields): array
{
    $content   = trim($args["content"] ?? "");
    $post_type = $args["post_type"] ?? "general";
    if (!$content) throw new Exception("content is required");

    $uid  = $_SESSION["user_id"];
    $stmt = $conn->prepare("INSERT INTO posts(user_id,content,post_type) VALUES(?,?,?)");
    $stmt->bind_param("iss", $uid, $content, $post_type);
    $stmt->execute();
    $new_id = $conn->insert_id;

    return ["post_id" => $new_id, "content" => $content, "post_type" => $post_type, "message" => "Post created"];
}

function mutateAddComment(mysqli $conn, array $args, array $fields): array
{
    $post_id = intval($args["postId"] ?? 0);
    $content = trim($args["content"] ?? "");
    if (!$post_id || !$content) throw new Exception("postId and content are required");

    $uid  = $_SESSION["user_id"];
    $stmt = $conn->prepare("INSERT INTO comments(post_id,user_id,content) VALUES(?,?,?)");
    $stmt->bind_param("iis", $post_id, $uid, $content);
    $stmt->execute();

    return ["comment_id" => $conn->insert_id, "content" => $content, "message" => "Comment added"];
}

// ── Utility Functions ──────────────────────

function parseFields(string $fieldStr): array
{
    preg_match_all('/\b(\w+)\b/', $fieldStr, $m);
    return $m[1] ?? [];
}

function parseArgs(string $argStr, array $vars): array
{
    $args = [];
    preg_match_all('/(\w+)\s*:\s*(?:\$(\w+)|"([^"]*)"|(\d+)|(\w+))/', $argStr, $m, PREG_SET_ORDER);
    foreach ($m as $match) {
        $key = $match[1];
        if ($match[2]) $args[$key] = $vars[$match[2]] ?? null;     // variable
        elseif ($match[3] !== '') $args[$key] = $match[3];          // string
        elseif ($match[4] !== '') $args[$key] = intval($match[4]);  // int
        else $args[$key] = $match[5];                               // identifier
    }
    return $args;
}

function filterFields(array $row, array $fields): array
{
    if (empty($fields)) return $row;
    return array_intersect_key($row, array_flip($fields));
}

function requireAuthGQL(): void
{
    if (empty($_SESSION["user_id"])) throw new Exception("Authentication required for mutations.");
}

// ══════════════════════════════════════════
//  GRAPHQL PLAYGROUND (browser UI)
// ══════════════════════════════════════════
function getPlayground(): string
{
    return <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>CampusConnect — GraphQL Playground</title>
<link href="https://fonts.googleapis.com/css2?family=Syne:wght@700;800&family=DM+Sans:wght@400;500&family=DM+Mono:wght@400;500&display=swap" rel="stylesheet">
<style>
:root { --bg:#080d1a; --surface:#0e1628; --card:rgba(255,255,255,0.04); --border:rgba(255,255,255,0.08); --accent:#3b8ef3; --accent2:#7c3aed; --text:#f0f4ff; --muted:#8a9bbf; --success:#22c55e; --error:#ef4444; }
* { box-sizing:border-box; margin:0; padding:0; }
body { font-family:'DM Sans',sans-serif; background:var(--bg); color:var(--text); height:100vh; display:flex; flex-direction:column; }
.header { background:rgba(8,13,26,0.95); border-bottom:1px solid var(--border); padding:14px 24px; display:flex; align-items:center; justify-content:space-between; }
.header h1 { font-family:'Syne',sans-serif; font-size:18px; background:linear-gradient(135deg,var(--text),var(--accent)); -webkit-background-clip:text; -webkit-text-fill-color:transparent; background-clip:text; }
.badge { background:rgba(124,58,237,0.2); color:#a78bfa; border:1px solid rgba(124,58,237,0.3); border-radius:99px; padding:3px 10px; font-size:12px; }
.back { color:var(--muted); font-size:13px; text-decoration:none; }
.back:hover { color:var(--accent); }
.playground { display:grid; grid-template-columns:1fr 1fr; gap:0; flex:1; overflow:hidden; }
.pane { display:flex; flex-direction:column; }
.pane-header { background:var(--surface); border-bottom:1px solid var(--border); padding:10px 16px; font-size:12px; font-weight:600; letter-spacing:.08em; text-transform:uppercase; color:var(--muted); display:flex; align-items:center; justify-content:space-between; }
.pane:first-child { border-right:1px solid var(--border); }
textarea, #output { flex:1; background:transparent; border:none; color:var(--text); font-family:'DM Mono',monospace; font-size:13px; padding:16px; resize:none; line-height:1.7; outline:none; overflow-y:auto; white-space:pre-wrap; }
#output { color:#a5f3fc; }
.run-btn { background:linear-gradient(135deg,var(--accent),#2563eb); border:none; border-radius:8px; color:#fff; padding:8px 20px; font-size:13px; font-weight:600; cursor:pointer; font-family:'DM Sans',sans-serif; }
.run-btn:hover { opacity:.9; }
.examples { display:flex; gap:6px; flex-wrap:wrap; padding:10px 16px; border-top:1px solid var(--border); background:var(--surface); }
.ex-btn { background:rgba(255,255,255,0.05); border:1px solid var(--border); border-radius:6px; color:var(--muted); padding:4px 10px; font-size:11px; cursor:pointer; transition:all .15s; }
.ex-btn:hover { border-color:var(--accent); color:var(--accent); }
</style>
</head>
<body>
<div class="header">
  <h1>⚡ CampusConnect GraphQL Playground</h1>
  <div style="display:flex;align-items:center;gap:12px;">
    <span class="badge">GraphQL API</span>
    <a href="home.php" class="back">← Back to App</a>
  </div>
</div>

<div class="playground">
  <div class="pane">
    <div class="pane-header">
      <span>Query Editor</span>
      <button class="run-btn" onclick="runQuery()">▶ Run Query</button>
    </div>
    <textarea id="query">{
  posts(limit: 5) {
    post_id
    username
    content
    post_type
    likes
    dislikes
    avg_rating
    created_at
  }
}</textarea>
    <div class="examples">
      <span style="font-size:11px;color:var(--muted);align-self:center;">Examples:</span>
      <button class="ex-btn" onclick="setQuery('posts')">📢 All Posts</button>
      <button class="ex-btn" onclick="setQuery('post')">🔍 Single Post</button>
      <button class="ex-btn" onclick="setQuery('users')">👥 Users</button>
      <button class="ex-btn" onclick="setQuery('comments')">💬 Comments</button>
      <button class="ex-btn" onclick="setQuery('stats')">📊 Stats</button>
      <button class="ex-btn" onclick="setQuery('events')">📅 Events only</button>
    </div>
  </div>

  <div class="pane">
    <div class="pane-header"><span>Response</span></div>
    <div id="output">// Response will appear here after running a query...</div>
  </div>
</div>

<script>
const queries = {
  posts: `{
  posts(limit: 5) {
    post_id
    username
    content
    post_type
    likes
    dislikes
    avg_rating
    created_at
  }
}`,
  post: `{
  post(id: 1) {
    post_id
    username
    content
    post_type
    likes
    dislikes
    avg_rating
    comment_count
  }
}`,
  users: `{
  users(limit: 5) {
    user_id
    username
    post_count
    comment_count
    created_at
  }
}`,
  comments: `{
  comments(postId: 1) {
    comment_id
    username
    content
    created_at
  }
}`,
  stats: `{
  stats {
    total_users
    total_posts
    total_comments
    total_reactions
    total_ratings
  }
}`,
  events: `{
  posts(type: "event", limit: 5) {
    post_id
    username
    content
    event_date
    location_text
  }
}`
};

function setQuery(key) {
  document.getElementById("query").value = queries[key];
}

async function runQuery() {
  const q = document.getElementById("query").value.trim();
  const out = document.getElementById("output");
  out.textContent = "// Running...";
  try {
    const res  = await fetch("graphql.php", {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify({ query: q })
    });
    const data = await res.json();
    out.textContent = JSON.stringify(data, null, 2);
  } catch(e) {
    out.textContent = "// Error: " + e.message;
  }
}

// Run on Ctrl+Enter
document.getElementById("query").addEventListener("keydown", e => {
  if (e.ctrlKey && e.key === "Enter") runQuery();
});
</script>
</body>
</html>
HTML;
}
