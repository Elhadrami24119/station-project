<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'gerant') {
    header('Location: ../login.php'); exit();
}
require_once __DIR__ . '/../config/database.php';
$id_station = $_SESSION['station_id'];

// MESSAGE: Cette page nécessite une bibliothèque de calendrier JavaScript
// Pour une implémentation complète, utiliser FullCalendar.js
// Ci-dessous : version simplifiée avec liste

// Filtre employé
$employe_filtre = $_GET['employe'] ?? '';

// Récupérer plannings semaine courante
$stmt = $pdo->prepare("
    SELECT p.*, 
           e.prenom, 
           e.nom, 
           e.poste
    FROM planning p
    JOIN employe_station e ON p.id_employe = e.id_employe
    WHERE e.id_station = ?
    " . ($employe_filtre ? "AND p.id_employe = ?" : "") . "
    AND WEEK(p.date_debut) = WEEK(CURDATE())
    AND YEAR(p.date_debut) = YEAR(CURDATE())
    ORDER BY p.date_debut, p.heure_debut
");
$params = [$id_station];
if ($employe_filtre) $params[] = $employe_filtre;
$stmt->execute($params);
$plannings = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Liste employés
$stmt = $pdo->prepare("SELECT id_employe, prenom, nom, poste FROM employe_station WHERE id_station = ? AND statut = 'actif' ORDER BY nom");
$stmt->execute([$id_station]);
$employes = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Planning Équipe - Gérant</title>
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
        .container { max-width: 1400px; margin: 0 auto; }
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
        .btn-primary {
            background: linear-gradient(135deg, #2563EB, #7C3AED);
            color: white;
        }
        .btn-secondary {
            background: white;
            color: #2563EB;
            border: 2px solid #2563EB;
        }
        .card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            margin-bottom: 25px;
        }
        .card-title {
            font-size: 20px;
            font-weight: 700;
            color: #1E293B;
            margin-bottom: 20px;
        }
        .planning-item {
            border: 1px solid #E2E8F0;
            border-left: 4px solid #2563EB;
            padding: 15px;
            border-radius: 10px;
            margin-bottom: 10px;
        }
        .planning-header {
            display: flex;
            justify-content: space-between;
            align-items: start;
            margin-bottom: 10px;
        }
        .planning-name {
            font-weight: 700;
            color: #1E293B;
        }
        .planning-details {
            font-size: 14px;
            color: #64748B;
        }
        .form-control {
            width: 100%;
            padding: 10px 15px;
            border: 2px solid #E2E8F0;
            border-radius: 8px;
            font-size: 14px;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <div class="page-title">
                <h1><i class="fas fa-calendar"></i> Planning Équipe</h1>
            </div>
            <div style="display: flex; gap: 10px;">
                <a href="employes.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Retour
                </a>
                <button class="btn btn-primary" onclick="alert('Fonctionnalité à implémenter')">
                    <i class="fas fa-plus"></i> Nouveau Planning
                </button>
            </div>
        </div>

        <div class="card">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                <div class="card-title">
                    <i class="fas fa-calendar-week"></i> Planning Semaine <?= date('W') ?>
                </div>
                <select class="form-control" style="width: 300px;" onchange="location.href='?employe='+this.value">
                    <option value="">Tous les employés</option>
                    <?php foreach ($employes as $emp): ?>
                        <option value="<?= $emp['id_employe'] ?>" <?= $employe_filtre == $emp['id_employe'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($emp['prenom'] . ' ' . $emp['nom']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <?php if (empty($plannings)): ?>
                <div style="text-align: center; padding: 60px; color: #94A3B8;">
                    <i class="fas fa-calendar-times" style="font-size: 64px; margin-bottom: 20px; opacity: 0.3;"></i>
                    <p>Aucun planning cette semaine</p>
                </div>
            <?php else: ?>
                <?php
                $jours = ['Dimanche', 'Lundi', 'Mardi', 'Mercredi', 'Jeudi', 'Vendredi', 'Samedi'];
                foreach ($plannings as $plan):
                ?>
                    <div class="planning-item">
                        <div class="planning-header">
                            <div>
                                <div class="planning-name">
                                    <?= htmlspecialchars($plan['prenom'] . ' ' . $plan['nom']) ?>
                                </div>
                                <div class="planning-details">
                                    <?= htmlspecialchars($plan['poste']) ?>
                                </div>
                            </div>
                            <div style="text-align: right;">
                                <div style="font-weight: 700; color: #2563EB;">
                                    <?= $jours[date('w', strtotime($plan['date_debut']))] ?> <?= date('d/m', strtotime($plan['date_debut'])) ?>
                                </div>
                                <div class="planning-details">
                                    <i class="fas fa-clock"></i>
                                    <?= date('H:i', strtotime($plan['heure_debut'])) ?> - <?= date('H:i', strtotime($plan['heure_fin'])) ?>
                                </div>
                            </div>
                        </div>
                        <?php if ($plan['poste_assigne']): ?>
                            <div class="planning-details">
                                <i class="fas fa-map-marker-alt"></i>
                                <?= htmlspecialchars($plan['poste_assigne']) ?>
                            </div>
                        <?php endif; ?>
                        <?php if ($plan['notes']): ?>
                            <div class="planning-details" style="margin-top: 8px;">
                                <i class="fas fa-sticky-note"></i>
                                <?= htmlspecialchars($plan['notes']) ?>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <div style="background: rgba(37, 99, 235, 0.05); border-left: 4px solid #2563EB; padding: 15px; border-radius: 10px; color: #1E293B;">
            <strong><i class="fas fa-info-circle"></i> Note :</strong> Pour une interface de planning complète avec calendrier visuel,
            drag & drop et gestion des conflits, l'implémentation de FullCalendar.js est recommandée.
        </div>
    </div>
</body>
</html>
