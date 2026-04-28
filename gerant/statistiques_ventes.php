<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'gerant') {
    header('Location: ../login.php'); exit();
}
require_once __DIR__ . '/../config/database.php';

// ── Récupérer la station du gérant ────────────────────────────
if (!isset($db) && isset($pdo)) $db = $pdo;
$id_station = $_SESSION['station_id'] ?? null;

// Si pas en session, chercher depuis la DB
if (!$id_station) {
    try {
        $s = $db->prepare("SELECT id_station FROM station WHERE id_gerant = ? LIMIT 1");
        $s->execute([$_SESSION['user_id']]);
        $row = $s->fetch(PDO::FETCH_ASSOC);
        $id_station = $row['id_station'] ?? 0;
    } catch (Exception $e) { $id_station = 0; }
}

// ── Période ───────────────────────────────────────────────────
$periode = $_GET['periode'] ?? 'mois';
switch ($periode) {
    case 'semaine':   $date_debut = date('Y-m-d', strtotime('-7 days'));   break;
    case 'trimestre': $date_debut = date('Y-m-d', strtotime('-90 days'));  break;
    case 'annee':     $date_debut = date('Y-m-d', strtotime('-365 days')); break;
    default:          $date_debut = date('Y-m-d', strtotime('-30 days'));
                      $periode = 'mois';
}

// ── Stats depuis table vente (pas vente_pompe) ────────────────
try {
    // Stats globales
    $stmt = $db->prepare("
        SELECT
            COUNT(*)                    AS nb_ventes,
            COALESCE(SUM(v.quantite),0) AS volume_total,
            COALESCE(SUM(v.montant),0)  AS ca_total,
            COALESCE(AVG(v.montant),0)  AS ticket_moyen
        FROM vente v
        JOIN employe e ON v.id_employe = e.id_employe
        WHERE e.id_station = ? AND DATE(v.date_vente) >= ?
    ");
    $stmt->execute([$id_station, $date_debut]);
    $stats = $stmt->fetch(PDO::FETCH_ASSOC);

    // Ventes par carburant
    $stmt2 = $db->prepare("
        SELECT
            c.nom_carburant,
            COUNT(*)                    AS nb_ventes,
            COALESCE(SUM(v.quantite),0) AS volume,
            COALESCE(SUM(v.montant),0)  AS ca,
            COALESCE(AVG(v.montant),0)  AS ticket_moyen
        FROM vente v
        JOIN employe e   ON v.id_employe  = e.id_employe
        JOIN carburant c ON v.id_carburant = c.id_carburant
        WHERE e.id_station = ? AND DATE(v.date_vente) >= ?
        GROUP BY v.id_carburant
        ORDER BY ca DESC
    ");
    $stmt2->execute([$id_station, $date_debut]);
    $par_carburant = $stmt2->fetchAll(PDO::FETCH_ASSOC);

    // Ventes par heure
    $stmt3 = $db->prepare("
        SELECT
            HOUR(v.date_vente)          AS heure,
            COUNT(*)                    AS nb_ventes,
            COALESCE(SUM(v.montant),0)  AS ca
        FROM vente v
        JOIN employe e ON v.id_employe = e.id_employe
        WHERE e.id_station = ? AND DATE(v.date_vente) >= ?
        GROUP BY HOUR(v.date_vente)
        ORDER BY heure
    ");
    $stmt3->execute([$id_station, $date_debut]);
    $par_heure = $stmt3->fetchAll(PDO::FETCH_ASSOC);

    // Ventes par jour de semaine
    $stmt4 = $db->prepare("
        SELECT
            DAYOFWEEK(v.date_vente)     AS jour,
            COUNT(*)                    AS nb_ventes,
            COALESCE(SUM(v.montant),0)  AS ca
        FROM vente v
        JOIN employe e ON v.id_employe = e.id_employe
        WHERE e.id_station = ? AND DATE(v.date_vente) >= ?
        GROUP BY DAYOFWEEK(v.date_vente)
        ORDER BY jour
    ");
    $stmt4->execute([$id_station, $date_debut]);
    $par_jour = $stmt4->fetchAll(PDO::FETCH_ASSOC);

    // Évolution CA par jour (30 derniers jours)
    $stmt5 = $db->prepare("
        SELECT
            DATE(v.date_vente)          AS jour,
            COALESCE(SUM(v.montant),0)  AS ca,
            COUNT(*)                    AS nb_ventes
        FROM vente v
        JOIN employe e ON v.id_employe = e.id_employe
        WHERE e.id_station = ? AND DATE(v.date_vente) >= ?
        GROUP BY DATE(v.date_vente)
        ORDER BY jour
    ");
    $stmt5->execute([$id_station, $date_debut]);
    $evolution = $stmt5->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    $stats         = ['nb_ventes'=>0,'volume_total'=>0,'ca_total'=>0,'ticket_moyen'=>0];
    $par_carburant = [];
    $par_heure     = [];
    $par_jour      = [];
    $evolution     = [];
}

// Sécuriser toutes les valeurs nulles
$stats['nb_ventes']    = (int)($stats['nb_ventes']    ?? 0);
$stats['volume_total'] = (float)($stats['volume_total'] ?? 0);
$stats['ca_total']     = (float)($stats['ca_total']     ?? 0);
$stats['ticket_moyen'] = (float)($stats['ticket_moyen'] ?? 0);

$jours_semaine = ['Dimanche','Lundi','Mardi','Mercredi','Jeudi','Vendredi','Samedi'];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Statistiques Ventes — Gérant</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<style>
*{margin:0;padding:0;box-sizing:border-box}
body{font-family:'Inter',sans-serif;background:linear-gradient(135deg,#667eea,#764ba2);
    min-height:100vh;padding:20px}
.container{max-width:1400px;margin:0 auto}

.header{background:#fff;border-radius:15px;padding:22px 28px;margin-bottom:24px;
    box-shadow:0 10px 25px rgba(0,0,0,.12);
    display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px}
.page-title h1{font-size:24px;color:#1E293B;display:flex;align-items:center;gap:10px}
.page-title p{color:#64748B;margin-top:4px;font-size:13px}

.btn{padding:10px 20px;border-radius:10px;border:none;font-weight:600;cursor:pointer;
    display:inline-flex;align-items:center;gap:8px;text-decoration:none;transition:all .3s}
.btn:hover{transform:translateY(-2px);box-shadow:0 5px 15px rgba(0,0,0,.2)}
.btn-secondary{background:#fff;color:#2563EB;border:2px solid #2563EB}

.filters-bar{background:#fff;border-radius:12px;padding:14px 20px;margin-bottom:22px;
    display:flex;gap:10px;align-items:center;box-shadow:0 4px 12px rgba(0,0,0,.08);flex-wrap:wrap}
.filter-btn{padding:8px 18px;border-radius:8px;border:2px solid #E2E8F0;
    background:#fff;color:#64748B;font-weight:600;cursor:pointer;
    transition:all .3s;text-decoration:none;font-size:13px}
.filter-btn.active{background:#2563EB;color:#fff;border-color:#2563EB}
.filter-btn:hover:not(.active){border-color:#2563EB;color:#2563EB}

.stats-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));
    gap:18px;margin-bottom:22px}
.stat-card{background:#fff;border-radius:12px;padding:20px;
    box-shadow:0 4px 12px rgba(0,0,0,.08);border-left:4px solid}
.stat-card.blue  {border-left-color:#2563EB}
.stat-card.green {border-left-color:#10B981}
.stat-card.orange{border-left-color:#F59E0B}
.stat-card.purple{border-left-color:#8B5CF6}
.stat-icon{width:42px;height:42px;border-radius:10px;
    display:flex;align-items:center;justify-content:center;
    font-size:18px;color:#fff;margin-bottom:12px}
.stat-icon.blue  {background:linear-gradient(135deg,#2563EB,#1D4ED8)}
.stat-icon.green {background:linear-gradient(135deg,#10B981,#059669)}
.stat-icon.orange{background:linear-gradient(135deg,#F59E0B,#D97706)}
.stat-icon.purple{background:linear-gradient(135deg,#8B5CF6,#7C3AED)}
.stat-value{font-size:26px;font-weight:800;color:#1E293B;margin-bottom:4px;line-height:1}
.stat-label{font-size:12px;color:#64748B;font-weight:500}

.charts-row{display:grid;grid-template-columns:1fr 1fr;gap:20px;margin-bottom:20px}
@media(max-width:768px){.charts-row{grid-template-columns:1fr}}

.card{background:#fff;border-radius:15px;padding:22px;
    box-shadow:0 4px 12px rgba(0,0,0,.08);margin-bottom:20px}
.card-title{font-size:17px;font-weight:700;color:#1E293B;
    margin-bottom:18px;display:flex;align-items:center;gap:8px}
.chart-container{position:relative;height:280px}

table{width:100%;border-collapse:collapse}
th{background:#F8FAFC;padding:12px;text-align:left;font-weight:600;
    color:#64748B;font-size:12px;text-transform:uppercase;letter-spacing:.5px}
td{padding:12px;border-bottom:1px solid #F1F5F9;color:#1E293B;font-size:13px}
tbody tr:hover{background:#F8FAFC}
.progress-bar{height:6px;background:#E2E8F0;border-radius:3px;overflow:hidden;margin-top:4px}
.progress-fill{height:100%;background:linear-gradient(90deg,#2563EB,#7C3AED);border-radius:3px}

.empty-msg{text-align:center;padding:40px;color:#94A3B8}
.empty-msg i{font-size:40px;margin-bottom:12px;display:block}
</style>
</head>
<body>
<div class="container">

    <!-- Header -->
    <div class="header">
        <div class="page-title">
            <h1><i class="fas fa-chart-bar" style="color:#2563EB"></i> Statistiques Détaillées</h1>
            <p>Analyse des ventes — Période : <?= [
                'semaine'=>'7 derniers jours','mois'=>'30 derniers jours',
                'trimestre'=>'3 derniers mois','annee'=>'12 derniers mois'
            ][$periode] ?></p>
        </div>
        <a href="ventes.php" class="btn btn-secondary">
            <i class="fas fa-arrow-left"></i> Retour
        </a>
    </div>

    <!-- Filtres -->
    <div class="filters-bar">
        <span style="font-weight:600;color:#1E293B"><i class="fas fa-calendar-alt"></i> Période :</span>
        <a href="?periode=semaine"   class="filter-btn <?= $periode==='semaine'   ? 'active':'' ?>">7 jours</a>
        <a href="?periode=mois"      class="filter-btn <?= $periode==='mois'      ? 'active':'' ?>">30 jours</a>
        <a href="?periode=trimestre" class="filter-btn <?= $periode==='trimestre' ? 'active':'' ?>">3 mois</a>
        <a href="?periode=annee"     class="filter-btn <?= $periode==='annee'     ? 'active':'' ?>">1 an</a>
    </div>

    <!-- Stats -->
    <div class="stats-grid">
        <div class="stat-card blue">
            <div class="stat-icon blue"><i class="fas fa-shopping-cart"></i></div>
            <div class="stat-value"><?= number_format($stats['nb_ventes']) ?></div>
            <div class="stat-label">Transactions</div>
        </div>
        <div class="stat-card green">
            <div class="stat-icon green"><i class="fas fa-money-bill-wave"></i></div>
            <div class="stat-value"><?= number_format($stats['ca_total'], 0, ',', ' ') ?></div>
            <div class="stat-label">CA Total (MRU)</div>
        </div>
        <div class="stat-card orange">
            <div class="stat-icon orange"><i class="fas fa-gas-pump"></i></div>
            <div class="stat-value"><?= number_format($stats['volume_total'], 0, ',', ' ') ?></div>
            <div class="stat-label">Volume total (L)</div>
        </div>
        <div class="stat-card purple">
            <div class="stat-icon purple"><i class="fas fa-receipt"></i></div>
            <div class="stat-value"><?= number_format($stats['ticket_moyen'], 0, ',', ' ') ?></div>
            <div class="stat-label">Ticket moyen (MRU)</div>
        </div>
    </div>

    <!-- Graphiques heure + jour -->
    <div class="charts-row">
        <div class="card">
            <div class="card-title"><i class="fas fa-clock" style="color:#2563EB"></i> Ventes par Heure</div>
            <?php if (empty($par_heure)): ?>
                <div class="empty-msg"><i class="fas fa-chart-bar"></i>Aucune donnée</div>
            <?php else: ?>
            <div class="chart-container"><canvas id="heureChart"></canvas></div>
            <?php endif; ?>
        </div>
        <div class="card">
            <div class="card-title"><i class="fas fa-calendar-week" style="color:#10B981"></i> Ventes par Jour</div>
            <?php if (empty($par_jour)): ?>
                <div class="empty-msg"><i class="fas fa-chart-bar"></i>Aucune donnée</div>
            <?php else: ?>
            <div class="chart-container"><canvas id="jourChart"></canvas></div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Évolution CA -->
    <div class="card">
        <div class="card-title"><i class="fas fa-chart-line" style="color:#8B5CF6"></i> Évolution du CA</div>
        <?php if (empty($evolution)): ?>
            <div class="empty-msg"><i class="fas fa-chart-line"></i>Aucune donnée sur cette période</div>
        <?php else: ?>
        <div class="chart-container" style="height:220px"><canvas id="evolutionChart"></canvas></div>
        <?php endif; ?>
    </div>

    <!-- Tableau par carburant -->
    <div class="card">
        <div class="card-title"><i class="fas fa-oil-can" style="color:#F59E0B"></i> Performance par Carburant</div>
        <?php if (empty($par_carburant)): ?>
            <div class="empty-msg"><i class="fas fa-gas-pump"></i>Aucune vente sur cette période</div>
        <?php else: ?>
        <div style="overflow-x:auto">
        <table>
            <thead>
                <tr>
                    <th>#</th><th>Carburant</th><th>Ventes</th>
                    <th>Volume (L)</th><th>CA (MRU)</th>
                    <th>Ticket moyen</th><th>Part CA</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($par_carburant as $i => $c):
                $pct = $stats['ca_total'] > 0
                    ? round(($c['ca'] / $stats['ca_total']) * 100, 1) : 0;
            ?>
            <tr>
                <td><strong><?= $i+1 ?></strong></td>
                <td><strong><?= htmlspecialchars($c['nom_carburant']) ?></strong></td>
                <td><?= number_format($c['nb_ventes']) ?></td>
                <td><?= number_format($c['volume'], 1, ',', ' ') ?></td>
                <td><strong><?= number_format($c['ca'], 0, ',', ' ') ?></strong></td>
                <td><?= number_format($c['ticket_moyen'], 0, ',', ' ') ?></td>
                <td style="min-width:120px">
                    <?= $pct ?>%
                    <div class="progress-bar">
                        <div class="progress-fill" style="width:<?= $pct ?>%"></div>
                    </div>
                </td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        </div>
        <?php endif; ?>
    </div>

</div>

<script>
const chartDefaults = {
    responsive: true,
    maintainAspectRatio: false,
    plugins: { legend: { display: false } },
    scales: {
        x: { grid: { display: false } },
        y: { grid: { color: '#F1F5F9' }, ticks: { color: '#64748B' } }
    }
};

<?php if (!empty($par_heure)): ?>
new Chart(document.getElementById('heureChart'), {
    type: 'bar',
    data: {
        labels: <?= json_encode(array_map(fn($h) => $h['heure'].'h', $par_heure)) ?>,
        datasets: [{
            label: 'CA (MRU)',
            data: <?= json_encode(array_column($par_heure, 'ca')) ?>,
            backgroundColor: 'rgba(37,99,235,.75)',
            borderRadius: 6,
        }]
    },
    options: { ...chartDefaults,
        plugins: { legend: { display: true, labels: { color:'#64748B' } } }
    }
});
<?php endif; ?>

<?php if (!empty($par_jour)): ?>
new Chart(document.getElementById('jourChart'), {
    type: 'bar',
    data: {
        labels: <?= json_encode(array_map(
            fn($j) => $jours_semaine[($j['jour']-1) % 7], $par_jour
        )) ?>,
        datasets: [{
            label: 'CA (MRU)',
            data: <?= json_encode(array_column($par_jour, 'ca')) ?>,
            backgroundColor: 'rgba(16,185,129,.75)',
            borderRadius: 6,
        }]
    },
    options: { ...chartDefaults,
        plugins: { legend: { display: true, labels: { color:'#64748B' } } }
    }
});
<?php endif; ?>

<?php if (!empty($evolution)): ?>
new Chart(document.getElementById('evolutionChart'), {
    type: 'line',
    data: {
        labels: <?= json_encode(array_map(
            fn($e) => date('d/m', strtotime($e['jour'])), $evolution
        )) ?>,
        datasets: [{
            label: 'CA (MRU)',
            data: <?= json_encode(array_column($evolution, 'ca')) ?>,
            borderColor: '#8B5CF6',
            backgroundColor: 'rgba(139,92,246,.12)',
            borderWidth: 2.5,
            fill: true,
            tension: 0.4,
            pointRadius: 3,
            pointBackgroundColor: '#8B5CF6',
        }]
    },
    options: { ...chartDefaults,
        plugins: { legend: { display: true, labels: { color:'#64748B' } } }
    }
});
<?php endif; ?>
</script>
</body>
</html>