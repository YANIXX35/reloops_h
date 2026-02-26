<?php
/**
 * Modèle Payment - Gestion des paiements
 * RELOOPS - Plateforme agroalimentaire anti-gaspillage
 */

class Payment {
    private $db;
    private $table = 'payments';
    
    public function __construct() {
        $this->db = Database::getInstance();
    }
    
    /**
     * Créer un nouveau paiement
     */
    public function create($data) {
        // Validation des données obligatoires
        $required = ['transaction_id', 'payment_method'];
        foreach ($required as $field) {
            if (!isset($data[$field]) || $data[$field'] === '') {
                throw new Exception("Le champ '{$field}' est obligatoire");
            }
        }
        
        // Vérifier que la transaction existe
        $transaction = $this->db->queryOne(
            "SELECT t.*, r.buyer_id 
             FROM transactions t 
             JOIN reservations r ON t.reservation_id = r.id 
             WHERE t.id = ?",
            [$data['transaction_id']]
        );
        
        if (!$transaction) {
            throw new Exception("Transaction non trouvée");
        }
        
        // Vérifier qu'un paiement n'existe pas déjà pour cette transaction
        $existingPayment = $this->getByTransactionId($data['transaction_id']);
        if ($existingPayment) {
            throw new Exception("Un paiement existe déjà pour cette transaction");
        }
        
        // Validation de la méthode de paiement
        $validMethods = ['credit_card', 'mobile_money', 'bank_transfer', 'cash'];
        if (!in_array($data['payment_method'], $validMethods)) {
            throw new Exception("Méthode de paiement invalide");
        }
        
        // Définir le statut par défaut
        if (!isset($data['payment_status'])) {
            $data['payment_status'] = 'pending';
        }
        
        // Générer une référence de paiement si non fournie
        if (!isset($data['payment_reference'])) {
            $data['payment_reference'] = $this->generatePaymentReference();
        }
        
        return $this->db->insert($this->table, $data);
    }
    
    /**
     * Obtenir un paiement par son ID
     */
    public function getById($id) {
        $sql = "SELECT p.*, 
                       t.reservation_id, t.amount as transaction_amount, t.status as transaction_status,
                       r.buyer_id, r.product_id,
                       p_product.name as product_name, p_product.category,
                       u_buyer.name as buyer_name, u_buyer.email as buyer_email,
                       u_seller.name as seller_name, u_seller.email as seller_email
                FROM {$this->table} p
                JOIN transactions t ON p.transaction_id = t.id
                JOIN reservations r ON t.reservation_id = r.id
                JOIN products p_product ON r.product_id = p_product.id
                JOIN users u_buyer ON r.buyer_id = u_buyer.id
                JOIN users u_seller ON p_product.user_id = u_seller.id
                WHERE p.id = ?";
        
        return $this->db->queryOne($sql, [$id]);
    }
    
    /**
     * Obtenir un paiement par l'ID de transaction
     */
    public function getByTransactionId($transactionId) {
        $sql = "SELECT p.*, 
                       t.amount as transaction_amount, t.status as transaction_status,
                       r.buyer_id,
                       p_product.name as product_name
                FROM {$this->table} p
                JOIN transactions t ON p.transaction_id = t.id
                JOIN reservations r ON t.reservation_id = r.id
                JOIN products p_product ON r.product_id = p_product.id
                WHERE p.transaction_id = ?";
        
        return $this->db->queryOne($sql, [$transactionId]);
    }
    
    /**
     * Obtenir les paiements d'un utilisateur
     */
    public function getByUser($userId, $status = null, $page = 1, $limit = 20) {
        $offset = ($page - 1) * $limit;
        
        $sql = "SELECT p.*, 
                       t.amount as transaction_amount,
                       r.product_id,
                       p_product.name as product_name, p_product.category, p_product.image_url,
                       u_other.name as other_party_name, up_other.company_name as other_party_company
                FROM {$this->table} p
                JOIN transactions t ON p.transaction_id = t.id
                JOIN reservations r ON t.reservation_id = r.id
                JOIN products p_product ON r.product_id = p_product.id
                JOIN users u_buyer ON r.buyer_id = u_buyer.id
                JOIN users u_seller ON p_product.user_id = u_seller.id
                LEFT JOIN user_profiles up_buyer ON u_buyer.id = up_buyer.user_id
                LEFT JOIN user_profiles up_seller ON u_seller.id = up_seller.user_id
                LEFT JOIN users u_other ON (CASE WHEN r.buyer_id = ? THEN p_product.user_id ELSE r.buyer_id END) = u_other.id
                LEFT JOIN user_profiles up_other ON u_other.id = up_other.user_id
                WHERE (r.buyer_id = ? OR p_product.user_id = ?)";
        
        $params = [$userId, $userId, $userId];
        
        if ($status) {
            $sql .= " AND p.payment_status = ?";
            $params[] = $status;
        }
        
        $sql .= " ORDER BY p.created_at DESC LIMIT ? OFFSET ?";
        $params[] = $limit;
        $params[] = $offset;
        
        return $this->db->query($sql, $params);
    }
    
    /**
     * Mettre à jour le statut d'un paiement
     */
    public function updateStatus($id, $status, $gatewayResponse = null) {
        $validStatuses = ['pending', 'processing', 'completed', 'failed', 'cancelled'];
        if (!in_array($status, $validStatuses)) {
            throw new Exception("Statut de paiement invalide");
        }
        
        $this->db->beginTransaction();
        
        try {
            // Préparer les données de mise à jour
            $updateData = ['payment_status' => $status];
            
            if ($gatewayResponse) {
                $updateData['gateway_response'] = json_encode($gatewayResponse);
            }
            
            // Mettre à jour le statut du paiement
            $result = $this->db->update($this->table, $updateData, 'id = ?', [$id]);
            
            // Récupérer les détails du paiement
            $payment = $this->getById($id);
            
            if ($status == 'completed') {
                // Mettre à jour le statut de la transaction
                $this->db->update('transactions', ['status' => 'completed'], 'id = ?', [$payment['transaction_id']]);
                
                // Mettre à jour le statut de la réservation
                $this->db->update('reservations', ['status' => 'confirmed'], 'id = ?', [$payment['reservation_id']]);
                
                // Mettre à jour les statistiques du vendeur
                $this->updateSellerStats($payment['seller_id'], $payment['transaction_amount']);
                
                // Notifier les deux parties
                $this->createNotification(
                    $payment['buyer_id'],
                    'Paiement réussi',
                    "Votre paiement de {$payment['transaction_amount']}€ pour {$payment['product_name']} a été traité avec succès.",
                    'success',
                    $id,
                    'payment'
                );
                
                $this->createNotification(
                    $payment['seller_id'],
                    'Paiement reçu',
                    "Vous avez reçu un paiement de {$payment['transaction_amount']}€ pour {$payment['product_name']}.",
                    'success',
                    $id,
                    'payment'
                );
                
            } elseif ($status == 'failed') {
                // Mettre à jour le statut de la transaction
                $this->db->update('transactions', ['status' => 'failed'], 'id = ?', [$payment['transaction_id']]);
                
                // Notifier l'acheteur
                $this->createNotification(
                    $payment['buyer_id'],
                    'Paiement échoué',
                    "Le paiement pour {$payment['product_name']} a échoué. Veuillez réessayer ou contacter le support.",
                    'error',
                    $id,
                    'payment'
                );
                
            } elseif ($status == 'cancelled') {
                // Mettre à jour le statut de la transaction
                $this->db->update('transactions', ['status' => 'cancelled'], 'id = ?', [$payment['transaction_id']]);
                
                // Mettre à jour le statut de la réservation
                $this->db->update('reservations', ['status' => 'cancelled'], 'id = ?', [$payment['reservation_id']]);
                
                // Notifier l'acheteur
                $this->createNotification(
                    $payment['buyer_id'],
                    'Paiement annulé',
                    "Le paiement pour {$payment['product_name']} a été annulé.",
                    'warning',
                    $id,
                    'payment'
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
     * Traiter un paiement par carte de crédit
     */
    public function processCreditCard($transactionId, $cardData) {
        // Validation des données de carte
        $required = ['card_number', 'expiry_month', 'expiry_year', 'cvv', 'holder_name'];
        foreach ($required as $field) {
            if (!isset($cardData[$field]) || empty($cardData[$field])) {
                throw new Exception("Le champ '{$field}' est obligatoire");
            }
        }
        
        // Créer le paiement
        $paymentId = $this->create([
            'transaction_id' => $transactionId,
            'payment_method' => 'credit_card',
            'payment_status' => 'processing'
        ]);
        
        // Simuler le traitement du paiement (en production, intégrer avec une vraie API)
        $processingResult = $this->simulatePaymentProcessing($cardData);
        
        if ($processingResult['success']) {
            $this->updateStatus($paymentId, 'completed', $processingResult);
            return ['success' => true, 'payment_id' => $paymentId];
        } else {
            $this->updateStatus($paymentId, 'failed', $processingResult);
            throw new Exception($processingResult['message'] ?? 'Échec du paiement');
        }
    }
    
    /**
     * Traiter un paiement Mobile Money
     */
    public function processMobileMoney($transactionId, $mobileData) {
        $required = ['phone_number', 'operator', 'pin'];
        foreach ($required as $field) {
            if (!isset($mobileData[$field]) || empty($mobileData[$field])) {
                throw new Exception("Le champ '{$field}' est obligatoire");
            }
        }
        
        $paymentId = $this->create([
            'transaction_id' => $transactionId,
            'payment_method' => 'mobile_money',
            'payment_status' => 'processing'
        ]);
        
        $processingResult = $this->simulateMobileMoneyProcessing($mobileData);
        
        if ($processingResult['success']) {
            $this->updateStatus($paymentId, 'completed', $processingResult);
            return ['success' => true, 'payment_id' => $paymentId];
        } else {
            $this->updateStatus($paymentId, 'failed', $processingResult);
            throw new Exception($processingResult['message'] ?? 'Échec du paiement Mobile Money');
        }
    }
    
    /**
     * Traiter un paiement par virement bancaire
     */
    public function processBankTransfer($transactionId, $transferData) {
        $paymentId = $this->create([
            'transaction_id' => $transactionId,
            'payment_method' => 'bank_transfer',
            'payment_status' => 'pending',
            'payment_reference' => $transferData['reference'] ?? null
        ]);
        
        // Pour les virements bancaires, le paiement reste en attente de validation manuelle
        $this->createNotification(
            $this->getTransactionBuyerId($transactionId),
            'Instructions de virement',
            "Veuillez effectuer un virement bancaire avec la référence: {$paymentId}",
            'info',
            $paymentId,
            'payment'
        );
        
        return ['success' => true, 'payment_id' => $paymentId, 'status' => 'pending'];
    }
    
    /**
     * Valider manuellement un paiement par virement
     */
    public function validateBankTransfer($paymentId) {
        $payment = $this->getById($paymentId);
        
        if (!$payment || $payment['payment_method'] != 'bank_transfer') {
            throw new Exception("Paiement non valide");
        }
        
        if ($payment['payment_status'] != 'pending') {
            throw new Exception("Ce paiement a déjà été traité");
        }
        
        return $this->updateStatus($paymentId, 'completed', [
            'validated_by' => 'admin',
            'validated_at' => date('Y-m-d H:i:s')
        ]);
    }
    
    /**
     * Obtenir les statistiques des paiements
     */
    public function getStats($period = 'month') {
        $dateCondition = $this->getDateCondition($period);
        
        $sql = "SELECT 
                    payment_method,
                    payment_status,
                    COUNT(*) as count,
                    SUM(t.amount) as total_amount
                FROM {$this->table} p
                JOIN transactions t ON p.transaction_id = t.id
                WHERE p.created_at >= {$dateCondition}
                GROUP BY payment_method, payment_status
                ORDER BY count DESC";
        
        return $this->db->query($sql);
    }
    
    /**
     * Obtenir les paiements en attente de validation
     */
    public function getPendingValidations() {
        $sql = "SELECT p.*, 
                       t.amount as transaction_amount,
                       r.buyer_id,
                       p_product.name as product_name,
                       u_buyer.name as buyer_name, u_buyer.email as buyer_email
                FROM {$this->table} p
                JOIN transactions t ON p.transaction_id = t.id
                JOIN reservations r ON t.reservation_id = r.id
                JOIN products p_product ON r.product_id = p_product.id
                JOIN users u_buyer ON r.buyer_id = u_buyer.id
                WHERE p.payment_method = 'bank_transfer'
                AND p.payment_status = 'pending'
                ORDER BY p.created_at ASC";
        
        return $this->db->query($sql);
    }
    
    /**
     * Obtenir les paiements échoués récents
     */
    public function getRecentFailures($limit = 20) {
        $sql = "SELECT p.*, 
                       t.amount as transaction_amount,
                       r.buyer_id,
                       p_product.name as product_name,
                       u_buyer.name as buyer_name
                FROM {$this->table} p
                JOIN transactions t ON p.transaction_id = t.id
                JOIN reservations r ON t.reservation_id = r.id
                JOIN products p_product ON r.product_id = p_product.id
                JOIN users u_buyer ON r.buyer_id = u_buyer.id
                WHERE p.payment_status = 'failed'
                ORDER BY p.created_at DESC
                LIMIT ?";
        
        return $this->db->query($sql, [$limit]);
    }
    
    /**
     * Générer une référence de paiement unique
     */
    private function generatePaymentReference() {
        return 'PAY' . date('YmdHis') . strtoupper(substr(md5(uniqid()), 0, 6));
    }
    
    /**
     * Simuler le traitement de paiement par carte (à remplacer par une vraie API)
     */
    private function simulatePaymentProcessing($cardData) {
        // Simulation simple - en production, intégrer avec Stripe, PayPal, etc.
        sleep(1); // Simuler le temps de traitement
        
        // Validation basique du numéro de carte
        if (strlen($cardData['card_number']) < 13 || strlen($card_data['card_number']) > 19) {
            return ['success' => false, 'message' => 'Numéro de carte invalide'];
        }
        
        // Simulation de succès/échec aléatoire (90% de succès)
        if (rand(1, 100) <= 90) {
            return [
                'success' => true,
                'transaction_id' => 'sim_' . uniqid(),
                'auth_code' => rand(100000, 999999)
            ];
        } else {
            return ['success' => false, 'message' => 'Fonds insuffisants'];
        }
    }
    
    /**
     * Simuler le traitement Mobile Money (à remplacer par une vraie API)
     */
    private function simulateMobileMoneyProcessing($mobileData) {
        sleep(1);
        
        // Validation du numéro de téléphone
        if (!preg_match('/^[0-9]{8,15}$/', $mobileData['phone_number'])) {
            return ['success' => false, 'message' => 'Numéro de téléphone invalide'];
        }
        
        // Simulation de succès/échec aléatoire (85% de succès)
        if (rand(1, 100) <= 85) {
            return [
                'success' => true,
                'transaction_id' => 'mm_' . uniqid(),
                'operator_ref' => rand(1000000, 9999999)
            ];
        } else {
            return ['success' => false, 'message' => 'Solde insuffisant ou service indisponible'];
        }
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
     * Obtenir l'ID de l'acheteur pour une transaction
     */
    private function getTransactionBuyerId($transactionId) {
        $sql = "SELECT r.buyer_id 
                FROM transactions t 
                JOIN reservations r ON t.reservation_id = r.id 
                WHERE t.id = ?";
        
        $result = $this->db->queryOne($sql, [$transactionId]);
        return $result['buyer_id'] ?? null;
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
     * Compter les paiements
     */
    public function count($userId = null, $status = null) {
        $sql = "SELECT COUNT(*) as count FROM {$this->table} p
                JOIN transactions t ON p.transaction_id = t.id
                JOIN reservations r ON t.reservation_id = r.id";
        
        $params = [];
        
        if ($userId) {
            $sql .= " WHERE (r.buyer_id = ? OR EXISTS (
                SELECT 1 FROM products pr WHERE pr.id = r.product_id AND pr.user_id = ?
            ))";
            $params[] = $userId;
            $params[] = $userId;
        }
        
        if ($status) {
            $sql .= ($userId ? " AND" : " WHERE") . " p.payment_status = ?";
            $params[] = $status;
        }
        
        $result = $this->db->queryOne($sql, $params);
        return $result['count'] ?? 0;
    }
}
