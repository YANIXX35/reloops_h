<?php
/**
 * Version de test pour diagnostiquer les erreurs
 */

// Démarrer la session
session_start();

// Configuration des erreurs
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('log_errors', 1);

echo "<h1>Test de configuration RELOOPS</h1>";

// Test 1: Vérification des dossiers
echo "<h2>1. Vérification des dossiers</h2>";
$required_dirs = ['config', 'models', 'controllers', 'middleware', 'helpers', 'views'];
foreach ($required_dirs as $dir) {
    if (is_dir(__DIR__ . '/' . $dir)) {
        echo "<p style='color: green;'>✓ Dossier $dir existe</p>";
    } else {
        echo "<p style='color: red;'>✗ Dossier $dir manquant</p>";
    }
}

// Test 2: Vérification des fichiers
echo "<h2>2. Vérification des fichiers principaux</h2>";
$required_files = [
    'config/database.php',
    'models/User.php',
    'controllers/AuthController.php',
    'middleware/AuthMiddleware.php',
    'helpers/SecurityHelper.php'
];

foreach ($required_files as $file) {
    if (file_exists(__DIR__ . '/' . $file)) {
        echo "<p style='color: green;'>✓ Fichier $file existe</p>";
    } else {
        echo "<p style='color: red;'>✗ Fichier $file manquant</p>";
    }
}

// Test 3: Test de connexion à la base de données
echo "<h2>3. Test de connexion à la base de données</h2>";
try {
    require_once __DIR__ . '/config/database.php';
    $db = Database::getInstance();
    $pdo = $db->getConnection();
    echo "<p style='color: green;'>✓ Connexion à la base de données réussie</p>";
    
    // Test si les tables existent
    $stmt = $pdo->query("SHOW TABLES");
    $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
    echo "<p>Tables trouvées: " . implode(', ', $tables) . "</p>";
    
} catch (Exception $e) {
    echo "<p style='color: red;'>✗ Erreur de base de données: " . $e->getMessage() . "</p>";
}

// Test 4: Test des classes
echo "<h2>4. Test des classes principales</h2>";
try {
    require_once __DIR__ . '/helpers/SecurityHelper.php';
    $security = new SecurityHelper();
    echo "<p style='color: green;'>✓ SecurityHelper fonctionne</p>";
    
    require_once __DIR__ . '/models/User.php';
    $user = new User();
    echo "<p style='color: green;'>✓ User model fonctionne</p>";
    
} catch (Exception $e) {
    echo "<p style='color: red;'>✗ Erreur de classe: " . $e->getMessage() . "</p>";
}

// Test 5: Informations PHP
echo "<h2>5. Informations PHP</h2>";
echo "<p>Version PHP: " . PHP_VERSION . "</p>";
echo "<p>Extensions chargées: " . implode(', ', get_loaded_extensions()) . "</p>";

// Test 6: Permissions
echo "<h2>6. Permissions des dossiers</h2>";
$writable_dirs = ['uploads', 'logs', 'assets'];
foreach ($writable_dirs as $dir) {
    if (is_writable(__DIR__ . '/' . $dir)) {
        echo "<p style='color: green;'>✓ Dossier $dir est accessible en écriture</p>";
    } else {
        echo "<p style='color: orange;'>⚠ Dossier $dir n'est pas accessible en écriture</p>";
    }
}

echo "<h2>7. Test du routing</h2>";
$url = $_GET['url'] ?? 'home';
echo "<p>URL demandée: $url</p>";

// Si tout est bon, rediriger vers la page appropriée
if ($url === 'home') {
    echo "<p style='color: green;'>✓ Routing fonctionne! <a href='index.php'>Continuer vers le site</a></p>";
}

?>
