<?php
/**
 * Page de vérification OTP avec fallback - RELOOPS
 * Affiche l'OTP à l'écran si l'email échoue
 */

session_start();

// Vérifier si les données OTP existent
if (!isset($_SESSION['otp']) || !isset($_SESSION['registration_data'])) {
    header('Location: register.php');
    exit;
}

$otp = $_SESSION['otp'];
$otp_expires = $_SESSION['otp_expires'];
$email_failed = $_SESSION['email_failed'] ?? false;
$fallback_mode = isset($_GET['fallback']);

// Vérifier si l'OTP a expiré
if (time() > $otp_expires) {
    unset($_SESSION['otp'], $_SESSION['otp_expires'], $_SESSION['registration_data']);
    header('Location: register.php?error=' . urlencode('Le code OTP a expiré. Veuillez vous réinscrire.'));
    exit;
}

// Traitement de la soumission du formulaire
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $submitted_otp = $_POST['otp'] ?? '';
    
    if ($submitted_otp === $otp) {
        // OTP valide - Insérer l'utilisateur dans la base de données
        try {
            require_once __DIR__ . '/config/database.php';
            $database = Database::getInstance();
            $pdo = $database->getConnection();
            
            $data = $_SESSION['registration_data'];
            
            // Construire la requête d'insertion selon les colonnes disponibles
            $columns = array_keys($data);
            $placeholders = array_fill(0, count($columns), '?');
            
            $sql = "INSERT INTO users (" . implode(', ', $columns) . ") VALUES (" . implode(', ', $placeholders) . ")";
            $stmt = $pdo->prepare($sql);
            $stmt->execute(array_values($data));
            
            // Nettoyer la session
            unset($_SESSION['otp'], $_SESSION['otp_expires'], $_SESSION['registration_data'], $_SESSION['email_failed']);
            
            // Rediriger vers la page de connexion
            header('Location: login.php?success=' . urlencode('Inscription réussie ! Vous pouvez maintenant vous connecter.'));
            exit;
            
        } catch (PDOException $e) {
            error_log('OTP verification error: ' . $e->getMessage());
            $error = "Erreur lors de l'inscription. Veuillez réessayer.";
        }
    } else {
        $error = "Code OTP incorrect. Veuillez réessayer.";
    }
}

$page_title = "Vérification OTP - RELOOPS";
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($page_title) ?></title>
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
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .otp-container {
            background: white;
            border-radius: 20px;
            padding: 40px;
            box-shadow: var(--card-shadow);
            max-width: 500px;
            width: 100%;
            margin: 20px;
        }

        .otp-header {
            text-align: center;
            margin-bottom: 30px;
        }

        .otp-header h2 {
            color: var(--dark-bg);
            margin-bottom: 10px;
            font-weight: 600;
        }

        .otp-header p {
            color: #666;
            margin-bottom: 0;
        }

        .otp-display {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
            padding: 20px;
            border-radius: 15px;
            text-align: center;
            margin: 20px 0;
            font-size: 2rem;
            font-weight: bold;
            letter-spacing: 5px;
        }

        .otp-input {
            font-size: 1.5rem;
            text-align: center;
            letter-spacing: 10px;
            padding: 15px;
            border: 2px solid #e0e0e0;
            border-radius: 10px;
            transition: all 0.3s ease;
        }

        .otp-input:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 0.2rem rgba(168, 212, 85, 0.25);
        }

        .countdown {
            text-align: center;
            color: #666;
            margin: 20px 0;
        }

        .countdown-timer {
            font-weight: bold;
            color: var(--primary-color);
        }

        .fallback-notice {
            background: #fff3cd;
            border: 1px solid #ffeaa7;
            color: #856404;
            padding: 15px;
            border-radius: 10px;
            margin-bottom: 20px;
        }

        .btn-primary {
            background: var(--primary-color);
            border: none;
            padding: 12px 30px;
            border-radius: 50px;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .btn-primary:hover {
            background: var(--secondary-color);
            transform: translateY(-2px);
        }

        .btn-secondary {
            background: transparent;
            color: var(--dark-bg);
            border: 2px solid var(--dark-bg);
            padding: 12px 30px;
            border-radius: 50px;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .btn-secondary:hover {
            background: var(--dark-bg);
            color: white;
        }

        .error-message {
            background: #f8d7da;
            color: #721c24;
            padding: 15px;
            border-radius: 10px;
            margin-bottom: 20px;
            border: 1px solid #f5c6cb;
        }

        .success-message {
            background: #d4edda;
            color: #155724;
            padding: 15px;
            border-radius: 10px;
            margin-bottom: 20px;
            border: 1px solid #c3e6cb;
        }
    </style>
</head>
<body>
    <div class="otp-container">
        <div class="otp-header">
            <h2><i class="fas fa-shield-alt me-2"></i>Vérification OTP</h2>
            <p>Entrez le code à 6 chiffres envoyé à votre email</p>
        </div>

        <?php if ($fallback_mode): ?>
            <div class="fallback-notice">
                <i class="fas fa-exclamation-triangle me-2"></i>
                <strong>Mode développement :</strong> L'email n'a pas pu être envoyé. Voici votre code OTP :
            </div>
            <div class="otp-display">
                <?= $otp ?>
            </div>
        <?php endif; ?>

        <?php if (isset($error)): ?>
            <div class="error-message">
                <i class="fas fa-exclamation-circle me-2"></i><?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="">
            <div class="mb-3">
                <input type="text" 
                       name="otp" 
                       class="form-control otp-input" 
                       placeholder="000000" 
                       maxlength="6" 
                       pattern="[0-9]{6}" 
                       required>
            </div>

            <div class="countdown">
                <i class="fas fa-clock me-2"></i>
                Code valide pendant : <span class="countdown-timer" id="countdown">15:00</span>
            </div>

            <div class="d-grid gap-2">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-check me-2"></i>Vérifier le code
                </button>
                
                <a href="register.php" class="btn btn-secondary d-block text-center text-decoration-none">
                    <i class="fas fa-arrow-left me-2"></i>Retour à l'inscription
                </a>
            </div>
        </form>

        <div class="text-center mt-3">
            <small class="text-muted">
                <i class="fas fa-info-circle me-1"></i>
                Si vous ne recevez pas l'email, vérifiez vos spams ou contactez le support.
            </small>
        </div>
    </div>

    <script>
        // Compte à rebours
        const expiresAt = <?= $otp_expires * 1000 ?>; // Convertir en millisecondes
        
        function updateCountdown() {
            const now = Date.now();
            const remaining = expiresAt - now;
            
            if (remaining <= 0) {
                document.getElementById('countdown').textContent = 'Expiré';
                document.querySelector('button[type="submit"]').disabled = true;
                return;
            }
            
            const minutes = Math.floor(remaining / 60000);
            const seconds = Math.floor((remaining % 60000) / 1000);
            
            document.getElementById('countdown').textContent = 
                `${minutes.toString().padStart(2, '0')}:${seconds.toString().padStart(2, '0')}`;
        }
        
        // Mettre à jour chaque seconde
        setInterval(updateCountdown, 1000);
        updateCountdown(); // Initialisation
        
        // Auto-soumission si mode fallback et OTP pré-rempli
        <?php if ($fallback_mode): ?>
        document.addEventListener('DOMContentLoaded', function() {
            const otpInput = document.querySelector('input[name="otp"]');
            otpInput.value = '<?= $otp ?>';
            
            // Soumettre automatiquement après 2 secondes
            setTimeout(() => {
                document.querySelector('form').submit();
            }, 2000);
        });
        <?php endif; ?>
    </script>
</body>
</html>
