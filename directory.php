<?php
/**
 * Alumni Directory (directory.php)
 */
require_once 'db.php';
requireAlumniLogin();

$conn   = getConnection();
$myId   = (int)$_SESSION['alumni_id'];
$unread = getUnreadCount($myId);

$search = trim($_GET['search'] ?? '');
$dept   = trim($_GET['dept'] ?? '');
$year   = (int)($_GET['year'] ?? 0);

$where = "WHERE a.status='approved' AND a.id != $myId";
if ($search) { $s = $conn->real_escape_string($search); $where .= " AND (a.name LIKE '%$s%' OR a.job_title LIKE '%$s%' OR a.company LIKE '%$s%')"; }
if ($dept)   { $d = $conn->real_escape_string($dept);   $where .= " AND a.department='$d'"; }
if ($year)   { $where .= " AND a.graduation_year=$year"; }

$list  = $conn->query("SELECT id,name,department,graduation_year,job_title,company FROM alumni a $where ORDER BY a.name ASC");
$depts = $conn->query("SELECT DISTINCT department FROM alumni WHERE status='approved' ORDER BY department");
$years = $conn->query("SELECT DISTINCT graduation_year FROM alumni WHERE status='approved' ORDER BY graduation_year DESC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Alumni Directory – <?= SITE_NAME ?></title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
<nav class="navbar">
  <a href="dashboard.php" class="navbar-brand">🎓 Alumni<span>Portal</span></a>
  <ul class="nav-links">
    <li><a href="dashboard.php">Dashboard</a></li>
    <li><a href="profile.php">Profile</a></li>
    <li><a href="directory.php" class="active">Directory</a></li>
    <li><a href="events.php">Events</a></li>
    <li><a href="jobs.php">Jobs</a></li>
    <li><a href="messages.php">Messages <?php if($unread>0):?><span class="nav-badge"><?=$unread?></span><?php endif;?></a></li>
    <li><a href="logout.php" class="btn-logout">Logout</a></li>
  </ul>
</nav>

<div class="page-container">
  <div class="page-header"><h1 class="page-title">Alumni Directory</h1></div>

  <!-- Filter Bar -->
  <div class="card mb-3">
    <div class="card-body">
      <form method="GET">
        <div style="display:flex;gap:1rem;flex-wrap:wrap;align-items:flex-end;">
          <div class="form-group" style="flex:2;min-width:200px;margin:0;"><label class="form-label">Search</label><input type="text" name="search" class="form-control" placeholder="Name, job, company…" value="<?= htmlspecialchars($search) ?>"></div>
          <div class="form-group" style="flex:1;min-width:160px;margin:0;">
            <label class="form-label">Department</label>
            <select name="dept" class="form-control">
              <option value="">All Departments</option>
              <?php while ($d = $depts->fetch_assoc()): ?><option value="<?=htmlspecialchars($d['department'])?>" <?=$dept===$d['department']?'selected':''?>><?=htmlspecialchars($d['department'])?></option><?php endwhile; ?>
            </select>
          </div>
          <div class="form-group" style="flex:1;min-width:130px;margin:0;">
            <label class="form-label">Year</label>
            <select name="year" class="form-control">
              <option value="">All Years</option>
              <?php while ($y = $years->fetch_assoc()): ?><option value="<?=$y['graduation_year']?>" <?=$year==$y['graduation_year']?'selected':''?>><?=$y['graduation_year']?></option><?php endwhile; ?>
            </select>
          </div>
          <div style="display:flex;gap:.5rem;flex-shrink:0;">
            <button type="submit" class="btn btn-primary">Search</button>
            <?php if ($search||$dept||$year): ?><a href="directory.php" class="btn btn-outline">Clear</a><?php endif; ?>
          </div>
        </div>
      </form>
    </div>
  </div>

  <?php if ($list && $list->num_rows > 0): ?>
    <p class="small text-muted mb-2"><?= $list->num_rows ?> alumni found</p>
    <div class="grid-3">
      <?php while ($a = $list->fetch_assoc()): ?>
        <div class="card" style="text-align:center;">
          <div class="card-body">
            <div class="profile-avatar" style="margin:0 auto .75rem;"><?= getInitials($a['name']) ?></div>
            <h4 style="font-size:1rem;"><?= htmlspecialchars($a['name']) ?></h4>
            <p class="small text-muted"><?= htmlspecialchars($a['department']) ?></p>
            <p class="small text-muted">Class of <?= $a['graduation_year'] ?></p>
            <?php if ($a['job_title']||$a['company']): ?><p class="small mt-1"><strong><?= htmlspecialchars($a['job_title']??'') ?></strong><?= $a['company']?' @ '.htmlspecialchars($a['company']):'' ?></p><?php endif; ?>
            <a href="messages.php?to=<?= $a['id'] ?>" class="btn btn-navy btn-sm mt-2">✉ Message</a>
          </div>
        </div>
      <?php endwhile; ?>
    </div>
  <?php else: ?>
    <div class="card"><div class="card-body text-center text-muted" style="padding:3rem;">No alumni found.</div></div>
  <?php endif; ?>
</div>
<footer><p>© <?= date('Y') ?> <span><?= SITE_NAME ?></span>. All rights reserved.</p></footer>
</body>
</html>
<?php $conn->close(); ?>
