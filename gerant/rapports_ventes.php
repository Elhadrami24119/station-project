<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'gerant') {
    header('Location: ../login.php'); exit();
}
require_once __DIR__ . '/../config/database.php';
$id_station = $_SESSION['station_id'];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Rapports Ventes - Gérant</title>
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
        .container { max-width: 1000px; margin: 0 auto; }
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
        .btn-primary { background: linear-gradient(135deg, #2563EB, #7C3AED); color: white; }
        .card {
            background: white;
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            margin-bottom: 25px;
        }
        .card-title { font-size: 20px; font-weight: 700; color: #1E293B; margin-bottom: 20px; }
        .form-group { margin-bottom: 20px; }
        .form-group label {
            display: block;
            font-weight: 600;
            color: #1E293B;
            margin-bottom: 8px;
            font-size: 14px;
        }
        .form-control {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #E2E8F0;
            border-radius: 10px;
            font-size: 14px;
            font-family: inherit;
        }
        .report-card {
            border: 2px solid #E2E8F0;
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 15px;
            transition: all 0.3s;
            cursor: pointer;
        }
        .report-card:hover {
            border-color: #2563EB;
            background: #F8FAFC;
        }
        .report-icon {
            width: 50px;
            height: 50px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            margin-bottom: 15px;
        }
        .report-icon.pdf { background: rgba(239, 68, 68, 0.1); color: #EF4444; }
        .report-icon.excel { background: rgba(16, 185, 129, 0.1); color: #10B981; }
        .report-title { font-size: 18px; font-weight: 700; color: #1E293B; margin-bottom: 8px; }
        .report-desc { font-size: 14px; color: #64748B; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <div class="page-title">
                <h1><i class="fas fa-file-invoice"></i> Génération Rapports</h1>
            </div>
            <a href="ventes.php" class="btn btn-secondary">
                <i class="fas fa-arrow-left"></i> Retour
            </a>
        </div>

        <div class="card">
            <div class="card-title"><i class="fas fa-calendar-alt"></i> Sélectionner la Période</div>
            <form method="GET" action="">
                <div style="display: grid; grid-template-columns: repeat(2, 1fr); gap: 20px;">
                    <div class="form-group">
                        <label>Date Début</label>
                        <input type="date" name="date_debut" class="form-control" value="<?= date('Y-m-01') ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Date Fin</label>
                        <input type="date" name="date_fin" class="form-control" value="<?= date('Y-m-d') ?>" required>
                    </div>
                </div>
            </form>
        </div>

        <div class="card">
            <div class="card-title"><i class="fas fa-download"></i> Types de Rapports Disponibles</div>
            
            <div class="report-card" onclick="alert('Fonctionnalité export PDF à implémenter avec TCPDF ou DomPDF')">
                <div class="report-icon pdf">
                    <i class="fas fa-file-pdf"></i>
                </div>
                <div class="report-title">Rapport PDF - Synthèse Mensuelle</div>
                <div class="report-desc">
                    Rapport complet avec stats, graphiques, analyse des ventes par pompe et carburant
                </div>
            </div>

            <div class="report-card" onclick="alert('Fonctionnalité export Excel à implémenter avec PhpSpreadsheet')">
                <div class="report-icon excel">
                    <i class="fas fa-file-excel"></i>
                </div>
                <div class="report-title">Export Excel - Détail des Ventes</div>
                <div class="report-desc">
                    Tableau Excel avec toutes les ventes ligne par ligne, prêt pour analyse
                </div>
            </div>

            <div class="report-card" onclick="alert('Fonctionnalité export Excel à implémenter')">
                <div class="report-icon excel">
                    <i class="fas fa-file-excel"></i>
                </div>
                <div class="report-title">Export Excel - Rapport Comptable</div>
                <div class="report-desc">
                    Format comptable avec récapitulatif par mode de paiement et carburant
                </div>
            </div>

            <div class="report-card" onclick="alert('Fonctionnalité email automatique à implémenter')">
                <div class="report-icon" style="background: rgba(37, 99, 235, 0.1); color: #2563EB;">
                    <i class="fas fa-envelope"></i>
                </div>
                <div class="report-title">Envoi Email Automatique</div>
                <div class="report-desc">
                    Programmer l'envoi automatique de rapports mensuels par email
                </div>
            </div>

            <div style="background: rgba(37, 99, 235, 0.05); border-left: 4px solid #2563EB; padding: 20px; border-radius: 10px; margin-top: 25px;">
                <strong style="color: #2563EB;"><i class="fas fa-info-circle"></i> Note Technique :</strong>
                <ul style="margin: 15px 0 0 20px; color: #64748B; font-size: 14px; line-height: 1.8;">
                    <li><strong>Export PDF :</strong> Utiliser TCPDF ou DomPDF pour générer des rapports PDF professionnels</li>
                    <li><strong>Export Excel :</strong> Utiliser PhpSpreadsheet pour créer des fichiers .xlsx avec formules</li>
                    <li><strong>Email :</strong> Utiliser PHPMailer avec configuration SMTP pour envois automatiques</li>
                    <li><strong>Programmation :</strong> Ajouter des tâches cron pour rapports mensuels automatiques</li>
                </ul>
            </div>
        </div>

        <div class="card">
            <div class="card-title"><i class="fas fa-code"></i> Exemple Code Export Excel</div>
            <div style="background: #1E293B; color: #E2E8F0; padding: 20px; border-radius: 10px; font-family: 'Courier New', monospace; font-size: 13px; overflow-x: auto;">
<pre style="margin: 0;">require 'vendor/autoload.php';
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

$spreadsheet = new Spreadsheet();
$sheet = $spreadsheet->getActiveSheet();

// Headers
$sheet->setCellValue('A1', 'Date');
$sheet->setCellValue('B1', 'Pompe');
$sheet->setCellValue('C1', 'Quantité');
$sheet->setCellValue('D1', 'Montant');

// Données ventes...
$row = 2;
foreach ($ventes as $vente) {
    $sheet->setCellValue("A{$row}", $vente['date']);
    // ...
    $row++;
}

$writer = new Xlsx($spreadsheet);
$writer->save('rapport_ventes.xlsx');</pre>
            </div>
        </div>
    </div>
</body>
</html>
