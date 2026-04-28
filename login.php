<?php
// login.php
session_start();

// Si déjà connecté, rediriger selon le rôle
if (isset($_SESSION['user_id'])) {
    if ($_SESSION['role'] === 'client') {
        header('Location: client/index.php');
    } elseif ($_SESSION['role'] === 'employe') {
        header('Location: employe/index.php');
    } else if($user['role']==='enterprise'){
        header('location: enterprise/index.php');
    } elseif ($_SESSION['role'] === 'gerant') {
        header('Location: gerant/index.php');
    } else {
        header('Location: index.php');
    }
    exit;
}

require_once 'config/database.php';

$error = '';
$success = '';

// Message de déconnexion
if (isset($_GET['logout']) && $_GET['logout'] == 'success') {
    $success = 'Vous avez été déconnecté avec succès';
}

// Message après inscription
if (isset($_GET['registered']) && $_GET['registered'] == 'success') {
    $success = 'Inscription réussie ! Vous pouvez maintenant vous connecter';
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = trim($_POST['email']);
    $password = trim($_POST['password']);
    
    if (empty($email) || empty($password)) {
        $error = 'Veuillez remplir tous les champs';
    } else {
        try {
            $stmt = $db->prepare("SELECT * FROM utilisateur WHERE email = ?");
            $stmt->execute([$email]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($user && password_verify($password, $user['password'])) {
                // Connexion réussie
                $_SESSION['user_id'] = $user['id_user'];
                $_SESSION['user_name'] = $user['prenom'] . ' ' . $user['nom'];
                $_SESSION['role'] = $user['role'];
                $_SESSION['email'] = $user['email'];

                // Redirection selon le rôle
                if ($user['role'] === 'client') {
                    header('Location: client/index.php');
                } elseif ($user['role'] === 'employe') {
                    header('Location: employe/index.php');
                } else if($user['role']==='enterprise'){
                    header('location: enterprise/index.php');
                }elseif ($user['role'] === 'gerant') {
                    header('Location: gerant/index.php');
                } else {
                    // Admin
                    header('Location: index.php');
                }
                exit;
            } else {
                $error = 'Email ou mot de passe incorrect';
            }
        } catch (PDOException $e) {
            $error = 'Erreur de connexion à la base de données';
            error_log('Login error: ' . $e->getMessage());
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connexion - StationAdmin</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        
        .login-container {
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            overflow: hidden;
            max-width: 1000px;
            width: 100%;
            display: flex;
            animation: slideUp 0.5s ease;
        }
        
        @keyframes slideUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .login-left {
            flex: 1;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            padding: 60px 40px;
            display: flex;
            flex-direction: column;
            justify-content: center;
            color: white;
        }
        
        .login-logo {
            display: flex;
            align-items: center;
            gap: 15px;
            margin-bottom: 30px;
        }
        
        .login-logo i {
            font-size: 48px;
        }
        
        .login-logo h1 {
            font-size: 32px;
            font-weight: 700;
        }
        
        .login-left p {
            font-size: 18px;
            line-height: 1.6;
            opacity: 0.9;
            margin-bottom: 20px;
        }
        
        .login-features {
            list-style: none;
            margin-top: 30px;
        }
        
        .login-features li {
            padding: 12px 0;
            display: flex;
            align-items: center;
            gap: 12px;
            font-size: 16px;
        }
        
        .login-features i {
            font-size: 20px;
            width: 30px;
        }
        
        .login-right {
            flex: 1;
            padding: 60px 40px;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }
        
        .login-right h2 {
            font-size: 28px;
            color: #2D3748;
            margin-bottom: 10px;
        }
        
        .login-right .subtitle {
            color: #718096;
            margin-bottom: 30px;
        }
        
        .form-group {
            margin-bottom: 25px;
        }
        
        .form-label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #2D3748;
            font-size: 14px;
        }
        
        .form-control {
            width: 100%;
            padding: 14px 16px;
            border: 2px solid #E2E8F0;
            border-radius: 10px;
            font-size: 15px;
            color: #2D3748;
            transition: all 0.3s;
        }
        
        .form-control:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }
        
        .input-icon {
            position: relative;
        }
        
        .input-icon i {
            position: absolute;
            left: 16px;
            top: 50%;
            transform: translateY(-50%);
            color: #A0AEC0;
            font-size: 18px;
        }
        
        .input-icon .form-control {
            padding-left: 48px;
        }
        
        .alert {
            padding: 12px 16px;
            border-radius: 10px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
            animation: slideIn 0.3s ease;
        }
        
        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateX(-20px);
            }
            to {
                opacity: 1;
                transform: translateX(0);
            }
        }
        
        .alert-danger {
            background: #FEE;
            color: #C53030;
            border-left: 4px solid #F56565;
        }
        
        .alert-success {
            background: #F0FFF4;
            color: #22543D;
            border-left: 4px solid #48BB78;
        }
        
        .btn-login {
            width: 100%;
            padding: 14px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            border-radius: 10px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            margin-top: 10px;
        }
        
        .btn-login:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(102, 126, 234, 0.3);
        }
        
        .forgot-password {
            text-align: center;
            margin-top: 20px;
        }
        
        .forgot-password a {
            color: #667eea;
            text-decoration: none;
            font-size: 14px;
        }
        
        .forgot-password a:hover {
            text-decoration: underline;
        }
        
        .register-section {
            text-align: center;
            margin-top: 20px;
            padding-top: 20px;
            border-top: 1px solid #E2E8F0;
        }
        
        .register-section p {
            color: #718096;
            margin-bottom: 10px;
            font-size: 14px;
        }
        
        .btn-register {
            display: inline-block;
            padding: 10px 24px;
            background: white;
            color: #667eea;
            border: 2px solid #667eea;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s;
            margin-top: 5px;
        }
        
        .btn-register:hover {
            background: #667eea;
            color: white;
            transform: translateY(-2px);
        }
        
        @media (max-width: 768px) {
            .login-container {
                flex-direction: column;
            }
            
            .login-left {
                padding: 40px 30px;
            }
            
            .login-right {
                padding: 40px 30px;
            }
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="login-left">
            <div class="login-logo">
                <i class="fas fa-gas-pump"></i>
                <h1>StationAdmin</h1>
            </div>
            <p>Plateforme complète de gestion de stations-service. Gérez vos stations, employés, ventes et bien plus encore.</p>
            <ul class="login-features">
                <li>
                    <i class="fas fa-check-circle"></i>
                    <span>Tableau de bord en temps réel</span>
                </li>
                <li>
                    <i class="fas fa-check-circle"></i>
                    <span>Gestion multi-stations</span>
                </li>
                <li>
                    <i class="fas fa-check-circle"></i>
                    <span>Suivi des ventes et statistiques</span>
                </li>
                <li>
                    <i class="fas fa-check-circle"></i>
                    <span>Carte interactive des stations</span>
                </li>
            </ul>
        </div>
        
        <div class="login-right">
            <h2>Bienvenue</h2>
            <p class="subtitle">Connectez-vous à votre compte</p>
            
            <?php if ($error): ?>
                <div class="alert alert-danger">
                    <i class="fas fa-exclamation-circle"></i>
                    <span><?php echo htmlspecialchars($error); ?></span>
                </div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i>
                    <span><?php echo htmlspecialchars($success); ?></span>
                </div>
            <?php endif; ?>
            
            <form method="POST" action="">
                <div class="form-group">
                    <label class="form-label">Email</label>
                    <div class="input-icon">
                        <i class="fas fa-envelope"></i>
                        <input type="email" name="email" class="form-control" placeholder="votre@email.com" required autocomplete="email">
                    </div>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Mot de passe</label>
                    <div class="input-icon">
                        <i class="fas fa-lock"></i>
                        <input type="password" name="password" class="form-control" placeholder="••••••••" required autocomplete="current-password">
                    </div>
                </div>
                
                <button type="submit" class="btn-login">
                    <i class="fas fa-sign-in-alt"></i> Se connecter
                </button>
                
                <div class="forgot-password">
                    <a href="forgot-password.php">
                        <i class="fas fa-key"></i> Mot de passe oublié ?
                    </a>
                </div>
                
                <div class="register-section">
                    <p>Vous n'avez pas encore de compte ?</p>
                    <a href="register.php" class="btn-register">
                        <i class="fas fa-user-plus"></i> Créer un compte
                    </a>
                </div>
            </form>
        </div>
    </div>
</body>
</html>