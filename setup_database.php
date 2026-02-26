<?php
/**
 * Diagnostic et création de la base de données RELOOPS
 */

echo "<div style='font-family: Arial, sans-serif; max-width: 800px; margin: 20px auto; padding: 20px;'>";

try {
    // 1. Connexion sans spécifier de base de données
    $pdo = new PDO(
        "mysql:host=localhost;charset=utf8mb4",
        "root",
        "",
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
        ]
    );
    
    echo "<div style='background: #d4edda; color: #155724; padding: 20px; margin: 20px 0; border-radius: 10px; border: 1px solid #c3e6cb;'>";
    echo "<h3>✅ Connexion MySQL réussie !</h3>";
    echo "<p><strong>Hôte :</strong> localhost</p>";
    echo "<p><strong>Utilisateur :</strong> root</p>";
    echo "</div>";
    
    // 2. Vérifier si la base de données existe
    $stmt = $pdo->query("SHOW DATABASES LIKE 'reloops_db'");
    $db_exists = $stmt->rowCount() > 0;
    
    if ($db_exists) {
        echo "<div style='background: #d1ecf1; color: #0c5460; padding: 20px; margin: 20px 0; border-radius: 10px; border: 1px solid #bee5eb;'>";
        echo "<h3>✅ Base de données 'reloops_db' existe déjà</h3>";
        echo "</div>";
    } else {
        echo "<div style='background: #fff3cd; color: #856404; padding: 20px; margin: 20px 0; border-radius: 10px; border: 1px solid #ffeaa7;'>";
        echo "<h3>⚠️ Base de données 'reloops_db' n'existe pas</h3>";
        echo "<p>Je vais la créer maintenant...</p>";
        echo "</div>";
        
        // Créer la base de données
        $pdo->exec("CREATE DATABASE reloops_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        
        echo "<div style='background: #d4edda; color: #155724; padding: 20px; margin: 20px 0; border-radius: 10px; border: 1px solid #c3e6cb;'>";
        echo "<h3>✅ Base de données 'reloops_db' créée avec succès !</h3>";
        echo "</div>";
    }
    
    // 3. Se connecter à la base de données reloops_db
    $pdo = new PDO(
        "mysql:host=localhost;dbname=reloops_db;charset=utf8mb4",
        "root",
        "",
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
        ]
    );
    
    echo "<div style='background: #d4edda; color: #155724; padding: 20px; margin: 20px 0; border-radius: 10px; border: 1px solid #c3e6cb;'>";
    echo "<h3>✅ Connexion à 'reloops_db' réussie !</h3>";
    echo "</div>";
    
    // 4. Vérifier si les tables existent
    $stmt = $pdo->query("SHOW TABLES");
    $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    if (empty($tables)) {
        echo "<div style='background: #fff3cd; color: #856404; padding: 20px; margin: 20px 0; border-radius: 10px; border: 1px solid #ffeaa7;'>";
        echo "<h3>⚠️ Aucune table trouvée dans 'reloops_db'</h3>";
        echo "<p>Veuillez importer le fichier database.sql pour créer les tables nécessaires.</p>";
        echo "<p><strong>Instructions :</strong></p>";
        echo "<ol>";
        echo "<li>Ouvrez phpMyAdmin (http://localhost/phpmyadmin)</li>";
        echo "<li>Sélectionnez la base de données 'reloops_db'</li>";
        echo "<li>Cliquez sur 'Importer'</li>";
        echo "<li>Choisissez le fichier 'database.sql'</li>";
        echo "<li>Cliquez sur 'Exécuter'</li>";
        echo "</ol>";
        echo "</div>";
    } else {
        echo "<div style='background: #d1ecf1; color: #0c5460; padding: 20px; margin: 20px 0; border-radius: 10px; border: 1px solid #bee5eb;'>";
        echo "<h3>✅ Tables trouvées dans 'reloops_db'</h3>";
        echo "<ul>";
        foreach ($tables as $table) {
            echo "<li><strong>$table</strong></li>";
        }
        echo "</ul>";
        echo "</div>";
        
        // Vérifier spécifiquement la table users
        if (in_array('users', $tables)) {
            $stmt = $pdo->query("SELECT COUNT(*) as count FROM users");
            $count = $stmt->fetch();
            echo "<div style='background: #d1ecf1; color: #0c5460; padding: 20px; margin: 20px 0; border-radius: 10px; border: 1px solid #bee5eb;'>";
            echo "<h3>✅ Table 'users' prête</h3>";
            echo "<p><strong>Nombre d'utilisateurs :</strong> " . $count['count'] . "</p>";
            echo "</div>";
        }
    }
    
    // 5. Tester la classe Database
    echo "<div style='background: #e2e3e5; color: #383d41; padding: 20px; margin: 20px 0; border-radius: 10px; border: 1px solid #d6d8db;'>";
    echo "<h3>🔧 Test de la classe Database</h3>";
    
    try {
        require_once __DIR__ . '/config/database.php';
        $database = Database::getInstance();
        $connection = $database->getConnection();
        
        echo "<p style='color: #28a745;'>✅ Classe Database fonctionne correctement !</p>";
        echo "<p><strong>Connexion établie :</strong> " . get_class($connection) . "</p>";
        
    } catch (Exception $e) {
        echo "<p style='color: #dc3545;'>❌ Erreur classe Database : " . $e->getMessage() . "</p>";
    }
    echo "</div>";
    
    echo "<div style='background: #d4edda; color: #155724; padding: 20px; margin: 20px 0; border-radius: 10px; border: 1px solid #c3e6cb;'>";
    echo "<h3>🎉 Diagnostic terminé !</h3>";
    echo "<p>La base de données est maintenant prête pour l'inscription.</p>";
    echo "<p><a href='register.php' style='background: #a8d455; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>Tester l'inscription</a></p>";
    echo "</div>";
    
} catch (PDOException $e) {
    echo "<div style='background: #f8d7da; color: #721c24; padding: 20px; margin: 20px 0; border-radius: 10px; border: 1px solid #f5c6cb;'>";
    echo "<h3>❌ Erreur de connexion MySQL</h3>";
    echo "<p><strong>Erreur :</strong> " . $e->getMessage() . "</p>";
    echo "<h4>Solutions possibles :</h4>";
    echo "<ul>";
    echo "<li>Vérifiez que XAMPP est démarré (Apache + MySQL)</li>";
    echo "<li>Vérifiez que le service MySQL fonctionne sur le port 3306</li>";
    echo "<li>Redémarrez XAMPP si nécessaire</li>";
    echo "<li>Vérifiez qu'aucun autre service n'utilise le port 3306</li>";
    echo "</ul>";
    echo "</div>";
}

echo "</div>";
?>
