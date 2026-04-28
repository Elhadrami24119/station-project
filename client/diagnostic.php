<?php
session_start();

// Vérification de l'authentification
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'client') {
    header('Location: ../login.php');
    exit();
}

// Inclusion des fichiers
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/includes/functions_client.php';

// Test de connexion
try {
    $testQuery = $pdo->query("SELECT 1");
    $dbConnected = true;
} catch (PDOException $e) {
    $dbConnected = false;
    $dbError = $e->getMessage();
}

// Récupérer les statistiques
$stats = getClientDashboardStats($pdo);
$topStations = getClientTopStations($pdo, 5);
$allStations = getClientAllStations($pdo);

?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Diagnostic - Dashboard Client</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            padding: 20px;
            min-height: 100vh;
        }
        
        .container {
            max-width: 1200px;
            margin: 0 auto;
        }
        
        .header {
            background: white;
            padding: 30px;
            border-radius: 15px;
            margin-bottom: 20px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
        }
        
        .header h1 {
            color: #2D3748;
            margin-bottom: 10px;
        }
        
        .header p {
            color: #718096;
        }
        
        .diagnostic-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
            margin-bottom: 20px;
        }
        
        .diagnostic-card {
            background: white;
            padding: 25px;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
        }
        
        .diagnostic-card h2 {
            color: #2D3748;
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .status {
            padding: 8px 16px;
            border-radius: 20px;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            margin: 5px 0;
        }
        
        .status.success {
            background: #F0FFF4;
            color: #22543D;
        }
        
        .status.error {
            background: #FFF5F5;
            color: #742A2A;
        }
        
        .status.warning {
            background: #FFFAF0;
            color: #744210;
        }
        
        .info-item {
            padding: 10px 0;
            border-bottom: 1px solid #E2E8F0;
        }
        
        .info-item:last-child {
            border-bottom: none;
        }
        
        .info-label {
            font-weight: 600;
            color: #4A5568;
            display: block;
            margin-bottom: 5px;
        }
        
        .info-value {
            color: #2D3748;
            font-size: 18px;
        }
        
        .station-list {
            max-height: 300px;
            overflow-y: auto;
            margin-top: 10px;
        }
        
        .station-item {
            padding: 10px;
            background: #F7FAFC;
            margin-bottom: 10px;
            border-radius: 8px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .btn-test {
            display: inline-block;
            padding: 12px 24px;
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            text-decoration: none;
            border-radius: 10px;
            font-weight: 600;
            margin-top: 15px;
            transition: transform 0.3s;
        }
        
        .btn-test:hover {
            transform: translateY(-2px);
        }
        
        code {
            background: #2D3748;
            color: #48BB78;
            padding: 2px 6px;
            border-radius: 4px;
            font-family: monospace;
        }
        
        .alert {
            padding: 15px;
            border-radius: 10px;
            margin: 15px 0;
            display: flex;
            align-items: start;
            gap: 12px;
        }
        
        .alert.info {
            background: #EBF8FF;
            color: #2C5282;
            border-left: 4px solid #4299E1;
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Header -->
        <div class="header">
            <h1><i class="fas fa-stethoscope"></i> Diagnostic du Dashboard Client</h1>
            <p>Vérification de tous les composants et données</p>
        </div>

        <!-- Diagnostic Grid -->
        <div class="diagnostic-grid">
            <!-- Base de données -->
            <div class="diagnostic-card">
                <h2><i class="fas fa-database"></i> Base de Données</h2>
                
                <div class="info-item">
                    <span class="info-label">Connexion PDO</span>
                    <?php if ($dbConnected): ?>
                        <span class="status success">
                            <i class="fas fa-check-circle"></i> Connecté
                        </span>
                    <?php else: ?>
                        <span class="status error">
                            <i class="fas fa-times-circle"></i> Erreur
                        </span>
                        <p style="color: #E53E3E; font-size: 13px; margin-top: 5px;">
                            <?= htmlspecialchars($dbError ?? '') ?>
                        </p>
                    <?php endif; ?>
                </div>
                
                <div class="info-item">
                    <span class="info-label">Base de données</span>
                    <span class="info-value"><code><?= DB_NAME ?></code></span>
                </div>
                
                <div class="info-item">
                    <span class="info-label">Hôte</span>
                    <span class="info-value"><code><?= DB_HOST ?></code></span>
                </div>
            </div>

            <!-- Statistiques -->
            <div class="diagnostic-card">
                <h2><i class="fas fa-chart-bar"></i> Statistiques</h2>
                
                <div class="info-item">
                    <span class="info-label">Total Stations</span>
                    <span class="info-value"><?= $stats['totalStations'] ?></span>
                    <?php if ($stats['totalStations'] == 0): ?>
                        <span class="status warning">
                            <i class="fas fa-exclamation-triangle"></i> Aucune donnée
                        </span>
                    <?php else: ?>
                        <span class="status success">
                            <i class="fas fa-check"></i> OK
                        </span>
                    <?php endif; ?>
                </div>
                
                <div class="info-item">
                    <span class="info-label">Total Carburants</span>
                    <span class="info-value"><?= $stats['totalCarburants'] ?></span>
                    <?php if ($stats['totalCarburants'] == 0): ?>
                        <span class="status warning">
                            <i class="fas fa-exclamation-triangle"></i> Aucune donnée
                        </span>
                    <?php else: ?>
                        <span class="status success">
                            <i class="fas fa-check"></i> OK
                        </span>
                    <?php endif; ?>
                </div>
                
                <div class="info-item">
                    <span class="info-label">Note Moyenne</span>
                    <span class="info-value"><?= number_format($stats['noteMoyenne'], 1) ?>/5</span>
                </div>
            </div>

            <!-- Top Stations -->
            <div class="diagnostic-card">
                <h2><i class="fas fa-trophy"></i> Top Stations</h2>
                
                <div class="info-item">
                    <span class="info-label">Stations chargées</span>
                    <span class="info-value"><?= count($topStations) ?></span>
                    <?php if (count($topStations) == 0): ?>
                        <span class="status warning">
                            <i class="fas fa-exclamation-triangle"></i> Aucune station
                        </span>
                    <?php else: ?>
                        <span class="status success">
                            <i class="fas fa-check"></i> OK
                        </span>
                    <?php endif; ?>
                </div>
                
                <?php if (!empty($topStations)): ?>
                    <div class="station-list">
                        <?php foreach ($topStations as $station): ?>
                            <div class="station-item">
                                <span><?= htmlspecialchars($station['nom_station']) ?></span>
                                <span style="color: #F59E0B;">
                                    <i class="fas fa-star"></i> <?= number_format($station['note_moyenne'], 1) ?>
                                </span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Toutes les Stations (pour carte) -->
            <div class="diagnostic-card">
                <h2><i class="fas fa-map-marked-alt"></i> Stations pour Carte</h2>
                
                <div class="info-item">
                    <span class="info-label">Total stations</span>
                    <span class="info-value"><?= count($allStations) ?></span>
                    <?php if (count($allStations) == 0): ?>
                        <span class="status error">
                            <i class="fas fa-times-circle"></i> Aucune station !
                        </span>
                    <?php else: ?>
                        <span class="status success">
                            <i class="fas fa-check"></i> OK
                        </span>
                    <?php endif; ?>
                </div>
                
                <div class="info-item">
                    <span class="info-label">Stations avec coordonnées GPS</span>
                    <?php 
                    $stationsAvecGPS = array_filter($allStations, function($s) {
                        return !empty($s['localisation']);
                    });
                    ?>
                    <span class="info-value"><?= count($stationsAvecGPS) ?></span>
                    <?php if (count($stationsAvecGPS) == 0): ?>
                        <span class="status warning">
                            <i class="fas fa-exclamation-triangle"></i> Aucune coordonnée
                        </span>
                    <?php endif; ?>
                </div>
                
                <?php if (!empty($allStations)): ?>
                    <div class="station-list">
                        <?php foreach (array_slice($allStations, 0, 5) as $station): ?>
                            <div class="station-item">
                                <span><?= htmlspecialchars($station['nom_station']) ?></span>
                                <span style="font-size: 12px; color: #718096;">
                                    <?= $station['localisation'] ? '📍 GPS OK' : '❌ Pas de GPS' ?>
                                </span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Fichiers -->
            <div class="diagnostic-card">
                <h2><i class="fas fa-folder"></i> Fichiers Requis</h2>
                
                <?php
                $files = [
                    'Config' => __DIR__ . '/../config/database.php',
                    'Functions' => __DIR__ . '/../includes/functions.php',
                    'Functions Client' => __DIR__ . '/includes/functions_client.php',
                    'CSS Client' => __DIR__ . '/assets/css/client_style.css',
                    'JS Client' => __DIR__ . '/assets/js/client_app.js',
                ];
                
                foreach ($files as $name => $path):
                    $exists = file_exists($path);
                ?>
                    <div class="info-item">
                        <span class="info-label"><?= $name ?></span>
                        <?php if ($exists): ?>
                            <span class="status success">
                                <i class="fas fa-check-circle"></i> Existe
                            </span>
                        <?php else: ?>
                            <span class="status error">
                                <i class="fas fa-times-circle"></i> Manquant
                            </span>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>

            <!-- Session -->
            <div class="diagnostic-card">
                <h2><i class="fas fa-user"></i> Session Utilisateur</h2>
                
                <div class="info-item">
                    <span class="info-label">ID Utilisateur</span>
                    <span class="info-value"><?= $_SESSION['user_id'] ?? 'Non défini' ?></span>
                </div>
                
                <div class="info-item">
                    <span class="info-label">Rôle</span>
                    <span class="info-value"><?= $_SESSION['role'] ?? 'Non défini' ?></span>
                    <?php if (($_SESSION['role'] ?? '') === 'client'): ?>
                        <span class="status success">
                            <i class="fas fa-check"></i> Client
                        </span>
                    <?php endif; ?>
                </div>
                
                <div class="info-item">
                    <span class="info-label">Nom</span>
                    <span class="info-value"><?= $_SESSION['user_name'] ?? 'Non défini' ?></span>
                </div>
            </div>
        </div>

        <!-- Recommandations -->
        <div class="diagnostic-card">
            <h2><i class="fas fa-lightbulb"></i> Recommandations</h2>
            
            <?php if ($stats['totalStations'] == 0): ?>
                <div class="alert info">
                    <i class="fas fa-info-circle" style="font-size: 24px;"></i>
                    <div>
                        <strong>Aucune donnée dans la base !</strong>
                        <p style="margin-top: 8px;">
                            Vous devez exécuter le script SQL <code>mastation_data_complete.sql</code> 
                            dans phpMyAdmin pour insérer les données de test.
                        </p>
                        <a href="http://localhost/phpmyadmin" target="_blank" class="btn-test">
                            <i class="fas fa-database"></i> Ouvrir phpMyAdmin
                        </a>
                    </div>
                </div>
            <?php else: ?>
                <div class="alert info">
                    <i class="fas fa-check-circle" style="font-size: 24px; color: #48BB78;"></i>
                    <div>
                        <strong>Tout semble bon !</strong>
                        <p style="margin-top: 8px;">
                            Toutes les données sont présentes. Le dashboard devrait fonctionner correctement.
                        </p>
                        <a href="index.php" class="btn-test">
                            <i class="fas fa-home"></i> Aller au Dashboard
                        </a>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>