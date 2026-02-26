<?php
/**
 * Index principal avec routing - RELOOPS
 * Gère le routing simple avec switch($_GET['page'])
 */

session_start();

// Configuration des erreurs
ini_set('display_errors', 1);
error_reporting(E_ALL);

// Routing sécurisé
$page = $_GET['page'] ?? 'home';
$allowed_pages = [
    'home' => 'index.php',
    'comment-ca-marche' => 'pages/comment-ca-marche.php',
    'qui-nous-rejoint' => 'pages/qui-nous-rejoint.php',
    'impact' => 'pages/impact.php',
    'contact' => 'pages/contact.php'
];

// Page par défaut si non trouvée
if (!isset($allowed_pages[$page])) {
    $page = 'home';
}

// Inclusion du contenu selon la page
switch ($page) {
    case 'home':
        // Page d'accueil originale
        include __DIR__ . '/index_home.php';
        break;
        
    case 'comment-ca-marche':
        include __DIR__ . '/partials/header.php';
        include __DIR__ . '/pages/comment-ca-marche.php';
        include __DIR__ . '/partials/footer.php';
        break;
        
    case 'qui-nous-rejoint':
        include __DIR__ . '/partials/header.php';
        include __DIR__ . '/pages/qui-nous-rejoint.php';
        include __DIR__ . '/partials/footer.php';
        break;
        
    case 'impact':
        include __DIR__ . '/partials/header.php';
        include __DIR__ . '/pages/impact.php';
        include __DIR__ . '/partials/footer.php';
        break;
        
    case 'contact':
        include __DIR__ . '/partials/header.php';
        include __DIR__ . '/pages/contact.php';
        include __DIR__ . '/partials/footer.php';
        break;
        
    default:
        include __DIR__ . '/partials/header.php';
        echo '<div class="page-content"><div class="section"><h2>Page non trouvée</h2><p>La page demandée n\'existe pas.</p></div></div>';
        include __DIR__ . '/partials/footer.php';
        break;
}
?>
