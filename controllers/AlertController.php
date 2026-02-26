<?php
/**
 * Contrôleur Alert - Gestion des alertes
 * RELOOPS - Plateforme agroalimentaire anti-gaspillage
 */

require_once __DIR__ . '/../models/Alert.php';
require_once __DIR__ . '/../models/Product.php';
require_once __DIR__ . '/../helpers/SecurityHelper.php';

class AlertController {
    private $alertModel;
    private $productModel;
    private $securityHelper;
    
    public function __construct() {
        $this->alertModel = new Alert();
        $this->productModel = new Product();
        $this->securityHelper = new SecurityHelper();
    }
    
    /**
     * Afficher la liste des alertes actives
     */
    public function index() {
        $page = max(1, intval($_GET['page'] ?? 1));
        $limit = 20;
        
        // Filtres
        $filters = [
            'type' => $_GET['type'] ?? '',
            'category' => $_GET['category'] ?? '',
            'min_reduction' => $_GET['min_reduction'] ?? '',
            'search' => $_GET['search'] ?? '',
            'sort' => $_GET['sort'] ?? 'created_at'
        ];
        
        $filters = array_filter($filters, function($value) {
            return $value !== '' && $value !== null;
        });
        
        $alerts = $this->alertModel->getActive($filters, $page, $limit);
        $totalAlerts = $this->alertModel->countActive($filters);
        $totalPages = ceil($totalAlerts / $limit);
        
        // Catégories pour le filtre
        $categories = $this->productModel->getCategories();
        
        include __DIR__ . '/../views/alerts/index.php';
    }
    
    /**
     * Afficher les détails d'une alerte
     */
    public function show($id) {
        $alert = $this->alertModel->getById($id);
        
        if (!$alert) {
            $_SESSION['error'] = "Alerte non trouvée.";
            $this->redirect('/alerts');
        }
        
        // Produits similaires avec des alertes
        $similarAlerts = $this->alertModel->getByCategory($alert['category'], 6);
        
        include __DIR__ . '/../views/alerts/show.php';
    }
    
    /**
     * Afficher les alertes d'un vendeur
     */
    public function myAlerts() {
        $this->requireSellerRole();
        
        $status = $_GET['status'] ?? 'active';
        $alerts = $this->alertModel->getBySeller($_SESSION['user_id'], $status);
        
        include __DIR__ . '/../views/alerts/my_alerts.php';
    }
    
    /**
     * Afficher le formulaire de création d'alerte
     */
    public function create($productId = null) {
        $this->requireSellerRole();
        
        // Si productId est fourni, vérifier que le produit appartient au vendeur
        if ($productId) {
            $product = $this->productModel->getById($productId);
            
            if (!$product || $product['user_id'] != $_SESSION['user_id']) {
                $_SESSION['error'] = "Produit non trouvé ou non autorisé.";
                $this->redirect('/seller/products');
            }
            
            // Vérifier si une alerte peut être créée
            if (!$this->alertModel->canHaveAlert($productId)) {
                $_SESSION['error'] = "Ce produit ne peut pas avoir d'alerte.";
                $this->redirect('/seller/products');
            }
        }
        
        $csrfToken = $this->securityHelper->generateCSRFToken();
        $products = $this->productModel->getByUserId($_SESSION['user_id'], 'available');
        
        include __DIR__ . '/../views/alerts/create.php';
    }
    
    /**
     * Traiter la création d'alerte
     */
    public function store() {
        $this->requireSellerRole();
        
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('/alerts/create');
        }
        
        if (!$this->securityHelper->validateCSRFToken($_POST['csrf_token'])) {
            $_SESSION['error'] = "Erreur de sécurité. Veuillez réessayer.";
            $this->redirect('/alerts/create');
        }
        
        try {
            $alertData = $this->validateAlertData();
            
            // Vérifier que le produit appartient au vendeur
            $product = $this->productModel->getById($alertData['product_id']);
            if (!$product || $product['user_id'] != $_SESSION['user_id']) {
                throw new Exception("Produit non autorisé.");
            }
            
            // Créer l'alerte
            $alertId = $this->alertModel->create($alertData);
            
            $_SESSION['success'] = "Alerte créée avec succès !";
            $this->redirect('/alerts/' . $alertId);
            
        } catch (Exception $e) {
            $_SESSION['error'] = $e->getMessage();
            $_SESSION['old_input'] = $_POST;
            $this->redirect('/alerts/create');
        }
    }
    
    /**
     * Afficher le formulaire de modification d'alerte
     */
    public function edit($id) {
        $this->requireSellerRole();
        
        $alert = $this->alertModel->getById($id);
        
        if (!$alert) {
            $_SESSION['error'] = "Alerte non trouvée.";
            $this->redirect('/seller/alerts');
        }
        
        // Vérifier que l'alerte appartient au vendeur
        if ($alert['seller_id'] != $_SESSION['user_id']) {
            $_SESSION['error'] = "Vous n'êtes pas autorisé à modifier cette alerte.";
            $this->redirect('/seller/alerts');
        }
        
        // Seules les alertes actives peuvent être modifiées
        if ($alert['status'] !== 'active') {
            $_SESSION['error'] = "Cette alerte ne peut plus être modifiée.";
            $this->redirect('/seller/alerts');
        }
        
        $csrfToken = $this->securityHelper->generateCSRFToken();
        
        include __DIR__ . '/../views/alerts/edit.php';
    }
    
    /**
     * Traiter la modification d'alerte
     */
    public function update($id) {
        $this->requireSellerRole();
        
        $alert = $this->alertModel->getById($id);
        
        if (!$alert || $alert['seller_id'] != $_SESSION['user_id'] || $alert['status'] !== 'active') {
            $_SESSION['error'] = "Alerte non trouvée ou non autorisée.";
            $this->redirect('/seller/alerts');
        }
        
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('/alerts/' . $id . '/edit');
        }
        
        if (!$this->securityHelper->validateCSRFToken($_POST['csrf_token'])) {
            $_SESSION['error'] = "Erreur de sécurité. Veuillez réessayer.";
            $this->redirect('/alerts/' . $id . '/edit');
        }
        
        try {
            $data = $this->validateAlertData();
            
            $this->alertModel->update($id, $data);
            
            $_SESSION['success'] = "Alerte mise à jour avec succès !";
            $this->redirect('/alerts/' . $id);
            
        } catch (Exception $e) {
            $_SESSION['error'] = $e->getMessage();
            $_SESSION['old_input'] = $_POST;
            $this->redirect('/alerts/' . $id . '/edit');
        }
    }
    
    /**
     * Désactiver une alerte
     */
    public function deactivate($id) {
        $this->requireSellerRole();
        
        $alert = $this->alertModel->getById($id);
        
        if (!$alert || $alert['seller_id'] != $_SESSION['user_id']) {
            $_SESSION['error'] = "Alerte non trouvée ou non autorisée.";
            $this->redirect('/seller/alerts');
        }
        
        try {
            $this->alertModel->deactivate($id);
            $_SESSION['success'] = "Alerte désactivée avec succès !";
        } catch (Exception $e) {
            $_SESSION['error'] = $e->getMessage();
        }
        
        $this->redirect('/seller/alerts');
    }
    
    /**
     * Supprimer une alerte
     */
    public function delete($id) {
        $this->requireSellerRole();
        
        $alert = $this->alertModel->getById($id);
        
        if (!$alert || $alert['seller_id'] != $_SESSION['user_id']) {
            $_SESSION['error'] = "Alerte non trouvée ou non autorisée.";
            $this->redirect('/seller/alerts');
        }
        
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('/alerts/' . $id);
        }
        
        if (!$this->securityHelper->validateCSRFToken($_POST['csrf_token'])) {
            $_SESSION['error'] = "Erreur de sécurité. Veuillez réessayer.";
            $this->redirect('/alerts/' . $id);
        }
        
        try {
            $this->alertModel->delete($id);
            $_SESSION['success'] = "Alerte supprimée avec succès !";
        } catch (Exception $e) {
            $_SESSION['error'] = $e->getMessage();
        }
        
        $this->redirect('/seller/alerts');
    }
    
    /**
     * Afficher les meilleures offres
     */
    public function bestDeals() {
        $limit = min(50, max(1, intval($_GET['limit'] ?? 20)));
        $bestDeals = $this->alertModel->getBestDeals($limit);
        
        include __DIR__ . '/../views/alerts/best_deals.php';
    }
    
    /**
     * Afficher les alertes par catégorie
     */
    public function byCategory($category) {
        $limit = min(20, max(1, intval($_GET['limit'] ?? 20)));
        $alerts = $this->alertModel->getByCategory($category, $limit);
        
        include __DIR__ . '/../views/alerts/category.php';
    }
    
    /**
     * Créer automatiquement des alertes (cron job)
     */
    public function autoCreate() {
        // Cette fonction peut être appelée par un cron job
        try {
            $created = $this->alertModel->createAutomaticAlerts();
            
            // Mettre à jour les alertes expirées
            $this->alertModel->updateExpiredAlerts();
            
            echo "Alertes créées: {$created}\n";
            
        } catch (Exception $e) {
            echo "Erreur: " . $e->getMessage() . "\n";
        }
    }
    
    /**
     * Obtenir les statistiques des alertes (API)
     */
    public function getStats() {
        header('Content-Type: application/json');
        
        try {
            $userId = $this->isLoggedIn() ? $_SESSION['user_id'] : null;
            $userRole = $this->isLoggedIn() ? $_SESSION['user_role'] : null;
            
            $stats = $this->alertModel->getStats($userId);
            
            echo json_encode([
                'success' => true,
                'stats' => $stats
            ]);
            
        } catch (Exception $e) {
            echo json_encode([
                'success' => false,
                'message' => $e->getMessage()
            ]);
        }
    }
    
    /**
     * Rechercher des alertes (AJAX)
     */
    public function search() {
        header('Content-Type: application/json');
        
        $query = $_GET['q'] ?? '';
        $limit = min(20, max(1, intval($_GET['limit'] ?? 10)));
        
        if (empty($query)) {
            echo json_encode(['success' => false, 'message' => 'Query empty']);
            exit;
        }
        
        try {
            $filters = ['search' => $query];
            $alerts = $this->alertModel->getActive($filters, 1, $limit);
            
            echo json_encode([
                'success' => true,
                'alerts' => $alerts
            ]);
            
        } catch (Exception $e) {
            echo json_encode([
                'success' => false,
                'message' => $e->getMessage()
            ]);
        }
    }
    
    /**
     * Valider les données d'alerte
     */
    private function validateAlertData() {
        $data = [];
        
        // Produit
        $data['product_id'] = intval($_POST['product_id'] ?? 0);
        if ($data['product_id'] <= 0) {
            throw new Exception("Produit invalide.");
        }
        
        // Type
        $data['type'] = $_POST['type'] ?? 'standard';
        if (!in_array($data['type'], ['urgent', 'standard'])) {
            throw new Exception("Type d'alerte invalide.");
        }
        
        // Pourcentage de réduction
        $data['reduction_percentage'] = floatval($_POST['reduction_percentage'] ?? 0);
        if ($data['reduction_percentage'] < 0 || $data['reduction_percentage'] > 100) {
            throw new Exception("Le pourcentage de réduction doit être entre 0 et 100.");
        }
        
        // Message
        $data['message'] = trim($_POST['message'] ?? '');
        if (strlen($data['message']) > 500) {
            throw new Exception("Le message ne peut pas dépasser 500 caractères.");
        }
        
        return $data;
    }
    
    /**
     * Vérifier si l'utilisateur est connecté
     */
    private function isLoggedIn() {
        return isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true;
    }
    
    /**
     * Exiger le rôle de vendeur
     */
    private function requireSellerRole() {
        if (!$this->isLoggedIn()) {
            $_SESSION['error'] = "Vous devez être connecté pour accéder à cette page.";
            $this->redirect('/login');
        }
        
        $allowedRoles = ['agriculteur', 'commercial', 'transformateur'];
        if (!in_array($_SESSION['user_role'], $allowedRoles)) {
            $_SESSION['error'] = "Vous n'avez pas les permissions nécessaires pour accéder à cette page.";
            $this->redirect('/dashboard');
        }
    }
    
    /**
     * Redirection simple
     */
    private function redirect($path) {
        header("Location: " . $path);
        exit;
    }
}
