-- Create users table
CREATE TABLE IF NOT EXISTS users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    phone VARCHAR(20) NOT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('customer', 'garage_owner') DEFAULT 'customer',
    garage_name VARCHAR(100),
    garage_location VARCHAR(200),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_email (email),
    INDEX idx_role (role)
);

-- Create garages table
CREATE TABLE IF NOT EXISTS garages (
    id INT PRIMARY KEY AUTO_INCREMENT,
    owner_id INT NOT NULL,
    name VARCHAR(100) NOT NULL,
    location VARCHAR(200) NOT NULL,
    description TEXT,
    phone VARCHAR(20),
    email VARCHAR(100),
    rating DECIMAL(3,2) DEFAULT 0.00,
    review_count INT DEFAULT 0,
    image_url VARCHAR(500),
    is_featured BOOLEAN DEFAULT FALSE,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (owner_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_location (location),
    INDEX idx_featured (is_featured)
);

-- Create services table
CREATE TABLE IF NOT EXISTS services (
    id INT PRIMARY KEY AUTO_INCREMENT,
    garage_id INT NOT NULL,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    price DECIMAL(10,2) NOT NULL,
    duration VARCHAR(50),
    category VARCHAR(50),
    is_available BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (garage_id) REFERENCES garages(id) ON DELETE CASCADE,
    INDEX idx_garage_id (garage_id),
    INDEX idx_category (category)
);

-- Create bookings table
CREATE TABLE IF NOT EXISTS bookings (
    id INT PRIMARY KEY AUTO_INCREMENT,
    customer_id INT NOT NULL,
    garage_id INT NOT NULL,
    service_id INT NOT NULL,
    vehicle_type VARCHAR(50),
    vehicle_model VARCHAR(50),
    booking_date DATE NOT NULL,
    booking_time TIME NOT NULL,
    status ENUM('pending', 'confirmed', 'completed', 'cancelled') DEFAULT 'pending',
    notes TEXT,
    total_price DECIMAL(10,2) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (customer_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (garage_id) REFERENCES garages(id) ON DELETE CASCADE,
    FOREIGN KEY (service_id) REFERENCES services(id) ON DELETE CASCADE,
    INDEX idx_customer_id (customer_id),
    INDEX idx_status (status)
);

-- Insert sample garages for testing
INSERT INTO users (name, email, phone, password, role) VALUES 
('John Doe', 'john@example.com', '+254712345678', '$2y$10$YourHashedPasswordHere', 'customer'),
('Garage Owner', 'owner@example.com', '+254723456789', '$2y$10$YourHashedPasswordHere', 'garage_owner');

-- Insert a sample garage for the owner
INSERT INTO garages (owner_id, name, location, description, phone, rating, review_count, is_featured) VALUES
(2, 'Nairobi Auto Experts', 'Westlands, Nairobi', 'Professional automotive services with over 10 years of experience', '+254712345678', 4.5, 128, 1);

-- Insert sample services
INSERT INTO services (garage_id, name, description, price, duration, category) VALUES
(1, 'Oil Change', 'Full synthetic oil change with filter replacement', 2500, '1 hour', 'Maintenance'),
(1, 'Brake Pad Replacement', 'Replace front and rear brake pads', 8000, '2 hours', 'Brakes'),
(1, 'Engine Diagnostics', 'Complete engine diagnostic check', 1500, '30 minutes', 'Engine'),
(1, 'Tire Rotation', 'Rotate all four tires', 1200, '45 minutes', 'Tires');

-- Garage visibility settings
ALTER TABLE garages ADD COLUMN visibility_settings JSON DEFAULT '{
    "show_in_search": true,
    "accept_new_bookings": true,
    "show_pricing": true,
    "featured_services": []
}';

-- Real-time notifications table
CREATE TABLE realtime_notifications (
    id INT PRIMARY KEY AUTO_INCREMENT,
    garage_id INT NOT NULL,
    type VARCHAR(50),
    message TEXT,
    data JSON,
    is_read BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (garage_id) REFERENCES garages(id)
);

-- Booking synchronization trigger
DELIMITER //
CREATE TRIGGER sync_booking_to_customer
AFTER INSERT ON bookings
FOR EACH ROW
BEGIN
    -- Update garage stats
    UPDATE garages 
    SET total_bookings = total_bookings + 1,
        updated_at = NOW()
    WHERE id = NEW.garage_id;
    
    -- Create notification for garage
    INSERT INTO realtime_notifications (garage_id, type, message, data)
    VALUES (
        NEW.garage_id,
        'new_booking',
        CONCAT('New booking from ', (SELECT name FROM users WHERE id = NEW.customer_id)),
        JSON_OBJECT('booking_id', NEW.id, 'customer_name', (SELECT name FROM users WHERE id = NEW.customer_id))
    );
END //
DELIMITER ;

-- 1. EXPAND USERS TABLE FOR BOTH CUSTOMER AND GARAGE OWNER PROFILES
ALTER TABLE users 
ADD COLUMN profile_image_url VARCHAR(500),
ADD COLUMN address VARCHAR(200),
ADD COLUMN city VARCHAR(100),
ADD COLUMN country VARCHAR(100) DEFAULT 'Kenya',
ADD COLUMN account_status ENUM('active', 'inactive', 'suspended') DEFAULT 'active',
ADD COLUMN last_login TIMESTAMP NULL,
ADD COLUMN notification_preferences JSON DEFAULT '{
    "email_notifications": true,
    "sms_notifications": true,
    "push_notifications": true,
    "new_booking_alerts": true,
    "booking_updates": true,
    "promotional_offers": false
}',
ADD COLUMN settings JSON DEFAULT '{
    "theme": "light",
    "timezone": "Africa/Nairobi",
    "currency": "KES"
}';

-- 2. ENHANCE GARAGES TABLE WITH ADDITIONAL FIELDS
ALTER TABLE garages 
ADD COLUMN contact_person VARCHAR(100),
ADD COLUMN opening_time TIME DEFAULT '08:00:00',
ADD COLUMN closing_time TIME DEFAULT '18:00:00',
ADD COLUMN working_days VARCHAR(50) DEFAULT 'Mon-Fri',
ADD COLUMN services_offered JSON DEFAULT '[]',
ADD COLUMN specialties JSON DEFAULT '[]',
ADD COLUMN amenities JSON DEFAULT '[]',
ADD COLUMN images JSON DEFAULT '[]',
ADD COLUMN social_links JSON DEFAULT '{}',
ADD COLUMN verification_status ENUM('pending', 'verified', 'rejected') DEFAULT 'pending',
ADD COLUMN verification_documents JSON DEFAULT '[]',
ADD COLUMN total_bookings INT DEFAULT 0,
ADD COLUMN total_revenue DECIMAL(12,2) DEFAULT 0.00,
ADD COLUMN setup_complete BOOLEAN DEFAULT FALSE,
ADD COLUMN setup_step INT DEFAULT 1,
MODIFY COLUMN visibility_settings JSON DEFAULT '{
    "show_in_search": false,
    "accept_new_bookings": false,
    "show_pricing": true,
    "featured_services": [],
    "operational_status": "setup_required"
}';

-- 3. ENHANCE SERVICES TABLE FOR SERVICE MANAGEMENT
ALTER TABLE services
ADD COLUMN service_code VARCHAR(50),
ADD COLUMN popular_rank INT DEFAULT 0,
ADD COLUMN service_image VARCHAR(500),
ADD COLYPE is_featured BOOLEAN DEFAULT FALSE,
ADD COLUMN service_tags JSON DEFAULT '[]',
ADD COLUMN metadata JSON DEFAULT '{}',
ADD INDEX idx_service_code (service_code),
ADD INDEX idx_popular (popular_rank DESC);

-- 4. ENHANCE BOOKINGS TABLE WITH CUSTOMER DASHBOARD REQUIREMENTS
ALTER TABLE bookings
ADD COLUMN booking_code VARCHAR(50) UNIQUE,
ADD COLUMN estimated_duration VARCHAR(50),
ADD COLUMN actual_duration VARCHAR(50),
ADD COLUMN mechanic_notes TEXT,
ADD COLUMN customer_notes TEXT,
ADD COLUMN payment_status ENUM('pending', 'partial', 'paid', 'refunded') DEFAULT 'pending',
ADD COLUMN payment_method VARCHAR(50),
ADD COLUMN payment_reference VARCHAR(100),
ADD COLUMN completion_date TIMESTAMP NULL,
ADD COLUMN cancellation_reason TEXT,
ADD COLUMN invoice_url VARCHAR(500),
ADD COLUMN review_id INT NULL,
ADD COLUMN customer_vehicle_id INT NULL,
ADD INDEX idx_booking_code (booking_code),
ADD INDEX idx_payment_status (payment_status),
ADD INDEX idx_booking_date (booking_date DESC);

-- 5. CREATE CUSTOMER VEHICLES TABLE
CREATE TABLE IF NOT EXISTS customer_vehicles (
    id INT PRIMARY KEY AUTO_INCREMENT,
    customer_id INT NOT NULL,
    vehicle_make VARCHAR(50) NOT NULL,
    vehicle_model VARCHAR(50) NOT NULL,
    vehicle_year INT,
    license_plate VARCHAR(20) NOT NULL,
    color VARCHAR(30),
    vin_number VARCHAR(50),
    last_service_date DATE,
    next_service_date DATE,
    service_mileage INT,
    notes TEXT,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (customer_id) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE KEY unique_license_plate (license_plate),
    INDEX idx_customer_vehicles (customer_id, is_active)
);

-- 6. CREATE REVIEWS AND RATINGS TABLE
CREATE TABLE IF NOT EXISTS reviews (
    id INT PRIMARY KEY AUTO_INCREMENT,
    booking_id INT NOT NULL,
    customer_id INT NOT NULL,
    garage_id INT NOT NULL,
    service_id INT,
    rating DECIMAL(2,1) CHECK (rating >= 1 AND rating <= 5),
    title VARCHAR(200),
    review_text TEXT,
    service_quality_rating INT CHECK (service_quality_rating >= 1 AND service_quality_rating <= 5),
    pricing_rating INT CHECK (pricing_rating >= 1 AND pricing_rating <= 5),
    timeliness_rating INT CHECK (timeliness_rating >= 1 AND timeliness_rating <= 5),
    customer_service_rating INT CHECK (customer_service_rating >= 1 AND customer_service_rating <= 5),
    is_verified BOOLEAN DEFAULT FALSE,
    is_featured BOOLEAN DEFAULT FALSE,
    helpful_count INT DEFAULT 0,
    reply_text TEXT,
    replied_by INT,
    replied_at TIMESTAMP NULL,
    status ENUM('pending', 'approved', 'rejected') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE CASCADE,
    FOREIGN KEY (customer_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (garage_id) REFERENCES garages(id) ON DELETE CASCADE,
    FOREIGN KEY (service_id) REFERENCES services(id) ON DELETE SET NULL,
    FOREIGN KEY (replied_by) REFERENCES users(id) ON DELETE SET NULL,
    UNIQUE KEY unique_booking_review (booking_id),
    INDEX idx_garage_ratings (garage_id, status, created_at DESC)
);

-- 7. CREATE SERVICE HISTORY TABLE
CREATE TABLE IF NOT EXISTS service_history (
    id INT PRIMARY KEY AUTO_INCREMENT,
    booking_id INT NOT NULL,
    customer_id INT NOT NULL,
    garage_id INT NOT NULL,
    service_id INT NOT NULL,
    vehicle_id INT,
    service_date DATE NOT NULL,
    service_details JSON,
    parts_used JSON,
    technician_notes TEXT,
    next_service_recommendation TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE CASCADE,
    FOREIGN KEY (customer_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (garage_id) REFERENCES garages(id) ON DELETE CASCADE,
    FOREIGN KEY (service_id) REFERENCES services(id) ON DELETE CASCADE,
    FOREIGN KEY (vehicle_id) REFERENCES customer_vehicles(id) ON DELETE SET NULL,
    INDEX idx_customer_history (customer_id, service_date DESC),
    INDEX idx_garage_history (garage_id, service_date DESC)
);

-- 8. CREATE FAVORITES TABLE FOR CUSTOMERS
CREATE TABLE IF NOT EXISTS favorites (
    id INT PRIMARY KEY AUTO_INCREMENT,
    customer_id INT NOT NULL,
    garage_id INT,
    service_id INT,
    type ENUM('garage', 'service') NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (customer_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (garage_id) REFERENCES garages(id) ON DELETE CASCADE,
    FOREIGN KEY (service_id) REFERENCES services(id) ON DELETE CASCADE,
    UNIQUE KEY unique_favorite (customer_id, garage_id, service_id, type),
    INDEX idx_customer_favorites (customer_id, type)
);

-- 9. CREATE GARAGE ANALYTICS TABLE
CREATE TABLE IF NOT EXISTS garage_analytics (
    id INT PRIMARY KEY AUTO_INCREMENT,
    garage_id INT NOT NULL,
    analytics_date DATE NOT NULL,
    total_views INT DEFAULT 0,
    total_clicks INT DEFAULT 0,
    total_bookings INT DEFAULT 0,
    total_revenue DECIMAL(10,2) DEFAULT 0.00,
    popular_services JSON,
    customer_demographics JSON,
    revenue_breakdown JSON,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (garage_id) REFERENCES garages(id) ON DELETE CASCADE,
    UNIQUE KEY unique_daily_analytics (garage_id, analytics_date),
    INDEX idx_analytics_date (analytics_date DESC)
);

-- 10. ENHANCE REAL-TIME NOTIFICATIONS TABLE
ALTER TABLE realtime_notifications
ADD COLUMN recipient_id INT,
ADD COLUMN recipient_type ENUM('customer', 'garage_owner') NOT NULL,
ADD COLUMN notification_type VARCHAR(50) NOT NULL,
MODIFY COLUMN message TEXT NOT NULL,
MODIFY COLUMN data JSON NOT NULL,
ADD COLUMN priority ENUM('low', 'medium', 'high') DEFAULT 'medium',
ADD COLUMN action_url VARCHAR(500),
ADD INDEX idx_recipient (recipient_id, recipient_type, is_read),
ADD INDEX idx_notification_type (notification_type);

-- 11. CREATE MESSAGES TABLE FOR CUSTOMER-GARAGE COMMUNICATION
CREATE TABLE IF NOT EXISTS messages (
    id INT PRIMARY KEY AUTO_INCREMENT,
    sender_id INT NOT NULL,
    receiver_id INT NOT NULL,
    booking_id INT,
    message_type ENUM('text', 'image', 'document', 'system') DEFAULT 'text',
    message_text TEXT,
    attachments JSON,
    is_read BOOLEAN DEFAULT FALSE,
    read_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (sender_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (receiver_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE SET NULL,
    INDEX idx_conversation (sender_id, receiver_id, created_at DESC),
    INDEX idx_booking_messages (booking_id, created_at DESC)
);

-- 12. CREATE INVOICES TABLE
CREATE TABLE IF NOT EXISTS invoices (
    id INT PRIMARY KEY AUTO_INCREMENT,
    invoice_number VARCHAR(50) UNIQUE NOT NULL,
    booking_id INT NOT NULL,
    garage_id INT NOT NULL,
    customer_id INT NOT NULL,
    invoice_date DATE NOT NULL,
    due_date DATE,
    subtotal DECIMAL(10,2) NOT NULL,
    tax_amount DECIMAL(10,2) DEFAULT 0.00,
    discount_amount DECIMAL(10,2) DEFAULT 0.00,
    total_amount DECIMAL(10,2) NOT NULL,
    payment_status ENUM('pending', 'partial', 'paid', 'overdue') DEFAULT 'pending',
    payment_method VARCHAR(50),
    paid_amount DECIMAL(10,2) DEFAULT 0.00,
    paid_date TIMESTAMP NULL,
    notes TEXT,
    invoice_items JSON NOT NULL,
    pdf_url VARCHAR(500),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE CASCADE,
    FOREIGN KEY (garage_id) REFERENCES garages(id) ON DELETE CASCADE,
    FOREIGN KEY (customer_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_invoice_number (invoice_number),
    INDEX idx_garage_invoices (garage_id, invoice_date DESC),
    INDEX idx_customer_invoices (customer_id, invoice_date DESC)
);

-- 13. CREATE GARAGE AVAILABILITY TABLE
CREATE TABLE IF NOT EXISTS garage_availability (
    id INT PRIMARY KEY AUTO_INCREMENT,
    garage_id INT NOT NULL,
    day_of_week INT NOT NULL CHECK (day_of_week BETWEEN 1 AND 7),
    opening_time TIME NOT NULL,
    closing_time TIME NOT NULL,
    is_available BOOLEAN DEFAULT TRUE,
    slot_duration INT DEFAULT 60, -- in minutes
    max_bookings_per_slot INT DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (garage_id) REFERENCES garages(id) ON DELETE CASCADE,
    UNIQUE KEY unique_garage_day (garage_id, day_of_week),
    INDEX idx_garage_availability (garage_id, is_available)
);

-- 14. CREATE BOOKING SLOTS TABLE
CREATE TABLE IF NOT EXISTS booking_slots (
    id INT PRIMARY KEY AUTO_INCREMENT,
    garage_id INT NOT NULL,
    slot_date DATE NOT NULL,
    slot_time TIME NOT NULL,
    is_available BOOLEAN DEFAULT TRUE,
    current_bookings INT DEFAULT 0,
    max_bookings INT DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (garage_id) REFERENCES garages(id) ON DELETE CASCADE,
    UNIQUE KEY unique_garage_slot (garage_id, slot_date, slot_time),
    INDEX idx_available_slots (garage_id, slot_date, is_available)
);

-- 15. UPDATE BOOKINGS TO REFERENCE VEHICLES
ALTER TABLE bookings
ADD CONSTRAINT fk_booking_vehicle
FOREIGN KEY (customer_vehicle_id) REFERENCES customer_vehicles(id) ON DELETE SET NULL;

-- 16. CREATE TRIGGERS FOR AUTOMATIC UPDATES

-- Trigger to update garage stats when booking is completed
DELIMITER //
CREATE TRIGGER update_garage_stats_on_completion
AFTER UPDATE ON bookings
FOR EACH ROW
BEGIN
    IF NEW.status = 'completed' AND OLD.status != 'completed' THEN
        -- Update garage total bookings and revenue
        UPDATE garages 
        SET total_bookings = total_bookings + 1,
            total_revenue = total_revenue + NEW.total_price,
            updated_at = NOW()
        WHERE id = NEW.garage_id;
        
        -- Add to service history
        INSERT INTO service_history (booking_id, customer_id, garage_id, service_id, vehicle_id, service_date, service_details)
        VALUES (NEW.id, NEW.customer_id, NEW.garage_id, NEW.service_id, NEW.customer_vehicle_id, NEW.booking_date, JSON_OBJECT());
    END IF;
END //
DELIMITER ;

-- Trigger to generate booking code
DELIMITER //
CREATE TRIGGER generate_booking_code
BEFORE INSERT ON bookings
FOR EACH ROW
BEGIN
    IF NEW.booking_code IS NULL THEN
        SET NEW.booking_code = CONCAT('BK', DATE_FORMAT(NOW(), '%Y%m%d'), LPAD(FLOOR(RAND() * 10000), 4, '0'));
    END IF;
END //
DELIMITER ;

-- 17. CREATE VIEWS FOR DASHBOARD DATA

-- Garage dashboard view
CREATE VIEW garage_dashboard_stats AS
SELECT 
    g.id as garage_id,
    g.name as garage_name,
    g.total_bookings,
    g.total_revenue,
    COUNT(DISTINCT b.customer_id) as total_customers,
    COUNT(CASE WHEN b.status = 'pending' THEN 1 END) as pending_bookings,
    COUNT(CASE WHEN b.status = 'confirmed' THEN 1 END) as confirmed_bookings,
    COUNT(CASE WHEN b.status = 'in_progress' THEN 1 END) as in_progress_bookings,
    AVG(r.rating) as average_rating,
    COUNT(r.id) as total_reviews
FROM garages g
LEFT JOIN bookings b ON g.id = b.garage_id
LEFT JOIN reviews r ON g.id = r.garage_id AND r.status = 'approved'
WHERE g.is_active = TRUE
GROUP BY g.id, g.name, g.total_bookings, g.total_revenue;

-- Customer dashboard view
CREATE VIEW customer_dashboard_stats AS
SELECT 
    u.id as customer_id,
    u.name as customer_name,
    COUNT(DISTINCT cv.id) as total_vehicles,
    COUNT(DISTINCT CASE WHEN b.status IN ('pending', 'confirmed') THEN b.id END) as active_bookings,
    COUNT(DISTINCT CASE WHEN b.status = 'completed' THEN b.id END) as completed_bookings,
    SUM(CASE WHEN b.status = 'completed' THEN b.total_price ELSE 0 END) as total_spent,
    COUNT(DISTINCT f.garage_id) as favorite_garages,
    MAX(b.booking_date) as last_booking_date
FROM users u
LEFT JOIN customer_vehicles cv ON u.id = cv.customer_id AND cv.is_active = TRUE
LEFT JOIN bookings b ON u.id = b.customer_id
LEFT JOIN favorites f ON u.id = f.customer_id AND f.type = 'garage'
WHERE u.role = 'customer'
GROUP BY u.id, u.name;

-- 18. INSERT SAMPLE DATA FOR TESTING
INSERT INTO garage_availability (garage_id, day_of_week, opening_time, closing_time, is_available) VALUES
(1, 1, '08:00:00', '18:00:00', 1), -- Monday
(1, 2, '08:00:00', '18:00:00', 1), -- Tuesday
(1, 3, '08:00:00', '18:00:00', 1), -- Wednesday
(1, 4, '08:00:00', '18:00:00', 1), -- Thursday
(1, 5, '08:00:00', '18:00:00', 1), -- Friday
(1, 6, '09:00:00', '14:00:00', 1); -- Saturday

-- Update sample garage with enhanced data
UPDATE garages 
SET 
    setup_complete = TRUE,
    setup_step = 4,
    visibility_settings = JSON_SET(
        visibility_settings,
        '$.show_in_search', TRUE,
        '$.accept_new_bookings', TRUE,
        '$.operational_status', 'active'
    ),
    services_offered = '["Oil Change", "Brake Service", "AC Service", "Full Service"]',
    specialties = '["German Cars", "Japanese Cars", "Electrical Systems"]'
WHERE id = 1;

-- Insert sample customer vehicle
INSERT INTO customer_vehicles (customer_id, vehicle_make, vehicle_model, vehicle_year, license_plate, color) VALUES
(1, 'Toyota', 'RAV4', 2020, 'KDA 123A', 'White');

-- Insert sample booking
INSERT INTO bookings (customer_id, garage_id, service_id, customer_vehicle_id, vehicle_type, vehicle_model, booking_date, booking_time, status, total_price) VALUES
(1, 1, 1, 1, 'SUV', 'Toyota RAV4', CURDATE(), '10:00:00', 'pending', 2500.00);

-- 19. CREATE INDEXES FOR PERFORMANCE
CREATE INDEX idx_services_garage_available ON services(garage_id, is_available);
CREATE INDEX idx_bookings_customer_status ON bookings(customer_id, status, booking_date DESC);
CREATE INDEX idx_bookings_garage_status ON bookings(garage_id, status, booking_date DESC);
CREATE INDEX idx_notifications_unread ON realtime_notifications(recipient_id, recipient_type, is_read, created_at DESC);
CREATE INDEX idx_messages_unread ON messages(receiver_id, is_read, created_at DESC);
CREATE INDEX idx_invoices_status ON invoices(payment_status, invoice_date DESC);

-- 20. CREATE STORED PROCEDURES FOR COMMON OPERATIONS

-- Procedure to get garage dashboard data
DELIMITER //
CREATE PROCEDURE GetGarageDashboardData(IN p_garage_id INT)
BEGIN
    SELECT 
        g.*,
        COUNT(DISTINCT b.id) as today_bookings,
        COUNT(DISTINCT CASE WHEN b.status = 'pending' THEN b.id END) as pending_count,
        COALESCE(SUM(CASE WHEN b.status = 'completed' AND DATE(b.updated_at) = CURDATE() THEN b.total_price END), 0) as today_revenue,
        JSON_ARRAYAGG(
            JSON_OBJECT(
                'service_id', s.id,
                'service_name', s.name,
                'booking_count', COUNT(b.id)
            )
        ) as popular_services
    FROM garages g
    LEFT JOIN services s ON g.id = s.garage_id
    LEFT JOIN bookings b ON s.id = b.service_id AND DATE(b.booking_date) = CURDATE()
    WHERE g.id = p_garage_id
    GROUP BY g.id;
END //
DELIMITER ;

-- Procedure to get customer dashboard data
DELIMITER //
CREATE PROCEDURE GetCustomerDashboardData(IN p_customer_id INT)
BEGIN
    SELECT 
        u.*,
        COUNT(DISTINCT cv.id) as vehicle_count,
        COUNT(DISTINCT CASE WHEN b.status IN ('pending', 'confirmed') THEN b.id END) as upcoming_bookings,
        COUNT(DISTINCT CASE WHEN b.status = 'completed' THEN b.id END) as completed_bookings,
        COALESCE(SUM(CASE WHEN b.status = 'completed' THEN b.total_price END), 0) as total_spent,
        JSON_ARRAYAGG(
            DISTINCT JSON_OBJECT(
                'garage_id', g.id,
                'garage_name', g.name,
                'location', g.location,
                'rating', g.rating
            )
        ) as recent_garages
    FROM users u
    LEFT JOIN customer_vehicles cv ON u.id = cv.customer_id AND cv.is_active = TRUE
    LEFT JOIN bookings b ON u.id = b.customer_id
    LEFT JOIN garages g ON b.garage_id = g.id
    WHERE u.id = p_customer_id
    GROUP BY u.id;
END //
DELIMITER ;
