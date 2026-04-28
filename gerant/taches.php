<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'gerant') {
    header('Location: ../login.php'); exit();
}
require_once __DIR__ . '/../config/database.php';
$id_station = $_SESSION['station_id'];

// Filtres
$employe_filtre = $_GET['employe'] ?? '';
$statut_filtre = $_GET['statut'] ?? '';
$priorite_filtre = $_GET['priorite'] ?? '';

// Construction requête
$where = ["e.id_station = ?"];
$params = [$id_station];
if ($employe_filtre) { $where[] = "t.id_employe = ?"; $params[] = $employe_filtre; }
if ($statut_filtre) { $where[] = "t.statut = ?"; $params[] = $statut_filtre; }
if ($priorite_filtre) { $where[] = "t.priorite = ?"; $params[] = $priorite_filtre; }
$where_clause = implode(' AND ', $where);

// Récupérer tâches
$stmt = $pdo->prepare("
    SELECT t.*, e.prenom, e.nom, e.poste
    FROM tache t
    JOIN employe_station e ON t.id_employe = e.id_employe
    WHERE $where_clause
    ORDER BY FIELD(t.priorite, 'urgente', 'haute', 'normale', 'basse'), t.date_creation DESC
");
$stmt->execute($params);
$taches = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Stats - CORRIGÉ : spécification de t.statut au lieu de statut
$stmt = $pdo->prepare("
    SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN t.statut = 'en_attente' THEN 1 ELSE 0 END) as en_attente,
        SUM(CASE WHEN t.statut = 'en_cours' THEN 1 ELSE 0 END) as en_cours,
        SUM(CASE WHEN t.statut = 'terminee' THEN 1 ELSE 0 END) as terminees
    FROM tache t
    JOIN employe_station e ON t.id_employe = e.id_employe
    WHERE e.id_station = ?
");
$stmt->execute([$id_station]);
$stats = $stmt->fetch(PDO::FETCH_ASSOC);

// Liste employés
$stmt = $pdo->prepare("SELECT id_employe, prenom, nom FROM employe_station WHERE id_station = ? AND statut = 'actif'");
$stmt->execute([$id_station]);
$employes = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Gestion Tâches - Gérant</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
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
        .page-title h1 { font-size: 28px; color: #1E293B; display: flex; align-items: center; gap: 15px; }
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
        .btn-primary { background: linear-gradient(135deg, #2563EB, #7C3AED); color: white; }
        .btn-secondary { background: white; color: #2563EB; border: 2px solid #2563EB; }
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-bottom: 30px; }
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
        .stat-value { font-size: 32px; font-weight: 800; color: #1E293B; margin-bottom: 5px; }
        .stat-label { font-size: 13px; color: #64748B; }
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
        .filter-btn.active { background: #2563EB; color: white; border-color: #2563EB; }
        .form-control {
            padding: 8px 15px;
            border: 2px solid #E2E8F0;
            border-radius: 8px;
            font-size: 14px;
        }
        .tache-item {
            background: white;
            border-left: 5px solid;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 15px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.05);
        }
        .tache-item.urgente { border-left-color: #EF4444; }
        .tache-item.haute { border-left-color: #F59E0B; }
        .tache-item.normale { border-left-color: #2563EB; }
        .tache-item.basse { border-left-color: #94A3B8; }
        .tache-header {
            display: flex;
            justify-content: space-between;
            align-items: start;
            margin-bottom: 12px;
        }
        .tache-title { font-size: 18px; font-weight: 700; color: #1E293B; }
        .badge {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 700;
        }
        .badge.urgente { background: rgba(239, 68, 68, 0.1); color: #EF4444; }
        .badge.haute { background: rgba(245, 158, 11, 0.1); color: #F59E0B; }
        .badge.normale { background: rgba(37, 99, 235, 0.1); color: #2563EB; }
        .badge.basse { background: rgba(148, 163, 184, 0.1); color: #64748B; }
        .badge.en_attente { background: rgba(245, 158, 11, 0.1); color: #F59E0B; }
        .badge.en_cours { background: rgba(59, 130, 246, 0.1); color: #3B82F6; }
        .badge.terminee { background: rgba(16, 185, 129, 0.1); color: #10B981; }
        .tache-meta {
            display: flex;
            gap: 20px;
            flex-wrap: wrap;
            font-size: 13px;
            color: #64748B;
            margin-top: 10px;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <div class="page-title">
                <h1><i class="fas fa-tasks"></i> Gestion des Tâches</h1>
            </div>
            <div style="display: flex; gap: 10px;">
                <a href="employes.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Retour
                </a>
                <button class="btn btn-primary" onclick="alert('Fonctionnalité à implémenter')">
                    <i class="fas fa-plus"></i> Nouvelle Tâche
                </button>
            </div>
        </div>

        <div class="stats-grid">
            <div class="stat-card primary">
                <div class="stat-value"><?= $stats['total'] ?></div>
                <div class="stat-label"><i class="fas fa-tasks"></i> Total Tâches</div>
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
        </div>

        <div class="filters-bar">
            <span style="font-weight: 600; color: #1E293B;"><i class="fas fa-filter"></i> Filtres:</span>
            <div style="display: flex; gap: 10px; align-items: center;">
                <span style="font-size: 13px; color: #64748B;">Statut:</span>
                <a href="taches.php" class="filter-btn <?= !$statut_filtre ? 'active' : '' ?>">Tous</a>
                <a href="?statut=en_attente<?= $employe_filtre ? '&employe='.$employe_filtre : '' ?>" class="filter-btn <?= $statut_filtre == 'en_attente' ? 'active' : '' ?>">En Attente</a>
                <a href="?statut=en_cours<?= $employe_filtre ? '&employe='.$employe_filtre : '' ?>" class="filter-btn <?= $statut_filtre == 'en_cours' ? 'active' : '' ?>">En Cours</a>
                <a href="?statut=terminee<?= $employe_filtre ? '&employe='.$employe_filtre : '' ?>" class="filter-btn <?= $statut_filtre == 'terminee' ? 'active' : '' ?>">Terminées</a>
            </div>
            <select class="form-control" style="width: 250px;" onchange="location.href='?employe='+this.value<?= $statut_filtre ? '&statut='.$statut_filtre : '' ?>">
                <option value="">Tous les employés</option>
                <?php foreach ($employes as $emp): ?>
                    <option value="<?= $emp['id_employe'] ?>" <?= $employe_filtre == $emp['id_employe'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($emp['prenom'] . ' ' . $emp['nom']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div>
            <?php if (empty($taches)): ?>
                <div style="background: white; border-radius: 15px; padding: 80px; text-align: center; color: #94A3B8;">
                    <i class="fas fa-check-circle" style="font-size: 64px; margin-bottom: 20px; opacity: 0.3;"></i>
                    <h3>Aucune tâche trouvée</h3>
                </div>
            <?php else: ?>
                <?php foreach ($taches as $tache): ?>
                    <div class="tache-item <?= $tache['priorite'] ?>">
                        <div class="tache-header">
                            <div style="flex: 1;">
                                <div class="tache-title"><?= htmlspecialchars($tache['titre']) ?></div>
                                <?php if ($tache['description']): ?>
                                    <div style="color: #64748B; font-size: 14px; margin-top: 8px;">
                                        <?= nl2br(htmlspecialchars($tache['description'])) ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                            <div style="display: flex; gap: 8px; flex-wrap: wrap;">
                                <span class="badge <?= $tache['priorite'] ?>">
                                    <i class="fas fa-flag"></i> <?= ucfirst($tache['priorite']) ?>
                                </span>
                                <span class="badge <?= $tache['statut'] ?>">
                                    <?= ucfirst(str_replace('_', ' ', $tache['statut'])) ?>
                                </span>
                            </div>
                        </div>
                        <div class="tache-meta">
                            <span><i class="fas fa-user"></i> <?= htmlspecialchars($tache['prenom'] . ' ' . $tache['nom']) ?></span>
                            <span><i class="fas fa-briefcase"></i> <?= htmlspecialchars($tache['poste']) ?></span>
                            <?php if ($tache['date_echeance']): ?>
                                <span><i class="fas fa-calendar"></i> Échéance: <?= date('d/m/Y', strtotime($tache['date_echeance'])) ?></span>
                            <?php endif; ?>
                            <span><i class="fas fa-clock"></i> Créée le <?= date('d/m/Y', strtotime($tache['date_creation'])) ?></span>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>