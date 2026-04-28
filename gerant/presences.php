<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'gerant') {
    header('Location: ../login.php'); exit();
}
require_once __DIR__ . '/../config/database.php';
$id_station = $_SESSION['station_id'];

// Mois/Année
$mois = $_GET['mois'] ?? date('m');
$annee = $_GET['annee'] ?? date('Y');

// Filtre employé
$employe_filtre = $_GET['employe'] ?? '';

// Présences du jour
$stmt = $pdo->prepare("
    SELECT p.*, e.prenom, e.nom, e.poste
    FROM presence p
    JOIN employe_station e ON p.id_employe = e.id_employe
    WHERE e.id_station = ?
    AND DATE(p.date_presence) = CURDATE()
    " . ($employe_filtre ? "AND p.id_employe = ?" : "") . "
    ORDER BY p.heure_arrivee
");
$params = [$id_station];
if ($employe_filtre) $params[] = $employe_filtre;
$stmt->execute($params);
$presences_jour = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Stats du jour
$stmt = $pdo->prepare("
    SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN statut = 'present' THEN 1 ELSE 0 END) as presents,
        SUM(CASE WHEN statut = 'absent' THEN 1 ELSE 0 END) as absents,
        SUM(CASE WHEN statut = 'retard' THEN 1 ELSE 0 END) as retards
    FROM presence p
    JOIN employe_station e ON p.id_employe = e.id_employe
    WHERE e.id_station = ? AND DATE(p.date_presence) = CURDATE()
");
$stmt->execute([$id_station]);
$stats_jour = $stmt->fetch(PDO::FETCH_ASSOC);

// Présences du mois (pour calendrier)
$stmt = $pdo->prepare("
    SELECT p.*, e.prenom, e.nom
    FROM presence p
    JOIN employe_station e ON p.id_employe = e.id_employe
    WHERE e.id_station = ?
    AND MONTH(p.date_presence) = ?
    AND YEAR(p.date_presence) = ?
    " . ($employe_filtre ? "AND p.id_employe = ?" : "") . "
    ORDER BY p.date_presence DESC
");
$params = [$id_station, $mois, $annee];
if ($employe_filtre) $params[] = $employe_filtre;
$stmt->execute($params);
$presences_mois = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Stats du mois
$stmt = $pdo->prepare("
    SELECT 
        COUNT(DISTINCT p.id_employe) as nb_employes,
        COUNT(*) as total_presences,
        SUM(CASE WHEN p.statut = 'present' THEN 1 ELSE 0 END) as presents,
        SUM(CASE WHEN p.statut = 'absent' THEN 1 ELSE 0 END) as absents,
        SUM(CASE WHEN p.statut = 'retard' THEN 1 ELSE 0 END) as retards,
        ROUND(SUM(CASE WHEN p.statut = 'present' THEN 1 ELSE 0 END) / COUNT(*) * 100, 1) as taux_presence
    FROM presence p
    JOIN employe_station e ON p.id_employe = e.id_employe
    WHERE e.id_station = ?
    AND MONTH(p.date_presence) = ?
    AND YEAR(p.date_presence) = ?
");
$stmt->execute([$id_station, $mois, $annee]);
$stats_mois = $stmt->fetch(PDO::FETCH_ASSOC);

// Liste employés
$stmt = $pdo->prepare("SELECT id_employe, prenom, nom FROM employe_station WHERE id_station = ? AND statut = 'actif' ORDER BY nom");
$stmt->execute([$id_station]);
$employes = $stmt->fetchAll(PDO::FETCH_ASSOC);

$nb_jours_mois = cal_days_in_month(CAL_GREGORIAN, $mois, $annee);
$mois_noms = ['', 'Janvier', 'Février', 'Mars', 'Avril', 'Mai', 'Juin', 'Juillet', 'Août', 'Septembre', 'Octobre', 'Novembre', 'Décembre'];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Suivi Présences - Gérant</title>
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
        .btn-secondary { background: white; color: #2563EB; border: 2px solid #2563EB; }
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 20px; margin-bottom: 30px; }
        .stat-card {
            background: white;
            border-radius: 12px;
            padding: 20px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            border-left: 4px solid;
        }
        .stat-card.primary { border-left-color: #2563EB; }
        .stat-card.success { border-left-color: #10B981; }
        .stat-card.danger { border-left-color: #EF4444; }
        .stat-card.warning { border-left-color: #F59E0B; }
        .stat-value { font-size: 32px; font-weight: 800; color: #1E293B; margin-bottom: 5px; }
        .stat-label { font-size: 13px; color: #64748B; }
        .card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            margin-bottom: 25px;
        }
        .card-title { font-size: 20px; font-weight: 700; color: #1E293B; margin-bottom: 20px; }
        .form-control {
            padding: 10px 15px;
            border: 2px solid #E2E8F0;
            border-radius: 8px;
            font-size: 14px;
        }
        .presence-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 15px;
            background: #F8FAFC;
            border-radius: 10px;
            margin-bottom: 10px;
            border-left: 4px solid;
        }
        .presence-item.present { border-left-color: #10B981; }
        .presence-item.absent { border-left-color: #EF4444; }
        .presence-item.retard { border-left-color: #F59E0B; }
        .badge {
            padding: 6px 14px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 700;
        }
        .badge.present { background: rgba(16, 185, 129, 0.1); color: #10B981; }
        .badge.absent { background: rgba(239, 68, 68, 0.1); color: #EF4444; }
        .badge.retard { background: rgba(245, 158, 11, 0.1); color: #F59E0B; }
        .calendar {
            display: grid;
            grid-template-columns: repeat(7, 1fr);
            gap: 5px;
        }
        .calendar-day {
            aspect-ratio: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
        }
        .calendar-day.header { background: #F1F5F9; color: #64748B; cursor: default; }
        .calendar-day.present { background: rgba(16, 185, 129, 0.1); color: #10B981; }
        .calendar-day.absent { background: rgba(239, 68, 68, 0.1); color: #EF4444; }
        .calendar-day.retard { background: rgba(245, 158, 11, 0.1); color: #F59E0B; }
        .calendar-day.empty { background: transparent; cursor: default; }
        .calendar-day:hover:not(.header):not(.empty) {
            transform: scale(1.1);
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <div class="page-title">
                <h1><i class="fas fa-user-check"></i> Suivi des Présences</h1>
            </div>
            <a href="employes.php" class="btn btn-secondary">
                <i class="fas fa-arrow-left"></i> Retour
            </a>
        </div>

        <div style="background: white; border-radius: 12px; padding: 15px 20px; margin-bottom: 20px; display: flex; gap: 15px; align-items: center; flex-wrap: wrap;">
            <span style="font-weight: 600; color: #1E293B;"><i class="fas fa-filter"></i> Filtres:</span>
            <select class="form-control" style="width: 200px;" onchange="location.href='?employe='+this.value+'&mois=<?= $mois ?>&annee=<?= $annee ?>'">
                <option value="">Tous les employés</option>
                <?php foreach ($employes as $emp): ?>
                    <option value="<?= $emp['id_employe'] ?>" <?= $employe_filtre == $emp['id_employe'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($emp['prenom'] . ' ' . $emp['nom']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <select class="form-control" style="width: 150px;" onchange="location.href='?mois='+this.value+'&annee=<?= $annee ?><?= $employe_filtre ? '&employe='.$employe_filtre : '' ?>'">
                <?php for($m = 1; $m <= 12; $m++): ?>
                    <option value="<?= $m ?>" <?= $mois == $m ? 'selected' : '' ?>><?= $mois_noms[$m] ?></option>
                <?php endfor; ?>
            </select>
            <select class="form-control" style="width: 120px;" onchange="location.href='?annee='+this.value+'&mois=<?= $mois ?><?= $employe_filtre ? '&employe='.$employe_filtre : '' ?>'">
                <?php for($a = date('Y'); $a >= date('Y')-2; $a--): ?>
                    <option value="<?= $a ?>" <?= $annee == $a ? 'selected' : '' ?>><?= $a ?></option>
                <?php endfor; ?>
            </select>
        </div>

        <div style="margin-bottom: 20px;">
            <h3 style="color: white; font-size: 20px; margin-bottom: 10px;">
                <i class="fas fa-calendar-day"></i> Aujourd'hui - <?= date('d/m/Y') ?>
            </h3>
        </div>

        <div class="stats-grid">
            <div class="stat-card primary">
                <div class="stat-value"><?= $stats_jour['total'] ?? 0 ?></div>
                <div class="stat-label"><i class="fas fa-users"></i> Pointages</div>
            </div>
            <div class="stat-card success">
                <div class="stat-value"><?= $stats_jour['presents'] ?? 0 ?></div>
                <div class="stat-label"><i class="fas fa-check-circle"></i> Présents</div>
            </div>
            <div class="stat-card danger">
                <div class="stat-value"><?= $stats_jour['absents'] ?? 0 ?></div>
                <div class="stat-label"><i class="fas fa-times-circle"></i> Absents</div>
            </div>
            <div class="stat-card warning">
                <div class="stat-value"><?= $stats_jour['retards'] ?? 0 ?></div>
                <div class="stat-label"><i class="fas fa-clock"></i> Retards</div>
            </div>
        </div>

        <div class="card">
            <div class="card-title"><i class="fas fa-list"></i> Pointages du Jour</div>
            <?php if (empty($presences_jour)): ?>
                <div style="text-align: center; padding: 40px; color: #94A3B8;">
                    <i class="fas fa-inbox" style="font-size: 48px; margin-bottom: 15px; opacity: 0.3;"></i>
                    <p>Aucun pointage aujourd'hui</p>
                </div>
            <?php else: ?>
                <?php foreach ($presences_jour as $p): ?>
                    <div class="presence-item <?= $p['statut'] ?>">
                        <div>
                            <div style="font-weight: 700; color: #1E293B; margin-bottom: 5px;">
                                <?= htmlspecialchars($p['prenom'] . ' ' . $p['nom']) ?>
                            </div>
                            <div style="font-size: 13px; color: #64748B;">
                                <i class="fas fa-briefcase"></i> <?= htmlspecialchars($p['poste']) ?>
                            </div>
                        </div>
                        <div style="text-align: right;">
                            <span class="badge <?= $p['statut'] ?>">
                                <?php if ($p['statut'] == 'present'): ?>
                                    <i class="fas fa-check-circle"></i> Présent
                                <?php elseif ($p['statut'] == 'absent'): ?>
                                    <i class="fas fa-times-circle"></i> Absent
                                <?php else: ?>
                                    <i class="fas fa-clock"></i> Retard
                                <?php endif; ?>
                            </span>
                            <div style="font-size: 13px; color: #64748B; margin-top: 5px;">
                                <?php if ($p['heure_arrivee']): ?>
                                    <i class="fas fa-sign-in-alt"></i> <?= date('H:i', strtotime($p['heure_arrivee'])) ?>
                                <?php endif; ?>
                                <?php if ($p['heure_depart']): ?>
                                    <i class="fas fa-sign-out-alt"></i> <?= date('H:i', strtotime($p['heure_depart'])) ?>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <div style="margin-bottom: 20px;">
            <h3 style="color: white; font-size: 20px; margin-bottom: 10px;">
                <i class="fas fa-calendar-alt"></i> <?= $mois_noms[$mois] ?> <?= $annee ?>
            </h3>
        </div>

        <div class="stats-grid">
            <div class="stat-card primary">
                <div class="stat-value"><?= $stats_mois['total_presences'] ?? 0 ?></div>
                <div class="stat-label"><i class="fas fa-list"></i> Total Pointages</div>
            </div>
            <div class="stat-card success">
                <div class="stat-value"><?= $stats_mois['taux_presence'] ?? 0 ?>%</div>
                <div class="stat-label"><i class="fas fa-chart-line"></i> Taux Présence</div>
            </div>
            <div class="stat-card danger">
                <div class="stat-value"><?= $stats_mois['absents'] ?? 0 ?></div>
                <div class="stat-label"><i class="fas fa-user-times"></i> Absences</div>
            </div>
            <div class="stat-card warning">
                <div class="stat-value"><?= $stats_mois['retards'] ?? 0 ?></div>
                <div class="stat-label"><i class="fas fa-clock"></i> Retards</div>
            </div>
        </div>

        <div class="card">
            <div class="card-title"><i class="fas fa-calendar"></i> Calendrier du Mois</div>
            <div class="calendar">
                <div class="calendar-day header">Dim</div>
                <div class="calendar-day header">Lun</div>
                <div class="calendar-day header">Mar</div>
                <div class="calendar-day header">Mer</div>
                <div class="calendar-day header">Jeu</div>
                <div class="calendar-day header">Ven</div>
                <div class="calendar-day header">Sam</div>
                
                <?php
                $premier_jour = date('w', strtotime("$annee-$mois-01"));
                for ($i = 0; $i < $premier_jour; $i++) {
                    echo '<div class="calendar-day empty"></div>';
                }
                
                for ($jour = 1; $jour <= $nb_jours_mois; $jour++) {
                    $date = sprintf("%04d-%02d-%02d", $annee, $mois, $jour);
                    $presences_jour_cal = array_filter($presences_mois, fn($p) => date('Y-m-d', strtotime($p['date_presence'])) == $date);
                    
                    $class = 'empty';
                    if (!empty($presences_jour_cal)) {
                        $statuts = array_column($presences_jour_cal, 'statut');
                        if (in_array('absent', $statuts)) $class = 'absent';
                        elseif (in_array('retard', $statuts)) $class = 'retard';
                        else $class = 'present';
                    }
                    
                    echo "<div class='calendar-day $class' title='$date'>$jour</div>";
                }
                ?>
            </div>
            <div style="display: flex; gap: 20px; margin-top: 20px; justify-content: center; font-size: 13px;">
                <span><span style="display: inline-block; width: 15px; height: 15px; background: rgba(16, 185, 129, 0.2); border-radius: 3px; margin-right: 5px;"></span> Présent</span>
                <span><span style="display: inline-block; width: 15px; height: 15px; background: rgba(245, 158, 11, 0.2); border-radius: 3px; margin-right: 5px;"></span> Retard</span>
                <span><span style="display: inline-block; width: 15px; height: 15px; background: rgba(239, 68, 68, 0.2); border-radius: 3px; margin-right: 5px;"></span> Absent</span>
            </div>
        </div>
    </div>
</body>
</html>
