<?php
/**
 * Admin – Manage Job Posts (admin_jobs.php)
 */
require_once 'db.php';
requireAdminLogin();

$conn = getConnection();

if (isset($_GET['delete'])) { $id=(int)$_GET['delete']; $conn->query("DELETE FROM jobs WHERE id=$id"); redirectWithMessage('admin_jobs.php','success','Job post deleted.'); }

$jobs  = $conn->query("SELECT j.*,a.name as poster_name,a.email as poster_email FROM jobs j LEFT JOIN alumni a ON j.posted_by=a.id ORDER BY j.created_at DESC");
$flash = getFlashMessage();
$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Manage Jobs – Admin</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
<nav class="navbar admin-nav">
  <a href="admin_dashboard.php" class="navbar-brand">🛡️ Admin<span>Panel</span></a>
  <ul class="nav-links">
    <li><a href="admin_dashboard.php">Dashboard</a></li>
    <li><a href="admin_alumni.php">Alumni</a></li>
    <li><a href="admin_events.php">Events</a></li>
    <li><a href="admin_jobs.php" class="active">Jobs</a></li>
    <li><a href="admin_logout.php" class="btn-logout">Logout</a></li>
  </ul>
</nav>

<div class="page-container">
  <div class="page-header"><h1 class="page-title">Manage Job Posts</h1></div>
  <?php if ($flash): ?><div class="alert alert-<?=$flash['type']?>"><?= htmlspecialchars($flash['message']) ?></div><?php endif; ?>

  <div class="card">
    <div class="table-wrap">
      <table>
        <thead><tr><th>#</th><th>Title & Company</th><th>Type</th><th>Location</th><th>Posted By</th><th>Date</th><th>Action</th></tr></thead>
        <tbody>
          <?php if ($jobs && $jobs->num_rows > 0): $i=1; while ($j=$jobs->fetch_assoc()): ?>
          <tr>
            <td class="text-muted"><?=$i++?></td>
            <td><strong><?= htmlspecialchars($j['title']) ?></strong><br><span class="small text-muted">🏢 <?= htmlspecialchars($j['company']) ?></span><?= $j['description']?'<br><span class="small text-muted">'.htmlspecialchars(substr($j['description'],0,70)).'…</span>':'' ?></td>
            <td><span class="badge badge-blue"><?= htmlspecialchars($j['type']) ?></span></td>
            <td class="small"><?= htmlspecialchars($j['location']??'—') ?></td>
            <td><?= htmlspecialchars($j['poster_name']??'Unknown') ?><br><span class="small text-muted"><?= htmlspecialchars($j['poster_email']??'') ?></span></td>
            <td class="small text-muted"><?= date('M d, Y', strtotime($j['created_at'])) ?></td>
            <td><a href="admin_jobs.php?delete=<?=$j['id']?>" class="btn btn-danger btn-sm" onclick="return confirm('Delete this job post?')">Delete</a></td>
          </tr>
          <?php endwhile; else: ?>
          <tr><td colspan="7" class="text-center text-muted" style="padding:2.5rem;">No job posts yet.</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
<footer><p>© <?= date('Y') ?> <span><?= SITE_NAME ?></span> – Admin Panel.</p></footer>
</body>
</html>
