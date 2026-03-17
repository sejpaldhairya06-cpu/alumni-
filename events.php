<?php
/**
 * Events Page (events.php)
 */
require_once 'db.php';
requireAlumniLogin();

$conn   = getConnection();
$myId   = (int)$_SESSION['alumni_id'];
$unread = getUnreadCount($myId);

// Register for event
if (isset($_GET['register'])) {
    $eid = (int)$_GET['register'];
    $chk = $conn->prepare("SELECT id FROM event_registrations WHERE alumni_id=? AND event_id=?");
    $chk->bind_param("ii", $myId, $eid);
    $chk->execute(); $chk->store_result();
    if ($chk->num_rows === 0) {
        $ins = $conn->prepare("INSERT INTO event_registrations (alumni_id,event_id) VALUES (?,?)");
        $ins->bind_param("ii", $myId, $eid);
        $ins->execute();
        redirectWithMessage('events.php', 'success', 'Successfully registered for the event!');
    } else { redirectWithMessage('events.php', 'info', 'You are already registered for this event.'); }
}

// Unregister
if (isset($_GET['unregister'])) {
    $eid = (int)$_GET['unregister'];
    $del = $conn->prepare("DELETE FROM event_registrations WHERE alumni_id=? AND event_id=?");
    $del->bind_param("ii", $myId, $eid);
    $del->execute();
    redirectWithMessage('events.php', 'info', 'You have been unregistered from the event.');
}

$events = $conn->query("SELECT e.*,
    (SELECT COUNT(*) FROM event_registrations er WHERE er.event_id=e.id) as total_registered,
    (SELECT COUNT(*) FROM event_registrations er2 WHERE er2.event_id=e.id AND er2.alumni_id=$myId) as i_registered
    FROM events e ORDER BY e.date ASC");

$flash = getFlashMessage();
$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Events – <?= SITE_NAME ?></title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
<nav class="navbar">
  <a href="dashboard.php" class="navbar-brand">🎓 Alumni<span>Portal</span></a>
  <ul class="nav-links">
    <li><a href="dashboard.php">Dashboard</a></li>
    <li><a href="profile.php">Profile</a></li>
    <li><a href="directory.php">Directory</a></li>
    <li><a href="events.php" class="active">Events</a></li>
    <li><a href="jobs.php">Jobs</a></li>
    <li><a href="messages.php">Messages <?php if($unread>0):?><span class="nav-badge"><?=$unread?></span><?php endif;?></a></li>
    <li><a href="logout.php" class="btn-logout">Logout</a></li>
  </ul>
</nav>

<div class="page-container">
  <div class="page-header"><h1 class="page-title">Events</h1></div>
  <?php if ($flash): ?><div class="alert alert-<?=$flash['type']?>"><?= htmlspecialchars($flash['message']) ?></div><?php endif; ?>

  <?php if ($events && $events->num_rows > 0): ?>
    <div class="grid-2">
      <?php while ($ev = $events->fetch_assoc()):
        $isPast = strtotime($ev['date']) < strtotime('today');
      ?>
        <div class="event-card" style="<?= $isPast?'opacity:.7;':'' ?>">
          <div style="display:flex;gap:1rem;align-items:flex-start;">
            <div class="event-date" style="flex-shrink:0;">
              <span class="month"><?= date('M', strtotime($ev['date'])) ?></span>
              <span class="day"><?= date('d', strtotime($ev['date'])) ?></span>
            </div>
            <div style="flex:1;">
              <h3 style="font-size:1.05rem;margin-bottom:.25rem;"><?= htmlspecialchars($ev['name']) ?></h3>
              <?php if ($ev['time']): ?><p class="small text-muted">🕐 <?= date('g:i A', strtotime($ev['time'])) ?></p><?php endif; ?>
              <?php if ($ev['location']): ?><p class="small text-muted">📍 <?= htmlspecialchars($ev['location']) ?></p><?php endif; ?>
              <?php if ($ev['description']): ?><p class="small mt-1" style="color:var(--gray-600);"><?= htmlspecialchars(substr($ev['description'],0,120)) ?><?= strlen($ev['description'])>120?'…':'' ?></p><?php endif; ?>
              <div class="flex-between mt-2" style="flex-wrap:wrap;gap:.5rem;">
                <span class="small text-muted">👥 <?= $ev['total_registered'] ?> registered</span>
                <?php if ($isPast): ?>
                  <span class="badge badge-gray">Event Ended</span>
                <?php elseif ($ev['i_registered']): ?>
                  <div style="display:flex;gap:.5rem;align-items:center;">
                    <span class="badge badge-green">✓ Registered</span>
                    <a href="events.php?unregister=<?=$ev['id']?>" class="btn btn-outline btn-sm" onclick="return confirm('Unregister?')">Cancel</a>
                  </div>
                <?php else: ?>
                  <a href="events.php?register=<?=$ev['id']?>" class="btn btn-primary btn-sm">Register Now</a>
                <?php endif; ?>
              </div>
            </div>
          </div>
        </div>
      <?php endwhile; ?>
    </div>
  <?php else: ?>
    <div class="card"><div class="card-body text-center text-muted" style="padding:3rem;">No events available at the moment.</div></div>
  <?php endif; ?>
</div>
<footer><p>© <?= date('Y') ?> <span><?= SITE_NAME ?></span>. All rights reserved.</p></footer>
</body>
</html>
