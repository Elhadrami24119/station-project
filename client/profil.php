<?php
session_start();

// Vérification de l'authentification et du rôle client
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'client') {
    header('Location: ../login.php');
    exit();
}

// Inclusion des fichiers de configuration
require_once '../config/database.php';
require_once '../includes/functions.php';
require_once 'includes/functions_client.php';

// Récupérer les informations du client
$stmt = $pdo->prepare("SELECT * FROM utilisateur WHERE id_user = ?");
$stmt->execute([$_SESSION['user_id']]);
$client = $stmt->fetch(PDO::FETCH_ASSOC);

// Traitement de la mise à jour
$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'update_info':
                try {
                    $updateStmt = $pdo->prepare("
                        UPDATE utilisateur 
                        SET prenom = ?, nom = ?, email = ?
                        WHERE id_user = ?
                    ");
                    $updateStmt->execute([
                        $_POST['prenom'],
                        $_POST['nom'],
                        $_POST['email'],
                        $_SESSION['user_id']
                    ]);
                    $message = "Informations mises à jour avec succès";
                    $messageType = "success";
                    
                    // Recharger les données
                    $stmt->execute([$_SESSION['user_id']]);
                    $client = $stmt->fetch(PDO::FETCH_ASSOC);
                } catch (PDOException $e) {
                    $message = "Erreur lors de la mise à jour";
                    $messageType = "danger";
                }
                break;

            case 'update_password':
                $oldPassword = $_POST['old_password'];
                $newPassword = $_POST['new_password'];
                $confirmPassword = $_POST['confirm_password'];

                if (password_verify($oldPassword, $client['password'])) {
                    if ($newPassword === $confirmPassword) {
                        $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
                        $updateStmt = $pdo->prepare("UPDATE utilisateur SET password = ? WHERE id_user = ?");
                        $updateStmt->execute([$hashedPassword, $_SESSION['user_id']]);
                        $message = "Mot de passe modifié avec succès";
                        $messageType = "success";
                    } else {
                        $message = "Les mots de passe ne correspondent pas";
                        $messageType = "danger";
                    }
                } else {
                    $message = "Ancien mot de passe incorrect";
                    $messageType = "danger";
                }
                break;
        }
    }
}

// Statistiques utilisateur
$statsAvis = $pdo->prepare("SELECT COUNT(*) as total, AVG(note) as moyenne FROM avis WHERE id_user = ?");
$statsAvis->execute([$_SESSION['user_id']]);
$stats = $statsAvis->fetch(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mon Profil - StationAdmin</title>
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Styles -->
    <link rel="stylesheet" href="assets/css/client_style.css">
    
    <style>
        .profile-header {
            background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%);
            border-radius: 20px;
            padding: 40px;
            margin-bottom: 30px;
            color: white;
            box-shadow: var(--shadow-lg);
            display: flex;
            align-items: center;
            gap: 30px;
        }

        .profile-avatar-large {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            background-color: rgba(255, 255, 255, 0.2);
            border: 5px solid white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 48px;
            font-weight: 900;
            flex-shrink: 0;
        }

        .profile-info h1 {
            font-size: 32px;
            font-weight: 900;
            margin-bottom: 10px;
        }

        .profile-info p {
            font-size: 18px;
            opacity: 0.95;
        }

        .profile-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background-color: var(--card-bg);
            padding: 20px;
            border-radius: 15px;
            box-shadow: var(--shadow);
            text-align: center;
        }

        .stat-icon {
            width: 60px;
            height: 60px;
            margin: 0 auto 15px;
            border-radius: 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 28px;
        }

        .stat-icon.purple { background: linear-gradient(135deg, var(--secondary), #764ba2); color: white; }
        .stat-icon.green { background: linear-gradient(135deg, var(--success), #38A169); color: white; }
        .stat-icon.blue { background: linear-gradient(135deg, var(--info), #3182ce); color: white; }

        .stat-value {
            font-size: 32px;
            font-weight: 700;
            color: var(--text-primary);
            margin-bottom: 5px;
        }

        .stat-label {
            font-size: 13px;
            color: var(--text-secondary);
            text-transform: uppercase;
        }

        .profile-content {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 30px;
        }

        .section-card {
            background-color: var(--card-bg);
            padding: 25px;
            border-radius: 15px;
            box-shadow: var(--shadow);
        }

        .section-title {
            font-size: 22px;
            font-weight: 700;
            color: var(--text-primary);
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: var(--text-primary);
            font-size: 14px;
        }

        .form-control {
            width: 100%;
            padding: 12px 15px;
            border: 1px solid var(--border-color);
            border-radius: 10px;
            font-size: 14px;
            color: var(--text-primary);
            background-color: var(--light);
            transition: all 0.3s ease;
            font-family: 'Segoe UI', sans-serif;
        }

        .form-control:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(74, 144, 226, 0.1);
        }

        .btn-update {
            width: 100%;
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            color: white;
            border: none;
            padding: 14px;
            border-radius: 10px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s ease;
            font-size: 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }

        .btn-update:hover {
            box-shadow: 0 5px 20px rgba(74, 144, 226, 0.4);
            transform: translateY(-2px);
        }

        .btn-danger {
            background: linear-gradient(135deg, var(--danger), #C53030);
        }

        .btn-danger:hover {
            box-shadow: 0 5px 20px rgba(245, 101, 101, 0.4);
        }

        .alert {
            padding: 15px 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .alert-success {
            background-color: #F0FFF4;
            color: #22543D;
            border-left: 4px solid var(--success);
        }

        .alert-danger {
            background-color: #FFF5F5;
            color: #742A2A;
            border-left: 4px solid var(--danger);
        }

        .preferences-grid {
            display: grid;
            gap: 15px;
        }

        .preference-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 15px;
            background-color: var(--light);
            border-radius: 10px;
        }

        .preference-label {
            font-weight: 600;
            color: var(--text-primary);
        }

        .toggle-switch {
            position: relative;
            width: 60px;
            height: 30px;
        }

        .toggle-switch input {
            display: none;
        }

        .toggle-slider {
            position: absolute;
            cursor: pointer;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background-color: var(--border-color);
            transition: 0.4s;
            border-radius: 30px;
        }

        .toggle-slider:before {
            position: absolute;
            content: "";
            height: 22px;
            width: 22px;
            left: 4px;
            bottom: 4px;
            background-color: white;
            transition: 0.4s;
            border-radius: 50%;
        }

        input:checked + .toggle-slider {
            background: linear-gradient(135deg, var(--primary), var(--secondary));
        }

        input:checked + .toggle-slider:before {
            transform: translateX(30px);
        }

        @media (max-width: 1200px) {
            .profile-content {
                grid-template-columns: 1fr;
            }

            .profile-header {
                flex-direction: column;
                text-align: center;
            }
        }
    </style>
</head>
<body>
    <!-- Header -->
    <?php include 'includes/header.php'; ?>
    
    <!-- Navigation -->
    <?php include 'includes/nav.php'; ?>
    
    <!-- Main Content -->
    <main class="main-content">
        <div class="container">
            <!-- Profile Header -->
            <div class="profile-header">
                <div class="profile-avatar-large">
                    <?= strtoupper(substr($client['prenom'], 0, 1) . substr($client['nom'], 0, 1)) ?>
                </div>
                <div class="profile-info">
                    <h1><?= htmlspecialchars($client['prenom'] . ' ' . $client['nom']) ?></h1>
                    <p><i class="fas fa-envelope"></i> <?= htmlspecialchars($client['email']) ?></p>
                    <p style="margin-top: 10px; opacity: 0.9;">
                        <i class="fas fa-calendar"></i> 
                        Membre depuis <?= date('F Y', strtotime($client['created_at'] ?? 'now')) ?>
                    </p>
                </div>
            </div>

            <?php if ($message): ?>
                <div class="alert alert-<?= $messageType ?>">
                    <i class="fas fa-<?= $messageType === 'success' ? 'check-circle' : 'exclamation-circle' ?>"></i>
                    <?= htmlspecialchars($message) ?>
                </div>
            <?php endif; ?>

            <!-- Stats -->
            <div class="profile-stats">
                <div class="stat-card">
                    <div class="stat-icon purple">
                        <i class="fas fa-comment"></i>
                    </div>
                    <div class="stat-value"><?= $stats['total'] ?></div>
                    <div class="stat-label">Avis Publiés</div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon green">
                        <i class="fas fa-star"></i>
                    </div>
                    <div class="stat-value"><?= $stats['total'] > 0 ? number_format($stats['moyenne'], 1) : '0.0' ?></div>
                    <div class="stat-label">Note Moyenne</div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon blue">
                        <i class="fas fa-heart"></i>
                    </div>
                    <div class="stat-value" id="favCount">0</div>
                    <div class="stat-label">Favoris</div>
                </div>
            </div>

            <!-- Content -->
            <div class="profile-content">
                <!-- Informations personnelles -->
                <div class="section-card">
                    <h2 class="section-title">
                        <i class="fas fa-user"></i>
                        Informations personnelles
                    </h2>

                    <form method="POST">
                        <input type="hidden" name="action" value="update_info">

                        <div class="form-group">
                            <label class="form-label">
                                <i class="fas fa-user"></i> Prénom
                            </label>
                            <input 
                                type="text" 
                                name="prenom" 
                                class="form-control" 
                                value="<?= htmlspecialchars($client['prenom']) ?>"
                                required
                            >
                        </div>

                        <div class="form-group">
                            <label class="form-label">
                                <i class="fas fa-user"></i> Nom
                            </label>
                            <input 
                                type="text" 
                                name="nom" 
                                class="form-control" 
                                value="<?= htmlspecialchars($client['nom']) ?>"
                                required
                            >
                        </div>

                        <div class="form-group">
                            <label class="form-label">
                                <i class="fas fa-envelope"></i> Email
                            </label>
                            <input 
                                type="email" 
                                name="email" 
                                class="form-control" 
                                value="<?= htmlspecialchars($client['email']) ?>"
                                required
                            >
                        </div>

                        <button type="submit" class="btn-update">
                            <i class="fas fa-save"></i>
                            Enregistrer les modifications
                        </button>
                    </form>
                </div>

                <!-- Changer le mot de passe -->
                <div class="section-card">
                    <h2 class="section-title">
                        <i class="fas fa-lock"></i>
                        Changer le mot de passe
                    </h2>

                    <form method="POST">
                        <input type="hidden" name="action" value="update_password">

                        <div class="form-group">
                            <label class="form-label">
                                <i class="fas fa-lock"></i> Ancien mot de passe
                            </label>
                            <input 
                                type="password" 
                                name="old_password" 
                                class="form-control" 
                                required
                            >
                        </div>

                        <div class="form-group">
                            <label class="form-label">
                                <i class="fas fa-lock"></i> Nouveau mot de passe
                            </label>
                            <input 
                                type="password" 
                                name="new_password" 
                                class="form-control" 
                                required
                            >
                        </div>

                        <div class="form-group">
                            <label class="form-label">
                                <i class="fas fa-lock"></i> Confirmer le mot de passe
                            </label>
                            <input 
                                type="password" 
                                name="confirm_password" 
                                class="form-control" 
                                required
                            >
                        </div>

                        <button type="submit" class="btn-update">
                            <i class="fas fa-key"></i>
                            Changer le mot de passe
                        </button>
                    </form>
                </div>

                <!-- Préférences -->
                <div class="section-card">
                    <h2 class="section-title">
                        <i class="fas fa-cog"></i>
                        Préférences
                    </h2>

                    <div class="preferences-grid">
                        <div class="preference-item">
                            <span class="preference-label">Notifications par email</span>
                            <label class="toggle-switch">
                                <input type="checkbox" checked>
                                <span class="toggle-slider"></span>
                            </label>
                        </div>

                        <div class="preference-item">
                            <span class="preference-label">Recevoir les promotions</span>
                            <label class="toggle-switch">
                                <input type="checkbox">
                                <span class="toggle-slider"></span>
                            </label>
                        </div>

                        <div class="preference-item">
                            <span class="preference-label">Affichage compact</span>
                            <label class="toggle-switch">
                                <input type="checkbox">
                                <span class="toggle-slider"></span>
                            </label>
                        </div>
                    </div>
                </div>

                <!-- Actions du compte -->
                <div class="section-card">
                    <h2 class="section-title">
                        <i class="fas fa-exclamation-triangle"></i>
                        Zone de danger
                    </h2>

                    <p style="color: var(--text-secondary); margin-bottom: 20px;">
                        Actions irréversibles sur votre compte
                    </p>

                    <button class="btn-update btn-danger" onclick="alert('Fonctionnalité bientôt disponible')">
                        <i class="fas fa-trash"></i>
                        Supprimer mon compte
                    </button>
                </div>
            </div>
        </div>
    </main>

    <!-- Footer -->
    <?php include 'includes/footer.php'; ?>

    <!-- Scripts -->
    <script src="assets/js/client_app.js"></script>
    <script>
        // Afficher le nombre de favoris
        const favoris = JSON.parse(localStorage.getItem('favoris') || '[]');
        document.getElementById('favCount').textContent = favoris.length;
    </script>
</body>
</html>
