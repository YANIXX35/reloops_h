<?php
/**
 * Vérification de la connexion à la base de données
 */

try {
    // Connexion à la base de données
    $pdo = new PDO(
        "mysql:host=localhost;dbname=reloops_db;charset=utf8mb4",
        "root",
        "",
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
        ]
    );
    
    echo "<div style='background: #d4edda; color: #155724; padding: 20px; margin: 20px; border-radius: 10px; border: 1px solid #c3e6cb;'>";
    echo "<h3>✅ Connexion à la base de données réussie !</h3>";
    echo "<p><strong>Base de données :</strong> reloops_db</p>";
    echo "<p><strong>Hôte :</strong> localhost</p>";
    echo "<p><strong>Charset :</strong> utf8mb4</p>";
    echo "</div>";
    
    // Vérifier si la table users existe
    $stmt = $pdo->query("SHOW TABLES LIKE 'users'");
    if ($stmt->rowCount() > 0) {
        echo "<div style='background: #d1ecf1; color: #0c5460; padding: 20px; margin: 20px; border-radius: 10px; border: 1px solid #bee5eb;'>";
        echo "<h3>✅ Table 'users' trouvée</h3>";
        
        // Compter les utilisateurs
        $stmt = $pdo->query("SELECT COUNT(*) as total FROM users");
        $count = $stmt->fetch();
        echo "<p><strong>Nombre d'utilisateurs :</strong> " . $count['total'] . "</p>";
        
        // Afficher la structure de la table
        echo "<h4>Structure de la table users :</h4>";
        $stmt = $pdo->query("DESCRIBE users");
        echo "<table style='width: 100%; border-collapse: collapse; margin-top: 10px;'>";
        echo "<tr style='background: #e9ecef;'><th>Champ</th><th>Type</th><th>Null</th><th>Clé</th></tr>";
        while ($row = $stmt->fetch()) {
            echo "<tr style='border-bottom: 1px solid #dee2e6;'>";
            echo "<td style='padding: 8px;'>" . $row['Field'] . "</td>";
            echo "<td style='padding: 8px;'>" . $row['Type'] . "</td>";
            echo "<td style='padding: 8px;'>" . $row['Null'] . "</td>";
            echo "<td style='padding: 8px;'>" . $row['Key'] . "</td>";
            echo "</tr>";
        }
        echo "</table>";
        echo "</div>";
    } else {
        echo "<div style='background: #f8d7da; color: #721c24; padding: 20px; margin: 20px; border-radius: 10px; border: 1px solid #f5c6cb;'>";
        echo "<h3>❌ Table 'users' introuvable</h3>";
        echo "<p>Veuillez importer le fichier database.sql pour créer les tables nécessaires.</p>";
        echo "</div>";
    }
    
} catch (PDOException $e) {
    echo "<div style='background: #f8d7da; color: #721c24; padding: 20px; margin: 20px; border-radius: 10px; border: 1px solid #f5c6cb;'>";
    echo "<h3>❌ Erreur de connexion à la base de données</h3>";
    echo "<p><strong>Erreur :</strong> " . $e->getMessage() . "</p>";
    echo "<h4>Solutions possibles :</h4>";
    echo "<ul>";
    echo "<li>Vérifiez que XAMPP est démarré (Apache + MySQL)</li>";
    echo "<li>Vérifiez que la base de données 'reloops_db' existe</li>";
    echo "<li>Vérifiez que l'utilisateur 'root' a accès sans mot de passe</li>";
    echo "<li>Importez le fichier database.sql si nécessaire</li>";
    echo "</ul>";
    echo "</div>";
}
?>
