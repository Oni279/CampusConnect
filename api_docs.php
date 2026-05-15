<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CampusConnect — API Docs</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Syne:wght@700;800&family=DM+Sans:wght@400;500&family=DM+Mono:wght@400;500&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg: #080d1a;
            --surface: #0e1628;
            --card: rgba(255, 255, 255, 0.04);
            --border: rgba(255, 255, 255, 0.08);
            --accent: #3b8ef3;
            --accent2: #7c3aed;
            --text: #f0f4ff;
            --muted: #8a9bbf;
            --success: #22c55e;
            --warning: #f59e0b;
            --error: #ef4444;
            --get: #22c55e;
            --post: #3b8ef3;
            --delete: #ef4444;
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: 'DM Sans', sans-serif;
            background: var(--bg);
            color: var(--text);
            line-height: 1.6;
        }

        code,
        pre {
            font-family: 'DM Mono', monospace;
        }

        .hero {
            background: linear-gradient(135deg, rgba(59, 142, 243, 0.08), rgba(124, 58, 237, 0.08));
            border-bottom: 1px solid var(--border);
            padding: 50px 40px;
            text-align: center;
        }

        .hero-logo {
            font-family: 'Syne', sans-serif;
            font-size: 14px;
            font-weight: 700;
            color: var(--accent);
            letter-spacing: .15em;
            text-transform: uppercase;
            margin-bottom: 16px;
        }

        .hero h1 {
            font-family: 'Syne', sans-serif;
            font-size: 42px;
            font-weight: 800;
            background: linear-gradient(135deg, var(--text), var(--accent));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .hero p {
            color: var(--muted);
            font-size: 16px;
            margin-top: 10px;
        }

        .base-url {
            display: inline-block;
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 8px;
            padding: 10px 20px;
            font-family: 'DM Mono', monospace;
            font-size: 14px;
            color: var(--accent);
            margin-top: 20px;
        }

        .container {
            max-width: 900px;
            margin: 0 auto;
            padding: 40px 24px;
        }

        h2 {
            font-family: 'Syne', sans-serif;
            font-size: 22px;
            margin: 40px 0 16px;
            color: var(--text);
            border-left: 3px solid var(--accent);
            padding-left: 14px;
        }

        .endpoint {
            background: var(--card);
            border: 1px solid var(--border);
            border-radius: 12px;
            margin-bottom: 14px;
            overflow: hidden;
            transition: border-color .2s;
        }

        .endpoint:hover {
            border-color: rgba(59, 142, 243, 0.3);
        }

        .endpoint-header {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 14px 18px;
            cursor: pointer;
            user-select: none;
        }

        .endpoint-header:hover {
            background: rgba(255, 255, 255, 0.02);
        }

        .method {
            font-family: 'DM Mono', monospace;
            font-size: 12px;
            font-weight: 500;
            padding: 3px 10px;
            border-radius: 6px;
            min-width: 64px;
            text-align: center;
            flex-shrink: 0;
        }

        .GET {
            background: rgba(34, 197, 94, 0.15);
            color: var(--get);
            border: 1px solid rgba(34, 197, 94, 0.3);
        }

        .POST {
            background: rgba(59, 142, 243, 0.15);
            color: var(--post);
            border: 1px solid rgba(59, 142, 243, 0.3);
        }

        .DELETE {
            background: rgba(239, 68, 68, 0.15);
            color: var(--delete);
            border: 1px solid rgba(239, 68, 68, 0.3);
        }

        .endpoint-path {
            font-family: 'DM Mono', monospace;
            font-size: 14px;
            color: var(--text);
            flex: 1;
        }

        .endpoint-desc {
            font-size: 13px;
            color: var(--muted);
        }

        .auth-badge {
            font-size: 11px;
            background: rgba(245, 158, 11, 0.15);
            color: var(--warning);
            border: 1px solid rgba(245, 158, 11, 0.3);
            border-radius: 99px;
            padding: 2px 8px;
            flex-shrink: 0;
        }

        .endpoint-body {
            padding: 0 18px 18px;
            border-top: 1px solid var(--border);
        }

        .label {
            font-size: 11px;
            font-weight: 600;
            letter-spacing: .08em;
            text-transform: uppercase;
            color: var(--muted);
            margin: 14px 0 8px;
        }

        .params-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 13px;
        }

        .params-table th {
            text-align: left;
            padding: 6px 10px;
            color: var(--muted);
            font-weight: 500;
            border-bottom: 1px solid var(--border);
        }

        .params-table td {
            padding: 7px 10px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.04);
        }

        .params-table td:first-child {
            font-family: 'DM Mono', monospace;
            color: var(--accent);
        }

        .params-table td:nth-child(2) {
            color: var(--warning);
        }

        .req {
            color: var(--error) !important;
        }

        pre {
            background: #020509;
            border: 1px solid var(--border);
            border-radius: 8px;
            padding: 14px 16px;
            font-size: 13px;
            overflow-x: auto;
            color: #a5f3fc;
            line-height: 1.7;
        }

        .toggle-icon {
            color: var(--muted);
            font-size: 12px;
            transition: transform .2s;
        }

        .endpoint.open .toggle-icon {
            transform: rotate(180deg);
        }

        .endpoint-body {
            display: none;
        }

        .endpoint.open .endpoint-body {
            display: block;
        }
    </style>
</head>

<body>

    <div class="hero">
        <div class="hero-logo">CampusConnect</div>
        <h1>REST API Documentation</h1>
        <p>All endpoints return JSON. Authentication uses PHP sessions.</p>
        <div class="base-url">Base URL: http://localhost/campusconnect/api.php</div>
    </div>

    <div class="container">

        <!-- AUTH -->
        <h2>🔐 Authentication</h2>

        <div class="endpoint">
            <div class="endpoint-header" onclick="toggleEndpoint(this)">
                <span class="method POST">POST</span>
                <span class="endpoint-path">api.php?resource=auth&action=login</span>
                <span class="endpoint-desc">Login to your account</span>
                <span class="toggle-icon">▼</span>
            </div>
            <div class="endpoint-body">
                <div class="label">Request Body (JSON or form-data)</div>
                <table class="params-table">
                    <tr>
                        <th>Field</th>
                        <th>Type</th>
                        <th>Description</th>
                    </tr>
                    <tr>
                        <td>username</td>
                        <td class="req">required</td>
                        <td>Your username</td>
                    </tr>
                    <tr>
                        <td>password</td>
                        <td class="req">required</td>
                        <td>Your password</td>
                    </tr>
                </table>
                <div class="label">Example Response</div>
                <pre>{"success": true, "message": "Login successful", "user": {"user_id": 1, "username": "john"}}</pre>
            </div>
        </div>

        <div class="endpoint">
            <div class="endpoint-header" onclick="toggleEndpoint(this)">
                <span class="method POST">POST</span>
                <span class="endpoint-path">api.php?resource=auth&action=logout</span>
                <span class="endpoint-desc">Logout current session</span>
                <span class="auth-badge">🔒 Auth</span>
                <span class="toggle-icon">▼</span>
            </div>
            <div class="endpoint-body">
                <div class="label">Example Response</div>
                <pre>{"success": true, "message": "Logged out successfully"}</pre>
            </div>
        </div>

        <!-- POSTS -->
        <h2>📢 Posts</h2>

        <div class="endpoint">
            <div class="endpoint-header" onclick="toggleEndpoint(this)">
                <span class="method GET">GET</span>
                <span class="endpoint-path">api.php?resource=posts</span>
                <span class="endpoint-desc">List all posts (paginated)</span>
                <span class="toggle-icon">▼</span>
            </div>
            <div class="endpoint-body">
                <div class="label">Query Parameters</div>
                <table class="params-table">
                    <tr>
                        <th>Param</th>
                        <th>Type</th>
                        <th>Description</th>
                    </tr>
                    <tr>
                        <td>page</td>
                        <td>integer</td>
                        <td>Page number (default: 1)</td>
                    </tr>
                    <tr>
                        <td>per_page</td>
                        <td>integer</td>
                        <td>Posts per page, max 20 (default: 5)</td>
                    </tr>
                    <tr>
                        <td>type</td>
                        <td>string</td>
                        <td>Filter: all, general, event, marketplace, study_group</td>
                    </tr>
                </table>
                <div class="label">Example Response</div>
                <pre>{"success": true, "data": [...], "pagination": {"page": 1, "per_page": 5, "total": 42, "total_pages": 9}}</pre>
            </div>
        </div>

        <div class="endpoint">
            <div class="endpoint-header" onclick="toggleEndpoint(this)">
                <span class="method GET">GET</span>
                <span class="endpoint-path">api.php?resource=posts&id={id}</span>
                <span class="endpoint-desc">Get a single post by ID</span>
                <span class="toggle-icon">▼</span>
            </div>
            <div class="endpoint-body">
                <div class="label">Example Response</div>
                <pre>{"success": true, "data": {"post_id": 5, "content": "Hello!", "likes": 3, "dislikes": 0, "avg_rating": 4.5, ...}}</pre>
            </div>
        </div>

        <div class="endpoint">
            <div class="endpoint-header" onclick="toggleEndpoint(this)">
                <span class="method POST">POST</span>
                <span class="endpoint-path">api.php?resource=posts</span>
                <span class="endpoint-desc">Create a new post</span>
                <span class="auth-badge">🔒 Auth</span>
                <span class="toggle-icon">▼</span>
            </div>
            <div class="endpoint-body">
                <div class="label">Request Body</div>
                <table class="params-table">
                    <tr>
                        <th>Field</th>
                        <th>Type</th>
                        <th>Description</th>
                    </tr>
                    <tr>
                        <td>content</td>
                        <td class="req">required</td>
                        <td>Post text content</td>
                    </tr>
                    <tr>
                        <td>post_type</td>
                        <td>string</td>
                        <td>general | event | marketplace | study_group</td>
                    </tr>
                    <tr>
                        <td>event_date</td>
                        <td>string</td>
                        <td>Date (YYYY-MM-DD) for events</td>
                    </tr>
                    <tr>
                        <td>youtube_url</td>
                        <td>string</td>
                        <td>YouTube video URL</td>
                    </tr>
                    <tr>
                        <td>location_text</td>
                        <td>string</td>
                        <td>Location name</td>
                    </tr>
                </table>
                <div class="label">Example Response</div>
                <pre>{"success": true, "message": "Post created successfully", "post_id": 12}</pre>
            </div>
        </div>

        <div class="endpoint">
            <div class="endpoint-header" onclick="toggleEndpoint(this)">
                <span class="method DELETE">DELETE</span>
                <span class="endpoint-path">api.php?resource=posts&id={id}</span>
                <span class="endpoint-desc">Delete your own post</span>
                <span class="auth-badge">🔒 Auth</span>
                <span class="toggle-icon">▼</span>
            </div>
            <div class="endpoint-body">
                <div class="label">Example Response</div>
                <pre>{"success": true, "message": "Post deleted successfully"}</pre>
            </div>
        </div>

        <!-- COMMENTS -->
        <h2>💬 Comments</h2>

        <div class="endpoint">
            <div class="endpoint-header" onclick="toggleEndpoint(this)">
                <span class="method GET">GET</span>
                <span class="endpoint-path">api.php?resource=comments&id={postId}</span>
                <span class="endpoint-desc">Get all comments for a post</span>
                <span class="toggle-icon">▼</span>
            </div>
            <div class="endpoint-body">
                <div class="label">Example Response</div>
                <pre>{"success": true, "data": [{"comment_id": 1, "username": "alice", "content": "Great post!", "created_at": "..."}], "total": 1}</pre>
            </div>
        </div>

        <div class="endpoint">
            <div class="endpoint-header" onclick="toggleEndpoint(this)">
                <span class="method POST">POST</span>
                <span class="endpoint-path">api.php?resource=comments</span>
                <span class="endpoint-desc">Add a comment to a post</span>
                <span class="auth-badge">🔒 Auth</span>
                <span class="toggle-icon">▼</span>
            </div>
            <div class="endpoint-body">
                <div class="label">Request Body</div>
                <table class="params-table">
                    <tr>
                        <th>Field</th>
                        <th>Type</th>
                        <th>Description</th>
                    </tr>
                    <tr>
                        <td>post_id</td>
                        <td class="req">required</td>
                        <td>ID of the post to comment on</td>
                    </tr>
                    <tr>
                        <td>content</td>
                        <td class="req">required</td>
                        <td>Comment text</td>
                    </tr>
                </table>
                <div class="label">Example Response</div>
                <pre>{"success": true, "message": "Comment added", "comment_id": 7}</pre>
            </div>
        </div>

        <!-- USERS -->
        <h2>👤 Users</h2>

        <div class="endpoint">
            <div class="endpoint-header" onclick="toggleEndpoint(this)">
                <span class="method GET">GET</span>
                <span class="endpoint-path">api.php?resource=users&id={id}</span>
                <span class="endpoint-desc">Get a user's public profile</span>
                <span class="toggle-icon">▼</span>
            </div>
            <div class="endpoint-body">
                <div class="label">Example Response</div>
                <pre>{"success": true, "data": {"user_id": 1, "username": "john", "post_count": 12, "comment_count": 34, "created_at": "..."}}</pre>
            </div>
        </div>

        <!-- REACTIONS -->
        <h2>👍 Reactions</h2>

        <div class="endpoint">
            <div class="endpoint-header" onclick="toggleEndpoint(this)">
                <span class="method POST">POST</span>
                <span class="endpoint-path">api.php?resource=reactions</span>
                <span class="endpoint-desc">Like or dislike a post (toggles)</span>
                <span class="auth-badge">🔒 Auth</span>
                <span class="toggle-icon">▼</span>
            </div>
            <div class="endpoint-body">
                <div class="label">Request Body</div>
                <table class="params-table">
                    <tr>
                        <th>Field</th>
                        <th>Type</th>
                        <th>Description</th>
                    </tr>
                    <tr>
                        <td>post_id</td>
                        <td class="req">required</td>
                        <td>Post to react to</td>
                    </tr>
                    <tr>
                        <td>type</td>
                        <td class="req">required</td>
                        <td>"like" or "dislike"</td>
                    </tr>
                </table>
                <div class="label">Example Response</div>
                <pre>{"success": true, "action": "added", "likes": 5, "dislikes": 1}</pre>
            </div>
        </div>

        <!-- RATINGS -->
        <h2>⭐ Ratings</h2>

        <div class="endpoint">
            <div class="endpoint-header" onclick="toggleEndpoint(this)">
                <span class="method POST">POST</span>
                <span class="endpoint-path">api.php?resource=ratings</span>
                <span class="endpoint-desc">Rate a post (1–5 stars)</span>
                <span class="auth-badge">🔒 Auth</span>
                <span class="toggle-icon">▼</span>
            </div>
            <div class="endpoint-body">
                <div class="label">Request Body</div>
                <table class="params-table">
                    <tr>
                        <th>Field</th>
                        <th>Type</th>
                        <th>Description</th>
                    </tr>
                    <tr>
                        <td>post_id</td>
                        <td class="req">required</td>
                        <td>Post to rate</td>
                    </tr>
                    <tr>
                        <td>score</td>
                        <td class="req">required</td>
                        <td>Integer between 1 and 5</td>
                    </tr>
                </table>
                <div class="label">Example Response</div>
                <pre>{"success": true, "message": "Rating saved", "avg_score": 4.2, "total": 8}</pre>
            </div>
        </div>

        <br><br>
    </div>

    <script>
        function toggleEndpoint(header) {
            header.parentElement.classList.toggle("open");
        }
        // Open first endpoint by default
        document.querySelector(".endpoint").classList.add("open");
        toggleEndpoint(document.querySelector(".endpoint .endpoint-header"));
    </script>
</body>

</html>