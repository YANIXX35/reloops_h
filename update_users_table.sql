-- Mise à jour de la table users pour RELOOPS
-- Compatible avec les formulaires d'inscription

USE reloops;

-- Supprimer l'ancienne table users si elle existe
DROP TABLE IF EXISTS users;

-- Créer la nouvelle table users avec toutes les colonnes nécessaires
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    first_name VARCHAR(100) NOT NULL,
    last_name VARCHAR(100),
    email VARCHAR(255) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'acheteur', 'vendeur', 'transformateur') NOT NULL,
    phone VARCHAR(20),
    address TEXT,
    city VARCHAR(100),
    
    -- Colonnes pour acheteur
    buyer_type ENUM('particulier', 'restaurant', 'hotel', 'grossiste'),
    monthly_budget DECIMAL(10,2),
    max_delivery_distance INT,
    
    -- Colonnes pour vendeur
    establishment_name VARCHAR(255),
    establishment_type ENUM('ferme', 'epicerie', 'supermarche', 'restaurant', 'marche'),
    storage_capacity DECIMAL(10,2),
    delivery_zone TEXT,
    
    -- Colonnes pour transformateur
    company_name VARCHAR(255),
    transformation_type ENUM('jus', 'conserve', 'sec', 'congele', 'compost', 'biogaz'),
    transformation_capacity DECIMAL(10,2),
    supply_zone TEXT,
    
    -- Colonnes système
    status ENUM('pending', 'active', 'suspended') DEFAULT 'pending',
    email_verified BOOLEAN DEFAULT FALSE,
    verification_token VARCHAR(255),
    reset_token VARCHAR(255),
    reset_expires DATETIME,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    -- Index
    INDEX idx_email (email),
    INDEX idx_role (role),
    INDEX idx_status (status),
    INDEX idx_email_verified (email_verified)
);

-- Insérer un utilisateur admin par défaut
INSERT INTO users (
    first_name, last_name, email, password, role, status, email_verified
) VALUES (
    'Admin', 'RELOOPS', 'admin@reloops.com', 
    '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', -- password: password
    'admin', 'active', TRUE
);
