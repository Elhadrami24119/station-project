<?php
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'gerant') {
    header('Location: ../login.php');
    exit();
}

require_once __DIR__ . '/../config/database.php';

$id_station = $_SESSION['station_id'] ?? null;
$id_employe = $_GET['id'] ?? null;

if (!$id_employe) {
    header('Location: employes.php');
    exit();
}

// Récupérer infos employé
$stmt = $pdo->prepare("
    SELECT e.*, u.email
    FROM employe_station e
    LEFT JOIN utilisateur u ON e.id_user = u.id_user
    WHERE e.id_employe = ? AND e.id_station = ?
");
$stmt->execute([$id_employe, $id_station]);
$employe = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$employe) {
    header('Location: employes.php');
    exit();
}

// Présences du mois
$stmt = $pdo->prepare("
    SELECT p.*
    FROM presence p
    WHERE p.id_employe = ?
    AND MONTH(p.date_presence) = MONTH(CURDATE())
    AND YEAR(p.date_presence) = YEAR(CURDATE())
    ORDER BY p.date_presence DESC
");
$stmt->execute([$id_employe]);
$presences_mois = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Stats présences
$stmt = $pdo->prepare("
    SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN statut = 'present' THEN 1 ELSE 0 END) as presents,
        SUM(CASE WHEN statut = 'absent' THEN 1 ELSE 0 END) as absents,
        SUM(CASE WHEN statut = 'retard' THEN 1 ELSE 0 END) as retards
    FROM presence
    WHERE id_employe = ?
    AND MONTH(date_presence) = MONTH(CURDATE())
    AND YEAR(date_presence) = YEAR(CURDATE())
");
$stmt->execute([$id_employe]);
$stats_presence = $stmt->fetch(PDO::FETCH_ASSOC);
$taux_presence = $stats_presence['total'] > 0 ? round(($stats_presence['presents'] / $stats_presence['total']) * 100, 1) : 0;

// Planning semaine
$stmt = $pdo->prepare("
    SELECT p.*
    FROM planning p
    WHERE p.id_employe = ?
    AND WEEK(p.date_debut) = WEEK(CURDATE())
    AND YEAR(p.date_debut) = YEAR(CURDATE())
    ORDER BY p.date_debut
");
$stmt->execute([$id_employe]);
$planning_semaine = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Tâches assignées
$stmt = $pdo->prepare("
    SELECT t.*
    FROM tache t
    WHERE t.id_employe = ?
    AND t.statut IN ('en_attente', 'en_cours')
    ORDER BY 
        FIELD(t.priorite, 'urgente', 'haute', 'normale', 'basse'),
        t.date_creation DESC
    LIMIT 10
");
$stmt->execute([$id_employe]);
$taches = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Stats tâches
$stmt = $pdo->prepare("
    SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN statut = 'en_attente' THEN 1 ELSE 0 END) as en_attente,
        SUM(CASE WHEN statut = 'en_cours' THEN 1 ELSE 0 END) as en_cours,
        SUM(CASE WHEN statut = 'terminee' THEN 1 ELSE 0 END) as terminees
    FROM tache
    WHERE id_employe = ?
");
$stmt->execute([$id_employe]);
$stats_taches = $stmt->fetch(PDO::FETCH_ASSOC);

// Interventions déclarées
$stmt = $pdo->prepare("
    SELECT i.*
    FROM intervention i
    WHERE i.declare_par = (SELECT id_user FROM employe_station WHERE id_employe = ?)
    ORDER BY i.date_declaration DESC
    LIMIT 5
");
$stmt->execute([$id_employe]);
$interventions = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Fiche Employé - <?= htmlspecialchars($employe['prenom'] . ' ' . $employe['nom']) ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        :root {
            --primary: #2563EB;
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
            padding: 20px;
        }

        .container {
            max-width: 1400px;
            margin: 0 auto;
        }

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

        .btn-secondary {
            background: white;
            color: var(--primary);
            border: 2px solid var(--primary);
        }

        .profile-header {
            background: white;
            border-radius: 15px;
            padding: 30px;
            margin-bottom: 30px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            display: flex;
            gap: 30px;
            align-items: start;
        }

        .profile-avatar {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--primary), #7C3AED);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 48px;
            font-weight: 700;
            flex-shrink: 0;
        }

        .profile-info {
            flex: 1;
        }

        .profile-name {
            font-size: 32px;
            font-weight: 800;
            color: var(--dark);
            margin-bottom: 10px;
        }

        .profile-poste {
            font-size: 18px;
            color: #64748B;
            margin-bottom: 15px;
        }

        .badge {
            padding: 8px 16px;
            border-radius: 20px;
            font-size: 13px;
            font-weight: 700;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            margin-right: 10px;
        }

        .badge.actif {
            background: rgba(16, 185, 129, 0.1);
            color: var(--success);
        }

        .badge.conge {
            background: rgba(245, 158, 11, 0.1);
            color: var(--warning);
        }

        .badge.absent {
            background: rgba(239, 68, 68, 0.1);
            color: var(--danger);
        }

        .profile-details {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 15px;
            margin-top: 20px;
        }

        .detail-item {
            display: flex;
            align-items: center;
            gap: 10px;
            color: #64748B;
            font-size: 14px;
        }

        .detail-item i {
            color: var(--primary);
            width: 20px;
        }

        .content-grid {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 30px;
        }

        .card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            margin-bottom: 25px;
        }

        .card-title {
            font-size: 20px;
            font-weight: 700;
            color: var(--dark);
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .stats-row {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 15px;
            margin-bottom: 20px;
        }

        .stat-box {
            background: var(--light);
            padding: 15px;
            border-radius: 10px;
            text-align: center;
        }

        .stat-value {
            font-size: 28px;
            font-weight: 800;
            color: var(--dark);
            margin-bottom: 5px;
        }

        .stat-label {
            font-size: 12px;
            color: #64748B;
        }

        .progress-circle {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            background: conic-gradient(var(--success) 0% var(--percent), #E2E8F0 var(--percent) 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 15px;
            position: relative;
        }

        .progress-circle::before {
            content: attr(data-percent);
            position: absolute;
            width: 80px;
            height: 80px;
            border-radius: 50%;
            background: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            font-weight: 700;
            color: var(--dark);
        }

        .planning-list {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        .planning-item {
            background: var(--light);
            padding: 15px;
            border-radius: 10px;
            border-left: 4px solid var(--primary);
        }

        .planning-date {
            font-weight: 700;
            color: var(--dark);
            margin-bottom: 5px;
        }

        .planning-time {
            font-size: 13px;
            color: #64748B;
        }

        .tache-item {
            background: var(--light);
            padding: 15px;
            border-radius: 10px;
            border-left: 4px solid;
            margin-bottom: 10px;
        }

        .tache-item.urgente { border-left-color: var(--danger); }
        .tache-item.haute { border-left-color: var(--warning); }
        .tache-item.normale { border-left-color: var(--primary); }
        .tache-item.basse { border-left-color: #94A3B8; }

        .tache-title {
            font-weight: 700;
            color: var(--dark);
            margin-bottom: 8px;
        }

        .tache-meta {
            display: flex;
            gap: 15px;
            font-size: 12px;
            color: #64748B;
        }

        .intervention-item {
            background: var(--light);
            padding: 15px;
            border-radius: 10px;
            margin-bottom: 10px;
        }

        .intervention-header {
            display: flex;
            justify-content: space-between;
            align-items: start;
            margin-bottom: 8px;
        }

        .intervention-equipement {
            font-weight: 700;
            color: var(--dark);
        }

        .intervention-date {
            font-size: 12px;
            color: #64748B;
        }

        .empty-state {
            text-align: center;
            padding: 40px 20px;
            color: #94A3B8;
        }

        .empty-state i {
            font-size: 48px;
            margin-bottom: 10px;
            opacity: 0.3;
        }

        @media (max-width: 1024px) {
            .content-grid {
                grid-template-columns: 1fr;
            }

            .profile-header {
                flex-direction: column;
                text-align: center;
            }

            .stats-row {
                grid-template-columns: repeat(2, 1fr);
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Header -->
        <div class="header">
            <div>
                <h1 style="font-size: 24px; color: var(--dark);">
                    <i class="fas fa-user"></i>
                    Fiche Employé
                </h1>
            </div>
            <div style="display: flex; gap: 10px;">
                <a href="employes.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i>
                    Retour
                </a>
            </div>
        </div>

        <!-- Profile Header -->
        <div class="profile-header">
            <div class="profile-avatar">
                <?= strtoupper(substr($employe['prenom'], 0, 1) . substr($employe['nom'], 0, 1)) ?>
            </div>
            <div class="profile-info">
                <div class="profile-name">
                    <?= htmlspecialchars($employe['prenom'] . ' ' . $employe['nom']) ?>
                </div>
                <div class="profile-poste">
                    <i class="fas fa-briefcase"></i>
                    <?= htmlspecialchars($employe['poste']) ?>
                </div>
                <div>
                    <span class="badge <?= $employe['statut'] ?>">
                        <?php if ($employe['statut'] == 'actif'): ?>
                            <i class="fas fa-check-circle"></i> Actif
                        <?php elseif ($employe['statut'] == 'conge'): ?>
                            <i class="fas fa-umbrella-beach"></i> En Congé
                        <?php elseif ($employe['statut'] == 'absent'): ?>
                            <i class="fas fa-user-times"></i> Absent
                        <?php else: ?>
                            <i class="fas fa-ban"></i> Suspendu
                        <?php endif; ?>
                    </span>
                    <?php if ($employe['numero_badge']): ?>
                        <span class="badge" style="background: rgba(37, 99, 235, 0.1); color: var(--primary);">
                            <i class="fas fa-id-card"></i> Badge <?= htmlspecialchars($employe['numero_badge']) ?>
                        </span>
                    <?php endif; ?>
                </div>
                <div class="profile-details">
                    <?php if ($employe['email']): ?>
                        <div class="detail-item">
                            <i class="fas fa-envelope"></i>
                            <span><?= htmlspecialchars($employe['email']) ?></span>
                        </div>
                    <?php endif; ?>
                    <?php if ($employe['telephone']): ?>
                        <div class="detail-item">
                            <i class="fas fa-phone"></i>
                            <span><?= htmlspecialchars($employe['telephone']) ?></span>
                        </div>
                    <?php endif; ?>
                    <div class="detail-item">
                        <i class="fas fa-calendar"></i>
                        <span>Embauché le <?= date('d/m/Y', strtotime($employe['date_embauche'])) ?></span>
                    </div>
                    <?php if ($employe['salaire']): ?>
                        <div class="detail-item">
                            <i class="fas fa-money-bill-wave"></i>
                            <span><?= number_format($employe['salaire'], 0, ',', ' ') ?> MRU/mois</span>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Content Grid -->
        <div class="content-grid">
            <!-- Main Column -->
            <div>
                <!-- Stats Présences -->
                <div class="card">
                    <div class="card-title">
                        <i class="fas fa-user-check"></i>
                        Présences du Mois
                    </div>
                    <div class="stats-row">
                        <div class="stat-box">
                            <div class="stat-value"><?= $stats_presence['total'] ?></div>
                            <div class="stat-label">Total Jours</div>
                        </div>
                        <div class="stat-box">
                            <div class="stat-value" style="color: var(--success);"><?= $stats_presence['presents'] ?></div>
                            <div class="stat-label">Présents</div>
                        </div>
                        <div class="stat-box">
                            <div class="stat-value" style="color: var(--danger);"><?= $stats_presence['absents'] ?></div>
                            <div class="stat-label">Absents</div>
                        </div>
                        <div class="stat-box">
                            <div class="stat-value" style="color: var(--warning);"><?= $stats_presence['retards'] ?></div>
                            <div class="stat-label">Retards</div>
                        </div>
                    </div>
                    <div style="text-align: center;">
                        <div class="progress-circle" data-percent="<?= $taux_presence ?>%" style="--percent: <?= $taux_presence ?>%;"></div>
                        <div style="font-size: 14px; color: #64748B;">Taux de Présence</div>
                    </div>
                </div>

                <!-- Tâches -->
                <div class="card">
                    <div class="card-title">
                        <i class="fas fa-tasks"></i>
                        Tâches En Cours (<?= count($taches) ?>)
                    </div>
                    <?php if (empty($taches)): ?>
                        <div class="empty-state">
                            <i class="fas fa-check-circle"></i>
                            <p>Aucune tâche en cours</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($taches as $tache): ?>
                            <div class="tache-item <?= $tache['priorite'] ?>">
                                <div class="tache-title">
                                    <?= htmlspecialchars($tache['titre']) ?>
                                </div>
                                <div class="tache-meta">
                                    <span>
                                        <i class="fas fa-flag"></i>
                                        <?= ucfirst($tache['priorite']) ?>
                                    </span>
                                    <span>
                                        <i class="fas fa-circle"></i>
                                        <?= ucfirst($tache['statut']) ?>
                                    </span>
                                    <?php if ($tache['date_echeance']): ?>
                                        <span>
                                            <i class="fas fa-calendar"></i>
                                            <?= date('d/m/Y', strtotime($tache['date_echeance'])) ?>
                                        </span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                        <a href="taches.php?employe=<?= $id_employe ?>" class="btn btn-secondary" style="width: 100%; justify-content: center; margin-top: 15px;">
                            <i class="fas fa-list"></i>
                            Voir Toutes les Tâches
                        </a>
                    <?php endif; ?>
                </div>

                <!-- Interventions -->
                <?php if (!empty($interventions)): ?>
                    <div class="card">
                        <div class="card-title">
                            <i class="fas fa-tools"></i>
                            Interventions Récentes (<?= count($interventions) ?>)
                        </div>
                        <?php foreach ($interventions as $inter): ?>
                            <div class="intervention-item">
                                <div class="intervention-header">
                                    <div class="intervention-equipement">
                                        <?= htmlspecialchars($inter['equipement']) ?>
                                    </div>
                                    <span class="badge" style="background: rgba(37, 99, 235, 0.1); color: var(--primary);">
                                        <?= ucfirst($inter['statut']) ?>
                                    </span>
                                </div>
                                <div class="intervention-date">
                                    <i class="fas fa-calendar"></i>
                                    <?= date('d/m/Y H:i', strtotime($inter['date_declaration'])) ?>
                                </div>
                                <div style="font-size: 13px; color: #64748B; margin-top: 8px;">
                                    <?= htmlspecialchars(substr($inter['description'], 0, 100)) ?>...
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Sidebar -->
            <div>
                <!-- Planning Semaine -->
                <div class="card">
                    <div class="card-title">
                        <i class="fas fa-calendar-week"></i>
                        Planning Cette Semaine
                    </div>
                    <?php if (empty($planning_semaine)): ?>
                        <div class="empty-state">
                            <i class="fas fa-calendar-times"></i>
                            <p>Aucun planning cette semaine</p>
                        </div>
                    <?php else: ?>
                        <div class="planning-list">
                            <?php foreach ($planning_semaine as $plan): ?>
                                <div class="planning-item">
                                    <div class="planning-date">
                                        <?php
                                        $jours = ['Dimanche', 'Lundi', 'Mardi', 'Mercredi', 'Jeudi', 'Vendredi', 'Samedi'];
                                        echo $jours[date('w', strtotime($plan['date_debut']))];
                                        echo ' ' . date('d/m', strtotime($plan['date_debut']));
                                        ?>
                                    </div>
                                    <div class="planning-time">
                                        <i class="fas fa-clock"></i>
                                        <?= date('H:i', strtotime($plan['heure_debut'])) ?> - 
                                        <?= date('H:i', strtotime($plan['heure_fin'])) ?>
                                    </div>
                                    <?php if ($plan['poste_assigne']): ?>
                                        <div style="font-size: 12px; color: #64748B; margin-top: 5px;">
                                            <i class="fas fa-map-marker-alt"></i>
                                            <?= htmlspecialchars($plan['poste_assigne']) ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                    <a href="planning.php?employe=<?= $id_employe ?>" class="btn btn-secondary" style="width: 100%; justify-content: center; margin-top: 15px;">
                        <i class="fas fa-calendar"></i>
                        Gérer Planning
                    </a>
                </div>

                <!-- Stats Tâches -->
                <div class="card">
                    <div class="card-title">
                        <i class="fas fa-chart-pie"></i>
                        Statistiques Tâches
                    </div>
                    <div style="display: flex; flex-direction: column; gap: 15px;">
                        <div class="stat-box">
                            <div class="stat-value"><?= $stats_taches['total'] ?></div>
                            <div class="stat-label">Total Tâches</div>
                        </div>
                        <div class="stat-box">
                            <div class="stat-value" style="color: var(--warning);"><?= $stats_taches['en_attente'] ?></div>
                            <div class="stat-label">En Attente</div>
                        </div>
                        <div class="stat-box">
                            <div class="stat-value" style="color: var(--primary);"><?= $stats_taches['en_cours'] ?></div>
                            <div class="stat-label">En Cours</div>
                        </div>
                        <div class="stat-box">
                            <div class="stat-value" style="color: var(--success);"><?= $stats_taches['terminees'] ?></div>
                            <div class="stat-label">Terminées</div>
                        </div>
                    </div>
                </div>

                <!-- Actions -->
                <div class="card">
                    <div class="card-title">
                        <i class="fas fa-cog"></i>
                        Actions Rapides
                    </div>
                    <div style="display: flex; flex-direction: column; gap: 10px;">
                        <a href="planning.php?employe=<?= $id_employe ?>" class="btn btn-secondary" style="justify-content: center; width: 100%;">
                            <i class="fas fa-calendar-plus"></i>
                            Ajouter au Planning
                        </a>
                        <a href="taches.php?employe=<?= $id_employe ?>&action=create" class="btn btn-secondary" style="justify-content: center; width: 100%;">
                            <i class="fas fa-plus"></i>
                            Créer Tâche
                        </a>
                        <a href="presences.php?employe=<?= $id_employe ?>" class="btn btn-secondary" style="justify-content: center; width: 100%;">
                            <i class="fas fa-user-check"></i>
                            Voir Présences
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
