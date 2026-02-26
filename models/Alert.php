<?php
/**
 * Modèle Alert - Gestion des alertes de produits
 * RELOOPS - Plateforme agroalimentaire anti-gaspillage
 */

class Alert {
    private $db;
    private $table = 'alerts';
    
    public function __construct() {
        $this->db = Database::getInstance();
    }
    
    /**
     * Créer une nouvelle alerte
     */
    public function create($data) {
        // Validation des données obligatoires
        $required = ['product_id', 'type', 'reduction_percentage'];
        foreach ($required as $field) {
            if (!isset($data[$field]) || $data[$field'] === '') {
                throw new Exception("Le champ '{$field}' est obligatoire");
            }
        }
        
        // Validation du type d'alerte
        $validTypes = ['urgent', 'standard'];
        if (!in_array($data['type'], $validTypes)) {
            throw new Exception("Type d'alerte invalide");
        }
        
        // Validation du pourcentage de réduction
        if ($data['reduction_percentage'] < 0 || $data['reduction_percentage'] > 100) {
            throw new Exception("Le pourcentage de réduction doit être entre 0 et 100");
        }
        
        // Vérifier que le produit existe
        $product = $this->db->queryOne("SELECT id, status FROM products WHERE id = ?", [$data['product_id']]);
        if (!$product) {
            throw new Exception("Produit non trouvé");
        }
        
        // Vérifier qu'une alerte n'existe pas déjà pour ce produit
        $existingAlert = $this->getByProductId($data['product_id']);
        if ($existingAlert && $existingAlert['status'] == 'active') {
            throw new Exception("Une alerte est déjà active pour ce produit");
        }
        
        // Définir le statut par défaut
        if (!isset($data['status'])) {
            $data['status'] = 'active';
        }
        
        return $this->db->insert($this->table, $data);
    }
    
    /**
     * Obtenir une alerte par son ID
     */
    public function getById($id) {
        $sql = "SELECT a.*, p.name as product_name, p.price as original_price,
                       p.expiration_date, p.user_id as seller_id,
                       u.name as seller_name, up.company_name as seller_company,
                       DATEDIFF(p.expiration_date, CURDATE()) as days_until_expiration
                FROM {$this->table} a
                JOIN products p ON a.product_id = p.id
                JOIN users u ON p.user_id = u.id
                LEFT JOIN user_profiles up ON u.id = up.user_id
                WHERE a.id = ?";
        
        $alert = $this->db->queryOne($sql, [$id]);
        
        if ($alert) {
            // Calculer le prix réduit
            $alert['reduced_price'] = $alert['original_price'] * (1 - $alert['reduction_percentage'] / 100);
            $alert['savings'] = $alert['original_price'] - $alert['reduced_price'];
        }
        
        return $alert;
    }
    
    /**
     * Obtenir une alerte par l'ID du produit
     */
    public function getByProductId($productId) {
        $sql = "SELECT a.*, p.name as product_name, p.price as original_price,
                       DATEDIFF(p.expiration_date, CURDATE()) as days_until_expiration
                FROM {$this->table} a
                JOIN products p ON a.product_id = p.id
                WHERE a.product_id = ?
                ORDER BY a.created_at DESC
                LIMIT 1";
        
        $alert = $this->db->queryOne($sql, [$productId]);
        
        if ($alert) {
            $alert['reduced_price'] = $alert['original_price'] * (1 - $alert['reduction_percentage'] / 100);
            $alert['savings'] = $alert['original_price'] - $alert['reduced_price'];
        }
        
        return $alert;
    }
    
    /**
     * Obtenir les alertes actives
     */
    public function getActive($filters = [], $page = 1, $limit = 20) {
        $offset = ($page - 1) * $limit;
        
        $sql = "SELECT a.*, p.name as product_name, p.category, p.price as original_price,
                       p.image_url, p.expiration_date, p.quantity,
                       u.name as seller_name, u.role as seller_role,
                       up.company_name as seller_company,
                       DATEDIFF(p.expiration_date, CURDATE()) as days_until_expiration
                FROM {$this->table} a
                JOIN products p ON a.product_id = p.id
                JOIN users u ON p.user_id = u.id
                LEFT JOIN user_profiles up ON u.id = up.user_id
                WHERE a.status = 'active'
                AND p.status = 'available'
                AND p.expiration_date > CURDATE()
                AND u.status = 'active'";
        
        $params = [];
        
        // Filtrage par type
        if (!empty($filters['type'])) {
            $sql .= " AND a.type = ?";
            $params[] = $filters['type'];
        }
        
        // Filtrage par catégorie
        if (!empty($filters['category'])) {
            $sql .= " AND p.category = ?";
            $params[] = $filters['category'];
        }
        
        // Filtrage par pourcentage de réduction minimum
        if (!empty($filters['min_reduction'])) {
            $sql .= " AND a.reduction_percentage >= ?";
            $params[] = $filters['min_reduction'];
        }
        
        // Filtrage par recherche
        if (!empty($filters['search'])) {
            $sql .= " AND (p.name LIKE ? OR p.description LIKE ? OR a.message LIKE ?)";
            $search = '%' . $filters['search'] . '%';
            $params[] = $search;
            $params[] = $search;
            $params[] = $search;
        }
        
        // Tri
        $orderBy = "a.created_at DESC";
        if (!empty($filters['sort'])) {
            switch ($filters['sort']) {
                case 'reduction':
                    $orderBy = "a.reduction_percentage DESC";
                    break;
                case 'expiration':
                    $orderBy = "p.expiration_date ASC";
                    break;
                case 'savings':
                    $orderBy = "(p.price * a.reduction_percentage / 100) DESC";
                    break;
            }
        }
        
        $sql .= " ORDER BY {$orderBy} LIMIT ? OFFSET ?";
        $params[] = $limit;
        $params[] = $offset;
        
        $alerts = $this->db->query($sql, $params);
        
        // Calculer les prix réduits pour chaque alerte
        foreach ($alerts as &$alert) {
            $alert['reduced_price'] = $alert['original_price'] * (1 - $alert['reduction_percentage'] / 100);
            $alert['savings'] = $alert['original_price'] - $alert['reduced_price'];
        }
        
        return $alerts;
    }
    
    /**
     * Compter les alertes actives
     */
    public function countActive($filters = []) {
        $sql = "SELECT COUNT(*) as count
                FROM {$this->table} a
                JOIN products p ON a.product_id = p.id
                JOIN users u ON p.user_id = u.id
                WHERE a.status = 'active'
                AND p.status = 'available'
                AND p.expiration_date > CURDATE()
                AND u.status = 'active'";
        
        $params = [];
        
        if (!empty($filters['type'])) {
            $sql .= " AND a.type = ?";
            $params[] = $filters['type'];
        }
        
        if (!empty($filters['category'])) {
            $sql .= " AND p.category = ?";
            $params[] = $filters['category'];
        }
        
        if (!empty($filters['min_reduction'])) {
            $sql .= " AND a.reduction_percentage >= ?";
            $params[] = $filters['min_reduction'];
        }
        
        if (!empty($filters['search'])) {
            $sql .= " AND (p.name LIKE ? OR p.description LIKE ? OR a.message LIKE ?)";
            $search = '%' . $filters['search'] . '%';
            $params[] = $search;
            $params[] = $search;
            $params[] = $search;
        }
        
        $result = $this->db->queryOne($sql, $params);
        return $result['count'] ?? 0;
    }
    
    /**
     * Obtenir les alertes d'un vendeur
     */
    public function getBySeller($sellerId, $status = null) {
        $sql = "SELECT a.*, p.name as product_name, p.category, p.price as original_price,
                       p.status as product_status, p.expiration_date,
                       DATEDIFF(p.expiration_date, CURDATE()) as days_until_expiration
                FROM {$this->table} a
                JOIN products p ON a.product_id = p.id
                WHERE p.user_id = ?";
        
        $params = [$sellerId];
        
        if ($status) {
            $sql .= " AND a.status = ?";
            $params[] = $status;
        }
        
        $sql .= " ORDER BY a.created_at DESC";
        
        $alerts = $this->db->query($sql, $params);
        
        foreach ($alerts as &$alert) {
            $alert['reduced_price'] = $alert['original_price'] * (1 - $alert['reduction_percentage'] / 100);
            $alert['savings'] = $alert['original_price'] - $alert['reduced_price'];
        }
        
        return $alerts;
    }
    
    /**
     * Mettre à jour une alerte
     */
    public function update($id, $data) {
        // Validation du pourcentage de réduction
        if (isset($data['reduction_percentage'])) {
            if ($data['reduction_percentage'] < 0 || $data['reduction_percentage'] > 100) {
                throw new Exception("Le pourcentage de réduction doit être entre 0 et 100");
            }
        }
        
        // Validation du type
        if (isset($data['type'])) {
            $validTypes = ['urgent', 'standard'];
            if (!in_array($data['type'], $validTypes)) {
                throw new Exception("Type d'alerte invalide");
            }
        }
        
        return $this->db->update($this->table, $data, 'id = ?', [$id]);
    }
    
    /**
     * Désactiver une alerte
     */
    public function deactivate($id) {
        return $this->db->update($this->table, ['status' => 'inactive'], 'id = ?', [$id]);
    }
    
    /**
     * Supprimer une alerte
     */
    public function delete($id) {
        return $this->db->delete($this->table, 'id = ?', [$id]);
    }
    
    /**
     * Créer automatiquement des alertes pour les produits expirant bientôt
     */
    public function createAutomaticAlerts() {
        // Produits expirant dans 1 jour (alerte urgente)
        $urgentProducts = $this->db->query(
            "SELECT p.id, p.price 
             FROM products p
             LEFT JOIN alerts a ON p.id = a.product_id AND a.status = 'active'
             WHERE p.status = 'available'
             AND p.expiration_date = DATE_ADD(CURDATE(), INTERVAL 1 DAY)
             AND a.id IS NULL"
        );
        
        foreach ($urgentProducts as $product) {
            $this->create([
                'product_id' => $product['id'],
                'type' => 'urgent',
                'reduction_percentage' => 50, // 50% de réduction pour les urgences
                'message' => 'Dernière chance ! Produit expirant demain.'
            ]);
        }
        
        // Produits expirant dans 3 jours (alerte standard)
        $standardProducts = $this->db->query(
            "SELECT p.id, p.price 
             FROM products p
             LEFT JOIN alerts a ON p.id = a.product_id AND a.status = 'active'
             WHERE p.status = 'available'
             AND p.expiration_date = DATE_ADD(CURDATE(), INTERVAL 3 DAY)
             AND a.id IS NULL"
        );
        
        foreach ($standardProducts as $product) {
            $this->create([
                'product_id' => $product['id'],
                'type' => 'standard',
                'reduction_percentage' => 30, // 30% de réduction pour les standards
                'message' => 'Offre spéciale ! Produit à consommer rapidement.'
            ]);
        }
        
        return count($urgentProducts) + count($standardProducts);
    }
    
    /**
     * Mettre à jour automatiquement le statut des alertes expirées
     */
    public function updateExpiredAlerts() {
        $sql = "UPDATE {$this->table} a
                JOIN products p ON a.product_id = p.id
                SET a.status = 'expired'
                WHERE a.status = 'active'
                AND (p.status != 'available' OR p.expiration_date <= CURDATE())";
        
        return $this->db->execute($sql);
    }
    
    /**
     * Obtenir les statistiques des alertes
     */
    public function getStats($sellerId = null) {
        $sql = "SELECT 
                    a.type,
                    COUNT(*) as total,
                    COUNT(CASE WHEN a.status = 'active' THEN 1 END) as active,
                    COUNT(CASE WHEN a.status = 'expired' THEN 1 END) as expired,
                    AVG(a.reduction_percentage) as avg_reduction,
                    SUM(p.price * a.reduction_percentage / 100 * p.quantity) as total_potential_savings
                FROM {$this->table} a
                JOIN products p ON a.product_id = p.id";
        
        $params = [];
        
        if ($sellerId) {
            $sql .= " WHERE p.user_id = ?";
            $params[] = $sellerId;
        }
        
        $sql .= " GROUP BY a.type";
        
        return $this->db->query($sql, $params);
    }
    
    /**
     * Obtenir les alertes les plus attractives
     */
    public function getBestDeals($limit = 10) {
        $sql = "SELECT a.*, p.name as product_name, p.category, p.price as original_price,
                       p.image_url, p.quantity, p.expiration_date,
                       u.name as seller_name, up.company_name as seller_company,
                       DATEDIFF(p.expiration_date, CURDATE()) as days_until_expiration,
                       (p.price * a.reduction_percentage / 100) as savings_amount
                FROM {$this->table} a
                JOIN products p ON a.product_id = p.id
                JOIN users u ON p.user_id = u.id
                LEFT JOIN user_profiles up ON u.id = up.user_id
                WHERE a.status = 'active'
                AND p.status = 'available'
                AND p.expiration_date > CURDATE()
                AND u.status = 'active'
                ORDER BY savings_amount DESC, a.reduction_percentage DESC
                LIMIT ?";
        
        $alerts = $this->db->query($sql, [$limit]);
        
        foreach ($alerts as &$alert) {
            $alert['reduced_price'] = $alert['original_price'] * (1 - $alert['reduction_percentage'] / 100);
            $alert['savings'] = $alert['original_price'] - $alert['reduced_price'];
        }
        
        return $alerts;
    }
    
    /**
     * Obtenir les alertes par catégorie
     */
    public function getByCategory($category, $limit = 10) {
        $sql = "SELECT a.*, p.name as product_name, p.price as original_price,
                       p.image_url, p.expiration_date,
                       u.name as seller_name,
                       DATEDIFF(p.expiration_date, CURDATE()) as days_until_expiration
                FROM {$this->table} a
                JOIN products p ON a.product_id = p.id
                JOIN users u ON p.user_id = u.id
                WHERE a.status = 'active'
                AND p.category = ?
                AND p.status = 'available'
                AND p.expiration_date > CURDATE()
                AND u.status = 'active'
                ORDER BY a.reduction_percentage DESC, a.created_at DESC
                LIMIT ?";
        
        $alerts = $this->db->query($sql, [$category, $limit]);
        
        foreach ($alerts as &$alert) {
            $alert['reduced_price'] = $alert['original_price'] * (1 - $alert['reduction_percentage'] / 100);
            $alert['savings'] = $alert['original_price'] - $alert['reduced_price'];
        }
        
        return $alerts;
    }
    
    /**
     * Vérifier si un produit peut avoir une alerte
     */
    public function canHaveAlert($productId) {
        $sql = "SELECT p.status, p.expiration_date, a.id as existing_alert_id
                FROM products p
                LEFT JOIN alerts a ON p.id = a.product_id AND a.status = 'active'
                WHERE p.id = ?";
        
        $result = $this->db->queryOne($sql, [$productId]);
        
        if (!$result) {
            return false;
        }
        
        // Le produit doit être disponible et pas déjà avoir une alerte active
        return $result['status'] == 'available' && 
               $result['expiration_date'] > date('Y-m-d') && 
               !$result['existing_alert_id'];
    }
}
