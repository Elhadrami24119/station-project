<?php
require_once __DIR__ . "/../includes/functions.php";
// pages/dashboard.php

// 1. Vérifier la connexion à la base de données
if (!isset($db) || !$db instanceof PDO) {
    die("<div class='alert alert-danger'>Erreur: connexion à la base de données non initialisée.</div>");
}

// 2. Récupérer les données avec gestion des erreurs
try {
    // Données principales via les fonctions de functions.php
    $totalUsers     = getTotalUsers($db) ?? 0;
    $totalStations  = getTotalStations($db) ?? 0;
    $totalEmployes  = getTotalEmployes($db) ?? 0;
    $ventesJour     = getVentesParJour($db) ?? ['total' => 0, 'nombre' => 0];
    $noteMoyenne    = getNoteMoyenne($db) ?? 0;
    $stations       = getStations($db, 100, 0) ?: [];
    $topCarburants  = getTopCarburant($db, 5) ?: [];


    // ✅ Données graphique ventes 7 derniers jours (avec debug temporaire)
    $ventesParJour = [];
    $debugVentes   = [];
    $debugErreur   = '';

    try {
        // Vérifier que la table et les données existent
        $stmtCheck = $db->query("SELECT COUNT(*) as total, MIN(date_vente) as premiere, MAX(date_vente) as derniere FROM vente");
        $check = $stmtCheck->fetch(PDO::FETCH_ASSOC);
        $debugVentes['table_info'] = $check;

        // Requête principale
        $stmtV = $db->query("
            SELECT
                DATE(date_vente) as date_vente,
                COALESCE(SUM(montant), 0) as total,
                COUNT(*) as nombre
            FROM vente
            WHERE date_vente >= DATE_SUB(CURDATE(), INTERVAL 29 DAY)
            GROUP BY DATE(date_vente)
            ORDER BY date_vente ASC
        ");
        $rawVentes = $stmtV->fetchAll(PDO::FETCH_ASSOC);
        $debugVentes['raw_results'] = $rawVentes;

        $ventesByDate = [];
        foreach ($rawVentes as $v) {
            $ventesByDate[$v['date_vente']] = $v;
        }

        // Si aucun résultat dans les 7 derniers jours, utiliser toutes les données disponibles
        if (empty($rawVentes)) {
            // Prendre les 7 dernières dates avec des ventes, peu importe quand
            $stmtAll = $db->query("
                SELECT
                    DATE(date_vente) as date_vente,
                    COALESCE(SUM(montant), 0) as total,
                    COUNT(*) as nombre
                FROM vente
                GROUP BY DATE(date_vente)
                ORDER BY date_vente DESC
                LIMIT 7
            ");
            $rawVentes = array_reverse($stmtAll->fetchAll(PDO::FETCH_ASSOC));
            foreach ($rawVentes as $v) {
                $ventesByDate[$v['date_vente']] = $v;
            }
            $debugVentes['fallback'] = 'Aucune vente dans les 30 derniers jours — affichage des dernières ventes disponibles';
        }

        // Construire les 30 derniers jours (ou les dates disponibles)
        if (!empty($rawVentes)) {
            foreach ($rawVentes as $v) {
                $ventesParJour[] = [
                    'date'  => $v['date_vente'],
                    'label' => date('D d/m', strtotime($v['date_vente'])),
                    'total' => (float)$v['total'],
                    'count' => (int)$v['nombre']
                ];
            }
        } else {
            // Fallback : 7 jours vides
            for ($i = 6; $i >= 0; $i--) {
                $date = date('Y-m-d', strtotime("-$i days"));
                $ventesParJour[] = [
                    'date'  => $date,
                    'label' => date('D d/m', strtotime($date)),
                    'total' => 0,
                    'count' => 0
                ];
            }
        }
        $debugVentes['ventesParJour'] = $ventesParJour;

    } catch (Exception $e) {
        $debugErreur = $e->getMessage();
        error_log("Erreur graphique ventes: " . $e->getMessage());
        for ($i = 6; $i >= 0; $i--) {
            $date = date('Y-m-d', strtotime("-$i days"));
            $ventesParJour[] = [
                'date'  => $date,
                'label' => date('D d/m', strtotime($date)),
                'total' => 0,
                'count' => 0
            ];
        }
    }

    // ✅ CORRIGÉ : table = "vente" (pas "vente_pompe")
    $stmt = $db->query("SELECT COUNT(*) as total FROM entreprise");
    $totalEntreprises = $stmt->fetch()['total'] ?? 0;

    $stmt = $db->query("SELECT COUNT(*) as total FROM vente WHERE DATE(date_vente) = CURDATE()");
    $ventesJourCount = $stmt->fetch()['total'] ?? 0;

    $stmt = $db->query("SELECT COALESCE(SUM(montant), 0) as total FROM vente WHERE DATE(date_vente) = CURDATE()");
    $revenusJour = $stmt->fetch()['total'] ?? 0;

    // ✅ CORRIGÉ : jointures adaptées à la structure de functions.php
    $stmt = $db->query("
        SELECT 
            v.date_vente,
            v.quantite,
            v.montant,
            c.nom_carburant,
            u.nom,
            u.prenom,
            s.nom_station
        FROM vente v
        JOIN carburant c ON v.id_carburant = c.id_carburant
        JOIN employe e ON v.id_employe = e.id_employe
        JOIN utilisateur u ON e.id_user = u.id_user
        JOIN station s ON e.id_station = s.id_station
        ORDER BY v.date_vente DESC
        LIMIT 10
    ");
    $dernieresVentes = $stmt->fetchAll();

    $stmt = $db->query("SELECT statut, COUNT(*) as nombre FROM station GROUP BY statut");
    $stationsParStatut = $stmt->fetchAll();

} catch (Exception $e) {
    error_log("Dashboard error: " . $e->getMessage());
    $error = "Impossible de charger les données du tableau de bord. Détail: " . $e->getMessage();
}
?>

<?php if (isset($error)): ?>
    <div class="alert alert-danger">
        <i class="fas fa-exclamation-circle"></i>
        <?= htmlspecialchars($error) ?>
    </div>
<?php else: ?>

<!-- ✅ Statistiques -->
<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-card-header">
            <span class="stat-card-title">Utilisateurs</span>
            <div class="stat-card-icon primary"><i class="fas fa-users"></i></div>
        </div>
        <div class="stat-card-value"><?= number_format($totalUsers, 0, ',', ' ') ?></div>
        <div class="stat-card-label">Total des utilisateurs</div>
    </div>

    <div class="stat-card">
        <div class="stat-card-header">
            <span class="stat-card-title">Stations</span>
            <div class="stat-card-icon success"><i class="fas fa-gas-pump"></i></div>
        </div>
        <div class="stat-card-value"><?= number_format($totalStations, 0, ',', ' ') ?></div>
        <div class="stat-card-label">Stations actives</div>
    </div>

    <div class="stat-card">
        <div class="stat-card-header">
            <span class="stat-card-title">Employés</span>
            <div class="stat-card-icon warning"><i class="fas fa-user-tie"></i></div>
        </div>
        <div class="stat-card-value"><?= number_format($totalEmployes, 0, ',', ' ') ?></div>
        <div class="stat-card-label">Total des employés</div>
    </div>

    <div class="stat-card">
        <div class="stat-card-header">
            <span class="stat-card-title">Ventes du jour</span>
            <div class="stat-card-icon info"><i class="fas fa-shopping-cart"></i></div>
        </div>
        <div class="stat-card-value"><?= number_format($ventesJour['total'] ?? 0, 2, ',', ' ') ?> MRU</div>
        <div class="stat-card-label"><?= number_format($ventesJour['nombre'] ?? 0, 0, ',', ' ') ?> transactions</div>
    </div>

    <div class="stat-card">
        <div class="stat-card-header">
            <span class="stat-card-title">Note moyenne</span>
            <div class="stat-card-icon primary"><i class="fas fa-star"></i></div>
        </div>
        <div class="stat-card-value"><?= htmlspecialchars(number_format($noteMoyenne, 2)) ?> / 5</div>
        <div class="stat-card-label">Satisfaction clients</div>
    </div>

    <div class="stat-card">
        <div class="stat-card-header">
            <span class="stat-card-title">Entreprises</span>
            <div class="stat-card-icon warning"><i class="fas fa-building"></i></div>
        </div>
        <div class="stat-card-value"><?= number_format($totalEntreprises) ?></div>
        <div class="stat-card-label">Entreprises partenaires</div>
    </div>
</div>

<!-- ✅ Graphiques et carte -->
<div class="dashboard-grid">

    <!-- Carte des stations -->
    <div class="card large-card">
        <div class="card-header">
            <h2 class="card-title"><i class="fas fa-map-marked-alt"></i> Carte des stations</h2>
        </div>
        <div class="card-body">
            <div id="map" style="height: 400px; border-radius: 10px;"></div>
        </div>
    </div>

    <!-- Graphique carburants -->
    <div class="card">
        <div class="card-header">
            <h3 class="card-title"><i class="fas fa-chart-bar"></i> Carburants les plus vendus</h3>
        </div>
        <div class="card-body">
            <canvas id="topCarburantsChart" height="250"></canvas>
        </div>
    </div>

    <!-- ✅ Graphique ventes 7 derniers jours -->
    <div class="card">
        <div class="card-header">
            <h3 class="card-title"><i class="fas fa-chart-line"></i> Évolution des ventes (<?= count($ventesParJour) ?> derniers jours)</h3>
        </div>
        <div class="card-body">
            <?php if ($debugErreur): ?>
                <div style="background:#fee;padding:10px;border-radius:6px;margin-bottom:10px;font-size:0.85rem;color:#c00;">
                    <strong>Erreur SQL :</strong> <?= htmlspecialchars($debugErreur) ?>
                </div>
            <?php endif; ?>
            <?php if (!empty($debugVentes)): ?>
                <div style="background:#eef4ff;border:1px solid #b3d0ff;padding:10px;border-radius:6px;margin-bottom:10px;font-size:0.8rem;color:#333;">
                    <strong>🔍 Debug graphique :</strong><br>
                    Total ventes en base : <b><?= $debugVentes['table_info']['total'] ?? 'N/A' ?></b><br>
                    Première vente : <?= $debugVentes['table_info']['premiere'] ?? 'N/A' ?><br>
                    Dernière vente : <?= $debugVentes['table_info']['derniere'] ?? 'N/A' ?><br>
                    Résultats 7 jours : <b><?= count($debugVentes['raw_results'] ?? []) ?> lignes</b><br>
                    Données chart : <?= json_encode(array_column($ventesParJour, 'total')) ?>
                </div>
            <?php endif; ?>
            <canvas id="ventesChart" height="250"></canvas>
        </div>
    </div>

</div>

<!-- ✅ Dernières Ventes -->
<div class="card" style="margin-top: 20px;">
    <div class="card-header">
        <h3 class="card-title"><i class="fas fa-history"></i> Dernières Ventes</h3>
        <a href="?page=ventes" class="btn btn-primary btn-sm">
            <i class="fas fa-eye"></i> Voir tout
        </a>
    </div>

    <?php if (empty($dernieresVentes)): ?>
        <div class="empty-state">
            <i class="fas fa-shopping-cart"></i>
            <h3>Aucune vente</h3>
            <p>Aucune vente enregistrée pour le moment</p>
        </div>
    <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Station</th>
                    <th>Employé</th>
                    <th>Carburant</th>
                    <th>Quantité</th>
                    <th>Montant</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($dernieresVentes as $vente): ?>
                    <tr>
                        <td><?= date('d/m/Y H:i', strtotime($vente['date_vente'])) ?></td>
                        <td><?= htmlspecialchars($vente['nom_station'] ?? 'N/A') ?></td>
                        <td><?= htmlspecialchars(($vente['prenom'] ?? '') . ' ' . ($vente['nom'] ?? '')) ?></td>
                        <td><?= htmlspecialchars($vente['nom_carburant'] ?? 'N/A') ?></td>
                        <td><?= number_format($vente['quantite'], 2) ?> L</td>
                        <td><?= number_format($vente['montant'], 0, ',', ' ') ?> MRU</td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>

<!-- ✅ Stations par Statut -->
<div class="card" style="margin-top: 20px;">
    <div class="card-header">
        <h3 class="card-title"><i class="fas fa-chart-pie"></i> Stations par Statut</h3>
    </div>

    <?php if (empty($stationsParStatut)): ?>
        <div class="empty-state">
            <i class="fas fa-gas-pump"></i>
            <h3>Aucune station</h3>
            <p>Aucune station enregistrée</p>
        </div>
    <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th>Statut</th>
                    <th>Nombre</th>
                    <th>Pourcentage</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($stationsParStatut as $stat): ?>
                    <tr>
                        <td>
                            <span class="badge badge-<?= $stat['statut'] === 'active' ? 'success' : 'danger' ?>">
                                <?= ucfirst(htmlspecialchars($stat['statut'])) ?>
                            </span>
                        </td>
                        <td><strong><?= (int)$stat['nombre'] ?></strong></td>
                        <td><?= $totalStations > 0 ? round(($stat['nombre'] / $totalStations) * 100, 1) : 0 ?>%</td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>

<!-- ✅ JavaScript -->
<script>
document.addEventListener('DOMContentLoaded', function () {

    // === 1. Carte Leaflet ===
    const initMap = () => {
        if (typeof L === 'undefined') {
            console.error('Leaflet.js non chargé');
            return;
        }

        const map = L.map('map').setView([18.0735, -15.5833], 6);

        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '&copy; OpenStreetMap',
            maxZoom: 18
        }).addTo(map);

        const stationsData = <?php
            $safeStations = [];
            foreach ($stations as $s) {
                $coords = explode(',', $s['localisation'] ?? '');
                $lat = isset($coords[0]) ? floatval(trim($coords[0])) : null;
                $lng = isset($coords[1]) ? floatval(trim($coords[1])) : null;

                if (!is_numeric($lat) || !is_numeric($lng) || abs($lat) > 90 || abs($lng) > 180) {
                    continue;
                }

                $prixList = [];
                try {
                    $prix = getLastPrix($db, $s['id_station']);
                    foreach ($prix as $p) {
                        $prixList[] = [
                            'carburant' => htmlspecialchars($p['nom_carburant'], ENT_QUOTES, 'UTF-8'),
                            'prix'      => number_format($p['prix'], 2, ',', ' ')
                        ];
                    }
                } catch (Exception $e) {
                    error_log("Erreur prix station {$s['id_station']}: " . $e->getMessage());
                }

                $safeStations[] = [
                    'id'         => (int)$s['id_station'],
                    'nom'        => htmlspecialchars($s['nom_station'], ENT_QUOTES, 'UTF-8'),
                    'entreprise' => htmlspecialchars($s['nom_entreprise'] ?? 'N/A', ENT_QUOTES, 'UTF-8'),
                    'lat'        => $lat,
                    'lng'        => $lng,
                    'prix'       => $prixList
                ];
            }
            echo json_encode($safeStations, JSON_UNESCAPED_UNICODE);
        ?>;

        stationsData.forEach(station => {
            const popupContent = `
                <div style="min-width:220px;">
                    <h4 style="margin:0 0 8px 0; color:#4A90E2;">
                        <i class="fas fa-gas-pump"></i> ${station.nom}
                    </h4>
                    <p style="margin:5px 0; color:#666; font-size:0.9em;">
                        <i class="fas fa-building"></i> ${station.entreprise}
                    </p>
                    ${station.prix.length ? `
                        <p style="margin:8px 0 5px 0; font-weight:600;">Derniers prix :</p>
                        <ul style="margin:5px 0; padding-left:20px;">
                            ${station.prix.map(p => `<li>${p.carburant} : <strong>${p.prix} MRU</strong></li>`).join('')}
                        </ul>
                    ` : '<p style="color:#888;">Aucun prix disponible</p>'}
                </div>
            `;
            L.marker([station.lat, station.lng])
                .addTo(map)
                .bindPopup(popupContent, { maxWidth: 300 });
        });

        console.log(`Carte chargée avec ${stationsData.length} stations`);
    };

    // === 2. Graphiques Chart.js ===
    const initCharts = () => {
        if (typeof Chart === 'undefined') {
            console.error('Chart.js non chargé');
            return;
        }

        // --- Graphique donut : top carburants ---
        const topCarburantsData = <?php
            $labels = [];
            $data   = [];
            $colors = ['#4A90E2', '#667EEA', '#48BB78', '#ED8936', '#F56565'];
            foreach ($topCarburants as $tc) {
                $labels[] = htmlspecialchars($tc['nom_carburant'], ENT_QUOTES, 'UTF-8');
                $data[]   = (float)($tc['total_quantite'] ?? 0);
            }
            echo json_encode([
                'labels' => $labels,
                'data'   => $data,
                'colors' => array_slice($colors, 0, count($data))
            ], JSON_UNESCAPED_UNICODE);
        ?>;

        const topCtx = document.getElementById('topCarburantsChart');
        if (topCtx && topCarburantsData.labels.length > 0) {
            new Chart(topCtx.getContext('2d'), {
                type: 'doughnut',
                data: {
                    labels: topCarburantsData.labels,
                    datasets: [{
                        data: topCarburantsData.data,
                        backgroundColor: topCarburantsData.colors,
                        borderWidth: 0
                    }]
                },
                options: {
                    responsive: true,
                    plugins: {
                        legend: { position: 'bottom', labels: { padding: 15 } },
                        tooltip: {
                            callbacks: {
                                label: ctx => `${ctx.label} : ${ctx.parsed.toLocaleString('fr-FR')} L`
                            }
                        }
                    },
                    cutout: '65%'
                }
            });
        }

        // ✅ Graphique ligne : ventes 7 derniers jours
        const ventesData = <?php
            echo json_encode([
                'labels' => array_column($ventesParJour, 'label'),
                'data'   => array_map(fn($v) => round((float)$v['total'], 2), $ventesParJour),
                'counts' => array_column($ventesParJour, 'count')
            ], JSON_UNESCAPED_UNICODE);
        ?>;

        const ventesCtx = document.getElementById('ventesChart');
        if (ventesCtx) {
            new Chart(ventesCtx.getContext('2d'), {
                type: 'line',
                data: {
                    labels: ventesData.labels,
                    datasets: [{
                        label: 'Ventes (MRU)',
                        data: ventesData.data,
                        borderColor: '#4A90E2',
                        backgroundColor: 'rgba(74, 144, 226, 0.1)',
                        tension: 0.3,
                        fill: true,
                        borderWidth: 2,
                        pointRadius: 5,
                        pointBackgroundColor: '#FFF',
                        pointBorderColor: '#4A90E2',
                        pointHoverRadius: 7,
                        pointHoverBackgroundColor: '#4A90E2'
                    }]
                },
                options: {
                    responsive: true,
                    interaction: { mode: 'index', intersect: false },
                    plugins: {
                        legend: { display: true },
                        tooltip: {
                            callbacks: {
                                label: ctx => `Ventes : ${ctx.parsed.y.toLocaleString('fr-FR')} MRU`,
                                afterLabel: ctx => `Transactions : ${ventesData.counts[ctx.dataIndex]}`
                            }
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: { callback: val => val.toLocaleString('fr-FR') + ' MRU' },
                            grid: { color: 'rgba(0,0,0,0.05)' }
                        },
                        x: { grid: { display: false } }
                    }
                }
            });

            // Message si aucune donnée
            if (!ventesData.data.some(v => v > 0)) {
                const msg = document.createElement('p');
                msg.style.cssText = 'text-align:center;color:#888;margin-top:10px;font-size:0.9rem;';
                msg.textContent = 'Aucune vente enregistrée sur les 7 derniers jours.';
                ventesCtx.parentElement.appendChild(msg);
            }
        }
    };

    // === 3. Lancement ===
    try {
        initMap();
        initCharts();
    } catch (error) {
        console.error('Erreur initialisation dashboard:', error);
    }
});
</script>

<style>
.dashboard-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 20px;
    margin-top: 20px;
}
.large-card { grid-column: 1 / -1; }

.card {
    background: var(--card-bg);
    border-radius: 12px;
    border: 1px solid var(--border-color);
    overflow: hidden;
    transition: transform 0.3s ease, box-shadow 0.3s ease;
}
.card:hover {
    transform: translateY(-5px);
    box-shadow: 0 10px 25px rgba(0,0,0,0.1);
}
.card-header {
    padding: 20px;
    border-bottom: 1px solid var(--border-color);
    background: var(--card-header-bg);
    display: flex;
    justify-content: space-between;
    align-items: center;
}
.card-title {
    margin: 0;
    font-size: 1.1rem;
    color: var(--text-color);
    display: flex;
    align-items: center;
    gap: 10px;
}
.card-body { padding: 20px; }

.stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 15px;
    margin-bottom: 20px;
}
.stat-card {
    background: var(--card-bg);
    border-radius: 10px;
    padding: 20px;
    border: 1px solid var(--border-color);
}
.stat-card-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 15px;
}
.stat-card-title { font-weight: 600; color: var(--text-color); }
.stat-card-icon {
    width: 40px; height: 40px;
    border-radius: 10px;
    display: flex; align-items: center; justify-content: center;
    font-size: 1.2rem;
}
.stat-card-icon.primary { background: #4A90E2; color: white; }
.stat-card-icon.success { background: #48BB78; color: white; }
.stat-card-icon.warning { background: #ED8936; color: white; }
.stat-card-icon.info    { background: #4299E1; color: white; }

.stat-card-value { font-size: 1.8rem; font-weight: 700; color: var(--text-color); margin-bottom: 5px; }
.stat-card-label { font-size: 0.9rem; color: var(--text-secondary); }

/* Mode sombre */
[data-theme="dark"] .card,
[data-theme="dark"] .stat-card { background: #2D3748; border-color: #4A5568; }
[data-theme="dark"] .card-header { background: #1A202C; }

/* Responsive */
@media (max-width: 768px) {
    .dashboard-grid { grid-template-columns: 1fr; }
    .large-card { grid-column: 1; }
}
</style>

<?php endif; ?>