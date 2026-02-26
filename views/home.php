<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>RELOOPS - Plateforme Agroalimentaire Anti-Gaspillage</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Custom CSS -->
    <style>
        :root {
            --primary-color: #a8d455;
            --secondary-color: #4a7c2f;
            --accent-color: #f5a623;
            --text-dark: #333;
            --text-light: #666;
            --bg-light: #f8f9fa;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            color: var(--text-dark);
            line-height: 1.6;
        }
        
        .navbar {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .navbar-brand {
            font-weight: bold;
            font-size: 1.5rem;
            color: white !important;
        }
        
        .hero-section {
            background: linear-gradient(135deg, rgba(168, 212, 85, 0.9), rgba(74, 124, 47, 0.9)),
                        url('https://images.unsplash.com/photo-1592924397052-9e1d4c8e5a5c?ixlib=rb-4.0.3&auto=format&fit=crop&w=1920&q=80');
            background-size: cover;
            background-position: center;
            color: white;
            padding: 100px 0;
            min-height: 600px;
            display: flex;
            align-items: center;
        }
        
        .hero-content h1 {
            font-size: 3.5rem;
            font-weight: bold;
            margin-bottom: 20px;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.3);
        }
        
        .hero-content p {
            font-size: 1.3rem;
            margin-bottom: 30px;
            text-shadow: 1px 1px 2px rgba(0,0,0,0.3);
        }
        
        .btn-primary-custom {
            background: var(--accent-color);
            border: none;
            padding: 12px 30px;
            font-size: 1.1rem;
            border-radius: 50px;
            transition: all 0.3s ease;
        }
        
        .btn-primary-custom:hover {
            background: #e0941a;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(245, 166, 35, 0.3);
        }
        
        .btn-outline-custom {
            border: 2px solid white;
            color: white;
            padding: 12px 30px;
            font-size: 1.1rem;
            border-radius: 50px;
            transition: all 0.3s ease;
        }
        
        .btn-outline-custom:hover {
            background: white;
            color: var(--secondary-color);
            transform: translateY(-2px);
        }
        
        .section-title {
            text-align: center;
            margin-bottom: 50px;
        }
        
        .section-title h2 {
            font-size: 2.5rem;
            font-weight: bold;
            color: var(--secondary-color);
            margin-bottom: 15px;
        }
        
        .section-title p {
            font-size: 1.1rem;
            color: var(--text-light);
        }
        
        .feature-card {
            background: white;
            border-radius: 15px;
            padding: 30px;
            text-align: center;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
            transition: all 0.3s ease;
            height: 100%;
        }
        
        .feature-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 15px 40px rgba(0,0,0,0.15);
        }
        
        .feature-icon {
            width: 80px;
            height: 80px;
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
            font-size: 2rem;
            color: white;
        }
        
        .stats-section {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
            padding: 80px 0;
        }
        
        .stat-card {
            text-align: center;
        }
        
        .stat-number {
            font-size: 3rem;
            font-weight: bold;
            margin-bottom: 10px;
        }
        
        .stat-label {
            font-size: 1.1rem;
            opacity: 0.9;
        }
        
        .product-card {
            background: white;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
            transition: all 0.3s ease;
            height: 100%;
        }
        
        .product-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 40px rgba(0,0,0,0.15);
        }
        
        .product-image {
            height: 200px;
            object-fit: cover;
            width: 100%;
        }
        
        .product-content {
            padding: 20px;
        }
        
        .product-title {
            font-size: 1.2rem;
            font-weight: bold;
            margin-bottom: 10px;
            color: var(--text-dark);
        }
        
        .product-price {
            font-size: 1.5rem;
            font-weight: bold;
            color: var(--primary-color);
            margin-bottom: 15px;
        }
        
        .alert-badge {
            background: var(--accent-color);
            color: white;
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 0.9rem;
            position: absolute;
            top: 10px;
            right: 10px;
        }
        
        .testimonial-card {
            background: white;
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
            text-align: center;
        }
        
        .testimonial-avatar {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            margin: 0 auto 20px;
            object-fit: cover;
        }
        
        .testimonial-text {
            font-style: italic;
            margin-bottom: 20px;
            color: var(--text-light);
        }
        
        .testimonial-author {
            font-weight: bold;
            color: var(--secondary-color);
        }
        
        .footer {
            background: var(--secondary-color);
            color: white;
            padding: 50px 0 20px;
        }
        
        .footer h5 {
            margin-bottom: 20px;
            color: var(--primary-color);
        }
        
        .footer-links {
            list-style: none;
            padding: 0;
        }
        
        .footer-links li {
            margin-bottom: 10px;
        }
        
        .footer-links a {
            color: white;
            text-decoration: none;
            transition: color 0.3s ease;
        }
        
        .footer-links a:hover {
            color: var(--primary-color);
        }
        
        .social-icons a {
            color: white;
            font-size: 1.5rem;
            margin-right: 15px;
            transition: color 0.3s ease;
        }
        
        .social-icons a:hover {
            color: var(--primary-color);
        }
        
        .scroll-to-top {
            position: fixed;
            bottom: 30px;
            right: 30px;
            background: var(--accent-color);
            color: white;
            width: 50px;
            height: 50px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            opacity: 0;
            visibility: hidden;
            transition: all 0.3s ease;
            z-index: 1000;
        }
        
        .scroll-to-top.show {
            opacity: 1;
            visibility: visible;
        }
        
        .scroll-to-top:hover {
            background: #e0941a;
            transform: translateY(-5px);
        }
        
        @media (max-width: 768px) {
            .hero-content h1 {
                font-size: 2.5rem;
            }
            
            .hero-content p {
                font-size: 1.1rem;
            }
            
            .section-title h2 {
                font-size: 2rem;
            }
            
            .stat-number {
                font-size: 2rem;
            }
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark fixed-top">
        <div class="container">
            <a class="navbar-brand" href="/">
                <i class="fas fa-leaf me-2"></i>RELOOPS
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="#home">Accueil</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#products">Produits</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#how-it-works">Comment ça marche</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#testimonials">Témoignages</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#contact">Contact</a>
                    </li>
                    <li class="nav-item ms-3">
                        <a href="/login" class="btn btn-outline-light">Connexion</a>
                    </li>
                    <li class="nav-item ms-2">
                        <a href="/register" class="btn btn-warning">S'inscrire</a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <section id="home" class="hero-section">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-lg-6">
                    <div class="hero-content">
                        <h1>Luttons ensemble contre le gaspillage alimentaire</h1>
                        <p>RELOOPS connecte agriculteurs, commerçants et consommateurs pour valoriser les produits agroalimentaires et éviter le gaspillage.</p>
                        <div class="hero-buttons">
                            <a href="/register" class="btn btn-primary-custom me-3">
                                <i class="fas fa-rocket me-2"></i>Commencer
                            </a>
                            <a href="#how-it-works" class="btn btn-outline-custom">
                                <i class="fas fa-play-circle me-2"></i>En savoir plus
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Features Section -->
    <section class="py-5">
        <div class="container">
            <div class="section-title">
                <h2>Pourquoi RELOOPS ?</h2>
                <p>Une solution innovante pour réduire le gaspillage et créer de la valeur</p>
            </div>
            <div class="row g-4">
                <div class="col-md-4">
                    <div class="feature-card">
                        <div class="feature-icon">
                            <i class="fas fa-seedling"></i>
                        </div>
                        <h4>Produits Locaux</h4>
                        <p>Accédez à des produits frais et locaux directement auprès des agriculteurs de votre région.</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="feature-card">
                        <div class="feature-icon">
                            <i class="fas fa-percentage"></i>
                        </div>
                        <h4>Prix Avantageux</h4>
                        <p>Bénéficiez de réductions importantes sur les produits proches de leur date limite.</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="feature-card">
                        <div class="feature-icon">
                            <i class="fas fa-heart"></i>
                        </div>
                        <h4>Impact Écologique</h4>
                        <p>Contribuez à réduire le gaspillage alimentaire et l'impact environnemental.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Stats Section -->
    <section class="stats-section">
        <div class="container">
            <div class="row">
                <div class="col-md-3 col-6 mb-4">
                    <div class="stat-card">
                        <div class="stat-number" data-count="5000">0</div>
                        <div class="stat-label">Utilisateurs Actifs</div>
                    </div>
                </div>
                <div class="col-md-3 col-6 mb-4">
                    <div class="stat-card">
                        <div class="stat-number" data-count="15000">0</div>
                        <div class="stat-label">Produits Vendus</div>
                    </div>
                </div>
                <div class="col-md-3 col-6 mb-4">
                    <div class="stat-card">
                        <div class="stat-number" data-count="25000">0</div>
                        <div class="stat-label">Kg Sauvés</div>
                    </div>
                </div>
                <div class="col-md-3 col-6 mb-4">
                    <div class="stat-card">
                        <div class="stat-number" data-count="100000">0</div>
                        <div class="stat-label">€ Économisés</div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- How It Works Section -->
    <section id="how-it-works" class="py-5 bg-light">
        <div class="container">
            <div class="section-title">
                <h2>Comment ça marche ?</h2>
                <p>Simple, rapide et efficace</p>
            </div>
            <div class="row g-4">
                <div class="col-md-4">
                    <div class="text-center">
                        <div class="feature-icon mb-3">
                            <i class="fas fa-user-plus"></i>
                        </div>
                        <h4>1. Inscrivez-vous</h4>
                        <p>Créez votre compte selon votre profil : agriculteur, commercial, transformateur ou consommateur.</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="text-center">
                        <div class="feature-icon mb-3">
                            <i class="fas fa-shopping-cart"></i>
                        </div>
                        <h4>2. Achetez ou Vendez</h4>
                        <p>Les vendeurs listent leurs produits, les acheteurs découvrent les offres et réservent.</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="text-center">
                        <div class="feature-icon mb-3">
                            <i class="fas fa-handshake"></i>
                        </div>
                        <h4>3. Transaction</h4>
                        <p>Confirmation de la réservation, paiement sécurisé et récupération du produit.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Products Section -->
    <section id="products" class="py-5">
        <div class="container">
            <div class="section-title">
                <h2>Produits Disponibles</h2>
                <p>Découvrez nos offres exceptionnelles</p>
            </div>
            <div class="row g-4" id="products-grid">
                <!-- Les produits seront chargés dynamiquement ici -->
            </div>
            <div class="text-center mt-4">
                <a href="/products" class="btn btn-primary-custom">
                    <i class="fas fa-th-large me-2"></i>Voir tous les produits
                </a>
            </div>
        </div>
    </section>

    <!-- Testimonials Section -->
    <section id="testimonials" class="py-5 bg-light">
        <div class="container">
            <div class="section-title">
                <h2>Ils nous font confiance</h2>
                <p>Témoignages de notre communauté</p>
            </div>
            <div class="row g-4">
                <div class="col-md-4">
                    <div class="testimonial-card">
                        <img src="https://images.unsplash.com/photo-1507003211169-0a1dd7228f2d?ixlib=rb-4.0.3&auto=format&fit=crop&w=150&h=150&q=80" alt="Jean Dupont" class="testimonial-avatar">
                        <p class="testimonial-text">"RELOOPS m'a permis de vendre 30% de produits qui auraient été perdus. C'est une vraie révolution !"</p>
                        <p class="testimonial-author">Jean Dupont - Agriculteur</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="testimonial-card">
                        <img src="https://images.unsplash.com/photo-1494790108755-2616b612b786?ixlib=rb-4.0.3&auto=format&fit=crop&w=150&h=150&q=80" alt="Marie Martin" class="testimonial-avatar">
                        <p class="testimonial-text">"Je fais des économies tout en consommant local et frais. Les produits sont de qualité !"</p>
                        <p class="testimonial-author">Marie Martin - Consommatrice</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="testimonial-card">
                        <img src="https://images.unsplash.com/photo-1472099645785-5658abf4ff4e?ixlib=rb-4.0.3&auto=format&fit=crop&w=150&h=150&q=80" alt="Pierre Bernard" class="testimonial-avatar">
                        <p class="testimonial-text">"En tant que transformateur, je trouve des matières premières de qualité à prix compétitif."</p>
                        <p class="testimonial-author">Pierre Bernard - Transformateur</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- CTA Section -->
    <section class="py-5" style="background: linear-gradient(135deg, var(--primary-color), var(--secondary-color)); color: white;">
        <div class="container text-center">
            <h2 class="mb-4">Prêt à rejoindre la révolution RELOOPS ?</h2>
            <p class="mb-4">Inscrivez-vous dès maintenant et participez à la lutte contre le gaspillage alimentaire</p>
            <a href="/register" class="btn btn-warning btn-lg">
                <i class="fas fa-rocket me-2"></i>S'inscrire Gratuitement
            </a>
        </div>
    </section>

    <!-- Footer -->
    <footer class="footer">
        <div class="container">
            <div class="row">
                <div class="col-md-4 mb-4">
                    <h5><i class="fas fa-leaf me-2"></i>RELOOPS</h5>
                    <p>Plateforme agroalimentaire anti-gaspillage connectant vendeurs et acheteurs pour valoriser les produits.</p>
                    <div class="social-icons">
                        <a href="#"><i class="fab fa-facebook"></i></a>
                        <a href="#"><i class="fab fa-twitter"></i></a>
                        <a href="#"><i class="fab fa-instagram"></i></a>
                        <a href="#"><i class="fab fa-linkedin"></i></a>
                    </div>
                </div>
                <div class="col-md-2 mb-4">
                    <h5>Liens Utiles</h5>
                    <ul class="footer-links">
                        <li><a href="/about">À propos</a></li>
                        <li><a href="/how-it-works">Comment ça marche</a></li>
                        <li><a href="/products">Produits</a></li>
                        <li><a href="/contact">Contact</a></li>
                    </ul>
                </div>
                <div class="col-md-2 mb-4">
                    <h5>Support</h5>
                    <ul class="footer-links">
                        <li><a href="/help">Aide</a></li>
                        <li><a href="/faq">FAQ</a></li>
                        <li><a href="/terms">Conditions</a></li>
                        <li><a href="/privacy">Confidentialité</a></li>
                    </ul>
                </div>
                <div class="col-md-4 mb-4">
                    <h5>Contact</h5>
                    <p><i class="fas fa-envelope me-2"></i>contact@reloops.com</p>
                    <p><i class="fas fa-phone me-2"></i>+33 1 23 45 67 89</p>
                    <p><i class="fas fa-map-marker-alt me-2"></i>Paris, France</p>
                </div>
            </div>
            <hr class="my-4" style="border-color: rgba(255,255,255,0.2);">
            <div class="row">
                <div class="col-md-6">
                    <p>&copy; 2025 RELOOPS. Tous droits réservés.</p>
                </div>
                <div class="col-md-6 text-end">
                    <p>Fait avec <i class="fas fa-heart text-danger"></i> pour la planète</p>
                </div>
            </div>
        </div>
    </footer>

    <!-- Scroll to Top Button -->
    <div class="scroll-to-top" id="scrollToTop">
        <i class="fas fa-arrow-up"></i>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        // Animation des compteurs
        function animateCounters() {
            const counters = document.querySelectorAll('.stat-number');
            
            counters.forEach(counter => {
                const target = parseInt(counter.getAttribute('data-count'));
                const increment = target / 100;
                let current = 0;
                
                const updateCounter = () => {
                    current += increment;
                    if (current < target) {
                        counter.textContent = Math.ceil(current).toLocaleString();
                        requestAnimationFrame(updateCounter);
                    } else {
                        counter.textContent = target.toLocaleString();
                    }
                };
                
                updateCounter();
            });
        }

        // Charger les produits dynamiquement
        async function loadProducts() {
            try {
                const response = await fetch('/api/products/search?limit=6');
                const data = await response.json();
                
                if (data.success && data.products) {
                    const productsGrid = document.getElementById('products-grid');
                    productsGrid.innerHTML = '';
                    
                    data.products.forEach(product => {
                        const productCard = createProductCard(product);
                        productsGrid.innerHTML += productCard;
                    });
                }
            } catch (error) {
                console.error('Erreur lors du chargement des produits:', error);
            }
        }

        function createProductCard(product) {
            const hasAlert = product.alert && product.alert.reduction_percentage > 0;
            const alertBadge = hasAlert ? `<span class="alert-badge">-${product.alert.reduction_percentage}%</span>` : '';
            const originalPrice = hasAlert ? `<span style="text-decoration: line-through; color: #999;">${product.price}€</span>` : '';
            const finalPrice = hasAlert ? (product.price * (1 - product.alert.reduction_percentage / 100)).toFixed(2) : product.price;
            
            return `
                <div class="col-md-4">
                    <div class="product-card">
                        <div class="position-relative">
                            <img src="${product.image_url || '/assets/images/default-product.jpg'}" alt="${product.name}" class="product-image">
                            ${alertBadge}
                        </div>
                        <div class="product-content">
                            <h5 class="product-title">${product.name}</h5>
                            <p class="text-muted">${product.category} • ${product.quantity} ${product.unit}</p>
                            <div class="product-price">
                                ${originalPrice} ${finalPrice}€
                            </div>
                            <a href="/products/${product.id}" class="btn btn-primary-custom w-100">
                                <i class="fas fa-eye me-2"></i>Voir les détails
                            </a>
                        </div>
                    </div>
                </div>
            `;
        }

        // Scroll to top
        const scrollToTop = document.getElementById('scrollToTop');
        
        window.addEventListener('scroll', () => {
            if (window.pageYOffset > 300) {
                scrollToTop.classList.add('show');
            } else {
                scrollToTop.classList.remove('show');
            }
        });
        
        scrollToTop.addEventListener('click', () => {
            window.scrollTo({
                top: 0,
                behavior: 'smooth'
            });
        });

        // Smooth scrolling pour les liens d'ancrage
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                const target = document.querySelector(this.getAttribute('href'));
                if (target) {
                    target.scrollIntoView({
                        behavior: 'smooth',
                        block: 'start'
                    });
                }
            });
        });

        // Initialisation
        document.addEventListener('DOMContentLoaded', () => {
            // Observer pour l'animation des compteurs
            const statsSection = document.querySelector('.stats-section');
            const statsObserver = new IntersectionObserver((entries) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        animateCounters();
                        statsObserver.unobserve(entry.target);
                    }
                });
            }, { threshold: 0.5 });
            
            statsObserver.observe(statsSection);
            
            // Charger les produits
            loadProducts();
        });
    </script>
</body>
</html>
