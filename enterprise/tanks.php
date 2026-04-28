<?php
// pages/tanks.php ✅ table cuve(id_cuve, id_station, id_carburant, nom_cuve, capacite_max, niveau_actuel, seuil_critique, seuil_alerte, statut)

if (!isset($pdo) && isset($db)) $pdo = $db;
if (!isset($pdo) || !$pdo instanceof PDO) {
    die("<div style='padding:15px;background:#F8D7DA;color:#721C24;border-radius:8px;'>Erreur: connexion non initialisée.</div>");
}

try {
    $cuves = $pdo->query("
        SELECT c.*, s.nom_station, ca.nom_carburant,
               ROUND((c.niveau_actuel / NULLIF(c.capacite_max,0)) * 100, 1) as pourcentage
        FROM cuve c
        LEFT JOIN station s ON c.id_station = s.id_station
        LEFT JOIN carburant ca ON c.id_carburant = ca.id_carburant
        ORDER BY s.nom_station, ca.nom_carburant
    ")->fetchAll(PDO::FETCH_ASSOC);

    $totalCuves     = count($cuves);
    $capaciteTotale = array_sum(array_column($cuves, 'capacite_max'));
    $niveauTotal    = array_sum(array_column($cuves, 'niveau_actuel'));
    $cuvesAlerte    = array_filter($cuves, fn($c) => $c['niveau_actuel'] <= $c['seuil_alerte']);

    $parCarburant = $pdo->query("
        SELECT ca.nom_carburant,
               SUM(c.capacite_max) as capacite_totale,
               SUM(c.niveau_actuel) as stock_actuel
        FROM cuve c JOIN carburant ca ON c.id_carburant = ca.id_carburant
        GROUP BY ca.id_carburant ORDER BY capacite_totale DESC
    ")->fetchAll(PDO::FETCH_ASSOC);

    $stations   = $pdo->query("SELECT * FROM station ORDER BY nom_station")->fetchAll(PDO::FETCH_ASSOC);
    $carburants = $pdo->query("SELECT * FROM carburant ORDER BY nom_carburant")->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    $error = "Erreur: " . $e->getMessage();
    $cuves=[]; $parCarburant=[]; $stations=[]; $carburants=[];
    $totalCuves=0; $capaciteTotale=0; $niveauTotal=0; $cuvesAlerte=[];
}
?>
<style>
.page-header{margin-bottom:30px;padding-bottom:20px;border-bottom:2px solid #E2E8F0}
.page-header h1{margin:0 0 10px 0;font-size:28px;color:#2D3748;display:flex;align-items:center;gap:12px}
.page-header p{color:#718096;margin:0}
.stats-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:15px;margin-bottom:20px}
.stat-card{background:white;border-radius:10px;padding:20px;border:1px solid #E2E8F0;transition:all .3s}
.stat-card:hover{transform:translateY(-3px);box-shadow:0 5px 15px rgba(0,0,0,.1)}
.stat-card-header{display:flex;justify-content:space-between;align-items:center;margin-bottom:15px}
.stat-card-title{font-size:13px;color:#718096;font-weight:600;text-transform:uppercase}
.stat-card-icon{width:45px;height:45px;border-radius:10px;display:flex;align-items:center;justify-content:center;font-size:20px;color:white}
.stat-card-icon.primary{background:linear-gradient(135deg,#4A90E2,#357ABD)}
.stat-card-icon.success{background:linear-gradient(135deg,#48BB78,#38A169)}
.stat-card-icon.warning{background:linear-gradient(135deg,#ED8936,#DD6B20)}
.stat-card-icon.danger{background:linear-gradient(135deg,#F56565,#C53030)}
.stat-card-value{font-size:28px;font-weight:700;color:#2D3748;margin-bottom:5px}
.stat-card-label{font-size:13px;color:#718096}
/* Graphiques taille fixe */
.charts-grid{display:grid;grid-template-columns:1fr 1fr;gap:20px;margin-bottom:20px}
.chart-card{background:white;border-radius:12px;box-shadow:0 2px 8px rgba(0,0,0,.1);padding:20px}
.chart-card h3{margin:0 0 15px 0;font-size:16px;font-weight:600;color:#2D3748;display:flex;align-items:center;gap:8px}
.chart-wrapper{position:relative;height:220px}
.card{background:white;border-radius:12px;box-shadow:0 2px 8px rgba(0,0,0,.1);overflow:hidden;margin-bottom:20px}
.card-header{padding:20px 25px;border-bottom:1px solid #E2E8F0;background:#F7FAFC;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px}
.card-title{margin:0;font-size:18px;font-weight:600;color:#2D3748;display:flex;align-items:center;gap:10px}
.table-responsive{overflow-x:auto}
table{width:100%;border-collapse:collapse}
th,td{padding:12px;text-align:left;border-bottom:1px solid #E2E8F0}
th{background:#F7FAFC;font-weight:600;color:#2D3748;font-size:12px;text-transform:uppercase;letter-spacing:.5px}
tbody tr:hover{background:#F7FAFC}
.progress-bar{display:flex;align-items:center;gap:8px}
.progress-track{flex:1;height:8px;background:#E2E8F0;border-radius:4px;overflow:hidden;min-width:80px}
.progress-fill{height:100%;border-radius:4px}
.badge{padding:4px 10px;border-radius:15px;font-size:11px;font-weight:600;display:inline-block}
.badge-primary{background:#4A90E2;color:white}.badge-secondary{background:#A0AEC0;color:white}
.badge-success{background:#48BB78;color:white}.badge-warning{background:#ED8936;color:white}
.badge-danger{background:#F56565;color:white}.badge-info{background:#4299E1;color:white}
.btn{padding:10px 20px;border-radius:8px;font-size:14px;font-weight:600;border:none;cursor:pointer;display:inline-flex;align-items:center;gap:8px;transition:all .3s}
.btn:hover{transform:translateY(-2px);box-shadow:0 5px 15px rgba(0,0,0,.2)}
.btn-success{background:linear-gradient(135deg,#48BB78,#38A169);color:white}
.btn-primary{background:linear-gradient(135deg,#4A90E2,#357ABD);color:white}
.btn-secondary{background:#E2E8F0;color:#4A5568}
.btn-sm{padding:6px 12px;font-size:13px}
.btn-outline-primary{background:transparent;border:2px solid #4A90E2;color:#4A90E2}
.btn-outline-danger{background:transparent;border:2px solid #F56565;color:#F56565}
.btn-outline-primary:hover{background:#4A90E2;color:white}
.btn-outline-danger:hover{background:#F56565;color:white}
.btn-group{display:flex;gap:5px}
.modal{display:none;position:fixed;top:0;left:0;width:100%;height:100%;z-index:1000;align-items:center;justify-content:center}
.modal-overlay{position:absolute;top:0;left:0;width:100%;height:100%;background:rgba(0,0,0,.5);backdrop-filter:blur(3px)}
.modal-dialog{position:relative;width:90%;max-width:600px;z-index:1001}
.modal-content{background:white;border-radius:12px;box-shadow:0 10px 40px rgba(0,0,0,.3);overflow:hidden;animation:slideDown .3s ease}
@keyframes slideDown{from{opacity:0;transform:translateY(-50px)}to{opacity:1;transform:translateY(0)}}
.modal-header{padding:20px 25px;border-bottom:1px solid #E2E8F0;background:#F7FAFC;display:flex;justify-content:space-between;align-items:center}
.modal-header h3{margin:0;font-size:20px;display:flex;align-items:center;gap:10px}
.modal-close{background:none;border:none;font-size:24px;color:#718096;cursor:pointer;padding:0;width:30px;height:30px;display:flex;align-items:center;justify-content:center}
.modal-close:hover{color:#F56565}
.modal-body{padding:25px;max-height:calc(90vh - 200px);overflow-y:auto}
.modal-footer{padding:15px 25px;border-top:1px solid #E2E8F0;background:#F7FAFC;display:flex;justify-content:flex-end;gap:10px}
.form-grid{display:grid;grid-template-columns:1fr 1fr;gap:15px}
.form-group{margin-bottom:15px}
.form-label{display:block;margin-bottom:8px;font-weight:600;color:#2D3748;font-size:14px}
.form-label.required:after{content:' *';color:#F56565}
.form-control{width:100%;padding:12px 15px;border:2px solid #E2E8F0;border-radius:8px;font-size:14px;transition:all .3s;background:#F7FAFC;box-sizing:border-box}
.form-control:focus{outline:none;border-color:#4A90E2;background:white;box-shadow:0 0 0 3px rgba(74,144,226,.1)}
.form-text{display:block;margin-top:4px;font-size:12px;color:#718096}
.empty-state{padding:60px 20px;text-align:center}
.empty-state i{font-size:64px;color:#CBD5E0;margin-bottom:20px}
.empty-state h3{color:#4A5568;margin-bottom:10px}
.empty-state p{color:#718096;margin-bottom:20px}
.alert-row{background:#FFF5F5!important}
.text-muted{color:#718096}.d-flex{display:flex}.align-items-center{align-items:center}.mr-2{margin-right:.5rem}
.toast-container{position:fixed;top:20px;right:20px;z-index:9999;display:flex;flex-direction:column;gap:10px}
.toast{padding:15px 20px;border-radius:10px;color:white;font-weight:600;font-size:14px;display:flex;align-items:center;gap:10px;box-shadow:0 5px 20px rgba(0,0,0,.2);animation:toastIn .3s ease;min-width:280px}
.toast.success{background:linear-gradient(135deg,#48BB78,#38A169)}
.toast.error{background:linear-gradient(135deg,#F56565,#C53030)}
@keyframes toastIn{from{opacity:0;transform:translateX(100px)}to{opacity:1;transform:translateX(0)}}
@keyframes toastOut{from{opacity:1}to{opacity:0;transform:translateX(100px)}}
:root{--bg-card:white;--bg-header:#F7FAFC;--text-main:#2D3748;--text-sub:#718096;--border:#E2E8F0;--hover:#F7FAFC;--input:#F7FAFC}
[data-theme="dark"]{--bg-card:#1A1D23;--bg-header:#0D0F12;--text-main:#FFFFFF;--text-sub:#B8BCC8;--border:#2C2F36;--hover:#242830;--input:#1A1D23}
[data-theme="dark"] .card,[data-theme="dark"] .stat-card,[data-theme="dark"] .chart-card,[data-theme="dark"] .modal-content{background:var(--bg-card)!important;border-color:var(--border)!important}
[data-theme="dark"] .card-header,[data-theme="dark"] th,[data-theme="dark"] .modal-header,[data-theme="dark"] .modal-footer{background:var(--bg-header)!important;border-color:var(--border)!important}
[data-theme="dark"] .modal-body{background:var(--bg-card)!important}
[data-theme="dark"] .form-control,[data-theme="dark"] input,[data-theme="dark"] select{background:var(--input)!important;color:var(--text-main)!important;border-color:var(--border)!important}
[data-theme="dark"] option{background:var(--bg-card)!important;color:var(--text-main)!important}
[data-theme="dark"] h1,[data-theme="dark"] h3,[data-theme="dark"] .card-title,[data-theme="dark"] .stat-card-value,[data-theme="dark"] .form-label,[data-theme="dark"] td,[data-theme="dark"] th,[data-theme="dark"] strong{color:var(--text-main)!important}
[data-theme="dark"] p,[data-theme="dark"] .stat-card-title,[data-theme="dark"] .stat-card-label,[data-theme="dark"] .form-text,[data-theme="dark"] small{color:var(--text-sub)!important}
[data-theme="dark"] tbody tr:hover{background:var(--hover)!important}
[data-theme="dark"] .btn-secondary{background:var(--border)!important;color:var(--text-main)!important}
[data-theme="dark"] .page-header{border-bottom-color:var(--border)!important}
[data-theme="dark"] .progress-track{background:var(--border)!important}
[data-theme="dark"] .chart-card h3{color:var(--text-main)!important}
@media(max-width:768px){.charts-grid{grid-template-columns:1fr}.form-grid{grid-template-columns:1fr}}
</style>

<script>(function(){document.documentElement.setAttribute('data-theme',localStorage.getItem('theme')||'light')})();</script>
<div class="toast-container" id="toastContainer"></div>

<?php if (isset($error)): ?>
<div style="padding:15px;background:#F8D7DA;color:#721C24;border-radius:8px;margin-bottom:20px;border-left:4px solid #F56565;">
    <i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($error) ?>
</div>
<?php endif; ?>

<div class="page-header">
    <h1><i class="fas fa-database"></i> Gestion des Cuves</h1>
    <p>Monitoring et gestion des cuves de carburant</p>
</div>

<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-card-header"><span class="stat-card-title">Total Cuves</span><div class="stat-card-icon primary"><i class="fas fa-database"></i></div></div>
        <div class="stat-card-value"><?= $totalCuves ?></div>
        <div class="stat-card-label">Cuves installées</div>
    </div>
    <div class="stat-card">
        <div class="stat-card-header"><span class="stat-card-title">Capacité Totale</span><div class="stat-card-icon success"><i class="fas fa-tachometer-alt"></i></div></div>
        <div class="stat-card-value"><?= number_format($capaciteTotale, 0, ',', ' ') ?></div>
        <div class="stat-card-label">Litres (max)</div>
    </div>
    <div class="stat-card">
        <div class="stat-card-header"><span class="stat-card-title">Stock Actuel</span><div class="stat-card-icon warning"><i class="fas fa-fill-drip"></i></div></div>
        <div class="stat-card-value"><?= number_format($niveauTotal, 0, ',', ' ') ?></div>
        <div class="stat-card-label">Litres (<?= $capaciteTotale > 0 ? round(($niveauTotal/$capaciteTotale)*100,1) : 0 ?>%)</div>
    </div>
    <div class="stat-card">
        <div class="stat-card-header"><span class="stat-card-title">Alertes</span><div class="stat-card-icon danger"><i class="fas fa-exclamation-triangle"></i></div></div>
        <div class="stat-card-value"><?= count($cuvesAlerte) ?></div>
        <div class="stat-card-label">Cuves sous seuil</div>
    </div>
</div>

<?php if (!empty($parCarburant)): ?>
<div class="charts-grid">
    <div class="chart-card">
        <h3><i class="fas fa-chart-bar" style="color:#4A90E2;"></i> Stock par Carburant</h3>
        <div class="chart-wrapper"><canvas id="stocksChart"></canvas></div>
    </div>
    <div class="chart-card">
        <h3><i class="fas fa-chart-pie" style="color:#48BB78;"></i> Répartition des Capacités</h3>
        <div class="chart-wrapper"><canvas id="capaciteChart"></canvas></div>
    </div>
</div>
<?php endif; ?>

<?php if (!empty($cuvesAlerte)): ?>
<div class="card">
    <div class="card-header">
        <h3 class="card-title"><i class="fas fa-exclamation-triangle" style="color:#F56565;"></i> Cuves en Alerte</h3>
    </div>
    <div class="table-responsive">
        <table>
            <thead><tr><th>Nom</th><th>Station</th><th>Carburant</th><th>Niveau</th><th>Remplissage</th><th>Seuil alerte</th></tr></thead>
            <tbody>
            <?php foreach ($cuvesAlerte as $c): ?>
            <tr class="alert-row">
                <td><strong><?= htmlspecialchars($c['nom_cuve']) ?></strong></td>
                <td><?= htmlspecialchars($c['nom_station']) ?></td>
                <td><span class="badge badge-primary"><?= htmlspecialchars($c['nom_carburant']) ?></span></td>
                <td><strong style="color:#F56565;"><?= number_format($c['niveau_actuel'],0,',',' ') ?> L</strong></td>
                <td>
                    <div class="progress-bar">
                        <div class="progress-track"><div class="progress-fill" style="width:<?= $c['pourcentage'] ?>%;background:#F56565;"></div></div>
                        <span><?= $c['pourcentage'] ?>%</span>
                    </div>
                </td>
                <td><?= number_format($c['seuil_alerte'],0,',',' ') ?> L</td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>

<div class="card">
    <div class="card-header">
        <h3 class="card-title"><i class="fas fa-list"></i> Toutes les cuves <span class="badge badge-info" style="margin-left:8px;"><?= $totalCuves ?></span></h3>
        <button class="btn btn-success" onclick="openModal('addModal')"><i class="fas fa-plus-circle"></i> Nouvelle cuve</button>
    </div>
    <?php if (empty($cuves)): ?>
    <div class="empty-state">
        <i class="fas fa-database"></i><h3>Aucune cuve</h3>
        <p>Commencez par ajouter votre première cuve</p>
        <button class="btn btn-primary" onclick="openModal('addModal')"><i class="fas fa-plus"></i> Ajouter</button>
    </div>
    <?php else: ?>
    <div class="table-responsive">
        <table>
            <thead><tr><th>ID</th><th>NOM</th><th>STATION</th><th>CARBURANT</th><th>NIVEAU / CAPACITÉ</th><th>STATUT</th><th>ACTIONS</th></tr></thead>
            <tbody>
            <?php foreach ($cuves as $c):
                $pct = $c['pourcentage'] ?? 0;
                $color = $pct < 20 ? '#F56565' : ($pct < 40 ? '#ED8936' : '#48BB78');
                $isAlerte = $c['niveau_actuel'] <= $c['seuil_alerte'];
            ?>
            <tr id="row-<?= $c['id_cuve'] ?>" <?= $isAlerte ? 'class="alert-row"' : '' ?>>
                <td><span class="badge badge-secondary">#<?= $c['id_cuve'] ?></span></td>
                <td><strong><?= htmlspecialchars($c['nom_cuve']) ?></strong></td>
                <td><?= htmlspecialchars($c['nom_station'] ?? 'N/A') ?></td>
                <td><span class="badge badge-primary"><?= htmlspecialchars($c['nom_carburant'] ?? 'N/A') ?></span></td>
                <td style="min-width:200px;">
                    <div class="progress-bar">
                        <div class="progress-track"><div class="progress-fill" style="width:<?= $pct ?>%;background:<?= $color ?>;"></div></div>
                        <span style="white-space:nowrap;font-size:12px;"><?= number_format($c['niveau_actuel'],0,',',' ') ?> / <?= number_format($c['capacite_max'],0,',',' ') ?> L (<?= $pct ?>%)</span>
                    </div>
                </td>
                <td>
                    <?php if ($isAlerte): ?>
                        <span class="badge badge-danger"><i class="fas fa-exclamation-triangle"></i> Alerte</span>
                    <?php else: ?>
                        <span class="badge badge-success"><i class="fas fa-check"></i> Normal</span>
                    <?php endif; ?>
                </td>
                <td>
                    <div class="btn-group">
                        <button class="btn btn-sm btn-outline-primary" onclick='editCuve(<?= json_encode($c, JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_HEX_AMP) ?>)' title="Modifier"><i class="fas fa-edit"></i></button>
                        <button class="btn btn-sm btn-outline-danger" onclick="deleteCuve(<?= $c['id_cuve'] ?>, '<?= htmlspecialchars(addslashes($c['nom_cuve'])) ?>')" title="Supprimer"><i class="fas fa-trash"></i></button>
                    </div>
                </td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>

<!-- Modal Ajout -->
<div id="addModal" class="modal">
    <div class="modal-overlay" onclick="closeModal('addModal')"></div>
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h3><i class="fas fa-plus-circle" style="color:#48BB78;"></i> Ajouter une cuve</h3>
                <button class="modal-close" onclick="closeModal('addModal')">&times;</button>
            </div>
            <form id="addForm">
                <div class="modal-body">
                    <div class="form-group">
                        <label class="form-label required">Nom de la cuve</label>
                        <input type="text" name="nom_cuve" class="form-control" placeholder="Ex: Cuve Diesel 1" required>
                    </div>
                    <div class="form-grid">
                        <div class="form-group">
                            <label class="form-label required">Station</label>
                            <select name="id_station" class="form-control" required>
                                <option value="">-- Choisir --</option>
                                <?php foreach ($stations as $s): ?>
                                    <option value="<?= $s['id_station'] ?>"><?= htmlspecialchars($s['nom_station']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label required">Carburant</label>
                            <select name="id_carburant" class="form-control" required>
                                <option value="">-- Choisir --</option>
                                <?php foreach ($carburants as $ca): ?>
                                    <option value="<?= $ca['id_carburant'] ?>"><?= htmlspecialchars($ca['nom_carburant']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="form-grid">
                        <div class="form-group">
                            <label class="form-label required">Capacité max (L)</label>
                            <input type="number" name="capacite_max" class="form-control" step="0.01" min="1" required placeholder="Ex: 50000">
                        </div>
                        <div class="form-group">
                            <label class="form-label required">Niveau actuel (L)</label>
                            <input type="number" name="niveau_actuel" class="form-control" step="0.01" min="0" required placeholder="Ex: 35000">
                        </div>
                    </div>
                    <div class="form-grid">
                        <div class="form-group">
                            <label class="form-label required">Seuil alerte (L)</label>
                            <input type="number" name="seuil_alerte" class="form-control" step="0.01" min="0" required placeholder="Ex: 10000">
                        </div>
                        <div class="form-group">
                            <label class="form-label required">Seuil critique (L)</label>
                            <input type="number" name="seuil_critique" class="form-control" step="0.01" min="0" required placeholder="Ex: 5000">
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('addModal')"><i class="fas fa-times"></i> Annuler</button>
                    <button type="submit" class="btn btn-success"><i class="fas fa-save"></i> Enregistrer</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Modification -->
<div id="editModal" class="modal">
    <div class="modal-overlay" onclick="closeModal('editModal')"></div>
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h3><i class="fas fa-edit" style="color:#4A90E2;"></i> Modifier la cuve</h3>
                <button class="modal-close" onclick="closeModal('editModal')">&times;</button>
            </div>
            <form id="editForm">
                <input type="hidden" name="id" id="edit_id">
                <div class="modal-body">
                    <div class="form-group">
                        <label class="form-label required">Nom de la cuve</label>
                        <input type="text" name="nom_cuve" id="edit_nom" class="form-control" required>
                    </div>
                    <div class="form-grid">
                        <div class="form-group">
                            <label class="form-label required">Station</label>
                            <select name="id_station" id="edit_station" class="form-control" required>
                                <option value="">-- Choisir --</option>
                                <?php foreach ($stations as $s): ?>
                                    <option value="<?= $s['id_station'] ?>"><?= htmlspecialchars($s['nom_station']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label required">Carburant</label>
                            <select name="id_carburant" id="edit_carburant" class="form-control" required>
                                <option value="">-- Choisir --</option>
                                <?php foreach ($carburants as $ca): ?>
                                    <option value="<?= $ca['id_carburant'] ?>"><?= htmlspecialchars($ca['nom_carburant']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="form-grid">
                        <div class="form-group">
                            <label class="form-label required">Capacité max (L)</label>
                            <input type="number" name="capacite_max" id="edit_capacite" class="form-control" step="0.01" min="1" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label required">Niveau actuel (L)</label>
                            <input type="number" name="niveau_actuel" id="edit_niveau" class="form-control" step="0.01" min="0" required>
                        </div>
                    </div>
                    <div class="form-grid">
                        <div class="form-group">
                            <label class="form-label required">Seuil alerte (L)</label>
                            <input type="number" name="seuil_alerte" id="edit_alerte" class="form-control" step="0.01" min="0" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label required">Seuil critique (L)</label>
                            <input type="number" name="seuil_critique" id="edit_critique" class="form-control" step="0.01" min="0" required>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('editModal')"><i class="fas fa-times"></i> Annuler</button>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Mettre à jour</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
const AJAX_URL = (function() {
    const base = window.location.href.split('?')[0];
    const root = base.substring(0, base.lastIndexOf('/') + 1);
    return root + 'enterprise/tanks_ajax.php';
})();

function showToast(msg,type='success'){const c=document.getElementById('toastContainer');const t=document.createElement('div');t.className=`toast ${type}`;t.innerHTML=`<i class="fas fa-${type==='success'?'check-circle':'exclamation-circle'}"></i> ${msg}`;c.appendChild(t);setTimeout(()=>{t.style.animation='toastOut .3s ease forwards';setTimeout(()=>t.remove(),300);},3000);}
function openModal(id){const m=document.getElementById(id);if(m){m.style.display='flex';document.body.style.overflow='hidden';}}
function closeModal(id){const m=document.getElementById(id);if(m){m.style.display='none';document.body.style.overflow='auto';const f=m.querySelector('form');if(f)f.reset();}}

function editCuve(c) {
    document.getElementById('edit_id').value        = c.id_cuve;
    document.getElementById('edit_nom').value       = c.nom_cuve;
    document.getElementById('edit_station').value   = c.id_station;
    document.getElementById('edit_carburant').value = c.id_carburant;
    document.getElementById('edit_capacite').value  = c.capacite_max;
    document.getElementById('edit_niveau').value    = c.niveau_actuel;
    document.getElementById('edit_alerte').value    = c.seuil_alerte;
    document.getElementById('edit_critique').value  = c.seuil_critique;
    openModal('editModal');
}

function deleteCuve(id, nom) {
    if (!confirm(`Supprimer la cuve "${nom}" ?`)) return;
    const fd=new FormData(); fd.append('action','delete'); fd.append('id',id);
    fetch(AJAX_URL,{method:'POST',body:fd,credentials:'include'})
        .then(r=>{if(!r.headers.get('Content-Type')?.includes('application/json'))return r.text().then(t=>{throw new Error('Réponse invalide: '+t.substring(0,100));});return r.json();})
        .then(data=>{if(data.success){document.getElementById('row-'+id)?.remove();showToast(data.message);}else showToast(data.message,'error');})
        .catch(err=>showToast('Erreur: '+err.message,'error'));
}

document.addEventListener('DOMContentLoaded', function() {
    function submitForm(form, action) {
        if (!form.checkValidity()){form.reportValidity();return;}
        const btn=form.querySelector('button[type="submit"]');
        const orig=btn.innerHTML; btn.innerHTML='<i class="fas fa-spinner fa-spin"></i> Traitement...'; btn.disabled=true;
        const fd=new FormData(form); fd.append('action',action);
        fetch(AJAX_URL,{method:'POST',body:fd,credentials:'include'})
            .then(r=>{if(!r.headers.get('Content-Type')?.includes('application/json'))return r.text().then(t=>{throw new Error('Réponse invalide: '+t.substring(0,150));});return r.json();})
            .then(data=>{
                if(data.success){
                    closeModal(form.closest('.modal')?.id);
                    showToast(data.message);
                    // ✅ Évite "Confirm Form Resubmission" au Ctrl+R
                    setTimeout(()=>{ window.location.href = window.location.href.split('?')[0] + '?page=tanks'; }, 1200);
                } else{showToast(data.message,'error');btn.innerHTML=orig;btn.disabled=false;}
            })
            .catch(err=>{showToast('Erreur: '+err.message,'error');btn.innerHTML=orig;btn.disabled=false;});
    }
    document.getElementById('addForm')?.addEventListener('submit',function(e){e.preventDefault();submitForm(this,'add');});
    document.getElementById('editForm')?.addEventListener('submit',function(e){e.preventDefault();submitForm(this,'update');});
    document.addEventListener('keydown',e=>{if(e.key==='Escape')document.querySelectorAll('.modal').forEach(m=>{if(m.style.display==='flex')closeModal(m.id);});});

    // Graphiques taille fixe (maintainAspectRatio:false + container height:220px)
    const data = <?= json_encode($parCarburant) ?>;
    if (!data.length || typeof Chart==='undefined') return;
    const labels  = data.map(r=>r.nom_carburant);
    const caps    = data.map(r=>parseFloat(r.capacite_totale));
    const stocks  = data.map(r=>parseFloat(r.stock_actuel));
    const colors  = ['#4A90E2','#48BB78','#ED8936','#F56565','#9F7AEA','#667EEA'];

    new Chart(document.getElementById('stocksChart'),{
        type:'bar',
        data:{labels,datasets:[
            {label:'Stock actuel',data:stocks,backgroundColor:'#48BB78',borderRadius:6},
            {label:'Capacité max',data:caps,backgroundColor:'rgba(74,144,226,0.3)',borderRadius:6}
        ]},
        options:{responsive:true,maintainAspectRatio:false,
            plugins:{legend:{position:'top'}},
            scales:{y:{beginAtZero:true,ticks:{callback:v=>v.toLocaleString()+' L'}}}}
    });

    new Chart(document.getElementById('capaciteChart'),{
        type:'doughnut',
        data:{labels,datasets:[{data:caps,backgroundColor:colors.slice(0,labels.length),borderWidth:0}]},
        options:{responsive:true,maintainAspectRatio:false,
            plugins:{legend:{position:'bottom'}},cutout:'60%'}
    });
});
</script>