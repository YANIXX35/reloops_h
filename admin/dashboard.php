<?php
/**
 * Dashboard Admin - RELOOPS
 * Contrôle total de la plateforme
 */

require_once __DIR__ . '/../includes/auth_check.php';
checkRoleAccess(['admin']);

// Récupérer les statistiques
$stats = getUserStats($pdo, $_SESSION['user_id'], 'admin');

// Récupérer les utilisateurs récents
$stmt = $pdo->query("SELECT id, first_name, last_name, email, role, status, created_at FROM users ORDER BY created_at DESC LIMIT 10");
$recent_users = $stmt->fetchAll();

// Récupérer les produits récents
$stmt = $pdo->query("SELECT p.*, u.first_name, u.last_name FROM products p JOIN users u ON p.user_id = u.id ORDER BY p.created_at DESC LIMIT 10");
$recent_products = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin - RELOOPS</title>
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

        .table-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: var(--card-shadow);
            margin-bottom: 30px;
        }

        .table-card h5 {
            color: var(--dark-bg);
            margin-bottom: 20px;
            font-weight: 600;
        }

        .table {
            border-radius: 10px;
            overflow: hidden;
        }

        .table thead {
            background: var(--primary-color);
            color: white;
        }

        .table tbody tr:hover {
            background: rgba(168, 212, 85, 0.1);
        }

        .badge-role {
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 0.8rem;
        }

        .badge-admin { background: #dc3545; }
        .badge-vendeur { background: #28a745; }
        .badge-acheteur { background: #007bff; }
        .badge-transformateur { background: #fd7e14; }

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

        .action-buttons {
            display: flex;
            gap: 5px;
        }

        .btn-action {
            padding: 5px 10px;
            border-radius: 5px;
            border: none;
            font-size: 0.8rem;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .btn-edit { background: #007bff; color: white; }
        .btn-delete { background: #dc3545; color: white; }
        .btn-block { background: #ffc107; color: black; }

        .btn-action:hover {
            opacity: 0.8;
            transform: scale(1.05);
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
            <small>Panel Admin</small>
        </div>
        <nav class="nav flex-column">
            <a href="dashboard.php" class="nav-link active">
                <i class="fas fa-tachometer-alt me-2"></i> Dashboard
            </a>
            <a href="#" class="nav-link">
                <i class="fas fa-users me-2"></i> Utilisateurs
            </a>
            <a href="#" class="nav-link">
                <i class="fas fa-box me-2"></i> Produits
            </a>
            <a href="#" class="nav-link">
                <i class="fas fa-shopping-cart me-2"></i> Commandes
            </a>
            <a href="#" class="nav-link">
                <i class="fas fa-chart-line me-2"></i> Statistiques
            </a>
            <a href="#" class="nav-link">
                <i class="fas fa-cog me-2"></i> Paramètres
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
                <h4 class="mb-0">Dashboard Admin</h4>
                <small class="text-muted">Bienvenue, <?= htmlspecialchars($_SESSION['user_name']) ?></small>
            </div>
            <div class="d-flex align-items-center">
                <div class="user-avatar me-3">
                    <?= strtoupper(substr($_SESSION['user_name'], 0, 2)) ?>
                </div>
                <div>
                    <div class="fw-bold"><?= htmlspecialchars($_SESSION['user_name']) ?></div>
                    <small class="text-muted">Administrateur</small>
                </div>
            </div>
        </div>

        <!-- Statistiques -->
        <div class="row mb-4">
            <div class="col-md-3 mb-3">
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-users"></i>
                    </div>
                    <div class="stat-number"><?= number_format($stats['users_count']) ?></div>
                    <div class="stat-label">Utilisateurs</div>
                </div>
            </div>
            <div class="col-md-3 mb-3">
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-box"></i>
                    </div>
                    <div class="stat-number"><?= number_format($stats['products_count']) ?></div>
                    <div class="stat-label">Produits</div>
                </div>
            </div>
            <div class="col-md-3 mb-3">
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-shopping-cart"></i>
                    </div>
                    <div class="stat-number"><?= number_format($stats['orders_count']) ?></div>
                    <div class="stat-label">Commandes</div>
                </div>
            </div>
            <div class="col-md-3 mb-3">
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-dollar-sign"></i>
                    </div>
                    <div class="stat-number"><?= number_format($stats['revenue'], 0, '.', ' ') ?> CFA</div>
                    <div class="stat-label">Revenus</div>
                </div>
            </div>
        </div>

        <!-- Utilisateurs récents -->
        <div class="table-card">
            <h5><i class="fas fa-users me-2"></i>Utilisateurs récents</h5>
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Nom</th>
                            <th>Email</th>
                            <th>Rôle</th>
                            <th>Statut</th>
                            <th>Date</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recent_users as $user): ?>
                        <tr>
                            <td><?= $user['id'] ?></td>
                            <td><?= htmlspecialchars($user['first_name'] . ' ' . $user['last_name']) ?></td>
                            <td><?= htmlspecialchars($user['email']) ?></td>
                            <td>
                                <span class="badge badge-role badge-<?= $user['role'] ?>">
                                    <?= ucfirst($user['role']) ?>
                                </span>
                            </td>
                            <td>
                                <span class="badge bg-<?= $user['status'] == 'active' ? 'success' : 'warning' ?>">
                                    <?= ucfirst($user['status']) ?>
                                </span>
                            </td>
                            <td><?= date('d/m/Y', strtotime($user['created_at'])) ?></td>
                            <td>
                                <div class="action-buttons">
                                    <button class="btn-action btn-edit">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <button class="btn-action btn-delete">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                    <button class="btn-action btn-block">
                                        <i class="fas fa-ban"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Produits récents -->
        <div class="table-card">
            <h5><i class="fas fa-box me-2"></i>Produits récents</h5>
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Nom</th>
                            <th>Vendeur</th>
                            <th>Prix</th>
                            <th>Zone</th>
                            <th>Date</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recent_products as $product): ?>
                        <tr>
                            <td><?= $product['id'] ?></td>
                            <td><?= htmlspecialchars($product['name']) ?></td>
                            <td><?= htmlspecialchars($product['first_name'] . ' ' . $product['last_name']) ?></td>
                            <td><?= number_format($product['price'], 0, '.', ' ') ?> CFA</td>
                            <td><?= htmlspecialchars($product['zone']) ?></td>
                            <td><?= date('d/m/Y', strtotime($product['created_at'])) ?></td>
                            <td>
                                <div class="action-buttons">
                                    <button class="btn-action btn-edit">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <button class="btn-action btn-delete">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
