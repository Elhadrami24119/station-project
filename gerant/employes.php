<?php
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'gerant') {
    header('Location: ../login.php');
    exit();
}

require_once __DIR__ . '/../config/database.php';

$id_station = $_SESSION['station_id'] ?? null;

// Filtres
$poste_filtre = $_GET['poste'] ?? '';
$statut_filtre = $_GET['statut'] ?? '';

// Construction requête
$where = ["e.id_station = ?"];
$params = [$id_station];

if ($poste_filtre) {
    $where[] = "e.poste = ?";
    $params[] = $poste_filtre;
}

if ($statut_filtre) {
    $where[] = "e.statut = ?";
    $params[] = $statut_filtre;
}

$where_clause = implode(' AND ', $where);

// Récupérer employés
$stmt = $pdo->prepare("
    SELECT e.*,
           u.email,
           (SELECT COUNT(*) FROM presence p 
            WHERE p.id_employe = e.id_employe 
            AND MONTH(p.date_presence) = MONTH(CURDATE())
            AND YEAR(p.date_presence) = YEAR(CURDATE())) as presences_mois,
           (SELECT COUNT(*) FROM tache t 
            WHERE t.id_employe = e.id_employe 
            AND t.statut = 'en_cours') as taches_en_cours
    FROM employe_station e
    LEFT JOIN utilisateur u ON e.id_user = u.id_user
    WHERE $where_clause
    ORDER BY e.nom, e.prenom
");
$stmt->execute($params);
$employes = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Stats globales
$stmt = $pdo->prepare("
    SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN statut = 'actif' THEN 1 ELSE 0 END) as actifs,
        SUM(CASE WHEN statut = 'conge' THEN 1 ELSE 0 END) as en_conge,
        SUM(CASE WHEN statut = 'absent' THEN 1 ELSE 0 END) as absents,
        SUM(CASE WHEN statut = 'suspendu' THEN 1 ELSE 0 END) as suspendus
    FROM employe_station
    WHERE id_station = ?
");
$stmt->execute([$id_station]);
$stats = $stmt->fetch(PDO::FETCH_ASSOC);

// Liste postes uniques
$stmt = $pdo->prepare("
    SELECT DISTINCT poste 
    FROM employe_station 
    WHERE id_station = ? 
    ORDER BY poste
");
$stmt->execute([$id_station]);
$postes = $stmt->fetchAll(PDO::FETCH_COLUMN);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion Employés - Gérant</title>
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
            background: linear-gradient(135deg, var(--primary), #7C3AED);
            color: white;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(37, 99, 235, 0.4);
        }

        .btn-secondary {
            background: white;
            color: var(--primary);
            border: 2px solid var(--primary);
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: white;
            border-radius: 12px;
            padding: 20px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            border-left: 4px solid;
        }

        .stat-card.primary { border-left-color: var(--primary); }
        .stat-card.success { border-left-color: var(--success); }
        .stat-card.warning { border-left-color: var(--warning); }
        .stat-card.danger { border-left-color: var(--danger); }

        .stat-value {
            font-size: 32px;
            font-weight: 800;
            color: var(--dark);
            margin-bottom: 5px;
        }

        .stat-label {
            font-size: 13px;
            color: #64748B;
        }

        .filters-bar {
            background: white;
            border-radius: 12px;
            padding: 15px 20px;
            margin-bottom: 30px;
            display: flex;
            gap: 15px;
            align-items: center;
            flex-wrap: wrap;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }

        .filter-label {
            font-weight: 600;
            color: var(--dark);
        }

        .filter-btn {
            padding: 8px 20px;
            border-radius: 8px;
            border: 2px solid #E2E8F0;
            background: white;
            color: #64748B;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .filter-btn:hover {
            border-color: var(--primary);
            color: var(--primary);
        }

        .filter-btn.active {
            background: var(--primary);
            color: white;
            border-color: var(--primary);
        }

        .form-control {
            padding: 8px 15px;
            border: 2px solid #E2E8F0;
            border-radius: 8px;
            font-size: 14px;
            font-family: inherit;
        }

        .employes-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
            gap: 20px;
        }

        .employe-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            transition: all 0.3s;
            border-left: 5px solid;
        }

        .employe-card.actif { border-left-color: var(--success); }
        .employe-card.conge { border-left-color: var(--warning); }
        .employe-card.absent { border-left-color: var(--danger); }
        .employe-card.suspendu { border-left-color: #94A3B8; }

        .employe-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 20px rgba(0,0,0,0.15);
        }

        .employe-header {
            display: flex;
            gap: 15px;
            margin-bottom: 20px;
        }

        .employe-avatar {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--primary), #7C3AED);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 24px;
            font-weight: 700;
            flex-shrink: 0;
        }

        .employe-info {
            flex: 1;
        }

        .employe-name {
            font-size: 18px;
            font-weight: 700;
            color: var(--dark);
            margin-bottom: 5px;
        }

        .employe-poste {
            font-size: 14px;
            color: #64748B;
            margin-bottom: 5px;
        }

        .employe-badge {
            display: inline-block;
            font-size: 11px;
            padding: 4px 10px;
            border-radius: 12px;
            font-weight: 700;
        }

        .badge {
            padding: 6px 14px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 700;
            display: inline-flex;
            align-items: center;
            gap: 5px;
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

        .badge.suspendu {
            background: rgba(148, 163, 184, 0.1);
            color: #64748B;
        }

        .employe-stats {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 10px;
            margin: 15px 0;
            padding: 15px;
            background: var(--light);
            border-radius: 10px;
        }

        .stat-item {
            text-align: center;
        }

        .stat-item-value {
            font-size: 20px;
            font-weight: 700;
            color: var(--dark);
        }

        .stat-item-label {
            font-size: 11px;
            color: #64748B;
            margin-top: 3px;
        }

        .employe-actions {
            display: flex;
            gap: 8px;
            margin-top: 15px;
        }

        .btn-sm {
            padding: 8px 16px;
            font-size: 13px;
        }

        .btn-outline {
            background: white;
            color: var(--primary);
            border: 2px solid var(--primary);
        }

        .btn-outline:hover {
            background: var(--primary);
            color: white;
        }

        .empty-state {
            text-align: center;
            padding: 80px 20px;
            background: white;
            border-radius: 15px;
            color: #94A3B8;
        }

        .empty-state i {
            font-size: 80px;
            margin-bottom: 20px;
            opacity: 0.3;
        }

        @media (max-width: 768px) {
            .header {
                flex-direction: column;
                gap: 15px;
            }

            .employes-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Header -->
        <div class="header">
            <div class="page-title">
                <h1>
                    <i class="fas fa-users"></i>
                    Gestion des Employés
                </h1>
            </div>
            <div class="header-actions">
                <a href="index.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i>
                    Dashboard
                </a>
                <a href="ajouter_employe.php" class="btn btn-primary">
                    <i class="fas fa-user-plus"></i>
                    Ajouter Employé
                </a>
            </div>
        </div>

        <!-- Stats -->
        <div class="stats-grid">
            <div class="stat-card primary">
                <div class="stat-value"><?= $stats['total'] ?></div>
                <div class="stat-label">
                    <i class="fas fa-users"></i> Total Employés
                </div>
            </div>

            <div class="stat-card success">
                <div class="stat-value"><?= $stats['actifs'] ?></div>
                <div class="stat-label">
                    <i class="fas fa-check-circle"></i> Actifs
                </div>
            </div>

            <div class="stat-card warning">
                <div class="stat-value"><?= $stats['en_conge'] ?></div>
                <div class="stat-label">
                    <i class="fas fa-umbrella-beach"></i> En Congé
                </div>
            </div>

            <div class="stat-card danger">
                <div class="stat-value"><?= $stats['absents'] ?></div>
                <div class="stat-label">
                    <i class="fas fa-user-times"></i> Absents
                </div>
            </div>
        </div>

        <!-- Filters -->
        <div class="filters-bar">
            <span class="filter-label">
                <i class="fas fa-filter"></i> Filtres:
            </span>
            
            <div style="display: flex; gap: 10px; align-items: center;">
                <span style="font-size: 13px; color: #64748B;">Statut:</span>
                <a href="employes.php" class="filter-btn <?= !$statut_filtre ? 'active' : '' ?>">
                    Tous
                </a>
                <a href="?statut=actif" class="filter-btn <?= $statut_filtre == 'actif' ? 'active' : '' ?>">
                    <i class="fas fa-check-circle"></i> Actifs
                </a>
                <a href="?statut=conge" class="filter-btn <?= $statut_filtre == 'conge' ? 'active' : '' ?>">
                    <i class="fas fa-umbrella-beach"></i> Congé
                </a>
                <a href="?statut=absent" class="filter-btn <?= $statut_filtre == 'absent' ? 'active' : '' ?>">
                    <i class="fas fa-user-times"></i> Absents
                </a>
            </div>

            <?php if (!empty($postes)): ?>
                <div style="display: flex; gap: 10px; align-items: center; margin-left: auto;">
                    <span style="font-size: 13px; color: #64748B;">Poste:</span>
                    <select class="form-control" onchange="location.href='?poste=' + this.value + '<?= $statut_filtre ? '&statut=' . $statut_filtre : '' ?>'">
                        <option value="">Tous les postes</option>
                        <?php foreach ($postes as $poste): ?>
                            <option value="<?= htmlspecialchars($poste) ?>" <?= $poste_filtre == $poste ? 'selected' : '' ?>>
                                <?= htmlspecialchars($poste) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            <?php endif; ?>
        </div>

        <!-- Employés Grid -->
        <div class="employes-grid">
            <?php if (empty($employes)): ?>
                <div class="empty-state" style="grid-column: 1 / -1;">
                    <i class="fas fa-users"></i>
                    <h3 style="color: #64748B; margin-bottom: 10px;">Aucun employé trouvé</h3>
                    <p>Aucun employé ne correspond aux critères sélectionnés.</p>
                    <a href="ajouter_employe.php" class="btn btn-primary" style="margin-top: 20px;">
                        <i class="fas fa-user-plus"></i>
                        Ajouter Premier Employé
                    </a>
                </div>
            <?php else: ?>
                <?php foreach ($employes as $emp): ?>
                    <div class="employe-card <?= $emp['statut'] ?>">
                        <div class="employe-header">
                            <div class="employe-avatar">
                                <?= strtoupper(substr($emp['prenom'], 0, 1) . substr($emp['nom'], 0, 1)) ?>
                            </div>
                            <div class="employe-info">
                                <div class="employe-name">
                                    <?= htmlspecialchars($emp['prenom'] . ' ' . $emp['nom']) ?>
                                </div>
                                <div class="employe-poste">
                                    <i class="fas fa-briefcase"></i>
                                    <?= htmlspecialchars($emp['poste']) ?>
                                </div>
                                <span class="badge <?= $emp['statut'] ?>">
                                    <?php if ($emp['statut'] == 'actif'): ?>
                                        <i class="fas fa-check-circle"></i> Actif
                                    <?php elseif ($emp['statut'] == 'conge'): ?>
                                        <i class="fas fa-umbrella-beach"></i> En Congé
                                    <?php elseif ($emp['statut'] == 'absent'): ?>
                                        <i class="fas fa-user-times"></i> Absent
                                    <?php else: ?>
                                        <i class="fas fa-ban"></i> Suspendu
                                    <?php endif; ?>
                                </span>
                            </div>
                        </div>

                        <div class="employe-stats">
                            <div class="stat-item">
                                <div class="stat-item-value"><?= $emp['presences_mois'] ?></div>
                                <div class="stat-item-label">Présences/mois</div>
                            </div>
                            <div class="stat-item">
                                <div class="stat-item-value"><?= $emp['taches_en_cours'] ?></div>
                                <div class="stat-item-label">Tâches actives</div>
                            </div>
                            <div class="stat-item">
                                <div class="stat-item-value">
                                    <?= $emp['numero_badge'] ?? '-' ?>
                                </div>
                                <div class="stat-item-label">Badge</div>
                            </div>
                        </div>

                        <div style="font-size: 13px; color: #64748B; margin-bottom: 15px;">
                            <i class="fas fa-calendar"></i>
                            Embauché le <?= date('d/m/Y', strtotime($emp['date_embauche'])) ?>
                            <?php if ($emp['email']): ?>
                                <br>
                                <i class="fas fa-envelope"></i>
                                <?= htmlspecialchars($emp['email']) ?>
                            <?php endif; ?>
                            <?php if ($emp['telephone']): ?>
                                <br>
                                <i class="fas fa-phone"></i>
                                <?= htmlspecialchars($emp['telephone']) ?>
                            <?php endif; ?>
                        </div>

                        <div class="employe-actions">
                            <a href="employe_detail.php?id=<?= $emp['id_employe'] ?>" class="btn btn-primary btn-sm" style="flex: 1;">
                                <i class="fas fa-eye"></i>
                                Détails
                            </a>
                            <a href="planning.php?employe=<?= $emp['id_employe'] ?>" class="btn btn-outline btn-sm">
                                <i class="fas fa-calendar"></i>
                                Planning
                            </a>
                            <a href="taches.php?employe=<?= $emp['id_employe'] ?>" class="btn btn-outline btn-sm">
                                <i class="fas fa-tasks"></i>
                                Tâches
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
