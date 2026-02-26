</main>

    <!-- WhatsApp Flottant -->
    <style>
    .whatsapp-float {
        position: fixed;
        bottom: 30px;
        right: 30px;
        width: 60px;
        height: 60px;
        background: #25D366;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        box-shadow: 0 4px 12px rgba(37, 211, 102, 0.3);
        z-index: 1000;
        transition: all 0.3s ease;
        text-decoration: none;
        border: 3px solid white;
    }

    .whatsapp-float:hover {
        transform: scale(1.1);
        box-shadow: 0 6px 20px rgba(37, 211, 102, 0.4);
        background: #128C7E;
    }

    .whatsapp-float i {
        color: white;
        font-size: 28px;
        transition: transform 0.3s ease;
    }

    .whatsapp-float:hover i {
        transform: rotate(15deg);
    }

    /* Responsive mobile */
    @media (max-width: 768px) {
        .whatsapp-float {
            bottom: 20px;
            right: 20px;
            width: 50px;
            height: 50px;
        }
        
        .whatsapp-float i {
            font-size: 24px;
        }
    }

    /* Animation d'apparition */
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

    .whatsapp-float {
        animation: fadeInUp 0.6s ease-out;
    }
    </style>

    <a href="https://wa.me/2250143875302?text=Bonjour%20!%20Je%20suis%20intéressé(e)%20par%20la%20plateforme%20RELOOPS.%20Pouvez-vous%20me%20donner%20plus%20d'informations%20?" 
       target="_blank" 
       class="whatsapp-float"
       title="Contactez-nous sur WhatsApp">
        <i class="fab fa-whatsapp"></i>
    </a>

    <!-- Footer -->
    <footer style="background: var(--soil); padding: 48px; display: flex; align-items: center; justify-content: space-between; border-top: 1px solid rgba(168,212,85,0.1);">
        <div class="footer-logo">re<span>loops</span></div>
        <p style="font-family: 'IBM Plex Mono',monospace; font-size: 11px; color: rgba(245,240,232,0.3); letter-spacing: 1px;">©️ 2025 RELOOPS — Fermer la boucle alimentaire, une annonce à la fois</p>
        <p style="font-family:'IBM Plex Mono',monospace;font-size:10px;color:rgba(245,240,232,0.2)">construit avec ♻️ & purpose</p>
    </footer>

    <script>
        // Mobile menu toggle
        document.getElementById('mobileMenuToggle').addEventListener('click', function() {
            document.getElementById('navLinks').classList.toggle('active');
        });

        // Nav scroll effect
        window.addEventListener('scroll', () => {
            document.getElementById('navbar').classList.toggle('scrolled', scrollY > 60);
        });

        // Close mobile menu when clicking outside
        document.addEventListener('click', function(event) {
            const nav = document.getElementById('navLinks');
            const toggle = document.getElementById('mobileMenuToggle');
            
            if (!nav.contains(event.target) && !toggle.contains(event.target)) {
                nav.classList.remove('active');
            }
        });
    </script>
</body>
</html>
