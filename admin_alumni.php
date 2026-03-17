<?php
/**
 * Admin – Manage Alumni (admin_alumni.php)
 */
require_once 'db.php';
requireAdminLogin();

$conn = getConnection();

if (isset($_GET['approve'])) { $id=(int)$_GET['approve']; $conn->query("UPDATE alumni SET status='approved' WHERE id=$id"); redirectWithMessage('admin_alumni.php','success','Alumni account approved.'); }
if (isset($_GET['reject']))  { $id=(int)$_GET['reject'];  $conn->query("UPDATE alumni SET status='rejected' WHERE id=$id"); redirectWithMessage('admin_alumni.php','info','Alumni account rejected.'); }
if (isset($_GET['delete']))  { $id=(int)$_GET['delete'];  $conn->query("DELETE FROM alumni WHERE id=$id"); redirectWithMessage('admin_alumni.php','success','Alumni account deleted.'); }

$filter = $_GET['filter'] ?? 'all';
$search = trim($_GET['search'] ?? '');

$where = '';
if ($filter==='pending')  $where = "WHERE status='pending'";
if ($filter==='approved') $where = "WHERE status='approved'";
if ($filter==='rejected') $where = "WHERE status='rejected'";
if ($search) { $s=$conn->real_escape_string($search); $pre=$where?'AND':'WHERE'; $where .= " $pre (name LIKE '%$s%' OR email LIKE '%$s%' OR department LIKE '%$s%')"; }

$alumni = $conn->query("SELECT * FROM alumni $where ORDER BY created_at DESC");
$counts = [
    'all'      => $conn->query("SELECT COUNT(*) as c FROM alumni")->fetch_assoc()['c'],
    'pending'  => $conn->query("SELECT COUNT(*) as c FROM alumni WHERE status='pending'")->fetch_assoc()['c'],
    'approved' => $conn->query("SELECT COUNT(*) as c FROM alumni WHERE status='approved'")->fetch_assoc()['c'],
    'rejected' => $conn->query("SELECT COUNT(*) as c FROM alumni WHERE status='rejected'")->fetch_assoc()['c'],
];

$flash = getFlashMessage();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Manage Alumni – Admin</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
<nav class="navbar admin-nav">
  <a href="admin_dashboard.php" class="navbar-brand">🛡️ Admin<span>Panel</span></a>
  <ul class="nav-links">
    <li><a href="admin_dashboard.php">Dashboard</a></li>
    <li><a href="admin_alumni.php" class="active">Alumni</a></li>
    <li><a href="admin_events.php">Events</a></li>
    <li><a href="admin_jobs.php">Jobs</a></li>
    <li><a href="admin_logout.php" class="btn-logout">Logout</a></li>
  </ul>
</nav>

<div class="page-container">
  <div class="page-header"><h1 class="page-title">Manage Alumni</h1></div>
  <?php if ($flash): ?><div class="alert alert-<?=$flash['type']?>"><?= htmlspecialchars($flash['message']) ?></div><?php endif; ?>

  <div class="card mb-3">
    <div class="card-body">
      <div style="display:flex;gap:.5rem;flex-wrap:wrap;align-items:center;justify-content:space-between;">
        <div style="display:flex;gap:.5rem;flex-wrap:wrap;">
          <?php foreach(['all'=>'All','pending'=>'Pending','approved'=>'Approved','rejected'=>'Rejected'] as $k=>$l): ?>
            <a href="admin_alumni.php?filter=<?=$k?>" class="btn <?=$filter===$k?'btn-navy':'btn-outline'?> btn-sm"><?=$l?> (<?=$counts[$k]?>)</a>
          <?php endforeach; ?>
        </div>
        <form method="GET" style="display:flex;gap:.5rem;">
          <input type="hidden" name="filter" value="<?= htmlspecialchars($filter) ?>">
          <input type="text" name="search" class="form-control" placeholder="Search…" value="<?= htmlspecialchars($search) ?>" style="width:200px;">
          <button type="submit" class="btn btn-primary btn-sm">Search</button>
          <?php if ($search): ?><a href="admin_alumni.php?filter=<?=$filter?>" class="btn btn-outline btn-sm">Clear</a><?php endif; ?>
        </form>
      </div>
    </div>
  </div>

  <div class="card">
    <div class="table-wrap">
      <table>
        <thead><tr><th>#</th><th>Name & Email</th><th>Department</th><th>Year</th><th>Job</th><th>Status</th><th>Registered</th><th>Actions</th></tr></thead>
        <tbody>
          <?php if ($alumni && $alumni->num_rows > 0): $i=1; while ($a=$alumni->fetch_assoc()): ?>
          <tr>
            <td class="text-muted"><?=$i++?></td>
            <td><strong><?= htmlspecialchars($a['name']) ?></strong><br><span class="small text-muted"><?= htmlspecialchars($a['email']) ?></span></td>
            <td><?= htmlspecialchars($a['department']) ?></td>
            <td><?= $a['graduation_year'] ?></td>
            <td><?= $a['job_title'] ? htmlspecialchars($a['job_title']).($a['company']?'<br><span class="small text-muted">@'.htmlspecialchars($a['company']).'</span>':'') : '<span class="text-muted">—</span>' ?></td>
            <td><span class="badge badge-<?= $a['status']==='approved'?'green':($a['status']==='pending'?'gold':'red') ?>"><?= ucfirst($a['status']) ?></span></td>
            <td class="small text-muted"><?= date('M d, Y', strtotime($a['created_at'])) ?></td>
            <td>
              <div style="display:flex;gap:.4rem;flex-wrap:wrap;">
                <?php if ($a['status']==='pending'): ?>
                  <a href="admin_alumni.php?approve=<?=$a['id']?>&filter=<?=$filter?>" class="btn btn-success btn-sm">Approve</a>
                  <a href="admin_alumni.php?reject=<?=$a['id']?>&filter=<?=$filter?>" class="btn btn-outline btn-sm">Reject</a>
                <?php elseif ($a['status']==='rejected'): ?>
                  <a href="admin_alumni.php?approve=<?=$a['id']?>&filter=<?=$filter?>" class="btn btn-success btn-sm">Approve</a>
                <?php else: ?>
                  <a href="admin_alumni.php?reject=<?=$a['id']?>&filter=<?=$filter?>" class="btn btn-outline btn-sm">Reject</a>
                <?php endif; ?>
                <a href="admin_alumni.php?delete=<?=$a['id']?>&filter=<?=$filter?>" class="btn btn-danger btn-sm" onclick="return confirm('Permanently delete this account?')">Delete</a>
              </div>
            </td>
          </tr>
          <?php endwhile; else: ?>
          <tr><td colspan="8" class="text-center text-muted" style="padding:2.5rem;">No alumni found.</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
<footer><p>© <?= date('Y') ?> <span><?= SITE_NAME ?></span> – Admin Panel.</p></footer>
</body>
</html>
<?php $conn->close(); ?>
