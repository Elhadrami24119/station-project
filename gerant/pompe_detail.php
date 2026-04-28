<?php
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'gerant') {
    header('Location: ../login.php');
    exit();
}

require_once __DIR__ . '/../config/database.php';

$id_station = $_SESSION['station_id'] ?? null;
$id_pompe = $_GET['id'] ?? null;

if (!$id_pompe) {
    header('Location: pompes.php');
    exit();
}

// Récupérer détails pompe
$stmt = $pdo->prepare("
    SELECT p.*, 
           c.nom_cuve,
           c.niveau_actuel,
           c.capacite_max,
           car.nom_carburant
    FROM pompe p
    JOIN cuve c ON p.id_cuve = c.id_cuve
    JOIN carburant car ON c.id_carburant = car.id_carburant
    WHERE p.id_pompe = ? AND p.id_station = ?
");
$stmt->execute([$id_pompe, $id_station]);
$pompe = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$pompe) {
    header('Location: pompes.php');
    exit();
}

// Ventes 7 derniers jours (pour graphique)
$stmt = $pdo->prepare("
    SELECT DATE(date_vente) as date,
           SUM(quantite) as volume,
           SUM(montant_total) as ca,
           COUNT(*) as nb_ventes
    FROM vente_pompe
    WHERE id_pompe = ? 
    AND date_vente >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
    GROUP BY DATE(date_vente)
    ORDER BY date
");
$stmt->execute([$id_pompe]);
$historique = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Dernières ventes
$stmt = $pdo->prepare("
    SELECT vp.*, u.prenom, u.nom
    FROM vente_pompe vp
    LEFT JOIN utilisateur u ON vp.id_user = u.id_user
    WHERE vp.id_pompe = ?
    ORDER BY vp.date_vente DESC
    LIMIT 15
");
$stmt->execute([$id_pompe]);
$ventes = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Stats
$stmt = $pdo->prepare("
    SELECT 
        SUM(quantite) as volume_total,
        SUM(montant_total) as ca_total,
        COUNT(*) as nb_ventes,
        AVG(quantite) as volume_moyen,
        SUM(CASE WHEN DATE(date_vente) = CURDATE() THEN quantite ELSE 0 END) as volume_jour,
        SUM(CASE WHEN DATE(date_vente) = CURDATE() THEN montant_total ELSE 0 END) as ca_jour
    FROM vente_pompe
    WHERE id_pompe = ? AND date_vente >= DATE_SUB(NOW(), INTERVAL 30 DAY)
");
$stmt->execute([$id_pompe]);
$stats = $stmt->fetch(PDO::FETCH_ASSOC);

// Performance vs autres pompes
$stmt = $pdo->prepare("
    SELECT AVG(volume_jour) as avg_volume
    FROM (
        SELECT SUM(quantite) as volume_jour
        FROM vente_pompe vp
        JOIN pompe p ON vp.id_pompe = p.id_pompe
        WHERE p.id_station = ? AND DATE(vp.date_vente) = CURDATE()
        GROUP BY vp.id_pompe
    ) as volumes
");
$stmt->execute([$id_station]);
$avg_station = $stmt->fetch()['avg_volume'] ?? 0;
$performance = $avg_station > 0 ? (($stats['volume_jour'] / $avg_station) * 100) : 0;
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Détails Pompe - <?= htmlspecialchars($pompe['numero_pompe']) ?></title>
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

        .btn-secondary {
            background: white;
            color: var(--primary);
            border: 2px solid var(--primary);
        }

        .status-row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .status-card {
            background: white;
            border-radius: 12px;
            padding: 20px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            border-left: 4px solid;
        }

        .status-card.active { border-left-color: var(--success); }
        .status-card.warning { border-left-color: var(--warning); }
        .status-card.primary { border-left-color: var(--primary); }

        .status-label {
            font-size: 13px;
            color: #64748B;
            margin-bottom: 8px;
        }

        .status-value {
            font-size: 28px;
            font-weight: 800;
            color: var(--dark);
            margin-bottom: 5px;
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

        .stat-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 15px;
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

        .ventes-list {
            display: flex;
            flex-direction: column;
            gap: 12px;
            max-height: 500px;
            overflow-y: auto;
        }

        .vente-item {
            background: var(--light);
            padding: 15px;
            border-radius: 10px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .vente-info {
            flex: 1;
        }

        .vente-date {
            font-weight: 600;
            color: var(--dark);
            margin-bottom: 5px;
        }

        .vente-details {
            font-size: 12px;
            color: #64748B;
        }

        .vente-amount {
            text-align: right;
        }

        .vente-quantity {
            font-size: 18px;
            font-weight: 700;
            color: var(--primary);
        }

        .vente-price {
            font-size: 14px;
            color: #64748B;
        }

        .performance-badge {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 8px 16px;
            border-radius: 20px;
            font-weight: 600;
            margin-top: 10px;
        }

        .performance-badge.good {
            background: rgba(16, 185, 129, 0.1);
            color: var(--success);
        }

        .performance-badge.average {
            background: rgba(245, 158, 11, 0.1);
            color: var(--warning);
        }

        .performance-badge.poor {
            background: rgba(239, 68, 68, 0.1);
            color: var(--danger);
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
            <div class="title-section">
                <h1>
                    <i class="fas fa-gas-pump"></i>
                    <?= htmlspecialchars($pompe['numero_pompe']) ?>
                </h1>
                <p class="subtitle">
                    <i class="fas fa-drum"></i> 
                    <?= htmlspecialchars($pompe['nom_cuve']) ?> 
                    • <?= htmlspecialchars($pompe['nom_carburant']) ?>
                </p>
            </div>
            <div style="display: flex; gap: 10px;">
                <a href="pompes.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i>
                    Retour
                </a>
            </div>
        </div>

        <!-- Status Cards -->
        <div class="status-row">
            <div class="status-card <?= $pompe['statut'] == 'active' ? 'active' : 'warning' ?>">
                <div class="status-label">
                    <i class="fas fa-circle"></i> Statut Pompe
                </div>
                <div class="status-value" style="font-size: 20px; text-transform: capitalize;">
                    <?= htmlspecialchars($pompe['statut']) ?>
                </div>
            </div>

            <div class="status-card primary">
                <div class="status-label">
                    <i class="fas fa-tint"></i> Volume Aujourd'hui
                </div>
                <div class="status-value">
                    <?= number_format($stats['volume_jour'], 0, ',', ' ') ?> L
                </div>
                <?php 
                $perf_class = 'average';
                if ($performance >= 120) $perf_class = 'good';
                elseif ($performance < 80) $perf_class = 'poor';
                ?>
                <div class="performance-badge <?= $perf_class ?>">
                    <?php if ($performance >= 120): ?>
                        <i class="fas fa-arrow-up"></i> Excellente
                    <?php elseif ($performance >= 80): ?>
                        <i class="fas fa-minus"></i> Moyenne
                    <?php else: ?>
                        <i class="fas fa-arrow-down"></i> Faible
                    <?php endif; ?>
                    (<?= round($performance) ?>% vs moyenne)
                </div>
            </div>

            <div class="status-card primary">
                <div class="status-label">
                    <i class="fas fa-euro-sign"></i> CA Aujourd'hui
                </div>
                <div class="status-value">
                    <?= number_format($stats['ca_jour'], 0, ',', ' ') ?>
                </div>
                <div style="font-size: 13px; color: #64748B; margin-top: 5px;">
                    MRU
                </div>
            </div>

            <div class="status-card primary">
                <div class="status-label">
                    <i class="fas fa-chart-bar"></i> Volume Total (30j)
                </div>
                <div class="status-value">
                    <?= number_format($stats['volume_total'], 0, ',', ' ') ?> L
                </div>
            </div>
        </div>

        <!-- Content Grid -->
        <div class="content-grid">
            <!-- Main Column -->
            <div style="display: flex; flex-direction: column; gap: 20px;">
                <!-- Chart -->
                <div class="card">
                    <h3 class="card-title">
                        <i class="fas fa-chart-line"></i>
                        Ventes 7 Derniers Jours
                    </h3>
                    <canvas id="salesChart" height="100"></canvas>
                </div>

                <!-- Recent Sales -->
                <div class="card">
                    <h3 class="card-title">
                        <i class="fas fa-receipt"></i>
                        Dernières Ventes (15)
                    </h3>
                    <div class="ventes-list">
                        <?php if (empty($ventes)): ?>
                            <div style="text-align: center; padding: 40px; color: #94A3B8;">
                                <i class="fas fa-inbox" style="font-size: 48px; margin-bottom: 10px; opacity: 0.3;"></i>
                                <p>Aucune vente enregistrée</p>
                            </div>
                        <?php else: ?>
                            <?php foreach ($ventes as $vente): ?>
                                <div class="vente-item">
                                    <div class="vente-info">
                                        <div class="vente-date">
                                            <?= date('d/m/Y H:i', strtotime($vente['date_vente'])) ?>
                                        </div>
                                        <div class="vente-details">
                                            <?php if ($vente['prenom']): ?>
                                                <i class="fas fa-user"></i>
                                                <?= htmlspecialchars($vente['prenom'] . ' ' . $vente['nom']) ?>
                                            <?php endif; ?>
                                            <?php if ($vente['numero_transaction']): ?>
                                                • Trans: <?= htmlspecialchars($vente['numero_transaction']) ?>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    <div class="vente-amount">
                                        <div class="vente-quantity">
                                            <?= number_format($vente['quantite'], 2, ',', ' ') ?> L
                                        </div>
                                        <div class="vente-price">
                                            <?= number_format($vente['montant_total'], 0, ',', ' ') ?> MRU
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Sidebar -->
            <div style="display: flex; flex-direction: column; gap: 20px;">
                <!-- Stats 30j -->
                <div class="card">
                    <h3 class="card-title">
                        <i class="fas fa-chart-pie"></i>
                        Stats 30 Jours
                    </h3>
                    <div class="stat-grid">
                        <div class="stat-item">
                            <div class="stat-item-value">
                                <?= number_format($stats['volume_total'], 0, ',', ' ') ?>
                            </div>
                            <div class="stat-item-label">
                                <i class="fas fa-tint"></i> Volume Total (L)
                            </div>
                        </div>

                        <div class="stat-item">
                            <div class="stat-item-value">
                                <?= number_format($stats['ca_total'], 0, ',', ' ') ?>
                            </div>
                            <div class="stat-item-label">
                                <i class="fas fa-euro-sign"></i> CA Total (MRU)
                            </div>
                        </div>

                        <div class="stat-item">
                            <div class="stat-item-value">
                                <?= $stats['nb_ventes'] ?>
                            </div>
                            <div class="stat-item-label">
                                <i class="fas fa-receipt"></i> Nombre Ventes
                            </div>
                        </div>

                        <div class="stat-item">
                            <div class="stat-item-value">
                                <?= number_format($stats['volume_moyen'], 1, ',', ' ') ?>
                            </div>
                            <div class="stat-item-label">
                                <i class="fas fa-chart-bar"></i> Volume Moyen (L)
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Infos Techniques -->
                <div class="card">
                    <h3 class="card-title">
                        <i class="fas fa-cog"></i>
                        Informations Techniques
                    </h3>
                    <div style="display: flex; flex-direction: column; gap: 15px;">
                        <div style="background: var(--light); padding: 15px; border-radius: 10px;">
                            <div style="font-size: 12px; color: #64748B; margin-bottom: 5px;">
                                Cuve Alimentée
                            </div>
                            <div style="font-weight: 700; color: var(--dark);">
                                <?= htmlspecialchars($pompe['nom_cuve']) ?>
                            </div>
                            <div style="font-size: 13px; color: #64748B; margin-top: 5px;">
                                Niveau: <?= number_format($pompe['niveau_actuel'], 0, ',', ' ') ?> / 
                                <?= number_format($pompe['capacite_max'], 0, ',', ' ') ?> L
                            </div>
                        </div>

                        <div style="background: var(--light); padding: 15px; border-radius: 10px;">
                            <div style="font-size: 12px; color: #64748B; margin-bottom: 5px;">
                                Volume Total Distribué
                            </div>
                            <div style="font-weight: 700; color: var(--dark); font-size: 20px;">
                                <?= number_format($pompe['volume_total_distribue'], 0, ',', ' ') ?> L
                            </div>
                        </div>

                        <?php if ($pompe['date_installation']): ?>
                            <div style="background: var(--light); padding: 15px; border-radius: 10px;">
                                <div style="font-size: 12px; color: #64748B; margin-bottom: 5px;">
                                    Date Installation
                                </div>
                                <div style="font-weight: 600; color: var(--dark);">
                                    <?= date('d/m/Y', strtotime($pompe['date_installation'])) ?>
                                </div>
                            </div>
                        <?php endif; ?>

                        <?php if ($pompe['derniere_maintenance']): ?>
                            <div style="background: var(--light); padding: 15px; border-radius: 10px;">
                                <div style="font-size: 12px; color: #64748B; margin-bottom: 5px;">
                                    Dernière Maintenance
                                </div>
                                <div style="font-weight: 600; color: var(--dark);">
                                    <?= date('d/m/Y', strtotime($pompe['derniere_maintenance'])) ?>
                                </div>
                            </div>
                        <?php endif; ?>

                        <?php if ($pompe['prochaine_maintenance']): ?>
                            <div style="background: var(--light); padding: 15px; border-radius: 10px;">
                                <div style="font-size: 12px; color: #64748B; margin-bottom: 5px;">
                                    Prochaine Maintenance
                                </div>
                                <div style="font-weight: 600; color: var(--dark);">
                                    <?= date('d/m/Y', strtotime($pompe['prochaine_maintenance'])) ?>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        const chartData = <?= json_encode($historique) ?>;
        
        const labels = chartData.map(d => {
            const date = new Date(d.date);
            return date.toLocaleDateString('fr-FR', { day: '2-digit', month: 'short' });
        });
        
        const volumes = chartData.map(d => parseFloat(d.volume));
        const ca = chartData.map(d => parseFloat(d.ca));

        const ctx = document.getElementById('salesChart').getContext('2d');
        new Chart(ctx, {
            type: 'bar',
            data: {
                labels: labels,
                datasets: [
                    {
                        label: 'Volume (L)',
                        data: volumes,
                        backgroundColor: 'rgba(37, 99, 235, 0.7)',
                        borderColor: '#2563EB',
                        borderWidth: 2,
                        yAxisID: 'y'
                    },
                    {
                        label: 'CA (MRU)',
                        data: ca,
                        backgroundColor: 'rgba(16, 185, 129, 0.7)',
                        borderColor: '#10B981',
                        borderWidth: 2,
                        yAxisID: 'y1'
                    }
                ]
            },
            options: {
                responsive: true,
                interaction: {
                    mode: 'index',
                    intersect: false,
                },
                scales: {
                    y: {
                        type: 'linear',
                        display: true,
                        position: 'left',
                        title: {
                            display: true,
                            text: 'Volume (L)'
                        }
                    },
                    y1: {
                        type: 'linear',
                        display: true,
                        position: 'right',
                        title: {
                            display: true,
                            text: 'CA (MRU)'
                        },
                        grid: {
                            drawOnChartArea: false,
                        },
                    },
                }
            }
        });

        setTimeout(() => location.reload(), 180000);
    </script>
</body>
</html>
