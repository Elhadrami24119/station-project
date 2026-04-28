<?php
// pages/planning.php ✅ CORRIGÉ

if (!isset($pdo) && isset($db)) $pdo = $db;
if (!isset($pdo) || !$pdo instanceof PDO) {
    die("<div style='padding:15px;background:#F8D7DA;color:#721C24;border-radius:8px;'>Erreur: connexion non initialisée.</div>");
}

try {
    $page_num = isset($_GET['p']) ? max(1, (int)$_GET['p']) : 1;
    $per_page = 15;
    $offset   = ($page_num - 1) * $per_page;

    $stmt = $pdo->prepare("
        SELECT p.*, g.nom_groupe
        FROM planing_manuve p
        LEFT JOIN groupe_manuve g ON p.id_groupe = g.id_groupe
        ORDER BY p.date_manuve DESC
        LIMIT ? OFFSET ?
    ");
    $stmt->execute([$per_page, $offset]);
    $planning = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $groupes      = $pdo->query("SELECT * FROM groupe_manuve ORDER BY nom_groupe")->fetchAll(PDO::FETCH_ASSOC);
    $total        = $pdo->query("SELECT COUNT(*) FROM planing_manuve")->fetchColumn();
    $total_pages  = ceil($total / $per_page);
    $planningAVenir = $pdo->query("SELECT COUNT(*) FROM planing_manuve WHERE date_manuve >= NOW()")->fetchColumn();
    $planningPasses = $pdo->query("SELECT COUNT(*) FROM planing_manuve WHERE date_manuve < NOW()")->fetchColumn();

} catch (PDOException $e) {
    $error = "Erreur lors du chargement: " . $e->getMessage();
    $planning=[]; $groupes=[]; $total=0; $total_pages=1; $page_num=1; $offset=0;
    $planningAVenir=0; $planningPasses=0;
}
?>
<style>
.page-header{margin-bottom:20px;padding-bottom:20px;border-bottom:2px solid #E2E8F0}
.page-header h1{margin:0 0 5px 0;font-size:28px;color:#2D3748;display:flex;align-items:center;gap:10px}
.page-header p{color:#718096;margin:0}
.stats-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:15px;margin-bottom:20px}
.stat-card{background:white;border-radius:10px;padding:20px;box-shadow:0 2px 8px rgba(0,0,0,.1);transition:all .3s}
.stat-card:hover{transform:translateY(-3px);box-shadow:0 5px 15px rgba(0,0,0,.1)}
.stat-card-header{display:flex;justify-content:space-between;align-items:center;margin-bottom:15px}
.stat-card-title{font-size:12px;color:#64748B;font-weight:600;text-transform:uppercase}
.stat-card-icon{width:45px;height:45px;border-radius:10px;display:flex;align-items:center;justify-content:center;font-size:20px;color:white}
.stat-card-icon.primary{background:linear-gradient(135deg,#4A90E2,#357ABD)}
.stat-card-icon.success{background:linear-gradient(135deg,#48BB78,#38A169)}
.stat-card-icon.warning{background:linear-gradient(135deg,#ED8936,#DD6B20)}
.stat-card-value{font-size:32px;font-weight:700;color:#2D3748;margin:5px 0}
.stat-card-label{font-size:13px;color:#718096}
.card{background:white;border-radius:12px;box-shadow:0 2px 8px rgba(0,0,0,.1);overflow:hidden;margin-bottom:20px}
.card-header{padding:20px;border-bottom:1px solid #E2E8F0;display:flex;justify-content:space-between;align-items:center;background:#F7FAFC;flex-wrap:wrap;gap:10px}
.card-title{margin:0;font-size:1.1rem;display:flex;align-items:center;gap:10px;font-weight:600;color:#2D3748}
table{width:100%;border-collapse:collapse}
th,td{padding:15px 12px;text-align:left;border-bottom:1px solid #E2E8F0}
th{background:#F7FAFC;font-weight:600;color:#2D3748;font-size:12px;text-transform:uppercase;letter-spacing:.5px}
tbody tr:hover{background:#F7FAFC}
.badge{padding:5px 12px;border-radius:15px;font-size:11px;font-weight:600;display:inline-flex;align-items:center;gap:5px}
.badge-primary{background:#4A90E2;color:white}.badge-success{background:#48BB78;color:white}
.badge-warning{background:#ED8936;color:white}.badge-secondary{background:#A0AEC0;color:white}
.btn{padding:10px 20px;border:none;border-radius:8px;cursor:pointer;font-weight:600;font-size:14px;transition:all .3s;display:inline-flex;align-items:center;gap:8px}
.btn:hover{transform:translateY(-2px);box-shadow:0 5px 15px rgba(0,0,0,.2)}
.btn-sm{padding:6px 12px;font-size:12px}
.btn-primary{background:linear-gradient(135deg,#4A90E2,#357ABD);color:white}
.btn-success{background:linear-gradient(135deg,#48BB78,#38A169);color:white}
.btn-secondary{background:#E2E8F0;color:#4A5568}
.btn-outline-primary{background:transparent;border:2px solid #4A90E2;color:#4A90E2}
.btn-outline-danger{background:transparent;border:2px solid #F56565;color:#F56565}
.btn-outline-primary:hover{background:#4A90E2;color:white}
.btn-outline-danger:hover{background:#F56565;color:white}
.btn-group{display:flex;gap:5px}
.modal{display:none;position:fixed;z-index:1000;left:0;top:0;width:100%;height:100%;background:rgba(0,0,0,.5);backdrop-filter:blur(3px);align-items:center;justify-content:center}
.modal-dialog{position:relative;width:90%;max-width:600px;z-index:1001}
.modal-content{background:white;border-radius:12px;box-shadow:0 10px 40px rgba(0,0,0,.3);overflow:hidden;animation:slideDown .3s ease}
@keyframes slideDown{from{opacity:0;transform:translateY(-50px)}to{opacity:1;transform:translateY(0)}}
.modal-header{padding:20px;border-bottom:1px solid #E2E8F0;display:flex;justify-content:space-between;align-items:center;background:#F7FAFC}
.modal-header h3{margin:0;display:flex;align-items:center;gap:10px;font-size:18px}
.modal-close{background:none;border:none;font-size:24px;cursor:pointer;color:#718096;transition:color .2s;padding:0;width:30px;height:30px;display:flex;align-items:center;justify-content:center}
.modal-close:hover{color:#F56565}
.modal-body{padding:25px;max-height:calc(90vh - 160px);overflow-y:auto}
.modal-footer{padding:15px 20px;border-top:1px solid #E2E8F0;background:#F7FAFC;display:flex;justify-content:flex-end;gap:10px}
.form-group{margin-bottom:20px}
.form-label{display:block;margin-bottom:8px;font-weight:600;color:#2D3748;font-size:14px}
.form-label.required:after{content:' *';color:#F56565}
.form-control{width:100%;padding:12px 15px;border:2px solid #E2E8F0;border-radius:8px;font-size:14px;transition:all .3s;background:#F7FAFC;box-sizing:border-box}
.form-control:focus{outline:none;border-color:#4A90E2;background:white;box-shadow:0 0 0 3px rgba(74,144,226,.1)}
textarea.form-control{resize:vertical;font-family:inherit}
.form-text{display:block;margin-top:5px;font-size:12px;color:#718096}
.empty-state{text-align:center;padding:60px 20px}
.empty-state i{font-size:64px;color:#CBD5E0;margin-bottom:20px}
.empty-state h3{color:#4A5568;margin-bottom:10px}
.empty-state p{color:#718096;margin-bottom:20px}
.card-footer{padding:20px;border-top:1px solid #E2E8F0;background:#F7FAFC}
.pagination-wrapper{display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px}
.pagination-info{font-size:14px;color:#718096}
.pagination{display:flex;gap:5px}
.pagination-item{padding:8px 12px;border:2px solid #E2E8F0;border-radius:8px;color:#4A5568;text-decoration:none;font-weight:600;min-width:40px;text-align:center;transition:all .3s}
.pagination-item:hover{background:#F7FAFC;border-color:#4A90E2;color:#4A90E2}
.pagination-item.active{background:#4A90E2;color:white;border-color:#4A90E2}
/* Toast */
.toast-container{position:fixed;top:20px;right:20px;z-index:9999;display:flex;flex-direction:column;gap:10px}
.toast{padding:15px 20px;border-radius:10px;color:white;font-weight:600;font-size:14px;display:flex;align-items:center;gap:10px;box-shadow:0 5px 20px rgba(0,0,0,.2);animation:toastIn .3s ease;min-width:280px}
.toast.success{background:linear-gradient(135deg,#48BB78,#38A169)}
.toast.error{background:linear-gradient(135deg,#F56565,#C53030)}
@keyframes toastIn{from{opacity:0;transform:translateX(100px)}to{opacity:1;transform:translateX(0)}}
@keyframes toastOut{from{opacity:1}to{opacity:0;transform:translateX(100px)}}
/* Dark mode */
:root{--bg-card:white;--bg-header:#F7FAFC;--text-main:#2D3748;--text-sub:#718096;--border:#E2E8F0;--hover:#F7FAFC;--input:#F7FAFC}
[data-theme="dark"]{--bg-card:#1A1D23;--bg-header:#0D0F12;--text-main:#FFFFFF;--text-sub:#B8BCC8;--border:#2C2F36;--hover:#242830;--input:#1A1D23}
[data-theme="dark"] .card,[data-theme="dark"] .stat-card,[data-theme="dark"] .modal-content{background:var(--bg-card)!important;border-color:var(--border)!important}
[data-theme="dark"] .card-header,[data-theme="dark"] th,[data-theme="dark"] .modal-header,[data-theme="dark"] .modal-footer,[data-theme="dark"] .card-footer{background:var(--bg-header)!important;border-color:var(--border)!important}
[data-theme="dark"] .modal-body{background:var(--bg-card)!important}
[data-theme="dark"] .form-control,[data-theme="dark"] input,[data-theme="dark"] select,[data-theme="dark"] textarea{background:var(--input)!important;color:var(--text-main)!important;border-color:var(--border)!important}
[data-theme="dark"] option{background:var(--bg-card)!important;color:var(--text-main)!important}
[data-theme="dark"] h1,[data-theme="dark"] h3,[data-theme="dark"] .card-title,[data-theme="dark"] .stat-card-value,[data-theme="dark"] .form-label,[data-theme="dark"] td,[data-theme="dark"] th,[data-theme="dark"] strong{color:var(--text-main)!important}
[data-theme="dark"] p,[data-theme="dark"] .stat-card-title,[data-theme="dark"] .stat-card-label,[data-theme="dark"] .form-text,[data-theme="dark"] .empty-state p,[data-theme="dark"] .pagination-info{color:var(--text-sub)!important}
[data-theme="dark"] tbody tr:hover{background:var(--hover)!important}
[data-theme="dark"] .btn-secondary{background:var(--border)!important;color:var(--text-main)!important}
[data-theme="dark"] .page-header{border-bottom-color:var(--border)!important}
[data-theme="dark"] .empty-state i{color:var(--border)!important}
[data-theme="dark"] .pagination-item{background:var(--bg-card)!important;color:var(--text-main)!important;border-color:var(--border)!important}
[data-theme="dark"] .pagination-item.active{background:#4A90E2!important;color:white!important}
</style>

<script>(function(){document.documentElement.setAttribute('data-theme',localStorage.getItem('theme')||'light')})();</script>
<div class="toast-container" id="toastContainer"></div>

<?php if (isset($error)): ?>
<div style="padding:15px;background:#F8D7DA;color:#721C24;border-radius:8px;margin-bottom:20px;border-left:4px solid #F56565;">
    <i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($error) ?>
</div>
<?php endif; ?>

<div class="page-header">
    <h1><i class="fas fa-calendar-alt"></i> Planning des Manœuvres</h1>
    <p>Gérez et planifiez les manœuvres par groupe</p>
</div>

<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-card-header"><span class="stat-card-title">Total Planning</span><div class="stat-card-icon primary"><i class="fas fa-calendar"></i></div></div>
        <div class="stat-card-value"><?= $total ?></div>
        <div class="stat-card-label">Manœuvres planifiées</div>
    </div>
    <div class="stat-card">
        <div class="stat-card-header"><span class="stat-card-title">À Venir</span><div class="stat-card-icon success"><i class="fas fa-clock"></i></div></div>
        <div class="stat-card-value"><?= $planningAVenir ?></div>
        <div class="stat-card-label">Manœuvres futures</div>
    </div>
    <div class="stat-card">
        <div class="stat-card-header"><span class="stat-card-title">Passées</span><div class="stat-card-icon warning"><i class="fas fa-history"></i></div></div>
        <div class="stat-card-value"><?= $planningPasses ?></div>
        <div class="stat-card-label">Manœuvres terminées</div>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h3 class="card-title"><i class="fas fa-list"></i> Liste des Plannings</h3>
        <button class="btn btn-primary" onclick="openModal('addModal')">
            <i class="fas fa-plus"></i> Ajouter au Planning
        </button>
    </div>

    <?php if (empty($planning)): ?>
    <div class="empty-state">
        <i class="fas fa-calendar-times"></i>
        <h3>Aucun planning</h3>
        <p>Commencez par planifier votre première manœuvre</p>
        <button class="btn btn-primary" onclick="openModal('addModal')"><i class="fas fa-plus"></i> Planifier une manœuvre</button>
    </div>
    <?php else: ?>
    <div style="overflow-x:auto;">
        <table>
            <thead>
                <tr>
                    <th width="60">ID</th>
                    <th>DATE ET HEURE</th>
                    <th>GROUPE</th>
                    <th>COMMENTAIRE</th>
                    <th width="110">ACTIONS</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($planning as $plan): ?>
            <tr id="row-<?= $plan['id_planing'] ?>">
                <td><span class="badge badge-secondary">#<?= $plan['id_planing'] ?></span></td>
                <td>
                    <i class="fas fa-calendar" style="color:#4A90E2;margin-right:5px;"></i>
                    <strong><?= $plan['date_manuve'] ? date('d/m/Y à H:i', strtotime($plan['date_manuve'])) : 'N/A' ?></strong>
                    <?php if ($plan['date_manuve'] && strtotime($plan['date_manuve']) >= time()): ?>
                        <span class="badge badge-success" style="margin-left:8px;">À venir</span>
                    <?php elseif ($plan['date_manuve']): ?>
                        <span class="badge badge-warning" style="margin-left:8px;">Passée</span>
                    <?php endif; ?>
                </td>
                <td>
                    <span class="badge badge-primary">
                        <i class="fas fa-users"></i>
                        <?= htmlspecialchars($plan['nom_groupe'] ?? 'N/A') ?>
                    </span>
                </td>
                <td>
                    <?php if (!empty($plan['commentaire'])): ?>
                        <?= htmlspecialchars($plan['commentaire']) ?>
                    <?php else: ?>
                        <em style="color:#A0AEC0;">Aucun commentaire</em>
                    <?php endif; ?>
                </td>
                <td>
                    <div class="btn-group">
                        <button class="btn btn-sm btn-outline-primary"
                                onclick='editPlanning(<?= json_encode($plan, JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_HEX_AMP) ?>)'
                                title="Modifier"><i class="fas fa-edit"></i></button>
                        <button class="btn btn-sm btn-outline-danger"
                                onclick="deletePlanning(<?= $plan['id_planing'] ?>)"
                                title="Supprimer"><i class="fas fa-trash"></i></button>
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
            <div class="pagination-info">Affichage <?= ($offset+1) ?>–<?= min($offset+$per_page,$total) ?> sur <?= $total ?> plannings</div>
            <nav class="pagination">
                <?php if ($page_num > 1): ?>
                    <a href="?page=planning&p=1" class="pagination-item"><i class="fas fa-angle-double-left"></i></a>
                    <a href="?page=planning&p=<?= $page_num-1 ?>" class="pagination-item"><i class="fas fa-angle-left"></i></a>
                <?php endif; ?>
                <?php $s=max(1,$page_num-2); $e=min($total_pages,$page_num+2);
                for ($i=$s;$i<=$e;$i++): ?>
                    <?php if ($i==$page_num): ?>
                        <span class="pagination-item active"><?= $i ?></span>
                    <?php else: ?>
                        <a href="?page=planning&p=<?= $i ?>" class="pagination-item"><?= $i ?></a>
                    <?php endif; ?>
                <?php endfor; ?>
                <?php if ($page_num < $total_pages): ?>
                    <a href="?page=planning&p=<?= $page_num+1 ?>" class="pagination-item"><i class="fas fa-angle-right"></i></a>
                    <a href="?page=planning&p=<?= $total_pages ?>" class="pagination-item"><i class="fas fa-angle-double-right"></i></a>
                <?php endif; ?>
            </nav>
        </div>
    </div>
    <?php endif; ?>
    <?php endif; ?>
</div>

<!-- Modal Ajout -->
<div id="addModal" class="modal">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h3><i class="fas fa-plus-circle" style="color:#48BB78;"></i> Ajouter au Planning</h3>
                <button class="modal-close" onclick="closeModal('addModal')">&times;</button>
            </div>
            <form id="addForm">
                <div class="modal-body">
                    <div class="form-group">
                        <label class="form-label required">Groupe de Manœuvre</label>
                        <select name="id_groupe" class="form-control" required>
                            <option value="">-- Sélectionner un groupe --</option>
                            <?php foreach ($groupes as $g): ?>
                                <option value="<?= $g['id_groupe'] ?>"><?= htmlspecialchars($g['nom_groupe']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label required">Date et Heure</label>
                        <input type="datetime-local" name="date_manuve" class="form-control" required
                               min="<?= date('Y-m-d\TH:i') ?>">
                        <small class="form-text">Sélectionnez la date et l'heure de la manœuvre</small>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Commentaire</label>
                        <textarea name="commentaire" class="form-control" rows="3"
                                  placeholder="Description, instructions..." maxlength="500"></textarea>
                        <small class="form-text">Maximum 500 caractères</small>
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
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h3><i class="fas fa-edit" style="color:#4A90E2;"></i> Modifier le Planning</h3>
                <button class="modal-close" onclick="closeModal('editModal')">&times;</button>
            </div>
            <form id="editForm">
                <input type="hidden" name="id" id="edit_id">
                <div class="modal-body">
                    <div class="form-group">
                        <label class="form-label required">Groupe de Manœuvre</label>
                        <select name="id_groupe" id="edit_groupe" class="form-control" required>
                            <option value="">-- Sélectionner --</option>
                            <?php foreach ($groupes as $g): ?>
                                <option value="<?= $g['id_groupe'] ?>"><?= htmlspecialchars($g['nom_groupe']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label required">Date et Heure</label>
                        <input type="datetime-local" name="date_manuve" id="edit_date" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Commentaire</label>
                        <textarea name="commentaire" id="edit_commentaire" class="form-control" rows="3" maxlength="500"></textarea>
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
// ✅ AJAX_URL correct
const AJAX_URL = (function() {
    const base = window.location.href.split('?')[0];
    const root = base.substring(0, base.lastIndexOf('/') + 1);
    return root + 'enterprise/planning_ajax.php';
})();

function showToast(msg, type='success') {
    const c=document.getElementById('toastContainer');
    const t=document.createElement('div');
    t.className=`toast ${type}`;
    t.innerHTML=`<i class="fas fa-${type==='success'?'check-circle':'exclamation-circle'}"></i> ${msg}`;
    c.appendChild(t);
    setTimeout(()=>{t.style.animation='toastOut .3s ease forwards';setTimeout(()=>t.remove(),300);},3000);
}
function openModal(id){const m=document.getElementById(id);if(m){m.style.display='flex';document.body.style.overflow='hidden';}}
function closeModal(id){const m=document.getElementById(id);if(m){m.style.display='none';document.body.style.overflow='auto';const f=m.querySelector('form');if(f)f.reset();}}

function editPlanning(p) {
    document.getElementById('edit_id').value          = p.id_planing;
    document.getElementById('edit_groupe').value      = p.id_groupe || '';
    document.getElementById('edit_commentaire').value = p.commentaire || '';
    if (p.date_manuve) {
        // Convertir en format datetime-local
        const d = new Date(p.date_manuve);
        const pad = n => String(n).padStart(2,'0');
        document.getElementById('edit_date').value =
            `${d.getFullYear()}-${pad(d.getMonth()+1)}-${pad(d.getDate())}T${pad(d.getHours())}:${pad(d.getMinutes())}`;
    }
    openModal('editModal');
}

function deletePlanning(id) {
    if (!confirm('Supprimer ce planning ?')) return;
    const fd=new FormData(); fd.append('action','delete'); fd.append('id',id);
    // ✅ credentials:'include'
    fetch(AJAX_URL, {method:'POST', body:fd, credentials:'include'})
        .then(r=>{if(!r.headers.get('Content-Type')?.includes('application/json'))return r.text().then(t=>{throw new Error('Réponse invalide: '+t.substring(0,100));});return r.json();})
        .then(data=>{
            if(data.success){document.getElementById('row-'+id)?.remove();showToast(data.message);}
            else showToast(data.message,'error');
        })
        .catch(err=>showToast('Erreur: '+err.message,'error'));
}

function submitForm(form, action) {
    if (!form.checkValidity()){form.reportValidity();return;}
    const btn=form.querySelector('button[type="submit"]');
    const orig=btn.innerHTML; btn.innerHTML='<i class="fas fa-spinner fa-spin"></i> Traitement...'; btn.disabled=true;
    const fd=new FormData(form); fd.append('action',action);
    // ✅ AJAX_URL + credentials
    fetch(AJAX_URL, {method:'POST', body:fd, credentials:'include'})
        .then(r=>{if(!r.headers.get('Content-Type')?.includes('application/json'))return r.text().then(t=>{throw new Error('Réponse invalide: '+t.substring(0,150));});return r.json();})
        .then(data=>{
            if(data.success){
                closeModal(form.closest('.modal')?.id);
                showToast(data.message);
                // ✅ Pas de Ctrl+R popup
                setTimeout(()=>{ window.location.href = window.location.href.split('?')[0] + '?page=planning'; },1200);
            } else {showToast(data.message,'error');btn.innerHTML=orig;btn.disabled=false;}
        })
        .catch(err=>{showToast('Erreur: '+err.message,'error');btn.innerHTML=orig;btn.disabled=false;});
}

document.addEventListener('DOMContentLoaded', function() {
    document.getElementById('addForm')?.addEventListener('submit',  function(e){e.preventDefault();submitForm(this,'add');});
    document.getElementById('editForm')?.addEventListener('submit', function(e){e.preventDefault();submitForm(this,'update');});
    document.addEventListener('keydown',e=>{if(e.key==='Escape')document.querySelectorAll('.modal').forEach(m=>{if(m.style.display==='flex')closeModal(m.id);});});
    // Fermer en cliquant sur overlay
    document.querySelectorAll('.modal').forEach(m=>{
        m.addEventListener('click',function(e){if(e.target===this)closeModal(this.id);});
    });
});
</script>