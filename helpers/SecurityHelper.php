<?php
/**
 * Helper de sécurité
 * RELOOPS - Plateforme agroalimentaire anti-gaspillage
 */

class SecurityHelper {
    
    /**
     * Générer un token CSRF
     */
    public function generateCSRFToken() {
        if (!isset($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
            $_SESSION['csrf_token_time'] = time();
        }
        
        return $_SESSION['csrf_token'];
    }
    
    /**
     * Valider un token CSRF
     */
    public function validateCSRFToken($token) {
        if (!isset($_SESSION['csrf_token']) || !isset($_SESSION['csrf_token_time'])) {
            return false;
        }
        
        // Vérifier que le token correspond
        if (!hash_equals($_SESSION['csrf_token'], $token)) {
            return false;
        }
        
        // Vérifier que le token n'est pas trop vieux (1 heure)
        if (time() - $_SESSION['csrf_token_time'] > 3600) {
            unset($_SESSION['csrf_token']);
            unset($_SESSION['csrf_token_time']);
            return false;
        }
        
        return true;
    }
    
    /**
     * Régénérer le token CSRF
     */
    public function regenerateCSRFToken() {
        unset($_SESSION['csrf_token']);
        unset($_SESSION['csrf_token_time']);
        return $this->generateCSRFToken();
    }
    
    /**
     * Nettoyer les entrées utilisateur
     */
    public function sanitizeInput($input) {
        if (is_array($input)) {
            return array_map([$this, 'sanitizeInput'], $input);
        }
        
        return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
    }
    
    /**
     * Valider un email
     */
    public function validateEmail($email) {
        $email = filter_var(trim(strtolower($email)), FILTER_SANITIZE_EMAIL);
        return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
    }
    
    /**
     * Valider un mot de passe
     */
    public function validatePassword($password) {
        if (empty($password)) {
            return ['valid' => false, 'message' => 'Le mot de passe est obligatoire'];
        }
        
        if (strlen($password) < 8) {
            return ['valid' => false, 'message' => 'Le mot de passe doit contenir au moins 8 caractères'];
        }
        
        if (!preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d).+$/', $password)) {
            return ['valid' => false, 'message' => 'Le mot de passe doit contenir au moins une majuscule, une minuscule et un chiffre'];
        }
        
        if (!preg_match('/^[a-zA-Z0-9!@#$%^&*()_+\-=\[\]{};\':"\\|,.<>\/?]+$/', $password)) {
            return ['valid' => false, 'message' => 'Le mot de passe contient des caractères non autorisés'];
        }
        
        return ['valid' => true, 'message' => 'Mot de passe valide'];
    }
    
    /**
     * Générer un mot de passe aléatoire
     */
    public function generateRandomPassword($length = 12) {
        $chars = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789!@#$%^&*';
        $password = '';
        
        for ($i = 0; $i < $length; $i++) {
            $password .= $chars[random_int(0, strlen($chars) - 1)];
        }
        
        return $password;
    }
    
    /**
     * Hasher un mot de passe
     */
    public function hashPassword($password) {
        return password_hash($password, PASSWORD_DEFAULT, ['cost' => 12]);
    }
    
    /**
     * Vérifier un mot de passe
     */
    public function verifyPassword($password, $hash) {
        return password_verify($password, $hash);
    }
    
    /**
     * Générer un token sécurisé
     */
    public function generateSecureToken($length = 32) {
        return bin2hex(random_bytes($length));
    }
    
    /**
     * Générer un token avec expiration
     */
    public function generateExpiringToken($expiresIn = 3600) {
        return [
            'token' => $this->generateSecureToken(),
            'expires_at' => time() + $expiresIn
        ];
    }
    
    /**
     * Vérifier si un token est expiré
     */
    public function isTokenExpired($expiresAt) {
        return time() > $expiresAt;
    }
    
    /**
     * Masquer une adresse email
     */
    public function maskEmail($email) {
        $parts = explode('@', $email);
        if (count($parts) !== 2) {
            return $email;
        }
        
        $name = $parts[0];
        $domain = $parts[1];
        
        if (strlen($name) <= 2) {
            $maskedName = str_repeat('*', strlen($name));
        } else {
            $maskedName = substr($name, 0, 2) . str_repeat('*', strlen($name) - 2);
        }
        
        return $maskedName . '@' . $domain;
    }
    
    /**
     * Masquer un numéro de téléphone
     */
    public function maskPhone($phone) {
        // Supprimer tous les caractères non numériques
        $phone = preg_replace('/[^0-9]/', '', $phone);
        
        if (strlen($phone) <= 4) {
            return str_repeat('*', strlen($phone));
        }
        
        $visible = substr($phone, -4);
        $masked = str_repeat('*', strlen($phone) - 4) . $visible;
        
        return $masked;
    }
    
    /**
     * Valider un numéro de téléphone
     */
    public function validatePhone($phone) {
        // Accepte les formats internationaux et locaux
        $phone = preg_replace('/[^0-9+]/', '', $phone);
        
        // Vérifier la longueur (entre 9 et 15 chiffres)
        if (strlen($phone) < 9 || strlen($phone) > 15) {
            return false;
        }
        
        // Vérifier qu'il commence par un + ou un chiffre
        return preg_match('/^\+?[0-9]+$/', $phone);
    }
    
    /**
     * Limiter la longueur d'une chaîne
     */
    public function limitString($string, $length = 100, $suffix = '...') {
        if (strlen($string) <= $length) {
            return $string;
        }
        
        return substr($string, 0, $length - strlen($suffix)) . $suffix;
    }
    
    /**
     * Nettoyer le nom de fichier
     */
    public function sanitizeFilename($filename) {
        // Supprimer les caractères dangereux
        $filename = preg_replace('/[^a-zA-Z0-9._-]/', '', $filename);
        
        // Limiter la longueur
        if (strlen($filename) > 255) {
            $extension = pathinfo($filename, PATHINFO_EXTENSION);
            $name = pathinfo($filename, PATHINFO_FILENAME);
            $filename = substr($name, 0, 255 - strlen($extension) - 1) . '.' . $extension;
        }
        
        return $filename;
    }
    
    /**
     * Valider un type de fichier
     */
    public function validateFileType($filename, $allowedTypes) {
        $extension = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        return in_array($extension, $allowedTypes);
    }
    
    /**
     * Obtenir l'adresse IP réelle du client
     */
    public function getRealIpAddress() {
        $headers = [
            'HTTP_X_FORWARDED_FOR',
            'HTTP_X_REAL_IP',
            'HTTP_CLIENT_IP',
            'REMOTE_ADDR'
        ];
        
        foreach ($headers as $header) {
            if (!empty($_SERVER[$header])) {
                $ips = explode(',', $_SERVER[$header]);
                $ip = trim($ips[0]);
                
                if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                    return $ip;
                }
            }
        }
        
        return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    }
    
    /**
     * Obtenir le User Agent nettoyé
     */
    public function getCleanUserAgent() {
        $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? '';
        
        // Limiter la longueur et supprimer les caractères dangereux
        return substr($this->sanitizeInput($userAgent), 0, 500);
    }
    
    /**
     * Créer un hash pour les URLs
     */
    public function createUrlHash($data) {
        return hash('sha256', serialize($data) . time() . random_bytes(16));
    }
    
    /**
     * Vérifier si une URL est sécurisée
     */
    public function isSecureUrl($url) {
        return parse_url($url, PHP_URL_SCHEME) === 'https';
    }
    
    /**
     * Valider une URL
     */
    public function validateUrl($url) {
        if (empty($url)) {
            return false;
        }
        
        return filter_var($url, FILTER_VALIDATE_URL) !== false;
    }
    
    /**
     * Échapper le HTML pour l'affichage
     */
    public function escape($string) {
        return htmlspecialchars($string, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
    
    /**
     * Nettoyer le HTML (pour le contenu autorisé)
     */
    public function cleanHtml($html) {
        // Utiliser HTMLPurifier si disponible, sinon nettoyage basique
        if (class_exists('HTMLPurifier')) {
            $purifier = new HTMLPurifier();
            return $purifier->purify($html);
        }
        
        // Nettoyage basique - supprimer les balises dangereuses
        $dangerousTags = ['script', 'iframe', 'object', 'embed', 'form', 'input', 'textarea'];
        $dangerousAttributes = ['onclick', 'onload', 'onerror', 'onmouseover', 'onmouseout'];
        
        foreach ($dangerousTags as $tag) {
            $html = preg_replace('/<' . $tag . '.*?>.*?<\/' . $tag . '>/is', '', $html);
            $html = preg_replace('/<' . $tag . '.*?\/>/is', '', $html);
        }
        
        foreach ($dangerousAttributes as $attr) {
            $html = preg_replace('/\s*' . $attr . '\s*=\s*["\'][^"\']*["\']/', '', $html);
        }
        
        return $html;
    }
    
    /**
     * Générer une chaîne aléatoire
     */
    public function randomString($length = 10, $chars = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ') {
        $string = '';
        for ($i = 0; $i < $length; $i++) {
            $string .= $chars[random_int(0, strlen($chars) - 1)];
        }
        return $string;
    }
    
    /**
     * Valider un montant monétaire
     */
    public function validateAmount($amount, $min = 0, $max = 999999.99) {
        if (!is_numeric($amount)) {
            return false;
        }
        
        $amount = floatval($amount);
        
        return $amount >= $min && $amount <= $max;
    }
    
    /**
     * Formater un montant monétaire
     */
    public function formatAmount($amount, $currency = 'EUR') {
        return number_format($amount, 2, ',', ' ') . ' ' . $currency;
    }
    
    /**
     * Valider une date
     */
    public function validateDate($date, $format = 'Y-m-d') {
        $d = DateTime::createFromFormat($format, $date);
        return $d && $d->format($format) === $date;
    }
    
    /**
     * Vérifier si une date est dans le futur
     */
    public function isFutureDate($date) {
        $d = new DateTime($date);
        $now = new DateTime();
        return $d > $now;
    }
    
    /**
     * Calculer l'âge d'une date
     */
    public function calculateAge($date) {
        $d = new DateTime($date);
        $now = new DateTime();
        return $d->diff($now)->days;
    }
    
    /**
     * Journaliser une tentative d'attaque
     */
    public function logAttack($type, $details = []) {
        $logData = [
            'type' => $type,
            'ip_address' => $this->getRealIpAddress(),
            'user_agent' => $this->getCleanUserAgent(),
            'request_uri' => $_SERVER['REQUEST_URI'] ?? '',
            'request_method' => $_SERVER['REQUEST_METHOD'] ?? '',
            'details' => $details,
            'created_at' => date('Y-m-d H:i:s')
        ];
        
        // Enregistrer dans les logs de sécurité
        error_log('SECURITY ALERT: ' . json_encode($logData));
        
        // Optionnel: enregistrer en base de données
        try {
            $db = Database::getInstance();
            $db->insert('security_logs', $logData);
        } catch (Exception $e) {
            // Ignorer les erreurs de log pour ne pas bloquer l'application
        }
    }
    
    /**
     * Détecter une injection SQL potentielle
     */
    public function detectSQLInjection($input) {
        $patterns = [
            '/(\s|^)(select|insert|update|delete|drop|union|exec|script)\s/i',
            '/(\s|^)(or|and)\s+\d+\s*=\s*\d+/i',
            '/(\s|^)(or|and)\s+["\']?\w+["\']?\s*=\s*["\']?\w+["\']?/i',
            '/["\']?\s*(or|and)\s+["\']?\w+["\']?\s*=\s*["\']?\w+["\']?/i',
            '/["\']?\s*(or|and)\s+["\']?\d+["\']?\s*=\s*["\']?\d+["\']?/i'
        ];
        
        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $input)) {
                return true;
            }
        }
        
        return false;
    }
    
    /**
     * Détecter une attaque XSS potentielle
     */
    public function detectXSS($input) {
        $patterns = [
            '/<script\b[^<]*(?:(?!<\/script>)<[^<]*)*<\/script>/mi',
            '/<iframe\b[^<]*(?:(?!<\/iframe>)<[^<]*)*<\/iframe>/mi',
            '/<object\b[^<]*(?:(?!<\/object>)<[^<]*)*<\/object>/mi',
            '/<embed\b[^<]*(?:(?!<\/embed>)<[^<]*)*<\/embed>/mi',
            '/javascript:/i',
            '/on\w+\s*=/i'
        ];
        
        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $input)) {
                return true;
            }
        }
        
        return false;
    }
    
    /**
     * Valider et nettoyer les entrées contre les attaques courantes
     */
    public function secureInput($input) {
        if (is_array($input)) {
            return array_map([$this, 'secureInput'], $input);
        }
        
        // Détecter les attaques
        if ($this->detectSQLInjection($input)) {
            $this->logAttack('SQL_INJECTION', ['input' => $input]);
            throw new Exception("Entrée non sécurisée détectée");
        }
        
        if ($this->detectXSS($input)) {
            $this->logAttack('XSS_ATTEMPT', ['input' => $input]);
            throw new Exception("Entrée non sécurisée détectée");
        }
        
        // Nettoyer l'entrée
        return $this->sanitizeInput($input);
    }
    
    /**
     * Créer un nonce pour les formulaires
     */
    public function createNonce($action = '') {
        $nonce = wp_create_nonce($action); // Si WordPress est utilisé
        if (!$nonce) {
            $nonce = $this->generateSecureToken(16);
        }
        return $nonce;
    }
    
    /**
     * Vérifier un nonce
     */
    public function verifyNonce($nonce, $action = '') {
        if (function_exists('wp_verify_nonce')) {
            return wp_verify_nonce($nonce, $action) !== false;
        }
        
        // Vérification simple si WordPress n'est pas disponible
        return strlen($nonce) === 32 && ctype_alnum($nonce);
    }
}
