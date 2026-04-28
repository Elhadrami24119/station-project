<?php
// ================================================================
// /var/www/html/mastation/enterprise/index.php
// Portail Entreprise — accès: role = 'enterprise' uniquement
// ================================================================

if (session_status() === PHP_SESSION_NONE) {
    session_name('PHPSESSID');
    session_start();
}

// ── Auth ─────────────────────────────────────────────────────
if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit();
}

if ($_SESSION['role'] !== 'enterprise') {
    $redirects = [
        'admin'   => '../index.php',
        'gerant'  => '../gerant/index.php',
        'employe' => '../employe/index.php',
        'client'  => '../client/index.php',
    ];
    header('Location: ' . ($redirects[$_SESSION['role']] ?? '../login.php'));
    exit();
}

// ── DB ───────────────────────────────────────────────────────
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

if (!isset($db) && isset($pdo)) $db = $pdo;
if (!isset($db) || !$db instanceof PDO) {
    die("<div style='font-family:sans-serif;padding:40px;text-align:center;'>
        <h2 style='color:#F56565'>Erreur de connexion</h2>
        <p>Base de données non disponible. Contactez l'administrateur.</p>
    </div>");
}

// ── Page courante ────────────────────────────────────────────
$allowed_pages = [
    'dashboard','stations','carburants','tanks','prix',
    'ventes','paiements','employes','planning','groupes',
    'avis','statistiques','parametres',
];
$page = $_GET['page'] ?? 'dashboard';
if (!in_array($page, $allowed_pages)) $page = 'dashboard';

$page_file = __DIR__ . '/' . $page . '.php';
if (!file_exists($page_file)) { $page = 'dashboard'; $page_file = __DIR__ . '/dashboard.php'; }

// ── Données gérant ───────────────────────────────────────────
try {
    $stmt = $db->prepare("SELECT * FROM utilisateur WHERE id_user = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $me = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];

    $stmt2 = $db->prepare("SELECT * FROM station LIMIT 1");
    $stmt2->execute([]);
    $myStation = $stmt2->fetch(PDO::FETCH_ASSOC) ?: null;
    $sid = (int)($myStation['id_station'] ?? 0);

    // Badges sidebar
    $nbAlertesActives = $sid ? (int)$db->query(
        "SELECT COUNT(*) FROM alerte_cuve ac
         JOIN cuve c ON ac.id_cuve=c.id_cuve
         WHERE ac.statut='active' AND c.id_station=$sid"
    )->fetchColumn() : 0;

    $nbVentesAuj = $sid ? (int)$db->query(
        "SELECT COUNT(*) FROM vente v
         JOIN employe e ON v.id_employe=e.id_employe
         WHERE DATE(v.date_vente)=CURDATE() AND e.id_station=$sid"
    )->fetchColumn() : 0;

    $nbAvisNonLus = (int)$db->query(
        "SELECT COUNT(*) FROM avis WHERE DATE(date_avis)=CURDATE()"
    )->fetchColumn();

} catch (PDOException $e) {
    $me = []; $myStation = null; $nbAlertesActives = 0; $nbVentesAuj = 0; $nbAvisNonLus = 0;
}

$prenom   = htmlspecialchars($me['prenom'] ?? 'Entreprise');
$nom      = htmlspecialchars($me['nom'] ?? '');
$initials = strtoupper(substr($me['prenom'] ?? 'G', 0, 1) . substr($me['nom'] ?? '', 0, 1));
$staNom   = htmlspecialchars($myStation['nom_station'] ?? 'Ma Station');
$staLoc   = htmlspecialchars($myStation['localisation'] ?? '');

// ── Menu ─────────────────────────────────────────────────────
$menu = [
    'main'  => [
        ['id'=>'dashboard',  'icon'=>'fas fa-tachometer-alt','label'=>'Tableau de bord'],
    ],
    'gestion' => [
        ['id'=>'stations',   'icon'=>'fas fa-gas-pump',      'label'=>'Stations'],
        ['id'=>'carburants', 'icon'=>'fas fa-oil-can',       'label'=>'Carburants'],
        ['id'=>'tanks',      'icon'=>'fas fa-database',      'label'=>'Cuves & Tanks',  'badge'=>$nbAlertesActives],
        ['id'=>'prix',       'icon'=>'fas fa-tags',          'label'=>'Prix'],
    ],
    'transactions' => [
        ['id'=>'ventes',     'icon'=>'fas fa-shopping-cart', 'label'=>'Ventes',         'badge'=>$nbVentesAuj],
        ['id'=>'paiements',  'icon'=>'fas fa-credit-card',   'label'=>'Paiements'],
    ],
    'equipe' => [
        ['id'=>'employes',   'icon'=>'fas fa-users',         'label'=>'Employés'],
        ['id'=>'planning',   'icon'=>'fas fa-calendar-alt',  'label'=>'Planning'],
        ['id'=>'groupes',    'icon'=>'fas fa-layer-group',   'label'=>'Groupes'],
    ],
    'analyse' => [
        ['id'=>'avis',        'icon'=>'fas fa-star',         'label'=>'Avis Clients',   'badge'=>$nbAvisNonLus],
        ['id'=>'statistiques','icon'=>'fas fa-chart-pie',    'label'=>'Statistiques'],
    ],
    'systeme' => [
        ['id'=>'parametres', 'icon'=>'fas fa-cog',           'label'=>'Paramètres'],
    ],
];

$sectionLabels = [
    'main'=>'','gestion'=>'Gestion','transactions'=>'Transactions',
    'equipe'=>'Équipe','analyse'=>'Analyse','systeme'=>'Système'
];

// Titre page courante
$pageTitle = 'Tableau de bord';
foreach ($menu as $items) {
    foreach ($items as $item) {
        if ($item['id'] === $page) { $pageTitle = $item['label']; break 2; }
    }
}
?>
<!DOCTYPE html>
<html lang="fr" data-theme="light">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= $staNom ?> · <?= $pageTitle ?></title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap">
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<style>
    /* ────────────────────────────────────────────────────────────
    VARIABLES
    ──────────────────────────────────────────────────────────── */
    :root {
        --sw: 255px;
        --sw-c: 68px;
        --hh: 64px;
        /* Light */
        --bg:       #F0F4F8;
        --bg-card:  #FFFFFF;
        --bg-hdr:   #FFFFFF;
        --bg-sb:    #1A2233;
        --sb-hover: rgba(255,255,255,0.07);
        --sb-act:   rgba(74,144,226,0.22);
        --txt:      #2D3748;
        --txt-s:    #718096;
        --txt-sb:   rgba(255,255,255,0.70);
        --txt-sba:  #FFFFFF;
        --border:   #E2E8F0;
        --hover:    #F7FAFC;
        --input:    #F7FAFC;
        --accent:   #4A90E2;
        --green:    #48BB78;
        --orange:   #ED8936;
        --red:      #F56565;
        --purple:   #9F7AEA;
        --sh1: 0 1px 3px rgba(0,0,0,.08);
        --sh2: 0 4px 16px rgba(0,0,0,.10);
        --sh3: 0 8px 32px rgba(0,0,0,.15);
        --r:  12px;
        --r2: 8px;
        --tr: all .22s ease;
    }
    [data-theme="dark"] {
        --bg:       #0C0E13;
        --bg-card:  #161922;
        --bg-hdr:   #111420;
        --bg-sb:    #0C0E13;
        --sb-hover: rgba(255,255,255,0.05);
        --sb-act:   rgba(74,144,226,0.18);
        --txt:      #E8EDF5;
        --txt-s:    #8896A5;
        --border:   #252932;
        --hover:    #1E2230;
        --input:    #161922;
    }

    /* ── RESET ── */
    *,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
    html,body{height:100%;font-family:'Inter',sans-serif;font-size:14px;
        color:var(--txt);background:var(--bg);overflow:hidden}
    a{text-decoration:none;color:inherit}

    /* ── LAYOUT ── */
    .app{display:flex;height:100vh;overflow:hidden}

    /* ────────────────────────────────────────────────────────────
    SIDEBAR
    ──────────────────────────────────────────────────────────── */
    .sb{
        width:var(--sw);min-width:var(--sw);
        background:var(--bg-sb);
        display:flex;flex-direction:column;
        transition:var(--tr);overflow:hidden;
        position:relative;z-index:100;flex-shrink:0;
    }
    .sb.collapsed{width:var(--sw-c);min-width:var(--sw-c)}

    /* Brand */
    .sb-brand{
        padding:16px;display:flex;align-items:center;gap:12px;
        border-bottom:1px solid rgba(255,255,255,0.07);
        min-height:var(--hh);flex-shrink:0;
    }
    .sb-logo{
        width:36px;height:36px;border-radius:10px;flex-shrink:0;
        background:linear-gradient(135deg,var(--accent),#2E6BC4);
        display:flex;align-items:center;justify-content:center;
        color:#fff;font-size:17px;
    }
    .sb-brand-text{overflow:hidden;white-space:nowrap}
    .sb-brand-text h2{color:#fff;font-size:15px;font-weight:700;line-height:1.2}
    .sb-brand-text small{color:rgba(255,255,255,.4);font-size:10px;
        text-transform:uppercase;letter-spacing:.8px}

    /* Station info */
    .sb-station{
        padding:10px 16px;border-bottom:1px solid rgba(255,255,255,0.05);
        display:flex;align-items:center;gap:9px;flex-shrink:0;overflow:hidden;
    }
    .sb-dot{width:7px;height:7px;border-radius:50%;background:var(--green);
        flex-shrink:0;box-shadow:0 0 6px var(--green)}
    .sb-sta-name{color:rgba(255,255,255,.55);font-size:11.5px;font-weight:500;
        white-space:nowrap;overflow:hidden;text-overflow:ellipsis}

    /* Nav */
    .sb-nav{flex:1;overflow-y:auto;padding:8px 0;
        scrollbar-width:thin;scrollbar-color:rgba(255,255,255,.1) transparent}
    .sb-nav::-webkit-scrollbar{width:3px}
    .sb-nav::-webkit-scrollbar-thumb{background:rgba(255,255,255,.1);border-radius:2px}

    .sb-section{padding:10px 14px 3px;font-size:10px;font-weight:600;
        color:rgba(255,255,255,.22);text-transform:uppercase;letter-spacing:1px;
        white-space:nowrap;overflow:hidden}
    .sb.collapsed .sb-section{opacity:0;height:0;padding:0}

    .nav-item{
        display:flex;align-items:center;gap:11px;
        padding:10px 16px;color:var(--txt-sb);
        cursor:pointer;transition:var(--tr);
        white-space:nowrap;position:relative;overflow:hidden;
    }
    .nav-item:hover{background:var(--sb-hover);color:#fff}
    .nav-item.active{background:var(--sb-act);color:var(--txt-sba);font-weight:600}
    .nav-item.active::before{
        content:'';position:absolute;left:0;top:0;bottom:0;
        width:3px;background:var(--accent);border-radius:0 2px 2px 0;
    }
    .nav-item i{font-size:15px;width:19px;text-align:center;flex-shrink:0}
    .nav-label{font-size:13px;overflow:hidden}
    .nav-badge{
        margin-left:auto;background:var(--red);color:#fff;
        font-size:10px;font-weight:700;padding:2px 6px;
        border-radius:10px;flex-shrink:0;
    }

    /* Footer */
    .sb-foot{border-top:1px solid rgba(255,255,255,.07);padding:10px;flex-shrink:0}
    .user-card{
        display:flex;align-items:center;gap:10px;padding:8px 10px;
        border-radius:var(--r2);cursor:pointer;transition:var(--tr);overflow:hidden;
    }
    .user-card:hover{background:var(--sb-hover)}
    .user-av{
        width:34px;height:34px;border-radius:50%;flex-shrink:0;
        background:linear-gradient(135deg,var(--accent),#764BA2);
        display:flex;align-items:center;justify-content:center;
        color:#fff;font-weight:700;font-size:12px;
    }
    .user-info{overflow:hidden;flex:1}
    .user-name{color:#fff;font-size:13px;font-weight:600;
        white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
    .user-role{color:rgba(255,255,255,.4);font-size:10.5px}
    .user-out{
        color:rgba(255,255,255,.35);font-size:14px;padding:4px;
        flex-shrink:0;transition:color .2s;border-radius:4px;
        background:none;border:none;cursor:pointer;
    }
    .user-out:hover{color:var(--red)}

    /* ────────────────────────────────────────────────────────────
    MAIN
    ──────────────────────────────────────────────────────────── */
    .main{flex:1;display:flex;flex-direction:column;overflow:hidden;min-width:0}

    /* Header */
    .hdr{
        height:var(--hh);min-height:var(--hh);
        background:var(--bg-hdr);border-bottom:1px solid var(--border);
        display:flex;align-items:center;padding:0 22px;gap:14px;
        box-shadow:var(--sh1);position:relative;z-index:50;
    }
    .hdr-toggle{
        background:none;border:none;font-size:19px;color:var(--txt-s);
        cursor:pointer;padding:7px;border-radius:var(--r2);transition:var(--tr);
    }
    .hdr-toggle:hover{background:var(--hover);color:var(--txt)}

    .breadcrumb{display:flex;align-items:center;gap:7px;flex:1;min-width:0}
    .bc-home{color:var(--txt-s);font-size:12.5px;white-space:nowrap;
        display:flex;align-items:center;gap:5px}
    .bc-sep{color:var(--border);font-size:11px}
    .bc-cur{color:var(--txt);font-weight:600;font-size:14.5px;
        white-space:nowrap;overflow:hidden;text-overflow:ellipsis}

    .hdr-right{display:flex;align-items:center;gap:8px;flex-shrink:0}

    .hdr-date{font-size:12px;color:var(--txt-s);white-space:nowrap}

    .hdr-btn{
        background:none;border:none;width:36px;height:36px;
        border-radius:var(--r2);display:flex;align-items:center;
        justify-content:center;color:var(--txt-s);font-size:15px;
        cursor:pointer;transition:var(--tr);position:relative;
    }
    .hdr-btn:hover{background:var(--hover);color:var(--txt)}
    .hdr-btn .dot{
        position:absolute;top:6px;right:6px;
        width:7px;height:7px;background:var(--red);
        border-radius:50%;border:2px solid var(--bg-hdr);
    }

    .theme-btn{
        border:1px solid var(--border);width:36px;height:36px;
        border-radius:var(--r2);display:flex;align-items:center;
        justify-content:center;color:var(--txt-s);font-size:14px;
        cursor:pointer;background:none;transition:var(--tr);
    }
    .theme-btn:hover{background:var(--hover);color:var(--txt)}

    .hdr-user{
        display:flex;align-items:center;gap:8px;
        padding:5px 12px;border-radius:var(--r2);
        background:var(--hover);border:1px solid var(--border);
        cursor:default;
    }
    .hdr-user-av{
        width:28px;height:28px;border-radius:50%;
        background:linear-gradient(135deg,var(--accent),#764BA2);
        display:flex;align-items:center;justify-content:center;
        color:#fff;font-weight:700;font-size:11px;flex-shrink:0;
    }
    .hdr-user-name{font-size:12.5px;font-weight:600;color:var(--txt);
        white-space:nowrap}

    /* Content */
    .content{flex:1;overflow-y:auto;padding:24px;background:var(--bg)}

    /* Overlay mobile */
    .sb-overlay{
        display:none;position:fixed;inset:0;
        background:rgba(0,0,0,.5);z-index:99;
        backdrop-filter:blur(3px);
    }

    /* ────────────────────────────────────────────────────────────
    COMPOSANTS PARTAGÉS (utilisés par les sous-pages)
    ──────────────────────────────────────────────────────────── */
    /* Cards */
    .card{background:var(--bg-card);border-radius:var(--r);
        box-shadow:var(--sh1);border:1px solid var(--border);
        overflow:hidden;margin-bottom:20px}
    .card-header{
        padding:16px 20px;border-bottom:1px solid var(--border);
        background:var(--bg-card);display:flex;justify-content:space-between;
        align-items:center;flex-wrap:wrap;gap:10px;
    }
    .card-title{margin:0;font-size:15.5px;font-weight:600;color:var(--txt);
        display:flex;align-items:center;gap:8px}
    .card-footer{padding:14px 20px;border-top:1px solid var(--border);background:var(--hover)}

    /* Stats */
    .stats-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));
        gap:16px;margin-bottom:20px}
    .stat-card{background:var(--bg-card);border-radius:var(--r);padding:18px;
        border:1px solid var(--border);transition:var(--tr)}
    .stat-card:hover{transform:translateY(-3px);box-shadow:var(--sh2)}
    .stat-card-header{display:flex;justify-content:space-between;
        align-items:center;margin-bottom:12px}
    .stat-card-title{font-size:11px;color:var(--txt-s);font-weight:600;
        text-transform:uppercase;letter-spacing:.5px}
    .stat-card-icon{width:42px;height:42px;border-radius:10px;
        display:flex;align-items:center;justify-content:center;
        font-size:19px;color:#fff}
    .sci-primary{background:linear-gradient(135deg,#4A90E2,#357ABD)}
    .sci-success{background:linear-gradient(135deg,#48BB78,#38A169)}
    .sci-warning{background:linear-gradient(135deg,#ED8936,#DD6B20)}
    .sci-danger {background:linear-gradient(135deg,#F56565,#C53030)}
    .sci-purple {background:linear-gradient(135deg,#9F7AEA,#805AD5)}
    .sci-teal   {background:linear-gradient(135deg,#38B2AC,#2C7A7B)}
    .stat-card-value{font-size:26px;font-weight:700;color:var(--txt);
        margin-bottom:4px;line-height:1}
    .stat-card-label{font-size:12px;color:var(--txt-s)}

    /* Table */
    .table-responsive{overflow-x:auto}
    table{width:100%;border-collapse:collapse}
    th,td{padding:13px 12px;text-align:left;border-bottom:1px solid var(--border);
        color:var(--txt)}
    th{background:var(--hover);font-weight:600;font-size:11px;
        text-transform:uppercase;letter-spacing:.5px;color:var(--txt-s)}
    tbody tr:hover{background:var(--hover)}

    /* Badges */
    .badge{padding:4px 10px;border-radius:12px;font-size:11px;
        font-weight:600;display:inline-block;white-space:nowrap}
    .badge-primary  {background:#EBF4FF;color:#2B6CB0}
    .badge-success  {background:#F0FFF4;color:#276749}
    .badge-warning  {background:#FFFAF0;color:#C05621}
    .badge-danger   {background:#FFF5F5;color:#C53030}
    .badge-info     {background:#EBF8FF;color:#2C7A7B}
    .badge-secondary{background:var(--hover);color:var(--txt-s)}
    .badge-purple   {background:#FAF5FF;color:#6B46C1}
    [data-theme="dark"] .badge-primary  {background:rgba(74,144,226,.15);color:#90CDF4}
    [data-theme="dark"] .badge-success  {background:rgba(72,187,120,.15);color:#9AE6B4}
    [data-theme="dark"] .badge-warning  {background:rgba(237,137,54,.15);color:#FBD38D}
    [data-theme="dark"] .badge-danger   {background:rgba(245,101,101,.15);color:#FEB2B2}
    [data-theme="dark"] .badge-info     {background:rgba(66,153,225,.15);color:#90CDF4}
    [data-theme="dark"] .badge-secondary{background:var(--hover);color:var(--txt-s)}
    [data-theme="dark"] .badge-purple   {background:rgba(159,122,234,.15);color:#D6BCFA}

    /* Buttons */
    .btn{
        padding:9px 18px;border-radius:var(--r2);font-size:13px;font-weight:600;
        border:none;cursor:pointer;display:inline-flex;align-items:center;gap:7px;
        transition:var(--tr);font-family:inherit;
    }
    .btn:hover{transform:translateY(-1px);box-shadow:0 4px 12px rgba(0,0,0,.15)}
    .btn:active{transform:translateY(0)}
    .btn-primary  {background:linear-gradient(135deg,#4A90E2,#357ABD);color:#fff}
    .btn-success  {background:linear-gradient(135deg,#48BB78,#38A169);color:#fff}
    .btn-danger   {background:linear-gradient(135deg,#F56565,#C53030);color:#fff}
    .btn-secondary{background:var(--hover);color:var(--txt);border:1px solid var(--border)}
    .btn-sm       {padding:6px 12px;font-size:12px}
    .btn-outline-primary{background:transparent;border:2px solid var(--accent);color:var(--accent)}
    .btn-outline-primary:hover{background:var(--accent);color:#fff}
    .btn-outline-danger {background:transparent;border:2px solid var(--red);color:var(--red)}
    .btn-outline-danger:hover{background:var(--red);color:#fff}
    .btn-group{display:flex;gap:5px}

    /* Forms */
    .form-group{margin-bottom:18px}
    .form-label{display:block;margin-bottom:6px;font-weight:600;
        color:var(--txt);font-size:13px}
    .form-label.required::after{content:' *';color:var(--red)}
    .form-control{
        width:100%;padding:10px 13px;border:2px solid var(--border);
        border-radius:var(--r2);font-size:13px;background:var(--input);
        color:var(--txt);transition:var(--tr);font-family:inherit;
        box-sizing:border-box;
    }
    .form-control:focus{outline:none;border-color:var(--accent);
        background:var(--bg-card);box-shadow:0 0 0 3px rgba(74,144,226,.1)}
    textarea.form-control{resize:vertical}
    .form-text{display:block;margin-top:4px;font-size:11px;color:var(--txt-s)}
    select.form-control option{background:var(--bg-card);color:var(--txt)}
    .form-row{display:grid;grid-template-columns:1fr 1fr;gap:16px}

    /* Modals */
    .modal{display:none;position:fixed;inset:0;z-index:1000;
        align-items:center;justify-content:center}
    .modal-ov{position:absolute;inset:0;background:rgba(0,0,0,.55);
        backdrop-filter:blur(4px)}
    .modal-dlg{position:relative;width:90%;max-width:580px;z-index:1001}
    .modal-content{background:var(--bg-card);border-radius:var(--r);
        box-shadow:var(--sh3);overflow:hidden;
        animation:slideDown .28s ease;border:1px solid var(--border)}
    @keyframes slideDown{from{opacity:0;transform:translateY(-36px)}
        to{opacity:1;transform:translateY(0)}}
    .modal-header{padding:16px 20px;border-bottom:1px solid var(--border);
        display:flex;justify-content:space-between;align-items:center}
    .modal-header h3{margin:0;font-size:17px;display:flex;
        align-items:center;gap:9px;color:var(--txt)}
    .modal-close{background:none;border:none;font-size:21px;color:var(--txt-s);
        cursor:pointer;width:30px;height:30px;display:flex;align-items:center;
        justify-content:center;border-radius:6px;transition:var(--tr)}
    .modal-close:hover{background:var(--hover);color:var(--red)}
    .modal-body{padding:20px;max-height:calc(90vh - 150px);overflow-y:auto}
    .modal-footer{padding:13px 20px;border-top:1px solid var(--border);
        display:flex;justify-content:flex-end;gap:10px}

    /* Pagination */
    .pagination-wrapper{display:flex;justify-content:space-between;
        align-items:center;flex-wrap:wrap;gap:10px}
    .pagination-info{font-size:13px;color:var(--txt-s)}
    .pagination{display:flex;gap:5px}
    .pagination-item{padding:7px 11px;border:1.5px solid var(--border);
        border-radius:var(--r2);color:var(--txt);font-weight:600;font-size:12.5px;
        min-width:34px;text-align:center;transition:var(--tr);
        background:var(--bg-card);}
    .pagination-item:hover{border-color:var(--accent);color:var(--accent);
        background:var(--hover)}
    .pagination-item.active{background:var(--accent);color:#fff;
        border-color:var(--accent)}

    /* Toast */
    .toast-container{position:fixed;top:18px;right:18px;z-index:9999;
        display:flex;flex-direction:column;gap:10px}
    .toast{padding:13px 18px;border-radius:var(--r2);color:#fff;font-weight:600;
        font-size:13px;display:flex;align-items:center;gap:10px;
        box-shadow:var(--sh2);animation:toastIn .28s ease;
        min-width:250px;max-width:340px}
    .toast.success{background:linear-gradient(135deg,#48BB78,#38A169)}
    .toast.error  {background:linear-gradient(135deg,#F56565,#C53030)}
    .toast.info   {background:linear-gradient(135deg,#4A90E2,#357ABD)}
    .toast.warning{background:linear-gradient(135deg,#ED8936,#DD6B20)}
    @keyframes toastIn {from{opacity:0;transform:translateX(70px)}to{opacity:1;transform:translateX(0)}}
    @keyframes toastOut{from{opacity:1}to{opacity:0;transform:translateX(70px)}}

    /* Empty state */
    .empty-state{padding:60px 20px;text-align:center}
    .empty-state i{font-size:52px;color:var(--border);margin-bottom:16px;display:block}
    .empty-state h3{color:var(--txt);margin-bottom:8px}
    .empty-state p{color:var(--txt-s);margin-bottom:20px}

    /* Page header (utilisé dans sous-pages) */
    .page-header{margin-bottom:22px;padding-bottom:18px;
        border-bottom:2px solid var(--border)}
    .page-header h1{margin:0 0 6px;font-size:25px;color:var(--txt);
        display:flex;align-items:center;gap:11px}
    .page-header p{color:var(--txt-s);margin:0;font-size:13.5px}

    /* Spinner */
    .spinner{width:36px;height:36px;border:3px solid var(--border);
        border-top-color:var(--accent);border-radius:50%;
        animation:spin .75s linear infinite}
    @keyframes spin{to{transform:rotate(360deg)}}

    /* Dark mode overrides globaux */
    [data-theme="dark"] .card,
    [data-theme="dark"] .stat-card,
    [data-theme="dark"] .modal-content{
        background:var(--bg-card)!important;border-color:var(--border)!important}
    [data-theme="dark"] .card-header,
    [data-theme="dark"] .card-footer,
    [data-theme="dark"] th,
    [data-theme="dark"] .modal-header,
    [data-theme="dark"] .modal-footer{
        background:var(--hover)!important;border-color:var(--border)!important}
    [data-theme="dark"] .modal-body{background:var(--bg-card)!important}
    [data-theme="dark"] .form-control,
    [data-theme="dark"] input,
    [data-theme="dark"] select,
    [data-theme="dark"] textarea{
        background:var(--input)!important;color:var(--txt)!important;
        border-color:var(--border)!important}
    [data-theme="dark"] option{background:var(--bg-card)!important;color:var(--txt)!important}
    [data-theme="dark"] .btn-secondary{background:var(--hover)!important;
        color:var(--txt)!important;border-color:var(--border)!important}

    /* Chart */
    .chart-container{position:relative;height:300px;width:100%;display:block}
    .chart-container-tall{position:relative;height:400px;width:100%;display:block}

    /* Scrollbar */
    ::-webkit-scrollbar{width:6px;height:6px}
    ::-webkit-scrollbar-track{background:transparent}
    ::-webkit-scrollbar-thumb{background:var(--border);border-radius:3px}
    ::-webkit-scrollbar-thumb:hover{background:var(--txt-s)}

    /* ── Responsive ── */
    @media(max-width:768px){
        .sb{position:fixed;top:0;left:0;bottom:0;
            transform:translateX(-100%);z-index:200;
            width:var(--sw)!important;min-width:var(--sw)!important}
        .sb.mobile-open{transform:translateX(0)}
        .sb-overlay.active{display:block}
        .main{width:100%}
        .hdr-date,.hdr-user{display:none}
        .content{padding:14px}
        .form-row{grid-template-columns:1fr}
    }
</style>
</head>
<body>

<div class="app" id="app">

    <!-- ═══════════════════════════════════════════════
         SIDEBAR
    ═══════════════════════════════════════════════ -->
    <aside class="sb" id="sidebar">

        <!-- Brand -->
        <div class="sb-brand">
            <div class="sb-logo"><i class="fas fa-gas-pump"></i></div>
            <div class="sb-brand-text">
                <h2>MaStation</h2>
                <small>Portail Entreprise</small>
            </div>
        </div>

        <!-- Station active -->
        <div class="sb-station">
            <div class="sb-dot"></div>
            <span class="sb-sta-name"><?= $staNom ?></span>
        </div>

        <!-- Navigation -->
        <nav class="sb-nav">
            <?php foreach ($menu as $secKey => $items): ?>
                <?php if ($sectionLabels[$secKey]): ?>
                    <div class="sb-section"><?= $sectionLabels[$secKey] ?></div>
                <?php endif; ?>
                <?php foreach ($items as $item):
                    $badge = $item['badge'] ?? 0;
                ?>
                <a href="index.php?page=<?= $item['id'] ?>"
                   class="nav-item <?= $page === $item['id'] ? 'active' : '' ?>"
                   title="<?= $item['label'] ?>">
                    <i class="<?= $item['icon'] ?>"></i>
                    <span class="nav-label"><?= $item['label'] ?></span>
                    <?php if ($badge > 0): ?>
                        <span class="nav-badge"><?= $badge ?></span>
                    <?php endif; ?>
                </a>
                <?php endforeach; ?>
            <?php endforeach; ?>
        </nav>

        <!-- Utilisateur -->
        <div class="sb-foot">
            <div class="user-card">
                <div class="user-av"><?= $initials ?></div>
                <div class="user-info">
                    <div class="user-name"><?= $prenom . ' ' . $nom ?></div>
                    <div class="user-role">Entreprise</div>
                </div>
                <a href="../logout.php" class="user-out" title="Déconnexion">
                    <i class="fas fa-sign-out-alt"></i>
                </a>
            </div>
        </div>
    </aside>

    <div class="sb-overlay" id="sbOverlay"></div>

    <!-- ═══════════════════════════════════════════════
         MAIN
    ═══════════════════════════════════════════════ -->
    <div class="main">

        <!-- Header -->
        <header class="hdr">
            <button class="hdr-toggle" id="sbToggle" title="Menu">
                <i class="fas fa-bars"></i>
            </button>

            <div class="breadcrumb">
                <span class="bc-home">
                    <i class="fas fa-home"></i> <?= $staNom ?>
                </span>
                <span class="bc-sep"><i class="fas fa-chevron-right"></i></span>
                <span class="bc-cur"><?= $pageTitle ?></span>
            </div>

            <div class="hdr-right">

                <span class="hdr-date">
                    <i class="fas fa-calendar-day" style="color:var(--txt-s);margin-right:4px"></i>
                    <?= date('d/m/Y') ?>
                </span>

                <?php if ($nbAlertesActives > 0): ?>
                <button class="hdr-btn" title="<?= $nbAlertesActives ?> alerte(s) cuve"
                        onclick="location.href='index.php?page=tanks'">
                    <i class="fas fa-bell"></i>
                    <span class="dot"></span>
                </button>
                <?php endif; ?>

                <button class="theme-btn" id="themeBtn" title="Thème">
                    <i class="fas fa-moon" id="themeIco"></i>
                </button>

                <div class="hdr-user">
                    <div class="hdr-user-av"><?= $initials ?></div>
                    <span class="hdr-user-name"><?= $prenom ?></span>
                </div>

                <a href="../logout.php" class="hdr-btn" title="Déconnexion"
                   style="color:var(--red)">
                    <i class="fas fa-sign-out-alt"></i>
                </a>
            </div>
        </header>

        <!-- Contenu -->
        <main class="content" id="mainContent">
            <div class="toast-container" id="toastContainer"></div>

            <?php
            if (file_exists($page_file)) {
                include $page_file;
            } else {
                echo "<div class='empty-state'>
                    <i class='fas fa-exclamation-triangle'></i>
                    <h3>Page introuvable</h3>
                    <p>La page &laquo; {$page} &raquo; n'existe pas dans ce portail.</p>
                    <a href='index.php?page=dashboard' class='btn btn-primary'>
                        <i class='fas fa-home'></i> Accueil
                    </a>
                </div>";
            }
            ?>
        </main>
    </div>
</div>

<script>
// ── Thème ──────────────────────────────────────────────────────
(function(){
    const t = localStorage.getItem('theme') || 'light';
    document.documentElement.setAttribute('data-theme', t);
    const ico = document.getElementById('themeIco');
    if (ico) ico.className = t === 'dark' ? 'fas fa-sun' : 'fas fa-moon';
})();

document.getElementById('themeBtn')?.addEventListener('click', function(){
    const html = document.documentElement;
    const next = html.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
    html.setAttribute('data-theme', next);
    localStorage.setItem('theme', next);
    document.getElementById('themeIco').className = next === 'dark' ? 'fas fa-sun' : 'fas fa-moon';
});

// ── Sidebar toggle ─────────────────────────────────────────────
const sidebar = document.getElementById('sidebar');
const overlay = document.getElementById('sbOverlay');
const isMob   = () => window.innerWidth <= 768;

document.getElementById('sbToggle')?.addEventListener('click', () => {
    if (isMob()) {
        sidebar.classList.toggle('mobile-open');
        overlay.classList.toggle('active');
    } else {
        const col = sidebar.classList.toggle('collapsed');
        localStorage.setItem('sb_col', col ? '1' : '0');
    }
});

overlay.addEventListener('click', () => {
    sidebar.classList.remove('mobile-open');
    overlay.classList.remove('active');
});

// Restaurer état desktop
if (!isMob() && localStorage.getItem('sb_col') === '1') {
    sidebar.classList.add('collapsed');
}

window.addEventListener('resize', () => {
    if (!isMob()) {
        sidebar.classList.remove('mobile-open');
        overlay.classList.remove('active');
    }
});

// ── Toast global ───────────────────────────────────────────────
window.showToast = function(msg, type = 'success') {
    const c = document.getElementById('toastContainer');
    if (!c) return;
    const icons = {success:'check-circle', error:'exclamation-circle',
                   info:'info-circle', warning:'exclamation-triangle'};
    const t = document.createElement('div');
    t.className = `toast ${type}`;
    t.innerHTML = `<i class="fas fa-${icons[type]||'info-circle'}"></i> ${msg}`;
    c.appendChild(t);
    setTimeout(() => {
        t.style.animation = 'toastOut .28s ease forwards';
        setTimeout(() => t.remove(), 300);
    }, 3500);
};

// ── Modales globales ───────────────────────────────────────────
window.openModal = function(id) {
    const m = document.getElementById(id);
    if (m) { m.style.display = 'flex'; document.body.style.overflow = 'hidden'; }
};
window.closeModal = function(id) {
    const m = document.getElementById(id);
    if (!m) return;
    m.style.display = 'none';
    document.body.style.overflow = 'auto';
    const f = m.querySelector('form');
    if (f) f.reset();
};

// ESC ferme les modales
document.addEventListener('keydown', e => {
    if (e.key === 'Escape') {
        document.querySelectorAll('.modal').forEach(m => {
            if (m.style.display === 'flex') closeModal(m.id);
        });
    }
});

// Clic overlay ferme la modale
document.addEventListener('click', e => {
    if (e.target?.classList?.contains('modal-ov')) {
        const m = e.target.closest('.modal');
        if (m) closeModal(m.id);
    }
});
</script>
</body>
</html>