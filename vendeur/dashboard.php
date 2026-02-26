<?php
/**
 * Dashboard Vendeur - RELOOPS
 * Gestion des produits et commandes
 */

require_once __DIR__ . '/../includes/auth_check.php';
checkRoleAccess(['vendeur']);

// Récupérer les statistiques du vendeur
$stats = getUserStats($pdo, $_SESSION['user_id'], 'vendeur');

// Récupérer les produits du vendeur
$stmt = $pdo->prepare("SELECT * FROM products WHERE user_id = ? ORDER BY created_at DESC");
$stmt->execute([$_SESSION['user_id']]);
$products = $stmt->fetchAll();

// Récupérer les commandes du vendeur
$stmt = $pdo->prepare("SELECT o.*, u.first_name, u.last_name FROM orders o JOIN users u ON o.buyer_id = u.id WHERE o.seller_id = ? ORDER BY o.created_at DESC LIMIT 5");
$stmt->execute([$_SESSION['user_id']]);
$orders = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Vendeur - RELOOPS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary-color: #a8d455;
            --secondary-color: #4a7c2f;
            --dark-bg: #1a1208;
            --light-bg: #f5f0e8;
            --card-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            --hover-shadow: 0 8px 15px rgba(0, 0, 0, 0.2);
        }

        body {
            background: var(--light-bg);
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        .sidebar {
            background: var(--dark-bg);
            min-height: 100vh;
            color: white;
            position: fixed;
            width: 250px;
            left: 0;
            top: 0;
            z-index: 1000;
        }

        .sidebar .logo {
            padding: 20px;
            text-align: center;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }

        .sidebar .logo h3 {
            color: var(--primary-color);
            font-weight: bold;
            margin: 0;
        }

        .sidebar .nav-link {
            color: rgba(255, 255, 255, 0.8);
            padding: 15px 20px;
            border-radius: 0;
            transition: all 0.3s ease;
        }

        .sidebar .nav-link:hover,
        .sidebar .nav-link.active {
            background: var(--primary-color);
            color: white;
        }

        .main-content {
            margin-left: 250px;
            padding: 20px;
        }

        .navbar {
            background: white;
            box-shadow: var(--card-shadow);
            border-radius: 15px;
            padding: 15px 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: var(--card-shadow);
            transition: all 0.3s ease;
            border-left: 4px solid var(--primary-color);
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--hover-shadow);
        }

        .stat-card .stat-icon {
            font-size: 2.5rem;
            color: var(--primary-color);
            margin-bottom: 15px;
        }

        .stat-card .stat-number {
            font-size: 2rem;
            font-weight: bold;
            color: var(--dark-bg);
        }

        .stat-card .stat-label {
            color: #666;
            font-size: 0.9rem;
        }

        .product-card {
            background: white;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: var(--card-shadow);
            transition: all 0.3s ease;
            height: 100%;
        }

        .product-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--hover-shadow);
        }

        .product-image {
            height: 200px;
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 3rem;
        }

        .product-body {
            padding: 20px;
        }

        .product-title {
            font-size: 1.1rem;
            font-weight: 600;
            color: var(--dark-bg);
            margin-bottom: 10px;
        }

        .product-price {
            font-size: 1.5rem;
            font-weight: bold;
            color: var(--primary-color);
            margin-bottom: 10px;
        }

        .product-zone {
            color: #666;
            font-size: 0.9rem;
            margin-bottom: 10px;
        }

        .product-status {
            display: inline-block;
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 0.8rem;
            margin-bottom: 15px;
        }

        .status-frais { background: #28a745; color: white; }
        .status-proche { background: #ffc107; color: black; }
        .status-transforme { background: #007bff; color: white; }

        .product-actions {
            display: flex;
            gap: 10px;
        }

        .btn-product {
            flex: 1;
            padding: 8px;
            border: none;
            border-radius: 8px;
            font-size: 0.9rem;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .btn-edit { background: #007bff; color: white; }
        .btn-delete { background: #dc3545; color: white; }

        .btn-product:hover {
            opacity: 0.8;
            transform: scale(1.05);
        }

        .add-product-btn {
            position: fixed;
            bottom: 30px;
            right: 30px;
            width: 60px;
            height: 60px;
            border-radius: 50%;
            background: var(--primary-color);
            color: white;
            border: none;
            font-size: 1.5rem;
            cursor: pointer;
            box-shadow: var(--hover-shadow);
            transition: all 0.3s ease;
            z-index: 1000;
        }

        .add-product-btn:hover {
            transform: scale(1.1);
            background: var(--secondary-color);
        }

        .user-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: var(--primary-color);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
        }

        .orders-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: var(--card-shadow);
            margin-bottom: 30px;
        }

        .orders-card h5 {
            color: var(--dark-bg);
            margin-bottom: 20px;
            font-weight: 600;
        }

        .order-item {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 15px;
            margin-bottom: 10px;
            border-left: 4px solid var(--primary-color);
        }

        .order-header {
            display: flex;
            justify-content: between;
            align-items: center;
            margin-bottom: 10px;
        }

        .order-customer {
            font-weight: 600;
            color: var(--dark-bg);
        }

        .order-amount {
            font-weight: bold;
            color: var(--primary-color);
        }

        .order-details {
            color: #666;
            font-size: 0.9rem;
        }

        @media (max-width: 768px) {
            .sidebar {
                width: 100%;
                position: relative;
            }
            
            .main-content {
                margin-left: 0;
            }
        }
    </style>
</head>
<body>
    <!-- Sidebar -->
    <div class="sidebar">
        <div class="logo">
            <h3><i class="fas fa-leaf"></i> RELOOPS</h3>
            <small>Espace Vendeur</small>
        </div>
        <nav class="nav flex-column">
            <a href="dashboard.php" class="nav-link active">
                <i class="fas fa-tachometer-alt me-2"></i> Dashboard
            </a>
            <a href="#" class="nav-link">
                <i class="fas fa-box me-2"></i> Mes Produits
            </a>
            <a href="#" class="nav-link">
                <i class="fas fa-shopping-cart me-2"></i> Commandes
            </a>
            <a href="#" class="nav-link">
                <i class="fas fa-chart-line me-2"></i> Statistiques
            </a>
            <a href="#" class="nav-link">
                <i class="fas fa-user me-2"></i> Profil
            </a>
            <a href="../logout.php" class="nav-link">
                <i class="fas fa-sign-out-alt me-2"></i> Déconnexion
            </a>
        </nav>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <!-- Navbar -->
        <div class="navbar d-flex justify-content-between align-items-center">
            <div>
                <h4 class="mb-0">Dashboard Vendeur</h4>
                <small class="text-muted">Bienvenue, <?= htmlspecialchars($_SESSION['user_name']) ?></small>
            </div>
            <div class="d-flex align-items-center">
                <div class="user-avatar me-3">
                    <?= strtoupper(substr($_SESSION['user_name'], 0, 2)) ?>
                </div>
                <div>
                    <div class="fw-bold"><?= htmlspecialchars($_SESSION['user_name']) ?></div>
                    <small class="text-muted">Vendeur</small>
                </div>
            </div>
        </div>

        <!-- Infos Vendeur -->
        <div class="row mb-4">
            <div class="col-12">
                <div class="stat-card">
                    <h5><i class="fas fa-store me-2"></i>Informations de votre établissement</h5>
                    <div class="row">
                        <div class="col-md-3">
                            <strong>Nom:</strong> <?= htmlspecialchars($user['establishment_name'] ?? 'Non renseigné') ?>
                        </div>
                        <div class="col-md-3">
                            <strong>Email:</strong> <?= htmlspecialchars($user['email']) ?>
                        </div>
                        <div class="col-md-3">
                            <strong>Téléphone:</strong> <?= htmlspecialchars($user['phone'] ?? 'Non renseigné') ?>
                        </div>
                        <div class="col-md-3">
                            <strong>Ville:</strong> <?= htmlspecialchars($user['city'] ?? 'Non renseigné') ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Statistiques -->
        <div class="row mb-4">
            <div class="col-md-4 mb-3">
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-box"></i>
                    </div>
                    <div class="stat-number"><?= number_format($stats['products_count']) ?></div>
                    <div class="stat-label">Mes Produits</div>
                </div>
            </div>
            <div class="col-md-4 mb-3">
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-shopping-cart"></i>
                    </div>
                    <div class="stat-number"><?= number_format($stats['orders_count']) ?></div>
                    <div class="stat-label">Commandes reçues</div>
                </div>
            </div>
            <div class="col-md-4 mb-3">
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-dollar-sign"></i>
                    </div>
                    <div class="stat-number"><?= number_format($stats['revenue'], 0, '.', ' ') ?> CFA</div>
                    <div class="stat-label">Revenus</div>
                </div>
            </div>
        </div>

        <!-- MES PRODUITS -->
        <div class="row mb-4">
            <div class="col-12">
                <h4 class="mb-3"><i class="fas fa-box me-2"></i>MES PRODUITS</h4>
                <div class="row">
                    <?php if (empty($products)): ?>
                        <div class="col-12">
                            <div class="text-center py-5">
                                <i class="fas fa-box-open" style="font-size: 4rem; color: #ccc;"></i>
                                <h5 class="mt-3">Aucun produit</h5>
                                <p class="text-muted">Commencez par ajouter votre premier produit</p>
                            </div>
                        </div>
                    <?php else: ?>
                        <?php foreach ($products as $product): ?>
                        <div class="col-md-4 mb-3">
                            <div class="product-card">
                                <div class="product-image">
                                    <?php if ($product['image']): ?>
                                        <img src="../uploads/<?= htmlspecialchars($product['image']) ?>" alt="<?= htmlspecialchars($product['name']) ?>" style="width: 100%; height: 100%; object-fit: cover;">
                                    <?php else: ?>
                                        <i class="fas fa-image"></i>
                                    <?php endif; ?>
                                </div>
                                <div class="product-body">
                                    <div class="product-title"><?= htmlspecialchars($product['name']) ?></div>
                                    <div class="product-price"><?= number_format($product['price'], 0, '.', ' ') ?> CFA</div>
                                    <div class="product-zone"><i class="fas fa-map-marker-alt me-1"></i><?= htmlspecialchars($product['zone']) ?></div>
                                    <div class="product-status status-<?= $product['status'] ?>">
                                        <?= ucfirst($product['status']) ?>
                                    </div>
                                    <div class="product-actions">
                                        <button class="btn-product btn-edit">
                                            <i class="fas fa-edit"></i> Modifier
                                        </button>
                                        <button class="btn-product btn-delete">
                                            <i class="fas fa-trash"></i> Supprimer
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Commandes récentes -->
        <?php if (!empty($orders)): ?>
        <div class="orders-card">
            <h5><i class="fas fa-shopping-cart me-2"></i>Commandes récentes</h5>
            <?php foreach ($orders as $order): ?>
            <div class="order-item">
                <div class="order-header">
                    <span class="order-customer"><?= htmlspecialchars($order['first_name'] . ' ' . $order['last_name']) ?></span>
                    <span class="order-amount"><?= number_format($order['amount'], 0, '.', ' ') ?> CFA</span>
                </div>
                <div class="order-details">
                    <?= htmlspecialchars($order['product_name']) ?> - <?= date('d/m/Y H:i', strtotime($order['created_at'])) ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>

    <!-- Bouton Ajouter Produit -->
    <button class="add-product-btn" onclick="window.location.href='add_product.php'">
        <i class="fas fa-plus"></i>
    </button>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
