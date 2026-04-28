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

// Récupérer les favoris depuis localStorage (géré côté client)
// Ici on récupère toutes les stations pour affichage
$stations = getClientAllStations($pdo);

// Récupérer les avis pour afficher les notes
$avisQuery = $pdo->query("
    SELECT 
        id_station,
        AVG(note) as note_moyenne,
        COUNT(*) as nb_avis
    FROM avis
    GROUP BY id_station
");
$notesStations = [];
while ($row = $avisQuery->fetch(PDO::FETCH_ASSOC)) {
    $notesStations[$row['id_station']] = $row;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mes Favoris - StationAdmin</title>
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Leaflet -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    
    <!-- Styles -->
    <link rel="stylesheet" href="assets/css/client_style.css">
    
    <style>
        .favorites-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            gap: 25px;
            margin-bottom: 30px;
        }

        .favorite-card {
            background-color: var(--card-bg);
            border-radius: 15px;
            padding: 25px;
            box-shadow: var(--shadow);
            transition: all 0.3s ease;
            border-left: 4px solid var(--danger);
            position: relative;
        }

        .favorite-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-lg);
        }

        .favorite-badge {
            position: absolute;
            top: 15px;
            right: 15px;
            background: linear-gradient(135deg, var(--danger), #C53030);
            color: white;
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 18px;
            cursor: pointer;
            transition: all 0.3s ease;
            animation: heartbeat 1.5s ease-in-out infinite;
        }

        @keyframes heartbeat {
            0%, 100% { transform: scale(1); }
            25% { transform: scale(1.1); }
            50% { transform: scale(1); }
        }

        .favorite-badge:hover {
            transform: scale(1.2);
        }

        .favorite-header {
            display: flex;
            align-items: start;
            gap: 15px;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid var(--border-color);
        }

        .favorite-icon {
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

        .favorite-info {
            flex: 1;
        }

        .favorite-name {
            font-size: 20px;
            font-weight: 700;
            color: var(--text-primary);
            margin-bottom: 5px;
        }

        .favorite-company {
            font-size: 14px;
            color: var(--text-secondary);
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .favorite-rating {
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

        .favorite-details {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 10px;
            margin-bottom: 20px;
        }

        .detail-box {
            background-color: var(--light);
            padding: 12px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .detail-icon {
            color: var(--primary);
            font-size: 18px;
        }

        .detail-text {
            font-size: 13px;
            color: var(--text-secondary);
        }

        .favorite-actions {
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
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }

        .btn-view:hover {
            box-shadow: 0 5px 20px rgba(74, 144, 226, 0.4);
            transform: translateY(-2px);
        }

        .btn-remove {
            background-color: var(--light);
            border: 1px solid var(--border-color);
            padding: 12px 16px;
            border-radius: 10px;
            cursor: pointer;
            transition: all 0.3s ease;
            color: var(--text-secondary);
        }

        .btn-remove:hover {
            background-color: var(--danger);
            color: white;
            border-color: var(--danger);
        }

        .empty-favorites {
            background-color: var(--card-bg);
            padding: 80px 20px;
            border-radius: 15px;
            box-shadow: var(--shadow);
            text-align: center;
        }

        .empty-favorites i {
            font-size: 80px;
            color: var(--border-color);
            margin-bottom: 25px;
        }

        .empty-favorites h3 {
            font-size: 28px;
            color: var(--text-primary);
            margin-bottom: 15px;
        }

        .empty-favorites p {
            color: var(--text-secondary);
            margin-bottom: 25px;
            font-size: 16px;
        }

        .map-container {
            background-color: var(--card-bg);
            padding: 25px;
            border-radius: 15px;
            box-shadow: var(--shadow);
            margin-bottom: 30px;
        }

        .map-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }

        .map-title {
            font-size: 20px;
            font-weight: 700;
            color: var(--text-primary);
            display: flex;
            align-items: center;
            gap: 10px;
        }

        #favoritesMap {
            height: 400px;
            border-radius: 12px;
        }

        .filter-bar {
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

        .favorites-count {
            font-size: 18px;
            font-weight: 700;
            color: var(--text-primary);
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .count-badge {
            background: linear-gradient(135deg, var(--danger), #C53030);
            color: white;
            padding: 5px 15px;
            border-radius: 20px;
            font-size: 16px;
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
                    <h1><i class="fas fa-heart"></i> Mes Stations Favorites</h1>
                    <p>Retrouvez rapidement vos stations préférées</p>
                </div>
                <div class="welcome-illustration">
                    <div class="animated-icon"><i class="fas fa-star"></i></div>
                </div>
            </div>

            <!-- Filter Bar -->
            <div class="filter-bar">
                <div class="favorites-count">
                    <i class="fas fa-heart"></i>
                    <span id="favoritesCountText">0 favori</span>
                    <span class="count-badge" id="favoritesCountBadge">0</span>
                </div>
                <div class="view-options">
                    <button class="view-btn active" onclick="showGridView()">
                        <i class="fas fa-th"></i> Grille
                    </button>
                    <button class="view-btn" onclick="showMapView()">
                        <i class="fas fa-map"></i> Carte
                    </button>
                </div>
            </div>

            <!-- Grid View -->
            <div id="gridView">
                <div class="favorites-grid" id="favoritesGrid">
                    <!-- Les favoris seront chargés ici par JavaScript -->
                </div>

                <!-- Empty State -->
                <div class="empty-favorites" id="emptyState" style="display: none;">
                    <i class="fas fa-heart-broken"></i>
                    <h3>Aucun favori</h3>
                    <p>Vous n'avez pas encore ajouté de stations à vos favoris</p>
                    <a href="stations.php" class="btn-view">
                        <i class="fas fa-search"></i>
                        Découvrir des stations
                    </a>
                </div>
            </div>

            <!-- Map View -->
            <div class="map-container" id="mapView" style="display: none;">
                <div class="map-header">
                    <h3 class="map-title">
                        <i class="fas fa-map-marked-alt"></i>
                        Carte de mes favoris
                    </h3>
                </div>
                <div id="favoritesMap"></div>
            </div>
        </div>
    </main>

    <!-- Footer -->
    <?php include 'includes/footer.php'; ?>

    <!-- Scripts -->
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script src="assets/js/client_app.js"></script>
    <script>
        // Données des stations
        const allStations = <?= json_encode($stations) ?>;
        const notesStations = <?= json_encode($notesStations) ?>;

        // Charger les favoris au chargement de la page
        document.addEventListener('DOMContentLoaded', () => {
            loadFavorites();
        });

        function loadFavorites() {
            const favoris = JSON.parse(localStorage.getItem('favoris') || '[]');
            const favoritesGrid = document.getElementById('favoritesGrid');
            const emptyState = document.getElementById('emptyState');
            const countText = document.getElementById('favoritesCountText');
            const countBadge = document.getElementById('favoritesCountBadge');

            // Mettre à jour le compteur
            const count = favoris.length;
            countText.textContent = count + ' favori' + (count > 1 ? 's' : '');
            countBadge.textContent = count;

            if (favoris.length === 0) {
                favoritesGrid.style.display = 'none';
                emptyState.style.display = 'block';
                return;
            }

            favoritesGrid.style.display = 'grid';
            emptyState.style.display = 'none';
            favoritesGrid.innerHTML = '';

            // Afficher les stations favorites
            favoris.forEach(stationId => {
                const station = allStations.find(s => s.id_station == stationId);
                if (!station) return;

                const notes = notesStations[stationId] || { note_moyenne: 0, nb_avis: 0 };
                const card = createFavoriteCard(station, notes);
                favoritesGrid.appendChild(card);
            });
        }

        function createFavoriteCard(station, notes) {
            const card = document.createElement('div');
            card.className = 'favorite-card';
            
            const noteMoyenne = parseFloat(notes.note_moyenne || 0);
            const nbAvis = parseInt(notes.nb_avis || 0);
            
            card.innerHTML = `
                <div class="favorite-badge" onclick="removeFavorite(${station.id_station})" title="Retirer des favoris">
                    <i class="fas fa-heart"></i>
                </div>

                <div class="favorite-header">
                    <div class="favorite-icon">
                        <i class="fas fa-gas-pump"></i>
                    </div>
                    <div class="favorite-info">
                        <div class="favorite-name">${station.nom_station}</div>
                        <div class="favorite-company">
                            <i class="fas fa-building"></i>
                            ${station.nom_entreprise || 'N/A'}
                        </div>
                        ${nbAvis > 0 ? `
                            <div class="favorite-rating">
                                <div class="stars">
                                    ${generateStars(noteMoyenne)}
                                </div>
                                <span class="rating-value">${noteMoyenne.toFixed(1)}</span>
                                <span class="rating-count">(${nbAvis} avis)</span>
                            </div>
                        ` : ''}
                    </div>
                </div>

                <div class="favorite-details">
                    <div class="detail-box">
                        <i class="fas fa-map-marker-alt detail-icon"></i>
                        <div class="detail-text">Localisation disponible</div>
                    </div>
                    <div class="detail-box">
                        <i class="fas fa-clock detail-icon"></i>
                        <div class="detail-text">Ouvert 24h/24</div>
                    </div>
                </div>

                <div class="favorite-actions">
                    <button class="btn-view" onclick="window.location.href='station_detail.php?id=${station.id_station}'">
                        <i class="fas fa-eye"></i>
                        Voir les détails
                    </button>
                    <button class="btn-remove" onclick="removeFavorite(${station.id_station})" title="Retirer">
                        <i class="fas fa-trash"></i>
                    </button>
                </div>
            `;

            return card;
        }

        function generateStars(note) {
            let stars = '';
            for (let i = 1; i <= 5; i++) {
                if (i <= note) {
                    stars += '<i class="fas fa-star"></i>';
                } else if (i - 0.5 <= note) {
                    stars += '<i class="fas fa-star-half-alt"></i>';
                } else {
                    stars += '<i class="far fa-star"></i>';
                }
            }
            return stars;
        }

        function removeFavorite(stationId) {
            if (!confirm('Retirer cette station de vos favoris ?')) return;

            let favoris = JSON.parse(localStorage.getItem('favoris') || '[]');
            favoris = favoris.filter(id => id != stationId);
            localStorage.setItem('favoris', JSON.stringify(favoris));

            showNotification('Station retirée des favoris', 'success');
            loadFavorites();
            
            // Recharger la carte si elle est affichée
            if (document.getElementById('mapView').style.display !== 'none') {
                showMapView();
            }
        }

        function showGridView() {
            document.getElementById('gridView').style.display = 'block';
            document.getElementById('mapView').style.display = 'none';
            updateActiveButton(0);
        }

        let favoritesMap;
        function showMapView() {
            document.getElementById('gridView').style.display = 'none';
            document.getElementById('mapView').style.display = 'block';
            updateActiveButton(1);
            initFavoritesMap();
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

        function initFavoritesMap() {
            if (favoritesMap) {
                favoritesMap.remove();
            }

            favoritesMap = L.map('favoritesMap').setView([18.0735, -15.9582], 12);

            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                attribution: '© OpenStreetMap contributors'
            }).addTo(favoritesMap);

            const favoris = JSON.parse(localStorage.getItem('favoris') || '[]');

            favoris.forEach(stationId => {
                const station = allStations.find(s => s.id_station == stationId);
                if (!station || !station.localisation) return;

                const coords = station.localisation.split(',');
                if (coords.length === 2) {
                    const lat = parseFloat(coords[0].trim());
                    const lon = parseFloat(coords[1].trim());

                    if (!isNaN(lat) && !isNaN(lon)) {
                        const icon = L.divIcon({
                            html: '<i class="fas fa-heart" style="color: #F56565; font-size: 24px;"></i>',
                            className: 'custom-marker',
                            iconSize: [30, 30],
                            iconAnchor: [15, 30]
                        });

                        const marker = L.marker([lat, lon], { icon }).addTo(favoritesMap);
                        marker.bindPopup(`
                            <div style="font-family: 'Segoe UI', sans-serif; min-width: 200px;">
                                <h3 style="margin: 0 0 8px 0; color: #4A90E2;">
                                    <i class="fas fa-gas-pump"></i> ${station.nom_station}
                                </h3>
                                <p style="margin: 5px 0; color: #718096;">
                                    <strong>${station.nom_entreprise || 'N/A'}</strong>
                                </p>
                                <a href="station_detail.php?id=${station.id_station}" 
                                   style="display: inline-block; margin-top: 8px; padding: 6px 12px; 
                                          background: linear-gradient(135deg, #4A90E2, #667EEA); 
                                          color: white; text-decoration: none; border-radius: 6px;">
                                    Voir détails
                                </a>
                            </div>
                        `);
                    }
                }
            });
        }
    </script>
</body>
</html>