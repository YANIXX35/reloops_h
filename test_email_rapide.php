<?php
/**
 * Test rapide d'envoi d'email OTP - RELOOPS
 * Test immédiat avec vos identifiants Gmail
 */

echo "<div style='font-family: Arial, sans-serif; max-width: 800px; margin: 20px auto; padding: 20px; background: #f5f0e8; border-radius: 10px;'>";

echo "<h2 style='color: #4a7c2f; text-align: center; margin-bottom: 30px;'>🧪 Test d'envoi d'Email OTP</h2>";

try {
    // Inclure PHPMailer
    use PHPMailer\PHPMailer\PHPMailer;
    use PHPMailer\PHPMailer\SMTP;
    use PHPMailer\PHPMailer\Exception;
    
    require_once __DIR__ . '/PHPMailer/src/Exception.php';
    require_once __DIR__ . '/PHPMailer/src/PHPMailer.php';
    require_once __DIR__ . '/PHPMailer/src/SMTP.php';
    
    echo "<div style='background: #e2e3e5; color: #383d41; padding: 15px; border-radius: 8px; margin-bottom: 20px;'>";
    echo "<h3>📧 Étape 1: Configuration PHPMailer</h3>";
    echo "<p>✅ Fichiers PHPMailer chargés avec succès</p>";
    echo "</div>";
    
    // Créer l'instance PHPMailer
    $mail = new PHPMailer(true);
    
    echo "<div style='background: #e2e3e5; color: #383d41; padding: 15px; border-radius: 8px; margin-bottom: 20px;'>";
    echo "<h3>⚙️ Étape 2: Configuration SMTP</h3>";
    
    // Configuration SMTP
    $mail->isSMTP();
    $mail->Host       = 'smtp.gmail.com';
    $mail->SMTPAuth   = true;
    $mail->Username   = 'kyliyanisse@gmail.com';
    $mail->Password   = 'vddg umzq qdbd aqcl';
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
    $mail->Port       = 465;
    
    echo "<p>✅ Serveur SMTP: smtp.gmail.com:465</p>";
    echo "<p>✅ Utilisateur: kyliyanisse@gmail.com</p>";
    echo "<p>✅ Authentification: Activée</p>";
    echo "<p>✅ Chiffrement: SMTPS</p>";
    echo "</div>";
    
    echo "<div style='background: #e2e3e5; color: #383d41; padding: 15px; border-radius: 8px; margin-bottom: 20px;'>";
    echo "<h3>📧 Étape 3: Préparation de l'email</h3>";
    
    // Préparer l'email
    $test_otp = '123456';
    $test_name = 'Test RELOOPS';
    
    $mail->setFrom('kyliyanisse@gmail.com', 'RELOOPS');
    $mail->addAddress('kyliyanisse@gmail.com', $test_name);
    $mail->isHTML(true);
    $mail->Subject = 'RELOOPS - Test Email OTP';
    $mail->CharSet = 'UTF-8';
    
    $mail->Body = '
    <!DOCTYPE html>
    <html>
    <head>
        <meta charset="UTF-8">
        <title>RELOOPS - Test OTP</title>
        <style>
            body { font-family: Arial, sans-serif; background: #f5f0e8; margin: 0; padding: 20px; }
            .container { max-width: 600px; margin: 0 auto; background: white; border-radius: 15px; overflow: hidden; box-shadow: 0 10px 30px rgba(0,0,0,0.1); }
            .header { background: linear-gradient(135deg, #a8d455, #4a7c2f); color: white; padding: 30px; text-align: center; }
            .header h1 { margin: 0; font-size: 2rem; }
            .content { padding: 40px 30px; }
            .otp-box { background: #f8f9fa; border: 2px dashed #a8d455; border-radius: 10px; padding: 20px; text-align: center; margin: 30px 0; }
            .otp-code { font-size: 2.5rem; font-weight: bold; color: #4a7c2f; letter-spacing: 5px; }
            .footer { background: #f8f9fa; padding: 20px; text-align: center; color: #666; font-size: 0.9rem; }
        </style>
    </head>
    <body>
        <div class="container">
            <div class="header">
                <h1><i class="fas fa-leaf"></i> RELOOPS</h1>
                <p>Test d\'envoi d\'email OTP</p>
            </div>
            <div class="content">
                <h2>Bienvenue ' . htmlspecialchars($test_name) . ' !</h2>
                <p>Ceci est un test pour vérifier que l\'envoi d\'email fonctionne correctement.</p>
                
                <div class="otp-box">
                    <p class="mb-2"><strong>Votre code de test :</strong></p>
                    <div class="otp-code">' . $test_otp . '</div>
                </div>
                
                <p><strong>Si vous recevez cet email, la configuration fonctionne !</strong></p>
            </div>
            <div class="footer">
                <p>&copy; 2025 RELOOPS - Tous droits réservés</p>
                <p>Fermer la boucle alimentaire, une annonce à la fois</p>
            </div>
        </div>
    </body>
    </html>';
    
    $mail->AltBody = "RELOOPS - Test OTP\n\nBonjour $test_name,\n\nVotre code de test est : $test_otp\n\nCeci est un test de configuration.\n\nRELOOPS";
    
    echo "<p>✅ Email préparé avec succès</p>";
    echo "<p>✅ Destinataire: kyliyanisse@gmail.com</p>";
    echo "<p>✅ Sujet: RELOOPS - Test Email OTP</p>";
    echo "</div>";
    
    echo "<div style='background: #fff3cd; color: #856404; padding: 15px; border-radius: 8px; margin-bottom: 20px;'>";
    echo "<h3>📤 Étape 4: Envoi de l'email</h3>";
    
    // Envoyer l'email
    if ($mail->send()) {
        echo "<div style='background: #d4edda; color: #155724; padding: 15px; border-radius: 8px; margin-bottom: 20px;'>";
        echo "<h3>✅ SUCCÈS !</h3>";
        echo "<p><strong>Email envoyé avec succès !</strong></p>";
        echo "<p>Vérifiez votre boîte de réception: <strong>kyliyanisse@gmail.com</strong></p>";
        echo "<p>Le code de test est: <strong style='font-size: 1.5rem; color: #a8d455;'>123456</strong></p>";
        echo "</div>";
    } else {
        echo "<div style='background: #f8d7da; color: #721c24; padding: 15px; border-radius: 8px; margin-bottom: 20px;'>";
        echo "<h3>❌ ERREUR D'ENVOI</h3>";
        echo "<p><strong>Erreur:</strong> " . $mail->ErrorInfo . "</p>";
        echo "<p><strong>Solution:</strong> Vérifiez la configuration Gmail</p>";
        echo "</div>";
    }
    
} catch (Exception $e) {
    echo "<div style='background: #f8d7da; color: #721c24; padding: 15px; border-radius: 8px; margin-bottom: 20px;'>";
    echo "<h3>❌ ERREUR PHPMAILER</h3>";
    echo "<p><strong>Message:</strong> " . $e->getMessage() . "</p>";
    echo "<p><strong>Solution:</strong> Vérifiez les fichiers PHPMailer</p>";
    echo "</div>";
}

echo "<div style='background: #d1ecf1; color: #0c5460; padding: 15px; border-radius: 8px; margin-top: 20px;'>";
echo "<h3>🔧 Actions recommandées si problème persiste:</h3>";
echo "<ul>";
echo "<li><strong>Vérifier Gmail:</strong> Activez \"Autoriser les applications moins sécurisées\" dans votre compte Gmail</li>";
echo "<li><strong>Mot de passe:</strong> Utilisez un mot de passe d'application Gmail si nécessaire</li>";
echo "<li><strong>Firewall:</strong> Vérifiez que le port 465 n'est pas bloqué</li>";
echo "<li><strong>SSL:</strong> Vérifiez que l'extension OpenSSL est activée dans PHP</li>";
echo "</ul>";
echo "</div>";

echo "<div style='text-align: center; margin-top: 30px;'>";
echo "<a href='register.php' style='background: #a8d455; color: white; padding: 12px 30px; text-decoration: none; border-radius: 25px; font-weight: 600;'>⬅️ Retour à l'inscription</a>";
echo "</div>";

echo "</div>";
?>
