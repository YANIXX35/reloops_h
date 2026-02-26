<?php
/**
 * Traitement de connexion - RELOOPS
 * login_process.php
 */

session_start();

// Vérification CSRF
if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
    header('Location: login.php?error=' . urlencode('Token de sécurité invalide. Veuillez réessayer.'));
    exit;
}

// Récupération des données
$email = $_POST['email'] ?? '';
$password = $_POST['password'] ?? '';

// Validation de base
if (empty($email) || empty($password)) {
    header('Location: login.php?error=' . urlencode('Tous les champs obligatoires doivent être remplis.'));
    exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    header('Location: login.php?error=' . urlencode('Email invalide.'));
    exit;
}

try {
    // Connexion à la base de données avec la classe Database
    require_once __DIR__ . '/config/database.php';
    $database = Database::getInstance();
    $pdo = $database->getConnection();

    // Vérification de l'utilisateur (sans filtre sur le rôle)
    $stmt = $pdo->prepare("
        SELECT id, first_name, last_name, email, password, role, status, email_verified 
        FROM users 
        WHERE email = :email
    ");
    $stmt->execute(['email' => $email]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password'])) {
        // Vérifications supplémentaires
        if ($user['status'] !== 'active') {
            header('Location: login.php?error=' . urlencode('Votre compte est suspendu. Contactez l\'administrateur.'));
            exit;
        }
        
        if ($user['email_verified'] != 1) {
            header('Location: login.php?error=' . urlencode('Veuillez vérifier votre email avant de vous connecter.'));
            exit;
        }

        // Connexion réussie - Création de session
        session_regenerate_id(true);
        
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_email'] = $user['email'];
        $_SESSION['user_name'] = $user['first_name'] . ' ' . $user['last_name'];
        $_SESSION['user_role'] = $user['role'];
        $_SESSION['logged_in'] = true;
        $_SESSION['login_time'] = time();

        // Redirection selon le rôle
        switch ($user['role']) {
            case 'admin':
                header('Location: admin/dashboard.php');
                exit;
            case 'acheteur':
                header('Location: acheteur/dashboard.php');
                exit;
            case 'vendeur':
                header('Location: vendeur/dashboard.php');
                exit;
            case 'transformateur':
                header('Location: transformateur/dashboard.php');
                exit;
            default:
                header('Location: index.php');
                exit;
        }
    } else {
        // Échec de connexion
        header('Location: login.php?error=' . urlencode('Email ou mot de passe incorrect.'));
        exit;
    }

} catch (PDOException $e) {
    // Erreur de base de données
    error_log('Login error: ' . $e->getMessage());
    header('Location: login.php?error=' . urlencode('Erreur de connexion. Veuillez réessayer plus tard.'));
    exit;
}
?>
