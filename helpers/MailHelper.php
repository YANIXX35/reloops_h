<?php
/**
 * Helper d'envoi d'emails
 * RELOOPS - Plateforme agroalimentaire anti-gaspillage
 */

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

class MailHelper {
    private $mailer;
    private $config;
    
    public function __construct() {
        $this->config = $this->getMailConfig();
        $this->initializeMailer();
    }
    
    /**
     * Obtenir la configuration email
     */
    private function getMailConfig() {
        // Configuration par défaut
        $config = [
            'host' => 'smtp.gmail.com',
            'port' => 587,
            'username' => 'reloops.platform@gmail.com',
            'password' => 'votre_mot_de_passe_app',
            'encryption' => PHPMailer::ENCRYPTION_STARTTLS,
            'from_email' => 'contact@reloops.com',
            'from_name' => 'RELOOPS',
            'reply_to' => 'support@reloops.com'
        ];
        
        // Essayer de charger depuis la base de données
        try {
            $db = Database::getInstance();
            $settings = [
                'mail_host' => $db->getSetting('mail_host'),
                'mail_port' => $db->getSetting('mail_port'),
                'mail_username' => $db->getSetting('mail_username'),
                'mail_password' => $db->getSetting('mail_password'),
                'mail_from_email' => $db->getSetting('mail_from_email'),
                'mail_from_name' => $db->getSetting('mail_from_name'),
                'mail_reply_to' => $db->getSetting('mail_reply_to')
            ];
            
            // Mettre à jour la configuration avec les valeurs de la base de données
            foreach ($settings as $key => $value) {
                if ($value !== null) {
                    $configKey = str_replace('mail_', '', $key);
                    $config[$configKey] = $value;
                }
            }
        } catch (Exception $e) {
            // Utiliser la configuration par défaut
        }
        
        return $config;
    }
    
    /**
     * Initialiser PHPMailer
     */
    private function initializeMailer() {
        $this->mailer = new PHPMailer(true);
        
        try {
            // Configuration du serveur SMTP
            $this->mailer->isSMTP();
            $this->mailer->Host = $this->config['host'];
            $this->mailer->SMTPAuth = true;
            $this->mailer->Username = $this->config['username'];
            $this->mailer->Password = $this->config['password'];
            $this->mailer->SMTPSecure = $this->config['encryption'];
            $this->mailer->Port = $this->config['port'];
            
            // Configuration de l'expéditeur
            $this->mailer->setFrom($this->config['from_email'], $this->config['from_name']);
            $this->mailer->addReplyTo($this->config['reply_to'], 'Support RELOOPS');
            
            // Configuration par défaut
            $this->mailer->CharSet = 'UTF-8';
            $this->mailer->isHTML(true);
            
        } catch (Exception $e) {
            error_log("Erreur d'initialisation PHPMailer: " . $e->getMessage());
        }
    }
    
    /**
     * Envoyer un email
     */
    public function sendEmail($to, $subject, $body, $attachments = []) {
        try {
            // Destinataire
            $this->mailer->addAddress($to);
            
            // Sujet
            $this->mailer->Subject = $subject;
            
            // Corps du message
            $this->mailer->Body = $body;
            $this->mailer->AltBody = $this->stripHtml($body);
            
            // Pièces jointes
            foreach ($attachments as $attachment) {
                if (is_array($attachment)) {
                    $this->mailer->addAttachment($attachment['path'], $attachment['name'] ?? '');
                } else {
                    $this->mailer->addAttachment($attachment);
                }
            }
            
            // Envoyer l'email
            $sent = $this->mailer->send();
            
            // Réinitialiser pour le prochain envoi
            $this->mailer->clearAddresses();
            $this->mailer->clearAttachments();
            
            return $sent;
            
        } catch (Exception $e) {
            error_log("Erreur d'envoi d'email: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Envoyer un email de vérification
     */
    public function sendVerificationEmail($userEmail, $userName, $verificationToken) {
        $verificationLink = "http://" . $_SERVER['HTTP_HOST'] . "/verify-email?token=" . urlencode($verificationToken);
        
        $subject = "Vérifiez votre adresse email - RELOOPS";
        
        $body = $this->getEmailTemplate('verification', [
            'user_name' => $userName,
            'verification_link' => $verificationLink,
            'expiration_hours' => 24
        ]);
        
        return $this->sendEmail($userEmail, $subject, $body);
    }
    
    /**
     * Envoyer un email de réinitialisation de mot de passe
     */
    public function sendPasswordResetEmail($userEmail, $userName, $resetToken) {
        $resetLink = "http://" . $_SERVER['HTTP_HOST'] . "/reset-password?token=" . urlencode($resetToken);
        
        $subject = "Réinitialisation de votre mot de passe - RELOOPS";
        
        $body = $this->getEmailTemplate('password_reset', [
            'user_name' => $userName,
            'reset_link' => $resetLink,
            'expiration_hours' => 1
        ]);
        
        return $this->sendEmail($userEmail, $subject, $body);
    }
    
    /**
     * Envoyer un email de bienvenue
     */
    public function sendWelcomeEmail($userEmail, $userName, $userRole) {
        $subject = "Bienvenue sur RELOOPS !";
        
        $body = $this->getEmailTemplate('welcome', [
            'user_name' => $userName,
            'user_role' => $this->getRoleDisplayName($userRole),
            'dashboard_link' => "http://" . $_SERVER['HTTP_HOST'] . "/dashboard"
        ]);
        
        return $this->sendEmail($userEmail, $subject, $body);
    }
    
    /**
     * Envoyer une notification de réservation (vendeur)
     */
    public function sendReservationNotification($sellerEmail, $sellerName, $productName, $quantity, $buyerName, $reservationId) {
        $subject = "Nouvelle réservation pour {$productName}";
        
        $body = $this->getEmailTemplate('reservation_seller', [
            'seller_name' => $sellerName,
            'product_name' => $productName,
            'quantity' => $quantity,
            'buyer_name' => $buyerName,
            'reservation_link' => "http://" . $_SERVER['HTTP_HOST'] . "/seller/reservations/{$reservationId}"
        ]);
        
        return $this->sendEmail($sellerEmail, $subject, $body);
    }
    
    /**
     * Envoyer une confirmation de réservation (acheteur)
     */
    public function sendReservationConfirmation($buyerEmail, $buyerName, $productName, $quantity, $totalPrice, $reservationId) {
        $subject = "Votre réservation pour {$productName}";
        
        $body = $this->getEmailTemplate('reservation_buyer', [
            'buyer_name' => $buyerName,
            'product_name' => $productName,
            'quantity' => $quantity,
            'total_price' => number_format($totalPrice, 2, ',', ' ') . ' €',
            'reservation_link' => "http://" . $_SERVER['HTTP_HOST'] . "/buyer/reservations/{$reservationId}",
            'payment_link' => "http://" . $_SERVER['HTTP_HOST'] . "/transactions/payment/{$reservationId}"
        ]);
        
        return $this->sendEmail($buyerEmail, $subject, $body);
    }
    
    /**
     * Envoyer une notification d'alerte
     */
    public function sendAlertNotification($userEmail, $userName, $productName, $reduction, $alertLink) {
        $subject = "🔥 Offre spéciale : {$productName} à -{$reduction}%";
        
        $body = $this->getEmailTemplate('alert_notification', [
            'user_name' => $userName,
            'product_name' => $productName,
            'reduction' => $reduction,
            'alert_link' => $alertLink
        ]);
        
        return $this->sendEmail($userEmail, $subject, $body);
    }
    
    /**
     * Envoyer une confirmation de paiement
     */
    public function sendPaymentConfirmation($userEmail, $userName, $productName, $amount, $transactionId) {
        $subject = "Paiement confirmé pour {$productName}";
        
        $body = $this->getEmailTemplate('payment_confirmation', [
            'user_name' => $userName,
            'product_name' => $productName,
            'amount' => number_format($amount, 2, ',', ' ') . ' €',
            'transaction_id' => $transactionId,
            'receipt_link' => "http://" . $_SERVER['HTTP_HOST'] . "/transactions/{$transactionId}"
        ]);
        
        return $this->sendEmail($userEmail, $subject, $body);
    }
    
    /**
     * Envoyer un email d'expiration de produit
     */
    public function sendProductExpirationAlert($sellerEmail, $sellerName, $productName, $daysUntilExpiration) {
        $urgency = $daysUntilExpiration <= 1 ? 'URGENT' : 'Rappel';
        $subject = "{$urgency} : {$productName} expire dans {$daysUntilExpiration} jour(s)";
        
        $body = $this->getEmailTemplate('product_expiration', [
            'seller_name' => $sellerName,
            'product_name' => $productName,
            'days_until_expiration' => $daysUntilExpiration,
            'urgency' => $urgency,
            'create_alert_link' => "http://" . $_SERVER['HTTP_HOST'] . "/alerts/create"
        ]);
        
        return $this->sendEmail($sellerEmail, $subject, $body);
    }
    
    /**
     * Envoyer une notification de suspension de compte
     */
    public function sendAccountSuspensionEmail($userEmail, $userName, $reason) {
        $subject = "Votre compte RELOOPS a été suspendu";
        
        $body = $this->getEmailTemplate('account_suspended', [
            'user_name' => $userName,
            'reason' => $reason,
            'support_email' => 'support@reloops.com'
        ]);
        
        return $this->sendEmail($userEmail, $subject, $body);
    }
    
    /**
     * Envoyer un email de réactivation de compte
     */
    public function sendAccountReactivationEmail($userEmail, $userName) {
        $subject = "Votre compte RELOOPS a été réactivé";
        
        $body = $this->getEmailTemplate('account_reactivated', [
            'user_name' => $userName,
            'login_link' => "http://" . $_SERVER['HTTP_HOST'] . "/login"
        ]);
        
        return $this->sendEmail($userEmail, $subject, $body);
    }
    
    /**
     * Envoyer un email de notification de message
     */
    public function sendNewMessageNotification($recipientEmail, $recipientName, $senderName, $productName, $messageLink) {
        $subject = "Nouveau message de {$senderName}";
        
        $body = $this->getEmailTemplate('new_message', [
            'recipient_name' => $recipientName,
            'sender_name' => $senderName,
            'product_name' => $productName,
            'message_link' => $messageLink
        ]);
        
        return $this->sendEmail($recipientEmail, $subject, $body);
    }
    
    /**
     * Envoyer un email de rapport hebdomadaire
     */
    public function sendWeeklyReport($userEmail, $userName, $stats) {
        $subject = "Votre rapport hebdomadaire RELOOPS";
        
        $body = $this->getEmailTemplate('weekly_report', [
            'user_name' => $userName,
            'stats' => $stats,
            'dashboard_link' => "http://" . $_SERVER['HTTP_HOST'] . "/dashboard"
        ]);
        
        return $this->sendEmail($userEmail, $subject, $body);
    }
    
    /**
     * Obtenir un template d'email
     */
    private function getEmailTemplate($template, $variables = []) {
        $templates = [
            'verification' => $this->getVerificationTemplate(),
            'password_reset' => $this->getPasswordResetTemplate(),
            'welcome' => $this->getWelcomeTemplate(),
            'reservation_seller' => $this->getReservationSellerTemplate(),
            'reservation_buyer' => $this->getReservationBuyerTemplate(),
            'alert_notification' => $this->getAlertNotificationTemplate(),
            'payment_confirmation' => $this->getPaymentConfirmationTemplate(),
            'product_expiration' => $this->getProductExpirationTemplate(),
            'account_suspended' => $this->getAccountSuspendedTemplate(),
            'account_reactivated' => $this->getAccountReactivatedTemplate(),
            'new_message' => $this->getNewMessageTemplate(),
            'weekly_report' => $this->getWeeklyReportTemplate()
        ];
        
        $template = $templates[$template] ?? $this->getDefaultTemplate();
        
        // Remplacer les variables
        foreach ($variables as $key => $value) {
            $template = str_replace('{{' . $key . '}}', $value, $template);
        }
        
        return $template;
    }
    
    /**
     * Template de vérification d'email
     */
    private function getVerificationTemplate() {
        return '
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset="UTF-8">
            <title>Vérification email - RELOOPS</title>
            <style>
                body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
                .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                .header { background: #a8d455; color: white; padding: 20px; text-align: center; }
                .content { padding: 20px; background: #f9f9f9; }
                .button { display: inline-block; background: #4a7c2f; color: white; padding: 12px 24px; text-decoration: none; border-radius: 4px; margin: 20px 0; }
                .footer { text-align: center; padding: 20px; font-size: 12px; color: #666; }
            </style>
        </head>
        <body>
            <div class="container">
                <div class="header">
                    <h1>🌱 RELOOPS</h1>
                    <p>Vérifiez votre adresse email</p>
                </div>
                <div class="content">
                    <h2>Bonjour {{user_name}},</h2>
                    <p>Merci de vous être inscrit sur RELOOPS ! Pour activer votre compte, veuillez cliquer sur le bouton ci-dessous :</p>
                    <div style="text-align: center;">
                        <a href="{{verification_link}}" class="button">Vérifier mon email</a>
                    </div>
                    <p>Ou copiez-collez ce lien dans votre navigateur :</p>
                    <p style="word-break: break-all; background: #eee; padding: 10px; border-radius: 4px;">{{verification_link}}</p>
                    <p><strong>Important :</strong> Ce lien expirera dans {{expiration_hours}} heures.</p>
                    <p>Si vous n\'avez pas créé de compte sur RELOOPS, vous pouvez ignorer cet email.</p>
                </div>
                <div class="footer">
                    <p>&copy; 2025 RELOOPS - Plateforme agroalimentaire anti-gaspillage</p>
                    <p>Cet email a été envoyé automatiquement, merci de ne pas y répondre.</p>
                </div>
            </div>
        </body>
        </html>';
    }
    
    /**
     * Template de réinitialisation de mot de passe
     */
    private function getPasswordResetTemplate() {
        return '
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset="UTF-8">
            <title>Réinitialisation mot de passe - RELOOPS</title>
            <style>
                body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
                .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                .header { background: #f5a623; color: white; padding: 20px; text-align: center; }
                .content { padding: 20px; background: #f9f9f9; }
                .button { display: inline-block; background: #c4622d; color: white; padding: 12px 24px; text-decoration: none; border-radius: 4px; margin: 20px 0; }
                .footer { text-align: center; padding: 20px; font-size: 12px; color: #666; }
            </style>
        </head>
        <body>
            <div class="container">
                <div class="header">
                    <h1>🔐 RELOOPS</h1>
                    <p>Réinitialisation de mot de passe</p>
                </div>
                <div class="content">
                    <h2>Bonjour {{user_name}},</h2>
                    <p>Vous avez demandé la réinitialisation de votre mot de passe. Pour continuer, veuillez cliquer sur le bouton ci-dessous :</p>
                    <div style="text-align: center;">
                        <a href="{{reset_link}}" class="button">Réinitialiser mon mot de passe</a>
                    </div>
                    <p>Ou copiez-collez ce lien dans votre navigateur :</p>
                    <p style="word-break: break-all; background: #eee; padding: 10px; border-radius: 4px;">{{reset_link}}</p>
                    <p><strong>Important :</strong> Ce lien expirera dans {{expiration_hours}} heure.</p>
                    <p>Si vous n\'avez pas demandé cette réinitialisation, vous pouvez ignorer cet email.</p>
                </div>
                <div class="footer">
                    <p>&copy; 2025 RELOOPS - Plateforme agroalimentaire anti-gaspillage</p>
                    <p>Cet email a été envoyé automatiquement, merci de ne pas y répondre.</p>
                </div>
            </div>
        </body>
        </html>';
    }
    
    /**
     * Template de bienvenue
     */
    private function getWelcomeTemplate() {
        return '
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset="UTF-8">
            <title>Bienvenue sur RELOOPS</title>
            <style>
                body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
                .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                .header { background: #a8d455; color: white; padding: 20px; text-align: center; }
                .content { padding: 20px; background: #f9f9f9; }
                .button { display: inline-block; background: #4a7c2f; color: white; padding: 12px 24px; text-decoration: none; border-radius: 4px; margin: 20px 0; }
                .footer { text-align: center; padding: 20px; font-size: 12px; color: #666; }
            </style>
        </head>
        <body>
            <div class="container">
                <div class="header">
                    <h1>🎉 RELOOPS</h1>
                    <p>Bienvenue !</p>
                </div>
                <div class="content">
                    <h2>Bonjour {{user_name}},</h2>
                    <p>Bienvenue sur RELOOPS ! Nous sommes ravis de vous accueillir en tant que {{user_role}}.</p>
                    <p>RELOOPS est la plateforme qui connecte vendeurs et acheteurs pour lutter contre le gaspillage alimentaire.</p>
                    <div style="text-align: center;">
                        <a href="{{dashboard_link}}" class="button">Accéder à mon tableau de bord</a>
                    </div>
                    <p>Commencez dès maintenant à :</p>
                    <ul>
                        <li>🌱 Lister vos produits (pour les vendeurs)</li>
                        <li>🛍️ Découvrir des offres exceptionnelles (pour les acheteurs)</li>
                        <li>🤝 Contribuer à réduire le gaspillage alimentaire</li>
                    </ul>
                </div>
                <div class="footer">
                    <p>&copy; 2025 RELOOPS - Plateforme agroalimentaire anti-gaspillage</p>
                    <p>Bienvenue dans la communauté RELOOPS !</p>
                </div>
            </div>
        </body>
        </html>';
    }
    
    /**
     * Template par défaut
     */
    private function getDefaultTemplate() {
        return '
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset="UTF-8">
            <title>RELOOPS</title>
            <style>
                body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
                .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                .header { background: #a8d455; color: white; padding: 20px; text-align: center; }
                .content { padding: 20px; background: #f9f9f9; }
                .footer { text-align: center; padding: 20px; font-size: 12px; color: #666; }
            </style>
        </head>
        <body>
            <div class="container">
                <div class="header">
                    <h1>🌱 RELOOPS</h1>
                </div>
                <div class="content">
                    <p>Ceci est un email de RELOOPS.</p>
                </div>
                <div class="footer">
                    <p>&copy; 2025 RELOOPS - Plateforme agroalimentaire anti-gaspillage</p>
                </div>
            </div>
        </body>
        </html>';
    }
    
    /**
     * Obtenir le nom d'affichage d'un rôle
     */
    private function getRoleDisplayName($role) {
        $roleNames = [
            'admin' => 'Administrateur',
            'agriculteur' => 'Agriculteur',
            'commercial' => 'Commercial',
            'transformateur' => 'Transformateur',
            'consommateur' => 'Consommateur'
        ];
        
        return $roleNames[$role] ?? 'Utilisateur';
    }
    
    /**
     * Supprimer les balises HTML
     */
    private function stripHtml($html) {
        return strip_tags($html);
    }
    
    /**
     * Envoyer un email en masse
     */
    public function sendBulkEmail($recipients, $subject, $body, $delay = 1) {
        $results = ['success' => 0, 'failed' => 0, 'errors' => []];
        
        foreach ($recipients as $recipient) {
            try {
                $sent = $this->sendEmail($recipient, $subject, $body);
                
                if ($sent) {
                    $results['success']++;
                } else {
                    $results['failed']++;
                    $results['errors'][] = "Échec d'envoi à : {$recipient}";
                }
                
                // Délai pour éviter de surcharger le serveur SMTP
                if ($delay > 0) {
                    sleep($delay);
                }
                
            } catch (Exception $e) {
                $results['failed']++;
                $results['errors'][] = "Erreur pour {$recipient}: " . $e->getMessage();
            }
        }
        
        return $results;
    }
    
    /**
     * Tester la configuration email
     */
    public function testConfiguration() {
        try {
            $testEmail = 'test@example.com';
            $subject = 'Test de configuration RELOOPS';
            $body = $this->getDefaultTemplate();
            
            return $this->sendEmail($testEmail, $subject, $body);
            
        } catch (Exception $e) {
            error_log("Test de configuration email échoué: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Obtenir les informations de débogage
     */
    public function getDebugInfo() {
        return [
            'host' => $this->config['host'],
            'port' => $this->config['port'],
            'username' => $this->config['username'],
            'encryption' => $this->config['encryption'],
            'from_email' => $this->config['from_email'],
            'phpmailer_version' => PHPMailer::VERSION,
            'php_version' => PHP_VERSION
        ];
    }
}
