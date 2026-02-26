<?php
/**
 * Script de vérification/création admin - RELOOPS
 * Vérifie si l'admin kyliyanisse@gmail.com existe et le crée si nécessaire
 */

require_once __DIR__ . '/config/database.php';

echo "<div style='font-family: Arial, sans-serif; max-width: 800px; margin: 20px auto; padding: 20px; background: #f5f0e8; border-radius: 10px;'>";
echo "<h2 style='color: #4a7c2f; text-align: center; margin-bottom: 30px;'>🔐 Vérification Admin RELOOPS</h2>";

try {
    $database = Database::getInstance();
    $pdo = $database->getConnection();
    
    echo "<div style='background: #e2e3e5; color: #383d41; padding: 15px; border-radius: 8px; margin-bottom: 20px;'>";
    echo "<h3>📊 Connexion à la base de données</h3>";
    echo "<p>✅ Base de données connectée avec succès</p>";
    echo "</div>";
    
    // Vérifier si l'admin existe
    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? AND role = ?");
    $stmt->execute(['kyliyanisse@gmail.com', 'admin']);
    $admin = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($admin) {
        echo "<div style='background: #d4edda; color: #155724; padding: 15px; border-radius: 8px; margin-bottom: 20px;'>";
        echo "<h3>✅ Admin trouvé dans la base de données</h3>";
        echo "<p><strong>Email:</strong> " . htmlspecialchars($admin['email']) . "</p>";
        echo "<p><strong>ID:</strong> " . $admin['id'] . "</p>";
        echo "<p><strong>Rôle:</strong> " . htmlspecialchars($admin['role']) . "</p>";
        echo "<p><strong>Nom:</strong> " . htmlspecialchars($admin['first_name'] . ' ' . $admin['last_name']) . "</p>";
        echo "<p><strong>Status:</strong> " . htmlspecialchars($admin['status']) . "</p>";
        echo "<p><strong>Email vérifié:</strong> " . ($admin['email_verified'] ? 'Oui' : 'Non') . "</p>";
        echo "</div>";
        
        // Vérifier le mot de passe
        if (password_verify('12345678', $admin['password'])) {
            echo "<div style='background: #d4edda; color: #155724; padding: 15px; border-radius: 8px; margin-bottom: 20px;'>";
            echo "<h3>✅ Mot de passe correct</h3>";
            echo "<p>Le mot de passe <strong>12345678</strong> correspond au hash en base de données.</p>";
            echo "</div>";
        } else {
            echo "<div style='background: #fff3cd; color: #856404; padding: 15px; border-radius: 8px; margin-bottom: 20px;'>";
            echo "<h3>⚠️ Mot de passe incorrect</h3>";
            echo "<p>Le mot de passe <strong>12345678</strong> ne correspond pas.</p>";
            echo "<p>Mise à jour du mot de passe...</p>";
            
            // Mettre à jour le mot de passe
            $new_hash = password_hash('12345678', PASSWORD_DEFAULT);
            $update_stmt = $pdo->prepare("UPDATE users SET password = ? WHERE email = ?");
            $update_result = $update_stmt->execute([$new_hash, 'kyliyanisse@gmail.com']);
            
            if ($update_result) {
                echo "<p>✅ Mot de passe mis à jour avec succès</p>";
            } else {
                echo "<p>❌ Erreur lors de la mise à jour du mot de passe</p>";
            }
            echo "</div>";
        }
        
        // Vérifier le statut
        if ($admin['status'] !== 'active') {
            echo "<div style='background: #fff3cd; color: #856404; padding: 15px; border-radius: 8px; margin-bottom: 20px;'>";
            echo "<h3>⚠️ Statut inactif</h3>";
            echo "<p>Activation du compte admin...</p>";
            
            $activate_stmt = $pdo->prepare("UPDATE users SET status = 'active', email_verified = 1 WHERE email = ?");
            $activate_result = $activate_stmt->execute(['kyliyanisse@gmail.com']);
            
            if ($activate_result) {
                echo "<p>✅ Compte activé avec succès</p>";
            } else {
                echo "<p>❌ Erreur lors de l'activation du compte</p>";
            }
            echo "</div>";
        }
        
    } else {
        echo "<div style='background: #fff3cd; color: #856404; padding: 15px; border-radius: 8px; margin-bottom: 20px;'>";
        echo "<h3>⚠️ Admin non trouvé</h3>";
        echo "<p>L'admin kyliyanisse@gmail.com n'existe pas dans la base de données.</p>";
        echo "<p>Création de l'admin...</p>";
        
        // Créer l'admin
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
        } else {
            echo "<p>❌ Erreur lors de la création de l'admin</p>";
        }
        echo "</div>";
    }
    
    // Test de connexion
    echo "<div style='background: #e2e3e5; color: #383d41; padding: 15px; border-radius: 8px; margin-bottom: 20px;'>";
    echo "<h3>🧪 Test de connexion</h3>";
    
    $test_stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? AND role = ? AND status = 'active'");
    $test_stmt->execute(['kyliyanisse@gmail.com', 'admin']);
    $test_admin = $test_stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($test_admin && password_verify('12345678', $test_admin['password'])) {
        echo "<p>✅ Test de connexion réussi</p>";
        echo "<p>L'admin peut se connecter avec:</p>";
        echo "<ul>";
        echo "<li><strong>Email:</strong> kyliyanisse@gmail.com</li>";
        echo "<li><strong>Mot de passe:</strong> 12345678</li>";
        echo "<li><strong>Dashboard:</strong> admin/dashboard.php</li>";
        echo "</ul>";
    } else {
        echo "<p>❌ Test de connexion échoué</p>";
    }
    echo "</div>";
    
} catch (Exception $e) {
    echo "<div style='background: #f8d7da; color: #721c24; padding: 15px; border-radius: 8px; margin-bottom: 20px;'>";
    echo "<h3>❌ Erreur</h3>";
    echo "<p><strong>Message:</strong> " . $e->getMessage() . "</p>";
    echo "</div>";
}

echo "<div style='text-align: center; margin-top: 30px;'>";
echo "<a href='login.php' style='background: #a8d455; color: white; padding: 12px 30px; text-decoration: none; border-radius: 25px; font-weight: 600;'>🔐 Aller à la connexion</a>";
echo "</div>";

echo "</div>";
?>
