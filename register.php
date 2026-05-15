<?php
include "db.php";

$errors = [];
$success = false;

if ($_SERVER["REQUEST_METHOD"] === "POST") {
  $username = trim($_POST["username"] ?? "");
  $email    = trim($_POST["email"] ?? "");
  $password = $_POST["password"] ?? "";
  $confirm  = $_POST["confirm_password"] ?? "";

  // Validation
  if (strlen($username) < 3) $errors[] = "Username must be at least 3 characters.";
  if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = "Invalid email address.";
  if (strlen($password) < 6) $errors[] = "Password must be at least 6 characters.";
  if ($password !== $confirm) $errors[] = "Passwords do not match.";

  if (empty($errors)) {
    // Check duplicate username/email
    $stmt = $conn->prepare("SELECT user_id FROM users WHERE username=? OR email=?");
    if (!$stmt) {
      $errors[] = "DB error: " . $conn->error;
    } else {
      $stmt->bind_param("ss", $username, $email);
      $stmt->execute();
      $stmt->store_result();
      if ($stmt->num_rows > 0) {
        $errors[] = "Username or email already exists.";
      } else {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $code = strval(rand(100000, 999999));

        $ins = $conn->prepare("INSERT INTO users(username,email,password,verification_code) VALUES(?,?,?,?)");
        if (!$ins) {
          $errors[] = "DB error: " . $conn->error;
        } else {
          $ins->bind_param("ssss", $username, $email, $hash, $code);
          if ($ins->execute()) {
            $success = true;
            $shown_code = $code;
          } else {
            $errors[] = "Registration failed. Please try again.";
          }
        } // end $ins check
      }
    } // end $stmt check
  }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>CampusConnect — Register</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;600;700;800&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="style.css">
</head>

<body class="auth-page">

  <div class="auth-split">
    <div class="auth-brand">
      <div class="brand-content">
        <div class="logo-mark">CC</div>
        <h1 class="brand-title">Campus<br>Connect</h1>
        <p class="brand-sub">Your university's social hub — posts, events, marketplace & more.</p>
        <div class="brand-features">
          <span>📢 Social Feed</span>
          <span>📅 Events</span>
          <span>🛒 Marketplace</span>
          <span>👥 Study Groups</span>
        </div>
      </div>
    </div>

    <div class="auth-form-panel">
      <div class="auth-card">
        <h2 class="auth-title">Create Account</h2>
        <p class="auth-desc">Join your campus community today</p>

        <?php if ($success): ?>
          <div class="alert alert-success">
            🎉 Account created successfully!
            <br><br>
            Your verification code is:
            <div class="verify-code-box"><?= htmlspecialchars($shown_code) ?></div>
            Copy this code, then go verify your account.
            <br><a href="verify.php?username=<?= urlencode($_POST["username"] ?? "") ?>" class="link" style="margin-top:8px;display:inline-block;">Go to Verify Page →</a>
          </div>
        <?php endif; ?>

        <?php if (!empty($errors)): ?>
          <div class="alert alert-error">
            <?php foreach ($errors as $e) echo "<p>⚠ $e</p>"; ?>
          </div>
        <?php endif; ?>

        <form method="POST" class="auth-form" autocomplete="off">
          <div class="input-group">
            <label>Username</label>
            <input type="text" name="username" id="username" placeholder="e.g. john_doe" required
              value="<?= htmlspecialchars($_POST['username'] ?? '') ?>">
            <span id="username-msg" class="field-hint"></span>
          </div>

          <div class="input-group">
            <label>Email</label>
            <input type="email" name="email" placeholder="you@university.edu" required
              value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
          </div>

          <div class="input-group">
            <label>Password</label>
            <input type="password" name="password" placeholder="Min. 6 characters" required>
          </div>

          <div class="input-group">
            <label>Confirm Password</label>
            <input type="password" name="confirm_password" placeholder="Repeat password" required>
          </div>

          <button type="submit" class="btn-primary btn-full">Create Account</button>
        </form>

        <p class="auth-switch">Already have an account? <a href="login.php" class="link">Sign in</a></p>
      </div>
    </div>
  </div>

  <script>
    const usernameInput = document.getElementById("username");
    const usernameMsg = document.getElementById("username-msg");
    let debounceTimer;

    usernameInput.addEventListener("input", () => {
      clearTimeout(debounceTimer);
      const val = usernameInput.value.trim();
      if (val.length < 3) {
        usernameMsg.textContent = "";
        return;
      }

      debounceTimer = setTimeout(async () => {
        const res = await fetch("check_username.php?username=" + encodeURIComponent(val));
        const data = await res.json();
        if (data.exists) {
          usernameMsg.textContent = "❌ Username taken";
          usernameMsg.className = "field-hint hint-error";
        } else {
          usernameMsg.textContent = "✅ Available";
          usernameMsg.className = "field-hint hint-ok";
        }
      }, 400);
    });
  </script>
</body>

</html>