<?php
// pages/utilisateurs.php ✅ CORRIGÉ

if (!isset($pdo) && isset($db)) $pdo = $db;
if (!isset($pdo) || !$pdo instanceof PDO) {
    die("<div style='padding:15px;background:#F8D7DA;color:#721C24;border-radius:8px;'>Erreur: connexion non initialisée.</div>");
}

try {
    $page_num = isset($_GET['p']) ? max(1, (int)$_GET['p']) : 1;
    $per_page = 10;
    $offset   = ($page_num - 1) * $per_page;

    $stmt = $pdo->prepare("
        SELECT u.*,
               (SELECT COUNT(*) FROM employe e WHERE e.id_user = u.id_user) as is_employe,
               s.id_station, s.nom_station
        FROM utilisateur u
        LEFT JOIN station s ON s.id_gerant = u.id_user
        ORDER BY u.nom, u.prenom
        LIMIT ? OFFSET ?
    ");
    $stmt->execute([$per_page, $offset]);
    $utilisateurs = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $total       = $pdo->query("SELECT COUNT(*) FROM utilisateur")->fetchColumn();
    $total_pages = ceil($total / $per_page);
    $admins      = $pdo->query("SELECT COUNT(*) FROM utilisateur WHERE role='admin'")->fetchColumn();
    $gerants     = $pdo->query("SELECT COUNT(*) FROM utilisateur WHERE role='gerant'")->fetchColumn();
    $employes    = $pdo->query("SELECT COUNT(*) FROM utilisateur WHERE role='employe'")->fetchColumn();
    $clients     = $pdo->query("SELECT COUNT(*) FROM utilisateur WHERE role='client'")->fetchColumn();

    $stations = $pdo->query("
        SELECT s.id_station, s.nom_station, s.localisation,
               u.prenom as gerant_prenom, u.nom as gerant_nom
        FROM station s
        LEFT JOIN utilisateur u ON s.id_gerant = u.id_user
        ORDER BY s.nom_station
    ")->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    $error = "Erreur lors du chargement: " . $e->getMessage();
    $utilisateurs=[]; $total=0; $total_pages=1; $page_num=1; $offset=0;
    $admins=0; $gerants=0; $employes=0; $clients=0; $stations=[];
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
.stat-card-icon.purple{background:linear-gradient(135deg,#9F7AEA,#805AD5)}
.stat-card-value{font-size:32px;font-weight:700;color:#2D3748;margin-bottom:5px}
.stat-card-label{font-size:13px;color:#718096}
.card{background:white;border-radius:12px;box-shadow:0 2px 8px rgba(0,0,0,.1);overflow:hidden;margin-bottom:20px}
.card-header{padding:20px 25px;border-bottom:1px solid #E2E8F0;background:#F7FAFC;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px}
.card-title{margin:0;font-size:18px;font-weight:600;color:#2D3748;display:flex;align-items:center;gap:10px}
.table-responsive{overflow-x:auto}
table{width:100%;border-collapse:collapse}
th,td{padding:13px 12px;text-align:left;border-bottom:1px solid #E2E8F0}
th{background:#F7FAFC;font-weight:600;color:#2D3748;font-size:12px;text-transform:uppercase;letter-spacing:.5px}
tbody tr:hover{background:#F7FAFC}
.avatar-circle{width:38px;height:38px;border-radius:50%;display:inline-flex;align-items:center;justify-content:center;color:white;font-weight:bold;font-size:14px;background:linear-gradient(135deg,#4A90E2,#357ABD);flex-shrink:0}
.badge{padding:5px 12px;border-radius:15px;font-size:11px;font-weight:600;display:inline-block}
.badge-primary{background:#4A90E2;color:white}.badge-success{background:#48BB78;color:white}
.badge-warning{background:#ED8936;color:white}.badge-secondary{background:#A0AEC0;color:white}
.badge-info{background:#4299E1;color:white}.badge-purple{background:#9F7AEA;color:white}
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
.modal-dialog{position:relative;width:90%;max-width:580px;z-index:1001}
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
[data-theme="dark"] .form-control,[data-theme="dark"] input,[data-theme="dark"] select{background:var(--input)!important;color:var(--text-main)!important;border-color:var(--border)!important}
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
    <h1><i class="fas fa-users"></i> Gestion des Utilisateurs</h1>
    <p>Gérez les comptes utilisateurs du système</p>
</div>

<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-card-header"><span class="stat-card-title">Administrateurs</span><div class="stat-card-icon primary"><i class="fas fa-user-shield"></i></div></div>
        <div class="stat-card-value"><?= $admins ?></div><div class="stat-card-label">Comptes admin</div>
    </div>
    <div class="stat-card">
        <div class="stat-card-header"><span class="stat-card-title">Gérants</span><div class="stat-card-icon purple"><i class="fas fa-user-tie"></i></div></div>
        <div class="stat-card-value"><?= $gerants ?></div><div class="stat-card-label">Comptes gérant</div>
    </div>
    <div class="stat-card">
        <div class="stat-card-header"><span class="stat-card-title">Employés</span><div class="stat-card-icon success"><i class="fas fa-users"></i></div></div>
        <div class="stat-card-value"><?= $employes ?></div><div class="stat-card-label">Comptes employé</div>
    </div>
    <div class="stat-card">
        <div class="stat-card-header"><span class="stat-card-title">Clients</span><div class="stat-card-icon warning"><i class="fas fa-user"></i></div></div>
        <div class="stat-card-value"><?= $clients ?></div><div class="stat-card-label">Comptes client</div>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h3 class="card-title">
            <i class="fas fa-list"></i> Liste des utilisateurs
            <span class="badge badge-info"><?= $total ?></span>
        </h3>
        <button class="btn btn-success" onclick="openModal('addModal')">
            <i class="fas fa-plus-circle"></i> Nouvel utilisateur
        </button>
    </div>

    <?php if (empty($utilisateurs)): ?>
    <div class="empty-state">
        <i class="fas fa-users"></i><h3>Aucun utilisateur</h3>
        <p>Commencez par ajouter le premier utilisateur</p>
        <button class="btn btn-primary" onclick="openModal('addModal')"><i class="fas fa-plus"></i> Ajouter</button>
    </div>
    <?php else: ?>
    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th width="70">ID</th><th>UTILISATEUR</th><th>EMAIL</th>
                    <th width="110">RÔLE</th><th width="100">STATUT</th><th width="110">ACTIONS</th>
                </tr>
            </thead>
            <tbody>
            <?php
            $role_badges = ['admin'=>'primary','gerant'=>'purple','employe'=>'success','client'=>'warning'];
            foreach ($utilisateurs as $u):
                $initials = strtoupper(substr($u['prenom']??'U',0,1).substr($u['nom']??'S',0,1));
                $badge = $role_badges[$u['role']??''] ?? 'secondary';
                $isMe  = ((int)$u['id_user'] === (int)($_SESSION['user_id']??0));
            ?>
            <tr id="row-<?= $u['id_user'] ?>">
                <td><span class="badge badge-secondary">#<?= $u['id_user'] ?></span></td>
                <td>
                    <div style="display:flex;align-items:center;gap:10px;">
                        <div class="avatar-circle"><?= $initials ?></div>
                        <strong><?= htmlspecialchars(trim(($u['prenom']??'').' '.($u['nom']??''))) ?></strong>
                        <?php if ($isMe): ?><span class="badge badge-info" style="margin-left:4px;">Moi</span><?php endif; ?>
                    </div>
                </td>
                <td><i class="fas fa-envelope" style="color:#A0AEC0;margin-right:5px;"></i><?= htmlspecialchars($u['email']??'N/A') ?></td>
                <td><span class="badge badge-<?= $badge ?>"><?= ucfirst($u['role']??'N/A') ?></span></td>
                <td>
                    <?php if ($u['is_employe'] > 0): ?>
                        <span class="badge badge-info"><i class="fas fa-briefcase"></i> Affecté</span>
                    <?php else: ?>
                        <span class="badge badge-secondary">Libre</span>
                    <?php endif; ?>
                </td>
                <td>
                    <div class="btn-group">
                        <button class="btn btn-sm btn-outline-primary"
                                onclick='editUser(<?= json_encode($u, JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_HEX_AMP) ?>)'
                                title="Modifier"><i class="fas fa-edit"></i></button>
                        <?php if (!$isMe): ?>
                        <button class="btn btn-sm btn-outline-danger"
                                onclick="deleteUser(<?= $u['id_user'] ?>, '<?= htmlspecialchars(addslashes(trim(($u['prenom']??'').' '.($u['nom']??'')))) ?>')"
                                title="Supprimer"><i class="fas fa-trash"></i></button>
                        <?php endif; ?>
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
            <div class="pagination-info">Affichage <?= ($offset+1) ?>–<?= min($offset+$per_page,$total) ?> sur <?= $total ?> utilisateurs</div>
            <nav class="pagination">
                <?php if ($page_num > 1): ?>
                    <a href="?page=utilisateurs&p=1" class="pagination-item"><i class="fas fa-angle-double-left"></i></a>
                    <a href="?page=utilisateurs&p=<?= $page_num-1 ?>" class="pagination-item"><i class="fas fa-angle-left"></i></a>
                <?php endif; ?>
                <?php $s=max(1,$page_num-2); $e=min($total_pages,$page_num+2);
                for ($i=$s;$i<=$e;$i++): ?>
                    <?php if ($i==$page_num): ?>
                        <span class="pagination-item active"><?= $i ?></span>
                    <?php else: ?>
                        <a href="?page=utilisateurs&p=<?= $i ?>" class="pagination-item"><?= $i ?></a>
                    <?php endif; ?>
                <?php endfor; ?>
                <?php if ($page_num < $total_pages): ?>
                    <a href="?page=utilisateurs&p=<?= $page_num+1 ?>" class="pagination-item"><i class="fas fa-angle-right"></i></a>
                    <a href="?page=utilisateurs&p=<?= $total_pages ?>" class="pagination-item"><i class="fas fa-angle-double-right"></i></a>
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
                <h3><i class="fas fa-user-plus" style="color:#48BB78;"></i> Ajouter un utilisateur</h3>
                <button class="modal-close" onclick="closeModal('addModal')">&times;</button>
            </div>
            <form id="addForm">
                <div class="modal-body">
                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:15px;">
                        <div class="form-group">
                            <label class="form-label required">Nom</label>
                            <input type="text" name="nom" class="form-control" placeholder="Nom de famille" required minlength="2" maxlength="100">
                        </div>
                        <div class="form-group">
                            <label class="form-label required">Prénom</label>
                            <input type="text" name="prenom" class="form-control" placeholder="Prénom" required minlength="2" maxlength="100">
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="form-label required">Email</label>
                        <input type="email" name="email" class="form-control" placeholder="exemple@email.com" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label required">Mot de passe</label>
                        <input type="password" name="password" class="form-control" placeholder="••••••••" required minlength="6">
                        <small class="form-text">Minimum 6 caractères</small>
                    </div>
                    <div class="form-group">
                        <label class="form-label required">Rôle</label>
                        <select name="role" id="add_role" class="form-control" required onchange="toggleStation('add')">
                            <option value="">-- Choisir --</option>
                            <option value="admin">Administrateur</option>
                            <option value="gerant">Gérant</option>
                            <option value="employe">Employé</option>
                            <option value="client">Client</option>
                        </select>
                    </div>
                    <div class="form-group" id="add_station_field" style="display:none;">
                        <label class="form-label">Station affectée</label>
                        <select name="id_station" class="form-control">
                            <option value="">-- Aucune station --</option>
                            <?php foreach ($stations as $st): ?>
                                <option value="<?= $st['id_station'] ?>">
                                    <?= htmlspecialchars($st['nom_station']) ?> — <?= htmlspecialchars($st['localisation']??'') ?>
                                    <?= empty($st['gerant_nom']) ? ' (disponible)' : ' (gérant: '.$st['gerant_prenom'].' '.$st['gerant_nom'].')' ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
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
                <h3><i class="fas fa-user-edit" style="color:#4A90E2;"></i> Modifier l'utilisateur</h3>
                <button class="modal-close" onclick="closeModal('editModal')">&times;</button>
            </div>
            <form id="editForm">
                <input type="hidden" name="id" id="edit_id">
                <div class="modal-body">
                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:15px;">
                        <div class="form-group">
                            <label class="form-label required">Nom</label>
                            <input type="text" name="nom" id="edit_nom" class="form-control" required minlength="2" maxlength="100">
                        </div>
                        <div class="form-group">
                            <label class="form-label required">Prénom</label>
                            <input type="text" name="prenom" id="edit_prenom" class="form-control" required minlength="2" maxlength="100">
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="form-label required">Email</label>
                        <input type="email" name="email" id="edit_email" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Nouveau mot de passe</label>
                        <input type="password" name="password" id="edit_password" class="form-control"
                               placeholder="Laisser vide pour ne pas modifier" minlength="6">
                        <small class="form-text">Vide = conserver l'ancien mot de passe</small>
                    </div>
                    <div class="form-group">
                        <label class="form-label required">Rôle</label>
                        <select name="role" id="edit_role" class="form-control" required onchange="toggleStation('edit')">
                            <option value="admin">Administrateur</option>
                            <option value="gerant">Gérant</option>
                            <option value="employe">Employé</option>
                            <option value="client">Client</option>
                        </select>
                    </div>
                    <div class="form-group" id="edit_station_field" style="display:none;">
                        <label class="form-label">Station affectée</label>
                        <select name="id_station" id="edit_station" class="form-control">
                            <option value="">-- Aucune station --</option>
                            <?php foreach ($stations as $st): ?>
                                <option value="<?= $st['id_station'] ?>">
                                    <?= htmlspecialchars($st['nom_station']) ?> — <?= htmlspecialchars($st['localisation']??'') ?>
                                    <?= empty($st['gerant_nom']) ? ' (disponible)' : ' (gérant: '.$st['gerant_prenom'].' '.$st['gerant_nom'].')' ?>
                                </option>
                            <?php endforeach; ?>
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

<script>
// ✅ AJAX_URL correct
const AJAX_URL = (function() {
    const base = window.location.href.split('?')[0];
    const root = base.substring(0, base.lastIndexOf('/') + 1);
    return root + 'pages/utilisateurs_ajax.php';
})();

function showToast(msg,type='success'){const c=document.getElementById('toastContainer');const t=document.createElement('div');t.className=`toast ${type}`;t.innerHTML=`<i class="fas fa-${type==='success'?'check-circle':'exclamation-circle'}"></i> ${msg}`;c.appendChild(t);setTimeout(()=>{t.style.animation='toastOut .3s ease forwards';setTimeout(()=>t.remove(),300);},3500);}
function openModal(id){const m=document.getElementById(id);if(m){m.style.display='flex';document.body.style.overflow='hidden';}}
function closeModal(id){
    const m=document.getElementById(id);
    if(m){
        m.style.display='none';document.body.style.overflow='auto';
        const f=m.querySelector('form');if(f)f.reset();
        m.querySelectorAll('[id$="_station_field"]').forEach(el=>el.style.display='none');
    }
}

function toggleStation(mode) {
    const role = document.getElementById(mode+'_role')?.value;
    const field = document.getElementById(mode+'_station_field');
    if (field) field.style.display = role === 'gerant' ? 'block' : 'none';
}

function editUser(u) {
    document.getElementById('edit_id').value      = u.id_user;
    document.getElementById('edit_nom').value     = u.nom || '';
    document.getElementById('edit_prenom').value  = u.prenom || '';
    document.getElementById('edit_email').value   = u.email || '';
    document.getElementById('edit_role').value    = u.role || '';
    document.getElementById('edit_password').value= '';
    toggleStation('edit');
    if (u.role === 'gerant' && u.id_station) {
        document.getElementById('edit_station').value = u.id_station;
    }
    openModal('editModal');
}

function deleteUser(id, nom) {
    if (!confirm(`Supprimer l'utilisateur "${nom}" ?`)) return;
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

function submitForm(form, action) {
    if (!form.checkValidity()){form.reportValidity();return;}
    const btn=form.querySelector('button[type="submit"]');
    const orig=btn.innerHTML; btn.innerHTML='<i class="fas fa-spinner fa-spin"></i> Traitement...'; btn.disabled=true;
    const fd=new FormData(form); fd.append('action',action);
    // ✅ AJAX_URL + credentials:'include'
    fetch(AJAX_URL,{method:'POST',body:fd,credentials:'include'})
        .then(r=>{if(!r.headers.get('Content-Type')?.includes('application/json'))return r.text().then(t=>{throw new Error('Réponse invalide: '+t.substring(0,150));});return r.json();})
        .then(data=>{
            if(data.success){
                closeModal(form.closest('.modal')?.id);
                showToast(data.message);
                // ✅ Pas de Ctrl+R "Confirm Form Resubmission"
                setTimeout(()=>{ window.location.href = window.location.href.split('?')[0] + '?page=utilisateurs'; },1200);
            } else {showToast(data.message,'error');btn.innerHTML=orig;btn.disabled=false;}
        })
        .catch(err=>{showToast('Erreur: '+err.message,'error');btn.innerHTML=orig;btn.disabled=false;});
}

document.addEventListener('DOMContentLoaded', function() {
    document.getElementById('addForm')?.addEventListener('submit',  function(e){e.preventDefault();submitForm(this,'add');});
    document.getElementById('editForm')?.addEventListener('submit', function(e){e.preventDefault();submitForm(this,'update');});
    document.addEventListener('keydown',e=>{if(e.key==='Escape')document.querySelectorAll('.modal').forEach(m=>{if(m.style.display==='flex')closeModal(m.id);});});
});
</script>