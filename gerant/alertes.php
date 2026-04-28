<?php
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'gerant') {
    header('Location: ../login.php');
    exit();
}

require_once __DIR__ . '/../config/database.php';

$id_station = $_SESSION['station_id'] ?? null;
$message = '';
$messageType = '';

// Récupérer messages de session
if (isset($_SESSION['alert_success'])) {
    $message = $_SESSION['alert_success'];
    $messageType = 'success';
    unset($_SESSION['alert_success']);
} elseif (isset($_SESSION['alert_error'])) {
    $message = $_SESSION['alert_error'];
    $messageType = 'error';
    unset($_SESSION['alert_error']);
}

// Actions sur les alertes
if (isset($_GET['action']) && isset($_GET['id'])) {
    $id_alerte = $_GET['id'];
    $action = $_GET['action'];

    try {
        if ($action === 'resoudre') {
            $stmt = $pdo->prepare("
                UPDATE alerte_cuve 
                SET statut = 'resolue',
                    date_resolution = NOW(),
                    resolu_par = ?
                WHERE id_alerte = ?
            ");
            $stmt->execute([$_SESSION['user_id'], $id_alerte]);
            $_SESSION['alert_success'] = "Alerte marquée comme résolue";
        } elseif ($action === 'ignorer') {
            $stmt = $pdo->prepare("
                UPDATE alerte_cuve 
                SET statut = 'ignoree',
                    date_resolution = NOW(),
                    resolu_par = ?
                WHERE id_alerte = ?
            ");
            $stmt->execute([$_SESSION['user_id'], $id_alerte]);
            $_SESSION['alert_success'] = "Alerte ignorée";
        }
    } catch (Exception $e) {
        $_SESSION['alert_error'] = "Erreur : " . $e->getMessage();
    }

    header("Location: alertes.php");
    exit();
}

// Filtres
$statut_filtre = $_GET['statut'] ?? 'active';
$severite_filtre = $_GET['severite'] ?? '';

// Construction requête
$where = ["c.id_station = ?"];
$params = [$id_station];

if ($statut_filtre) {
    $where[] = "ac.statut = ?";
    $params[] = $statut_filtre;
}

if ($severite_filtre) {
    $where[] = "ac.niveau_severite = ?";
    $params[] = $severite_filtre;
}

$where_clause = implode(' AND ', $where);

// Récupérer alertes
$stmt = $pdo->prepare("
    SELECT ac.*, 
           c.nom_cuve, 
           c.niveau_actuel,
           c.capacite_max,
           car.nom_carburant,
           u.prenom as resolu_prenom, 
           u.nom as resolu_nom
    FROM alerte_cuve ac
    JOIN cuve c ON ac.id_cuve = c.id_cuve
    JOIN carburant car ON c.id_carburant = car.id_carburant
    LEFT JOIN utilisateur u ON ac.resolu_par = u.id_user
    WHERE $where_clause
    ORDER BY ac.date_alerte DESC
");
$stmt->execute($params);
$alertes = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Stats
$stmt = $pdo->prepare("
    SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN statut = 'active' THEN 1 ELSE 0 END) as actives,
        SUM(CASE WHEN statut = 'resolue' THEN 1 ELSE 0 END) as resolues,
        SUM(CASE WHEN niveau_severite = 'critical' AND statut = 'active' THEN 1 ELSE 0 END) as critiques
    FROM alerte_cuve ac
    JOIN cuve c ON ac.id_cuve = c.id_cuve
    WHERE c.id_station = ?
");
$stmt->execute([$id_station]);
$stats = $stmt->fetch(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Alertes Carburant - Gérant</title>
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
            --info: #3B82F6;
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

        .btn-sm {
            padding: 8px 16px;
            font-size: 13px;
        }

        .btn-success {
            background: var(--success);
            color: white;
        }

        .btn-danger {
            background: var(--danger);
            color: white;
        }

        .alert {
            padding: 15px 20px;
            border-radius: 12px;
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            gap: 12px;
            animation: slideDown 0.3s ease;
        }

        @keyframes slideDown {
            from { opacity: 0; transform: translateY(-20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .alert-success {
            background: #D1FAE5;
            color: #065F46;
            border: 1px solid #10B981;
        }

        .alert-error {
            background: #FEE2E2;
            color: #991B1B;
            border: 1px solid #EF4444;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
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
        .stat-card.danger { border-left-color: var(--danger); }
        .stat-card.warning { border-left-color: var(--warning); }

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

        .filters-card {
            background: white;
            border-radius: 15px;
            padding: 20px 25px;
            margin-bottom: 30px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            display: flex;
            gap: 15px;
            align-items: center;
            flex-wrap: wrap;
        }

        .filter-item {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .filter-item label {
            font-size: 14px;
            font-weight: 600;
            color: var(--dark);
        }

        .form-control {
            padding: 8px 15px;
            border: 2px solid #E2E8F0;
            border-radius: 8px;
            font-size: 14px;
        }

        .alertes-grid {
            display: grid;
            gap: 20px;
        }

        .alerte-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            border-left: 5px solid;
            transition: all 0.3s;
        }

        .alerte-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 15px rgba(0,0,0,0.15);
        }

        .alerte-card.critical { border-left-color: var(--danger); }
        .alerte-card.warning { border-left-color: var(--warning); }
        .alerte-card.info { border-left-color: var(--info); }

        .alerte-header {
            display: flex;
            justify-content: space-between;
            align-items: start;
            margin-bottom: 15px;
        }

        .alerte-type {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .alerte-icon {
            width: 45px;
            height: 45px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
        }

        .alerte-icon.critical {
            background: rgba(239, 68, 68, 0.1);
            color: var(--danger);
        }

        .alerte-icon.warning {
            background: rgba(245, 158, 11, 0.1);
            color: var(--warning);
        }

        .alerte-icon.info {
            background: rgba(59, 130, 246, 0.1);
            color: var(--info);
        }

        .alerte-title {
            font-size: 18px;
            font-weight: 700;
            color: var(--dark);
            margin-bottom: 5px;
        }

        .alerte-cuve {
            font-size: 14px;
            color: #64748B;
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

        .badge.critical {
            background: rgba(239, 68, 68, 0.1);
            color: var(--danger);
            animation: pulse 2s infinite;
        }

        @keyframes pulse {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.6; }
        }

        .badge.warning {
            background: rgba(245, 158, 11, 0.1);
            color: var(--warning);
        }

        .badge.info {
            background: rgba(59, 130, 246, 0.1);
            color: var(--info);
        }

        .badge.active {
            background: rgba(239, 68, 68, 0.1);
            color: var(--danger);
        }

        .badge.resolue {
            background: rgba(16, 185, 129, 0.1);
            color: var(--success);
        }

        .badge.ignoree {
            background: rgba(100, 116, 139, 0.1);
            color: #64748B;
        }

        .alerte-message {
            color: var(--dark);
            line-height: 1.6;
            margin: 15px 0;
            padding: 15px;
            background: var(--light);
            border-radius: 10px;
        }

        .alerte-meta {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 15px;
            margin: 15px 0;
        }

        .meta-item {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 13px;
            color: #64748B;
        }

        .meta-item i {
            color: var(--primary);
        }

        .alerte-actions {
            display: flex;
            gap: 10px;
            margin-top: 20px;
            padding-top: 20px;
            border-top: 1px solid #E2E8F0;
        }

        .resolution-info {
            background: rgba(16, 185, 129, 0.05);
            padding: 15px;
            border-radius: 10px;
            border-left: 3px solid var(--success);
            margin-top: 15px;
        }

        .resolution-info-title {
            font-weight: 600;
            color: var(--success);
            margin-bottom: 5px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .resolution-details {
            font-size: 13px;
            color: #64748B;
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
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }

            .alerte-meta {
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
                    <i class="fas fa-bell"></i>
                    Alertes Carburant
                </h1>
            </div>
            <a href="cuves.php" class="btn btn-secondary">
                <i class="fas fa-arrow-left"></i>
                Retour aux Cuves
            </a>
        </div>

        <!-- Messages -->
        <?php if ($message): ?>
            <div class="alert alert-<?= $messageType ?>">
                <i class="fas fa-<?= $messageType === 'success' ? 'check-circle' : 'exclamation-circle' ?>"></i>
                <span><?= htmlspecialchars($message) ?></span>
            </div>
        <?php endif; ?>

        <!-- Stats -->
        <div class="stats-grid">
            <div class="stat-card primary">
                <div class="stat-value"><?= $stats['total'] ?></div>
                <div class="stat-label">
                    <i class="fas fa-bell"></i> Total Alertes
                </div>
            </div>

            <div class="stat-card danger">
                <div class="stat-value"><?= $stats['actives'] ?></div>
                <div class="stat-label">
                    <i class="fas fa-exclamation-circle"></i> Alertes Actives
                </div>
            </div>

            <div class="stat-card warning">
                <div class="stat-value"><?= $stats['critiques'] ?></div>
                <div class="stat-label">
                    <i class="fas fa-fire"></i> Critiques
                </div>
            </div>

            <div class="stat-card success">
                <div class="stat-value"><?= $stats['resolues'] ?></div>
                <div class="stat-label">
                    <i class="fas fa-check-circle"></i> Résolues
                </div>
            </div>
        </div>

        <!-- Filters -->
        <div class="filters-card">
            <form method="GET" action="" style="display: flex; gap: 15px; flex-wrap: wrap; width: 100%;">
                <div class="filter-item">
                    <label>
                        <i class="fas fa-filter"></i> Statut:
                    </label>
                    <select name="statut" class="form-control" onchange="this.form.submit()">
                        <option value="">Tous</option>
                        <option value="active" <?= $statut_filtre == 'active' ? 'selected' : '' ?>>Actives</option>
                        <option value="resolue" <?= $statut_filtre == 'resolue' ? 'selected' : '' ?>>Résolues</option>
                        <option value="ignoree" <?= $statut_filtre == 'ignoree' ? 'selected' : '' ?>>Ignorées</option>
                    </select>
                </div>

                <div class="filter-item">
                    <label>
                        <i class="fas fa-exclamation-triangle"></i> Sévérité:
                    </label>
                    <select name="severite" class="form-control" onchange="this.form.submit()">
                        <option value="">Toutes</option>
                        <option value="critical" <?= $severite_filtre == 'critical' ? 'selected' : '' ?>>Critique</option>
                        <option value="warning" <?= $severite_filtre == 'warning' ? 'selected' : '' ?>>Attention</option>
                        <option value="info" <?= $severite_filtre == 'info' ? 'selected' : '' ?>>Info</option>
                    </select>
                </div>

                <?php if ($statut_filtre || $severite_filtre): ?>
                    <a href="alertes.php" class="btn btn-secondary btn-sm">
                        <i class="fas fa-times"></i>
                        Réinitialiser
                    </a>
                <?php endif; ?>
            </form>
        </div>

        <!-- Alertes -->
        <div class="alertes-grid">
            <?php if (empty($alertes)): ?>
                <div class="empty-state">
                    <i class="fas fa-check-circle"></i>
                    <h3 style="color: var(--success); margin-bottom: 10px;">Aucune alerte</h3>
                    <p>Tout est sous contrôle ! 🎉</p>
                </div>
            <?php else: ?>
                <?php foreach ($alertes as $alerte): ?>
                    <div class="alerte-card <?= $alerte['niveau_severite'] ?>">
                        <div class="alerte-header">
                            <div class="alerte-type">
                                <div class="alerte-icon <?= $alerte['niveau_severite'] ?>">
                                    <i class="fas fa-<?= $alerte['niveau_severite'] == 'critical' ? 'fire' : 'exclamation-triangle' ?>"></i>
                                </div>
                                <div>
                                    <div class="alerte-title">
                                        <?= htmlspecialchars($alerte['nom_cuve']) ?>
                                    </div>
                                    <div class="alerte-cuve">
                                        <i class="fas fa-gas-pump"></i>
                                        <?= htmlspecialchars($alerte['nom_carburant']) ?>
                                    </div>
                                </div>
                            </div>
                            <div style="display: flex; flex-direction: column; gap: 8px; align-items: flex-end;">
                                <span class="badge <?= $alerte['niveau_severite'] ?>">
                                    <?php
                                    $labels = [
                                        'critical' => 'CRITIQUE',
                                        'warning' => 'ATTENTION',
                                        'info' => 'INFO'
                                    ];
                                    echo $labels[$alerte['niveau_severite']] ?? 'INFO';
                                    ?>
                                </span>
                                <span class="badge <?= $alerte['statut'] ?>">
                                    <?php
                                    $statut_labels = [
                                        'active' => 'Active',
                                        'resolue' => 'Résolue',
                                        'ignoree' => 'Ignorée'
                                    ];
                                    echo $statut_labels[$alerte['statut']] ?? 'Active';
                                    ?>
                                </span>
                            </div>
                        </div>

                        <div class="alerte-message">
                            <i class="fas fa-info-circle"></i>
                            <?= htmlspecialchars($alerte['message']) ?>
                        </div>

                        <div class="alerte-meta">
                            <div class="meta-item">
                                <i class="fas fa-clock"></i>
                                <span><?= date('d/m/Y H:i', strtotime($alerte['date_alerte'])) ?></span>
                            </div>
                            <div class="meta-item">
                                <i class="fas fa-tint"></i>
                                <span>
                                    Niveau: <?= number_format($alerte['niveau_actuel'], 0, ',', ' ') ?> L 
                                    / <?= number_format($alerte['capacite_max'], 0, ',', ' ') ?> L
                                </span>
                            </div>
                        </div>

                        <?php if ($alerte['statut'] === 'active'): ?>
                            <div class="alerte-actions">
                                <a href="?action=resoudre&id=<?= $alerte['id_alerte'] ?>" 
                                   class="btn btn-success btn-sm"
                                   onclick="return confirm('Marquer cette alerte comme résolue ?')">
                                    <i class="fas fa-check"></i>
                                    Résoudre
                                </a>
                                <a href="?action=ignorer&id=<?= $alerte['id_alerte'] ?>" 
                                   class="btn btn-danger btn-sm"
                                   onclick="return confirm('Ignorer cette alerte ?')">
                                    <i class="fas fa-times"></i>
                                    Ignorer
                                </a>
                                <a href="cuve_detail.php?id=<?= $alerte['id_cuve'] ?>" 
                                   class="btn btn-secondary btn-sm">
                                    <i class="fas fa-eye"></i>
                                    Voir Cuve
                                </a>
                            </div>
                        <?php else: ?>
                            <div class="resolution-info">
                                <div class="resolution-info-title">
                                    <i class="fas fa-check-circle"></i>
                                    Alerte <?= $alerte['statut'] === 'resolue' ? 'résolue' : 'ignorée' ?>
                                </div>
                                <div class="resolution-details">
                                    <?php if ($alerte['resolu_prenom']): ?>
                                        Par <?= htmlspecialchars($alerte['resolu_prenom'] . ' ' . $alerte['resolu_nom']) ?>
                                        le <?= date('d/m/Y à H:i', strtotime($alerte['date_resolution'])) ?>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <script>
        // Auto-refresh toutes les 2 minutes pour les alertes actives
        <?php if ($statut_filtre === 'active' || !$statut_filtre): ?>
        setTimeout(() => {
            location.reload();
        }, 120000);
        <?php endif; ?>
    </script>
</body>
</html>
