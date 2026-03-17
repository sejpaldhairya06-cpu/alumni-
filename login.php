<?php
/**
 * Alumni Login (login.php)
 */
require_once 'db.php';
if (isset($_SESSION['alumni_id'])) { header('Location: dashboard.php'); exit(); }

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $conn  = getConnection();
    $email = trim($_POST['email'] ?? '');
    $pass  = $_POST['password'] ?? '';

    if (!$email || !$pass) {
        $error = 'Please enter your email and password.';
    } else {
        $stmt = $conn->prepare("SELECT id, name, password, status FROM alumni WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $res = $stmt->get_result();

        if ($res->num_rows === 1) {
            $a = $res->fetch_assoc();
            if ($a['status'] === 'pending')  { $error = 'Your account is pending admin approval.'; }
            elseif ($a['status'] === 'rejected') { $error = 'Your account has been rejected. Contact admin.'; }
            elseif (!password_verify($pass, $a['password'])) { $error = 'Incorrect password.'; }
            else {
                $_SESSION['alumni_id']   = $a['id'];
                $_SESSION['alumni_name'] = $a['name'];
                header('Location: dashboard.php'); exit();
            }
        } else {
            $error = 'No account found with that email address.';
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
  <title>Login – <?= SITE_NAME ?></title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="auth-page">
  <div class="auth-box">
    <div class="auth-header">
      <div class="auth-logo">🎓</div>
      <h2>Welcome Back</h2>
      <p>Sign in to your alumni account</p>
    </div>
    <div class="auth-body">
      <?php if ($error): ?><div class="alert alert-danger"><?= htmlspecialchars($error) ?></div><?php endif; ?>
      <form method="POST">
        <div class="form-group"><label class="form-label">Email Address</label><input type="email" name="email" class="form-control" required placeholder="your@email.com" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"></div>
        <div class="form-group"><label class="form-label">Password</label><input type="password" name="password" class="form-control" required placeholder="Your password"></div>
        <button type="submit" class="btn btn-primary btn-block btn-lg">Sign In</button>
      </form>
      <p class="text-center mt-2 small">Don't have an account? <a href="register.php">Register here</a></p>
      <p class="text-center small"><a href="index.php">← Back to Home</a></p>
      <hr style="border:none;border-top:1px solid var(--gray-200);margin:1.2rem 0;">
      <p class="text-center small text-muted">Admin? <a href="admin_login.php">Admin Login →</a></p>
    </div>
  </div>
</div>
</body>
</html>
