<?php
/**
 * Admin Login (admin_login.php) – Fixed Version
 * If login keeps failing, visit setup.php first —
 * it resets the admin password with a fresh bcrypt hash.
 */
require_once 'db.php';

if (isset($_SESSION['admin_id'])) {
    header('Location: admin_dashboard.php');
    exit();
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $conn  = getConnection();
    $email = trim($_POST['email'] ?? '');
    $pass  = $_POST['password'] ?? '';

    if (!$email || !$pass) {
        $error = 'Please enter both email and password.';
    } else {
        $stmt = $conn->prepare("SELECT id, name, password FROM admin WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $res = $stmt->get_result();

        if ($res->num_rows === 1) {
            $admin = $res->fetch_assoc();
            if (password_verify($pass, $admin['password'])) {
                $_SESSION['admin_id']   = $admin['id'];
                $_SESSION['admin_name'] = $admin['name'];
                header('Location: admin_dashboard.php');
                exit();
            } else {
                $error = 'Incorrect password. If this keeps failing, run setup.php to reset it.';
            }
        } else {
            $error = 'No admin account found. Run setup.php to create the admin account.';
        }
    }
    $conn->close();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Admin Login – <?= SITE_NAME ?></title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="auth-page">
  <div class="auth-box">
    <div class="auth-header" style="background:linear-gradient(135deg,#1a2a1a,#2e4a2e);">
      <div class="auth-logo">🛡️</div>
      <h2>Admin Panel</h2>
      <p>Restricted access – authorized personnel only</p>
    </div>
    <div class="auth-body">
      <?php if ($error): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
      <?php endif; ?>
      <form method="POST" action="">
        <div class="form-group">
          <label class="form-label">Admin Email</label>
          <input type="email" name="email" class="form-control" required placeholder="admin@alumni.edu" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
        </div>
        <div class="form-group">
          <label class="form-label">Password</label>
          <input type="password" name="password" class="form-control" required placeholder="Enter admin password">
        </div>
        <button type="submit" class="btn btn-navy btn-block btn-lg">Sign In as Admin</button>
      </form>
      <hr style="border:none;border-top:1px solid var(--gray-200);margin:1.25rem 0;">
      <div style="background:#f4f9f4;border:1px solid #c3dfc3;border-radius:8px;padding:1rem;font-size:.83rem;">
        <strong>Default Credentials:</strong><br>
        Email: <code>admin@alumni.edu</code> &nbsp; Password: <code>admin123</code><br><br>
        <strong>⚠️ First time?</strong> Run <a href="setup.php" style="color:#2e7d50;font-weight:600;">setup.php</a> first to initialize the database and set the admin password correctly.
      </div>
      <p class="text-center mt-2 small"><a href="login.php">← Alumni Login</a></p>
    </div>
  </div>
</div>
</body>
</html>
