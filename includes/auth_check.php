<?php
/**
 * Vérification d'authentification
 * Bloque l'accès non autorisé et redirige selon le rôle
 */

session_start();

// Si l'utilisateur n'est pas connecté
if (!isset($_SESSION['user_id']) || !isset($_SESSION['user_role'])) {
    header('Location: ../login.php');
    exit;
}

// Récupérer les infos utilisateur
require_once __DIR__ . '/../config/database.php';
$database = Database::getInstance();
$pdo = $database->getConnection();

// Récupérer les infos utilisateur
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch();

if (!$user) {
    // Utilisateur non trouvé, détruire la session
    session_destroy();
    header('Location: ../login.php');
    exit;
}

// Mettre à jour les variables de session
$_SESSION['user_name'] = $user['first_name'] . ' ' . $user['last_name'];
$_SESSION['user_email'] = $user['email'];
$_SESSION['user_role'] = $user['role'];

// Vérifier les autorisations selon le rôle demandé
function checkRoleAccess($allowed_roles) {
    if (!in_array($_SESSION['user_role'], $allowed_roles)) {
        // Rediriger vers le dashboard approprié
        switch ($_SESSION['user_role']) {
            case 'admin':
                header('Location: admin/dashboard.php');
                break;
            case 'vendeur':
                header('Location: vendeur/dashboard.php');
                break;
            case 'acheteur':
                header('Location: acheteur/dashboard.php');
                break;
            case 'transformateur':
                header('Location: transformateur/dashboard.php');
                break;
            default:
                header('Location: ../login.php');
                break;
        }
        exit;
    }
}

// Fonction pour obtenir les statistiques selon le rôle
function getUserStats($pdo, $user_id, $role) {
    switch ($role) {
        case 'vendeur':
            // Produits du vendeur
            $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM products WHERE user_id = ?");
            $stmt->execute([$user_id]);
            $products_count = $stmt->fetch()['total'];
            
            // Commandes reçues
            $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM orders WHERE seller_id = ?");
            $stmt->execute([$user_id]);
            $orders_count = $stmt->fetch()['total'];
            
            // Revenus
            $stmt = $pdo->prepare("SELECT COALESCE(SUM(amount), 0) as total FROM orders WHERE seller_id = ? AND status = 'completed'");
            $stmt->execute([$user_id]);
            $revenue = $stmt->fetch()['total'];
            
            return [
                'products_count' => $products_count,
                'orders_count' => $orders_count,
                'revenue' => $revenue
            ];
            
        case 'acheteur':
            // Commandes passées
            $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM orders WHERE buyer_id = ?");
            $stmt->execute([$user_id]);
            $orders_count = $stmt->fetch()['total'];
            
            // Dépenses
            $stmt = $pdo->prepare("SELECT COALESCE(SUM(amount), 0) as total FROM orders WHERE buyer_id = ? AND status = 'completed'");
            $stmt->execute([$user_id]);
            $expenses = $stmt->fetch()['total'];
            
            return [
                'orders_count' => $orders_count,
                'expenses' => $expenses
            ];
            
        case 'transformateur':
            // Achats de matières premières
            $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM orders WHERE buyer_id = ? AND product_type = 'raw_material'");
            $stmt->execute([$user_id]);
            $purchases_count = $stmt->fetch()['total'];
            
            // Dépenses
            $stmt = $pdo->prepare("SELECT COALESCE(SUM(amount), 0) as total FROM orders WHERE buyer_id = ? AND status = 'completed'");
            $stmt->execute([$user_id]);
            $expenses = $stmt->fetch()['total'];
            
            return [
                'purchases_count' => $purchases_count,
                'expenses' => $expenses
            ];
            
        case 'admin':
            // Statistiques globales
            $stmt = $pdo->query("SELECT COUNT(*) as total FROM users");
            $users_count = $stmt->fetch()['total'];
            
            $stmt = $pdo->query("SELECT COUNT(*) as total FROM products");
            $products_count = $stmt->fetch()['total'];
            
            $stmt = $pdo->query("SELECT COUNT(*) as total FROM orders");
            $orders_count = $stmt->fetch()['total'];
            
            $stmt = $pdo->query("SELECT COALESCE(SUM(amount), 0) as total FROM orders WHERE status = 'completed'");
            $revenue = $stmt->fetch()['total'];
            
            return [
                'users_count' => $users_count,
                'products_count' => $products_count,
                'orders_count' => $orders_count,
                'revenue' => $revenue
            ];
            
        default:
            return [];
    }
}
?>
