<?php
session_start();

// Vérification de l'authentification et du rôle client
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'client') {
    header('Location: ../login.php');
    exit();
}

// Inclusion des fichiers de configuration
require_once '../config/database.php';
require_once '../includes/functions.php';
require_once 'includes/functions_client.php';

// Récupérer les informations du client
$stmt = $pdo->prepare("SELECT prenom, nom, email FROM utilisateur WHERE id_user = ?");
$stmt->execute([$_SESSION['user_id']]);
$client = $stmt->fetch(PDO::FETCH_ASSOC);

// Filtres
$filterEntreprise = $_GET['entreprise'] ?? '';
$filterCarburant = $_GET['carburant'] ?? '';
$sortBy = $_GET['sort'] ?? 'nom';

// Récupérer toutes les stations avec notes
$query = "
    SELECT 
        s.*,
        e.nom_entreprise,
        AVG(a.note) as note_moyenne,
        COUNT(DISTINCT a.id_avis) as nb_avis,
        MIN(p.prix) as prix_min
    FROM station s
    LEFT JOIN entreprise e ON s.id_entreprise = e.id_entreprise
    LEFT JOIN avis a ON s.id_station = a.id_station
    LEFT JOIN prix p ON s.id_station = p.id_station
    WHERE 1=1
";

$params = [];

if ($filterEntreprise) {
    $query .= " AND s.id_entreprise = ?";
    $params[] = $filterEntreprise;
}

if ($filterCarburant) {
    $query .= " AND EXISTS (
        SELECT 1 FROM tank t 
        WHERE t.id_station = s.id_station 
        AND t.id_carburant = ?
    )";
    $params[] = $filterCarburant;
}

$query .= " GROUP BY s.id_station";

// Tri
switch ($sortBy) {
    case 'note':
        $query .= " ORDER BY note_moyenne DESC";
        break;
    case 'prix':
        $query .= " ORDER BY prix_min ASC";
        break;
    case 'avis':
        $query .= " ORDER BY nb_avis DESC";
        break;
    default:
        $query .= " ORDER BY s.nom_station ASC";
}

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$stations = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Récupérer les listes pour les filtres
$carburants = $pdo->query("SELECT * FROM carburant ORDER BY nom_carburant")->fetchAll(PDO::FETCH_ASSOC);
$entreprises = $pdo->query("SELECT * FROM entreprise ORDER BY nom_entreprise")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Toutes les Stations - StationAdmin</title>
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Styles -->
    <link rel="stylesheet" href="assets/css/client_style.css">
    
    <style>
        .filter-section {
            background-color: var(--card-bg);
            padding: 20px;
            border-radius: 15px;
            box-shadow: var(--shadow);
            margin-bottom: 30px;
        }

        .filter-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            align-items: end;
        }

        .filter-group {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .filter-group label {
            font-weight: 600;
            color: var(--text-primary);
            font-size: 14px;
        }

        .filter-group select {
            padding: 12px;
            border: 1px solid var(--border-color);
            border-radius: 10px;
            background-color: var(--light);
            color: var(--text-primary);
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .filter-group select:focus {
            outline: none;
            border-color: var(--primary);
        }

        .btn-filter {
            padding: 12px 24px;
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            color: white;
            border: none;
            border-radius: 10px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .btn-filter:hover {
            box-shadow: 0 5px 20px rgba(74, 144, 226, 0.4);
            transform: translateY(-2px);
        }

        .results-header {
            background-color: var(--card-bg);
            padding: 20px;
            border-radius: 15px;
            box-shadow: var(--shadow);
            margin-bottom: 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
        }

        .results-count {
            font-size: 18px;
            font-weight: 700;
            color: var(--text-primary);
        }

        .view-options {
            display: flex;
            gap: 10px;
        }

        .view-btn {
            padding: 10px 15px;
            background-color: var(--light);
            border: 1px solid var(--border-color);
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.3s ease;
            color: var(--text-secondary);
        }

        .view-btn.active {
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            color: white;
            border-color: transparent;
        }

        .stations-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
            gap: 25px;
        }

        .station-card {
            background-color: var(--card-bg);
            border-radius: 15px;
            padding: 25px;
            box-shadow: var(--shadow);
            transition: all 0.3s ease;
            border-left: 4px solid var(--primary);
            position: relative;
        }

        .station-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-lg);
        }

        .favorite-btn {
            position: absolute;
            top: 20px;
            right: 20px;
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background-color: var(--light);
            border: 1px solid var(--border-color);
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.3s ease;
            color: var(--text-secondary);
        }

        .favorite-btn:hover,
        .favorite-btn.active {
            background-color: var(--danger);
            color: white;
            border-color: var(--danger);
            transform: scale(1.1);
        }

        .station-header {
            display: flex;
            align-items: start;
            gap: 15px;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid var(--border-color);
        }

        .station-icon {
            width: 60px;
            height: 60px;
            border-radius: 15px;
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 28px;
            flex-shrink: 0;
        }

        .station-info {
            flex: 1;
        }

        .station-name {
            font-size: 20px;
            font-weight: 700;
            color: var(--text-primary);
            margin-bottom: 5px;
        }

        .station-company {
            font-size: 14px;
            color: var(--text-secondary);
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .station-rating {
            display: flex;
            align-items: center;
            gap: 8px;
            margin-top: 8px;
        }

        .stars {
            display: flex;
            gap: 2px;
            color: var(--warning);
        }

        .rating-value {
            font-weight: 700;
            color: var(--text-primary);
        }

        .rating-count {
            font-size: 13px;
            color: var(--text-secondary);
        }

        .station-details {
            display: flex;
            flex-direction: column;
            gap: 10px;
            margin-bottom: 20px;
        }

        .detail-item {
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 14px;
            color: var(--text-secondary);
        }

        .detail-item i {
            color: var(--primary);
            width: 20px;
        }

        .price-tag {
            background: linear-gradient(135deg, var(--success), #38A169);
            color: white;
            padding: 6px 12px;
            border-radius: 20px;
            font-weight: 700;
            font-size: 14px;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }

        .station-actions {
            display: flex;
            gap: 10px;
        }

        .btn-view {
            flex: 1;
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            color: white;
            border: none;
            padding: 12px;
            border-radius: 10px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }

        .btn-view:hover {
            box-shadow: 0 5px 20px rgba(74, 144, 226, 0.4);
            transform: translateY(-2px);
        }

        .btn-directions {
            background-color: var(--light);
            border: 1px solid var(--border-color);
            padding: 12px 16px;
            border-radius: 10px;
            cursor: pointer;
            transition: all 0.3s ease;
            color: var(--text-secondary);
        }

        .btn-directions:hover {
            background-color: var(--info);
            color: white;
            border-color: var(--info);
        }
    </style>
</head>
<body>
    <!-- Header -->
    <?php include 'includes/header.php'; ?>
    
    <!-- Navigation -->
    <?php include 'includes/nav.php'; ?>
    
    <!-- Main Content -->
    <main class="main-content">
        <div class="container">
            <!-- Page Header -->
            <div class="welcome-banner" style="margin-bottom: 30px;">
                <div class="welcome-content">
                    <h1><i class="fas fa-gas-pump"></i> Toutes les Stations</h1>
                    <p>Découvrez toutes les stations-service disponibles</p>
                </div>
                <div class="welcome-illustration">
                    <div class="animated-icon"><i class="fas fa-map-marked-alt"></i></div>
                </div>
            </div>

            <!-- Filters -->
            <div class="filter-section">
                <form method="GET" action="">
                    <div class="filter-grid">
                        <div class="filter-group">
                            <label><i class="fas fa-building"></i> Entreprise</label>
                            <select name="entreprise">
                                <option value="">Toutes les entreprises</option>
                                <?php foreach ($entreprises as $e): ?>
                                    <option value="<?= $e['id_entreprise'] ?>" <?= $filterEntreprise == $e['id_entreprise'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($e['nom_entreprise']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="filter-group">
                            <label><i class="fas fa-oil-can"></i> Carburant</label>
                            <select name="carburant">
                                <option value="">Tous les carburants</option>
                                <?php foreach ($carburants as $c): ?>
                                    <option value="<?= $c['id_carburant'] ?>" <?= $filterCarburant == $c['id_carburant'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($c['nom_carburant']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="filter-group">
                            <label><i class="fas fa-sort"></i> Trier par</label>
                            <select name="sort">
                                <option value="nom" <?= $sortBy == 'nom' ? 'selected' : '' ?>>Nom (A-Z)</option>
                                <option value="note" <?= $sortBy == 'note' ? 'selected' : '' ?>>Meilleure note</option>
                                <option value="prix" <?= $sortBy == 'prix' ? 'selected' : '' ?>>Prix (croissant)</option>
                                <option value="avis" <?= $sortBy == 'avis' ? 'selected' : '' ?>>Plus d'avis</option>
                            </select>
                        </div>

                        <button type="submit" class="btn-filter">
                            <i class="fas fa-filter"></i> Filtrer
                        </button>
                    </div>
                </form>
            </div>

            <!-- Results Header -->
            <div class="results-header">
                <div class="results-count">
                    <i class="fas fa-check-circle" style="color: var(--success);"></i>
                    <?= count($stations) ?> station<?= count($stations) > 1 ? 's' : '' ?> trouvée<?= count($stations) > 1 ? 's' : '' ?>
                </div>
                <div class="view-options">
                    <button class="view-btn active">
                        <i class="fas fa-th"></i> Grille
                    </button>
                    <button class="view-btn">
                        <i class="fas fa-list"></i> Liste
                    </button>
                </div>
            </div>

            <!-- Stations Grid -->
            <div class="stations-grid">
                <?php foreach ($stations as $station): ?>
                    <div class="station-card">
                        <button class="favorite-btn" onclick="toggleFavoris(<?= $station['id_station'] ?>)" title="Ajouter aux favoris">
                            <i class="fas fa-heart"></i>
                        </button>

                        <div class="station-header">
                            <div class="station-icon">
                                <i class="fas fa-gas-pump"></i>
                            </div>
                            <div class="station-info">
                                <div class="station-name"><?= htmlspecialchars($station['nom_station']) ?></div>
                                <div class="station-company">
                                    <i class="fas fa-building"></i>
                                    <?= htmlspecialchars($station['nom_entreprise'] ?? 'N/A') ?>
                                </div>
                                <?php if ($station['nb_avis'] > 0): ?>
                                    <div class="station-rating">
                                        <div class="stars">
                                            <?php 
                                            $note = round($station['note_moyenne']);
                                            for ($i = 1; $i <= 5; $i++): 
                                            ?>
                                                <i class="fas fa-star <?= $i <= $note ? '' : 'far' ?>"></i>
                                            <?php endfor; ?>
                                        </div>
                                        <span class="rating-value"><?= number_format($station['note_moyenne'], 1) ?></span>
                                        <span class="rating-count">(<?= $station['nb_avis'] ?>)</span>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="station-details">
                            <?php if ($station['prix_min']): ?>
                                <div class="detail-item">
                                    <span class="price-tag">
                                        <i class="fas fa-tag"></i>
                                        À partir de <?= number_format($station['prix_min'], 2) ?> MRU
                                    </span>
                                </div>
                            <?php endif; ?>
                            
                            <div class="detail-item">
                                <i class="fas fa-map-marker-alt"></i>
                                <span><?= $station['localisation'] ? 'Localisation disponible' : 'Aucune localisation' ?></span>
                            </div>

                            <div class="detail-item">
                                <i class="fas fa-comment"></i>
                                <span><?= $station['nb_avis'] ?> avis client<?= $station['nb_avis'] > 1 ? 's' : '' ?></span>
                            </div>
                        </div>

                        <div class="station-actions">
                            <a href="station_detail.php?id=<?= $station['id_station'] ?>" class="btn-view">
                                <i class="fas fa-eye"></i>
                                Voir les détails
                            </a>
                            <button class="btn-directions" title="Itinéraire">
                                <i class="fas fa-directions"></i>
                            </button>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </main>

    <!-- Footer -->
    <?php include 'includes/footer.php'; ?>

    <!-- Scripts -->
    <script src="assets/js/client_app.js"></script>
    <script>
        // Charger l'état des favoris
        document.addEventListener('DOMContentLoaded', () => {
            const favoris = JSON.parse(localStorage.getItem('favoris') || '[]');
            
            document.querySelectorAll('.favorite-btn').forEach(btn => {
                const stationId = btn.getAttribute('onclick').match(/\d+/)[0];
                if (favoris.includes(parseInt(stationId))) {
                    btn.classList.add('active');
                }
            });
        });

        // Override toggleFavoris to update UI
        const originalToggleFavoris = window.toggleFavoris;
        window.toggleFavoris = function(stationId) {
            const isFavorite = originalToggleFavoris(stationId);
            const btn = document.querySelector(`[onclick="toggleFavoris(${stationId})"]`);
            
            if (btn) {
                if (isFavorite) {
                    btn.classList.add('active');
                } else {
                    btn.classList.remove('active');
                }
            }
            
            return isFavorite;
        };
    </script>
</body>
</html>
