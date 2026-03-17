<?php
/**
 * Alumni Profile – View & Edit (profile.php)
 */
require_once 'db.php';
requireAlumniLogin();

$alumni  = getCurrentAlumni();
$conn    = getConnection();
$id      = (int)$_SESSION['alumni_id'];
$unread  = getUnreadCount($id);
$message = '';
$mtype   = 'success';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name      = trim($_POST['name'] ?? '');
    $phone     = trim($_POST['phone'] ?? '');
    $job_title = trim($_POST['job_title'] ?? '');
    $company   = trim($_POST['company'] ?? '');
    $bio       = trim($_POST['bio'] ?? '');
    $dept      = trim($_POST['department'] ?? '');
    $new_pass  = $_POST['new_password'] ?? '';
    $cur_pass  = $_POST['current_password'] ?? '';

    if (!$name) {
        $message = 'Name is required.'; $mtype = 'danger';
    } else {
        $stmt = $conn->prepare("UPDATE alumni SET name=?,phone=?,job_title=?,company=?,bio=?,department=? WHERE id=?");
        $stmt->bind_param("ssssssi", $name, $phone, $job_title, $company, $bio, $dept, $id);
        $stmt->execute();
        if ($new_pass) {
            if (!password_verify($cur_pass, $alumni['password'])) {
                $message = 'Current password is incorrect.'; $mtype = 'danger';
            } elseif (strlen($new_pass) < 6) {
                $message = 'New password must be at least 6 characters.'; $mtype = 'danger';
            } else {
                $hash = password_hash($new_pass, PASSWORD_BCRYPT);
                $conn->query("UPDATE alumni SET password='$hash' WHERE id=$id");
                $message = 'Profile and password updated!';
            }
        } else { $message = 'Profile updated successfully!'; }
        $_SESSION['alumni_name'] = $name;
        $alumni = getCurrentAlumni();
    }
}

$departments = ['Computer Science','Electronics','Mechanical','Civil','Business Administration','Arts & Humanities','Life Sciences','Mathematics','Physics','Chemistry'];
$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>My Profile – <?= SITE_NAME ?></title>
  <link rel="stylesheet" href="style.css">
  <style>.form-row{display:grid;grid-template-columns:1fr 1fr;gap:1rem;} @media(max-width:540px){.form-row{grid-template-columns:1fr;}}</style>
</head>
<body>
<nav class="navbar">
  <a href="dashboard.php" class="navbar-brand">🎓 Alumni<span>Portal</span></a>
  <ul class="nav-links">
    <li><a href="dashboard.php">Dashboard</a></li>
    <li><a href="profile.php" class="active">Profile</a></li>
    <li><a href="directory.php">Directory</a></li>
    <li><a href="events.php">Events</a></li>
    <li><a href="jobs.php">Jobs</a></li>
    <li><a href="messages.php">Messages <?php if($unread>0):?><span class="nav-badge"><?=$unread?></span><?php endif;?></a></li>
    <li><a href="logout.php" class="btn-logout">Logout</a></li>
  </ul>
</nav>

<div class="page-container">
  <div class="page-header"><h1 class="page-title">My Profile</h1></div>
  <?php if ($message): ?><div class="alert alert-<?=$mtype?>"><?= htmlspecialchars($message) ?></div><?php endif; ?>

  <div class="grid-2" style="grid-template-columns:260px 1fr;align-items:start;">
    <!-- Profile Card -->
    <div class="card" style="text-align:center;">
      <div class="card-body">
        <div class="profile-avatar" style="margin:0 auto 1rem;width:90px;height:90px;font-size:2rem;"><?= getInitials($alumni['name']) ?></div>
        <h3><?= htmlspecialchars($alumni['name']) ?></h3>
        <p class="text-muted small"><?= htmlspecialchars($alumni['department']) ?></p>
        <p class="text-muted small">Class of <?= $alumni['graduation_year'] ?></p>
        <?php if ($alumni['job_title']): ?><p class="small mt-1"><strong><?= htmlspecialchars($alumni['job_title']) ?></strong><?= $alumni['company'] ? ' @ '.htmlspecialchars($alumni['company']) : '' ?></p><?php endif; ?>
        <?php if ($alumni['bio']): ?><p class="small text-muted mt-2" style="text-align:left;"><?= nl2br(htmlspecialchars($alumni['bio'])) ?></p><?php endif; ?>
        <hr style="margin:1rem 0;border:none;border-top:1px solid var(--gray-200);">
        <div style="text-align:left;font-size:.82rem;">
          <p>📧 <?= htmlspecialchars($alumni['email']) ?></p>
          <?php if ($alumni['phone']): ?><p>📞 <?= htmlspecialchars($alumni['phone']) ?></p><?php endif; ?>
        </div>
        <div class="mt-2"><span class="badge badge-<?= $alumni['status']==='approved'?'green':'red' ?>"><?= ucfirst($alumni['status']) ?></span></div>
      </div>
    </div>

    <!-- Edit Form -->
    <div class="card">
      <div class="card-header"><h3>Edit Profile</h3></div>
      <div class="card-body">
        <form method="POST">
          <div class="form-row">
            <div class="form-group"><label class="form-label">Full Name *</label><input type="text" name="name" class="form-control" required value="<?= htmlspecialchars($alumni['name']) ?>"></div>
            <div class="form-group"><label class="form-label">Phone</label><input type="tel" name="phone" class="form-control" value="<?= htmlspecialchars($alumni['phone'] ?? '') ?>"></div>
          </div>
          <div class="form-group">
            <label class="form-label">Department</label>
            <select name="department" class="form-control">
              <?php foreach($departments as $d): ?><option value="<?=$d?>" <?=$alumni['department']===$d?'selected':''?>><?=$d?></option><?php endforeach; ?>
            </select>
          </div>
          <div class="form-row">
            <div class="form-group"><label class="form-label">Job Title</label><input type="text" name="job_title" class="form-control" value="<?= htmlspecialchars($alumni['job_title'] ?? '') ?>" placeholder="Software Engineer"></div>
            <div class="form-group"><label class="form-label">Company</label><input type="text" name="company" class="form-control" value="<?= htmlspecialchars($alumni['company'] ?? '') ?>" placeholder="Google Inc."></div>
          </div>
          <div class="form-group"><label class="form-label">Bio</label><textarea name="bio" class="form-control" rows="3" placeholder="Tell other alumni about yourself…"><?= htmlspecialchars($alumni['bio'] ?? '') ?></textarea></div>
          <hr style="margin:1.5rem 0;border:none;border-top:1px solid var(--gray-200);">
          <h4 style="font-size:.95rem;margin-bottom:1rem;color:var(--gray-600);">Change Password (leave blank to keep current)</h4>
          <div class="form-row">
            <div class="form-group"><label class="form-label">Current Password</label><input type="password" name="current_password" class="form-control" placeholder="Current password"></div>
            <div class="form-group"><label class="form-label">New Password</label><input type="password" name="new_password" class="form-control" placeholder="Min 6 characters"></div>
          </div>
          <button type="submit" class="btn btn-primary btn-lg">Save Changes</button>
        </form>
      </div>
    </div>
  </div>
</div>
<footer><p>© <?= date('Y') ?> <span><?= SITE_NAME ?></span>. All rights reserved.</p></footer>
</body>
</html>
