<?php
/**
 * Admin Dashboard (admin_dashboard.php)
 */
require_once 'db.php';
requireAdminLogin();

$conn  = getConnection();
$admin = getCurrentAdmin();
// Safety fallback if admin record not found
if (!$admin) { $admin = ['name' => $_SESSION['admin_name'] ?? 'Admin', 'email' => '']; }

$totalAlumni   = $conn->query("SELECT COUNT(*) as c FROM alumni")->fetch_assoc()['c'];
$pendingAlumni = $conn->query("SELECT COUNT(*) as c FROM alumni WHERE status='pending'")->fetch_assoc()['c'];
$totalEvents   = $conn->query("SELECT COUNT(*) as c FROM events")->fetch_assoc()['c'];
$totalJobs     = $conn->query("SELECT COUNT(*) as c FROM jobs")->fetch_assoc()['c'];
$totalMessages = $conn->query("SELECT COUNT(*) as c FROM messages")->fetch_assoc()['c'];
$pending       = $conn->query("SELECT * FROM alumni WHERE status='pending' ORDER BY created_at DESC LIMIT 5");

$flash = getFlashMessage();
$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Admin Dashboard – <?= SITE_NAME ?></title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
<nav class="navbar admin-nav">
  <a href="admin_dashboard.php" class="navbar-brand">🛡️ Admin<span>Panel</span></a>
  <ul class="nav-links">
    <li><a href="admin_dashboard.php" class="active">Dashboard</a></li>
    <li><a href="admin_alumni.php">Alumni</a></li>
    <li><a href="admin_events.php">Events</a></li>
    <li><a href="admin_jobs.php">Jobs</a></li>
    <li><a href="admin_logout.php" class="btn-logout">Logout</a></li>
  </ul>
</nav>

<div class="page-container">
  <?php if ($flash): ?><div class="alert alert-<?=$flash['type']?>"><?= htmlspecialchars($flash['message']) ?></div><?php endif; ?>

  <!-- Welcome Banner -->
  <div style="background:linear-gradient(135deg,#1a2a1a,#2e4a2e);border-radius:var(--radius-lg);padding:1.75rem 2rem;margin-bottom:2rem;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:1rem;">
    <div>
      <h2 style="color:#fff;margin:0;">Welcome, <?= htmlspecialchars($admin['name']) ?> 👋</h2>
      <p style="color:rgba(255,255,255,.6);margin:.25rem 0 0;">Administrator · <?= SITE_NAME ?></p>
    </div>
    <?php if ($pendingAlumni > 0): ?>
      <a href="admin_alumni.php?filter=pending" class="btn" style="background:#f0a000;color:#fff;border-color:#f0a000;">⚠️ <?= $pendingAlumni ?> Pending Approval</a>
    <?php endif; ?>
  </div>

  <!-- Stats -->
  <div class="stats-row">
    <div class="stat-card"><span class="stat-number"><?=$totalAlumni?></span><span class="stat-label">Total Alumni</span></div>
    <div class="stat-card"><span class="stat-number" style="color:var(--danger);"><?=$pendingAlumni?></span><span class="stat-label">Pending</span></div>
    <div class="stat-card"><span class="stat-number"><?=$totalEvents?></span><span class="stat-label">Events</span></div>
    <div class="stat-card"><span class="stat-number"><?=$totalJobs?></span><span class="stat-label">Job Posts</span></div>
    <div class="stat-card"><span class="stat-number"><?=$totalMessages?></span><span class="stat-label">Messages</span></div>
  </div>

  <div class="grid-2">
    <!-- Pending Alumni -->
    <div>
      <div class="page-header" style="margin-bottom:1rem;">
        <h3 class="page-title" style="font-size:1.2rem;">Pending Approvals</h3>
        <a href="admin_alumni.php" class="btn btn-outline btn-sm">Manage All</a>
      </div>
      <?php if ($pending && $pending->num_rows > 0): ?>
        <div class="card">
          <div class="table-wrap">
            <table>
              <thead><tr><th>Name</th><th>Dept</th><th>Year</th><th>Action</th></tr></thead>
              <tbody>
                <?php while ($a = $pending->fetch_assoc()): ?>
                  <tr>
                    <td><strong><?= htmlspecialchars($a['name']) ?></strong><br><span class="small text-muted"><?= htmlspecialchars($a['email']) ?></span></td>
                    <td><?= htmlspecialchars($a['department']) ?></td>
                    <td><?= $a['graduation_year'] ?></td>
                    <td>
                      <a href="admin_alumni.php?approve=<?=$a['id']?>" class="btn btn-success btn-sm">✓</a>
                      <a href="admin_alumni.php?reject=<?=$a['id']?>" class="btn btn-danger btn-sm">✗</a>
                    </td>
                  </tr>
                <?php endwhile; ?>
              </tbody>
            </table>
          </div>
        </div>
      <?php else: ?>
        <div class="card"><div class="card-body text-center text-muted">No pending approvals 🎉</div></div>
      <?php endif; ?>
    </div>

    <!-- Quick Links -->
    <div>
      <div class="page-header" style="margin-bottom:1rem;"><h3 class="page-title" style="font-size:1.2rem;">Quick Actions</h3></div>
      <div style="display:grid;gap:1rem;">
        <a href="admin_events.php?action=new" class="card" style="text-decoration:none;"><div class="card-body flex-between"><span><strong>📅 Create New Event</strong><br><span class="small text-muted">Add upcoming alumni events</span></span><span style="font-size:1.5rem;">→</span></div></a>
        <a href="admin_alumni.php" class="card" style="text-decoration:none;"><div class="card-body flex-between"><span><strong>👥 Manage Alumni</strong><br><span class="small text-muted">Approve, reject, or delete accounts</span></span><span style="font-size:1.5rem;">→</span></div></a>
        <a href="admin_jobs.php" class="card" style="text-decoration:none;"><div class="card-body flex-between"><span><strong>💼 Manage Job Posts</strong><br><span class="small text-muted">Review and moderate listings</span></span><span style="font-size:1.5rem;">→</span></div></a>
      </div>
    </div>
  </div>
</div>
<footer><p>© <?= date('Y') ?> <span><?= SITE_NAME ?></span> – Admin Panel.</p></footer>
</body>
</html>
