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
            if (empty($_POST['id_station']))   throw new Exception('Station requise');
            if (empty($_POST['id_carburant'])) throw new Exception('Carburant requis');
            if (!isset($_POST['prix']) || $_POST['prix'] === '') throw new Exception('Prix requis');
            if ((float)$_POST['prix'] <= 0)    throw new Exception('Prix doit être supérieur à 0');

            $stmt = $db->prepare("
                INSERT INTO prix (id_station, id_carburant, prix, date_prix)
                VALUES (?, ?, ?, NOW())
            ");
            $stmt->execute([
                (int)$_POST['id_station'],
                (int)$_POST['id_carburant'],
                (float)$_POST['prix']
            ]);

            $response['success'] = true;
            $response['message'] = 'Prix ajouté avec succès';
            $response['id']      = $db->lastInsertId();
            break;

        case 'update':
            if (empty($_POST['id']))           throw new Exception('ID prix requis');
            if (empty($_POST['id_station']))   throw new Exception('Station requise');
            if (empty($_POST['id_carburant'])) throw new Exception('Carburant requis');
            if (!isset($_POST['prix']) || $_POST['prix'] === '') throw new Exception('Prix requis');
            if ((float)$_POST['prix'] <= 0)    throw new Exception('Prix doit être supérieur à 0');

            $stmt = $db->prepare("
                UPDATE prix
                SET id_station = ?, id_carburant = ?, prix = ?
                WHERE id_prix = ?
            ");
            $stmt->execute([
                (int)$_POST['id_station'],
                (int)$_POST['id_carburant'],
                (float)$_POST['prix'],
                (int)$_POST['id']
            ]);

            $response['success'] = true;
            $response['message'] = 'Prix modifié avec succès';
            break;

        case 'delete':
            if (empty($_POST['id'])) throw new Exception('ID prix requis');

            $stmt = $db->prepare("DELETE FROM prix WHERE id_prix = ?");
            $stmt->execute([(int)$_POST['id']]);

            $response['success'] = true;
            $response['message'] = 'Prix supprimé avec succès';
            break;

        default:
            throw new Exception('Action non reconnue');
    }

} catch (PDOException $e) {
    $response['message'] = 'Erreur base de données : ' . $e->getMessage();
    error_log('PDO Error prix_ajax.php: ' . $e->getMessage());
} catch (Exception $e) {
    $response['message'] = $e->getMessage();
    error_log('Error prix_ajax.php: ' . $e->getMessage());
}

echo json_encode($response);
exit();