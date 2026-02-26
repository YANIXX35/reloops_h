<?php
/**
 * Modèle Reservation - Gestion des réservations de produits
 * RELOOPS - Plateforme agroalimentaire anti-gaspillage
 */

class Reservation {
    private $db;
    private $table = 'reservations';
    
    public function __construct() {
        $this->db = Database::getInstance();
    }
    
    /**
     * Créer une nouvelle réservation
     */
    public function create($data) {
        // Validation des données obligatoires
        $required = ['product_id', 'buyer_id', 'quantity', 'unit_price'];
        foreach ($required as $field) {
            if (!isset($data[$field]) || $data[$field'] <= 0) {
                throw new Exception("Le champ '{$field}' est obligatoire et doit être positif");
            }
        }
        
        // Vérifier que le produit existe et est disponible
        $product = $this->db->queryOne(
            "SELECT p.*, u.name as seller_name 
             FROM products p 
             JOIN users u ON p.user_id = u.id 
             WHERE p.id = ? AND p.status = 'available'",
            [$data['product_id']]
        );
        
        if (!$product) {
            throw new Exception("Produit non disponible");
        }
        
        // Vérifier que l'acheteur n'est pas le vendeur
        if ($product['user_id'] == $data['buyer_id']) {
            throw new Exception("Vous ne pouvez pas réserver votre propre produit");
        }
        
        // Vérifier que la quantité est disponible
        $availableStock = $this->getAvailableStock($data['product_id']);
        if ($availableStock < $data['quantity']) {
            throw new Exception("Quantité insuffisante. Stock disponible: {$availableStock}");
        }
        
        // Calculer le prix total
        $data['total_price'] = $data['quantity'] * $data['unit_price'];
        
        // Définir le statut par défaut
        if (!isset($data['status'])) {
            $data['status'] = 'pending';
        }
        
        // Démarrer une transaction
        $this->db->beginTransaction();
        
        try {
            // Créer la réservation
            $reservationId = $this->db->insert($this->table, $data);
            
            // Mettre à jour le statut du produit si tout est réservé
            $this->updateProductStatusIfFullyReserved($data['product_id']);
            
            // Créer une notification pour le vendeur
            $this->createNotification(
                $product['user_id'],
                'Nouvelle réservation',
                "Une réservation de {$data['quantity']} {$product['unit']} pour {$product['name']} a été effectuée.",
                'info',
                $reservationId,
                'reservation'
            );
            
            $this->db->commit();
            return $reservationId;
            
        } catch (Exception $e) {
            $this->db->rollback();
            throw $e;
        }
    }
    
    /**
     * Obtenir une réservation par son ID
     */
    public function getById($id) {
        $sql = "SELECT r.*, 
                       p.name as product_name, p.category, p.image_url, p.expiration_date,
                       u_buyer.name as buyer_name, u_buyer.email as buyer_email, u_buyer.role as buyer_role,
                       up_buyer.company_name as buyer_company,
                       u_seller.name as seller_name, u_seller.email as seller_email, u_seller.role as seller_role,
                       up_seller.company_name as seller_company
                FROM {$this->table} r
                JOIN products p ON r.product_id = p.id
                JOIN users u_buyer ON r.buyer_id = u_buyer.id
                JOIN users u_seller ON p.user_id = u_seller.id
                LEFT JOIN user_profiles up_buyer ON u_buyer.id = up_buyer.user_id
                LEFT JOIN user_profiles up_seller ON u_seller.id = up_seller.user_id
                WHERE r.id = ?";
        
        return $this->db->queryOne($sql, [$id]);
    }
    
    /**
     * Obtenir les réservations d'un acheteur
     */
    public function getByBuyer($buyerId, $status = null, $page = 1, $limit = 20) {
        $offset = ($page - 1) * $limit;
        
        $sql = "SELECT r.*, 
                       p.name as product_name, p.category, p.image_url, p.expiration_date,
                       u_seller.name as seller_name, up_seller.company_name as seller_company,
                       DATEDIFF(p.expiration_date, CURDATE()) as days_until_expiration
                FROM {$this->table} r
                JOIN products p ON r.product_id = p.id
                JOIN users u_seller ON p.user_id = u_seller.id
                LEFT JOIN user_profiles up_seller ON u_seller.id = up_seller.user_id
                WHERE r.buyer_id = ?";
        
        $params = [$buyerId];
        
        if ($status) {
            $sql .= " AND r.status = ?";
            $params[] = $status;
        }
        
        $sql .= " ORDER BY r.created_at DESC LIMIT ? OFFSET ?";
        $params[] = $limit;
        $params[] = $offset;
        
        return $this->db->query($sql, $params);
    }
    
    /**
     * Obtenir les réservations d'un vendeur
     */
    public function getBySeller($sellerId, $status = null, $page = 1, $limit = 20) {
        $offset = ($page - 1) * $limit;
        
        $sql = "SELECT r.*, 
                       p.name as product_name, p.category, p.image_url, p.expiration_date,
                       u_buyer.name as buyer_name, u_buyer.email as buyer_email,
                       up_buyer.company_name as buyer_company,
                       DATEDIFF(p.expiration_date, CURDATE()) as days_until_expiration
                FROM {$this->table} r
                JOIN products p ON r.product_id = p.id
                JOIN users u_buyer ON r.buyer_id = u_buyer.id
                LEFT JOIN user_profiles up_buyer ON u_buyer.id = up_buyer.user_id
                WHERE p.user_id = ?";
        
        $params = [$sellerId];
        
        if ($status) {
            $sql .= " AND r.status = ?";
            $params[] = $status;
        }
        
        $sql .= " ORDER BY r.created_at DESC LIMIT ? OFFSET ?";
        $params[] = $limit;
        $params[] = $offset;
        
        return $this->db->query($sql, $params);
    }
    
    /**
     * Confirmer une réservation (par le vendeur)
     */
    public function confirm($id, $sellerId) {
        // Vérifier que la réservation existe et est en attente
        $reservation = $this->getById($id);
        if (!$reservation || $reservation['status'] != 'pending') {
            throw new Exception("Réservation non trouvée ou déjà traitée");
        }
        
        // Vérifier que l'utilisateur est bien le vendeur
        $product = $this->db->queryOne("SELECT user_id FROM products WHERE id = ?", [$reservation['product_id']]);
        if ($product['user_id'] != $sellerId) {
            throw new Exception("Vous n'êtes pas autorisé à confirmer cette réservation");
        }
        
        $this->db->beginTransaction();
        
        try {
            // Mettre à jour le statut de la réservation
            $this->db->update($this->table, ['status' => 'confirmed'], 'id = ?', [$id]);
            
            // Créer la transaction
            $transactionData = [
                'reservation_id' => $id,
                'amount' => $reservation['total_price'],
                'commission_amount' => $reservation['total_price'] * 0.05, // 5% de commission
                'status' => 'pending',
                'transaction_reference' => $this->generateTransactionReference()
            ];
            
            $this->db->insert('transactions', $transactionData);
            
            // Notifier l'acheteur
            $this->createNotification(
                $reservation['buyer_id'],
                'Réservation confirmée',
                "Votre réservation pour {$reservation['product_name']} a été confirmée.",
                'success',
                $id,
                'reservation'
            );
            
            $this->db->commit();
            return true;
            
        } catch (Exception $e) {
            $this->db->rollback();
            throw $e;
        }
    }
    
    /**
     * Annuler une réservation
     */
    public function cancel($id, $userId, $reason = '') {
        $reservation = $this->getById($id);
        if (!$reservation) {
            throw new Exception("Réservation non trouvée");
        }
        
        // Vérifier que l'utilisateur est autorisé à annuler
        $canCancel = ($reservation['buyer_id'] == $userId) || 
                    ($this->getProductSellerId($reservation['product_id']) == $userId);
        
        if (!$canCancel) {
            throw new Exception("Vous n'êtes pas autorisé à annuler cette réservation");
        }
        
        // Seules les réservations pending ou confirmed peuvent être annulées
        if (!in_array($reservation['status'], ['pending', 'confirmed'])) {
            throw new Exception("Cette réservation ne peut plus être annulée");
        }
        
        $this->db->beginTransaction();
        
        try {
            // Mettre à jour le statut de la réservation
            $this->db->update($this->table, 
                ['status' => 'cancelled', 'notes' => $reason], 
                'id = ?', 
                [$id]
            );
            
            // Annuler la transaction si elle existe
            $transaction = $this->db->queryOne(
                "SELECT id FROM transactions WHERE reservation_id = ? AND status = 'pending'",
                [$id]
            );
            
            if ($transaction) {
                $this->db->update('transactions', ['status' => 'cancelled'], 'id = ?', [$transaction['id']]);
            }
            
            // Mettre à jour le statut du produit
            $this->updateProductStatusIfFullyReserved($reservation['product_id']);
            
            // Notifier l'autre partie
            $otherUserId = ($reservation['buyer_id'] == $userId) ? 
                          $this->getProductSellerId($reservation['product_id']) : 
                          $reservation['buyer_id'];
            
            $this->createNotification(
                $otherUserId,
                'Réservation annulée',
                "La réservation pour {$reservation['product_name']} a été annulée.",
                'warning',
                $id,
                'reservation'
            );
            
            $this->db->commit();
            return true;
            
        } catch (Exception $e) {
            $this->db->rollback();
            throw $e;
        }
    }
    
    /**
     * Marquer une réservation comme complétée
     */
    public function complete($id) {
        $reservation = $this->getById($id);
        if (!$reservation || $reservation['status'] != 'confirmed') {
            throw new Exception("Réservation non trouvée ou non confirmée");
        }
        
        $this->db->beginTransaction();
        
        try {
            // Mettre à jour le statut de la réservation
            $this->db->update($this->table, ['status' => 'completed'], 'id = ?', [$id]);
            
            // Mettre à jour le statut du produit
            $this->updateProductStatusIfFullyReserved($reservation['product_id']);
            
            // Mettre à jour la transaction
            $this->db->update('transactions', ['status' => 'completed'], 'reservation_id = ?', [$id]);
            
            // Mettre à jour le paiement
            $this->db->update('payments', ['payment_status' => 'completed'], 'transaction_id IN (
                SELECT id FROM transactions WHERE reservation_id = ?
            )', [$id]);
            
            // Mettre à jour les statistiques du vendeur
            $this->updateSellerStats($this->getProductSellerId($reservation['product_id']), $reservation['total_price']);
            
            // Notifier les deux parties
            $this->createNotification(
                $reservation['buyer_id'],
                'Réservation complétée',
                "Votre réservation pour {$reservation['product_name']} a été complétée. Merci !",
                'success',
                $id,
                'reservation'
            );
            
            $this->createNotification(
                $this->getProductSellerId($reservation['product_id']),
                'Vente complétée',
                "La vente de {$reservation['product_name']} a été complétée.",
                'success',
                $id,
                'reservation'
            );
            
            $this->db->commit();
            return true;
            
        } catch (Exception $e) {
            $this->db->rollback();
            throw $e;
        }
    }
    
    /**
     * Obtenir le stock disponible pour un produit
     */
    private function getAvailableStock($productId) {
        $sql = "SELECT p.quantity - COALESCE(SUM(r.quantity), 0) as available
                FROM products p
                LEFT JOIN reservations r ON p.id = r.product_id 
                    AND r.status IN ('pending', 'confirmed')
                WHERE p.id = ?
                GROUP BY p.id";
        
        $result = $this->db->queryOne($sql, [$productId]);
        return $result['available'] ?? 0;
    }
    
    /**
     * Mettre à jour le statut du produit si tout est réservé
     */
    private function updateProductStatusIfFullyReserved($productId) {
        $sql = "SELECT p.quantity, 
                       COALESCE(SUM(CASE WHEN r.status IN ('pending', 'confirmed') THEN r.quantity ELSE 0 END), 0) as reserved
                FROM products p
                LEFT JOIN reservations r ON p.id = r.product_id
                WHERE p.id = ?
                GROUP BY p.id";
        
        $result = $this->db->queryOne($sql, [$productId]);
        
        if ($result && $result['quantity'] <= $result['reserved']) {
            $this->db->update('products', ['status' => 'reserved'], 'id = ?', [$productId]);
        } else {
            $this->db->update('products', ['status' => 'available'], 'id = ?', [$productId]);
        }
    }
    
    /**
     * Obtenir l'ID du vendeur d'un produit
     */
    private function getProductSellerId($productId) {
        $result = $this->db->queryOne("SELECT user_id FROM products WHERE id = ?", [$productId]);
        return $result['user_id'] ?? null;
    }
    
    /**
     * Générer une référence de transaction unique
     */
    private function generateTransactionReference() {
        return 'TRX' . date('YmdHis') . strtoupper(substr(md5(uniqid()), 0, 6));
    }
    
    /**
     * Créer une notification
     */
    private function createNotification($userId, $title, $message, $type, $relatedId, $relatedType) {
        $notificationData = [
            'user_id' => $userId,
            'title' => $title,
            'message' => $message,
            'type' => $type,
            'related_id' => $relatedId,
            'related_type' => $relatedType
        ];
        
        $this->db->insert('notifications', $notificationData);
    }
    
    /**
     * Mettre à jour les statistiques du vendeur
     */
    private function updateSellerStats($sellerId, $amount) {
        // Mettre à jour le total économisé dans le profil
        $sql = "UPDATE user_profiles 
                SET total_saved = total_saved + ?,
                    impact_score = impact_score + ?
                WHERE user_id = ?";
        
        // Calculer le score d'impact (simple: 1 point par 10€ économisés)
        $impactScore = $amount / 10;
        
        $this->db->execute($sql, [$amount, $impactScore, $sellerId]);
    }
    
    /**
     * Obtenir les statistiques des réservations
     */
    public function getStats($userId = null, $userRole = null) {
        $sql = "SELECT 
                    r.status,
                    COUNT(*) as count,
                    SUM(r.total_price) as total_amount,
                    AVG(r.total_price) as avg_amount
                FROM {$this->table} r";
        
        $params = [];
        
        if ($userId && $userRole) {
            if ($userRole == 'buyer') {
                $sql .= " WHERE r.buyer_id = ?";
            } else {
                $sql .= " JOIN products p ON r.product_id = p.id WHERE p.user_id = ?";
            }
            $params[] = $userId;
        }
        
        $sql .= " GROUP BY r.status";
        
        return $this->db->query($sql, $params);
    }
    
    /**
     * Compter les réservations
     */
    public function count($userId = null, $userRole = null, $status = null) {
        $sql = "SELECT COUNT(*) as count FROM {$this->table} r";
        
        $params = [];
        
        if ($userId && $userRole) {
            if ($userRole == 'buyer') {
                $sql .= " WHERE r.buyer_id = ?";
            } else {
                $sql .= " JOIN products p ON r.product_id = p.id WHERE p.user_id = ?";
            }
            $params[] = $userId;
        }
        
        if ($status) {
            $sql .= ($userId ? " AND" : " WHERE") . " r.status = ?";
            $params[] = $status;
        }
        
        $result = $this->db->queryOne($sql, $params);
        return $result['count'] ?? 0;
    }
    
    /**
     * Obtenir l'historique des réservations pour un produit
     */
    public function getProductHistory($productId) {
        $sql = "SELECT r.*, u_buyer.name as buyer_name, up_buyer.company_name as buyer_company
                FROM {$this->table} r
                JOIN users u_buyer ON r.buyer_id = u_buyer.id
                LEFT JOIN user_profiles up_buyer ON u_buyer.id = up_buyer.user_id
                WHERE r.product_id = ?
                ORDER BY r.created_at DESC";
        
        return $this->db->query($sql, [$productId]);
    }
}
