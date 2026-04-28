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

// Récupérer l'historique des avis
$mesAvis = getAvisUtilisateur($pdo, $_SESSION['user_id']);

// Statistiques de l'utilisateur
$statsQuery = $pdo->prepare("
    SELECT 
        COUNT(*) as total_avis,
        AVG(note) as note_moyenne,
        MIN(date_avis) as premier_avis,
        MAX(date_avis) as dernier_avis
    FROM avis
    WHERE id_user = ?
");
$statsQuery->execute([$_SESSION['user_id']]);
$stats = $statsQuery->fetch(PDO::FETCH_ASSOC);

// Distribution des notes
$distributionQuery = $pdo->prepare("
    SELECT 
        note,
        COUNT(*) as count
    FROM avis
    WHERE id_user = ?
    GROUP BY note
    ORDER BY note DESC
");
$distributionQuery->execute([$_SESSION['user_id']]);
$distribution = $distributionQuery->fetchAll(PDO::FETCH_ASSOC);

// Stations visitées (via avis)
$stationsVisiteesQuery = $pdo->prepare("
    SELECT DISTINCT
        s.id_station,
        s.nom_station,
        e.nom_entreprise,
        COUNT(a.id_avis) as nb_visites
    FROM avis a
    JOIN station s ON a.id_station = s.id_station
    LEFT JOIN entreprise e ON s.id_entreprise = e.id_entreprise
    WHERE a.id_user = ?
    GROUP BY s.id_station
    ORDER BY nb_visites DESC
");
$stationsVisiteesQuery->execute([$_SESSION['user_id']]);
$stationsVisitees = $stationsVisiteesQuery->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mon Historique - StationAdmin</title>
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Styles -->
    <link rel="stylesheet" href="../assets/css/client_style.css">
    
    <style>
        .timeline {
            position: relative;
            padding: 20px 0;
        }

        .timeline::before {
            content: '';
            position: absolute;
            left: 50px;
            top: 0;
            bottom: 0;
            width: 3px;
            background: linear-gradient(to bottom, var(--primary), var(--secondary));
        }

        .timeline-item {
            position: relative;
            padding-left: 90px;
            margin-bottom: 30px;
        }

        .timeline-marker {
            position: absolute;
            left: 35px;
            width: 30px;
            height: 30px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            border: 4px solid var(--card-bg);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 14px;
            z-index: 2;
        }

        .timeline-content {
            background-color: var(--card-bg);
            padding: 20px;
            border-radius: 15px;
            box-shadow: var(--shadow);
            transition: all 0.3s ease;
        }

        .timeline-content:hover {
            transform: translateX(5px);
            box-shadow: var(--shadow-lg);
        }

        .timeline-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
            padding-bottom: 10px;
            border-bottom: 1px solid var(--border-color);
        }

        .timeline-title {
            font-size: 18px;
            font-weight: 700;
            color: var(--text-primary);
        }

        .timeline-date {
            font-size: 13px;
            color: var(--text-secondary);
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .timeline-body {
            margin-bottom: 15px;
        }

        .station-badge {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background-color: var(--light);
            padding: 8px 15px;
            border-radius: 20px;
            font-size: 14px;
            font-weight: 600;
            color: var(--text-primary);
            margin-bottom: 10px;
        }

        .rating-display {
            display: flex;
            gap: 5px;
            font-size: 20px;
            margin-bottom: 10px;
        }

        .rating-display i {
            color: var(--warning);
        }

        .rating-display i.empty {
            color: var(--border-color);
        }

        .comment-text {
            color: var(--text-secondary);
            font-size: 15px;
            line-height: 1.6;
            font-style: italic;
        }

        .stats-overview {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-overview-card {
            background-color: var(--card-bg);
            padding: 20px;
            border-radius: 15px;
            box-shadow: var(--shadow);
            text-align: center;
        }

        .stat-overview-icon {
            width: 60px;
            height: 60px;
            margin: 0 auto 15px;
            border-radius: 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 28px;
        }

        .stat-overview-icon.purple {
            background: linear-gradient(135deg, var(--secondary), #764ba2);
            color: white;
        }

        .stat-overview-icon.green {
            background: linear-gradient(135deg, var(--success), #38A169);
            color: white;
        }

        .stat-overview-icon.blue {
            background: linear-gradient(135deg, var(--info), #3182ce);
            color: white;
        }

        .stat-overview-icon.orange {
            background: linear-gradient(135deg, var(--warning), #DD6B20);
            color: white;
        }

        .stat-overview-value {
            font-size: 32px;
            font-weight: 700;
            color: var(--text-primary);
            margin-bottom: 5px;
        }

        .stat-overview-label {
            font-size: 13px;
            color: var(--text-secondary);
            text-transform: uppercase;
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

        .stations-visited {
            background-color: var(--card-bg);
            padding: 25px;
            border-radius: 15px;
            box-shadow: var(--shadow);
            margin-bottom: 30px;
        }

        .station-visit-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 15px;
            background-color: var(--light);
            border-radius: 10px;
            margin-bottom: 10px;
            transition: all 0.3s ease;
        }

        .station-visit-item:hover {
            background-color: var(--border-color);
            transform: translateX(5px);
        }

        .station-visit-info {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .station-visit-icon {
            width: 45px;
            height: 45px;
            border-radius: 12px;
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 20px;
        }

        .station-visit-name {
            font-weight: 600;
            color: var(--text-primary);
            font-size: 16px;
        }

        .station-visit-company {
            font-size: 13px;
            color: var(--text-secondary);
        }

        .visit-count {
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            color: white;
            padding: 8px 16px;
            border-radius: 20px;
            font-weight: 700;
            font-size: 14px;
        }

        .empty-history {
            background-color: var(--card-bg);
            padding: 60px 20px;
            border-radius: 15px;
            box-shadow: var(--shadow);
            text-align: center;
        }

        .empty-history i {
            font-size: 64px;
            color: var(--border-color);
            margin-bottom: 20px;
        }

        .empty-history h3 {
            font-size: 24px;
            color: var(--text-primary);
            margin-bottom: 10px;
        }

        .empty-history p {
            color: var(--text-secondary);
            margin-bottom: 20px;
        }

        .filter-tabs {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
        }

        .filter-tab {
            padding: 10px 20px;
            background-color: var(--light);
            border: 1px solid var(--border-color);
            border-radius: 10px;
            cursor: pointer;
            transition: all 0.3s ease;
            font-weight: 600;
            color: var(--text-secondary);
        }

        .filter-tab.active {
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            color: white;
            border-color: transparent;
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
                    <h1><i class="fas fa-history"></i> Mon Historique</h1>
                    <p>Retrouvez toutes vos activités et interactions</p>
                </div>
                <div class="welcome-illustration">
                    <div class="animated-icon"><i class="fas fa-clock"></i></div>
                </div>
            </div>

            <!-- Statistics Overview -->
            <div class="stats-overview">
                <div class="stat-overview-card">
                    <div class="stat-overview-icon purple">
                        <i class="fas fa-comment"></i>
                    </div>
                    <div class="stat-overview-value"><?= $stats['total_avis'] ?></div>
                    <div class="stat-overview-label">Avis Publiés</div>
                </div>

                <div class="stat-overview-card">
                    <div class="stat-overview-icon green">
                        <i class="fas fa-star"></i>
                    </div>
                    <div class="stat-overview-value">
                        <?= $stats['total_avis'] > 0 ? number_format($stats['note_moyenne'], 1) : '0.0' ?>
                    </div>
                    <div class="stat-overview-label">Note Moyenne Donnée</div>
                </div>

                <div class="stat-overview-card">
                    <div class="stat-overview-icon blue">
                        <i class="fas fa-gas-pump"></i>
                    </div>
                    <div class="stat-overview-value"><?= count($stationsVisitees) ?></div>
                    <div class="stat-overview-label">Stations Visitées</div>
                </div>

                <div class="stat-overview-card">
                    <div class="stat-overview-icon orange">
                        <i class="fas fa-calendar"></i>
                    </div>
                    <div class="stat-overview-value">
                        <?php 
                        if ($stats['premier_avis']) {
                            $date1 = new DateTime($stats['premier_avis']);
                            $date2 = new DateTime();
                            $interval = $date1->diff($date2);
                            echo $interval->days;
                        } else {
                            echo '0';
                        }
                        ?>
                    </div>
                    <div class="stat-overview-label">Jours Actif</div>
                </div>
            </div>

            <!-- Charts -->
            <?php if (!empty($distribution)): ?>
                <div class="chart-container">
                    <h3 class="chart-title">
                        <i class="fas fa-chart-pie"></i>
                        Distribution de mes notes
                    </h3>
                    <canvas id="distributionChart" height="80"></canvas>
                </div>
            <?php endif; ?>

            <!-- Stations Visited -->
            <?php if (!empty($stationsVisitees)): ?>
                <div class="stations-visited">
                    <h3 class="chart-title">
                        <i class="fas fa-map-marker-alt"></i>
                        Mes stations favorites
                    </h3>
                    <?php foreach ($stationsVisitees as $station): ?>
                        <div class="station-visit-item">
                            <div class="station-visit-info">
                                <div class="station-visit-icon">
                                    <i class="fas fa-gas-pump"></i>
                                </div>
                                <div>
                                    <div class="station-visit-name"><?= htmlspecialchars($station['nom_station']) ?></div>
                                    <div class="station-visit-company"><?= htmlspecialchars($station['nom_entreprise']) ?></div>
                                </div>
                            </div>
                            <div class="visit-count">
                                <i class="fas fa-eye"></i> <?= $station['nb_visites'] ?> visite<?= $station['nb_visites'] > 1 ? 's' : '' ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <!-- Filter Tabs -->
            <div class="filter-tabs">
                <button class="filter-tab active" onclick="filterTimeline('all')">
                    <i class="fas fa-list"></i> Tout
                </button>
                <button class="filter-tab" onclick="filterTimeline('avis')">
                    <i class="fas fa-comment"></i> Avis (<?= count($mesAvis) ?>)
                </button>
                <button class="filter-tab" onclick="filterTimeline('stations')">
                    <i class="fas fa-gas-pump"></i> Stations (<?= count($stationsVisitees) ?>)
                </button>
            </div>

            <!-- Timeline -->
            <?php if (empty($mesAvis)): ?>
                <div class="empty-history">
                    <i class="fas fa-history"></i>
                    <h3>Aucun historique</h3>
                    <p>Vous n'avez pas encore d'activités. Commencez par laisser un avis !</p>
                    <a href="../avis.php" class="btn-search">
                        <i class="fas fa-plus"></i> Laisser un avis
                    </a>
                </div>
            <?php else: ?>
                <div class="timeline">
                    <?php foreach ($mesAvis as $avis): ?>
                        <div class="timeline-item" data-type="avis">
                            <div class="timeline-marker">
                                <i class="fas fa-comment"></i>
                            </div>
                            <div class="timeline-content">
                                <div class="timeline-header">
                                    <div class="timeline-title">Avis publié</div>
                                    <div class="timeline-date">
                                        <i class="fas fa-calendar"></i>
                                        <?= date('d/m/Y à H:i', strtotime($avis['date_avis'])) ?>
                                    </div>
                                </div>
                                <div class="timeline-body">
                                    <div class="station-badge">
                                        <i class="fas fa-gas-pump"></i>
                                        <?= htmlspecialchars($avis['nom_station']) ?>
                                        <span style="color: var(--text-secondary);">•</span>
                                        <?= htmlspecialchars($avis['nom_entreprise']) ?>
                                    </div>
                                    
                                    <div class="rating-display">
                                        <?php for ($i = 1; $i <= 5; $i++): ?>
                                            <i class="fas fa-star <?= $i <= $avis['note'] ? '' : 'empty' ?>"></i>
                                        <?php endfor; ?>
                                        <span style="color: var(--text-primary); font-weight: 700; margin-left: 8px;">
                                            <?= $avis['note'] ?>/5
                                        </span>
                                    </div>
                                    
                                    <?php if ($avis['commentaire']): ?>
                                        <div class="comment-text">
                                            "<?= htmlspecialchars($avis['commentaire']) ?>"
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </main>

    <!-- Footer -->
    <?php include '../includes/footer.php'; ?>

    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="../assets/js/client_app.js"></script>
    <script>
        // Distribution chart
        <?php if (!empty($distribution)): ?>
        const distributionData = <?= json_encode($distribution) ?>;
        
        const ctx = document.getElementById('distributionChart').getContext('2d');
        new Chart(ctx, {
            type: 'doughnut',
            data: {
                labels: distributionData.map(d => d.note + ' étoiles'),
                datasets: [{
                    data: distributionData.map(d => d.count),
                    backgroundColor: [
                        'rgba(74, 144, 226, 0.8)',
                        'rgba(102, 126, 234, 0.8)',
                        'rgba(72, 187, 120, 0.8)',
                        'rgba(237, 137, 54, 0.8)',
                        'rgba(245, 101, 101, 0.8)'
                    ],
                    borderColor: '#fff',
                    borderWidth: 2
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: true,
                plugins: {
                    legend: {
                        position: 'right'
                    }
                }
            }
        });
        <?php endif; ?>

        // Filter timeline
        function filterTimeline(type) {
            const items = document.querySelectorAll('.timeline-item');
            const tabs = document.querySelectorAll('.filter-tab');

            tabs.forEach((tab, index) => {
                if ((type === 'all' && index === 0) ||
                    (type === 'avis' && index === 1) ||
                    (type === 'stations' && index === 2)) {
                    tab.classList.add('active');
                } else {
                    tab.classList.remove('active');
                }
            });

            items.forEach(item => {
                if (type === 'all' || item.dataset.type === type) {
                    item.style.display = 'block';
                } else {
                    item.style.display = 'none';
                }
            });
        }
    </script>
</body>
</html>
