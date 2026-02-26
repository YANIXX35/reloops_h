<?php
/**
 * Mot de passe oublié - RELOOPS
 */

session_start();

// Générer token CSRF
$csrf_token = bin2hex(random_bytes(32));
$_SESSION['csrf_token'] = $csrf_token;

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Vérification CSRF
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $error = 'Token de sécurité invalide. Veuillez réessayer.';
    } else {
        $email = filter_input(INPUT_POST, 'email', FILTER_SANITIZE_EMAIL);
        
        if (empty($email)) {
            $error = 'Veuillez entrer votre email.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Email invalide.';
        } else {
            try {
                $pdo = new PDO(
                    "mysql:host=localhost;dbname=reloops_db;charset=utf8mb4",
                    "root",
                    "",
                    [
                        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
                    ]
                );

                // Vérifier si l'email existe
                $stmt = $pdo->prepare("SELECT id, email FROM users WHERE email = :email");
                $stmt->execute(['email' => $email]);
                $user = $stmt->fetch();

                if ($user) {
                    // Générer token de réinitialisation
                    $reset_token = bin2hex(random_bytes(32));
                    $reset_expires = date('Y-m-d H:i:s', strtotime('+1 hour'));

                    // Sauvegarder le token
                    $stmt = $pdo->prepare("
                        UPDATE users 
                        SET reset_token = :reset_token, reset_expires = :reset_expires 
                        WHERE id = :id
                    ");
                    $stmt->execute([
                        'reset_token' => $reset_token,
                        'reset_expires' => $reset_expires,
                        'id' => $user['id']
                    ]);

                    // Envoyer email (simulation)
                    $reset_link = "http://localhost:8000/reset_password.php?token=" . $reset_token;
                    error_log("Email de réinitialisation envoyé à $email: $reset_link");
                    
                    $success = 'Un email de réinitialisation a été envoyé à votre adresse email.';
                } else {
                    // Ne pas révéler si l'email existe ou pas
                    $success = 'Si cet email existe, un email de réinitialisation a été envoyé.';
                }
            } catch (PDOException $e) {
                error_log('Password reset error: ' . $e->getMessage());
                $error = 'Erreur technique. Veuillez réessayer plus tard.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mot de passe oublié - RELOOPS</title>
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
        
        .forgot-container {
            width: 100%;
            max-width: 450px;
        }
        
        .forgot-card {
            background: rgba(255, 255, 255, 0.95);
            border-radius: 20px;
            box-shadow: 0 30px 60px rgba(0, 0, 0, 0.3);
            overflow: hidden;
            backdrop-filter: blur(10px);
        }
        
        .forgot-header {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
            padding: 40px 30px;
            text-align: center;
        }
        
        .forgot-header h2 {
            font-size: 2rem;
            font-weight: bold;
            margin-bottom: 10px;
        }
        
        .forgot-body {
            padding: 40px 30px;
        }
        
        .form-floating {
            margin-bottom: 25px;
        }
        
        .form-control {
            border: 2px solid #e8f0fe;
            border-radius: 15px;
            padding: 18px 20px;
            font-size: 1rem;
            transition: all 0.4s ease;
            background: #f8f9fa;
        }
        
        .form-control:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 0.25rem rgba(168, 212, 85, 0.25);
            background: white;
            transform: translateY(-2px);
        }
        
        .btn-reset {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            border: none;
            border-radius: 50px;
            padding: 18px;
            font-size: 1.1rem;
            font-weight: bold;
            color: white;
            transition: all 0.4s ease;
            width: 100%;
            margin-bottom: 20px;
        }
        
        .btn-reset:hover {
            transform: translateY(-3px);
            box-shadow: 0 15px 35px rgba(168, 212, 85, 0.4);
        }
        
        .alert {
            border-radius: 15px;
            margin-bottom: 25px;
            border: none;
            animation: slideDown 0.5s ease-out;
        }
        
        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateY(-20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .alert-danger {
            background: linear-gradient(135deg, #ff6b6b, #ee5a24);
            color: white;
            box-shadow: 0 10px 25px rgba(238, 90, 36, 0.3);
        }
        
        .alert-success {
            background: linear-gradient(135deg, #28a745, #20c997);
            color: white;
            box-shadow: 0 10px 25px rgba(40, 167, 69, 0.3);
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
    </style>
</head>
<body>
    <div class="forgot-container">
        <div class="forgot-card">
            <div class="forgot-header">
                <h2><i class="fas fa-key me-3"></i>RELOOPS</h2>
                <p>Mot de passe oublié</p>
            </div>
            
            <div class="forgot-body">
                <?php if ($error): ?>
                    <div class="alert alert-danger">
                        <i class="fas fa-exclamation-triangle me-2"></i>
                        <?= htmlspecialchars($error) ?>
                    </div>
                <?php endif; ?>
                
                <?php if ($success): ?>
                    <div class="alert alert-success">
                        <i class="fas fa-check-circle me-2"></i>
                        <?= htmlspecialchars($success) ?>
                    </div>
                <?php endif; ?>
                
                <?php if (!$success): ?>
                    <p class="mb-4 text-muted">
                        Entrez votre adresse email et nous vous enverrons un lien pour réinitialiser votre mot de passe.
                    </p>
                    
                    <form method="POST">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token) ?>">
                        
                        <div class="form-floating">
                            <input type="email" class="form-control" id="email" name="email" placeholder="Email" required>
                            <label for="email"><i class="fas fa-envelope me-2"></i>Email</label>
                        </div>
                        
                        <button type="submit" class="btn btn-reset">
                            <i class="fas fa-paper-plane me-2"></i>Envoyer le lien de réinitialisation
                        </button>
                    </form>
                <?php endif; ?>
                
                <div class="back-link">
                    <p><a href="login.php">← Retour à la connexion</a></p>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Animation de chargement
        document.querySelector('form')?.addEventListener('submit', function() {
            const submitBtn = this.querySelector('.btn-reset');
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Envoi en cours...';
            submitBtn.disabled = true;
        });
        
        // Focus sur l'email au chargement
        window.addEventListener('load', () => {
            document.getElementById('email')?.focus();
        });
    </script>
</body>
</html>
