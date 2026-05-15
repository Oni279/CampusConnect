<?php
include "db.php";

$message = "";
$success = false;

if ($_SERVER["REQUEST_METHOD"] === "POST") {
  $username = trim($_POST["username"] ?? "");
  $code     = trim($_POST["code"] ?? "");

  $stmt = $conn->prepare("SELECT user_id, verified FROM users WHERE username=? AND verification_code=?");
  $stmt->bind_param("ss", $username, $code);
  $stmt->execute();
  $result = $stmt->get_result();
  $user   = $result->fetch_assoc();

  if ($user) {
    if ($user["verified"]) {
      $message = "Account already verified. <a href='login.php'>Login →</a>";
    } else {
      $upd = $conn->prepare("UPDATE users SET verified=1, verification_code=NULL WHERE username=?");
      $upd->bind_param("s", $username);
      $upd->execute();
      $success = true;
      $message = "✅ Account verified! You can now log in.";
    }
  } else {
    $message = "❌ Invalid username or verification code.";
  }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>CampusConnect — Verify Account</title>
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
        <p class="brand-sub">One step away from joining your campus community.</p>
      </div>
    </div>

    <div class="auth-form-panel">
      <div class="auth-card">
        <h2 class="auth-title">Verify Account</h2>
        <p class="auth-desc">Enter your username and the 6-digit code sent to your email</p>

        <?php if ($message): ?>
          <div class="alert <?= $success ? 'alert-success' : 'alert-error' ?>">
            <?= $message ?>
            <?php if ($success): ?>
              <br><a href="login.php" class="link">Go to Login →</a>
            <?php endif; ?>
          </div>
        <?php endif; ?>

        <?php if (!$success): ?>
          <form method="POST" class="auth-form">
            <div class="input-group">
              <label>Username</label>
              <input type="text" name="username" placeholder="Your username" required
                value="<?= htmlspecialchars($_POST['username'] ?? $_GET['username'] ?? '') ?>">
            </div>

            <div class="input-group">
              <label>Verification Code</label>
              <input type="text" name="code" placeholder="6-digit code" maxlength="6" required>
            </div>

            <button type="submit" class="btn-primary btn-full">Verify Account</button>
          </form>
        <?php endif; ?>

        <p class="auth-switch">Back to <a href="login.php" class="link">Login</a></p>
      </div>
    </div>
  </div>

</body>

</html>