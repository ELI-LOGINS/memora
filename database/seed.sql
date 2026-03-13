-- Sample data for Memora (import AFTER memora.sql)
USE memora_db;

-- Admin
INSERT INTO users (name, email, password_hash, role) VALUES 
('Admin User', 'admin@memora.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin'); -- password: password

-- Organizer
INSERT INTO users (name, email, password_hash, role) VALUES 
('Event Organizer', 'organizer@memora.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'organizer'); -- password: password

-- Participant
INSERT INTO users (name, email, password_hash, role) VALUES 
('John Doe', 'john@memora.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'participant'); -- password: password

-- Sample Event (approved, by organizer ID=2)
INSERT INTO events (organizer_id, name, slug, description, event_date, category, status, privacy) VALUES 
(2, 'Summer Wedding 2024', 'summer-wedding-2024', 'Beautiful summer wedding memories shared by guests', '2024-08-15 14:00:00', 'Wedding', 'approved', 'public');

-- Sample media (after real upload for file_url/thumbnail_url)
-- INSERT INTO media (...) VALUES (...);

-- Note: Test full flow after import, upload real files for media testing.

