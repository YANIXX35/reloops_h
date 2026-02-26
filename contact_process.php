<?php
/**
 * Traitement du formulaire de contact - RELOOPS
 * contact_process.php
 */

session_start();

// Vérification CSRF
if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
    header('Location: index.php?page=contact&error=' . urlencode('Token de sécurité invalide. Veuillez réessayer.'));
    exit;
}

// Récupération et validation des données
$name = trim($_POST['name'] ?? '');
$email = trim($_POST['email'] ?? '');
$phone = trim($_POST['phone'] ?? '');
$subject = trim($_POST['subject'] ?? '');
$message = trim($_POST['message'] ?? '');

// Validation des champs obligatoires
if (empty($name) || empty($email) || empty($subject) || empty($message)) {
    header('Location: index.php?page=contact&error=' . urlencode('Tous les champs obligatoires doivent être remplis.'));
    exit;
}

// Validation de l'email
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    header('Location: index.php?page=contact&error=' . urlencode('Adresse email invalide.'));
    exit;
}

// Validation du téléphone (optionnel)
if (!empty($phone) && !preg_match('/^[\+]?[0-9\s\-\(\)]+$/', $phone)) {
    header('Location: index.php?page=contact&error=' . urlencode('Format de numéro de téléphone invalide.'));
    exit;
}

// Protection contre XSS
$name = htmlspecialchars($name, ENT_QUOTES, 'UTF-8');
$email = htmlspecialchars($email, ENT_QUOTES, 'UTF-8');
$phone = htmlspecialchars($phone, ENT_QUOTES, 'UTF-8');
$subject = htmlspecialchars($subject, ENT_QUOTES, 'UTF-8');
$message = htmlspecialchars($message, ENT_QUOTES, 'UTF-8');

// Validation de la longueur
if (strlen($name) > 100 || strlen($email) > 100 || strlen($phone) > 30 || strlen($subject) > 100 || strlen($message) > 2000) {
    header('Location: index.php?page=contact&error=' . urlencode('Certains champs sont trop longs.'));
    exit;
}

try {
    // Envoi de l'email via PHPMailer
    require_once __DIR__ . '/config/mail.php';
    
    $mail = new PHPMailer(true);
    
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
    $mail->addAddress('kyliyanisse@gmail.com', 'RELOOPS Support');
    $mail->addReplyTo($email, $name);
    
    // Contenu de l'email
    $mail->isHTML(true);
    $mail->Subject = 'RELOOPS - Nouveau message de contact';
    $mail->CharSet = 'UTF-8';
    
    // Sujet lisible
    $subject_readable = match($subject) {
        'information' => 'Demande d\'information',
        'inscription' => 'Problème d\'inscription',
        'partenariat' => 'Proposition de partenariat',
        'technique' => 'Problème technique',
        'autre' => 'Autre',
        default => $subject
    };
    
    $mail->Body = '
    <!DOCTYPE html>
    <html>
    <head>
        <meta charset="UTF-8">
        <title>RELOOPS - Nouveau message de contact</title>
        <style>
            body { font-family: Arial, sans-serif; background: #f5f0e8; margin: 0; padding: 20px; }
            .container { max-width: 700px; margin: 0 auto; background: white; border-radius: 15px; overflow: hidden; box-shadow: 0 10px 30px rgba(0,0,0,0.1); }
            .header { background: linear-gradient(135deg, #a8d455, #4a7c2f); color: white; padding: 30px; text-align: center; }
            .header h1 { margin: 0; font-size: 2rem; }
            .content { padding: 40px 30px; }
            .info-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 20px; margin-bottom: 30px; }
            .info-item { background: #f8f9fa; padding: 20px; border-radius: 10px; }
            .info-label { font-weight: bold; color: #4a7c2f; margin-bottom: 5px; }
            .info-value { color: #1a1208; margin: 0; }
            .message-box { background: #f8f9fa; border-left: 4px solid #a8d455; padding: 20px; border-radius: 0 10px 10px 0; }
            .footer { background: #f8f9fa; padding: 20px; text-align: center; color: #666; font-size: 0.9rem; }
        </style>
    </head>
    <body>
        <div class="container">
            <div class="header">
                <h1><i class="fas fa-leaf"></i> RELOOPS</h1>
                <p>Nouveau message de contact</p>
            </div>
            <div class="content">
                <h2>Informations du contact</h2>
                <div class="info-grid">
                    <div class="info-item">
                        <div class="info-label">Nom complet</div>
                        <div class="info-value">' . htmlspecialchars($name) . '</div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Email</div>
                        <div class="info-value">' . htmlspecialchars($email) . '</div>
                    </div>';
    
    if (!empty($phone)) {
        $mail->Body .= '
                    <div class="info-item">
                        <div class="info-label">Téléphone</div>
                        <div class="info-value">' . htmlspecialchars($phone) . '</div>
                    </div>';
    }
    
    $mail->Body .= '
                    <div class="info-item">
                        <div class="info-label">Sujet</div>
                        <div class="info-value">' . htmlspecialchars($subject_readable) . '</div>
                    </div>
                </div>
                
                <h3>Message</h3>
                <div class="message-box">
                    <p style="margin: 0; line-height: 1.6; white-space: pre-wrap;">' . htmlspecialchars($message) . '</p>
                </div>
                
                <div style="margin-top: 30px; padding: 20px; background: #fff3cd; border-radius: 10px;">
                    <p style="margin: 0; color: #856404;">
                        <strong>Date d\'envoi :</strong> ' . date('d/m/Y H:i:s') . '<br>
                        <strong>IP de l\'expéditeur :</strong> ' . ($_SERVER['REMOTE_ADDR'] ?? 'Inconnue') . '
                    </p>
                </div>
            </div>
            <div class="footer">
                <p>&copy; 2025 RELOOPS - Tous droits réservés</p>
                <p>Fermer la boucle alimentaire, une annonce à la fois</p>
            </div>
        </div>
    </body>
    </html>';
    
    // Version texte
    $mail->AltBody = "RELOOPS - Nouveau message de contact\n\n";
    $mail->AltBody .= "Nom : $name\n";
    $mail->AltBody .= "Email : $email\n";
    if (!empty($phone)) {
        $mail->AltBody .= "Téléphone : $phone\n";
    }
    $mail->AltBody .= "Sujet : $subject_readable\n\n";
    $mail->AltBody .= "Message :\n$message\n\n";
    $mail->AltBody .= "Date : " . date('d/m/Y H:i:s') . "\n";
    $mail->AltBody .= "IP : " . ($_SERVER['REMOTE_ADDR'] ?? 'Inconnue') . "\n";
    
    // Envoyer l'email
    $mail->send();
    
    // Log de succès
    error_log("Contact email sent successfully from: $email");
    
    // Redirection vers la page de contact avec succès
    header('Location: index.php?page=contact&success=1');
    exit;
    
} catch (Exception $e) {
    // Log d'erreur détaillé
    error_log("Contact email error: " . $e->getMessage());
    error_log("SMTP Error: " . $mail->ErrorInfo);
    
    // Redirection vers la page de contact avec erreur
    header('Location: index.php?page=contact&error=' . urlencode('Erreur lors de l\'envoi de l\'email. Veuillez réessayer.'));
    exit;
}
?>
