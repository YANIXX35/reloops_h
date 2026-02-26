<?php
/**
 * Dashboard Transformateur - RELOOPS
 * Visualisation des matières premières et achats
 */

require_once __DIR__ . '/../includes/auth_check.php';
checkRoleAccess(['transformateur']);

// Récupérer les statistiques du transformateur
$stats = getUserStats($pdo, $_SESSION['user_id'], 'transformateur');

// Récupérer les matières premières disponibles (produits frais ou proches expiration)
$stmt = $pdo->query("SELECT p.*, u.first_name, u.last_name, u.city FROM products p JOIN users u ON p.user_id = u.id WHERE p.status IN ('frais', 'proche_expiration') ORDER BY p.created_at DESC LIMIT 12");
$raw_materials = $stmt->fetchAll();

// Récupérer les achats du transformateur
$stmt = $pdo->prepare("SELECT o.*, p.name as product_name, p.image FROM orders o JOIN products p ON o.product_id = p.id WHERE o.buyer_id = ? ORDER BY o.created_at DESC LIMIT 5");
$stmt->execute([$_SESSION['user_id']]);
$purchases = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Transformateur - RELOOPS</title>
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

        .btn-view { background: #17a2b8; color: white; }
        .btn-buy { background: var(--primary-color); color: white; }

        .btn-product:hover {
            opacity: 0.8;
            transform: scale(1.05);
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

        .purchases-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: var(--card-shadow);
            margin-bottom: 30px;
        }

        .purchases-card h5 {
            color: var(--dark-bg);
            margin-bottom: 20px;
            font-weight: 600;
        }

        .purchase-item {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 15px;
            margin-bottom: 10px;
            border-left: 4px solid var(--primary-color);
        }

        .purchase-header {
            display: flex;
            justify-content: between;
            align-items: center;
            margin-bottom: 10px;
        }

        .purchase-product {
            font-weight: 600;
            color: var(--dark-bg);
        }

        .purchase-amount {
            font-weight: bold;
            color: var(--primary-color);
        }

        .purchase-details {
            color: #666;
            font-size: 0.9rem;
        }

        .filter-section {
            background: white;
            border-radius: 15px;
            padding: 20px;
            box-shadow: var(--card-shadow);
            margin-bottom: 30px;
        }

        .filter-section h5 {
            color: var(--dark-bg);
            margin-bottom: 15px;
            font-weight: 600;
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
            <small>Espace Transformateur</small>
        </div>
        <nav class="nav flex-column">
            <a href="dashboard.php" class="nav-link active">
                <i class="fas fa-tachometer-alt me-2"></i> Dashboard
            </a>
            <a href="#" class="nav-link">
                <i class="fas fa-box me-2"></i> Matières Premières
            </a>
            <a href="#" class="nav-link">
                <i class="fas fa-shopping-cart me-2"></i> Mes Achats
            </a>
            <a href="#" class="nav-link">
                <i class="fas fa-industry me-2"></i> Production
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
                <h4 class="mb-0">Dashboard Transformateur</h4>
                <small class="text-muted">Bienvenue, <?= htmlspecialchars($_SESSION['user_name']) ?></small>
            </div>
            <div class="d-flex align-items-center">
                <div class="user-avatar me-3">
                    <?= strtoupper(substr($_SESSION['user_name'], 0, 2)) ?>
                </div>
                <div>
                    <div class="fw-bold"><?= htmlspecialchars($_SESSION['user_name']) ?></div>
                    <small class="text-muted">Transformateur</small>
                </div>
            </div>
        </div>

        <!-- Profil Transformateur -->
        <div class="row mb-4">
            <div class="col-12">
                <div class="stat-card">
                    <h5><i class="fas fa-industry me-2"></i>Informations de votre entreprise</h5>
                    <div class="row">
                        <div class="col-md-3">
                            <strong>Nom entreprise:</strong> <?= htmlspecialchars($user['company_name'] ?? 'Non renseigné') ?>
                        </div>
                        <div class="col-md-3">
                            <strong>Email:</strong> <?= htmlspecialchars($user['email']) ?>
                        </div>
                        <div class="col-md-3">
                            <strong>Téléphone:</strong> <?= htmlspecialchars($user['phone'] ?? 'Non renseigné') ?>
                        </div>
                        <div class="col-md-3">
                            <strong>Capacité:</strong> <?= number_format($user['transformation_capacity'] ?? 0, 0, '.', ' ') ?> tonnes/mois
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Statistiques -->
        <div class="row mb-4">
            <div class="col-md-6 mb-3">
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-shopping-cart"></i>
                    </div>
                    <div class="stat-number"><?= number_format($stats['purchases_count']) ?></div>
                    <div class="stat-label">Achats de matières premières</div>
                </div>
            </div>
            <div class="col-md-6 mb-3">
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-dollar-sign"></i>
                    </div>
                    <div class="stat-number"><?= number_format($stats['expenses'], 0, '.', ' ') ?> CFA</div>
                    <div class="stat-label">Dépenses totales</div>
                </div>
            </div>
        </div>

        <!-- Filtres -->
        <div class="filter-section">
            <h5><i class="fas fa-filter me-2"></i>Filtrer les matières premières</h5>
            <div class="row">
                <div class="col-md-4">
                    <select class="form-select" id="categoryFilter">
                        <option value="">Toutes les catégories</option>
                        <option value="fruits">Fruits</option>
                        <option value="legumes">Légumes</option>
                        <option value="cereales">Céréales</option>
                        <option value="produits_laitiers">Produits laitiers</option>
                        <option value="viandes">Viandes</option>
                        <option value="poissons">Poissons</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <select class="form-select" id="statusFilter">
                        <option value="">Tous les états</option>
                        <option value="frais">Frais</option>
                        <option value="proche_expiration">Proche expiration</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <input type="text" class="form-control" id="searchFilter" placeholder="Rechercher une matière première...">
                </div>
            </div>
        </div>

        <!-- MATIÈRES PREMIÈRES DISPONIBLES -->
        <div class="row mb-4">
            <div class="col-12">
                <h4 class="mb-3"><i class="fas fa-box me-2"></i>Matières premières disponibles</h4>
                <div class="row">
                    <?php if (empty($raw_materials)): ?>
                        <div class="col-12">
                            <div class="text-center py-5">
                                <i class="fas fa-box-open" style="font-size: 4rem; color: #ccc;"></i>
                                <h5 class="mt-3">Aucune matière première disponible</h5>
                                <p class="text-muted">Revenez plus tard pour découvrir de nouvelles matières premières</p>
                            </div>
                        </div>
                    <?php else: ?>
                        <?php foreach ($raw_materials as $product): ?>
                        <div class="col-md-4 mb-3">
                            <div class="product-card">
                                <div class="product-image">
                                    <?php if ($product['image']): ?>
                                        <img src="../uploads/<?= htmlspecialchars($product['image']) ?>" alt="<?= htmlspecialchars($product['name']) ?>" style="width: 100%; height: 100%; object-fit: cover;">
                                    <?php else: ?>
                                        <i class="fas fa-seedling"></i>
                                    <?php endif; ?>
                                </div>
                                <div class="product-body">
                                    <div class="product-title"><?= htmlspecialchars($product['name']) ?></div>
                                    <div class="product-price"><?= number_format($product['price'], 0, '.', ' ') ?> CFA</div>
                                    <div class="product-zone"><i class="fas fa-map-marker-alt me-1"></i><?= htmlspecialchars($product['zone']) ?></div>
                                    <div class="product-zone"><i class="fas fa-store me-1"></i><?= htmlspecialchars($product['first_name']) ?> - <?= htmlspecialchars($product['city']) ?></div>
                                    <div class="product-status status-<?= $product['status'] ?>">
                                        <?= ucfirst($product['status']) ?>
                                    </div>
                                    <div class="product-actions">
                                        <button class="btn-product btn-view">
                                            <i class="fas fa-eye"></i> Voir
                                        </button>
                                        <button class="btn-product btn-buy">
                                            <i class="fas fa-shopping-cart"></i> Acheter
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

        <!-- MES ACHATS -->
        <?php if (!empty($purchases)): ?>
        <div class="purchases-card">
            <h5><i class="fas fa-shopping-cart me-2"></i>Mes achats</h5>
            <?php foreach ($purchases as $purchase): ?>
            <div class="purchase-item">
                <div class="purchase-header">
                    <span class="purchase-product"><?= htmlspecialchars($purchase['product_name']) ?></span>
                    <span class="purchase-amount"><?= number_format($purchase['amount'], 0, '.', ' ') ?> CFA</span>
                </div>
                <div class="purchase-details">
                    Achat #<?= $purchase['id'] ?> - <?= date('d/m/Y H:i', strtotime($purchase['created_at'])) ?>
                    <span class="badge bg-<?= $purchase['status'] == 'completed' ? 'success' : 'warning' ?> ms-2">
                        <?= ucfirst($purchase['status']) ?>
                    </span>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Filtrage des produits
        document.getElementById('categoryFilter').addEventListener('change', filterProducts);
        document.getElementById('statusFilter').addEventListener('change', filterProducts);
        document.getElementById('searchFilter').addEventListener('input', filterProducts);

        function filterProducts() {
            const category = document.getElementById('categoryFilter').value;
            const status = document.getElementById('statusFilter').value;
            const search = document.getElementById('searchFilter').value.toLowerCase();
            
            const products = document.querySelectorAll('.product-card');
            
            products.forEach(card => {
                const title = card.querySelector('.product-title').textContent.toLowerCase();
                const zone = card.querySelector('.product-zone').textContent.toLowerCase();
                const show = (!category || card.dataset.category === category) &&
                            (!status || card.dataset.status === status) &&
                            (!search || title.includes(search) || zone.includes(search));
                
                card.closest('.col-md-4').style.display = show ? 'block' : 'none';
            });
        }

        // Actions sur les produits
        document.querySelectorAll('.btn-view').forEach(btn => {
            btn.addEventListener('click', function() {
                const card = this.closest('.product-card');
                const title = card.querySelector('.product-title').textContent;
                alert(`Voir les détails de: ${title}`);
            });
        });

        document.querySelectorAll('.btn-buy').forEach(btn => {
            btn.addEventListener('click', function() {
                const card = this.closest('.product-card');
                const title = card.querySelector('.product-title').textContent;
                const price = card.querySelector('.product-price').textContent;
                if (confirm(`Acheter ${title} pour ${price} ?`)) {
                    alert('Fonctionnalité d\'achat bientôt disponible!');
                }
            });
        });
    </script>
</body>
</html>
