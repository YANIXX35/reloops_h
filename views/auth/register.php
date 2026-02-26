<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inscription - RELOOPS</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        :root {
            --primary-color: #a8d455;
            --secondary-color: #4a7c2f;
            --accent-color: #f5a623;
        }
        
        body {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            min-height: 100vh;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        .register-container {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px 0;
        }
        
        .register-card {
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            overflow: hidden;
            max-width: 1200px;
            width: 100%;
            margin: 20px;
        }
        
        .register-left {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
            padding: 60px 40px;
            text-align: center;
        }
        
        .register-left h2 {
            font-size: 2.5rem;
            font-weight: bold;
            margin-bottom: 20px;
        }
        
        .register-left p {
            font-size: 1.1rem;
            margin-bottom: 30px;
            opacity: 0.9;
        }
        
        .register-right {
            padding: 40px;
        }
        
        .register-right h3 {
            font-size: 2rem;
            font-weight: bold;
            color: var(--secondary-color);
            margin-bottom: 30px;
            text-align: center;
        }
        
        .form-floating {
            margin-bottom: 20px;
        }
        
        .form-control, .form-select {
            border: 2px solid #e0e0e0;
            border-radius: 10px;
            padding: 15px;
            font-size: 1rem;
            transition: all 0.3s ease;
        }
        
        .form-control:focus, .form-select:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 0.2rem rgba(168, 212, 85, 0.25);
        }
        
        .btn-register {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            border: none;
            border-radius: 50px;
            padding: 15px 40px;
            font-size: 1.1rem;
            font-weight: bold;
            color: white;
            transition: all 0.3s ease;
            width: 100%;
        }
        
        .btn-register:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 30px rgba(168, 212, 85, 0.3);
        }
        
        .role-selection {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 15px;
            margin-bottom: 20px;
        }
        
        .role-card {
            border: 2px solid #e0e0e0;
            border-radius: 10px;
            padding: 20px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .role-card:hover {
            border-color: var(--primary-color);
            background: #f8f9fa;
        }
        
        .role-card.selected {
            border-color: var(--primary-color);
            background: rgba(168, 212, 85, 0.1);
        }
        
        .role-card i {
            font-size: 2rem;
            color: var(--primary-color);
            margin-bottom: 10px;
        }
        
        .role-card.selected i {
            color: var(--secondary-color);
        }
        
        .password-strength {
            height: 5px;
            border-radius: 3px;
            margin-top: 5px;
            transition: all 0.3s ease;
        }
        
        .strength-weak { background: #dc3545; width: 33%; }
        .strength-medium { background: #ffc107; width: 66%; }
        .strength-strong { background: #28a745; width: 100%; }
        
        .login-link {
            text-align: center;
            margin-top: 20px;
        }
        
        .login-link a {
            color: var(--primary-color);
            text-decoration: none;
            font-weight: bold;
        }
        
        .login-link a:hover {
            text-decoration: underline;
        }
        
        .alert {
            border-radius: 10px;
            margin-bottom: 20px;
        }
        
        .terms-checkbox {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 15px;
            margin-bottom: 20px;
        }
        
        @media (max-width: 768px) {
            .register-left {
                padding: 40px 30px;
            }
            
            .register-right {
                padding: 30px 20px;
            }
            
            .register-left h2 {
                font-size: 2rem;
            }
            
            .register-right h3 {
                font-size: 1.5rem;
            }
            
            .role-selection {
                grid-template-columns: repeat(2, 1fr);
            }
        }
    </style>
</head>
<body>
    <div class="register-container">
        <div class="register-card">
            <div class="row g-0">
                <div class="col-lg-5">
                    <div class="register-left">
                        <h2><i class="fas fa-leaf me-3"></i>RELOOPS</h2>
                        <p>Rejoignez la révolution anti-gaspillage</p>
                        
                        <div class="text-start">
                            <h4 class="mb-3">Pourquoi nous rejoindre ?</h4>
                            <ul class="list-unstyled">
                                <li class="mb-3"><i class="fas fa-check-circle me-2"></i> <strong>Agriculteurs :</strong> Vendez vos produits avant qu'ils ne périment</li>
                                <li class="mb-3"><i class="fas fa-check-circle me-2"></i> <strong>Commerçants :</strong> Réduisez vos pertes et augmentez vos revenus</li>
                                <li class="mb-3"><i class="fas fa-check-circle me-2"></i> <strong>Transformateurs :</strong> Accédez à des matières premières à prix avantageux</li>
                                <li class="mb-3"><i class="fas fa-check-circle me-2"></i> <strong>Consommateurs :</strong> Profitez de produits frais à prix réduits</li>
                            </ul>
                        </div>
                        
                        <div class="mt-4">
                            <img src="https://images.unsplash.com/photo-1500937386664-56d1df0d5ee1?ixlib=rb-4.0.3&auto=format&fit=crop&w=400&h=200&q=80" alt="Agriculture" class="img-fluid rounded">
                        </div>
                    </div>
                </div>
                <div class="col-lg-7">
                    <div class="register-right">
                        <h3>Créer votre compte</h3>
                        
                        <?php if (isset($_SESSION['error'])): ?>
                            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                                <i class="fas fa-exclamation-triangle me-2"></i>
                                <?= htmlspecialchars($_SESSION['error']) ?>
                                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                            </div>
                            <?php unset($_SESSION['error']); ?>
                        <?php endif; ?>
                        
                        <?php if (isset($_SESSION['success'])): ?>
                            <div class="alert alert-success alert-dismissible fade show" role="alert">
                                <i class="fas fa-check-circle me-2"></i>
                                <?= htmlspecialchars($_SESSION['success']) ?>
                                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                            </div>
                            <?php unset($_SESSION['success']); ?>
                        <?php endif; ?>
                        
                        <form action="/register" method="POST">
                            <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?? '' ?>">
                            
                            <!-- Sélection du rôle -->
                            <label class="form-label fw-bold mb-3">Je suis : *</label>
                            <div class="role-selection">
                                <div class="role-card" data-role="agriculteur">
                                    <i class="fas fa-seedling"></i>
                                    <div>Agriculteur</div>
                                </div>
                                <div class="role-card" data-role="commercial">
                                    <i class="fas fa-store"></i>
                                    <div>Commercial</div>
                                </div>
                                <div class="role-card" data-role="transformateur">
                                    <i class="fas fa-industry"></i>
                                    <div>Transformateur</div>
                                </div>
                                <div class="role-card" data-role="consommateur">
                                    <i class="fas fa-shopping-basket"></i>
                                    <div>Consommateur</div>
                                </div>
                            </div>
                            <input type="hidden" name="role" id="selected_role" required>
                            
                            <!-- Informations personnelles -->
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-floating">
                                        <input type="text" class="form-control" id="first_name" name="first_name" placeholder="Prénom" required>
                                        <label for="first_name"><i class="fas fa-user me-2"></i>Prénom</label>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-floating">
                                        <input type="text" class="form-control" id="last_name" name="last_name" placeholder="Nom" required>
                                        <label for="last_name"><i class="fas fa-user me-2"></i>Nom</label>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="form-floating">
                                <input type="email" class="form-control" id="email" name="email" placeholder="Email" required>
                                <label for="email"><i class="fas fa-envelope me-2"></i>Email</label>
                            </div>
                            
                            <div class="form-floating">
                                <input type="tel" class="form-control" id="phone" name="phone" placeholder="Téléphone">
                                <label for="phone"><i class="fas fa-phone me-2"></i>Téléphone (optionnel)</label>
                            </div>
                            
                            <!-- Mot de passe -->
                            <div class="form-floating">
                                <input type="password" class="form-control" id="password" name="password" placeholder="Mot de passe" required>
                                <label for="password"><i class="fas fa-lock me-2"></i>Mot de passe</label>
                            </div>
                            <div class="password-strength" id="passwordStrength"></div>
                            <small class="text-muted">Le mot de passe doit contenir au moins 8 caractères</small>
                            
                            <div class="form-floating">
                                <input type="password" class="form-control" id="confirm_password" name="confirm_password" placeholder="Confirmer le mot de passe" required>
                                <label for="confirm_password"><i class="fas fa-lock me-2"></i>Confirmer le mot de passe</label>
                            </div>
                            
                            <!-- Adresse -->
                            <div class="form-floating">
                                <input type="text" class="form-control" id="address" name="address" placeholder="Adresse">
                                <label for="address"><i class="fas fa-map-marker-alt me-2"></i>Adresse</label>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-floating">
                                        <input type="text" class="form-control" id="city" name="city" placeholder="Ville">
                                        <label for="city"><i class="fas fa-city me-2"></i>Ville</label>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-floating">
                                        <input type="text" class="form-control" id="postal_code" name="postal_code" placeholder="Code postal">
                                        <label for="postal_code"><i class="fas fa-mail-bulk me-2"></i>Code postal</label>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Conditions -->
                            <div class="terms-checkbox">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="terms" name="terms" required>
                                    <label class="form-check-label" for="terms">
                                        J'accepte les <a href="/terms" target="_blank">conditions d'utilisation</a> et la <a href="/privacy" target="_blank">politique de confidentialité</a>
                                    </label>
                                </div>
                            </div>
                            
                            <button type="submit" class="btn btn-register">
                                <i class="fas fa-user-plus me-2"></i>S'inscrire
                            </button>
                        </form>
                        
                        <div class="login-link">
                            <p>Déjà un compte ? <a href="/login">Se connecter</a></p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        // Sélection du rôle
        document.querySelectorAll('.role-card').forEach(card => {
            card.addEventListener('click', function() {
                document.querySelectorAll('.role-card').forEach(c => c.classList.remove('selected'));
                this.classList.add('selected');
                document.getElementById('selected_role').value = this.dataset.role;
            });
        });
        
        // Validation de la force du mot de passe
        document.getElementById('password').addEventListener('input', function() {
            const password = this.value;
            const strengthBar = document.getElementById('passwordStrength');
            
            let strength = 0;
            if (password.length >= 8) strength++;
            if (password.match(/[a-z]/) && password.match(/[A-Z]/)) strength++;
            if (password.match(/[0-9]/)) strength++;
            if (password.match(/[^a-zA-Z0-9]/)) strength++;
            
            strengthBar.className = 'password-strength';
            if (password.length > 0) {
                if (strength <= 1) {
                    strengthBar.classList.add('strength-weak');
                } else if (strength === 2) {
                    strengthBar.classList.add('strength-medium');
                } else {
                    strengthBar.classList.add('strength-strong');
                }
            }
        });
        
        // Validation du formulaire
        document.querySelector('form').addEventListener('submit', function(e) {
            const role = document.getElementById('selected_role').value;
            const email = document.getElementById('email').value;
            const password = document.getElementById('password').value;
            const confirmPassword = document.getElementById('confirm_password').value;
            const terms = document.getElementById('terms').checked;
            
            if (!role) {
                e.preventDefault();
                alert('Veuillez sélectionner votre rôle');
                return false;
            }
            
            if (!email || !password) {
                e.preventDefault();
                alert('Veuillez remplir tous les champs obligatoires');
                return false;
            }
            
            if (password !== confirmPassword) {
                e.preventDefault();
                alert('Les mots de passe ne correspondent pas');
                return false;
            }
            
            if (password.length < 8) {
                e.preventDefault();
                alert('Le mot de passe doit contenir au moins 8 caractères');
                return false;
            }
            
            if (!terms) {
                e.preventDefault();
                alert('Veuillez accepter les conditions d\'utilisation');
                return false;
            }
            
            // Animation de chargement
            const submitBtn = document.querySelector('.btn-register');
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Inscription en cours...';
            submitBtn.disabled = true;
        });
        
        // Auto-dismiss des alertes après 5 secondes
        setTimeout(() => {
            document.querySelectorAll('.alert').forEach(alert => {
                const bsAlert = new bootstrap.Alert(alert);
                bsAlert.close();
            });
        }, 5000);
    </script>
</body>
</html>
