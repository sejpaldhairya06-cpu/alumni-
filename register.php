<?php
/**
 * Alumni Registration (register.php)
 */
require_once 'db.php';
if (isset($_SESSION['alumni_id'])) { header('Location: dashboard.php'); exit(); }

$error = $success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $conn       = getConnection();
    $name       = trim($_POST['name'] ?? '');
    $email      = trim($_POST['email'] ?? '');
    $phone      = trim($_POST['phone'] ?? '');
    $grad_year  = (int)($_POST['graduation_year'] ?? 0);
    $dept       = trim($_POST['department'] ?? '');
    $job_title  = trim($_POST['job_title'] ?? '');
    $company    = trim($_POST['company'] ?? '');
    $password   = $_POST['password'] ?? '';
    $confirm    = $_POST['confirm_password'] ?? '';

    if (!$name || !$email || !$grad_year || !$dept || !$password) {
        $error = 'Please fill in all required fields.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } elseif ($password !== $confirm) {
        $error = 'Passwords do not match.';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters.';
    } else {
        $stmt = $conn->prepare("SELECT id FROM alumni WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $stmt->store_result();
        if ($stmt->num_rows > 0) {
            $error = 'An account with this email already exists.';
        } else {
            $hash  = password_hash($password, PASSWORD_BCRYPT);
            $stmt2 = $conn->prepare("INSERT INTO alumni (name,email,phone,graduation_year,department,job_title,company,password,status) VALUES (?,?,?,?,?,?,?,?,'pending')");
            $stmt2->bind_param("sssissss", $name, $email, $phone, $grad_year, $dept, $job_title, $company, $hash);
            if ($stmt2->execute()) {
                $success = 'Registration successful! Your account is pending admin approval.';
            } else {
                $error = 'Registration failed. Please try again.';
            }
        }
    }
    $conn->close();
}

$departments = ['Computer Science','Electronics','Mechanical','Civil','Business Administration','Arts & Humanities','Life Sciences','Mathematics','Physics','Chemistry'];
$currentYear = date('Y');
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Register – <?= SITE_NAME ?></title>
  <link rel="stylesheet" href="style.css">
  <style>.form-row{display:grid;grid-template-columns:1fr 1fr;gap:1rem;} @media(max-width:540px){.form-row{grid-template-columns:1fr;}}</style>
</head>
<body>
<div class="auth-page" style="align-items:flex-start;padding:2rem;">
  <div class="auth-box" style="max-width:560px;margin:auto;">
    <div class="auth-header">
      <div class="auth-logo">🎓</div>
      <h2>Create Account</h2>
      <p>Join the alumni community today</p>
    </div>
    <div class="auth-body">
      <?php if ($error): ?><div class="alert alert-danger"><?= htmlspecialchars($error) ?></div><?php endif; ?>
      <?php if ($success): ?>
        <div class="alert alert-success"><?= $success ?></div>
        <div class="text-center mt-2"><a href="login.php" class="btn btn-primary">Go to Login</a></div>
      <?php else: ?>
      <form method="POST">
        <div class="form-row">
          <div class="form-group"><label class="form-label">Full Name *</label><input type="text" name="name" class="form-control" required placeholder="John Doe" value="<?= htmlspecialchars($_POST['name'] ?? '') ?>"></div>
          <div class="form-group"><label class="form-label">Email Address *</label><input type="email" name="email" class="form-control" required placeholder="john@example.com" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"></div>
        </div>
        <div class="form-row">
          <div class="form-group"><label class="form-label">Phone</label><input type="tel" name="phone" class="form-control" placeholder="+1 234 567 8900" value="<?= htmlspecialchars($_POST['phone'] ?? '') ?>"></div>
          <div class="form-group">
            <label class="form-label">Graduation Year *</label>
            <select name="graduation_year" class="form-control" required>
              <option value="">Select Year</option>
              <?php for($y=$currentYear;$y>=1970;$y--): ?><option value="<?=$y?>" <?=(($_POST['graduation_year']??'')==$y?'selected':'')?>><?=$y?></option><?php endfor; ?>
            </select>
          </div>
        </div>
        <div class="form-group">
          <label class="form-label">Department *</label>
          <select name="department" class="form-control" required>
            <option value="">Select Department</option>
            <?php foreach($departments as $d): ?><option value="<?=$d?>" <?=(($_POST['department']??'')===$d?'selected':'')?>><?=$d?></option><?php endforeach; ?>
          </select>
        </div>
        <div class="form-row">
          <div class="form-group"><label class="form-label">Job Title</label><input type="text" name="job_title" class="form-control" placeholder="Software Engineer" value="<?= htmlspecialchars($_POST['job_title'] ?? '') ?>"></div>
          <div class="form-group"><label class="form-label">Company</label><input type="text" name="company" class="form-control" placeholder="Google Inc." value="<?= htmlspecialchars($_POST['company'] ?? '') ?>"></div>
        </div>
        <div class="form-row">
          <div class="form-group"><label class="form-label">Password *</label><input type="password" name="password" class="form-control" required placeholder="Min. 6 characters"></div>
          <div class="form-group"><label class="form-label">Confirm Password *</label><input type="password" name="confirm_password" class="form-control" required placeholder="Repeat password"></div>
        </div>
        <button type="submit" class="btn btn-primary btn-block btn-lg">Create My Account</button>
      </form>
      <?php endif; ?>
      <p class="text-center mt-2 small">Already have an account? <a href="login.php">Sign in here</a></p>
      <p class="text-center small"><a href="index.php">← Back to Home</a></p>
    </div>
  </div>
</div>
</body>
</html>
