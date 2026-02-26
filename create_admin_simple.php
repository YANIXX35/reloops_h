<?php
/**
 * Script de création admin simple - RELOOPS
 * Crée l'admin kyliyanisse@gmail.com avec mot de passe 12345678
 */

require_once __DIR__ . '/config/database.php';

echo "<h2>🔐 Création Admin RELOOPS</h2>";

try {
    $database = Database::getInstance();
    $pdo = $database->getConnection();
    
    echo "<p>✅ Base de données connectée</p>";
    
    // Supprimer l'admin existant s'il y en a un
    $delete_stmt = $pdo->prepare("DELETE FROM users WHERE email = ? AND role = ?");
    $delete_stmt->execute(['kyliyanisse@gmail.com', 'admin']);
    echo "<p>🗑️ Ancien admin supprimé (si existant)</p>";
    
    // Créer le nouvel admin
    $hashed_password = password_hash('12345678', PASSWORD_DEFAULT);
    $create_stmt = $pdo->prepare("INSERT INTO users (email, password, role, first_name, last_name, status, email_verified, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, NOW())");
    $create_result = $create_stmt->execute([
        'kyliyanisse@gmail.com', 
        $hashed_password, 
        'admin', 
        'Admin', 
        'User', 
        'active', 
        1
    ]);
    
    if ($create_result) {
        echo "<p>✅ Admin créé avec succès</p>";
        echo "<p><strong>Email:</strong> kyliyanisse@gmail.com</p>";
        echo "<p><strong>Mot de passe:</strong> 12345678</p>";
        echo "<p><strong>Rôle:</strong> admin</p>";
        echo "<p><strong>Status:</strong> active</p>";
        
        // Vérification
        $verify_stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? AND role = ?");
        $verify_stmt->execute(['kyliyanisse@gmail.com', 'admin']);
        $admin = $verify_stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($admin && password_verify('12345678', $admin['password'])) {
            echo "<p>✅ Vérification réussie - L'admin peut se connecter</p>";
            echo "<p><a href='login.php'>🔐 Aller à la page de connexion</a></p>";
        } else {
            echo "<p>❌ Erreur de vérification</p>";
        }
    } else {
        echo "<p>❌ Erreur lors de la création de l'admin</p>";
    }
    
} catch (Exception $e) {
    echo "<p>❌ Erreur: " . $e->getMessage() . "</p>";
}
?>
