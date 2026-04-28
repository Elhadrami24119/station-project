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

// Récupérer message de session
if (isset($_SESSION['ravit_success'])) {
    $message = $_SESSION['ravit_success'];
    $messageType = 'success';
    unset($_SESSION['ravit_success']);
} elseif (isset($_SESSION['ravit_error'])) {
    $message = $_SESSION['ravit_error'];
    $messageType = 'error';
    unset($_SESSION['ravit_error']);
}

// Traitement du formulaire
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_cuve = $_POST['id_cuve'] ?? null;
    $quantite = $_POST['quantite'] ?? 0;
    $reference = trim($_POST['reference'] ?? '');
    $motif = trim($_POST['motif'] ?? '');
    $date_livraison = $_POST['date_livraison'] ?? date('Y-m-d H:i:s');

    if ($id_cuve && $quantite > 0) {
        try {
            $pdo->beginTransaction();

            // Vérifier que la cuve appartient à la station
            $stmt = $pdo->prepare("SELECT * FROM cuve WHERE id_cuve = ? AND id_station = ?");
            $stmt->execute([$id_cuve, $id_station]);
            $cuve = $stmt->fetch();

            if (!$cuve) {
                throw new Exception("Cuve invalide");
            }

            // Vérifier que ça ne dépasse pas la capacité
            $nouveau_niveau = $cuve['niveau_actuel'] + $quantite;
            if ($nouveau_niveau > $cuve['capacite_max']) {
                throw new Exception("La quantité dépasse la capacité maximale de la cuve");
            }

            // Enregistrer le mouvement
            $stmt = $pdo->prepare("
                INSERT INTO mouvement_carburant 
                (id_cuve, type_mouvement, quantite, date_mouvement, motif, id_user, reference_livraison) 
                VALUES (?, 'entree', ?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $id_cuve,
                $quantite,
                $date_livraison,
                $motif,
                $_SESSION['user_id'],
                $reference
            ]);

            // Mettre à jour le niveau de la cuve
            $stmt = $pdo->prepare("
                UPDATE cuve 
                SET niveau_actuel = niveau_actuel + ?,
                    derniere_mise_a_jour = NOW()
                WHERE id_cuve = ?
            ");
            $stmt->execute([$quantite, $id_cuve]);

            // Résoudre les alertes de niveau critique si applicable
            if ($nouveau_niveau > $cuve['niveau_critique']) {
                $stmt = $pdo->prepare("
                    UPDATE alerte_cuve 
                    SET statut = 'resolue',
                        date_resolution = NOW(),
                        resolu_par = ?
                    WHERE id_cuve = ? 
                    AND type_alerte = 'niveau_critique' 
                    AND statut = 'active'
                ");
                $stmt->execute([$_SESSION['user_id'], $id_cuve]);
            }

            $pdo->commit();

            $_SESSION['ravit_success'] = "Livraison enregistrée avec succès ! Niveau mis à jour : " . 
                                          number_format($nouveau_niveau, 0, ',', ' ') . " L";
            header("Location: ravitaillement.php");
            exit();

        } catch (Exception $e) {
            $pdo->rollBack();
            $_SESSION['ravit_error'] = "Erreur : " . $e->getMessage();
            header("Location: ravitaillement.php");
            exit();
        }
    } else {
        $_SESSION['ravit_error'] = "Veuillez remplir tous les champs obligatoires";
        header("Location: ravitaillement.php");
        exit();
    }
}

// Récupérer les cuves
$stmt = $pdo->prepare("
    SELECT c.*, car.nom_carburant,
           ROUND((c.niveau_actuel / c.capacite_max) * 100, 1) as pourcentage,
           (c.capacite_max - c.niveau_actuel) as capacite_restante
    FROM cuve c
    JOIN carburant car ON c.id_carburant = car.id_carburant
    WHERE c.id_station = ?
    ORDER BY c.nom_cuve
");
$stmt->execute([$id_station]);
$cuves = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Cuve pré-sélectionnée (depuis URL)
$cuve_preselect = $_GET['cuve'] ?? '';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Enregistrer Ravitaillement - Gérant</title>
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
            max-width: 900px;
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
            font-size: 16px;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(37, 99, 235, 0.4);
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

        .form-card {
            background: white;
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }

        .form-section {
            margin-bottom: 30px;
        }

        .section-title {
            font-size: 18px;
            font-weight: 700;
            color: var(--dark);
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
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

        .cuve-select {
            position: relative;
        }

        .cuve-option {
            padding: 15px;
            border-bottom: 1px solid #E2E8F0;
        }

        .cuve-info {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .cuve-name {
            font-weight: 600;
            color: var(--dark);
        }

        .cuve-details {
            display: flex;
            justify-content: space-between;
            font-size: 12px;
            color: #64748B;
            margin-top: 5px;
        }

        .progress-mini {
            height: 6px;
            background: #E2E8F0;
            border-radius: 3px;
            overflow: hidden;
            margin-top: 8px;
        }

        .progress-fill-mini {
            height: 100%;
            transition: width 0.3s;
        }

        .progress-fill-mini.ok { background: var(--success); }
        .progress-fill-mini.warning { background: var(--warning); }
        .progress-fill-mini.critical { background: var(--danger); }

        .help-text {
            font-size: 12px;
            color: #64748B;
            margin-top: 5px;
        }

        .info-box {
            background: rgba(37, 99, 235, 0.05);
            border-left: 4px solid var(--primary);
            padding: 15px;
            border-radius: 8px;
            margin-top: 20px;
        }

        .info-box-title {
            font-weight: 600;
            color: var(--primary);
            margin-bottom: 8px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .cuve-preview {
            background: var(--light);
            padding: 20px;
            border-radius: 12px;
            margin-top: 20px;
            display: none;
        }

        .cuve-preview.active {
            display: block;
            animation: fadeIn 0.3s ease;
        }

        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }

        .preview-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 15px;
            margin-top: 15px;
        }

        .preview-item {
            text-align: center;
        }

        .preview-label {
            font-size: 12px;
            color: #64748B;
            margin-bottom: 5px;
        }

        .preview-value {
            font-size: 18px;
            font-weight: 700;
            color: var(--dark);
        }

        @media (max-width: 768px) {
            .header {
                flex-direction: column;
                gap: 15px;
            }

            .preview-grid {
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
                    <i class="fas fa-truck"></i>
                    Enregistrer Ravitaillement
                </h1>
            </div>
            <a href="cuves.php" class="btn btn-secondary">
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

        <!-- Form -->
        <div class="form-card">
            <form method="POST" action="" id="ravitaillementForm">
                <!-- Sélection Cuve -->
                <div class="form-section">
                    <div class="section-title">
                        <i class="fas fa-drum"></i>
                        Cuve à Ravitailler
                    </div>

                    <div class="form-group">
                        <label>
                            Sélectionner la cuve <span class="required">*</span>
                        </label>
                        <select name="id_cuve" class="form-control" required id="cuveSelect">
                            <option value="">-- Choisir une cuve --</option>
                            <?php foreach ($cuves as $c): ?>
                                <option 
                                    value="<?= $c['id_cuve'] ?>"
                                    data-nom="<?= htmlspecialchars($c['nom_cuve']) ?>"
                                    data-carburant="<?= htmlspecialchars($c['nom_carburant']) ?>"
                                    data-niveau="<?= $c['niveau_actuel'] ?>"
                                    data-capacite="<?= $c['capacite_max'] ?>"
                                    data-restant="<?= $c['capacite_restante'] ?>"
                                    data-pourcentage="<?= $c['pourcentage'] ?>"
                                    <?= $cuve_preselect == $c['id_cuve'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($c['nom_cuve']) ?> - 
                                    <?= htmlspecialchars($c['nom_carburant']) ?> 
                                    (<?= number_format($c['niveau_actuel'], 0, ',', ' ') ?> / 
                                    <?= number_format($c['capacite_max'], 0, ',', ' ') ?> L - 
                                    <?= $c['pourcentage'] ?>%)
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <div class="help-text">
                            <i class="fas fa-info-circle"></i>
                            Sélectionnez la cuve qui recevra le carburant
                        </div>
                    </div>

                    <!-- Aperçu Cuve -->
                    <div class="cuve-preview" id="cuvePreview">
                        <h4 style="color: var(--dark); margin-bottom: 10px;">
                            <i class="fas fa-eye"></i> Aperçu
                        </h4>
                        <div class="preview-grid">
                            <div class="preview-item">
                                <div class="preview-label">Niveau Actuel</div>
                                <div class="preview-value" id="previewNiveau">0 L</div>
                            </div>
                            <div class="preview-item">
                                <div class="preview-label">Capacité Max</div>
                                <div class="preview-value" id="previewCapacite">0 L</div>
                            </div>
                            <div class="preview-item">
                                <div class="preview-label">Espace Restant</div>
                                <div class="preview-value" id="previewRestant" style="color: var(--success);">0 L</div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Détails Livraison -->
                <div class="form-section">
                    <div class="section-title">
                        <i class="fas fa-clipboard-list"></i>
                        Détails de la Livraison
                    </div>

                    <div class="form-group">
                        <label>
                            Quantité livrée (Litres) <span class="required">*</span>
                        </label>
                        <input 
                            type="number" 
                            name="quantite" 
                            class="form-control" 
                            placeholder="Ex: 5000"
                            step="0.01"
                            min="0"
                            required
                            id="quantiteInput">
                        <div class="help-text" id="quantiteHelp">
                            <i class="fas fa-info-circle"></i>
                            Entrez la quantité de carburant livrée
                        </div>
                    </div>

                    <div class="form-group">
                        <label>
                            Date et heure de livraison <span class="required">*</span>
                        </label>
                        <input 
                            type="datetime-local" 
                            name="date_livraison" 
                            class="form-control" 
                            value="<?= date('Y-m-d\TH:i') ?>"
                            required>
                    </div>

                    <div class="form-group">
                        <label>
                            Référence bon de livraison
                        </label>
                        <input 
                            type="text" 
                            name="reference" 
                            class="form-control" 
                            placeholder="Ex: BL-2024-001">
                        <div class="help-text">
                            <i class="fas fa-info-circle"></i>
                            Numéro du bon de livraison (optionnel)
                        </div>
                    </div>

                    <div class="form-group">
                        <label>
                            Motif / Observations
                        </label>
                        <textarea 
                            name="motif" 
                            class="form-control" 
                            rows="3"
                            placeholder="Ex: Livraison programmée, Réapprovisionnement urgent, etc."></textarea>
                    </div>
                </div>

                <!-- Info Box -->
                <div class="info-box">
                    <div class="info-box-title">
                        <i class="fas fa-lightbulb"></i>
                        Important
                    </div>
                    <ul style="margin: 0; padding-left: 20px; color: #64748B; line-height: 1.8;">
                        <li>Vérifiez que la quantité correspond au bon de livraison</li>
                        <li>La quantité ne doit pas dépasser la capacité maximale de la cuve</li>
                        <li>Le niveau de la cuve sera automatiquement mis à jour</li>
                        <li>Les alertes de niveau critique seront résolues si applicable</li>
                    </ul>
                </div>

                <!-- Submit -->
                <div style="margin-top: 30px; display: flex; gap: 15px;">
                    <button type="submit" class="btn btn-primary" style="flex: 1;">
                        <i class="fas fa-save"></i>
                        Enregistrer la Livraison
                    </button>
                    <a href="cuves.php" class="btn btn-secondary">
                        <i class="fas fa-times"></i>
                        Annuler
                    </a>
                </div>
            </form>
        </div>
    </div>

    <script>
        // Afficher aperçu cuve sélectionnée
        document.getElementById('cuveSelect').addEventListener('change', function() {
            const option = this.options[this.selectedIndex];
            const preview = document.getElementById('cuvePreview');

            if (this.value) {
                const niveau = parseFloat(option.dataset.niveau);
                const capacite = parseFloat(option.dataset.capacite);
                const restant = parseFloat(option.dataset.restant);

                document.getElementById('previewNiveau').textContent = 
                    niveau.toLocaleString('fr-FR') + ' L';
                document.getElementById('previewCapacite').textContent = 
                    capacite.toLocaleString('fr-FR') + ' L';
                document.getElementById('previewRestant').textContent = 
                    restant.toLocaleString('fr-FR') + ' L';

                preview.classList.add('active');
            } else {
                preview.classList.remove('active');
            }
        });

        // Validation quantité
        document.getElementById('quantiteInput').addEventListener('input', function() {
            const cuveSelect = document.getElementById('cuveSelect');
            const option = cuveSelect.options[cuveSelect.selectedIndex];
            const helpText = document.getElementById('quantiteHelp');

            if (cuveSelect.value && this.value) {
                const quantite = parseFloat(this.value);
                const restant = parseFloat(option.dataset.restant);

                if (quantite > restant) {
                    helpText.innerHTML = 
                        '<i class="fas fa-exclamation-triangle"></i> ' +
                        '<span style="color: var(--danger); font-weight: 600;">⚠️ Attention : La quantité dépasse la capacité restante (' + 
                        restant.toLocaleString('fr-FR') + ' L)</span>';
                    this.style.borderColor = 'var(--danger)';
                } else {
                    helpText.innerHTML = 
                        '<i class="fas fa-check-circle"></i> ' +
                        '<span style="color: var(--success); font-weight: 600;">✓ Quantité valide</span>';
                    this.style.borderColor = 'var(--success)';
                }
            }
        });

        // Validation formulaire
        document.getElementById('ravitaillementForm').addEventListener('submit', function(e) {
            const cuveSelect = document.getElementById('cuveSelect');
            const quantiteInput = document.getElementById('quantiteInput');

            if (!cuveSelect.value) {
                e.preventDefault();
                alert('Veuillez sélectionner une cuve');
                cuveSelect.focus();
                return false;
            }

            if (!quantiteInput.value || parseFloat(quantiteInput.value) <= 0) {
                e.preventDefault();
                alert('Veuillez entrer une quantité valide');
                quantiteInput.focus();
                return false;
            }

            const option = cuveSelect.options[cuveSelect.selectedIndex];
            const quantite = parseFloat(quantiteInput.value);
            const restant = parseFloat(option.dataset.restant);

            if (quantite > restant) {
                if (!confirm('⚠️ ATTENTION : La quantité dépasse la capacité restante de la cuve. Voulez-vous continuer ?')) {
                    e.preventDefault();
                    return false;
                }
            }
        });

        // Trigger preview si cuve présélectionnée
        window.addEventListener('load', function() {
            const cuveSelect = document.getElementById('cuveSelect');
            if (cuveSelect.value) {
                cuveSelect.dispatchEvent(new Event('change'));
            }
        });
    </script>
</body>
</html>
