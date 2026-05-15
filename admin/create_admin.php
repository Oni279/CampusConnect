<?php
include "../db.php";
requireAdmin();

$errors  = [];
$success = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $username = trim($_POST["username"] ?? "");
    $email    = trim($_POST["email"]    ?? "");
    $password = $_POST["password"]          ?? "";
    $confirm  = $_POST["confirm_password"]  ?? "";

    if (strlen($username) < 3) $errors[] = "Username must be at least 3 characters.";
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = "Invalid email address.";
    if (strlen($password) < 6) $errors[] = "Password must be at least 6 characters.";
    if ($password !== $confirm) $errors[] = "Passwords do not match.";

    if (empty($errors)) {
        $chk = $conn->prepare("SELECT user_id FROM users WHERE username=? OR email=?");
        $chk->bind_param("ss", $username, $email);
        $chk->execute();
        $chk->store_result();
        if ($chk->num_rows > 0) {
            $errors[] = "Username or email already exists.";
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("INSERT INTO users(username,email,password,verified,role) VALUES(?,?,?,1,'admin')");
            $stmt->bind_param("sss", $username, $email, $hash);
            $success = $stmt->execute() ? "Admin <strong>" . htmlspecialchars($username) . "</strong> created!" : "DB error: " . $conn->error;
        }
    }
}

$admins = $conn->query("SELECT user_id,username,email,avatar,created_at FROM users WHERE role='admin' ORDER BY user_id ASC")->fetch_all(MYSQLI_ASSOC);
$saved_username = $_POST["username"] ?? "";
$saved_email    = $_POST["email"]    ?? "";

$page_title = "Manage Admins";
$active_nav = "create_admin";
include "layout.php";
?>

<div style="display:grid;grid-template-columns:370px 1fr;gap:16px;">
    <!-- Create Form -->
    <div class="sec" style="height:fit-content;">
        <div class="sec-head">
            <div class="sec-title">🛡️ Create Admin Account</div>
        </div>
        <div class="sec-body">
            <?php if ($success): ?><div class="adm-alert ok" style="margin-bottom:14px;">✅ <?= $success ?></div><?php endif; ?>
            <?php if (!empty($errors)): ?>
                <div class="adm-alert err" style="margin-bottom:14px;flex-direction:column;gap:3px;">
                    <?php foreach ($errors as $e): ?><div>⚠️ <?= htmlspecialchars($e) ?></div><?php endforeach; ?>
                </div>
            <?php endif; ?>
            <form method="POST">
                <div style="margin-bottom:13px;">
                    <label class="m-lbl">Username</label>
                    <input class="adm-input" name="username" placeholder="e.g. john_admin" style="width:100%;" required value="<?= htmlspecialchars($saved_username) ?>">
                </div>
                <div style="margin-bottom:13px;">
                    <label class="m-lbl">Email Address</label>
                    <input class="adm-input" type="email" name="email" placeholder="admin@university.edu" style="width:100%;" required value="<?= htmlspecialchars($saved_email) ?>">
                </div>
                <div style="margin-bottom:13px;">
                    <label class="m-lbl">Password</label>
                    <input class="adm-input" type="password" name="password" id="pi" placeholder="Min. 6 characters" style="width:100%;" required>
                    <div id="sb" style="margin-top:5px;"></div>
                </div>
                <div style="margin-bottom:16px;">
                    <label class="m-lbl">Confirm Password</label>
                    <input class="adm-input" type="password" name="confirm_password" id="ci" placeholder="Repeat password" style="width:100%;" required>
                    <div id="cm" style="font-size:11px;margin-top:4px;"></div>
                </div>
                <div style="background:rgba(239,68,68,0.06);border:1px solid rgba(239,68,68,0.15);border-radius:7px;padding:10px 12px;font-size:12px;color:#fca5a5;margin-bottom:14px;">
                    ⚠️ Admin accounts have full system access. Only create for trusted staff.
                </div>
                <button type="submit" class="adm-btn" style="width:100%;">🛡️ Create Admin Account</button>
            </form>
        </div>
    </div>

    <!-- Existing Admins -->
    <div class="sec">
        <div class="sec-head">
            <div class="sec-title">👑 Current Admins</div>
            <span style="font-size:12px;color:var(--sub);"><?= count($admins) ?> admin<?= count($admins) !== 1 ? "s" : "" ?></span>
        </div>
        <table class="at">
            <thead>
                <tr>
                    <th>Admin</th>
                    <th>Email</th>
                    <th>Joined</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($admins as $a): ?>
                    <tr>
                        <td>
                            <div style="display:flex;align-items:center;gap:8px;">
                                <div class="u-av" style="background:linear-gradient(135deg,var(--red),var(--purple));">
                                    <?php if ($a["avatar"]): ?><img src="../<?= htmlspecialchars($a["avatar"]) ?>" alt=""><?php else: ?><?= strtoupper(substr($a["username"], 0, 1)) ?><?php endif; ?>
                                </div>
                                <div>
                                    <strong><?= htmlspecialchars($a["username"]) ?></strong>
                                    <?php if ((int)$a["user_id"] === (int)$_SESSION["user_id"]): ?><span style="font-size:10px;color:var(--red);margin-left:4px;">(You)</span><?php endif; ?>
                                </div>
                            </div>
                        </td>
                        <td style="color:var(--sub);font-size:12px;"><?= htmlspecialchars($a["email"]) ?></td>
                        <td style="color:var(--sub);font-size:12px;"><?= date("M j, Y", strtotime($a["created_at"])) ?></td>
                        <td>
                            <?php if ((int)$a["user_id"] !== (int)$_SESSION["user_id"]): ?>
                                <form method="POST" action="users.php" style="display:inline" onsubmit="return confirm('Remove admin role from <?= htmlspecialchars($a["username"]) ?>?')">
                                    <input type="hidden" name="action" value="remove_admin">
                                    <input type="hidden" name="user_id" value="<?= $a["user_id"] ?>">
                                    <button type="submit" class="ab ab-yellow">⬇ Demote</button>
                                </form>
                            <?php else: ?><span style="font-size:11px;color:var(--dim);">(You)</span><?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
    const pi = document.getElementById("pi");
    const ci = document.getElementById("ci");
    const sb = document.getElementById("sb");
    const cm = document.getElementById("cm");

    pi.addEventListener("input", function() {
        const v = this.value;
        let s = 0;
        if (v.length >= 6) s++;
        if (v.length >= 10) s++;
        if (/[A-Z]/.test(v)) s++;
        if (/[0-9]/.test(v)) s++;
        if (/[^A-Za-z0-9]/.test(v)) s++;
        const colors = ["", "#ef4444", "#ef4444", "#f59e0b", "#22c55e", "#22c55e"];
        const labels = ["", "Weak", "Weak", "Medium", "Strong", "Strong"];
        sb.innerHTML = v ? `<div style="background:rgba(255,255,255,0.06);border-radius:99px;height:4px;overflow:hidden;margin-bottom:3px;"><div style="width:${s*20}%;height:100%;background:${colors[s]};border-radius:99px;transition:width .3s;"></div></div><span style="font-size:11px;color:${colors[s]};">${labels[s]}</span>` : "";
    });

    ci.addEventListener("input", function() {
        if (!this.value) {
            cm.textContent = "";
            return;
        }
        cm.innerHTML = this.value === pi.value ?
            '<span style="color:#22c55e;">✅ Passwords match</span>' :
            '<span style="color:#ef4444;">❌ Passwords do not match</span>';
    });
</script>

</div><!-- /content -->
</div><!-- /main -->
<div class="toast" id="toast"></div>
</body>

</html>