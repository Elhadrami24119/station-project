<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'gerant') {
    header('Location: ../login.php'); exit();
}
require_once __DIR__ . '/../config/database.php';
$id_station = $_SESSION['station_id'];

$message = '';
$messageType = '';

if (isset($_SESSION['add_success'])) {
    $message = $_SESSION['add_success'];
    $messageType = 'success';
    unset($_SESSION['add_success']);
} elseif (isset($_SESSION['add_error'])) {
    $message = $_SESSION['add_error'];
    $messageType = 'error';
    unset($_SESSION['add_error']);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $prenom = trim($_POST['prenom']);
    $nom = trim($_POST['nom']);
    $email = trim($_POST['email']);
    $telephone = trim($_POST['telephone']);
    $poste = trim($_POST['poste']);
    $salaire = $_POST['salaire'] ?? null;
    $date_embauche = $_POST['date_embauche'];
    $numero_badge = trim($_POST['numero_badge'] ?? '');
    $creer_compte = isset($_POST['creer_compte']);
    
    try {
        $pdo->beginTransaction();
        
        $id_user = null;
        if ($creer_compte && $email) {
            $password_default = 'password123';
            $password_hash = password_hash($password_default, PASSWORD_DEFAULT);
            
            $stmt = $pdo->prepare("INSERT INTO utilisateur (email, mot_de_passe, role) VALUES (?, ?, 'employe')");
            $stmt->execute([$email, $password_hash]);
            $id_user = $pdo->lastInsertId();
        }
        
        $stmt = $pdo->prepare("
            INSERT INTO employe_station 
            (id_station, id_user, prenom, nom, telephone, poste, salaire, date_embauche, numero_badge, statut)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'actif')
        ");
        $stmt->execute([
            $id_station,
            $id_user,
            $prenom,
            $nom,
            $telephone,
            $poste,
            $salaire,
            $date_embauche,
            $numero_badge ?: null
        ]);
        
        $pdo->commit();
        $_SESSION['add_success'] = "Employé ajouté avec succès" . ($creer_compte ? " (mot de passe : $password_default)" : "");
        header("Location: employes.php");
        exit();
        
    } catch (Exception $e) {
        $pdo->rollBack();
        $_SESSION['add_error'] = "Erreur : " . $e->getMessage();
        header("Location: ajouter_employe.php");
        exit();
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Ajouter Employé - Gérant</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px;
        }
        .container { max-width: 900px; margin: 0 auto; }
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
        .page-title h1 { font-size: 28px; color: #1E293B; display: flex; align-items: center; gap: 15px; }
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
        .btn-primary { background: linear-gradient(135deg, #2563EB, #7C3AED); color: white; }
        .btn-secondary { background: white; color: #2563EB; border: 2px solid #2563EB; }
        .alert {
            padding: 15px 20px;
            border-radius: 12px;
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .alert-success { background: #D1FAE5; color: #065F46; border: 1px solid #10B981; }
        .alert-error { background: #FEE2E2; color: #991B1B; border: 1px solid #EF4444; }
        .card {
            background: white;
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            margin-bottom: 25px;
        }
        .card-title {
            font-size: 20px;
            font-weight: 700;
            color: #1E293B;
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .form-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 20px;
        }
        .form-grid.full { grid-template-columns: 1fr; }
        .form-group {
            margin-bottom: 20px;
        }
        .form-group label {
            display: block;
            font-weight: 600;
            color: #1E293B;
            margin-bottom: 8px;
            font-size: 14px;
        }
        .required { color: #EF4444; }
        .form-control {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #E2E8F0;
            border-radius: 10px;
            font-size: 14px;
            font-family: inherit;
            transition: all 0.3s;
        }
        .form-control:focus {
            outline: none;
            border-color: #2563EB;
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.1);
        }
        .form-help {
            font-size: 12px;
            color: #64748B;
            margin-top: 5px;
        }
        .checkbox-group {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 15px;
            background: #F8FAFC;
            border-radius: 10px;
            margin-bottom: 20px;
        }
        .checkbox-group input[type="checkbox"] {
            width: 20px;
            height: 20px;
            cursor: pointer;
        }
        .checkbox-group label {
            margin: 0;
            cursor: pointer;
        }
        @media (max-width: 768px) {
            .form-grid { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <div class="page-title">
                <h1><i class="fas fa-user-plus"></i> Ajouter un Employé</h1>
            </div>
            <a href="employes.php" class="btn btn-secondary">
                <i class="fas fa-arrow-left"></i> Retour
            </a>
        </div>

        <?php if ($message): ?>
            <div class="alert alert-<?= $messageType ?>">
                <i class="fas fa-<?= $messageType === 'success' ? 'check-circle' : 'exclamation-circle' ?>"></i>
                <span><?= htmlspecialchars($message) ?></span>
            </div>
        <?php endif; ?>

        <form method="POST" action="">
            <div class="card">
                <div class="card-title">
                    <i class="fas fa-id-card"></i>
                    Informations Personnelles
                </div>
                <div class="form-grid">
                    <div class="form-group">
                        <label>Prénom <span class="required">*</span></label>
                        <input type="text" name="prenom" class="form-control" required placeholder="Ex: Mohamed">
                    </div>
                    <div class="form-group">
                        <label>Nom <span class="required">*</span></label>
                        <input type="text" name="nom" class="form-control" required placeholder="Ex: Ould Ahmed">
                    </div>
                </div>
                <div class="form-grid">
                    <div class="form-group">
                        <label>Email</label>
                        <input type="email" name="email" class="form-control" placeholder="employe@exemple.mr">
                        <div class="form-help">Requis si vous souhaitez créer un compte</div>
                    </div>
                    <div class="form-group">
                        <label>Téléphone</label>
                        <input type="tel" name="telephone" class="form-control" placeholder="+222 XX XX XX XX">
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-title">
                    <i class="fas fa-briefcase"></i>
                    Informations Professionnelles
                </div>
                <div class="form-grid">
                    <div class="form-group">
                        <label>Poste <span class="required">*</span></label>
                        <select name="poste" class="form-control" required>
                            <option value="">Sélectionner...</option>
                            <option value="Pompiste">Pompiste</option>
                            <option value="Caissier">Caissier</option>
                            <option value="Mécanicien">Mécanicien</option>
                            <option value="Laveur">Laveur</option>
                            <option value="Superviseur">Superviseur</option>
                            <option value="Agent Sécurité">Agent Sécurité</option>
                            <option value="Maintenance">Maintenance</option>
                            <option value="Autre">Autre</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Salaire Mensuel (MRU)</label>
                        <input type="number" name="salaire" class="form-control" min="0" step="100" placeholder="Ex: 25000">
                    </div>
                </div>
                <div class="form-grid">
                    <div class="form-group">
                        <label>Date d'Embauche <span class="required">*</span></label>
                        <input type="date" name="date_embauche" class="form-control" required value="<?= date('Y-m-d') ?>">
                    </div>
                    <div class="form-group">
                        <label>Numéro de Badge</label>
                        <input type="text" name="numero_badge" class="form-control" placeholder="Ex: B001">
                        <div class="form-help">Optionnel - pour système de pointage</div>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-title">
                    <i class="fas fa-user-lock"></i>
                    Compte Utilisateur
                </div>
                <div class="checkbox-group">
                    <input type="checkbox" name="creer_compte" id="creer_compte" onchange="toggleEmailRequired(this)">
                    <label for="creer_compte">
                        <strong>Créer un compte utilisateur pour cet employé</strong>
                        <div style="font-size: 12px; color: #64748B; margin-top: 3px;">
                            L'employé pourra se connecter avec son email et le mot de passe par défaut : <code>password123</code>
                        </div>
                    </label>
                </div>

                <div style="background: rgba(37, 99, 235, 0.05); border-left: 4px solid #2563EB; padding: 15px; border-radius: 10px;">
                    <strong style="color: #2563EB;"><i class="fas fa-info-circle"></i> Important :</strong>
                    <ul style="margin: 10px 0 0 20px; color: #64748B; font-size: 13px; line-height: 1.6;">
                        <li>Si vous créez un compte, l'email est obligatoire</li>
                        <li>Le mot de passe par défaut est : <strong>password123</strong></li>
                        <li>L'employé devra changer son mot de passe à la première connexion</li>
                        <li>Sans compte, l'employé apparaîtra uniquement dans la gestion interne</li>
                    </ul>
                </div>
            </div>

            <div style="display: flex; gap: 15px;">
                <button type="submit" class="btn btn-primary" style="flex: 1;">
                    <i class="fas fa-save"></i>
                    Enregistrer l'Employé
                </button>
                <a href="employes.php" class="btn btn-secondary">
                    <i class="fas fa-times"></i>
                    Annuler
                </a>
            </div>
        </form>
    </div>

    <script>
        function toggleEmailRequired(checkbox) {
            const emailInput = document.querySelector('input[name="email"]');
            if (checkbox.checked) {
                emailInput.required = true;
                emailInput.parentElement.querySelector('label').innerHTML = 'Email <span class="required">*</span>';
            } else {
                emailInput.required = false;
                emailInput.parentElement.querySelector('label').innerHTML = 'Email';
            }
        }
    </script>
</body>
</html>
