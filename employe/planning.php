<?php
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'employe') {
    header('Location: ../login.php');
    exit();
}

require_once __DIR__ . '/../config/database.php';

$id_user = $_SESSION['user_id'];

// Récupérer infos employé
$stmt = $db->prepare("
    SELECT u.*, s.nom_station, s.localisation
    FROM utilisateur u
    LEFT JOIN employe e ON u.id_user = e.id_user
    LEFT JOIN station s ON e.id_station = s.id_station
    WHERE u.id_user = ?
");
$stmt->execute([$id_user]);
$employe = $stmt->fetch(PDO::FETCH_ASSOC);

// Récupérer id_employe
$id_employe = null;
try {
    $stmt = $db->prepare("SELECT id_employe FROM employe WHERE id_user = ?");
    $stmt->execute([$id_user]);
    $emp = $stmt->fetch();
    $id_employe = $emp['id_employe'] ?? null;
} catch (Exception $e) {}

// Récupérer planning
$plannings = [];
$totalHeures = 0;
$joursTravailler = 0;
$table_existe = true;

if ($id_employe) {
    try {
        // Vérifier si la table existe
        $stmt = $db->query("SHOW TABLES LIKE 'planning'");
        if ($stmt->rowCount() == 0) {
            $table_existe = false;
        } else {
            $stmt = $db->prepare("
                SELECT * FROM planning 
                WHERE id_employe = ? 
                ORDER BY FIELD(jour_semaine, 'lundi', 'mardi', 'mercredi', 'jeudi', 'vendredi', 'samedi', 'dimanche')
            ");
            $stmt->execute([$id_employe]);
            $plannings = $stmt->fetchAll(PDO::FETCH_ASSOC);

            // Calculer total heures
            foreach ($plannings as $p) {
                if ($p['type'] === 'travail') {
                    $debut = strtotime($p['heure_debut']);
                    $fin = strtotime($p['heure_fin']);
                    $totalHeures += ($fin - $debut) / 3600;
                    $joursTravailler++;
                }
            }
        }
    } catch (Exception $e) {
        $table_existe = false;
    }
}

// Organiser par jour
$planningParJour = [];
foreach ($plannings as $p) {
    $planningParJour[$p['jour_semaine']][] = $p;
}

$jours = [
    'lundi' => 'Lundi',
    'mardi' => 'Mardi', 
    'mercredi' => 'Mercredi',
    'jeudi' => 'Jeudi',
    'vendredi' => 'Vendredi',
    'samedi' => 'Samedi',
    'dimanche' => 'Dimanche'
];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mon Planning - MaStation</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }

        :root {
            --primary: #3B82F6;
            --secondary: #8B5CF6;
            --success: #10B981;
            --warning: #F59E0B;
            --danger: #EF4444;
            --dark: #1E293B;
            --light: #F1F5F9;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
        }

        .container { max-width: 1400px; margin: 0 auto; padding: 20px; }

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

        .page-title h1 {
            font-size: 28px;
            color: var(--dark);
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .header-actions { display: flex; gap: 10px; }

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

        .btn-primary { background: linear-gradient(135deg, var(--primary), var(--secondary)); color: white; }
        .btn-secondary { background: white; color: var(--primary); border: 2px solid var(--primary); }
        .btn:hover { transform: translateY(-2px); box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15); }

        .alert {
            padding: 20px 25px;
            border-radius: 12px;
            margin-bottom: 30px;
            display: flex;
            align-items: center;
            gap: 12px;
            font-weight: 600;
        }

        .alert-warning {
            background: rgba(245, 158, 11, 0.1);
            color: #D97706;
            border-left: 4px solid var(--warning);
        }

        .stats-card {
            background: white;
            padding: 30px;
            border-radius: 15px;
            margin-bottom: 30px;
            text-align: center;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
        }

        .stat-item {
            background: var(--light);
            padding: 20px;
            border-radius: 12px;
        }

        .stat-value {
            font-size: 48px;
            font-weight: 800;
            color: var(--primary);
            margin-bottom: 10px;
        }

        .stat-label {
            font-size: 16px;
            color: #64748B;
            font-weight: 600;
        }

        .planning-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 15px;
            margin-bottom: 30px;
        }

        .jour-card {
            background: white;
            padding: 20px;
            border-radius: 12px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            min-height: 200px;
            transition: all 0.3s;
        }

        .jour-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 16px rgba(0, 0, 0, 0.15);
        }

        .jour-name {
            font-weight: 700;
            font-size: 18px;
            margin-bottom: 15px;
            color: var(--dark);
            text-align: center;
            padding-bottom: 10px;
            border-bottom: 2px solid var(--primary);
        }

        .horaire {
            background: linear-gradient(135deg, #DBEAFE 0%, #93C5FD 100%);
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 10px;
            text-align: center;
        }

        .horaire-time {
            font-weight: 700;
            font-size: 16px;
            color: #1E40AF;
            margin-bottom: 5px;
        }

        .horaire-duration {
            font-size: 12px;
            color: #1E40AF;
            opacity: 0.8;
        }

        .repos {
            background: linear-gradient(135deg, #FEE2E2 0%, #FECACA 100%);
            color: #991B1B;
            padding: 20px;
            border-radius: 8px;
            text-align: center;
            font-weight: 700;
        }

        .conge {
            background: linear-gradient(135deg, #FEF3C7 0%, #FDE68A 100%);
            color: #92400E;
            padding: 20px;
            border-radius: 8px;
            text-align: center;
            font-weight: 700;
        }

        .non-defini {
            color: #94A3B8;
            text-align: center;
            padding: 40px 10px;
            font-style: italic;
        }

        .legende {
            background: white;
            padding: 20px;
            border-radius: 15px;
            display: flex;
            justify-content: center;
            gap: 30px;
            flex-wrap: wrap;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }

        .legende-item {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .legende-color {
            width: 24px;
            height: 24px;
            border-radius: 6px;
        }

        .legende-color.travail { background: linear-gradient(135deg, #DBEAFE, #93C5FD); }
        .legende-color.repos { background: linear-gradient(135deg, #FEE2E2, #FECACA); }
        .legende-color.conge { background: linear-gradient(135deg, #FEF3C7, #FDE68A); }

        .empty-state {
            background: white;
            border-radius: 15px;
            padding: 80px 40px;
            text-align: center;
            color: #94A3B8;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }

        .empty-state i { font-size: 64px; margin-bottom: 20px; opacity: 0.3; }
        .empty-state h3 { font-size: 24px; margin-bottom: 10px; color: var(--dark); }

        @media (max-width: 1200px) {
            .planning-grid { grid-template-columns: repeat(4, 1fr); }
        }

        @media (max-width: 768px) {
            .header { flex-direction: column; gap: 20px; }
            .planning-grid { grid-template-columns: 1fr; }
        }

        /* Dark Mode */
        body.dark-mode { background: linear-gradient(135deg, #1a1a2e 0%, #16213e 100%); }

        body.dark-mode .header,
        body.dark-mode .stats-card,
        body.dark-mode .jour-card,
        body.dark-mode .legende,
        body.dark-mode .empty-state {
            background: #1e293b;
            color: #e2e8f0;
        }

        body.dark-mode .page-title h1,
        body.dark-mode .stat-value,
        body.dark-mode .jour-name,
        body.dark-mode .empty-state h3 {
            color: #f1f5f9;
        }

        body.dark-mode .stat-label,
        body.dark-mode .empty-state p {
            color: #94a3b8;
        }

        body.dark-mode .jour-name {
            border-bottom-color: #475569;
        }

        body.dark-mode .btn-secondary {
            background: #334155;
            color: #e2e8f0;
            border-color: #475569;
        }

        body.dark-mode .stat-item {
            background: #334155;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <div class="page-title">
                <h1><i class="fas fa-calendar-alt"></i> Mon Planning Hebdomadaire</h1>
            </div>
            <div class="header-actions">
                <button id="themeToggle" class="btn btn-secondary" onclick="toggleTheme()">
                    <i class="fas fa-moon" id="themeIcon"></i>
                    <span id="themeText">Mode Nuit</span>
                </button>
                <a href="index.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Retour
                </a>
            </div>
        </div>

        <?php if (!$id_employe): ?>
            <div class="alert alert-warning">
                <i class="fas fa-exclamation-triangle"></i>
                Vous n'êtes pas affecté à un employé. Contactez votre administrateur.
            </div>
            
            <div class="empty-state">
                <i class="fas fa-user-slash"></i>
                <h3>Employé non trouvé</h3>
                <p>Aucun enregistrement employé trouvé pour votre compte</p>
            </div>
        <?php elseif (!$table_existe): ?>
            <div class="alert alert-warning">
                <i class="fas fa-exclamation-triangle"></i>
                La fonctionnalité "Planning" n'est pas encore configurée. Contactez votre administrateur.
            </div>
            
            <div class="empty-state">
                <i class="fas fa-calendar-times"></i>
                <h3>Planning non disponible</h3>
                <p>La table planning n'existe pas dans la base de données</p>
            </div>
        <?php else: ?>

        <div class="stats-card">
            <div class="stats-grid">
                <div class="stat-item">
                    <div class="stat-value"><?= number_format($totalHeures, 1) ?>h</div>
                    <div class="stat-label"><i class="fas fa-clock"></i> Heures / semaine</div>
                </div>
                <div class="stat-item">
                    <div class="stat-value"><?= $joursTravailler ?></div>
                    <div class="stat-label"><i class="fas fa-briefcase"></i> Jours travaillés</div>
                </div>
                <div class="stat-item">
                    <div class="stat-value"><?= 7 - $joursTravailler ?></div>
                    <div class="stat-label"><i class="fas fa-bed"></i> Jours de repos</div>
                </div>
            </div>
        </div>

        <?php if (empty($plannings)): ?>
            <div class="empty-state">
                <i class="fas fa-calendar-times"></i>
                <h3>Aucun planning défini</h3>
                <p>Votre planning hebdomadaire n'a pas encore été configuré</p>
            </div>
        <?php else: ?>

        <div class="planning-grid">
            <?php foreach ($jours as $jourKey => $jourNom): ?>
                <div class="jour-card">
                    <div class="jour-name"><?= $jourNom ?></div>
                    
                    <?php if (isset($planningParJour[$jourKey]) && !empty($planningParJour[$jourKey])): ?>
                        <?php foreach ($planningParJour[$jourKey] as $p): ?>
                            <?php if ($p['type'] === 'travail'): ?>
                                <div class="horaire">
                                    <div class="horaire-time">
                                        <?= substr($p['heure_debut'], 0, 5) ?> - <?= substr($p['heure_fin'], 0, 5) ?>
                                    </div>
                                    <?php
                                    $debut = strtotime($p['heure_debut']);
                                    $fin = strtotime($p['heure_fin']);
                                    $heures = ($fin - $debut) / 3600;
                                    ?>
                                    <div class="horaire-duration">
                                        <i class="fas fa-clock"></i> <?= number_format($heures, 1) ?>h
                                    </div>
                                </div>
                            <?php elseif ($p['type'] === 'repos'): ?>
                                <div class="repos">
                                    <i class="fas fa-bed"></i> Repos
                                </div>
                            <?php else: ?>
                                <div class="conge">
                                    <i class="fas fa-plane"></i> Congé
                                </div>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="non-defini">
                            <i class="fas fa-question-circle"></i><br>
                            Non défini
                        </div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>

        <div class="legende">
            <div class="legende-item">
                <div class="legende-color travail"></div>
                <span><strong>Travail</strong></span>
            </div>
            <div class="legende-item">
                <div class="legende-color repos"></div>
                <span><strong>Repos</strong></span>
            </div>
            <div class="legende-item">
                <div class="legende-color conge"></div>
                <span><strong>Congé</strong></span>
            </div>
        </div>

        <?php endif; ?>
        <?php endif; ?>
    </div>

    <script>
        function toggleTheme() {
            const body = document.body;
            const themeIcon = document.getElementById('themeIcon');
            const themeText = document.getElementById('themeText');
            
            body.classList.toggle('dark-mode');
            
            if (body.classList.contains('dark-mode')) {
                themeIcon.className = 'fas fa-sun';
                themeText.textContent = 'Mode Jour';
                localStorage.setItem('theme', 'dark');
            } else {
                themeIcon.className = 'fas fa-moon';
                themeText.textContent = 'Mode Nuit';
                localStorage.setItem('theme', 'light');
            }
        }

        document.addEventListener('DOMContentLoaded', function() {
            const savedTheme = localStorage.getItem('theme');
            const themeIcon = document.getElementById('themeIcon');
            const themeText = document.getElementById('themeText');
            
            if (savedTheme === 'dark') {
                document.body.classList.add('dark-mode');
                themeIcon.className = 'fas fa-sun';
                themeText.textContent = 'Mode Jour';
            }
        });
    </script>
</body>
</html>