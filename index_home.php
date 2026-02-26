<?php
/**
 * Page d'accueil originale - RELOOPS
 * Contenu de la page d'accueil principale
 */

// Variables pour le template
$page_title = "RELOOPS — Every Fruit Has a Second Life";
$is_logged_in = isset($_SESSION['user_id']);
$user_role = $_SESSION['user_role'] ?? null;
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
      
      /* Loader */
      #loader { position: fixed; top: 0; left: 0; width: 100%; height: 100vh; background: var(--cream); display: flex; align-items: center; justify-content: center; z-index: 9999; }
      #loaderContent { text-align: center; }
      #loaderCounter { font-family: 'IBM Plex Mono', monospace; font-size: 4rem; font-weight: 500; color: var(--lime); margin-bottom: 20px; }
      #loaderText { font-family: 'Syne', sans-serif; font-size: 1.2rem; color: var(--moss); }
      
      /* Cursor */
      #cursor { position: fixed; width: 20px; height: 20px; border: 2px solid var(--lime); border-radius: 50%; pointer-events: none; z-index: 9998; transition: all 0.1s ease; transform: translate(-50%, -50%); }
      #cursorDot { position: fixed; width: 4px; height: 4px; background: var(--lime); border-radius: 50%; pointer-events: none; z-index: 9999; transform: translate(-50%, -50%); }
      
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
      
      /* Main content */
      #main { opacity: 0; transition: opacity 0.6s ease; }
      #main.visible { opacity: 1; }
      
      /* Hero section */
      .hero {
        min-height: 100vh;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 120px 40px 80px;
        position: relative;
        background: linear-gradient(135deg, var(--cream) 0%, rgba(168,212,85,0.1) 100%);
      }
      
      .hero-content {
        max-width: 1200px;
        text-align: center;
        z-index: 2;
        position: relative;
      }
      
      .hero h1 {
        font-family: 'Playfair Display', serif;
        font-size: clamp(3rem, 8vw, 6rem);
        font-weight: 900;
        line-height: 1.1;
        margin-bottom: 30px;
        color: var(--soil);
      }
      
      .hero h1 span { color: var(--lime); }
      
      .hero p {
        font-size: 1.3rem;
        color: var(--moss);
        max-width: 600px;
        margin: 0 auto 40px;
        line-height: 1.6;
      }
      
      .cta-buttons {
        display: flex;
        gap: 20px;
        justify-content: center;
        flex-wrap: wrap;
      }
      
      /* Role pills */
      .role-pills {
        display: flex;
        gap: 20px;
        justify-content: center;
        margin: 60px 0;
        flex-wrap: wrap;
      }
      
      .role-pill {
        background: rgba(26,18,8,0.12);
        border: 2px solid transparent;
        padding: 15px 30px;
        border-radius: 50px;
        font-weight: 600;
        color: var(--soil);
        text-decoration: none;
        transition: all 0.3s ease;
        cursor: pointer;
      }
      
      .role-pill:hover {
        background: var(--soil);
        color: var(--lime);
        border-color: var(--soil);
      }
      
      /* Food cards */
      .food-showcase {
        padding: 80px 40px;
        max-width: 1200px;
        margin: 0 auto;
      }
      
      .food-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
        gap: 30px;
        margin-top: 50px;
      }
      
      .food-card {
        background: white;
        border-radius: 20px;
        padding: 30px;
        text-align: center;
        box-shadow: 0 10px 30px rgba(0,0,0,0.05);
        transition: all 0.3s ease;
      }
      
      .food-card:hover {
        transform: translateY(-10px);
        box-shadow: 0 20px 40px rgba(0,0,0,0.1);
      }
      
      .food-icon {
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
      
      .food-card h3 {
        font-size: 1.5rem;
        margin-bottom: 15px;
        color: var(--soil);
      }
      
      .food-card p {
        color: var(--moss);
        line-height: 1.6;
      }
      
      /* Steps */
      .steps {
        padding: 80px 40px;
        background: rgba(168,212,85,0.05);
      }
      
      .steps-container {
        max-width: 1200px;
        margin: 0 auto;
      }
      
      .step {
        display: flex;
        align-items: center;
        gap: 40px;
        margin-bottom: 60px;
      }
      
      .step:nth-child(even) {
        flex-direction: row-reverse;
      }
      
      .step-number {
        width: 60px;
        height: 60px;
        background: var(--lime);
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.5rem;
        font-weight: bold;
        color: var(--soil);
        flex-shrink: 0;
      }
      
      .step-content {
        flex: 1;
      }
      
      .step h3 {
        font-size: 1.8rem;
        margin-bottom: 15px;
        color: var(--soil);
      }
      
      .step p {
        color: var(--moss);
        line-height: 1.6;
      }
      
      /* CTA section */
      .cta-section {
        padding: 100px 40px;
        text-align: center;
        background: linear-gradient(135deg, var(--soil) 0%, var(--moss) 100%);
        color: var(--cream);
      }
      
      .cta-section h2 {
        font-family: 'Playfair Display', serif;
        font-size: 3rem;
        margin-bottom: 20px;
      }
      
      .cta-section p {
        font-size: 1.2rem;
        margin-bottom: 40px;
        opacity: 0.9;
      }
      
      .cta-section .btn-primary {
        background: var(--lime);
        color: var(--soil);
      }
      
      .cta-section .btn-secondary {
        background: transparent;
        color: var(--cream);
        border-color: var(--cream);
      }
      
      .cta-section .btn-secondary:hover {
        background: var(--cream);
        color: var(--soil);
      }
      
      /* Footer */
      footer {
        background: rgba(0,0,0,0.5);
        padding: 48px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        border-top: 1px solid rgba(168,212,85,0.1);
      }
      
      .footer-logo {
        font-family: 'Playfair Display', serif;
        font-size: 1.5rem;
        font-weight: 900;
        color: var(--cream);
      }
      
      .footer-logo span { color: var(--lime); }
      
      footer p {
        font-family: 'IBM Plex Mono', monospace;
        font-size: 11px;
        color: rgba(245,240,232,0.3);
        letter-spacing: 1px;
      }
      
      /* Animations */
      @keyframes fadeInUp {
        from {
          opacity: 0;
          transform: translateY(30px);
        }
        to {
          opacity: 1;
          transform: translateY(0);
        }
      }
      
      @keyframes fadeOut {
        from { opacity: 1; }
        to { opacity: 0; }
      }
      
      .reveal {
        opacity: 0;
        transform: translateY(30px);
        transition: all 0.6s ease;
      }
      
      .reveal.visible {
        opacity: 1;
        transform: translateY(0);
      }
      
      /* Responsive */
      @media (max-width: 768px) {
        nav { padding: 15px 20px; }
        .nav-links { display: none; }
        .mobile-menu-toggle { display: block; }
        .hero { padding: 100px 20px 60px; }
        .hero h1 { font-size: 3rem; }
        .cta-buttons { flex-direction: column; align-items: center; }
        .step { flex-direction: column !important; text-align: center; }
        .footer { flex-direction: column; gap: 20px; text-align: center; }
      }
    </style>
</head>
<body>
    <!-- Loader -->
    <div id="loader">
        <div id="loaderContent">
            <div id="loaderCounter">0%</div>
            <div id="loaderText">Préparation de la boucle...</div>
        </div>
    </div>

    <!-- Custom Cursor -->
    <div id="cursor"></div>
    <div id="cursorDot"></div>

    <!-- Navigation -->
    <nav id="navbar">
        <div class="nav-container">
            <a href="index.php" class="logo">re<span>loops</span></a>
            
            <ul class="nav-links">
                <li><a href="index.php">Accueil</a></li>
                <li><a href="index.php?page=comment-ca-marche">Comment ça marche</a></li>
                <li><a href="index.php?page=qui-nous-rejoint">Qui nous rejoint</a></li>
                <li><a href="index.php?page=impact">Impact</a></li>
                
                <?php if ($is_logged_in): ?>
                    <li><a href="<?= $user_role === 'admin' ? 'admin/dashboard.php' : ($user_role === 'vendeur' ? 'vendeur/dashboard.php' : ($user_role === 'acheteur' ? 'acheteur/dashboard.php' : 'transformateur/dashboard.php')) ?>" class="btn-primary">Dashboard</a></li>
                    <li><a href="logout.php" class="btn-secondary">Déconnexion</a></li>
                <?php else: ?>
                    <li><a href="login.php" class="btn-primary">Connexion</a></li>
                    <li><a href="register.php" class="btn-secondary">Inscription</a></li>
                <?php endif; ?>
            </ul>
        </div>
    </nav>

    <!-- Main Content -->
    <main id="main">
        <!-- Hero Section -->
        <section class="hero reveal">
            <div class="hero-content">
                <h1>Every Fruit Has a <span>Second Life</span></h1>
                <p>RELOOPS connecte les acteurs de la chaîne alimentaire pour réduire le gaspillage et créer de la valeur à partir de l'excédent.</p>
                
                <div class="cta-buttons">
                    <a href="register.php" class="btn-primary">Commencer maintenant</a>
                    <a href="index.php?page=comment-ca-marche" class="btn-secondary">Comment ça marche</a>
                </div>
                
                <div class="role-pills">
                    <a href="register.php" class="role-pill">🛒 Acheteur</a>
                    <a href="register.php" class="role-pill">🏪 Vendeur</a>
                    <a href="register.php" class="role-pill">⚗️ Transformateur</a>
                </div>
            </div>
        </section>

        <!-- Food Showcase -->
        <section class="food-showcase reveal">
            <h2 style="font-family: 'Playfair Display', serif; font-size: 2.5rem; text-align: center; margin-bottom: 20px; color: var(--soil);">Transformons le gaspillage en opportunité</h2>
            <p style="text-align: center; color: var(--moss); max-width: 600px; margin: 0 auto;">Des produits frais aux matières premières, chaque élément trouve sa place dans l'économie circulaire.</p>
            
            <div class="food-grid">
                <div class="food-card">
                    <div class="food-icon">🍎</div>
                    <h3>Produits Frais</h3>
                    <p>Fruits et légumes de qualité directement des producteurs locaux.</p>
                </div>
                <div class="food-card">
                    <div class="food-icon">📦</div>
                    <h3>Excédents</h3>
                    <p>Valorisez les surplus alimentaires avant qu'ils ne soient perdus.</p>
                </div>
                <div class="food-card">
                    <div class="food-icon">♻️</div>
                    <h3>Transformation</h3>
                    <p>Donnez une seconde vie aux produits par la transformation innovante.</p>
                </div>
            </div>
        </section>

        <!-- Steps -->
        <section class="steps reveal">
            <div class="steps-container">
                <h2 style="font-family: 'Playfair Display', serif; font-size: 2.5rem; text-align: center; margin-bottom: 60px; color: var(--soil);">Comment ça marche</h2>
                
                <div class="step">
                    <div class="step-number">1</div>
                    <div class="step-content">
                        <h3>Inscrivez-vous</h3>
                        <p>Créez votre compte en quelques minutes et choisissez votre profil.</p>
                    </div>
                </div>
                
                <div class="step">
                    <div class="step-number">2</div>
                    <div class="step-content">
                        <h3>Publiez ou consultez</h3>
                        <p>Vendez vos produits ou découvrez les offres disponibles.</p>
                    </div>
                </div>
                
                <div class="step">
                    <div class="step-number">3</div>
                    <div class="step-content">
                        <h3>Connectez-vous</h3>
                        <p>Mettez en relation directement avec les autres acteurs.</p>
                    </div>
                </div>
            </div>
        </section>

        <!-- CTA Section -->
        <section class="cta-section reveal">
            <h2>Prêt à rejoindre la révolution ?</h2>
            <p>Des milliers d'acteurs transforment déjà l'alimentaire avec RELOOPS</p>
            
            <div class="cta-buttons">
                <a href="register.php" class="btn-primary">S'inscrire maintenant</a>
                <a href="index.php?page=qui-nous-rejoint" class="btn-secondary">En savoir plus</a>
            </div>
        </section>
    </main>

    <!-- Footer -->
    <footer>
        <div class="footer-logo">re<span>loops</span></div>
        <p style="font-family: 'IBM Plex Mono',monospace; font-size: 11px; color: rgba(245,240,232,0.3); letter-spacing: 1px;">©️ 2025 RELOOPS — Fermer la boucle alimentaire, une annonce à la fois</p>
        <p style="font-family:'IBM Plex Mono',monospace;font-size:10px;color:rgba(245,240,232,0.2)">construit avec ♻️ & purpose</p>
    </footer>

    <script>
      /* ---- Cursor ---- */
      const cursor = document.getElementById('cursor');
      const dot = document.getElementById('cursorDot');
      document.addEventListener('mousemove', e => {
        cursor.style.left = e.clientX + 'px'; cursor.style.top = e.clientY + 'px';
        dot.style.left = e.clientX + 'px'; dot.style.top = e.clientY + 'px';
      });
      document.querySelectorAll('a,button,.role-pill,.food-card,.step').forEach(el => {
        el.addEventListener('mouseenter', () => { cursor.style.transform='translate(-50%,-50%) scale(1.8)'; cursor.style.borderColor='var(--citrus)'; });
        el.addEventListener('mouseleave', () => { cursor.style.transform='translate(-50%,-50%) scale(1)'; cursor.style.borderColor='var(--lime)'; });
      });

      /* ---- Loader ---- */
      let prog = 0;
      const cEl = document.getElementById('loaderCounter');
      const lEl = document.getElementById('loader');
      const mEl = document.getElementById('main');
      const iv = setInterval(() => {
        prog += Math.random() * 7 + 2;
        if (prog >= 100) {
          prog = 100; clearInterval(iv);
          setTimeout(() => {
            lEl.style.animation = 'fadeOut 0.6s forwards';
            setTimeout(() => { lEl.style.display='none'; mEl.classList.add('visible'); observeReveal(); }, 600);
          }, 400);
        }
        cEl.textContent = Math.floor(prog) + '%';
      }, 60);

      /* ---- Nav scroll ---- */
      window.addEventListener('scroll', () => document.getElementById('navbar').classList.toggle('scrolled', scrollY > 60));

      /* ---- Scroll reveal ---- */
      function observeReveal() {
        const obs = new IntersectionObserver(entries => entries.forEach(e => { if (e.isIntersecting) e.target.classList.add('visible'); }), { threshold: 0.1 });
        document.querySelectorAll('.reveal').forEach(el => obs.observe(el));
      }

      /* ---- Role pills hover ---- */
      document.querySelectorAll('.role-pill').forEach(pill => {
        pill.addEventListener('mouseenter', () => { pill.style.background='var(--soil)'; pill.style.color='var(--lime)'; pill.style.borderColor='var(--soil)'; });
        pill.addEventListener('mouseleave', () => { pill.style.background='rgba(26,18,8,0.12)'; pill.style.color='var(--soil)'; pill.style.borderColor='transparent'; });
      });
    </script>
</body>
</html>
