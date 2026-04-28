<?php
session_start();

// Vérification de l'authentification et du rôle gérant
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'gerant') {
    header('Location: ../login.php');
    exit();
}

require_once __DIR__ . '/../config/database.php';

$id_user = $_SESSION['user_id'];
$message = '';
$error = '';

// Traitement du formulaire de modification
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $nom = trim($_POST['nom']);
        $prenom = trim($_POST['prenom']);
        $email = trim($_POST['email']);
        $telephone = trim($_POST['telephone'] ?? '');
        $adresse = trim($_POST['adresse'] ?? '');
        
        // Validation
        if (empty($nom) || empty($prenom) || empty($email)) {
            throw new Exception('Le nom, prénom et email sont obligatoires');
        }
        
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new Exception('Email invalide');
        }
        
        // Vérifier si l'email existe déjà (sauf pour l'utilisateur actuel)
        $stmt = $db->prepare("SELECT id_user FROM utilisateur WHERE email = ? AND id_user != ?");
        $stmt->execute([$email, $id_user]);
        if ($stmt->fetch()) {
            throw new Exception('Cet email est déjà utilisé par un autre utilisateur');
        }
        
        // Mise à jour du profil
        $stmt = $db->prepare("
            UPDATE utilisateur 
            SET nom = ?, prenom = ?, email = ?, telephone = ?, adresse = ?
            WHERE id_user = ?
        ");
        $stmt->execute([$nom, $prenom, $email, $telephone, $adresse, $id_user]);
        
        // Mise à jour du mot de passe si fourni
        if (!empty($_POST['nouveau_password'])) {
            $ancien_password = $_POST['ancien_password'];
            $nouveau_password = $_POST['nouveau_password'];
            $confirm_password = $_POST['confirm_password'];
            
            if (strlen($nouveau_password) < 6) {
                throw new Exception('Le nouveau mot de passe doit contenir au moins 6 caractères');
            }
            
            if ($nouveau_password !== $confirm_password) {
                throw new Exception('Les mots de passe ne correspondent pas');
            }
            
            // Vérifier l'ancien mot de passe
            $stmt = $db->prepare("SELECT password FROM utilisateur WHERE id_user = ?");
            $stmt->execute([$id_user]);
            $user = $stmt->fetch();
            
            if (!password_verify($ancien_password, $user['password'])) {
                throw new Exception('L\'ancien mot de passe est incorrect');
            }
            
            // Mettre à jour le mot de passe
            $hashed_password = password_hash($nouveau_password, PASSWORD_DEFAULT);
            $stmt = $db->prepare("UPDATE utilisateur SET password = ? WHERE id_user = ?");
            $stmt->execute([$hashed_password, $id_user]);
        }
        
        // Mettre à jour la session
        $_SESSION['user_name'] = $prenom . ' ' . $nom;
        
        $message = 'Profil mis à jour avec succès !';
        
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

// Récupérer les informations du gérant
$stmt = $db->prepare("SELECT * FROM utilisateur WHERE id_user = ?");
$stmt->execute([$id_user]);
$gerant = $stmt->fetch(PDO::FETCH_ASSOC);

// Récupérer la station affectée
$stmt = $db->prepare("
    SELECT s.*, e.nom_entreprise 
    FROM station s
    LEFT JOIN entreprise e ON s.id_entreprise = e.id_entreprise
    WHERE s.id_gerant = ?
");
$stmt->execute([$id_user]);
$station = $stmt->fetch(PDO::FETCH_ASSOC);

// Statistiques de l'utilisateur
$stats = [
    'jours_actif' => 0,
    'derniere_connexion' => date('Y-m-d H:i:s'),
    'total_actions' => 0
];

// Calculer depuis la date de création (approximatif)
try {
    $stmt = $db->prepare("SELECT DATE(date_creation) as date_inscription FROM utilisateur WHERE id_user = ?");
    $stmt->execute([$id_user]);
    $result = $stmt->fetch();
    if ($result && $result['date_inscription']) {
        $date_inscription = new DateTime($result['date_inscription']);
        $aujourd_hui = new DateTime();
        $stats['jours_actif'] = $aujourd_hui->diff($date_inscription)->days;
    }
} catch (Exception $e) {
    // Colonne date_creation n'existe pas
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mon Profil - Gérant</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        :root {
            --primary: #2563EB;
            --secondary: #7C3AED;
            --success: #10B981;
            --warning: #F59E0B;
            --danger: #EF4444;
            --dark: #1E293B;
            --light: #F1F5F9;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
        }

        .header {
            background: white;
            border-radius: 15px;
            padding: 25px 30px;
            margin-bottom: 30px;
            box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .page-title h1 {
            font-size: 28px;
            color: var(--dark);
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .btn {
            padding: 12px 24px;
            border-radius: 10px;
            border: none;
            font-weight: 600;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            text-decoration: none;
            transition: all 0.3s;
        }

        .btn-primary {
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            color: white;
        }

        .btn-secondary {
            background: white;
            color: var(--primary);
            border: 2px solid var(--primary);
        }

        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
        }

        .profile-grid {
            display: grid;
            grid-template-columns: 350px 1fr;
            gap: 30px;
            margin-bottom: 30px;
        }

        .profile-sidebar {
            background: white;
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            text-align: center;
        }

        .profile-avatar {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 48px;
            font-weight: 800;
            margin: 0 auto 20px;
            box-shadow: 0 8px 16px rgba(0, 0, 0, 0.1);
        }

        .profile-name {
            font-size: 24px;
            font-weight: 700;
            color: var(--dark);
            margin-bottom: 5px;
        }

        .profile-role {
            display: inline-block;
            padding: 6px 16px;
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            color: white;
            border-radius: 20px;
            font-size: 13px;
            font-weight: 600;
            margin-bottom: 20px;
        }

        .profile-stats {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 15px;
            margin-top: 25px;
        }

        .stat-item {
            background: var(--light);
            padding: 15px;
            border-radius: 10px;
        }

        .stat-value {
            font-size: 24px;
            font-weight: 800;
            color: var(--primary);
            margin-bottom: 5px;
        }

        .stat-label {
            font-size: 12px;
            color: #64748B;
            text-transform: uppercase;
            font-weight: 600;
        }

        .profile-info {
            background: white;
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }

        .section-title {
            font-size: 20px;
            font-weight: 700;
            color: var(--dark);
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .alert {
            padding: 15px 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 12px;
            font-weight: 500;
        }

        .alert-success {
            background: rgba(16, 185, 129, 0.1);
            color: #059669;
            border-left: 4px solid #10B981;
        }

        .alert-error {
            background: rgba(239, 68, 68, 0.1);
            color: #DC2626;
            border-left: 4px solid #EF4444;
        }

        .form-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 20px;
            margin-bottom: 25px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group.full-width {
            grid-column: 1 / -1;
        }

        .form-label {
            display: block;
            font-weight: 600;
            color: var(--dark);
            margin-bottom: 8px;
            font-size: 14px;
        }

        .form-control {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #E2E8F0;
            border-radius: 8px;
            font-size: 14px;
            transition: all 0.3s;
            font-family: 'Inter', sans-serif;
        }

        .form-control:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.1);
        }

        textarea.form-control {
            resize: vertical;
            min-height: 100px;
        }

        .form-actions {
            display: flex;
            gap: 15px;
            justify-content: flex-end;
            padding-top: 20px;
            border-top: 2px solid var(--light);
        }

        .info-card {
            background: var(--light);
            padding: 20px;
            border-radius: 10px;
            margin-top: 25px;
        }

        .info-item {
            display: flex;
            align-items: center;
            gap: 15px;
            padding: 12px 0;
            border-bottom: 1px solid #E2E8F0;
        }

        .info-item:last-child {
            border-bottom: none;
        }

        .info-icon {
            width: 40px;
            height: 40px;
            background: white;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--primary);
            font-size: 18px;
        }

        .info-content {
            flex: 1;
        }

        .info-label {
            font-size: 12px;
            color: #64748B;
            font-weight: 600;
            text-transform: uppercase;
        }

        .info-value {
            font-size: 16px;
            color: var(--dark);
            font-weight: 600;
            margin-top: 2px;
        }

        .section-divider {
            height: 2px;
            background: var(--light);
            margin: 30px 0;
        }

        @media (max-width: 968px) {
            .profile-grid {
                grid-template-columns: 1fr;
            }

            .form-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Header -->
        <div class="header">
            <div class="page-title">
                <h1>
                    <i class="fas fa-user-circle"></i>
                    Mon Profil
                </h1>
            </div>
            <a href="index.php" class="btn btn-secondary">
                <i class="fas fa-arrow-left"></i>
                Retour au Dashboard
            </a>
        </div>

        <!-- Messages -->
        <?php if ($message): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i>
                <?= htmlspecialchars($message) ?>
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="alert alert-error">
                <i class="fas fa-exclamation-circle"></i>
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <!-- Profil Grid -->
        <div class="profile-grid">
            <!-- Sidebar -->
            <div class="profile-sidebar">
                <div class="profile-avatar">
                    <?= strtoupper(substr($gerant['prenom'], 0, 1) . substr($gerant['nom'], 0, 1)) ?>
                </div>
                <div class="profile-name">
                    <?= htmlspecialchars($gerant['prenom'] . ' ' . $gerant['nom']) ?>
                </div>
                <span class="profile-role">
                    <i class="fas fa-user-tie"></i> Gérant
                </span>

                <div class="profile-stats">
                    <div class="stat-item">
                        <div class="stat-value"><?= $stats['jours_actif'] ?></div>
                        <div class="stat-label">Jours actif</div>
                    </div>
                    <div class="stat-item">
                        <div class="stat-value"><?= $station ? '1' : '0' ?></div>
                        <div class="stat-label">Station</div>
                    </div>
                </div>

                <?php if ($station): ?>
                <div class="info-card">
                    <div class="info-item">
                        <div class="info-icon">
                            <i class="fas fa-gas-pump"></i>
                        </div>
                        <div class="info-content">
                            <div class="info-label">Station</div>
                            <div class="info-value"><?= htmlspecialchars($station['nom_station']) ?></div>
                        </div>
                    </div>
                    <div class="info-item">
                        <div class="info-icon">
                            <i class="fas fa-map-marker-alt"></i>
                        </div>
                        <div class="info-content">
                            <div class="info-label">Localisation</div>
                            <div class="info-value"><?= htmlspecialchars($station['localisation']) ?></div>
                        </div>
                    </div>
                    <?php if ($station['nom_entreprise']): ?>
                    <div class="info-item">
                        <div class="info-icon">
                            <i class="fas fa-building"></i>
                        </div>
                        <div class="info-content">
                            <div class="info-label">Entreprise</div>
                            <div class="info-value"><?= htmlspecialchars($station['nom_entreprise']) ?></div>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
                <?php endif; ?>
            </div>

            <!-- Formulaire -->
            <div class="profile-info">
                <form method="POST" action="">
                    <div class="section-title">
                        <i class="fas fa-user-edit"></i>
                        Informations personnelles
                    </div>

                    <div class="form-grid">
                        <div class="form-group">
                            <label class="form-label">Prénom *</label>
                            <input type="text" name="prenom" class="form-control" 
                                   value="<?= htmlspecialchars($gerant['prenom']) ?>" required>
                        </div>

                        <div class="form-group">
                            <label class="form-label">Nom *</label>
                            <input type="text" name="nom" class="form-control" 
                                   value="<?= htmlspecialchars($gerant['nom']) ?>" required>
                        </div>

                        <div class="form-group">
                            <label class="form-label">Email *</label>
                            <input type="email" name="email" class="form-control" 
                                   value="<?= htmlspecialchars($gerant['email']) ?>" required>
                        </div>

                        <div class="form-group">
                            <label class="form-label">Téléphone</label>
                            <input type="tel" name="telephone" class="form-control" 
                                   value="<?= htmlspecialchars($gerant['telephone'] ?? '') ?>">
                        </div>

                        <div class="form-group full-width">
                            <label class="form-label">Adresse</label>
                            <textarea name="adresse" class="form-control"><?= htmlspecialchars($gerant['adresse'] ?? '') ?></textarea>
                        </div>
                    </div>

                    <div class="section-divider"></div>

                    <div class="section-title">
                        <i class="fas fa-lock"></i>
                        Changer le mot de passe
                    </div>

                    <div class="form-grid">
                        <div class="form-group">
                            <label class="form-label">Ancien mot de passe</label>
                            <input type="password" name="ancien_password" class="form-control">
                        </div>

                        <div class="form-group">
                            <label class="form-label">Nouveau mot de passe</label>
                            <input type="password" name="nouveau_password" class="form-control" minlength="6">
                            <small style="color: #64748B; font-size: 12px;">Minimum 6 caractères</small>
                        </div>

                        <div class="form-group full-width">
                            <label class="form-label">Confirmer le nouveau mot de passe</label>
                            <input type="password" name="confirm_password" class="form-control" minlength="6">
                        </div>
                    </div>

                    <div class="form-actions">
                        <a href="index.php" class="btn btn-secondary">
                            <i class="fas fa-times"></i>
                            Annuler
                        </a>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i>
                            Enregistrer les modifications
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</body>
</html>
