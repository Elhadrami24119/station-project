<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'gerant') {
    header('Location: ../login.php'); exit();
}
require_once __DIR__ . '/../config/database.php';
$id_station = $_SESSION['station_id'];

// Récupérer infos station
$stmt = $pdo->prepare("
    SELECT s.*, e.nom_entreprise
    FROM station s
    JOIN entreprise e ON s.id_entreprise = e.id_entreprise
    WHERE s.id_station = ?
");
$stmt->execute([$id_station]);
$station = $stmt->fetch(PDO::FETCH_ASSOC);

$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nom_station = trim($_POST['nom_station']);
    $adresse = trim($_POST['adresse']);
    $telephone = trim($_POST['telephone']);
    $email = trim($_POST['email']);
    $horaire_ouverture = $_POST['horaire_ouverture'] ?? null;
    $horaire_fermeture = $_POST['horaire_fermeture'] ?? null;
    $description = trim($_POST['description']);
    
    try {
        $stmt = $pdo->prepare("
            UPDATE station 
            SET nom_station = ?,
                adresse = ?,
                telephone = ?,
                email = ?,
                horaire_ouverture = ?,
                horaire_fermeture = ?,
                description = ?
            WHERE id_station = ?
        ");
        $stmt->execute([
            $nom_station,
            $adresse,
            $telephone,
            $email,
            $horaire_ouverture,
            $horaire_fermeture,
            $description,
            $id_station
        ]);
        
        $message = "Informations mises à jour avec succès";
        $messageType = 'success';
        
        // Recharger données
        $stmt = $pdo->prepare("SELECT s.*, e.nom_entreprise FROM station s JOIN entreprise e ON s.id_entreprise = e.id_entreprise WHERE s.id_station = ?");
        $stmt->execute([$id_station]);
        $station = $stmt->fetch(PDO::FETCH_ASSOC);
        
    } catch (Exception $e) {
        $message = "Erreur : " . $e->getMessage();
        $messageType = 'error';
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Infos Station - Gérant</title>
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
        .container { max-width: 1000px; margin: 0 auto; }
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
        .page-title h1 { font-size: 28px; color: #1E293B; }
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
        .btn-secondary { background: white; color: #2563EB; border: 2px solid #2563EB; }
        .btn-primary { background: linear-gradient(135deg, #2563EB, #7C3AED); color: white; }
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
        .card-title { font-size: 20px; font-weight: 700; color: #1E293B; margin-bottom: 20px; }
        .form-group { margin-bottom: 20px; }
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
        textarea.form-control { min-height: 120px; resize: vertical; }
        .info-box {
            background: #F8FAFC;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 20px;
        }
        .info-item {
            display: flex;
            justify-content: space-between;
            padding: 10px 0;
            border-bottom: 1px solid #E2E8F0;
        }
        .info-item:last-child { border-bottom: none; }
        .info-label { color: #64748B; font-weight: 600; }
        .info-value { color: #1E293B; font-weight: 600; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <div class="page-title">
                <h1><i class="fas fa-gas-pump"></i> Informations Station</h1>
            </div>
            <a href="index.php" class="btn btn-secondary">
                <i class="fas fa-arrow-left"></i> Retour
            </a>
        </div>

        <?php if ($message): ?>
            <div class="alert alert-<?= $messageType ?>">
                <i class="fas fa-<?= $messageType === 'success' ? 'check-circle' : 'exclamation-circle' ?>"></i>
                <span><?= htmlspecialchars($message) ?></span>
            </div>
        <?php endif; ?>

        <div class="card">
            <div class="card-title"><i class="fas fa-building"></i> Informations Générales</div>
            <div class="info-box">
                <div class="info-item">
                    <span class="info-label">Entreprise</span>
                    <span class="info-value"><?= htmlspecialchars($station['nom_entreprise']) ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">ID Station</span>
                    <span class="info-value">#<?= $station['id_station'] ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">Statut</span>
                    <span class="info-value" style="color: #10B981;">
                        <i class="fas fa-check-circle"></i> <?= ucfirst($station['statut'] ?? 'active') ?>
                    </span>
                </div>
            </div>
        </div>

        <form method="POST" action="">
            <div class="card">
                <div class="card-title"><i class="fas fa-edit"></i> Modifier les Informations</div>

                <div class="form-group">
                    <label>Nom de la Station <span class="required">*</span></label>
                    <input type="text" name="nom_station" class="form-control" required
                           value="<?= htmlspecialchars($station['nom_station']) ?>">
                </div>

                <div class="form-group">
                    <label>Adresse <span class="required">*</span></label>
                    <input type="text" name="adresse" class="form-control" required
                           value="<?= htmlspecialchars($station['adresse'] ?? $station['localisation']) ?>">
                </div>

                <div style="display: grid; grid-template-columns: repeat(2, 1fr); gap: 20px;">
                    <div class="form-group">
                        <label>Téléphone</label>
                        <input type="tel" name="telephone" class="form-control"
                               value="<?= htmlspecialchars($station['telephone'] ?? '') ?>"
                               placeholder="+222 XX XX XX XX">
                    </div>
                    <div class="form-group">
                        <label>Email</label>
                        <input type="email" name="email" class="form-control"
                               value="<?= htmlspecialchars($station['email'] ?? '') ?>"
                               placeholder="station@exemple.mr">
                    </div>
                </div>

                <div style="display: grid; grid-template-columns: repeat(2, 1fr); gap: 20px;">
                    <div class="form-group">
                        <label>Heure Ouverture</label>
                        <input type="time" name="horaire_ouverture" class="form-control"
                               value="<?= $station['horaire_ouverture'] ?? '06:00' ?>">
                    </div>
                    <div class="form-group">
                        <label>Heure Fermeture</label>
                        <input type="time" name="horaire_fermeture" class="form-control"
                               value="<?= $station['horaire_fermeture'] ?? '22:00' ?>">
                    </div>
                </div>

                <div class="form-group">
                    <label>Description</label>
                    <textarea name="description" class="form-control"
                              placeholder="Description de la station, services disponibles..."><?= htmlspecialchars($station['description'] ?? '') ?></textarea>
                </div>

                <button type="submit" class="btn btn-primary" style="width: 100%;">
                    <i class="fas fa-save"></i>
                    Enregistrer les Modifications
                </button>
            </div>
        </form>

        <div class="card">
            <div class="card-title"><i class="fas fa-image"></i> Photos de la Station</div>
            <div style="background: rgba(37, 99, 235, 0.05); border-left: 4px solid #2563EB; padding: 20px; border-radius: 10px;">
                <strong style="color: #2563EB;"><i class="fas fa-info-circle"></i> Fonctionnalité à implémenter :</strong>
                <ul style="margin: 15px 0 0 20px; color: #64748B; font-size: 14px; line-height: 1.8;">
                    <li>Upload de photos (façade, pompes, magasin, etc.)</li>
                    <li>Galerie d'images avec gestion (ajouter, supprimer, définir photo principale)</li>
                    <li>Stockage dans <code>/uploads/stations/{id_station}/</code></li>
                    <li>Table <code>photo_station</code> pour référencer les images</li>
                </ul>
            </div>
        </div>

        <div class="card">
            <div class="card-title"><i class="fas fa-cog"></i> Services Disponibles</div>
            <div style="background: rgba(37, 99, 235, 0.05); border-left: 4px solid #2563EB; padding: 20px; border-radius: 10px;">
                <strong style="color: #2563EB;"><i class="fas fa-info-circle"></i> Fonctionnalité à implémenter :</strong>
                <ul style="margin: 15px 0 0 20px; color: #64748B; font-size: 14px; line-height: 1.8;">
                    <li>Liste des services (lavage, vidange, boutique, café, etc.)</li>
                    <li>Activer/Désactiver chaque service</li>
                    <li>Prix et description de chaque service</li>
                    <li>Table <code>service_station</code> déjà créée</li>
                </ul>
            </div>
        </div>
    </div>
</body>
</html>
