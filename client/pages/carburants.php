<?php
session_start();

// Vérification de l'authentification et du rôle client
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'client') {
    header('Location: ../../login.php');
    exit();
}

// Inclusion des fichiers de configuration
require_once '../../config/database.php';
require_once '../../includes/functions.php';
require_once '../includes/functions_client.php';

// Récupérer les informations du client
$stmt = $pdo->prepare("SELECT prenom, nom, email FROM utilisateur WHERE id_user = ?");
$stmt->execute([$_SESSION['user_id']]);
$client = $stmt->fetch(PDO::FETCH_ASSOC);

// Récupérer tous les carburants
$carburants = getAllClientCarburants($pdo);

// Récupérer tous les prix avec stations
$prixQuery = $pdo->query("
    SELECT 
        p.*,
        s.nom_station,
        s.localisation,
        e.nom_entreprise,
        c.nom_carburant
    FROM prix p
    JOIN station s ON p.id_station = s.id_station
    JOIN carburant c ON p.id_carburant = c.id_carburant
    LEFT JOIN entreprise e ON s.id_entreprise = e.id_entreprise
    ORDER BY p.date_prix DESC
");
$tousLesPrix = $prixQuery->fetchAll(PDO::FETCH_ASSOC);

// Organiser les prix par carburant
$prixParCarburant = [];
foreach ($tousLesPrix as $prix) {
    $carburant = $prix['nom_carburant'];
    if (!isset($prixParCarburant[$carburant])) {
        $prixParCarburant[$carburant] = [];
    }
    $prixParCarburant[$carburant][] = $prix;
}

// Calculer les statistiques
$stats = [];
foreach ($carburants as $carburant) {
    $nom = $carburant['nom_carburant'];
    if (isset($prixParCarburant[$nom])) {
        $prixList = array_column($prixParCarburant[$nom], 'prix');
        $stats[$nom] = [
            'min' => min($prixList),
            'max' => max($prixList),
            'moyenne' => round(array_sum($prixList) / count($prixList), 2),
            'nb_stations' => count($prixList)
        ];
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Comparateur de Prix - StationAdmin</title>
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Styles -->
    <link rel="stylesheet" href="../assets/css/client_style.css">
    
    <style>
        .price-comparison {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 25px;
            margin-bottom: 30px;
        }

        .fuel-card {
            background-color: var(--card-bg);
            border-radius: 15px;
            padding: 25px;
            box-shadow: var(--shadow);
            transition: all 0.3s ease;
            border-left: 4px solid var(--primary);
        }

        .fuel-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-lg);
        }

        .fuel-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid var(--border-color);
        }

        .fuel-name {
            font-size: 24px;
            font-weight: 700;
            color: var(--text-primary);
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .fuel-icon {
            width: 50px;
            height: 50px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            color: white;
        }

        .fuel-stats {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 15px;
            margin-bottom: 20px;
        }

        .stat-item {
            background-color: var(--light);
            padding: 15px;
            border-radius: 10px;
        }

        .stat-label {
            font-size: 12px;
            color: var(--text-secondary);
            text-transform: uppercase;
            font-weight: 600;
            margin-bottom: 5px;
        }

        .stat-value {
            font-size: 24px;
            font-weight: 700;
            color: var(--text-primary);
        }

        .stat-value.min {
            color: var(--success);
        }

        .stat-value.max {
            color: var(--danger);
        }

        .stat-value.avg {
            color: var(--info);
        }

        .price-list {
            max-height: 300px;
            overflow-y: auto;
        }

        .price-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 12px;
            margin-bottom: 8px;
            background-color: var(--light);
            border-radius: 8px;
            transition: all 0.3s ease;
        }

        .price-item:hover {
            background-color: var(--border-color);
            transform: translateX(5px);
        }

        .station-info {
            flex: 1;
        }

        .station-name {
            font-weight: 600;
            color: var(--text-primary);
            font-size: 14px;
        }

        .station-company {
            font-size: 12px;
            color: var(--text-secondary);
        }

        .price-badge {
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            color: white;
            padding: 8px 16px;
            border-radius: 20px;
            font-weight: 700;
            font-size: 16px;
        }

        .price-badge.best-price {
            background: linear-gradient(135deg, var(--success), #38A169);
        }

        .filter-section {
            background-color: var(--card-bg);
            padding: 20px;
            border-radius: 15px;
            box-shadow: var(--shadow);
            margin-bottom: 30px;
        }

        .filter-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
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
            font-size: 14px;
            cursor: pointer;
        }

        .chart-container {
            background-color: var(--card-bg);
            padding: 25px;
            border-radius: 15px;
            box-shadow: var(--shadow);
            margin-bottom: 30px;
        }

        .chart-title {
            font-size: 20px;
            font-weight: 700;
            color: var(--text-primary);
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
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
                    <h1><i class="fas fa-chart-line"></i> Comparateur de Prix des Carburants</h1>
                    <p>Trouvez les meilleurs prix près de chez vous</p>
                </div>
                <div class="welcome-illustration">
                    <div class="animated-icon"><i class="fas fa-gas-pump"></i></div>
                </div>
            </div>

            <!-- Filtres -->
            <div class="filter-section">
                <h3 style="margin-bottom: 15px; color: var(--text-primary); display: flex; align-items: center; gap: 10px;">
                    <i class="fas fa-filter"></i> Filtres
                </h3>
                <div class="filter-grid">
                    <div class="filter-group">
                        <label for="filterCarburant">Type de carburant</label>
                        <select id="filterCarburant" onchange="filterPrices()">
                            <option value="">Tous les carburants</option>
                            <?php foreach ($carburants as $carburant): ?>
                                <option value="<?= htmlspecialchars($carburant['nom_carburant']) ?>">
                                    <?= htmlspecialchars($carburant['nom_carburant']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="filter-group">
                        <label for="sortBy">Trier par</label>
                        <select id="sortBy" onchange="sortPrices()">
                            <option value="price_asc">Prix croissant</option>
                            <option value="price_desc">Prix décroissant</option>
                            <option value="station">Station (A-Z)</option>
                            <option value="date">Date (récent)</option>
                        </select>
                    </div>

                    <div class="filter-group">
                        <label for="showBest">Affichage</label>
                        <select id="showBest">
                            <option value="all">Toutes les stations</option>
                            <option value="best">Meilleurs prix uniquement</option>
                        </select>
                    </div>
                </div>
            </div>

            <!-- Graphique Comparatif -->
            <div class="chart-container">
                <h3 class="chart-title">
                    <i class="fas fa-chart-bar"></i>
                    Comparaison des Prix Moyens
                </h3>
                <canvas id="priceChart" height="100"></canvas>
            </div>

            <!-- Cartes de Comparaison -->
            <div class="price-comparison">
                <?php foreach ($carburants as $carburant): ?>
                    <?php 
                    $nom = $carburant['nom_carburant'];
                    if (!isset($prixParCarburant[$nom])) continue;
                    
                    $prixList = $prixParCarburant[$nom];
                    $stat = $stats[$nom];
                    $minPrix = $stat['min'];
                    ?>
                    
                    <div class="fuel-card" data-fuel="<?= htmlspecialchars($nom) ?>">
                        <div class="fuel-header">
                            <div style="display: flex; align-items: center; gap: 15px;">
                                <div class="fuel-icon">
                                    <i class="fas fa-oil-can"></i>
                                </div>
                                <div class="fuel-name"><?= htmlspecialchars($nom) ?></div>
                            </div>
                            <span class="badge badge-info"><?= $stat['nb_stations'] ?> stations</span>
                        </div>

                        <div class="fuel-stats">
                            <div class="stat-item">
                                <div class="stat-label">Prix Min</div>
                                <div class="stat-value min"><?= number_format($stat['min'], 2) ?> MRU</div>
                            </div>
                            <div class="stat-item">
                                <div class="stat-label">Prix Max</div>
                                <div class="stat-value max"><?= number_format($stat['max'], 2) ?> MRU</div>
                            </div>
                            <div class="stat-item">
                                <div class="stat-label">Moyenne</div>
                                <div class="stat-value avg"><?= number_format($stat['moyenne'], 2) ?> MRU</div>
                            </div>
                            <div class="stat-item">
                                <div class="stat-label">Écart</div>
                                <div class="stat-value"><?= number_format($stat['max'] - $stat['min'], 2) ?> MRU</div>
                            </div>
                        </div>

                        <h4 style="margin: 20px 0 10px 0; color: var(--text-primary); font-size: 16px;">
                            <i class="fas fa-list"></i> Stations
                        </h4>
                        <div class="price-list">
                            <?php foreach ($prixList as $prix): ?>
                                <div class="price-item">
                                    <div class="station-info">
                                        <div class="station-name">
                                            <i class="fas fa-gas-pump" style="color: var(--primary);"></i>
                                            <?= htmlspecialchars($prix['nom_station']) ?>
                                        </div>
                                        <div class="station-company"><?= htmlspecialchars($prix['nom_entreprise']) ?></div>
                                    </div>
                                    <div class="price-badge <?= $prix['prix'] == $minPrix ? 'best-price' : '' ?>">
                                        <?= number_format($prix['prix'], 2) ?> MRU
                                        <?php if ($prix['prix'] == $minPrix): ?>
                                            <i class="fas fa-star" style="margin-left: 5px;"></i>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </main>

    <!-- Footer -->
    <?php include '../includes/footer.php'; ?>

    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="../assets/js/client_app.js"></script>
    <script>
        // Données pour le graphique
        const carburantsData = <?= json_encode(array_keys($stats)) ?>;
        const moyennesData = <?= json_encode(array_column($stats, 'moyenne')) ?>;

        // Créer le graphique
        const ctx = document.getElementById('priceChart').getContext('2d');
        const priceChart = new Chart(ctx, {
            type: 'bar',
            data: {
                labels: carburantsData,
                datasets: [{
                    label: 'Prix moyen (MRU)',
                    data: moyennesData,
                    backgroundColor: 'rgba(74, 144, 226, 0.7)',
                    borderColor: '#4A90E2',
                    borderWidth: 2,
                    borderRadius: 8
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: true,
                plugins: {
                    legend: {
                        display: false
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: function(value) {
                                return value + ' MRU';
                            }
                        }
                    }
                }
            }
        });

        // Filtrage
        function filterPrices() {
            const selectedFuel = document.getElementById('filterCarburant').value;
            const fuelCards = document.querySelectorAll('.fuel-card');

            fuelCards.forEach(card => {
                if (selectedFuel === '' || card.dataset.fuel === selectedFuel) {
                    card.style.display = 'block';
                } else {
                    card.style.display = 'none';
                }
            });
        }

        // Tri (à implémenter selon vos besoins)
        function sortPrices() {
            console.log('Tri en cours...');
        }
    </script>
</body>
</html>