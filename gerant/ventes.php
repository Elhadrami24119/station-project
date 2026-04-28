<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'gerant') {
    header('Location: ../login.php'); exit();
}
require_once __DIR__ . '/../config/database.php';

// Récupérer l'ID de la station du gérant
$stmt = $db->prepare("SELECT id_station FROM station WHERE id_gerant = ?");
$stmt->execute([$_SESSION['user_id']]);
$station = $stmt->fetch();
$id_station = $station['id_station'] ?? null;

if (!$id_station) {
    die("Erreur : Aucune station affectée à ce gérant.");
}

$_SESSION['station_id'] = $id_station;

// Stats jour
$stmt = $db->prepare("
    SELECT 
        COUNT(*) as nb_ventes,
        IFNULL(SUM(quantite), 0) as volume_total,
        IFNULL(SUM(montant), 0) as ca_total
    FROM vente v
    JOIN employe e ON v.id_employe = e.id_employe
    WHERE e.id_station = ?
    AND DATE(v.date_vente) = CURDATE()
");
$stmt->execute([$id_station]);
$stats_jour = $stmt->fetch(PDO::FETCH_ASSOC);

// Stats semaine
$stmt = $db->prepare("
    SELECT 
        COUNT(*) as nb_ventes,
        IFNULL(SUM(quantite), 0) as volume_total,
        IFNULL(SUM(montant), 0) as ca_total
    FROM vente v
    JOIN employe e ON v.id_employe = e.id_employe
    WHERE e.id_station = ?
    AND WEEK(v.date_vente) = WEEK(CURDATE())
");
$stmt->execute([$id_station]);
$stats_semaine = $stmt->fetch(PDO::FETCH_ASSOC);

// Stats mois
$stmt = $db->prepare("
    SELECT 
        COUNT(*) as nb_ventes,
        IFNULL(SUM(quantite), 0) as volume_total,
        IFNULL(SUM(montant), 0) as ca_total
    FROM vente v
    JOIN employe e ON v.id_employe = e.id_employe
    WHERE e.id_station = ?
    AND MONTH(v.date_vente) = MONTH(CURDATE())
");
$stmt->execute([$id_station]);
$stats_mois = $stmt->fetch(PDO::FETCH_ASSOC);

// CA par jour (7 derniers jours)
$stmt = $db->prepare("
    SELECT 
        DATE(v.date_vente) as jour,
        IFNULL(SUM(montant), 0) as ca
    FROM vente v
    JOIN employe e ON v.id_employe = e.id_employe
    WHERE e.id_station = ?
    AND v.date_vente >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
    GROUP BY DATE(v.date_vente)
    ORDER BY jour
");
$stmt->execute([$id_station]);
$ca_journalier = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Top pompes (si la table existe)
$top_pompes = [];
try {
    $stmt = $db->prepare("
        SELECT 
            e.nom as employe_nom,
            e.prenom as employe_prenom,
            c.nom_carburant,
            COUNT(*) as nb_ventes,
            IFNULL(SUM(v.quantite), 0) as volume,
            IFNULL(SUM(v.montant), 0) as ca
        FROM vente v
        JOIN employe emp ON v.id_employe = emp.id_employe
        JOIN carburant c ON v.id_carburant = c.id_carburant
        LEFT JOIN employe e ON v.id_employe = e.id_employe
        WHERE emp.id_station = ?
        AND DATE(v.date_vente) >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
        GROUP BY v.id_employe, v.id_carburant
        ORDER BY ca DESC
        LIMIT 5
    ");
    $stmt->execute([$id_station]);
    $top_pompes = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    // Table pompe n'existe pas, utiliser une version simplifiée
}

// Répartition par mode paiement
$modes_paiement = [];
try {
    $stmt = $db->prepare("
        SELECT 
            mode_paiement,
            COUNT(*) as nombre,
            IFNULL(SUM(montant), 0) as montant
        FROM vente v
        JOIN employe e ON v.id_employe = e.id_employe
        WHERE e.id_station = ?
        AND DATE(v.date_vente) >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
        GROUP BY mode_paiement
    ");
    $stmt->execute([$id_station]);
    $modes_paiement = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    // Colonne mode_paiement n'existe pas
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Ventes - Gérant</title>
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
        .btn-primary { background: linear-gradient(135deg, #2563EB, #7C3AED); color: white; }
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 20px;
            margin-bottom: 30px;
        }
        .stat-card {
            background: white;
            border-radius: 12px;
            padding: 25px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }
        .stat-header {
            font-size: 14px;
            color: #64748B;
            font-weight: 600;
            margin-bottom: 15px;
        }
        .stat-value { font-size: 36px; font-weight: 800; color: #1E293B; margin-bottom: 10px; }
        .stat-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 15px; margin-top: 15px; }
        .stat-mini {
            text-align: center;
            padding: 10px;
            background: #F8FAFC;
            border-radius: 8px;
        }
        .stat-mini-value { font-size: 20px; font-weight: 700; color: #2563EB; }
        .stat-mini-label { font-size: 11px; color: #64748B; margin-top: 3px; }
        .card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            margin-bottom: 25px;
        }
        .card-title { font-size: 20px; font-weight: 700; color: #1E293B; margin-bottom: 20px; }
        .chart-container { position: relative; height: 300px; }
        .table { width: 100%; border-collapse: collapse; }
        .table th {
            background: #F8FAFC;
            padding: 12px;
            text-align: left;
            font-weight: 600;
            color: #64748B;
            font-size: 13px;
            border-bottom: 2px solid #E2E8F0;
        }
        .table td {
            padding: 12px;
            border-bottom: 1px solid #E2E8F0;
            color: #1E293B;
        }
        .table tr:hover { background: #F8FAFC; }

        @media (max-width: 768px) {
            .stats-grid { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <div class="page-title">
                <h1><i class="fas fa-chart-line"></i> Tableau de Bord Ventes</h1>
            </div>
            <div style="display: flex; gap: 10px;">
                <a href="index.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Retour
                </a>
                <a href="statistiques_ventes.php" class="btn btn-primary">
                    <i class="fas fa-chart-bar"></i> Stats Détaillées
                </a>
            </div>
        </div>

        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-header"><i class="fas fa-calendar-day"></i> AUJOURD'HUI</div>
                <div class="stat-value"><?= number_format($stats_jour['ca_total'] ?? 0, 0, ',', ' ') ?> <span style="font-size: 18px; color: #64748B;">MRU</span></div>
                <div class="stat-grid">
                    <div class="stat-mini">
                        <div class="stat-mini-value"><?= $stats_jour['nb_ventes'] ?></div>
                        <div class="stat-mini-label">Ventes</div>
                    </div>
                    <div class="stat-mini">
                        <div class="stat-mini-value"><?= number_format($stats_jour['volume_total'] ?? 0, 0) ?></div>
                        <div class="stat-mini-label">Litres</div>
                    </div>
                    <div class="stat-mini">
                        <div class="stat-mini-value"><?= $stats_jour['nb_ventes'] > 0 ? number_format(($stats_jour['ca_total'] ?? 0) / $stats_jour['nb_ventes'], 0) : 0 ?></div>
                        <div class="stat-mini-label">Moy/Vente</div>
                    </div>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-header"><i class="fas fa-calendar-week"></i> CETTE SEMAINE</div>
                <div class="stat-value"><?= number_format($stats_semaine['ca_total'] ?? 0, 0, ',', ' ') ?> <span style="font-size: 18px; color: #64748B;">MRU</span></div>
                <div class="stat-grid">
                    <div class="stat-mini">
                        <div class="stat-mini-value"><?= $stats_semaine['nb_ventes'] ?></div>
                        <div class="stat-mini-label">Ventes</div>
                    </div>
                    <div class="stat-mini">
                        <div class="stat-mini-value"><?= number_format($stats_semaine['volume_total'] ?? 0, 0) ?></div>
                        <div class="stat-mini-label">Litres</div>
                    </div>
                    <div class="stat-mini">
                        <div class="stat-mini-value"><?= $stats_semaine['nb_ventes'] > 0 ? number_format(($stats_semaine['ca_total'] ?? 0) / 7, 0) : 0 ?></div>
                        <div class="stat-mini-label">CA/Jour</div>
                    </div>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-header"><i class="fas fa-calendar-alt"></i> CE MOIS</div>
                <div class="stat-value"><?= number_format($stats_mois['ca_total'] ?? 0, 0, ',', ' ') ?> <span style="font-size: 18px; color: #64748B;">MRU</span></div>
                <div class="stat-grid">
                    <div class="stat-mini">
                        <div class="stat-mini-value"><?= $stats_mois['nb_ventes'] ?></div>
                        <div class="stat-mini-label">Ventes</div>
                    </div>
                    <div class="stat-mini">
                        <div class="stat-mini-value"><?= number_format($stats_mois['volume_total'] ?? 0, 0) ?></div>
                        <div class="stat-mini-label">Litres</div>
                    </div>
                    <div class="stat-mini">
                        <div class="stat-mini-value"><?= date('d') > 0 ? number_format(($stats_mois['ca_total'] ?? 0) / date('d'), 0) : 0 ?></div>
                        <div class="stat-mini-label">CA/Jour</div>
                    </div>
                </div>
            </div>
        </div>

        <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 25px; margin-bottom: 25px;">
            <div class="card">
                <div class="card-title"><i class="fas fa-chart-area"></i> Évolution CA (7 derniers jours)</div>
                <div class="chart-container">
                    <canvas id="caChart"></canvas>
                </div>
            </div>

            <?php if (!empty($modes_paiement)): ?>
            <div class="card">
                <div class="card-title"><i class="fas fa-credit-card"></i> Modes de Paiement</div>
                <div class="chart-container">
                    <canvas id="paiementChart"></canvas>
                </div>
            </div>
            <?php endif; ?>
        </div>

        <?php if (!empty($top_pompes)): ?>
        <div class="card">
            <div class="card-title"><i class="fas fa-trophy"></i> Top 5 Employés/Carburants (7 jours)</div>
            <table class="table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Employé</th>
                        <th>Carburant</th>
                        <th>Ventes</th>
                        <th>Volume (L)</th>
                        <th>CA (MRU)</th>
                        <th>Moy/Vente</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($top_pompes as $index => $vente): ?>
                        <tr>
                            <td><strong><?= $index + 1 ?></strong></td>
                            <td><strong><?= htmlspecialchars(($vente['employe_prenom'] ?? '') . ' ' . ($vente['employe_nom'] ?? 'N/A')) ?></strong></td>
                            <td><?= htmlspecialchars($vente['nom_carburant']) ?></td>
                            <td><?= $vente['nb_ventes'] ?></td>
                            <td><?= number_format($vente['volume'], 1) ?></td>
                            <td><strong><?= number_format($vente['ca'], 0, ',', ' ') ?></strong></td>
                            <td><?= $vente['nb_ventes'] > 0 ? number_format($vente['ca'] / $vente['nb_ventes'], 0) : 0 ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>

    <script>
        // Graphique CA
        const caCtx = document.getElementById('caChart');
        new Chart(caCtx, {
            type: 'line',
            data: {
                labels: <?= json_encode(array_column($ca_journalier, 'jour')) ?>,
                datasets: [{
                    label: 'CA Journalier (MRU)',
                    data: <?= json_encode(array_column($ca_journalier, 'ca')) ?>,
                    borderColor: '#2563EB',
                    backgroundColor: 'rgba(37, 99, 235, 0.1)',
                    tension: 0.4,
                    fill: true
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } }
            }
        });

        <?php if (!empty($modes_paiement)): ?>
        // Graphique paiements
        const paiementCtx = document.getElementById('paiementChart');
        new Chart(paiementCtx, {
            type: 'doughnut',
            data: {
                labels: <?= json_encode(array_column($modes_paiement, 'mode_paiement')) ?>,
                datasets: [{
                    data: <?= json_encode(array_column($modes_paiement, 'montant')) ?>,
                    backgroundColor: ['#2563EB', '#10B981', '#F59E0B', '#EF4444']
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { position: 'bottom' } }
            }
        });
        <?php endif; ?>

        setTimeout(() => location.reload(), 300000);
    </script>
</body>
</html>