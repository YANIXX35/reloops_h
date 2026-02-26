<?php
/**
 * Middleware de gestion des rôles
 * RELOOPS - Plateforme agroalimentaire anti-gaspillage
 */

class RoleMiddleware {
    private $authMiddleware;
    
    public function __construct() {
        $this->authMiddleware = new AuthMiddleware();
    }
    
    /**
     * Vérifier si l'utilisateur a le rôle requis
     */
    public function hasRole($requiredRole) {
        if (!$this->authMiddleware->check()) {
            return false;
        }
        
        return $_SESSION['user_role'] === $requiredRole;
    }
    
    /**
     * Vérifier si l'utilisateur a un des rôles requis
     */
    public function hasAnyRole($roles) {
        if (!$this->authMiddleware->check()) {
            return false;
        }
        
        if (!is_array($roles)) {
            $roles = [$roles];
        }
        
        return in_array($_SESSION['user_role'], $roles);
    }
    
    /**
     * Vérifier si l'utilisateur est administrateur
     */
    public function isAdmin() {
        return $this->hasRole('admin');
    }
    
    /**
     * Vérifier si l'utilisateur est un vendeur
     */
    public function isSeller() {
        return $this->hasAnyRole(['agriculteur', 'commercial', 'transformateur']);
    }
    
    /**
     * Vérifier si l'utilisateur est agriculteur
     */
    public function isFarmer() {
        return $this->hasRole('agriculteur');
    }
    
    /**
     * Vérifier si l'utilisateur est commercial
     */
    public function isCommercial() {
        return $this->hasRole('commercial');
    }
    
    /**
     * Vérifier si l'utilisateur est transformateur
     */
    public function isTransformer() {
        return $this->hasRole('transformateur');
    }
    
    /**
     * Vérifier si l'utilisateur est consommateur
     */
    public function isConsumer() {
        return $this->hasRole('consommateur');
    }
    
    /**
     * Exiger le rôle administrateur
     */
    public function requireAdmin() {
        if (!$this->isAdmin()) {
            $this->denyAccess("Accès réservé aux administrateurs");
        }
    }
    
    /**
     * Exiger le rôle vendeur
     */
    public function requireSeller() {
        if (!$this->isSeller()) {
            $this->denyAccess("Accès réservé aux vendeurs");
        }
    }
    
    /**
     * Exiger le rôle agriculteur
     */
    public function requireFarmer() {
        if (!$this->isFarmer()) {
            $this->denyAccess("Accès réservé aux agriculteurs");
        }
    }
    
    /**
     * Exiger le rôle commercial
     */
    public function requireCommercial() {
        if (!$this->isCommercial()) {
            $this->denyAccess("Accès réservé aux commerciaux");
        }
    }
    
    /**
     * Exiger le rôle transformateur
     */
    public function requireTransformer() {
        if (!$this->isTransformer()) {
            $this->denyAccess("Accès réservé aux transformateurs");
        }
    }
    
    /**
     * Exiger le rôle consommateur
     */
    public function requireConsumer() {
        if (!$this->isConsumer()) {
            $this->denyAccess("Accès réservé aux consommateurs");
        }
    }
    
    /**
     * Exiger un ou plusieurs rôles spécifiques
     */
    public function requireRoles($roles) {
        if (!$this->hasAnyRole($roles)) {
            $roleNames = is_array($roles) ? implode(', ', $roles) : $roles;
            $this->denyAccess("Accès réservé aux rôles : " . $roleNames);
        }
    }
    
    /**
     * Vérifier les permissions basées sur les rôles
     */
    public function can($permission, $resource = null, $resourceId = null) {
        if (!$this->authMiddleware->check()) {
            return false;
        }
        
        $userRole = $_SESSION['user_role'];
        
        switch ($permission) {
            case 'view_products':
                return true; // Tout le monde peut voir les produits
                
            case 'create_product':
                return $this->isSeller();
                
            case 'edit_product':
                return $this->canEditProduct($resourceId);
                
            case 'delete_product':
                return $this->canDeleteProduct($resourceId);
                
            case 'create_alert':
                return $this->canCreateAlert($resourceId);
                
            case 'view_transactions':
                return true; // Tout le monde peut voir ses transactions
                
            case 'manage_users':
                return $this->isAdmin();
                
            case 'view_analytics':
                return $this->isAdmin() || $this->isSeller();
                
            case 'export_data':
                return $this->isAdmin();
                
            case 'moderate_content':
                return $this->isAdmin();
                
            case 'access_admin_panel':
                return $this->isAdmin();
                
            case 'bulk_operations':
                return $this->isAdmin() || $this->isCommercial();
                
            case 'api_access':
                return $this->isAdmin() || $this->isTransformer();
                
            default:
                return false;
        }
    }
    
    /**
     * Vérifier si l'utilisateur peut modifier un produit
     */
    private function canEditProduct($productId) {
        if (!$productId) {
            return false;
        }
        
        if ($this->isAdmin()) {
            return true;
        }
        
        if (!$this->isSeller()) {
            return false;
        }
        
        $db = Database::getInstance();
        $product = $db->queryOne(
            "SELECT user_id FROM products WHERE id = ?",
            [$productId]
        );
        
        return $product && $product['user_id'] == $_SESSION['user_id'];
    }
    
    /**
     * Vérifier si l'utilisateur peut supprimer un produit
     */
    private function canDeleteProduct($productId) {
        return $this->canEditProduct($productId);
    }
    
    /**
     * Vérifier si l'utilisateur peut créer une alerte pour un produit
     */
    private function canCreateAlert($productId) {
        if (!$productId) {
            return false;
        }
        
        if ($this->isAdmin()) {
            return true;
        }
        
        if (!$this->isSeller()) {
            return false;
        }
        
        $db = Database::getInstance();
        $product = $db->queryOne(
            "SELECT user_id, status FROM products WHERE id = ?",
            [$productId]
        );
        
        return $product && 
               $product['user_id'] == $_SESSION['user_id'] && 
               $product['status'] === 'available';
    }
    
    /**
     * Obtenir les permissions de l'utilisateur actuel
     */
    public function getPermissions() {
        if (!$this->authMiddleware->check()) {
            return [];
        }
        
        $userRole = $_SESSION['user_role'];
        
        $permissions = [
            // Permissions de base pour tout le monde
            'view_products' => true,
            'search_products' => true,
            'view_public_alerts' => true,
            'create_reservation' => $this->isConsumer(),
            'view_own_transactions' => true,
            'edit_own_profile' => true,
        ];
        
        // Permissions selon le rôle
        switch ($userRole) {
            case 'admin':
                $permissions = array_merge($permissions, [
                    'manage_users' => true,
                    'manage_products' => true,
                    'manage_transactions' => true,
                    'manage_alerts' => true,
                    'view_analytics' => true,
                    'export_data' => true,
                    'moderate_content' => true,
                    'access_admin_panel' => true,
                    'system_settings' => true,
                    'view_audit_logs' => true,
                    'bulk_operations' => true,
                    'api_access' => true,
                ]);
                break;
                
            case 'agriculteur':
            case 'commercial':
            case 'transformateur':
                $permissions = array_merge($permissions, [
                    'create_product' => true,
                    'edit_own_product' => true,
                    'delete_own_product' => true,
                    'create_alert' => true,
                    'manage_own_alerts' => true,
                    'view_own_analytics' => true,
                    'export_own_data' => true,
                    'bulk_listings' => true,
                ]);
                
                if ($userRole === 'transformateur') {
                    $permissions['api_access'] = true;
                    $permissions['bulk_procurement'] = true;
                }
                
                if ($userRole === 'commercial') {
                    $permissions['bulk_operations'] = true;
                    $permissions['advanced_analytics'] = true;
                }
                break;
                
            case 'consommateur':
                $permissions = array_merge($permissions, [
                    'create_reservation' => true,
                    'manage_own_reservations' => true,
                    'view_purchase_history' => true,
                    'write_reviews' => true,
                    'save_favorites' => true,
                ]);
                break;
        }
        
        return $permissions;
    }
    
    /**
     * Vérifier si l'utilisateur a une permission spécifique
     */
    public function hasPermission($permission) {
        $permissions = $this->getPermissions();
        return isset($permissions[$permission]) && $permissions[$permission] === true;
    }
    
    /**
     * Exiger une permission spécifique
     */
    public function requirePermission($permission) {
        if (!$this->hasPermission($permission)) {
            $this->denyAccess("Permission requise : " . $permission);
        }
    }
    
    /**
     * Middleware pour les routes protégées par rôle
     */
    public function roleMiddleware($requiredRole) {
        if (!$this->hasRole($requiredRole)) {
            if (isset($_SERVER['HTTP_ACCEPT']) && strpos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false) {
                http_response_code(403);
                echo json_encode([
                    'success' => false,
                    'message' => 'Accès non autorisé',
                    'required_role' => $requiredRole,
                    'current_role' => $_SESSION['user_role'] ?? 'none',
                    'code' => 403
                ]);
                exit;
            } else {
                $this->denyAccess("Accès non autorisé");
            }
        }
        
        return true;
    }
    
    /**
     * Middleware pour les permissions
     */
    public function permissionMiddleware($permission) {
        if (!$this->hasPermission($permission)) {
            if (isset($_SERVER['HTTP_ACCEPT']) && strpos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false) {
                http_response_code(403);
                echo json_encode([
                    'success' => false,
                    'message' => 'Permission insuffisante',
                    'required_permission' => $permission,
                    'code' => 403
                ]);
                exit;
            } else {
                $this->denyAccess("Permission insuffisante");
            }
        }
        
        return true;
    }
    
    /**
     * Refuser l'accès et rediriger
     */
    private function denyAccess($message) {
        $_SESSION['error'] = $message;
        
        if (isset($_SERVER['HTTP_ACCEPT']) && strpos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false) {
            http_response_code(403);
            echo json_encode([
                'success' => false,
                'message' => $message,
                'code' => 403
            ]);
            exit;
        }
        
        // Rediriger selon le rôle actuel
        if ($this->authMiddleware->check()) {
            $this->redirectToDashboard();
        } else {
            header("Location: /login");
        }
        exit;
    }
    
    /**
     * Rediriger vers le dashboard approprié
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
     * Obtenir le nom d'affichage du rôle
     */
    public function getRoleDisplayName($role = null) {
        $role = $role ?? $_SESSION['user_role'] ?? 'unknown';
        
        $roleNames = [
            'admin' => 'Administrateur',
            'agriculteur' => 'Agriculteur',
            'commercial' => 'Commercial',
            'transformateur' => 'Transformateur',
            'consommateur' => 'Consommateur'
        ];
        
        return $roleNames[$role] ?? 'Inconnu';
    }
    
    /**
     * Obtenir la description du rôle
     */
    public function getRoleDescription($role = null) {
        $role = $role ?? $_SESSION['user_role'] ?? 'unknown';
        
        $descriptions = [
            'admin' => 'Gère l\'ensemble de la plateforme et des utilisateurs',
            'agriculteur' => 'Vend ses produits agricoles directement',
            'commercial' => 'Gère des stocks de produits alimentaires',
            'transformateur' => 'Achète en gros pour transformation industrielle',
            'consommateur' => 'Achète des produits pour consommation personnelle'
        ];
        
        return $descriptions[$role] ?? 'Rôle non défini';
    }
    
    /**
     * Vérifier si l'utilisateur peut accéder à une fonctionnalité spécifique
     */
    public function canAccessFeature($feature) {
        $features = [
            'dashboard' => true,
            'products' => true,
            'alerts' => true,
            'transactions' => true,
            'analytics' => $this->isAdmin() || $this->isSeller(),
            'users' => $this->isAdmin(),
            'settings' => $this->isAdmin(),
            'api' => $this->isAdmin() || $this->isTransformer(),
            'bulk_import' => $this->isAdmin() || $this->isCommercial(),
            'export' => $this->isAdmin(),
        ];
        
        return isset($features[$feature]) && $features[$feature] === true;
    }
}
