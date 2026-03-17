# Alumni Web Portal – WAMP Setup Guide
## All files in ONE flat folder ✅

---

## 📁 File List (all in root folder)

```
alumni-portal/
├── db.php                  ← Database config + all helper functions
├── style.css               ← Main stylesheet
├── alumni_portal.sql       ← Database schema (import this first!)
│
├── index.php               ← Homepage / landing page
├── register.php            ← Alumni registration
├── login.php               ← Alumni login
├── logout.php              ← Alumni logout
├── dashboard.php           ← Alumni dashboard
├── profile.php             ← View & edit profile
├── directory.php           ← Alumni directory with search
├── events.php              ← Events listing & registration
├── jobs.php                ← Job portal (post & view)
├── messages.php            ← Private messaging / inbox
│
├── admin_login.php         ← Admin login
├── admin_logout.php        ← Admin logout
├── admin_dashboard.php     ← Admin dashboard
├── admin_alumni.php        ← Manage alumni accounts
├── admin_events.php        ← Manage events (create/edit/delete)
└── admin_jobs.php          ← Manage job posts
```

---

## 🚀 Setup Instructions for WAMP

### Step 1 – Copy Files
Copy the entire `alumni-portal` folder to:
```
C:\wamp64\www\alumni-portal\
```

### Step 2 – Start WAMP
Open WAMP and make sure the icon in the taskbar is **green** (all services running).

### Step 3 – Import the Database
1. Open browser → go to **http://localhost/phpmyadmin**
2. Click **"New"** in the left sidebar
3. Enter database name: `alumni_portal` → click **Create**
4. Click the `alumni_portal` database you just created
5. Click the **Import** tab at the top
6. Click **Choose File** → select `alumni_portal.sql` from your project folder
7. Click **Go** at the bottom

### Step 4 – Check DB Config
Open `db.php` and confirm these settings match your WAMP:
```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');   // WAMP default
define('DB_PASS', '');       // WAMP default (empty password)
define('DB_NAME', 'alumni_portal');
define('BASE_URL', 'http://localhost/alumni-portal');
```

### Step 5 – Open the Site
Visit: **http://localhost/alumni-portal/**

---

## 🔑 Login Credentials

### Admin
- URL: http://localhost/alumni-portal/admin_login.php
- Email: `admin@alumni.edu`
- Password: `admin123`

### Alumni
1. Register at: http://localhost/alumni-portal/register.php
2. Log in to Admin Panel → **Alumni** tab → click **Approve**
3. Then log in at: http://localhost/alumni-portal/login.php

---

## ❗ Common WAMP Errors & Fixes

**"Access denied for user 'root'@'localhost'"**
→ Open `db.php`, set `DB_PASS` to your MySQL root password (check WAMP → MySQL → my.ini)

**"No database selected" or "Table doesn't exist"**
→ Make sure you imported `alumni_portal.sql` via phpMyAdmin correctly

**"Call to undefined function" or blank white page**
→ Check PHP version in WAMP (must be 7.4+). Click WAMP tray → PHP → version

**Port conflict (Apache not starting)**
→ Port 80 may be in use. In WAMP: click tray → Apache → httpd.conf → change `Listen 80` to `Listen 8080`
→ Then access site at: http://localhost:8080/alumni-portal/
→ Update `BASE_URL` in `db.php` to `http://localhost:8080/alumni-portal`

**Session issues / not staying logged in**
→ Make sure no output before `session_start()`. All pages include `db.php` first which handles this.

---

## ✅ Feature Summary

| Feature | File |
|---|---|
| Alumni Registration | register.php |
| Alumni Login/Logout | login.php / logout.php |
| Dashboard | dashboard.php |
| Edit Profile | profile.php |
| Alumni Directory | directory.php |
| Events + Registration | events.php |
| Job Portal | jobs.php |
| Private Messaging | messages.php |
| Admin Login | admin_login.php |
| Admin: Manage Alumni | admin_alumni.php |
| Admin: Manage Events | admin_events.php |
| Admin: Manage Jobs | admin_jobs.php |

---

Built with PHP, MySQL, HTML5, CSS3 — No frameworks, no dependencies.
