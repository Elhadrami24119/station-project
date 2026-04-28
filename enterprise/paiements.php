<?php
// pages/paiements.php ✅ CORRIGÉ

if (!isset($pdo) && isset($db)) $pdo = $db;
if (!isset($pdo) || !$pdo instanceof PDO) {
    die("<div style='padding:15px;background:#F8D7DA;color:#721C24;border-radius:8px;'>Erreur: connexion non initialisée.</div>");
}

try {
    $page_num = isset($_GET['p']) ? max(1, (int)$_GET['p']) : 1;
    $per_page = 15;
    $offset   = ($page_num - 1) * $per_page;

    $stmt = $pdo->prepare("
        SELECT p.*,
               v.montant as montant_vente,
               v.quantite, v.id_employe, v.id_carburant,
               c.nom_carburant,
               u.nom, u.prenom,
               s.nom_station
        FROM paiement p
        LEFT JOIN vente v         ON p.id_vente    = v.id_vente
        LEFT JOIN carburant c     ON v.id_carburant = c.id_carburant
        LEFT JOIN employe e       ON v.id_employe   = e.id_employe
        LEFT JOIN utilisateur u   ON e.id_user      = u.id_user
        LEFT JOIN station s       ON e.id_station   = s.id_station
        ORDER BY p.date_paiement DESC
        LIMIT ? OFFSET ?
    ");
    $stmt->execute([$per_page, $offset]);
    $paiements = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $total       = $pdo->query("SELECT COUNT(*) FROM paiement")->fetchColumn();
    $total_pages = ceil($total / $per_page);

    // Stats du jour par mode
    $stats_paiement = $pdo->query("
        SELECT mode_paiement, COUNT(*) as nombre, COALESCE(SUM(montant),0) as total
        FROM paiement
        WHERE DATE(date_paiement) = CURDATE()
        GROUP BY mode_paiement
    ")->fetchAll(PDO::FETCH_ASSOC);

    // Total global du jour
    $today = $pdo->query("
        SELECT COUNT(*) as nombre, COALESCE(SUM(montant),0) as total
        FROM paiement WHERE DATE(date_paiement) = CURDATE()
    ")->fetch(PDO::FETCH_ASSOC);

    // Total du mois
    $month = $pdo->query("
        SELECT COUNT(*) as nombre, COALESCE(SUM(montant),0) as total
        FROM paiement
        WHERE MONTH(date_paiement)=MONTH(CURDATE()) AND YEAR(date_paiement)=YEAR(CURDATE())
    ")->fetch(PDO::FETCH_ASSOC);

    // Ventes pour le select (avec infos)
    $ventes_list = $pdo->query("
        SELECT v.id_vente, v.montant, v.date_vente,
               c.nom_carburant,
               u.nom, u.prenom
        FROM vente v
        LEFT JOIN carburant c   ON v.id_carburant = c.id_carburant
        LEFT JOIN employe e     ON v.id_employe   = e.id_employe
        LEFT JOIN utilisateur u ON e.id_user      = u.id_user
        ORDER BY v.date_vente DESC
        LIMIT 200
    ")->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    $error = "Erreur: " . $e->getMessage();
    $paiements=[]; $stats_paiement=[]; $ventes_list=[];
    $total=0; $total_pages=1; $page_num=1; $offset=0; $per_page=15;
    $today=['nombre'=>0,'total'=>0]; $month=['nombre'=>0,'total'=>0];
}

$icons = [
    'espece'   => ['icon'=>'money-bill-wave', 'color'=>'success'],
    'carte'    => ['icon'=>'credit-card',     'color'=>'primary'],
    'virement' => ['icon'=>'university',      'color'=>'info'],
];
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
.stat-card-icon.success{background:linear-gradient(135deg,#48BB78,#38A169)}
.stat-card-icon.primary{background:linear-gradient(135deg,#4A90E2,#357ABD)}
.stat-card-icon.info{background:linear-gradient(135deg,#4299E1,#2B6CB0)}
.stat-card-icon.warning{background:linear-gradient(135deg,#ED8936,#DD6B20)}
.stat-card-icon.purple{background:linear-gradient(135deg,#9F7AEA,#805AD5)}
.stat-card-value{font-size:24px;font-weight:700;color:#2D3748;margin-bottom:5px}
.stat-card-label{font-size:13px;color:#718096}
.card{background:white;border-radius:12px;box-shadow:0 2px 8px rgba(0,0,0,.1);overflow:hidden;margin-bottom:20px}
.card-header{padding:20px 25px;border-bottom:1px solid #E2E8F0;background:#F7FAFC;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px}
.card-title{margin:0;font-size:18px;font-weight:600;color:#2D3748;display:flex;align-items:center;gap:10px}
.table-responsive{overflow-x:auto}
table{width:100%;border-collapse:collapse}
th,td{padding:13px 12px;text-align:left;border-bottom:1px solid #E2E8F0}
th{background:#F7FAFC;font-weight:600;color:#2D3748;font-size:12px;text-transform:uppercase;letter-spacing:.5px}
tbody tr:hover{background:#F7FAFC}
.badge{padding:4px 10px;border-radius:15px;font-size:11px;font-weight:600;display:inline-block}
.badge-success{background:#48BB78;color:white}.badge-secondary{background:#A0AEC0;color:white}
.badge-info{background:#4299E1;color:white}.badge-warning{background:#ED8936;color:white}
.badge-primary{background:#4A90E2;color:white}
.btn{padding:10px 20px;border-radius:8px;font-size:14px;font-weight:600;border:none;cursor:pointer;display:inline-flex;align-items:center;gap:8px;transition:all .3s}
.btn:hover{transform:translateY(-2px);box-shadow:0 5px 15px rgba(0,0,0,.2)}
.btn-success{background:linear-gradient(135deg,#48BB78,#38A169);color:white}
.btn-primary{background:linear-gradient(135deg,#4A90E2,#357ABD);color:white}
.btn-secondary{background:#E2E8F0;color:#4A5568}
.btn-sm{padding:6px 12px;font-size:13px}
.btn-outline-info{background:transparent;border:2px solid #4299E1;color:#4299E1}
.btn-outline-danger{background:transparent;border:2px solid #F56565;color:#F56565}
.btn-outline-info:hover{background:#4299E1;color:white}
.btn-outline-danger:hover{background:#F56565;color:white}
.btn-group{display:flex;gap:5px}
.modal{display:none;position:fixed;top:0;left:0;width:100%;height:100%;z-index:1000;align-items:center;justify-content:center}
.modal-overlay{position:absolute;top:0;left:0;width:100%;height:100%;background:rgba(0,0,0,.5);backdrop-filter:blur(3px)}
.modal-dialog{position:relative;width:90%;max-width:560px;z-index:1001}
.modal-content{background:white;border-radius:12px;box-shadow:0 10px 40px rgba(0,0,0,.3);overflow:hidden;animation:slideDown .3s ease}
@keyframes slideDown{from{opacity:0;transform:translateY(-50px)}to{opacity:1;transform:translateY(0)}}
.modal-header{padding:20px 25px;border-bottom:1px solid #E2E8F0;background:#F7FAFC;display:flex;justify-content:space-between;align-items:center}
.modal-header h3{margin:0;font-size:20px;display:flex;align-items:center;gap:10px}
.modal-close{background:none;border:none;font-size:24px;color:#718096;cursor:pointer;padding:0;width:30px;height:30px;display:flex;align-items:center;justify-content:center}
.modal-close:hover{color:#F56565}
.modal-body{padding:25px;max-height:calc(90vh - 200px);overflow-y:auto}
.modal-footer{padding:15px 25px;border-top:1px solid #E2E8F0;background:#F7FAFC;display:flex;justify-content:flex-end;gap:10px}
.form-group{margin-bottom:18px}
.form-label{display:block;margin-bottom:8px;font-weight:600;color:#2D3748;font-size:14px}
.form-label.required:after{content:' *';color:#F56565}
.form-control{width:100%;padding:12px 15px;border:2px solid #E2E8F0;border-radius:8px;font-size:14px;transition:all .3s;background:#F7FAFC;box-sizing:border-box}
.form-control:focus{outline:none;border-color:#4A90E2;background:white;box-shadow:0 0 0 3px rgba(74,144,226,.1)}
.form-control[readonly]{background:#F0FFF4;color:#38A169;font-weight:700;font-size:16px}
.empty-state{padding:60px 20px;text-align:center}
.empty-state i{font-size:64px;color:#CBD5E0;margin-bottom:20px}
.empty-state h3{color:#4A5568;margin-bottom:10px}
.card-footer{padding:20px 25px;border-top:1px solid #E2E8F0;background:#F7FAFC}
.pagination-wrapper{display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:15px}
.pagination-info{font-size:14px;color:#718096}
.pagination{display:flex;gap:5px}
.pagination-item{padding:8px 12px;border:2px solid #E2E8F0;border-radius:8px;color:#4A5568;text-decoration:none;transition:all .3s;font-weight:600;min-width:40px;text-align:center}
.pagination-item:hover{background:#F7FAFC;border-color:#4A90E2;color:#4A90E2}
.pagination-item.active{background:#4A90E2;color:white;border-color:#4A90E2}
.detail-grid{display:grid;grid-template-columns:1fr 1fr;gap:15px;margin-bottom:15px}
.detail-item{background:#F7FAFC;border-radius:8px;padding:12px 15px}
.detail-label{font-size:11px;color:#718096;font-weight:600;text-transform:uppercase;margin-bottom:4px}
.detail-value{font-size:15px;color:#2D3748;font-weight:600}
.detail-value.big{font-size:22px;color:#48BB78}
.toast-container{position:fixed;top:20px;right:20px;z-index:9999;display:flex;flex-direction:column;gap:10px}
.toast{padding:15px 20px;border-radius:10px;color:white;font-weight:600;font-size:14px;display:flex;align-items:center;gap:10px;box-shadow:0 5px 20px rgba(0,0,0,.2);animation:toastIn .3s ease;min-width:280px}
.toast.success{background:linear-gradient(135deg,#48BB78,#38A169)}
.toast.error{background:linear-gradient(135deg,#F56565,#C53030)}
@keyframes toastIn{from{opacity:0;transform:translateX(100px)}to{opacity:1;transform:translateX(0)}}
@keyframes toastOut{from{opacity:1}to{opacity:0;transform:translateX(100px)}}
:root{--bg-card:white;--bg-header:#F7FAFC;--text-main:#2D3748;--text-sub:#718096;--border:#E2E8F0;--hover:#F7FAFC;--input:#F7FAFC}
[data-theme="dark"]{--bg-card:#1A1D23;--bg-header:#0D0F12;--text-main:#FFFFFF;--text-sub:#B8BCC8;--border:#2C2F36;--hover:#242830;--input:#1A1D23}
[data-theme="dark"] .card,[data-theme="dark"] .stat-card,[data-theme="dark"] .modal-content{background:var(--bg-card)!important;border-color:var(--border)!important}
[data-theme="dark"] .card-header,[data-theme="dark"] .card-footer,[data-theme="dark"] th,[data-theme="dark"] .modal-header,[data-theme="dark"] .modal-footer{background:var(--bg-header)!important;border-color:var(--border)!important}
[data-theme="dark"] .modal-body,[data-theme="dark"] .detail-item{background:var(--hover)!important}
[data-theme="dark"] .form-control,[data-theme="dark"] input,[data-theme="dark"] select{background:var(--input)!important;color:var(--text-main)!important;border-color:var(--border)!important}
[data-theme="dark"] option{background:var(--bg-card)!important;color:var(--text-main)!important}
[data-theme="dark"] h1,[data-theme="dark"] h3,[data-theme="dark"] .card-title,[data-theme="dark"] .stat-card-value,.form-label,[data-theme="dark"] td,[data-theme="dark"] th,[data-theme="dark"] strong,[data-theme="dark"] .detail-value{color:var(--text-main)!important}
[data-theme="dark"] p,[data-theme="dark"] .stat-card-title,[data-theme="dark"] .stat-card-label,[data-theme="dark"] .pagination-info,[data-theme="dark"] .detail-label{color:var(--text-sub)!important}
[data-theme="dark"] tbody tr:hover{background:var(--hover)!important}
[data-theme="dark"] .btn-secondary{background:var(--border)!important;color:var(--text-main)!important}
[data-theme="dark"] .page-header{border-bottom-color:var(--border)!important}
[data-theme="dark"] .pagination-item{background:var(--bg-card)!important;color:var(--text-main)!important;border-color:var(--border)!important}
[data-theme="dark"] .pagination-item.active{background:#4A90E2!important;color:white!important}
[data-theme="dark"] .form-control[readonly]{background:#0D2B1A!important;color:#68D391!important}
@media(max-width:768px){.detail-grid{grid-template-columns:1fr}}
</style>

<script>(function(){document.documentElement.setAttribute('data-theme',localStorage.getItem('theme')||'light')})();</script>
<div class="toast-container" id="toastContainer"></div>

<?php if (isset($error)): ?>
<div style="padding:15px;background:#F8D7DA;color:#721C24;border-radius:8px;margin-bottom:20px;border-left:4px solid #F56565;">
    <i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($error) ?>
</div>
<?php endif; ?>

<div class="page-header">
    <h1><i class="fas fa-credit-card"></i> Gestion des Paiements</h1>
    <p>Historique et enregistrement des paiements</p>
</div>

<!-- Stats du jour -->
<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-card-header"><span class="stat-card-title">Paiements du jour</span><div class="stat-card-icon success"><i class="fas fa-check-circle"></i></div></div>
        <div class="stat-card-value"><?= $today['nombre'] ?></div>
        <div class="stat-card-label">Transactions aujourd'hui</div>
    </div>
    <div class="stat-card">
        <div class="stat-card-header"><span class="stat-card-title">Total du jour</span><div class="stat-card-icon primary"><i class="fas fa-money-bill-wave"></i></div></div>
        <div class="stat-card-value"><?= number_format($today['total'], 0, ',', ' ') ?></div>
        <div class="stat-card-label">MRU encaissés aujourd'hui</div>
    </div>
    <div class="stat-card">
        <div class="stat-card-header"><span class="stat-card-title">Paiements du mois</span><div class="stat-card-icon warning"><i class="fas fa-calendar-alt"></i></div></div>
        <div class="stat-card-value"><?= $month['nombre'] ?></div>
        <div class="stat-card-label">Transactions ce mois</div>
    </div>
    <div class="stat-card">
        <div class="stat-card-header"><span class="stat-card-title">CA du mois</span><div class="stat-card-icon purple"><i class="fas fa-chart-line"></i></div></div>
        <div class="stat-card-value"><?= number_format($month['total'], 0, ',', ' ') ?></div>
        <div class="stat-card-label">MRU ce mois</div>
    </div>
</div>

<?php if (!empty($stats_paiement)): ?>
<!-- Stats par mode de paiement aujourd'hui -->
<div class="stats-grid" style="margin-bottom:20px;">
    <?php foreach ($stats_paiement as $stat):
        $mode = $stat['mode_paiement'];
        $ic   = $icons[$mode] ?? ['icon'=>'dollar-sign','color'=>'primary'];
    ?>
    <div class="stat-card">
        <div class="stat-card-header">
            <span class="stat-card-title"><?= ucfirst($mode) ?></span>
            <div class="stat-card-icon <?= $ic['color'] ?>"><i class="fas fa-<?= $ic['icon'] ?>"></i></div>
        </div>
        <div class="stat-card-value"><?= number_format($stat['total'], 0, ',', ' ') ?> MRU</div>
        <div class="stat-card-label"><?= $stat['nombre'] ?> paiement<?= $stat['nombre']>1?'s':'' ?> aujourd'hui</div>
    </div>
    <?php endforeach; ?>
</div>
<?php endif; ?>

<div class="card">
    <div class="card-header">
        <h3 class="card-title"><i class="fas fa-list"></i> Historique des paiements
            <span class="badge badge-info" style="margin-left:8px;"><?= $total ?></span>
        </h3>
        <button class="btn btn-success" onclick="openModal('addModal')">
            <i class="fas fa-plus-circle"></i> Nouveau paiement
        </button>
    </div>

    <?php if (empty($paiements)): ?>
    <div class="empty-state">
        <i class="fas fa-credit-card"></i><h3>Aucun paiement</h3>
        <p>Commencez par enregistrer un paiement</p>
        <button class="btn btn-primary" onclick="openModal('addModal')"><i class="fas fa-plus"></i> Ajouter</button>
    </div>
    <?php else: ?>
    <div class="table-responsive">
        <table id="paiementsTable">
            <thead>
                <tr>
                    <th>ID</th><th>DATE</th><th>VENTE</th><th>MODE</th>
                    <th>MONTANT</th><th>EMPLOYÉ</th><th width="90">ACTIONS</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($paiements as $p):
                $mode = $p['mode_paiement'] ?? 'especes';
                $ic   = $icons[$mode] ?? ['icon'=>'dollar-sign','color'=>'primary'];
                $badge_map = ['success'=>'badge-success','primary'=>'badge-primary','info'=>'badge-info','warning'=>'badge-warning'];
                $badge = $badge_map[$ic['color']] ?? 'badge-primary';
            ?>
            <tr id="row-<?= $p['id_paiement'] ?>">
                <td><span class="badge badge-secondary">#<?= $p['id_paiement'] ?></span></td>
                <td><?= date('d/m/Y H:i', strtotime($p['date_paiement'])) ?></td>
                <td><span class="badge badge-info">#<?= $p['id_vente'] ?></span></td>
                <td>
                    <span class="badge <?= $badge ?>">
                        <i class="fas fa-<?= $ic['icon'] ?>" style="margin-right:4px;"></i>
                        <?= ucfirst($mode) ?>
                    </span>
                </td>
                <td><strong style="color:#48BB78;font-size:15px;"><?= number_format($p['montant'], 2) ?> MRU</strong></td>
                <td>
                    <?php if (!empty($p['prenom']) || !empty($p['nom'])): ?>
                        <i class="fas fa-user" style="color:#667EEA;margin-right:4px;"></i>
                        <?= htmlspecialchars(trim(($p['prenom']??'').' '.($p['nom']??''))) ?>
                    <?php else: ?>
                        <span style="color:#A0AEC0;">—</span>
                    <?php endif; ?>
                </td>
                <td>
                    <button class="btn btn-sm btn-outline-info"
                            onclick='viewDetails(<?= json_encode($p, JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_HEX_AMP) ?>)'
                            title="Détails"><i class="fas fa-eye"></i></button>
                    <button class="btn btn-sm btn-outline-danger"
                            onclick="deletePaiement(<?= $p['id_paiement'] ?>)"
                            title="Supprimer"><i class="fas fa-trash"></i></button>
                </td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <?php if ($total_pages > 1): ?>
    <div class="card-footer">
        <div class="pagination-wrapper">
            <div class="pagination-info">Affichage <?= ($offset+1) ?>–<?= min($offset+$per_page,$total) ?> sur <?= $total ?> paiements</div>
            <nav class="pagination">
                <?php if ($page_num > 1): ?>
                    <a href="?page=paiements&p=1" class="pagination-item"><i class="fas fa-angle-double-left"></i></a>
                    <a href="?page=paiements&p=<?= $page_num-1 ?>" class="pagination-item"><i class="fas fa-angle-left"></i></a>
                <?php endif; ?>
                <?php $s=max(1,$page_num-2); $e=min($total_pages,$page_num+2);
                for ($i=$s;$i<=$e;$i++): ?>
                    <?php if ($i==$page_num): ?>
                        <span class="pagination-item active"><?= $i ?></span>
                    <?php else: ?>
                        <a href="?page=paiements&p=<?= $i ?>" class="pagination-item"><?= $i ?></a>
                    <?php endif; ?>
                <?php endfor; ?>
                <?php if ($page_num < $total_pages): ?>
                    <a href="?page=paiements&p=<?= $page_num+1 ?>" class="pagination-item"><i class="fas fa-angle-right"></i></a>
                    <a href="?page=paiements&p=<?= $total_pages ?>" class="pagination-item"><i class="fas fa-angle-double-right"></i></a>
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
                <h3><i class="fas fa-plus-circle" style="color:#48BB78;"></i> Nouveau paiement</h3>
                <button class="modal-close" onclick="closeModal('addModal')">&times;</button>
            </div>
            <form id="addForm">
                <div class="modal-body">
                    <div class="form-group">
                        <label class="form-label required">Vente</label>
                        <select name="id_vente" id="vente_select" class="form-control" required onchange="fillMontant()">
                            <option value="">-- Choisir une vente --</option>
                            <?php foreach ($ventes_list as $v): ?>
                                <option value="<?= $v['id_vente'] ?>" data-montant="<?= $v['montant'] ?>">
                                    #<?= $v['id_vente'] ?> —
                                    <?= htmlspecialchars(trim(($v['prenom']??'').' '.($v['nom']??''))) ?> —
                                    <?= htmlspecialchars($v['nom_carburant']??'') ?> —
                                    <?= number_format($v['montant'],2) ?> MRU
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label required">Mode de paiement</label>
                        <select name="mode_paiement" class="form-control" required>
                            <option value="">-- Choisir --</option>
                            <option value="espece">💵 Espèces</option>
                            <option value="carte">💳 Carte bancaire</option>
                            <option value="virement">🏦 Virement</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label required">Montant (MRU)</label>
                        <input type="number" name="montant" id="paiement_montant" class="form-control"
                               step="0.01" min="0.01" required readonly placeholder="Sélectionner une vente">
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

<!-- Modal Détails -->
<div id="detailModal" class="modal">
    <div class="modal-overlay" onclick="closeModal('detailModal')"></div>
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h3><i class="fas fa-receipt" style="color:#4A90E2;"></i> Détails du paiement</h3>
                <button class="modal-close" onclick="closeModal('detailModal')">&times;</button>
            </div>
            <div class="modal-body" id="detailBody"></div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeModal('detailModal')"><i class="fas fa-times"></i> Fermer</button>
            </div>
        </div>
    </div>
</div>

<script>
// ✅ AJAX_URL correct
const AJAX_URL = (function() {
    const base = window.location.href.split('?')[0];
    const root = base.substring(0, base.lastIndexOf('/') + 1);
    return root + 'enterprise/paiements_ajax.php';
})();

function showToast(msg,type='success'){const c=document.getElementById('toastContainer');const t=document.createElement('div');t.className=`toast ${type}`;t.innerHTML=`<i class="fas fa-${type==='success'?'check-circle':'exclamation-circle'}"></i> ${msg}`;c.appendChild(t);setTimeout(()=>{t.style.animation='toastOut .3s ease forwards';setTimeout(()=>t.remove(),300);},3000);}
function openModal(id){const m=document.getElementById(id);if(m){m.style.display='flex';document.body.style.overflow='hidden';}}
function closeModal(id){const m=document.getElementById(id);if(m){m.style.display='none';document.body.style.overflow='auto';const f=m.querySelector('form');if(f)f.reset();}}

function fillMontant() {
    const sel = document.getElementById('vente_select');
    const opt = sel.options[sel.selectedIndex];
    const m   = document.getElementById('paiement_montant');
    m.value   = parseFloat(opt?.getAttribute('data-montant')||0).toFixed(2);
}

function viewDetails(p) {
    const modeLabels = {espece:'💵 Espèces',carte:'💳 Carte bancaire',virement:'🏦 Virement'};
    document.getElementById('detailBody').innerHTML = `
        <div class="detail-grid">
            <div class="detail-item"><div class="detail-label">ID Paiement</div><div class="detail-value">#${p.id_paiement}</div></div>
            <div class="detail-item"><div class="detail-label">Vente liée</div><div class="detail-value">#${p.id_vente}</div></div>
            <div class="detail-item"><div class="detail-label">Date</div><div class="detail-value">${(p.date_paiement||'').substring(0,16).replace('T',' ')}</div></div>
            <div class="detail-item"><div class="detail-label">Mode</div><div class="detail-value">${modeLabels[p.mode_paiement]||p.mode_paiement}</div></div>
            <div class="detail-item"><div class="detail-label">Carburant</div><div class="detail-value">${p.nom_carburant||'N/A'}</div></div>
            <div class="detail-item"><div class="detail-label">Station</div><div class="detail-value">${p.nom_station||'N/A'}</div></div>
        </div>
        <div class="detail-item" style="text-align:center;margin-top:5px;">
            <div class="detail-label">Montant Payé</div>
            <div class="detail-value big">${parseFloat(p.montant).toLocaleString('fr-FR',{minimumFractionDigits:2})} MRU</div>
        </div>`;
    openModal('detailModal');
}

function deletePaiement(id) {
    if (!confirm('Supprimer ce paiement ?')) return;
    const fd=new FormData(); fd.append('action','delete'); fd.append('id',id);
    // ✅ credentials:'include'
    fetch(AJAX_URL,{method:'POST',body:fd,credentials:'include'})
        .then(r=>{if(!r.headers.get('Content-Type')?.includes('application/json'))return r.text().then(t=>{throw new Error('Réponse invalide: '+t.substring(0,100));});return r.json();})
        .then(data=>{
            if(data.success){document.getElementById('row-'+id)?.remove();showToast(data.message);}
            else showToast(data.message,'error');
        })
        .catch(err=>showToast('Erreur: '+err.message,'error'));
}

document.addEventListener('DOMContentLoaded', function() {
    document.getElementById('addForm')?.addEventListener('submit', function(e) {
        e.preventDefault();
        if (!this.checkValidity()){this.reportValidity();return;}
        const btn=this.querySelector('button[type="submit"]');
        const orig=btn.innerHTML; btn.innerHTML='<i class="fas fa-spinner fa-spin"></i> Traitement...'; btn.disabled=true;
        const fd=new FormData(this); fd.append('action','add');
        // ✅ fetch AJAX_URL + credentials
        fetch(AJAX_URL,{method:'POST',body:fd,credentials:'include'})
            .then(r=>{if(!r.headers.get('Content-Type')?.includes('application/json'))return r.text().then(t=>{throw new Error('Réponse invalide: '+t.substring(0,150));});return r.json();})
            .then(data=>{
                if(data.success){
                    closeModal('addModal');
                    showToast(data.message);
                    // ✅ Pas de Ctrl+R popup
                    setTimeout(()=>{ window.location.href = window.location.href.split('?')[0] + '?page=paiements'; },1200);
                } else {showToast(data.message,'error');btn.innerHTML=orig;btn.disabled=false;}
            })
            .catch(err=>{showToast('Erreur: '+err.message,'error');btn.innerHTML=orig;btn.disabled=false;});
    });
    document.addEventListener('keydown',e=>{if(e.key==='Escape')document.querySelectorAll('.modal').forEach(m=>{if(m.style.display==='flex')closeModal(m.id);});});
});
</script>