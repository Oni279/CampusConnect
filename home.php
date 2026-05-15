<?php
include "db.php";
requireLogin();

// Pagination
$per_page    = 5;
$page        = max(1, intval($_GET["page"] ?? 1));
$offset      = ($page - 1) * $per_page;
$filter_type = $_GET["type"] ?? "all";

// Build query
$allowed_types = ["all", "general", "event", "marketplace", "study_group"];
if (!in_array($filter_type, $allowed_types)) $filter_type = "all";
$where = $filter_type !== "all" ? "WHERE p.post_type='" . esc($conn, $filter_type) . "'" : "";
$total_res   = $conn->query("SELECT COUNT(*) AS c FROM posts p $where");
$total       = $total_res ? $total_res->fetch_assoc()["c"] : 0;
$total_pages = $total > 0 ? ceil($total / $per_page) : 1;

$posts = $conn->query(
    "SELECT p.*, u.username,
            (SELECT COUNT(*) FROM reactions r WHERE r.post_id=p.post_id AND r.reaction_type='like')    AS likes,
            (SELECT COUNT(*) FROM reactions r WHERE r.post_id=p.post_id AND r.reaction_type='dislike') AS dislikes,
            (SELECT AVG(score) FROM ratings rt WHERE rt.post_id=p.post_id)  AS avg_rating,
            (SELECT COUNT(*)  FROM ratings rt WHERE rt.post_id=p.post_id)   AS rating_count,
            (SELECT COUNT(*)  FROM comments c  WHERE c.post_id=p.post_id)   AS comment_count
     FROM posts p JOIN users u ON p.user_id=u.user_id
     $where
     ORDER BY p.post_id DESC
     LIMIT $per_page OFFSET $offset"
);

// Extract YouTube video ID helper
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
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CampusConnect — Home</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;600;700;800&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.5/gsap.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.5/ScrollTrigger.min.js"></script>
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
                <a href="profile.php?id=<?= $_SESSION['user_id'] ?>" class="nav-username nav-profile-link">👤 <?= htmlspecialchars($_SESSION["username"]) ?></a>
                <?php if (($_SESSION["role"] ?? "") === "admin"): ?>
                    <a href="admin/dashboard.php" class="nav-tool-btn" style="background:rgba(239,68,68,0.12);border-color:rgba(239,68,68,0.3);color:#ef4444;">🛡️ Admin Panel</a>
                <?php endif; ?>
                <a href="predict.php" class="nav-tool-btn">🤖 AI Predict</a>
                <a href="report.php" class="nav-tool-btn">📊 Report</a>
                <a href="graphql.php" class="nav-tool-btn">⚡ GraphQL</a>
                <a href="api_docs.php" class="nav-tool-btn">📡 API</a>
                <a href="logout.php" class="btn-logout">Logout</a>
            </div>
        </div>
    </nav>

    <div class="home-layout">

        <!-- SIDEBAR -->
        <aside class="sidebar">
            <div class="sidebar-card">
                <h3 class="sidebar-title">Browse</h3>
                <nav class="sidebar-nav">
                    <?php
                    $types = [
                        "all" => "🌐 All Posts",
                        "general" => "📢 General",
                        "event" => "📅 Events",
                        "marketplace" => "🛒 Marketplace",
                        "study_group" => "👥 Study Groups"
                    ];
                    foreach ($types as $k => $label):
                        $active = ($filter_type === $k) ? "active" : "";
                    ?>
                        <a href="?type=<?= $k ?>" class="sidebar-link <?= $active ?>"><?= $label ?></a>
                    <?php endforeach; ?>
                </nav>
            </div>

            <div class="sidebar-card sidebar-stats">
                <h3 class="sidebar-title">Quick Stats</h3>
                <div class="stat-row"><span>Total Posts</span><strong><?= $total ?></strong></div>
                <?php
                $uc = $conn->query("SELECT COUNT(*) AS c FROM users WHERE verified=1")->fetch_assoc()["c"];
                $cc = $conn->query("SELECT COUNT(*) AS c FROM comments")->fetch_assoc()["c"];
                ?>
                <div class="stat-row"><span>Members</span><strong><?= $uc ?></strong></div>
                <div class="stat-row"><span>Comments</span><strong><?= $cc ?></strong></div>
            </div>
        </aside>

        <!-- MAIN FEED -->
        <main class="feed">

            <!-- CREATE POST CARD -->
            <div class="post-card create-post-card">
                <h3 class="create-title">Create Post</h3>
                <form action="create_post.php" method="POST" enctype="multipart/form-data" class="create-form">

                    <textarea name="content" placeholder="What's on your mind, <?= htmlspecialchars($_SESSION["username"]) ?>?" rows="3" required></textarea>

                    <div class="form-row">
                        <div class="input-group-sm">
                            <label>Post Type</label>
                            <select name="post_type">
                                <option value="general">📢 General</option>
                                <option value="event">📅 Event</option>
                                <option value="marketplace">🛒 Marketplace</option>
                                <option value="study_group">👥 Study Group</option>
                            </select>
                        </div>
                        <div class="input-group-sm">
                            <label>Event Date (optional)</label>
                            <input type="date" name="event_date">
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="input-group-sm">
                            <label>YouTube URL (optional)</label>
                            <input type="url" name="youtube_url" placeholder="https://youtube.com/watch?v=...">
                        </div>
                        <div class="input-group-sm loc-wrap">
                            <label>Location (optional)</label>
                            <input type="text" id="loc-input" name="location_text" placeholder="Type to search..." autocomplete="off">
                            <div id="loc-suggestions" class="suggest-dropdown"></div>
                        </div>
                    </div>

                    <div class="form-row">
                        <label class="file-upload-label">
                            📎 Attach Image
                            <input type="file" name="image" accept="image/*">
                        </label>
                        <button type="submit" class="btn-primary">Publish Post</button>
                    </div>

                </form>
            </div>

            <!-- POSTS FEED -->
            <?php if ($posts->num_rows === 0): ?>
                <div class="empty-state">
                    <p>No posts yet in this category. Be the first!</p>
                </div>
            <?php endif; ?>

            <?php while ($p = $posts->fetch_assoc()):
                $pid    = $p["post_id"];
                $ytid   = $p["youtube_url"] ? ytId($p["youtube_url"]) : "";
                $avgRat = $p["avg_rating"] ? round(floatval($p["avg_rating"]), 1) : 0;
                $typeLabels = ["general" => "📢 General", "event" => "📅 Event", "marketplace" => "🛒 Marketplace", "study_group" => "👥 Study Group"];
            ?>
                <div class="post-card" id="post-<?= $pid ?>">

                    <!-- Post Header -->
                    <div class="post-header">
                        <div class="post-avatar"><?= strtoupper(substr($p["username"], 0, 1)) ?></div>
                        <div>
                            <div class="post-author"><a href="profile.php?id=<?= $p["user_id"] ?>" class="profile-link"><?= htmlspecialchars($p["username"]) ?></a></div>
                            <div class="post-meta">
                                <span class="tag tag-<?= $p["post_type"] ?>"><?= $typeLabels[$p["post_type"]] ?></span>
                                <span class="post-time"><?= date("M j, Y · g:i A", strtotime($p["created_at"])) ?></span>
                                <?php if ($p["event_date"]): ?>
                                    <span class="post-event-date">📅 <?= date("M j, Y", strtotime($p["event_date"])) ?></span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <!-- Content -->
                    <p class="post-content"><?= nl2br(htmlspecialchars($p["content"])) ?></p>

                    <!-- Image -->
                    <?php if ($p["image_path"]): ?>
                        <img src="<?= htmlspecialchars($p["image_path"]) ?>" class="post-image" alt="Post image">
                    <?php endif; ?>

                    <!-- YouTube Embed -->
                    <?php if ($ytid): ?>
                        <div class="video-wrap">
                            <iframe src="https://www.youtube.com/embed/<?= htmlspecialchars($ytid) ?>"
                                allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
                                allowfullscreen></iframe>
                        </div>
                    <?php endif; ?>

                    <!-- Leaflet Map -->
                    <?php if ($p["location_text"]): ?>
                        <div class="map-wrap">
                            <div id="map-<?= $pid ?>" class="leaflet-map" data-location="<?= htmlspecialchars($p['location_text']) ?>"></div>
                        </div>
                        <p class="location-label">📍 <?= htmlspecialchars($p["location_text"]) ?></p>
                    <?php endif; ?>

                    <!-- Actions Bar -->
                    <div class="post-actions">
                        <div class="action-group">
                            <button class="action-btn like-btn" onclick="react(<?= $pid ?>, 'like', this)">
                                👍 <span class="like-count"><?= $p["likes"] ?></span>
                            </button>
                            <button class="action-btn dislike-btn" onclick="react(<?= $pid ?>, 'dislike', this)">
                                👎 <span class="dislike-count"><?= $p["dislikes"] ?></span>
                            </button>
                        </div>

                        <div class="rating-group">
                            <span class="rating-label">Rate:</span>
                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                <span class="star" onclick="rate(<?= $pid ?>, <?= $i ?>, this.parentElement)"
                                    data-score="<?= $i ?>">★</span>
                            <?php endfor; ?>
                            <span class="avg-rating" id="avg-<?= $pid ?>">
                                <?= $avgRat > 0 ? "⭐ $avgRat ({$p['rating_count']})" : "" ?>
                            </span>
                        </div>
                    </div>

                    <!-- Comments Section -->
                    <div class="comments-section">
                        <button class="toggle-comments" onclick="toggleComments(<?= $pid ?>, this)">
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

            <!-- PAGINATION -->
            <?php if ($total_pages > 1): ?>
                <div class="pagination">
                    <?php if ($page > 1): ?>
                        <a href="?page=<?= $page - 1 ?>&type=<?= $filter_type ?>" class="page-btn">← Prev</a>
                    <?php endif; ?>

                    <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                        <a href="?page=<?= $i ?>&type=<?= $filter_type ?>"
                            class="page-btn <?= $i === $page ? 'active' : '' ?>"><?= $i ?></a>
                    <?php endfor; ?>

                    <?php if ($page < $total_pages): ?>
                        <a href="?page=<?= $page + 1 ?>&type=<?= $filter_type ?>" class="page-btn">Next →</a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

        </main>
    </div>

    <script>
        // ── Location Autocomplete ──
        const locInput = document.getElementById("loc-input");
        const locSug = document.getElementById("loc-suggestions");
        let locTimer;

        locInput.addEventListener("input", () => {
            clearTimeout(locTimer);
            const val = locInput.value.trim();
            if (!val) {
                locSug.style.display = "none";
                return;
            }
            locTimer = setTimeout(async () => {
                const res = await fetch("search_locations.php?q=" + encodeURIComponent(val));
                const data = await res.json();
                locSug.innerHTML = "";
                if (!data.length) {
                    locSug.style.display = "none";
                    return;
                }
                data.forEach(item => {
                    const d = document.createElement("div");
                    d.className = "suggest-item";
                    d.textContent = item;
                    d.onclick = () => {
                        locInput.value = item;
                        locSug.style.display = "none";
                    };
                    locSug.appendChild(d);
                });
                locSug.style.display = "block";
            }, 300);
        });
        document.addEventListener("click", e => {
            if (!locInput.contains(e.target)) locSug.style.display = "none";
        });

        // ── Toggle Comments ──
        function toggleComments(pid, btn) {
            const body = document.getElementById("comments-body-" + pid);
            if (!body) return;
            const isHidden = (body.style.display === "none" || body.style.display === "");
            if (isHidden) {
                body.style.display = "block";
                animateCommentsOpen(body);
                loadComments(pid);
            } else {
                body.style.display = "none";
            }
        }

        // ── Load Comments ──
        async function loadComments(pid) {
            const list = document.getElementById("comments-" + pid);
            if (!list) return;
            list.innerHTML = '<div class="loading-comments">Loading...</div>';
            try {
                const res = await fetch("fetch_comments.php?post_id=" + pid);
                const text = await res.text(); // get raw text first
                let data = [];
                try {
                    data = JSON.parse(text);
                } catch (parseErr) {
                    console.error("JSON parse error for post " + pid + ":", text);
                    list.innerHTML = '<p class="no-comments">Error loading comments.</p>';
                    return;
                }
                renderComments(pid, data);
            } catch (e) {
                console.error("Fetch error:", e);
                list.innerHTML = '<p class="no-comments">Could not load comments.</p>';
            }
        }

        function renderComments(pid, comments) {
            const list = document.getElementById("comments-" + pid);
            if (!comments.length) {
                list.innerHTML = '<p class="no-comments">No comments yet. Be first!</p>';
                return;
            }
            list.innerHTML = comments.map(c => `
        <div class="comment">
            <span class="comment-author">${escHtml(c.username)}</span>
            <span class="comment-text">${escHtml(c.content)}</span>
            <span class="comment-time">${c.created_at}</span>
        </div>
    `).join("");
        }

        // ── Add Comment (realtime, no page reload) ──
        async function addComment(pid) {
            const input = document.getElementById("c-" + pid);
            const content = input.value.trim();
            if (!content) return;

            input.value = "";
            const res = await fetch("add_comment.php", {
                method: "POST",
                headers: {
                    "Content-Type": "application/x-www-form-urlencoded"
                },
                body: `post_id=${pid}&content=${encodeURIComponent(content)}`
            });
            const data = await res.json();

            if (data.ok) {
                const list = document.getElementById("comments-" + pid);
                const placeholder = list.querySelector(".no-comments");
                if (placeholder) placeholder.remove();

                const div = document.createElement("div");
                div.className = "comment new-comment";
                div.innerHTML =
                    `<span class="comment-author">${escHtml(data.comment.username)}</span>` +
                    `<span class="comment-text">${escHtml(data.comment.content)}</span>` +
                    `<span class="comment-time">Just now</span>`;
                list.appendChild(div);
                list.scrollTop = list.scrollHeight;
                // Animate new comment
                if (typeof gsap !== "undefined") {
                    gsap.from(div, {
                        x: 20,
                        opacity: 0,
                        duration: 0.35,
                        ease: "power2.out"
                    });
                }
            }
        }

        // ── Like / Dislike ──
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
                const card = document.getElementById("post-" + pid);
                card.querySelector(".like-count").textContent = data.likes;
                card.querySelector(".dislike-count").textContent = data.dislikes;
                // Toggle active state
                btn.classList.toggle("active");
            }
        }

        // ── Star Rating ──
        async function rate(pid, score, container) {
            const stars = container.querySelectorAll(".star");
            stars.forEach((s, i) => s.classList.toggle("active", i < score));

            const res = await fetch("rate.php", {
                method: "POST",
                headers: {
                    "Content-Type": "application/x-www-form-urlencoded"
                },
                body: `post_id=${pid}&score=${score}`
            });
            const data = await res.json();
            if (data.ok) {
                document.getElementById("avg-" + pid).textContent =
                    `⭐ ${data.avg} (${data.total})`;
            }
        }

        // ── Escape HTML helper ──
        function escHtml(str) {
            return String(str).replace(/&/g, "&amp;").replace(/</g, "&lt;")
                .replace(/>/g, "&gt;").replace(/"/g, "&quot;");
        }
    </script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.js"></script>
    <script>
        // ── Leaflet Maps: geocode location name and render map ──
        const mapInstances = {};

        async function initMap(divId, locationName) {
            if (mapInstances[divId]) return;
            const container = document.getElementById(divId);
            if (!container) return;

            // Nominatim rate limit: 1 request/sec. Add small random delay for multiple maps.
            await new Promise(r => setTimeout(r, Math.random() * 800));

            try {
                const url = "https://nominatim.openstreetmap.org/search?format=json&limit=1&q=" + encodeURIComponent(locationName) + "&countrycodes=bd";
                const res = await fetch(url, {
                    headers: {
                        "Accept-Language": "en",
                        "User-Agent": "CampusConnect/1.0"
                    }
                });
                const data = await res.json();

                if (!data.length) {
                    // Try without country filter
                    const res2 = await fetch("https://nominatim.openstreetmap.org/search?format=json&limit=1&q=" + encodeURIComponent(locationName));
                    const data2 = await res2.json();
                    if (!data2.length) {
                        container.innerHTML = '<div style="display:flex;align-items:center;justify-content:center;height:100%;color:var(--text-muted);font-size:13px;flex-direction:column;gap:6px"><span style="font-size:28px">📍</span><span>' + locationName + '</span></div>';
                        return;
                    }
                    renderMap(divId, parseFloat(data2[0].lat), parseFloat(data2[0].lon), locationName);
                    return;
                }

                renderMap(divId, parseFloat(data[0].lat), parseFloat(data[0].lon), locationName);

            } catch (e) {
                container.innerHTML = '<div style="display:flex;align-items:center;justify-content:center;height:100%;color:var(--text-muted);font-size:13px;">📍 ' + locationName + '</div>';
            }
        }

        function renderMap(divId, lat, lng, label) {
            const map = L.map(divId, {
                zoomControl: true,
                scrollWheelZoom: false
            }).setView([lat, lng], 15);
            mapInstances[divId] = map;
            L.tileLayer("https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png", {
                attribution: '© <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
                maxZoom: 19
            }).addTo(map);
            L.marker([lat, lng])
                .addTo(map)
                .bindPopup("<b>" + label + "</b>", {
                    maxWidth: 200
                })
                .openPopup();
        }

        // Initialize maps lazily using IntersectionObserver
        // This prevents rate-limiting from Nominatim when many maps load at once
        const mapObserver = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    const el = entry.target;
                    if (!el.dataset.initialized) {
                        el.dataset.initialized = "1";
                        initMap(el.id, el.dataset.location);
                        mapObserver.unobserve(el);
                    }
                }
            });
        }, {
            threshold: 0.1
        });

        document.querySelectorAll(".leaflet-map").forEach(el => {
            // Show loading placeholder
            el.innerHTML = '<div style="display:flex;align-items:center;justify-content:center;height:100%;color:var(--text-muted);font-size:13px;">🗺️ Loading map...</div>';
            mapObserver.observe(el);
        });
    </script>

    <script>
        // ══════════════════════════════════════════
        //  GSAP Animations — CampusConnect
        // ══════════════════════════════════════════
        gsap.registerPlugin(ScrollTrigger);

        // 1. Navbar slide down on load
        gsap.from(".navbar", {
            y: -80,
            opacity: 0,
            duration: 0.7,
            ease: "power3.out"
        });

        // 2. Sidebar cards stagger in
        gsap.from(".sidebar-card", {
            x: -40,
            opacity: 0,
            duration: 0.6,
            stagger: 0.15,
            ease: "power2.out",
            delay: 0.3
        });

        // 3. Post cards animate in on scroll
        gsap.utils.toArray(".post-card").forEach((card, i) => {
            gsap.from(card, {
                scrollTrigger: {
                    trigger: card,
                    start: "top 92%",
                    toggleActions: "play none none none"
                },
                y: 50,
                opacity: 0,
                duration: 0.55,
                delay: i === 0 ? 0.2 : 0,
                ease: "power2.out"
            });
        });

        // 4. Like/Dislike button pop animation
        document.querySelectorAll(".action-btn").forEach(btn => {
            btn.addEventListener("click", function() {
                gsap.fromTo(this, {
                    scale: 0.85
                }, {
                    scale: 1,
                    duration: 0.35,
                    ease: "elastic.out(1, 0.4)"
                });
            });
        });

        // 5. Star rating hover bounce
        document.querySelectorAll(".star").forEach(star => {
            star.addEventListener("mouseenter", function() {
                gsap.to(this, {
                    scale: 1.4,
                    duration: 0.2,
                    ease: "power1.out"
                });
            });
            star.addEventListener("mouseleave", function() {
                gsap.to(this, {
                    scale: 1,
                    duration: 0.2,
                    ease: "power1.in"
                });
            });
            star.addEventListener("click", function() {
                gsap.fromTo(this, {
                    scale: 1.5,
                    rotation: -15
                }, {
                    scale: 1,
                    rotation: 0,
                    duration: 0.4,
                    ease: "elastic.out(1, 0.5)"
                });
            });
        });

        // 6. Comment box GSAP animation — called from toggleComments after display:block
        function animateCommentsOpen(body) {
            if (typeof gsap !== "undefined") {
                gsap.fromTo(body, {
                    opacity: 0,
                    y: -10
                }, {
                    opacity: 1,
                    y: 0,
                    duration: 0.3,
                    ease: "power2.out"
                });
            }
        }

        // 8. Pagination buttons hover lift
        document.querySelectorAll(".page-btn").forEach(btn => {
            btn.addEventListener("mouseenter", () => gsap.to(btn, {
                y: -2,
                duration: 0.15
            }));
            btn.addEventListener("mouseleave", () => gsap.to(btn, {
                y: 0,
                duration: 0.15
            }));
        });

        // 9. Logo pulse on hover
        const logo = document.querySelector(".nav-logo");
        if (logo) {
            logo.addEventListener("mouseenter", () =>
                gsap.to(".logo-icon", {
                    rotation: 8,
                    scale: 1.1,
                    duration: 0.2,
                    ease: "power1.out"
                })
            );
            logo.addEventListener("mouseleave", () =>
                gsap.to(".logo-icon", {
                    rotation: 0,
                    scale: 1,
                    duration: 0.2,
                    ease: "power1.in"
                })
            );
        }
    </script>
</body>

</html>