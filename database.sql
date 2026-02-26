-- Base de données pour la plateforme agroalimentaire anti-gaspillage RELOOPS
-- Création de la base de données
CREATE DATABASE IF NOT EXISTS reloops CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE reloops;

-- Table users (utilisateurs)
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    email VARCHAR(255) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'agriculteur', 'commercial', 'transformateur', 'consommateur') NOT NULL,
    phone VARCHAR(20),
    address TEXT,
    status ENUM('active', 'suspended') DEFAULT 'active',
    email_verified BOOLEAN DEFAULT FALSE,
    email_verification_token VARCHAR(255),
    password_reset_token VARCHAR(255),
    password_reset_expires DATETIME,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_email (email),
    INDEX idx_role (role),
    INDEX idx_status (status)
);

-- Table products (produits)
CREATE TABLE products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    name VARCHAR(255) NOT NULL,
    category VARCHAR(100) NOT NULL,
    description TEXT,
    expiration_date DATE NOT NULL,
    price DECIMAL(10,2) NOT NULL,
    quantity DECIMAL(10,2) NOT NULL,
    unit VARCHAR(50) DEFAULT 'kg',
    status ENUM('available', 'reserved', 'sold', 'expired') DEFAULT 'available',
    image_url VARCHAR(255),
    location VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user_id (user_id),
    INDEX idx_category (category),
    INDEX idx_expiration (expiration_date),
    INDEX idx_status (status),
    INDEX idx_price (price)
);

-- Table alerts (alertes)
CREATE TABLE alerts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    product_id INT NOT NULL,
    type ENUM('urgent', 'standard') NOT NULL,
    reduction_percentage DECIMAL(5,2) NOT NULL,
    status ENUM('active', 'inactive', 'expired') DEFAULT 'active',
    message TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    INDEX idx_product_id (product_id),
    INDEX idx_type (type),
    INDEX idx_status (status)
);

-- Table reservations (réservations)
CREATE TABLE reservations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    product_id INT NOT NULL,
    buyer_id INT NOT NULL,
    quantity DECIMAL(10,2) NOT NULL,
    unit_price DECIMAL(10,2) NOT NULL,
    total_price DECIMAL(10,2) NOT NULL,
    status ENUM('pending', 'confirmed', 'cancelled', 'completed') DEFAULT 'pending',
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    FOREIGN KEY (buyer_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_product_id (product_id),
    INDEX idx_buyer_id (buyer_id),
    INDEX idx_status (status),
    INDEX idx_created (created_at)
);

-- Table transactions (transactions)
CREATE TABLE transactions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    reservation_id INT NOT NULL,
    amount DECIMAL(10,2) NOT NULL,
    commission_amount DECIMAL(10,2) DEFAULT 0,
    status ENUM('pending', 'completed', 'failed', 'refunded') DEFAULT 'pending',
    transaction_reference VARCHAR(255) UNIQUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (reservation_id) REFERENCES reservations(id) ON DELETE CASCADE,
    INDEX idx_reservation_id (reservation_id),
    INDEX idx_status (status),
    INDEX idx_reference (transaction_reference)
);

-- Table payments (paiements)
CREATE TABLE payments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    transaction_id INT NOT NULL,
    payment_method ENUM('credit_card', 'mobile_money', 'bank_transfer', 'cash') NOT NULL,
    payment_status ENUM('pending', 'processing', 'completed', 'failed', 'cancelled') DEFAULT 'pending',
    payment_reference VARCHAR(255),
    gateway_response TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (transaction_id) REFERENCES transactions(id) ON DELETE CASCADE,
    INDEX idx_transaction_id (transaction_id),
    INDEX idx_status (payment_status),
    INDEX idx_method (payment_method)
);

-- Table user_profiles (profils utilisateurs étendus)
CREATE TABLE user_profiles (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    company_name VARCHAR(255),
    siret VARCHAR(14),
    business_type VARCHAR(100),
    bio TEXT,
    website VARCHAR(255),
    social_media JSON,
    preferences JSON,
    impact_score DECIMAL(5,2) DEFAULT 0,
    total_saved DECIMAL(10,2) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user_id (user_id)
);

-- Table notifications (notifications)
CREATE TABLE notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    title VARCHAR(255) NOT NULL,
    message TEXT NOT NULL,
    type ENUM('info', 'alert', 'success', 'warning') DEFAULT 'info',
    is_read BOOLEAN DEFAULT FALSE,
    related_id INT,
    related_type VARCHAR(50),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user_id (user_id),
    INDEX idx_is_read (is_read),
    INDEX idx_created (created_at)
);

-- Table reviews (avis)
CREATE TABLE reviews (
    id INT AUTO_INCREMENT PRIMARY KEY,
    reviewer_id INT NOT NULL,
    reviewed_id INT NOT NULL,
    reservation_id INT,
    rating INT NOT NULL CHECK (rating >= 1 AND rating <= 5),
    comment TEXT,
    status ENUM('pending', 'approved', 'rejected') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (reviewer_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (reviewed_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (reservation_id) REFERENCES reservations(id) ON DELETE SET NULL,
    INDEX idx_reviewer_id (reviewer_id),
    INDEX idx_reviewed_id (reviewed_id),
    INDEX idx_rating (rating),
    INDEX idx_status (status)
);

-- Table messages (messages entre utilisateurs)
CREATE TABLE messages (
    id INT AUTO_INCREMENT PRIMARY KEY,
    sender_id INT NOT NULL,
    receiver_id INT NOT NULL,
    product_id INT,
    message TEXT NOT NULL,
    is_read BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (sender_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (receiver_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE SET NULL,
    INDEX idx_sender_id (sender_id),
    INDEX idx_receiver_id (receiver_id),
    INDEX idx_product_id (product_id),
    INDEX idx_created (created_at)
);

-- Table system_settings (paramètres système)
CREATE TABLE system_settings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    setting_key VARCHAR(255) UNIQUE NOT NULL,
    setting_value TEXT,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_key (setting_key)
);

-- Table audit_logs (logs d'audit)
CREATE TABLE audit_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    action VARCHAR(255) NOT NULL,
    table_name VARCHAR(100),
    record_id INT,
    old_values JSON,
    new_values JSON,
    ip_address VARCHAR(45),
    user_agent TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_user_id (user_id),
    INDEX idx_action (action),
    INDEX idx_table (table_name),
    INDEX idx_created (created_at)
);

-- Insertion des données initiales
-- Utilisateur admin par défaut
INSERT INTO users (name, email, password, role, status, email_verified) VALUES 
('Administrateur RELOOPS', 'admin@reloops.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', 'active', TRUE);

-- Paramètres système par défaut
INSERT INTO system_settings (setting_key, setting_value, description) VALUES
('commission_rate', '5', 'Commission par transaction en pourcentage'),
('min_reservation_amount', '1', 'Montant minimum de réservation'),
('max_reservation_days', '7', 'Nombre maximum de jours pour réservation'),
('email_notifications', 'true', 'Activer les notifications email'),
('maintenance_mode', 'false', 'Mode maintenance'),
('platform_name', 'RELOOPS', 'Nom de la plateforme'),
('platform_email', 'contact@reloops.com', 'Email de contact'),
('currency', 'EUR', 'Devise utilisée');

-- Création des vues pour les statistiques
CREATE VIEW user_stats AS
SELECT 
    role,
    COUNT(*) as total_users,
    COUNT(CASE WHEN status = 'active' THEN 1 END) as active_users,
    COUNT(CASE WHEN email_verified = TRUE THEN 1 END) as verified_users,
    DATE(created_at) as registration_date
FROM users 
GROUP BY role, DATE(created_at);

CREATE VIEW product_stats AS
SELECT 
    category,
    COUNT(*) as total_products,
    COUNT(CASE WHEN status = 'available' THEN 1 END) as available_products,
    COUNT(CASE WHEN status = 'sold' THEN 1 END) as sold_products,
    AVG(price) as avg_price,
    SUM(quantity) as total_quantity
FROM products 
GROUP BY category;

CREATE VIEW transaction_stats AS
SELECT 
    DATE(t.created_at) as transaction_date,
    COUNT(*) as total_transactions,
    SUM(t.amount) as total_amount,
    SUM(t.commission_amount) as total_commission,
    AVG(t.amount) as avg_amount
FROM transactions t
WHERE t.status = 'completed'
GROUP BY DATE(t.created_at);

-- Création des triggers pour les logs d'audit
DELIMITER //
CREATE TRIGGER users_audit_insert AFTER INSERT ON users
FOR EACH ROW
BEGIN
    INSERT INTO audit_logs (user_id, action, table_name, record_id, new_values)
    VALUES (NEW.id, 'INSERT', 'users', NEW.id, JSON_OBJECT(
        'name', NEW.name,
        'email', NEW.email,
        'role', NEW.role,
        'status', NEW.status
    ));
END//

CREATE TRIGGER users_audit_update AFTER UPDATE ON users
FOR EACH ROW
BEGIN
    INSERT INTO audit_logs (user_id, action, table_name, record_id, old_values, new_values)
    VALUES (NEW.id, 'UPDATE', 'users', NEW.id, 
        JSON_OBJECT('name', OLD.name, 'email', OLD.email, 'role', OLD.role, 'status', OLD.status),
        JSON_OBJECT('name', NEW.name, 'email', NEW.email, 'role', NEW.role, 'status', NEW.status)
    );
END//

CREATE TRIGGER products_audit_insert AFTER INSERT ON products
FOR EACH ROW
BEGIN
    INSERT INTO audit_logs (user_id, action, table_name, record_id, new_values)
    VALUES (NEW.user_id, 'INSERT', 'products', NEW.id, JSON_OBJECT(
        'name', NEW.name,
        'category', NEW.category,
        'price', NEW.price,
        'quantity', NEW.quantity,
        'status', NEW.status
    ));
END//
DELIMITER ;

-- Index supplémentaires pour optimisation
CREATE INDEX idx_products_expiration_status ON products(expiration_date, status);
CREATE INDEX idx_reservations_buyer_status ON reservations(buyer_id, status);
CREATE INDEX idx_notifications_unread ON notifications(user_id, is_read);
CREATE INDEX idx_messages_conversation ON messages(sender_id, receiver_id, created_at);

-- Contraintes supplémentaires
ALTER TABLE products ADD CONSTRAINT chk_quantity CHECK (quantity > 0);
ALTER TABLE products ADD CONSTRAINT chk_price CHECK (price > 0);
ALTER TABLE alerts ADD CONSTRAINT chk_reduction CHECK (reduction_percentage BETWEEN 0 AND 100);
ALTER TABLE reservations ADD CONSTRAINT chk_quantity CHECK (quantity > 0);
ALTER TABLE transactions ADD CONSTRAINT chk_amount CHECK (amount > 0);

-- Commentaires sur les tables
ALTER TABLE users COMMENT = 'Utilisateurs de la plateforme RELOOPS';
ALTER TABLE products COMMENT = 'Produits disponibles sur la plateforme';
ALTER TABLE alerts COMMENT = 'Alertes pour produits proches de péremption';
ALTER TABLE reservations COMMENT = 'Réservations de produits par les acheteurs';
ALTER TABLE transactions COMMENT = 'Transactions financières';
ALTER TABLE payments COMMENT = 'Paiements associés aux transactions';
ALTER TABLE user_profiles COMMENT = 'Profils détaillés des utilisateurs';
ALTER TABLE notifications COMMENT = 'Notifications système';
ALTER TABLE reviews COMMENT = 'Avis et évaluations entre utilisateurs';
ALTER TABLE messages COMMENT = 'Messages privés entre utilisateurs';
ALTER TABLE system_settings COMMENT = 'Paramètres de configuration système';
ALTER TABLE audit_logs COMMENT = 'Journal d\'audit des actions';

-- Fin du script SQL
