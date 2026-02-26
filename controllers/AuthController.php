<?php
/**
 * Contrôleur Auth - Gestion de l'authentification
 * RELOOPS - Plateforme agroalimentaire anti-gaspillage
 */

require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../helpers/MailHelper.php';
require_once __DIR__ . '/../helpers/SecurityHelper.php';

class AuthController {
    private $userModel;
    private $mailHelper;
    private $securityHelper;
    
    public function __construct() {
        $this->userModel = new User();
        $this->mailHelper = new MailHelper();
        $this->securityHelper = new SecurityHelper();
    }
    
    /**
     * Afficher la page d'inscription
     */
    public function showRegister() {
        // Si l'utilisateur est déjà connecté, rediriger vers le dashboard
        if ($this->isLoggedIn()) {
            $this->redirect('/dashboard');
        }
        
        // Générer un token CSRF
        $csrfToken = $this->securityHelper->generateCSRFToken();
        
        // Inclure la vue d'inscription
        include __DIR__ . '/../views/auth/register.php';
    }
    
    /**
     * Traiter l'inscription
     */
    public function register() {
        // Vérifier la méthode HTTP
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('/register');
        }
        
        // Valider le token CSRF
        if (!$this->securityHelper->validateCSRFToken($_POST['csrf_token'])) {
            $_SESSION['error'] = "Erreur de sécurité. Veuillez réessayer.";
            $this->redirect('/register');
        }
        
        try {
            // Validation des données
            $data = $this->validateRegistrationData();
            
            // Créer l'utilisateur
            $userId = $this->userModel->create($data);
            
            // Envoyer l'email de vérification
            $verificationSent = $this->sendVerificationEmail($data['email'], $data['email_verification_token']);
            
            // Message de succès
            $_SESSION['success'] = "Inscription réussie ! Un email de vérification a été envoyé à " . htmlspecialchars($data['email']);
            
            // Rediriger vers la page de connexion
            $this->redirect('/login');
            
        } catch (Exception $e) {
            $_SESSION['error'] = $e->getMessage();
            $_SESSION['old_input'] = $_POST;
            $this->redirect('/register');
        }
    }
    
    /**
     * Afficher la page de connexion
     */
    public function showLogin() {
        // Si l'utilisateur est déjà connecté, rediriger vers le dashboard
        if ($this->isLoggedIn()) {
            $this->redirect('/dashboard');
        }
        
        // Générer un token CSRF
        $csrfToken = $this->securityHelper->generateCSRFToken();
        
        // Inclure la vue de connexion
        include __DIR__ . '/../views/auth/login.php';
    }
    
    /**
     * Traiter la connexion
     */
    public function login() {
        // Vérifier la méthode HTTP
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('/login');
        }
        
        // Valider le token CSRF
        if (!$this->securityHelper->validateCSRFToken($_POST['csrf_token'])) {
            $_SESSION['error'] = "Erreur de sécurité. Veuillez réessayer.";
            $this->redirect('/login');
        }
        
        try {
            // Validation des données
            $email = $this->validateEmail($_POST['email'] ?? '');
            $password = $_POST['password'] ?? '';
            
            if (empty($password)) {
                throw new Exception("Le mot de passe est obligatoire");
            }
            
            // Authentification
            $user = $this->userModel->authenticate($email, $password);
            
            if (!$user) {
                throw new Exception("Email ou mot de passe incorrect");
            }
            
            // Créer la session
            $this->createUserSession($user);
            
            // Régénérer l'ID de session pour la sécurité
            session_regenerate_id(true);
            
            // Message de bienvenue
            $_SESSION['success'] = "Bienvenue " . htmlspecialchars($user['name']) . " !";
            
            // Rediriger selon le rôle
            $this->redirectToDashboard($user['role']);
            
        } catch (Exception $e) {
            $_SESSION['error'] = $e->getMessage();
            $_SESSION['old_input'] = ['email' => $_POST['email'] ?? ''];
            $this->redirect('/login');
        }
    }
    
    /**
     * Traiter la déconnexion
     */
    public function logout() {
        // Détruire la session
        session_unset();
        session_destroy();
        
        // Supprimer le cookie de session
        if (ini_get("session.use_cookies")) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000,
                $params["path"], $params["domain"],
                $params["secure"], $params["httponly"]
            );
        }
        
        // Message de déconnexion
        $_SESSION['success'] = "Vous avez été déconnecté avec succès.";
        
        // Rediriger vers l'accueil
        $this->redirect('/');
    }
    
    /**
     * Vérifier l'email
     */
    public function verifyEmail() {
        $token = $_GET['token'] ?? '';
        
        if (empty($token)) {
            $_SESSION['error'] = "Token de vérification invalide.";
            $this->redirect('/login');
        }
        
        try {
            $verified = $this->userModel->verifyEmail($token);
            
            if ($verified) {
                $_SESSION['success'] = "Votre email a été vérifié avec succès ! Vous pouvez maintenant vous connecter.";
            } else {
                $_SESSION['error'] = "Token de vérification invalide ou expiré.";
            }
            
        } catch (Exception $e) {
            $_SESSION['error'] = "Une erreur est survenue lors de la vérification de l'email.";
        }
        
        $this->redirect('/login');
    }
    
    /**
     * Afficher la page de mot de passe oublié
     */
    public function showForgotPassword() {
        if ($this->isLoggedIn()) {
            $this->redirect('/dashboard');
        }
        
        $csrfToken = $this->securityHelper->generateCSRFToken();
        include __DIR__ . '/../views/auth/forgot_password.php';
    }
    
    /**
     * Traiter la demande de réinitialisation de mot de passe
     */
    public function forgotPassword() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('/forgot-password');
        }
        
        if (!$this->securityHelper->validateCSRFToken($_POST['csrf_token'])) {
            $_SESSION['error'] = "Erreur de sécurité. Veuillez réessayer.";
            $this->redirect('/forgot-password');
        }
        
        try {
            $email = $this->validateEmail($_POST['email'] ?? '');
            
            // Vérifier si l'utilisateur existe
            $user = $this->userModel->getByEmail($email);
            if (!$user) {
                // Pour des raisons de sécurité, ne pas révéler si l'email existe
                $_SESSION['success'] = "Si cet email existe dans notre base de données, un lien de réinitialisation a été envoyé.";
                $this->redirect('/forgot-password');
            }
            
            // Générer le token de réinitialisation
            $token = $this->userModel->generatePasswordResetToken($email);
            
            if ($token) {
                // Envoyer l'email de réinitialisation
                $resetSent = $this->sendPasswordResetEmail($email, $token);
                
                if ($resetSent) {
                    $_SESSION['success'] = "Un lien de réinitialisation a été envoyé à votre email.";
                } else {
                    $_SESSION['error'] = "Erreur lors de l'envoi de l'email. Veuillez réessayer.";
                }
            } else {
                $_SESSION['error'] = "Erreur lors de la génération du token de réinitialisation.";
            }
            
        } catch (Exception $e) {
            $_SESSION['error'] = $e->getMessage();
        }
        
        $this->redirect('/forgot-password');
    }
    
    /**
     * Afficher la page de réinitialisation de mot de passe
     */
    public function showResetPassword() {
        $token = $_GET['token'] ?? '';
        
        if (empty($token)) {
            $_SESSION['error'] = "Token de réinitialisation invalide.";
            $this->redirect('/forgot-password');
        }
        
        // Vérifier si le token est valide
        $sql = "SELECT id FROM users WHERE password_reset_token = ? AND password_reset_expires > NOW()";
        $db = Database::getInstance();
        $result = $db->queryOne($sql, [$token]);
        
        if (!$result) {
            $_SESSION['error'] = "Token de réinitialisation invalide ou expiré.";
            $this->redirect('/forgot-password');
        }
        
        $csrfToken = $this->securityHelper->generateCSRFToken();
        include __DIR__ . '/../views/auth/reset_password.php';
    }
    
    /**
     * Traiter la réinitialisation de mot de passe
     */
    public function resetPassword() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('/forgot-password');
        }
        
        if (!$this->securityHelper->validateCSRFToken($_POST['csrf_token'])) {
            $_SESSION['error'] = "Erreur de sécurité. Veuillez réessayer.";
            $this->redirect('/forgot-password');
        }
        
        try {
            $token = $_POST['token'] ?? '';
            $password = $_POST['password'] ?? '';
            $passwordConfirm = $_POST['password_confirm'] ?? '';
            
            if (empty($token)) {
                throw new Exception("Token de réinitialisation manquant.");
            }
            
            if (empty($password)) {
                throw new Exception("Le mot de passe est obligatoire.");
            }
            
            if (strlen($password) < 8) {
                throw new Exception("Le mot de passe doit contenir au moins 8 caractères.");
            }
            
            if ($password !== $passwordConfirm) {
                throw new Exception("Les mots de passe ne correspondent pas.");
            }
            
            // Réinitialiser le mot de passe
            $reset = $this->userModel->resetPassword($token, $password);
            
            if ($reset) {
                $_SESSION['success'] = "Votre mot de passe a été réinitialisé avec succès. Vous pouvez maintenant vous connecter.";
                $this->redirect('/login');
            } else {
                throw new Exception("Token de réinitialisation invalide ou expiré.");
            }
            
        } catch (Exception $e) {
            $_SESSION['error'] = $e->getMessage();
            $_SESSION['old_input'] = ['token' => $_POST['token'] ?? ''];
            $this->redirect('/reset-password?token=' . urlencode($_POST['token'] ?? ''));
        }
    }
    
    /**
     * Valider les données d'inscription
     */
    private function validateRegistrationData() {
        $data = [];
        
        // Nom
        $data['name'] = trim($_POST['name'] ?? '');
        if (empty($data['name']) || strlen($data['name']) < 2) {
            throw new Exception("Le nom doit contenir au moins 2 caractères.");
        }
        
        // Email
        $data['email'] = $this->validateEmail($_POST['email'] ?? '');
        
        // Mot de passe
        $password = $_POST['password'] ?? '';
        $passwordConfirm = $_POST['password_confirm'] ?? '';
        
        if (empty($password)) {
            throw new Exception("Le mot de passe est obligatoire.");
        }
        
        if (strlen($password) < 8) {
            throw new Exception("Le mot de passe doit contenir au moins 8 caractères.");
        }
        
        if (!preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d).+$/', $password)) {
            throw new Exception("Le mot de passe doit contenir au moins une majuscule, une minuscule et un chiffre.");
        }
        
        if ($password !== $passwordConfirm) {
            throw new Exception("Les mots de passe ne correspondent pas.");
        }
        
        $data['password'] = $password;
        
        // Rôle
        $validRoles = ['agriculteur', 'commercial', 'transformateur', 'consommateur'];
        $data['role'] = $_POST['role'] ?? '';
        
        if (!in_array($data['role'], $validRoles)) {
            throw new Exception("Rôle invalide.");
        }
        
        // Téléphone (optionnel)
        $data['phone'] = trim($_POST['phone'] ?? '');
        if (!empty($data['phone']) && !preg_match('/^[0-9\+\-\s\(\)]+$/', $data['phone'])) {
            throw new Exception("Numéro de téléphone invalide.");
        }
        
        // Adresse (optionnelle)
        $data['address'] = trim($_POST['address'] ?? '');
        
        // Acceptation des conditions
        if (!isset($_POST['terms']) || $_POST['terms'] !== '1') {
            throw new Exception("Vous devez accepter les conditions d'utilisation.");
        }
        
        return $data;
    }
    
    /**
     * Valider un email
     */
    private function validateEmail($email) {
        $email = trim(strtolower($email));
        
        if (empty($email)) {
            throw new Exception("L'email est obligatoire.");
        }
        
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new Exception("Format d'email invalide.");
        }
        
        return $email;
    }
    
    /**
     * Envoyer l'email de vérification
     */
    private function sendVerificationEmail($email, $token) {
        $subject = "Vérification de votre compte RELOOPS";
        $verificationLink = "http://" . $_SERVER['HTTP_HOST'] . "/verify-email?token=" . urlencode($token);
        
        $message = "
        <h2>Bienvenue sur RELOOPS !</h2>
        <p>Merci de vous être inscrit sur notre plateforme agroalimentaire anti-gaspillage.</p>
        <p>Pour activer votre compte, veuillez cliquer sur le lien ci-dessous :</p>
        <p><a href='{$verificationLink}'>Vérifier mon email</a></p>
        <p>Ou copiez-collez ce lien dans votre navigateur :</p>
        <p>{$verificationLink}</p>
        <p>Ce lien expirera dans 24 heures.</p>
        <p>À bientôt sur RELOOPS !</p>
        ";
        
        return $this->mailHelper->sendEmail($email, $subject, $message);
    }
    
    /**
     * Envoyer l'email de réinitialisation de mot de passe
     */
    private function sendPasswordResetEmail($email, $token) {
        $subject = "Réinitialisation de votre mot de passe RELOOPS";
        $resetLink = "http://" . $_SERVER['HTTP_HOST'] . "/reset-password?token=" . urlencode($token);
        
        $message = "
        <h2>Réinitialisation de mot de passe</h2>
        <p>Vous avez demandé la réinitialisation de votre mot de passe sur RELOOPS.</p>
        <p>Pour réinitialiser votre mot de passe, veuillez cliquer sur le lien ci-dessous :</p>
        <p><a href='{$resetLink}'>Réinitialiser mon mot de passe</a></p>
        <p>Ou copiez-collez ce lien dans votre navigateur :</p>
        <p>{$resetLink}</p>
        <p>Ce lien expirera dans 1 heure.</p>
        <p>Si vous n'avez pas demandé cette réinitialisation, vous pouvez ignorer cet email.</p>
        ";
        
        return $this->mailHelper->sendEmail($email, $subject, $message);
    }
    
    /**
     * Créer la session utilisateur
     */
    private function createUserSession($user) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_email'] = $user['email'];
        $_SESSION['user_name'] = $user['name'];
        $_SESSION['user_role'] = $user['role'];
        $_SESSION['logged_in'] = true;
        $_SESSION['last_activity'] = time();
    }
    
    /**
     * Vérifier si l'utilisateur est connecté
     */
    private function isLoggedIn() {
        return isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true;
    }
    
    /**
     * Rediriger selon le rôle de l'utilisateur
     */
    private function redirectToDashboard($role) {
        switch ($role) {
            case 'admin':
                $this->redirect('/admin/dashboard');
                break;
            case 'agriculteur':
            case 'commercial':
                $this->redirect('/seller/dashboard');
                break;
            case 'transformateur':
                $this->redirect('/transformer/dashboard');
                break;
            case 'consommateur':
            default:
                $this->redirect('/buyer/dashboard');
                break;
        }
    }
    
    /**
     * Redirection simple
     */
    private function redirect($path) {
        header("Location: " . $path);
        exit;
    }
    
    /**
     * Vérifier l'activité de la session (timeout)
     */
    public function checkSessionTimeout() {
        if ($this->isLoggedIn()) {
            $timeout = 3600; // 1 heure
            if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity']) > $timeout) {
                $this->logout();
            }
            $_SESSION['last_activity'] = time();
        }
    }
    
    /**
     * Rafraîchir la session (pour les requêtes AJAX)
     */
    public function refreshSession() {
        if ($this->isLoggedIn()) {
            $_SESSION['last_activity'] = time();
            return ['success' => true, 'message' => 'Session rafraîchie'];
        }
        return ['success' => false, 'message' => 'Session expirée'];
    }
}
