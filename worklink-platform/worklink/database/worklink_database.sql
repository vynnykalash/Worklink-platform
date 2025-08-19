-- WorkLink Platform Database Schema
-- Created for informal workers platform

CREATE DATABASE IF NOT EXISTS worklink;
USE worklink;

-- Users table (workers, clients, and admins)
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(255) UNIQUE NOT NULL,
    phone VARCHAR(20),
    password_hash VARCHAR(255) NOT NULL,
    first_name VARCHAR(100) NOT NULL,
    last_name VARCHAR(100) NOT NULL,
    user_type ENUM('worker', 'client', 'admin') NOT NULL,
    profile_photo VARCHAR(255),
    bio TEXT,
    location VARCHAR(255),
    is_active BOOLEAN DEFAULT TRUE,
    is_verified BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Worker profiles
CREATE TABLE worker_profiles (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    skills TEXT,
    experience_years INT,
    hourly_rate DECIMAL(10,2),
    availability TEXT,
    portfolio TEXT,
    is_featured BOOLEAN DEFAULT FALSE,
    rating DECIMAL(3,2) DEFAULT 0.00,
    total_jobs INT DEFAULT 0,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Categories for services
CREATE TABLE categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    icon VARCHAR(100),
    is_active BOOLEAN DEFAULT TRUE
);

-- Jobs/Projects
CREATE TABLE jobs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    client_id INT NOT NULL,
    category_id INT NOT NULL,
    title VARCHAR(255) NOT NULL,
    description TEXT NOT NULL,
    budget_min DECIMAL(10,2),
    budget_max DECIMAL(10,2),
    location VARCHAR(255),
    deadline DATE,
    status ENUM('open', 'in_progress', 'completed', 'cancelled') DEFAULT 'open',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (client_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (category_id) REFERENCES categories(id)
);

-- Job applications/bids
CREATE TABLE job_applications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    job_id INT NOT NULL,
    worker_id INT NOT NULL,
    bid_amount DECIMAL(10,2) NOT NULL,
    proposal TEXT NOT NULL,
    status ENUM('pending', 'accepted', 'rejected') DEFAULT 'pending',
    applied_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (job_id) REFERENCES jobs(id) ON DELETE CASCADE,
    FOREIGN KEY (worker_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Messages between users
CREATE TABLE messages (
    id INT AUTO_INCREMENT PRIMARY KEY,
    sender_id INT NOT NULL,
    receiver_id INT NOT NULL,
    job_id INT,
    message TEXT NOT NULL,
    is_read BOOLEAN DEFAULT FALSE,
    sent_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (sender_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (receiver_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (job_id) REFERENCES jobs(id) ON DELETE SET NULL
);

-- Reviews and ratings
CREATE TABLE reviews (
    id INT AUTO_INCREMENT PRIMARY KEY,
    job_id INT NOT NULL,
    reviewer_id INT NOT NULL,
    reviewee_id INT NOT NULL,
    rating INT NOT NULL CHECK (rating >= 1 AND rating <= 5),
    comment TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (job_id) REFERENCES jobs(id) ON DELETE CASCADE,
    FOREIGN KEY (reviewer_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (reviewee_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Wallet system
CREATE TABLE wallets (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    balance DECIMAL(10,2) DEFAULT 0.00,
    total_earned DECIMAL(10,2) DEFAULT 0.00,
    total_spent DECIMAL(10,2) DEFAULT 0.00,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Wallet transactions
CREATE TABLE wallet_transactions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    wallet_id INT NOT NULL,
    transaction_type ENUM('deposit', 'withdrawal', 'payment', 'earning') NOT NULL,
    amount DECIMAL(10,2) NOT NULL,
    description TEXT,
    reference_id VARCHAR(100),
    status ENUM('pending', 'completed', 'failed') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (wallet_id) REFERENCES wallets(id) ON DELETE CASCADE
);

-- Notifications
CREATE TABLE notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    title VARCHAR(255) NOT NULL,
    message TEXT NOT NULL,
    type ENUM('job_alert', 'message', 'bid_accepted', 'payment', 'system') NOT NULL,
    is_read BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Bookings/Calendar
CREATE TABLE bookings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    job_id INT NOT NULL,
    worker_id INT NOT NULL,
    client_id INT NOT NULL,
    booking_date DATE NOT NULL,
    start_time TIME NOT NULL,
    end_time TIME NOT NULL,
    status ENUM('scheduled', 'completed', 'cancelled') DEFAULT 'scheduled',
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (job_id) REFERENCES jobs(id) ON DELETE CASCADE,
    FOREIGN KEY (worker_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (client_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Reports (for admin)
CREATE TABLE reports (
    id INT AUTO_INCREMENT PRIMARY KEY,
    reporter_id INT NOT NULL,
    reported_user_id INT,
    reported_job_id INT,
    reason VARCHAR(255) NOT NULL,
    description TEXT,
    status ENUM('pending', 'reviewed', 'resolved') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (reporter_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (reported_user_id) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (reported_job_id) REFERENCES jobs(id) ON DELETE SET NULL
);

-- Insert dummy data

-- Categories
INSERT INTO categories (name, description, icon) VALUES
('Carpentry', 'Wood working, furniture making, repairs', 'fa-hammer'),
('Plumbing', 'Pipe installation, repairs, maintenance', 'fa-wrench'),
('Electrical', 'Wiring, installations, electrical repairs', 'fa-bolt'),
('Masonry', 'Brick work, concrete, construction', 'fa-building'),
('Tailoring', 'Clothing alterations, custom garments', 'fa-cut'),
('Hair & Beauty', 'Hairdressing, makeup, beauty services', 'fa-scissors'),
('Cleaning', 'House cleaning, office cleaning', 'fa-broom'),
('Gardening', 'Landscaping, garden maintenance', 'fa-leaf'),
('Painting', 'Interior and exterior painting', 'fa-paint-brush'),
('Auto Repair', 'Vehicle maintenance and repairs', 'fa-car');

-- Admin user
INSERT INTO users (email, phone, password_hash, first_name, last_name, user_type, is_active, is_verified) VALUES
('admin@worklink.com', '+1234567890', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Admin', 'User', 'admin', TRUE, TRUE);

-- Sample workers
INSERT INTO users (email, phone, password_hash, first_name, last_name, user_type, bio, location, is_active, is_verified) VALUES
('john.carpenter@email.com', '+1234567891', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'John', 'Carpenter', 'worker', 'Experienced carpenter with 10+ years in custom furniture and home repairs.', 'New York, NY', TRUE, TRUE),
('maria.plumber@email.com', '+1234567892', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Maria', 'Rodriguez', 'worker', 'Licensed plumber specializing in residential and commercial installations.', 'Los Angeles, CA', TRUE, TRUE),
('david.electrician@email.com', '+1234567893', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'David', 'Johnson', 'worker', 'Certified electrician with expertise in home wiring and smart home installations.', 'Chicago, IL', TRUE, TRUE),
('sarah.tailor@email.com', '+1234567894', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Sarah', 'Williams', 'worker', 'Professional tailor offering custom clothing and alterations.', 'Miami, FL', TRUE, TRUE),
('lisa.hairdresser@email.com', '+1234567895', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Lisa', 'Brown', 'worker', 'Creative hairdresser with 8 years experience in styling and coloring.', 'Seattle, WA', TRUE, TRUE);

-- Sample clients
INSERT INTO users (email, phone, password_hash, first_name, last_name, user_type, bio, location, is_active, is_verified) VALUES
('client1@email.com', '+1234567896', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Robert', 'Smith', 'client', 'Homeowner looking for reliable service providers.', 'New York, NY', TRUE, TRUE),
('client2@email.com', '+1234567897', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Jennifer', 'Davis', 'client', 'Small business owner needing various services.', 'Los Angeles, CA', TRUE, TRUE),
('client3@email.com', '+1234567898', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Michael', 'Wilson', 'client', 'Property manager seeking maintenance services.', 'Chicago, IL', TRUE, TRUE);

-- Worker profiles
INSERT INTO worker_profiles (user_id, skills, experience_years, hourly_rate, availability, rating, total_jobs) VALUES
(2, 'Custom furniture, Cabinet making, Wood repairs, Deck building', 10, 45.00, 'Monday-Friday 8AM-6PM, Saturday 9AM-3PM', 4.8, 156),
(3, 'Residential plumbing, Commercial installations, Emergency repairs', 8, 55.00, 'Monday-Saturday 7AM-7PM, Emergency 24/7', 4.9, 203),
(4, 'Home wiring, Smart home setup, Electrical repairs, Panel upgrades', 12, 60.00, 'Monday-Friday 8AM-5PM', 4.7, 189),
(5, 'Custom clothing, Alterations, Wedding dresses, Formal wear', 6, 35.00, 'Tuesday-Saturday 10AM-6PM', 4.9, 98),
(6, 'Hair cutting, Coloring, Styling, Special events', 8, 40.00, 'Tuesday-Sunday 9AM-7PM', 4.6, 234);

-- Wallets for all users
INSERT INTO wallets (user_id, balance, total_earned, total_spent) VALUES
(1, 0.00, 0.00, 0.00),
(2, 1250.75, 8500.00, 7249.25),
(3, 2100.50, 12300.00, 10199.50),
(4, 1800.25, 11200.00, 9399.75),
(5, 950.00, 4500.00, 3550.00),
(6, 1650.80, 9800.00, 8149.20),
(7, 500.00, 0.00, 500.00),
(8, 750.00, 0.00, 750.00),
(9, 300.00, 0.00, 300.00);

-- Sample jobs
INSERT INTO jobs (client_id, category_id, title, description, budget_min, budget_max, location, deadline, status) VALUES
(7, 1, 'Custom Kitchen Cabinets', 'Need custom kitchen cabinets for a modern kitchen renovation. Looking for quality craftsmanship and attention to detail.', 2000.00, 3500.00, 'New York, NY', '2025-09-15', 'open'),
(8, 2, 'Bathroom Plumbing Installation', 'Complete bathroom renovation requiring new plumbing installation including shower, toilet, and sink.', 1500.00, 2500.00, 'Los Angeles, CA', '2025-08-30', 'open'),
(9, 3, 'Smart Home Electrical Setup', 'Install smart switches, outlets, and lighting system throughout the house.', 1000.00, 1800.00, 'Chicago, IL', '2025-09-01', 'open'),
(7, 5, 'Wedding Dress Alterations', 'Need professional alterations for wedding dress. Must be completed before wedding date.', 200.00, 400.00, 'New York, NY', '2025-08-20', 'in_progress'),
(8, 6, 'Hair and Makeup for Event', 'Professional hair styling and makeup for corporate event. 5 people total.', 300.00, 500.00, 'Los Angeles, CA', '2025-08-25', 'open');

-- Sample job applications
INSERT INTO job_applications (job_id, worker_id, bid_amount, proposal, status) VALUES
(1, 2, 2800.00, 'I have 10+ years experience in custom cabinet making. I can provide high-quality materials and finish the project within your timeline. Portfolio available upon request.', 'pending'),
(2, 3, 2000.00, 'Licensed plumber with extensive bathroom renovation experience. I can handle all aspects of the plumbing installation with quality guarantee.', 'accepted'),
(3, 4, 1400.00, 'Certified electrician specializing in smart home installations. I can provide all necessary equipment and ensure proper setup.', 'pending'),
(4, 5, 300.00, 'Professional tailor with wedding dress specialization. I understand the importance of perfect fit for your special day.', 'accepted'),
(5, 6, 400.00, 'Experienced in event styling and makeup. I can handle all 5 people professionally and ensure everyone looks their best.', 'pending');

-- Sample messages
INSERT INTO messages (sender_id, receiver_id, job_id, message, is_read) VALUES
(7, 2, 1, 'Hi John, I saw your bid for the kitchen cabinets. Can you provide some examples of your previous work?', TRUE),
(2, 7, 1, 'Hello Robert! I would be happy to share my portfolio. I have photos of recent kitchen projects that showcase my craftsmanship.', TRUE),
(8, 3, 2, 'Maria, when would you be available to start the bathroom project?', TRUE),
(3, 8, 2, 'Hi Jennifer! I can start next Monday if that works for you. The project should take about 3-4 days to complete.', FALSE),
(9, 4, 3, 'David, do you provide the smart home devices or do I need to purchase them separately?', TRUE),
(4, 9, 3, 'Hi Michael! I can source all the devices for you at wholesale prices, which I include in my bid. This ensures compatibility and warranty coverage.', FALSE);

-- Sample reviews
INSERT INTO reviews (job_id, reviewer_id, reviewee_id, rating, comment) VALUES
(4, 7, 5, 5, 'Sarah did an amazing job with my wedding dress alterations. Perfect fit and excellent attention to detail. Highly recommended!'),
(2, 8, 3, 5, 'Maria completed the bathroom plumbing perfectly. Professional, on time, and clean work. Will definitely hire again.');

-- Sample notifications
INSERT INTO notifications (user_id, title, message, type, is_read) VALUES
(2, 'New Job Alert', 'A new carpentry job has been posted in your area: Custom Kitchen Cabinets', 'job_alert', TRUE),
(3, 'Bid Accepted', 'Your bid for Bathroom Plumbing Installation has been accepted!', 'bid_accepted', TRUE),
(4, 'New Message', 'You have a new message from Michael Wilson regarding Smart Home Electrical Setup', 'message', FALSE),
(5, 'Payment Received', 'You have received payment of $300.00 for Wedding Dress Alterations', 'payment', TRUE),
(7, 'New Application', 'John Carpenter has applied for your Kitchen Cabinets job', 'job_alert', TRUE);

-- Sample bookings
INSERT INTO bookings (job_id, worker_id, client_id, booking_date, start_time, end_time, status, notes) VALUES
(2, 3, 8, '2025-08-18', '08:00:00', '17:00:00', 'scheduled', 'Day 1 of bathroom plumbing installation'),
(4, 5, 7, '2025-08-15', '14:00:00', '16:00:00', 'completed', 'Final fitting for wedding dress alterations');

-- Create indexes for better performance
CREATE INDEX idx_users_email ON users(email);
CREATE INDEX idx_users_type ON users(user_type);
CREATE INDEX idx_jobs_status ON jobs(status);
CREATE INDEX idx_jobs_category ON jobs(category_id);
CREATE INDEX idx_messages_receiver ON messages(receiver_id, is_read);
CREATE INDEX idx_notifications_user ON notifications(user_id, is_read);
CREATE INDEX idx_worker_profiles_rating ON worker_profiles(rating);

