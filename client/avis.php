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

// Traitement de l'ajout d'un avis
$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'add':
                $result = ajouterClientAvis($pdo, $_SESSION['user_id'], $_POST['id_station'], $_POST['note'], $_POST['commentaire']);
                $message = $result['message'];
                $messageType = $result['success'] ? 'success' : 'danger';
                break;
            
            case 'edit':
                $result = modifierClientAvis($pdo, $_POST['id_avis'], $_SESSION['user_id'], $_POST['note'], $_POST['commentaire']);
                $message = $result['message'];
                $messageType = $result['success'] ? 'success' : 'danger';
                break;
            
            case 'delete':
                $result = supprimerClientAvis($pdo, $_POST['id_avis'], $_SESSION['user_id']);
                $message = $result['message'];
                $messageType = $result['success'] ? 'success' : 'danger';
                break;
        }
    }
}

// Récupérer les avis de l'utilisateur
$mesAvis = getClientAvisUtilisateur($pdo, $_SESSION['user_id']);

// Récupérer toutes les stations pour le formulaire
$stations = getClientAllStations($pdo);

// Statistiques
$totalAvis = count($mesAvis);
$noteMoyenne = $totalAvis > 0 ? array_sum(array_column($mesAvis, 'note')) / $totalAvis : 0;
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mes Avis - StationAdmin</title>
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Styles -->
    <link rel="stylesheet" href="assets/css/client_style.css">
    
    <style>
        .avis-container {
            display: grid;
            grid-template-columns: 400px 1fr;
            gap: 30px;
            align-items: start;
        }

        .avis-form-panel {
            background-color: var(--card-bg);
            padding: 25px;
            border-radius: 15px;
            box-shadow: var(--shadow);
            position: sticky;
            top: 160px;
        }

        .form-title {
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

        .form-label {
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
            font-family: 'Segoe UI', sans-serif;
        }

        .form-control:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(74, 144, 226, 0.1);
        }

        textarea.form-control {
            resize: vertical;
            min-height: 100px;
        }

        .rating-input {
            display: flex;
            gap: 10px;
            flex-direction: row-reverse;
            justify-content: flex-end;
            font-size: 32px;
        }

        .rating-input input {
            display: none;
        }

        .rating-input label {
            cursor: pointer;
            color: var(--border-color);
            transition: all 0.3s ease;
        }

        .rating-input label:hover,
        .rating-input label:hover ~ label,
        .rating-input input:checked ~ label {
            color: var(--warning);
            transform: scale(1.1);
        }

        .btn-submit {
            width: 100%;
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            color: white;
            border: none;
            padding: 14px;
            border-radius: 10px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s ease;
            font-size: 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }

        .btn-submit:hover {
            box-shadow: 0 5px 20px rgba(74, 144, 226, 0.4);
            transform: translateY(-2px);
        }

        .avis-list {
            display: flex;
            flex-direction: column;
            gap: 20px;
        }

        .stats-summary {
            background-color: var(--card-bg);
            padding: 25px;
            border-radius: 15px;
            box-shadow: var(--shadow);
            margin-bottom: 25px;
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 20px;
        }

        .stat-box {
            text-align: center;
            padding: 15px;
            background-color: var(--light);
            border-radius: 12px;
        }

        .stat-box-icon {
            width: 50px;
            height: 50px;
            margin: 0 auto 10px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
        }

        .stat-box-icon.purple {
            background: linear-gradient(135deg, var(--secondary), #764ba2);
            color: white;
        }

        .stat-box-icon.orange {
            background: linear-gradient(135deg, var(--warning), #DD6B20);
            color: white;
        }

        .stat-box-icon.blue {
            background: linear-gradient(135deg, var(--info), #3182ce);
            color: white;
        }

        .stat-box-value {
            font-size: 28px;
            font-weight: 700;
            color: var(--text-primary);
            margin-bottom: 5px;
        }

        .stat-box-label {
            font-size: 13px;
            color: var(--text-secondary);
        }

        .avis-card {
            background-color: var(--card-bg);
            border-radius: 15px;
            padding: 25px;
            box-shadow: var(--shadow);
            transition: all 0.3s ease;
            border-left: 4px solid var(--primary);
        }

        .avis-card:hover {
            transform: translateX(5px);
            box-shadow: var(--shadow-lg);
        }

        .avis-header {
            display: flex;
            justify-content: space-between;
            align-items: start;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid var(--border-color);
        }

        .avis-station {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .station-icon {
            width: 50px;
            height: 50px;
            border-radius: 12px;
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 22px;
        }

        .station-info h4 {
            font-size: 18px;
            font-weight: 700;
            color: var(--text-primary);
            margin-bottom: 5px;
        }

        .station-company {
            font-size: 14px;
            color: var(--text-secondary);
        }

        .avis-date {
            font-size: 13px;
            color: var(--text-secondary);
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .avis-rating {
            display: flex;
            gap: 5px;
            font-size: 20px;
            color: var(--warning);
            margin-bottom: 15px;
        }

        .avis-rating i.empty {
            color: var(--border-color);
        }

        .avis-comment {
            color: var(--text-secondary);
            line-height: 1.6;
            font-size: 15px;
            font-style: italic;
            margin-bottom: 15px;
        }

        .avis-actions {
            display: flex;
            gap: 10px;
        }

        .btn-edit, .btn-delete {
            padding: 8px 16px;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            border: none;
            font-size: 14px;
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .btn-edit {
            background-color: var(--info);
            color: white;
        }

        .btn-edit:hover {
            background-color: #3182ce;
            box-shadow: 0 4px 15px rgba(66, 153, 225, 0.4);
        }

        .btn-delete {
            background-color: var(--danger);
            color: white;
        }

        .btn-delete:hover {
            background-color: #C53030;
            box-shadow: 0 4px 15px rgba(245, 101, 101, 0.4);
        }

        .alert {
            padding: 15px 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .alert-success {
            background-color: #F0FFF4;
            color: #22543D;
            border-left: 4px solid var(--success);
        }

        .alert-danger {
            background-color: #FFF5F5;
            color: #742A2A;
            border-left: 4px solid var(--danger);
        }

        .empty-avis {
            background-color: var(--card-bg);
            padding: 60px 20px;
            border-radius: 15px;
            box-shadow: var(--shadow);
            text-align: center;
        }

        .empty-avis i {
            font-size: 64px;
            color: var(--border-color);
            margin-bottom: 20px;
        }

        .empty-avis h3 {
            font-size: 24px;
            color: var(--text-primary);
            margin-bottom: 10px;
        }

        .empty-avis p {
            color: var(--text-secondary);
        }

        @media (max-width: 1200px) {
            .avis-container {
                grid-template-columns: 1fr;
            }

            .avis-form-panel {
                position: relative;
                top: 0;
            }

            .stats-summary {
                grid-template-columns: 1fr;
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
            <!-- Page Header -->
            <div class="welcome-banner" style="margin-bottom: 30px;">
                <div class="welcome-content">
                    <h1><i class="fas fa-star"></i> Mes Avis</h1>
                    <p>Partagez votre expérience avec la communauté</p>
                </div>
                <div class="welcome-illustration">
                    <div class="animated-icon"><i class="fas fa-comment"></i></div>
                </div>
            </div>

            <?php if ($message): ?>
                <div class="alert alert-<?= $messageType ?>">
                    <i class="fas fa-<?= $messageType === 'success' ? 'check-circle' : 'exclamation-circle' ?>"></i>
                    <?= htmlspecialchars($message) ?>
                </div>
            <?php endif; ?>

            <!-- Container -->
            <div class="avis-container">
                <!-- Form Panel -->
                <div class="avis-form-panel">
                    <h3 class="form-title">
                        <i class="fas fa-pen"></i>
                        Laisser un avis
                    </h3>

                    <form method="POST" action="">
                        <input type="hidden" name="action" value="add">

                        <div class="form-group">
                            <label class="form-label">
                                <i class="fas fa-gas-pump"></i> Station
                            </label>
                            <select name="id_station" class="form-control" required>
                                <option value="">Sélectionnez une station</option>
                                <?php foreach ($stations as $station): ?>
                                    <option value="<?= $station['id_station'] ?>">
                                        <?= htmlspecialchars($station['nom_station']) ?> - 
                                        <?= htmlspecialchars($station['nom_entreprise']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="form-group">
                            <label class="form-label">
                                <i class="fas fa-star"></i> Note
                            </label>
                            <div class="rating-input">
                                <input type="radio" name="note" value="5" id="star5" required>
                                <label for="star5"><i class="fas fa-star"></i></label>
                                <input type="radio" name="note" value="4" id="star4">
                                <label for="star4"><i class="fas fa-star"></i></label>
                                <input type="radio" name="note" value="3" id="star3">
                                <label for="star3"><i class="fas fa-star"></i></label>
                                <input type="radio" name="note" value="2" id="star2">
                                <label for="star2"><i class="fas fa-star"></i></label>
                                <input type="radio" name="note" value="1" id="star1">
                                <label for="star1"><i class="fas fa-star"></i></label>
                            </div>
                        </div>

                        <div class="form-group">
                            <label class="form-label">
                                <i class="fas fa-comment"></i> Commentaire
                            </label>
                            <textarea 
                                name="commentaire" 
                                class="form-control" 
                                placeholder="Partagez votre expérience..."
                                required
                            ></textarea>
                        </div>

                        <button type="submit" class="btn-submit">
                            <i class="fas fa-paper-plane"></i>
                            Publier mon avis
                        </button>
                    </form>
                </div>

                <!-- Avis List -->
                <div class="avis-list">
                    <!-- Stats Summary -->
                    <div class="stats-summary">
                        <div class="stat-box">
                            <div class="stat-box-icon purple">
                                <i class="fas fa-comment"></i>
                            </div>
                            <div class="stat-box-value"><?= $totalAvis ?></div>
                            <div class="stat-box-label">Avis Publiés</div>
                        </div>

                        <div class="stat-box">
                            <div class="stat-box-icon orange">
                                <i class="fas fa-star"></i>
                            </div>
                            <div class="stat-box-value"><?= number_format($noteMoyenne, 1) ?></div>
                            <div class="stat-box-label">Note Moyenne</div>
                        </div>

                        <div class="stat-box">
                            <div class="stat-box-icon blue">
                                <i class="fas fa-gas-pump"></i>
                            </div>
                            <div class="stat-box-value"><?= count(array_unique(array_column($mesAvis, 'id_station'))) ?></div>
                            <div class="stat-box-label">Stations Notées</div>
                        </div>
                    </div>

                    <!-- Avis Cards -->
                    <?php if (empty($mesAvis)): ?>
                        <div class="empty-avis">
                            <i class="fas fa-comment-slash"></i>
                            <h3>Aucun avis</h3>
                            <p>Vous n'avez pas encore publié d'avis</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($mesAvis as $avis): ?>
                            <div class="avis-card">
                                <div class="avis-header">
                                    <div class="avis-station">
                                        <div class="station-icon">
                                            <i class="fas fa-gas-pump"></i>
                                        </div>
                                        <div class="station-info">
                                            <h4><?= htmlspecialchars($avis['nom_station']) ?></h4>
                                            <div class="station-company"><?= htmlspecialchars($avis['nom_entreprise']) ?></div>
                                        </div>
                                    </div>
                                    <div class="avis-date">
                                        <i class="fas fa-calendar"></i>
                                        <?= date('d/m/Y', strtotime($avis['date_avis'])) ?>
                                    </div>
                                </div>

                                <div class="avis-rating">
                                    <?php for ($i = 1; $i <= 5; $i++): ?>
                                        <i class="fas fa-star <?= $i <= $avis['note'] ? '' : 'empty' ?>"></i>
                                    <?php endfor; ?>
                                    <span style="color: var(--text-primary); font-weight: 700; margin-left: 8px;">
                                        <?= $avis['note'] ?>/5
                                    </span>
                                </div>

                                <div class="avis-comment">
                                    "<?= htmlspecialchars($avis['commentaire']) ?>"
                                </div>

                                <div class="avis-actions">
                                    <button class="btn-edit" onclick="editAvis(<?= $avis['id_avis'] ?>)">
                                        <i class="fas fa-edit"></i> Modifier
                                    </button>
                                    <form method="POST" style="display: inline;" onsubmit="return confirm('Supprimer cet avis ?')">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id_avis" value="<?= $avis['id_avis'] ?>">
                                        <button type="submit" class="btn-delete">
                                            <i class="fas fa-trash"></i> Supprimer
                                        </button>
                                    </form>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </main>

    <!-- Footer -->
    <?php include 'includes/footer.php'; ?>

    <!-- Scripts -->
    <script src="assets/js/client_app.js"></script>
    <script>
        function editAvis(idAvis) {
            alert('Fonction de modification en cours de développement');
            // À implémenter : ouvrir un modal avec le formulaire d'édition
        }
    </script>
</body>
</html>