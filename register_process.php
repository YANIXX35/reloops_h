<?php
/**
 * Version simplifiée de register_process.php avec fallback OTP
 * En cas d'échec d'email, affiche l'OTP à l'écran
 */

session_start();

// Vérification CSRF
if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
    header('Location: register.php?error=' . urlencode('Token de sécurité invalide. Veuillez réessayer.'));
    exit;
}

// Récupération des données communes
$role = $_POST['role'] ?? '';
$email = $_POST['email'] ?? '';
$password = $_POST['password'] ?? '';
$password_confirm = $_POST['password_confirm'] ?? '';

// Validation de base
if (empty($role) || empty($email) || empty($password)) {
    header('Location: register.php?error=' . urlencode('Tous les champs obligatoires doivent être remplis.'));
    exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    header('Location: register.php?error=' . urlencode('Email invalide.'));
    exit;
}

if ($password !== $password_confirm) {
    header('Location: register.php?error=' . urlencode('Les mots de passe ne correspondent pas.'));
    exit;
}

if (strlen($password) < 8) {
    header('Location: register.php?error=' . urlencode('Le mot de passe doit contenir au moins 8 caractères.'));
    exit;
}

try {
    // Connexion à la base de données
    require_once __DIR__ . '/config/database.php';
    $database = Database::getInstance();
    $pdo = $database->getConnection();

    // Vérifier si l'email existe déjà
    $stmt = $pdo->prepare("SELECT id FROM users WHERE email = :email");
    $stmt->execute(['email' => $email]);
    if ($stmt->fetch()) {
        header('Location: register.php?error=' . urlencode('Cet email est déjà utilisé.'));
        exit;
    }

    // Préparation des données selon le rôle
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
    
    // Générer OTP
    $otp = sprintf('%06d', mt_rand(0, 999999));
    $otp_expires = time() + (15 * 60); // 15 minutes
    
    // Données communes
    $common_data = [
        'email' => $email,
        'password' => $hashed_password,
        'role' => $role,
        'status' => 'pending',
        'email_verified' => 0
    ];

    // Préparation selon le rôle
    switch ($role) {
        case 'acheteur':
            $full_name = $_POST['full_name'] ?? '';
            $phone = $_POST['phone'] ?? '';
            $address = $_POST['address'] ?? '';
            $city = $_POST['city'] ?? '';
            $buyer_type = $_POST['buyer_type'] ?? '';
            $monthly_budget = $_POST['monthly_budget'] ?? 0;
            $max_delivery_distance = $_POST['max_delivery_distance'] ?? 0;
            
            $names = explode(' ', $full_name, 2);
            $data = array_merge($common_data, [
                'first_name' => $names[0] ?? '',
                'last_name' => $names[1] ?? '',
                'phone' => $phone,
                'address' => $address,
                'city' => $city,
                'buyer_type' => $buyer_type,
                'monthly_budget' => $monthly_budget,
                'max_delivery_distance' => $max_delivery_distance
            ]);
            break;

        case 'vendeur':
            $manager_name = $_POST['manager_name'] ?? '';
            $phone = $_POST['phone'] ?? '';
            $establishment_name = $_POST['establishment_name'] ?? '';
            $establishment_type = $_POST['establishment_type'] ?? '';
            $storage_capacity = $_POST['storage_capacity'] ?? 0;
            $delivery_zone = $_POST['delivery_zone'] ?? '';
            
            $names = explode(' ', $manager_name, 2);
            $data = array_merge($common_data, [
                'first_name' => $names[0] ?? '',
                'last_name' => $names[1] ?? '',
                'phone' => $phone,
                'establishment_name' => $establishment_name,
                'establishment_type' => $establishment_type,
                'storage_capacity' => $storage_capacity,
                'delivery_zone' => $delivery_zone
            ]);
            break;

        case 'transformateur':
            $manager_name = $_POST['manager_name'] ?? '';
            $phone = $_POST['phone'] ?? '';
            $company_name = $_POST['company_name'] ?? '';
            $transformation_type = $_POST['transformation_type'] ?? '';
            $transformation_capacity = $_POST['transformation_capacity'] ?? 0;
            $supply_zone = $_POST['supply_zone'] ?? '';
            
            $names = explode(' ', $manager_name, 2);
            $data = array_merge($common_data, [
                'first_name' => $names[0] ?? '',
                'last_name' => $names[1] ?? '',
                'phone' => $phone,
                'company_name' => $company_name,
                'transformation_type' => $transformation_type,
                'transformation_capacity' => $transformation_capacity,
                'supply_zone' => $supply_zone
            ]);
            break;

        default:
            header('Location: register.php?error=' . urlencode('Rôle invalide.'));
            exit;
    }

    // Sauvegarder les données en session pour la vérification OTP
    $_SESSION['registration_data'] = $data;
    $_SESSION['otp'] = $otp;
    $_SESSION['otp_expires'] = $otp_expires;

    // Tenter d'envoyer l'email OTP
    require_once __DIR__ . '/config/mail.php';
    
    $name = $data['first_name'] . ' ' . $data['last_name'];
    $email_sent = sendOTPEmail($email, $otp, $name);
    
    if ($email_sent) {
        // Email envoyé avec succès
        header('Location: verify_otp.php');
        exit;
    } else {
        // Email échoué - afficher l'OTP à l'écran (mode développement)
        $_SESSION['email_failed'] = true;
        header('Location: verify_otp.php?fallback=1');
        exit;
    }

} catch (PDOException $e) {
    // Erreur de base de données
    error_log('Registration error: ' . $e->getMessage());
    header('Location: register.php?error=' . urlencode('Erreur lors de l\'inscription. Veuillez réessayer plus tard.'));
    exit;
}
?>
