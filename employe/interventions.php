<?php
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'employe') {
    header('Location: ../login.php');
    exit();
}

require_once __DIR__ . '/../config/database.php';

$id_user = $_SESSION['user_id'];

// Récupérer infos employé
$stmt = $db->prepare("
    SELECT u.*, s.nom_station, s.localisation
    FROM utilisateur u
    LEFT JOIN employe e ON u.id_user = e.id_user
    LEFT JOIN station s ON e.id_station = s.id_station
    WHERE u.id_user = ?
");
$stmt->execute([$id_user]);
$employe = $stmt->fetch(PDO::FETCH_ASSOC);

// Récupérer id_station
$id_station = null;
try {
    $stmt = $db->prepare("SELECT id_station FROM employe WHERE id_user = ?");
    $stmt->execute([$id_user]);
    $emp = $stmt->fetch();
    $id_station = $emp['id_station'] ?? null;
} catch (Exception $e) {}

$message = '';
$error = '';

// Déclarer intervention
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['declarer'])) {
    try {
        if (!$id_station) {
            throw new Exception("Station non définie");
        }
        
        $stmt = $db->prepare("
            INSERT INTO intervention (declare_par, id_station, type_intervention, description, equipement, priorite, statut, date_declaration) 
            VALUES (?, ?, ?, ?, ?, ?, 'en_attente', NOW())
        ");
        $stmt->execute([
            $id_user,
            $id_station,
            $_POST['type_intervention'],
            $_POST['description'],
            $_POST['equipement'] ?? '',
            $_POST['priorite']
        ]);
        $message = "✅ Intervention déclarée avec succès !";
    } catch (Exception $e) {
        $error = "❌ Erreur : " . $e->getMessage();
    }
}

// Filtre
$filtre = $_GET['statut'] ?? 'tous';

// Récupérer interventions
$interventions = [];
$stats = ['total' => 0, 'en_attente' => 0, 'validees' => 0, 'terminees' => 0];

try {
    // Stats
    $stmt = $db->prepare("
        SELECT 
            COUNT(*) as total,
            SUM(CASE WHEN statut = 'en_attente' THEN 1 ELSE 0 END) as en_attente,
            SUM(CASE WHEN statut = 'validee' THEN 1 ELSE 0 END) as validees,
            SUM(CASE WHEN statut = 'terminee' THEN 1 ELSE 0 END) as terminees
        FROM intervention 
        WHERE declare_par = ?
    ");
    $stmt->execute([$id_user]);
    $stats = $stmt->fetch(PDO::FETCH_ASSOC);

    // Liste selon filtre
    $whereClause = "WHERE declare_par = ?";
    if ($filtre !== 'tous') {
        $whereClause .= " AND statut = ?";
    }

    $stmt = $db->prepare("
        SELECT * FROM intervention 
        $whereClause
        ORDER BY date_declaration DESC
    ");
    
    if ($filtre !== 'tous') {
        $stmt->execute([$id_user, $filtre]);
    } else {
        $stmt->execute([$id_user]);
    }
    
    $interventions = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $error = "Erreur lors de la récupération des données";
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mes Interventions - MaStation</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }

        :root {
            --primary: #3B82F6;
            --secondary: #8B5CF6;
            --success: #10B981;
            --warning: #F59E0B;
            --danger: #EF4444;
            --dark: #1E293B;
            --light: #F1F5F9;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
        }

        .container { max-width: 1400px; margin: 0 auto; padding: 20px; }

        .header {
            background: white;
            border-radius: 15px;
            padding: 25px 30px;
            margin-bottom: 30px;
            box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .page-title h1 {
            font-size: 28px;
            color: var(--dark);
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .header-actions { display: flex; gap: 10px; }

        .btn {
            padding: 12px 24px;
            border-radius: 10px;
            border: none;
            font-weight: 600;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            text-decoration: none;
            transition: all 0.3s;
        }

        .btn-primary { background: linear-gradient(135deg, var(--primary), var(--secondary)); color: white; }
        .btn-secondary { background: white; color: var(--primary); border: 2px solid var(--primary); }
        .btn:hover { transform: translateY(-2px); box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15); }

        .alert {
            padding: 15px 20px;
            border-radius: 12px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 12px;
            font-weight: 600;
        }

        .alert-success { background: rgba(16, 185, 129, 0.1); color: #059669; border-left: 4px solid var(--success); }
        .alert-error { background: rgba(239, 68, 68, 0.1); color: #DC2626; border-left: 4px solid var(--danger); }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            position: relative;
            overflow: hidden;
        }

        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 4px;
            height: 100%;
        }

        .stat-card.primary::before { background: var(--primary); }
        .stat-card.warning::before { background: var(--warning); }
        .stat-card.info::before { background: var(--secondary); }
        .stat-card.success::before { background: var(--success); }

        .stat-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
        }

        .stat-icon {
            width: 50px;
            height: 50px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
        }

        .stat-icon.primary { background: rgba(59, 130, 246, 0.1); color: var(--primary); }
        .stat-icon.warning { background: rgba(245, 158, 11, 0.1); color: var(--warning); }
        .stat-icon.info { background: rgba(139, 92, 246, 0.1); color: var(--secondary); }
        .stat-icon.success { background: rgba(16, 185, 129, 0.1); color: var(--success); }

        .stat-value { font-size: 36px; font-weight: 800; color: var(--dark); margin-bottom: 5px; }
        .stat-label { font-size: 14px; color: #64748B; font-weight: 500; }

        .filters {
            background: white;
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 30px;
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }

        .filter-btn {
            padding: 10px 20px;
            border-radius: 8px;
            border: 2px solid #E2E8F0;
            background: white;
            color: var(--dark);
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .filter-btn.active { background: var(--primary); color: white; border-color: var(--primary); }
        .filter-btn:hover { border-color: var(--primary); transform: translateY(-2px); }

        .interventions-grid { display: grid; gap: 20px; }

        .intervention-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            border-left: 5px solid;
            transition: all 0.3s;
        }

        .intervention-card:hover { transform: translateY(-3px); box-shadow: 0 8px 16px rgba(0, 0, 0, 0.15); }

        .intervention-card.urgente { border-left-color: var(--danger); }
        .intervention-card.haute { border-left-color: var(--warning); }
        .intervention-card.normale { border-left-color: var(--primary); }
        .intervention-card.basse { border-left-color: #94A3B8; }

        .intervention-header {
            display: flex;
            justify-content: space-between;
            align-items: start;
            margin-bottom: 15px;
        }

        .intervention-title { font-size: 20px; font-weight: 700; color: var(--dark); flex: 1; }

        .intervention-badges { display: flex; gap: 8px; }

        .badge {
            padding: 6px 14px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 700;
        }

        .badge.urgente { background: rgba(239, 68, 68, 0.1); color: #DC2626; }
        .badge.haute { background: rgba(245, 158, 11, 0.1); color: #D97706; }
        .badge.normale { background: rgba(59, 130, 246, 0.1); color: #2563EB; }
        .badge.basse { background: rgba(148, 163, 184, 0.1); color: #64748B; }

        .badge.en_attente { background: rgba(245, 158, 11, 0.1); color: #D97706; }
        .badge.validee { background: rgba(59, 130, 246, 0.1); color: #2563EB; }
        .badge.en_cours { background: rgba(139, 92, 246, 0.1); color: #7C3AED; }
        .badge.terminee { background: rgba(16, 185, 129, 0.1); color: #059669; }

        .intervention-description {
            color: #64748B;
            line-height: 1.6;
            margin-bottom: 15px;
            font-size: 15px;
        }

        .intervention-meta {
            display: flex;
            gap: 20px;
            flex-wrap: wrap;
            padding-top: 15px;
            border-top: 2px solid var(--light);
        }

        .meta-item {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 14px;
            color: #64748B;
        }

        .meta-item i { color: var(--primary); }

        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.7);
            z-index: 9999;
            align-items: center;
            justify-content: center;
        }

        .modal-content {
            background: white;
            padding: 30px;
            max-width: 600px;
            width: 90%;
            border-radius: 15px;
            max-height: 90vh;
            overflow-y: auto;
        }

        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
            padding-bottom: 15px;
            border-bottom: 2px solid var(--light);
        }

        .modal-header h2 { font-size: 24px; color: var(--dark); }

        .close {
            font-size: 32px;
            cursor: pointer;
            color: #64748B;
            transition: all 0.3s;
        }

        .close:hover { color: var(--danger); transform: rotate(90deg); }

        .form-group { margin-bottom: 20px; }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: var(--dark);
        }

        .form-control {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #E2E8F0;
            border-radius: 8px;
            font-size: 14px;
            transition: all 0.3s;
            font-family: 'Inter', sans-serif;
        }

        .form-control:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
        }

        textarea.form-control { resize: vertical; min-height: 100px; }

        .empty-state {
            background: white;
            border-radius: 15px;
            padding: 80px 40px;
            text-align: center;
            color: #94A3B8;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }

        .empty-state i { font-size: 64px; margin-bottom: 20px; opacity: 0.3; }
        .empty-state h3 { font-size: 24px; margin-bottom: 10px; color: var(--dark); }

        @media (max-width: 768px) {
            .header { flex-direction: column; gap: 20px; }
            .stats-grid { grid-template-columns: 1fr; }
            .intervention-header { flex-direction: column; gap: 10px; }
        }

        /* Dark Mode */
        body.dark-mode { background: linear-gradient(135deg, #1a1a2e 0%, #16213e 100%); }

        body.dark-mode .header,
        body.dark-mode .stat-card,
        body.dark-mode .filters,
        body.dark-mode .intervention-card,
        body.dark-mode .modal-content,
        body.dark-mode .empty-state {
            background: #1e293b;
            color: #e2e8f0;
        }

        body.dark-mode .page-title h1,
        body.dark-mode .modal-header h2,
        body.dark-mode .stat-value,
        body.dark-mode .intervention-title,
        body.dark-mode .form-group label,
        body.dark-mode .empty-state h3 {
            color: #f1f5f9;
        }

        body.dark-mode .stat-label,
        body.dark-mode .meta-item,
        body.dark-mode .intervention-description,
        body.dark-mode .empty-state p {
            color: #94a3b8;
        }

        body.dark-mode .filter-btn {
            background: #334155;
            color: #e2e8f0;
            border-color: #475569;
        }

        body.dark-mode .filter-btn.active {
            background: var(--primary);
            color: white;
        }

        body.dark-mode .intervention-meta {
            border-top-color: #334155;
        }

        body.dark-mode .btn-secondary {
            background: #334155;
            color: #e2e8f0;
            border-color: #475569;
        }

        body.dark-mode .form-control {
            background: #334155;
            color: #e2e8f0;
            border-color: #475569;
        }

        body.dark-mode .modal-header {
            border-bottom-color: #334155;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <div class="page-title">
                <h1><i class="fas fa-tools"></i> Mes Interventions</h1>
            </div>
            <div class="header-actions">
                <button id="themeToggle" class="btn btn-secondary" onclick="toggleTheme()">
                    <i class="fas fa-moon" id="themeIcon"></i>
                    <span id="themeText">Mode Nuit</span>
                </button>
                <button class="btn btn-primary" onclick="document.getElementById('modalIntervention').style.display='flex'">
                    <i class="fas fa-plus"></i> Déclarer
                </button>
                <a href="index.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Retour
                </a>
            </div>
        </div>

        <?php if ($message): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i> <?= $message ?>
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="alert alert-error">
                <i class="fas fa-exclamation-circle"></i> <?= $error ?>
            </div>
        <?php endif; ?>

        <div class="stats-grid">
            <div class="stat-card primary">
                <div class="stat-header">
                    <div class="stat-icon primary"><i class="fas fa-tools"></i></div>
                </div>
                <div class="stat-value"><?= $stats['total'] ?></div>
                <div class="stat-label">Total interventions</div>
            </div>

            <div class="stat-card warning">
                <div class="stat-header">
                    <div class="stat-icon warning"><i class="fas fa-clock"></i></div>
                </div>
                <div class="stat-value"><?= $stats['en_attente'] ?></div>
                <div class="stat-label">En attente</div>
            </div>

            <div class="stat-card info">
                <div class="stat-header">
                    <div class="stat-icon info"><i class="fas fa-check"></i></div>
                </div>
                <div class="stat-value"><?= $stats['validees'] ?></div>
                <div class="stat-label">Validées</div>
            </div>

            <div class="stat-card success">
                <div class="stat-header">
                    <div class="stat-icon success"><i class="fas fa-check-circle"></i></div>
                </div>
                <div class="stat-value"><?= $stats['terminees'] ?></div>
                <div class="stat-label">Terminées</div>
            </div>
        </div>

        <div class="filters">
            <span style="font-weight: 700; color: var(--dark); display: flex; align-items: center;">
                <i class="fas fa-filter"></i>&nbsp; Filtrer :
            </span>
            <a href="?statut=tous" class="filter-btn <?= $filtre === 'tous' ? 'active' : '' ?>">
                <i class="fas fa-list"></i> Toutes
            </a>
            <a href="?statut=en_attente" class="filter-btn <?= $filtre === 'en_attente' ? 'active' : '' ?>">
                <i class="fas fa-clock"></i> En attente
            </a>
            <a href="?statut=validee" class="filter-btn <?= $filtre === 'validee' ? 'active' : '' ?>">
                <i class="fas fa-check"></i> Validées
            </a>
            <a href="?statut=en_cours" class="filter-btn <?= $filtre === 'en_cours' ? 'active' : '' ?>">
                <i class="fas fa-spinner"></i> En cours
            </a>
            <a href="?statut=terminee" class="filter-btn <?= $filtre === 'terminee' ? 'active' : '' ?>">
                <i class="fas fa-check-circle"></i> Terminées
            </a>
        </div>

        <div class="interventions-grid">
            <?php if (empty($interventions)): ?>
                <div class="empty-state">
                    <i class="fas fa-tools"></i>
                    <h3>Aucune intervention</h3>
                    <p>Vous n'avez déclaré aucune intervention <?= $filtre === 'tous' ? '' : 'dans ce filtre' ?></p>
                </div>
            <?php else: ?>
                <?php foreach ($interventions as $inter): ?>
                    <div class="intervention-card <?= $inter['priorite'] ?? 'normale' ?>">
                        <div class="intervention-header">
                            <div class="intervention-title">
                                <?= htmlspecialchars($inter['type_intervention']) ?>
                            </div>
                            <div class="intervention-badges">
                                <span class="badge <?= $inter['priorite'] ?? 'normale' ?>">
                                    <?= ucfirst($inter['priorite'] ?? 'normale') ?>
                                </span>
                                <span class="badge <?= $inter['statut'] ?>">
                                    <?= ucfirst(str_replace('_', ' ', $inter['statut'])) ?>
                                </span>
                            </div>
                        </div>

                        <div class="intervention-description">
                            <?= nl2br(htmlspecialchars($inter['description'])) ?>
                        </div>

                        <div class="intervention-meta">
                            <div class="meta-item">
                                <i class="fas fa-calendar"></i>
                                <?= date('d/m/Y H:i', strtotime($inter['date_declaration'])) ?>
                            </div>
                            <?php if (!empty($inter['equipement'])): ?>
                                <div class="meta-item">
                                    <i class="fas fa-wrench"></i>
                                    <?= htmlspecialchars($inter['equipement']) ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <!-- Modal -->
    <div id="modalIntervention" class="modal" onclick="if(event.target===this) this.style.display='none'">
        <div class="modal-content">
            <div class="modal-header">
                <h2><i class="fas fa-tools"></i> Déclarer une Intervention</h2>
                <span class="close" onclick="document.getElementById('modalIntervention').style.display='none'">&times;</span>
            </div>
            <form method="POST">
                <div class="form-group">
                    <label>Type d'intervention *</label>
                    <select name="type_intervention" class="form-control" required>
                        <option value="">-- Choisir --</option>
                        <option value="maintenance">Maintenance</option>
                        <option value="reparation">Réparation</option>
                        <option value="panne">Panne</option>
                        <option value="controle">Contrôle</option>
                        <option value="nettoyage">Nettoyage</option>
                        <option value="autre">Autre</option>
                    </select>
                </div>

                <div class="form-group">
                    <label>Description du problème *</label>
                    <textarea name="description" class="form-control" required placeholder="Décrivez le problème rencontré..."></textarea>
                </div>

                <div class="form-group">
                    <label>Équipement concerné</label>
                    <input type="text" name="equipement" class="form-control" placeholder="Ex: Pompe 3, Distributeur A...">
                </div>

                <div class="form-group">
                    <label>Niveau de priorité *</label>
                    <select name="priorite" class="form-control" required>
                        <option value="normale">Normale</option>
                        <option value="haute">Haute</option>
                        <option value="urgente">Urgente</option>
                    </select>
                </div>

                <div style="display: flex; gap: 10px;">
                    <button type="submit" name="declarer" class="btn btn-primary">
                        <i class="fas fa-check"></i> Déclarer
                    </button>
                    <button type="button" class="btn btn-secondary" onclick="document.getElementById('modalIntervention').style.display='none'">
                        <i class="fas fa-times"></i> Annuler
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function toggleTheme() {
            const body = document.body;
            const themeIcon = document.getElementById('themeIcon');
            const themeText = document.getElementById('themeText');
            
            body.classList.toggle('dark-mode');
            
            if (body.classList.contains('dark-mode')) {
                themeIcon.className = 'fas fa-sun';
                themeText.textContent = 'Mode Jour';
                localStorage.setItem('theme', 'dark');
            } else {
                themeIcon.className = 'fas fa-moon';
                themeText.textContent = 'Mode Nuit';
                localStorage.setItem('theme', 'light');
            }
        }

        document.addEventListener('DOMContentLoaded', function() {
            const savedTheme = localStorage.getItem('theme');
            const themeIcon = document.getElementById('themeIcon');
            const themeText = document.getElementById('themeText');
            
            if (savedTheme === 'dark') {
                document.body.classList.add('dark-mode');
                themeIcon.className = 'fas fa-sun';
                themeText.textContent = 'Mode Jour';
            }
        });
    </script>
</body>
</html>