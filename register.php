<?php
/**
 * Page d'inscription - RELOOPS
 * 3 formulaires complets selon le rôle
 */

session_start();

// Si déjà connecté, rediriger vers le dashboard approprié
if (isset($_SESSION['user_id']) && isset($_SESSION['user_role'])) {
    $role = $_SESSION['user_role'];
    switch ($role) {
        case 'acheteur':
            header('Location: acheteur/dashboard.php');
            exit;
        case 'vendeur':
            header('Location: vendeur/dashboard.php');
            exit;
        case 'transformateur':
            header('Location: transformateur/dashboard.php');
            exit;
        default:
            header('Location: index.php');
            exit;
    }
}

// Générer token CSRF
$csrf_token = bin2hex(random_bytes(32));
$_SESSION['csrf_token'] = $csrf_token;
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inscription - RELOOPS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary-color: #a8d455;
            --secondary-color: #4a7c2f;
            --accent-color: #f5a623;
            --soil: #1a1208;
            --cream: #f5f0e8;
        }
        
        body {
            background: linear-gradient(135deg, var(--soil), var(--secondary-color));
            min-height: 100vh;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        
        .register-container {
            width: 100%;
            max-width: 700px;
        }
        
        .register-card {
            background: rgba(255, 255, 255, 0.95);
            border-radius: 20px;
            box-shadow: 0 30px 60px rgba(0, 0, 0, 0.3);
            overflow: hidden;
            backdrop-filter: blur(10px);
        }
        
        .register-header {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
            padding: 30px;
            text-align: center;
        }
        
        .register-header h2 {
            font-size: 2rem;
            font-weight: bold;
            margin-bottom: 10px;
        }
        
        .register-body {
            padding: 40px 30px;
        }
        
        .role-selector {
            margin-bottom: 30px;
        }
        
        .form-control, .form-select {
            border: 2px solid #e0e0e0;
            border-radius: 10px;
            padding: 12px 15px;
            font-size: 0.95rem;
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
            padding: 15px;
            font-size: 1rem;
            font-weight: bold;
            color: white;
            transition: all 0.3s ease;
            width: 100%;
        }
        
        .btn-register:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 30px rgba(168, 212, 85, 0.3);
        }
        
        .role-form {
            display: none;
            animation: fadeIn 0.3s ease-in-out;
        }
        
        .role-form.active {
            display: block;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        .alert {
            border-radius: 10px;
            margin-bottom: 20px;
            border: none;
        }
        
        .alert-danger {
            background: rgba(220, 53, 69, 0.1);
            color: #dc3545;
            border: 1px solid rgba(220, 53, 69, 0.2);
        }
        
        .role-icon {
            font-size: 2.5rem;
            margin-bottom: 15px;
            color: var(--primary-color);
        }
        
        .back-link {
            text-align: center;
            margin-top: 20px;
        }
        
        .back-link a {
            color: var(--primary-color);
            text-decoration: none;
            font-weight: 600;
            transition: color 0.3s ease;
        }
        
        .back-link a:hover {
            color: var(--secondary-color);
        }
        
        .password-strength {
            margin-top: 5px;
            font-size: 0.85rem;
        }
        
        .password-strength.weak { color: #dc3545; }
        .password-strength.medium { color: #ffc107; }
        .password-strength.strong { color: #28a745; }
    </style>
</head>
<body>
    <div class="register-container">
        <div class="register-card">
            <div class="register-header">
                <h2><i class="fas fa-leaf me-2"></i>RELOOPS</h2>
                <p>Créez votre compte</p>
            </div>
            
            <div class="register-body">
                <div id="error-message"></div>
                
                <!-- Sélecteur de rôle -->
                <div class="role-selector">
                    <label for="roleSelect" class="form-label fw-bold">
                        <i class="fas fa-user-tag me-2"></i>Je suis un :
                    </label>
                    <select class="form-select" id="roleSelect">
                        <option value="acheteur">🛒 Acheteur</option>
                        <option value="vendeur">🏪 Vendeur</option>
                        <option value="transformateur" selected>⚗️ Transformateur</option>
                    </select>
                </div>
                
                <!-- FORMULAIRE ACHETEUR -->
                <div id="formAcheteur" class="role-form">
                    <div class="text-center mb-4">
                        <div class="role-icon">🛒</div>
                        <h5>Espace Acheteur</h5>
                    </div>
                    
                    <form action="register_process.php" method="POST">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token) ?>">
                        <input type="hidden" name="role" value="acheteur">
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Nom complet</label>
                                <input type="text" class="form-control" name="full_name" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Email</label>
                                <input type="email" class="form-control" name="email" required>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Mot de passe</label>
                                <input type="password" class="form-control" name="password" id="password_acheteur" required>
                                <div class="password-strength" id="strength_acheteur"></div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Confirmer mot de passe</label>
                                <input type="password" class="form-control" name="password_confirm" required>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Téléphone</label>
                                <input type="tel" class="form-control" name="phone" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Type acheteur</label>
                                <select class="form-select" name="buyer_type" required>
                                    <option value="">Sélectionner...</option>
                                    <option value="particulier">Particulier</option>
                                    <option value="restaurant">Restaurant</option>
                                    <option value="hotel">Hôtel</option>
                                    <option value="grossiste">Grossiste</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Adresse</label>
                            <input type="text" class="form-control" name="address" required>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Ville</label>
                                <input type="text" class="form-control" name="city" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Budget mensuel (€)</label>
                                <input type="number" class="form-control" name="monthly_budget" required>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Distance livraison max (km)</label>
                            <input type="number" class="form-control" name="max_delivery_distance" required>
                        </div>
                        
                        <button type="submit" class="btn btn-register">
                            <i class="fas fa-user-plus me-2"></i>S'inscrire comme Acheteur
                        </button>
                    </form>
                </div>
                
                <!-- FORMULAIRE VENDEUR -->
                <div id="formVendeur" class="role-form">
                    <div class="text-center mb-4">
                        <div class="role-icon">🏪</div>
                        <h5>Espace Vendeur</h5>
                    </div>
                    
                    <form action="register_process.php" method="POST">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token) ?>">
                        <input type="hidden" name="role" value="vendeur">
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Nom responsable</label>
                                <input type="text" class="form-control" name="manager_name" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Email professionnel</label>
                                <input type="email" class="form-control" name="email" required>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Mot de passe</label>
                                <input type="password" class="form-control" name="password" id="password_vendeur" required>
                                <div class="password-strength" id="strength_vendeur"></div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Confirmer mot de passe</label>
                                <input type="password" class="form-control" name="password_confirm" required>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Téléphone</label>
                                <input type="tel" class="form-control" name="phone" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Nom établissement</label>
                                <input type="text" class="form-control" name="establishment_name" required>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Type établissement</label>
                                <select class="form-select" name="establishment_type" required>
                                    <option value="">Sélectionner...</option>
                                    <option value="ferme">Ferme</option>
                                    <option value="epicerie">Épicerie</option>
                                    <option value="supermarche">Supermarché</option>
                                    <option value="restaurant">Restaurant</option>
                                    <option value="marche">Marché</option>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Capacité stockage (m³)</label>
                                <input type="number" class="form-control" name="storage_capacity" required>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Adresse</label>
                            <input type="text" class="form-control" name="address" required>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Ville</label>
                                <input type="text" class="form-control" name="city" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Zone livraison</label>
                                <input type="text" class="form-control" name="delivery_zone" placeholder="Ex: Paris, Île-de-France" required>
                            </div>
                        </div>
                        
                        <button type="submit" class="btn btn-register">
                            <i class="fas fa-user-plus me-2"></i>S'inscrire comme Vendeur
                        </button>
                    </form>
                </div>
                
                <!-- FORMULAIRE TRANSFORMATEUR -->
                <div id="formTransformateur" class="role-form active">
                    <div class="text-center mb-4">
                        <div class="role-icon">⚗️</div>
                        <h5>Espace Transformateur</h5>
                    </div>
                    
                    <form action="register_process.php" method="POST">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token) ?>">
                        <input type="hidden" name="role" value="transformateur">
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Nom responsable</label>
                                <input type="text" class="form-control" name="manager_name" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Email</label>
                                <input type="email" class="form-control" name="email" required>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Mot de passe</label>
                                <input type="password" class="form-control" name="password" id="password_transformateur" required>
                                <div class="password-strength" id="strength_transformateur"></div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Confirmer mot de passe</label>
                                <input type="password" class="form-control" name="password_confirm" required>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Téléphone</label>
                                <input type="tel" class="form-control" name="phone" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Nom entreprise</label>
                                <input type="text" class="form-control" name="company_name" required>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Type transformation</label>
                                <select class="form-select" name="transformation_type" required>
                                    <option value="">Sélectionner...</option>
                                    <option value="jus">Jus et boissons</option>
                                    <option value="conserve">Conserves</option>
                                    <option value="sec">Produits séchés</option>
                                    <option value="congele">Produits congelés</option>
                                    <option value="compost">Compostage</option>
                                    <option value="biogaz">Biogaz</option>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Capacité transformation (tonnes/mois)</label>
                                <input type="number" class="form-control" name="transformation_capacity" required>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Adresse</label>
                            <input type="text" class="form-control" name="address" required>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Ville</label>
                                <input type="text" class="form-control" name="city" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Zone approvisionnement</label>
                                <input type="text" class="form-control" name="supply_zone" placeholder="Ex: Région Île-de-France" required>
                            </div>
                        </div>
                        
                        <button type="submit" class="btn btn-register">
                            <i class="fas fa-user-plus me-2"></i>S'inscrire comme Transformateur
                        </button>
                    </form>
                </div>
                
                <!-- Lien retour -->
                <div class="back-link">
                    <p class="mb-2">Déjà un compte ? <a href="login.php">Se connecter</a></p>
                    <p><a href="index.php">← Retour à l'accueil</a></p>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Gestion du changement de rôle
        document.getElementById('roleSelect').addEventListener('change', function() {
            const selectedRole = this.value;
            
            // Masquer tous les formulaires
            document.querySelectorAll('.role-form').forEach(form => {
                form.classList.remove('active');
            });
            
            // Afficher le formulaire correspondant
            const targetForm = document.getElementById('form' + selectedRole.charAt(0).toUpperCase() + selectedRole.slice(1));
            if (targetForm) {
                targetForm.classList.add('active');
            }
        });
        
        // Afficher le formulaire Transformateur par défaut
        document.addEventListener('DOMContentLoaded', function() {
            document.getElementById('formTransformateur').classList.add('active');
        });
        
        // Vérification de la force du mot de passe
        function checkPasswordStrength(password, strengthId) {
            let strength = 0;
            if (password.length >= 8) strength++;
            if (password.match(/[a-z]+/)) strength++;
            if (password.match(/[A-Z]+/)) strength++;
            if (password.match(/[0-9]+/)) strength++;
            if (password.match(/[$@#&!]+/)) strength++;
            
            const strengthElement = document.getElementById(strengthId);
            if (strength < 3) {
                strengthElement.textContent = 'Mot de passe faible';
                strengthElement.className = 'password-strength weak';
            } else if (strength < 4) {
                strengthElement.textContent = 'Mot de passe moyen';
                strengthElement.className = 'password-strength medium';
            } else {
                strengthElement.textContent = 'Mot de passe fort';
                strengthElement.className = 'password-strength strong';
            }
        }
        
        // Ajouter les écouteurs pour les champs de mot de passe
        document.getElementById('password_acheteur')?.addEventListener('input', function() {
            checkPasswordStrength(this.value, 'strength_acheteur');
        });
        
        document.getElementById('password_vendeur')?.addEventListener('input', function() {
            checkPasswordStrength(this.value, 'strength_vendeur');
        });
        
        document.getElementById('password_transformateur')?.addEventListener('input', function() {
            checkPasswordStrength(this.value, 'strength_transformateur');
        });
        
        // Gestion des erreurs depuis l'URL
        const urlParams = new URLSearchParams(window.location.search);
        const error = urlParams.get('error');
        if (error) {
            const errorDiv = document.getElementById('error-message');
            errorDiv.innerHTML = `<div class="alert alert-danger">${decodeURIComponent(error)}</div>`;
        }
        
        // Animation de chargement
        document.querySelectorAll('form').forEach(form => {
            form.addEventListener('submit', function() {
                const submitBtn = this.querySelector('.btn-register');
                submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Inscription en cours...';
                submitBtn.disabled = true;
            });
        });
    </script>
</body>
</html>
