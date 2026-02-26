<?php
/**
 * Test d'inscription avec OTP immédiat - RELOOPS
 * Test complet du flux d'inscription
 */

echo "<div style='font-family: Arial, sans-serif; max-width: 800px; margin: 20px auto; padding: 20px; background: #f5f0e8; border-radius: 10px;'>";

echo "<h2 style='color: #4a7c2f; text-align: center; margin-bottom: 30px;'>🧪 Test Complet d'Inscription OTP</h2>";

// Simuler les données d'inscription
$test_data = [
    'role' => 'acheteur',
    'email' => 'kyliyanisse@gmail.com',
    'password' => 'Test123456',
    'password_confirm' => 'Test123456',
    'full_name' => 'Test User',
    'phone' => '0102030405',
    'address' => 'Cocody, Abidjan',
    'city' => 'Abidjan',
    'buyer_type' => 'particulier',
    'monthly_budget' => '50000',
    'max_delivery_distance' => '10'
];

echo "<div style='background: #e2e3e5; color: #383d41; padding: 15px; border-radius: 8px; margin-bottom: 20px;'>";
echo "<h3>📝 Données de test:</h3>";
echo "<p><strong>Email:</strong> " . $test_data['email'] . "</p>";
echo "<p><strong>Mot de passe:</strong> " . $test_data['password'] . "</p>";
echo "<p><strong>Rôle:</strong> " . $test_data['role'] . "</p>";
echo "<p><strong>Nom:</strong> " . $test_data['full_name'] . "</p>";
echo "</div>";

try {
    // Démarrer la session
    session_start();
    
    // Générer CSRF token
    $csrf_token = bin2hex(random_bytes(32));
    $_SESSION['csrf_token'] = $csrf_token;
    
    echo "<div style='background: #e2e3e5; color: #383d41; padding: 15px; border-radius: 8px; margin-bottom: 20px;'>";
    echo "<h3>🔐 Session initialisée</h3>";
    echo "<p>✅ Token CSRF généré</p>";
    echo "</div>";
    
    // Simuler $_POST
    $_POST = $test_data;
    $_POST['csrf_token'] = $csrf_token;
    
    // Inclure le fichier de traitement
    require_once __DIR__ . '/config/database.php';
    $database = Database::getInstance();
    $pdo = $database->getConnection();
    
    echo "<div style='background: #e2e3e5; color: #383d41; padding: 15px; border-radius: 8px; margin-bottom: 20px;'>";
    echo "<h3>🗄️ Connexion BDD</h3>";
    echo "<p>✅ Base de données connectée</p>";
    echo "</div>";
    
    // Vérifier si l'email existe déjà
    $stmt = $pdo->prepare("SELECT id FROM users WHERE email = :email");
    $stmt->execute(['email' => $test_data['email']]);
    
    if ($stmt->fetch()) {
        echo "<div style='background: #fff3cd; color: #856404; padding: 15px; border-radius: 8px; margin-bottom: 20px;'>";
        echo "<h3>⚠️ Email déjà utilisé</h3>";
        echo "<p>L'email " . $test_data['email'] . " existe déjà dans la base de données.</p>";
        echo "</div>";
    } else {
        echo "<div style='background: #d4edda; color: #155724; padding: 15px; border-radius: 8px; margin-bottom: 20px;'>";
        echo "<h3>✅ Email disponible</h3>";
        echo "<p>L'email " . $test_data['email'] . " peut être utilisé.</p>";
        echo "</div>";
        
        // Générer OTP
        $otp = sprintf('%06d', mt_rand(0, 999999));
        $otp_expires = time() + (15 * 60);
        
        echo "<div style='background: #e2e3e5; color: #383d41; padding: 15px; border-radius: 8px; margin-bottom: 20px;'>";
        echo "<h3>🔢 OTP généré</h3>";
        echo "<p><strong>Code OTP:</strong> " . $otp . "</p>";
        echo "<p><strong>Expiration:</strong> 15 minutes</p>";
        echo "</div>";
        
        // Préparer les données utilisateur
        $hashed_password = password_hash($test_data['password'], PASSWORD_DEFAULT);
        $names = explode(' ', $test_data['full_name'], 2);
        
        $user_data = [
            'email' => $test_data['email'],
            'password' => $hashed_password,
            'role' => $test_data['role'],
            'status' => 'pending',
            'email_verified' => 0,
            'first_name' => $names[0] ?? '',
            'last_name' => $names[1] ?? '',
            'phone' => $test_data['phone'],
            'address' => $test_data['address'],
            'city' => $test_data['city'],
            'buyer_type' => $test_data['buyer_type'],
            'monthly_budget' => $test_data['monthly_budget'],
            'max_delivery_distance' => $test_data['max_delivery_distance']
        ];
        
        // Sauvegarder en session
        $_SESSION['registration_data'] = $user_data;
        $_SESSION['otp'] = $otp;
        $_SESSION['otp_expires'] = $otp_expires;
        
        echo "<div style='background: #e2e3e5; color: #383d41; padding: 15px; border-radius: 8px; margin-bottom: 20px;'>";
        echo "<h3>💾 Données sauvegardées en session</h3>";
        echo "<p>✅ Données utilisateur enregistrées</p>";
        echo "<p>✅ OTP sauvegardé</p>";
        echo "</div>";
        
        // Tenter d'envoyer l'email
        require_once __DIR__ . '/config/mail.php';
        
        $name = $user_data['first_name'] . ' ' . $user_data['last_name'];
        echo "<div style='background: #fff3cd; color: #856404; padding: 15px; border-radius: 8px; margin-bottom: 20px;'>";
        echo "<h3>📧 Envoi de l'email OTP</h3>";
        
        if (sendOTPEmail($test_data['email'], $otp, $name)) {
            echo "<p>✅ Email envoyé avec succès !</p>";
            echo "<p><strong>Vérifiez votre boîte: kyliyanisse@gmail.com</strong></p>";
            echo "<p><strong>Code à utiliser:</strong> " . $otp . "</p>";
            
            echo "<div style='background: #d4edda; color: #155724; padding: 10px; border-radius: 5px; margin-top: 15px;'>";
            echo "<h4>🎯 Test de vérification:</h4>";
            echo "<p>Allez sur: <a href='verify_otp.php' style='color: #4a7c2f; font-weight: bold;'>verify_otp.php</a></p>";
            echo "<p>Entrez le code: <strong style='font-size: 1.2rem; color: #a8d455;'>" . $otp . "</strong></p>";
            echo "</div>";
        } else {
            echo "<p>❌ Erreur lors de l'envoi de l'email</p>";
            echo "<p><strong>Solution:</strong> Vérifiez la configuration Gmail</p>";
            
            // Mode fallback
            echo "<div style='background: #fff3cd; color: #856404; padding: 10px; border-radius: 5px; margin-top: 15px;'>";
            echo "<h4>🔄 Mode Fallback:</h4>";
            echo "<p>Le code sera affiché sur la page de vérification.</p>";
            echo "<p>Allez sur: <a href='verify_otp.php?fallback=1' style='color: #4a7c2f; font-weight: bold;'>verify_otp.php?fallback=1</a></p>";
            echo "</div>";
        }
        
        echo "</div>";
    }
    
} catch (Exception $e) {
    echo "<div style='background: #f8d7da; color: #721c24; padding: 15px; border-radius: 8px; margin-bottom: 20px;'>";
    echo "<h3>❌ ERREUR</h3>";
    echo "<p><strong>Message:</strong> " . $e->getMessage() . "</p>";
    echo "</div>";
}

echo "<div style='text-align: center; margin-top: 30px;'>";
echo "<a href='register.php' style='background: #a8d455; color: white; padding: 12px 30px; text-decoration: none; border-radius: 25px; font-weight: 600;'>⬅️ Retour à l'inscription</a>";
echo "</div>";

echo "</div>";
?>
