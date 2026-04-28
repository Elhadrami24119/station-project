<?php
session_start();

// Vérification de l'authentification et du rôle client
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'client') {
    header('Location: ../login.php');
    exit();
}

// Inclusion des fichiers de configuration
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/includes/functions_client.php';

// Récupérer les informations du client
$stmt = $pdo->prepare("SELECT prenom, nom, email FROM utilisateur WHERE id_user = ?");
$stmt->execute([$_SESSION['user_id']]);
$client = $stmt->fetch(PDO::FETCH_ASSOC);

// Récupérer les données pour le dashboard
$stats = getClientDashboardStats($pdo);
$totalStations = $stats['totalStations'];
$totalCarburants = $stats['totalCarburants'];
$noteMoyenne = $stats['noteMoyenne'];
$topStations = getClientTopStations($pdo, 5);
$stations = getClientAllStations($pdo);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MaStation - Dashboard Client</title>
    
    <!-- Leaflet CSS -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    
    <!-- Client Styles -->
    <link rel="stylesheet" href="assets/css/client_style.css">
    
    <style>
        /* ═══════════════════════════════════════════════════════════════
           STYLES ADDITIONNELS
           ═══════════════════════════════════════════════════════════════ */
        
        /* Style pour la carte */
        #map {
            height: 500px;
            width: 100%;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            margin-top: 15px;
            z-index: 1;
        }
        
        .map-section {
            background: var(--card-bg);
            padding: 25px;
            border-radius: 15px;
            box-shadow: var(--shadow);
            margin-bottom: 30px;
            transition: background 0.3s ease;
        }
        
        .map-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }
        
        .map-header h2 {
            color: var(--text-primary);
            font-size: 24px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .btn-locate {
            padding: 10px 20px;
            background: linear-gradient(135deg, #4A90E2, #667EEA);
            color: white;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 8px;
            transition: transform 0.3s;
        }
        
        .btn-locate:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(74, 144, 226, 0.4);
        }
        
        /* ═══════════════════════════════════════════════════════════════
           TOP 5 DES STATIONS - COMPATIBLE JOUR/NUIT
           ═══════════════════════════════════════════════════════════════ */
        
        /* Variables pour le mode jour/nuit */
        :root {
            --top5-bg-start: #667eea;
            --top5-bg-end: #764ba2;
            --top5-inner-bg-start: #f8fafc;
            --top5-inner-bg-end: #e2e8f0;
            --top5-text: #1e293b;
            --top5-text-secondary: #64748b;
            --top5-border: rgba(102, 126, 234, 0.2);
            --top5-card-bg: rgba(255, 255, 255, 0.8);
            --top5-card-hover: rgba(102, 126, 234, 0.1);
            --top5-shine: rgba(255, 255, 255, 0.1);
        }
        
        body.dark-mode {
            --top5-inner-bg-start: #1e293b;
            --top5-inner-bg-end: #0f172a;
            --top5-text: #f1f5f9;
            --top5-text-secondary: #94a3b8;
            --top5-border: rgba(102, 126, 234, 0.3);
            --top5-card-bg: rgba(30, 41, 59, 0.6);
            --top5-card-hover: rgba(102, 126, 234, 0.2);
            --top5-shine: rgba(255, 255, 255, 0.05);
        }
        
        /* Container principal avec gradient et bordure lumineuse */
        .top-stations-wrapper {
            background: linear-gradient(135deg, var(--top5-bg-start) 0%, var(--top5-bg-end) 100%);
            padding: 3px;
            border-radius: 24px;
            margin-bottom: 40px;
            box-shadow: 0 20px 60px rgba(102, 126, 234, 0.3);
            position: relative;
            overflow: hidden;
        }
        
        .top-stations-wrapper::before {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: linear-gradient(45deg, transparent, var(--top5-shine), transparent);
            animation: shine 3s infinite;
        }
        
        @keyframes shine {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
        
        .top-stations-section {
            background: linear-gradient(135deg, var(--top5-inner-bg-start) 0%, var(--top5-inner-bg-end) 100%);
            padding: 40px;
            border-radius: 22px;
            position: relative;
            z-index: 1;
            transition: background 0.3s ease;
        }
        
        /* Header amélioré */
        .top-stations-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 35px;
            padding-bottom: 25px;
            border-bottom: 2px solid var(--top5-border);
            position: relative;
        }
        
        .top-stations-header::after {
            content: '';
            position: absolute;
            bottom: -2px;
            left: 0;
            width: 100px;
            height: 2px;
            background: linear-gradient(90deg, #667eea, #764ba2);
            animation: lineExpand 2s ease-in-out infinite;
        }
        
        @keyframes lineExpand {
            0%, 100% { width: 100px; }
            50% { width: 200px; }
        }
        
        .top-stations-title {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        /* Icône trophée avec glow */
        .trophy-icon {
            width: 60px;
            height: 60px;
            background: linear-gradient(135deg, #FFD700, #FFA500);
            border-radius: 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 28px;
            box-shadow: 0 8px 25px rgba(255, 215, 0, 0.4),
                        0 0 40px rgba(255, 215, 0, 0.2);
            animation: trophyFloat 3s ease-in-out infinite;
            position: relative;
        }
        
        .trophy-icon::before {
            content: '';
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            width: 70px;
            height: 70px;
            background: radial-gradient(circle, rgba(255, 215, 0, 0.3), transparent);
            border-radius: 50%;
            animation: pulse 2s ease-in-out infinite;
        }
        
        @keyframes trophyFloat {
            0%, 100% { transform: translateY(0px) rotate(0deg); }
            25% { transform: translateY(-5px) rotate(-3deg); }
            75% { transform: translateY(-5px) rotate(3deg); }
        }
        
        @keyframes pulse {
            0%, 100% { transform: translate(-50%, -50%) scale(1); opacity: 0.5; }
            50% { transform: translate(-50%, -50%) scale(1.2); opacity: 0.8; }
        }
        
        .top-stations-title h2 {
            font-size: 28px;
            font-weight: 800;
            margin: 0;
            color: var(--top5-text);
            letter-spacing: -0.5px;
        }
        
        /* Bouton Voir Toutes */
        .btn-view-all-premium {
            padding: 12px 24px;
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            text-decoration: none;
            border-radius: 12px;
            font-weight: 700;
            font-size: 14px;
            display: flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            box-shadow: 0 4px 15px rgba(102, 126, 234, 0.3);
            position: relative;
            overflow: hidden;
        }
        
        .btn-view-all-premium::before {
            content: '';
            position: absolute;
            top: 50%;
            left: 50%;
            width: 0;
            height: 0;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.2);
            transform: translate(-50%, -50%);
            transition: width 0.5s, height 0.5s;
        }
        
        .btn-view-all-premium:hover::before {
            width: 300px;
            height: 300px;
        }
        
        .btn-view-all-premium:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(102, 126, 234, 0.5);
            gap: 12px;
        }
        
        .btn-view-all-premium span,
        .btn-view-all-premium i {
            position: relative;
            z-index: 1;
        }
        
        /* Liste des stations */
        .top-stations-list-premium {
            display: flex;
            flex-direction: column;
            gap: 15px;
        }
        
        /* Item station avec adaptation jour/nuit */
        .premium-list-item {
            background: var(--top5-card-bg);
            border: 1px solid var(--top5-border);
            border-radius: 16px;
            padding: 24px;
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            position: relative;
            overflow: hidden;
            cursor: pointer;
            backdrop-filter: blur(10px);
        }
        
        .premium-list-item::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, var(--top5-shine), transparent);
            transition: left 0.5s;
        }
        
        .premium-list-item:hover::before {
            left: 100%;
        }
        
        .premium-list-item:hover {
            transform: translateX(8px);
            border-color: #667eea;
            background: var(--top5-card-hover);
            box-shadow: 0 8px 30px rgba(102, 126, 234, 0.25);
        }
        
        body.dark-mode .premium-list-item:hover {
            box-shadow: 0 8px 30px rgba(102, 126, 234, 0.4);
        }
        
        /* Badge de position */
        .rank-badge-premium {
            position: absolute;
            top: 20px;
            right: 20px;
            width: 42px;
            height: 42px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 900;
            font-size: 16px;
            color: white;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.3);
            z-index: 10;
        }
        
        .rank-badge-premium.rank-1 {
            background: linear-gradient(135deg, #FFD700, #FFA500);
            box-shadow: 0 4px 15px rgba(255, 215, 0, 0.5),
                        0 0 30px rgba(255, 215, 0, 0.3);
            animation: goldPulse 2s ease-in-out infinite;
        }
        
        .rank-badge-premium.rank-2 {
            background: linear-gradient(135deg, #E8E8E8, #B8B8B8);
            box-shadow: 0 4px 15px rgba(184, 184, 184, 0.5);
        }
        
        .rank-badge-premium.rank-3 {
            background: linear-gradient(135deg, #CD7F32, #8B4513);
            box-shadow: 0 4px 15px rgba(205, 127, 50, 0.5);
        }
        
        .rank-badge-premium.rank-4,
        .rank-badge-premium.rank-5 {
            background: linear-gradient(135deg, #667eea, #764ba2);
            box-shadow: 0 4px 15px rgba(102, 126, 234, 0.5);
        }
        
        @keyframes goldPulse {
            0%, 100% {
                transform: scale(1);
                box-shadow: 0 4px 15px rgba(255, 215, 0, 0.5),
                            0 0 30px rgba(255, 215, 0, 0.3);
            }
            50% {
                transform: scale(1.1);
                box-shadow: 0 6px 20px rgba(255, 215, 0, 0.7),
                            0 0 40px rgba(255, 215, 0, 0.5);
            }
        }
        
        /* Contenu de l'item */
        .premium-item-content {
            display: flex;
            flex-direction: column;
            gap: 12px;
            padding-right: 50px;
        }
        
        .premium-item-header {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .premium-station-icon-wrapper {
            width: 55px;
            height: 55px;
            background: linear-gradient(135deg, #667eea, #764ba2);
            border-radius: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
            box-shadow: 0 4px 15px rgba(102, 126, 234, 0.4);
            transition: transform 0.3s;
        }
        
        .premium-list-item:hover .premium-station-icon-wrapper {
            transform: rotate(-10deg) scale(1.1);
        }
        
        .premium-station-icon-wrapper::before {
            content: '';
            position: absolute;
            top: -2px;
            left: -2px;
            right: -2px;
            bottom: -2px;
            background: linear-gradient(135deg, #667eea, #764ba2, #F59E0B);
            border-radius: 14px;
            z-index: -1;
            opacity: 0;
            transition: opacity 0.3s;
        }
        
        .premium-list-item:hover .premium-station-icon-wrapper::before {
            opacity: 1;
        }
        
        .premium-station-icon-wrapper i {
            color: white;
            font-size: 24px;
            position: relative;
            z-index: 1;
        }
        
        .premium-item-info {
            flex: 1;
        }
        
        .premium-item-name {
            font-size: 20px;
            font-weight: 800;
            color: var(--top5-text);
            margin: 0 0 6px 0;
            line-height: 1.2;
        }
        
        .premium-item-company {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 5px 12px;
            background: rgba(102, 126, 234, 0.15);
            border-radius: 8px;
            font-size: 13px;
            color: #667eea;
            font-weight: 600;
            border: 1px solid rgba(102, 126, 234, 0.3);
        }
        
        body.dark-mode .premium-item-company {
            background: rgba(102, 126, 234, 0.2);
            color: #a5b4fc;
        }
        
        /* Section rating */
        .premium-rating-wrapper {
            display: flex;
            align-items: center;
            gap: 15px;
            padding: 15px;
            background: rgba(245, 158, 11, 0.1);
            border-radius: 12px;
            border: 1px solid rgba(245, 158, 11, 0.2);
        }
        
        body.dark-mode .premium-rating-wrapper {
            background: rgba(245, 158, 11, 0.15);
            border-color: rgba(245, 158, 11, 0.3);
        }
        
        .premium-stars-display {
            display: flex;
            gap: 4px;
        }
        
        .premium-stars-display i {
            color: #F59E0B;
            font-size: 18px;
            filter: drop-shadow(0 2px 4px rgba(245, 158, 11, 0.3));
            animation: starTwinkle 1.5s ease-in-out infinite;
        }
        
        .premium-stars-display i.fas {
            animation-delay: calc(var(--star-index) * 0.1s);
        }
        
        @keyframes starTwinkle {
            0%, 100% { opacity: 1; transform: scale(1); }
            50% { opacity: 0.8; transform: scale(0.95); }
        }
        
        .premium-rating-info {
            flex: 1;
            display: flex;
            align-items: center;
            gap: 12px;
        }
        
        .premium-rating-value-large {
            font-size: 32px;
            font-weight: 900;
            color: #F59E0B;
            line-height: 1;
            text-shadow: 0 2px 10px rgba(245, 158, 11, 0.3);
        }
        
        .premium-rating-details {
            display: flex;
            flex-direction: column;
            gap: 2px;
        }
        
        .premium-rating-text {
            font-size: 13px;
            color: var(--top5-text-secondary);
            font-weight: 600;
        }
        
        .premium-review-badge {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 3px 8px;
            background: rgba(66, 153, 225, 0.2);
            border-radius: 6px;
            font-size: 12px;
            color: #4299E1;
            font-weight: 600;
        }
        
        body.dark-mode .premium-review-badge {
            background: rgba(66, 153, 225, 0.25);
            color: #60a5fa;
        }
        
        /* Bouton voir détails */
        .premium-btn-view {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 12px 20px;
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            text-decoration: none;
            border-radius: 10px;
            font-weight: 700;
            font-size: 14px;
            transition: all 0.3s;
            box-shadow: 0 4px 12px rgba(102, 126, 234, 0.3);
            margin-top: 8px;
        }
        
        .premium-btn-view:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(102, 126, 234, 0.5);
            gap: 12px;
        }
        
        /* Message aucune station */
        .no-stations-premium {
            text-align: center;
            padding: 60px 40px;
            background: rgba(102, 126, 234, 0.05);
            border-radius: 16px;
            border: 2px dashed var(--top5-border);
        }
        
        .no-stations-icon-premium {
            font-size: 64px;
            color: rgba(102, 126, 234, 0.3);
            margin-bottom: 20px;
            animation: float 3s ease-in-out infinite;
        }
        
        @keyframes float {
            0%, 100% { transform: translateY(0px); }
            50% { transform: translateY(-15px); }
        }
        
        .no-stations-text-premium {
            font-size: 18px;
            color: var(--top5-text-secondary);
            font-weight: 600;
            line-height: 1.6;
        }
        
        /* Responsive */
        @media (max-width: 768px) {
            .top-stations-section {
                padding: 25px 20px;
            }
            
            .top-stations-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 20px;
            }
            
            .top-stations-title h2 {
                font-size: 24px;
            }
            
            .premium-list-item {
                padding: 20px;
            }
            
            .rank-badge-premium {
                width: 36px;
                height: 36px;
                font-size: 14px;
            }
            
            .premium-rating-value-large {
                font-size: 24px;
            }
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
            <!-- Welcome Banner -->
            <div class="welcome-banner">
                <div class="welcome-content">
                    <h1>Bienvenue <?= htmlspecialchars($client['prenom']) ?> !</h1>
                    <p>Découvrez et comparez les stations-service autour de vous</p>
                </div>
                <div class="welcome-illustration">
                    <div class="animated-icon">
                        <i class="fas fa-gas-pump"></i>
                    </div>
                </div>
            </div>

            <!-- Statistics Cards -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon purple">
                        <i class="fas fa-gas-pump"></i>
                    </div>
                    <div class="stat-details">
                        <div class="stat-value"><?= $totalStations ?></div>
                        <div class="stat-label">Stations</div>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon green">
                        <i class="fas fa-oil-can"></i>
                    </div>
                    <div class="stat-details">
                        <div class="stat-value"><?= $totalCarburants ?></div>
                        <div class="stat-label">Types de Carburants</div>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon orange">
                        <i class="fas fa-star"></i>
                    </div>
                    <div class="stat-details">
                        <div class="stat-value"><?= number_format($noteMoyenne, 1) ?></div>
                        <div class="stat-label">Note Moyenne</div>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon blue">
                        <i class="fas fa-heart"></i>
                    </div>
                    <div class="stat-details">
                        <div class="stat-value" id="favorisCount">0</div>
                        <div class="stat-label">Mes Favoris</div>
                    </div>
                </div>
            </div>

            <!-- Map Section -->
            <div class="map-section">
                <div class="map-header">
                    <h2>
                        <i class="fas fa-map-marked-alt"></i>
                        Carte des Stations
                    </h2>
                    <button class="btn-locate" onclick="locateMe()">
                        <i class="fas fa-location-arrow"></i>
                        Me localiser
                    </button>
                </div>
                <div id="map"></div>
            </div>

            <!-- Top 5 Stations - Compatible Jour/Nuit -->
            <div class="top-stations-wrapper">
                <div class="top-stations-section">
                    <!-- Header -->
                    <div class="top-stations-header">
                        <div class="top-stations-title">
                            <div class="trophy-icon">
                                <i class="fas fa-trophy"></i>
                            </div>
                            <h2>Top 5 des Stations</h2>
                        </div>
                        <a href="stations.php" class="btn-view-all-premium">
                            <span>Voir toutes</span>
                            <i class="fas fa-arrow-right"></i>
                        </a>
                    </div>

                    <!-- Liste des stations -->
                    <?php if (empty($topStations)): ?>
                        <div class="no-stations-premium">
                            <div class="no-stations-icon-premium">
                                <i class="fas fa-star"></i>
                            </div>
                            <p class="no-stations-text-premium">
                                Aucune station avec avis pour le moment.<br>
                                Soyez le premier à laisser un avis !
                            </p>
                        </div>
                    <?php else: ?>
                        <div class="top-stations-list-premium">
                            <?php foreach ($topStations as $index => $station): ?>
                                <div class="premium-list-item" onclick="window.location='station_detail.php?id=<?= $station['id_station'] ?>'">
                                    <!-- Badge de position -->
                                    <div class="rank-badge-premium rank-<?= $index + 1 ?>">
                                        #<?= $index + 1 ?>
                                    </div>

                                    <div class="premium-item-content">
                                        <!-- Header -->
                                        <div class="premium-item-header">
                                            <div class="premium-station-icon-wrapper">
                                                <i class="fas fa-gas-pump"></i>
                                            </div>
                                            <div class="premium-item-info">
                                                <h3 class="premium-item-name">
                                                    <?= htmlspecialchars($station['nom_station']) ?>
                                                </h3>
                                                <span class="premium-item-company">
                                                    <i class="fas fa-building"></i>
                                                    <?= htmlspecialchars($station['nom_entreprise']) ?>
                                                </span>
                                            </div>
                                        </div>

                                        <!-- Rating -->
                                        <div class="premium-rating-wrapper">
                                            <div class="premium-stars-display">
                                                <?php 
                                                $note = round($station['note_moyenne']);
                                                for ($i = 1; $i <= 5; $i++): 
                                                ?>
                                                    <i class="<?= $i <= $note ? 'fas' : 'far' ?> fa-star" style="--star-index: <?= $i ?>"></i>
                                                <?php endfor; ?>
                                            </div>
                                            <div class="premium-rating-info">
                                                <div class="premium-rating-value-large">
                                                    <?= number_format($station['note_moyenne'], 1) ?>
                                                </div>
                                                <div class="premium-rating-details">
                                                    <span class="premium-rating-text">Note moyenne</span>
                                                    <span class="premium-review-badge">
                                                        <i class="fas fa-comment-dots"></i>
                                                        <?= $station['nb_avis'] ?> avis
                                                    </span>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Bouton -->
                                        <a href="station_detail.php?id=<?= $station['id_station'] ?>" class="premium-btn-view" onclick="event.stopPropagation()">
                                            <i class="fas fa-eye"></i>
                                            <span>Voir les détails</span>
                                        </a>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Quick Actions -->
            <div class="quick-actions">
                <h2>
                    <i class="fas fa-bolt"></i>
                    Actions Rapides
                </h2>
                <div class="actions-grid">
                    <a href="stations.php" class="action-card blue">
                        <i class="fas fa-search"></i>
                        <span>Rechercher une Station</span>
                    </a>
                    <a href="pages/carburants.php" class="action-card green">
                        <i class="fas fa-chart-bar"></i>
                        <span>Comparer les Prix</span>
                    </a>
                    <a href="favoris.php" class="action-card red">
                        <i class="fas fa-heart"></i>
                        <span>Mes Favoris</span>
                    </a>
                    <a href="avis.php" class="action-card orange">
                        <i class="fas fa-star"></i>
                        <span>Laisser un Avis</span>
                    </a>
                </div>
            </div>
        </div>
    </main>

    <!-- Footer -->
    <?php include 'includes/footer.php'; ?>

    <!-- Leaflet JS -->
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script src="assets/js/client_app.js"></script>
    
    <!-- Script pour la carte AMÉLIORÉ -->
    <script>
        console.log('🗺️ Initialisation de la carte améliorée...');
        
        const stations = <?= json_encode($stations) ?>;
        console.log('📍 Nombre de stations:', stations.length);
        
        if (typeof L === 'undefined') {
            console.error('❌ Leaflet n\'est pas chargé !');
            document.getElementById('map').innerHTML = '<div style="padding: 50px; text-align: center; color: #E53E3E;"><i class="fas fa-exclamation-triangle" style="font-size: 48px; margin-bottom: 15px;"></i><p style="font-size: 18px;">Erreur de chargement de la carte</p></div>';
        } else {
            console.log('✅ Leaflet chargé');
            
            try {
                const map = L.map('map').setView([18.0735, -15.9582], 12);
                console.log('✅ Carte initialisée');
                
                L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                    attribution: '© OpenStreetMap contributors',
                    maxZoom: 19
                }).addTo(map);
                console.log('✅ Tuiles ajoutées');
                
                // Variables pour stocker les marqueurs
                let userMarker = null;
                let userCircle = null;
                const stationMarkers = [];
                
                // Styles CSS pour les animations
                const style = document.createElement('style');
                style.textContent = `
                    @keyframes userPulse {
                        0%, 100% {
                            transform: scale(1);
                            box-shadow: 0 4px 15px rgba(72,187,120,0.6);
                        }
                        50% {
                            transform: scale(1.1);
                            box-shadow: 0 6px 20px rgba(72,187,120,0.8);
                        }
                    }
                    .distance-badge {
                        background: linear-gradient(135deg, #667eea, #764ba2);
                        color: white;
                        padding: 4px 10px;
                        border-radius: 12px;
                        font-size: 12px;
                        font-weight: 600;
                        display: inline-block;
                        margin-top: 5px;
                    }
                    @keyframes slideInRight {
                        from { transform: translateX(400px); opacity: 0; }
                        to { transform: translateX(0); opacity: 1; }
                    }
                    @keyframes slideOutRight {
                        from { transform: translateX(0); opacity: 1; }
                        to { transform: translateX(400px); opacity: 0; }
                    }
                `;
                document.head.appendChild(style);
                
                // Fonction pour calculer la distance entre deux points
                function calculateDistance(lat1, lon1, lat2, lon2) {
                    const R = 6371; // Rayon de la Terre en km
                    const dLat = (lat2 - lat1) * Math.PI / 180;
                    const dLon = (lon2 - lon1) * Math.PI / 180;
                    const a = Math.sin(dLat/2) * Math.sin(dLat/2) +
                             Math.cos(lat1 * Math.PI / 180) * Math.cos(lat2 * Math.PI / 180) *
                             Math.sin(dLon/2) * Math.sin(dLon/2);
                    const c = 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1-a));
                    return R * c;
                }
                
                let markersAdded = 0;
                
                stations.forEach((station) => {
                    if (station.localisation) {
                        const coords = station.localisation.split(',');
                        
                        if (coords.length === 2) {
                            const lat = parseFloat(coords[0].trim());
                            const lon = parseFloat(coords[1].trim());
                            
                            if (!isNaN(lat) && !isNaN(lon)) {
                                const marker = L.marker([lat, lon], {
                                    icon: L.divIcon({
                                        className: 'custom-marker',
                                        html: '<div style="background: #4A90E2; color: white; width: 35px; height: 35px; border-radius: 50%; display: flex; align-items: center; justify-content: center; border: 3px solid white; box-shadow: 0 2px 10px rgba(0,0,0,0.3);"><i class="fas fa-gas-pump" style="font-size: 16px;"></i></div>',
                                        iconSize: [35, 35],
                                        iconAnchor: [17, 17]
                                    })
                                }).addTo(map);
                                
                                const popupContent = `
                                    <div style="font-family: 'Inter', sans-serif; min-width: 200px;">
                                        <h3 style="margin: 0 0 8px 0; color: #4A90E2;">
                                            <i class="fas fa-gas-pump"></i> ${station.nom_station}
                                        </h3>
                                        <p style="margin: 5px 0; color: #718096;">
                                            <strong>${station.nom_entreprise || 'N/A'}</strong>
                                        </p>
                                        ${station.note_moyenne > 0 ? 
                                            `<p style="color: #F59E0B; font-weight: 600; margin: 8px 0;">
                                                <i class="fas fa-star"></i> ${parseFloat(station.note_moyenne).toFixed(1)} 
                                                (${station.nb_avis} avis)
                                            </p>` : 
                                            '<p style="color: #A0AEC0;">Pas encore d\'avis</p>'
                                        }
                                        <div id="distance-${station.id_station}"></div>
                                        <a href="station_detail.php?id=${station.id_station}" 
                                           style="display: inline-block; margin-top: 8px; padding: 6px 12px; 
                                                  background: linear-gradient(135deg, #4A90E2, #667EEA); 
                                                  color: white; text-decoration: none; border-radius: 6px;">
                                            Voir détails
                                        </a>
                                    </div>
                                `;
                                
                                marker.bindPopup(popupContent);
                                stationMarkers.push({ marker, station, lat, lon });
                                markersAdded++;
                            }
                        }
                    }
                });
                
                console.log(`✅ ${markersAdded} marqueurs ajoutés sur la carte`);
                
                // Fonction pour mettre à jour les distances
                function updateDistances(userLat, userLon) {
                    stationMarkers.forEach(({station, lat, lon}) => {
                        const distance = calculateDistance(userLat, userLon, lat, lon);
                        const distanceElement = document.getElementById(`distance-${station.id_station}`);
                        if (distanceElement) {
                            distanceElement.innerHTML = `
                                <span class="distance-badge">
                                    <i class="fas fa-route"></i> ${distance.toFixed(1)} km
                                </span>
                            `;
                        }
                    });
                }
                
                window.locateMe = function() {
                    console.log('📍 Demande de localisation...');
                    
                    const btnLocate = document.querySelector('.btn-locate');
                    if (btnLocate) {
                        btnLocate.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Localisation...';
                        btnLocate.disabled = true;
                    }
                    
                    if ("geolocation" in navigator) {
                        navigator.geolocation.getCurrentPosition(
                            function(position) {
                                const lat = position.coords.latitude;
                                const lon = position.coords.longitude;
                                const accuracy = position.coords.accuracy;
                                
                                console.log('✅ Position:', lat, lon, '- Précision: ±' + Math.round(accuracy) + 'm');
                                map.setView([lat, lon], 15);
                                
                                // Supprimer anciens marqueurs
                                if (userMarker) map.removeLayer(userMarker);
                                if (userCircle) map.removeLayer(userCircle);
                                
                                // Cercle de précision
                                userCircle = L.circle([lat, lon], {
                                    color: '#48BB78',
                                    fillColor: '#48BB78',
                                    fillOpacity: 0.15,
                                    radius: accuracy
                                }).addTo(map);
                                
                                // Marqueur utilisateur avec animation
                                userMarker = L.marker([lat, lon], {
                                    icon: L.divIcon({
                                        className: 'user-marker',
                                        html: '<div style="background: linear-gradient(135deg, #48BB78, #38A169); color: white; width: 45px; height: 45px; border-radius: 50%; display: flex; align-items: center; justify-content: center; border: 4px solid white; box-shadow: 0 4px 15px rgba(72,187,120,0.6); animation: userPulse 2s infinite;"><i class="fas fa-user" style="font-size: 20px;"></i></div>',
                                        iconSize: [45, 45],
                                        iconAnchor: [22.5, 22.5]
                                    })
                                }).addTo(map);
                                
                                userMarker.bindPopup(`
                                    <div style="text-align: center;">
                                        <h3 style="margin: 0 0 8px 0; color: #48BB78;">
                                            <i class="fas fa-map-marker-alt"></i> Vous êtes ici !
                                        </h3>
                                        <p style="margin: 5px 0; color: #718096; font-size: 12px;">
                                            Précision : ±${Math.round(accuracy)}m
                                        </p>
                                    </div>
                                `).openPopup();
                                
                                // Mettre à jour les distances
                                updateDistances(lat, lon);
                                
                                // Trouver les stations les plus proches
                                const nearbyStations = stationMarkers
                                    .map(({station, lat: sLat, lon: sLon}) => ({
                                        station,
                                        distance: calculateDistance(lat, lon, sLat, sLon)
                                    }))
                                    .sort((a, b) => a.distance - b.distance)
                                    .slice(0, 3);
                                
                                if (nearbyStations.length > 0) {
                                    console.log('🏆 Stations les plus proches:');
                                    nearbyStations.forEach(({station, distance}, index) => {
                                        console.log(`  ${index + 1}. ${station.nom_station}: ${distance.toFixed(2)} km`);
                                    });
                                    
                                    // Notification
                                    const notif = document.createElement('div');
                                    notif.style.cssText = `
                                        position: fixed; bottom: 30px; right: 30px;
                                        background: linear-gradient(135deg, #48BB78, #38A169);
                                        color: white; padding: 20px 30px; border-radius: 12px;
                                        box-shadow: 0 10px 30px rgba(72,187,120,0.4);
                                        z-index: 10000; max-width: 350px;
                                        animation: slideInRight 0.5s;
                                    `;
                                    notif.innerHTML = `
                                        <h4 style="margin: 0 0 10px 0; font-size: 16px;">
                                            <i class="fas fa-check-circle"></i> Position détectée !
                                        </h4>
                                        <p style="margin: 0 0 10px 0; font-size: 14px;">
                                            Station la plus proche :
                                        </p>
                                        <p style="margin: 0; font-size: 15px; font-weight: 600;">
                                            ${nearbyStations[0].station.nom_station}
                                            <br>
                                            <span style="font-size: 13px; opacity: 0.9;">
                                                <i class="fas fa-route"></i> ${nearbyStations[0].distance.toFixed(1)} km
                                            </span>
                                        </p>
                                    `;
                                    document.body.appendChild(notif);
                                    setTimeout(() => {
                                        notif.style.animation = 'slideOutRight 0.5s';
                                        setTimeout(() => notif.remove(), 500);
                                    }, 5000);
                                }
                                
                                // Bouton
                                if (btnLocate) {
                                    btnLocate.innerHTML = '<i class="fas fa-check"></i> Localisé';
                                    setTimeout(() => {
                                        btnLocate.innerHTML = '<i class="fas fa-location-arrow"></i> Me localiser';
                                        btnLocate.disabled = false;
                                    }, 2000);
                                }
                            },
                            function(error) {
                                console.error('❌ Erreur de localisation:', error);
                                
                                let errorMsg = '';
                                switch(error.code) {
                                    case error.PERMISSION_DENIED:
                                        errorMsg = "Vous avez refusé l'accès à votre position.";
                                        break;
                                    case error.POSITION_UNAVAILABLE:
                                        errorMsg = "Position indisponible.";
                                        break;
                                    case error.TIMEOUT:
                                        errorMsg = "La demande a expiré.";
                                        break;
                                    default:
                                        errorMsg = "Erreur inconnue.";
                                }
                                
                                alert('❌ Impossible de vous localiser.\n\n' + errorMsg);
                                
                                if (btnLocate) {
                                    btnLocate.innerHTML = '<i class="fas fa-location-arrow"></i> Me localiser';
                                    btnLocate.disabled = false;
                                }
                            },
                            {
                                enableHighAccuracy: true,
                                timeout: 10000,
                                maximumAge: 0
                            }
                        );
                    } else {
                        alert('❌ Votre navigateur ne supporte pas la géolocalisation');
                        if (btnLocate) {
                            btnLocate.innerHTML = '<i class="fas fa-location-arrow"></i> Me localiser';
                            btnLocate.disabled = false;
                        }
                    }
                };
                
            } catch (error) {
                console.error('❌ Erreur lors de l\'initialisation de la carte:', error);
            }
        }
        
        try {
            const favoris = JSON.parse(localStorage.getItem('favoris') || '[]');
            document.getElementById('favorisCount').textContent = favoris.length;
        } catch (e) {
            console.error('Erreur favoris:', e);
        }
    </script>
</body>
</html>