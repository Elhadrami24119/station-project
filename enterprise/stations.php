<?php
// pages/stations.php
// ✅ CORRIGÉ : AJAX géré par stations_ajax.php

if (!isset($pdo) && isset($db)) $pdo = $db;
if (!isset($pdo) || !$pdo instanceof PDO) {
    die("<div class='alert alert-danger'>Erreur: connexion à la base de données non initialisée.</div>");
}

try {
    $page_num = isset($_GET['p']) ? max(1, (int)$_GET['p']) : 1;
    $per_page = 10;
    $offset   = ($page_num - 1) * $per_page;

    $stmt = $pdo->prepare("
        SELECT s.*, e.nom_entreprise,
               (SELECT COUNT(*) FROM employe emp WHERE emp.id_station = s.id_station) as nb_employes
        FROM station s
        LEFT JOIN entreprise e ON s.id_entreprise = e.id_entreprise
        ORDER BY s.nom_station ASC
        LIMIT ? OFFSET ?
    ");
    $stmt->execute([$per_page, $offset]);
    $stations = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $total       = $pdo->query("SELECT COUNT(*) FROM station")->fetchColumn();
    $total_pages = ceil($total / $per_page);
    $entreprises = $pdo->query("SELECT * FROM entreprise ORDER BY nom_entreprise")->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    $error = "Erreur lors du chargement: " . $e->getMessage();
    $stations = []; $entreprises = []; $total = 0; $total_pages = 1;
}
?>

<style>
.page-header { margin-bottom: 30px; padding-bottom: 20px; border-bottom: 2px solid #E2E8F0; }
.page-header h1 { margin: 0 0 10px 0; font-size: 28px; color: #2D3748; display: flex; align-items: center; gap: 12px; }
.page-header p { color: #718096; margin: 0; }
.stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px; margin-bottom: 20px; }
.stat-card { background: white; border-radius: 10px; padding: 20px; border: 1px solid #E2E8F0; transition: all 0.3s ease; }
.stat-card:hover { transform: translateY(-3px); box-shadow: 0 5px 15px rgba(0,0,0,0.1); }
.stat-card-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px; }
.stat-card-title { font-size: 13px; color: #718096; font-weight: 600; text-transform: uppercase; }
.stat-card-icon { width: 45px; height: 45px; border-radius: 10px; display: flex; align-items: center; justify-content: center; font-size: 20px; color: white; }
.stat-card-icon.primary { background: linear-gradient(135deg, #4A90E2, #357ABD); }
.stat-card-value { font-size: 32px; font-weight: 700; color: #2D3748; margin-bottom: 5px; }
.stat-card-label { font-size: 13px; color: #718096; }
.card { background: white; border-radius: 12px; box-shadow: 0 2px 8px rgba(0,0,0,0.1); overflow: hidden; }
.card-header { padding: 20px 25px; border-bottom: 1px solid #E2E8F0; background: #F7FAFC; }
.card-header-flex { display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 15px; }
.header-left { display: flex; align-items: center; gap: 15px; }
.card-title { margin: 0; font-size: 18px; font-weight: 600; color: #2D3748; display: flex; align-items: center; gap: 10px; }
.table-responsive { overflow-x: auto; }
table { width: 100%; border-collapse: collapse; }
th, td { padding: 15px 12px; text-align: left; border-bottom: 1px solid #E2E8F0; }
th { background-color: #F7FAFC; font-weight: 600; color: #2D3748; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px; }
tbody tr:hover { background-color: #F7FAFC; }
.avatar-circle { width: 40px; height: 40px; border-radius: 50%; display: inline-flex; align-items: center; justify-content: center; color: white; font-weight: bold; font-size: 16px; background: linear-gradient(135deg, #4A90E2, #357ABD); }
.badge { padding: 5px 12px; border-radius: 15px; font-size: 11px; font-weight: 600; display: inline-block; }
.badge-primary { background: #4A90E2; color: white; }
.badge-success { background: #48BB78; color: white; }
.badge-warning { background: #ED8936; color: white; }
.badge-secondary { background: #A0AEC0; color: white; }
.badge-info { background: #4299E1; color: white; }
.btn { padding: 10px 20px; border-radius: 8px; font-size: 14px; font-weight: 600; border: none; cursor: pointer; display: inline-flex; align-items: center; gap: 8px; transition: all 0.3s ease; }
.btn:hover { transform: translateY(-2px); box-shadow: 0 5px 15px rgba(0,0,0,0.2); }
.btn-success { background: linear-gradient(135deg, #48BB78, #38A169); color: white; }
.btn-primary { background: linear-gradient(135deg, #4A90E2, #357ABD); color: white; }
.btn-secondary { background: #E2E8F0; color: #4A5568; }
.btn-sm { padding: 6px 12px; font-size: 13px; }
.btn-outline-primary { background: transparent; border: 2px solid #4A90E2; color: #4A90E2; }
.btn-outline-danger { background: transparent; border: 2px solid #F56565; color: #F56565; }
.btn-outline-primary:hover { background: #4A90E2; color: white; }
.btn-outline-danger:hover { background: #F56565; color: white; }
.btn-group { display: flex; gap: 5px; }
.modal { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; z-index: 1000; align-items: center; justify-content: center; }
.modal-overlay { position: absolute; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); backdrop-filter: blur(3px); }
.modal-dialog { position: relative; width: 90%; max-width: 600px; z-index: 1001; }
.modal-content { background: white; border-radius: 12px; box-shadow: 0 10px 40px rgba(0,0,0,0.3); overflow: hidden; animation: slideDown 0.3s ease; }
@keyframes slideDown { from { opacity: 0; transform: translateY(-50px); } to { opacity: 1; transform: translateY(0); } }
.modal-header { padding: 20px 25px; border-bottom: 1px solid #E2E8F0; background: #F7FAFC; display: flex; justify-content: space-between; align-items: center; }
.modal-header h3 { margin: 0; font-size: 20px; display: flex; align-items: center; gap: 10px; }
.modal-close { background: none; border: none; font-size: 24px; color: #718096; cursor: pointer; padding: 0; width: 30px; height: 30px; display: flex; align-items: center; justify-content: center; }
.modal-close:hover { color: #F56565; }
.modal-body { padding: 25px; max-height: calc(90vh - 200px); overflow-y: auto; }
.modal-footer { padding: 15px 25px; border-top: 1px solid #E2E8F0; background: #F7FAFC; display: flex; justify-content: flex-end; gap: 10px; }
.form-group { margin-bottom: 20px; }
.form-label { display: block; margin-bottom: 8px; font-weight: 600; color: #2D3748; font-size: 14px; }
.form-label.required:after { content: ' *'; color: #F56565; }
.form-control { width: 100%; padding: 12px 15px; border: 2px solid #E2E8F0; border-radius: 8px; font-size: 14px; transition: all 0.3s; background: #F7FAFC; box-sizing: border-box; }
.form-control:focus { outline: none; border-color: #4A90E2; background: white; box-shadow: 0 0 0 3px rgba(74,144,226,0.1); }
.form-text { display: block; margin-top: 5px; font-size: 12px; color: #718096; }
.empty-state { padding: 60px 20px; text-align: center; }
.empty-state i { font-size: 64px; color: #CBD5E0; margin-bottom: 20px; }
.empty-state h3 { color: #4A5568; margin-bottom: 10px; }
.empty-state p { color: #718096; margin-bottom: 20px; }
.card-footer { padding: 20px 25px; border-top: 1px solid #E2E8F0; background: #F7FAFC; }
.pagination-wrapper { display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 15px; }
.pagination-info { font-size: 14px; color: #718096; }
.pagination { display: flex; gap: 5px; }
.pagination-item { padding: 8px 12px; border: 2px solid #E2E8F0; border-radius: 8px; color: #4A5568; text-decoration: none; transition: all 0.3s; font-weight: 600; min-width: 40px; text-align: center; }
.pagination-item:hover { background: #F7FAFC; border-color: #4A90E2; color: #4A90E2; }
.pagination-item.active { background: #4A90E2; color: white; border-color: #4A90E2; }
.pagination-dots { padding: 8px 12px; color: #A0AEC0; }
.text-muted { color: #718096; } .text-truncate { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.d-flex { display: flex; } .align-items-center { align-items: center; }
.mr-1 { margin-right: 0.25rem; } .mr-2 { margin-right: 0.5rem; }

/* Toast */
.toast-container { position: fixed; top: 20px; right: 20px; z-index: 9999; display: flex; flex-direction: column; gap: 10px; }
.toast { padding: 15px 20px; border-radius: 10px; color: white; font-weight: 600; font-size: 14px; display: flex; align-items: center; gap: 10px; box-shadow: 0 5px 20px rgba(0,0,0,0.2); animation: toastIn 0.3s ease; min-width: 280px; }
.toast.success { background: linear-gradient(135deg, #48BB78, #38A169); }
.toast.error   { background: linear-gradient(135deg, #F56565, #C53030); }
@keyframes toastIn  { from { opacity: 0; transform: translateX(100px); } to { opacity: 1; transform: translateX(0); } }
@keyframes toastOut { from { opacity: 1; } to { opacity: 0; transform: translateX(100px); } }

/* Mode sombre */
:root { --bg-card: white; --bg-header: #F7FAFC; --text-main: #2D3748; --text-sub: #718096; --border: #E2E8F0; --hover: #F7FAFC; --input: #F7FAFC; }
[data-theme="dark"] { --bg-card: #1A1D23; --bg-header: #0D0F12; --text-main: #FFFFFF; --text-sub: #B8BCC8; --border: #2C2F36; --hover: #242830; --input: #1A1D23; }
[data-theme="dark"] .card, [data-theme="dark"] .stat-card, [data-theme="dark"] .modal-content { background: var(--bg-card) !important; border-color: var(--border) !important; }
[data-theme="dark"] .card-header, [data-theme="dark"] .card-footer, [data-theme="dark"] th, [data-theme="dark"] .modal-header, [data-theme="dark"] .modal-footer { background: var(--bg-header) !important; border-color: var(--border) !important; }
[data-theme="dark"] .modal-body { background: var(--bg-card) !important; }
[data-theme="dark"] .form-control, [data-theme="dark"] input, [data-theme="dark"] select { background: var(--input) !important; color: var(--text-main) !important; border-color: var(--border) !important; }
[data-theme="dark"] option { background: var(--bg-card) !important; color: var(--text-main) !important; }
[data-theme="dark"] h1,[data-theme="dark"] h3,[data-theme="dark"] .card-title,[data-theme="dark"] .stat-card-value,[data-theme="dark"] .form-label,[data-theme="dark"] td,[data-theme="dark"] th,[data-theme="dark"] strong { color: var(--text-main) !important; }
[data-theme="dark"] p,[data-theme="dark"] .stat-card-title,[data-theme="dark"] .stat-card-label,[data-theme="dark"] .form-text,[data-theme="dark"] small,[data-theme="dark"] .pagination-info { color: var(--text-sub) !important; }
[data-theme="dark"] tbody tr:hover { background: var(--hover) !important; }
[data-theme="dark"] .btn-secondary { background: var(--border) !important; color: var(--text-main) !important; }
[data-theme="dark"] .pagination-item { background: var(--bg-card) !important; color: var(--text-main) !important; border-color: var(--border) !important; }
[data-theme="dark"] .pagination-item.active { background: #4A90E2 !important; color: white !important; }
[data-theme="dark"] .page-header { border-bottom-color: var(--border) !important; }
</style>

<script>
(function() {
    const t = localStorage.getItem('theme') || 'light';
    document.documentElement.setAttribute('data-theme', t);
})();
</script>

<!-- Toast container -->
<div class="toast-container" id="toastContainer"></div>

<?php if (isset($error)): ?>
    <div style="padding:15px;background:#F8D7DA;color:#721C24;border-radius:8px;margin-bottom:20px;border-left:4px solid #F56565;">
        <i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($error) ?>
    </div>
<?php endif; ?>

<div class="page-header">
    <h1><i class="fas fa-gas-pump"></i> Gestion des Stations</h1>
    <p>Gérez les stations-service</p>
</div>

<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-card-header">
            <span class="stat-card-title">Total Stations</span>
            <div class="stat-card-icon primary"><i class="fas fa-gas-pump"></i></div>
        </div>
        <div class="stat-card-value"><?= number_format($total ?? 0) ?></div>
        <div class="stat-card-label">Stations enregistrées</div>
    </div>
</div>

<div class="card">
    <div class="card-header card-header-flex">
        <div class="header-left">
            <h3 class="card-title"><i class="fas fa-list"></i> Liste des stations</h3>
            <span class="badge badge-info"><?= $total ?? 0 ?> station(s)</span>
        </div>
        <div class="header-right">
            <button class="btn btn-success" onclick="openModal('addModal')">
                <i class="fas fa-plus-circle"></i> Nouvelle station
            </button>
        </div>
    </div>

    <?php if (empty($stations)): ?>
        <div class="empty-state">
            <i class="fas fa-gas-pump"></i>
            <h3>Aucune station</h3>
            <p>Commencez par ajouter votre première station-service</p>
            <button class="btn btn-primary" onclick="openModal('addModal')">
                <i class="fas fa-plus"></i> Ajouter une station
            </button>
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th width="80">ID</th>
                        <th>STATION</th>
                        <th>ENTREPRISE</th>
                        <th>LOCALISATION</th>
                        <th width="120">EMPLOYÉS</th>
                        <th width="120">ACTIONS</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($stations as $st): ?>
                    <tr id="row-<?= $st['id_station'] ?>">
                        <td><span class="badge badge-secondary">#<?= $st['id_station'] ?></span></td>
                        <td>
                            <div class="d-flex align-items-center">
                                <div class="avatar-circle mr-2"><?= strtoupper(substr($st['nom_station'] ?? 'S', 0, 1)) ?></div>
                                <strong><?= htmlspecialchars($st['nom_station'] ?? 'N/A') ?></strong>
                            </div>
                        </td>
                        <td><span class="badge badge-primary"><?= htmlspecialchars($st['nom_entreprise'] ?? 'N/A') ?></span></td>
                        <td>
                            <div class="text-truncate" style="max-width:300px;" title="<?= htmlspecialchars($st['localisation'] ?? '') ?>">
                                <i class="fas fa-map-marker-alt text-muted mr-1"></i>
                                <?= htmlspecialchars($st['localisation'] ?? 'N/A') ?>
                            </div>
                        </td>
                        <td>
                            <span class="badge <?= $st['nb_employes'] > 0 ? 'badge-success' : 'badge-secondary' ?>">
                                <i class="fas fa-users"></i> <?= $st['nb_employes'] ?? 0 ?>
                            </span>
                        </td>
                        <td>
                            <div class="btn-group">
                                <button class="btn btn-sm btn-outline-primary"
                                        onclick='editStation(<?= json_encode($st, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>)'
                                        title="Modifier">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <button class="btn btn-sm btn-outline-danger"
                                        onclick="deleteStation(<?= $st['id_station'] ?>, '<?= htmlspecialchars(addslashes($st['nom_station'] ?? '')) ?>', <?= $st['nb_employes'] ?? 0 ?>)"
                                        title="Supprimer">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <?php if ($total_pages > 1): ?>
        <div class="card-footer">
            <div class="pagination-wrapper">
                <div class="pagination-info">
                    Affichage <?= ($offset + 1) ?>–<?= min($offset + $per_page, $total) ?> sur <?= $total ?> stations
                </div>
                <nav class="pagination">
                    <?php if ($page_num > 1): ?>
                        <a href="?page=stations&p=1" class="pagination-item"><i class="fas fa-angle-double-left"></i></a>
                        <a href="?page=stations&p=<?= $page_num - 1 ?>" class="pagination-item"><i class="fas fa-angle-left"></i></a>
                    <?php endif; ?>
                    <?php
                    $start_page = max(1, $page_num - 2);
                    $end_page   = min($total_pages, $page_num + 2);
                    if ($start_page > 1) echo '<span class="pagination-dots">...</span>';
                    for ($i = $start_page; $i <= $end_page; $i++):
                    ?>
                        <?php if ($i == $page_num): ?>
                            <span class="pagination-item active"><?= $i ?></span>
                        <?php else: ?>
                            <a href="?page=stations&p=<?= $i ?>" class="pagination-item"><?= $i ?></a>
                        <?php endif; ?>
                    <?php endfor; ?>
                    <?php if ($end_page < $total_pages) echo '<span class="pagination-dots">...</span>'; ?>
                    <?php if ($page_num < $total_pages): ?>
                        <a href="?page=stations&p=<?= $page_num + 1 ?>" class="pagination-item"><i class="fas fa-angle-right"></i></a>
                        <a href="?page=stations&p=<?= $total_pages ?>" class="pagination-item"><i class="fas fa-angle-double-right"></i></a>
                    <?php endif; ?>
                </nav>
            </div>
        </div>
        <?php endif; ?>
    <?php endif; ?>
</div>

<!-- Modal Ajout -->
<div id="addModal" class="modal">
    <div class="modal-overlay" onclick="closeModal('addModal')"></div>
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h3><i class="fas fa-plus-circle" style="color:#48BB78;"></i> Ajouter une station</h3>
                <button class="modal-close" onclick="closeModal('addModal')">&times;</button>
            </div>
            <form id="addForm">
                <div class="modal-body">
                    <div class="form-group">
                        <label class="form-label required">Nom de la station</label>
                        <input type="text" name="nom" class="form-control" placeholder="Ex: Station Centre-Ville" required minlength="2" maxlength="150">
                        <small class="form-text">Nom de la station-service</small>
                    </div>
                    <div class="form-group">
                        <label class="form-label required">Entreprise</label>
                        <select name="id_entreprise" class="form-control" required>
                            <option value="">-- Choisir une entreprise --</option>
                            <?php foreach ($entreprises as $ent): ?>
                                <option value="<?= $ent['id_entreprise'] ?>"><?= htmlspecialchars($ent['nom_entreprise'] ?? 'N/A') ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label required">Localisation</label>
                        <input type="text" name="localisation" class="form-control" placeholder="Ex: 18.0735, -15.9582" required minlength="5" maxlength="255">
                        <small class="form-text">Format: latitude, longitude ou adresse complète</small>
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
                <h3><i class="fas fa-edit" style="color:#4A90E2;"></i> Modifier la station</h3>
                <button class="modal-close" onclick="closeModal('editModal')">&times;</button>
            </div>
            <form id="editForm">
                <input type="hidden" name="id" id="edit_id">
                <div class="modal-body">
                    <div class="form-group">
                        <label class="form-label required">Nom de la station</label>
                        <input type="text" name="nom" id="edit_nom" class="form-control" required minlength="2" maxlength="150">
                    </div>
                    <div class="form-group">
                        <label class="form-label required">Entreprise</label>
                        <select name="id_entreprise" id="edit_entreprise" class="form-control" required>
                            <option value="">-- Choisir une entreprise --</option>
                            <?php foreach ($entreprises as $ent): ?>
                                <option value="<?= $ent['id_entreprise'] ?>"><?= htmlspecialchars($ent['nom_entreprise'] ?? 'N/A') ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label required">Localisation</label>
                        <input type="text" name="localisation" id="edit_localisation" class="form-control" required minlength="5" maxlength="255">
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
// ✅ CORRECTION PRINCIPALE
const AJAX_URL = (function() {
    const base = window.location.href.split('?')[0];
    const root = base.substring(0, base.lastIndexOf('/') + 1);
    return root + 'enterprise/stations_ajax.php';
})();

// Toast
function showToast(message, type = 'success') {
    const container = document.getElementById('toastContainer');
    const toast = document.createElement('div');
    toast.className = `toast ${type}`;
    toast.innerHTML = `<i class="fas fa-${type === 'success' ? 'check-circle' : 'exclamation-circle'}"></i> ${message}`;
    container.appendChild(toast);
    setTimeout(() => {
        toast.style.animation = 'toastOut 0.3s ease forwards';
        setTimeout(() => toast.remove(), 300);
    }, 3000);
}

// Modal
function openModal(id) { const m = document.getElementById(id); if(m){ m.style.display='flex'; document.body.style.overflow='hidden'; } }
function closeModal(id) { const m = document.getElementById(id); if(m){ m.style.display='none'; document.body.style.overflow='auto'; const f=m.querySelector('form'); if(f) f.reset(); } }

// Édition
function editStation(st) {
    document.getElementById('edit_id').value           = st.id_station;
    document.getElementById('edit_nom').value          = st.nom_station || '';
    document.getElementById('edit_entreprise').value   = st.id_entreprise || '';
    document.getElementById('edit_localisation').value = st.localisation || '';
    openModal('editModal');
}

// Suppression
function deleteStation(id, nom, nbEmployes) {
    if (!confirm(`Supprimer la station "${nom}" ?`)) return;

    const fd = new FormData();
    fd.append('action', 'delete');
    fd.append('id', id);

    fetch(AJAX_URL, { method: 'POST', body: fd, credentials: 'include' })
        .then(r => {
            if (!r.headers.get('Content-Type')?.includes('application/json'))
                return r.text().then(t => { throw new Error('Réponse invalide: ' + t.substring(0, 100)); });
            return r.json();
        })
        .then(data => {
            if (data.success) {
                document.getElementById('row-' + id)?.remove();
                showToast(data.message);
            } else {
                showToast(data.message, 'error');
            }
        })
        .catch(err => showToast('Erreur: ' + err.message, 'error'));
}

// Formulaires
document.addEventListener('DOMContentLoaded', function () {

    function submitForm(form, action) {
        if (!form.checkValidity()) { form.reportValidity(); return; }

        const btn = form.querySelector('button[type="submit"]');
        const orig = btn.innerHTML;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Traitement...';
        btn.disabled = true;

        const fd = new FormData(form);
        fd.append('action', action);

        fetch(AJAX_URL, { method: 'POST', body: fd, credentials: 'include' })
            .then(r => {
                if (!r.headers.get('Content-Type')?.includes('application/json'))
                    return r.text().then(t => { throw new Error('Réponse invalide: ' + t.substring(0, 150)); });
                return r.json();
            })
            .then(data => {
                if (data.success) {
                    closeModal(form.closest('.modal')?.id);
                    showToast(data.message);
                    setTimeout(() => location.reload(), 1200);
                } else {
                    showToast(data.message, 'error');
                    btn.innerHTML = orig;
                    btn.disabled = false;
                }
            })
            .catch(err => {
                showToast('Erreur: ' + err.message, 'error');
                btn.innerHTML = orig;
                btn.disabled = false;
            });
    }

    document.getElementById('addForm')?.addEventListener('submit', function(e) { e.preventDefault(); submitForm(this, 'add'); });
    document.getElementById('editForm')?.addEventListener('submit', function(e) { e.preventDefault(); submitForm(this, 'update'); });

    document.addEventListener('keydown', e => {
        if (e.key === 'Escape')
            document.querySelectorAll('.modal').forEach(m => { if (m.style.display === 'flex') closeModal(m.id); });
    });
});
</script>