<?php
include "db.php";
requireLogin();

$profile_id = intval($_GET["id"] ?? $_SESSION["user_id"]);
if (!$profile_id) {
  header("Location: home.php");
  exit;
}

$stmt = $conn->prepare(
  "SELECT user_id, username, email, created_at,
            avatar, cover_photo, bio, department, student_id, phone, website, location
     FROM users WHERE user_id=? AND verified=1"
);
$stmt->bind_param("i", $profile_id);
$stmt->execute();
$profile = $stmt->get_result()->fetch_assoc();
if (!$profile) {
  header("Location: home.php");
  exit;
}

$is_own = ($_SESSION["user_id"] == $profile_id);

$post_count    = (int)$conn->query("SELECT COUNT(*) AS c FROM posts    WHERE user_id=$profile_id")->fetch_assoc()["c"];
$comment_count = (int)$conn->query("SELECT COUNT(*) AS c FROM comments WHERE user_id=$profile_id")->fetch_assoc()["c"];
$likes_recv    = (int)$conn->query("SELECT COUNT(*) AS c FROM reactions r JOIN posts p ON r.post_id=p.post_id WHERE p.user_id=$profile_id AND r.reaction_type='like'")->fetch_assoc()["c"];
$rating_avg    = $conn->query("SELECT ROUND(AVG(rt.score),1) AS avg FROM ratings rt JOIN posts p ON rt.post_id=p.post_id WHERE p.user_id=$profile_id")->fetch_assoc()["avg"];
$type_stats    = $conn->query("SELECT post_type, COUNT(*) AS total FROM posts WHERE user_id=$profile_id GROUP BY post_type ORDER BY total DESC")->fetch_all(MYSQLI_ASSOC);

$per_page    = 5;
$page        = max(1, intval($_GET["page"] ?? 1));
$offset      = ($page - 1) * $per_page;
$total_pages = $post_count > 0 ? ceil($post_count / $per_page) : 1;

$posts = $conn->query(
  "SELECT p.*, u.username, u.avatar,
            (SELECT COUNT(*) FROM reactions r WHERE r.post_id=p.post_id AND r.reaction_type='like')    AS likes,
            (SELECT COUNT(*) FROM reactions r WHERE r.post_id=p.post_id AND r.reaction_type='dislike') AS dislikes,
            (SELECT ROUND(AVG(score),1) FROM ratings rt WHERE rt.post_id=p.post_id)  AS avg_rating,
            (SELECT COUNT(*) FROM ratings rt WHERE rt.post_id=p.post_id)             AS rating_count,
            (SELECT COUNT(*) FROM comments c  WHERE c.post_id=p.post_id)             AS comment_count
     FROM posts p JOIN users u ON p.user_id=u.user_id
     WHERE p.user_id=$profile_id
     ORDER BY p.post_id DESC LIMIT $per_page OFFSET $offset"
);

$type_labels = ["general" => "📢 General", "event" => "📅 Event", "marketplace" => "🛒 Marketplace", "study_group" => "👥 Study Group"];
$type_colors = ["general" => "#60a5fa", "event" => "#fbbf24", "marketplace" => "#4ade80", "study_group" => "#c084fc"];

function ytId(string $url): string
{
  preg_match('/(?:v=|youtu\.be\/)([a-zA-Z0-9_-]{11})/', $url, $m);
  return $m[1] ?? "";
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width,initial-scale=1.0">
  <title><?= htmlspecialchars($profile["username"]) ?> — CampusConnect</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;600;700;800&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.css">
  <link rel="stylesheet" href="style.css">
  <script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.5/gsap.min.js"></script>
  <style>
    /* ══ Profile Page ══ */
    .pf-wrap {
      max-width: 980px;
      margin: 0 auto;
      padding: 0 20px 60px;
    }

    /* Cover */
    .pf-cover {
      position: relative;
      width: 100%;
      height: 220px;
      background: linear-gradient(135deg, #0a1628 0%, #0f2a52 40%, #1a1040 100%);
      border-radius: 0 0 18px 18px;
      overflow: hidden;
    }

    .pf-cover::before {
      content: '';
      position: absolute;
      inset: 0;
      pointer-events: none;
      background:
        radial-gradient(ellipse 65% 90% at 15% 50%, rgba(59, 142, 243, 0.22) 0%, transparent 60%),
        radial-gradient(ellipse 50% 70% at 85% 30%, rgba(124, 58, 237, 0.18) 0%, transparent 60%);
    }

    .pf-cover-grid {
      position: absolute;
      inset: 0;
      background-image: linear-gradient(rgba(255, 255, 255, 0.04) 1px, transparent 1px),
        linear-gradient(90deg, rgba(255, 255, 255, 0.04) 1px, transparent 1px);
      background-size: 40px 40px;
    }

    .pf-cover-img {
      position: absolute;
      inset: 0;
      width: 100%;
      height: 100%;
      object-fit: cover;
    }

    .pf-cover-edit {
      position: absolute;
      bottom: 14px;
      right: 16px;
      z-index: 5;
      background: rgba(0, 0, 0, 0.5);
      backdrop-filter: blur(8px);
      border: 1px solid rgba(255, 255, 255, 0.15);
      border-radius: 8px;
      color: #fff;
      padding: 8px 14px;
      font-size: 13px;
      font-family: 'DM Sans', sans-serif;
      display: flex;
      align-items: center;
      gap: 6px;
      cursor: pointer;
      transition: background .2s;
    }

    .pf-cover-edit:hover {
      background: rgba(59, 142, 243, 0.55);
    }

    /* Card below cover */
    .pf-card {
      background: var(--bg-card);
      border: 1px solid var(--border);
      border-top: none;
      border-radius: 0 0 18px 18px;
      margin-bottom: 20px;
    }

    /* Avatar + name row */
    .pf-top-row {
      display: flex;
      align-items: flex-end;
      justify-content: space-between;
      padding: 0 24px 20px;
      margin-top: -55px;
      position: relative;
      z-index: 5;
      flex-wrap: wrap;
      gap: 12px;
      min-height: 80px;
    }

    .pf-av-wrap {
      position: relative;
      flex-shrink: 0;
    }

    .pf-av {
      width: 110px;
      height: 110px;
      border-radius: 50%;
      border: 4px solid var(--bg-base);
      box-shadow: 0 0 0 3px var(--accent), 0 8px 28px rgba(59, 142, 243, 0.4);
      object-fit: cover;
      display: block;
      background: linear-gradient(135deg, var(--accent), #7c3aed);
    }

    .pf-av-letter {
      width: 110px;
      height: 110px;
      border-radius: 50%;
      border: 4px solid var(--bg-base);
      box-shadow: 0 0 0 3px var(--accent), 0 8px 28px rgba(59, 142, 243, 0.4);
      background: linear-gradient(135deg, var(--accent), #7c3aed);
      display: flex;
      align-items: center;
      justify-content: center;
      font-family: 'Syne', sans-serif;
      font-weight: 800;
      font-size: 42px;
      color: #fff;
    }

    .pf-cam {
      position: absolute;
      bottom: 3px;
      right: 3px;
      width: 28px;
      height: 28px;
      border-radius: 50%;
      background: var(--accent);
      border: 2px solid var(--bg-base);
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 12px;
      cursor: pointer;
      transition: transform .2s, background .2s;
    }

    .pf-cam:hover {
      transform: scale(1.15);
      background: #2563eb;
    }

    .pf-name-col {
      flex: 1;
      padding-bottom: 8px;
      min-width: 200px;
      align-self: flex-end;
    }

    .pf-name {
      font-family: 'Syne', sans-serif;
      font-size: 24px;
      font-weight: 800;
      display: flex;
      align-items: center;
      gap: 10px;
      flex-wrap: wrap;
      margin-bottom: 4px;
    }

    .pf-you {
      background: rgba(59, 142, 243, 0.14);
      border: 1px solid rgba(59, 142, 243, 0.3);
      color: var(--accent);
      border-radius: 99px;
      padding: 2px 10px;
      font-size: 12px;
      font-weight: 600;
    }

    .pf-dept {
      font-size: 14px;
      color: var(--text-secondary);
      margin-bottom: 10px;
    }

    .pf-actions {
      display: flex;
      gap: 8px;
      flex-wrap: wrap;
    }

    .pf-btn-edit {
      background: rgba(59, 142, 243, 0.12);
      border: 1px solid rgba(59, 142, 243, 0.3);
      color: var(--accent);
      border-radius: 8px;
      padding: 8px 16px;
      font-size: 13px;
      font-weight: 600;
      cursor: pointer;
      font-family: 'DM Sans', sans-serif;
      display: flex;
      align-items: center;
      gap: 6px;
      transition: all .2s;
      text-decoration: none;
    }

    .pf-btn-edit:hover {
      background: rgba(59, 142, 243, 0.22);
      text-decoration: none;
    }

    /* Divider */
    .pf-divider {
      height: 1px;
      background: var(--border);
      margin: 0 24px;
    }

    /* Stats row */
    .pf-stats {
      display: grid;
      grid-template-columns: repeat(4, 1fr);
      padding: 0 8px;
    }

    .pf-stat {
      text-align: center;
      padding: 16px 8px;
      border-right: 1px solid var(--border);
      transition: background .15s;
      cursor: default;
    }

    .pf-stat:last-child {
      border-right: none;
    }

    .pf-stat:hover {
      background: rgba(255, 255, 255, 0.02);
    }

    .pf-stat-n {
      font-family: 'Syne', sans-serif;
      font-size: 22px;
      font-weight: 800;
      display: block;
      background: linear-gradient(135deg, var(--accent), #7c3aed);
      -webkit-background-clip: text;
      -webkit-text-fill-color: transparent;
      background-clip: text;
    }

    .pf-stat-l {
      font-size: 11px;
      color: var(--text-muted);
      text-transform: uppercase;
      letter-spacing: .07em;
      margin-top: 2px;
    }

    /* Two-col layout */
    .pf-cols {
      display: grid;
      grid-template-columns: 270px 1fr;
      gap: 18px;
      align-items: start;
    }

    /* Info sidebar */
    .pf-info {
      background: var(--bg-card);
      border: 1px solid var(--border);
      border-radius: 16px;
      overflow: hidden;
      position: sticky;
      top: 80px;
    }

    .pf-info-head {
      display: flex;
      align-items: center;
      justify-content: space-between;
      padding: 14px 18px;
      border-bottom: 1px solid var(--border);
      background: rgba(255, 255, 255, 0.02);
    }

    .pf-info-title {
      font-family: 'Syne', sans-serif;
      font-size: 14px;
      font-weight: 700;
    }

    .pf-edit-link {
      font-size: 12px;
      color: var(--accent);
      cursor: pointer;
      font-weight: 500;
    }

    .pf-bio {
      padding: 14px 18px;
      font-size: 14px;
      color: var(--text-secondary);
      line-height: 1.65;
      border-bottom: 1px solid var(--border);
    }

    .pf-row {
      display: flex;
      align-items: flex-start;
      gap: 10px;
      padding: 10px 18px;
      border-bottom: 1px solid rgba(255, 255, 255, 0.04);
      font-size: 13px;
    }

    .pf-row:last-child {
      border-bottom: none;
    }

    .pf-row-ic {
      font-size: 15px;
      width: 20px;
      flex-shrink: 0;
      margin-top: 1px;
    }

    .pf-row-lbl {
      font-size: 10px;
      color: var(--text-muted);
      text-transform: uppercase;
      letter-spacing: .07em;
      margin-bottom: 2px;
    }

    .pf-row-val {
      color: var(--text-primary);
      word-break: break-word;
    }

    .pf-nil {
      color: var(--text-muted);
      font-style: italic;
      font-size: 12px;
    }

    .pf-chips {
      display: flex;
      flex-wrap: wrap;
      gap: 6px;
      padding: 12px 18px;
      border-top: 1px solid var(--border);
    }

    .pf-chip {
      display: flex;
      align-items: center;
      gap: 5px;
      background: rgba(255, 255, 255, 0.04);
      border: 1px solid var(--border);
      border-radius: 99px;
      padding: 4px 10px;
      font-size: 11px;
      color: var(--text-secondary);
    }

    .pf-dot {
      width: 6px;
      height: 6px;
      border-radius: 50%;
    }

    /* Posts area */
    .pf-posts-head {
      display: flex;
      align-items: center;
      justify-content: space-between;
      margin-bottom: 14px;
    }

    .pf-posts-title {
      font-family: 'Syne', sans-serif;
      font-size: 17px;
      font-weight: 700;
    }

    .pf-posts-badge {
      background: rgba(59, 142, 243, 0.12);
      color: var(--accent);
      border: 1px solid rgba(59, 142, 243, 0.22);
      border-radius: 99px;
      padding: 3px 12px;
      font-size: 12px;
      font-weight: 600;
    }

    /* Modal */
    .pf-modal-bg {
      position: fixed;
      inset: 0;
      background: rgba(0, 0, 0, 0.75);
      backdrop-filter: blur(8px);
      z-index: 2000;
      display: none;
      align-items: center;
      justify-content: center;
      padding: 20px;
    }

    .pf-modal-bg.open {
      display: flex;
    }

    .pf-modal {
      background: var(--bg-surface);
      border: 1px solid var(--border);
      border-radius: 18px;
      width: 100%;
      max-width: 500px;
      max-height: 88vh;
      overflow-y: auto;
    }

    .pf-modal-top {
      display: flex;
      align-items: center;
      justify-content: space-between;
      padding: 20px 22px;
      border-bottom: 1px solid var(--border);
      position: sticky;
      top: 0;
      background: var(--bg-surface);
      z-index: 5;
    }

    .pf-modal-title {
      font-family: 'Syne', sans-serif;
      font-size: 18px;
      font-weight: 700;
    }

    .pf-modal-x {
      width: 30px;
      height: 30px;
      border-radius: 50%;
      background: rgba(255, 255, 255, 0.06);
      border: 1px solid var(--border);
      display: flex;
      align-items: center;
      justify-content: center;
      cursor: pointer;
      font-size: 15px;
      color: var(--text-secondary);
      transition: all .2s;
    }

    .pf-modal-x:hover {
      background: rgba(239, 68, 68, 0.15);
      color: var(--error);
      border-color: rgba(239, 68, 68, 0.3);
    }

    .pf-modal-body {
      padding: 20px 22px;
    }

    .pf-field {
      margin-bottom: 14px;
    }

    .pf-label {
      font-size: 11px;
      font-weight: 600;
      color: var(--text-secondary);
      text-transform: uppercase;
      letter-spacing: .07em;
      display: block;
      margin-bottom: 5px;
    }

    .pf-input,
    .pf-ta {
      width: 100%;
      background: rgba(255, 255, 255, 0.04);
      border: 1px solid var(--border);
      border-radius: 8px;
      color: var(--text-primary);
      padding: 10px 13px;
      font-size: 14px;
      font-family: 'DM Sans', sans-serif;
      transition: border-color .2s;
    }

    .pf-input:focus,
    .pf-ta:focus {
      outline: none;
      border-color: var(--accent);
      background: rgba(59, 142, 243, 0.04);
    }

    .pf-ta {
      resize: vertical;
      min-height: 80px;
    }

    .pf-save {
      width: 100%;
      background: linear-gradient(135deg, var(--accent), #2563eb);
      border: none;
      border-radius: 8px;
      color: #fff;
      padding: 12px;
      font-size: 14px;
      font-weight: 600;
      font-family: 'DM Sans', sans-serif;
      cursor: pointer;
      margin-top: 6px;
      transition: opacity .2s;
    }

    .pf-save:hover {
      opacity: .88;
    }

    .pf-saved {
      background: rgba(34, 197, 94, 0.08);
      border: 1px solid rgba(34, 197, 94, 0.25);
      color: #86efac;
      border-radius: 8px;
      padding: 10px;
      font-size: 13px;
      text-align: center;
      display: none;
      margin-top: 10px;
    }

    @media(max-width:700px) {
      .pf-cols {
        grid-template-columns: 1fr;
      }

      .pf-info {
        position: static;
      }

      .pf-stats {
        grid-template-columns: repeat(2, 1fr);
      }

      .pf-stat:nth-child(2) {
        border-right: none;
      }

      .pf-cover {
        height: 180px;
      }

      .pf-av,
      .pf-av-letter {
        width: 88px;
        height: 88px;
        font-size: 34px;
      }

      .pf-top-row {
        margin-top: -42px;
      }
    }
  </style>
</head>

<body class="home-page">

  <!-- NAVBAR -->
  <nav class="navbar">
    <div class="nav-inner">
      <a href="home.php" class="nav-logo">
        <span class="logo-icon">CC</span>
        <span class="logo-text">CampusConnect</span>
      </a>
      <div class="nav-actions">
        <a href="profile.php?id=<?= $_SESSION["user_id"] ?>" class="nav-username nav-profile-link">
          👤 <?= htmlspecialchars($_SESSION["username"]) ?>
        </a>
        <?php if (($_SESSION["role"] ?? "") === "admin"): ?>
          <a href="admin/dashboard.php" class="nav-tool-btn" style="background:rgba(239,68,68,0.12);border-color:rgba(239,68,68,0.3);color:#ef4444;">🛡️ Admin Panel</a>
        <?php endif; ?>
        <a href="predict.php" class="nav-tool-btn">🤖 AI</a>
        <a href="report.php" class="nav-tool-btn">📊 Report</a>
        <a href="graphql.php" class="nav-tool-btn">⚡ GraphQL</a>
        <a href="api_docs.php" class="nav-tool-btn">📡 API</a>
        <a href="logout.php" class="btn-logout">Logout</a>
      </div>
    </div>
  </nav>

  <div class="pf-wrap">
    <a href="home.php" style="font-size:13px;color:var(--text-secondary);display:inline-flex;align-items:center;gap:5px;margin:16px 0 14px;text-decoration:none;transition:color .15s;" onmouseover="this.style.color='var(--accent)'" onmouseout="this.style.color='var(--text-secondary)'">
      ← Back to Feed
    </a>

    <!-- COVER -->
    <div class="pf-cover" id="pf-cover">
      <div class="pf-cover-grid"></div>
      <?php if ($profile["cover_photo"]): ?>
        <img src="<?= htmlspecialchars($profile["cover_photo"]) ?>" class="pf-cover-img" id="cover-img" alt="Cover">
      <?php endif; ?>
      <?php if ($is_own): ?>
        <label class="pf-cover-edit" for="cover-file">
          📷 Edit Cover
          <input type="file" id="cover-file" accept="image/*" style="display:none" onchange="uploadCover(this)">
        </label>
      <?php endif; ?>
    </div>

    <!-- PROFILE CARD -->
    <div class="pf-card" id="pf-card">
      <div class="pf-top-row">
        <!-- Avatar -->
        <div class="pf-av-wrap">
          <?php if ($profile["avatar"]): ?>
            <img src="<?= htmlspecialchars($profile["avatar"]) ?>" class="pf-av" id="pf-av" alt="Avatar">
          <?php else: ?>
            <div class="pf-av-letter" id="pf-av"><?= strtoupper(substr($profile["username"], 0, 1)) ?></div>
          <?php endif; ?>
          <?php if ($is_own): ?>
            <label class="pf-cam" for="avatar-file" title="Change photo">
              📷
              <input type="file" id="avatar-file" accept="image/*" style="display:none" onchange="uploadAvatar(this)">
            </label>
          <?php endif; ?>
        </div>

        <!-- Name & actions -->
        <div class="pf-name-col">
          <div class="pf-name">
            <?= htmlspecialchars($profile["username"]) ?>
            <?php if ($is_own): ?><span class="pf-you">✨ You</span><?php endif; ?>
          </div>
          <div class="pf-dept">
            <?= $profile["department"] ? "📚 " . htmlspecialchars($profile["department"]) : "🎓 Campus Member" ?>
            &nbsp;·&nbsp; Joined <?= date("M Y", strtotime($profile["created_at"])) ?>
          </div>
          <div class="pf-actions">
            <?php if ($is_own): ?>
              <button class="pf-btn-edit" onclick="openModal()">✏️ Edit Profile</button>
            <?php endif; ?>
            <a href="home.php" class="pf-btn-edit">🏠 Feed</a>
          </div>
        </div>
      </div>

      <!-- Divider -->
      <div class="pf-divider"></div>

      <!-- Stats -->
      <div class="pf-stats">
        <div class="pf-stat">
          <span class="pf-stat-n"><?= $post_count ?></span>
          <div class="pf-stat-l">Posts</div>
        </div>
        <div class="pf-stat">
          <span class="pf-stat-n"><?= $comment_count ?></span>
          <div class="pf-stat-l">Comments</div>
        </div>
        <div class="pf-stat">
          <span class="pf-stat-n"><?= $likes_recv ?></span>
          <div class="pf-stat-l">Likes Received</div>
        </div>
        <div class="pf-stat">
          <span class="pf-stat-n"><?= $rating_avg ?? "—" ?></span>
          <div class="pf-stat-l">Avg Rating</div>
        </div>
      </div>
    </div>

    <!-- TWO COLUMNS -->
    <div class="pf-cols">

      <!-- INFO SIDEBAR -->
      <div>
        <div class="pf-info" id="pf-info">
          <div class="pf-info-head">
            <div class="pf-info-title">About</div>
            <?php if ($is_own): ?><span class="pf-edit-link" onclick="openModal()">Edit</span><?php endif; ?>
          </div>

          <div class="pf-bio" id="bio-display">
            <?php if ($profile["bio"]): ?>
              <?= nl2br(htmlspecialchars($profile["bio"])) ?>
            <?php else: ?>
              <span class="pf-nil"><?= $is_own ? "Add a bio..." : "No bio yet." ?></span>
            <?php endif; ?>
          </div>

          <div class="pf-row">
            <span class="pf-row-ic">📧</span>
            <div>
              <div class="pf-row-lbl">Email</div>
              <div class="pf-row-val"><?= htmlspecialchars($profile["email"]) ?></div>
            </div>
          </div>
          <div class="pf-row">
            <span class="pf-row-ic">📚</span>
            <div>
              <div class="pf-row-lbl">Department</div>
              <div class="pf-row-val" id="d-dept"><?= $profile["department"] ? htmlspecialchars($profile["department"]) : "<span class='pf-nil'>Not set</span>" ?></div>
            </div>
          </div>
          <div class="pf-row">
            <span class="pf-row-ic">🎓</span>
            <div>
              <div class="pf-row-lbl">Student ID</div>
              <div class="pf-row-val" id="d-sid"><?= $profile["student_id"] ? htmlspecialchars($profile["student_id"]) : "<span class='pf-nil'>Not set</span>" ?></div>
            </div>
          </div>
          <div class="pf-row">
            <span class="pf-row-ic">📞</span>
            <div>
              <div class="pf-row-lbl">Phone</div>
              <div class="pf-row-val" id="d-phone"><?= $profile["phone"] ? htmlspecialchars($profile["phone"]) : "<span class='pf-nil'>Not set</span>" ?></div>
            </div>
          </div>
          <div class="pf-row">
            <span class="pf-row-ic">📍</span>
            <div>
              <div class="pf-row-lbl">Location</div>
              <div class="pf-row-val" id="d-loc"><?= $profile["location"] ? htmlspecialchars($profile["location"]) : "<span class='pf-nil'>Not set</span>" ?></div>
            </div>
          </div>
          <div class="pf-row">
            <span class="pf-row-ic">🌐</span>
            <div>
              <div class="pf-row-lbl">Website</div>
              <div class="pf-row-val" id="d-web">
                <?php if ($profile["website"]): ?>
                  <a href="<?= htmlspecialchars($profile["website"]) ?>" target="_blank" style="color:var(--accent);"><?= htmlspecialchars($profile["website"]) ?></a>
                <?php else: ?>
                  <span class="pf-nil">Not set</span>
                <?php endif; ?>
              </div>
            </div>
          </div>

          <?php if (!empty($type_stats)): ?>
            <div class="pf-chips">
              <?php foreach ($type_stats as $ts): ?>
                <div class="pf-chip">
                  <span class="pf-dot" style="background:<?= $type_colors[$ts["post_type"]] ?? "#8a9bbf" ?>"></span>
                  <?= $type_labels[$ts["post_type"]] ?? $ts["post_type"] ?>
                  <strong style="color:var(--text-primary)"><?= $ts["total"] ?></strong>
                </div>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </div>
      </div>

      <!-- POSTS -->
      <div>
        <div class="pf-posts-head">
          <div class="pf-posts-title">Posts</div>
          <span class="pf-posts-badge"><?= $post_count ?> total</span>
        </div>

        <?php if ($posts->num_rows === 0): ?>
          <div class="empty-state">
            <?= $is_own ? "No posts yet — <a href='home.php' style='color:var(--accent)'>create your first! →</a>" : "No posts yet." ?>
          </div>
        <?php endif; ?>

        <?php while ($p = $posts->fetch_assoc()):
          $pid    = $p["post_id"];
          $ytid   = $p["youtube_url"] ? ytId($p["youtube_url"]) : "";
          $avgRat = $p["avg_rating"] ? round(floatval($p["avg_rating"]), 1) : 0;
        ?>
          <div class="post-card" id="post-<?= $pid ?>">
            <div class="post-header">
              <div class="post-avatar" style="<?= $p["avatar"] ? "padding:0;overflow:hidden;" : "" ?>">
                <?php if ($p["avatar"]): ?>
                  <img src="<?= htmlspecialchars($p["avatar"]) ?>" style="width:100%;height:100%;object-fit:cover;border-radius:50%;" alt="">
                <?php else: ?>
                  <?= strtoupper(substr($p["username"], 0, 1)) ?>
                <?php endif; ?>
              </div>
              <div>
                <div class="post-author">
                  <a href="profile.php?id=<?= $profile_id ?>" class="profile-link"><?= htmlspecialchars($p["username"]) ?></a>
                </div>
                <div class="post-meta">
                  <span class="tag tag-<?= $p["post_type"] ?>"><?= $type_labels[$p["post_type"]] ?></span>
                  <span class="post-time"><?= date("M j, Y · g:i A", strtotime($p["created_at"])) ?></span>
                  <?php if ($p["event_date"]): ?>
                    <span class="post-event-date">📅 <?= date("M j, Y", strtotime($p["event_date"])) ?></span>
                  <?php endif; ?>
                </div>
              </div>
            </div>

            <p class="post-content"><?= nl2br(htmlspecialchars($p["content"])) ?></p>

            <?php if ($p["image_path"]): ?>
              <img src="<?= htmlspecialchars($p["image_path"]) ?>" class="post-image" alt="">
            <?php endif; ?>

            <?php if ($ytid): ?>
              <div class="video-wrap">
                <iframe src="https://www.youtube.com/embed/<?= htmlspecialchars($ytid) ?>"
                  allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
                  allowfullscreen></iframe>
              </div>
            <?php endif; ?>

            <?php if ($p["location_text"]): ?>
              <div class="map-wrap">
                <div id="map-<?= $pid ?>" class="leaflet-map" data-location="<?= htmlspecialchars($p["location_text"]) ?>"></div>
              </div>
              <p class="location-label">📍 <?= htmlspecialchars($p["location_text"]) ?></p>
            <?php endif; ?>

            <div class="post-actions">
              <div class="action-group">
                <button class="action-btn like-btn" onclick="react(<?= $pid ?>,'like',this)">👍 <span class="like-count"><?= $p["likes"] ?></span></button>
                <button class="action-btn dislike-btn" onclick="react(<?= $pid ?>,'dislike',this)">👎 <span class="dislike-count"><?= $p["dislikes"] ?></span></button>
              </div>
              <div class="rating-group">
                <span class="rating-label">Rate:</span>
                <?php for ($i = 1; $i <= 5; $i++): ?><span class="star" onclick="rate(<?= $pid ?>,<?= $i ?>,this.parentElement)">★</span><?php endfor; ?>
                <span class="avg-rating" id="avg-<?= $pid ?>"><?= $avgRat > 0 ? "⭐ $avgRat ({$p['rating_count']})" : "" ?></span>
              </div>
            </div>

            <div class="comments-section">
              <button class="toggle-comments" onclick="toggleComments(<?= $pid ?>)">
                💬 <?= $p["comment_count"] ?> Comment<?= $p["comment_count"] != 1 ? "s" : "" ?>
              </button>
              <div class="comments-body" id="comments-body-<?= $pid ?>" style="display:none">
                <div class="comments-list" id="comments-<?= $pid ?>"></div>
                <div class="comment-input-row">
                  <input type="text" id="c-<?= $pid ?>" placeholder="Write a comment..." class="comment-input">
                  <button class="btn-send" onclick="addComment(<?= $pid ?>)">Send</button>
                </div>
              </div>
            </div>
          </div>
        <?php endwhile; ?>

        <?php if ($total_pages > 1): ?>
          <div class="pagination">
            <?php if ($page > 1): ?><a href="?id=<?= $profile_id ?>&page=<?= $page - 1 ?>" class="page-btn">← Prev</a><?php endif; ?>
            <?php for ($i = 1; $i <= $total_pages; $i++): ?>
              <a href="?id=<?= $profile_id ?>&page=<?= $i ?>" class="page-btn <?= $i === $page ? 'active' : '' ?>"><?= $i ?></a>
            <?php endfor; ?>
            <?php if ($page < $total_pages): ?><a href="?id=<?= $profile_id ?>&page=<?= $page + 1 ?>" class="page-btn">Next →</a><?php endif; ?>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <!-- EDIT MODAL -->
  <?php if ($is_own): ?>
    <div class="pf-modal-bg" id="edit-modal" onclick="bgClick(event)">
      <div class="pf-modal">
        <div class="pf-modal-top">
          <div class="pf-modal-title">✏️ Edit Profile</div>
          <div class="pf-modal-x" onclick="closeModal()">✕</div>
        </div>
        <div class="pf-modal-body">
          <div class="pf-field">
            <label class="pf-label">Bio</label>
            <textarea class="pf-ta" id="m-bio" placeholder="Tell people about yourself..."><?= htmlspecialchars($profile["bio"] ?? "") ?></textarea>
          </div>
          <div class="pf-field">
            <label class="pf-label">Department / Faculty</label>
            <input class="pf-input" id="m-dept" placeholder="e.g. Computer Science & Engineering" value="<?= htmlspecialchars($profile["department"] ?? "") ?>">
          </div>
          <div class="pf-field">
            <label class="pf-label">Student ID</label>
            <input class="pf-input" id="m-sid" placeholder="e.g. 221-15-5678" value="<?= htmlspecialchars($profile["student_id"] ?? "") ?>">
          </div>
          <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
            <div class="pf-field">
              <label class="pf-label">Phone</label>
              <input class="pf-input" id="m-phone" placeholder="+8801XXXXXXXXX" value="<?= htmlspecialchars($profile["phone"] ?? "") ?>">
            </div>
            <div class="pf-field">
              <label class="pf-label">Location</label>
              <input class="pf-input" id="m-loc" placeholder="e.g. Dhaka" value="<?= htmlspecialchars($profile["location"] ?? "") ?>">
            </div>
          </div>
          <div class="pf-field">
            <label class="pf-label">Website / Portfolio</label>
            <input class="pf-input" id="m-web" type="url" placeholder="https://yoursite.com" value="<?= htmlspecialchars($profile["website"] ?? "") ?>">
          </div>
          <button class="pf-save" onclick="saveProfile()" id="save-btn">💾 Save Changes</button>
          <div class="pf-saved" id="save-ok">✅ Profile updated successfully!</div>
        </div>
      </div>
    </div>
  <?php endif; ?>

  <script src="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.js"></script>
  <script>
    // ── GSAP ──
    gsap.from(".pf-cover", {
      opacity: 0,
      duration: 0.6,
      ease: "power2.out"
    });
    gsap.from("#pf-card", {
      y: 20,
      opacity: 0,
      duration: 0.5,
      delay: 0.2,
      ease: "power2.out"
    });
    gsap.from("#pf-info", {
      x: -20,
      opacity: 0,
      duration: 0.5,
      delay: 0.35,
      ease: "power2.out"
    });
    gsap.utils.toArray(".pf-stat").forEach((el, i) => gsap.from(el, {
      y: 10,
      opacity: 0,
      duration: 0.3,
      delay: 0.3 + i * 0.06,
      ease: "power2.out"
    }));
    gsap.utils.toArray(".post-card").forEach((el, i) => gsap.from(el, {
      y: 28,
      opacity: 0,
      duration: 0.4,
      delay: 0.4 + i * 0.07,
      ease: "power2.out"
    }));

    // ── Modal ──
    function openModal() {
      document.getElementById("edit-modal").classList.add("open");
      document.body.style.overflow = "hidden";
    }

    function closeModal() {
      document.getElementById("edit-modal").classList.remove("open");
      document.body.style.overflow = "";
    }

    function bgClick(e) {
      if (e.target.id === "edit-modal") closeModal();
    }
    document.addEventListener("keydown", e => {
      if (e.key === "Escape") closeModal();
    });

    // ── Save Profile ──
    async function saveProfile() {
      const btn = document.getElementById("save-btn");
      btn.textContent = "Saving...";
      btn.disabled = true;
      const fd = new FormData();
      fd.append("action", "update_info");
      fd.append("bio", document.getElementById("m-bio").value);
      fd.append("department", document.getElementById("m-dept").value);
      fd.append("student_id", document.getElementById("m-sid").value);
      fd.append("phone", document.getElementById("m-phone").value);
      fd.append("location", document.getElementById("m-loc").value);
      fd.append("website", document.getElementById("m-web").value);
      const res = await fetch("update_profile.php", {
        method: "POST",
        body: fd
      });
      const data = await res.json();
      btn.textContent = "💾 Save Changes";
      btn.disabled = false;
      if (data.ok) {
        const nil = "<span class='pf-nil'>Not set</span>";
        document.getElementById("bio-display").innerHTML = document.getElementById("m-bio").value.replace(/\n/g, "<br>") || "<span class='pf-nil'>Add a bio...</span>";
        document.getElementById("d-dept").innerHTML = document.getElementById("m-dept").value || nil;
        document.getElementById("d-sid").innerHTML = document.getElementById("m-sid").value || nil;
        document.getElementById("d-phone").innerHTML = document.getElementById("m-phone").value || nil;
        document.getElementById("d-loc").innerHTML = document.getElementById("m-loc").value || nil;
        const w = document.getElementById("m-web").value;
        document.getElementById("d-web").innerHTML = w ? `<a href="${w}" target="_blank" style="color:var(--accent)">${w}</a>` : nil;
        const ok = document.getElementById("save-ok");
        ok.style.display = "block";
        setTimeout(() => {
          ok.style.display = "none";
          closeModal();
        }, 1800);
      }
    }

    // ── Upload Avatar ──
    async function uploadAvatar(input) {
      if (!input.files[0]) return;
      const cam = document.querySelector(".pf-cam");
      cam.textContent = "⏳";
      const fd = new FormData();
      fd.append("action", "upload_avatar");
      fd.append("avatar", input.files[0]);
      const res = await fetch("update_profile.php", {
        method: "POST",
        body: fd
      });
      const data = await res.json();
      cam.textContent = "📷";
      if (data.ok) {
        const el = document.getElementById("pf-av");
        if (el.tagName === "DIV") {
          const img = document.createElement("img");
          img.src = data.path + "?t=" + Date.now();
          img.className = "pf-av";
          img.id = "pf-av";
          img.alt = "Avatar";
          el.replaceWith(img);
        } else {
          el.src = data.path + "?t=" + Date.now();
        }
        gsap.from("#pf-av", {
          scale: 0.75,
          opacity: 0,
          duration: 0.4,
          ease: "back.out(1.7)"
        });
      }
    }

    // ── Upload Cover ──
    async function uploadCover(input) {
      if (!input.files[0]) return;
      const wrap = document.getElementById("pf-cover");
      wrap.style.opacity = "0.5";
      const fd = new FormData();
      fd.append("action", "upload_cover");
      fd.append("cover", input.files[0]);
      const res = await fetch("update_profile.php", {
        method: "POST",
        body: fd
      });
      const data = await res.json();
      wrap.style.opacity = "1";
      if (data.ok) {
        let img = document.getElementById("cover-img");
        if (!img) {
          img = document.createElement("img");
          img.className = "pf-cover-img";
          img.id = "cover-img";
          img.alt = "Cover";
          wrap.prepend(img);
        }
        img.src = data.path + "?t=" + Date.now();
        gsap.from(img, {
          opacity: 0,
          duration: 0.5,
          ease: "power2.out"
        });
      }
    }

    // ── Comments ──
    function toggleComments(pid) {
      const body = document.getElementById("comments-body-" + pid);
      if (!body) return;
      const hidden = body.style.display === "none" || body.style.display === "";
      if (hidden) {
        body.style.display = "block";
        gsap.fromTo(body, {
          opacity: 0,
          y: -8
        }, {
          opacity: 1,
          y: 0,
          duration: 0.3,
          ease: "power2.out"
        });
        loadComments(pid);
      } else body.style.display = "none";
    }
    async function loadComments(pid) {
      const list = document.getElementById("comments-" + pid);
      if (!list) return;
      list.innerHTML = '<div class="loading-comments">Loading...</div>';
      try {
        const res = await fetch("fetch_comments.php?post_id=" + pid);
        const text = await res.text();
        let data = [];
        try {
          data = JSON.parse(text);
        } catch (e) {
          list.innerHTML = '<p class="no-comments">Error loading.</p>';
          return;
        }
        if (!data.length) {
          list.innerHTML = '<p class="no-comments">No comments yet. Be first!</p>';
          return;
        }
        list.innerHTML = data.map(c => `<div class="comment"><span class="comment-author">${escHtml(c.username)}</span><span class="comment-text">${escHtml(c.content)}</span><span class="comment-time">${c.created_at}</span></div>`).join("");
      } catch (e) {
        list.innerHTML = '<p class="no-comments">Could not load.</p>';
      }
    }
    async function addComment(pid) {
      const input = document.getElementById("c-" + pid);
      const content = input.value.trim();
      if (!content) {
        gsap.fromTo(input, {
          x: -8
        }, {
          x: 0,
          duration: 0.4,
          ease: "elastic.out(1,0.3)"
        });
        return;
      }
      input.value = "";
      const res = await fetch("add_comment.php", {
        method: "POST",
        headers: {
          "Content-Type": "application/x-www-form-urlencoded"
        },
        body: "post_id=" + pid + "&content=" + encodeURIComponent(content)
      });
      const data = await res.json();
      if (data.ok) {
        const list = document.getElementById("comments-" + pid);
        const ph = list.querySelector(".no-comments");
        if (ph) ph.remove();
        const div = document.createElement("div");
        div.className = "comment new-comment";
        div.innerHTML = `<span class="comment-author">${escHtml(data.comment.username)}</span><span class="comment-text">${escHtml(data.comment.content)}</span><span class="comment-time">Just now</span>`;
        list.appendChild(div);
        list.scrollTop = list.scrollHeight;
        gsap.from(div, {
          x: 20,
          opacity: 0,
          duration: 0.35,
          ease: "power2.out"
        });
      }
    }
    async function react(pid, type, btn) {
      const res = await fetch("react.php", {
        method: "POST",
        headers: {
          "Content-Type": "application/x-www-form-urlencoded"
        },
        body: `post_id=${pid}&type=${type}`
      });
      const data = await res.json();
      if (data.ok) {
        document.querySelector(`#post-${pid} .like-count`).textContent = data.likes;
        document.querySelector(`#post-${pid} .dislike-count`).textContent = data.dislikes;
        btn.classList.toggle("active");
        gsap.fromTo(btn, {
          scale: 0.85
        }, {
          scale: 1,
          duration: 0.35,
          ease: "elastic.out(1,0.4)"
        });
      }
    }
    async function rate(pid, score, container) {
      container.querySelectorAll(".star").forEach((s, i) => s.classList.toggle("active", i < score));
      const res = await fetch("rate.php", {
        method: "POST",
        headers: {
          "Content-Type": "application/x-www-form-urlencoded"
        },
        body: `post_id=${pid}&score=${score}`
      });
      const data = await res.json();
      if (data.ok) document.getElementById("avg-" + pid).textContent = `⭐ ${data.avg} (${data.total})`;
    }

    function escHtml(s) {
      return String(s).replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;").replace(/"/g, "&quot;");
    }

    // ── Maps ──
    const mapInst = {};
    const obs = new IntersectionObserver(entries => {
      entries.forEach(e => {
        if (e.isIntersecting && !e.target.dataset.init) {
          e.target.dataset.init = "1";
          initMap(e.target.id, e.target.dataset.location);
          obs.unobserve(e.target);
        }
      });
    }, {
      threshold: 0.1
    });
    document.querySelectorAll(".leaflet-map").forEach(el => {
      el.innerHTML = '<div style="display:flex;align-items:center;justify-content:center;height:100%;color:var(--text-muted);font-size:13px;">🗺️ Loading...</div>';
      obs.observe(el);
    });
    async function initMap(id, loc) {
      if (mapInst[id]) return;
      const el = document.getElementById(id);
      if (!el) return;
      await new Promise(r => setTimeout(r, Math.random() * 500));
      try {
        const res = await fetch("https://nominatim.openstreetmap.org/search?format=json&limit=1&q=" + encodeURIComponent(loc));
        const d = await res.json();
        if (!d.length) {
          el.innerHTML = '<div style="display:flex;align-items:center;justify-content:center;height:100%;color:var(--text-muted);">📍 ' + loc + '</div>';
          return;
        }
        const map = L.map(id, {
          zoomControl: true,
          scrollWheelZoom: false
        }).setView([parseFloat(d[0].lat), parseFloat(d[0].lon)], 15);
        mapInst[id] = map;
        L.tileLayer("https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png", {
          attribution: "© OpenStreetMap",
          maxZoom: 19
        }).addTo(map);
        L.marker([parseFloat(d[0].lat), parseFloat(d[0].lon)]).addTo(map).bindPopup("<b>" + loc + "</b>").openPopup();
      } catch (e) {
        el.innerHTML = '<div style="display:flex;align-items:center;justify-content:center;height:100%;color:var(--text-muted);">📍 ' + loc + '</div>';
      }
    }
  </script>
</body>

</html>