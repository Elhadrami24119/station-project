<?php
// pages/avis.php ✅ CORRIGÉ

if (!isset($pdo) && isset($db)) $pdo = $db;
if (!isset($pdo) || !$pdo instanceof PDO) {
    die("<div style='padding:15px;background:#F8D7DA;color:#721C24;border-radius:8px;'>Erreur: connexion non initialisée.</div>");
}

try {
    $page_num = isset($_GET['p']) ? max(1, (int)$_GET['p']) : 1;
    $per_page = 10;
    $offset   = ($page_num - 1) * $per_page;

    $stmt = $pdo->prepare("
        SELECT a.*, u.nom, u.prenom, s.nom_station
        FROM avis a
        LEFT JOIN utilisateur u ON a.id_user    = u.id_user
        LEFT JOIN station s    ON a.id_station  = s.id_station
        ORDER BY a.date_avis DESC
        LIMIT ? OFFSET ?
    ");
    $stmt->execute([$per_page, $offset]);
    $avis = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $total        = $pdo->query("SELECT COUNT(*) FROM avis")->fetchColumn();
    $total_pages  = ceil($total / $per_page);
    $noteMoyenne  = number_format($pdo->query("SELECT COALESCE(AVG(note),0) FROM avis")->fetchColumn(), 1);

    $users    = $pdo->query("SELECT * FROM utilisateur ORDER BY nom, prenom")->fetchAll(PDO::FETCH_ASSOC);
    $stations = $pdo->query("SELECT * FROM station ORDER BY nom_station")->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    $error = "Erreur lors du chargement: " . $e->getMessage();
    $avis=[]; $users=[]; $stations=[];
    $total=0; $total_pages=1; $page_num=1; $offset=0; $per_page=10;
    $noteMoyenne='0.0';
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
.stat-card-icon.warning{background:linear-gradient(135deg,#ED8936,#DD6B20)}
.stat-card-value{font-size:32px;font-weight:700;color:#2D3748;margin-bottom:5px}
.stat-card-label{font-size:13px;color:#718096}
.card{background:white;border-radius:12px;box-shadow:0 2px 8px rgba(0,0,0,.1);overflow:hidden;margin-bottom:20px}
.card-header{padding:20px 25px;border-bottom:1px solid #E2E8F0;background:#F7FAFC;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px}
.card-title{margin:0;font-size:18px;font-weight:600;color:#2D3748;display:flex;align-items:center;gap:10px}
.table-responsive{overflow-x:auto}
table{width:100%;border-collapse:collapse}
th,td{padding:15px 12px;text-align:left;border-bottom:1px solid #E2E8F0}
th{background:#F7FAFC;font-weight:600;color:#2D3748;font-size:12px;text-transform:uppercase;letter-spacing:.5px}
tbody tr:hover{background:#F7FAFC}
.badge{padding:5px 12px;border-radius:15px;font-size:11px;font-weight:600;display:inline-block}
.badge-secondary{background:#A0AEC0;color:white}.badge-info{background:#4299E1;color:white}
.badge-success{background:#48BB78;color:white}
.btn{padding:10px 20px;border-radius:8px;font-size:14px;font-weight:600;border:none;cursor:pointer;display:inline-flex;align-items:center;gap:8px;transition:all .3s}
.btn:hover{transform:translateY(-2px);box-shadow:0 5px 15px rgba(0,0,0,.2)}
.btn-success{background:linear-gradient(135deg,#48BB78,#38A169);color:white}
.btn-primary{background:linear-gradient(135deg,#4A90E2,#357ABD);color:white}
.btn-secondary{background:#E2E8F0;color:#4A5568}
.btn-sm{padding:6px 12px;font-size:13px}
.btn-outline-danger{background:transparent;border:2px solid #F56565;color:#F56565}
.btn-outline-danger:hover{background:#F56565;color:white}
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
textarea.form-control{resize:vertical;font-family:inherit}
.form-text{display:block;margin-top:5px;font-size:12px;color:#718096}
.empty-state{padding:60px 20px;text-align:center}
.empty-state i{font-size:64px;color:#CBD5E0;margin-bottom:20px}
.empty-state h3{color:#4A5568;margin-bottom:10px}
.empty-state p{color:#718096;margin-bottom:20px}
.card-footer{padding:20px 25px;border-top:1px solid #E2E8F0;background:#F7FAFC}
.pagination-wrapper{display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:15px}
.pagination-info{font-size:14px;color:#718096}
.pagination{display:flex;gap:5px}
.pagination-item{padding:8px 12px;border:2px solid #E2E8F0;border-radius:8px;color:#4A5568;text-decoration:none;transition:all .3s;font-weight:600;min-width:40px;text-align:center}
.pagination-item:hover{background:#F7FAFC;border-color:#4A90E2;color:#4A90E2}
.pagination-item.active{background:#4A90E2;color:white;border-color:#4A90E2}
#star-rating{font-size:32px;cursor:pointer;margin:10px 0}
#star-rating i{transition:all .2s}
.text-truncate{overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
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
[data-theme="dark"] .card-header,[data-theme="dark"] .card-footer,[data-theme="dark"] th,[data-theme="dark"] .modal-header,[data-theme="dark"] .modal-footer{background:var(--bg-header)!important;border-color:var(--border)!important}
[data-theme="dark"] .modal-body{background:var(--bg-card)!important}
[data-theme="dark"] .form-control,[data-theme="dark"] input,[data-theme="dark"] textarea,[data-theme="dark"] select{background:var(--input)!important;color:var(--text-main)!important;border-color:var(--border)!important}
[data-theme="dark"] option{background:var(--bg-card)!important;color:var(--text-main)!important}
[data-theme="dark"] h1,[data-theme="dark"] h3,[data-theme="dark"] .card-title,[data-theme="dark"] .stat-card-value,[data-theme="dark"] .form-label,[data-theme="dark"] td,[data-theme="dark"] th,[data-theme="dark"] strong{color:var(--text-main)!important}
[data-theme="dark"] p,[data-theme="dark"] .stat-card-title,[data-theme="dark"] .stat-card-label,[data-theme="dark"] .form-text,[data-theme="dark"] .pagination-info,[data-theme="dark"] .empty-state p{color:var(--text-sub)!important}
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
    <h1><i class="fas fa-star"></i> Gestion des Avis</h1>
    <p>Gérez les avis et commentaires des clients</p>
</div>

<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-card-header"><span class="stat-card-title">Note Moyenne</span><div class="stat-card-icon warning"><i class="fas fa-star"></i></div></div>
        <div class="stat-card-value"><?= $noteMoyenne ?> / 5</div>
        <div class="stat-card-label">Satisfaction client</div>
    </div>
    <div class="stat-card">
        <div class="stat-card-header"><span class="stat-card-title">Total Avis</span><div class="stat-card-icon primary"><i class="fas fa-comments"></i></div></div>
        <div class="stat-card-value"><?= number_format($total) ?></div>
        <div class="stat-card-label">Avis enregistrés</div>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h3 class="card-title">
            <i class="fas fa-list"></i> Liste des avis
            <span class="badge badge-info"><?= $total ?></span>
        </h3>
        <button class="btn btn-success" onclick="openModal('addModal')">
            <i class="fas fa-plus-circle"></i> Nouvel avis
        </button>
    </div>

    <?php if (empty($avis)): ?>
    <div class="empty-state">
        <i class="fas fa-star"></i><h3>Aucun avis</h3>
        <p>Commencez par ajouter le premier avis client</p>
        <button class="btn btn-primary" onclick="openModal('addModal')"><i class="fas fa-plus"></i> Ajouter un avis</button>
    </div>
    <?php else: ?>
    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th width="70">ID</th><th width="110">DATE</th><th>CLIENT</th>
                    <th>STATION</th><th width="140">NOTE</th><th>COMMENTAIRE</th><th width="80">ACTIONS</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($avis as $av): ?>
            <tr id="row-<?= $av['id_avis'] ?>">
                <td><span class="badge badge-secondary">#<?= $av['id_avis'] ?></span></td>
                <td><?= date('d/m/Y', strtotime($av['date_avis'])) ?></td>
                <td>
                    <i class="fas fa-user" style="color:#667EEA;margin-right:5px;"></i>
                    <strong><?= htmlspecialchars(trim(($av['prenom']??'').' '.($av['nom']??''))) ?></strong>
                </td>
                <td><span class="badge badge-success"><?= htmlspecialchars($av['nom_station']??'N/A') ?></span></td>
                <td>
                    <?php for ($i=1;$i<=5;$i++): ?>
                        <i class="fa<?= $i<=$av['note']?'s':'r' ?> fa-star" style="color:<?= $i<=$av['note']?'#FFD700':'#DDD' ?>;"></i>
                    <?php endfor; ?>
                </td>
                <td>
                    <div class="text-truncate" style="max-width:280px;" title="<?= htmlspecialchars($av['commentaire']??'') ?>">
                        <?= htmlspecialchars($av['commentaire']??'N/A') ?>
                    </div>
                </td>
                <td>
                    <button class="btn btn-sm btn-outline-danger"
                            onclick="deleteAvis(<?= $av['id_avis'] ?>)"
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
            <div class="pagination-info">Affichage <?= ($offset+1) ?>–<?= min($offset+$per_page,$total) ?> sur <?= $total ?> avis</div>
            <nav class="pagination">
                <?php if ($page_num > 1): ?>
                    <a href="?page=avis&p=1" class="pagination-item"><i class="fas fa-angle-double-left"></i></a>
                    <a href="?page=avis&p=<?= $page_num-1 ?>" class="pagination-item"><i class="fas fa-angle-left"></i></a>
                <?php endif; ?>
                <?php $s=max(1,$page_num-2); $e=min($total_pages,$page_num+2);
                for ($i=$s;$i<=$e;$i++): ?>
                    <?php if ($i==$page_num): ?>
                        <span class="pagination-item active"><?= $i ?></span>
                    <?php else: ?>
                        <a href="?page=avis&p=<?= $i ?>" class="pagination-item"><?= $i ?></a>
                    <?php endif; ?>
                <?php endfor; ?>
                <?php if ($page_num < $total_pages): ?>
                    <a href="?page=avis&p=<?= $page_num+1 ?>" class="pagination-item"><i class="fas fa-angle-right"></i></a>
                    <a href="?page=avis&p=<?= $total_pages ?>" class="pagination-item"><i class="fas fa-angle-double-right"></i></a>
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
                <h3><i class="fas fa-plus-circle" style="color:#48BB78;"></i> Ajouter un avis</h3>
                <button class="modal-close" onclick="closeModal('addModal')">&times;</button>
            </div>
            <form id="addForm">
                <div class="modal-body">
                    <div class="form-group">
                        <label class="form-label required">Client</label>
                        <select name="id_user" class="form-control" required>
                            <option value="">-- Choisir un client --</option>
                            <?php foreach ($users as $u): ?>
                                <option value="<?= $u['id_user'] ?>">
                                    <?= htmlspecialchars(trim(($u['prenom']??'').' '.($u['nom']??''))) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label required">Station</label>
                        <select name="id_station" class="form-control" required>
                            <option value="">-- Choisir une station --</option>
                            <?php foreach ($stations as $s): ?>
                                <option value="<?= $s['id_station'] ?>"><?= htmlspecialchars($s['nom_station']??'N/A') ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label required">Note</label>
                        <div id="star-rating">
                            <?php for ($i=1;$i<=5;$i++): ?>
                                <i class="far fa-star" data-rating="<?= $i ?>" style="color:#DDD;"></i>
                            <?php endfor; ?>
                        </div>
                        <input type="hidden" name="note" id="rating-value" value="0">
                        <small class="form-text">Cliquez sur les étoiles pour noter</small>
                    </div>
                    <div class="form-group">
                        <label class="form-label required">Commentaire</label>
                        <textarea name="commentaire" class="form-control" rows="4"
                                  placeholder="Partagez votre expérience..." required
                                  minlength="10" maxlength="500"></textarea>
                        <small class="form-text">Minimum 10 caractères</small>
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

<script>
// ✅ AJAX_URL correct
const AJAX_URL = (function() {
    const base = window.location.href.split('?')[0];
    const root = base.substring(0, base.lastIndexOf('/') + 1);
    return root + 'enterprise/avis_ajax.php';
})();

function showToast(msg,type='success'){const c=document.getElementById('toastContainer');const t=document.createElement('div');t.className=`toast ${type}`;t.innerHTML=`<i class="fas fa-${type==='success'?'check-circle':'exclamation-circle'}"></i> ${msg}`;c.appendChild(t);setTimeout(()=>{t.style.animation='toastOut .3s ease forwards';setTimeout(()=>t.remove(),300);},3000);}
function openModal(id){const m=document.getElementById(id);if(m){m.style.display='flex';document.body.style.overflow='hidden';}}
function closeModal(id){
    const m=document.getElementById(id);
    if(m){
        m.style.display='none';document.body.style.overflow='auto';
        const f=m.querySelector('form');if(f)f.reset();
        // Reset étoiles
        document.querySelectorAll('#star-rating i').forEach(s=>{s.classList.remove('fas');s.classList.add('far');s.style.color='#DDD';});
        const rv=document.getElementById('rating-value');if(rv)rv.value='0';
    }
}

// Système de notation
document.querySelectorAll('#star-rating i').forEach(star => {
    star.addEventListener('click', function() {
        const rating = this.getAttribute('data-rating');
        document.getElementById('rating-value').value = rating;
        document.querySelectorAll('#star-rating i').forEach(s => {
            const sr = s.getAttribute('data-rating');
            s.classList.toggle('fas', sr <= rating);
            s.classList.toggle('far', sr > rating);
            s.style.color = sr <= rating ? '#FFD700' : '#DDD';
        });
    });
    star.addEventListener('mouseenter', function() {
        const rating = this.getAttribute('data-rating');
        document.querySelectorAll('#star-rating i').forEach(s => {
            s.style.color = s.getAttribute('data-rating') <= rating ? '#FFD700' : '#DDD';
        });
    });
});
document.getElementById('star-rating')?.addEventListener('mouseleave', function() {
    const cur = document.getElementById('rating-value').value;
    document.querySelectorAll('#star-rating i').forEach(s => {
        s.style.color = s.getAttribute('data-rating') <= cur ? '#FFD700' : '#DDD';
    });
});

function deleteAvis(id) {
    if (!confirm('Supprimer cet avis ?')) return;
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
        if (document.getElementById('rating-value').value == '0') {
            showToast('Veuillez sélectionner une note','error'); return;
        }
        if (!this.checkValidity()){this.reportValidity();return;}
        const btn=this.querySelector('button[type="submit"]');
        const orig=btn.innerHTML; btn.innerHTML='<i class="fas fa-spinner fa-spin"></i> Traitement...'; btn.disabled=true;
        const fd=new FormData(this); fd.append('action','add');
        // ✅ AJAX_URL + credentials
        fetch(AJAX_URL,{method:'POST',body:fd,credentials:'include'})
            .then(r=>{if(!r.headers.get('Content-Type')?.includes('application/json'))return r.text().then(t=>{throw new Error('Réponse invalide: '+t.substring(0,150));});return r.json();})
            .then(data=>{
                if(data.success){
                    closeModal('addModal');
                    showToast(data.message);
                    // ✅ Pas de Ctrl+R popup
                    setTimeout(()=>{ window.location.href = window.location.href.split('?')[0] + '?page=avis'; },1200);
                } else {showToast(data.message,'error');btn.innerHTML=orig;btn.disabled=false;}
            })
            .catch(err=>{showToast('Erreur: '+err.message,'error');btn.innerHTML=orig;btn.disabled=false;});
    });
    document.addEventListener('keydown',e=>{if(e.key==='Escape')document.querySelectorAll('.modal').forEach(m=>{if(m.style.display==='flex')closeModal(m.id);});});
});
</script>