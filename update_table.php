<?php
/**
 * Script de mise à jour de la table users
 * Corrige l'erreur lors de la saisie du code OTP
 */

echo "<div style='font-family: Arial, sans-serif; max-width: 800px; margin: 20px auto; padding: 20px;'>";

try {
    // Connexion à la base de données
    $pdo = new PDO(
        "mysql:host=localhost;dbname=reloops;charset=utf8mb4",
        "root",
        "",
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
        ]
    );
    
    echo "<div style='background: #d4edda; color: #155724; padding: 20px; margin: 20px 0; border-radius: 10px; border: 1px solid #c3e6cb;'>";
    echo "<h3>✅ Connexion à la base de données réussie</h3>";
    echo "</div>";
    
    // Lire le fichier SQL de mise à jour
    $sql_file = __DIR__ . '/update_users_table.sql';
    if (file_exists($sql_file)) {
        $sql = file_get_contents($sql_file);
        
        // Exécuter le SQL
        $pdo->exec($sql);
        
        echo "<div style='background: #d4edda; color: #155724; padding: 20px; margin: 20px 0; border-radius: 10px; border: 1px solid #c3e6cb;'>";
        echo "<h3>✅ Table users mise à jour avec succès !</h3>";
        echo "<p><strong>Actions effectuées :</strong></p>";
        echo "<ul>";
        echo "<li>Ancienne table users supprimée</li>";
        echo "<li>Nouvelle table users créée avec toutes les colonnes nécessaires</li>";
        echo "<li>Utilisateur admin par défaut créé</li>";
        echo "</ul>";
        echo "</div>";
        
        // Vérifier la structure
        $stmt = $pdo->query("DESCRIBE users");
        $columns = $stmt->fetchAll();
        
        echo "<div style='background: #d1ecf1; color: #0c5460; padding: 20px; margin: 20px 0; border-radius: 10px; border: 1px solid #bee5eb;'>";
        echo "<h4>📋 Structure de la table users :</h4>";
        echo "<table style='width: 100%; border-collapse: collapse; margin-top: 10px;'>";
        echo "<tr style='background: #e9ecef;'><th>Colonne</th><th>Type</th><th>Null</th></tr>";
        foreach ($columns as $column) {
            echo "<tr style='border-bottom: 1px solid #dee2e6;'>";
            echo "<td style='padding: 8px; font-weight: bold;'>{$column['Field']}</td>";
            echo "<td style='padding: 8px;'>{$column['Type']}</td>";
            echo "<td style='padding: 8px;'>{$column['Null']}</td>";
            echo "</tr>";
        }
        echo "</table>";
        echo "</div>";
        
        // Vérifier les utilisateurs
        $stmt = $pdo->query("SELECT COUNT(*) as count FROM users");
        $count = $stmt->fetch();
        
        echo "<div style='background: #d1ecf1; color: #0c5460; padding: 20px; margin: 20px 0; border-radius: 10px; border: 1px solid #bee5eb;'>";
        echo "<h4>👥 Utilisateurs dans la base :</h4>";
        echo "<p><strong>Nombre total :</strong> {$count['count']}</p>";
        echo "</div>";
        
    } else {
        echo "<div style='background: #f8d7da; color: #721c24; padding: 20px; margin: 20px 0; border-radius: 10px; border: 1px solid #f5c6cb;'>";
        echo "<h3>❌ Fichier SQL introuvable</h3>";
        echo "<p>Le fichier update_users_table.sql n'existe pas.</p>";
        echo "</div>";
    }
    
    echo "<div style='background: #d4edda; color: #155724; padding: 20px; margin: 20px 0; border-radius: 10px; border: 1px solid #c3e6cb;'>";
    echo "<h3>🎉 Mise à jour terminée !</h3>";
    echo "<p>La table users est maintenant compatible avec l'inscription OTP.</p>";
    echo "<p><strong>Prochaines étapes :</strong></p>";
    echo "<ol>";
    echo "<li>Testez l'inscription : <a href='register.php' style='color: #28a745;'>register.php</a></li>";
    echo "<li>Remplissez le formulaire complet</li>";
    echo "<li>Entrez le code OTP reçu par email</li>";
    echo "<li>Vérifiez que l'utilisateur est bien créé</li>";
    echo "</ol>";
    echo "</div>";
    
} catch (PDOException $e) {
    echo "<div style='background: #f8d7da; color: #721c24; padding: 20px; margin: 20px 0; border-radius: 10px; border: 1px solid #f5c6cb;'>";
    echo "<h3>❌ Erreur lors de la mise à jour</h3>";
    echo "<p><strong>Erreur :</strong> " . $e->getMessage() . "</p>";
    echo "<h4>Solutions possibles :</h4>";
    echo "<ul>";
    echo "<li>Vérifiez que XAMPP est démarré</li>";
    echo "<li>Vérifiez que la base de données 'reloops' existe</li>";
    echo "<li>Redémarrez MySQL si nécessaire</li>";
    echo "</ul>";
    echo "</div>";
}

echo "</div>";
?>
