<?php
/**
 * Ajouter un produit - RELOOPS
 * Formulaire pour les vendeurs
 */

require_once __DIR__ . '/../includes/auth_check.php';
checkRoleAccess(['vendeur']);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ajouter un produit - RELOOPS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary-color: #a8d455;
            --secondary-color: #4a7c2f;
            --dark-bg: #1a1208;
            --light-bg: #f5f0e8;
            --card-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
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

        .main-content {
            margin-left: 250px;
            padding: 20px;
        }

        .form-card {
            background: white;
            border-radius: 15px;
            padding: 30px;
            box-shadow: var(--card-shadow);
            margin-bottom: 30px;
        }

        .form-card h4 {
            color: var(--dark-bg);
            margin-bottom: 25px;
            font-weight: 600;
        }

        .form-control, .form-select {
            border: 2px solid #e0e0e0;
            border-radius: 10px;
            padding: 12px 15px;
            font-size: 1rem;
            transition: all 0.3s ease;
        }

        .form-control:focus, .form-select:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 0.2rem rgba(168, 212, 85, 0.25);
        }

        .btn-primary {
            background: var(--primary-color);
            border: none;
            border-radius: 50px;
            padding: 12px 30px;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .btn-primary:hover {
            background: var(--secondary-color);
            transform: translateY(-2px);
        }

        .btn-secondary {
            background: #6c757d;
            border: none;
            border-radius: 50px;
            padding: 12px 30px;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .btn-secondary:hover {
            background: #5a6268;
            transform: translateY(-2px);
        }

        .image-preview {
            width: 100%;
            max-width: 300px;
            height: 200px;
            border: 2px dashed #ccc;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 20px 0;
            background: #f8f9fa;
        }

        .image-preview img {
            max-width: 100%;
            max-height: 100%;
            object-fit: cover;
            border-radius: 8px;
        }

        .image-preview .placeholder {
            color: #999;
            text-align: center;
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
            <a href="dashboard.php" class="nav-link">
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
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h4>Ajouter un produit</h4>
                <small class="text-muted">Remplissez les informations pour ajouter un nouveau produit</small>
            </div>
            <a href="dashboard.php" class="btn btn-secondary">
                <i class="fas fa-arrow-left me-2"></i>Retour
            </a>
        </div>

        <div class="form-card">
            <h4><i class="fas fa-plus-circle me-2"></i>Informations du produit</h4>
            
            <form action="save_product.php" method="POST" enctype="multipart/form-data">
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="nom_produit" class="form-label">Nom du produit *</label>
                        <input type="text" class="form-control" id="nom_produit" name="nom_produit" required>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label for="prix_cfa" class="form-label">Prix en CFA *</label>
                        <input type="number" class="form-control" id="prix_cfa" name="prix_cfa" min="0" required>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="zone_produit" class="form-label">Zone du produit *</label>
                        <input type="text" class="form-control" id="zone_produit" name="zone_produit" placeholder="Ex: Abidjan, Cocody" required>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label for="etat_produit" class="form-label">État du produit *</label>
                        <select class="form-select" id="etat_produit" name="etat_produit" required>
                            <option value="">Sélectionner...</option>
                            <option value="frais">Frais</option>
                            <option value="proche_expiration">Proche expiration</option>
                            <option value="transforme">Transformé</option>
                        </select>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="quantite" class="form-label">Quantité</label>
                        <input type="number" class="form-control" id="quantite" name="quantite" min="0" placeholder="Ex: 10">
                    </div>
                    <div class="col-md-6 mb-3">
                        <label for="unite" class="form-label">Unité</label>
                        <select class="form-select" id="unite" name="unite">
                            <option value="kg">Kilogramme (kg)</option>
                            <option value="g">Gramme (g)</option>
                            <option value="l">Litre (l)</option>
                            <option value="ml">Millilitre (ml)</option>
                            <option value="piece">Pièce</option>
                            <option value="carton">Carton</option>
                            <option value="sac">Sac</option>
                        </select>
                    </div>
                </div>

                <div class="mb-3">
                    <label for="description" class="form-label">Description</label>
                    <textarea class="form-control" id="description" name="description" rows="4" placeholder="Décrivez votre produit..."></textarea>
                </div>

                <div class="mb-3">
                    <label for="photo" class="form-label">Photo du produit</label>
                    <input type="file" class="form-control" id="photo" name="photo" accept="image/*">
                    <div class="image-preview" id="imagePreview">
                        <div class="placeholder">
                            <i class="fas fa-image" style="font-size: 3rem; color: #ccc;"></i>
                            <p>Aperçu de l'image</p>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="expiration_date" class="form-label">Date d'expiration</label>
                        <input type="date" class="form-control" id="expiration_date" name="expiration_date">
                    </div>
                    <div class="col-md-6 mb-3">
                        <label for="category" class="form-label">Catégorie</label>
                        <select class="form-select" id="category" name="category">
                            <option value="">Sélectionner...</option>
                            <option value="fruits">Fruits</option>
                            <option value="legumes">Légumes</option>
                            <option value="cereales">Céréales</option>
                            <option value="produits_laitiers">Produits laitiers</option>
                            <option value="viandes">Viandes</option>
                            <option value="poissons">Poissons</option>
                            <option value="boulangerie">Boulangerie</option>
                            <option value="boissons">Boissons</option>
                            <option value="autres">Autres</option>
                        </select>
                    </div>
                </div>

                <div class="d-flex gap-3">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save me-2"></i>Ajouter le produit
                    </button>
                    <a href="dashboard.php" class="btn btn-secondary">
                        <i class="fas fa-times me-2"></i>Annuler
                    </a>
                </div>
            </form>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Prévisualisation de l'image
        document.getElementById('photo').addEventListener('change', function(e) {
            const file = e.target.files[0];
            const preview = document.getElementById('imagePreview');
            
            if (file) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    preview.innerHTML = '<img src="' + e.target.result + '" alt="Aperçu">';
                };
                reader.readAsDataURL(file);
            } else {
                preview.innerHTML = `
                    <div class="placeholder">
                        <i class="fas fa-image" style="font-size: 3rem; color: #ccc;"></i>
                        <p>Aperçu de l'image</p>
                    </div>
                `;
            }
        });

        // Validation du formulaire
        document.querySelector('form').addEventListener('submit', function(e) {
            const nom = document.getElementById('nom_produit').value.trim();
            const prix = document.getElementById('prix_cfa').value;
            const zone = document.getElementById('zone_produit').value.trim();
            const etat = document.getElementById('etat_produit').value;
            
            if (!nom || !prix || !zone || !etat) {
                e.preventDefault();
                alert('Veuillez remplir tous les champs obligatoires.');
                return;
            }
            
            if (prix <= 0) {
                e.preventDefault();
                alert('Le prix doit être supérieur à 0.');
                return;
            }
        });
    </script>
</body>
</html>
