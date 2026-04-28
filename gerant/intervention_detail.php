<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'gerant') {
    header('Location: ../login.php'); exit();
}
require_once __DIR__ . '/../config/database.php';
$id_station = $_SESSION['station_id'];
$id_intervention = $_GET['id'] ?? null;

if (!$id_intervention) {
    header('Location: interventions.php'); exit();
}

// Récupérer intervention
$stmt = $pdo->prepare("
    SELECT i.*, 
           u1.nom as declarant_nom, u1.prenom as declarant_prenom, u1.email as declarant_email,
           u2.nom as valideur_nom, u2.prenom as valideur_prenom
    FROM intervention i
    LEFT JOIN utilisateur u1 ON i.declare_par = u1.id_user
    LEFT JOIN utilisateur u2 ON i.valide_par = u2.id_user
    WHERE i.id_intervention = ? AND i.id_station = ?
");
$stmt->execute([$id_intervention, $id_station]);
$inter = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$inter) {
    header('Location: interventions.php'); exit();
}

// Calcul durée
$duree_jours = null;
if ($inter['date_debut'] && $inter['date_fin']) {
    $debut = new DateTime($inter['date_debut']);
    $fin = new DateTime($inter['date_fin']);
    $duree_jours = $debut->diff($fin)->days;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Détails Intervention - Gérant</title>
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
        .container { max-width: 1200px; margin: 0 auto; }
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
        .btn-success { background: #10B981; color: white; }
        .btn-danger { background: #EF4444; color: white; }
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
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .badge {
            padding: 8px 16px;
            border-radius: 20px;
            font-size: 13px;
            font-weight: 700;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            margin-right: 10px;
        }
        .badge.urgente { background: rgba(239, 68, 68, 0.1); color: #EF4444; }
        .badge.haute { background: rgba(245, 158, 11, 0.1); color: #F59E0B; }
        .badge.normale { background: rgba(37, 99, 235, 0.1); color: #2563EB; }
        .badge.en_attente { background: rgba(245, 158, 11, 0.1); color: #F59E0B; }
        .badge.validee { background: rgba(59, 130, 246, 0.1); color: #3B82F6; }
        .badge.en_cours { background: rgba(37, 99, 235, 0.1); color: #2563EB; }
        .badge.terminee { background: rgba(16, 185, 129, 0.1); color: #10B981; }
        .info-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 20px;
        }
        .info-item {
            padding: 15px;
            background: #F8FAFC;
            border-radius: 10px;
        }
        .info-label {
            font-size: 12px;
            color: #64748B;
            margin-bottom: 5px;
            text-transform: uppercase;
            font-weight: 600;
        }
        .info-value {
            font-size: 16px;
            color: #1E293B;
            font-weight: 600;
        }
        .timeline {
            position: relative;
            padding-left: 30px;
        }
        .timeline::before {
            content: '';
            position: absolute;
            left: 8px;
            top: 0;
            bottom: 0;
            width: 2px;
            background: #E2E8F0;
        }
        .timeline-item {
            position: relative;
            margin-bottom: 20px;
        }
        .timeline-item::before {
            content: '';
            position: absolute;
            left: -26px;
            top: 0;
            width: 16px;
            height: 16px;
            border-radius: 50%;
            background: #2563EB;
            border: 3px solid white;
        }
        .timeline-title {
            font-weight: 700;
            color: #1E293B;
            margin-bottom: 5px;
        }
        .timeline-date {
            font-size: 13px;
            color: #64748B;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <div class="page-title">
                <h1><i class="fas fa-tools"></i> Détails Intervention #<?= $inter['id_intervention'] ?></h1>
            </div>
            <div style="display: flex; gap: 10px;">
                <a href="interventions.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Retour
                </a>
                <?php if ($inter['statut'] == 'en_attente'): ?>
                    <a href="valider_intervention.php?id=<?= $id_intervention ?>" class="btn btn-success">
                        <i class="fas fa-check"></i> Valider
                    </a>
                <?php endif; ?>
            </div>
        </div>

        <div class="card">
            <div style="display: flex; justify-content: space-between; align-items: start; margin-bottom: 20px;">
                <div>
                    <h2 style="font-size: 24px; color: #1E293B; margin-bottom: 10px;">
                        <?= htmlspecialchars($inter['equipement']) ?>
                    </h2>
                    <div style="font-size: 16px; color: #64748B;">
                        <i class="fas fa-wrench"></i>
                        <?= ucfirst($inter['type_intervention']) ?>
                    </div>
                </div>
                <div>
                    <span class="badge <?= $inter['priorite'] ?>">
                        <i class="fas fa-flag"></i>
                        <?= ucfirst($inter['priorite']) ?>
                    </span>
                    <span class="badge <?= $inter['statut'] ?>">
                        <?= ucfirst(str_replace('_', ' ', $inter['statut'])) ?>
                    </span>
                </div>
            </div>

            <div style="background: #F8FAFC; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                <div style="font-weight: 600; color: #1E293B; margin-bottom: 10px;">Description :</div>
                <div style="color: #64748B; line-height: 1.6;">
                    <?= nl2br(htmlspecialchars($inter['description'])) ?>
                </div>
            </div>

            <?php if ($inter['notes']): ?>
                <div style="background: #FEF3C7; padding: 15px; border-radius: 10px; border-left: 4px solid #F59E0B;">
                    <div style="font-weight: 600; color: #92400E; margin-bottom: 5px;">
                        <i class="fas fa-sticky-note"></i> Notes :
                    </div>
                    <div style="color: #78350F;">
                        <?= nl2br(htmlspecialchars($inter['notes'])) ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <div class="card">
            <div class="card-title">
                <i class="fas fa-info-circle"></i>
                Informations Détaillées
            </div>
            <div class="info-grid">
                <div class="info-item">
                    <div class="info-label">Déclaré par</div>
                    <div class="info-value">
                        <?= htmlspecialchars($inter['declarant_prenom'] . ' ' . $inter['declarant_nom']) ?>
                    </div>
                    <?php if ($inter['declarant_email']): ?>
                        <div style="font-size: 13px; color: #64748B; margin-top: 5px;">
                            <?= htmlspecialchars($inter['declarant_email']) ?>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="info-item">
                    <div class="info-label">Date Déclaration</div>
                    <div class="info-value">
                        <?= date('d/m/Y à H:i', strtotime($inter['date_declaration'])) ?>
                    </div>
                </div>

                <?php if ($inter['date_prevue']): ?>
                    <div class="info-item">
                        <div class="info-label">Date Prévue</div>
                        <div class="info-value">
                            <?= date('d/m/Y', strtotime($inter['date_prevue'])) ?>
                        </div>
                    </div>
                <?php endif; ?>

                <?php if ($inter['valideur_nom']): ?>
                    <div class="info-item">
                        <div class="info-label">Validé par</div>
                        <div class="info-value">
                            <?= htmlspecialchars($inter['valideur_prenom'] . ' ' . $inter['valideur_nom']) ?>
                        </div>
                    </div>
                <?php endif; ?>

                <?php if ($inter['cout_estime']): ?>
                    <div class="info-item">
                        <div class="info-label">Coût Estimé</div>
                        <div class="info-value">
                            <?= number_format($inter['cout_estime'], 0, ',', ' ') ?> MRU
                        </div>
                    </div>
                <?php endif; ?>

                <?php if ($inter['cout_reel']): ?>
                    <div class="info-item">
                        <div class="info-label">Coût Réel</div>
                        <div class="info-value">
                            <?= number_format($inter['cout_reel'], 0, ',', ' ') ?> MRU
                        </div>
                    </div>
                <?php endif; ?>

                <?php if ($duree_jours !== null): ?>
                    <div class="info-item">
                        <div class="info-label">Durée</div>
                        <div class="info-value">
                            <?= $duree_jours ?> jour<?= $duree_jours > 1 ? 's' : '' ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="card">
            <div class="card-title">
                <i class="fas fa-history"></i>
                Historique
            </div>
            <div class="timeline">
                <div class="timeline-item">
                    <div class="timeline-title">Intervention déclarée</div>
                    <div class="timeline-date">
                        <?= date('d/m/Y à H:i', strtotime($inter['date_declaration'])) ?>
                        par <?= htmlspecialchars($inter['declarant_prenom'] . ' ' . $inter['declarant_nom']) ?>
                    </div>
                </div>

                <?php if ($inter['statut'] != 'en_attente'): ?>
                    <div class="timeline-item">
                        <div class="timeline-title">Intervention <?= $inter['statut'] == 'rejetee' ? 'rejetée' : 'validée' ?></div>
                        <div class="timeline-date">
                            <?php if ($inter['valideur_nom']): ?>
                                par <?= htmlspecialchars($inter['valideur_prenom'] . ' ' . $inter['valideur_nom']) ?>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <?php if ($inter['date_debut']): ?>
                    <div class="timeline-item">
                        <div class="timeline-title">Intervention débutée</div>
                        <div class="timeline-date">
                            <?= date('d/m/Y à H:i', strtotime($inter['date_debut'])) ?>
                        </div>
                    </div>
                <?php endif; ?>

                <?php if ($inter['date_fin']): ?>
                    <div class="timeline-item">
                        <div class="timeline-title">Intervention terminée</div>
                        <div class="timeline-date">
                            <?= date('d/m/Y à H:i', strtotime($inter['date_fin'])) ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>
