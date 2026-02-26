<?php
/**
 * Test de configuration PHPMailer - RELOOPS
 * Script de diagnostic pour l'envoi d'emails
 */

echo "<div style='font-family: Arial, sans-serif; max-width: 800px; margin: 20px auto; padding: 20px;'>";

// Test 1: Vérification des fichiers PHPMailer
echo "<div style='background: #e2e3e5; color: #383d41; padding: 20px; margin: 20px 0; border-radius: 10px;'>";
echo "<h3>🔧 Test 1: Vérification des fichiers PHPMailer</h3>";

$required_files = [
    __DIR__ . '/PHPMailer/src/Exception.php',
    __DIR__ . '/PHPMailer/src/PHPMailer.php',
    __DIR__ . '/PHPMailer/src/SMTP.php'
];

$all_files_exist = true;
foreach ($required_files as $file) {
    if (file_exists($file)) {
        echo "<p style='color: #28a745;'>✅ Fichier trouvé: " . basename($file) . "</p>";
    } else {
        echo "<p style='color: #dc3545;'>❌ Fichier manquant: " . basename($file) . "</p>";
        $all_files_exist = false;
    }
}

if ($all_files_exist) {
    echo "<p style='color: #28a745; font-weight: bold;'>✅ Tous les fichiers PHPMailer sont présents</p>";
} else {
    echo "<p style='color: #dc3545; font-weight: bold;'>❌ Certains fichiers PHPMailer manquent</p>";
}
echo "</div>";

// Test 2: Inclusion des classes
echo "<div style='background: #e2e3e5; color: #383d41; padding: 20px; margin: 20px 0; border-radius: 10px;'>";
echo "<h3>🔧 Test 2: Inclusion des classes PHPMailer</h3>";

try {
    use PHPMailer\PHPMailer\PHPMailer;
    use PHPMailer\PHPMailer\SMTP;
    use PHPMailer\PHPMailer\Exception;
    
    require_once __DIR__ . '/PHPMailer/src/Exception.php';
    require_once __DIR__ . '/PHPMailer/src/PHPMailer.php';
    require_once __DIR__ . '/PHPMailer/src/SMTP.php';
    
    echo "<p style='color: #28a745;'>✅ Classes PHPMailer incluses avec succès</p>";
    
    // Test 3: Création d'une instance
    echo "<h3>🔧 Test 3: Création d'une instance PHPMailer</h3>";
    $mail = new PHPMailer(true);
    echo "<p style='color: #28a745;'>✅ Instance PHPMailer créée avec succès</p>";
    
    // Test 4: Configuration SMTP
    echo "<h3>🔧 Test 4: Configuration SMTP</h3>";
    $mail->isSMTP();
    $mail->Host       = 'smtp.gmail.com';
    $mail->SMTPAuth   = true;
    $mail->Username   = 'kyliyanisse@gmail.com';
    $mail->Password   = 'vddg umzq qdbd aqcl';
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
    $mail->Port       = 465;
    echo "<p style='color: #28a745;'>✅ Configuration SMTP appliquée</p>";
    
    // Test 5: Envoi d'un email test
    echo "<h3>🔧 Test 5: Envoi d'un email test</h3>";
    
    $mail->setFrom('kyliyanisse@gmail.com', 'RELOOPS Test');
    $mail->addAddress('kyliyanisse@gmail.com', 'Test RELOOPS');
    $mail->isHTML(true);
    $mail->Subject = 'RELOOPS - Test Email';
    $mail->Body = '
    <html>
    <body style="font-family: Arial, sans-serif; background: #f5f0e8; margin: 0; padding: 20px;">
        <div style="max-width: 600px; margin: 0 auto; background: white; border-radius: 15px; overflow: hidden; box-shadow: 0 10px 30px rgba(0,0,0,0.1);">
            <div style="background: linear-gradient(135deg, #a8d455, #4a7c2f); color: white; padding: 30px; text-align: center;">
                <h1 style="margin: 0; font-size: 2rem;">RELOOPS</h1>
                <p>Email de test</p>
            </div>
            <div style="padding: 40px 30px;">
                <h2>Ceci est un email de test</h2>
                <p>Si vous recevez cet email, la configuration PHPMailer fonctionne correctement.</p>
                <p>Date: ' . date('Y-m-d H:i:s') . '</p>
            </div>
        </div>
    </body>
    </html>';
    
    if ($mail->send()) {
        echo "<p style='color: #28a745; font-weight: bold;'>✅ Email de test envoyé avec succès !</p>";
        echo "<p style='color: #6c757d;'>Vérifiez votre boîte de réception: kyliyanisse@gmail.com</p>";
    } else {
        echo "<p style='color: #dc3545; font-weight: bold;'>❌ Erreur lors de l'envoi: " . $mail->ErrorInfo . "</p>";
    }
    
} catch (Exception $e) {
    echo "<p style='color: #dc3545; font-weight: bold;'>❌ Erreur PHPMailer: " . $e->getMessage() . "</p>";
}

echo "</div>";

// Test 6: Vérification de la fonction sendOTPEmail
echo "<div style='background: #e2e3e5; color: #383d41; padding: 20px; margin: 20px 0; border-radius: 10px;'>";
echo "<h3>🔧 Test 6: Test de la fonction sendOTPEmail</h3>";

try {
    require_once __DIR__ . '/config/mail.php';
    
    $test_email = 'kyliyanisse@gmail.com';
    $test_otp = '123456';
    $test_name = 'Test User';
    
    echo "<p>Tentative d'envoi d'OTP vers: $test_email</p>";
    
    if (sendOTPEmail($test_email, $test_otp, $test_name)) {
        echo "<p style='color: #28a745; font-weight: bold;'>✅ Fonction sendOTPEmail fonctionne !</p>";
        echo "<p style='color: #6c757d;'>OTP de test: $test_otp</p>";
    } else {
        echo "<p style='color: #dc3545; font-weight: bold;'>❌ La fonction sendOTPEmail a échoué</p>";
    }
    
} catch (Exception $e) {
    echo "<p style='color: #dc3545; font-weight: bold;'>❌ Erreur dans sendOTPEmail: " . $e->getMessage() . "</p>";
}

echo "</div>";

// Solutions possibles
echo "<div style='background: #d1ecf1; color: #0c5460; padding: 20px; margin: 20px 0; border-radius: 10px;'>";
echo "<h3>💡 Solutions possibles si les tests échouent:</h3>";
echo "<ul>";
echo "<li><strong>Vérifier PHPMailer:</strong> Assurez-vous que tous les fichiers sont dans le dossier PHPMailer/src/</li>";
echo "<li><strong>Configuration SMTP:</strong> Vérifiez que le mot de passe Gmail est correct</li>";
echo "<li><strong>Accès Gmail:</strong> Activez l'option "Autoriser les applications moins sécurisées" dans votre compte Gmail</li>";
echo "<li><strong>Firewall:</strong> Assurez-vous que le port 465 n'est pas bloqué</li>";
echo "<li><strong>SSL:</strong> Vérifiez que l'extension OpenSSL est activée dans PHP</li>";
echo "</ul>";
echo "</div>";

echo "</div>";
?>
