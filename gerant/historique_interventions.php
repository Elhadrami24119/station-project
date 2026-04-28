<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'gerant') {
    header('Location: ../login.php'); exit();
}
require_once __DIR__ . '/../config/database.php';
$id_station = $_SESSION['station_id'];

// Période (mois par défaut)
$periode = $_GET['periode'] ?? 'mois';

// Calcul dates selon période
$date_debut = '';
$date_fin = date('Y-m-d');

switch ($periode) {
    case 'semaine':
        $date_debut = date('Y-m-d', strtotime('-7 days'));
        break;
    case 'mois':
        $date_debut = date('Y-m-d', strtotime('-30 days'));
        break;
    case '3mois':
        $date_debut = date('Y-m-d', strtotime('-90 days'));
        break;
    case 'annee':
        $date_debut = date('Y-m-d', strtotime('-365 days'));
        break;
}

// Stats période
$stmt = $pdo->prepare("
    SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN statut = 'terminee' THEN 1 ELSE 0 END) as terminees,
        SUM(CASE WHEN type_intervention = 'maintenance' THEN 1 ELSE 0 END) as maintenances,
        SUM(CASE WHEN type_intervention = 'panne' THEN 1 ELSE 0 END) as pannes,
        SUM(CASE WHEN priorite = 'urgente' THEN 1 ELSE 0 END) as urgentes,
        SUM(cout_reel) as cout_total,
        AVG(DATEDIFF(date_fin, date_debut)) as duree_moyenne
    FROM intervention
    WHERE id_station = ?
    AND date_declaration >= ?
    AND date_declaration <= ?
");
$stmt->execute([$id_station, $date_debut, $date_fin]);
$stats = $stmt->fetch(PDO::FETCH_ASSOC);

// Interventions par type
$stmt = $pdo->prepare("
    SELECT type_intervention, COUNT(*) as nombre
    FROM intervention
    WHERE id_station = ?
    AND date_declaration >= ?
    GROUP BY type_intervention
");
$stmt->execute([$id_station, $date_debut]);
$types = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Interventions par mois (derniers 6 mois)
$stmt = $pdo->prepare("
    SELECT 
        DATE_FORMAT(date_declaration, '%Y-%m') as mois,
        COUNT(*) as total,
        SUM(CASE WHEN statut = 'terminee' THEN 1 ELSE 0 END) as terminees
    FROM intervention
    WHERE id_station = ?
    AND date_declaration >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
    GROUP BY DATE_FORMAT(date_declaration, '%Y-%m')
    ORDER BY mois
");
$stmt->execute([$id_station]);
$par_mois = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Top équipements
$stmt = $pdo->prepare("
    SELECT equipement, COUNT(*) as nombre
    FROM intervention
    WHERE id_station = ?
    AND date_declaration >= ?
    GROUP BY equipement
    ORDER BY nombre DESC
    LIMIT 5
");
$stmt->execute([$id_station, $date_debut]);
$top_equipements = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Historique Interventions - Gérant</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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
        .btn-secondary { background: white; color: #2563EB; border: 2px solid #2563EB; }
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
        .stat-card.primary { border-left-color: #2563EB; }
        .stat-card.success { border-left-color: #10B981; }
        .stat-card.warning { border-left-color: #F59E0B; }
        .stat-card.danger { border-left-color: #EF4444; }
        .stat-value { font-size: 32px; font-weight: 800; color: #1E293B; margin-bottom: 5px; }
        .stat-label { font-size: 13px; color: #64748B; }
        .filters-bar {
            background: white;
            border-radius: 12px;
            padding: 15px 20px;
            margin-bottom: 30px;
            display: flex;
            gap: 15px;
            align-items: center;
        }
        .filter-btn {
            padding: 8px 20px;
            border-radius: 8px;
            border: 2px solid #E2E8F0;
            background: white;
            color: #64748B;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            text-decoration: none;
        }
        .filter-btn.active { background: #2563EB; color: white; border-color: #2563EB; }
        .card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            margin-bottom: 25px;
        }
        .card-title { font-size: 20px; font-weight: 700; color: #1E293B; margin-bottom: 20px; }
        .chart-container { position: relative; height: 300px; }
        .top-list { display: flex; flex-direction: column; gap: 10px; }
        .top-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 12px 15px;
            background: #F8FAFC;
            border-radius: 8px;
        }
        .top-rank {
            font-size: 18px;
            font-weight: 800;
            color: #2563EB;
            width: 30px;
        }
        .top-name { flex: 1; font-weight: 600; color: #1E293B; }
        .top-value { font-weight: 700; color: #64748B; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <div class="page-title">
                <h1><i class="fas fa-history"></i> Historique & Statistiques</h1>
            </div>
            <a href="interventions.php" class="btn btn-secondary">
                <i class="fas fa-arrow-left"></i> Retour
            </a>
        </div>

        <div class="filters-bar">
            <span style="font-weight: 600; color: #1E293B;"><i class="fas fa-calendar"></i> Période:</span>
            <a href="?periode=semaine" class="filter-btn <?= $periode == 'semaine' ? 'active' : '' ?>">7 jours</a>
            <a href="?periode=mois" class="filter-btn <?= $periode == 'mois' ? 'active' : '' ?>">30 jours</a>
            <a href="?periode=3mois" class="filter-btn <?= $periode == '3mois' ? 'active' : '' ?>">3 mois</a>
            <a href="?periode=annee" class="filter-btn <?= $periode == 'annee' ? 'active' : '' ?>">1 an</a>
        </div>

        <div class="stats-grid">
            <div class="stat-card primary">
                <div class="stat-value"><?= $stats['total'] ?></div>
                <div class="stat-label"><i class="fas fa-tools"></i> Total Interventions</div>
            </div>
            <div class="stat-card success">
                <div class="stat-value"><?= $stats['terminees'] ?></div>
                <div class="stat-label"><i class="fas fa-check-circle"></i> Terminées</div>
            </div>
            <div class="stat-card warning">
                <div class="stat-value"><?= $stats['maintenances'] ?></div>
                <div class="stat-label"><i class="fas fa-wrench"></i> Maintenances</div>
            </div>
            <div class="stat-card danger">
                <div class="stat-value"><?= $stats['pannes'] ?></div>
                <div class="stat-label"><i class="fas fa-exclamation-triangle"></i> Pannes</div>
            </div>
            <div class="stat-card primary">
                <div class="stat-value"><?= number_format($stats['cout_total'] ?? 0, 0, ',', ' ') ?></div>
                <div class="stat-label"><i class="fas fa-money-bill-wave"></i> Coût Total (MRU)</div>
            </div>
            <div class="stat-card success">
                <div class="stat-value"><?= round($stats['duree_moyenne'] ?? 0, 1) ?></div>
                <div class="stat-label"><i class="fas fa-clock"></i> Durée Moy. (jours)</div>
            </div>
        </div>

        <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 25px; margin-bottom: 25px;">
            <div class="card">
                <div class="card-title"><i class="fas fa-chart-line"></i> Évolution (6 derniers mois)</div>
                <div class="chart-container">
                    <canvas id="evolutionChart"></canvas>
                </div>
            </div>

            <div class="card">
                <div class="card-title"><i class="fas fa-chart-pie"></i> Par Type</div>
                <div class="chart-container">
                    <canvas id="typesChart"></canvas>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-title"><i class="fas fa-trophy"></i> Top 5 Équipements</div>
            <div class="top-list">
                <?php foreach ($top_equipements as $index => $equip): ?>
                    <div class="top-item">
                        <div class="top-rank">#<?= $index + 1 ?></div>
                        <div class="top-name"><?= htmlspecialchars($equip['equipement']) ?></div>
                        <div class="top-value"><?= $equip['nombre'] ?> intervention<?= $equip['nombre'] > 1 ? 's' : '' ?></div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <script>
        // Graphique évolution
        const evolutionCtx = document.getElementById('evolutionChart');
        new Chart(evolutionCtx, {
            type: 'line',
            data: {
                labels: <?= json_encode(array_column($par_mois, 'mois')) ?>,
                datasets: [{
                    label: 'Total',
                    data: <?= json_encode(array_column($par_mois, 'total')) ?>,
                    borderColor: '#2563EB',
                    backgroundColor: 'rgba(37, 99, 235, 0.1)',
                    tension: 0.4
                }, {
                    label: 'Terminées',
                    data: <?= json_encode(array_column($par_mois, 'terminees')) ?>,
                    borderColor: '#10B981',
                    backgroundColor: 'rgba(16, 185, 129, 0.1)',
                    tension: 0.4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { position: 'bottom' } }
            }
        });

        // Graphique types
        const typesCtx = document.getElementById('typesChart');
        new Chart(typesCtx, {
            type: 'doughnut',
            data: {
                labels: <?= json_encode(array_column($types, 'type_intervention')) ?>,
                datasets: [{
                    data: <?= json_encode(array_column($types, 'nombre')) ?>,
                    backgroundColor: ['#2563EB', '#F59E0B', '#EF4444', '#10B981']
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { position: 'bottom' } }
            }
        });
    </script>
</body>
</html>
