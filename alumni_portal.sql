-- ============================================================
-- Alumni Web Portal – Database Setup
-- Import this file in phpMyAdmin to get started
-- ============================================================

CREATE DATABASE IF NOT EXISTS alumni_portal CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE alumni_portal;

-- Alumni accounts
CREATE TABLE IF NOT EXISTS alumni (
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
);

-- Admin accounts
CREATE TABLE IF NOT EXISTS admin (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    name       VARCHAR(100) NOT NULL,
    email      VARCHAR(150) UNIQUE NOT NULL,
    password   VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Events
CREATE TABLE IF NOT EXISTS events (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    name        VARCHAR(200) NOT NULL,
    date        DATE NOT NULL,
    time        TIME,
    location    VARCHAR(200),
    description TEXT,
    created_by  INT,
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES admin(id) ON DELETE SET NULL
);

-- Job listings
CREATE TABLE IF NOT EXISTS jobs (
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
);

-- Messages
CREATE TABLE IF NOT EXISTS messages (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    sender_id   INT NOT NULL,
    receiver_id INT NOT NULL,
    message     TEXT NOT NULL,
    is_read     TINYINT(1) DEFAULT 0,
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (sender_id)   REFERENCES alumni(id) ON DELETE CASCADE,
    FOREIGN KEY (receiver_id) REFERENCES alumni(id) ON DELETE CASCADE
);

-- Event registrations
CREATE TABLE IF NOT EXISTS event_registrations (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    alumni_id     INT NOT NULL,
    event_id      INT NOT NULL,
    registered_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_registration (alumni_id, event_id),
    FOREIGN KEY (alumni_id) REFERENCES alumni(id) ON DELETE CASCADE,
    FOREIGN KEY (event_id)  REFERENCES events(id) ON DELETE CASCADE
);

-- ── Default Admin Account ────────────────────────────────────────
-- Email: admin@alumni.edu  |  Password: admin123
-- IMPORTANT: If this hash doesn't work, run setup.php instead —
-- it generates a fresh bcrypt hash using PHP's password_hash().
-- The hash below is bcrypt cost-10 of the string: admin123
INSERT INTO admin (name, email, password) VALUES
('Administrator', 'admin@alumni.edu', '$2y$10$u/dMBtEkIuGMjsIs3TZeT.4gDJ/AHyqO9E.FjGimhOvmVoG8KmXii')
ON DUPLICATE KEY UPDATE password = VALUES(password);

-- ── Sample Events ────────────────────────────────
INSERT INTO events (name, date, time, location, description, created_by) VALUES
('Annual Alumni Meet 2025', '2025-06-15', '10:00:00', 'University Auditorium', 'Join us for the grand annual alumni meet with networking, speeches, and cultural programs.', 1),
('Career Fair 2025', '2025-07-20', '09:00:00', 'Campus Ground Floor', 'Connect with top companies and explore career opportunities. Open to all alumni.', 1),
('Tech Talk: AI & Future', '2025-08-05', '14:00:00', 'Seminar Hall B', 'A talk on emerging AI trends and how alumni can leverage them in their careers.', 1);
