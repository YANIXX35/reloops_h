<?php
/**
 * Middleware d'authentification
 * RELOOPS - Plateforme agroalimentaire anti-gaspillage
 */

class AuthMiddleware {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance();
    }
    
    /**
     * Vérifier si l'utilisateur est authentifié
     */
    public function check() {
        // Démarrer la session si non démarrée
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        // Vérifier si l'utilisateur est connecté
        if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
            return false;
        }
        
        // Vérifier le timeout de session
        $timeout = 3600; // 1 heure
        if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity']) > $timeout) {
            $this->logout();
            return false;
        }
        
        // Mettre à jour le temps d'activité
        $_SESSION['last_activity'] = time();
        
        // Vérifier que l'utilisateur existe toujours et est actif
        $user = $this->db->queryOne(
            "SELECT id, status, email_verified FROM users WHERE id = ?",
            [$_SESSION['user_id']]
        );
        
        if (!$user || $user['status'] !== 'active') {
            $this->logout();
            return false;
        }
        
        // Vérifier si l'email est vérifié (sauf pour les admins)
        if ($_SESSION['user_role'] !== 'admin' && !$user['email_verified']) {
            $_SESSION['error'] = "Veuillez vérifier votre email avant de continuer.";
            $this->logout();
            return false;
        }
        
        return true;
    }
    
    /**
     * Exiger l'authentification
     */
    public function require() {
        if (!$this->check()) {
            $_SESSION['error'] = "Vous devez être connecté pour accéder à cette page.";
            $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'];
            $this->redirectToLogin();
        }
    }
    
    /**
     * Exiger un rôle spécifique
     */
    public function requireRole($requiredRole) {
        $this->require();
        
        if ($_SESSION['user_role'] !== $requiredRole) {
            $_SESSION['error'] = "Accès non autorisé. Rôle requis : " . $requiredRole;
            $this->redirectToDashboard();
        }
    }
    
    /**
     * Exiger un ou plusieurs rôles
     */
    public function requireRoles($allowedRoles) {
        $this->require();
        
        if (!is_array($allowedRoles)) {
            $allowedRoles = [$allowedRoles];
        }
        
        if (!in_array($_SESSION['user_role'], $allowedRoles)) {
            $_SESSION['error'] = "Accès non autorisé.";
            $this->redirectToDashboard();
        }
    }
    
    /**
     * Exiger le rôle administrateur
     */
    public function requireAdmin() {
        $this->requireRole('admin');
    }
    
    /**
     * Exiger le rôle vendeur (agriculteur, commercial, transformateur)
     */
    public function requireSeller() {
        $this->requireRoles(['agriculteur', 'commercial', 'transformateur']);
    }
    
    /**
     * Exiger le rôle acheteur (consommateur)
     */
    public function requireBuyer() {
        $this->requireRole('consommateur');
    }
    
    /**
     * Vérifier si l'utilisateur peut accéder à une ressource spécifique
     */
    public function canAccess($resourceType, $resourceId) {
        if (!$this->check()) {
            return false;
        }
        
        $userId = $_SESSION['user_id'];
        $userRole = $_SESSION['user_role'];
        
        // Les admins peuvent tout accéder
        if ($userRole === 'admin') {
            return true;
        }
        
        switch ($resourceType) {
            case 'product':
                return $this->canAccessProduct($resourceId, $userId, $userRole);
                
            case 'reservation':
                return $this->canAccessReservation($resourceId, $userId, $userRole);
                
            case 'transaction':
                return $this->canAccessTransaction($resourceId, $userId, $userRole);
                
            case 'alert':
                return $this->canAccessAlert($resourceId, $userId, $userRole);
                
            default:
                return false;
        }
    }
    
    /**
     * Vérifier l'accès à un produit
     */
    private function canAccessProduct($productId, $userId, $userRole) {
        $product = $this->db->queryOne(
            "SELECT user_id, status FROM products WHERE id = ?",
            [$productId]
        );
        
        if (!$product) {
            return false;
        }
        
        // Le propriétaire peut accéder
        if ($product['user_id'] == $userId) {
            return true;
        }
        
        // Les acheteurs peuvent voir les produits disponibles
        if ($userRole === 'consommateur' && $product['status'] === 'available') {
            return true;
        }
        
        return false;
    }
    
    /**
     * Vérifier l'accès à une réservation
     */
    private function canAccessReservation($reservationId, $userId, $userRole) {
        $reservation = $this->db->queryOne(
            "SELECT r.buyer_id, p.user_id as seller_id 
             FROM reservations r 
             JOIN products p ON r.product_id = p.id 
             WHERE r.id = ?",
            [$reservationId]
        );
        
        if (!$reservation) {
            return false;
        }
        
        // L'acheteur ou le vendeur peut accéder
        return $reservation['buyer_id'] == $userId || $reservation['seller_id'] == $userId;
    }
    
    /**
     * Vérifier l'accès à une transaction
     */
    private function canAccessTransaction($transactionId, $userId, $userRole) {
        $transaction = $this->db->queryOne(
            "SELECT r.buyer_id, p.user_id as seller_id 
             FROM transactions t 
             JOIN reservations r ON t.reservation_id = r.id 
             JOIN products p ON r.product_id = p.id 
             WHERE t.id = ?",
            [$transactionId]
        );
        
        if (!$transaction) {
            return false;
        }
        
        // L'acheteur ou le vendeur peut accéder
        return $transaction['buyer_id'] == $userId || $transaction['seller_id'] == $userId;
    }
    
    /**
     * Vérifier l'accès à une alerte
     */
    private function canAccessAlert($alertId, $userId, $userRole) {
        $alert = $this->db->queryOne(
            "SELECT p.user_id as seller_id 
             FROM alerts a 
             JOIN products p ON a.product_id = p.id 
             WHERE a.id = ?",
            [$alertId]
        );
        
        if (!$alert) {
            return false;
        }
        
        // Le vendeur peut accéder à ses alertes
        if ($alert['seller_id'] == $userId) {
            return true;
        }
        
        // Les acheteurs peuvent voir les alertes actives
        if ($userRole === 'consommateur') {
            return true;
        }
        
        return false;
    }
    
    /**
     * Obtenir l'utilisateur actuel
     */
    public function getCurrentUser() {
        if (!$this->check()) {
            return null;
        }
        
        return $this->db->queryOne(
            "SELECT u.*, up.company_name, up.business_type, up.bio, up.impact_score, up.total_saved
             FROM users u
             LEFT JOIN user_profiles up ON u.id = up.user_id
             WHERE u.id = ?",
            [$_SESSION['user_id']]
        );
    }
    
    /**
     * Rafraîchir la session
     */
    public function refresh() {
        if ($this->check()) {
            $_SESSION['last_activity'] = time();
            return true;
        }
        return false;
    }
    
    /**
     * Déconnexion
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
    }
    
    /**
     * Redirection vers la page de connexion
     */
    private function redirectToLogin() {
        header("Location: /login");
        exit;
    }
    
    /**
     * Redirection vers le dashboard approprié
     */
    private function redirectToDashboard() {
        $role = $_SESSION['user_role'] ?? 'consommateur';
        
        switch ($role) {
            case 'admin':
                header("Location: /admin/dashboard");
                break;
            case 'agriculteur':
            case 'commercial':
                header("Location: /seller/dashboard");
                break;
            case 'transformateur':
                header("Location: /transformer/dashboard");
                break;
            case 'consommateur':
            default:
                header("Location: /buyer/dashboard");
                break;
        }
        exit;
    }
    
    /**
     * Middleware pour les routes API
     */
    public function apiMiddleware() {
        header('Content-Type: application/json');
        
        if (!$this->check()) {
            http_response_code(401);
            echo json_encode([
                'success' => false,
                'message' => 'Non authentifié',
                'code' => 401
            ]);
            exit;
        }
        
        return true;
    }
    
    /**
     * Middleware CORS pour les API
     */
    public function corsMiddleware() {
        // Autoriser les origines spécifiques
        $allowedOrigins = [
            'http://localhost:3000',
            'http://localhost:8080',
            'https://reloops.com'
        ];
        
        $origin = $_SERVER['HTTP_ORIGIN'] ?? '';
        
        if (in_array($origin, $allowedOrigins)) {
            header("Access-Control-Allow-Origin: " . $origin);
        }
        
        header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
        header("Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With");
        header("Access-Control-Allow-Credentials: true");
        
        // Gérer les requêtes OPTIONS (pre-flight)
        if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
            http_response_code(200);
            exit;
        }
    }
    
    /**
     * Limiter le taux de requêtes (rate limiting)
     */
    public function rateLimit($maxRequests = 100, $windowSeconds = 3600) {
        $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        $key = "rate_limit_" . md5($ip);
        
        // Utiliser Redis ou la session pour le rate limiting
        if (!isset($_SESSION[$key])) {
            $_SESSION[$key] = [
                'requests' => 0,
                'window_start' => time()
            ];
        }
        
        $rateData = $_SESSION[$key];
        
        // Réinitialiser si la fenêtre est expirée
        if (time() - $rateData['window_start'] > $windowSeconds) {
            $rateData['requests'] = 0;
            $rateData['window_start'] = time();
        }
        
        // Incrémenter le compteur
        $rateData['requests']++;
        $_SESSION[$key] = $rateData;
        
        // Vérifier la limite
        if ($rateData['requests'] > $maxRequests) {
            http_response_code(429);
            header("Retry-After: " . $windowSeconds);
            
            if (isset($_SERVER['HTTP_ACCEPT']) && strpos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false) {
                echo json_encode([
                    'success' => false,
                    'message' => 'Trop de requêtes. Veuillez réessayer plus tard.',
                    'code' => 429
                ]);
            } else {
                echo "Trop de requêtes. Veuillez réessayer plus tard.";
            }
            exit;
        }
        
        // Ajouter les headers de rate limiting
        header("X-RateLimit-Limit: " . $maxRequests);
        header("X-RateLimit-Remaining: " . max(0, $maxRequests - $rateData['requests']));
        header("X-RateLimit-Reset: " . ($rateData['window_start'] + $windowSeconds));
    }
    
    /**
     * Journaliser les activités des utilisateurs
     */
    public function logActivity($action, $resource = null, $resourceId = null) {
        if (!$this->check()) {
            return;
        }
        
        $logData = [
            'user_id' => $_SESSION['user_id'],
            'action' => $action,
            'resource' => $resource,
            'resource_id' => $resourceId,
            'ip_address' => $_SERVER['REMOTE_ADDR'] ?? 'unknown',
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'unknown',
            'created_at' => date('Y-m-d H:i:s')
        ];
        
        // Insérer dans les logs d'audit
        $this->db->insert('audit_logs', $logData);
    }
}
