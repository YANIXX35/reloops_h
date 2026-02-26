<?php
/**
 * Configuration de la base de données
 * RELOOPS - Plateforme agroalimentaire anti-gaspillage
 */

class Database {
    private $host = 'localhost';
    private $db_name = 'reloops';
    private $username = 'root';
    private $password = '';
    private $charset = 'utf8mb4';
    private $pdo;

    /**
     * Singleton pattern - Instance unique de la connexion
     */
    private static $instance = null;

    /**
     * Obtenir l'instance unique de la base de données
     */
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Constructeur privé pour le pattern Singleton
     */
    private function __construct() {
        $this->connect();
    }

    /**
     * Établir la connexion à la base de données
     */
    private function connect() {
        try {
            $dsn = "mysql:host={$this->host};dbname={$this->db_name};charset={$this->charset}";
            
            $options = [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
                PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES {$this->charset}",
                PDO::ATTR_PERSISTENT => true
            ];

            $this->pdo = new PDO($dsn, $this->username, $this->password, $options);
            
        } catch (PDOException $e) {
            // Affichage temporaire pour debug
            echo "<div style='background: #f8d7da; color: #721c24; padding: 20px; margin: 20px; border-radius: 10px; border: 1px solid #f5c6cb;'>";
            echo "<h3>❌ Erreur PDO Debug:</h3>";
            echo "<p><strong>Message:</strong> " . $e->getMessage() . "</p>";
            echo "<p><strong>Code:</strong> " . $e->getCode() . "</p>";
            echo "<p><strong>Hôte:</strong> {$this->host}</p>";
            echo "<p><strong>Base:</strong> {$this->db_name}</p>";
            echo "<p><strong>Utilisateur:</strong> {$this->username}</p>";
            echo "</div>";
            
            // Logger l'erreur
            error_log("Erreur de connexion BDD: " . $e->getMessage());
            
            // Message d'erreur générique pour l'utilisateur
            throw new Exception("Impossible de se connecter à la base de données. Veuillez réessayer plus tard.");
        }
    }

    /**
     * Obtenir l'objet PDO
     */
    public function getConnection() {
        return $this->pdo;
    }

    /**
     * Exécuter une requête préparée
     */
    public function prepare($sql) {
        return $this->pdo->prepare($sql);
    }

    /**
     * Démarrer une transaction
     */
    public function beginTransaction() {
        return $this->pdo->beginTransaction();
    }

    /**
     * Valider une transaction
     */
    public function commit() {
        return $this->pdo->commit();
    }

    /**
     * Annuler une transaction
     */
    public function rollback() {
        return $this->pdo->rollBack();
    }

    /**
     * Obtenir le dernier ID inséré
     */
    public function lastInsertId() {
        return $this->pdo->lastInsertId();
    }

    /**
     * Vérifier si une table existe
     */
    public function tableExists($tableName) {
        $stmt = $this->pdo->prepare("SHOW TABLES LIKE ?");
        $stmt->execute([$tableName]);
        return $stmt->rowCount() > 0;
    }

    /**
     * Obtenir les informations sur une table
     */
    public function getTableInfo($tableName) {
        $stmt = $this->pdo->prepare("DESCRIBE {$tableName}");
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * Exécuter une requête et retourner tous les résultats
     */
    public function query($sql, $params = []) {
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * Exécuter une requête et retourner une seule ligne
     */
    public function queryOne($sql, $params = []) {
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetch();
    }

    /**
     * Exécuter une requête d'insertion/update/delete
     */
    public function execute($sql, $params = []) {
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute($params);
    }

    /**
     * Compter le nombre de lignes
     */
    public function count($table, $where = '', $params = []) {
        $sql = "SELECT COUNT(*) as count FROM {$table}";
        if (!empty($where)) {
            $sql .= " WHERE {$where}";
        }
        $result = $this->queryOne($sql, $params);
        return $result['count'] ?? 0;
    }

    /**
     * Insérer des données dans une table
     */
    public function insert($table, $data) {
        $columns = implode(', ', array_keys($data));
        $placeholders = implode(', ', array_fill(0, count($data), '?'));
        $values = array_values($data);
        
        $sql = "INSERT INTO {$table} ({$columns}) VALUES ({$placeholders})";
        $this->execute($sql, $values);
        return $this->lastInsertId();
    }

    /**
     * Mettre à jour des données dans une table
     */
    public function update($table, $data, $where, $whereParams = []) {
        $setClause = [];
        foreach (array_keys($data) as $column) {
            $setClause[] = "{$column} = ?";
        }
        $setClause = implode(', ', $setClause);
        
        $sql = "UPDATE {$table} SET {$setClause} WHERE {$where}";
        $params = array_merge(array_values($data), $whereParams);
        
        return $this->execute($sql, $params);
    }

    /**
     * Supprimer des données d'une table
     */
    public function delete($table, $where, $params = []) {
        $sql = "DELETE FROM {$table} WHERE {$where}";
        return $this->execute($sql, $params);
    }

    /**
     * Obtenir les paramètres de configuration depuis la base de données
     */
    public function getSetting($key, $default = null) {
        $sql = "SELECT setting_value FROM system_settings WHERE setting_key = ?";
        $result = $this->queryOne($sql, [$key]);
        return $result['setting_value'] ?? $default;
    }

    /**
     * Définir un paramètre de configuration
     */
    public function setSetting($key, $value, $description = '') {
        $sql = "INSERT INTO system_settings (setting_key, setting_value, description) 
                VALUES (?, ?, ?) 
                ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), 
                                        description = VALUES(description)";
        return $this->execute($sql, [$key, $value, $description]);
    }

    /**
     * Logger une erreur dans la base de données
     */
    public function logError($message, $context = []) {
        $sql = "INSERT INTO error_logs (message, context, ip_address, user_agent, created_at) 
                VALUES (?, ?, ?, ?, NOW())";
        $this->execute($sql, [
            $message,
            json_encode($context),
            $_SERVER['REMOTE_ADDR'] ?? 'unknown',
            $_SERVER['HTTP_USER_AGENT'] ?? 'unknown'
        ]);
    }

    /**
     * Obtenir les statistiques de la base de données
     */
    public function getStats() {
        $stats = [];
        
        // Statistiques utilisateurs
        $stats['users'] = [
            'total' => $this->count('users'),
            'active' => $this->count('users', 'status = ?', ['active']),
            'verified' => $this->count('users', 'email_verified = ?', [true])
        ];
        
        // Statistiques produits
        $stats['products'] = [
            'total' => $this->count('products'),
            'available' => $this->count('products', 'status = ?', ['available']),
            'expiring_soon' => $this->count('products', 'expiration_date <= DATE_ADD(CURDATE(), INTERVAL 3 DAY) AND status = ?', ['available'])
        ];
        
        // Statistiques transactions
        $stats['transactions'] = [
            'total' => $this->count('transactions'),
            'completed' => $this->count('transactions', 'status = ?', ['completed']),
            'total_amount' => $this->queryOne("SELECT COALESCE(SUM(amount), 0) as total FROM transactions WHERE status = 'completed'")['total'] ?? 0
        ];
        
        return $stats;
    }

    /**
     * Nettoyer les anciennes données (maintenance)
     */
    public function cleanup() {
        $this->beginTransaction();
        
        try {
            // Supprimer les notifications lues de plus de 30 jours
            $this->execute("DELETE FROM notifications WHERE is_read = 1 AND created_at < DATE_SUB(NOW(), INTERVAL 30 DAY)");
            
            // Supprimer les logs d'audit de plus de 90 jours
            $this->execute("DELETE FROM audit_logs WHERE created_at < DATE_SUB(NOW(), INTERVAL 90 DAY)");
            
            // Archiver les transactions terminées de plus d'1 an
            // $this->execute("UPDATE transactions SET archived = 1 WHERE status = 'completed' AND created_at < DATE_SUB(NOW(), INTERVAL 1 YEAR)");
            
            $this->commit();
            return true;
        } catch (Exception $e) {
            $this->rollback();
            $this->logError('Cleanup failed', ['error' => $e->getMessage()]);
            return false;
        }
    }

    /**
     * Empêcher le clonage du singleton
     */
    private function __clone() {}

    /**
     * Empêcher la désérialisation du singleton
     */
    public function __wakeup() {
        throw new Exception("Cannot unserialize singleton");
    }
}
