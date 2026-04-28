<?php
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'gerant') {
    header('Location: ../login.php');
    exit();
}

require_once __DIR__ . '/../config/database.php';

// Récupérer l'ID de la station du gérant
$stmt = $db->prepare("SELECT id_station FROM station WHERE id_gerant = ?");
$stmt->execute([$_SESSION['user_id']]);
$station = $stmt->fetch();
$id_station = $station['id_station'] ?? null;

if (!$id_station) {
    die("Erreur : Aucune station affectée à ce gérant.");
}

$_SESSION['station_id'] = $id_station;

// Filtres
$statut_filtre = $_GET['statut'] ?? '';
$type_filtre = $_GET['type'] ?? '';
$priorite_filtre = $_GET['priorite'] ?? '';

// Construction requête
$where = ["i.id_station = ?"];
$params = [$id_station];

if ($statut_filtre) {
    $where[] = "i.statut = ?";
    $params[] = $statut_filtre;
}

if ($type_filtre) {
    $where[] = "i.type_intervention = ?";
    $params[] = $type_filtre;
}

if ($priorite_filtre) {
    $where[] = "i.priorite = ?";
    $params[] = $priorite_filtre;
}

$where_clause = implode(' AND ', $where);

// Stats interventions
$stats = ['total' => 0, 'en_attente' => 0, 'validees' => 0, 'en_cours' => 0, 'terminees' => 0, 'urgentes' => 0];

try {
    $stmt = $db->prepare("
        SELECT 
            COUNT(*) as total,
            SUM(CASE WHEN statut = 'en_attente' THEN 1 ELSE 0 END) as en_attente,
            SUM(CASE WHEN statut = 'validee' THEN 1 ELSE 0 END) as validees,
            SUM(CASE WHEN statut = 'en_cours' THEN 1 ELSE 0 END) as en_cours,
            SUM(CASE WHEN statut = 'terminee' THEN 1 ELSE 0 END) as terminees,
            SUM(CASE WHEN priorite = 'urgente' THEN 1 ELSE 0 END) as urgentes
        FROM intervention
        WHERE id_station = ?
        AND MONTH(date_declaration) = MONTH(CURDATE())
    ");
    $stmt->execute([$id_station]);
    $stats = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    // Table intervention n'existe pas
}

// Liste interventions
$interventions = [];
try {
    $stmt = $db->prepare("
        SELECT i.*, 
               u1.nom as declarant_nom, u1.prenom as declarant_prenom,
               u2.nom as valideur_nom, u2.prenom as valideur_prenom
        FROM intervention i
        LEFT JOIN utilisateur u1 ON i.declare_par = u1.id_user
        LEFT JOIN utilisateur u2 ON i.valide_par = u2.id_user
        WHERE $where_clause
        ORDER BY 
            FIELD(i.priorite, 'urgente', 'haute', 'normale', 'basse'),
            FIELD(i.statut, 'en_attente', 'validee', 'en_cours', 'terminee'),
            i.date_declaration DESC
    ");
    $stmt->execute($params);
    $interventions = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    // Table intervention n'existe pas
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Interventions - Gérant</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        :root {
            --primary: #2563EB;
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
            padding: 20px;
        }

        .container {
            max-width: 1400px;
            margin: 0 auto;
        }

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

        .btn-primary {
            background: linear-gradient(135deg, #2563EB, #7C3AED);
            color: white;
        }

        .btn-secondary {
            background: white;
            color: var(--primary);
            border: 2px solid var(--primary);
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: white;
            border-radius: 12px;
            padding: 20px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            border-left: 4px solid;
        }

        .stat-card.primary { border-left-color: #2563EB; }
        .stat-card.warning { border-left-color: #F59E0B; }
        .stat-card.info { border-left-color: #3B82F6; }
        .stat-card.success { border-left-color: #10B981; }
        .stat-card.danger { border-left-color: #EF4444; }

        .stat-value {
            font-size: 32px;
            font-weight: 800;
            color: var(--dark);
            margin-bottom: 5px;
        }

        .stat-label {
            font-size: 13px;
            color: #64748B;
        }

        .filters-bar {
            background: white;
            border-radius: 12px;
            padding: 15px 20px;
            margin-bottom: 30px;
            display: flex;
            gap: 15px;
            align-items: center;
            flex-wrap: wrap;
        }

        .filter-btn {
            padding: 8px 20px;
            border-radius: 8px;
            border: 2px solid #E2E8F0;
            background: white;
            color: #64748B;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            text-decoration: none;
        }

        .filter-btn.active {
            background: #2563EB;
            color: white;
            border-color: #2563EB;
        }

        .form-control {
            padding: 8px 15px;
            border: 2px solid #E2E8F0;
            border-radius: 8px;
            font-size: 14px;
        }

        .intervention-card {
            background: white;
            border-left: 5px solid;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 15px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.05);
            transition: all 0.3s;
        }

        .intervention-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
        }

        .intervention-card.urgente { border-left-color: #EF4444; }
        .intervention-card.haute { border-left-color: #F59E0B; }
        .intervention-card.normale { border-left-color: #2563EB; }
        .intervention-card.basse { border-left-color: #94A3B8; }

        .intervention-header {
            display: flex;
            justify-content: space-between;
            align-items: start;
            margin-bottom: 15px;
        }

        .intervention-title {
            font-size: 18px;
            font-weight: 700;
            color: var(--dark);
            margin-bottom: 5px;
        }

        .intervention-equipement {
            font-size: 14px;
            color: #64748B;
        }

        .badge {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 700;
            margin-right: 8px;
        }

        .badge.urgente { background: rgba(239, 68, 68, 0.1); color: #EF4444; }
        .badge.haute { background: rgba(245, 158, 11, 0.1); color: #F59E0B; }
        .badge.normale { background: rgba(37, 99, 235, 0.1); color: #2563EB; }
        .badge.basse { background: rgba(148, 163, 184, 0.1); color: #64748B; }

        .badge.en_attente { background: rgba(245, 158, 11, 0.1); color: #F59E0B; }
        .badge.validee { background: rgba(59, 130, 246, 0.1); color: #3B82F6; }
        .badge.en_cours { background: rgba(37, 99, 235, 0.1); color: #2563EB; }
        .badge.terminee { background: rgba(16, 185, 129, 0.1); color: #10B981; }
        .badge.rejetee { background: rgba(239, 68, 68, 0.1); color: #EF4444; }

        .intervention-description {
            color: #64748B;
            font-size: 14px;
            margin-bottom: 12px;
            line-height: 1.5;
        }

        .intervention-meta {
            display: flex;
            gap: 20px;
            flex-wrap: wrap;
            font-size: 13px;
            color: #64748B;
        }

        .intervention-actions {
            display: flex;
            gap: 10px;
            margin-top: 15px;
            padding-top: 15px;
            border-top: 1px solid #E2E8F0;
        }

        .btn-sm {
            padding: 8px 16px;
            font-size: 13px;
        }

        .empty-state {
            background: white;
            border-radius: 15px;
            padding: 80px 40px;
            text-align: center;
            color: #94A3B8;
        }

        .empty-state i {
            font-size: 64px;
            margin-bottom: 20px;
            opacity: 0.3;
        }

        @media (max-width: 768px) {
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
            
            .intervention-header {
                flex-direction: column;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Header -->
        <div class="header">
            <div class="page-title">
                <h1>
                    <i class="fas fa-tools"></i>
                    Gestion des Interventions
                </h1>
            </div>
            <div style="display: flex; gap: 10px;">
                <a href="index.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i>
                    Retour
                </a>
                <button class="btn btn-primary" onclick="alert('Fonctionnalité à implémenter : Créer intervention')">
                    <i class="fas fa-plus"></i>
                    Nouvelle Intervention
                </button>
            </div>
        </div>

        <!-- Stats -->
        <div class="stats-grid">
            <div class="stat-card primary">
                <div class="stat-value"><?= $stats['total'] ?></div>
                <div class="stat-label"><i class="fas fa-tools"></i> Total ce mois</div>
            </div>
            <div class="stat-card warning">
                <div class="stat-value"><?= $stats['en_attente'] ?></div>
                <div class="stat-label"><i class="fas fa-clock"></i> En Attente</div>
            </div>
            <div class="stat-card info">
                <div class="stat-value"><?= $stats['en_cours'] ?></div>
                <div class="stat-label"><i class="fas fa-spinner"></i> En Cours</div>
            </div>
            <div class="stat-card success">
                <div class="stat-value"><?= $stats['terminees'] ?></div>
                <div class="stat-label"><i class="fas fa-check-circle"></i> Terminées</div>
            </div>
            <div class="stat-card danger">
                <div class="stat-value"><?= $stats['urgentes'] ?></div>
                <div class="stat-label"><i class="fas fa-fire"></i> Urgentes</div>
            </div>
        </div>

        <!-- Filtres -->
        <div class="filters-bar">
            <span style="font-weight: 600; color: var(--dark);"><i class="fas fa-filter"></i> Filtres:</span>
            
            <div style="display: flex; gap: 10px; align-items: center;">
                <span style="font-size: 13px; color: #64748B;">Statut:</span>
                <a href="interventions.php" class="filter-btn <?= !$statut_filtre ? 'active' : '' ?>">Tous</a>
                <a href="?statut=en_attente" class="filter-btn <?= $statut_filtre == 'en_attente' ? 'active' : '' ?>">En Attente</a>
                <a href="?statut=en_cours" class="filter-btn <?= $statut_filtre == 'en_cours' ? 'active' : '' ?>">En Cours</a>
                <a href="?statut=terminee" class="filter-btn <?= $statut_filtre == 'terminee' ? 'active' : '' ?>">Terminées</a>
            </div>

            <select class="form-control" style="width: 180px;" onchange="location.href='?type='+this.value<?= $statut_filtre ? '&statut='.$statut_filtre : '' ?>">
                <option value="">Type intervention</option>
                <option value="maintenance" <?= $type_filtre == 'maintenance' ? 'selected' : '' ?>>Maintenance</option>
                <option value="panne" <?= $type_filtre == 'panne' ? 'selected' : '' ?>>Panne</option>
                <option value="urgence" <?= $type_filtre == 'urgence' ? 'selected' : '' ?>>Urgence</option>
                <option value="installation" <?= $type_filtre == 'installation' ? 'selected' : '' ?>>Installation</option>
            </select>

            <select class="form-control" style="width: 150px;" onchange="location.href='?priorite='+this.value<?= $statut_filtre ? '&statut='.$statut_filtre : '' ?><?= $type_filtre ? '&type='.$type_filtre : '' ?>">
                <option value="">Priorité</option>
                <option value="urgente" <?= $priorite_filtre == 'urgente' ? 'selected' : '' ?>>Urgente</option>
                <option value="haute" <?= $priorite_filtre == 'haute' ? 'selected' : '' ?>>Haute</option>
                <option value="normale" <?= $priorite_filtre == 'normale' ? 'selected' : '' ?>>Normale</option>
                <option value="basse" <?= $priorite_filtre == 'basse' ? 'selected' : '' ?>>Basse</option>
            </select>
        </div>

        <!-- Liste Interventions -->
        <div>
            <?php if (empty($interventions)): ?>
                <div class="empty-state">
                    <i class="fas fa-check-circle"></i>
                    <h3>Aucune intervention trouvée</h3>
                    <p>Essayez de modifier les filtres ou la table intervention n'existe pas</p>
                </div>
            <?php else: ?>
                <?php foreach ($interventions as $inter): ?>
                    <div class="intervention-card <?= $inter['priorite'] ?>">
                        <div class="intervention-header">
                            <div style="flex: 1;">
                                <div class="intervention-title">
                                    <?= htmlspecialchars($inter['equipement']) ?>
                                </div>
                                <div class="intervention-equipement">
                                    <i class="fas fa-wrench"></i>
                                    <?= ucfirst($inter['type_intervention']) ?>
                                </div>
                            </div>
                            <div>
                                <span class="badge <?= $inter['priorite'] ?>">
                                    <i class="fas fa-flag"></i>
                                    <?= ucfirst($inter['priorite']) ?>
                                </span>
                                <span class="badge <?= $inter['statut'] ?>">
                                    <?= ucfirst(str_replace('_', ' ', $inter['statut'])) ?>
                                </span>
                            </div>
                        </div>

                        <div class="intervention-description">
                            <?= nl2br(htmlspecialchars($inter['description'])) ?>
                        </div>

                        <div class="intervention-meta">
                            <span>
                                <i class="fas fa-calendar"></i>
                                Déclaré le <?= date('d/m/Y H:i', strtotime($inter['date_declaration'])) ?>
                            </span>
                            <?php if ($inter['declarant_nom']): ?>
                                <span>
                                    <i class="fas fa-user"></i>
                                    Par <?= htmlspecialchars($inter['declarant_prenom'] . ' ' . $inter['declarant_nom']) ?>
                                </span>
                            <?php endif; ?>
                            <?php if ($inter['date_prevue']): ?>
                                <span>
                                    <i class="fas fa-clock"></i>
                                    Prévue le <?= date('d/m/Y', strtotime($inter['date_prevue'])) ?>
                                </span>
                            <?php endif; ?>
                            <?php if ($inter['cout_estime']): ?>
                                <span>
                                    <i class="fas fa-money-bill-wave"></i>
                                    Coût estimé: <?= number_format($inter['cout_estime'], 0, ',', ' ') ?> MRU
                                </span>
                            <?php endif; ?>
                        </div>

                        <div class="intervention-actions">
                            <a href="intervention_detail.php?id=<?= $inter['id_intervention'] ?>" class="btn btn-secondary btn-sm">
                                <i class="fas fa-eye"></i>
                                Détails
                            </a>
                            <?php if ($inter['statut'] == 'en_attente'): ?>
                                <a href="valider_intervention.php?id=<?= $inter['id_intervention'] ?>" class="btn btn-primary btn-sm">
                                    <i class="fas fa-check"></i>
                                    Valider
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <script>
        setTimeout(() => location.reload(), 300000);
    </script>
</body>
</html>