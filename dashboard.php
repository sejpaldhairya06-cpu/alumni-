<?php
/**
 * Alumni Dashboard (dashboard.php)
 */
require_once 'db.php';
requireAlumniLogin();

$alumni = getCurrentAlumni();
$conn   = getConnection();
$id     = (int)$_SESSION['alumni_id'];
$unread = getUnreadCount($id);

$myJobs   = $conn->query("SELECT COUNT(*) as c FROM jobs WHERE posted_by=$id")->fetch_assoc()['c'];
$myEvents = $conn->query("SELECT COUNT(*) as c FROM event_registrations WHERE alumni_id=$id")->fetch_assoc()['c'];

$events = $conn->query("SELECT e.*, (SELECT COUNT(*) FROM event_registrations er WHERE er.event_id=e.id AND er.alumni_id=$id) as registered FROM events e WHERE e.date >= CURDATE() ORDER BY e.date ASC LIMIT 3");
$jobs   = $conn->query("SELECT j.*, a.name as poster_name FROM jobs j LEFT JOIN alumni a ON j.posted_by=a.id ORDER BY j.created_at DESC LIMIT 4");

$flash = getFlashMessage();
$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Dashboard – <?= SITE_NAME ?></title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
<nav class="navbar">
  <a href="dashboard.php" class="navbar-brand">🎓 Alumni<span>Portal</span></a>
  <ul class="nav-links">
    <li><a href="dashboard.php" class="active">Dashboard</a></li>
    <li><a href="profile.php">Profile</a></li>
    <li><a href="directory.php">Directory</a></li>
    <li><a href="events.php">Events</a></li>
    <li><a href="jobs.php">Jobs</a></li>
    <li><a href="messages.php">Messages <?php if($unread>0):?><span class="nav-badge"><?=$unread?></span><?php endif;?></a></li>
    <li><a href="logout.php" class="btn-logout">Logout</a></li>
  </ul>
</nav>

<div class="page-container">
  <?php if ($flash): ?><div class="alert alert-<?=$flash['type']?>"><?= htmlspecialchars($flash['message']) ?></div><?php endif; ?>

  <!-- Welcome Banner -->
  <div style="background:linear-gradient(135deg,var(--navy),var(--navy-med));border-radius:var(--radius-lg);padding:2rem;margin-bottom:2rem;display:flex;align-items:center;gap:1.5rem;flex-wrap:wrap;">
    <div class="profile-avatar" style="width:64px;height:64px;font-size:1.5rem;"><?= getInitials($alumni['name']) ?></div>
    <div style="flex:1;">
      <h2 style="color:var(--white);margin:0;">Welcome back, <?= htmlspecialchars(explode(' ',$alumni['name'])[0]) ?>! 👋</h2>
      <p style="color:rgba(255,255,255,.65);margin:.25rem 0 0;"><?= htmlspecialchars($alumni['department']) ?> · Class of <?= $alumni['graduation_year'] ?><?= $alumni['company'] ? ' · '.htmlspecialchars($alumni['company']) : '' ?></p>
    </div>
    <a href="profile.php" class="btn btn-outline">Edit Profile</a>
  </div>

  <!-- Stats -->
  <div class="stats-row">
    <div class="stat-card"><span class="stat-number"><?=$myEvents?></span><span class="stat-label">Events Registered</span></div>
    <div class="stat-card"><span class="stat-number"><?=$myJobs?></span><span class="stat-label">Jobs Posted</span></div>
    <div class="stat-card"><span class="stat-number"><?=$unread?></span><span class="stat-label">Unread Messages</span></div>
    <div class="stat-card"><span class="stat-number"><?=$alumni['graduation_year']?></span><span class="stat-label">Graduation Year</span></div>
  </div>

  <div class="grid-2">
    <!-- Upcoming Events -->
    <div>
      <div class="page-header" style="margin-bottom:1rem;">
        <h3 class="page-title" style="font-size:1.2rem;">Upcoming Events</h3>
        <a href="events.php" class="btn btn-outline btn-sm">View All</a>
      </div>
      <?php if ($events && $events->num_rows > 0): while ($ev = $events->fetch_assoc()): ?>
        <div class="event-card mb-2">
          <div class="flex-between" style="flex-wrap:wrap;gap:.75rem;">
            <div>
              <div class="event-date" style="display:inline-block;margin-bottom:.5rem;">
                <span class="month"><?= date('M', strtotime($ev['date'])) ?></span>
                <span class="day"><?= date('d', strtotime($ev['date'])) ?></span>
              </div>
              <h4 style="font-size:.95rem;"><?= htmlspecialchars($ev['name']) ?></h4>
              <p class="small text-muted">📍 <?= htmlspecialchars($ev['location']) ?></p>
            </div>
            <?php if ($ev['registered']): ?>
              <span class="badge badge-green">✓ Registered</span>
            <?php else: ?>
              <a href="events.php?register=<?=$ev['id']?>" class="btn btn-primary btn-sm">Register</a>
            <?php endif; ?>
          </div>
        </div>
      <?php endwhile; else: ?>
        <div class="card"><div class="card-body text-center text-muted">No upcoming events.</div></div>
      <?php endif; ?>
    </div>

    <!-- Recent Jobs -->
    <div>
      <div class="page-header" style="margin-bottom:1rem;">
        <h3 class="page-title" style="font-size:1.2rem;">Recent Job Posts</h3>
        <a href="jobs.php" class="btn btn-outline btn-sm">View All</a>
      </div>
      <?php if ($jobs && $jobs->num_rows > 0): while ($job = $jobs->fetch_assoc()): ?>
        <div class="job-card mb-2">
          <div class="flex-between" style="gap:.5rem;">
            <div>
              <h4 style="font-size:.95rem;"><?= htmlspecialchars($job['title']) ?></h4>
              <p class="small text-muted">🏢 <?= htmlspecialchars($job['company']) ?> &nbsp;·&nbsp; <span class="badge badge-gold"><?= $job['type'] ?></span></p>
            </div>
            <a href="jobs.php" class="btn btn-navy btn-sm" style="flex-shrink:0;">View</a>
          </div>
        </div>
      <?php endwhile; else: ?>
        <div class="card"><div class="card-body text-center text-muted">No job listings yet.</div></div>
      <?php endif; ?>
    </div>
  </div>
</div>
<footer><p>© <?= date('Y') ?> <span><?= SITE_NAME ?></span>. All rights reserved.</p></footer>
</body>
</html>
