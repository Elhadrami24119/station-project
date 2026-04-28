<?php
session_start();

// Vérification de l'authentification et du rôle client
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'client') {
    header('Location: ' . __DIR__ . '/../login.php');
    exit();
}

// Vérifier l'ID de la station
if (!isset($_GET['id'])) {
    header('Location: stations.php');
    exit();
}

$id_station = $_GET['id'];

// Inclusion des fichiers de configuration
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/includes/functions_client.php';

// Récupérer les informations du client
$stmt = $pdo->prepare("SELECT prenom, nom, email FROM utilisateur WHERE id_user = ?");
$stmt->execute([$_SESSION['user_id']]);
$client = $stmt->fetch(PDO::FETCH_ASSOC);

// Traitement du formulaire d'ajout d'avis
$message = '';
$messageType = '';

// Récupérer message de session (après redirect) - PRIORITÉ
if (isset($_SESSION['review_success'])) {
    $message = $_SESSION['review_success'];
    $messageType = 'success';
    unset($_SESSION['review_success']);
    // Supprimer aussi les autres pour éviter confusion
    unset($_SESSION['review_error']);
    unset($_SESSION['review_warning']);
} elseif (isset($_SESSION['review_error'])) {
    $message = $_SESSION['review_error'];
    $messageType = 'error';
    unset($_SESSION['review_error']);
    unset($_SESSION['review_success']);
    unset($_SESSION['review_warning']);
} elseif (isset($_SESSION['review_warning'])) {
    $message = $_SESSION['review_warning'];
    $messageType = 'warning';
    unset($_SESSION['review_warning']);
    unset($_SESSION['review_success']);
    unset($_SESSION['review_error']);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_review'])) {
    $note = $_POST['note'] ?? 0;
    $commentaire = trim($_POST['commentaire'] ?? '');
    
    if ($note >= 1 && $note <= 5 && !empty($commentaire)) {
        try {
            // Vérifier si l'utilisateur a déjà laissé un avis pour cette station
            $checkStmt = $pdo->prepare("SELECT id_avis FROM avis WHERE id_user = ? AND id_station = ?");
            $checkStmt->execute([$_SESSION['user_id'], $id_station]);
            
            if ($checkStmt->fetch()) {
                // Nettoyer toutes les variables de session avant d'en créer une nouvelle
                unset($_SESSION['review_success']);
                unset($_SESSION['review_error']);
                unset($_SESSION['review_warning']);
                
                $_SESSION['review_warning'] = 'Vous avez déjà laissé un avis pour cette station.';
                header("Location: station_detail.php?id=$id_station");
                exit();
            } else {
                // Insérer l'avis
                $insertStmt = $pdo->prepare("
                    INSERT INTO avis (id_user, id_station, note, commentaire, date_avis) 
                    VALUES (?, ?, ?, ?, NOW())
                ");
                $insertStmt->execute([$_SESSION['user_id'], $id_station, $note, $commentaire]);
                
                // Nettoyer toutes les variables de session avant d'en créer une nouvelle
                unset($_SESSION['review_success']);
                unset($_SESSION['review_error']);
                unset($_SESSION['review_warning']);
                
                // Redirection GET pour éviter le re-submit et le problème de carte
                $_SESSION['review_success'] = 'Votre avis a été ajouté avec succès !';
                header("Location: station_detail.php?id=$id_station");
                exit();
            }
        } catch (PDOException $e) {
            unset($_SESSION['review_success']);
            unset($_SESSION['review_error']);
            unset($_SESSION['review_warning']);
            
            $_SESSION['review_error'] = 'Erreur lors de l\'ajout de l\'avis.';
            error_log($e->getMessage());
            header("Location: station_detail.php?id=$id_station");
            exit();
        }
    } else {
        unset($_SESSION['review_success']);
        unset($_SESSION['review_error']);
        unset($_SESSION['review_warning']);
        
        $_SESSION['review_error'] = 'Veuillez remplir tous les champs correctement.';
        header("Location: station_detail.php?id=$id_station");
        exit();
    }
}

// Récupérer les détails de la station
$station = getClientStationDetails($pdo, $id_station);
if (!$station) {
    header('Location: stations.php');
    exit();
}

// Récupérer les prix des carburants
$prix = getClientPrixCarburantsStation($pdo, $id_station);

// Récupérer les avis
$avisQuery = $pdo->prepare("
    SELECT a.*, u.prenom, u.nom
    FROM avis a
    JOIN utilisateur u ON a.id_user = u.id_user
    WHERE a.id_station = ?
    ORDER BY a.date_avis DESC
");
$avisQuery->execute([$id_station]);
$avis = $avisQuery->fetchAll(PDO::FETCH_ASSOC);

// Vérifier si l'utilisateur a déjà un avis
$userHasReview = false;
foreach ($avis as $a) {
    if ($a['id_user'] == $_SESSION['user_id']) {
        $userHasReview = true;
        break;
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($station['nom_station']) ?> - StationAdmin</title>
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Leaflet -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    
    <!-- Styles -->
    <link rel="stylesheet" href="assets/css/client_style.css">
    
    <style>
        /* Hero Section */
        .detail-hero {
            background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%);
            border-radius: 20px;
            padding: 40px;
            margin-bottom: 30px;
            color: white;
            box-shadow: var(--shadow-lg);
            position: relative;
            overflow: hidden;
        }

        .detail-hero::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -20%;
            width: 400px;
            height: 400px;
            background: radial-gradient(circle, rgba(255,255,255,0.1) 0%, transparent 70%);
        }

        .hero-content {
            position: relative;
            z-index: 1;
            display: flex;
            justify-content: space-between;
            align-items: start;
            gap: 30px;
        }

        .hero-info {
            flex: 1;
        }

        .hero-title {
            font-size: 36px;
            font-weight: 800;
            margin: 0 0 15px 0;
        }

        .hero-subtitle {
            font-size: 18px;
            opacity: 0.95;
            margin-bottom: 15px;
        }

        .hero-rating {
            display: flex;
            align-items: center;
            gap: 15px;
            font-size: 18px;
            font-weight: 700;
        }

        .hero-stars i {
            color: #FFD700;
            font-size: 20px;
        }

        .hero-actions {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        .btn-hero {
            padding: 12px 24px;
            border-radius: 10px;
            border: none;
            font-weight: 600;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 10px;
            transition: all 0.3s;
            white-space: nowrap;
        }

        .btn-favorite-hero {
            background: rgba(255, 255, 255, 0.2);
            color: white;
            backdrop-filter: blur(10px);
        }

        .btn-favorite-hero:hover {
            background: rgba(255, 255, 255, 0.3);
        }

        .btn-directions-hero {
            background: white;
            color: var(--primary);
        }

        .btn-directions-hero:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
        }

        /* Content Layout */
        .content-layout {
            display: grid;
            grid-template-columns: 1fr 350px;
            gap: 30px;
        }

        .main-column {
            display: flex;
            flex-direction: column;
            gap: 30px;
        }

        .sidebar-column {
            display: flex;
            flex-direction: column;
            gap: 30px;
        }

        .section-card {
            background: var(--card-bg);
            border-radius: 15px;
            padding: 25px;
            box-shadow: var(--shadow);
        }

        .section-title {
            font-size: 22px;
            font-weight: 700;
            color: var(--text-primary);
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .section-title i {
            color: var(--primary);
        }

        /* Price Grid */
        .price-grid {
            display: grid;
            gap: 15px;
        }

        .price-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 20px;
            background: var(--light);
            border-radius: 12px;
            border-left: 4px solid var(--primary);
        }

        .fuel-name {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .fuel-icon {
            width: 45px;
            height: 45px;
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 20px;
        }

        .price-value {
            font-size: 28px;
            font-weight: 800;
            color: var(--success);
        }

        .price-unit {
            font-size: 13px;
            color: var(--text-secondary);
        }

        /* Map */
        #stationMap {
            height: 350px;
            border-radius: 12px;
            margin-top: 15px;
        }

        /* Reviews Section */
        .review-form-card {
            background: linear-gradient(135deg, rgba(74, 144, 226, 0.05), rgba(102, 126, 234, 0.05));
            border: 2px dashed var(--primary);
            border-radius: 15px;
            padding: 25px;
            margin-bottom: 25px;
        }

        .form-header {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 20px;
        }

        .form-header i {
            font-size: 28px;
            color: var(--primary);
        }

        .form-header h3 {
            font-size: 20px;
            font-weight: 700;
            color: var(--text-primary);
            margin: 0;
        }

        .rating-selector {
            display: flex;
            gap: 8px;
            margin-bottom: 20px;
        }

        .rating-star {
            font-size: 32px;
            color: #E2E8F0;
            cursor: pointer;
            transition: all 0.2s;
        }

        .rating-star:hover,
        .rating-star.selected {
            color: #FFD700;
            transform: scale(1.2);
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: var(--text-primary);
        }

        .form-control-textarea {
            width: 100%;
            padding: 15px;
            border: 1px solid var(--border-color);
            border-radius: 10px;
            font-size: 14px;
            font-family: inherit;
            color: var(--text-primary);
            background: var(--card-bg);
            resize: vertical;
            min-height: 120px;
        }

        .form-control-textarea:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(74, 144, 226, 0.1);
        }

        .btn-submit-review {
            width: 100%;
            padding: 14px;
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            color: white;
            border: none;
            border-radius: 10px;
            font-weight: 700;
            font-size: 16px;
            cursor: pointer;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }

        .btn-submit-review:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 20px rgba(74, 144, 226, 0.4);
        }

        .btn-submit-review:disabled {
            opacity: 0.6;
            cursor: not-allowed;
        }

        /* Alert Messages */
        .alert {
            padding: 15px 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 12px;
            animation: slideInDown 0.3s ease;
        }

        @keyframes slideInDown {
            from {
                opacity: 0;
                transform: translateY(-20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .alert-success {
            background: #D1FAE5;
            color: #065F46;
            border: 1px solid #10B981;
        }

        .alert-warning {
            background: #FEF3C7;
            color: #92400E;
            border: 1px solid #F59E0B;
        }

        .alert-error {
            background: #FEE2E2;
            color: #991B1B;
            border: 1px solid #EF4444;
        }

        .alert i {
            font-size: 20px;
        }

        /* Review Items */
        .avis-list {
            display: flex;
            flex-direction: column;
            gap: 20px;
        }

        .avis-item {
            background: var(--light);
            border-radius: 12px;
            padding: 20px;
            border-left: 4px solid var(--primary);
        }

        .avis-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 12px;
        }

        .avis-author {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .author-avatar {
            width: 45px;
            height: 45px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 700;
            font-size: 16px;
        }

        .author-name {
            font-weight: 700;
            color: var(--text-primary);
            font-size: 16px;
        }

        .avis-date {
            font-size: 13px;
            color: var(--text-secondary);
        }

        .avis-rating {
            display: flex;
            gap: 4px;
        }

        .avis-rating i {
            color: #FFD700;
            font-size: 18px;
        }

        .avis-rating i.far {
            color: #E2E8F0;
        }

        .avis-comment {
            color: var(--text-primary);
            line-height: 1.6;
            margin-top: 12px;
        }

        /* Info Grid */
        .info-grid {
            display: flex;
            flex-direction: column;
            gap: 15px;
        }

        .info-item {
            display: flex;
            gap: 12px;
        }

        .info-icon {
            width: 40px;
            height: 40px;
            background: var(--light);
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--primary);
            flex-shrink: 0;
        }

        .info-text {
            flex: 1;
        }

        .info-label {
            font-size: 13px;
            color: var(--text-secondary);
            margin-bottom: 2px;
        }

        .info-value {
            font-size: 15px;
            font-weight: 600;
            color: var(--text-primary);
        }

        /* Responsive */
        @media (max-width: 1200px) {
            .content-layout {
                grid-template-columns: 1fr;
            }

            .sidebar-column {
                order: -1;
            }
        }

        @media (max-width: 768px) {
            .hero-content {
                flex-direction: column;
            }

            .hero-title {
                font-size: 28px;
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
            <!-- Hero Section -->
            <div class="detail-hero">
                <div class="hero-content">
                    <div class="hero-info">
                        <h1 class="hero-title"><?= htmlspecialchars($station['nom_station']) ?></h1>
                        <p class="hero-subtitle">
                            <i class="fas fa-building"></i>
                            <?= htmlspecialchars($station['nom_entreprise']) ?>
                        </p>
                        <?php if ($station['nb_avis'] > 0): ?>
                            <div class="hero-rating">
                                <div class="hero-stars">
                                    <?php 
                                    $note = round($station['note_moyenne']);
                                    for ($i = 1; $i <= 5; $i++): 
                                    ?>
                                        <i class="fas fa-star"></i>
                                    <?php endfor; ?>
                                </div>
                                <span><?= number_format($station['note_moyenne'], 1) ?></span>
                                <span style="opacity: 0.9;">(<?= $station['nb_avis'] ?> avis)</span>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="hero-actions">
                        <button class="btn-hero btn-favorite-hero" onclick="toggleFavoris(<?= $station['id_station'] ?>)">
                            <i class="fas fa-heart"></i>
                            Ajouter aux favoris
                        </button>
                        <button class="btn-hero btn-directions-hero" onclick="getDirections()">
                            <i class="fas fa-directions"></i>
                            Obtenir l'itinéraire
                        </button>
                    </div>
                </div>
            </div>

            <!-- Content Layout -->
            <div class="content-layout">
                <!-- Main Column -->
                <div class="main-column">
                    <!-- Prix des carburants -->
                    <div class="section-card">
                        <h2 class="section-title">
                            <i class="fas fa-gas-pump"></i>
                            Prix des carburants
                        </h2>
                        <?php if (empty($prix)): ?>
                            <p style="color: var(--text-secondary);">Aucun prix disponible</p>
                        <?php else: ?>
                            <div class="price-grid">
                                <?php foreach ($prix as $p): ?>
                                    <div class="price-item">
                                        <div class="fuel-name">
                                            <div class="fuel-icon">
                                                <i class="fas fa-oil-can"></i>
                                            </div>
                                            <span><?= htmlspecialchars($p['nom_carburant']) ?></span>
                                        </div>
                                        <div style="text-align: right;">
                                            <div class="price-value"><?= number_format($p['prix'], 2) ?></div>
                                            <div class="price-unit">MRU / Litre</div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- Carte -->
                    <div class="section-card">
                        <h2 class="section-title">
                            <i class="fas fa-map-marked-alt"></i>
                            Localisation
                        </h2>
                        <div id="stationMap"></div>
                    </div>

                    <!-- Avis -->
                    <div class="section-card">
                        <h2 class="section-title">
                            <i class="fas fa-comments"></i>
                            Avis clients (<?= count($avis) ?>)
                        </h2>

                        <!-- Message Alert -->
                        <?php if (!empty($message)): ?>
                            <div class="alert alert-<?= $messageType ?>">
                                <i class="fas fa-<?= $messageType === 'success' ? 'check-circle' : ($messageType === 'warning' ? 'exclamation-triangle' : 'times-circle') ?>"></i>
                                <span><?= htmlspecialchars($message) ?></span>
                            </div>
                        <?php endif; ?>

                        <!-- Review Form -->
                        <?php if (!$userHasReview): ?>
                            <div class="review-form-card">
                                <div class="form-header">
                                    <i class="fas fa-pen-to-square"></i>
                                    <h3>Laisser un avis</h3>
                                </div>

                                <form method="POST" action="" id="reviewForm">
                                    <input type="hidden" name="add_review" value="1">
                                    <input type="hidden" name="note" id="noteInput" value="0">

                                    <div class="form-group">
                                        <label>Votre note <span style="color: var(--danger);">*</span></label>
                                        <div class="rating-selector" id="ratingSelector">
                                            <i class="fas fa-star rating-star" data-rating="1"></i>
                                            <i class="fas fa-star rating-star" data-rating="2"></i>
                                            <i class="fas fa-star rating-star" data-rating="3"></i>
                                            <i class="fas fa-star rating-star" data-rating="4"></i>
                                            <i class="fas fa-star rating-star" data-rating="5"></i>
                                        </div>
                                    </div>

                                    <div class="form-group">
                                        <label for="commentaire">Votre commentaire <span style="color: var(--danger);">*</span></label>
                                        <textarea 
                                            name="commentaire" 
                                            id="commentaire" 
                                            class="form-control-textarea" 
                                            placeholder="Partagez votre expérience avec cette station..."
                                            required
                                        ></textarea>
                                    </div>

                                    <button type="submit" class="btn-submit-review" id="submitBtn">
                                        <i class="fas fa-paper-plane"></i>
                                        <span>Publier mon avis</span>
                                    </button>
                                </form>
                            </div>
                        <?php else: ?>
                            <div class="alert alert-warning">
                                <i class="fas fa-info-circle"></i>
                                <span>Vous avez déjà laissé un avis pour cette station.</span>
                            </div>
                        <?php endif; ?>

                        <!-- Reviews List -->
                        <div class="avis-list">
                            <?php if (empty($avis)): ?>
                                <p style="color: var(--text-secondary); text-align: center; padding: 20px;">
                                    Aucun avis pour le moment. Soyez le premier à donner votre avis !
                                </p>
                            <?php else: ?>
                                <?php foreach ($avis as $a): ?>
                                    <div class="avis-item">
                                        <div class="avis-header">
                                            <div class="avis-author">
                                                <div class="author-avatar">
                                                    <?= strtoupper(substr($a['prenom'], 0, 1) . substr($a['nom'], 0, 1)) ?>
                                                </div>
                                                <div>
                                                    <div class="author-name"><?= htmlspecialchars($a['prenom'] . ' ' . $a['nom']) ?></div>
                                                    <div class="avis-date"><?= date('d/m/Y', strtotime($a['date_avis'])) ?></div>
                                                </div>
                                            </div>
                                            <div class="avis-rating">
                                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                                    <i class="fas fa-star <?= $i <= $a['note'] ? '' : 'far' ?>"></i>
                                                <?php endfor; ?>
                                            </div>
                                        </div>
                                        <div class="avis-comment"><?= nl2br(htmlspecialchars($a['commentaire'])) ?></div>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Sidebar Column -->
                <div class="sidebar-column">
                    <!-- Informations -->
                    <div class="section-card">
                        <h2 class="section-title">
                            <i class="fas fa-info-circle"></i>
                            Informations
                        </h2>
                        <div class="info-grid">
                            <div class="info-item">
                                <div class="info-icon">
                                    <i class="fas fa-building"></i>
                                </div>
                                <div class="info-text">
                                    <div class="info-label">Entreprise</div>
                                    <div class="info-value"><?= htmlspecialchars($station['nom_entreprise']) ?></div>
                                </div>
                            </div>

                            <?php if (!empty($station['entreprise_adresse'])): ?>
                                <div class="info-item">
                                    <div class="info-icon">
                                        <i class="fas fa-map-marker-alt"></i>
                                    </div>
                                    <div class="info-text">
                                        <div class="info-label">Adresse</div>
                                        <div class="info-value"><?= htmlspecialchars($station['entreprise_adresse']) ?></div>
                                    </div>
                                </div>
                            <?php endif; ?>

                            <?php if (!empty($station['entreprise_telephone'])): ?>
                                <div class="info-item">
                                    <div class="info-icon">
                                        <i class="fas fa-phone"></i>
                                    </div>
                                    <div class="info-text">
                                        <div class="info-label">Téléphone</div>
                                        <div class="info-value"><?= htmlspecialchars($station['entreprise_telephone']) ?></div>
                                    </div>
                                </div>
                            <?php endif; ?>

                            <?php if (!empty($station['localisation'])): ?>
                                <div class="info-item">
                                    <div class="info-icon">
                                        <i class="fas fa-location-dot"></i>
                                    </div>
                                    <div class="info-text">
                                        <div class="info-label">Coordonnées GPS</div>
                                        <div class="info-value"><?= htmlspecialchars($station['localisation']) ?></div>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <!-- Footer -->
    <?php include 'includes/footer.php'; ?>

    <!-- Scripts -->
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script src="assets/js/client_app.js"></script>
    <script>
        // Rating Selector
        const ratingStars = document.querySelectorAll('.rating-star');
        const noteInput = document.getElementById('noteInput');
        let selectedRating = 0;

        ratingStars.forEach(star => {
            star.addEventListener('click', function() {
                selectedRating = parseInt(this.dataset.rating);
                noteInput.value = selectedRating;
                updateStars();
            });

            star.addEventListener('mouseenter', function() {
                const hoverRating = parseInt(this.dataset.rating);
                highlightStars(hoverRating);
            });
        });

        document.getElementById('ratingSelector').addEventListener('mouseleave', function() {
            highlightStars(selectedRating);
        });

        function updateStars() {
            highlightStars(selectedRating);
        }

        function highlightStars(rating) {
            ratingStars.forEach((star, index) => {
                if (index < rating) {
                    star.classList.add('selected');
                } else {
                    star.classList.remove('selected');
                }
            });
        }

        // Form Validation
        document.getElementById('reviewForm').addEventListener('submit', function(e) {
            if (selectedRating === 0) {
                e.preventDefault();
                alert('Veuillez sélectionner une note');
                return false;
            }

            const commentaire = document.getElementById('commentaire').value.trim();
            if (commentaire.length < 10) {
                e.preventDefault();
                alert('Votre commentaire doit contenir au moins 10 caractères');
                return false;
            }
        });

        // Initialize Map
        <?php if (!empty($station['localisation'])): ?>
            const coords = "<?= $station['localisation'] ?>".split(',');
            if (coords.length === 2) {
                const lat = parseFloat(coords[0].trim());
                const lon = parseFloat(coords[1].trim());

                if (!isNaN(lat) && !isNaN(lon)) {
                    const map = L.map('stationMap').setView([lat, lon], 15);

                    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                        attribution: '© OpenStreetMap contributors'
                    }).addTo(map);

                    const marker = L.marker([lat, lon], {
                        icon: L.divIcon({
                            html: '<div style="background: #4A90E2; color: white; width: 40px; height: 40px; border-radius: 50%; display: flex; align-items: center; justify-content: center; border: 3px solid white; box-shadow: 0 4px 15px rgba(0,0,0,0.3);"><i class="fas fa-gas-pump" style="font-size: 20px;"></i></div>',
                            className: '',
                            iconSize: [40, 40],
                            iconAnchor: [20, 20]
                        })
                    }).addTo(map);

                    marker.bindPopup(`<strong><?= htmlspecialchars($station['nom_station']) ?></strong>`).openPopup();

                    // Get Directions Function
                    window.getDirections = function() {
                        window.open(`https://www.google.com/maps/dir/?api=1&destination=${lat},${lon}`, '_blank');
                    };
                }
            }
        <?php endif; ?>

        // Auto-scroll to message if present
        <?php if (!empty($message)): ?>
            setTimeout(() => {
                document.querySelector('.alert')?.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }, 300);
        <?php endif; ?>
    </script>
</body>
</html>