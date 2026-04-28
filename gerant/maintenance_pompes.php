<?php
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'gerant') {
    header('Location: ../login.php');
    exit();
}

require_once __DIR__ . '/../config/database.php';

$id_station = $_SESSION['station_id'] ?? null;
$message = '';
$messageType = '';

// Messages de session
if (isset($_SESSION['maint_success'])) {
    $message = $_SESSION['maint_success'];
    $messageType = 'success';
    unset($_SESSION['maint_success']);
} elseif (isset($_SESSION['maint_error'])) {
    $message = $_SESSION['maint_error'];
    $messageType = 'error';
    unset($_SESSION['maint_error']);
}

// Traitement formulaire
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_pompe = $_POST['id_pompe'];
    $type = $_POST['type'] ?? 'preventive';
    $date_prevue = $_POST['date_prevue'];
    $description = trim($_POST['description'] ?? '');
    
    try {
        $pdo->beginTransaction();
        
        // Récupérer info pompe
        $stmt = $pdo->prepare("
            SELECT numero_pompe FROM pompe 
            WHERE id_pompe = ? AND id_station = ?
        ");
        $stmt->execute([$id_pompe, $id_station]);
        $pompe = $stmt->fetch();
        
        if (!$pompe) {
            throw new Exception("Pompe invalide");
        }
        
        // Créer intervention
        $stmt = $pdo->prepare("
            INSERT INTO intervention 
            (id_station, type_intervention, equipement, description, priorite, statut, declare_par, date_prevue)
            VALUES (?, 'maintenance', ?, ?, 'normale', 'validee', ?, ?)
        ");
        $stmt->execute([
            $id_station,
            "Pompe " . $pompe['numero_pompe'],
            "Maintenance " . $type . ($description ? "\n\n" . $description : ""),
            $_SESSION['user_id'],
            $date_prevue
        ]);
        
        // Mettre à jour statut pompe si date proche
        if (strtotime($date_prevue) <= strtotime('+2 days')) {
            $stmt = $pdo->prepare("
                UPDATE pompe 
                SET statut = 'maintenance'
                WHERE id_pompe = ?
            ");
            $stmt->execute([$id_pompe]);
        }
        
        $pdo->commit();
        $_SESSION['maint_success'] = "Maintenance planifiée avec succès pour le " . date('d/m/Y', strtotime($date_prevue));
    } catch (Exception $e) {
        $pdo->rollBack();
        $_SESSION['maint_error'] = "Erreur : " . $e->getMessage();
    }
    
    header("Location: maintenance_pompes.php");
    exit();
}

// Récupérer pompes
$stmt = $pdo->prepare("
    SELECT p.*, 
           c.nom_cuve, 
           car.nom_carburant,
           DATEDIFF(p.prochaine_maintenance, CURDATE()) as jours_avant_maintenance
    FROM pompe p
    JOIN cuve c ON p.id_cuve = c.id_cuve
    JOIN carburant car ON c.id_carburant = car.id_carburant
    WHERE p.id_station = ?
    ORDER BY p.prochaine_maintenance ASC
");
$stmt->execute([$id_station]);
$pompes = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Maintenances programmées
$stmt = $pdo->prepare("
    SELECT i.*, 
           u.prenom, 
           u.nom
    FROM intervention i
    LEFT JOIN utilisateur u ON i.declare_par = u.id_user
    WHERE i.id_station = ? 
    AND i.type_intervention = 'maintenance'
    AND i.statut IN ('en_attente', 'validee', 'en_cours')
    ORDER BY i.date_prevue ASC, i.date_declaration DESC
    LIMIT 20
");
$stmt->execute([$id_station]);
$maintenances = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Stats maintenances
$stmt = $pdo->prepare("
    SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN statut = 'validee' THEN 1 ELSE 0 END) as validees,
        SUM(CASE WHEN statut = 'en_cours' THEN 1 ELSE 0 END) as en_cours,
        SUM(CASE WHEN statut = 'terminee' THEN 1 ELSE 0 END) as terminees
    FROM intervention
    WHERE id_station = ? 
    AND type_intervention = 'maintenance'
    AND date_declaration >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
");
$stmt->execute([$id_station]);
$stats = $stmt->fetch(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Planifier Maintenance - Gérant</title>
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

        .btn-secondary {
            background: white;
            color: var(--primary);
            border: 2px solid var(--primary);
        }

        .btn-primary {
            background: linear-gradient(135deg, var(--primary), #7C3AED);
            color: white;
        }

        .alert {
            padding: 15px 20px;
            border-radius: 12px;
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            gap: 12px;
            animation: slideDown 0.3s ease;
        }

        @keyframes slideDown {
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

        .alert-error {
            background: #FEE2E2;
            color: #991B1B;
            border: 1px solid #EF4444;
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

        .stat-card.primary { border-left-color: var(--primary); }
        .stat-card.success { border-left-color: var(--success); }
        .stat-card.warning { border-left-color: var(--warning); }
        .stat-card.danger { border-left-color: var(--danger); }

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

        .content-grid {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 30px;
        }

        .card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }

        .card-title {
            font-size: 20px;
            font-weight: 700;
            color: var(--dark);
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .pompes-grid {
            display: grid;
            gap: 15px;
        }

        .pompe-item {
            border: 2px solid #E2E8F0;
            border-radius: 12px;
            padding: 20px;
            transition: all 0.3s;
            cursor: pointer;
        }

        .pompe-item:hover {
            border-color: var(--primary);
            box-shadow: 0 4px 12px rgba(37, 99, 235, 0.2);
        }

        .pompe-item.urgent {
            border-color: var(--danger);
            background: rgba(239, 68, 68, 0.03);
        }

        .pompe-item.warning {
            border-color: var(--warning);
            background: rgba(245, 158, 11, 0.03);
        }

        .pompe-header {
            display: flex;
            justify-content: space-between;
            align-items: start;
            margin-bottom: 15px;
        }

        .pompe-name {
            font-size: 18px;
            font-weight: 700;
            color: var(--dark);
        }

        .pompe-info {
            font-size: 13px;
            color: #64748B;
            margin-top: 5px;
        }

        .badge {
            padding: 6px 14px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 700;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }

        .badge.ok {
            background: rgba(16, 185, 129, 0.1);
            color: var(--success);
        }

        .badge.warning {
            background: rgba(245, 158, 11, 0.1);
            color: var(--warning);
        }

        .badge.urgent {
            background: rgba(239, 68, 68, 0.1);
            color: var(--danger);
            animation: pulse 2s infinite;
        }

        @keyframes pulse {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.6; }
        }

        .maint-list {
            display: flex;
            flex-direction: column;
            gap: 12px;
            max-height: 600px;
            overflow-y: auto;
        }

        .maint-item {
            border: 1px solid #E2E8F0;
            border-left: 4px solid;
            border-radius: 10px;
            padding: 15px;
        }

        .maint-item.en_attente { border-left-color: #F59E0B; }
        .maint-item.validee { border-left-color: #2563EB; }
        .maint-item.en_cours { border-left-color: #10B981; }

        .maint-header {
            display: flex;
            justify-content: space-between;
            align-items: start;
            margin-bottom: 10px;
        }

        .maint-title {
            font-weight: 700;
            color: var(--dark);
            margin-bottom: 5px;
        }

        .maint-date {
            font-size: 13px;
            color: #64748B;
        }

        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.5);
        }

        .modal-content {
            background: white;
            margin: 5% auto;
            padding: 30px;
            border-radius: 15px;
            max-width: 600px;
            max-height: 80vh;
            overflow-y: auto;
        }

        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
        }

        .modal-title {
            font-size: 24px;
            font-weight: 700;
            color: var(--dark);
        }

        .close-btn {
            font-size: 28px;
            color: #94A3B8;
            cursor: pointer;
            transition: color 0.3s;
        }

        .close-btn:hover {
            color: var(--danger);
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            font-size: 14px;
            font-weight: 600;
            color: var(--dark);
            margin-bottom: 8px;
        }

        .required {
            color: var(--danger);
        }

        .form-control {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #E2E8F0;
            border-radius: 10px;
            font-size: 14px;
            font-family: inherit;
            transition: all 0.3s;
        }

        .form-control:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.1);
        }

        .form-control:disabled {
            background: var(--light);
            cursor: not-allowed;
        }

        @media (max-width: 1024px) {
            .content-grid {
                grid-template-columns: 1fr;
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
                    <i class="fas fa-wrench"></i>
                    Planifier Maintenance Pompes
                </h1>
            </div>
            <a href="pompes.php" class="btn btn-secondary">
                <i class="fas fa-arrow-left"></i>
                Retour
            </a>
        </div>

        <!-- Messages -->
        <?php if ($message): ?>
            <div class="alert alert-<?= $messageType ?>">
                <i class="fas fa-<?= $messageType === 'success' ? 'check-circle' : 'exclamation-circle' ?>"></i>
                <span><?= htmlspecialchars($message) ?></span>
            </div>
        <?php endif; ?>

        <!-- Stats -->
        <div class="stats-grid">
            <div class="stat-card primary">
                <div class="stat-value"><?= $stats['total'] ?></div>
                <div class="stat-label">
                    <i class="fas fa-wrench"></i> Total Maintenances (30j)
                </div>
            </div>

            <div class="stat-card warning">
                <div class="stat-value"><?= $stats['validees'] ?></div>
                <div class="stat-label">
                    <i class="fas fa-clock"></i> Validées
                </div>
            </div>

            <div class="stat-card success">
                <div class="stat-value"><?= $stats['en_cours'] ?></div>
                <div class="stat-label">
                    <i class="fas fa-spinner"></i> En Cours
                </div>
            </div>

            <div class="stat-card success">
                <div class="stat-value"><?= $stats['terminees'] ?></div>
                <div class="stat-label">
                    <i class="fas fa-check-circle"></i> Terminées
                </div>
            </div>
        </div>

        <!-- Content Grid -->
        <div class="content-grid">
            <!-- Pompes List -->
            <div class="card">
                <div class="card-title">
                    <i class="fas fa-gas-pump"></i>
                    Pompes - Planifier Maintenance
                </div>
                <div class="pompes-grid">
                    <?php foreach ($pompes as $pompe): ?>
                        <?php
                        $class = '';
                        $badge_class = 'ok';
                        $badge_text = 'À jour';
                        
                        if ($pompe['jours_avant_maintenance'] < 0) {
                            $class = 'urgent';
                            $badge_class = 'urgent';
                            $badge_text = 'En retard (' . abs($pompe['jours_avant_maintenance']) . 'j)';
                        } elseif ($pompe['jours_avant_maintenance'] <= 7) {
                            $class = 'warning';
                            $badge_class = 'warning';
                            $badge_text = 'Bientôt (' . $pompe['jours_avant_maintenance'] . 'j)';
                        }
                        ?>
                        <div class="pompe-item <?= $class ?>" onclick="openModal(<?= htmlspecialchars(json_encode($pompe)) ?>)">
                            <div class="pompe-header">
                                <div>
                                    <div class="pompe-name">
                                        <i class="fas fa-gas-pump"></i>
                                        <?= htmlspecialchars($pompe['numero_pompe']) ?>
                                    </div>
                                    <div class="pompe-info">
                                        <i class="fas fa-drum"></i> <?= htmlspecialchars($pompe['nom_cuve']) ?>
                                        • <?= htmlspecialchars($pompe['nom_carburant']) ?>
                                    </div>
                                </div>
                                <span class="badge <?= $badge_class ?>">
                                    <?php if ($badge_class == 'urgent'): ?>
                                        <i class="fas fa-exclamation-circle"></i>
                                    <?php elseif ($badge_class == 'warning'): ?>
                                        <i class="fas fa-exclamation-triangle"></i>
                                    <?php else: ?>
                                        <i class="fas fa-check-circle"></i>
                                    <?php endif; ?>
                                    <?= $badge_text ?>
                                </span>
                            </div>
                            <div style="font-size: 13px; color: #64748B; margin-top: 10px;">
                                <?php if ($pompe['derniere_maintenance']): ?>
                                    <i class="fas fa-history"></i>
                                    Dernière: <?= date('d/m/Y', strtotime($pompe['derniere_maintenance'])) ?><br>
                                <?php endif; ?>
                                <i class="fas fa-calendar"></i>
                                Prochaine: <?= date('d/m/Y', strtotime($pompe['prochaine_maintenance'])) ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Maintenances Programmées -->
            <div class="card">
                <div class="card-title">
                    <i class="fas fa-calendar-check"></i>
                    Maintenances Programmées
                </div>
                <div class="maint-list">
                    <?php if (empty($maintenances)): ?>
                        <div style="text-align: center; padding: 40px; color: #94A3B8;">
                            <i class="fas fa-inbox" style="font-size: 48px; margin-bottom: 10px; opacity: 0.3;"></i>
                            <p>Aucune maintenance programmée</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($maintenances as $maint): ?>
                            <div class="maint-item <?= $maint['statut'] ?>">
                                <div class="maint-header">
                                    <div style="flex: 1;">
                                        <div class="maint-title">
                                            <?= htmlspecialchars($maint['equipement']) ?>
                                        </div>
                                        <div class="maint-date">
                                            <i class="fas fa-calendar"></i>
                                            Prévue: <?= $maint['date_prevue'] ? date('d/m/Y', strtotime($maint['date_prevue'])) : 'Non définie' ?>
                                        </div>
                                        <?php if ($maint['prenom']): ?>
                                            <div style="font-size: 12px; color: #94A3B8; margin-top: 5px;">
                                                <i class="fas fa-user"></i>
                                                <?= htmlspecialchars($maint['prenom'] . ' ' . $maint['nom']) ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                    <span class="badge" style="background: <?= $maint['statut'] == 'validee' ? 'rgba(37, 99, 235, 0.1)' : ($maint['statut'] == 'en_cours' ? 'rgba(16, 185, 129, 0.1)' : 'rgba(245, 158, 11, 0.1)') ?>; color: <?= $maint['statut'] == 'validee' ? '#2563EB' : ($maint['statut'] == 'en_cours' ? '#10B981' : '#F59E0B') ?>;">
                                        <?= ucfirst(str_replace('_', ' ', $maint['statut'])) ?>
                                    </span>
                                </div>
                                <?php if ($maint['description']): ?>
                                    <div style="font-size: 13px; color: #64748B; margin-top: 10px; line-height: 1.5;">
                                        <?= nl2br(htmlspecialchars($maint['description'])) ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal -->
    <div id="maintenanceModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title">
                    <i class="fas fa-wrench"></i>
                    Planifier Maintenance
                </h2>
                <span class="close-btn" onclick="closeModal()">&times;</span>
            </div>
            
            <form method="POST" action="">
                <input type="hidden" name="id_pompe" id="modal_id_pompe">
                
                <div class="form-group">
                    <label>Pompe</label>
                    <input type="text" class="form-control" id="modal_display_pompe" disabled>
                </div>

                <div class="form-group">
                    <label>Cuve & Carburant</label>
                    <input type="text" class="form-control" id="modal_cuve_info" disabled>
                </div>

                <div class="form-group">
                    <label>
                        Date Prévue <span class="required">*</span>
                    </label>
                    <input type="datetime-local" name="date_prevue" class="form-control" required>
                </div>

                <div class="form-group">
                    <label>Type de Maintenance</label>
                    <select name="type" class="form-control">
                        <option value="preventive">Préventive</option>
                        <option value="corrective">Corrective</option>
                        <option value="urgente">Urgente</option>
                    </select>
                </div>

                <div class="form-group">
                    <label>Description / Notes</label>
                    <textarea name="description" class="form-control" rows="4" placeholder="Détails des travaux à effectuer, pièces nécessaires, etc."></textarea>
                </div>

                <div style="background: rgba(37, 99, 235, 0.05); border-left: 4px solid var(--primary); padding: 15px; border-radius: 8px; margin: 20px 0;">
                    <div style="font-weight: 600; color: var(--primary); margin-bottom: 8px;">
                        <i class="fas fa-info-circle"></i> Information
                    </div>
                    <div style="font-size: 13px; color: #64748B; line-height: 1.6;">
                        • La maintenance sera enregistrée comme intervention validée<br>
                        • La pompe sera mise en statut "maintenance" si la date est dans moins de 2 jours<br>
                        • Vous pourrez suivre l'avancement dans le module Interventions
                    </div>
                </div>

                <div style="display: flex; gap: 10px; margin-top: 25px;">
                    <button type="submit" class="btn btn-primary" style="flex: 1;">
                        <i class="fas fa-save"></i>
                        Planifier la Maintenance
                    </button>
                    <button type="button" class="btn btn-secondary" onclick="closeModal()">
                        <i class="fas fa-times"></i>
                        Annuler
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function openModal(pompe) {
            document.getElementById('modal_id_pompe').value = pompe.id_pompe;
            document.getElementById('modal_display_pompe').value = pompe.numero_pompe;
            document.getElementById('modal_cuve_info').value = pompe.nom_cuve + ' - ' + pompe.nom_carburant;
            document.getElementById('maintenanceModal').style.display = 'block';
        }

        function closeModal() {
            document.getElementById('maintenanceModal').style.display = 'none';
        }

        window.onclick = function(event) {
            const modal = document.getElementById('maintenanceModal');
            if (event.target == modal) {
                closeModal();
            }
        }

        // Fermer modal avec ESC
        document.addEventListener('keydown', function(event) {
            if (event.key === 'Escape') {
                closeModal();
            }
        });
    </script>
</body>
</html>