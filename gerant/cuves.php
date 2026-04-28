<?php
session_start();

// Vérification de l'authentification et du rôle gérant
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'gerant') {
    header('Location: ../login.php');
    exit();
}

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

// Récupérer l'ID de la station du gérant
$id_station = $_SESSION['station_id'] ?? null;

if (!$id_station) {
    $stmt = $pdo->prepare("SELECT id_station FROM gerant_station WHERE id_user = ? AND statut = 'actif' LIMIT 1");
    $stmt->execute([$_SESSION['user_id']]);
    $result = $stmt->fetch();
    if ($result) {
        $id_station = $result['id_station'];
        $_SESSION['station_id'] = $id_station;
    } else {
        die("Erreur : Aucune station affectée.");
    }
}

// Récupérer les cuves avec statistiques - CORRIGÉ : suppression de car.unite
$stmt = $pdo->prepare("
    SELECT 
        c.*,
        car.nom_carburant,
        ROUND((c.niveau_actuel / c.capacite_max) * 100, 1) as pourcentage_remplissage,
        CASE 
            WHEN c.niveau_actuel <= c.seuil_critique THEN 'critical'
            WHEN c.niveau_actuel <= c.seuil_alerte THEN 'warning'
            ELSE 'ok'
        END as statut_niveau,
        IFNULL((SELECT SUM(quantite) FROM mouvement_carburant 
         WHERE id_cuve = c.id_cuve AND type_mouvement = 'sortie' 
         AND DATE(date_mouvement) = CURDATE()), 0) as consommation_jour,
        IFNULL((SELECT SUM(quantite) FROM mouvement_carburant 
         WHERE id_cuve = c.id_cuve AND type_mouvement = 'entree' 
         AND DATE(date_mouvement) >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)), 0) as entrees_semaine,
        IFNULL((SELECT COUNT(*) FROM alerte_cuve 
         WHERE id_cuve = c.id_cuve AND statut = 'active'), 0) as alertes_actives
    FROM cuve c
    JOIN carburant car ON c.id_carburant = car.id_carburant
    WHERE c.id_station = ?
    ORDER BY c.id_cuve
");
$stmt->execute([$id_station]);
$cuves = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Stats globales
$total_cuves = count($cuves);
$cuves_ok = 0;
$cuves_warning = 0;
$cuves_critical = 0;

foreach ($cuves as $cuve) {
    if ($cuve['statut_niveau'] == 'ok') $cuves_ok++;
    elseif ($cuve['statut_niveau'] == 'warning') $cuves_warning++;
    else $cuves_critical++;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des Cuves - Gérant</title>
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
            max-width: 1400px;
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

        .page-title {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .page-title h1 {
            font-size: 28px;
            color: var(--dark);
        }

        .page-title .icon {
            width: 50px;
            height: 50px;
            background: linear-gradient(135deg, var(--primary), #7C3AED);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 24px;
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
            background: linear-gradient(135deg, var(--primary), #7C3AED);
            color: white;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(37, 99, 235, 0.4);
        }

        .btn-secondary {
            background: white;
            color: var(--primary);
            border: 2px solid var(--primary);
        }

        .stats-row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: white;
            border-radius: 12px;
            padding: 20px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            border-left: 4px solid;
        }

        .stat-card.ok { border-left-color: var(--success); }
        .stat-card.warning { border-left-color: var(--warning); }
        .stat-card.critical { border-left-color: var(--danger); }

        .stat-value {
            font-size: 32px;
            font-weight: 800;
            color: var(--dark);
        }

        .stat-label {
            color: #64748B;
            font-size: 14px;
            margin-top: 5px;
        }

        .cuves-grid {
            display: grid;
            gap: 20px;
        }

        .cuve-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            border-left: 5px solid;
            transition: all 0.3s;
        }

        .cuve-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 20px rgba(0,0,0,0.15);
        }

        .cuve-card.ok { border-left-color: var(--success); }
        .cuve-card.warning { border-left-color: var(--warning); }
        .cuve-card.critical { border-left-color: var(--danger); }

        .cuve-header {
            display: flex;
            justify-content: space-between;
            align-items: start;
            margin-bottom: 20px;
        }

        .cuve-info h3 {
            font-size: 22px;
            color: var(--dark);
            margin-bottom: 8px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .cuve-type {
            font-size: 14px;
            color: #64748B;
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .badge {
            padding: 6px 16px;
            border-radius: 20px;
            font-size: 13px;
            font-weight: 700;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }

        .badge.ok {
            background: rgba(16, 185, 129, 0.1);
            color: var(--success);
        }

        .badge.warning {
            background: rgba(245, 158, 11, 0.1);
            color: var(--warning);
        }

        .badge.critical {
            background: rgba(239, 68, 68, 0.1);
            color: var(--danger);
            animation: pulse 2s infinite;
        }

        @keyframes pulse {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.7; }
        }

        .progress-section {
            margin: 20px 0;
        }

        .progress-info {
            display: flex;
            justify-content: space-between;
            margin-bottom: 10px;
            font-size: 14px;
            color: #64748B;
        }

        .progress-bar {
            height: 12px;
            background: #E2E8F0;
            border-radius: 10px;
            overflow: hidden;
            position: relative;
        }

        .progress-fill {
            height: 100%;
            transition: width 0.3s;
            position: relative;
            overflow: hidden;
        }

        .progress-fill::after {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            bottom: 0;
            right: 0;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.3), transparent);
            animation: shimmer 2s infinite;
        }

        @keyframes shimmer {
            0% { transform: translateX(-100%); }
            100% { transform: translateX(100%); }
        }

        .progress-fill.ok { background: var(--success); }
        .progress-fill.warning { background: var(--warning); }
        .progress-fill.critical { background: var(--danger); }

        .cuve-details {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 15px;
            margin-top: 20px;
        }

        .detail-item {
            background: var(--light);
            padding: 15px;
            border-radius: 10px;
            text-align: center;
        }

        .detail-label {
            font-size: 12px;
            color: #64748B;
            margin-bottom: 5px;
        }

        .detail-value {
            font-size: 18px;
            font-weight: 700;
            color: var(--dark);
        }

        .cuve-actions {
            display: flex;
            gap: 10px;
            margin-top: 20px;
        }

        .cuve-actions .btn {
            flex: 1;
            justify-content: center;
        }

        .alert-badge {
            background: rgba(239, 68, 68, 0.1);
            color: var(--danger);
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            margin-top: 10px;
        }

        .back-link {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            color: white;
            text-decoration: none;
            font-weight: 600;
            padding: 10px 20px;
            background: rgba(255,255,255,0.2);
            border-radius: 10px;
            transition: all 0.3s;
        }

        .back-link:hover {
            background: rgba(255,255,255,0.3);
        }

        @media (max-width: 768px) {
            .header {
                flex-direction: column;
                gap: 20px;
            }

            .cuve-details {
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
                <div class="icon">
                    <i class="fas fa-oil-can"></i>
                </div>
                <div>
                    <h1>Gestion des Cuves</h1>
                    <p style="color: #64748B; font-size: 14px; margin-top: 5px;">
                        Surveillance et gestion des réservoirs de carburant
                    </p>
                </div>
            </div>
            <div style="display: flex; gap: 15px; align-items: center;">
                <a href="index.php" class="back-link">
                    <i class="fas fa-arrow-left"></i>
                    Dashboard
                </a>
                <a href="ravitaillement.php" class="btn btn-primary">
                    <i class="fas fa-plus"></i>
                    Nouvelle Livraison
                </a>
            </div>
        </div>

        <!-- Stats Row -->
        <div class="stats-row">
            <div class="stat-card ok">
                <div class="stat-value"><?= $cuves_ok ?></div>
                <div class="stat-label">
                    <i class="fas fa-check-circle"></i> Cuves OK
                </div>
            </div>

            <div class="stat-card warning">
                <div class="stat-value"><?= $cuves_warning ?></div>
                <div class="stat-label">
                    <i class="fas fa-exclamation-triangle"></i> Cuves Attention
                </div>
            </div>

            <div class="stat-card critical">
                <div class="stat-value"><?= $cuves_critical ?></div>
                <div class="stat-label">
                    <i class="fas fa-exclamation-circle"></i> Cuves Critiques
                </div>
            </div>

            <div class="stat-card" style="border-left-color: var(--primary);">
                <div class="stat-value"><?= $total_cuves ?></div>
                <div class="stat-label">
                    <i class="fas fa-drum"></i> Total Cuves
                </div>
            </div>
        </div>

        <!-- Cuves Grid -->
        <div class="cuves-grid">
            <?php foreach ($cuves as $cuve): ?>
                <div class="cuve-card <?= $cuve['statut_niveau'] ?>">
                    <div class="cuve-header">
                        <div class="cuve-info">
                            <h3>
                                <i class="fas fa-drum"></i>
                                <?= htmlspecialchars($cuve['nom_cuve']) ?>
                            </h3>
                            <div class="cuve-type">
                                <i class="fas fa-gas-pump"></i>
                                <?= htmlspecialchars($cuve['nom_carburant']) ?>
                            </div>
                        </div>
                        <div>
                            <span class="badge <?= $cuve['statut_niveau'] ?>">
                                <?php if ($cuve['statut_niveau'] == 'ok'): ?>
                                    <i class="fas fa-check"></i> Normal
                                <?php elseif ($cuve['statut_niveau'] == 'warning'): ?>
                                    <i class="fas fa-exclamation-triangle"></i> Attention
                                <?php else: ?>
                                    <i class="fas fa-exclamation-circle"></i> Critique
                                <?php endif; ?>
                            </span>
                            <?php if ($cuve['alertes_actives'] > 0): ?>
                                <div class="alert-badge">
                                    <i class="fas fa-bell"></i>
                                    <?= $cuve['alertes_actives'] ?> alerte(s)
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Progress Bar -->
                    <div class="progress-section">
                        <div class="progress-info">
                            <span>
                                <strong><?= number_format($cuve['niveau_actuel'], 0, ',', ' ') ?> L</strong>
                                / <?= number_format($cuve['capacite_max'], 0, ',', ' ') ?> L
                            </span>
                            <span><strong><?= $cuve['pourcentage_remplissage'] ?>%</strong></span>
                        </div>
                        <div class="progress-bar">
                            <div class="progress-fill <?= $cuve['statut_niveau'] ?>" 
                                 style="width: <?= $cuve['pourcentage_remplissage'] ?>%">
                            </div>
                        </div>
                        <div style="display: flex; justify-content: space-between; margin-top: 8px; font-size: 12px; color: #94A3B8;">
                            <span>
                                <i class="fas fa-arrow-down"></i>
                                Seuil critique: <?= number_format($cuve['seuil_critique'], 0, ',', ' ') ?> L
                            </span>
                            <span>
                                Seuil alerte: <?= number_format($cuve['seuil_alerte'], 0, ',', ' ') ?> L
                            </span>
                        </div>
                    </div>

                    <!-- Details Grid -->
                    <div class="cuve-details">
                        <div class="detail-item">
                            <div class="detail-label">
                                <i class="fas fa-chart-line"></i> Consommation aujourd'hui
                            </div>
                            <div class="detail-value">
                                <?= number_format($cuve['consommation_jour'] ?? 0, 0, ',', ' ') ?> L
                            </div>
                        </div>

                        <div class="detail-item">
                            <div class="detail-label">
                                <i class="fas fa-truck"></i> Livraisons (7j)
                            </div>
                            <div class="detail-value">
                                <?= number_format($cuve['entrees_semaine'] ?? 0, 0, ',', ' ') ?> L
                            </div>
                        </div>

                        <div class="detail-item">
                            <div class="detail-label">
                                <i class="fas fa-cog"></i> Statut
                            </div>
                            <div class="detail-value" style="font-size: 14px; text-transform: capitalize;">
                                <?= htmlspecialchars($cuve['statut']) ?>
                            </div>
                        </div>
                    </div>

                    <!-- Actions -->
                    <div class="cuve-actions">
                        <a href="cuve_detail.php?id=<?= $cuve['id_cuve'] ?>" class="btn btn-primary">
                            <i class="fas fa-eye"></i>
                            Voir Détails
                        </a>
                        <a href="mouvements.php?cuve=<?= $cuve['id_cuve'] ?>" class="btn btn-secondary">
                            <i class="fas fa-history"></i>
                            Historique
                        </a>
                    </div>
                </div>
            <?php endforeach; ?>

            <?php if (empty($cuves)): ?>
                <div style="background: white; border-radius: 15px; padding: 60px; text-align: center; color: #94A3B8;">
                    <i class="fas fa-oil-can" style="font-size: 64px; margin-bottom: 20px; opacity: 0.3;"></i>
                    <h3 style="color: #64748B; margin-bottom: 10px;">Aucune cuve configurée</h3>
                    <p>Contactez l'administrateur pour ajouter des cuves à cette station.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script>
        // Auto-refresh toutes les 2 minutes
        setTimeout(() => {
            location.reload();
        }, 120000);
    </script>
</body>
</html>