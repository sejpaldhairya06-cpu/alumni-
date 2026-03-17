<?php
/**
 * Job Portal (jobs.php)
 */
require_once 'db.php';
requireAlumniLogin();

$conn   = getConnection();
$myId   = (int)$_SESSION['alumni_id'];
$unread = getUnreadCount($myId);
$error  = '';

// Post a job
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'post_job') {
    $title   = trim($_POST['title'] ?? '');
    $company = trim($_POST['company'] ?? '');
    $loc     = trim($_POST['location'] ?? '');
    $type    = trim($_POST['type'] ?? 'Full-time');
    $desc    = trim($_POST['description'] ?? '');
    $contact = trim($_POST['contact_email'] ?? '');

    if (!$title || !$company || !$desc) {
        $error = 'Title, company, and description are required.';
    } else {
        $stmt = $conn->prepare("INSERT INTO jobs (title,company,location,type,description,contact_email,posted_by) VALUES (?,?,?,?,?,?,?)");
        $stmt->bind_param("ssssssi", $title, $company, $loc, $type, $desc, $contact, $myId);
        $stmt->execute();
        redirectWithMessage('jobs.php', 'success', 'Job posted successfully!');
    }
}

// Delete own job
if (isset($_GET['delete'])) {
    $jid = (int)$_GET['delete'];
    $conn->query("DELETE FROM jobs WHERE id=$jid AND posted_by=$myId");
    redirectWithMessage('jobs.php', 'success', 'Job listing deleted.');
}

$jobs  = $conn->query("SELECT j.*,a.name as poster_name FROM jobs j LEFT JOIN alumni a ON j.posted_by=a.id ORDER BY j.created_at DESC");
$flash = getFlashMessage();
$types = ['Full-time','Part-time','Contract','Internship'];
$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Job Portal – <?= SITE_NAME ?></title>
  <link rel="stylesheet" href="style.css">
  <style>
    .modal-overlay{display:none;position:fixed;inset:0;background:rgba(0,0,0,.5);z-index:200;align-items:center;justify-content:center;padding:1rem;}
    .modal-overlay.open{display:flex;}
    .modal{background:#fff;border-radius:var(--radius-lg);padding:2rem;width:100%;max-width:540px;box-shadow:var(--shadow-lg);max-height:90vh;overflow-y:auto;}
  </style>
</head>
<body>
<nav class="navbar">
  <a href="dashboard.php" class="navbar-brand">🎓 Alumni<span>Portal</span></a>
  <ul class="nav-links">
    <li><a href="dashboard.php">Dashboard</a></li>
    <li><a href="profile.php">Profile</a></li>
    <li><a href="directory.php">Directory</a></li>
    <li><a href="events.php">Events</a></li>
    <li><a href="jobs.php" class="active">Jobs</a></li>
    <li><a href="messages.php">Messages <?php if($unread>0):?><span class="nav-badge"><?=$unread?></span><?php endif;?></a></li>
    <li><a href="logout.php" class="btn-logout">Logout</a></li>
  </ul>
</nav>

<!-- Post Job Modal -->
<div class="modal-overlay <?= $error?'open':'' ?>" id="jobModal">
  <div class="modal">
    <div class="flex-between mb-3">
      <h3>Post a Job Opportunity</h3>
      <button onclick="document.getElementById('jobModal').classList.remove('open')" style="background:none;border:none;font-size:1.5rem;cursor:pointer;color:var(--gray-400);">×</button>
    </div>
    <?php if ($error): ?><div class="alert alert-danger"><?= htmlspecialchars($error) ?></div><?php endif; ?>
    <form method="POST">
      <input type="hidden" name="action" value="post_job">
      <div class="form-group"><label class="form-label">Job Title *</label><input type="text" name="title" class="form-control" required placeholder="Software Engineer" value="<?= htmlspecialchars($_POST['title']??'') ?>"></div>
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:1rem;">
        <div class="form-group"><label class="form-label">Company *</label><input type="text" name="company" class="form-control" required placeholder="Company Name" value="<?= htmlspecialchars($_POST['company']??'') ?>"></div>
        <div class="form-group"><label class="form-label">Location</label><input type="text" name="location" class="form-control" placeholder="City, Country" value="<?= htmlspecialchars($_POST['location']??'') ?>"></div>
      </div>
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:1rem;">
        <div class="form-group">
          <label class="form-label">Job Type</label>
          <select name="type" class="form-control"><?php foreach($types as $t): ?><option value="<?=$t?>" <?=(($_POST['type']??'Full-time')===$t?'selected':'')?>><?=$t?></option><?php endforeach; ?></select>
        </div>
        <div class="form-group"><label class="form-label">Contact Email</label><input type="email" name="contact_email" class="form-control" placeholder="hr@company.com" value="<?= htmlspecialchars($_POST['contact_email']??'') ?>"></div>
      </div>
      <div class="form-group"><label class="form-label">Description *</label><textarea name="description" class="form-control" rows="4" required placeholder="Describe the role and requirements…"><?= htmlspecialchars($_POST['description']??'') ?></textarea></div>
      <div style="display:flex;gap:1rem;">
        <button type="submit" class="btn btn-primary">Post Job</button>
        <button type="button" class="btn btn-outline" onclick="document.getElementById('jobModal').classList.remove('open')">Cancel</button>
      </div>
    </form>
  </div>
</div>

<div class="page-container">
  <div class="page-header">
    <h1 class="page-title">Job Portal</h1>
    <button class="btn btn-primary" onclick="document.getElementById('jobModal').classList.add('open')">+ Post a Job</button>
  </div>
  <?php if ($flash): ?><div class="alert alert-<?=$flash['type']?>"><?= htmlspecialchars($flash['message']) ?></div><?php endif; ?>

  <?php if ($jobs && $jobs->num_rows > 0): ?>
    <div class="grid-2">
      <?php while ($job = $jobs->fetch_assoc()): ?>
        <div class="job-card" id="job-<?=$job['id']?>">
          <div class="flex-between" style="margin-bottom:.5rem;">
            <span class="badge badge-<?= $job['type']==='Full-time'?'blue':($job['type']==='Internship'?'gold':'green') ?>"><?= htmlspecialchars($job['type']) ?></span>
            <span class="small text-muted"><?= date('M d, Y', strtotime($job['created_at'])) ?></span>
          </div>
          <h3 style="font-size:1.05rem;margin-bottom:.25rem;"><?= htmlspecialchars($job['title']) ?></h3>
          <p style="font-weight:600;color:var(--navy);margin-bottom:.25rem;">🏢 <?= htmlspecialchars($job['company']) ?></p>
          <?php if ($job['location']): ?><p class="small text-muted">📍 <?= htmlspecialchars($job['location']) ?></p><?php endif; ?>
          <p class="small mt-1" style="color:var(--gray-600);line-height:1.6;"><?= nl2br(htmlspecialchars(substr($job['description'],0,180))) ?><?= strlen($job['description'])>180?'…':'' ?></p>
          <div class="flex-between mt-2" style="flex-wrap:wrap;gap:.5rem;">
            <div>
              <p class="small text-muted">Posted by: <?= htmlspecialchars($job['poster_name']??'Alumni') ?></p>
              <?php if ($job['contact_email']): ?><p class="small"><a href="mailto:<?= htmlspecialchars($job['contact_email']) ?>">📧 Apply via email</a></p><?php endif; ?>
            </div>
            <?php if ($job['posted_by']==$myId): ?><a href="jobs.php?delete=<?=$job['id']?>" class="btn btn-danger btn-sm" onclick="return confirm('Delete this job post?')">Delete</a><?php endif; ?>
          </div>
        </div>
      <?php endwhile; ?>
    </div>
  <?php else: ?>
    <div class="card"><div class="card-body text-center text-muted" style="padding:3rem;">No job listings yet. Be the first to post one!</div></div>
  <?php endif; ?>
</div>
<footer><p>© <?= date('Y') ?> <span><?= SITE_NAME ?></span>. All rights reserved.</p></footer>
</body>
</html>
