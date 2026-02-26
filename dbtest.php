<?php
// TEST DE CONNEXION À LA BASE DE DONNÉES
ini_set('display_errors', 1);
error_reporting(E_ALL);

echo "<h1>Test de connexion BDD</h1>";

// Test 1: Connexion directe PDO
echo "<h2>Test 1: Connexion PDO directe</h2>";
try {
    $pdo = new PDO("mysql:host=localhost;dbname=reloops_db", "root", "");
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    echo "<p style='color: green;'>✓ Connexion PDO réussie</p>";
    
    // Test si les tables existent
    $stmt = $pdo->query("SHOW TABLES");
    $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
    echo "<p>Tables: " . implode(', ', $tables) . "</p>";
    
} catch (PDOException $e) {
    echo "<p style='color: red;'>✗ Erreur PDO: " . $e->getMessage() . "</p>";
}

// Test 2: Connexion via la classe Database
echo "<h2>Test 2: Connexion via classe Database</h2>";
try {
    require_once __DIR__ . '/config/database.php';
    $db = Database::getInstance();
    $pdo2 = $db->getConnection();
    echo "<p style='color: green;'>✓ Connexion via Database réussie</p>";
} catch (Exception $e) {
    echo "<p style='color: red;'>✗ Erreur Database: " . $e->getMessage() . "</p>";
}

// Test 3: Vérification des extensions PHP
echo "<h2>Test 3: Extensions PHP requises</h2>";
$required_extensions = ['pdo', 'pdo_mysql', 'mysql', 'mbstring', 'openssl'];
foreach ($required_extensions as $ext) {
    if (extension_loaded($ext)) {
        echo "<p style='color: green;'>✓ Extension $ext chargée</p>";
    } else {
        echo "<p style='color: red;'>✗ Extension $ext manquante</p>";
    }
}

// Test 4: Informations système
echo "<h2>Test 4: Informations système</h2>";
echo "<p>PHP Version: " . PHP_VERSION . "</p>";
echo "<p>Apache: " . $_SERVER['SERVER_SOFTWARE'] . "</p>";
echo "<p>Document Root: " . $_SERVER['DOCUMENT_ROOT'] . "</p>";

?>
