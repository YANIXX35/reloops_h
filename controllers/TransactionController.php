<?php
/**
 * Contrôleur Transaction - Gestion des transactions
 * RELOOPS - Plateforme agroalimentaire anti-gaspillage
 */

require_once __DIR__ . '/../models/Transaction.php';
require_once __DIR__ . '/../models/Reservation.php';
require_once __DIR__ . '/../models/Payment.php';
require_once __DIR__ . '/../helpers/SecurityHelper.php';

class TransactionController {
    private $transactionModel;
    private $reservationModel;
    private $paymentModel;
    private $securityHelper;
    
    public function __construct() {
        $this->transactionModel = new Transaction();
        $this->reservationModel = new Reservation();
        $this->paymentModel = new Payment();
        $this->securityHelper = new SecurityHelper();
    }
    
    /**
     * Afficher les transactions de l'utilisateur
     */
    public function index() {
        $this->requireLogin();
        
        $page = max(1, intval($_GET['page'] ?? 1));
        $limit = 20;
        $status = $_GET['status'] ?? null;
        
        $userRole = $_SESSION['user_role'];
        $userId = $_SESSION['user_id'];
        
        if (in_array($userRole, ['agriculteur', 'commercial', 'transformateur'])) {
            $transactions = $this->transactionModel->getBySeller($userId, $status, $page, $limit);
        } else {
            $transactions = $this->transactionModel->getByBuyer($userId, $status, $page, $limit);
        }
        
        $totalTransactions = $this->transactionModel->count($userId, $userRole, $status);
        $totalPages = ceil($totalTransactions / $limit);
        
        include __DIR__ . '/../views/transactions/index.php';
    }
    
    /**
     * Afficher les détails d'une transaction
     */
    public function show($id) {
        $this->requireLogin();
        
        $transaction = $this->transactionModel->getById($id);
        
        if (!$transaction) {
            $_SESSION['error'] = "Transaction non trouvée.";
            $this->redirect('/transactions');
        }
        
        // Vérifier que l'utilisateur est autorisé à voir cette transaction
        if (!$this->canAccessTransaction($transaction)) {
            $_SESSION['error'] = "Accès non autorisé.";
            $this->redirect('/transactions');
        }
        
        // Obtenir le paiement associé
        $payment = $this->paymentModel->getByTransactionId($id);
        
        include __DIR__ . '/../views/transactions/show.php';
    }
    
    /**
     * Afficher le formulaire de paiement
     */
    public function payment($reservationId) {
        $this->requireLogin();
        
        $reservation = $this->reservationModel->getById($reservationId);
        
        if (!$reservation) {
            $_SESSION['error'] = "Réservation non trouvée.";
            $this->redirect('/buyer/reservations');
        }
        
        // Vérifier que l'utilisateur est l'acheteur
        if ($reservation['buyer_id'] != $_SESSION['user_id']) {
            $_SESSION['error'] = "Accès non autorisé.";
            $this->redirect('/buyer/reservations');
        }
        
        // Vérifier que la réservation est confirmée
        if ($reservation['status'] !== 'confirmed') {
            $_SESSION['error'] = "Cette réservation n'est pas encore confirmée.";
            $this->redirect('/buyer/reservations');
        }
        
        // Vérifier qu'une transaction n'existe pas déjà
        $existingTransaction = $this->transactionModel->getByReservationId($reservationId);
        if ($existingTransaction) {
            $_SESSION['error'] = "Une transaction existe déjà pour cette réservation.";
            $this->redirect('/transactions/' . $existingTransaction['id']);
        }
        
        $csrfToken = $this->securityHelper->generateCSRFToken();
        
        include __DIR__ . '/../views/transactions/payment.php';
    }
    
    /**
     * Traiter le paiement
     */
    public function processPayment($reservationId) {
        $this->requireLogin();
        
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('/transactions/payment/' . $reservationId);
        }
        
        if (!$this->securityHelper->validateCSRFToken($_POST['csrf_token'])) {
            $_SESSION['error'] = "Erreur de sécurité. Veuillez réessayer.";
            $this->redirect('/transactions/payment/' . $reservationId);
        }
        
        try {
            $reservation = $this->reservationModel->getById($reservationId);
            
            if (!$reservation || $reservation['buyer_id'] != $_SESSION['user_id']) {
                throw new Exception("Réservation non trouvée ou non autorisée.");
            }
            
            if ($reservation['status'] !== 'confirmed') {
                throw new Exception("Cette réservation n'est pas encore confirmée.");
            }
            
            // Créer la transaction
            $transactionData = [
                'reservation_id' => $reservationId,
                'amount' => $reservation['total_price'],
                'status' => 'pending'
            ];
            
            $transactionId = $this->transactionModel->create($transactionData);
            
            // Traiter le paiement selon la méthode choisie
            $paymentMethod = $_POST['payment_method'] ?? '';
            
            switch ($paymentMethod) {
                case 'credit_card':
                    $cardData = [
                        'card_number' => $_POST['card_number'] ?? '',
                        'expiry_month' => $_POST['expiry_month'] ?? '',
                        'expiry_year' => $_POST['expiry_year'] ?? '',
                        'cvv' => $_POST['cvv'] ?? '',
                        'holder_name' => $_POST['holder_name'] ?? ''
                    ];
                    $result = $this->paymentModel->processCreditCard($transactionId, $cardData);
                    break;
                    
                case 'mobile_money':
                    $mobileData = [
                        'phone_number' => $_POST['phone_number'] ?? '',
                        'operator' => $_POST['operator'] ?? '',
                        'pin' => $_POST['pin'] ?? ''
                    ];
                    $result = $this->paymentModel->processMobileMoney($transactionId, $mobileData);
                    break;
                    
                case 'bank_transfer':
                    $transferData = [
                        'reference' => $_POST['transfer_reference'] ?? ''
                    ];
                    $result = $this->paymentModel->processBankTransfer($transactionId, $transferData);
                    break;
                    
                default:
                    throw new Exception("Méthode de paiement invalide.");
            }
            
            if ($result['success']) {
                $_SESSION['success'] = "Paiement traité avec succès !";
                $this->redirect('/transactions/' . $result['payment_id']);
            } else {
                throw new Exception("Erreur lors du traitement du paiement.");
            }
            
        } catch (Exception $e) {
            $_SESSION['error'] = $e->getMessage();
            $_SESSION['old_input'] = $_POST;
            $this->redirect('/transactions/payment/' . $reservationId);
        }
    }
    
    /**
     * Demander un remboursement
     */
    public function refund($id) {
        $this->requireLogin();
        
        $transaction = $this->transactionModel->getById($id);
        
        if (!$transaction) {
            $_SESSION['error'] = "Transaction non trouvée.";
            $this->redirect('/transactions');
        }
        
        // Seuls les vendeurs peuvent demander des remboursements
        $userRole = $_SESSION['user_role'];
        $userId = $_SESSION['user_id'];
        
        if (!in_array($userRole, ['agriculteur', 'commercial', 'transformateur'])) {
            $_SESSION['error'] = "Accès non autorisé.";
            $this->redirect('/transactions');
        }
        
        // Vérifier que la transaction appartient au vendeur
        if ($transaction['seller_id'] != $userId) {
            $_SESSION['error'] = "Accès non autorisé.";
            $this->redirect('/transactions');
        }
        
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $csrfToken = $this->securityHelper->generateCSRFToken();
            include __DIR__ . '/../views/transactions/refund.php';
            return;
        }
        
        if (!$this->securityHelper->validateCSRFToken($_POST['csrf_token'])) {
            $_SESSION['error'] = "Erreur de sécurité. Veuillez réessayer.";
            $this->redirect('/transactions/' . $id . '/refund');
        }
        
        try {
            $reason = trim($_POST['reason'] ?? '');
            if (empty($reason)) {
                throw new Exception("La raison du remboursement est obligatoire.");
            }
            
            $this->transactionModel->refund($id, $reason);
            
            $_SESSION['success'] = "Remboursement effectué avec succès.";
            $this->redirect('/transactions/' . $id);
            
        } catch (Exception $e) {
            $_SESSION['error'] = $e->getMessage();
            $_SESSION['old_input'] = $_POST;
            $this->redirect('/transactions/' . $id . '/refund');
        }
    }
    
    /**
     * Afficher les statistiques des transactions
     */
    public function stats() {
        $this->requireLogin();
        
        $period = $_GET['period'] ?? 'month';
        $userRole = $_SESSION['user_role'];
        $userId = $_SESSION['user_id'];
        
        $stats = $this->transactionModel->getStats($userId, $userRole, $period);
        $revenue = $this->transactionModel->getTotalRevenue($period);
        
        header('Content-Type: application/json');
        
        echo json_encode([
            'success' => true,
            'stats' => $stats,
            'revenue' => $revenue,
            'period' => $period
        ]);
    }
    
    /**
     * Afficher l'historique des transactions (pour export)
     */
    public function history() {
        $this->requireLogin();
        
        $userRole = $_SESSION['user_role'];
        $userId = $_SESSION['user_id'];
        
        $period = $_GET['period'] ?? 'month';
        $format = $_GET['format'] ?? 'json';
        
        if ($format === 'csv') {
            $this->exportCSV($userId, $userRole, $period);
        } else {
            $transactions = $this->transactionModel->getByPeriod($period, 100);
            
            // Filtrer par utilisateur
            $userTransactions = array_filter($transactions, function($t) use ($userId, $userRole) {
                if (in_array($userRole, ['agriculteur', 'commercial', 'transformateur'])) {
                    return $this->isSellerTransaction($t, $userId);
                } else {
                    return $t['buyer_id'] == $userId;
                }
            });
            
            header('Content-Type: application/json');
            echo json_encode([
                'success' => true,
                'transactions' => array_values($userTransactions)
            ]);
        }
    }
    
    /**
     * Valider un paiement par virement (admin)
     */
    public function validateTransfer($paymentId) {
        $this->requireAdminRole();
        
        try {
            $this->paymentModel->validateBankTransfer($paymentId);
            $_SESSION['success'] = "Paiement validé avec succès.";
        } catch (Exception $e) {
            $_SESSION['error'] = $e->getMessage();
        }
        
        $this->redirect('/admin/payments');
    }
    
    /**
     * Afficher les paiements en attente (admin)
     */
    public function pendingPayments() {
        $this->requireAdminRole();
        
        $pendingPayments = $this->paymentModel->getPendingValidations();
        
        include __DIR__ . '/../views/transactions/pending_payments.php';
    }
    
    /**
     * Afficher les transactions échouées
     */
    public function failedTransactions() {
        $this->requireLogin();
        
        $userRole = $_SESSION['user_role'];
        $userId = $_SESSION['user_id'];
        
        if ($userRole === 'admin') {
            $failedTransactions = $this->transactionModel->getFailedTransactions();
        } else {
            $failedTransactions = $this->transactionModel->getByBuyer($userId, 'failed');
            if (in_array($userRole, ['agriculteur', 'commercial', 'transformateur'])) {
                $sellerFailed = $this->transactionModel->getBySeller($userId, 'failed');
                $failedTransactions = array_merge($failedTransactions, $sellerFailed);
            }
        }
        
        include __DIR__ . '/../views/transactions/failed.php';
    }
    
    /**
     * Exporter les transactions en CSV
     */
    private function exportCSV($userId, $userRole, $period) {
        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename="transactions_' . $period . '_' . date('Y-m-d') . '.csv"');
        
        $output = fopen('php://output', 'w');
        
        fputcsv($output, ['ID', 'Date', 'Montant', 'Statut', 'Produit', 'Autre partie']);
        
        $transactions = $this->transactionModel->getByPeriod($period, 1000);
        
        foreach ($transactions as $transaction) {
            // Filtrer par utilisateur
            if (!$this->canAccessTransaction($transaction)) {
                continue;
            }
            
            fputcsv($output, [
                $transaction['id'],
                $transaction['created_at'],
                $transaction['amount'],
                $transaction['status'],
                $transaction['product_name'],
                ($userRole === 'buyer') ? $transaction['seller_name'] : $transaction['buyer_name']
            ]);
        }
        
        fclose($output);
    }
    
    /**
     * Vérifier si l'utilisateur peut accéder à la transaction
     */
    private function canAccessTransaction($transaction) {
        $userRole = $_SESSION['user_role'];
        $userId = $_SESSION['user_id'];
        
        if ($userRole === 'admin') {
            return true;
        }
        
        if ($userRole === 'consommateur') {
            return $transaction['buyer_id'] == $userId;
        }
        
        if (in_array($userRole, ['agriculteur', 'commercial', 'transformateur'])) {
            return $this->isSellerTransaction($transaction, $userId);
        }
        
        return false;
    }
    
    /**
     * Vérifier si la transaction appartient au vendeur
     */
    private function isSellerTransaction($transaction, $sellerId) {
        return $transaction['seller_id'] == $sellerId;
    }
    
    /**
     * Vérifier si l'utilisateur est connecté
     */
    private function requireLogin() {
        if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
            $_SESSION['error'] = "Vous devez être connecté pour accéder à cette page.";
            $this->redirect('/login');
        }
    }
    
    /**
     * Exiger le rôle administrateur
     */
    private function requireAdminRole() {
        if (!$this->requireLogin() || $_SESSION['user_role'] !== 'admin') {
            $_SESSION['error'] = "Accès non autorisé.";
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
