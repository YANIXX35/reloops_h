<?php
/**
 * Modèle Transaction - Gestion des transactions financières
 * RELOOPS - Plateforme agroalimentaire anti-gaspillage
 */

class Transaction {
    private $db;
    private $table = 'transactions';
    
    public function __construct() {
        $this->db = Database::getInstance();
    }
    
    /**
     * Créer une nouvelle transaction
     */
    public function create($data) {
        // Validation des données obligatoires
        $required = ['reservation_id', 'amount', 'status'];
        foreach ($required as $field) {
            if (!isset($data[$field]) || $data[$field'] === '') {
                throw new Exception("Le champ '{$field}' est obligatoire");
            }
        }
        
        // Vérifier que la réservation existe
        $reservation = $this->db->queryOne(
            "SELECT r.*, p.user_id as seller_id 
             FROM reservations r 
             JOIN products p ON r.product_id = p.id 
             WHERE r.id = ?",
            [$data['reservation_id']]
        );
        
        if (!$reservation) {
            throw new Exception("Réservation non trouvée");
        }
        
        // Vérifier qu'une transaction n'existe pas déjà pour cette réservation
        $existingTransaction = $this->getByReservationId($data['reservation_id']);
        if ($existingTransaction) {
            throw new Exception("Une transaction existe déjà pour cette réservation");
        }
        
        // Calculer la commission si non spécifiée
        if (!isset($data['commission_amount'])) {
            $commissionRate = $this->db->getSetting('commission_rate', 5);
            $data['commission_amount'] = $data['amount'] * ($commissionRate / 100);
        }
        
        // Générer une référence de transaction si non fournie
        if (!isset($data['transaction_reference'])) {
            $data['transaction_reference'] = $this->generateReference();
        }
        
        return $this->db->insert($this->table, $data);
    }
    
    /**
     * Obtenir une transaction par son ID
     */
    public function getById($id) {
        $sql = "SELECT t.*, 
                       r.buyer_id, r.product_id, r.quantity, r.total_price as reservation_amount,
                       p.name as product_name, p.category,
                       u_buyer.name as buyer_name, u_buyer.email as buyer_email,
                       u_seller.name as seller_name, u_seller.email as seller_email,
                       up_buyer.company_name as buyer_company,
                       up_seller.company_name as seller_company
                FROM {$this->table} t
                JOIN reservations r ON t.reservation_id = r.id
                JOIN products p ON r.product_id = p.id
                JOIN users u_buyer ON r.buyer_id = u_buyer.id
                JOIN users u_seller ON p.user_id = u_seller.id
                LEFT JOIN user_profiles up_buyer ON u_buyer.id = up_buyer.user_id
                LEFT JOIN user_profiles up_seller ON u_seller.id = up_seller.user_id
                WHERE t.id = ?";
        
        return $this->db->queryOne($sql, [$id]);
    }
    
    /**
     * Obtenir une transaction par l'ID de réservation
     */
    public function getByReservationId($reservationId) {
        $sql = "SELECT t.*, 
                       r.buyer_id, r.product_id,
                       p.name as product_name,
                       u_buyer.name as buyer_name,
                       u_seller.name as seller_name
                FROM {$this->table} t
                JOIN reservations r ON t.reservation_id = r.id
                JOIN products p ON r.product_id = p.id
                JOIN users u_buyer ON r.buyer_id = u_buyer.id
                JOIN users u_seller ON p.user_id = u_seller.id
                WHERE t.reservation_id = ?";
        
        return $this->db->queryOne($sql, [$reservationId]);
    }
    
    /**
     * Obtenir les transactions d'un acheteur
     */
    public function getByBuyer($buyerId, $status = null, $page = 1, $limit = 20) {
        $offset = ($page - 1) * $limit;
        
        $sql = "SELECT t.*, 
                       r.product_id, r.quantity,
                       p.name as product_name, p.category, p.image_url,
                       u_seller.name as seller_name, up_seller.company_name as seller_company
                FROM {$this->table} t
                JOIN reservations r ON t.reservation_id = r.id
                JOIN products p ON r.product_id = p.id
                JOIN users u_seller ON p.user_id = u_seller.id
                LEFT JOIN user_profiles up_seller ON u_seller.id = up_seller.user_id
                WHERE r.buyer_id = ?";
        
        $params = [$buyerId];
        
        if ($status) {
            $sql .= " AND t.status = ?";
            $params[] = $status;
        }
        
        $sql .= " ORDER BY t.created_at DESC LIMIT ? OFFSET ?";
        $params[] = $limit;
        $params[] = $offset;
        
        return $this->db->query($sql, $params);
    }
    
    /**
     * Obtenir les transactions d'un vendeur
     */
    public function getBySeller($sellerId, $status = null, $page = 1, $limit = 20) {
        $offset = ($page - 1) * $limit;
        
        $sql = "SELECT t.*, 
                       r.product_id, r.quantity,
                       p.name as product_name, p.category, p.image_url,
                       u_buyer.name as buyer_name, up_buyer.company_name as buyer_company
                FROM {$this->table} t
                JOIN reservations r ON t.reservation_id = r.id
                JOIN products p ON r.product_id = p.id
                JOIN users u_buyer ON r.buyer_id = u_buyer.id
                LEFT JOIN user_profiles up_buyer ON u_buyer.id = up_buyer.user_id
                WHERE p.user_id = ?";
        
        $params = [$sellerId];
        
        if ($status) {
            $sql .= " AND t.status = ?";
            $params[] = $status;
        }
        
        $sql .= " ORDER BY t.created_at DESC LIMIT ? OFFSET ?";
        $params[] = $limit;
        $params[] = $offset;
        
        return $this->db->query($sql, $params);
    }
    
    /**
     * Mettre à jour le statut d'une transaction
     */
    public function updateStatus($id, $status) {
        $validStatuses = ['pending', 'completed', 'failed', 'refunded'];
        if (!in_array($status, $validStatuses)) {
            throw new Exception("Statut de transaction invalide");
        }
        
        $this->db->beginTransaction();
        
        try {
            // Mettre à jour le statut de la transaction
            $result = $this->db->update($this->table, ['status' => $status], 'id = ?', [$id]);
            
            // Récupérer les détails de la transaction
            $transaction = $this->getById($id);
            
            if ($status == 'completed') {
                // Mettre à jour le statut de la réservation
                $this->db->update('reservations', ['status' => 'confirmed'], 'id = ?', [$transaction['reservation_id']]);
                
                // Mettre à jour les statistiques du vendeur
                $this->updateSellerStats($transaction['seller_id'], $transaction['amount']);
                
                // Notifier les deux parties
                $this->createNotification(
                    $transaction['buyer_id'],
                    'Paiement confirmé',
                    "Votre paiement de {$transaction['amount']}€ pour {$transaction['product_name']} a été confirmé.",
                    'success',
                    $id,
                    'transaction'
                );
                
                $this->createNotification(
                    $transaction['seller_id'],
                    'Paiement reçu',
                    "Vous avez reçu un paiement de {$transaction['amount']}€ pour {$transaction['product_name']}.",
                    'success',
                    $id,
                    'transaction'
                );
                
            } elseif ($status == 'failed') {
                // Mettre à jour le statut de la réservation
                $this->db->update('reservations', ['status' => 'pending'], 'id = ?', [$transaction['reservation_id']]);
                
                // Notifier l'acheteur
                $this->createNotification(
                    $transaction['buyer_id'],
                    'Paiement échoué',
                    "Le paiement pour {$transaction['product_name']} a échoué. Veuillez réessayer.",
                    'error',
                    $id,
                    'transaction'
                );
                
            } elseif ($status == 'refunded') {
                // Mettre à jour le statut de la réservation
                $this->db->update('reservations', ['status' => 'cancelled'], 'id = ?', [$transaction['reservation_id']]);
                
                // Notifier les deux parties
                $this->createNotification(
                    $transaction['buyer_id'],
                    'Remboursement effectué',
                    "Un remboursement de {$transaction['amount']}€ a été effectué pour {$transaction['product_name']}.",
                    'info',
                    $id,
                    'transaction'
                );
                
                $this->createNotification(
                    $transaction['seller_id'],
                    'Remboursement émis',
                    "Un remboursement de {$transaction['amount']}€ a été émis pour {$transaction['product_name']}.",
                    'info',
                    $id,
                    'transaction'
                );
            }
            
            $this->db->commit();
            return $result;
            
        } catch (Exception $e) {
            $this->db->rollback();
            throw $e;
        }
    }
    
    /**
     * Traiter un remboursement
     */
    public function refund($id, $reason = '') {
        $transaction = $this->getById($id);
        
        if (!$transaction) {
            throw new Exception("Transaction non trouvée");
        }
        
        if ($transaction['status'] != 'completed') {
            throw new Exception("Seules les transactions complétées peuvent être remboursées");
        }
        
        $this->db->beginTransaction();
        
        try {
            // Mettre à jour le statut de la transaction
            $this->updateStatus($id, 'refunded');
            
            // Mettre à jour le paiement
            $this->db->update('payments', ['payment_status' => 'refunded'], 'transaction_id = ?', [$id]);
            
            // Logger le remboursement
            $this->logRefund($id, $reason);
            
            $this->db->commit();
            return true;
            
        } catch (Exception $e) {
            $this->db->rollback();
            throw $e;
        }
    }
    
    /**
     * Obtenir les statistiques des transactions
     */
    public function getStats($userId = null, $userRole = null, $period = 'month') {
        $dateCondition = $this->getDateCondition($period);
        
        $sql = "SELECT 
                    COUNT(*) as total_transactions,
                    SUM(amount) as total_amount,
                    SUM(commission_amount) as total_commission,
                    AVG(amount) as avg_amount,
                    MIN(amount) as min_amount,
                    MAX(amount) as max_amount,
                    DATE(created_at) as date
                FROM {$this->table}
                WHERE status = 'completed'
                AND created_at >= {$dateCondition}";
        
        $params = [];
        
        if ($userId && $userRole) {
            if ($userRole == 'buyer') {
                $sql .= " AND reservation_id IN (
                    SELECT id FROM reservations WHERE buyer_id = ?
                )";
            } else {
                $sql .= " AND reservation_id IN (
                    SELECT r.id FROM reservations r 
                    JOIN products p ON r.product_id = p.id 
                    WHERE p.user_id = ?
                )";
            }
            $params[] = $userId;
        }
        
        $sql .= " GROUP BY DATE(created_at) ORDER BY date DESC";
        
        return $this->db->query($sql, $params);
    }
    
    /**
     * Obtenir le chiffre d'affaires total
     */
    public function getTotalRevenue($period = 'month') {
        $dateCondition = $this->getDateCondition($period);
        
        $sql = "SELECT 
                    SUM(amount) as total_revenue,
                    SUM(commission_amount) as total_commission,
                    COUNT(*) as transaction_count
                FROM {$this->table}
                WHERE status = 'completed'
                AND created_at >= {$dateCondition}";
        
        return $this->db->queryOne($sql);
    }
    
    /**
     * Obtenir les transactions par période
     */
    public function getByPeriod($period = 'month', $limit = 12) {
        $dateFormat = $this->getDateFormat($period);
        
        $sql = "SELECT 
                    DATE_FORMAT(created_at, '{$dateFormat}') as period,
                    COUNT(*) as transaction_count,
                    SUM(amount) as total_amount,
                    SUM(commission_amount) as commission_amount,
                    AVG(amount) as avg_amount
                FROM {$this->table}
                WHERE status = 'completed'
                GROUP BY DATE_FORMAT(created_at, '{$dateFormat}')
                ORDER BY period DESC
                LIMIT ?";
        
        return $this->db->query($sql, [$limit]);
    }
    
    /**
     * Obtenir les transactions en attente de paiement
     */
    public function getPendingPayments() {
        $sql = "SELECT t.*, 
                       r.buyer_id, r.product_id,
                       p.name as product_name,
                       u_buyer.name as buyer_name, u_buyer.email as buyer_email,
                       u_seller.name as seller_name
                FROM {$this->table} t
                JOIN reservations r ON t.reservation_id = r.id
                JOIN products p ON r.product_id = p.id
                JOIN users u_buyer ON r.buyer_id = u_buyer.id
                JOIN users u_seller ON p.user_id = u_seller.id
                WHERE t.status = 'pending'
                ORDER BY t.created_at ASC";
        
        return $this->db->query($sql);
    }
    
    /**
     * Obtenir les transactions échouées
     */
    public function getFailedTransactions($limit = 50) {
        $sql = "SELECT t.*, 
                       r.buyer_id, r.product_id,
                       p.name as product_name,
                       u_buyer.name as buyer_name,
                       u_seller.name as seller_name
                FROM {$this->table} t
                JOIN reservations r ON t.reservation_id = r.id
                JOIN products p ON r.product_id = p.id
                JOIN users u_buyer ON r.buyer_id = u_buyer.id
                JOIN users u_seller ON p.user_id = u_seller.id
                WHERE t.status = 'failed'
                ORDER BY t.created_at DESC
                LIMIT ?";
        
        return $this->db->query($sql, [$limit]);
    }
    
    /**
     * Vérifier si une référence de transaction existe déjà
     */
    public function referenceExists($reference) {
        $sql = "SELECT id FROM {$this->table} WHERE transaction_reference = ?";
        return $this->db->queryOne($sql, [$reference]) !== false;
    }
    
    /**
     * Obtenir le montant total des commissions
     */
    public function getTotalCommission($period = 'month') {
        $dateCondition = $this->getDateCondition($period);
        
        $sql = "SELECT SUM(commission_amount) as total_commission
                FROM {$this->table}
                WHERE status = 'completed'
                AND created_at >= {$dateCondition}";
        
        $result = $this->db->queryOne($sql);
        return $result['total_commission'] ?? 0;
    }
    
    /**
     * Générer une référence de transaction unique
     */
    private function generateReference() {
        do {
            $reference = 'TRX' . date('YmdHis') . strtoupper(substr(md5(uniqid()), 0, 6));
        } while ($this->referenceExists($reference));
        
        return $reference;
    }
    
    /**
     * Mettre à jour les statistiques du vendeur
     */
    private function updateSellerStats($sellerId, $amount) {
        $sql = "UPDATE user_profiles 
                SET total_saved = total_saved + ?,
                    impact_score = impact_score + ?
                WHERE user_id = ?";
        
        $impactScore = $amount / 10; // 1 point par 10€
        
        $this->db->execute($sql, [$amount, $impactScore, $sellerId]);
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
     * Logger un remboursement
     */
    private function logRefund($transactionId, $reason) {
        $sql = "INSERT INTO audit_logs (action, table_name, record_id, new_values, ip_address, user_agent)
                VALUES ('REFUND', 'transactions', ?, ?, ?, ?)";
        
        $this->db->execute($sql, [
            $transactionId,
            json_encode(['reason' => $reason]),
            $_SERVER['REMOTE_ADDR'] ?? 'unknown',
            $_SERVER['HTTP_USER_AGENT'] ?? 'unknown'
        ]);
    }
    
    /**
     * Obtenir la condition de date selon la période
     */
    private function getDateCondition($period) {
        switch ($period) {
            case 'day':
                return "DATE_SUB(CURDATE(), INTERVAL 1 DAY)";
            case 'week':
                return "DATE_SUB(CURDATE(), INTERVAL 1 WEEK)";
            case 'month':
                return "DATE_SUB(CURDATE(), INTERVAL 1 MONTH)";
            case 'year':
                return "DATE_SUB(CURDATE(), INTERVAL 1 YEAR)";
            default:
                return "DATE_SUB(CURDATE(), INTERVAL 1 MONTH)";
        }
    }
    
    /**
     * Obtenir le format de date selon la période
     */
    private function getDateFormat($period) {
        switch ($period) {
            case 'day':
                return '%Y-%m-%d %H:00:00';
            case 'week':
                return '%Y-%u';
            case 'month':
                return '%Y-%m';
            case 'year':
                return '%Y';
            default:
                return '%Y-%m';
        }
    }
    
    /**
     * Compter les transactions
     */
    public function count($userId = null, $userRole = null, $status = null) {
        $sql = "SELECT COUNT(*) as count FROM {$this->table} t";
        
        $params = [];
        
        if ($userId && $userRole) {
            $sql .= " JOIN reservations r ON t.reservation_id = r.id";
            if ($userRole == 'buyer') {
                $sql .= " WHERE r.buyer_id = ?";
            } else {
                $sql .= " JOIN products p ON r.product_id = p.id WHERE p.user_id = ?";
            }
            $params[] = $userId;
        }
        
        if ($status) {
            $sql .= ($userId ? " AND" : " WHERE") . " t.status = ?";
            $params[] = $status;
        }
        
        $result = $this->db->queryOne($sql, $params);
        return $result['count'] ?? 0;
    }
}
