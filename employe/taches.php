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

// Récupérer id_employe si existe
$id_employe = null;
try {
    $stmt = $db->prepare("SELECT id_employe FROM employe WHERE id_user = ?");
    $stmt->execute([$id_user]);
    $emp = $stmt->fetch();
    $id_employe = $emp['id_employe'] ?? null;
} catch (Exception $e) {}

$message = '';
$error = '';

// Marquer tâche comme terminée
if (isset($_POST['terminer_tache']) && $id_employe) {
    try {
        $stmt = $db->prepare("UPDATE tache SET statut = 'termine' WHERE id_tache = ? AND id_employe = ?");
        $stmt->execute([$_POST['id_tache'], $id_employe]);
        $message = "✅ Tâche marquée comme terminée !";
    } catch (Exception $e) {
        $error = "❌ Erreur : " . $e->getMessage();
    }
}

// Commencer une tâche
if (isset($_POST['commencer_tache']) && $id_employe) {
    try {
        $stmt = $db->prepare("UPDATE tache SET statut = 'en_cours' WHERE id_tache = ? AND id_employe = ?");
        $stmt->execute([$_POST['id_tache'], $id_employe]);
        $message = "✅ Tâche commencée !";
    } catch (Exception $e) {
        $error = "❌ Erreur : " . $e->getMessage();
    }
}

// Filtre
$filtre = $_GET['filtre'] ?? 'actives';

// Récupérer tâches
$taches = [];
$stats = ['total' => 0, 'a_faire' => 0, 'en_cours' => 0, 'termine' => 0];

if ($id_employe) {
    try {
        // Stats
        $stmt = $db->prepare("
            SELECT 
                COUNT(*) as total,
                SUM(CASE WHEN statut = 'a_faire' THEN 1 ELSE 0 END) as a_faire,
                SUM(CASE WHEN statut = 'en_cours' THEN 1 ELSE 0 END) as en_cours,
                SUM(CASE WHEN statut = 'termine' THEN 1 ELSE 0 END) as termine
            FROM tache 
            WHERE id_employe = ?
        ");
        $stmt->execute([$id_employe]);
        $stats = $stmt->fetch(PDO::FETCH_ASSOC);

        // Liste tâches selon filtre
        $whereClause = "WHERE t.id_employe = ?";
        if ($filtre === 'actives') {
            $whereClause .= " AND t.statut IN ('a_faire', 'en_cours')";
        } elseif ($filtre === 'a_faire') {
            $whereClause .= " AND t.statut = 'a_faire'";
        } elseif ($filtre === 'en_cours') {
            $whereClause .= " AND t.statut = 'en_cours'";
        } elseif ($filtre === 'termine') {
            $whereClause .= " AND t.statut = 'termine'";
        }

        $stmt = $db->prepare("
            SELECT t.*
            FROM tache t
            $whereClause
            ORDER BY 
                CASE t.priorite 
                    WHEN 'urgente' THEN 1
                    WHEN 'haute' THEN 2
                    WHEN 'normale' THEN 3
                    WHEN 'basse' THEN 4
                    ELSE 5
                END,
                t.date_echeance ASC,
                t.date_creation DESC
        ");
        $stmt->execute([$id_employe]);
        $taches = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        $error = "Table tâches non disponible";
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mes Tâches - MaStation</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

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

        .container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 20px;
        }

        /* Header */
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

        .header-actions {
            display: flex;
            gap: 10px;
        }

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

        .btn-primary {
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            color: white;
        }

        .btn-secondary {
            background: white;
            color: var(--primary);
            border: 2px solid var(--primary);
        }

        .btn-success {
            background: var(--success);
            color: white;
        }

        .btn-sm {
            padding: 8px 16px;
            font-size: 13px;
        }

        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
        }

        /* Alerts */
        .alert {
            padding: 15px 20px;
            border-radius: 12px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 12px;
            font-weight: 600;
        }

        .alert-success {
            background: rgba(16, 185, 129, 0.1);
            color: #059669;
            border-left: 4px solid var(--success);
        }

        .alert-error {
            background: rgba(239, 68, 68, 0.1);
            color: #DC2626;
            border-left: 4px solid var(--danger);
        }

        /* Stats Grid */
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
        .stat-card.success::before { background: var(--success); }
        .stat-card.warning::before { background: var(--warning); }
        .stat-card.info::before { background: var(--secondary); }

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
        .stat-icon.success { background: rgba(16, 185, 129, 0.1); color: var(--success); }
        .stat-icon.warning { background: rgba(245, 158, 11, 0.1); color: var(--warning); }
        .stat-icon.info { background: rgba(139, 92, 246, 0.1); color: var(--secondary); }

        .stat-value {
            font-size: 36px;
            font-weight: 800;
            color: var(--dark);
            margin-bottom: 5px;
        }

        .stat-label {
            font-size: 14px;
            color: #64748B;
            font-weight: 500;
        }

        /* Filtres */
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

        .filter-btn.active {
            background: var(--primary);
            color: white;
            border-color: var(--primary);
        }

        .filter-btn:hover {
            border-color: var(--primary);
            transform: translateY(-2px);
        }

        /* Tâches Grid */
        .taches-grid {
            display: grid;
            gap: 20px;
        }

        .tache-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            border-left: 5px solid;
            transition: all 0.3s;
        }

        .tache-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 16px rgba(0, 0, 0, 0.15);
        }

        .tache-card.urgente { border-left-color: var(--danger); }
        .tache-card.haute { border-left-color: var(--warning); }
        .tache-card.normale { border-left-color: var(--primary); }
        .tache-card.basse { border-left-color: #94A3B8; }

        .tache-header {
            display: flex;
            justify-content: space-between;
            align-items: start;
            margin-bottom: 15px;
        }

        .tache-title {
            font-size: 20px;
            font-weight: 700;
            color: var(--dark);
            flex: 1;
        }

        .tache-badges {
            display: flex;
            gap: 8px;
        }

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

        .badge.a_faire { background: rgba(59, 130, 246, 0.1); color: #2563EB; }
        .badge.en_cours { background: rgba(245, 158, 11, 0.1); color: #D97706; }
        .badge.termine { background: rgba(16, 185, 129, 0.1); color: #059669; }

        .tache-description {
            color: #64748B;
            line-height: 1.6;
            margin-bottom: 15px;
            font-size: 15px;
        }

        .tache-meta {
            display: flex;
            gap: 20px;
            flex-wrap: wrap;
            margin-bottom: 15px;
            padding-bottom: 15px;
            border-bottom: 2px solid var(--light);
        }

        .meta-item {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 14px;
            color: #64748B;
        }

        .meta-item i {
            color: var(--primary);
        }

        .tache-actions {
            display: flex;
            gap: 10px;
        }

        .empty-state {
            background: white;
            border-radius: 15px;
            padding: 80px 40px;
            text-align: center;
            color: #94A3B8;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }

        .empty-state i {
            font-size: 64px;
            margin-bottom: 20px;
            opacity: 0.3;
        }

        .empty-state h3 {
            font-size: 24px;
            margin-bottom: 10px;
            color: var(--dark);
        }

        @media (max-width: 768px) {
            .header {
                flex-direction: column;
                gap: 20px;
            }

            .stats-grid {
                grid-template-columns: 1fr;
            }

            .tache-header {
                flex-direction: column;
                gap: 10px;
            }
        }

        /* Dark Mode */
        body.dark-mode {
            background: linear-gradient(135deg, #1a1a2e 0%, #16213e 100%);
        }

        body.dark-mode .header,
        body.dark-mode .stat-card,
        body.dark-mode .filters,
        body.dark-mode .tache-card,
        body.dark-mode .empty-state {
            background: #1e293b;
            color: #e2e8f0;
        }

        body.dark-mode .page-title h1,
        body.dark-mode .stat-value,
        body.dark-mode .tache-title,
        body.dark-mode .empty-state h3 {
            color: #f1f5f9;
        }

        body.dark-mode .stat-label,
        body.dark-mode .meta-item,
        body.dark-mode .tache-description,
        body.dark-mode .empty-state p {
            color: #94a3b8;
        }

        body.dark-mode .filter-btn {
            background: #334155;
            color: #e2e8f0;
            border-color: #475569;
        }

        body.dark-mode .filter-btn:hover {
            border-color: var(--primary);
        }

        body.dark-mode .filter-btn.active {
            background: var(--primary);
            color: white;
        }

        body.dark-mode .tache-meta {
            border-bottom-color: #334155;
        }

        body.dark-mode .btn-secondary {
            background: #334155;
            color: #e2e8f0;
            border-color: #475569;
        }

        body.dark-mode .alert-success {
            background: rgba(16, 185, 129, 0.2);
            color: #6ee7b7;
            border-left-color: #10b981;
        }

        body.dark-mode .alert-error {
            background: rgba(239, 68, 68, 0.2);
            color: #fca5a5;
            border-left-color: #ef4444;
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Header -->
        <div class="header">
            <div class="page-title">
                <h1>
                    <i class="fas fa-tasks"></i>
                    Mes Tâches
                </h1>
            </div>
            <div class="header-actions">
                <button id="themeToggle" class="btn btn-secondary" onclick="toggleTheme()">
                    <i class="fas fa-moon" id="themeIcon"></i>
                    <span id="themeText">Mode Nuit</span>
                </button>
                <a href="index.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Retour
                </a>
                <a href="profil.php" class="btn btn-secondary">
                    <i class="fas fa-user"></i> Profil
                </a>
            </div>
        </div>

        <!-- Alerts -->
        <?php if ($message): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i>
                <?= $message ?>
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="alert alert-error">
                <i class="fas fa-exclamation-circle"></i>
                <?= $error ?>
            </div>
        <?php endif; ?>

        <?php if (!$id_employe): ?>
            <div class="alert alert-error">
                <i class="fas fa-exclamation-triangle"></i>
                Fonctionnalité tâches non disponible. Contactez votre administrateur.
            </div>
        <?php else: ?>

        <!-- Stats -->
        <div class="stats-grid">
            <div class="stat-card primary">
                <div class="stat-header">
                    <div class="stat-icon primary">
                        <i class="fas fa-list"></i>
                    </div>
                </div>
                <div class="stat-value"><?= $stats['total'] ?></div>
                <div class="stat-label">Total des tâches</div>
            </div>

            <div class="stat-card info">
                <div class="stat-header">
                    <div class="stat-icon info">
                        <i class="fas fa-clock"></i>
                    </div>
                </div>
                <div class="stat-value"><?= $stats['a_faire'] ?></div>
                <div class="stat-label">À faire</div>
            </div>

            <div class="stat-card warning">
                <div class="stat-header">
                    <div class="stat-icon warning">
                        <i class="fas fa-spinner"></i>
                    </div>
                </div>
                <div class="stat-value"><?= $stats['en_cours'] ?></div>
                <div class="stat-label">En cours</div>
            </div>

            <div class="stat-card success">
                <div class="stat-header">
                    <div class="stat-icon success">
                        <i class="fas fa-check-circle"></i>
                    </div>
                </div>
                <div class="stat-value"><?= $stats['termine'] ?></div>
                <div class="stat-label">Terminées</div>
            </div>
        </div>

        <!-- Filtres -->
        <div class="filters">
            <span style="font-weight: 700; color: var(--dark); display: flex; align-items: center;">
                <i class="fas fa-filter"></i>&nbsp; Filtrer :
            </span>
            <a href="?filtre=actives" class="filter-btn <?= $filtre === 'actives' ? 'active' : '' ?>">
                <i class="fas fa-bolt"></i> Actives
            </a>
            <a href="?filtre=a_faire" class="filter-btn <?= $filtre === 'a_faire' ? 'active' : '' ?>">
                <i class="fas fa-clock"></i> À faire
            </a>
            <a href="?filtre=en_cours" class="filter-btn <?= $filtre === 'en_cours' ? 'active' : '' ?>">
                <i class="fas fa-spinner"></i> En cours
            </a>
            <a href="?filtre=termine" class="filter-btn <?= $filtre === 'termine' ? 'active' : '' ?>">
                <i class="fas fa-check"></i> Terminées
            </a>
            <a href="?filtre=toutes" class="filter-btn <?= $filtre === 'toutes' ? 'active' : '' ?>">
                <i class="fas fa-list"></i> Toutes
            </a>
        </div>

        <!-- Tâches -->
        <div class="taches-grid">
            <?php if (empty($taches)): ?>
                <div class="empty-state">
                    <i class="fas fa-tasks"></i>
                    <h3>Aucune tâche</h3>
                    <p>Vous n'avez aucune tâche <?= $filtre === 'toutes' ? '' : 'dans ce filtre' ?></p>
                </div>
            <?php else: ?>
                <?php foreach ($taches as $tache): ?>
                    <div class="tache-card <?= $tache['priorite'] ?>">
                        <div class="tache-header">
                            <div class="tache-title">
                                <?= htmlspecialchars($tache['titre']) ?>
                            </div>
                            <div class="tache-badges">
                                <span class="badge <?= $tache['priorite'] ?>">
                                    <?= ucfirst($tache['priorite']) ?>
                                </span>
                                <span class="badge <?= $tache['statut'] ?>">
                                    <?= ucfirst(str_replace('_', ' ', $tache['statut'])) ?>
                                </span>
                            </div>
                        </div>

                        <div class="tache-description">
                            <?= nl2br(htmlspecialchars($tache['description'])) ?>
                        </div>

                        <div class="tache-meta">
                            <div class="meta-item">
                                <i class="fas fa-calendar-plus"></i>
                                Créée le <?= date('d/m/Y', strtotime($tache['date_creation'])) ?>
                            </div>
                            <?php if ($tache['date_echeance']): ?>
                                <div class="meta-item">
                                    <i class="fas fa-calendar-check"></i>
                                    Échéance : <?= date('d/m/Y', strtotime($tache['date_echeance'])) ?>
                                </div>
                            <?php endif; ?>
                            <?php if (!empty($tache['date_debut'])): ?>
                                <div class="meta-item">
                                    <i class="fas fa-play-circle"></i>
                                    Commencée le <?= date('d/m/Y', strtotime($tache['date_debut'])) ?>
                                </div>
                            <?php endif; ?>
                            <?php if (!empty($tache['date_fin'])): ?>
                                <div class="meta-item">
                                    <i class="fas fa-check-circle"></i>
                                    Terminée le <?= date('d/m/Y', strtotime($tache['date_fin'])) ?>
                                </div>
                            <?php endif; ?>
                        </div>

                        <div class="tache-actions">
                            <?php if ($tache['statut'] === 'a_faire'): ?>
                                <form method="POST" style="display: inline;">
                                    <input type="hidden" name="id_tache" value="<?= $tache['id_tache'] ?>">
                                    <button type="submit" name="commencer_tache" class="btn btn-primary btn-sm">
                                        <i class="fas fa-play"></i> Commencer
                                    </button>
                                </form>
                            <?php endif; ?>

                            <?php if ($tache['statut'] !== 'termine'): ?>
                                <form method="POST" style="display: inline;">
                                    <input type="hidden" name="id_tache" value="<?= $tache['id_tache'] ?>">
                                    <button type="submit" name="terminer_tache" class="btn btn-success btn-sm">
                                        <i class="fas fa-check"></i> Marquer terminée
                                    </button>
                                </form>
                            <?php else: ?>
                                <span style="color: var(--success); font-weight: 700; display: flex; align-items: center; gap: 8px;">
                                    <i class="fas fa-check-circle"></i> Tâche terminée
                                </span>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <?php endif; ?>
    </div>

    <script>
        // Dark Mode Toggle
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

        // Charger le thème sauvegardé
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