<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'gerant') {
    header('Location: ../login.php'); exit();
}
require_once __DIR__ . '/../config/database.php';
$id_station = $_SESSION['station_id'];
$id_intervention = $_GET['id'] ?? null;

if (!$id_intervention) {
    header('Location: interventions.php'); exit();
}

// Récupérer intervention
$stmt = $pdo->prepare("
    SELECT i.*, u.nom, u.prenom
    FROM intervention i
    LEFT JOIN utilisateur u ON i.declare_par = u.id_user
    WHERE i.id_intervention = ? AND i.id_station = ?
");
$stmt->execute([$id_intervention, $id_station]);
$inter = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$inter || $inter['statut'] != 'en_attente') {
    header('Location: interventions.php'); exit();
}

$message = '';
$messageType = '';

// Traitement formulaire
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'];
    $date_prevue = $_POST['date_prevue'] ?? null;
    $cout_estime = $_POST['cout_estime'] ?? null;
    $notes = trim($_POST['notes'] ?? '');
    
    try {
        $pdo->beginTransaction();
        
        if ($action === 'valider') {
            $stmt = $pdo->prepare("
                UPDATE intervention 
                SET statut = 'validee',
                    date_prevue = ?,
                    cout_estime = ?,
                    notes = ?,
                    valide_par = ?
                WHERE id_intervention = ?
            ");
            $stmt->execute([$date_prevue, $cout_estime, $notes, $_SESSION['user_id'], $id_intervention]);
            $_SESSION['success'] = "Intervention validée avec succès";
            
        } elseif ($action === 'rejeter') {
            $stmt = $pdo->prepare("
                UPDATE intervention 
                SET statut = 'rejetee',
                    notes = ?,
                    valide_par = ?
                WHERE id_intervention = ?
            ");
            $stmt->execute([$notes, $_SESSION['user_id'], $id_intervention]);
            $_SESSION['success'] = "Intervention rejetée";
        }
        
        $pdo->commit();
        header("Location: interventions.php");
        exit();
        
    } catch (Exception $e) {
        $pdo->rollBack();
        $message = "Erreur : " . $e->getMessage();
        $messageType = 'error';
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Valider Intervention - Gérant</title>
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
        .container { max-width: 900px; margin: 0 auto; }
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
        .btn-success { background: #10B981; color: white; }
        .btn-danger { background: #EF4444; color: white; }
        .card {
            background: white;
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            margin-bottom: 25px;
        }
        .card-title {
            font-size: 20px;
            font-weight: 700;
            color: #1E293B;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .form-group { margin-bottom: 20px; }
        .form-group label {
            display: block;
            font-weight: 600;
            color: #1E293B;
            margin-bottom: 8px;
            font-size: 14px;
        }
        .required { color: #EF4444; }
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
            border-color: #2563EB;
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.1);
        }
        textarea.form-control { min-height: 120px; resize: vertical; }
        .alert {
            padding: 15px 20px;
            border-radius: 12px;
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .alert-error { background: #FEE2E2; color: #991B1B; border: 1px solid #EF4444; }
        .info-box {
            background: #F8FAFC;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 20px;
        }
        .info-item {
            display: flex;
            justify-content: space-between;
            padding: 10px 0;
            border-bottom: 1px solid #E2E8F0;
        }
        .info-item:last-child { border-bottom: none; }
        .info-label { color: #64748B; font-weight: 600; }
        .info-value { color: #1E293B; font-weight: 600; }
        .badge {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 700;
        }
        .badge.urgente { background: rgba(239, 68, 68, 0.1); color: #EF4444; }
        .badge.haute { background: rgba(245, 158, 11, 0.1); color: #F59E0B; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <div class="page-title">
                <h1><i class="fas fa-check-circle"></i> Valider l'Intervention</h1>
            </div>
            <a href="intervention_detail.php?id=<?= $id_intervention ?>" class="btn btn-secondary">
                <i class="fas fa-arrow-left"></i> Retour
            </a>
        </div>

        <?php if ($message): ?>
            <div class="alert alert-error">
                <i class="fas fa-exclamation-circle"></i>
                <span><?= htmlspecialchars($message) ?></span>
            </div>
        <?php endif; ?>

        <div class="card">
            <div class="card-title">
                <i class="fas fa-info-circle"></i>
                Informations Intervention
            </div>
            <div class="info-box">
                <div class="info-item">
                    <span class="info-label">Équipement</span>
                    <span class="info-value"><?= htmlspecialchars($inter['equipement']) ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">Type</span>
                    <span class="info-value"><?= ucfirst($inter['type_intervention']) ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">Priorité</span>
                    <span class="badge <?= $inter['priorite'] ?>">
                        <?= ucfirst($inter['priorite']) ?>
                    </span>
                </div>
                <div class="info-item">
                    <span class="info-label">Déclaré par</span>
                    <span class="info-value"><?= htmlspecialchars($inter['prenom'] . ' ' . $inter['nom']) ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">Date déclaration</span>
                    <span class="info-value"><?= date('d/m/Y H:i', strtotime($inter['date_declaration'])) ?></span>
                </div>
            </div>
            
            <div style="background: #F8FAFC; padding: 15px; border-radius: 10px;">
                <div style="font-weight: 600; color: #1E293B; margin-bottom: 8px;">Description :</div>
                <div style="color: #64748B; line-height: 1.6;">
                    <?= nl2br(htmlspecialchars($inter['description'])) ?>
                </div>
            </div>
        </div>

        <form method="POST" action="">
            <div class="card">
                <div class="card-title">
                    <i class="fas fa-edit"></i>
                    Validation de l'Intervention
                </div>

                <div class="form-group">
                    <label>Date Prévue <span class="required">*</span></label>
                    <input type="date" name="date_prevue" class="form-control" required 
                           min="<?= date('Y-m-d') ?>" value="<?= date('Y-m-d', strtotime('+1 day')) ?>">
                </div>

                <div class="form-group">
                    <label>Coût Estimé (MRU)</label>
                    <input type="number" name="cout_estime" class="form-control" 
                           min="0" step="100" placeholder="Ex: 25000">
                </div>

                <div class="form-group">
                    <label>Notes / Instructions</label>
                    <textarea name="notes" class="form-control" 
                              placeholder="Instructions pour le technicien, remarques..."></textarea>
                </div>

                <div style="background: rgba(37, 99, 235, 0.05); border-left: 4px solid #2563EB; padding: 15px; border-radius: 10px; margin-bottom: 20px;">
                    <strong style="color: #2563EB;"><i class="fas fa-info-circle"></i> Information :</strong>
                    <ul style="margin: 10px 0 0 20px; color: #64748B; font-size: 14px; line-height: 1.6;">
                        <li>La validation permettra au technicien de commencer l'intervention</li>
                        <li>Une notification sera envoyée au déclarant</li>
                        <li>Le statut passera à "Validée"</li>
                    </ul>
                </div>

                <div style="display: flex; gap: 15px;">
                    <button type="submit" name="action" value="valider" class="btn btn-success" style="flex: 1;">
                        <i class="fas fa-check"></i>
                        Valider l'Intervention
                    </button>
                    <button type="submit" name="action" value="rejeter" class="btn btn-danger" 
                            onclick="return confirm('Êtes-vous sûr de vouloir rejeter cette intervention ?')">
                        <i class="fas fa-times"></i>
                        Rejeter
                    </button>
                </div>
            </div>
        </form>
    </div>
</body>
</html>
