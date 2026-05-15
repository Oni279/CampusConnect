<?php
ob_start();
include "db.php";
ob_clean();

if (!empty($_SESSION["user_id"]) && ($_SESSION["role"] ?? "") === "admin") {
    header("Location: admin/dashboard.php");
    exit;
}

$error = "";
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $u = trim($_POST["username"] ?? "");
    $p = $_POST["password"] ?? "";

    $stmt = $conn->prepare("SELECT user_id, username, password, verified, role, is_banned FROM users WHERE username=? AND role='admin'");
    $stmt->bind_param("s", $u);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();

    if ($user && password_verify($p, $user["password"])) {
        session_regenerate_id(true);
        $_SESSION["user_id"]  = $user["user_id"];
        $_SESSION["username"] = $user["username"];
        $_SESSION["role"]     = "admin";
        header("Location: admin/dashboard.php");
        exit;
    } else {
        $error = "Invalid admin credentials.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Admin Login — CampusConnect</title>
    <link href="https://fonts.googleapis.com/css2?family=Syne:wght@700;800&family=DM+Sans:wght@400;500&display=swap" rel="stylesheet">
    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0
        }

        body {
            font-family: 'DM Sans', sans-serif;
            background: #040810;
            color: #f0f4ff;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background-image: radial-gradient(ellipse 80% 60% at 20% 0%, rgba(239, 68, 68, 0.08) 0%, transparent 60%), radial-gradient(ellipse 60% 40% at 80% 100%, rgba(124, 58, 237, 0.06) 0%, transparent 60%);
        }

        .box {
            width: 100%;
            max-width: 400px;
            padding: 0 20px;
        }

        .shield {
            width: 64px;
            height: 64px;
            background: linear-gradient(135deg, #ef4444, #dc2626);
            border-radius: 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 28px;
            margin: 0 auto 20px;
            box-shadow: 0 0 40px rgba(239, 68, 68, 0.35);
        }

        h1 {
            font-family: 'Syne', sans-serif;
            font-size: 26px;
            text-align: center;
            margin-bottom: 6px;
        }

        .sub {
            text-align: center;
            color: #8a9bbf;
            font-size: 14px;
            margin-bottom: 28px;
        }

        .card {
            background: rgba(255, 255, 255, 0.04);
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 16px;
            padding: 28px;
        }

        .err {
            background: rgba(239, 68, 68, 0.1);
            border: 1px solid rgba(239, 68, 68, 0.25);
            color: #fca5a5;
            border-radius: 8px;
            padding: 10px 14px;
            font-size: 13px;
            margin-bottom: 16px;
        }

        .field {
            margin-bottom: 16px;
        }

        label {
            font-size: 12px;
            font-weight: 600;
            color: #8a9bbf;
            text-transform: uppercase;
            letter-spacing: .07em;
            display: block;
            margin-bottom: 6px;
        }

        input {
            width: 100%;
            background: rgba(255, 255, 255, 0.04);
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 8px;
            color: #f0f4ff;
            padding: 11px 14px;
            font-size: 15px;
            font-family: 'DM Sans', sans-serif;
            transition: border-color .2s;
        }

        input:focus {
            outline: none;
            border-color: #ef4444;
        }

        button {
            width: 100%;
            background: linear-gradient(135deg, #ef4444, #dc2626);
            border: none;
            border-radius: 8px;
            color: #fff;
            padding: 13px;
            font-size: 15px;
            font-weight: 600;
            font-family: 'DM Sans', sans-serif;
            cursor: pointer;
            margin-top: 8px;
            transition: opacity .2s;
        }

        button:hover {
            opacity: .88;
        }

        .back {
            text-align: center;
            margin-top: 18px;
            font-size: 13px;
            color: #8a9bbf;
        }

        .back a {
            color: #ef4444;
            text-decoration: none;
        }

        .warning {
            background: rgba(245, 158, 11, 0.1);
            border: 1px solid rgba(245, 158, 11, 0.25);
            color: #fbbf24;
            border-radius: 8px;
            padding: 10px 14px;
            font-size: 12px;
            margin-top: 16px;
            text-align: center;
        }
    </style>
</head>

<body>
    <div class="box">
        <div class="shield">🛡️</div>
        <h1>Admin Panel</h1>
        <p class="sub">CampusConnect Administration</p>
        <div class="card">
            <?php if ($error): ?><div class="err">⚠ <?= $error ?></div><?php endif; ?>
            <form method="POST">
                <div class="field">
                    <label>Admin Username</label>
                    <input name="username" placeholder="admin" required autofocus value="<?= htmlspecialchars($_POST['username'] ?? '') ?>">
                </div>
                <div class="field">
                    <label>Password</label>
                    <input type="password" name="password" placeholder="••••••••" required>
                </div>
                <button type="submit">🔐 Sign In as Admin</button>
            </form>
            <div class="warning">⚠️ Restricted Area — Authorized personnel only</div>
            <div style="margin-top:12px;background:rgba(59,142,243,0.08);border:1px solid rgba(59,142,243,0.2);border-radius:8px;padding:10px 14px;font-size:12px;color:#93c5fd;text-align:left;">
                <div style="font-weight:600;margin-bottom:4px;">🔑 Default Credentials:</div>
                <div>Username: <strong>admin</strong></div>
                <div>Password: <strong>password</strong></div>
                <div style="margin-top:6px;color:#64748b;">Change password after first login!</div>
            </div>
        </div>
        <div class="back"><a href="login.php">← Back to User Login</a></div>
    </div>
</body>

</html>