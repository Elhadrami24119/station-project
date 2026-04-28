<?php
// entreprises_ajax.php
// ✅ Fichier dédié aux requêtes AJAX — ne charge PAS index.php

// Utiliser le même nom de session que index.php
if (session_status() === PHP_SESSION_NONE) {
    session_name('PHPSESSID'); // même nom que le reste du site
    session_start();
}
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

// Sécurité : JSON uniquement
header('Content-Type: application/json; charset=utf-8');

// Vider tout buffer existant
while (ob_get_level()) ob_end_clean();

$response = ['success' => false, 'message' => ''];

try {
    // Compatibilité $db / $pdo (selon config/database.php)
    if (!isset($db) && isset($pdo)) $db = $pdo;
    if (!isset($db) || !$db instanceof PDO) {
        throw new Exception('Connexion base de données non disponible');
    }

    // Debug session (à supprimer après test)
    error_log('SESSION entreprises_ajax: ' . json_encode($_SESSION));
    
    // Vérifier que l'utilisateur est connecté
    if (!isset($_SESSION['user_id'])) {
        throw new Exception('Non connecté - Session: ' . json_encode(array_keys($_SESSION)));
    }
    
    // Vérifier rôle admin
    if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
        throw new Exception('Accès refusé - Rôle actuel: ' . ($_SESSION['role'] ?? 'vide'));
    }

    // Vérifier méthode POST
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception('Méthode non autorisée');
    }

    $action = $_POST['action'] ?? '';

    switch ($action) {

        case 'add':
            if (empty(trim($_POST['nom'] ?? '')))       throw new Exception('Nom entreprise requis');
            if (empty(trim($_POST['adresse'] ?? '')))   throw new Exception('Adresse requise');
            if (empty(trim($_POST['telephone'] ?? ''))) throw new Exception('Téléphone requis');

            $stmt = $db->prepare("
                INSERT INTO entreprise (nom_entreprise, adresse, telephone)
                VALUES (?, ?, ?)
            ");
            $stmt->execute([
                trim($_POST['nom']),
                trim($_POST['adresse']),
                trim($_POST['telephone'])
            ]);

            $response['success'] = true;
            $response['message'] = 'Entreprise ajoutée avec succès';
            $response['id']      = $db->lastInsertId();
            break;

        case 'update':
            if (empty($_POST['id']))                     throw new Exception('ID entreprise requis');
            if (empty(trim($_POST['nom'] ?? '')))        throw new Exception('Nom entreprise requis');
            if (empty(trim($_POST['adresse'] ?? '')))    throw new Exception('Adresse requise');
            if (empty(trim($_POST['telephone'] ?? '')))  throw new Exception('Téléphone requis');

            $stmt = $db->prepare("
                UPDATE entreprise
                SET nom_entreprise = ?, adresse = ?, telephone = ?
                WHERE id_entreprise = ?
            ");
            $stmt->execute([
                trim($_POST['nom']),
                trim($_POST['adresse']),
                trim($_POST['telephone']),
                (int)$_POST['id']
            ]);

            $response['success'] = true;
            $response['message'] = 'Entreprise modifiée avec succès';
            break;

        case 'delete':
            if (empty($_POST['id'])) throw new Exception('ID entreprise requis');

            // Vérifier stations associées
            $check = $db->prepare("SELECT COUNT(*) FROM station WHERE id_entreprise = ?");
            $check->execute([(int)$_POST['id']]);
            $count = $check->fetchColumn();

            if ($count > 0) {
                throw new Exception("Impossible de supprimer : $count station(s) associée(s)");
            }

            $stmt = $db->prepare("DELETE FROM entreprise WHERE id_entreprise = ?");
            $stmt->execute([(int)$_POST['id']]);

            $response['success'] = true;
            $response['message'] = 'Entreprise supprimée avec succès';
            break;

        default:
            throw new Exception('Action non reconnue : ' . htmlspecialchars($action));
    }

} catch (PDOException $e) {
    $response['message'] = 'Erreur base de données : ' . $e->getMessage();
    error_log('PDO Error entreprises_ajax.php: ' . $e->getMessage());
} catch (Exception $e) {
    $response['message'] = $e->getMessage();
    error_log('Error entreprises_ajax.php: ' . $e->getMessage());
}

echo json_encode($response);
exit();