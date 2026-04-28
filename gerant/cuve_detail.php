<?php
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'gerant') {
    header('Location: ../login.php');
    exit();
}

require_once __DIR__ . '/../config/database.php';

$id_station = $_SESSION['station_id'] ?? null;
$id_cuve = $_GET['id'] ?? null;

if (!$id_cuve || !$id_station) {
    header('Location: cuves.php');
    exit();
}

// Récupérer détails de la cuve - CORRIGÉ
$stmt = $pdo->prepare("
    SELECT c.*, car.nom_carburant,
           ROUND((c.niveau_actuel / c.capacite_max) * 100, 1) as pourcentage_remplissage,
           CASE 
               WHEN c.niveau_actuel <= c.seuil_critique THEN 'critical'
               WHEN c.niveau_actuel <= c.seuil_alerte THEN 'warning'
               ELSE 'ok'
           END as statut_niveau
    FROM cuve c
    JOIN carburant car ON c.id_carburant = car.id_carburant
    WHERE c.id_cuve = ? AND c.id_station = ?
");
$stmt->execute([$id_cuve, $id_station]);
$cuve = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$cuve) {
    header('Location: cuves.php');
    exit();
}

// Historique 7 derniers jours (pour graphique)
$stmt = $pdo->prepare("
    SELECT DATE(date_mouvement) as date,
           SUM(CASE WHEN type_mouvement = 'entree' THEN quantite ELSE 0 END) as entrees,
           SUM(CASE WHEN type_mouvement = 'sortie' THEN quantite ELSE 0 END) as sorties
    FROM mouvement_carburant
    WHERE id_cuve = ? 
    AND date_mouvement >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
    GROUP BY DATE(date_mouvement)
    ORDER BY date
");
$stmt->execute([$id_cuve]);
$historique = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Derniers mouvements - CORRIGÉ : Suppression de la jointure avec utilisateur
$stmt = $pdo->prepare("
    SELECT mc.*
    FROM mouvement_carburant mc
    WHERE mc.id_cuve = ?
    ORDER BY mc.date_mouvement DESC
    LIMIT 10
");
$stmt->execute([$id_cuve]);
$derniers_mouvements = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Alertes actives
$stmt = $pdo->prepare("
    SELECT * FROM alerte_cuve
    WHERE id_cuve = ? AND statut = 'active'
    ORDER BY date_alerte DESC
");
$stmt->execute([$id_cuve]);
$alertes = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Stats - CORRIGÉ avec IFNULL
$stmt = $pdo->prepare("
    SELECT 
        IFNULL(SUM(CASE WHEN type_mouvement = 'entree' AND date_mouvement >= DATE_SUB(NOW(), INTERVAL 30 DAY) THEN quantite ELSE 0 END), 0) as entrees_30j,
        IFNULL(SUM(CASE WHEN type_mouvement = 'sortie' AND date_mouvement >= DATE_SUB(NOW(), INTERVAL 30 DAY) THEN quantite ELSE 0 END), 0) as sorties_30j,
        IFNULL(SUM(CASE WHEN type_mouvement = 'sortie' AND DATE(date_mouvement) = CURDATE() THEN quantite ELSE 0 END), 0) as consommation_jour
    FROM mouvement_carburant
    WHERE id_cuve = ?
");
$stmt->execute([$id_cuve]);
$stats = $stmt->fetch(PDO::FETCH_ASSOC);

$consommation_moyenne = $stats['sorties_30j'] > 0 ? round($stats['sorties_30j'] / 30, 0) : 0;
$jours_restants = $consommation_moyenne > 0 ? round($cuve['niveau_actuel'] / $consommation_moyenne, 0) : 0;
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Détails Cuve - <?= htmlspecialchars($cuve['nom_cuve']) ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    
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
        }

        .header-content {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .title-section h1 {
            font-size: 28px;
            color: var(--dark);
            margin-bottom: 8px;
        }

        .subtitle {
            color: #64748B;
            font-size: 14px;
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

        .btn-secondary {
            background: white;
            color: var(--primary);
            border: 2px solid var(--primary);
        }

        .content-grid {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 30px;
        }

        .card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }

        .card-title {
            font-size: 20px;
            font-weight: 700;
            color: var(--dark);
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .cuve-status {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 20px;
            margin-bottom: 30px;
        }

        .status-card {
            background: var(--light);
            padding: 20px;
            border-radius: 12px;
            border-left: 4px solid;
        }

        .status-card.ok { border-left-color: var(--success); }
        .status-card.warning { border-left-color: var(--warning); }
        .status-card.critical { border-left-color: var(--danger); }

        .status-label {
            font-size: 13px;
            color: #64748B;
            margin-bottom: 8px;
        }

        .status-value {
            font-size: 28px;
            font-weight: 800;
            color: var(--dark);
        }

        .progress-bar {
            height: 20px;
            background: #E2E8F0;
            border-radius: 10px;
            overflow: hidden;
            margin: 15px 0;
        }

        .progress-fill {
            height: 100%;
            transition: width 0.3s;
        }

        .progress-fill.ok { background: var(--success); }
        .progress-fill.warning { background: var(--warning); }
        .progress-fill.critical { background: var(--danger); }

        .stat-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 15px;
            margin-top: 20px;
        }

        .stat-item {
            background: var(--light);
            padding: 15px;
            border-radius: 10px;
            text-align: center;
        }

        .stat-item-value {
            font-size: 24px;
            font-weight: 700;
            color: var(--dark);
            margin-bottom: 5px;
        }

        .stat-item-label {
            font-size: 12px;
            color: #64748B;
        }

        .movements-list {
            display: flex;
            flex-direction: column;
            gap: 12px;
        }

        .movement-item {
            background: var(--light);
            padding: 15px;
            border-radius: 10px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .movement-item.entree {
            border-left: 4px solid var(--success);
        }

        .movement-item.sortie {
            border-left: 4px solid var(--danger);
        }

        .movement-info {
            flex: 1;
        }

        .movement-type {
            font-weight: 600;
            color: var(--dark);
            margin-bottom: 5px;
        }

        .movement-date {
            font-size: 12px;
            color: #64748B;
        }

        .movement-quantity {
            font-size: 20px;
            font-weight: 700;
        }

        .movement-quantity.entree {
            color: var(--success);
        }

        .movement-quantity.sortie {
            color: var(--danger);
        }

        .alert-item {
            background: rgba(239, 68, 68, 0.1);
            border-left: 4px solid var(--danger);
            padding: 15px;
            border-radius: 10px;
            margin-bottom: 12px;
        }

        .alert-message {
            color: var(--dark);
            font-weight: 600;
            margin-bottom: 5px;
        }

        .alert-time {
            font-size: 12px;
            color: #64748B;
        }

        @media (max-width: 1024px) {
            .content-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Header -->
        <div class="header">
            <div class="header-content">
                <div class="title-section">
                    <h1>
                        <i class="fas fa-drum"></i>
                        <?= htmlspecialchars($cuve['nom_cuve']) ?>
                    </h1>
                    <p class="subtitle">
                        <i class="fas fa-gas-pump"></i> 
                        <?= htmlspecialchars($cuve['nom_carburant']) ?>
                        • Capacité <?= number_format($cuve['capacite_max'], 0, ',', ' ') ?> L
                    </p>
                </div>
                <div style="display: flex; gap: 10px;">
                    <a href="cuves.php" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i>
                        Retour
                    </a>
                    <a href="ravitaillement.php?cuve=<?= $cuve['id_cuve'] ?>" class="btn btn-primary">
                        <i class="fas fa-truck"></i>
                        Ravitailler
                    </a>
                </div>
            </div>
        </div>

        <!-- Status Cards -->
        <div class="cuve-status">
            <div class="status-card <?= $cuve['statut_niveau'] ?>">
                <div class="status-label">
                    <i class="fas fa-tint"></i> Niveau Actuel
                </div>
                <div class="status-value">
                    <?= number_format($cuve['niveau_actuel'], 0, ',', ' ') ?> L
                </div>
                <div class="progress-bar">
                    <div class="progress-fill <?= $cuve['statut_niveau'] ?>" 
                         style="width: <?= $cuve['pourcentage_remplissage'] ?>%">
                    </div>
                </div>
                <div style="display: flex; justify-content: space-between; font-size: 13px; color: #64748B;">
                    <span><?= $cuve['pourcentage_remplissage'] ?>%</span>
                    <span>Max: <?= number_format($cuve['capacite_max'], 0, ',', ' ') ?> L</span>
                </div>
            </div>

            <div class="status-card" style="border-left-color: var(--primary);">
                <div class="status-label">
                    <i class="fas fa-chart-line"></i> Consommation Moyenne
                </div>
                <div class="status-value">
                    <?= number_format($consommation_moyenne, 0, ',', ' ') ?> L
                </div>
                <div style="margin-top: 10px; font-size: 13px; color: #64748B;">
                    Par jour (moyenne 30j)
                </div>
                <?php if ($jours_restants > 0): ?>
                    <div style="margin-top: 10px; padding: 8px; background: rgba(37, 99, 235, 0.1); border-radius: 8px; text-align: center;">
                        <strong style="color: var(--primary); font-size: 18px;">
                            <?= $jours_restants ?> jours
                        </strong>
                        <div style="font-size: 12px; color: #64748B;">
                            Autonomie restante
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Content Grid -->
        <div class="content-grid">
            <!-- Main Column -->
            <div style="display: flex; flex-direction: column; gap: 20px;">
                <!-- Chart -->
                <div class="card">
                    <h3 class="card-title">
                        <i class="fas fa-chart-area"></i>
                        Historique 7 Derniers Jours
                    </h3>
                    <canvas id="historyChart" height="100"></canvas>
                </div>

                <!-- Recent Movements -->
                <div class="card">
                    <h3 class="card-title">
                        <i class="fas fa-exchange-alt"></i>
                        Derniers Mouvements
                    </h3>
                    <div class="movements-list">
                        <?php if (empty($derniers_mouvements)): ?>
                            <div style="text-align: center; padding: 40px; color: #94A3B8;">
                                <i class="fas fa-inbox" style="font-size: 48px; margin-bottom: 10px; opacity: 0.3;"></i>
                                <p>Aucun mouvement enregistré</p>
                            </div>
                        <?php else: ?>
                            <?php foreach ($derniers_mouvements as $mvt): ?>
                                <div class="movement-item <?= $mvt['type_mouvement'] ?>">
                                    <div class="movement-info">
                                        <div class="movement-type">
                                            <?php if ($mvt['type_mouvement'] == 'entree'): ?>
                                                <i class="fas fa-arrow-down"></i> Livraison
                                            <?php else: ?>
                                                <i class="fas fa-arrow-up"></i> Vente
                                            <?php endif; ?>
                                            <?php if (!empty($mvt['operateur'])): ?>
                                                - <?= htmlspecialchars($mvt['operateur']) ?>
                                            <?php endif; ?>
                                        </div>
                                        <div class="movement-date">
                                            <i class="fas fa-clock"></i>
                                            <?= date('d/m/Y H:i', strtotime($mvt['date_mouvement'])) ?>
                                        </div>
                                        <?php if (!empty($mvt['motif'])): ?>
                                            <div style="font-size: 12px; color: #64748B; margin-top: 5px;">
                                                <?= htmlspecialchars($mvt['motif']) ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                    <div class="movement-quantity <?= $mvt['type_mouvement'] ?>">
                                        <?= $mvt['type_mouvement'] == 'entree' ? '+' : '-' ?>
                                        <?= number_format($mvt['quantite'], 0, ',', ' ') ?> L
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Sidebar -->
            <div style="display: flex; flex-direction: column; gap: 20px;">
                <!-- Stats -->
                <div class="card">
                    <h3 class="card-title">
                        <i class="fas fa-chart-pie"></i>
                        Statistiques 30 Jours
                    </h3>
                    <div class="stat-grid">
                        <div class="stat-item">
                            <div class="stat-item-value" style="color: var(--success);">
                                <?= number_format($stats['entrees_30j'], 0, ',', ' ') ?>
                            </div>
                            <div class="stat-item-label">
                                <i class="fas fa-arrow-down"></i> Livraisons (L)
                            </div>
                        </div>

                        <div class="stat-item">
                            <div class="stat-item-value" style="color: var(--danger);">
                                <?= number_format($stats['sorties_30j'], 0, ',', ' ') ?>
                            </div>
                            <div class="stat-item-label">
                                <i class="fas fa-arrow-up"></i> Ventes (L)
                            </div>
                        </div>

                        <div class="stat-item">
                            <div class="stat-item-value" style="color: var(--primary);">
                                <?= number_format($stats['consommation_jour'], 0, ',', ' ') ?>
                            </div>
                            <div class="stat-item-label">
                                <i class="fas fa-calendar-day"></i> Aujourd'hui (L)
                            </div>
                        </div>

                        <div class="stat-item">
                            <div class="stat-item-value" style="color: var(--warning);">
                                <?= number_format($cuve['seuil_critique'], 0, ',', ' ') ?>
                            </div>
                            <div class="stat-item-label">
                                <i class="fas fa-exclamation-triangle"></i> Seuil Critique
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Alertes -->
                <div class="card">
                    <h3 class="card-title">
                        <i class="fas fa-bell"></i>
                        Alertes Actives (<?= count($alertes) ?>)
                    </h3>
                    <?php if (empty($alertes)): ?>
                        <div style="text-align: center; padding: 20px; color: var(--success);">
                            <i class="fas fa-check-circle" style="font-size: 48px; margin-bottom: 10px;"></i>
                            <p>Aucune alerte</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($alertes as $alerte): ?>
                            <div class="alert-item">
                                <div class="alert-message">
                                    <i class="fas fa-exclamation-circle"></i>
                                    <?= htmlspecialchars($alerte['message']) ?>
                                </div>
                                <div class="alert-time">
                                    <i class="fas fa-clock"></i>
                                    <?= date('d/m/Y H:i', strtotime($alerte['date_alerte'])) ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Préparer données pour graphique
        const chartData = <?= json_encode($historique) ?>;
        
        const labels = chartData.map(d => {
            const date = new Date(d.date);
            return date.toLocaleDateString('fr-FR', { day: '2-digit', month: 'short' });
        });
        
        const entrees = chartData.map(d => parseFloat(d.entrees) || 0);
        const sorties = chartData.map(d => parseFloat(d.sorties) || 0);

        // Créer graphique
        const ctx = document.getElementById('historyChart').getContext('2d');
        new Chart(ctx, {
            type: 'line',
            data: {
                labels: labels,
                datasets: [
                    {
                        label: 'Livraisons (L)',
                        data: entrees,
                        borderColor: '#10B981',
                        backgroundColor: 'rgba(16, 185, 129, 0.1)',
                        tension: 0.4,
                        fill: true
                    },
                    {
                        label: 'Ventes (L)',
                        data: sorties,
                        borderColor: '#EF4444',
                        backgroundColor: 'rgba(239, 68, 68, 0.1)',
                        tension: 0.4,
                        fill: true
                    }
                ]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        display: true,
                        position: 'top'
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: function(value) {
                                return value.toLocaleString() + ' L';
                            }
                        }
                    }
                }
            }
        });

        // Auto-refresh
        setTimeout(() => location.reload(), 120000);
    </script>
</body>
</html>