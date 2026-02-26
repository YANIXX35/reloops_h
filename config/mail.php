<?php
/**
 * Configuration PHPMailer - RELOOPS
 * Version améliorée avec gestion d'erreurs détaillée
 */

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

// Inclure PHPMailer
require_once __DIR__ . '/../PHPMailer/src/Exception.php';
require_once __DIR__ . '/../PHPMailer/src/PHPMailer.php';
require_once __DIR__ . '/../PHPMailer/src/SMTP.php';

/**
 * Envoyer un email avec OTP
 */
function sendOTPEmail($email, $otp, $name = '') {
    $mail = new PHPMailer(true);
    
    try {
        // Configuration SMTP
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com';
        $mail->SMTPAuth   = true;
        $mail->Username   = 'kyliyanisse@gmail.com';
        $mail->Password   = 'vddg umzq qdbd aqcl';
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
        $mail->Port       = 465;
        
        // Options de débogage (temporaire)
        $mail->SMTPDebug = 0; // Mettre à 2 pour le débogage détaillé
        $mail->Debugoutput = 'html';
        
        // Timeout
        $mail->Timeout = 30;
        
        // Destinataires
        $mail->setFrom('kyliyanisse@gmail.com', 'RELOOPS');
        $mail->addAddress($email, $name ?: 'Utilisateur');
        
        // Contenu de l'email
        $mail->isHTML(true);
        $mail->Subject = 'RELOOPS - Code de verification OTP';
        $mail->CharSet = 'UTF-8';
        
        $mail->Body = '
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset="UTF-8">
            <title>RELOOPS - Verification OTP</title>
            <style>
                body { font-family: Arial, sans-serif; background: #f5f0e8; margin: 0; padding: 20px; }
                .container { max-width: 600px; margin: 0 auto; background: white; border-radius: 15px; overflow: hidden; box-shadow: 0 10px 30px rgba(0,0,0,0.1); }
                .header { background: linear-gradient(135deg, #a8d455, #4a7c2f); color: white; padding: 30px; text-align: center; }
                .header h1 { margin: 0; font-size: 2rem; }
                .content { padding: 40px 30px; }
                .otp-box { background: #f8f9fa; border: 2px dashed #a8d455; border-radius: 10px; padding: 20px; text-align: center; margin: 30px 0; }
                .otp-code { font-size: 2.5rem; font-weight: bold; color: #4a7c2f; letter-spacing: 5px; }
                .footer { background: #f8f9fa; padding: 20px; text-align: center; color: #666; font-size: 0.9rem; }
                .btn { display: inline-block; background: #a8d455; color: white; padding: 12px 30px; text-decoration: none; border-radius: 25px; margin: 20px 0; }
            </style>
        </head>
        <body>
            <div class="container">
                <div class="header">
                    <h1><i class="fas fa-leaf"></i> RELOOPS</h1>
                    <p>Plateforme agroalimentaire anti-gaspillage</p>
                </div>
                <div class="content">
                    <h2>Bienvenue ' . htmlspecialchars($name) . ' !</h2>
                    <p>Merci de vous être inscrit sur RELOOPS. Pour activer votre compte, veuillez utiliser le code de vérification ci-dessous :</p>
                    
                    <div class="otp-box">
                        <p class="mb-2"><strong>Votre code de vérification :</strong></p>
                        <div class="otp-code">' . $otp . '</div>
                    </div>
                    
                    <p><strong>Instructions :</strong></p>
                    <ul>
                        <li>Ce code est valable pendant <strong>15 minutes</strong></li>
                        <li>Ne partagez jamais ce code avec personne</li>
                        <li>Si vous n\'avez pas demandé cette inscription, ignorez cet email</li>
                    </ul>
                    
                    <p>Ce code vous permettra de finaliser votre inscription et d\'accéder à votre espace personnel.</p>
                </div>
                <div class="footer">
                    <p>&copy; 2025 RELOOPS - Tous droits réservés</p>
                    <p>Fermer la boucle alimentaire, une annonce à la fois</p>
                </div>
            </div>
        </body>
        </html>';
        
        $mail->AltBody = "RELOOPS - Code de verification OTP\n\nBonjour $name,\n\nVotre code de verification est : $otp\n\nCe code est valable pendant 15 minutes.\n\nMerci de votre confiance.\n\nRELOOPS";
        
        $result = $mail->send();
        
        // Log de succès
        error_log("OTP email sent successfully to: $email");
        
        return true;
        
    } catch (Exception $e) {
        // Log d'erreur détaillé
        error_log("PHPMailer Error: " . $e->getMessage());
        error_log("SMTP Error: " . $mail->ErrorInfo);
        
        // Retourner false pour indiquer l'échec
        return false;
    }
}

/**
 * Envoyer un email de réinitialisation de mot de passe
 */
function sendPasswordResetEmail($email, $resetLink, $name = '') {
    $mail = new PHPMailer(true);
    
    try {
        // Configuration SMTP
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com';
        $mail->SMTPAuth   = true;
        $mail->Username   = 'kyliyanisse@gmail.com';
        $mail->Password   = 'vddg umzq qdbd aqcl';
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
        $mail->Port       = 465;
        
        // Destinataires
        $mail->setFrom('kyliyanisse@gmail.com', 'RELOOPS');
        $mail->addAddress($email, $name ?: 'Utilisateur');
        
        // Contenu de l'email
        $mail->isHTML(true);
        $mail->Subject = 'RELOOPS - Réinitialisation de mot de passe';
        $mail->CharSet = 'UTF-8';
        
        $mail->Body = '
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset="UTF-8">
            <title>RELOOPS - Réinitialisation de mot de passe</title>
            <style>
                body { font-family: Arial, sans-serif; background: #f5f0e8; margin: 0; padding: 20px; }
                .container { max-width: 600px; margin: 0 auto; background: white; border-radius: 15px; overflow: hidden; box-shadow: 0 10px 30px rgba(0,0,0,0.1); }
                .header { background: linear-gradient(135deg, #a8d455, #4a7c2f); color: white; padding: 30px; text-align: center; }
                .header h1 { margin: 0; font-size: 2rem; }
                .content { padding: 40px 30px; }
                .btn { display: inline-block; background: #a8d455; color: white; padding: 12px 30px; text-decoration: none; border-radius: 25px; margin: 20px 0; }
                .footer { background: #f8f9fa; padding: 20px; text-align: center; color: #666; font-size: 0.9rem; }
            </style>
        </head>
        <body>
            <div class="container">
                <div class="header">
                    <h1><i class="fas fa-leaf"></i> RELOOPS</h1>
                    <p>Réinitialisation de mot de passe</p>
                </div>
                <div class="content">
                    <h2>Bonjour ' . htmlspecialchars($name) . ' !</h2>
                    <p>Vous avez demandé la réinitialisation de votre mot de passe. Cliquez sur le lien ci-dessous pour définir un nouveau mot de passe :</p>
                    
                    <div style="text-align: center; margin: 30px 0;">
                        <a href="' . htmlspecialchars($resetLink) . '" class="btn">Réinitialiser mon mot de passe</a>
                    </div>
                    
                    <p><strong>Important :</strong></p>
                    <ul>
                        <li>Ce lien est valable pendant <strong>1 heure</strong></li>
                        <li>Si vous n\'avez pas demandé cette réinitialisation, ignorez cet email</li>
                        <li>Ne partagez jamais ce lien avec personne</li>
                    </ul>
                </div>
                <div class="footer">
                    <p>&copy; 2025 RELOOPS - Tous droits réservés</p>
                    <p>Fermer la boucle alimentaire, une annonce à la fois</p>
                </div>
            </div>
        </body>
        </html>';
        
        $mail->AltBody = "RELOOPS - Réinitialisation de mot de passe\n\nBonjour $name,\n\nPour réinitialiser votre mot de passe, cliquez sur ce lien:\n$resetLink\n\nCe lien est valable pendant 1 heure.\n\nSi vous n'avez pas demandé cette réinitialisation, ignorez cet email.\n\nRELOOPS";
        
        $mail->send();
        return true;
        
    } catch (Exception $e) {
        error_log("PHPMailer Error: " . $e->getMessage());
        return false;
    }
}
?>
