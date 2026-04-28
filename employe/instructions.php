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

// Récupérer poste de l'employé
$poste = 'employe'; // Par défaut
try {
    $stmt = $db->prepare("SELECT poste FROM employe WHERE id_user = ?");
    $stmt->execute([$id_user]);
    $emp = $stmt->fetch();
    if ($emp && $emp['poste']) {
        $poste = $emp['poste'];
    }
} catch (Exception $e) {
    // Table employe n'existe pas
}

// Récupérer instructions
$instructions = [];
$stats = ['total' => 0, 'recentes' => 0];
$table_existe = true;

try {
    // Vérifier si la table existe
    $stmt = $db->query("SHOW TABLES LIKE 'instruction'");
    if ($stmt->rowCount() == 0) {
        $table_existe = false;
    } else {
        // Stats
        $stmt = $db->prepare("
            SELECT 
                COUNT(*) as total,
                SUM(CASE WHEN DATE(date_creation) >= DATE_SUB(CURDATE(), INTERVAL 7 DAY) THEN 1 ELSE 0 END) as recentes
            FROM instruction 
            WHERE poste = ? OR poste = 'tous'
        ");
        $stmt->execute([$poste]);
        $stats = $stmt->fetch(PDO::FETCH_ASSOC);

        // Liste des instructions
        $stmt = $db->prepare("
            SELECT * FROM instruction 
            WHERE poste = ? OR poste = 'tous' 
            ORDER BY date_creation DESC
        ");
        $stmt->execute([$poste]);
        $instructions = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
} catch (Exception $e) {
    $table_existe = false;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Instructions - MaStation</title>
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

        .info-banner {
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            color: white;
            padding: 30px;
            border-radius: 15px;
            margin-bottom: 30px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }

        .info-banner h2 {
            font-size: 24px;
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .info-banner p {
            opacity: 0.9;
            font-size: 16px;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            position: relative;
            overflow: hidden;
        }

        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 4px;
            height: 100%;
        }

        .stat-card.primary::before { background: var(--primary); }
        .stat-card.success::before { background: var(--success); }

        .stat-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
        }

        .stat-icon {
            width: 50px;
            height: 50px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
        }

        .stat-icon.primary { background: rgba(59, 130, 246, 0.1); color: var(--primary); }
        .stat-icon.success { background: rgba(16, 185, 129, 0.1); color: var(--success); }

        .stat-value { font-size: 36px; font-weight: 800; color: var(--dark); margin-bottom: 5px; }
        .stat-label { font-size: 14px; color: #64748B; font-weight: 500; }

        .instructions-grid { display: grid; gap: 20px; }

        .instruction-card {
            background: white;
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            border-left: 5px solid var(--primary);
            transition: all 0.3s;
        }

        .instruction-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 16px rgba(0, 0, 0, 0.15);
        }

        .instruction-header {
            display: flex;
            justify-content: space-between;
            align-items: start;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid var(--light);
        }

        .instruction-title {
            font-size: 22px;
            font-weight: 700;
            color: var(--dark);
            display: flex;
            align-items: center;
            gap: 10px;
            flex: 1;
        }

        .instruction-date {
            font-size: 13px;
            color: #64748B;
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .instruction-content {
            color: #475569;
            line-height: 1.8;
            margin-bottom: 20px;
            white-space: pre-wrap;
            font-size: 15px;
        }

        .instruction-footer {
            display: flex;
            gap: 15px;
            align-items: center;
            padding-top: 15px;
            border-top: 2px solid var(--light);
            flex-wrap: wrap;
        }

        .badge {
            padding: 6px 14px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 700;
        }

        .badge-poste {
            background: rgba(59, 130, 246, 0.1);
            color: #2563EB;
        }

        .btn-pdf {
            background: var(--danger);
            color: white;
            padding: 10px 20px;
            border-radius: 8px;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-weight: 600;
            transition: all 0.3s;
        }

        .btn-pdf:hover {
            background: #DC2626;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(239, 68, 68, 0.3);
        }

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
        .empty-state p { font-size: 16px; }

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

        @media (max-width: 768px) {
            .header { flex-direction: column; gap: 20px; }
            .stats-grid { grid-template-columns: 1fr; }
            .instruction-header { flex-direction: column; gap: 10px; }
        }

        /* Dark Mode */
        body.dark-mode { background: linear-gradient(135deg, #1a1a2e 0%, #16213e 100%); }

        body.dark-mode .header,
        body.dark-mode .stat-card,
        body.dark-mode .instruction-card,
        body.dark-mode .empty-state {
            background: #1e293b;
            color: #e2e8f0;
        }

        body.dark-mode .page-title h1,
        body.dark-mode .stat-value,
        body.dark-mode .instruction-title,
        body.dark-mode .empty-state h3 {
            color: #f1f5f9;
        }

        body.dark-mode .stat-label,
        body.dark-mode .instruction-date,
        body.dark-mode .instruction-content,
        body.dark-mode .empty-state p {
            color: #94a3b8;
        }

        body.dark-mode .instruction-header,
        body.dark-mode .instruction-footer {
            border-color: #334155;
        }

        body.dark-mode .btn-secondary {
            background: #334155;
            color: #e2e8f0;
            border-color: #475569;
        }

        body.dark-mode .info-banner {
            background: linear-gradient(135deg, #2563EB, #7C3AED);
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <div class="page-title">
                <h1><i class="fas fa-book"></i> Instructions de Travail</h1>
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

        <?php if (!$table_existe): ?>
            <div class="alert alert-warning">
                <i class="fas fa-exclamation-triangle"></i>
                La fonctionnalité "Instructions" n'est pas encore configurée. Contactez votre administrateur.
            </div>
            
            <div class="empty-state">
                <i class="fas fa-book-open"></i>
                <h3>Instructions non disponibles</h3>
                <p>La table des instructions n'existe pas dans la base de données</p>
            </div>
        <?php else: ?>

        <div class="info-banner">
            <h2><i class="fas fa-book-reader"></i> Instructions pour : <?= ucfirst($poste) ?></h2>
            <p>Consultez les procédures et instructions spécifiques à votre poste de travail</p>
        </div>

        <div class="stats-grid">
            <div class="stat-card primary">
                <div class="stat-header">
                    <div class="stat-icon primary">
                        <i class="fas fa-book"></i>
                    </div>
                </div>
                <div class="stat-value"><?= $stats['total'] ?></div>
                <div class="stat-label">Total instructions</div>
            </div>

            <div class="stat-card success">
                <div class="stat-header">
                    <div class="stat-icon success">
                        <i class="fas fa-clock"></i>
                    </div>
                </div>
                <div class="stat-value"><?= $stats['recentes'] ?></div>
                <div class="stat-label">Ajoutées cette semaine</div>
            </div>
        </div>

        <div class="instructions-grid">
            <?php if (empty($instructions)): ?>
                <div class="empty-state">
                    <i class="fas fa-book-open"></i>
                    <h3>Aucune instruction disponible</h3>
                    <p>Aucune instruction n'a été publiée pour votre poste pour le moment</p>
                </div>
            <?php else: ?>
                <?php foreach ($instructions as $inst): ?>
                    <div class="instruction-card">
                        <div class="instruction-header">
                            <div class="instruction-title">
                                <i class="fas fa-file-alt"></i>
                                <?= htmlspecialchars($inst['titre']) ?>
                            </div>
                            <div class="instruction-date">
                                <i class="fas fa-calendar"></i>
                                Publié le <?= date('d/m/Y', strtotime($inst['date_creation'])) ?>
                            </div>
                        </div>

                        <div class="instruction-content">
                            <?= nl2br(htmlspecialchars($inst['contenu'])) ?>
                        </div>

                        <div class="instruction-footer">
                            <span class="badge badge-poste">
                                <i class="fas fa-tag"></i> 
                                <?= $inst['poste'] === 'tous' ? 'Tous les postes' : ucfirst($inst['poste']) ?>
                            </span>

                            <?php if (!empty($inst['fichier_pdf'])): ?>
                                <a href="../uploads/<?= htmlspecialchars($inst['fichier_pdf']) ?>" 
                                   class="btn-pdf" 
                                   download 
                                   target="_blank">
                                    <i class="fas fa-file-pdf"></i> Télécharger PDF
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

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