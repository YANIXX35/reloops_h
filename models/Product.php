<?php
/**
 * Modèle Product - Gestion des produits
 * RELOOPS - Plateforme agroalimentaire anti-gaspillage
 */

class Product {
    private $db;
    private $table = 'products';
    
    public function __construct() {
        $this->db = Database::getInstance();
    }
    
    /**
     * Créer un nouveau produit
     */
    public function create($data) {
        // Validation des données obligatoires
        $required = ['user_id', 'name', 'category', 'expiration_date', 'price', 'quantity'];
        foreach ($required as $field) {
            if (!isset($data[$field]) || empty($data[$field])) {
                throw new Exception("Le champ '{$field}' est obligatoire");
            }
        }
        
        // Validation de la date d'expiration
        if (strtotime($data['expiration_date']) <= strtotime(date('Y-m-d'))) {
            throw new Exception("La date d'expiration doit être dans le futur");
        }
        
        // Validation du prix et de la quantité
        if ($data['price'] <= 0 || $data['quantity'] <= 0) {
            throw new Exception("Le prix et la quantité doivent être positifs");
        }
        
        // Définir le statut par défaut
        if (!isset($data['status'])) {
            $data['status'] = 'available';
        }
        
        return $this->db->insert($this->table, $data);
    }
    
    /**
     * Obtenir un produit par son ID
     */
    public function getById($id) {
        $sql = "SELECT p.*, u.name as seller_name, u.email as seller_email, u.role as seller_role,
                       up.company_name as seller_company
                FROM {$this->table} p
                JOIN users u ON p.user_id = u.id
                LEFT JOIN user_profiles up ON u.id = up.user_id
                WHERE p.id = ?";
        
        $product = $this->db->queryOne($sql, [$id]);
        
        if ($product) {
            // Ajouter des informations calculées
            $product['days_until_expiration'] = $this->getDaysUntilExpiration($product['expiration_date']);
            $product['is_expiring_soon'] = $product['days_until_expiration'] <= 3;
            $product['is_urgent'] = $product['days_until_expiration'] <= 1;
        }
        
        return $product;
    }
    
    /**
     * Obtenir les produits d'un utilisateur
     */
    public function getByUserId($userId, $status = null) {
        $sql = "SELECT p.*, 
                       DATEDIFF(p.expiration_date, CURDATE()) as days_until_expiration
                FROM {$this->table} p
                WHERE p.user_id = ?";
        
        $params = [$userId];
        
        if ($status) {
            $sql .= " AND p.status = ?";
            $params[] = $status;
        }
        
        $sql .= " ORDER BY p.created_at DESC";
        
        return $this->db->query($sql, $params);
    }
    
    /**
     * Obtenir les produits disponibles (pour les acheteurs)
     */
    public function getAvailable($filters = [], $page = 1, $limit = 20) {
        $offset = ($page - 1) * $limit;
        
        $sql = "SELECT p.*, u.name as seller_name, u.role as seller_role,
                       up.company_name as seller_company,
                       DATEDIFF(p.expiration_date, CURDATE()) as days_until_expiration
                FROM {$this->table} p
                JOIN users u ON p.user_id = u.id
                LEFT JOIN user_profiles up ON u.id = up.user_id
                WHERE p.status = 'available' 
                AND p.expiration_date > CURDATE()
                AND u.status = 'active'";
        
        $params = [];
        
        // Filtrage par catégorie
        if (!empty($filters['category'])) {
            $sql .= " AND p.category = ?";
            $params[] = $filters['category'];
        }
        
        // Filtrage par prix
        if (!empty($filters['min_price'])) {
            $sql .= " AND p.price >= ?";
            $params[] = $filters['min_price'];
        }
        
        if (!empty($filters['max_price'])) {
            $sql .= " AND p.price <= ?";
            $params[] = $filters['max_price'];
        }
        
        // Filtrage par localisation
        if (!empty($filters['location'])) {
            $sql .= " AND (p.location LIKE ? OR up.company_name LIKE ?)";
            $location = '%' . $filters['location'] . '%';
            $params[] = $location;
            $params[] = $location;
        }
        
        // Filtrage par recherche
        if (!empty($filters['search'])) {
            $sql .= " AND (p.name LIKE ? OR p.description LIKE ?)";
            $search = '%' . $filters['search'] . '%';
            $params[] = $search;
            $params[] = $search;
        }
        
        // Filtrage par urgence
        if (!empty($filters['urgent_only'])) {
            $sql .= " AND DATEDIFF(p.expiration_date, CURDATE()) <= 1";
        } elseif (!empty($filters['expiring_soon'])) {
            $sql .= " AND DATEDIFF(p.expiration_date, CURDATE()) <= 3";
        }
        
        // Tri
        $orderBy = "p.created_at DESC";
        if (!empty($filters['sort'])) {
            switch ($filters['sort']) {
                case 'price_asc':
                    $orderBy = "p.price ASC";
                    break;
                case 'price_desc':
                    $orderBy = "p.price DESC";
                    break;
                case 'expiration':
                    $orderBy = "p.expiration_date ASC";
                    break;
                case 'quantity':
                    $orderBy = "p.quantity DESC";
                    break;
            }
        }
        
        $sql .= " ORDER BY {$orderBy} LIMIT ? OFFSET ?";
        $params[] = $limit;
        $params[] = $offset;
        
        return $this->db->query($sql, $params);
    }
    
    /**
     * Compter les produits disponibles
     */
    public function countAvailable($filters = []) {
        $sql = "SELECT COUNT(*) as count
                FROM {$this->table} p
                JOIN users u ON p.user_id = u.id
                LEFT JOIN user_profiles up ON u.id = up.user_id
                WHERE p.status = 'available' 
                AND p.expiration_date > CURDATE()
                AND u.status = 'active'";
        
        $params = [];
        
        // Appliquer les mêmes filtres que getAvailable
        if (!empty($filters['category'])) {
            $sql .= " AND p.category = ?";
            $params[] = $filters['category'];
        }
        
        if (!empty($filters['min_price'])) {
            $sql .= " AND p.price >= ?";
            $params[] = $filters['min_price'];
        }
        
        if (!empty($filters['max_price'])) {
            $sql .= " AND p.price <= ?";
            $params[] = $filters['max_price'];
        }
        
        if (!empty($filters['location'])) {
            $sql .= " AND (p.location LIKE ? OR up.company_name LIKE ?)";
            $location = '%' . $filters['location'] . '%';
            $params[] = $location;
            $params[] = $location;
        }
        
        if (!empty($filters['search'])) {
            $sql .= " AND (p.name LIKE ? OR p.description LIKE ?)";
            $search = '%' . $filters['search'] . '%';
            $params[] = $search;
            $params[] = $search;
        }
        
        if (!empty($filters['urgent_only'])) {
            $sql .= " AND DATEDIFF(p.expiration_date, CURDATE()) <= 1";
        } elseif (!empty($filters['expiring_soon'])) {
            $sql .= " AND DATEDIFF(p.expiration_date, CURDATE()) <= 3";
        }
        
        $result = $this->db->queryOne($sql, $params);
        return $result['count'] ?? 0;
    }
    
    /**
     * Mettre à jour un produit
     */
    public function update($id, $data) {
        // Vérifier que le produit existe
        $product = $this->getById($id);
        if (!$product) {
            throw new Exception("Produit non trouvé");
        }
        
        // Validation des données
        if (isset($data['expiration_date']) && strtotime($data['expiration_date']) <= strtotime(date('Y-m-d'))) {
            throw new Exception("La date d'expiration doit être dans le futur");
        }
        
        if (isset($data['price']) && $data['price'] <= 0) {
            throw new Exception("Le prix doit être positif");
        }
        
        if (isset($data['quantity']) && $data['quantity'] <= 0) {
            throw new Exception("La quantité doit être positive");
        }
        
        return $this->db->update($this->table, $data, 'id = ?', [$id]);
    }
    
    /**
     * Supprimer un produit
     */
    public function delete($id) {
        // Vérifier qu'il n'y a pas de réservations actives
        $hasReservations = $this->db->count('reservations', 'product_id = ? AND status IN (?, ?)', [$id, 'pending', 'confirmed']);
        if ($hasReservations > 0) {
            throw new Exception("Impossible de supprimer un produit avec des réservations actives");
        }
        
        return $this->db->delete($this->table, 'id = ?', [$id]);
    }
    
    /**
     * Mettre à jour le statut d'un produit
     */
    public function updateStatus($id, $status) {
        $validStatuses = ['available', 'reserved', 'sold', 'expired'];
        if (!in_array($status, $validStatuses)) {
            throw new Exception("Statut invalide");
        }
        
        return $this->db->update($this->table, ['status' => $status], 'id = ?', [$id]);
    }
    
    /**
     * Obtenir les produits expirant bientôt
     */
    public function getExpiringSoon($days = 3, $userId = null) {
        $sql = "SELECT p.*, u.name as seller_name,
                       DATEDIFF(p.expiration_date, CURDATE()) as days_until_expiration
                FROM {$this->table} p
                JOIN users u ON p.user_id = u.id
                WHERE p.status = 'available'
                AND p.expiration_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL ? DAY)";
        
        $params = [$days];
        
        if ($userId) {
            $sql .= " AND p.user_id = ?";
            $params[] = $userId;
        }
        
        $sql .= " ORDER BY p.expiration_date ASC";
        
        return $this->db->query($sql, $params);
    }
    
    /**
     * Obtenir les produits par catégorie
     */
    public function getByCategory($category, $limit = 10) {
        $sql = "SELECT p.*, u.name as seller_name,
                       DATEDIFF(p.expiration_date, CURDATE()) as days_until_expiration
                FROM {$this->table} p
                JOIN users u ON p.user_id = u.id
                WHERE p.category = ? 
                AND p.status = 'available'
                AND p.expiration_date > CURDATE()
                ORDER BY p.created_at DESC
                LIMIT ?";
        
        return $this->db->query($sql, [$category, $limit]);
    }
    
    /**
     * Obtenir les catégories disponibles
     */
    public function getCategories() {
        $sql = "SELECT DISTINCT category, COUNT(*) as product_count
                FROM {$this->table}
                WHERE status = 'available' AND expiration_date > CURDATE()
                GROUP BY category
                ORDER BY product_count DESC";
        
        return $this->db->query($sql);
    }
    
    /**
     * Obtenir les statistiques des produits
     */
    public function getStats($userId = null) {
        $sql = "SELECT 
                    category,
                    COUNT(*) as total,
                    COUNT(CASE WHEN status = 'available' THEN 1 END) as available,
                    COUNT(CASE WHEN status = 'sold' THEN 1 END) as sold,
                    COUNT(CASE WHEN status = 'expired' THEN 1 END) as expired,
                    AVG(price) as avg_price,
                    SUM(quantity) as total_quantity,
                    SUM(CASE WHEN status = 'sold' THEN quantity * price ELSE 0 END) as total_revenue
                FROM {$this->table}";
        
        $params = [];
        
        if ($userId) {
            $sql .= " WHERE user_id = ?";
            $params[] = $userId;
        }
        
        $sql .= " GROUP BY category ORDER BY total DESC";
        
        return $this->db->query($sql, $params);
    }
    
    /**
     * Rechercher des produits
     */
    public function search($query, $limit = 20) {
        $sql = "SELECT p.*, u.name as seller_name,
                       DATEDIFF(p.expiration_date, CURDATE()) as days_until_expiration,
                       MATCH(p.name, p.description) AGAINST(?) as relevance
                FROM {$this->table} p
                JOIN users u ON p.user_id = u.id
                WHERE p.status = 'available'
                AND p.expiration_date > CURDATE()
                AND (p.name LIKE ? OR p.description LIKE ?)
                ORDER BY relevance DESC, p.created_at DESC
                LIMIT ?";
        
        $searchTerm = '%' . $query . '%';
        return $this->db->query($sql, [$query, $searchTerm, $searchTerm, $limit]);
    }
    
    /**
     * Mettre à jour automatiquement les produits expirés
     */
    public function updateExpiredProducts() {
        $sql = "UPDATE {$this->table} 
                SET status = 'expired' 
                WHERE status = 'available' 
                AND expiration_date < CURDATE()";
        
        return $this->db->execute($sql);
    }
    
    /**
     * Obtenir les produits recommandés pour un utilisateur
     */
    public function getRecommendations($userId, $limit = 10) {
        // Basé sur l'historique d'achats et les préférences
        $sql = "SELECT p.*, u.name as seller_name,
                       DATEDIFF(p.expiration_date, CURDATE()) as days_until_expiration
                FROM {$this->table} p
                JOIN users u ON p.user_id = u.id
                WHERE p.status = 'available'
                AND p.expiration_date > CURDATE()
                AND p.user_id != ?
                ORDER BY RAND()
                LIMIT ?";
        
        return $this->db->query($sql, [$userId, $limit]);
    }
    
    /**
     * Calculer le nombre de jours jusqu'à l'expiration
     */
    private function getDaysUntilExpiration($expirationDate) {
        $today = new DateTime();
        $expiration = new DateTime($expirationDate);
        return $today->diff($expiration)->days;
    }
    
    /**
     * Obtenir les produits populaires
     */
    public function getPopular($limit = 10) {
        $sql = "SELECT p.*, u.name as seller_name,
                       COUNT(r.id) as reservation_count,
                       DATEDIFF(p.expiration_date, CURDATE()) as days_until_expiration
                FROM {$this->table} p
                JOIN users u ON p.user_id = u.id
                LEFT JOIN reservations r ON p.id = r.product_id
                WHERE p.status = 'available'
                AND p.expiration_date > CURDATE()
                GROUP BY p.id
                ORDER BY reservation_count DESC, p.created_at DESC
                LIMIT ?";
        
        return $this->db->query($sql, [$limit]);
    }
    
    /**
     * Vérifier si un produit est disponible pour réservation
     */
    public function isAvailableForReservation($id, $quantity) {
        $sql = "SELECT quantity, status 
                FROM {$this->table} 
                WHERE id = ? 
                AND status = 'available' 
                AND expiration_date > CURDATE()";
        
        $product = $this->db->queryOne($sql, [$id]);
        
        if (!$product) {
            return false;
        }
        
        // Vérifier la quantité disponible
        $reservedQuantity = $this->db->queryOne(
            "SELECT COALESCE(SUM(quantity), 0) as reserved 
             FROM reservations 
             WHERE product_id = ? AND status IN ('pending', 'confirmed')",
            [$id]
        )['reserved'];
        
        return ($product['quantity'] - $reservedQuantity) >= $quantity;
    }
    
    /**
     * Obtenir le stock disponible pour un produit
     */
    public function getAvailableStock($id) {
        $sql = "SELECT quantity FROM {$this->table} WHERE id = ?";
        $product = $this->db->queryOne($sql, [$id]);
        
        if (!$product) {
            return 0;
        }
        
        $reservedQuantity = $this->db->queryOne(
            "SELECT COALESCE(SUM(quantity), 0) as reserved 
             FROM reservations 
             WHERE product_id = ? AND status IN ('pending', 'confirmed')",
            [$id]
        )['reserved'];
        
        return $product['quantity'] - $reservedQuantity;
    }
}
