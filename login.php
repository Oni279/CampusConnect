<?php
include "db.php";

if (!empty($_SESSION["user_id"])) {
  header("Location: " . (($_SESSION["role"] ?? "") === "admin" ? "admin/dashboard.php" : "home.php"));
  exit;
}

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
  $u = trim($_POST["username"] ?? "");
  $p = $_POST["password"] ?? "";

  $stmt = $conn->prepare("SELECT user_id, username, password, verified, role, is_banned FROM users WHERE username=?");
  $stmt->bind_param("s", $u);
  $stmt->execute();
  $user = $stmt->get_result()->fetch_assoc();

  if ($user && password_verify($p, $user["password"])) {
    if (!$user["verified"]) {
      $error = "Please verify your account first. <a href='verify.php'>Verify →</a>";
    } elseif ($user["is_banned"]) {
      $error = "Your account has been banned. Contact admin.";
    } else {
      session_regenerate_id(true);
      $_SESSION["user_id"]  = $user["user_id"];
      $_SESSION["username"] = $user["username"];
      $_SESSION["role"]     = $user["role"] ?? "user";

      if ($_SESSION["role"] === "admin") {
        header("Location: admin/dashboard.php");
      } else {
        header("Location: home.php");
      }
      exit;
    }
  } else {
    $error = "Invalid username or password.";
  }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>CampusConnect — Login</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;600;700;800&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="style.css">
  <style>
    /* Role toggle tabs */
    .role-tabs {
      display: flex;
      gap: 0;
      background: rgba(255, 255, 255, 0.04);
      border: 1px solid var(--border);
      border-radius: 10px;
      padding: 4px;
      margin-bottom: 24px;
    }

    .role-tab {
      flex: 1;
      text-align: center;
      padding: 9px 12px;
      border-radius: 7px;
      font-size: 14px;
      font-weight: 600;
      cursor: pointer;
      transition: all .2s;
      color: var(--text-secondary);
      border: none;
      background: transparent;
      font-family: 'DM Sans', sans-serif;
      display: flex;
      align-items: center;
      justify-content: center;
      gap: 7px;
      text-decoration: none;
    }

    .role-tab.active-user {
      background: var(--accent);
      color: #fff;
      box-shadow: 0 2px 12px rgba(59, 142, 243, 0.35);
    }

    .role-tab.active-admin {
      background: #ef4444;
      color: #fff;
      box-shadow: 0 2px 12px rgba(239, 68, 68, 0.35);
    }

    .role-tab:hover:not(.active-user):not(.active-admin) {
      background: rgba(255, 255, 255, 0.06);
      color: var(--text-primary);
    }

    /* Admin mode styling */
    body.admin-mode .auth-brand {
      background: linear-gradient(160deg, rgba(239, 68, 68, 0.08) 0%, rgba(124, 58, 237, 0.08) 100%);
    }

    body.admin-mode .logo-mark {
      background: linear-gradient(135deg, #ef4444, #dc2626) !important;
      box-shadow: 0 0 40px rgba(239, 68, 68, 0.4) !important;
    }

    body.admin-mode .brand-title {
      background: linear-gradient(135deg, var(--text-primary), #ef4444);
      -webkit-background-clip: text;
      -webkit-text-fill-color: transparent;
      background-clip: text;
    }

    body.admin-mode input:focus {
      border-color: #ef4444 !important;
      background: rgba(239, 68, 68, 0.04) !important;
    }

    .admin-submit {
      background: linear-gradient(135deg, #ef4444, #dc2626) !important;
    }

    .admin-warning {
      display: none;
      background: rgba(239, 68, 68, 0.08);
      border: 1px solid rgba(239, 68, 68, 0.2);
      border-radius: 8px;
      padding: 10px 14px;
      font-size: 13px;
      color: #fca5a5;
      margin-bottom: 16px;
      text-align: center;
    }

    .admin-warning.show {
      display: block;
    }
  </style>
</head>

<body class="auth-page" id="page-body">

  <div class="auth-split">
    <!-- Brand panel -->
    <div class="auth-brand">
      <div class="brand-content">
        <div class="logo-mark" id="logo-mark">CC</div>
        <h1 class="brand-title">Campus<br>Connect</h1>
        <p class="brand-sub" id="brand-sub">Connect, collaborate, and thrive with your campus community.</p>
        <div class="brand-features" id="brand-features">
          <span>📢 Social Feed</span>
          <span>📅 Events</span>
          <span>🛒 Marketplace</span>
          <span>👥 Study Groups</span>
        </div>
      </div>
    </div>

    <!-- Form panel -->
    <div class="auth-form-panel">
      <div class="auth-card">

        <!-- Role Toggle -->
        <div class="role-tabs">
          <button class="role-tab active-user" id="tab-user" onclick="switchRole('user')">
            👤 User Login
          </button>
          <button class="role-tab" id="tab-admin" onclick="switchRole('admin')">
            🛡️ Admin Login
          </button>
        </div>

        <h2 class="auth-title" id="form-title">Welcome Back</h2>
        <p class="auth-desc" id="form-desc">Sign in to your account</p>

        <!-- Admin warning -->
        <div class="admin-warning" id="admin-warning">
          🛡️ Restricted Area — Admin credentials required
        </div>

        <?php if ($error): ?>
          <div class="alert alert-error"><?= $error ?></div>
        <?php endif; ?>

        <!-- User login form -->
        <form method="POST" class="auth-form" id="user-form">
          <div class="input-group">
            <label>Username</label>
            <input type="text" name="username" placeholder="Your username" required autofocus
              value="<?= htmlspecialchars($_POST['username'] ?? '') ?>">
          </div>
          <div class="input-group">
            <label>Password</label>
            <input type="password" name="password" placeholder="Your password" required>
          </div>
          <button type="submit" class="btn-primary btn-full" id="submit-btn">Sign In</button>
        </form>

        <div style="margin-top:20px;text-align:center;" id="switch-links">
          <p class="auth-switch">Don't have an account? <a href="register.php" class="link">Register</a></p>
        </div>

        <!-- Admin redirect note (hidden by default) -->
        <div style="display:none;text-align:center;margin-top:16px;" id="admin-redirect-note">
          <p style="font-size:13px;color:var(--text-secondary);">
            You will be redirected to the admin panel after login.
          </p>
          <p style="margin-top:8px;font-size:13px;color:var(--text-secondary);">
            Not an admin? <a href="#" onclick="switchRole('user');return false;" class="link">User Login →</a>
          </p>
        </div>

      </div>
    </div>
  </div>

  <script>
    function switchRole(role) {
      const body = document.getElementById("page-body");
      const tabUser = document.getElementById("tab-user");
      const tabAdmin = document.getElementById("tab-admin");
      const title = document.getElementById("form-title");
      const desc = document.getElementById("form-desc");
      const warning = document.getElementById("admin-warning");
      const submitBtn = document.getElementById("submit-btn");
      const switchLinks = document.getElementById("switch-links");
      const adminNote = document.getElementById("admin-redirect-note");
      const logoMark = document.getElementById("logo-mark");
      const brandSub = document.getElementById("brand-sub");

      if (role === "admin") {
        // Switch to admin mode
        tabUser.classList.remove("active-user");
        tabAdmin.classList.add("active-admin");
        body.classList.add("admin-mode");

        title.textContent = "Admin Sign In";
        desc.textContent = "Sign in with your administrator credentials";
        warning.classList.add("show");
        submitBtn.classList.add("admin-submit");
        submitBtn.textContent = "🛡️ Sign In as Admin";
        switchLinks.style.display = "none";
        adminNote.style.display = "block";
        logoMark.textContent = "🛡️";
        brandSub.textContent = "Administration panel for CampusConnect. Authorized personnel only.";

        // After short delay, redirect to admin login page
        setTimeout(() => {
          window.location.href = "admin_login.php";
        }, 600);

      } else {
        // Switch to user mode
        tabAdmin.classList.remove("active-admin");
        tabUser.classList.add("active-user");
        body.classList.remove("admin-mode");

        title.textContent = "Welcome Back";
        desc.textContent = "Sign in to your account";
        warning.classList.remove("show");
        submitBtn.classList.remove("admin-submit");
        submitBtn.textContent = "Sign In";
        switchLinks.style.display = "";
        adminNote.style.display = "none";
        logoMark.textContent = "CC";
        brandSub.textContent = "Connect, collaborate, and thrive with your campus community.";
      }
    }
  </script>

</body>

</html>