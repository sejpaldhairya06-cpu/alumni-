<?php
/**
 * Admin – Manage Events (admin_events.php)
 */
require_once 'db.php';
requireAdminLogin();

$conn    = getConnection();
$adminId = (int)$_SESSION['admin_id'];
$error   = '';

if (isset($_GET['delete'])) { $id=(int)$_GET['delete']; $conn->query("DELETE FROM events WHERE id=$id"); redirectWithMessage('admin_events.php','success','Event deleted.'); }

$editing = null;
if (isset($_GET['edit'])) { $eid=(int)$_GET['edit']; $r=$conn->query("SELECT * FROM events WHERE id=$eid"); $editing=$r?$r->fetch_assoc():null; }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name']??''); $date=trim($_POST['date']??''); $time=trim($_POST['time']??'');
    $loc  = trim($_POST['location']??''); $desc=trim($_POST['description']??''); $eid=(int)($_POST['event_id']??0);
    if (!$name||!$date) { $error='Event name and date are required.'; }
    elseif ($eid) {
        $s=$conn->prepare("UPDATE events SET name=?,date=?,time=?,location=?,description=? WHERE id=?");
        $s->bind_param("sssssi",$name,$date,$time,$loc,$desc,$eid); $s->execute();
        redirectWithMessage('admin_events.php','success','Event updated.');
    } else {
        $s=$conn->prepare("INSERT INTO events (name,date,time,location,description,created_by) VALUES (?,?,?,?,?,?)");
        $s->bind_param("sssssi",$name,$date,$time,$loc,$desc,$adminId); $s->execute();
        redirectWithMessage('admin_events.php','success','Event created.');
    }
}

$showForm = (isset($_GET['action'])&&$_GET['action']==='new') || $editing || $error;
$events   = $conn->query("SELECT e.*,(SELECT COUNT(*) FROM event_registrations er WHERE er.event_id=e.id) as reg_count FROM events e ORDER BY e.date DESC");
$flash    = getFlashMessage();
$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Manage Events – Admin</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
<nav class="navbar admin-nav">
  <a href="admin_dashboard.php" class="navbar-brand">🛡️ Admin<span>Panel</span></a>
  <ul class="nav-links">
    <li><a href="admin_dashboard.php">Dashboard</a></li>
    <li><a href="admin_alumni.php">Alumni</a></li>
    <li><a href="admin_events.php" class="active">Events</a></li>
    <li><a href="admin_jobs.php">Jobs</a></li>
    <li><a href="admin_logout.php" class="btn-logout">Logout</a></li>
  </ul>
</nav>

<div class="page-container">
  <div class="page-header">
    <h1 class="page-title">Manage Events</h1>
    <a href="admin_events.php?action=new" class="btn btn-primary">+ Create Event</a>
  </div>
  <?php if ($flash): ?><div class="alert alert-<?=$flash['type']?>"><?= htmlspecialchars($flash['message']) ?></div><?php endif; ?>

  <!-- Event Form -->
  <?php if ($showForm): ?>
  <div class="card mb-3">
    <div class="card-header"><h3><?= $editing?'Edit Event':'Create New Event' ?></h3><a href="admin_events.php" class="btn btn-outline btn-sm">Cancel</a></div>
    <div class="card-body">
      <?php if ($error): ?><div class="alert alert-danger"><?= htmlspecialchars($error) ?></div><?php endif; ?>
      <form method="POST">
        <?php if ($editing): ?><input type="hidden" name="event_id" value="<?=$editing['id']?>"><?php endif; ?>
        <div style="display:grid;grid-template-columns:2fr 1fr 1fr;gap:1rem;flex-wrap:wrap;">
          <div class="form-group"><label class="form-label">Event Name *</label><input type="text" name="name" class="form-control" required placeholder="Annual Alumni Meet" value="<?= htmlspecialchars($editing['name']??($_POST['name']??'')) ?>"></div>
          <div class="form-group"><label class="form-label">Date *</label><input type="date" name="date" class="form-control" required value="<?= htmlspecialchars($editing['date']??($_POST['date']??'')) ?>"></div>
          <div class="form-group"><label class="form-label">Time</label><input type="time" name="time" class="form-control" value="<?= htmlspecialchars($editing['time']??($_POST['time']??'')) ?>"></div>
        </div>
        <div class="form-group"><label class="form-label">Location</label><input type="text" name="location" class="form-control" placeholder="University Auditorium" value="<?= htmlspecialchars($editing['location']??($_POST['location']??'')) ?>"></div>
        <div class="form-group"><label class="form-label">Description</label><textarea name="description" class="form-control" rows="3" placeholder="Event details…"><?= htmlspecialchars($editing['description']??($_POST['description']??'')) ?></textarea></div>
        <button type="submit" class="btn btn-primary"><?= $editing?'Update Event':'Create Event' ?></button>
      </form>
    </div>
  </div>
  <?php endif; ?>

  <div class="card">
    <div class="table-wrap">
      <table>
        <thead><tr><th>#</th><th>Event Name</th><th>Date & Time</th><th>Location</th><th>Registrations</th><th>Actions</th></tr></thead>
        <tbody>
          <?php if ($events && $events->num_rows > 0): $i=1; while ($ev=$events->fetch_assoc()):
            $isPast = strtotime($ev['date']) < strtotime('today');
          ?>
          <tr>
            <td class="text-muted"><?=$i++?></td>
            <td><strong><?= htmlspecialchars($ev['name']) ?></strong><?= $isPast?'<span class="badge badge-gray" style="margin-left:.5rem;">Past</span>':'' ?><?= $ev['description']?'<br><span class="small text-muted">'.htmlspecialchars(substr($ev['description'],0,70)).'…</span>':'' ?></td>
            <td><?= date('M d, Y',strtotime($ev['date'])) ?><?= $ev['time']?'<br><span class="small text-muted">'.date('g:i A',strtotime($ev['time'])).'</span>':'' ?></td>
            <td><?= htmlspecialchars($ev['location']??'—') ?></td>
            <td><span class="badge badge-blue">👥 <?=$ev['reg_count']?></span></td>
            <td>
              <a href="admin_events.php?edit=<?=$ev['id']?>" class="btn btn-navy btn-sm">Edit</a>
              <a href="admin_events.php?delete=<?=$ev['id']?>" class="btn btn-danger btn-sm" onclick="return confirm('Delete this event?')">Delete</a>
            </td>
          </tr>
          <?php endwhile; else: ?>
          <tr><td colspan="6" class="text-center text-muted" style="padding:2.5rem;">No events yet.</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
<footer><p>© <?= date('Y') ?> <span><?= SITE_NAME ?></span> – Admin Panel.</p></footer>
</body>
</html>
