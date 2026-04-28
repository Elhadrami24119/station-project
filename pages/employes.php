<?php
// pages/employes.php

if (!isset($pdo) && isset($db)) $pdo = $db;
if (!isset($pdo) || !$pdo instanceof PDO) {
    die("<div class='alert alert-danger'>Erreur: connexion à la base de données non initialisée.</div>");
}

try {
    $stmt = $pdo->query("
        SELECT e.*,
               u.nom, u.prenom, u.email,
               s.nom_station, s.localisation,
               ent.nom_entreprise
        FROM employe e
        LEFT JOIN utilisateur u ON e.id_user = u.id_user
        LEFT JOIN station s ON e.id_station = s.id_station
        LEFT JOIN entreprise ent ON s.id_entreprise = ent.id_entreprise
        ORDER BY u.nom, u.prenom
    ");
    $employes = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $totalEmployes = count($employes);

    $stmt = $pdo->query("
        SELECT u.*
        FROM utilisateur u
        LEFT JOIN employe e ON u.id_user = e.id_user
        WHERE e.id_employe IS NULL AND u.role = 'employe'
        ORDER BY u.nom, u.prenom
    ");
    $usersDisponibles = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Toutes les stations actives
    $stations = $pdo->query("
        SELECT id_station, nom_station
        FROM station
        WHERE statut = 'active'
        ORDER BY nom_station
    ")->fetchAll(PDO::FETCH_ASSOC);
    $totalStations = count($stations);

    // Stations SANS gérant actif
    $stationsSansGerant = $pdo->query("
        SELECT s.id_station, s.nom_station
        FROM station s
        WHERE s.statut = 'active'
          AND s.id_station NOT IN (
              SELECT gs.id_station FROM gerant_station gs WHERE gs.statut = 'actif'
          )
        ORDER BY s.nom_station
    ")->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    $error = "Erreur lors du chargement: " . $e->getMessage();
    $employes = []; $usersDisponibles = []; $stations = []; $stationsSansGerant = [];
}
?>

<style>
.page-header{margin-bottom:30px;padding-bottom:20px;border-bottom:2px solid #E2E8F0}
.page-header h1{margin:0 0 10px 0;font-size:28px;color:#2D3748;display:flex;align-items:center;gap:12px}
.page-header p{color:#718096;margin:0}
.stats-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:15px;margin-bottom:20px}
.stat-card{background:white;border-radius:10px;padding:20px;border:1px solid #E2E8F0;transition:all .3s}
.stat-card:hover{transform:translateY(-3px);box-shadow:0 5px 15px rgba(0,0,0,.1)}
.stat-card-header{display:flex;justify-content:space-between;align-items:center;margin-bottom:15px}
.stat-card-title{font-size:13px;color:#718096;font-weight:600;text-transform:uppercase}
.stat-card-icon{width:45px;height:45px;border-radius:10px;display:flex;align-items:center;justify-content:center;font-size:20px;color:white}
.stat-card-icon.primary{background:linear-gradient(135deg,#4A90E2,#357ABD)}
.stat-card-icon.success{background:linear-gradient(135deg,#48BB78,#38A169)}
.stat-card-icon.warning{background:linear-gradient(135deg,#ED8936,#DD6B20)}
.stat-card-value{font-size:32px;font-weight:700;color:#2D3748;margin-bottom:5px}
.stat-card-label{font-size:13px;color:#718096}
.card{background:white;border-radius:12px;box-shadow:0 2px 8px rgba(0,0,0,.1);overflow:hidden}
.card-header{padding:20px 25px;border-bottom:1px solid #E2E8F0;background:#F7FAFC}
.card-header-flex{display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:15px}
.header-left{display:flex;align-items:center;gap:15px}
.card-title{margin:0;font-size:18px;font-weight:600;color:#2D3748;display:flex;align-items:center;gap:10px}
.table-responsive{overflow-x:auto}
table{width:100%;border-collapse:collapse}
th,td{padding:15px 12px;text-align:left;border-bottom:1px solid #E2E8F0}
th{background-color:#F7FAFC;font-weight:600;color:#2D3748;font-size:12px;text-transform:uppercase;letter-spacing:.5px}
tbody tr:hover{background-color:#F7FAFC}
.avatar-circle{width:40px;height:40px;border-radius:50%;display:inline-flex;align-items:center;justify-content:center;color:white;font-weight:bold;font-size:16px;background:linear-gradient(135deg,#4A90E2,#357ABD)}
.badge{padding:5px 12px;border-radius:15px;font-size:11px;font-weight:600;display:inline-block}
.badge-primary{background:#4A90E2;color:white}
.badge-success{background:#48BB78;color:white}
.badge-info{background:#4299E1;color:white}
.badge-secondary{background:#A0AEC0;color:white}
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
.form-group{margin-bottom:20px}
.form-label{display:block;margin-bottom:8px;font-weight:600;color:#2D3748;font-size:14px}
.form-label.required:after{content:' *';color:#F56565}
.form-control{width:100%;padding:12px 15px;border:2px solid #E2E8F0;border-radius:8px;font-size:14px;transition:all .3s;background:#F7FAFC;box-sizing:border-box}
.form-control:focus{outline:none;border-color:#4A90E2;background:white;box-shadow:0 0 0 3px rgba(74,144,226,.1)}
.form-control:disabled{background:#E2E8F0;cursor:not-allowed;opacity:.6}
.form-text{display:block;margin-top:5px;font-size:12px;color:#718096}
.form-text.warn{color:#D97706;font-weight:600}
.form-text.ok{color:#38A169}
.empty-state{padding:60px 20px;text-align:center}
.empty-state i{font-size:64px;color:#CBD5E0;margin-bottom:20px}
.empty-state h3{color:#4A5568;margin-bottom:10px}
.empty-state p{color:#718096;margin-bottom:20px}
.alert{padding:15px;border-radius:8px;margin-bottom:20px;border-left:4px solid}
.alert-warning{background:#FEF3C7;color:#92400E;border-left-color:#F59E0B}
.d-flex{display:flex}.align-items-center{align-items:center}
.mr-1{margin-right:.25rem}.mr-2{margin-right:.5rem}
.text-muted{color:#718096}.text-truncate{overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.toast-container{position:fixed;top:20px;right:20px;z-index:9999;display:flex;flex-direction:column;gap:10px}
.toast{padding:15px 20px;border-radius:10px;color:white;font-weight:600;font-size:14px;display:flex;align-items:center;gap:10px;box-shadow:0 5px 20px rgba(0,0,0,.2);animation:toastIn .3s ease;min-width:280px}
.toast.success{background:linear-gradient(135deg,#48BB78,#38A169)}
.toast.error{background:linear-gradient(135deg,#F56565,#C53030)}
@keyframes toastIn{from{opacity:0;transform:translateX(100px)}to{opacity:1;transform:translateX(0)}}
@keyframes toastOut{from{opacity:1}to{opacity:0;transform:translateX(100px)}}

:root{--bg-card:white;--bg-header:#F7FAFC;--text-main:#2D3748;--text-sub:#718096;--border:#E2E8F0;--hover:#F7FAFC;--input:#F7FAFC}
[data-theme="dark"]{--bg-card:#1A1D23;--bg-header:#0D0F12;--text-main:#FFFFFF;--text-sub:#B8BCC8;--border:#2C2F36;--hover:#242830;--input:#1A1D23}
[data-theme="dark"] .card,[data-theme="dark"] .stat-card,[data-theme="dark"] .modal-content{background:var(--bg-card)!important;border-color:var(--border)!important}
[data-theme="dark"] .card-header,[data-theme="dark"] th,[data-theme="dark"] .modal-header,[data-theme="dark"] .modal-footer{background:var(--bg-header)!important;border-color:var(--border)!important}
[data-theme="dark"] .modal-body{background:var(--bg-card)!important}
[data-theme="dark"] .form-control,[data-theme="dark"] input,[data-theme="dark"] select{background:var(--input)!important;color:var(--text-main)!important;border-color:var(--border)!important}
[data-theme="dark"] .form-control:disabled{background:var(--border)!important}
[data-theme="dark"] option{background:var(--bg-card)!important;color:var(--text-main)!important}
[data-theme="dark"] h1,[data-theme="dark"] h3,[data-theme="dark"] .card-title,[data-theme="dark"] .stat-card-value,[data-theme="dark"] .form-label,[data-theme="dark"] td,[data-theme="dark"] th,[data-theme="dark"] strong{color:var(--text-main)!important}
[data-theme="dark"] p,[data-theme="dark"] .stat-card-title,[data-theme="dark"] .stat-card-label,[data-theme="dark"] .form-text,[data-theme="dark"] small{color:var(--text-sub)!important}
[data-theme="dark"] tbody tr:hover{background:var(--hover)!important}
[data-theme="dark"] .btn-secondary{background:var(--border)!important;color:var(--text-main)!important}
[data-theme="dark"] .page-header{border-bottom-color:var(--border)!important}
[data-theme="dark"] .alert-warning{background:#3E3420!important;color:#FCD34D!important}
</style>

<script>(function(){const t=localStorage.getItem('theme')||'light';document.documentElement.setAttribute('data-theme',t);})();</script>

<div class="toast-container" id="toastContainer"></div>

<?php if (isset($error)): ?>
<div class="alert" style="background:#F8D7DA;color:#721C24;border-left:4px solid #F56565;">
    <i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($error) ?>
</div>
<?php endif; ?>

<div class="page-header">
    <h1><i class="fas fa-users"></i> Gestion des Employés</h1>
    <p>Gérez les employés affectés aux stations</p>
</div>

<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-card-header"><span class="stat-card-title">Total Employés</span><div class="stat-card-icon primary"><i class="fas fa-users"></i></div></div>
        <div class="stat-card-value"><?= number_format($totalEmployes ?? 0) ?></div>
        <div class="stat-card-label">Employés actifs</div>
    </div>
    <div class="stat-card">
        <div class="stat-card-header"><span class="stat-card-title">Stations</span><div class="stat-card-icon success"><i class="fas fa-gas-pump"></i></div></div>
        <div class="stat-card-value"><?= number_format($totalStations ?? 0) ?></div>
        <div class="stat-card-label">Stations disponibles</div>
    </div>
    <div class="stat-card">
        <div class="stat-card-header"><span class="stat-card-title">Disponibles</span><div class="stat-card-icon warning"><i class="fas fa-user-plus"></i></div></div>
        <div class="stat-card-value"><?= count($usersDisponibles) ?></div>
        <div class="stat-card-label">Utilisateurs libres</div>
    </div>
</div>

<div class="card">
    <div class="card-header card-header-flex">
        <div class="header-left">
            <h3 class="card-title"><i class="fas fa-list"></i> Liste des employés</h3>
            <span class="badge badge-info"><?= $totalEmployes ?> employé(s)</span>
        </div>
        <div class="header-right">
            <button class="btn btn-success" onclick="openModal('addModal')">
                <i class="fas fa-plus-circle"></i> Nouvel employé
            </button>
        </div>
    </div>

    <?php if (empty($employes)): ?>
    <div class="empty-state">
        <i class="fas fa-users"></i>
        <h3>Aucun employé</h3>
        <p>Commencez par affecter votre premier employé à une station</p>
        <button class="btn btn-primary" onclick="openModal('addModal')"><i class="fas fa-plus"></i> Ajouter un employé</button>
    </div>
    <?php else: ?>
    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th width="80">ID</th><th>EMPLOYÉ</th><th>EMAIL</th>
                    <th width="120">POSTE</th><th>STATION</th><th>ENTREPRISE</th><th width="120">ACTIONS</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($employes as $emp): ?>
                <tr id="row-<?= $emp['id_employe'] ?>">
                    <td><span class="badge badge-secondary">#<?= $emp['id_employe'] ?></span></td>
                    <td>
                        <div class="d-flex align-items-center">
                            <div class="avatar-circle mr-2"><?= strtoupper(substr($emp['prenom']??'N',0,1).substr($emp['nom']??'A',0,1)) ?></div>
                            <strong><?= htmlspecialchars(($emp['prenom']??'').' '.($emp['nom']??'')) ?></strong>
                        </div>
                    </td>
                    <td><i class="fas fa-envelope text-muted mr-1"></i><?= htmlspecialchars($emp['email']??'N/A') ?></td>
                    <td><span class="badge badge-primary"><?= htmlspecialchars(ucfirst($emp['poste']??'N/A')) ?></span></td>
                    <td><div class="text-truncate" style="max-width:200px" title="<?= htmlspecialchars($emp['nom_station']??'') ?>"><strong><?= htmlspecialchars($emp['nom_station']??'N/A') ?></strong></div></td>
                    <td><i class="fas fa-building text-muted mr-1"></i><?= htmlspecialchars($emp['nom_entreprise']??'N/A') ?></td>
                    <td>
                        <div class="btn-group">
                            <button class="btn btn-sm btn-outline-primary" onclick='editEmploye(<?= json_encode($emp, JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_HEX_AMP) ?>)' title="Modifier"><i class="fas fa-edit"></i></button>
                            <button class="btn btn-sm btn-outline-danger" onclick="deleteEmploye(<?= $emp['id_employe'] ?>,'<?= htmlspecialchars(addslashes(($emp['prenom']??'').' '.($emp['nom']??''))) ?>')" title="Supprimer"><i class="fas fa-trash"></i></button>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>

<!-- ==================================================
     MODAL AJOUT — ordre original : Utilisateur → Station → Poste
================================================== -->
<div id="addModal" class="modal">
    <div class="modal-overlay" onclick="closeModal('addModal')"></div>
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h3><i class="fas fa-user-plus" style="color:#48BB78"></i> Ajouter un employé</h3>
                <button class="modal-close" onclick="closeModal('addModal')">&times;</button>
            </div>
            <form id="addForm">
                <div class="modal-body">
                    <?php if (empty($usersDisponibles)): ?>
                    <div class="alert alert-warning">
                        <i class="fas fa-exclamation-triangle"></i>
                        Aucun utilisateur disponible. Créez d'abord un utilisateur avec le rôle "Employé".
                    </div>
                    <?php else: ?>

                    <!-- 1. Utilisateur -->
                    <div class="form-group">
                        <label class="form-label required">Utilisateur</label>
                        <select name="id_user" class="form-control" required>
                            <option value="">-- Choisir un utilisateur --</option>
                            <?php foreach ($usersDisponibles as $user): ?>
                            <option value="<?= $user['id_user'] ?>">
                                <?= htmlspecialchars(($user['prenom']??'').' '.($user['nom']??'')) ?>
                                (<?= htmlspecialchars($user['email']??'') ?>)
                            </option>
                            <?php endforeach; ?>
                        </select>
                        <small class="form-text">Seuls les utilisateurs non affectés sont listés</small>
                    </div>

                    <!-- 2. Station (filtrée selon le poste choisi ci-dessous) -->
                    <div class="form-group">
                        <label class="form-label required">Station</label>
                        <select name="id_station" id="add_station" class="form-control" required disabled>
                            <option value="">-- Choisir une station --</option>
                        </select>
                        <small class="form-text" id="add_station_hint">Choisissez un poste pour voir les stations disponibles</small>
                    </div>

                    <!-- 3. Poste -->
                    <div class="form-group">
                        <label class="form-label required">Poste</label>
                        <select name="poste" id="add_poste" class="form-control" required>
                            <option value="">-- Choisir un poste --</option>
                            <option value="pompiste">Pompiste</option>
                            <option value="caissier">Caissier</option>
                            <option value="technicien">Technicien</option>
                            <option value="superviseur">Superviseur</option>
                            <option value="gerant">Gérant</option>
                        </select>
                    </div>

                    <?php endif; ?>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('addModal')"><i class="fas fa-times"></i> Annuler</button>
                    <?php if (!empty($usersDisponibles)): ?>
                    <button type="submit" class="btn btn-success"><i class="fas fa-save"></i> Enregistrer</button>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ==================================================
     MODAL MODIFICATION — ordre : Employé (disabled) → Station → Poste
================================================== -->
<div id="editModal" class="modal">
    <div class="modal-overlay" onclick="closeModal('editModal')"></div>
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h3><i class="fas fa-user-edit" style="color:#4A90E2"></i> Modifier l'employé</h3>
                <button class="modal-close" onclick="closeModal('editModal')">&times;</button>
            </div>
            <form id="editForm">
                <input type="hidden" name="id" id="edit_id">
                <div class="modal-body">

                    <div class="form-group">
                        <label class="form-label">Employé</label>
                        <input type="text" id="edit_nom_complet" class="form-control" disabled>
                        <small class="form-text">L'employé ne peut pas être modifié</small>
                    </div>

                    <!-- Station (filtrée selon le poste) -->
                    <div class="form-group">
                        <label class="form-label required">Station</label>
                        <select name="id_station" id="edit_station" class="form-control" required disabled>
                            <option value="">-- Choisir une station --</option>
                        </select>
                        <small class="form-text" id="edit_station_hint">Choisissez un poste pour voir les stations disponibles</small>
                    </div>

                    <!-- Poste -->
                    <div class="form-group">
                        <label class="form-label required">Poste</label>
                        <select name="poste" id="edit_poste" class="form-control" required>
                            <option value="">-- Choisir un poste --</option>
                            <option value="pompiste">Pompiste</option>
                            <option value="caissier">Caissier</option>
                            <option value="technicien">Technicien</option>
                            <option value="superviseur">Superviseur</option>
                            <option value="gerant">Gérant</option>
                        </select>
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

<!-- Données PHP → JS -->
<script>
const STATIONS_TOUTES      = <?= json_encode(array_values($stations), JSON_UNESCAPED_UNICODE) ?>;
const STATIONS_SANS_GERANT = <?= json_encode(array_values($stationsSansGerant), JSON_UNESCAPED_UNICODE) ?>;
const AJAX_URL = 'employes_ajax.php';

/* Toast */
function showToast(msg, type) {
    type = type || 'success';
    var c = document.getElementById('toastContainer');
    var t = document.createElement('div');
    t.className = 'toast ' + type;
    t.innerHTML = '<i class="fas fa-' + (type === 'success' ? 'check-circle' : 'exclamation-circle') + '"></i> ' + msg;
    c.appendChild(t);
    setTimeout(function () { t.style.animation = 'toastOut .3s ease forwards'; setTimeout(function () { t.remove(); }, 300); }, 3000);
}

/* Modals */
function openModal(id) {
    var m = document.getElementById(id);
    if (m) { m.style.display = 'flex'; document.body.style.overflow = 'hidden'; }
}
function closeModal(id) {
    var m = document.getElementById(id);
    if (!m) return;
    m.style.display = 'none'; document.body.style.overflow = 'auto';
    var f = m.querySelector('form'); if (f) f.reset();
    resetStationField('add'); resetStationField('edit');
}
function resetStationField(prefix) {
    var sel  = document.getElementById(prefix + '_station');
    var hint = document.getElementById(prefix + '_station_hint');
    if (sel)  { sel.innerHTML = '<option value="">-- Choisir une station --</option>'; sel.disabled = true; }
    if (hint) { hint.textContent = 'Choisissez un poste pour voir les stations disponibles'; hint.className = 'form-text'; }
}

/* Remplissage dynamique */
function updateStationSelect(selStation, hint, poste, currentValue) {
    selStation.innerHTML = '';
    selStation.disabled  = true;
    hint.className = 'form-text';

    if (!poste) {
        selStation.innerHTML = '<option value="">-- Choisir une station --</option>';
        hint.textContent = 'Choisissez un poste pour voir les stations disponibles';
        return;
    }

    var liste;
    if (poste === 'gerant') {
        liste = STATIONS_SANS_GERANT;
        if (liste.length === 0) {
            selStation.innerHTML = '<option value="">Toutes les stations ont déjà un gérant</option>';
            hint.textContent = '⚠️ Aucune station disponible pour un nouveau gérant.';
            hint.className = 'form-text warn';
            return;
        }
        hint.textContent = '⚠️ Seules les stations sans gérant actif sont affichées.';
        hint.className = 'form-text warn';
    } else {
        liste = STATIONS_TOUTES;
        hint.textContent = '✅ Toutes les stations actives sont disponibles.';
        hint.className = 'form-text ok';
    }

    var ph = document.createElement('option');
    ph.value = ''; ph.textContent = '-- Choisir une station --';
    selStation.appendChild(ph);

    liste.forEach(function (s) {
        var opt = document.createElement('option');
        opt.value = s.id_station;
        opt.textContent = s.nom_station;
        if (currentValue !== undefined && String(s.id_station) === String(currentValue)) opt.selected = true;
        selStation.appendChild(opt);
    });

    selStation.disabled = false;
}

/* Édition — pré-remplissage */
function editEmploye(emp) {
    document.getElementById('edit_id').value          = emp.id_employe;
    document.getElementById('edit_nom_complet').value = (emp.prenom || '') + ' ' + (emp.nom || '');
    document.getElementById('edit_poste').value       = emp.poste || '';
    updateStationSelect(
        document.getElementById('edit_station'),
        document.getElementById('edit_station_hint'),
        emp.poste || '', emp.id_station
    );
    openModal('editModal');
}

/* Suppression */
function deleteEmploye(id, nom) {
    if (!confirm('Retirer l\'employé "' + nom + '" ?')) return;
    var fd = new FormData();
    fd.append('action', 'delete'); fd.append('id', id);
    fetch(AJAX_URL, { method: 'POST', body: fd, credentials: 'include' })
        .then(function (r) { return r.json(); })
        .then(function (d) {
            if (d.success) { document.getElementById('row-' + id)?.remove(); showToast(d.message); }
            else showToast(d.message, 'error');
        })
        .catch(function (e) { showToast('Erreur: ' + e.message, 'error'); });
}

/* Soumission générique */
function submitForm(form, action) {
    if (!form.checkValidity()) { form.reportValidity(); return; }
    var btn = form.querySelector('button[type="submit"]'), orig = btn.innerHTML;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Traitement...'; btn.disabled = true;
    var fd = new FormData(form); fd.append('action', action);
    fetch(AJAX_URL, { method: 'POST', body: fd })
        .then(function (r) { return r.json(); })
        .then(function (d) {
            if (d.success) { closeModal(form.closest('.modal')?.id); showToast(d.message); setTimeout(function () { location.reload(); }, 1200); }
            else { showToast(d.message, 'error'); btn.innerHTML = orig; btn.disabled = false; }
        })
        .catch(function (e) { showToast('Erreur: ' + e.message, 'error'); btn.innerHTML = orig; btn.disabled = false; });
}

/* Init */
document.addEventListener('DOMContentLoaded', function () {

    /* Ajout : poste change → met à jour station */
    var addPoste = document.getElementById('add_poste');
    if (addPoste) {
        addPoste.addEventListener('change', function () {
            updateStationSelect(
                document.getElementById('add_station'),
                document.getElementById('add_station_hint'),
                this.value
            );
        });
    }

    /* Édition : poste change → remet à jour station (sans pré-sélection) */
    var editPoste = document.getElementById('edit_poste');
    if (editPoste) {
        editPoste.addEventListener('change', function () {
            updateStationSelect(
                document.getElementById('edit_station'),
                document.getElementById('edit_station_hint'),
                this.value
            );
        });
    }

    document.getElementById('addForm')?.addEventListener('submit', function (e) { e.preventDefault(); submitForm(this, 'add'); });
    document.getElementById('editForm')?.addEventListener('submit', function (e) { e.preventDefault(); submitForm(this, 'update'); });

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape')
            document.querySelectorAll('.modal').forEach(function (m) { if (m.style.display === 'flex') closeModal(m.id); });
    });
});
</script>