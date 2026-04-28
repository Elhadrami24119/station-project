<?php
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'employe') {
    header('Location: ../login.php');
    exit();
}

require_once __DIR__ . '/../config/database.php';

$id_user = $_SESSION['user_id'];

// Récupérer informations employé
$stmt = $db->prepare("
    SELECT u.*, s.nom_station, s.localisation
    FROM utilisateur u
    LEFT JOIN employe e ON u.id_user = e.id_user
    LEFT JOIN station s ON e.id_station = s.id_station
    WHERE u.id_user = ?
");
$stmt->execute([$id_user]);
$employe = $stmt->fetch(PDO::FETCH_ASSOC);

// Si pas d'info station via employe, essayer via station.id_gerant
if (!$employe['nom_station']) {
    $stmt = $db->prepare("SELECT nom_station, localisation FROM station WHERE id_gerant = ?");
    $stmt->execute([$id_user]);
    $station_info = $stmt->fetch();
    if ($station_info) {
        $employe['nom_station'] = $station_info['nom_station'];
        $employe['localisation'] = $station_info['localisation'];
    }
}

// Stats interventions
$stats_interventions = ['total' => 0, 'en_attente' => 0, 'terminees' => 0];
try {
    $stmt = $db->prepare("
        SELECT 
            COUNT(*) as total,
            SUM(CASE WHEN statut = 'en_attente' THEN 1 ELSE 0 END) as en_attente,
            SUM(CASE WHEN statut = 'terminee' THEN 1 ELSE 0 END) as terminees
        FROM intervention 
        WHERE declare_par = ?
    ");
    $stmt->execute([$id_user]);
    $stats_interventions = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (Exception $e) {}

// Stats tâches (si table existe)
$stats_taches = ['total' => 0, 'en_cours' => 0, 'terminees' => 0];
try {
    $stmt = $db->prepare("
        SELECT e.id_employe FROM employe e WHERE e.id_user = ?
    ");
    $stmt->execute([$id_user]);
    $emp = $stmt->fetch();
    
    if ($emp) {
        $stmt = $db->prepare("
            SELECT 
                COUNT(*) as total,
                SUM(CASE WHEN statut IN ('a_faire', 'en_cours') THEN 1 ELSE 0 END) as en_cours,
                SUM(CASE WHEN statut = 'termine' THEN 1 ELSE 0 END) as terminees
            FROM tache 
            WHERE id_employe = ?
        ");
        $stmt->execute([$emp['id_employe']]);
        $stats_taches = $stmt->fetch(PDO::FETCH_ASSOC);
    }
} catch (Exception $e) {}

// Dernières interventions
$dernieres_interventions = [];
try {
    $stmt = $db->prepare("
        SELECT * FROM intervention 
        WHERE declare_par = ?
        ORDER BY date_declaration DESC 
        LIMIT 5
    ");
    $stmt->execute([$id_user]);
    $dernieres_interventions = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {}

// Tâches urgentes
$taches_urgentes = [];
try {
    if (isset($emp['id_employe'])) {
        $stmt = $db->prepare("
            SELECT * FROM tache 
            WHERE id_employe = ? 
            AND statut != 'termine'
            AND priorite IN ('urgente', 'haute')
            ORDER BY 
                FIELD(priorite, 'urgente', 'haute'),
                date_echeance ASC
            LIMIT 5
        ");
        $stmt->execute([$emp['id_employe']]);
        $taches_urgentes = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
} catch (Exception $e) {}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Employé - MaStation</title>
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

        .user-info-header {
            display: flex;
            align-items: center;
            gap: 20px;
        }

        .user-avatar {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 24px;
            font-weight: 800;
        }

        .user-details h1 {
            font-size: 24px;
            color: var(--dark);
            margin-bottom: 5px;
        }

        .user-details p {
            color: #64748B;
            font-size: 14px;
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

        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
        }

        /* Stats Grid */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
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
        .stat-card.danger::before { background: var(--danger); }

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
        .stat-icon.danger { background: rgba(239, 68, 68, 0.1); color: var(--danger); }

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

        /* Quick Actions */
        .quick-actions {
            background: white;
            border-radius: 15px;
            padding: 30px;
            margin-bottom: 30px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }

        .section-title {
            font-size: 20px;
            font-weight: 700;
            color: var(--dark);
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .actions-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
        }

        .action-card {
            background: linear-gradient(135deg, #F8FAFC 0%, #E2E8F0 100%);
            padding: 20px;
            border-radius: 12px;
            text-decoration: none;
            color: var(--dark);
            transition: all 0.3s;
            display: flex;
            align-items: center;
            gap: 15px;
            border: 2px solid transparent;
        }

        .action-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 16px rgba(0, 0, 0, 0.1);
            border-color: var(--primary);
        }

        .action-icon {
            width: 50px;
            height: 50px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 22px;
            background: white;
        }

        .action-content h3 {
            font-size: 16px;
            font-weight: 700;
            margin-bottom: 3px;
        }

        .action-content p {
            font-size: 12px;
            color: #64748B;
        }

        /* Content Grid */
        .content-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 25px;
            margin-bottom: 30px;
        }

        .card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }

        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid var(--light);
        }

        .card-title {
            font-size: 18px;
            font-weight: 700;
            color: var(--dark);
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .item-list {
            display: flex;
            flex-direction: column;
            gap: 12px;
        }

        .item {
            background: var(--light);
            padding: 15px;
            border-radius: 10px;
            border-left: 4px solid;
        }

        .item.primary { border-left-color: var(--primary); }
        .item.warning { border-left-color: var(--warning); }
        .item.danger { border-left-color: var(--danger); }
        .item.success { border-left-color: var(--success); }

        .item-header {
            display: flex;
            justify-content: space-between;
            align-items: start;
            margin-bottom: 8px;
        }

        .item-title {
            font-weight: 700;
            color: var(--dark);
            font-size: 14px;
        }

        .item-description {
            font-size: 13px;
            color: #64748B;
            margin-bottom: 8px;
        }

        .item-meta {
            display: flex;
            gap: 15px;
            font-size: 12px;
            color: #94A3B8;
        }

        .badge {
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 700;
        }

        .badge.urgente { background: rgba(239, 68, 68, 0.1); color: #DC2626; }
        .badge.haute { background: rgba(245, 158, 11, 0.1); color: #D97706; }
        .badge.normale { background: rgba(59, 130, 246, 0.1); color: #2563EB; }
        .badge.en_attente { background: rgba(245, 158, 11, 0.1); color: #D97706; }
        .badge.validee { background: rgba(59, 130, 246, 0.1); color: #2563EB; }
        .badge.en_cours { background: rgba(139, 92, 246, 0.1); color: #7C3AED; }
        .badge.terminee { background: rgba(16, 185, 129, 0.1); color: #059669; }

        .empty-state {
            text-align: center;
            padding: 40px 20px;
            color: #94A3B8;
        }

        .empty-state i {
            font-size: 48px;
            margin-bottom: 15px;
            opacity: 0.3;
        }

        @media (max-width: 968px) {
            .content-grid {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 768px) {
            .header {
                flex-direction: column;
                gap: 20px;
            }

            .stats-grid {
                grid-template-columns: 1fr;
            }

            .actions-grid {
                grid-template-columns: 1fr;
            }
        }

        /* Dark Mode */
        body.dark-mode {
            background: linear-gradient(135deg, #1a1a2e 0%, #16213e 100%);
        }

        body.dark-mode .header,
        body.dark-mode .stat-card,
        body.dark-mode .quick-actions,
        body.dark-mode .card,
        body.dark-mode .item,
        body.dark-mode .action-card,
        body.dark-mode .empty-state {
            background: #1e293b;
            color: #e2e8f0;
        }

        body.dark-mode .user-details h1,
        body.dark-mode .section-title,
        body.dark-mode .card-title,
        body.dark-mode .stat-value,
        body.dark-mode .item-title,
        body.dark-mode .action-content h3,
        body.dark-mode .empty-state h3 {
            color: #f1f5f9;
        }

        body.dark-mode .user-details p,
        body.dark-mode .stat-label,
        body.dark-mode .item-description,
        body.dark-mode .item-meta,
        body.dark-mode .action-content p,
        body.dark-mode .empty-state p {
            color: #94a3b8;
        }

        body.dark-mode .action-card {
            background: linear-gradient(135deg, #334155 0%, #1e293b 100%);
            border-color: #475569;
        }

        body.dark-mode .action-card:hover {
            border-color: var(--primary);
        }

        body.dark-mode .action-icon {
            background: #0f172a;
        }

        body.dark-mode .btn-secondary {
            background: #334155;
            color: #e2e8f0;
            border-color: #475569;
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Header -->
        <div class="header">
            <div class="user-info-header">
                <div class="user-avatar">
                    <?= strtoupper(substr($employe['prenom'], 0, 1) . substr($employe['nom'], 0, 1)) ?>
                </div>
                <div class="user-details">
                    <h1>Bonjour, <?= htmlspecialchars($employe['prenom']) ?> !</h1>
                    <p>
                        <i class="fas fa-briefcase"></i> Employé
                        <?php if ($employe['nom_station']): ?>
                            • <i class="fas fa-gas-pump"></i> <?= htmlspecialchars($employe['nom_station']) ?>
                        <?php endif; ?>
                    </p>
                </div>
            </div>
            <div class="header-actions">
                <button id="themeToggle" class="btn btn-secondary" onclick="toggleTheme()">
                    <i class="fas fa-moon" id="themeIcon"></i>
                    <span id="themeText">Mode Nuit</span>
                </button>
                <a href="profil.php" class="btn btn-secondary">
                    <i class="fas fa-user"></i> Mon Profil
                </a>
                <a href="../logout.php" class="btn btn-secondary">
                    <i class="fas fa-sign-out-alt"></i> Déconnexion
                </a>
            </div>
        </div>

        <!-- Stats -->
        <div class="stats-grid">
            <div class="stat-card primary">
                <div class="stat-header">
                    <div class="stat-icon primary">
                        <i class="fas fa-tools"></i>
                    </div>
                </div>
                <div class="stat-value"><?= $stats_interventions['total'] ?></div>
                <div class="stat-label">Interventions déclarées</div>
            </div>

            <div class="stat-card warning">
                <div class="stat-header">
                    <div class="stat-icon warning">
                        <i class="fas fa-clock"></i>
                    </div>
                </div>
                <div class="stat-value"><?= $stats_interventions['en_attente'] ?></div>
                <div class="stat-label">En attente</div>
            </div>

            <div class="stat-card success">
                <div class="stat-header">
                    <div class="stat-icon success">
                        <i class="fas fa-check-circle"></i>
                    </div>
                </div>
                <div class="stat-value"><?= $stats_taches['en_cours'] ?></div>
                <div class="stat-label">Tâches actives</div>
            </div>

            <div class="stat-card success">
                <div class="stat-header">
                    <div class="stat-icon success">
                        <i class="fas fa-check-double"></i>
                    </div>
                </div>
                <div class="stat-value"><?= $stats_taches['terminees'] ?></div>
                <div class="stat-label">Tâches terminées</div>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="quick-actions">
            <div class="section-title">
                <i class="fas fa-bolt"></i>
                Actions rapides
            </div>
            <div class="actions-grid">
                <a href="interventions.php" class="action-card">
                    <div class="action-icon" style="color: var(--primary);">
                        <i class="fas fa-tools"></i>
                    </div>
                    <div class="action-content">
                        <h3>Interventions</h3>
                        <p>Déclarer un problème</p>
                    </div>
                </a>

                <a href="taches.php" class="action-card">
                    <div class="action-icon" style="color: var(--success);">
                        <i class="fas fa-tasks"></i>
                    </div>
                    <div class="action-content">
                        <h3>Mes tâches</h3>
                        <p>Gérer mes tâches</p>
                    </div>
                </a>

                <a href="planning.php" class="action-card">
                    <div class="action-icon" style="color: var(--secondary);">
                        <i class="fas fa-calendar-alt"></i>
                    </div>
                    <div class="action-content">
                        <h3>Planning</h3>
                        <p>Mes horaires</p>
                    </div>
                </a>

                <a href="instructions.php" class="action-card">
                    <div class="action-icon" style="color: var(--warning);">
                        <i class="fas fa-book"></i>
                    </div>
                    <div class="action-content">
                        <h3>Instructions</h3>
                        <p>Procédures</p>
                    </div>
                </a>
            </div>
        </div>

        <!-- Content -->
        <div class="content-grid">
            <!-- Interventions récentes -->
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">
                        <i class="fas fa-tools"></i>
                        Mes dernières interventions
                    </h2>
                    <a href="interventions.php" style="color: var(--primary); text-decoration: none; font-weight: 600; font-size: 14px;">
                        Voir tout <i class="fas fa-arrow-right"></i>
                    </a>
                </div>

                <div class="item-list">
                    <?php if (empty($dernieres_interventions)): ?>
                        <div class="empty-state">
                            <i class="fas fa-tools"></i>
                            <p>Aucune intervention déclarée</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($dernieres_interventions as $inter): ?>
                            <div class="item <?= $inter['priorite'] ?? 'primary' ?>">
                                <div class="item-header">
                                    <span class="item-title">
                                        <?= htmlspecialchars($inter['type_intervention']) ?>
                                    </span>
                                    <span class="badge <?= $inter['statut'] ?>">
                                        <?= ucfirst(str_replace('_', ' ', $inter['statut'])) ?>
                                    </span>
                                </div>
                                <div class="item-description">
                                    <?= htmlspecialchars(substr($inter['description'], 0, 80)) ?>...
                                </div>
                                <div class="item-meta">
                                    <span><i class="fas fa-calendar"></i> <?= date('d/m/Y', strtotime($inter['date_declaration'])) ?></span>
                                    <?php if ($inter['equipement']): ?>
                                        <span><i class="fas fa-wrench"></i> <?= htmlspecialchars($inter['equipement']) ?></span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Tâches urgentes -->
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">
                        <i class="fas fa-exclamation-triangle"></i>
                        Tâches prioritaires
                    </h2>
                    <a href="taches.php" style="color: var(--primary); text-decoration: none; font-weight: 600; font-size: 14px;">
                        Voir tout <i class="fas fa-arrow-right"></i>
                    </a>
                </div>

                <div class="item-list">
                    <?php if (empty($taches_urgentes)): ?>
                        <div class="empty-state">
                            <i class="fas fa-check-circle"></i>
                            <p>Aucune tâche urgente</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($taches_urgentes as $tache): ?>
                            <div class="item <?= $tache['priorite'] ?>">
                                <div class="item-header">
                                    <span class="item-title">
                                        <?= htmlspecialchars($tache['titre']) ?>
                                    </span>
                                    <span class="badge <?= $tache['priorite'] ?>">
                                        <?= ucfirst($tache['priorite']) ?>
                                    </span>
                                </div>
                                <div class="item-description">
                                    <?= htmlspecialchars(substr($tache['description'], 0, 80)) ?>...
                                </div>
                                <div class="item-meta">
                                    <?php if ($tache['date_echeance']): ?>
                                        <span><i class="fas fa-calendar-check"></i> Échéance: <?= date('d/m/Y', strtotime($tache['date_echeance'])) ?></span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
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