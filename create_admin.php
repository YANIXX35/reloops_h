<?php
/**
 * Script de test pour créer un admin par défaut
 */

require_once __DIR__ . '/config/database.php';

try {
    $database = Database::getInstance();
    $pdo = $database->getConnection();
    
    // Vérifier si l'admin existe déjà
    $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->execute(['admin@reloops.com']);
    $admin_exists = $stmt->fetch();
    
    if (!$admin_exists) {
        // Créer l'admin par défaut
        $password = password_hash('admin123', PASSWORD_DEFAULT);
        
        $stmt = $pdo->prepare("
            INSERT INTO users (
                first_name, last_name, email, password, role, status, email_verified, created_at
            ) VALUES (?, ?, ?, ?, ?, ?, ?, NOW())
        ");
        
        $success = $stmt->execute([
            'Admin',
            'RELOOPS',
            'admin@reloops.com',
            $password,
            'admin',
            'active',
            1
        ]);
        
        if ($success) {
            echo "<div style='background: #d4edda; color: #155724; padding: 20px; margin: 20px; border-radius: 10px;'>";
            echo "<h3>✅ Admin créé avec succès !</h3>";
            echo "<p><strong>Email:</strong> admin@reloops.com</p>";
            echo "<p><strong>Mot de passe:</strong> admin123</p>";
            echo "<p><a href='login.php' style='background: #28a745; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>Tester la connexion</a></p>";
            echo "</div>";
        } else {
            echo "<div style='background: #f8d7da; color: #721c24; padding: 20px; margin: 20px; border-radius: 10px;'>";
            echo "<h3>❌ Erreur lors de la création de l'admin</h3>";
            echo "</div>";
        }
    } else {
        echo "<div style='background: #d1ecf1; color: #0c5460; padding: 20px; margin: 20px; border-radius: 10px;'>";
        echo "<h3>ℹ️ L'admin existe déjà</h3>";
        echo "<p>Email: admin@reloops.com</p>";
        echo "<p>Mot de passe: admin123</p>";
        echo "<p><a href='login.php' style='background: #007bff; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>Se connecter</a></p>";
        echo "</div>";
    }
    
} catch (Exception $e) {
    echo "<div style='background: #f8d7da; color: #721c24; padding: 20px; margin: 20px; border-radius: 10px;'>";
    echo "<h3>❌ Erreur</h3>";
    echo "<p>" . $e->getMessage() . "</p>";
    echo "</div>";
}
?>
