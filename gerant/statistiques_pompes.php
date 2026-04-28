<?php
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'gerant') {
    header('Location: ../login.php');
    exit();
}

require_once __DIR__ . '/../config/database.php';

$id_station = $_SESSION['station_id'] ?? null;

// Stats par pompe (7 derniers jours)
$stmt = $pdo->prepare("
    SELECT p.id_pompe,
           p.numero_pompe,
           p.statut,
           c.nom_cuve,
           car.nom_carburant,
           COALESCE(SUM(vp.quantite), 0) as volume_total,
           COALESCE(SUM(vp.montant_total), 0) as ca_total,
           COUNT(vp.id_vente) as nb_ventes,
           COALESCE(AVG(vp.quantite), 0) as volume_moyen
    FROM pompe p
    JOIN cuve c ON p.id_cuve = c.id_cuve
    JOIN carburant car ON c.id_carburant = car.id_carburant
    LEFT JOIN vente_pompe vp ON p.id_pompe = vp.id_pompe 
        AND vp.date_vente >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
    WHERE p.id_station = ?
    GROUP BY p.id_pompe
    ORDER BY volume_total DESC
");
$stmt->execute([$id_station]);
$stats_pompes = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Taux de disponibilité (30 derniers jours)
$stmt = $pdo->prepare("
    SELECT p.id_pompe,
           p.numero_pompe,
           COUNT(DISTINCT DATE(vp.date_vente)) as jours_actifs,
           30 as jours_total,
           ROUND((COUNT(DISTINCT DATE(vp.date_vente)) / 30) * 100, 1) as taux_dispo
    FROM pompe p
    LEFT JOIN vente_pompe vp ON p.id_pompe = vp.id_pompe 
        AND vp.date_vente >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
    WHERE p.id_station = ?
    GROUP BY p.id_pompe
    ORDER BY taux_dispo DESC
");
$stmt->execute([$id_station]);
$disponibilite = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Performance par heure (7 derniers jours)
$stmt = $pdo->prepare("
    SELECT HOUR(date_vente) as heure,
           SUM(quantite) as volume,
           COUNT(*) as nb_ventes,
           SUM(montant_total) as ca
    FROM vente_pompe vp
    JOIN pompe p ON vp.id_pompe = p.id_pompe
    WHERE p.id_station = ? 
    AND vp.date_vente >= DATE_SUB(NOW(), INTERVAL 7 DAY)
    GROUP BY HOUR(date_vente)
    ORDER BY heure
");
$stmt->execute([$id_station]);
$performance_horaire = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Performance par jour de la semaine
$stmt = $pdo->prepare("
    SELECT DAYOFWEEK(date_vente) as jour_num,
           CASE DAYOFWEEK(date_vente)
               WHEN 1 THEN 'Dimanche'
               WHEN 2 THEN 'Lundi'
               WHEN 3 THEN 'Mardi'
               WHEN 4 THEN 'Mercredi'
               WHEN 5 THEN 'Jeudi'
               WHEN 6 THEN 'Vendredi'
               WHEN 7 THEN 'Samedi'
           END as jour_nom,
           SUM(quantite) as volume,
           SUM(montant_total) as ca,
           COUNT(*) as nb_ventes
    FROM vente_pompe vp
    JOIN pompe p ON vp.id_pompe = p.id_pompe
    WHERE p.id_station = ? 
    AND vp.date_vente >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
    GROUP BY DAYOFWEEK(date_vente)
    ORDER BY jour_num
");
$stmt->execute([$id_station]);
$performance_jour = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Temps moyen entre pannes (calculé à partir des interventions)
$stmt = $pdo->prepare("
    SELECT p.numero_pompe,
           COUNT(i.id_intervention) as nb_pannes,
           DATEDIFF(CURDATE(), MIN(i.date_declaration)) as jours_periode,
           CASE 
               WHEN COUNT(i.id_intervention) > 0 
               THEN ROUND(DATEDIFF(CURDATE(), MIN(i.date_declaration)) / COUNT(i.id_intervention), 1)
               ELSE 0
           END as jours_moyen_entre_pannes
    FROM pompe p
    LEFT JOIN intervention i ON i.equipement LIKE CONCAT('%', p.numero_pompe, '%')
        AND i.type_intervention IN ('panne', 'urgence')
        AND i.date_declaration >= DATE_SUB(CURDATE(), INTERVAL 180 DAY)
    WHERE p.id_station = ?
    GROUP BY p.id_pompe
    ORDER BY jours_moyen_entre_pannes DESC
");
$stmt->execute([$id_station]);
$fiabilite = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Stats globales
$total_volume = array_sum(array_column($stats_pompes, 'volume_total'));
$total_ca = array_sum(array_column($stats_pompes, 'ca_total'));
$total_ventes = array_sum(array_column($stats_pompes, 'nb_ventes'));
$nb_pompes_actives = count(array_filter($stats_pompes, fn($p) => $p['statut'] == 'active'));
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Statistiques Pompes - Gérant</title>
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
            max-width: 1600px;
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

        .btn-secondary {
            background: white;
            color: var(--primary);
            border: 2px solid var(--primary);
        }

        .stats-grid {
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

        .stat-card.primary { border-left-color: var(--primary); }
        .stat-card.success { border-left-color: var(--success); }
        .stat-card.warning { border-left-color: var(--warning); }

        .stat-value {
            font-size: 32px;
            font-weight: 800;
            color: var(--dark);
            margin-bottom: 5px;
        }

        .stat-label {
            font-size: 13px;
            color: #64748B;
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
            color: var(--dark);
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .grid-2col {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 25px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        thead {
            background: var(--light);
        }

        th {
            padding: 15px;
            text-align: left;
            font-weight: 700;
            color: var(--dark);
            font-size: 13px;
            text-transform: uppercase;
        }

        td {
            padding: 15px;
            border-bottom: 1px solid #E2E8F0;
            color: #64748B;
        }

        tbody tr:hover {
            background: #F8FAFC;
        }

        .rank {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 16px;
        }

        .rank.gold {
            background: linear-gradient(135deg, #FFD700, #FFA500);
            color: white;
            box-shadow: 0 4px 10px rgba(255, 215, 0, 0.3);
        }

        .rank.silver {
            background: linear-gradient(135deg, #C0C0C0, #808080);
            color: white;
            box-shadow: 0 4px 10px rgba(192, 192, 192, 0.3);
        }

        .rank.bronze {
            background: linear-gradient(135deg, #CD7F32, #8B4513);
            color: white;
            box-shadow: 0 4px 10px rgba(205, 127, 50, 0.3);
        }

        .rank.normal {
            background: var(--light);
            color: #64748B;
        }

        .badge {
            padding: 6px 14px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 700;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }

        .badge.active {
            background: rgba(16, 185, 129, 0.1);
            color: var(--success);
        }

        .badge.maintenance {
            background: rgba(245, 158, 11, 0.1);
            color: var(--warning);
        }

        .badge.defectueuse {
            background: rgba(239, 68, 68, 0.1);
            color: var(--danger);
        }

        .progress-bar-wrapper {
            width: 100%;
            height: 8px;
            background: #E2E8F0;
            border-radius: 4px;
            overflow: hidden;
        }

        .progress-bar {
            height: 100%;
            background: linear-gradient(90deg, var(--success), #34D399);
            border-radius: 4px;
            transition: width 0.3s ease;
        }

        .chart-container {
            position: relative;
            height: 300px;
        }

        @media (max-width: 1200px) {
            .grid-2col {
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
                    <i class="fas fa-chart-bar"></i>
                    Statistiques des Pompes
                </h1>
            </div>
            <a href="pompes.php" class="btn btn-secondary">
                <i class="fas fa-arrow-left"></i>
                Retour
            </a>
        </div>

        <!-- Stats Globales -->
        <div class="stats-grid">
            <div class="stat-card primary">
                <div class="stat-value"><?= $nb_pompes_actives ?>/<?= count($stats_pompes) ?></div>
                <div class="stat-label">
                    <i class="fas fa-gas-pump"></i> Pompes Actives
                </div>
            </div>

            <div class="stat-card success">
                <div class="stat-value"><?= number_format($total_volume, 0, ',', ' ') ?> L</div>
                <div class="stat-label">
                    <i class="fas fa-tint"></i> Volume Total (7j)
                </div>
            </div>

            <div class="stat-card warning">
                <div class="stat-value"><?= number_format($total_ca, 0, ',', ' ') ?></div>
                <div class="stat-label">
                    <i class="fas fa-euro-sign"></i> CA Total (7j)
                </div>
            </div>

            <div class="stat-card primary">
                <div class="stat-value"><?= $total_ventes ?></div>
                <div class="stat-label">
                    <i class="fas fa-receipt"></i> Nombre Ventes (7j)
                </div>
            </div>

            <div class="stat-card success">
                <div class="stat-value">
                    <?= $total_ventes > 0 ? number_format($total_volume / $total_ventes, 1, ',', ' ') : 0 ?> L
                </div>
                <div class="stat-label">
                    <i class="fas fa-chart-line"></i> Volume Moyen/Vente
                </div>
            </div>
        </div>

        <!-- Classement Performance -->
        <div class="card">
            <div class="card-title">
                <i class="fas fa-trophy"></i>
                Classement Performance (7 derniers jours)
            </div>
            <table>
                <thead>
                    <tr>
                        <th>Rang</th>
                        <th>Pompe</th>
                        <th>Carburant</th>
                        <th>Volume (L)</th>
                        <th>CA (MRU)</th>
                        <th>Nb Ventes</th>
                        <th>Moy/Vente</th>
                        <th>Statut</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($stats_pompes as $index => $stat): ?>
                        <?php
                        $rank_class = 'normal';
                        if ($index === 0) $rank_class = 'gold';
                        elseif ($index === 1) $rank_class = 'silver';
                        elseif ($index === 2) $rank_class = 'bronze';
                        ?>
                        <tr>
                            <td>
                                <span class="rank <?= $rank_class ?>">
                                    <?php if ($index === 0): ?>
                                        <i class="fas fa-crown"></i>
                                    <?php else: ?>
                                        <?= $index + 1 ?>
                                    <?php endif; ?>
                                </span>
                            </td>
                            <td style="font-weight: 700; color: var(--dark);">
                                <?= htmlspecialchars($stat['numero_pompe']) ?>
                            </td>
                            <td>
                                <i class="fas fa-fill-drip"></i>
                                <?= htmlspecialchars($stat['nom_carburant']) ?>
                            </td>
                            <td style="font-weight: 600; color: var(--primary);">
                                <?= number_format($stat['volume_total'], 0, ',', ' ') ?> L
                            </td>
                            <td style="font-weight: 600; color: var(--success);">
                                <?= number_format($stat['ca_total'], 0, ',', ' ') ?>
                            </td>
                            <td><?= $stat['nb_ventes'] ?></td>
                            <td><?= $stat['nb_ventes'] > 0 ? number_format($stat['volume_moyen'], 1, ',', ' ') : 0 ?> L</td>
                            <td>
                                <span class="badge <?= $stat['statut'] ?>">
                                    <?php if ($stat['statut'] == 'active'): ?>
                                        <i class="fas fa-check-circle"></i> Active
                                    <?php elseif ($stat['statut'] == 'maintenance'): ?>
                                        <i class="fas fa-wrench"></i> Maintenance
                                    <?php else: ?>
                                        <i class="fas fa-times-circle"></i> Défectueuse
                                    <?php endif; ?>
                                </span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <!-- Graphiques -->
        <div class="grid-2col">
            <!-- Disponibilité -->
            <div class="card">
                <div class="card-title">
                    <i class="fas fa-check-circle"></i>
                    Taux de Disponibilité (30 jours)
                </div>
                <div style="margin-bottom: 20px;">
                    <?php foreach ($disponibilite as $dispo): ?>
                        <div style="margin-bottom: 15px;">
                            <div style="display: flex; justify-content: space-between; margin-bottom: 5px;">
                                <span style="font-weight: 600; color: var(--dark);">
                                    <?= htmlspecialchars($dispo['numero_pompe']) ?>
                                </span>
                                <span style="font-weight: 700; color: var(--success);">
                                    <?= $dispo['taux_dispo'] ?>%
                                </span>
                            </div>
                            <div class="progress-bar-wrapper">
                                <div class="progress-bar" style="width: <?= $dispo['taux_dispo'] ?>%;"></div>
                            </div>
                            <div style="font-size: 12px; color: #94A3B8; margin-top: 3px;">
                                <?= $dispo['jours_actifs'] ?> jours sur 30
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Performance Horaire -->
            <div class="card">
                <div class="card-title">
                    <i class="fas fa-clock"></i>
                    Performance par Heure (7 jours)
                </div>
                <div class="chart-container">
                    <canvas id="horaireChart"></canvas>
                </div>
            </div>

            <!-- Performance Jour Semaine -->
            <div class="card">
                <div class="card-title">
                    <i class="fas fa-calendar-week"></i>
                    Performance par Jour de la Semaine
                </div>
                <div class="chart-container">
                    <canvas id="jourChart"></canvas>
                </div>
            </div>

            <!-- Fiabilité -->
            <div class="card">
                <div class="card-title">
                    <i class="fas fa-shield-alt"></i>
                    Fiabilité (Jours moyen entre pannes)
                </div>
                <div class="chart-container">
                    <canvas id="fiabiliteChart"></canvas>
                </div>
            </div>
        </div>

        <!-- Insights -->
        <div class="card">
            <div class="card-title">
                <i class="fas fa-lightbulb"></i>
                Insights & Recommandations
            </div>
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 20px;">
                <?php
                // Meilleure pompe
                $best_pompe = $stats_pompes[0] ?? null;
                if ($best_pompe && $best_pompe['volume_total'] > 0):
                ?>
                    <div style="background: rgba(16, 185, 129, 0.05); border-left: 4px solid var(--success); padding: 20px; border-radius: 10px;">
                        <div style="font-weight: 700; color: var(--success); margin-bottom: 10px; display: flex; align-items: center; gap: 10px;">
                            <i class="fas fa-star"></i>
                            Meilleure Performance
                        </div>
                        <div style="color: #64748B; font-size: 14px;">
                            <strong><?= htmlspecialchars($best_pompe['numero_pompe']) ?></strong> 
                            a généré <?= number_format($best_pompe['volume_total'], 0, ',', ' ') ?>L 
                            (<?= number_format(($best_pompe['volume_total'] / $total_volume) * 100, 1) ?>% du total)
                        </div>
                    </div>
                <?php endif; ?>

                <?php
                // Heures de pointe
                if (!empty($performance_horaire)):
                    usort($performance_horaire, fn($a, $b) => $b['volume'] <=> $a['volume']);
                    $heure_pointe = $performance_horaire[0];
                ?>
                    <div style="background: rgba(245, 158, 11, 0.05); border-left: 4px solid var(--warning); padding: 20px; border-radius: 10px;">
                        <div style="font-weight: 700; color: var(--warning); margin-bottom: 10px; display: flex; align-items: center; gap: 10px;">
                            <i class="fas fa-clock"></i>
                            Heure de Pointe
                        </div>
                        <div style="color: #64748B; font-size: 14px;">
                            <strong><?= $heure_pointe['heure'] ?>h-<?= $heure_pointe['heure'] + 1 ?>h</strong> 
                            avec <?= number_format($heure_pointe['volume'], 0, ',', ' ') ?>L distribués 
                            (<?= $heure_pointe['nb_ventes'] ?> ventes)
                        </div>
                    </div>
                <?php endif; ?>

                <?php
                // Meilleur jour
                if (!empty($performance_jour)):
                    usort($performance_jour, fn($a, $b) => $b['volume'] <=> $a['volume']);
                    $best_jour = $performance_jour[0];
                ?>
                    <div style="background: rgba(37, 99, 235, 0.05); border-left: 4px solid var(--primary); padding: 20px; border-radius: 10px;">
                        <div style="font-weight: 700; color: var(--primary); margin-bottom: 10px; display: flex; align-items: center; gap: 10px;">
                            <i class="fas fa-calendar-day"></i>
                            Meilleur Jour
                        </div>
                        <div style="color: #64748B; font-size: 14px;">
                            <strong><?= $best_jour['jour_nom'] ?></strong> 
                            avec <?= number_format($best_jour['volume'], 0, ',', ' ') ?>L en moyenne 
                            (<?= $best_jour['nb_ventes'] ?> ventes)
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script>
        // Chart Performance Horaire
        const horaireData = <?= json_encode($performance_horaire) ?>;
        new Chart(document.getElementById('horaireChart'), {
            type: 'line',
            data: {
                labels: horaireData.map(d => d.heure + 'h'),
                datasets: [{
                    label: 'Volume (L)',
                    data: horaireData.map(d => d.volume),
                    borderColor: '#2563EB',
                    backgroundColor: 'rgba(37, 99, 235, 0.1)',
                    tension: 0.4,
                    fill: true
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: value => value.toLocaleString() + ' L'
                        }
                    }
                }
            }
        });

        // Chart Performance Jour
        const jourData = <?= json_encode($performance_jour) ?>;
        new Chart(document.getElementById('jourChart'), {
            type: 'bar',
            data: {
                labels: jourData.map(d => d.jour_nom),
                datasets: [{
                    label: 'Volume (L)',
                    data: jourData.map(d => d.volume),
                    backgroundColor: 'rgba(16, 185, 129, 0.7)',
                    borderColor: '#10B981',
                    borderWidth: 2
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: value => value.toLocaleString() + ' L'
                        }
                    }
                }
            }
        });

        // Chart Fiabilité
        const fiabiliteData = <?= json_encode($fiabilite) ?>;
        new Chart(document.getElementById('fiabiliteChart'), {
            type: 'bar',
            data: {
                labels: fiabiliteData.map(d => d.numero_pompe),
                datasets: [{
                    label: 'Jours entre pannes',
                    data: fiabiliteData.map(d => d.jours_moyen_entre_pannes),
                    backgroundColor: 'rgba(245, 158, 11, 0.7)',
                    borderColor: '#F59E0B',
                    borderWidth: 2
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: value => value + ' jours'
                        }
                    }
                }
            }
        });
    </script>
</body>
</html>
