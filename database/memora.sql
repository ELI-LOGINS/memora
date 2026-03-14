-- COMPLETE Memora Database: Schema + Seed Data (MariaDB/XAMPP ready)
-- Import this single file via phpMyAdmin → memora_db

CREATE DATABASE IF NOT EXISTS memora;
USE memora;

-- Tables (schema)
CREATE TABLE users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  email VARCHAR(255) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('guest','participant','organizer','admin') NOT NULL DEFAULT 'participant',
  avatar_url VARCHAR(255),
  status ENUM('active','suspended','deleted') DEFAULT 'active',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE events (
  id INT AUTO_INCREMENT PRIMARY KEY,
  organizer_id INT NOT NULL,
  name VARCHAR(255) NOT NULL,
  slug VARCHAR(255) UNIQUE,
  description TEXT,
  event_date DATETIME,
  location VARCHAR(255),
  category ENUM('Wedding','Birthday','Conference','Concert','Graduation','Other'),
  cover_image VARCHAR(255),
  privacy ENUM('public','private') DEFAULT 'public',
  access_code VARCHAR(50),
  moderation_enabled TINYINT(1) DEFAULT 0,
  allow_downloads TINYINT(1) DEFAULT 1,
  status ENUM('draft','pending','approved','rejected','ended') DEFAULT 'pending',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (organizer_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE media (
  id INT AUTO_INCREMENT PRIMARY KEY,
  event_id INT NOT NULL,
  uploader_id INT NOT NULL,
  file_url VARCHAR(255) NOT NULL,
  thumbnail_url VARCHAR(255),
  type ENUM('photo','video') NOT NULL,
  caption TEXT,
  status ENUM('pending','approved','rejected') DEFAULT 'approved',
  like_count INT DEFAULT 0,
  download_count INT DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (event_id) REFERENCES events(id) ON DELETE CASCADE,
  FOREIGN KEY (uploader_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE likes (
  id INT AUTO_INCREMENT PRIMARY KEY,
  media_id INT NOT NULL,
  user_id INT NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY unique_like (media_id, user_id),
  FOREIGN KEY (media_id) REFERENCES media(id) ON DELETE CASCADE,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE comments (
  id INT AUTO_INCREMENT PRIMARY KEY,
  media_id INT NOT NULL,
  user_id INT NOT NULL,
  content TEXT NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (media_id) REFERENCES media(id) ON DELETE CASCADE,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE event_participants (
  id INT AUTO_INCREMENT PRIMARY KEY,
  event_id INT NOT NULL,
  user_id INT NOT NULL,
  joined_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY unique_participant (event_id, user_id),
  FOREIGN KEY (event_id) REFERENCES events(id) ON DELETE CASCADE,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE reports (
  id INT AUTO_INCREMENT PRIMARY KEY,
  media_id INT NOT NULL,
  reporter_id INT NOT NULL,
  reason TEXT,
  status ENUM('pending','dismissed','action_taken') DEFAULT 'pending',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (media_id) REFERENCES media(id) ON DELETE CASCADE,
  FOREIGN KEY (reporter_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE notifications (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  type VARCHAR(50),
  message TEXT,
  `read` TINYINT(1) DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Demo Data (test accounts: password='password')
-- Admin users now in separate `admins` table

INSERT INTO users (name, email, password_hash, role) VALUES 
('Event Organizer', 'organizer@memora.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'organizer'),
('John Doe', 'john@memora.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'participant');

-- Admins table created below with seed data

-- Sample approved event (ID 1=admin, 2=organizer, 3=participant)
INSERT INTO events (organizer_id, name, slug, description, event_date, category, status, privacy) VALUES 
(2, 'Summer Wedding 2024', 'summer-wedding-2024', 'Beautiful summer wedding memories shared by guests', '2024-08-15 14:00:00', 'Wedding', 'approved', 'public');

-- NEW: Admins table (separate from users for admin management)
CREATE TABLE admins (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  email VARCHAR(255) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  status ENUM('active','suspended') DEFAULT 'active',
  avatar_url VARCHAR(255),
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  last_login TIMESTAMP NULL
);

-- Demo admin (password='password')
INSERT INTO admins (name, email, password_hash, status) VALUES 
('Admin User', 'admin@memora.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'active');

-- Ready for uploads/testing!


