<?php
/**
 * ============================================================
 * SETUP SCRIPT – Alumni Web Portal
 * Run this ONCE at: http://localhost/alumni-portal/setup.php
 * It creates the database tables and inserts the admin account
 * with a correctly hashed password.
 * DELETE this file after running it.
 * ============================================================
 */

// DB credentials – must match db.php
$host = 'localhost';
$user = 'root';
$pass = '';        // Change if your WAMP/XAMPP MySQL has a password
$dbName = 'alumni_portal';

$errors  = [];
$success = [];

// Connect WITHOUT selecting a database first (so we can create it)
$conn = new mysqli($host, $user, $pass);
if ($conn->connect_error) {
    die('<div style="font-family:sans-serif;padding:2rem;color:#c00;background:#fdf0f0;border-radius:8px;">
        <strong>Cannot connect to MySQL:</strong> ' . $conn->connect_error . '<br>
        Make sure WAMP/XAMPP is running and MySQL credentials in setup.php are correct.
    </div>');
}

// Create database
if ($conn->query("CREATE DATABASE IF NOT EXISTS `$dbName` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci")) {
    $success[] = "✅ Database <strong>$dbName</strong> created (or already exists).";
} else {
    $errors[] = "❌ Could not create database: " . $conn->error;
}

$conn->select_db($dbName);

// Create all tables
$tables = [
"CREATE TABLE IF NOT EXISTS alumni (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    name            VARCHAR(100) NOT NULL,
    email           VARCHAR(150) UNIQUE NOT NULL,
    phone           VARCHAR(20),
    graduation_year YEAR NOT NULL,
    department      VARCHAR(100) NOT NULL,
    job_title       VARCHAR(100),
    company         VARCHAR(100),
    bio             TEXT,
    password        VARCHAR(255) NOT NULL,
    status          ENUM('pending','approved','rejected') DEFAULT 'pending',
    created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)",
"CREATE TABLE IF NOT EXISTS admin (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    name       VARCHAR(100) NOT NULL,
    email      VARCHAR(150) UNIQUE NOT NULL,
    password   VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)",
"CREATE TABLE IF NOT EXISTS events (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    name        VARCHAR(200) NOT NULL,
    date        DATE NOT NULL,
    time        TIME,
    location    VARCHAR(200),
    description TEXT,
    created_by  INT,
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES admin(id) ON DELETE SET NULL
)",
"CREATE TABLE IF NOT EXISTS jobs (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    title         VARCHAR(200) NOT NULL,
    company       VARCHAR(200) NOT NULL,
    location      VARCHAR(200),
    type          ENUM('Full-time','Part-time','Contract','Internship') DEFAULT 'Full-time',
    description   TEXT,
    contact_email VARCHAR(150),
    posted_by     INT,
    created_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (posted_by) REFERENCES alumni(id) ON DELETE CASCADE
)",
"CREATE TABLE IF NOT EXISTS messages (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    sender_id   INT NOT NULL,
    receiver_id INT NOT NULL,
    message     TEXT NOT NULL,
    is_read     TINYINT(1) DEFAULT 0,
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (sender_id)   REFERENCES alumni(id) ON DELETE CASCADE,
    FOREIGN KEY (receiver_id) REFERENCES alumni(id) ON DELETE CASCADE
)",
"CREATE TABLE IF NOT EXISTS event_registrations (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    alumni_id     INT NOT NULL,
    event_id      INT NOT NULL,
    registered_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_registration (alumni_id, event_id),
    FOREIGN KEY (alumni_id) REFERENCES alumni(id) ON DELETE CASCADE,
    FOREIGN KEY (event_id)  REFERENCES events(id) ON DELETE CASCADE
)"
];

foreach ($tables as $sql) {
    if ($conn->query($sql)) {
        // Extract table name for display
        preg_match('/TABLE IF NOT EXISTS (\w+)/', $sql, $m);
        $success[] = "✅ Table <strong>{$m[1]}</strong> ready.";
    } else {
        $errors[] = "❌ Table creation error: " . $conn->error;
    }
}

// Insert default admin with CORRECTLY generated bcrypt hash
$adminEmail = 'admin@alumni.edu';
$adminPass  = 'admin123';
$adminHash  = password_hash($adminPass, PASSWORD_BCRYPT);  // Generated fresh here

// Check if admin already exists
$check = $conn->prepare("SELECT id FROM admin WHERE email = ?");
$check->bind_param("s", $adminEmail);
$check->execute();
$check->store_result();

if ($check->num_rows === 0) {
    $ins = $conn->prepare("INSERT INTO admin (name, email, password) VALUES ('Administrator', ?, ?)");
    $ins->bind_param("ss", $adminEmail, $adminHash);
    if ($ins->execute()) {
        $success[] = "✅ Admin account created. Email: <strong>$adminEmail</strong> | Password: <strong>$adminPass</strong>";
    } else {
        $errors[] = "❌ Could not create admin: " . $conn->error;
    }
} else {
    // Update existing admin password to freshly hashed one
    $upd = $conn->prepare("UPDATE admin SET password = ? WHERE email = ?");
    $upd->bind_param("ss", $adminHash, $adminEmail);
    $upd->execute();
    $success[] = "✅ Admin password reset. Email: <strong>$adminEmail</strong> | Password: <strong>$adminPass</strong>";
}

// Insert sample events if none exist
$evCount = $conn->query("SELECT COUNT(*) as c FROM events")->fetch_assoc()['c'];
if ($evCount == 0) {
    $adminId = $conn->query("SELECT id FROM admin WHERE email='$adminEmail'")->fetch_assoc()['id'];
    $conn->query("INSERT INTO events (name,date,time,location,description,created_by) VALUES
        ('Annual Alumni Meet 2026','2026-06-15','10:00:00','University Auditorium','Join us for the grand annual alumni meet with networking and cultural programs.',$adminId),
        ('Career Fair 2026','2026-07-20','09:00:00','Campus Ground Floor','Connect with top companies and explore career opportunities.',$adminId),
        ('Tech Talk: AI & Future','2026-08-05','14:00:00','Seminar Hall B','A talk on emerging AI trends and how alumni can leverage them.',$adminId)");
    $success[] = "✅ Sample events inserted.";
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Setup – Alumni Web Portal</title>
  <style>
    body{font-family:'Segoe UI',sans-serif;background:#f0f4f8;padding:2rem;color:#333;}
    .box{max-width:680px;margin:auto;background:#fff;border-radius:12px;box-shadow:0 4px 20px rgba(0,0,0,.1);overflow:hidden;}
    .box-header{background:#0f2240;padding:2rem;text-align:center;color:#fff;}
    .box-header h1{font-size:1.5rem;margin:0;}
    .box-header p{color:rgba(255,255,255,.65);margin:.5rem 0 0;font-size:.9rem;}
    .box-body{padding:2rem;}
    .item{padding:.65rem 1rem;border-radius:6px;margin-bottom:.5rem;font-size:.9rem;}
    .item.ok{background:#edf7f1;color:#2e7d50;}
    .item.err{background:#fdf0f0;color:#c00;}
    .cta{margin-top:2rem;padding:1.5rem;background:#f9f5ef;border-radius:8px;border-left:4px solid #c8973a;}
    .cta h3{margin:0 0 .75rem;color:#0f2240;}
    .cta a{display:inline-block;padding:.6rem 1.4rem;background:#c8973a;color:#fff;border-radius:6px;font-weight:600;text-decoration:none;margin:.25rem .25rem 0 0;}
    .cta a:hover{background:#e8b865;}
    .warn{background:#fff8e1;border:1px solid #f0c040;border-radius:6px;padding:1rem;margin-top:1.5rem;font-size:.85rem;color:#7a5c00;}
  </style>
</head>
<body>
<div class="box">
  <div class="box-header">
    <div style="font-size:2rem;">🎓</div>
    <h1>Alumni Web Portal – Setup</h1>
    <p>Database initialization complete</p>
  </div>
  <div class="box-body">
    <?php foreach ($success as $s): ?><div class="item ok"><?= $s ?></div><?php endforeach; ?>
    <?php foreach ($errors as $e):  ?><div class="item err"><?= $e ?></div><?php endforeach; ?>

    <?php if (empty($errors)): ?>
    <div class="cta">
      <h3>🎉 Setup Complete!</h3>
      <p style="margin-bottom:1rem;color:#555;">Your Alumni Web Portal database is ready. Use the links below to get started.</p>
      <a href="index.php">🏠 Home Page</a>
      <a href="admin_login.php">🛡️ Admin Login</a>
      <a href="register.php">👤 Alumni Register</a>
      <div style="margin-top:1rem;padding:.75rem;background:#e8f4fd;border-radius:6px;font-size:.85rem;">
        <strong>Admin Credentials:</strong><br>
        Email: <code>admin@alumni.edu</code><br>
        Password: <code>admin123</code>
      </div>
    </div>
    <div class="warn">
      ⚠️ <strong>Security Notice:</strong> Delete or rename <code>setup.php</code> after setup is complete to prevent unauthorized access.
    </div>
    <?php else: ?>
    <div class="warn">❌ Some errors occurred. Fix them and refresh this page to retry.</div>
    <?php endif; ?>
  </div>
</div>
</body>
</html>
