<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

header('Content-Type: application/json; charset=utf-8');
while (ob_get_level()) ob_end_clean();

$response = ['success' => false, 'message' => ''];

try {
    if (!isset($db) && isset($pdo)) $db = $pdo;
    if (!isset($db) || !$db instanceof PDO) throw new Exception('Connexion base de données non disponible');
    if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') throw new Exception('Accès refusé');
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') throw new Exception('Méthode non autorisée');

    $action = $_POST['action'] ?? '';

    switch ($action) {

        case 'add':
            if (empty(trim($_POST['nom'] ?? ''))) throw new Exception('Nom du carburant requis');

            // Vérifier doublon
            $check = $db->prepare("SELECT COUNT(*) FROM carburant WHERE nom_carburant = ?");
            $check->execute([trim($_POST['nom'])]);
            if ($check->fetchColumn() > 0) throw new Exception('Ce carburant existe déjà');

            $stmt = $db->prepare("INSERT INTO carburant (nom_carburant) VALUES (?)");
            $stmt->execute([trim($_POST['nom'])]);

            $response['success'] = true;
            $response['message'] = 'Carburant ajouté avec succès';
            $response['id']      = $db->lastInsertId();
            break;

        case 'update':
            if (empty($_POST['id']))              throw new Exception('ID carburant requis');
            if (empty(trim($_POST['nom'] ?? ''))) throw new Exception('Nom du carburant requis');

            // Vérifier doublon (sauf lui-même)
            $check = $db->prepare("SELECT COUNT(*) FROM carburant WHERE nom_carburant = ? AND id_carburant != ?");
            $check->execute([trim($_POST['nom']), (int)$_POST['id']]);
            if ($check->fetchColumn() > 0) throw new Exception('Un carburant avec ce nom existe déjà');

            $stmt = $db->prepare("UPDATE carburant SET nom_carburant = ? WHERE id_carburant = ?");
            $stmt->execute([trim($_POST['nom']), (int)$_POST['id']]);

            $response['success'] = true;
            $response['message'] = 'Carburant modifié avec succès';
            break;

        case 'delete':
            if (empty($_POST['id'])) throw new Exception('ID carburant requis');

            // Vérifier les dépendances
            foreach (['vente' => 'vente(s)', 'tank' => 'réservoir(s)', 'prix' => 'prix associé(s)'] as $table => $label) {
                $c = $db->prepare("SELECT COUNT(*) FROM $table WHERE id_carburant = ?");
                $c->execute([(int)$_POST['id']]);
                if ($c->fetchColumn() > 0) throw new Exception("Impossible : des $label utilisent ce carburant");
            }

            $stmt = $db->prepare("DELETE FROM carburant WHERE id_carburant = ?");
            $stmt->execute([(int)$_POST['id']]);

            $response['success'] = true;
            $response['message'] = 'Carburant supprimé avec succès';
            break;

        default:
            throw new Exception('Action non reconnue');
    }

} catch (PDOException $e) {
    $response['message'] = 'Erreur base de données : ' . $e->getMessage();
    error_log('PDO Error carburants_ajax.php: ' . $e->getMessage());
} catch (Exception $e) {
    $response['message'] = $e->getMessage();
    error_log('Error carburants_ajax.php: ' . $e->getMessage());
}

echo json_encode($response);
exit();