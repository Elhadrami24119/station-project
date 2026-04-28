<?php
// pages/statistiques.php ✅ CORRIGÉ

if (!isset($pdo) && isset($db)) $pdo = $db;
if (!isset($pdo) || !$pdo instanceof PDO) {
    die("<div style='padding:15px;background:#F8D7DA;color:#721C24;border-radius:8px;'>Erreur: connexion non initialisée.</div>");
}

try {
    $topCarburants = $pdo->query("
        SELECT c.nom_carburant,
               COALESCE(SUM(v.quantite),0) as quantite_totale,
               COALESCE(SUM(v.montant),0)  as ca_total,
               COUNT(v.id_vente)           as nb_ventes
        FROM carburant c
        LEFT JOIN vente v ON c.id_carburant = v.id_carburant
        GROUP BY c.id_carburant, c.nom_carburant
        ORDER BY quantite_totale DESC LIMIT 5
    ")->fetchAll(PDO::FETCH_ASSOC);

    $ventesParJour = $pdo->query("
        SELECT DATE(date_vente) as date,
               COALESCE(SUM(montant),0) as total,
               COUNT(*) as nombre
        FROM vente
        WHERE date_vente >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
        GROUP BY DATE(date_vente) ORDER BY date
    ")->fetchAll(PDO::FETCH_ASSOC);

    $topStations = $pdo->query("
        SELECT s.id_station, s.nom_station,
               COALESCE(SUM(v.montant),0) as ca,
               COUNT(v.id_vente)          as nb_ventes
        FROM station s
        LEFT JOIN employe e ON s.id_station = e.id_station
        LEFT JOIN vente v   ON e.id_employe  = v.id_employe
        GROUP BY s.id_station, s.nom_station
        ORDER BY ca DESC LIMIT 5
    ")->fetchAll(PDO::FETCH_ASSOC);

    $statsPaiements = $pdo->query("
        SELECT mode_paiement,
               COUNT(*)               as nombre,
               COALESCE(SUM(montant),0) as total
        FROM paiement GROUP BY mode_paiement ORDER BY total DESC
    ")->fetchAll(PDO::FETCH_ASSOC);

    $statsMonth = $pdo->query("
        SELECT DATE_FORMAT(date_vente,'%Y-%m') as mois,
               COALESCE(SUM(montant),0) as total,
               COUNT(*) as nombre
        FROM vente
        WHERE date_vente >= DATE_SUB(CURDATE(), INTERVAL 12 MONTH)
        GROUP BY DATE_FORMAT(date_vente,'%Y-%m') ORDER BY mois
    ")->fetchAll(PDO::FETCH_ASSOC);

    $totalVentes = $pdo->query("
        SELECT COALESCE(SUM(montant),0)  as total_montant,
               COALESCE(SUM(quantite),0) as total_quantite,
               COUNT(*)                  as nombre_ventes
        FROM vente WHERE date_vente >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
    ")->fetch(PDO::FETCH_ASSOC);

    $totalStations = $pdo->query("SELECT COUNT(*) FROM station")->fetchColumn();
    $totalEmployes = $pdo->query("SELECT COUNT(*) FROM employe")->fetchColumn();
    $totalUsers    = $pdo->query("SELECT COUNT(*) FROM utilisateur")->fetchColumn();

} catch (PDOException $e) {
    error_log('Erreur statistiques: ' . $e->getMessage());
    $topCarburants=[]; $ventesParJour=[]; $topStations=[];
    $statsPaiements=[]; $statsMonth=[];
    $totalVentes=['total_montant'=>0,'total_quantite'=>0,'nombre_ventes'=>0];
    $totalStations=0; $totalEmployes=0; $totalUsers=0;
}

$hasVentes    = !empty($ventesParJour);
$hasStations  = !empty($topStations) && array_sum(array_column($topStations,'ca')) > 0;
$hasPaiements = !empty($statsPaiements);
$hasCarburants= !empty($topCarburants) && array_sum(array_column($topCarburants,'quantite_totale')) > 0;
?>
<style>
.page-header{margin-bottom:20px;padding-bottom:20px;border-bottom:2px solid #E2E8F0}
.page-header h1{margin:0 0 5px 0;font-size:28px;color:#2D3748;display:flex;align-items:center;gap:12px}
.page-header p{color:#718096;margin:0}
.stats-cards{display:grid;grid-template-columns:repeat(auto-fit,minmax(230px,1fr));gap:20px;margin:20px 0}
.stat-card{background:white;border-radius:10px;padding:20px;box-shadow:0 2px 10px rgba(0,0,0,.1);display:flex;align-items:center;gap:20px;transition:transform .3s;border:1px solid #E2E8F0}
.stat-card:hover{transform:translateY(-5px)}
.stat-icon{width:60px;height:60px;border-radius:12px;display:flex;align-items:center;justify-content:center;color:white;font-size:24px;flex-shrink:0}
.stat-content h3{margin:0;font-size:22px;color:#2D3748;font-weight:700}
.stat-content p{margin:5px 0 0 0;color:#718096;font-size:14px}
.stat-content small{color:#A0AEC0;font-size:12px}
.charts-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(400px,1fr));gap:20px;margin-top:20px}
.chart-card{background:white;border-radius:10px;padding:20px;box-shadow:0 2px 10px rgba(0,0,0,.1);border:1px solid #E2E8F0;min-height:380px}
.chart-card-title{margin:0 0 15px 0;font-size:17px;color:#2D3748;font-weight:600;display:flex;align-items:center;gap:8px}
.chart-container{position:relative;height:300px;width:100%;display:block}
.chart-container-tall{position:relative;height:400px;width:100%;display:block}
.chart-container canvas,.chart-container-tall canvas{max-width:100%}
.no-data{display:flex;flex-direction:column;align-items:center;justify-content:center;height:250px;color:#A0AEC0;gap:10px}
.no-data i{font-size:48px;opacity:.4}
.no-data p{margin:0;font-size:15px}
.card{background:white;border-radius:12px;box-shadow:0 2px 8px rgba(0,0,0,.1);overflow:hidden;margin-bottom:20px;border:1px solid #E2E8F0}
.card-header{padding:18px 25px;border-bottom:1px solid #E2E8F0;background:#F7FAFC;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px}
.card-title{margin:0;font-size:17px;font-weight:600;color:#2D3748;display:flex;align-items:center;gap:8px}
.btn{padding:9px 18px;border-radius:8px;font-size:13px;font-weight:600;border:none;cursor:pointer;display:inline-flex;align-items:center;gap:7px;transition:all .3s}
.btn:hover{transform:translateY(-2px);box-shadow:0 5px 15px rgba(0,0,0,.2)}
.btn-success{background:linear-gradient(135deg,#48BB78,#38A169);color:white}
.btn-primary{background:linear-gradient(135deg,#4A90E2,#357ABD);color:white}
table{width:100%;border-collapse:collapse}
th,td{padding:14px 15px;text-align:left;border-bottom:1px solid #E2E8F0}
th{background:#F7FAFC;font-weight:600;color:#2D3748;font-size:12px;text-transform:uppercase;letter-spacing:.5px}
tbody tr:hover{background:#F7FAFC}
@media(max-width:768px){.charts-grid{grid-template-columns:1fr}.stats-cards{grid-template-columns:1fr 1fr}}
@media(max-width:480px){.stats-cards{grid-template-columns:1fr}}
/* Dark mode */
:root{--bg-card:white;--bg-header:#F7FAFC;--text-main:#2D3748;--text-sub:#718096;--border:#E2E8F0;--hover:#F7FAFC}
[data-theme="dark"]{--bg-card:#1A1D23;--bg-header:#0D0F12;--text-main:#FFFFFF;--text-sub:#B8BCC8;--border:#2C2F36;--hover:#242830}
[data-theme="dark"] .stat-card,[data-theme="dark"] .chart-card,[data-theme="dark"] .card{background:var(--bg-card)!important;border-color:var(--border)!important;box-shadow:0 2px 10px rgba(0,0,0,.4)!important}
[data-theme="dark"] .card-header{background:var(--bg-header)!important;border-color:var(--border)!important}
[data-theme="dark"] .stat-content h3,[data-theme="dark"] .card-title,[data-theme="dark"] .chart-card-title,[data-theme="dark"] th,[data-theme="dark"] td,[data-theme="dark"] strong{color:var(--text-main)!important}
[data-theme="dark"] .stat-content p,[data-theme="dark"] .stat-content small{color:var(--text-sub)!important}
[data-theme="dark"] tbody tr:hover{background:var(--hover)!important}
[data-theme="dark"] th{background:var(--bg-header)!important}
[data-theme="dark"] td{border-color:var(--border)!important}
[data-theme="dark"] .page-header{border-bottom-color:var(--border)!important}
[data-theme="dark"] .page-header h1{color:var(--text-main)!important}
[data-theme="dark"] .page-header p{color:var(--text-sub)!important}
[data-theme="dark"] .no-data{color:#4A5568!important}
</style>

<script>(function(){document.documentElement.setAttribute('data-theme',localStorage.getItem('theme')||'light')})();</script>

<div class="page-header">
    <h1><i class="fas fa-chart-pie"></i> Statistiques Avancées</h1>
    <p>Vue d'ensemble des performances du système</p>
</div>

<div style="display:flex;justify-content:flex-end;gap:10px;margin-bottom:20px;">
    <button class="btn btn-success" onclick="window.print()"><i class="fas fa-print"></i> Imprimer</button>
    <!-- ✅ Pas de location.reload() — navigation propre -->
    <button class="btn btn-primary" onclick="window.location.href=window.location.href.split('?')[0]+'?page=statistiques'">
        <i class="fas fa-sync-alt"></i> Actualiser
    </button>
</div>

<!-- Stats globales -->
<div class="stats-cards">
    <div class="stat-card">
        <div class="stat-icon" style="background:linear-gradient(135deg,#667EEA,#764BA2)"><i class="fas fa-chart-line"></i></div>
        <div class="stat-content">
            <h3><?= number_format($totalVentes['total_montant'],2) ?> MRU</h3>
            <p>CA 30 derniers jours</p>
            <small><?= number_format($totalVentes['nombre_ventes']) ?> ventes</small>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon" style="background:linear-gradient(135deg,#48BB78,#38A169)"><i class="fas fa-gas-pump"></i></div>
        <div class="stat-content">
            <h3><?= number_format($totalVentes['total_quantite'],2) ?> L</h3>
            <p>Carburant vendu</p>
            <small>30 derniers jours</small>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon" style="background:linear-gradient(135deg,#ED8936,#DD6B20)"><i class="fas fa-store"></i></div>
        <div class="stat-content">
            <h3><?= number_format($totalStations) ?></h3>
            <p>Stations actives</p>
            <small><?= number_format($totalEmployes) ?> employés</small>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon" style="background:linear-gradient(135deg,#F56565,#E53E3E)"><i class="fas fa-users"></i></div>
        <div class="stat-content">
            <h3><?= number_format($totalUsers) ?></h3>
            <p>Utilisateurs</p>
            <small>Comptes enregistrés</small>
        </div>
    </div>
</div>

<!-- Graphiques -->
<div class="charts-grid">
    <div class="chart-card">
        <h3 class="chart-card-title"><i class="fas fa-chart-line" style="color:#4A90E2;"></i> Ventes des 30 derniers jours</h3>
        <?php if ($hasVentes): ?>
        <div class="chart-container"><canvas id="ventesJourChart"></canvas></div>
        <?php else: ?>
        <div class="no-data"><i class="fas fa-chart-line"></i><p>Aucune donnée de vente</p></div>
        <?php endif; ?>
    </div>

    <div class="chart-card">
        <h3 class="chart-card-title"><i class="fas fa-chart-pie" style="color:#ED8936;"></i> Carburants vendus</h3>
        <?php if ($hasCarburants): ?>
        <div class="chart-container"><canvas id="carburantsChart"></canvas></div>
        <?php else: ?>
        <div class="no-data"><i class="fas fa-gas-pump"></i><p>Aucune vente de carburant</p></div>
        <?php endif; ?>
    </div>

    <div class="chart-card">
        <h3 class="chart-card-title"><i class="fas fa-credit-card" style="color:#48BB78;"></i> Modes de paiement</h3>
        <?php if ($hasPaiements): ?>
        <div class="chart-container"><canvas id="paiementsChart"></canvas></div>
        <?php else: ?>
        <div class="no-data"><i class="fas fa-credit-card"></i><p>Aucun paiement enregistré</p></div>
        <?php endif; ?>
    </div>

    <div class="chart-card">
        <h3 class="chart-card-title"><i class="fas fa-gas-pump" style="color:#9F7AEA;"></i> Top 5 Stations</h3>
        <?php if ($hasStations): ?>
        <div class="chart-container"><canvas id="stationsChart"></canvas></div>
        <?php else: ?>
        <div class="no-data"><i class="fas fa-store"></i><p>Aucune donnée de station</p></div>
        <?php endif; ?>
    </div>
</div>

<?php if (!empty($statsMonth)): ?>
<div class="card" style="margin-top:20px;">
    <div class="card-header">
        <h3 class="card-title"><i class="fas fa-chart-bar"></i> Évolution mensuelle (12 mois)</h3>
    </div>
    <div style="padding:20px;">
        <div class="chart-container-tall"><canvas id="evolutionMensuelleChart"></canvas></div>
    </div>
</div>
<?php endif; ?>

<!-- Classement stations -->
<div class="card" style="margin-top:20px;">
    <div class="card-header">
        <h3 class="card-title"><i class="fas fa-trophy"></i> Classement des stations</h3>
    </div>
    <div style="overflow-x:auto;">
        <table>
            <thead>
                <tr>
                    <th width="70">RANG</th>
                    <th>STATION</th>
                    <th style="text-align:right;">CA TOTAL</th>
                    <th style="text-align:right;">VENTES</th>
                    <th style="text-align:right;">CA MOYEN</th>
                </tr>
            </thead>
            <tbody>
            <?php if ($hasStations):
                $rang=1;
                foreach ($topStations as $st):
                    $ca_moyen = $st['nb_ventes']>0 ? $st['ca']/$st['nb_ventes'] : 0;
            ?>
            <tr>
                <td><strong style="font-size:20px;"><?= $rang==1?'🥇':($rang==2?'🥈':($rang==3?'🥉':$rang)) ?></strong></td>
                <td><strong><?= htmlspecialchars($st['nom_station']) ?></strong></td>
                <td style="text-align:right;"><strong style="color:#48BB78;font-size:15px;"><?= number_format($st['ca'],2) ?> MRU</strong></td>
                <td style="text-align:right;"><?= number_format($st['nb_ventes']) ?></td>
                <td style="text-align:right;"><?= number_format($ca_moyen,2) ?> MRU</td>
            </tr>
            <?php $rang++; endforeach; else: ?>
            <tr>
                <td colspan="5" style="padding:40px;text-align:center;color:#A0AEC0;">
                    <i class="fas fa-chart-bar" style="font-size:40px;opacity:.4;display:block;margin-bottom:10px;"></i>
                    Aucune donnée disponible
                </td>
            </tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
// ✅ Attendre que le DOM et Chart.js soient prêts
document.addEventListener('DOMContentLoaded', function() {

    const isDark    = document.documentElement.getAttribute('data-theme') === 'dark';
    const gridColor = isDark ? 'rgba(255,255,255,0.08)' : 'rgba(0,0,0,0.06)';
    const tickColor = isDark ? '#B8BCC8' : '#718096';
    const legendColor = isDark ? '#E2E8F0' : '#2D3748';

    const defaultFont = { size: 12, family: "'Segoe UI', sans-serif" };

    function makeScales(isHorizontal) {
        const axis = { grid:{color:gridColor}, ticks:{color:tickColor, font:defaultFont} };
        const mruAxis = { ...axis, beginAtZero:true, ticks:{...axis.ticks, callback: v => v.toLocaleString('fr-FR')+' MRU'} };
        return isHorizontal
            ? { x: mruAxis, y: axis }
            : { x: axis,   y: mruAxis };
    }

    const pluginBase = (pos='top') => ({
        legend: { display: true, position: pos, labels: { color: legendColor, font: defaultFont, padding: 15 } },
        tooltip: { callbacks: { label: ctx => ctx.parsed.y !== undefined
            ? ctx.dataset.label + ': ' + ctx.parsed.y.toLocaleString('fr-FR') + ' MRU'
            : ctx.label + ': ' + ctx.parsed.toLocaleString('fr-FR') + ' MRU' } }
    });

<?php if ($hasVentes): ?>
    (function() {
        const el = document.getElementById('ventesJourChart');
        if (!el) return;
        const ventesData = <?= json_encode($ventesParJour) ?>;
        new Chart(el, {
            type: 'line',
            data: {
                labels: ventesData.map(v => {
                    const d = new Date(v.date);
                    return d.toLocaleDateString('fr-FR', {day:'2-digit', month:'short'});
                }),
                datasets: [{
                    label: 'CA (MRU)',
                    data: ventesData.map(v => parseFloat(v.total)),
                    borderColor: '#4A90E2',
                    backgroundColor: 'rgba(74,144,226,0.15)',
                    borderWidth: 3, fill: true, tension: 0.4,
                    pointBackgroundColor: '#4A90E2',
                    pointBorderColor: '#fff',
                    pointRadius: 5, pointHoverRadius: 7
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: pluginBase('top'),
                scales: makeScales(false)
            }
        });
    })();
<?php endif; ?>

<?php if ($hasCarburants): ?>
    (function() {
        const el = document.getElementById('carburantsChart');
        if (!el) return;
        const carburantsData = <?= json_encode($topCarburants) ?>;
        new Chart(el, {
            type: 'doughnut',
            data: {
                labels: carburantsData.map(c => c.nom_carburant),
                datasets: [{
                    data: carburantsData.map(c => parseFloat(c.quantite_totale)),
                    backgroundColor: ['#4A90E2','#48BB78','#ED8936','#F56565','#9F7AEA'],
                    borderWidth: 3,
                    borderColor: isDark ? '#1A1D23' : '#ffffff',
                    hoverOffset: 10
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '60%',
                plugins: {
                    legend: { position:'bottom', labels:{ color:legendColor, font:defaultFont, padding:12 } },
                    tooltip: { callbacks: { label: ctx => ctx.label + ': ' + parseFloat(ctx.raw).toLocaleString('fr-FR') + ' L' } }
                }
            }
        });
    })();
<?php endif; ?>

<?php if ($hasPaiements): ?>
    (function() {
        const el = document.getElementById('paiementsChart');
        if (!el) return;
        const paiementsData = <?= json_encode($statsPaiements) ?>;
        new Chart(el, {
            type: 'pie',
            data: {
                labels: paiementsData.map(p => p.mode_paiement),
                datasets: [{
                    data: paiementsData.map(p => parseFloat(p.total)),
                    backgroundColor: ['#48BB78','#4A90E2','#ED8936','#F56565'],
                    borderWidth: 3,
                    borderColor: isDark ? '#1A1D23' : '#ffffff',
                    hoverOffset: 10
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { position:'bottom', labels:{ color:legendColor, font:defaultFont, padding:12 } },
                    tooltip: { callbacks: { label: ctx => ctx.label + ': ' + parseFloat(ctx.raw).toLocaleString('fr-FR') + ' MRU' } }
                }
            }
        });
    })();
<?php endif; ?>

<?php if ($hasStations): ?>
    (function() {
        const el = document.getElementById('stationsChart');
        if (!el) return;
        const stationsData = <?= json_encode($topStations) ?>;
        new Chart(el, {
            type: 'bar',
            data: {
                labels: stationsData.map(s => s.nom_station),
                datasets: [{
                    label: 'CA (MRU)',
                    data: stationsData.map(s => parseFloat(s.ca)),
                    backgroundColor: [
                        'rgba(102,126,234,0.85)',
                        'rgba(72,187,120,0.85)',
                        'rgba(237,137,54,0.85)',
                        'rgba(245,101,101,0.85)',
                        'rgba(159,122,234,0.85)'
                    ],
                    borderColor: ['#667EEA','#48BB78','#ED8936','#F56565','#9F7AEA'],
                    borderWidth: 2,
                    borderRadius: 8
                }]
            },
            options: {
                indexAxis: 'y',
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false },
                    tooltip: { callbacks: { label: ctx => ' ' + parseFloat(ctx.raw).toLocaleString('fr-FR') + ' MRU' } }
                },
                scales: makeScales(true)
            }
        });
    })();
<?php endif; ?>

<?php if (!empty($statsMonth)): ?>
    (function() {
        const el = document.getElementById('evolutionMensuelleChart');
        if (!el) return;
        const monthData = <?= json_encode($statsMonth) ?>;
        new Chart(el, {
            type: 'bar',
            data: {
                labels: monthData.map(m => {
                    const d = new Date(m.mois + '-01');
                    return d.toLocaleDateString('fr-FR', {month:'short', year:'numeric'});
                }),
                datasets: [{
                    label: 'CA mensuel (MRU)',
                    data: monthData.map(m => parseFloat(m.total)),
                    backgroundColor: 'rgba(74,144,226,0.8)',
                    borderColor: '#4A90E2',
                    borderWidth: 2,
                    borderRadius: 10,
                    borderSkipped: false
                }, {
                    label: 'Nb ventes',
                    data: monthData.map(m => parseFloat(m.nombre)),
                    backgroundColor: 'rgba(72,187,120,0.7)',
                    borderColor: '#48BB78',
                    borderWidth: 2,
                    borderRadius: 10,
                    yAxisID: 'y2'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: pluginBase('top'),
                scales: {
                    x: { grid:{color:gridColor}, ticks:{color:tickColor, font:defaultFont} },
                    y: { beginAtZero:true, grid:{color:gridColor}, ticks:{color:tickColor, font:defaultFont, callback:v=>v.toLocaleString('fr-FR')+' MRU'} },
                    y2: { beginAtZero:true, position:'right', grid:{drawOnChartArea:false}, ticks:{color:tickColor, font:defaultFont} }
                }
            }
        });
    })();
<?php endif; ?>

}); // end DOMContentLoaded
</script>