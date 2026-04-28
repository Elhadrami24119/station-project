<?php
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'gerant') {
    header('Location: ../login.php');
    exit();
}

require_once __DIR__ . '/../config/database.php';

$id_station = $_SESSION['station_id'] ?? null;

// Filtres
$statut_filtre = $_GET['statut'] ?? '';

// Construction requête
$where = ["p.id_station = ?"];
$params = [$id_station];

if ($statut_filtre) {
    $where[] = "p.statut = ?";
    $params[] = $statut_filtre;
}

$where_clause = implode(' AND ', $where);

// Récupérer pompes
$stmt = $pdo->prepare("
    SELECT p.*, 
           c.nom_cuve,
           car.nom_carburant,
           (SELECT SUM(quantite) FROM vente_pompe 
            WHERE id_pompe = p.id_pompe AND DATE(date_vente) = CURDATE()) as volume_jour,
           (SELECT SUM(montant_total) FROM vente_pompe 
            WHERE id_pompe = p.id_pompe AND DATE(date_vente) = CURDATE()) as ca_jour,
           DATEDIFF(p.prochaine_maintenance, CURDATE()) as jours_avant_maintenance
    FROM pompe p
    JOIN cuve c ON p.id_cuve = c.id_cuve
    JOIN carburant car ON c.id_carburant = car.id_carburant
    WHERE $where_clause
    ORDER BY p.numero_pompe
");
$stmt->execute($params);
$pompes = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Stats globales
$stmt = $pdo->prepare("
    SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN statut = 'active' THEN 1 ELSE 0 END) as actives,
        SUM(CASE WHEN statut = 'maintenance' THEN 1 ELSE 0 END) as maintenance,
        SUM(CASE WHEN statut = 'defectueuse' THEN 1 ELSE 0 END) as defectueuses,
        SUM(volume_total_distribue) as volume_total
    FROM pompe
    WHERE id_station = ?
");
$stmt->execute([$id_station]);
$stats = $stmt->fetch(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Supervision Pompes - Gérant</title>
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

        .pompes-grid {
            display: grid;
            gap: 20px;
        }

        .pompe-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            border-left: 5px solid;
            transition: all 0.3s;
        }

        .pompe-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 20px rgba(0,0,0,0.15);
        }

        .pompe-card.active { border-left-color: var(--success); }
        .pompe-card.maintenance { border-left-color: var(--warning); }
        .pompe-card.defectueuse { border-left-color: var(--danger); }
        .pompe-card.inactive { border-left-color: #94A3B8; }

        .pompe-header {
            display: flex;
            justify-content: space-between;
            align-items: start;
            margin-bottom: 20px;
        }

        .pompe-info h3 {
            font-size: 24px;
            color: var(--dark);
            margin-bottom: 8px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .pompe-details {
            font-size: 14px;
            color: #64748B;
            display: flex;
            flex-direction: column;
            gap: 5px;
        }

        .badge {
            padding: 6px 16px;
            border-radius: 20px;
            font-size: 13px;
            font-weight: 700;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }

        .badge.active {
            background: rgba(16, 185, 129, 0.1);
            color: var(--success);
        }

        .badge.maintenance {
            background: rgba(245, 158, 11, 0.1);
            color: var(--warning);
        }

        .badge.defectueuse {
            background: rgba(239, 68, 68, 0.1);
            color: var(--danger);
            animation: pulse 2s infinite;
        }

        .badge.inactive {
            background: rgba(148, 163, 184, 0.1);
            color: #64748B;
        }

        @keyframes pulse {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.6; }
        }

        .pompe-metrics {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 15px;
            margin: 20px 0;
        }

        .metric-item {
            background: var(--light);
            padding: 15px;
            border-radius: 10px;
            text-align: center;
        }

        .metric-value {
            font-size: 24px;
            font-weight: 700;
            color: var(--dark);
            margin-bottom: 5px;
        }

        .metric-label {
            font-size: 12px;
            color: #64748B;
        }

        .maintenance-alert {
            background: rgba(245, 158, 11, 0.1);
            border-left: 3px solid var(--warning);
            padding: 12px 15px;
            border-radius: 8px;
            margin: 15px 0;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .maintenance-alert i {
            color: var(--warning);
        }

        .maintenance-alert-text {
            font-size: 13px;
            color: #92400E;
            font-weight: 600;
        }

        .pompe-actions {
            display: flex;
            gap: 10px;
            margin-top: 20px;
            padding-top: 20px;
            border-top: 1px solid #E2E8F0;
        }

        .btn-primary {
            background: linear-gradient(135deg, var(--primary), #7C3AED);
            color: white;
        }

        .btn-sm {
            padding: 8px 16px;
            font-size: 13px;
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
            .pompe-metrics {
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
                    <i class="fas fa-gas-pump"></i>
                    Supervision des Pompes
                </h1>
            </div>
            <a href="index.php" class="btn btn-secondary">
                <i class="fas fa-arrow-left"></i>
                Dashboard
            </a>
        </div>

        <!-- Stats -->
        <div class="stats-grid">
            <div class="stat-card primary">
                <div class="stat-value"><?= $stats['total'] ?></div>
                <div class="stat-label">
                    <i class="fas fa-gas-pump"></i> Total Pompes
                </div>
            </div>

            <div class="stat-card success">
                <div class="stat-value"><?= $stats['actives'] ?></div>
                <div class="stat-label">
                    <i class="fas fa-check-circle"></i> Pompes Actives
                </div>
            </div>

            <div class="stat-card warning">
                <div class="stat-value"><?= $stats['maintenance'] ?></div>
                <div class="stat-label">
                    <i class="fas fa-wrench"></i> En Maintenance
                </div>
            </div>

            <div class="stat-card danger">
                <div class="stat-value"><?= $stats['defectueuses'] ?></div>
                <div class="stat-label">
                    <i class="fas fa-times-circle"></i> Défectueuses
                </div>
            </div>

            <div class="stat-card primary">
                <div class="stat-value"><?= number_format($stats['volume_total'], 0, ',', ' ') ?></div>
                <div class="stat-label">
                    <i class="fas fa-tint"></i> Volume Total (L)
                </div>
            </div>
        </div>

        <!-- Filters -->
        <div class="filters-bar">
            <span class="filter-label">
                <i class="fas fa-filter"></i> Filtrer:
            </span>
            <a href="pompes.php" class="filter-btn <?= !$statut_filtre ? 'active' : '' ?>">
                Toutes
            </a>
            <a href="?statut=active" class="filter-btn <?= $statut_filtre == 'active' ? 'active' : '' ?>">
                <i class="fas fa-check-circle"></i> Actives
            </a>
            <a href="?statut=maintenance" class="filter-btn <?= $statut_filtre == 'maintenance' ? 'active' : '' ?>">
                <i class="fas fa-wrench"></i> Maintenance
            </a>
            <a href="?statut=defectueuse" class="filter-btn <?= $statut_filtre == 'defectueuse' ? 'active' : '' ?>">
                <i class="fas fa-times-circle"></i> Défectueuses
            </a>
        </div>

        <!-- Pompes Grid -->
        <div class="pompes-grid">
            <?php if (empty($pompes)): ?>
                <div class="empty-state">
                    <i class="fas fa-gas-pump"></i>
                    <h3 style="color: #64748B; margin-bottom: 10px;">Aucune pompe trouvée</h3>
                    <p>Aucune pompe ne correspond aux critères sélectionnés.</p>
                </div>
            <?php else: ?>
                <?php foreach ($pompes as $pompe): ?>
                    <div class="pompe-card <?= $pompe['statut'] ?>">
                        <div class="pompe-header">
                            <div class="pompe-info">
                                <h3>
                                    <i class="fas fa-gas-pump"></i>
                                    <?= htmlspecialchars($pompe['numero_pompe']) ?>
                                </h3>
                                <div class="pompe-details">
                                    <span>
                                        <i class="fas fa-drum"></i>
                                        Cuve: <?= htmlspecialchars($pompe['nom_cuve']) ?>
                                    </span>
                                    <span>
                                        <i class="fas fa-fill-drip"></i>
                                        Carburant: <?= htmlspecialchars($pompe['nom_carburant']) ?>
                                    </span>
                                </div>
                            </div>
                            <div>
                                <span class="badge <?= $pompe['statut'] ?>">
                                    <?php if ($pompe['statut'] == 'active'): ?>
                                        <i class="fas fa-check-circle"></i> Active
                                    <?php elseif ($pompe['statut'] == 'maintenance'): ?>
                                        <i class="fas fa-wrench"></i> Maintenance
                                    <?php elseif ($pompe['statut'] == 'defectueuse'): ?>
                                        <i class="fas fa-times-circle"></i> Défectueuse
                                    <?php else: ?>
                                        <i class="fas fa-minus-circle"></i> Inactive
                                    <?php endif; ?>
                                </span>
                            </div>
                        </div>

                        <!-- Metrics -->
                        <div class="pompe-metrics">
                            <div class="metric-item">
                                <div class="metric-value">
                                    <?= number_format($pompe['volume_jour'] ?? 0, 0, ',', ' ') ?> L
                                </div>
                                <div class="metric-label">Volume Aujourd'hui</div>
                            </div>

                            <div class="metric-item">
                                <div class="metric-value">
                                    <?= number_format($pompe['ca_jour'] ?? 0, 0, ',', ' ') ?>
                                </div>
                                <div class="metric-label">CA Aujourd'hui (MRU)</div>
                            </div>

                            <div class="metric-item">
                                <div class="metric-value">
                                    <?= number_format($pompe['volume_total_distribue'], 0, ',', ' ') ?> L
                                </div>
                                <div class="metric-label">Volume Total</div>
                            </div>
                        </div>

                        <!-- Maintenance Alert -->
                        <?php if ($pompe['prochaine_maintenance'] && $pompe['jours_avant_maintenance'] <= 7 && $pompe['jours_avant_maintenance'] >= 0): ?>
                            <div class="maintenance-alert">
                                <i class="fas fa-exclamation-triangle"></i>
                                <div class="maintenance-alert-text">
                                    Maintenance prévue dans <?= $pompe['jours_avant_maintenance'] ?> jour(s)
                                    (<?= date('d/m/Y', strtotime($pompe['prochaine_maintenance'])) ?>)
                                </div>
                            </div>
                        <?php elseif ($pompe['jours_avant_maintenance'] < 0): ?>
                            <div class="maintenance-alert" style="border-left-color: var(--danger); background: rgba(239, 68, 68, 0.1);">
                                <i class="fas fa-exclamation-circle"></i>
                                <div class="maintenance-alert-text" style="color: #991B1B;">
                                    Maintenance en retard de <?= abs($pompe['jours_avant_maintenance']) ?> jour(s) !
                                </div>
                            </div>
                        <?php endif; ?>

                        <!-- Actions -->
                        <div class="pompe-actions">
                            <a href="pompe_detail.php?id=<?= $pompe['id_pompe'] ?>" class="btn btn-primary btn-sm">
                                <i class="fas fa-eye"></i>
                                Voir Détails
                            </a>
                            <a href="maintenance_pompes.php?pompe=<?= $pompe['id_pompe'] ?>" class="btn btn-secondary btn-sm">
                                <i class="fas fa-wrench"></i>
                                Maintenance
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <script>
        // Auto-refresh toutes les 3 minutes
        setTimeout(() => {
            location.reload();
        }, 180000);
    </script>
</body>
</html>