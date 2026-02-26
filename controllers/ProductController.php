<?php
/**
 * Contrôleur Product - Gestion des produits
 * RELOOPS - Plateforme agroalimentaire anti-gaspillage
 */

require_once __DIR__ . '/../models/Product.php';
require_once __DIR__ . '/../models/Alert.php';
require_once __DIR__ . '/../helpers/SecurityHelper.php';

class ProductController {
    private $productModel;
    private $alertModel;
    private $securityHelper;
    
    public function __construct() {
        $this->productModel = new Product();
        $this->alertModel = new Alert();
        $this->securityHelper = new SecurityHelper();
    }
    
    /**
     * Afficher la liste des produits disponibles
     */
    public function index() {
        $page = max(1, intval($_GET['page'] ?? 1));
        $limit = 20;
        
        // Filtres
        $filters = [
            'category' => $_GET['category'] ?? '',
            'min_price' => $_GET['min_price'] ?? '',
            'max_price' => $_GET['max_price'] ?? '',
            'location' => $_GET['location'] ?? '',
            'search' => $_GET['search'] ?? '',
            'sort' => $_GET['sort'] ?? 'created_at',
            'urgent_only' => isset($_GET['urgent_only']),
            'expiring_soon' => isset($_GET['expiring_soon'])
        ];
        
        // Nettoyer les filtres
        $filters = array_filter($filters, function($value) {
            return $value !== '' && $value !== null && $value !== false;
        });
        
        // Obtenir les produits
        $products = $this->productModel->getAvailable($filters, $page, $limit);
        $totalProducts = $this->productModel->countAvailable($filters);
        $categories = $this->productModel->getCategories();
        
        // Pagination
        $totalPages = ceil($totalProducts / $limit);
        
        include __DIR__ . '/../views/products/index.php';
    }
    
    /**
     * Afficher les détails d'un produit
     */
    public function show($id) {
        $product = $this->productModel->getById($id);
        
        if (!$product) {
            $_SESSION['error'] = "Produit non trouvé.";
            $this->redirect('/products');
        }
        
        // Vérifier si le produit est disponible
        if ($product['status'] !== 'available') {
            $_SESSION['error'] = "Ce produit n'est plus disponible.";
            $this->redirect('/products');
        }
        
        // Produits similaires
        $similarProducts = $this->productModel->getByCategory($product['category'], 6);
        
        // Produits recommandés (si l'utilisateur est connecté)
        $recommendedProducts = [];
        if ($this->isLoggedIn()) {
            $recommendedProducts = $this->productModel->getRecommendations($_SESSION['user_id'], 4);
        }
        
        include __DIR__ . '/../views/products/show.php';
    }
    
    /**
     * Afficher le formulaire d'ajout de produit (pour les vendeurs)
     */
    public function create() {
        $this->requireSellerRole();
        
        $csrfToken = $this->securityHelper->generateCSRFToken();
        $categories = $this->productModel->getCategories();
        
        include __DIR__ . '/../views/products/create.php';
    }
    
    /**
     * Traiter l'ajout d'un produit
     */
    public function store() {
        $this->requireSellerRole();
        
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('/products/create');
        }
        
        if (!$this->securityHelper->validateCSRFToken($_POST['csrf_token'])) {
            $_SESSION['error'] = "Erreur de sécurité. Veuillez réessayer.";
            $this->redirect('/products/create');
        }
        
        try {
            // Validation et préparation des données
            $data = $this->validateProductData();
            $data['user_id'] = $_SESSION['user_id'];
            
            // Gestion de l'image
            if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
                $data['image_url'] = $this->handleImageUpload($_FILES['image']);
            }
            
            // Créer le produit
            $productId = $this->productModel->create($data);
            
            $_SESSION['success'] = "Produit ajouté avec succès !";
            $this->redirect('/products/' . $productId);
            
        } catch (Exception $e) {
            $_SESSION['error'] = $e->getMessage();
            $_SESSION['old_input'] = $_POST;
            $this->redirect('/products/create');
        }
    }
    
    /**
     * Afficher le formulaire de modification d'un produit
     */
    public function edit($id) {
        $this->requireSellerRole();
        
        $product = $this->productModel->getById($id);
        
        if (!$product) {
            $_SESSION['error'] = "Produit non trouvé.";
            $this->redirect('/seller/products');
        }
        
        // Vérifier que l'utilisateur est le propriétaire
        if ($product['user_id'] != $_SESSION['user_id']) {
            $_SESSION['error'] = "Vous n'êtes pas autorisé à modifier ce produit.";
            $this->redirect('/seller/products');
        }
        
        $csrfToken = $this->securityHelper->generateCSRFToken();
        $categories = $this->productModel->getCategories();
        
        include __DIR__ . '/../views/products/edit.php';
    }
    
    /**
     * Traiter la modification d'un produit
     */
    public function update($id) {
        $this->requireSellerRole();
        
        $product = $this->productModel->getById($id);
        
        if (!$product || $product['user_id'] != $_SESSION['user_id']) {
            $_SESSION['error'] = "Produit non trouvé ou non autorisé.";
            $this->redirect('/seller/products');
        }
        
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('/products/' . $id . '/edit');
        }
        
        if (!$this->securityHelper->validateCSRFToken($_POST['csrf_token'])) {
            $_SESSION['error'] = "Erreur de sécurité. Veuillez réessayer.";
            $this->redirect('/products/' . $id . '/edit');
        }
        
        try {
            // Validation et préparation des données
            $data = $this->validateProductData();
            
            // Gestion de l'image
            if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
                $data['image_url'] = $this->handleImageUpload($_FILES['image']);
                
                // Supprimer l'ancienne image si elle existe
                if ($product['image_url']) {
                    $this->deleteImage($product['image_url']);
                }
            }
            
            // Mettre à jour le produit
            $this->productModel->update($id, $data);
            
            $_SESSION['success'] = "Produit mis à jour avec succès !";
            $this->redirect('/products/' . $id);
            
        } catch (Exception $e) {
            $_SESSION['error'] = $e->getMessage();
            $_SESSION['old_input'] = $_POST;
            $this->redirect('/products/' . $id . '/edit');
        }
    }
    
    /**
     * Supprimer un produit
     */
    public function delete($id) {
        $this->requireSellerRole();
        
        $product = $this->productModel->getById($id);
        
        if (!$product || $product['user_id'] != $_SESSION['user_id']) {
            $_SESSION['error'] = "Produit non trouvé ou non autorisé.";
            $this->redirect('/seller/products');
        }
        
        try {
            // Supprimer l'image si elle existe
            if ($product['image_url']) {
                $this->deleteImage($product['image_url']);
            }
            
            // Supprimer le produit
            $this->productModel->delete($id);
            
            $_SESSION['success'] = "Produit supprimé avec succès !";
            $this->redirect('/seller/products');
            
        } catch (Exception $e) {
            $_SESSION['error'] = $e->getMessage();
            $this->redirect('/seller/products');
        }
    }
    
    /**
     * Afficher les produits du vendeur connecté
     */
    public function myProducts() {
        $this->requireSellerRole();
        
        $page = max(1, intval($_GET['page'] ?? 1));
        $limit = 20;
        $status = $_GET['status'] ?? null;
        
        $products = $this->productModel->getByUserId($_SESSION['user_id'], $status);
        
        // Pagination manuelle simple
        $totalProducts = count($products);
        $offset = ($page - 1) * $limit;
        $products = array_slice($products, $offset, $limit);
        $totalPages = ceil($totalProducts / $limit);
        
        include __DIR__ . '/../views/products/my_products.php';
    }
    
    /**
     * Afficher les produits expirant bientôt
     */
    public function expiringSoon() {
        $this->requireSellerRole();
        
        $days = max(1, intval($_GET['days'] ?? 7));
        $products = $this->productModel->getExpiringSoon($days, $_SESSION['user_id']);
        
        include __DIR__ . '/../views/products/expiring_soon.php';
    }
    
    /**
     * Créer une alerte pour un produit
     */
    public function createAlert($productId) {
        $this->requireSellerRole();
        
        $product = $this->productModel->getById($productId);
        
        if (!$product || $product['user_id'] != $_SESSION['user_id']) {
            $_SESSION['error'] = "Produit non trouvé ou non autorisé.";
            $this->redirect('/seller/products');
        }
        
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $csrfToken = $this->securityHelper->generateCSRFToken();
            include __DIR__ . '/../views/products/create_alert.php';
            return;
        }
        
        if (!$this->securityHelper->validateCSRFToken($_POST['csrf_token'])) {
            $_SESSION['error'] = "Erreur de sécurité. Veuillez réessayer.";
            $this->redirect('/products/' . $productId . '/alert');
        }
        
        try {
            $alertData = [
                'product_id' => $productId,
                'type' => $_POST['type'] ?? 'standard',
                'reduction_percentage' => floatval($_POST['reduction_percentage']),
                'message' => trim($_POST['message'] ?? '')
            ];
            
            $this->alertModel->create($alertData);
            
            $_SESSION['success'] = "Alerte créée avec succès !";
            $this->redirect('/seller/products');
            
        } catch (Exception $e) {
            $_SESSION['error'] = $e->getMessage();
            $_SESSION['old_input'] = $_POST;
            $this->redirect('/products/' . $productId . '/alert');
        }
    }
    
    /**
     * Rechercher des produits (AJAX)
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
            $products = $this->productModel->search($query, $limit);
            
            echo json_encode([
                'success' => true,
                'products' => $products
            ]);
            
        } catch (Exception $e) {
            echo json_encode([
                'success' => false,
                'message' => $e->getMessage()
            ]);
        }
    }
    
    /**
     * Obtenir les statistiques des produits (pour le dashboard)
     */
    public function getStats() {
        $this->requireSellerRole();
        
        header('Content-Type: application/json');
        
        try {
            $stats = $this->productModel->getStats($_SESSION['user_id']);
            $expiringSoon = $this->productModel->getExpiringSoon(3, $_SESSION['user_id']);
            
            echo json_encode([
                'success' => true,
                'stats' => $stats,
                'expiring_soon_count' => count($expiringSoon)
            ]);
            
        } catch (Exception $e) {
            echo json_encode([
                'success' => false,
                'message' => $e->getMessage()
            ]);
        }
    }
    
    /**
     * Valider les données du produit
     */
    private function validateProductData() {
        $data = [];
        
        // Nom
        $data['name'] = trim($_POST['name'] ?? '');
        if (empty($data['name']) || strlen($data['name']) < 3) {
            throw new Exception("Le nom doit contenir au moins 3 caractères.");
        }
        
        // Catégorie
        $data['category'] = trim($_POST['category'] ?? '');
        if (empty($data['category'])) {
            throw new Exception("La catégorie est obligatoire.");
        }
        
        // Description
        $data['description'] = trim($_POST['description'] ?? '');
        
        // Date d'expiration
        $data['expiration_date'] = $_POST['expiration_date'] ?? '';
        if (empty($data['expiration_date'])) {
            throw new Exception("La date d'expiration est obligatoire.");
        }
        
        $expirationDate = DateTime::createFromFormat('Y-m-d', $data['expiration_date']);
        if (!$expirationDate || $expirationDate <= new DateTime()) {
            throw new Exception("La date d'expiration doit être dans le futur.");
        }
        
        // Prix
        $data['price'] = floatval($_POST['price'] ?? 0);
        if ($data['price'] <= 0) {
            throw new Exception("Le prix doit être positif.");
        }
        
        // Quantité
        $data['quantity'] = floatval($_POST['quantity'] ?? 0);
        if ($data['quantity'] <= 0) {
            throw new Exception("La quantité doit être positive.");
        }
        
        // Unité
        $data['unit'] = trim($_POST['unit'] ?? 'kg');
        if (empty($data['unit'])) {
            $data['unit'] = 'kg';
        }
        
        // Localisation
        $data['location'] = trim($_POST['location'] ?? '');
        
        return $data;
    }
    
    /**
     * Gérer l'upload d'image
     */
    private function handleImageUpload($file) {
        $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
        $maxSize = 5 * 1024 * 1024; // 5MB
        
        if (!in_array($file['type'], $allowedTypes)) {
            throw new Exception("Type de fichier non autorisé. Utilisez JPEG, PNG, GIF ou WebP.");
        }
        
        if ($file['size'] > $maxSize) {
            throw new Exception("L'image est trop volumineuse. Maximum 5MB.");
        }
        
        // Créer le dossier uploads s'il n'existe pas
        $uploadDir = __DIR__ . '/../uploads/products/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }
        
        // Générer un nom de fichier unique
        $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
        $filename = uniqid('product_', true) . '.' . $extension;
        $filepath = $uploadDir . $filename;
        
        // Déplacer le fichier
        if (!move_uploaded_file($file['tmp_name'], $filepath)) {
            throw new Exception("Erreur lors de l'upload de l'image.");
        }
        
        // Retourner le chemin relatif
        return '/uploads/products/' . $filename;
    }
    
    /**
     * Supprimer une image
     */
    private function deleteImage($imagePath) {
        $fullPath = __DIR__ . '/..' . $imagePath;
        if (file_exists($fullPath)) {
            unlink($fullPath);
        }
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
