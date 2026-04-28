<?php
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'gerant') {
    header('Location: ../login.php');
    exit();
}

require_once __DIR__ . '/../config/database.php';

$id_station = $_SESSION['station_id'] ?? null;

// Filtres
$cuve_filtre = $_GET['cuve'] ?? '';
$type_filtre = $_GET['type'] ?? '';
$date_debut = $_GET['date_debut'] ?? date('Y-m-d', strtotime('-30 days'));
$date_fin = $_GET['date_fin'] ?? date('Y-m-d');
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$per_page = 20;
$offset = ($page - 1) * $per_page;

// Construction requête avec filtres - CORRIGÉ : utilisation de cu au lieu de c
$where = ["cu.id_station = ?"];
$params = [$id_station];

if ($cuve_filtre) {
    $where[] = "mc.id_cuve = ?";
    $params[] = $cuve_filtre;
}

if ($type_filtre) {
    $where[] = "mc.type_mouvement = ?";
    $params[] = $type_filtre;
}

$where[] = "DATE(mc.date_mouvement) BETWEEN ? AND ?";
$params[] = $date_debut;
$params[] = $date_fin;

$where_clause = implode(' AND ', $where);

// Récupérer mouvements avec pagination - CORRIGÉ : utilisation de cu.id_station
$stmt = $pdo->prepare("
    SELECT mc.*, 
           cu.nom_cuve, 
           car.nom_carburant
    FROM mouvement_carburant mc
    JOIN cuve cu ON mc.id_cuve = cu.id_cuve
    JOIN carburant car ON cu.id_carburant = car.id_carburant
    WHERE $where_clause
    ORDER BY mc.date_mouvement DESC
    LIMIT $per_page OFFSET $offset
");
$stmt->execute($params);
$mouvements = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Compter total pour pagination - CORRIGÉ : utilisation de cu.id_station
$stmt = $pdo->prepare("
    SELECT COUNT(*) as total
    FROM mouvement_carburant mc
    JOIN cuve cu ON mc.id_cuve = cu.id_cuve
    WHERE $where_clause
");
$stmt->execute($params);
$total_mouvements = $stmt->fetch()['total'];
$total_pages = ceil($total_mouvements / $per_page);

// Stats période - CORRIGÉ : utilisation de cu.id_station
$stmt = $pdo->prepare("
    SELECT 
        IFNULL(SUM(CASE WHEN mc.type_mouvement = 'entree' THEN mc.quantite ELSE 0 END), 0) as total_entrees,
        IFNULL(SUM(CASE WHEN mc.type_mouvement = 'sortie' THEN mc.quantite ELSE 0 END), 0) as total_sorties,
        COUNT(CASE WHEN mc.type_mouvement = 'entree' THEN 1 END) as nb_entrees,
        COUNT(CASE WHEN mc.type_mouvement = 'sortie' THEN 1 END) as nb_sorties
    FROM mouvement_carburant mc
    JOIN cuve cu ON mc.id_cuve = cu.id_cuve
    WHERE $where_clause
");
$stmt->execute($params);
$stats = $stmt->fetch(PDO::FETCH_ASSOC);

// Liste des cuves pour filtre
$stmt = $pdo->prepare("
    SELECT c.id_cuve, c.nom_cuve, car.nom_carburant
    FROM cuve c
    JOIN carburant car ON c.id_carburant = car.id_carburant
    WHERE c.id_station = ?
    ORDER BY c.nom_cuve
");
$stmt->execute([$id_station]);
$cuves = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Historique Mouvements - Gérant</title>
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

        .btn-primary {
            background: linear-gradient(135deg, var(--primary), #7C3AED);
            color: white;
        }

        .btn-secondary {
            background: white;
            color: var(--primary);
            border: 2px solid var(--primary);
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

        .stat-card.entree { border-left-color: var(--success); }
        .stat-card.sortie { border-left-color: var(--danger); }
        .stat-card.primary { border-left-color: var(--primary); }

        .stat-value {
            font-size: 28px;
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
            padding: 25px;
            margin-bottom: 30px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }

        .filters-title {
            font-size: 18px;
            font-weight: 700;
            color: var(--dark);
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .filters-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
        }

        .form-group {
            display: flex;
            flex-direction: column;
        }

        .form-group label {
            font-size: 13px;
            font-weight: 600;
            color: var(--dark);
            margin-bottom: 8px;
        }

        .form-control {
            padding: 10px 15px;
            border: 2px solid #E2E8F0;
            border-radius: 8px;
            font-size: 14px;
            transition: all 0.3s;
        }

        .form-control:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.1);
        }

        .table-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        thead {
            background: var(--light);
        }

        th {
            padding: 15px;
            text-align: left;
            font-weight: 700;
            color: var(--dark);
            font-size: 13px;
            text-transform: uppercase;
        }

        td {
            padding: 15px;
            border-bottom: 1px solid #E2E8F0;
            color: #64748B;
        }

        tbody tr:hover {
            background: var(--light);
        }

        .badge {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 700;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }

        .badge.entree {
            background: rgba(16, 185, 129, 0.1);
            color: var(--success);
        }

        .badge.sortie {
            background: rgba(239, 68, 68, 0.1);
            color: var(--danger);
        }

        .quantity {
            font-size: 18px;
            font-weight: 700;
        }

        .quantity.entree {
            color: var(--success);
        }

        .quantity.sortie {
            color: var(--danger);
        }

        .pagination {
            display: flex;
            justify-content: center;
            gap: 10px;
            margin-top: 30px;
        }

        .pagination a {
            padding: 10px 15px;
            background: white;
            border-radius: 8px;
            text-decoration: none;
            color: var(--primary);
            font-weight: 600;
            transition: all 0.3s;
        }

        .pagination a:hover {
            background: var(--primary);
            color: white;
        }

        .pagination a.active {
            background: var(--primary);
            color: white;
        }

        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #94A3B8;
        }

        .empty-state i {
            font-size: 64px;
            margin-bottom: 20px;
            opacity: 0.3;
        }

        @media (max-width: 768px) {
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }

            .filters-grid {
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
                    <i class="fas fa-history"></i>
                    Historique des Mouvements
                </h1>
            </div>
            <a href="cuves.php" class="btn btn-secondary">
                <i class="fas fa-arrow-left"></i>
                Retour aux Cuves
            </a>
        </div>

        <!-- Stats -->
        <div class="stats-grid">
            <div class="stat-card entree">
                <div class="stat-value"><?= number_format($stats['total_entrees'], 0, ',', ' ') ?> L</div>
                <div class="stat-label">
                    <i class="fas fa-arrow-down"></i> Total Livraisons
                </div>
            </div>

            <div class="stat-card sortie">
                <div class="stat-value"><?= number_format($stats['total_sorties'], 0, ',', ' ') ?> L</div>
                <div class="stat-label">
                    <i class="fas fa-arrow-up"></i> Total Ventes
                </div>
            </div>

            <div class="stat-card primary">
                <div class="stat-value"><?= $stats['nb_entrees'] ?></div>
                <div class="stat-label">
                    <i class="fas fa-truck"></i> Nombre Livraisons
                </div>
            </div>

            <div class="stat-card primary">
                <div class="stat-value"><?= $stats['nb_sorties'] ?></div>
                <div class="stat-label">
                    <i class="fas fa-receipt"></i> Nombre Ventes
                </div>
            </div>
        </div>

        <!-- Filters -->
        <div class="filters-card">
            <div class="filters-title">
                <i class="fas fa-filter"></i>
                Filtres
            </div>
            <form method="GET" action="">
                <div class="filters-grid">
                    <div class="form-group">
                        <label>
                            <i class="fas fa-drum"></i> Cuve
                        </label>
                        <select name="cuve" class="form-control">
                            <option value="">Toutes les cuves</option>
                            <?php foreach ($cuves as $c): ?>
                                <option value="<?= $c['id_cuve'] ?>" <?= $cuve_filtre == $c['id_cuve'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($c['nom_cuve']) ?> (<?= htmlspecialchars($c['nom_carburant']) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label>
                            <i class="fas fa-exchange-alt"></i> Type
                        </label>
                        <select name="type" class="form-control">
                            <option value="">Tous les types</option>
                            <option value="entree" <?= $type_filtre == 'entree' ? 'selected' : '' ?>>Livraisons</option>
                            <option value="sortie" <?= $type_filtre == 'sortie' ? 'selected' : '' ?>>Ventes</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label>
                            <i class="fas fa-calendar"></i> Date Début
                        </label>
                        <input type="date" name="date_debut" value="<?= $date_debut ?>" class="form-control">
                    </div>

                    <div class="form-group">
                        <label>
                            <i class="fas fa-calendar"></i> Date Fin
                        </label>
                        <input type="date" name="date_fin" value="<?= $date_fin ?>" class="form-control">
                    </div>
                </div>

                <div style="display: flex; gap: 10px; margin-top: 20px;">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-search"></i>
                        Appliquer les Filtres
                    </button>
                    <a href="mouvements.php" class="btn btn-secondary">
                        <i class="fas fa-times"></i>
                        Réinitialiser
                    </a>
                </div>
            </form>
        </div>

        <!-- Table -->
        <div class="table-card">
            <?php if (empty($mouvements)): ?>
                <div class="empty-state">
                    <i class="fas fa-inbox"></i>
                    <h3 style="color: #64748B; margin-bottom: 10px;">Aucun mouvement trouvé</h3>
                    <p>Aucun mouvement ne correspond aux critères sélectionnés.</p>
                </div>
            <?php else: ?>
                <table>
                    <thead>
                        <tr>
                            <th>Date & Heure</th>
                            <th>Type</th>
                            <th>Cuve</th>
                            <th>Carburant</th>
                            <th>Quantité</th>
                            <th>Motif</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($mouvements as $mvt): ?>
                            <tr>
                                <td>
                                    <strong style="color: var(--dark);">
                                        <?= date('d/m/Y', strtotime($mvt['date_mouvement'])) ?>
                                    </strong>
                                    <br>
                                    <small style="color: #94A3B8;">
                                        <?= date('H:i', strtotime($mvt['date_mouvement'])) ?>
                                    </small>
                                </td>
                                <td>
                                    <span class="badge <?= $mvt['type_mouvement'] ?>">
                                        <?php if ($mvt['type_mouvement'] == 'entree'): ?>
                                            <i class="fas fa-arrow-down"></i> Livraison
                                        <?php else: ?>
                                            <i class="fas fa-arrow-up"></i> Vente
                                        <?php endif; ?>
                                    </span>
                                </td>
                                <td style="color: var(--dark); font-weight: 600;">
                                    <?= htmlspecialchars($mvt['nom_cuve']) ?>
                                </td>
                                <td>
                                    <i class="fas fa-gas-pump" style="color: var(--primary);"></i>
                                    <?= htmlspecialchars($mvt['nom_carburant']) ?>
                                </td>
                                <td>
                                    <span class="quantity <?= $mvt['type_mouvement'] ?>">
                                        <?= $mvt['type_mouvement'] == 'entree' ? '+' : '-' ?>
                                        <?= number_format($mvt['quantite'], 2, ',', ' ') ?> L
                                    </span>
                                </td>
                                <td>
                                    <?php if (!empty($mvt['motif'])): ?>
                                        <small><?= htmlspecialchars($mvt['motif']) ?></small>
                                    <?php else: ?>
                                        <span style="color: #94A3B8;">-</span>
                                    <?php endif; ?>
                                    <?php if (!empty($mvt['reference_livraison'])): ?>
                                        <br>
                                        <small style="color: #94A3B8;">
                                            Réf: <?= htmlspecialchars($mvt['reference_livraison']) ?>
                                        </small>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>

                <!-- Pagination -->
                <?php if ($total_pages > 1): ?>
                    <div class="pagination">
                        <?php if ($page > 1): ?>
                            <a href="?<?= http_build_query(array_merge($_GET, ['page' => $page - 1])) ?>">
                                <i class="fas fa-chevron-left"></i>
                            </a>
                        <?php endif; ?>

                        <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                            <?php if ($i == $page || ($i >= $page - 2 && $i <= $page + 2) || $i == 1 || $i == $total_pages): ?>
                                <a href="?<?= http_build_query(array_merge($_GET, ['page' => $i])) ?>" 
                                   class="<?= $i == $page ? 'active' : '' ?>">
                                    <?= $i ?>
                                </a>
                            <?php elseif ($i == $page - 3 || $i == $page + 3): ?>
                                <span style="padding: 10px;">...</span>
                            <?php endif; ?>
                        <?php endfor; ?>

                        <?php if ($page < $total_pages): ?>
                            <a href="?<?= http_build_query(array_merge($_GET, ['page' => $page + 1])) ?>">
                                <i class="fas fa-chevron-right"></i>
                            </a>
                        <?php endif; ?>
                    </div>

                    <div style="text-align: center; color: #64748B; font-size: 13px; margin-top: 15px;">
                        Page <?= $page ?> sur <?= $total_pages ?> 
                        (<?= $total_mouvements ?> mouvements au total)
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>