<?php
/**
 * Contrôleur Admin - Gestion de l'administration
 * RELOOPS - Plateforme agroalimentaire anti-gaspillage
 */

require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../models/Product.php';
require_once __DIR__ . '/../models/Transaction.php';
require_once __DIR__ . '/../models/Alert.php';
require_once __DIR__ . '/../helpers/SecurityHelper.php';

class AdminController {
    private $userModel;
    private $productModel;
    private $transactionModel;
    private $alertModel;
    private $securityHelper;
    
    public function __construct() {
        $this->userModel = new User();
        $this->productModel = new Product();
        $this->transactionModel = new Transaction();
        $this->alertModel = new Alert();
        $this->securityHelper = new SecurityHelper();
    }
    
    /**
     * Vérifier que l'utilisateur est administrateur
     */
    private function requireAdminRole() {
        if (!$this->isLoggedIn() || $_SESSION['user_role'] !== 'admin') {
            $_SESSION['error'] = "Accès non autorisé.";
            $this->redirect('/login');
        }
    }
    
    /**
     * Afficher le dashboard administrateur
     */
    public function dashboard() {
        $this->requireAdminRole();
        
        // Statistiques générales
        $db = Database::getInstance();
        $stats = $db->getStats();
        
        // Statistiques utilisateurs
        $userStats = $this->userModel->getStats();
        
        // Statistiques produits
        $productStats = $this->productModel->getStats();
        
        // Statistiques transactions
        $transactionStats = $this->transactionModel->getStats();
        
        // Produits expirant bientôt
        $expiringProducts = $this->productModel->getExpiringSoon(7);
        
        // Alertes actives
        $activeAlerts = $this->alertModel->getActive([], 1, 10);
        
        // Transactions récentes
        $recentTransactions = $this->transactionModel->getByPeriod('month', 10);
        
        include __DIR__ . '/../views/admin/dashboard.php';
    }
    
    /**
     * Afficher la liste des utilisateurs
     */
    public function users() {
        $this->requireAdminRole();
        
        $page = max(1, intval($_GET['page'] ?? 1));
        $limit = 20;
        
        $filters = [
            'role' => $_GET['role'] ?? '',
            'status' => $_GET['status'] ?? '',
            'search' => $_GET['search'] ?? ''
        ];
        
        $filters = array_filter($filters);
        
        $users = $this->userModel->getList($page, $limit, $filters);
        $totalUsers = $this->userModel->count($filters);
        $totalPages = ceil($totalUsers / $limit);
        
        include __DIR__ . '/../views/admin/users.php';
    }
    
    /**
     * Afficher les détails d'un utilisateur
     */
    public function showUser($id) {
        $this->requireAdminRole();
        
        $user = $this->userModel->getById($id);
        
        if (!$user) {
            $_SESSION['error'] = "Utilisateur non trouvé.";
            $this->redirect('/admin/users');
        }
        
        // Historique des réservations de l'utilisateur
        $reservationModel = new Reservation();
        $reservations = $reservationModel->getByBuyer($id, null, 1, 10);
        
        // Produits de l'utilisateur (si vendeur)
        $products = [];
        if (in_array($user['role'], ['agriculteur', 'commercial', 'transformateur'])) {
            $products = $this->productModel->getByUserId($id);
        }
        
        include __DIR__ . '/../views/admin/user_details.php';
    }
    
    /**
     * Suspendre un utilisateur
     */
    public function suspendUser($id) {
        $this->requireAdminRole();
        
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('/admin/users');
        }
        
        if (!$this->securityHelper->validateCSRFToken($_POST['csrf_token'])) {
            $_SESSION['error'] = "Erreur de sécurité. Veuillez réessayer.";
            $this->redirect('/admin/users');
        }
        
        try {
            $reason = trim($_POST['reason'] ?? '');
            $this->userModel->suspend($id, $reason);
            
            $_SESSION['success'] = "Utilisateur suspendu avec succès.";
            
        } catch (Exception $e) {
            $_SESSION['error'] = $e->getMessage();
        }
        
        $this->redirect('/admin/users');
    }
    
    /**
     * Réactiver un utilisateur
     */
    public function reactivateUser($id) {
        $this->requireAdminRole();
        
        try {
            $this->userModel->reactivate($id);
            $_SESSION['success'] = "Utilisateur réactivé avec succès.";
        } catch (Exception $e) {
            $_SESSION['error'] = $e->getMessage();
        }
        
        $this->redirect('/admin/users');
    }
    
    /**
     * Afficher la liste des produits
     */
    public function products() {
        $this->requireAdminRole();
        
        $page = max(1, intval($_GET['page'] ?? 1));
        $limit = 20;
        
        $filters = [
            'category' => $_GET['category'] ?? '',
            'status' => $_GET['status'] ?? '',
            'search' => $_GET['search'] ?? ''
        ];
        
        $filters = array_filter($filters);
        
        // Obtenir tous les produits (sans filtre de disponibilité)
        $db = Database::getInstance();
        $offset = ($page - 1) * $limit;
        
        $sql = "SELECT p.*, u.name as seller_name, u.email as seller_email
                FROM products p
                JOIN users u ON p.user_id = u.id
                WHERE 1=1";
        
        $params = [];
        
        if (!empty($filters['category'])) {
            $sql .= " AND p.category = ?";
            $params[] = $filters['category'];
        }
        
        if (!empty($filters['status'])) {
            $sql .= " AND p.status = ?";
            $params[] = $filters['status'];
        }
        
        if (!empty($filters['search'])) {
            $sql .= " AND (p.name LIKE ? OR p.description LIKE ?)";
            $search = '%' . $filters['search'] . '%';
            $params[] = $search;
            $params[] = $search;
        }
        
        $sql .= " ORDER BY p.created_at DESC LIMIT ? OFFSET ?";
        $params[] = $limit;
        $params[] = $offset;
        
        $products = $db->query($sql, $params);
        
        // Compter le total
        $countSql = "SELECT COUNT(*) as count FROM products p WHERE 1=1";
        $countParams = [];
        
        if (!empty($filters['category'])) {
            $countSql .= " AND p.category = ?";
            $countParams[] = $filters['category'];
        }
        
        if (!empty($filters['status'])) {
            $countSql .= " AND p.status = ?";
            $countParams[] = $filters['status'];
        }
        
        if (!empty($filters['search'])) {
            $countSql .= " AND (p.name LIKE ? OR p.description LIKE ?)";
            $search = '%' . $filters['search'] . '%';
            $countParams[] = $search;
            $countParams[] = $search;
        }
        
        $result = $db->queryOne($countSql, $countParams);
        $totalProducts = $result['count'];
        $totalPages = ceil($totalProducts / $limit);
        
        $categories = $this->productModel->getCategories();
        
        include __DIR__ . '/../views/admin/products.php';
    }
    
    /**
     * Supprimer un produit (admin)
     */
    public function deleteProduct($id) {
        $this->requireAdminRole();
        
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('/admin/products');
        }
        
        if (!$this->securityHelper->validateCSRFToken($_POST['csrf_token'])) {
            $_SESSION['error'] = "Erreur de sécurité. Veuillez réessayer.";
            $this->redirect('/admin/products');
        }
        
        try {
            $this->productModel->delete($id);
            $_SESSION['success'] = "Produit supprimé avec succès.";
        } catch (Exception $e) {
            $_SESSION['error'] = $e->getMessage();
        }
        
        $this->redirect('/admin/products');
    }
    
    /**
     * Afficher la liste des transactions
     */
    public function transactions() {
        $this->requireAdminRole();
        
        $page = max(1, intval($_GET['page'] ?? 1));
        $limit = 20;
        $status = $_GET['status'] ?? '';
        
        $transactions = $this->transactionModel->getByPeriod('month', 50);
        
        // Filtrer par statut si nécessaire
        if (!empty($status)) {
            $transactions = array_filter($transactions, function($t) use ($status) {
                return $t['status'] === $status;
            });
        }
        
        // Pagination manuelle
        $totalTransactions = count($transactions);
        $offset = ($page - 1) * $limit;
        $transactions = array_slice($transactions, $offset, $limit);
        $totalPages = ceil($totalTransactions / $limit);
        
        include __DIR__ . '/../views/admin/transactions.php';
    }
    
    /**
     * Afficher les alertes
     */
    public function alerts() {
        $this->requireAdminRole();
        
        $page = max(1, intval($_GET['page'] ?? 1));
        $limit = 20;
        
        $filters = [
            'type' => $_GET['type'] ?? '',
            'category' => $_GET['category'] ?? '',
            'min_reduction' => $_GET['min_reduction'] ?? ''
        ];
        
        $filters = array_filter($filters);
        
        $alerts = $this->alertModel->getActive($filters, $page, $limit);
        $totalAlerts = $this->alertModel->countActive($filters);
        $totalPages = ceil($totalAlerts / $limit);
        
        include __DIR__ . '/../views/admin/alerts.php';
    }
    
    /**
     * Désactiver une alerte
     */
    public function deactivateAlert($id) {
        $this->requireAdminRole();
        
        try {
            $this->alertModel->deactivate($id);
            $_SESSION['success'] = "Alerte désactivée avec succès.";
        } catch (Exception $e) {
            $_SESSION['error'] = $e->getMessage();
        }
        
        $this->redirect('/admin/alerts');
    }
    
    /**
     * Afficher les paramètres système
     */
    public function settings() {
        $this->requireAdminRole();
        
        $db = Database::getInstance();
        
        // Obtenir tous les paramètres
        $settings = $db->query("SELECT * FROM system_settings ORDER BY setting_key");
        
        include __DIR__ . '/../views/admin/settings.php';
    }
    
    /**
     * Mettre à jour les paramètres système
     */
    public function updateSettings() {
        $this->requireAdminRole();
        
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('/admin/settings');
        }
        
        if (!$this->securityHelper->validateCSRFToken($_POST['csrf_token'])) {
            $_SESSION['error'] = "Erreur de sécurité. Veuillez réessayer.";
            $this->redirect('/admin/settings');
        }
        
        try {
            $db = Database::getInstance();
            
            foreach ($_POST['settings'] as $key => $value) {
                $db->setSetting($key, $value);
            }
            
            $_SESSION['success'] = "Paramètres mis à jour avec succès.";
            
        } catch (Exception $e) {
            $_SESSION['error'] = $e->getMessage();
        }
        
        $this->redirect('/admin/settings');
    }
    
    /**
     * Afficher les logs d'audit
     */
    public function auditLogs() {
        $this->requireAdminRole();
        
        $page = max(1, intval($_GET['page'] ?? 1));
        $limit = 50;
        
        $db = Database::getInstance();
        $offset = ($page - 1) * $limit;
        
        $sql = "SELECT al.*, u.name as user_name
                FROM audit_logs al
                LEFT JOIN users u ON al.user_id = u.id
                ORDER BY al.created_at DESC
                LIMIT ? OFFSET ?";
        
        $logs = $db->query($sql, [$limit, $offset]);
        
        // Compter le total
        $totalLogs = $db->queryOne("SELECT COUNT(*) as count FROM audit_logs")['count'];
        $totalPages = ceil($totalLogs / $limit);
        
        include __DIR__ . '/../views/admin/audit_logs.php';
    }
    
    /**
     * Exporter les données (CSV)
     */
    public function export($type) {
        $this->requireAdminRole();
        
        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename="' . $type . '_export_' . date('Y-m-d') . '.csv"');
        
        $output = fopen('php://output', 'w');
        
        switch ($type) {
            case 'users':
                $this->exportUsers($output);
                break;
            case 'products':
                $this->exportProducts($output);
                break;
            case 'transactions':
                $this->exportTransactions($output);
                break;
            default:
                $_SESSION['error'] = "Type d'export invalide.";
                $this->redirect('/admin/dashboard');
        }
        
        fclose($output);
    }
    
    /**
     * Exporter les utilisateurs
     */
    private function exportUsers($output) {
        fputcsv($output, ['ID', 'Nom', 'Email', 'Rôle', 'Statut', 'Date de création']);
        
        $users = $this->userModel->getList(1, 10000);
        
        foreach ($users as $user) {
            fputcsv($output, [
                $user['id'],
                $user['name'],
                $user['email'],
                $user['role'],
                $user['status'],
                $user['created_at']
            ]);
        }
    }
    
    /**
     * Exporter les produits
     */
    private function exportProducts($output) {
        fputcsv($output, ['ID', 'Nom', 'Catégorie', 'Prix', 'Quantité', 'Statut', 'Date d\'expiration', 'Vendeur']);
        
        $db = Database::getInstance();
        $products = $db->query("
            SELECT p.*, u.name as seller_name
            FROM products p
            JOIN users u ON p.user_id = u.id
            ORDER BY p.created_at DESC
        ");
        
        foreach ($products as $product) {
            fputcsv($output, [
                $product['id'],
                $product['name'],
                $product['category'],
                $product['price'],
                $product['quantity'],
                $product['status'],
                $product['expiration_date'],
                $product['seller_name']
            ]);
        }
    }
    
    /**
     * Exporter les transactions
     */
    private function exportTransactions($output) {
        fputcsv($output, ['ID', 'Montant', 'Commission', 'Statut', 'Référence', 'Date']);
        
        $transactions = $this->transactionModel->getByPeriod('year', 10000);
        
        foreach ($transactions as $transaction) {
            fputcsv($output, [
                $transaction['id'],
                $transaction['total_amount'],
                $transaction['commission_amount'],
                $transaction['status'],
                $transaction['transaction_reference'],
                $transaction['date']
            ]);
        }
    }
    
    /**
     * Nettoyer les données système
     */
    public function cleanup() {
        $this->requireAdminRole();
        
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('/admin/settings');
        }
        
        if (!$this->securityHelper->validateCSRFToken($_POST['csrf_token'])) {
            $_SESSION['error'] = "Erreur de sécurité. Veuillez réessayer.";
            $this->redirect('/admin/settings');
        }
        
        try {
            $db = Database::getInstance();
            $cleaned = $db->cleanup();
            
            if ($cleaned) {
                $_SESSION['success'] = "Nettoyage des données effectué avec succès.";
            } else {
                $_SESSION['error'] = "Erreur lors du nettoyage des données.";
            }
            
        } catch (Exception $e) {
            $_SESSION['error'] = $e->getMessage();
        }
        
        $this->redirect('/admin/settings');
    }
    
    /**
     * Vérifier si l'utilisateur est connecté
     */
    private function isLoggedIn() {
        return isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true;
    }
    
    /**
     * Redirection simple
     */
    private function redirect($path) {
        header("Location: " . $path);
        exit;
    }
}
