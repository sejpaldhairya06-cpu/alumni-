<?php
/**
 * Alumni Web Portal - Homepage (index.php)
 * Place entire alumni-portal folder in: C:\wamp64\www\alumni-portal\
 */
require_once 'db.php';

// Redirect if already logged in
if (isset($_SESSION['alumni_id'])) { header('Location: dashboard.php'); exit(); }
if (isset($_SESSION['admin_id']))  { header('Location: admin_dashboard.php'); exit(); }

$conn        = getConnection();
$alumniCount = $conn->query("SELECT COUNT(*) as c FROM alumni WHERE status='approved'")->fetch_assoc()['c'];
$eventCount  = $conn->query("SELECT COUNT(*) as c FROM events")->fetch_assoc()['c'];
$jobCount    = $conn->query("SELECT COUNT(*) as c FROM jobs")->fetch_assoc()['c'];
$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= SITE_NAME ?></title>
  <link rel="stylesheet" href="style.css">
  <style>
    .features{display:grid;grid-template-columns:repeat(auto-fit,minmax(210px,1fr));gap:1.5rem;margin:3rem 0;}
    .feature-item{background:var(--white);border-radius:var(--radius-lg);padding:1.75rem;text-align:center;box-shadow:var(--shadow-sm);border:1px solid var(--gray-200);}
    .feature-icon{font-size:2.5rem;margin-bottom:1rem;}
    .feature-item h3{font-size:1rem;margin-bottom:.5rem;}
    .feature-item p{color:var(--gray-400);font-size:.85rem;}
    .cta-section{background:var(--navy);border-radius:var(--radius-lg);padding:3rem;text-align:center;margin:2rem 0;}
    .cta-section h2{color:var(--white);margin-bottom:.75rem;}
    .cta-section p{color:rgba(255,255,255,.6);margin-bottom:1.5rem;}
  </style>
</head>
<body>
<nav class="navbar">
  <a href="index.php" class="navbar-brand">🎓 Alumni<span>Portal</span></a>
  <ul class="nav-links">
    <li><a href="login.php">Login</a></li>
    <li><a href="register.php" class="btn btn-primary btn-sm">Register</a></li>
  </ul>
</nav>

<section class="hero">
  <div class="hero-content">
    <h1>Welcome to the <span>Alumni</span> Community</h1>
    <p>Connect with fellow graduates, discover events, explore job opportunities, and stay part of the university family — wherever life takes you.</p>
    <div style="display:flex;gap:1rem;justify-content:center;flex-wrap:wrap;">
      <a href="register.php" class="btn btn-primary btn-lg">Join Now</a>
      <a href="login.php" class="btn btn-outline btn-lg">Sign In</a>
    </div>
    <div style="display:flex;gap:2.5rem;justify-content:center;margin-top:3rem;flex-wrap:wrap;">
      <div><span style="font-family:'Playfair Display',serif;font-size:2rem;color:var(--gold);font-weight:700;"><?= $alumniCount ?>+</span><br><span style="color:rgba(255,255,255,.6);font-size:.8rem;text-transform:uppercase;letter-spacing:.06em;">Alumni</span></div>
      <div><span style="font-family:'Playfair Display',serif;font-size:2rem;color:var(--gold);font-weight:700;"><?= $eventCount ?>+</span><br><span style="color:rgba(255,255,255,.6);font-size:.8rem;text-transform:uppercase;letter-spacing:.06em;">Events</span></div>
      <div><span style="font-family:'Playfair Display',serif;font-size:2rem;color:var(--gold);font-weight:700;"><?= $jobCount ?>+</span><br><span style="color:rgba(255,255,255,.6);font-size:.8rem;text-transform:uppercase;letter-spacing:.06em;">Jobs</span></div>
    </div>
  </div>
</section>

<div class="page-container">
  <div style="text-align:center;margin-bottom:1rem;">
    <h2 style="font-size:1.85rem;">Everything You Need to Stay Connected</h2>
    <p style="color:var(--gray-400);">Your one-stop platform to engage with the alumni network</p>
  </div>
  <div class="features">
    <div class="feature-item"><div class="feature-icon">👥</div><h3>Alumni Directory</h3><p>Browse and connect with graduates across departments and years.</p></div>
    <div class="feature-item"><div class="feature-icon">📅</div><h3>Events</h3><p>Stay updated on reunions, fairs, and university events. Register with one click.</p></div>
    <div class="feature-item"><div class="feature-icon">💼</div><h3>Job Portal</h3><p>Post opportunities or explore listings shared by fellow alumni.</p></div>
    <div class="feature-item"><div class="feature-icon">✉️</div><h3>Messaging</h3><p>Send private messages to other alumni to nurture professional relationships.</p></div>
  </div>
  <div class="cta-section">
    <h2>Ready to Reconnect?</h2>
    <p>Join hundreds of alumni who are already part of our growing network.</p>
    <a href="register.php" class="btn btn-primary btn-lg">Create Your Profile</a>
  </div>
</div>

<footer><p>© <?= date('Y') ?> <span><?= SITE_NAME ?></span>. All rights reserved. &nbsp;|&nbsp; <a href="admin_login.php" style="color:rgba(255,255,255,.3);font-size:.78rem;">Admin</a></p></footer>
</body>
</html>
