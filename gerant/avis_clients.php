<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'gerant') {
    header('Location: ../login.php'); exit();
}
require_once __DIR__ . '/../config/database.php';
$id_station = $_SESSION['station_id'];

// Stats avis
$stmt = $pdo->prepare("
    SELECT 
        COUNT(*) as total,
        AVG(note) as moyenne,
        SUM(CASE WHEN note = 5 THEN 1 ELSE 0 END) as cinq_etoiles,
        SUM(CASE WHEN note = 4 THEN 1 ELSE 0 END) as quatre_etoiles,
        SUM(CASE WHEN note = 3 THEN 1 ELSE 0 END) as trois_etoiles,
        SUM(CASE WHEN note <= 2 THEN 1 ELSE 0 END) as deux_moins
    FROM avis
    WHERE id_station = ?
");
$stmt->execute([$id_station]);
$stats = $stmt->fetch(PDO::FETCH_ASSOC);

// Liste avis
$stmt = $pdo->prepare("
    SELECT a.*, u.nom, u.prenom
    FROM avis a
    LEFT JOIN utilisateur u ON a.id_user = u.id_user
    WHERE a.id_station = ?
    ORDER BY a.date_avis DESC
    LIMIT 50
");
$stmt->execute([$id_station]);
$avis = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Évolution mensuelle
$stmt = $pdo->prepare("
    SELECT 
        DATE_FORMAT(date_avis, '%Y-%m') as mois,
        COUNT(*) as nombre,
        AVG(note) as moyenne
    FROM avis
    WHERE id_station = ?
    AND date_avis >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
    GROUP BY DATE_FORMAT(date_avis, '%Y-%m')
    ORDER BY mois
");
$stmt->execute([$id_station]);
$evolution = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Avis Clients - Gérant</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px;
        }
        .container { max-width: 1400px; margin: 0 auto; }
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
        .page-title h1 { font-size: 28px; color: #1E293B; }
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
        .btn-secondary { background: white; color: #2563EB; border: 2px solid #2563EB; }
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-bottom: 30px; }
        .stat-card {
            background: white;
            border-radius: 12px;
            padding: 20px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }
        .stat-value { font-size: 32px; font-weight: 800; color: #1E293B; margin-bottom: 5px; }
        .stat-label { font-size: 13px; color: #64748B; }
        .stars { color: #F59E0B; font-size: 24px; }
        .card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            margin-bottom: 25px;
        }
        .card-title { font-size: 20px; font-weight: 700; color: #1E293B; margin-bottom: 20px; }
        .chart-container { position: relative; height: 300px; }
        .avis-item {
            border: 1px solid #E2E8F0;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 15px;
        }
        .avis-header {
            display: flex;
            justify-content: space-between;
            align-items: start;
            margin-bottom: 12px;
        }
        .avis-author { font-weight: 700; color: #1E293B; }
        .avis-date { font-size: 13px; color: #64748B; }
        .avis-stars { color: #F59E0B; margin-bottom: 10px; }
        .avis-comment { color: #64748B; line-height: 1.6; }
        .rating-bar {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 8px;
        }
        .rating-label { width: 80px; font-size: 14px; color: #64748B; }
        .rating-progress {
            flex: 1;
            height: 8px;
            background: #E2E8F0;
            border-radius: 4px;
            overflow: hidden;
        }
        .rating-fill {
            height: 100%;
            background: linear-gradient(135deg, #F59E0B, #EF4444);
            transition: width 0.3s;
        }
        .rating-count { width: 50px; text-align: right; font-size: 14px; color: #64748B; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <div class="page-title">
                <h1><i class="fas fa-star"></i> Avis Clients</h1>
            </div>
            <a href="index.php" class="btn btn-secondary">
                <i class="fas fa-arrow-left"></i> Retour
            </a>
        </div>

        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-value"><?= $stats['total'] ?></div>
                <div class="stat-label"><i class="fas fa-comments"></i> Total Avis</div>
            </div>
            <div class="stat-card">
                <div class="stat-value">
                    <?= number_format($stats['moyenne'], 1) ?>
                    <span class="stars"><i class="fas fa-star"></i></span>
                </div>
                <div class="stat-label"><i class="fas fa-chart-line"></i> Note Moyenne</div>
            </div>
            <div class="stat-card">
                <div class="stat-value"><?= $stats['cinq_etoiles'] ?></div>
                <div class="stat-label"><i class="fas fa-heart"></i> 5 Étoiles</div>
            </div>
            <div class="stat-card">
                <div class="stat-value"><?= $stats['total'] > 0 ? round(($stats['cinq_etoiles'] / $stats['total']) * 100) : 0 ?>%</div>
                <div class="stat-label"><i class="fas fa-smile"></i> Taux Satisfaction</div>
            </div>
        </div>

        <div style="display: grid; grid-template-columns: 1fr 2fr; gap: 25px; margin-bottom: 25px;">
            <div class="card">
                <div class="card-title"><i class="fas fa-chart-bar"></i> Répartition Notes</div>
                <div style="padding: 20px 0;">
                    <div class="rating-bar">
                        <div class="rating-label">5 étoiles</div>
                        <div class="rating-progress">
                            <div class="rating-fill" style="width: <?= $stats['total'] > 0 ? ($stats['cinq_etoiles'] / $stats['total']) * 100 : 0 ?>%"></div>
                        </div>
                        <div class="rating-count"><?= $stats['cinq_etoiles'] ?></div>
                    </div>
                    <div class="rating-bar">
                        <div class="rating-label">4 étoiles</div>
                        <div class="rating-progress">
                            <div class="rating-fill" style="width: <?= $stats['total'] > 0 ? ($stats['quatre_etoiles'] / $stats['total']) * 100 : 0 ?>%"></div>
                        </div>
                        <div class="rating-count"><?= $stats['quatre_etoiles'] ?></div>
                    </div>
                    <div class="rating-bar">
                        <div class="rating-label">3 étoiles</div>
                        <div class="rating-progress">
                            <div class="rating-fill" style="width: <?= $stats['total'] > 0 ? ($stats['trois_etoiles'] / $stats['total']) * 100 : 0 ?>%"></div>
                        </div>
                        <div class="rating-count"><?= $stats['trois_etoiles'] ?></div>
                    </div>
                    <div class="rating-bar">
                        <div class="rating-label">≤2 étoiles</div>
                        <div class="rating-progress">
                            <div class="rating-fill" style="width: <?= $stats['total'] > 0 ? ($stats['deux_moins'] / $stats['total']) * 100 : 0 ?>%"></div>
                        </div>
                        <div class="rating-count"><?= $stats['deux_moins'] ?></div>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-title"><i class="fas fa-chart-line"></i> Évolution (6 mois)</div>
                <div class="chart-container">
                    <canvas id="evolutionChart"></canvas>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-title"><i class="fas fa-comments"></i> Derniers Avis (<?= count($avis) ?>)</div>
            <?php if (empty($avis)): ?>
                <div style="text-align: center; padding: 60px; color: #94A3B8;">
                    <i class="fas fa-comment-slash" style="font-size: 64px; margin-bottom: 20px; opacity: 0.3;"></i>
                    <p>Aucun avis client pour le moment</p>
                </div>
            <?php else: ?>
                <?php foreach ($avis as $a): ?>
                    <div class="avis-item">
                        <div class="avis-header">
                            <div>
                                <div class="avis-author">
                                    <?= $a['nom'] ? htmlspecialchars($a['prenom'] . ' ' . $a['nom']) : 'Client Anonyme' ?>
                                </div>
                                <div class="avis-date">
                                    <i class="fas fa-calendar"></i>
                                    <?= date('d/m/Y', strtotime($a['date_avis'])) ?>
                                </div>
                            </div>
                            <div class="avis-stars">
                                <?php for($i = 0; $i < 5; $i++): ?>
                                    <i class="fas fa-star<?= $i < $a['note'] ? '' : '-o' ?>"></i>
                                <?php endfor; ?>
                            </div>
                        </div>
                        <div class="avis-comment">
                            <?= nl2br(htmlspecialchars($a['commentaire'])) ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <script>
        new Chart(document.getElementById('evolutionChart'), {
            type: 'line',
            data: {
                labels: <?= json_encode(array_column($evolution, 'mois')) ?>,
                datasets: [{
                    label: 'Note Moyenne',
                    data: <?= json_encode(array_column($evolution, 'moyenne')) ?>,
                    borderColor: '#F59E0B',
                    backgroundColor: 'rgba(245, 158, 11, 0.1)',
                    tension: 0.4,
                    fill: true
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: { y: { min: 0, max: 5 } }
            }
        });
    </script>
</body>
</html>
