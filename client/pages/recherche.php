<?php
session_start();

// Vérification de l'authentification et du rôle client
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'client') {
    header('Location: ../../login.php');
    exit();
}

// Inclusion des fichiers de configuration
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../includes/functions_client.php';

// Récupérer les informations du client
$stmt = $pdo->prepare("SELECT prenom, nom, email FROM utilisateur WHERE id_user = ?");
$stmt->execute([$_SESSION['user_id']]);
$client = $stmt->fetch(PDO::FETCH_ASSOC);

// Traitement de la recherche
$results = [];
$searchPerformed = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $searchPerformed = true;
    
    $searchTerm = $_POST['search'] ?? '';
    $carburant = $_POST['carburant'] ?? '';
    $entreprise = $_POST['entreprise'] ?? '';
    $minNote = $_POST['min_note'] ?? 0;
    $prixMax = $_POST['prix_max'] ?? 9999;

    // Construire la requête
    $query = "
        SELECT DISTINCT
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

    // Filtre par terme de recherche
    if (!empty($searchTerm)) {
        $query .= " AND (s.nom_station LIKE ? OR e.nom_entreprise LIKE ?)";
        $searchPattern = '%' . $searchTerm . '%';
        $params[] = $searchPattern;
        $params[] = $searchPattern;
    }

    // Filtre par entreprise
    if (!empty($entreprise)) {
        $query .= " AND s.id_entreprise = ?";
        $params[] = $entreprise;
    }

    // Filtre par carburant
    if (!empty($carburant)) {
        $query .= " AND EXISTS (
            SELECT 1 FROM tank t 
            WHERE t.id_station = s.id_station 
            AND t.id_carburant = ?
        )";
        $params[] = $carburant;
    }

    $query .= " GROUP BY s.id_station";

    // Filtres HAVING (après GROUP BY) - CORRECTION ICI ✅
    $havingClauses = [];
    
    if ($minNote > 0) {
        $havingClauses[] = "AVG(a.note) >= ?";
        $params[] = $minNote;
    }
    
    if ($prixMax < 9999) {
        $havingClauses[] = "MIN(p.prix) <= ?";
        $params[] = $prixMax;
    }
    
    if (!empty($havingClauses)) {
        $query .= " HAVING " . implode(" AND ", $havingClauses);
    }

    $query .= " ORDER BY note_moyenne DESC, nb_avis DESC";

    try {
        $stmt = $pdo->prepare($query);
        $stmt->execute($params);
        $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Erreur recherche: " . $e->getMessage());
        $results = [];
    }
}

// Récupérer les carburants et entreprises pour les filtres
$carburants = getAllClientCarburants($pdo);
$entreprises = getAllClientEntreprises($pdo);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Recherche Avancée - StationAdmin</title>
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Leaflet -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    
    <!-- Styles -->
    <link rel="stylesheet" href="../assets/css/client_style.css">
    
    <style>
        .search-container {
            display: grid;
            grid-template-columns: 350px 1fr;
            gap: 30px;
            align-items: start;
        }

        .search-panel {
            background-color: var(--card-bg);
            padding: 25px;
            border-radius: 15px;
            box-shadow: var(--shadow);
            position: sticky;
            top: 160px;
        }

        .search-panel h3 {
            font-size: 20px;
            font-weight: 700;
            color: var(--text-primary);
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: var(--text-primary);
            font-size: 14px;
        }

        .form-control {
            width: 100%;
            padding: 12px 15px;
            border: 1px solid var(--border-color);
            border-radius: 10px;
            font-size: 14px;
            color: var(--text-primary);
            background-color: var(--light);
            transition: all 0.3s ease;
        }

        .form-control:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(74, 144, 226, 0.1);
        }

        .range-value {
            display: inline-block;
            margin-left: 10px;
            font-weight: 700;
            color: var(--primary);
        }

        .btn-search {
            width: 100%;
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            color: white;
            border: none;
            padding: 14px;
            border-radius: 10px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            font-size: 16px;
        }

        .btn-search:hover {
            box-shadow: 0 5px 20px rgba(74, 144, 226, 0.4);
            transform: translateY(-2px);
        }

        .btn-reset {
            width: 100%;
            background-color: var(--light);
            color: var(--text-primary);
            border: 1px solid var(--border-color);
            padding: 12px;
            border-radius: 10px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            margin-top: 10px;
        }

        .btn-reset:hover {
            background-color: var(--border-color);
        }

        .results-section {
            display: flex;
            flex-direction: column;
            gap: 20px;
        }

        .results-header {
            background-color: var(--card-bg);
            padding: 20px;
            border-radius: 15px;
            box-shadow: var(--shadow);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .results-count {
            font-size: 18px;
            font-weight: 700;
            color: var(--text-primary);
        }

        .view-toggle {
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

        .station-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 20px;
        }

        .station-list {
            display: flex;
            flex-direction: column;
            gap: 15px;
        }

        .station-card {
            background-color: var(--card-bg);
            border-radius: 15px;
            padding: 20px;
            box-shadow: var(--shadow);
            transition: all 0.3s ease;
            border-left: 4px solid var(--primary);
        }

        .station-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-lg);
        }

        .station-header {
            display: flex;
            justify-content: space-between;
            align-items: start;
            margin-bottom: 15px;
        }

        .station-title {
            font-size: 18px;
            font-weight: 700;
            color: var(--text-primary);
            margin-bottom: 5px;
        }

        .station-company {
            font-size: 14px;
            color: var(--text-secondary);
        }

        .station-rating {
            display: flex;
            align-items: center;
            gap: 5px;
            font-weight: 700;
            color: var(--warning);
        }

        .station-details {
            display: flex;
            flex-direction: column;
            gap: 10px;
            margin-bottom: 15px;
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

        .station-actions {
            display: flex;
            gap: 10px;
        }

        .btn-detail {
            flex: 1;
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            color: white;
            border: none;
            padding: 10px;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .btn-detail:hover {
            box-shadow: 0 4px 15px rgba(74, 144, 226, 0.4);
        }

        .btn-favorite {
            background-color: var(--light);
            border: 1px solid var(--border-color);
            padding: 10px 15px;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.3s ease;
            color: var(--text-secondary);
        }

        .btn-favorite:hover {
            background-color: var(--danger);
            color: white;
            border-color: var(--danger);
        }

        .empty-state {
            background-color: var(--card-bg);
            padding: 60px 20px;
            border-radius: 15px;
            box-shadow: var(--shadow);
            text-align: center;
        }

        .empty-state i {
            font-size: 64px;
            color: var(--border-color);
            margin-bottom: 20px;
        }

        .empty-state h3 {
            font-size: 24px;
            color: var(--text-primary);
            margin-bottom: 10px;
        }

        .empty-state p {
            color: var(--text-secondary);
            margin-bottom: 20px;
        }

        .map-view {
            background-color: var(--card-bg);
            border-radius: 15px;
            padding: 20px;
            box-shadow: var(--shadow);
        }

        #searchMap {
            height: 500px;
            border-radius: 12px;
        }

        @media (max-width: 1200px) {
            .search-container {
                grid-template-columns: 1fr;
            }

            .search-panel {
                position: relative;
                top: 0;
            }
        }
    </style>
</head>
<body>
    <!-- Header -->
    <?php include '../includes/header.php'; ?>
    
    <!-- Navigation -->
    <?php include '../includes/nav.php'; ?>
    
    <!-- Main Content -->
    <main class="main-content">
        <div class="container">
            <!-- Page Header -->
            <div class="welcome-banner" style="margin-bottom: 30px;">
                <div class="welcome-content">
                    <h1><i class="fas fa-search"></i> Recherche Avancée</h1>
                    <p>Trouvez la station idéale selon vos critères</p>
                </div>
                <div class="welcome-illustration">
                    <div class="animated-icon"><i class="fas fa-map-marked-alt"></i></div>
                </div>
            </div>

            <!-- Search Container -->
            <div class="search-container">
                <!-- Search Panel -->
                <div class="search-panel">
                    <h3><i class="fas fa-sliders-h"></i> Critères de recherche</h3>
                    
                    <form method="POST" action="">
                        <div class="form-group">
                            <label for="search">
                                <i class="fas fa-search"></i> Recherche
                            </label>
                            <input 
                                type="text" 
                                id="search" 
                                name="search" 
                                class="form-control" 
                                placeholder="Nom de station ou entreprise..."
                                value="<?= htmlspecialchars($_POST['search'] ?? '') ?>"
                            >
                        </div>

                        <div class="form-group">
                            <label for="entreprise">
                                <i class="fas fa-building"></i> Entreprise
                            </label>
                            <select id="entreprise" name="entreprise" class="form-control">
                                <option value="">Toutes les entreprises</option>
                                <?php foreach ($entreprises as $e): ?>
                                    <option value="<?= $e['id_entreprise'] ?>" 
                                        <?= (isset($_POST['entreprise']) && $_POST['entreprise'] == $e['id_entreprise']) ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($e['nom_entreprise']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="form-group">
                            <label for="carburant">
                                <i class="fas fa-oil-can"></i> Type de carburant
                            </label>
                            <select id="carburant" name="carburant" class="form-control">
                                <option value="">Tous les carburants</option>
                                <?php foreach ($carburants as $c): ?>
                                    <option value="<?= $c['id_carburant'] ?>"
                                        <?= (isset($_POST['carburant']) && $_POST['carburant'] == $c['id_carburant']) ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($c['nom_carburant']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="form-group">
                            <label for="min_note">
                                <i class="fas fa-star"></i> Note minimale
                                <span class="range-value" id="noteValue"><?= $_POST['min_note'] ?? 0 ?></span>
                            </label>
                            <input 
                                type="range" 
                                id="min_note" 
                                name="min_note" 
                                class="form-control" 
                                min="0" 
                                max="5" 
                                step="0.5" 
                                value="<?= $_POST['min_note'] ?? 0 ?>"
                                oninput="document.getElementById('noteValue').textContent = this.value"
                            >
                        </div>

                        <div class="form-group">
                            <label for="prix_max">
                                <i class="fas fa-dollar-sign"></i> Prix maximum (MRU)
                                <span class="range-value" id="prixValue"><?= $_POST['prix_max'] ?? 9999 ?></span>
                            </label>
                            <input 
                                type="number" 
                                id="prix_max" 
                                name="prix_max" 
                                class="form-control" 
                                min="0" 
                                step="0.01" 
                                value="<?= $_POST['prix_max'] ?? 9999 ?>"
                                oninput="document.getElementById('prixValue').textContent = this.value"
                            >
                        </div>

                        <button type="submit" class="btn-search">
                            <i class="fas fa-search"></i>
                            Rechercher
                        </button>

                        <button type="button" class="btn-reset" onclick="window.location.href='recherche.php'">
                            <i class="fas fa-redo"></i> Réinitialiser
                        </button>
                    </form>
                </div>

                <!-- Results Section -->
                <div class="results-section">
                    <?php if ($searchPerformed): ?>
                        <!-- Results Header -->
                        <div class="results-header">
                            <div class="results-count">
                                <i class="fas fa-check-circle" style="color: var(--success);"></i>
                                <?= count($results) ?> résultat<?= count($results) > 1 ? 's' : '' ?> trouvé<?= count($results) > 1 ? 's' : '' ?>
                            </div>
                            <div class="view-toggle">
                                <button class="view-btn active" onclick="showGrid()">
                                    <i class="fas fa-th"></i>
                                </button>
                                <button class="view-btn" onclick="showList()">
                                    <i class="fas fa-list"></i>
                                </button>
                                <button class="view-btn" onclick="showMap()">
                                    <i class="fas fa-map"></i>
                                </button>
                            </div>
                        </div>

                        <!-- Grid View -->
                        <div class="station-grid" id="gridView">
                            <?php if (empty($results)): ?>
                                <div class="empty-state" style="grid-column: 1/-1;">
                                    <i class="fas fa-search"></i>
                                    <h3>Aucun résultat</h3>
                                    <p>Essayez de modifier vos critères de recherche</p>
                                </div>
                            <?php else: ?>
                                <?php foreach ($results as $station): ?>
                                    <div class="station-card">
                                        <div class="station-header">
                                            <div>
                                                <div class="station-title">
                                                    <?= htmlspecialchars($station['nom_station']) ?>
                                                </div>
                                                <div class="station-company">
                                                    <?= htmlspecialchars($station['nom_entreprise']) ?>
                                                </div>
                                            </div>
                                            <?php if ($station['nb_avis'] > 0): ?>
                                                <div class="station-rating">
                                                    <i class="fas fa-star"></i>
                                                    <?= number_format($station['note_moyenne'], 1) ?>
                                                </div>
                                            <?php endif; ?>
                                        </div>

                                        <div class="station-details">
                                            <?php if ($station['prix_min']): ?>
                                                <div class="detail-item">
                                                    <i class="fas fa-dollar-sign"></i>
                                                    À partir de <?= number_format($station['prix_min'], 2) ?> MRU
                                                </div>
                                            <?php endif; ?>
                                            <div class="detail-item">
                                                <i class="fas fa-comment"></i>
                                                <?= $station['nb_avis'] ?> avis
                                            </div>
                                        </div>

                                        <div class="station-actions">
                                            <button class="btn-detail" onclick="window.location.href='../station_detail.php?id=<?= $station['id_station'] ?>'">
                                                Voir détails
                                            </button>
                                            <button class="btn-favorite" onclick="toggleFavoris(<?= $station['id_station'] ?>)">
                                                <i class="fas fa-heart"></i>
                                            </button>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>

                        <!-- Map View -->
                        <div class="map-view" id="mapView" style="display: none;">
                            <div id="searchMap"></div>
                        </div>
                    <?php else: ?>
                        <!-- Initial State -->
                        <div class="empty-state">
                            <i class="fas fa-search"></i>
                            <h3>Commencez votre recherche</h3>
                            <p>Utilisez les filtres pour trouver la station idéale</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </main>

    <!-- Footer -->
    <?php include '../includes/footer.php'; ?>

    <!-- Scripts -->
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script src="../assets/js/client_app.js"></script>
    <script>
        const resultsData = <?= json_encode($results) ?>;

        function showGrid() {
            document.getElementById('gridView').style.display = 'grid';
            document.getElementById('mapView').style.display = 'none';
            updateActiveButton(0);
        }

        function showList() {
            document.getElementById('gridView').style.display = 'flex';
            document.getElementById('mapView').style.display = 'none';
            updateActiveButton(1);
        }

        function showMap() {
            document.getElementById('gridView').style.display = 'none';
            document.getElementById('mapView').style.display = 'block';
            updateActiveButton(2);
            initSearchMap();
        }

        function updateActiveButton(index) {
            const buttons = document.querySelectorAll('.view-btn');
            buttons.forEach((btn, i) => {
                if (i === index) {
                    btn.classList.add('active');
                } else {
                    btn.classList.remove('active');
                }
            });
        }

        let searchMap;
        function initSearchMap() {
            if (searchMap) return;

            searchMap = L.map('searchMap').setView([18.0735, -15.9582], 12);

            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                attribution: '© OpenStreetMap contributors'
            }).addTo(searchMap);

            // Ajouter les marqueurs
            resultsData.forEach(station => {
                if (station.localisation) {
                    const coords = station.localisation.split(',');
                    if (coords.length === 2) {
                        const lat = parseFloat(coords[0].trim());
                        const lon = parseFloat(coords[1].trim());

                        if (!isNaN(lat) && !isNaN(lon)) {
                            const marker = L.marker([lat, lon]).addTo(searchMap);
                            marker.bindPopup(`
                                <strong>${station.nom_station}</strong><br>
                                ${station.nom_entreprise}
                            `);
                        }
                    }
                }
            });
        }
    </script>
</body>
</html>