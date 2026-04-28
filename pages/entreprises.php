<?php
require_once "includes/functions.php";
// pages/entreprises.php

if (!isset($pdo) && isset($db)) {
    $pdo = $db;
}

if (!isset($pdo) || !$pdo instanceof PDO) {
    die("<div class='alert alert-danger'>Erreur: connexion à la base de données non initialisée.</div>");
}

// Vérifier rôle admin
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    echo '<div class="alert alert-danger">Accès refusé. Administrateur requis.</div>';
    return;
}

// ============================================
// RÉCUPÉRATION DES DONNÉES
// ============================================

try {
    $page_num = isset($_GET['p']) ? max(1, (int)$_GET['p']) : 1;
    $per_page = 10;
    $offset   = ($page_num - 1) * $per_page;

    $stmt = $pdo->prepare("
        SELECT e.*, COUNT(s.id_station) as nb_stations
        FROM entreprise e
        LEFT JOIN station s ON e.id_entreprise = s.id_entreprise
        GROUP BY e.id_entreprise
        ORDER BY e.nom_entreprise ASC
        LIMIT ? OFFSET ?
    ");
    $stmt->execute([$per_page, $offset]);
    $entreprises = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $total          = $pdo->query("SELECT COUNT(*) FROM entreprise")->fetchColumn();
    $total_pages    = ceil($total / $per_page);
    $totalEntreprises = $total;
    $totalStations  = $pdo->query("SELECT COUNT(*) FROM station")->fetchColumn();

} catch (PDOException $e) {
    $error = "Erreur lors du chargement: " . $e->getMessage();
    error_log($error);
    $entreprises = [];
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
.stat-card-icon.success { background: linear-gradient(135deg, #48BB78, #38A169); }
.stat-card-value { font-size: 32px; font-weight: 700; color: #2D3748; margin-bottom: 5px; }
.stat-card-label { font-size: 13px; color: #718096; }

.card { background: white; border-radius: 12px; box-shadow: 0 2px 8px rgba(0,0,0,0.1); overflow: hidden; margin-bottom: 0; }
.card-header { padding: 20px 25px; border-bottom: 1px solid #E2E8F0; background: #F7FAFC; }
.card-header-flex { display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 15px; }
.header-left { display: flex; align-items: center; gap: 15px; }
.card-title { margin: 0; font-size: 18px; font-weight: 600; color: #2D3748; display: flex; align-items: center; gap: 10px; }

.table-responsive { overflow-x: auto; }
table { width: 100%; border-collapse: collapse; }
th, td { padding: 15px 12px; text-align: left; border-bottom: 1px solid #E2E8F0; }
th { background-color: #F7FAFC; font-weight: 600; color: #2D3748; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px; }
tbody tr { transition: background-color 0.2s; }
tbody tr:hover { background-color: #F7FAFC; }

.avatar-circle { width: 40px; height: 40px; border-radius: 50%; display: inline-flex; align-items: center; justify-content: center; color: white; font-weight: bold; font-size: 16px; background: linear-gradient(135deg, #4A90E2, #357ABD); }

.badge { padding: 5px 12px; border-radius: 15px; font-size: 11px; font-weight: 600; display: inline-block; }
.badge-primary { background: #4A90E2; color: white; }
.badge-success { background: #48BB78; color: white; }
.badge-warning { background: #ED8936; color: white; }
.badge-danger { background: #F56565; color: white; }
.badge-info { background: #4299E1; color: white; }
.badge-secondary { background: #A0AEC0; color: white; }

.btn { padding: 10px 20px; border-radius: 8px; font-size: 14px; font-weight: 600; border: none; cursor: pointer; display: inline-flex; align-items: center; gap: 8px; transition: all 0.3s ease; text-decoration: none; }
.btn:hover { transform: translateY(-2px); box-shadow: 0 5px 15px rgba(0,0,0,0.2); }
.btn-success { background: linear-gradient(135deg, #48BB78, #38A169); color: white; }
.btn-primary { background: linear-gradient(135deg, #4A90E2, #357ABD); color: white; }
.btn-secondary { background: #E2E8F0; color: #4A5568; }
.btn-danger { background: #F56565; color: white; }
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
.modal-close { background: none; border: none; font-size: 24px; color: #718096; cursor: pointer; transition: color 0.2s; padding: 0; width: 30px; height: 30px; display: flex; align-items: center; justify-content: center; }
.modal-close:hover { color: #F56565; }
.modal-body { padding: 25px; max-height: calc(90vh - 200px); overflow-y: auto; }
.modal-footer { padding: 15px 25px; border-top: 1px solid #E2E8F0; background: #F7FAFC; display: flex; justify-content: flex-end; gap: 10px; }

.form-group { margin-bottom: 20px; }
.form-label { display: block; margin-bottom: 8px; font-weight: 600; color: #2D3748; font-size: 14px; }
.form-label.required:after { content: ' *'; color: #F56565; }
.input-group { display: flex; margin-bottom: 5px; }
.input-group-prepend { display: flex; }
.input-group-text { padding: 12px 15px; background: #F7FAFC; border: 2px solid #E2E8F0; border-right: none; border-radius: 8px 0 0 8px; color: #718096; min-width: 45px; display: flex; align-items: center; justify-content: center; }
.form-control { flex: 1; padding: 12px 15px; border: 2px solid #E2E8F0; border-radius: 8px; font-size: 14px; transition: all 0.3s; background: #F7FAFC; }
.input-group .form-control { border-radius: 0 8px 8px 0; }
.form-control:focus { outline: none; border-color: #4A90E2; background: white; box-shadow: 0 0 0 3px rgba(74,144,226,0.1); }
textarea.form-control { resize: vertical; font-family: inherit; }
.form-text { display: block; margin-top: 5px; font-size: 12px; color: #718096; }

.card-footer { padding: 20px 25px; border-top: 1px solid #E2E8F0; background: #F7FAFC; }
.pagination-wrapper { display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 15px; }
.pagination-info { font-size: 14px; color: #718096; }
.pagination { display: flex; gap: 5px; }
.pagination-item { padding: 8px 12px; border: 2px solid #E2E8F0; border-radius: 8px; color: #4A5568; text-decoration: none; transition: all 0.3s; font-weight: 600; min-width: 40px; text-align: center; }
.pagination-item:hover { background: #F7FAFC; border-color: #4A90E2; color: #4A90E2; }
.pagination-item.active { background: #4A90E2; color: white; border-color: #4A90E2; }
.pagination-dots { padding: 8px 12px; color: #A0AEC0; }

.empty-state { padding: 60px 20px; text-align: center; }
.empty-state i { font-size: 64px; color: #CBD5E0; margin-bottom: 20px; }
.empty-state h3 { color: #4A5568; margin-bottom: 10px; }
.empty-state p { color: #718096; margin-bottom: 20px; }

.text-center { text-align: center; }
.text-muted { color: #718096; }
.text-truncate { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.d-flex { display: flex; }
.align-items-center { align-items: center; }
.mr-1 { margin-right: 0.25rem; }
.mr-2 { margin-right: 0.5rem; }

/* ✅ Toast notification */
.toast-container {
    position: fixed;
    top: 20px;
    right: 20px;
    z-index: 9999;
    display: flex;
    flex-direction: column;
    gap: 10px;
}
.toast {
    padding: 15px 20px;
    border-radius: 10px;
    color: white;
    font-weight: 600;
    font-size: 14px;
    display: flex;
    align-items: center;
    gap: 10px;
    box-shadow: 0 5px 20px rgba(0,0,0,0.2);
    animation: toastIn 0.3s ease;
    min-width: 280px;
}
.toast.success { background: linear-gradient(135deg, #48BB78, #38A169); }
.toast.error   { background: linear-gradient(135deg, #F56565, #C53030); }
@keyframes toastIn { from { opacity: 0; transform: translateX(100px); } to { opacity: 1; transform: translateX(0); } }
@keyframes toastOut { from { opacity: 1; } to { opacity: 0; transform: translateX(100px); } }

/* Mode sombre */
:root { --bg-page: #F7FAFC; --bg-card: white; --bg-header: #F7FAFC; --text-main: #2D3748; --text-sub: #718096; --border: #E2E8F0; --hover: #F7FAFC; --input: #F7FAFC; }
[data-theme="dark"] { --bg-page: #1A1D23; --bg-card: #2C2F36; --bg-header: #1F2228; --text-main: #FFFFFF; --text-sub: #B8BCC8; --border: #3E4451; --hover: #363A44; --input: #363A44; }
[data-theme="dark"] .card, [data-theme="dark"] .stat-card { background: var(--bg-card) !important; border-color: var(--border) !important; }
[data-theme="dark"] .card-header, [data-theme="dark"] th, [data-theme="dark"] .modal-header, [data-theme="dark"] .modal-footer, [data-theme="dark"] .card-footer { background: var(--bg-header) !important; border-color: var(--border) !important; }
[data-theme="dark"] .form-control, [data-theme="dark"] input, [data-theme="dark"] textarea { background: var(--input) !important; color: var(--text-main) !important; border-color: var(--border) !important; }
[data-theme="dark"] .modal-content, [data-theme="dark"] .modal-body { background: var(--bg-card) !important; }
[data-theme="dark"] .card *, [data-theme="dark"] td, [data-theme="dark"] th { color: var(--text-main) !important; }
[data-theme="dark"] .input-group-text { background: var(--bg-header) !important; border-color: var(--border) !important; color: var(--text-sub) !important; }
[data-theme="dark"] .pagination-item { background: var(--bg-card) !important; color: var(--text-main) !important; border-color: var(--border) !important; }
[data-theme="dark"] .pagination-item.active { background: #4A90E2 !important; color: white !important; }

@media (max-width: 768px) {
    .stats-grid { grid-template-columns: 1fr; }
    .card-header-flex { flex-direction: column; align-items: flex-start; }
    .modal-dialog { width: 95%; }
}
</style>

<script>
(function() {
    const savedTheme = localStorage.getItem('theme') || 'light';
    document.documentElement.setAttribute('data-theme', savedTheme);
})();
</script>

<!-- Toast container -->
<div class="toast-container" id="toastContainer"></div>

<?php if (isset($error)): ?>
    <div style="padding:15px;background:#F8D7DA;color:#721C24;border-radius:8px;margin-bottom:20px;border-left:4px solid #F56565;">
        <i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($error) ?>
    </div>
<?php endif; ?>

<!-- Page Header -->
<div class="page-header">
    <h1><i class="fas fa-building"></i> Gestion des Entreprises</h1>
    <p>Gérez les entreprises propriétaires de stations-service</p>
</div>

<!-- Stats -->
<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-card-header">
            <span class="stat-card-title">Total Entreprises</span>
            <div class="stat-card-icon primary"><i class="fas fa-building"></i></div>
        </div>
        <div class="stat-card-value"><?= number_format($totalEntreprises ?? 0) ?></div>
        <div class="stat-card-label">Entreprises enregistrées</div>
    </div>
    <div class="stat-card">
        <div class="stat-card-header">
            <span class="stat-card-title">Stations Associées</span>
            <div class="stat-card-icon success"><i class="fas fa-gas-pump"></i></div>
        </div>
        <div class="stat-card-value"><?= number_format($totalStations ?? 0) ?></div>
        <div class="stat-card-label">Stations au total</div>
    </div>
</div>

<!-- Card -->
<div class="card">
    <div class="card-header card-header-flex">
        <div class="header-left">
            <h3 class="card-title"><i class="fas fa-list"></i> Liste des entreprises</h3>
            <span class="badge badge-info"><?= $total ?? 0 ?> entreprise(s)</span>
        </div>
        <div class="header-right">
            <button class="btn btn-success" onclick="openModal('addModal')">
                <i class="fas fa-plus-circle"></i> Nouvelle entreprise
            </button>
        </div>
    </div>

    <?php if (empty($entreprises)): ?>
        <div class="empty-state">
            <i class="fas fa-building"></i>
            <h3>Aucune entreprise</h3>
            <p>Commencez par ajouter votre première entreprise</p>
            <button class="btn btn-primary" onclick="openModal('addModal')">
                <i class="fas fa-plus"></i> Ajouter une entreprise
            </button>
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th width="80">ID</th>
                        <th>ENTREPRISE</th>
                        <th>ADRESSE</th>
                        <th width="150">TÉLÉPHONE</th>
                        <th width="100">STATIONS</th>
                        <th width="120">ACTIONS</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($entreprises as $ent): ?>
                    <tr id="row-<?= $ent['id_entreprise'] ?>">
                        <td><span class="badge badge-secondary">#<?= $ent['id_entreprise'] ?></span></td>
                        <td>
                            <div class="d-flex align-items-center">
                                <div class="avatar-circle mr-2">
                                    <?= strtoupper(substr($ent['nom_entreprise'] ?? 'E', 0, 1)) ?>
                                </div>
                                <strong><?= htmlspecialchars($ent['nom_entreprise'] ?? 'N/A') ?></strong>
                            </div>
                        </td>
                        <td>
                            <div class="text-truncate" style="max-width:300px;" title="<?= htmlspecialchars($ent['adresse'] ?? '') ?>">
                                <i class="fas fa-map-marker-alt text-muted mr-1"></i>
                                <?= htmlspecialchars($ent['adresse'] ?? 'N/A') ?>
                            </div>
                        </td>
                        <td>
                            <i class="fas fa-phone text-muted mr-1"></i>
                            <?= htmlspecialchars($ent['telephone'] ?? 'N/A') ?>
                        </td>
                        <td>
                            <span class="badge <?= $ent['nb_stations'] > 0 ? 'badge-success' : 'badge-secondary' ?>">
                                <i class="fas fa-gas-pump"></i> <?= $ent['nb_stations'] ?? 0 ?>
                            </span>
                        </td>
                        <td>
                            <div class="btn-group">
                                <button class="btn btn-sm btn-outline-primary"
                                        onclick='editEntreprise(<?= json_encode($ent, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>)'
                                        title="Modifier">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <button class="btn btn-sm btn-outline-danger"
                                        onclick="deleteEntreprise(<?= $ent['id_entreprise'] ?>, '<?= htmlspecialchars(addslashes($ent['nom_entreprise'] ?? '')) ?>', <?= $ent['nb_stations'] ?>)"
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

        <?php if (($total_pages ?? 1) > 1): ?>
        <div class="card-footer">
            <div class="pagination-wrapper">
                <div class="pagination-info">
                    Affichage <?= ($offset + 1) ?>–<?= min($offset + $per_page, $total) ?> sur <?= $total ?> entreprises
                </div>
                <nav class="pagination">
                    <?php if ($page_num > 1): ?>
                        <a href="?page=entreprises&p=1" class="pagination-item"><i class="fas fa-angle-double-left"></i></a>
                        <a href="?page=entreprises&p=<?= $page_num - 1 ?>" class="pagination-item"><i class="fas fa-angle-left"></i></a>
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
                            <a href="?page=entreprises&p=<?= $i ?>" class="pagination-item"><?= $i ?></a>
                        <?php endif; ?>
                    <?php endfor; ?>
                    <?php if ($end_page < $total_pages) echo '<span class="pagination-dots">...</span>'; ?>
                    <?php if ($page_num < $total_pages): ?>
                        <a href="?page=entreprises&p=<?= $page_num + 1 ?>" class="pagination-item"><i class="fas fa-angle-right"></i></a>
                        <a href="?page=entreprises&p=<?= $total_pages ?>" class="pagination-item"><i class="fas fa-angle-double-right"></i></a>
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
                <h3><i class="fas fa-plus-circle" style="color:#48BB78;"></i> Ajouter une entreprise</h3>
                <button class="modal-close" onclick="closeModal('addModal')">&times;</button>
            </div>
            <form id="addForm">
                <div class="modal-body">
                    <div class="form-group">
                        <label class="form-label required">Nom de l'entreprise</label>
                        <div class="input-group">
                            <div class="input-group-prepend"><span class="input-group-text"><i class="fas fa-building"></i></span></div>
                            <input type="text" name="nom" class="form-control" placeholder="Ex: StationService SA" required minlength="2" maxlength="100">
                        </div>
                        <small class="form-text">Nom officiel de l'entreprise</small>
                    </div>
                    <div class="form-group">
                        <label class="form-label required">Adresse</label>
                        <div class="input-group">
                            <div class="input-group-prepend"><span class="input-group-text"><i class="fas fa-map-marker-alt"></i></span></div>
                            <textarea name="adresse" class="form-control" rows="3" placeholder="Adresse complète" required></textarea>
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="form-label required">Téléphone</label>
                        <div class="input-group">
                            <div class="input-group-prepend"><span class="input-group-text"><i class="fas fa-phone"></i></span></div>
                            <input type="tel" name="telephone" class="form-control" placeholder="Ex: 45201987" required pattern="[0-9]{8,15}">
                        </div>
                        <small class="form-text">8 à 15 chiffres</small>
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
                <h3><i class="fas fa-edit" style="color:#4A90E2;"></i> Modifier l'entreprise</h3>
                <button class="modal-close" onclick="closeModal('editModal')">&times;</button>
            </div>
            <form id="editForm">
                <input type="hidden" name="id" id="edit_id">
                <div class="modal-body">
                    <div class="form-group">
                        <label class="form-label required">Nom de l'entreprise</label>
                        <div class="input-group">
                            <div class="input-group-prepend"><span class="input-group-text"><i class="fas fa-building"></i></span></div>
                            <input type="text" name="nom" id="edit_nom" class="form-control" required>
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="form-label required">Adresse</label>
                        <div class="input-group">
                            <div class="input-group-prepend"><span class="input-group-text"><i class="fas fa-map-marker-alt"></i></span></div>
                            <textarea name="adresse" id="edit_adresse" class="form-control" rows="3" required></textarea>
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="form-label required">Téléphone</label>
                        <div class="input-group">
                            <div class="input-group-prepend"><span class="input-group-text"><i class="fas fa-phone"></i></span></div>
                            <input type="tel" name="telephone" id="edit_telephone" class="form-control" required>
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
// ✅ URL dédiée AJAX — ne passe plus par index.php
// ✅ Chemin absolu depuis la racine du site
// Chemin absolu vers le fichier AJAX dans /pages/
const AJAX_URL = (function() {
    const base = window.location.href.split('?')[0]; // http://localhost/mastation/index.php
    const root = base.substring(0, base.lastIndexOf('/') + 1); // http://localhost/mastation/
    return root + 'pages/entreprises_ajax.php';
})();
console.log('AJAX_URL:', AJAX_URL); // Debug

// ============================================
// TOAST NOTIFICATION (remplace alert)
// ============================================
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

// ============================================
// MODAL
// ============================================
function openModal(modalId) {
    const modal = document.getElementById(modalId);
    if (modal) { modal.style.display = 'flex'; document.body.style.overflow = 'hidden'; }
}

function closeModal(modalId) {
    const modal = document.getElementById(modalId);
    if (modal) {
        modal.style.display = 'none';
        document.body.style.overflow = 'auto';
        const form = modal.querySelector('form');
        if (form) form.reset();
    }
}

// ============================================
// ÉDITION
// ============================================
function editEntreprise(ent) {
    document.getElementById('edit_id').value        = ent.id_entreprise;
    document.getElementById('edit_nom').value       = ent.nom_entreprise || '';
    document.getElementById('edit_adresse').value   = ent.adresse || '';
    document.getElementById('edit_telephone').value = ent.telephone || '';
    openModal('editModal');
}

// ============================================
// SUPPRESSION
// ============================================
function deleteEntreprise(id, nom, nbStations) {
    const msg = nbStations > 0
        ? `Supprimer "${nom}" ?\n⚠️ ${nbStations} station(s) associée(s) — impossible !`
        : `Supprimer définitivement "${nom}" ?`;

    if (!confirm(msg)) return;
    if (nbStations > 0) { showToast(`Impossible : ${nbStations} station(s) associée(s)`, 'error'); return; }

    sendAjax({ action: 'delete', id }, () => {
        const row = document.getElementById('row-' + id);
        if (row) row.remove();
        showToast('Entreprise supprimée avec succès');
    });
}

// ============================================
// ✅ FONCTION AJAX CENTRALISÉE
// ============================================
function sendAjax(data, onSuccess) {
    const formData = new FormData();
    Object.entries(data).forEach(([k, v]) => formData.append(k, v));

    fetch(AJAX_URL, { method: 'POST', body: formData, credentials: 'include' })
        .then(res => {
            // ✅ Vérifier que la réponse est bien du JSON
            const contentType = res.headers.get('Content-Type') || '';
            if (!contentType.includes('application/json')) {
                return res.text().then(text => {
                    console.error('Réponse non-JSON reçue:', text.substring(0, 200));
                    throw new Error('Le serveur a renvoyé du HTML au lieu de JSON. Vérifiez le chemin de entreprises_ajax.php');
                });
            }
            return res.json();
        })
        .then(data => {
            if (data.success) {
                onSuccess(data);
            } else {
                showToast(data.message || 'Erreur inconnue', 'error');
            }
        })
        .catch(err => {
            console.error('AJAX Error:', err);
            showToast('Erreur : ' + err.message, 'error');
        });
}

// ============================================
// FORMULAIRES
// ============================================
document.addEventListener('DOMContentLoaded', function () {

    // Formulaire AJOUT
    document.getElementById('addForm').addEventListener('submit', function (e) {
        e.preventDefault();
        if (!this.checkValidity()) { this.reportValidity(); return; }

        const btn = this.querySelector('button[type="submit"]');
        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Enregistrement...';
        btn.disabled = true;

        const formData = new FormData(this);
        formData.append('action', 'add');

        fetch(AJAX_URL, { method: 'POST', body: formData, credentials: 'include' })
            .then(res => {
                const ct = res.headers.get('Content-Type') || '';
                if (!ct.includes('application/json')) {
                    return res.text().then(t => { throw new Error('Réponse invalide du serveur. Vérifiez entreprises_ajax.php'); });
                }
                return res.json();
            })
            .then(data => {
                if (data.success) {
                    closeModal('addModal');
                    showToast(data.message);
                    setTimeout(() => location.reload(), 1200);
                } else {
                    showToast(data.message, 'error');
                    btn.innerHTML = '<i class="fas fa-save"></i> Enregistrer';
                    btn.disabled = false;
                }
            })
            .catch(err => {
                showToast('Erreur : ' + err.message, 'error');
                btn.innerHTML = '<i class="fas fa-save"></i> Enregistrer';
                btn.disabled = false;
            });
    });

    // Formulaire MODIFICATION
    document.getElementById('editForm').addEventListener('submit', function (e) {
        e.preventDefault();
        if (!this.checkValidity()) { this.reportValidity(); return; }

        const btn = this.querySelector('button[type="submit"]');
        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Mise à jour...';
        btn.disabled = true;

        const formData = new FormData(this);
        formData.append('action', 'update');

        fetch(AJAX_URL, { method: 'POST', body: formData, credentials: 'include' })
            .then(res => {
                const ct = res.headers.get('Content-Type') || '';
                if (!ct.includes('application/json')) {
                    return res.text().then(t => { throw new Error('Réponse invalide du serveur. Vérifiez entreprises_ajax.php'); });
                }
                return res.json();
            })
            .then(data => {
                if (data.success) {
                    closeModal('editModal');
                    showToast(data.message);
                    setTimeout(() => location.reload(), 1200);
                } else {
                    showToast(data.message, 'error');
                    btn.innerHTML = '<i class="fas fa-save"></i> Mettre à jour';
                    btn.disabled = false;
                }
            })
            .catch(err => {
                showToast('Erreur : ' + err.message, 'error');
                btn.innerHTML = '<i class="fas fa-save"></i> Mettre à jour';
                btn.disabled = false;
            });
    });

    // Fermer avec Escape
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            document.querySelectorAll('.modal').forEach(m => {
                if (m.style.display === 'flex') closeModal(m.id);
            });
        }
    });
});
</script>