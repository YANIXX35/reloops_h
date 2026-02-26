<?php
/**
 * Header partial - RELOOPS
 * Entête commune à toutes les pages
 */

// Variables globales
$page_title = $page_title ?? "RELOOPS — Plateforme agroalimentaire anti-gaspillage";
$is_logged_in = isset($_SESSION['user_id']);
$user_role = $_SESSION['user_role'] ?? null;
$user_name = $_SESSION['user_name'] ?? null;
$csrf_token = $_SESSION['csrf_token'] ?? bin2hex(random_bytes(32));
$_SESSION['csrf_token'] = $csrf_token;
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($page_title) ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,900;1,900&family=Syne:wght@400;700;800&family=IBM+Plex+Mono:wght@400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
      :root {
        --soil: #1a1208;
        --moss: #2d4a1e;
        --lime: #a8d455;
        --citrus: #f5a623;
        --cream: #f5f0e8;
        --clay: #c4622d;
        --leaf: #4a7c2f;
      }

      * { margin: 0; padding: 0; box-sizing: border-box; }
      body { font-family: 'Syne', sans-serif; background: var(--cream); color: var(--soil); overflow-x: hidden; }
      
      /* Navigation */
      nav {
        position: fixed;
        top: 0;
        width: 100%;
        padding: 20px 40px;
        background: rgba(245,240,232,0.95);
        backdrop-filter: blur(10px);
        z-index: 1000;
        transition: all 0.3s ease;
        border-bottom: 1px solid rgba(168,212,85,0.1);
      }
      
      nav.scrolled {
        padding: 15px 40px;
        background: rgba(245,240,232,0.98);
        box-shadow: 0 2px 20px rgba(26,18,8,0.1);
      }
      
      .nav-container {
        max-width: 1200px;
        margin: 0 auto;
        display: flex;
        justify-content: space-between;
        align-items: center;
      }
      
      .logo {
        font-family: 'Playfair Display', serif;
        font-size: 28px;
        font-weight: 900;
        color: var(--soil);
        text-decoration: none;
        transition: color 0.3s ease;
      }
      
      .logo:hover { color: var(--lime); }
      
      .logo span { color: var(--lime); }
      
      .nav-links {
        display: flex;
        gap: 30px;
        align-items: center;
        list-style: none;
      }
      
      .nav-links a {
        color: var(--soil);
        text-decoration: none;
        font-weight: 500;
        transition: all 0.3s ease;
        position: relative;
      }
      
      .nav-links a:hover {
        color: var(--lime);
      }
      
      .nav-links a::after {
        content: '';
        position: absolute;
        bottom: -5px;
        left: 0;
        width: 0;
        height: 2px;
        background: var(--lime);
        transition: width 0.3s ease;
      }
      
      .nav-links a:hover::after {
        width: 100%;
      }
      
      .nav-links a.active {
        color: var(--lime);
      }
      
      .nav-links a.active::after {
        width: 100%;
      }
      
      .btn-primary {
        background: var(--lime);
        color: var(--soil);
        padding: 12px 24px;
        border-radius: 50px;
        text-decoration: none;
        font-weight: 700;
        transition: all 0.3s ease;
        border: none;
        cursor: pointer;
        display: inline-block;
      }
      
      .btn-primary:hover {
        background: var(--leaf);
        transform: translateY(-2px);
        box-shadow: 0 5px 15px rgba(168,212,85,0.3);
      }
      
      .btn-secondary {
        background: transparent;
        color: var(--soil);
        padding: 12px 24px;
        border-radius: 50px;
        text-decoration: none;
        font-weight: 500;
        transition: all 0.3s ease;
        border: 2px solid var(--soil);
        cursor: pointer;
        display: inline-block;
      }
      
      .btn-secondary:hover {
        background: var(--soil);
        color: var(--cream);
        transform: translateY(-2px);
      }
      
      .dropdown {
        position: relative;
      }
      
      .dropdown-toggle {
        background: var(--lime);
        color: var(--soil);
        padding: 8px 16px;
        border-radius: 50px;
        text-decoration: none;
        font-weight: 600;
        transition: all 0.3s ease;
        border: none;
        cursor: pointer;
        display: flex;
        align-items: center;
        gap: 8px;
      }
      
      .dropdown-toggle:hover {
        background: var(--leaf);
      }
      
      .dropdown-menu {
        position: absolute;
        top: 100%;
        right: 0;
        background: white;
        border-radius: 12px;
        box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        min-width: 200px;
        margin-top: 10px;
        opacity: 0;
        visibility: hidden;
        transform: translateY(-10px);
        transition: all 0.3s ease;
      }
      
      .dropdown:hover .dropdown-menu {
        opacity: 1;
        visibility: visible;
        transform: translateY(0);
      }
      
      .dropdown-menu a {
        display: block;
        padding: 12px 20px;
        color: var(--soil);
        text-decoration: none;
        transition: all 0.3s ease;
        border-radius: 8px;
        margin: 4px;
      }
      
      .dropdown-menu a:hover {
        background: var(--cream);
        color: var(--lime);
      }
      
      .dropdown-menu a i {
        width: 20px;
        margin-right: 8px;
      }
      
      /* Mobile menu */
      .mobile-menu-toggle {
        display: none;
        background: none;
        border: none;
        font-size: 24px;
        color: var(--soil);
        cursor: pointer;
      }
      
      @media (max-width: 768px) {
        nav { padding: 15px 20px; }
        .nav-links { display: none; }
        .mobile-menu-toggle { display: block; }
        .nav-links.active {
          display: flex;
          position: absolute;
          top: 100%;
          left: 0;
          right: 0;
          background: var(--cream);
          flex-direction: column;
          padding: 20px;
          box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }
      }
      
      /* Main content spacing */
      main {
        margin-top: 100px;
        min-height: calc(100vh - 100px);
      }
      
      /* Page content styles */
      .page-header {
        padding: 80px 40px 40px;
        text-align: center;
        background: linear-gradient(135deg, var(--cream) 0%, rgba(168,212,85,0.1) 100%);
      }
      
      .page-title {
        font-family: 'Playfair Display', serif;
        font-size: 3.5rem;
        font-weight: 900;
        color: var(--soil);
        margin-bottom: 20px;
        line-height: 1.2;
      }
      
      .page-subtitle {
        font-size: 1.2rem;
        color: var(--moss);
        max-width: 600px;
        margin: 0 auto;
        line-height: 1.6;
      }
      
      .page-content {
        max-width: 1200px;
        margin: 0 auto;
        padding: 60px 40px;
      }
      
      .section {
        margin-bottom: 80px;
      }
      
      .section-title {
        font-family: 'Playfair Display', serif;
        font-size: 2.5rem;
        font-weight: 700;
        color: var(--soil);
        margin-bottom: 30px;
        text-align: center;
      }
      
      .section-subtitle {
        font-size: 1.1rem;
        color: var(--moss);
        text-align: center;
        max-width: 600px;
        margin: 0 auto 40px;
        line-height: 1.6;
      }
      
      .card {
        background: white;
        border-radius: 20px;
        padding: 40px;
        box-shadow: 0 10px 30px rgba(0,0,0,0.05);
        margin-bottom: 30px;
        transition: all 0.3s ease;
      }
      
      .card:hover {
        transform: translateY(-5px);
        box-shadow: 0 15px 40px rgba(0,0,0,0.1);
      }
      
      .card h3 {
        font-family: 'Playfair Display', serif;
        font-size: 1.8rem;
        color: var(--soil);
        margin-bottom: 20px;
      }
      
      .card p {
        color: var(--moss);
        line-height: 1.6;
        margin-bottom: 20px;
      }
      
      .feature-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
        gap: 30px;
        margin: 40px 0;
      }
      
      .feature-card {
        background: white;
        border-radius: 15px;
        padding: 30px;
        text-align: center;
        box-shadow: 0 5px 20px rgba(0,0,0,0.05);
        transition: all 0.3s ease;
      }
      
      .feature-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 10px 30px rgba(0,0,0,0.1);
      }
      
      .feature-icon {
        width: 80px;
        height: 80px;
        background: var(--lime);
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        margin: 0 auto 20px;
        font-size: 2rem;
        color: var(--soil);
      }
      
      .feature-title {
        font-size: 1.3rem;
        font-weight: 700;
        color: var(--soil);
        margin-bottom: 15px;
      }
      
      .feature-description {
        color: var(--moss);
        line-height: 1.6;
      }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav id="navbar">
        <div class="nav-container">
            <a href="index.php" class="logo">re<span>loops</span></a>
            
            <ul class="nav-links" id="navLinks">
                <li><a href="index.php">Accueil</a></li>
                <li><a href="index.php?page=comment-ca-marche" class="<?= $_GET['page'] === 'comment-ca-marche' ? 'active' : '' ?>">Comment ça marche</a></li>
                <li><a href="index.php?page=qui-nous-rejoint" class="<?= $_GET['page'] === 'qui-nous-rejoint' ? 'active' : '' ?>">Qui nous rejoint</a></li>
                <li><a href="index.php?page=impact" class="<?= $_GET['page'] === 'impact' ? 'active' : '' ?>">Impact</a></li>
                <li><a href="index.php?page=contact" class="<?= $_GET['page'] === 'contact' ? 'active' : '' ?>">Contact</a></li>
                
                <?php if ($is_logged_in): ?>
                    <li class="dropdown">
                        <a href="#" class="dropdown-toggle">
                            <i class="fas fa-user"></i>
                            <?= htmlspecialchars($user_name) ?>
                            <i class="fas fa-chevron-down"></i>
                        </a>
                        <div class="dropdown-menu">
                            <?php if ($user_role === 'admin'): ?>
                                <a href="admin/dashboard.php"><i class="fas fa-tachometer-alt"></i> Dashboard Admin</a>
                            <?php elseif ($user_role === 'vendeur'): ?>
                                <a href="vendeur/dashboard.php"><i class="fas fa-store"></i> Dashboard Vendeur</a>
                            <?php elseif ($user_role === 'acheteur'): ?>
                                <a href="acheteur/dashboard.php"><i class="fas fa-shopping-cart"></i> Dashboard Acheteur</a>
                            <?php elseif ($user_role === 'transformateur'): ?>
                                <a href="transformateur/dashboard.php"><i class="fas fa-industry"></i> Dashboard Transformateur</a>
                            <?php endif; ?>
                            <a href="logout.php"><i class="fas fa-sign-out-alt"></i> Déconnexion</a>
                        </div>
                    </li>
                <?php else: ?>
                    <li><a href="login.php" class="btn-primary">Connexion</a></li>
                    <li><a href="register.php" class="btn-secondary">Inscription</a></li>
                <?php endif; ?>
            </ul>
            
            <button class="mobile-menu-toggle" id="mobileMenuToggle">
                <i class="fas fa-bars"></i>
            </button>
        </div>
    </nav>

    <!-- Main Content -->
    <main>
