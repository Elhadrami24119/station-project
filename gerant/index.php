<?php
session_start();

// Vérification de l'authentification et du rôle gérant
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'gerant') {
    header('Location: ../login.php');
    exit();
}

// Inclusion des fichiers de configuration
require_once __DIR__ . '/../config/database.php';

$id_gerant = $_SESSION['user_id'];

// Récupérer la station affectée au gérant
$stmt = $db->prepare("
    SELECT s.*, e.nom_entreprise
    FROM station s
    LEFT JOIN entreprise e ON s.id_entreprise = e.id_entreprise
    WHERE s.id_gerant = ?
    LIMIT 1
");
$stmt->execute([$id_gerant]);
$station = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$station) {
    die("Erreur : Aucune station affectée à ce gérant.");
}

$id_station = $station['id_station'];
$_SESSION['station_id'] = $id_station;

// Récupérer les informations du gérant
$stmt = $db->prepare("SELECT prenom, nom, email FROM utilisateur WHERE id_user = ?");
$stmt->execute([$_SESSION['user_id']]);
$gerant = $stmt->fetch(PDO::FETCH_ASSOC);

// ═══════════════════════════════════════════════════════════════
// STATISTIQUES DU DASHBOARD
// ═══════════════════════════════════════════════════════════════

// Initialiser toutes les stats à 0
$alertes = ['total_alertes' => 0, 'alertes_critiques' => 0];
$cuves = [];
$pompes_stats = ['total_pompes' => 0, 'pompes_actives' => 0, 'pompes_maintenance' => 0, 'pompes_defectueuses' => 0];
$ventes_jour = ['nombre_ventes' => 0, 'volume_total' => 0, 'ca_total' => 0];
$employes_stats = ['total_employes' => 0, 'employes_actifs' => 0];
$interventions_stats = ['total_interventions' => 0, 'interventions_urgentes' => 0];
$dernieres_alertes = [];
$dernieres_ventes = [];
$ca_aujourdhui = 0;
$ca_hier = 0;
$evolution_ca = 0;

// 1. Alertes actives (si la table existe)
try {
    $stmt = $db->prepare("
        SELECT COUNT(*) as total_alertes,
               SUM(CASE WHEN type_alerte = 'critique' THEN 1 ELSE 0 END) as alertes_critiques
        FROM alerte_cuve ac
        JOIN cuve c ON ac.id_cuve = c.id_cuve
        WHERE c.id_station = ? AND ac.statut = 'active'
    ");
    $stmt->execute([$id_station]);
    $alertes = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    // Table n'existe pas
}

// 2. État des cuves (si la table existe)
try {
    $stmt = $db->prepare("
        SELECT c.*, car.nom_carburant,
               ROUND((c.niveau_actuel / c.capacite_max) * 100, 1) as pourcentage_remplissage,
               CASE 
                   WHEN c.niveau_actuel <= c.seuil_critique THEN 'critical'
                   WHEN c.niveau_actuel <= c.seuil_alerte THEN 'warning'
                   ELSE 'ok'
               END as statut_niveau
        FROM cuve c
        JOIN carburant car ON c.id_carburant = car.id_carburant
        WHERE c.id_station = ?
        ORDER BY c.id_cuve
    ");
    $stmt->execute([$id_station]);
    $cuves = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    // Table n'existe pas
}

// 3. État des pompes (si la table existe)
try {
    $stmt = $db->prepare("
        SELECT 
            COUNT(*) as total_pompes,
            SUM(CASE WHEN statut = 'active' THEN 1 ELSE 0 END) as pompes_actives,
            SUM(CASE WHEN statut = 'maintenance' THEN 1 ELSE 0 END) as pompes_maintenance,
            SUM(CASE WHEN statut = 'defectueuse' THEN 1 ELSE 0 END) as pompes_defectueuses
        FROM pompe
        WHERE id_station = ?
    ");
    $stmt->execute([$id_station]);
    $pompes_stats = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    // Table n'existe pas
}

// 4. Ventes du jour (table vente standard)
try {
    $stmt = $db->prepare("
        SELECT 
            COUNT(*) as nombre_ventes,
            IFNULL(SUM(quantite), 0) as volume_total,
            IFNULL(SUM(montant), 0) as ca_total
        FROM vente v
        JOIN employe e ON v.id_employe = e.id_employe
        WHERE e.id_station = ? AND DATE(v.date_vente) = CURDATE()
    ");
    $stmt->execute([$id_station]);
    $ventes_jour = $stmt->fetch(PDO::FETCH_ASSOC);
    $ca_aujourdhui = $ventes_jour['ca_total'];
} catch (PDOException $e) {
    // Table n'existe pas
}

// 5. Employés actifs
try {
    $stmt = $db->prepare("
        SELECT COUNT(*) as total_employes,
               COUNT(*) as employes_actifs
        FROM employe
        WHERE id_station = ?
    ");
    $stmt->execute([$id_station]);
    $employes_stats = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    // Table n'existe pas
}

// 6. Interventions en attente (si la table existe)
try {
    $stmt = $db->prepare("
        SELECT COUNT(*) as total_interventions,
               SUM(CASE WHEN priorite = 'urgente' THEN 1 ELSE 0 END) as interventions_urgentes
        FROM intervention
        WHERE id_station = ? AND statut = 'en_attente'
    ");
    $stmt->execute([$id_station]);
    $interventions_stats = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    // Table n'existe pas
}

// 7. Dernières alertes (si la table existe)
try {
    $stmt = $db->prepare("
        SELECT ac.*, c.nom_cuve, car.nom_carburant
        FROM alerte_cuve ac
        JOIN cuve c ON ac.id_cuve = c.id_cuve
        JOIN carburant car ON c.id_carburant = car.id_carburant
        WHERE c.id_station = ? AND ac.statut = 'active'
        ORDER BY ac.date_alerte DESC
        LIMIT 5
    ");
    $stmt->execute([$id_station]);
    $dernieres_alertes = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    // Table n'existe pas
}

// 8. Dernières ventes
try {
    $stmt = $db->prepare("
        SELECT v.*, c.nom_carburant
        FROM vente v
        JOIN employe e ON v.id_employe = e.id_employe
        LEFT JOIN carburant c ON v.id_carburant = c.id_carburant
        WHERE e.id_station = ?
        ORDER BY v.date_vente DESC
        LIMIT 10
    ");
    $stmt->execute([$id_station]);
    $dernieres_ventes = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    // Table n'existe pas
}

// 9. Comparaison ventes (aujourd'hui vs hier)
try {
    $stmt = $db->prepare("
        SELECT 
            DATE(date_vente) as date,
            IFNULL(SUM(montant), 0) as ca
        FROM vente v
        JOIN employe e ON v.id_employe = e.id_employe
        WHERE e.id_station = ? 
        AND DATE(date_vente) IN (CURDATE(), DATE_SUB(CURDATE(), INTERVAL 1 DAY))
        GROUP BY DATE(date_vente)
        ORDER BY date DESC
    ");
    $stmt->execute([$id_station]);
    $ventes_comparaison = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($ventes_comparaison as $vc) {
        if ($vc['date'] == date('Y-m-d')) {
            $ca_aujourdhui = (float)$vc['ca'];
        } elseif ($vc['date'] == date('Y-m-d', strtotime('-1 day'))) {
            $ca_hier = (float)$vc['ca'];
        }
    }

    // Calcul de l'évolution
    if ($ca_hier > 0) {
        $evolution_ca = (($ca_aujourdhui - $ca_hier) / $ca_hier) * 100;
    } elseif ($ca_aujourdhui > 0 && $ca_hier == 0) {
        $evolution_ca = 100;
    }
} catch (PDOException $e) {
    // Table n'existe pas
}

$ca_aujourdhui_formatted = number_format($ca_aujourdhui, 0, ',', ' ');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Gérant - <?= htmlspecialchars($station['nom_station']) ?></title>
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    
    <style>
        :root {
            --primary: #2563EB;
            --secondary: #7C3AED;
            --success: #10B981;
            --warning: #F59E0B;
            --danger: #EF4444;
            --info: #3B82F6;
            --dark: #1E293B;
            --light: #F1F5F9;
            --white: #FFFFFF;
            --shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
            --shadow-lg: 0 10px 15px -3px rgba(0, 0, 0, 0.1);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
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
            background: var(--white);
            border-radius: 15px;
            padding: 25px 30px;
            margin-bottom: 30px;
            box-shadow: var(--shadow-lg);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .station-info h1 {
            font-size: 28px;
            color: var(--dark);
            margin-bottom: 5px;
        }

        .station-subtitle {
            color: #64748B;
            font-size: 14px;
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 15px;
            position: relative;
        }

        .user-profile {
            display: flex;
            align-items: center;
            gap: 15px;
            cursor: pointer;
            padding: 10px 15px;
            border-radius: 12px;
            transition: all 0.3s;
            position: relative;
        }

        .user-profile:hover {
            background: var(--light);
        }

        .user-avatar {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 700;
            font-size: 18px;
        }

        .user-details h3 {
            font-size: 16px;
            color: var(--dark);
        }

        .user-role {
            font-size: 13px;
            color: #64748B;
        }

        .dropdown-icon {
            font-size: 12px;
            color: #64748B;
            transition: transform 0.3s;
        }

        .user-profile:hover .dropdown-icon {
            transform: rotate(180deg);
        }

        /* Menu déroulant */
        .profile-dropdown {
            position: absolute;
            top: 70px;
            right: 0;
            background: white;
            border-radius: 12px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.15);
            min-width: 280px;
            opacity: 0;
            visibility: hidden;
            transform: translateY(-10px);
            transition: all 0.3s;
            z-index: 1000;
        }

        .profile-dropdown.active {
            opacity: 1;
            visibility: visible;
            transform: translateY(0);
        }

        .dropdown-header {
            padding: 20px;
            border-bottom: 2px solid var(--light);
            text-align: center;
        }

        .dropdown-header .user-avatar {
            width: 70px;
            height: 70px;
            font-size: 24px;
            margin: 0 auto 15px;
        }

        .dropdown-header h4 {
            font-size: 18px;
            color: var(--dark);
            margin-bottom: 5px;
        }

        .dropdown-header p {
            font-size: 14px;
            color: #64748B;
        }

        .dropdown-menu {
            padding: 10px;
        }

        .dropdown-item {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px 15px;
            border-radius: 8px;
            text-decoration: none;
            color: var(--dark);
            transition: all 0.3s;
            font-size: 14px;
            font-weight: 500;
        }

        .dropdown-item:hover {
            background: var(--light);
        }

        .dropdown-item i {
            width: 20px;
            text-align: center;
            color: #64748B;
        }

        .dropdown-divider {
            height: 1px;
            background: var(--light);
            margin: 10px 0;
        }

        .dropdown-item.logout {
            color: #EF4444;
        }

        .dropdown-item.logout:hover {
            background: rgba(239, 68, 68, 0.1);
        }

        .dropdown-item.logout i {
            color: #EF4444;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: var(--white);
            border-radius: 15px;
            padding: 25px;
            box-shadow: var(--shadow);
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

        .stat-icon.primary { background: rgba(37, 99, 235, 0.1); color: var(--primary); }
        .stat-icon.success { background: rgba(16, 185, 129, 0.1); color: var(--success); }
        .stat-icon.warning { background: rgba(245, 158, 11, 0.1); color: var(--warning); }
        .stat-icon.danger { background: rgba(239, 68, 68, 0.1); color: var(--danger); }

        .stat-value {
            font-size: 32px;
            font-weight: 800;
            color: var(--dark);
            margin-bottom: 5px;
        }

        .stat-label {
            font-size: 14px;
            color: #64748B;
            font-weight: 500;
        }

        .stat-badge {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            margin-top: 10px;
        }

        .stat-badge.up {
            background: rgba(16, 185, 129, 0.1);
            color: var(--success);
        }

        .stat-badge.down {
            background: rgba(239, 68, 68, 0.1);
            color: var(--danger);
        }

        .content-grid {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 30px;
            margin-bottom: 30px;
        }

        .card {
            background: var(--white);
            border-radius: 15px;
            padding: 25px;
            box-shadow: var(--shadow);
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
            font-size: 20px;
            font-weight: 700;
            color: var(--dark);
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .btn {
            padding: 10px 20px;
            border-radius: 8px;
            border: none;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .btn-primary {
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            color: white;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(37, 99, 235, 0.3);
        }

        .cuves-grid {
            display: grid;
            gap: 15px;
        }

        .cuve-item {
            background: var(--light);
            border-radius: 12px;
            padding: 20px;
            border-left: 4px solid var(--primary);
        }

        .cuve-item.warning {
            border-left-color: var(--warning);
        }

        .cuve-item.critical {
            border-left-color: var(--danger);
        }

        .cuve-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
        }

        .cuve-name {
            font-weight: 700;
            color: var(--dark);
            font-size: 16px;
        }

        .cuve-badge {
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }

        .cuve-badge.ok {
            background: rgba(16, 185, 129, 0.1);
            color: var(--success);
        }

        .cuve-badge.warning {
            background: rgba(245, 158, 11, 0.1);
            color: var(--warning);
        }

        .cuve-badge.critical {
            background: rgba(239, 68, 68, 0.1);
            color: var(--danger);
        }

        .cuve-progress {
            margin: 15px 0;
        }

        .progress-bar {
            height: 8px;
            background: #E2E8F0;
            border-radius: 10px;
            overflow: hidden;
        }

        .progress-fill {
            height: 100%;
            transition: width 0.3s;
        }

        .progress-fill.ok { background: var(--success); }
        .progress-fill.warning { background: var(--warning); }
        .progress-fill.critical { background: var(--danger); }

        .cuve-details {
            display: flex;
            justify-content: space-between;
            font-size: 13px;
            color: #64748B;
            margin-top: 10px;
        }

        .alertes-list {
            display: flex;
            flex-direction: column;
            gap: 12px;
        }

        .alerte-item {
            background: var(--light);
            border-radius: 10px;
            padding: 15px;
            border-left: 4px solid;
            display: flex;
            align-items: start;
            gap: 12px;
        }

        .alerte-item.critique { border-left-color: var(--danger); }
        .alerte-item.attention { border-left-color: var(--warning); }
        .alerte-item.info { border-left-color: var(--info); }

        .alerte-icon {
            width: 35px;
            height: 35px;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        .alerte-icon.critique {
            background: rgba(239, 68, 68, 0.1);
            color: var(--danger);
        }

        .alerte-content {
            flex: 1;
        }

        .alerte-title {
            font-weight: 600;
            color: var(--dark);
            margin-bottom: 5px;
        }

        .alerte-message {
            font-size: 13px;
            color: #64748B;
            line-height: 1.5;
        }

        .alerte-time {
            font-size: 12px;
            color: #94A3B8;
            margin-top: 5px;
        }

        .empty-state {
            text-align: center;
            padding: 40px 20px;
            color: #94A3B8;
        }

        .empty-state i {
            font-size: 48px;
            margin-bottom: 15px;
            opacity: 0.5;
        }

        /* Actions Section */
        .actions-section {
            background: var(--white);
            border-radius: 15px;
            padding: 30px;
            margin-bottom: 30px;
            box-shadow: var(--shadow-lg);
        }

        .section-title {
            font-size: 22px;
            font-weight: 700;
            color: var(--dark);
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .section-title i {
            color: #667EEA;
            font-size: 24px;
        }

        .actions-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 20px;
        }

        .action-card {
            background: var(--white);
            border: 2px solid var(--light);
            border-radius: 12px;
            padding: 20px;
            display: flex;
            align-items: center;
            gap: 15px;
            text-decoration: none;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }

        .action-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: linear-gradient(135deg, rgba(102, 126, 234, 0.05) 0%, rgba(118, 75, 162, 0.05) 100%);
            opacity: 0;
            transition: opacity 0.3s;
        }

        .action-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 12px 24px rgba(0, 0, 0, 0.15);
            border-color: #667EEA;
        }

        .action-card:hover::before {
            opacity: 1;
        }

        .action-card.logout-card:hover {
            border-color: #64748B;
        }

        .action-icon {
            width: 60px;
            height: 60px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 26px;
            color: white;
            flex-shrink: 0;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
            position: relative;
            z-index: 1;
        }

        .action-content {
            flex: 1;
            position: relative;
            z-index: 1;
        }

        .action-content h3 {
            font-size: 16px;
            font-weight: 700;
            color: var(--dark);
            margin: 0 0 5px 0;
            transition: color 0.3s;
        }

        .action-card:hover .action-content h3 {
            color: #667EEA;
        }

        .action-card.logout-card:hover .action-content h3 {
            color: #64748B;
        }

        .action-content p {
            font-size: 13px;
            color: #64748B;
            margin: 0;
        }

        .action-arrow {
            font-size: 18px;
            color: #CBD5E0;
            transition: all 0.3s;
            position: relative;
            z-index: 1;
        }

        .action-card:hover .action-arrow {
            color: #667EEA;
            transform: translateX(5px);
        }

        .action-card.logout-card:hover .action-arrow {
            color: #64748B;
        }

        @media (max-width: 1024px) {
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

            .action-card {
                padding: 18px;
            }

            .action-icon {
                width: 55px;
                height: 55px;
                font-size: 22px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <div class="station-info">
                <h1><i class="fas fa-gas-pump"></i> <?= htmlspecialchars($station['nom_station']) ?></h1>
                <p class="station-subtitle">
                    <?php if ($station['nom_entreprise']): ?>
                        <i class="fas fa-building"></i> <?= htmlspecialchars($station['nom_entreprise']) ?> •
                    <?php endif; ?>
                    Dashboard Gérant
                </p>
            </div>
            <div class="user-info">
                <div class="user-profile" onclick="toggleProfileDropdown()">
                    <div class="user-avatar">
                        <?= strtoupper(substr($gerant['prenom'], 0, 1) . substr($gerant['nom'], 0, 1)) ?>
                    </div>
                    <div class="user-details">
                        <h3><?= htmlspecialchars($gerant['prenom'] . ' ' . $gerant['nom']) ?></h3>
                        <p class="user-role">Gérant</p>
                    </div>
                    <i class="fas fa-chevron-down dropdown-icon"></i>
                </div>

                <!-- Menu déroulant -->
                <div class="profile-dropdown" id="profileDropdown">
                    <div class="dropdown-header">
                        <div class="user-avatar">
                            <?= strtoupper(substr($gerant['prenom'], 0, 1) . substr($gerant['nom'], 0, 1)) ?>
                        </div>
                        <h4><?= htmlspecialchars($gerant['prenom'] . ' ' . $gerant['nom']) ?></h4>
                        <p><?= htmlspecialchars($gerant['email']) ?></p>
                    </div>
                    <div class="dropdown-menu">
                        <a href="profil.php" class="dropdown-item">
                            <i class="fas fa-user"></i>
                            Mon Profil
                        </a>
                        <a href="station.php" class="dropdown-item">
                            <i class="fas fa-gas-pump"></i>
                            Ma Station
                        </a>
                        <a href="parametres.php" class="dropdown-item">
                            <i class="fas fa-cog"></i>
                            Paramètres
                        </a>
                        <div class="dropdown-divider"></div>
                        <a href="../logout.php" class="dropdown-item logout">
                            <i class="fas fa-sign-out-alt"></i>
                            Se déconnecter
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Actions Rapides -->
        <div class="actions-section">
            <h2 class="section-title">
                <i class="fas fa-bolt"></i>
                Actions rapides
            </h2>
            <div class="actions-grid">
                <a href="cuves.php" class="action-card">
                    <div class="action-icon" style="background: linear-gradient(135deg, #667EEA 0%, #764BA2 100%);">
                        <i class="fas fa-oil-can"></i>
                    </div>
                    <div class="action-content">
                        <h3>Gérer les cuves</h3>
                        <p>Niveaux et ravitaillements</p>
                    </div>
                    <i class="fas fa-chevron-right action-arrow"></i>
                </a>

                <a href="pompes.php" class="action-card">
                    <div class="action-icon" style="background: linear-gradient(135deg, #2563EB 0%, #1E40AF 100%);">
                        <i class="fas fa-gas-pump"></i>
                    </div>
                    <div class="action-content">
                        <h3>Superviser pompes</h3>
                        <p>État et maintenance</p>
                    </div>
                    <i class="fas fa-chevron-right action-arrow"></i>
                </a>

                <a href="employes.php" class="action-card">
                    <div class="action-icon" style="background: linear-gradient(135deg, #10B981 0%, #059669 100%);">
                        <i class="fas fa-users"></i>
                    </div>
                    <div class="action-content">
                        <h3>Gérer employés</h3>
                        <p>Équipe et présences</p>
                    </div>
                    <i class="fas fa-chevron-right action-arrow"></i>
                </a>

                <a href="interventions.php" class="action-card">
                    <div class="action-icon" style="background: linear-gradient(135deg, #F59E0B 0%, #D97706 100%);">
                        <i class="fas fa-wrench"></i>
                    </div>
                    <div class="action-content">
                        <h3>Interventions</h3>
                        <p>Maintenance et réparations</p>
                    </div>
                    <i class="fas fa-chevron-right action-arrow"></i>
                </a>

                <a href="ventes.php" class="action-card">
                    <div class="action-icon" style="background: linear-gradient(135deg, #8B5CF6 0%, #7C3AED 100%);">
                        <i class="fas fa-chart-line"></i>
                    </div>
                    <div class="action-content">
                        <h3>Suivi ventes</h3>
                        <p>Historique et analyses</p>
                    </div>
                    <i class="fas fa-chevron-right action-arrow"></i>
                </a>

                <a href="avis_clients.php" class="action-card">
                    <div class="action-icon" style="background: linear-gradient(135deg, #EC4899 0%, #DB2777 100%);">
                        <i class="fas fa-star"></i>
                    </div>
                    <div class="action-content">
                        <h3>Avis clients</h3>
                        <p>Retours et satisfaction</p>
                    </div>
                    <i class="fas fa-chevron-right action-arrow"></i>
                </a>

                <a href="planning.php" class="action-card">
                    <div class="action-icon" style="background: linear-gradient(135deg, #06B6D4 0%, #0891B2 100%);">
                        <i class="fas fa-calendar-alt"></i>
                    </div>
                    <div class="action-content">
                        <h3>Planning</h3>
                        <p>Horaires et rotations</p>
                    </div>
                    <i class="fas fa-chevron-right action-arrow"></i>
                </a>

                <a href="statistiques_ventes.php" class="action-card">
                    <div class="action-icon" style="background: linear-gradient(135deg, #14B8A6 0%, #0D9488 100%);">
                        <i class="fas fa-chart-pie"></i>
                    </div>
                    <div class="action-content">
                        <h3>Statistiques</h3>
                        <p>Rapports et KPI</p>
                    </div>
                    <i class="fas fa-chevron-right action-arrow"></i>
                </a>

                <a href="../logout.php" class="action-card logout-card">
                    <div class="action-icon" style="background: linear-gradient(135deg, #64748B 0%, #475569 100%);">
                        <i class="fas fa-sign-out-alt"></i>
                    </div>
                    <div class="action-content">
                        <h3>Déconnexion</h3>
                        <p>Fermer la session</p>
                    </div>
                    <i class="fas fa-chevron-right action-arrow"></i>
                </a>
            </div>
        </div>

        <div class="stats-grid">
            <div class="stat-card danger">
                <div class="stat-header">
                    <div class="stat-icon danger">
                        <i class="fas fa-exclamation-triangle"></i>
                    </div>
                </div>
                <div class="stat-value"><?= $alertes['total_alertes'] ?></div>
                <div class="stat-label">Alertes actives</div>
                <?php if ($alertes['alertes_critiques'] > 0): ?>
                    <div class="stat-badge down">
                        <i class="fas fa-exclamation-circle"></i>
                        <?= $alertes['alertes_critiques'] ?> critiques
                    </div>
                <?php endif; ?>
            </div>

            <div class="stat-card primary">
                <div class="stat-header">
                    <div class="stat-icon primary">
                        <i class="fas fa-gas-pump"></i>
                    </div>
                </div>
                <div class="stat-value"><?= $pompes_stats['pompes_actives'] ?>/<?= $pompes_stats['total_pompes'] ?></div>
                <div class="stat-label">Pompes actives</div>
                <?php if ($pompes_stats['pompes_defectueuses'] > 0): ?>
                    <div class="stat-badge down">
                        <i class="fas fa-wrench"></i>
                        <?= $pompes_stats['pompes_defectueuses'] ?> défectueuses
                    </div>
                <?php endif; ?>
            </div>

            <div class="stat-card success">
                <div class="stat-header">
                    <div class="stat-icon success">
                        <i class="fas fa-chart-line"></i>
                    </div>
                </div>
                <div class="stat-value"><?= $ca_aujourdhui_formatted ?></div>
                <div class="stat-label">CA aujourd'hui (MRU)</div>
                <?php if ($evolution_ca != 0): ?>
                    <div class="stat-badge <?= $evolution_ca > 0 ? 'up' : 'down' ?>">
                        <i class="fas fa-<?= $evolution_ca > 0 ? 'arrow-up' : 'arrow-down' ?>"></i>
                        <?= abs(round($evolution_ca, 1)) ?>% vs hier
                    </div>
                <?php endif; ?>
            </div>

            <div class="stat-card warning">
                <div class="stat-header">
                    <div class="stat-icon warning">
                        <i class="fas fa-users"></i>
                    </div>
                </div>
                <div class="stat-value"><?= $employes_stats['employes_actifs'] ?></div>
                <div class="stat-label">Employés actifs</div>
            </div>
        </div>

        <div class="content-grid">
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">
                        <i class="fas fa-oil-can"></i>
                        État des cuves
                    </h2>
                    <a href="cuves.php" class="btn btn-primary">
                        <i class="fas fa-eye"></i>
                        Voir tout
                    </a>
                </div>

                <div class="cuves-grid">
                    <?php if (empty($cuves)): ?>
                        <div class="empty-state">
                            <i class="fas fa-oil-can"></i>
                            <p>Aucune cuve configurée</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($cuves as $cuve): ?>
                            <div class="cuve-item <?= $cuve['statut_niveau'] ?>">
                                <div class="cuve-header">
                                    <span class="cuve-name">
                                        <i class="fas fa-drum"></i>
                                        <?= htmlspecialchars($cuve['nom_cuve']) ?>
                                    </span>
                                    <span class="cuve-badge <?= $cuve['statut_niveau'] ?>">
                                        <?= $cuve['pourcentage_remplissage'] ?>%
                                    </span>
                                </div>

                                <div class="cuve-progress">
                                    <div class="progress-bar">
                                        <div class="progress-fill <?= $cuve['statut_niveau'] ?>" 
                                             style="width: <?= $cuve['pourcentage_remplissage'] ?>%">
                                        </div>
                                    </div>
                                </div>

                                <div class="cuve-details">
                                    <span>
                                        <i class="fas fa-tint"></i>
                                        <?= number_format($cuve['niveau_actuel'], 0, ',', ' ') ?>L / 
                                        <?= number_format($cuve['capacite_max'], 0, ',', ' ') ?>L
                                    </span>
                                    <span>
                                        <i class="fas fa-gas-pump"></i>
                                        <?= htmlspecialchars($cuve['nom_carburant']) ?>
                                    </span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">
                        <i class="fas fa-bell"></i>
                        Alertes récentes
                    </h2>
                </div>

                <div class="alertes-list">
                    <?php if (empty($dernieres_alertes)): ?>
                        <div class="empty-state">
                            <i class="fas fa-check-circle"></i>
                            <p>Aucune alerte active</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($dernieres_alertes as $alerte): ?>
                            <div class="alerte-item <?= $alerte['type_alerte'] ?>">
                                <div class="alerte-icon <?= $alerte['type_alerte'] ?>">
                                    <i class="fas fa-<?= $alerte['type_alerte'] == 'critique' ? 'exclamation-circle' : 'exclamation-triangle' ?>"></i>
                                </div>
                                <div class="alerte-content">
                                    <div class="alerte-title">
                                        <?= htmlspecialchars($alerte['nom_cuve']) ?> - 
                                        <?= htmlspecialchars($alerte['nom_carburant']) ?>
                                    </div>
                                    <div class="alerte-message">
                                        <?= htmlspecialchars($alerte['message']) ?>
                                    </div>
                                    <div class="alerte-time">
                                        <i class="fas fa-clock"></i>
                                        <?= date('d/m/Y H:i', strtotime($alerte['date_alerte'])) ?>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Toggle du menu profil
        function toggleProfileDropdown() {
            const dropdown = document.getElementById('profileDropdown');
            dropdown.classList.toggle('active');
        }

        // Fermer le menu si on clique ailleurs
        document.addEventListener('click', function(event) {
            const dropdown = document.getElementById('profileDropdown');
            const userProfile = document.querySelector('.user-profile');
            
            if (!userProfile.contains(event.target) && !dropdown.contains(event.target)) {
                dropdown.classList.remove('active');
            }
        });

        // Auto-refresh toutes les 5 minutes
        setTimeout(() => location.reload(), 300000);
    </script>
</body>
</html>