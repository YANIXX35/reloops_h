<?php
/**
 * Modèle User - Gestion des utilisateurs
 * RELOOPS - Plateforme agroalimentaire anti-gaspillage
 */

class User {
    private $db;
    private $table = 'users';
    
    public function __construct() {
        $this->db = Database::getInstance();
    }
    
    /**
     * Créer un nouvel utilisateur
     */
    public function create($data) {
        // Validation des données
        if (!isset($data['email']) || !isset($data['password']) || !isset($data['role'])) {
            throw new Exception("Email, mot de passe et rôle sont obligatoires");
        }
        
        // Vérifier si l'email existe déjà
        if ($this->emailExists($data['email'])) {
            throw new Exception("Cet email est déjà utilisé");
        }
        
        // Hasher le mot de passe
        $data['password'] = password_hash($data['password'], PASSWORD_DEFAULT);
        
        // Générer un token de vérification email
        $data['email_verification_token'] = bin2hex(random_bytes(32));
        
        // Insérer l'utilisateur
        $userId = $this->db->insert($this->table, $data);
        
        // Créer le profil associé
        $this->createProfile($userId);
        
        return $userId;
    }
    
    /**
     * Vérifier si un email existe déjà
     */
    public function emailExists($email, $excludeId = null) {
        $sql = "SELECT id FROM {$this->table} WHERE email = ?";
        $params = [$email];
        
        if ($excludeId) {
            $sql .= " AND id != ?";
            $params[] = $excludeId;
        }
        
        return $this->db->queryOne($sql, $params) !== false;
    }
    
    /**
     * Authentifier un utilisateur
     */
    public function authenticate($email, $password) {
        $sql = "SELECT * FROM {$this->table} WHERE email = ? AND status = 'active'";
        $user = $this->db->queryOne($sql, [$email]);
        
        if (!$user || !password_verify($password, $user['password'])) {
            return false;
        }
        
        // Vérifier si l'email est vérifié
        if (!$user['email_verified']) {
            throw new Exception("Veuillez vérifier votre email avant de vous connecter");
        }
        
        // Mettre à jour la dernière connexion
        $this->updateLastLogin($user['id']);
        
        return $user;
    }
    
    /**
     * Obtenir un utilisateur par son ID
     */
    public function getById($id) {
        $sql = "SELECT u.*, up.company_name, up.business_type, up.bio, up.impact_score, up.total_saved
                FROM {$this->table} u
                LEFT JOIN user_profiles up ON u.id = up.user_id
                WHERE u.id = ?";
        $user = $this->db->queryOne($sql, [$id]);
        
        if ($user) {
            // Ne pas inclure le mot de passe dans la réponse
            unset($user['password']);
            unset($user['email_verification_token']);
            unset($user['password_reset_token']);
        }
        
        return $user;
    }
    
    /**
     * Obtenir un utilisateur par son email
     */
    public function getByEmail($email) {
        $sql = "SELECT u.*, up.company_name, up.business_type, up.bio, up.impact_score, up.total_saved
                FROM {$this->table} u
                LEFT JOIN user_profiles up ON u.id = up.user_id
                WHERE u.email = ?";
        $user = $this->db->queryOne($sql, [$email]);
        
        if ($user) {
            unset($user['password']);
            unset($user['email_verification_token']);
            unset($user['password_reset_token']);
        }
        
        return $user;
    }
    
    /**
     * Mettre à jour un utilisateur
     */
    public function update($id, $data) {
        // Ne pas permettre la modification du mot de passe directement ici
        if (isset($data['password'])) {
            unset($data['password']);
        }
        
        // Vérifier si l'email est déjà utilisé par un autre utilisateur
        if (isset($data['email']) && $this->emailExists($data['email'], $id)) {
            throw new Exception("Cet email est déjà utilisé");
        }
        
        return $this->db->update($this->table, $data, 'id = ?', [$id]);
    }
    
    /**
     * Mettre à jour le mot de passe
     */
    public function updatePassword($id, $newPassword) {
        $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
        return $this->db->update($this->table, 
            ['password' => $hashedPassword], 
            'id = ?', 
            [$id]
        );
    }
    
    /**
     * Vérifier l'email d'un utilisateur
     */
    public function verifyEmail($token) {
        $sql = "SELECT id FROM {$this->table} WHERE email_verification_token = ?";
        $user = $this->db->queryOne($sql, [$token]);
        
        if (!$user) {
            return false;
        }
        
        return $this->db->update($this->table, 
            ['email_verified' => true, 'email_verification_token' => null], 
            'id = ?', 
            [$user['id']]
        );
    }
    
    /**
     * Générer un token de réinitialisation de mot de passe
     */
    public function generatePasswordResetToken($email) {
        $token = bin2hex(random_bytes(32));
        $expires = date('Y-m-d H:i:s', strtotime('+1 hour'));
        
        $updated = $this->db->update($this->table, 
            [
                'password_reset_token' => $token,
                'password_reset_expires' => $expires
            ], 
            'email = ?', 
            [$email]
        );
        
        return $updated ? $token : false;
    }
    
    /**
     * Réinitialiser le mot de passe
     */
    public function resetPassword($token, $newPassword) {
        $sql = "SELECT id FROM {$this->table} 
                WHERE password_reset_token = ? 
                AND password_reset_expires > NOW()";
        $user = $this->db->queryOne($sql, [$token]);
        
        if (!$user) {
            return false;
        }
        
        $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
        return $this->db->update($this->table, 
            [
                'password' => $hashedPassword,
                'password_reset_token' => null,
                'password_reset_expires' => null
            ], 
            'id = ?', 
            [$user['id']]
        );
    }
    
    /**
     * Suspendre un utilisateur
     */
    public function suspend($id, $reason = '') {
        $result = $this->db->update($this->table, 
            ['status' => 'suspended'], 
            'id = ?', 
            [$id]
        );
        
        if ($result && $reason) {
            // Logger la suspension
            $this->logAction($id, 'suspend', ['reason' => $reason]);
        }
        
        return $result;
    }
    
    /**
     * Réactiver un utilisateur
     */
    public function reactivate($id) {
        return $this->db->update($this->table, 
            ['status' => 'active'], 
            'id = ?', 
            [$id]
        );
    }
    
    /**
     * Obtenir la liste des utilisateurs avec pagination
     */
    public function getList($page = 1, $limit = 20, $filters = []) {
        $offset = ($page - 1) * $limit;
        
        $sql = "SELECT u.id, u.name, u.email, u.role, u.status, u.created_at,
                       up.company_name, up.impact_score
                FROM {$this->table} u
                LEFT JOIN user_profiles up ON u.id = up.user_id
                WHERE 1=1";
        
        $params = [];
        
        // Filtrage
        if (!empty($filters['role'])) {
            $sql .= " AND u.role = ?";
            $params[] = $filters['role'];
        }
        
        if (!empty($filters['status'])) {
            $sql .= " AND u.status = ?";
            $params[] = $filters['status'];
        }
        
        if (!empty($filters['search'])) {
            $sql .= " AND (u.name LIKE ? OR u.email LIKE ? OR up.company_name LIKE ?)";
            $searchTerm = '%' . $filters['search'] . '%';
            $params[] = $searchTerm;
            $params[] = $searchTerm;
            $params[] = $searchTerm;
        }
        
        $sql .= " ORDER BY u.created_at DESC LIMIT ? OFFSET ?";
        $params[] = $limit;
        $params[] = $offset;
        
        return $this->db->query($sql, $params);
    }
    
    /**
     * Compter le nombre total d'utilisateurs (pour pagination)
     */
    public function count($filters = []) {
        $sql = "SELECT COUNT(*) as count FROM {$this->table} u
                LEFT JOIN user_profiles up ON u.id = up.user_id
                WHERE 1=1";
        
        $params = [];
        
        if (!empty($filters['role'])) {
            $sql .= " AND u.role = ?";
            $params[] = $filters['role'];
        }
        
        if (!empty($filters['status'])) {
            $sql .= " AND u.status = ?";
            $params[] = $filters['status'];
        }
        
        if (!empty($filters['search'])) {
            $sql .= " AND (u.name LIKE ? OR u.email LIKE ? OR up.company_name LIKE ?)";
            $searchTerm = '%' . $filters['search'] . '%';
            $params[] = $searchTerm;
            $params[] = $searchTerm;
            $params[] = $searchTerm;
        }
        
        $result = $this->db->queryOne($sql, $params);
        return $result['count'] ?? 0;
    }
    
    /**
     * Obtenir les statistiques des utilisateurs
     */
    public function getStats() {
        $sql = "SELECT 
                    role,
                    COUNT(*) as total,
                    COUNT(CASE WHEN status = 'active' THEN 1 END) as active,
                    COUNT(CASE WHEN email_verified = 1 THEN 1 END) as verified,
                    DATE(created_at) as date
                FROM {$this->table}
                GROUP BY role, DATE(created_at)
                ORDER BY date DESC";
        
        return $this->db->query($sql);
    }
    
    /**
     * Mettre à jour la dernière connexion
     */
    private function updateLastLogin($id) {
        // Cette fonction pourrait être étendue pour logger plus d'informations
        // Pour l'instant, nous utilisons le timestamp updated_at automatique
    }
    
    /**
     * Créer le profil utilisateur associé
     */
    private function createProfile($userId) {
        $profileData = [
            'user_id' => $userId,
            'impact_score' => 0,
            'total_saved' => 0
        ];
        
        return $this->db->insert('user_profiles', $profileData);
    }
    
    /**
     * Logger une action utilisateur
     */
    private function logAction($userId, $action, $context = []) {
        $sql = "INSERT INTO audit_logs (user_id, action, table_name, record_id, new_values, ip_address, user_agent)
                VALUES (?, ?, 'users', ?, ?, ?, ?)";
        
        $this->db->execute($sql, [
            $userId,
            $action,
            $userId,
            json_encode($context),
            $_SERVER['REMOTE_ADDR'] ?? 'unknown',
            $_SERVER['HTTP_USER_AGENT'] ?? 'unknown'
        ]);
    }
    
    /**
     * Obtenir les utilisateurs par rôle
     */
    public function getByRole($role) {
        $sql = "SELECT u.*, up.company_name, up.business_type, up.bio
                FROM {$this->table} u
                LEFT JOIN user_profiles up ON u.id = up.user_id
                WHERE u.role = ? AND u.status = 'active'
                ORDER BY u.created_at DESC";
        
        return $this->db->query($sql, [$role]);
    }
    
    /**
     * Mettre à jour le score d'impact
     */
    public function updateImpactScore($userId, $score) {
        return $this->db->update('user_profiles', 
            ['impact_score' => $score], 
            'user_id = ?', 
            [$userId]
        );
    }
    
    /**
     * Mettre à jour le total économisé
     */
    public function updateTotalSaved($userId, $amount) {
        $sql = "UPDATE user_profiles 
                SET total_saved = total_saved + ? 
                WHERE user_id = ?";
        
        return $this->db->execute($sql, [$amount, $userId]);
    }
    
    /**
     * Supprimer un utilisateur (soft delete)
     */
    public function delete($id) {
        // Marquer comme suspendu plutôt que de supprimer
        return $this->suspend($id, 'Account deleted');
    }
}
