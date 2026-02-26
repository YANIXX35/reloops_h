<?php
/**
 * Sauvegarder un produit - RELOOPS
 * Traitement du formulaire d'ajout de produit
 */

require_once __DIR__ . '/../includes/auth_check.php';
checkRoleAccess(['vendeur']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Récupérer les données du formulaire
    $nom_produit = trim($_POST['nom_produit'] ?? '');
    $prix_cfa = floatval($_POST['prix_cfa'] ?? 0);
    $zone_produit = trim($_POST['zone_produit'] ?? '');
    $etat_produit = $_POST['etat_produit'] ?? '';
    $quantite = intval($_POST['quantite'] ?? 1);
    $unite = $_POST['unite'] ?? 'kg';
    $description = trim($_POST['description'] ?? '');
    $expiration_date = $_POST['expiration_date'] ?? null;
    $category = $_POST['category'] ?? 'autres';
    
    // Validation
    if (empty($nom_produit) || $prix_cfa <= 0 || empty($zone_produit) || empty($etat_produit)) {
        header('Location: add_product.php?error=' . urlencode('Veuillez remplir tous les champs obligatoires.'));
        exit;
    }
    
    try {
        // Traitement de l'image
        $image_name = null;
        if (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
            $file = $_FILES['photo'];
            $file_name = $file['name'];
            $file_tmp = $file['tmp_name'];
            $file_size = $file['size'];
            $file_error = $file['error'];
            
            // Vérifier le type de fichier
            $allowed_types = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
            $file_type = mime_content_type($file_tmp);
            
            if (!in_array($file_type, $allowed_types)) {
                header('Location: add_product.php?error=' . urlencode('Type de fichier non autorisé. Utilisez JPG, PNG, GIF ou WebP.'));
                exit;
            }
            
            // Vérifier la taille (max 5MB)
            if ($file_size > 5 * 1024 * 1024) {
                header('Location: add_product.php?error=' . urlencode('L\'image est trop volumineuse. Maximum 5MB.'));
                exit;
            }
            
            // Créer le dossier uploads s'il n'existe pas
            $uploads_dir = __DIR__ . '/../uploads';
            if (!is_dir($uploads_dir)) {
                mkdir($uploads_dir, 0755, true);
            }
            
            // Générer un nom unique pour le fichier
            $file_extension = pathinfo($file_name, PATHINFO_EXTENSION);
            $image_name = time() . '_' . uniqid() . '.' . $file_extension;
            $upload_path = $uploads_dir . '/' . $image_name;
            
            // Déplacer le fichier
            if (!move_uploaded_file($file_tmp, $upload_path)) {
                header('Location: add_product.php?error=' . urlencode('Erreur lors du téléchargement de l\'image.'));
                exit;
            }
        }
        
        // Connexion à la base de données
        $database = Database::getInstance();
        $pdo = $database->getConnection();
        
        // Insérer le produit
        $sql = "INSERT INTO products (
            user_id, name, price, zone, status, quantity, unit, description, 
            image, expiration_date, category, created_at
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())";
        
        $stmt = $pdo->prepare($sql);
        $success = $stmt->execute([
            $_SESSION['user_id'],
            $nom_produit,
            $prix_cfa,
            $zone_produit,
            $etat_produit,
            $quantite,
            $unite,
            $description,
            $image_name,
            $expiration_date,
            $category
        ]);
        
        if ($success) {
            header('Location: dashboard.php?success=' . urlencode('Produit ajouté avec succès !'));
            exit;
        } else {
            header('Location: add_product.php?error=' . urlencode('Erreur lors de l\'ajout du produit.'));
            exit;
        }
        
    } catch (PDOException $e) {
        error_log('Save product error: ' . $e->getMessage());
        header('Location: add_product.php?error=' . urlencode('Erreur de base de données. Veuillez réessayer.'));
        exit;
    }
} else {
    header('Location: add_product.php');
    exit;
}
?>
