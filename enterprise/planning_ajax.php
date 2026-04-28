<?php
// pages/planning_ajax.php ✅
// tables: planing_manuve(id_planing, id_groupe, date_manuve, commentaire)

if (session_status() === PHP_SESSION_NONE) {
    session_name('PHPSESSID');
    session_start();
}
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

header('Content-Type: application/json; charset=utf-8');
while (ob_get_level()) ob_end_clean();

$response = ['success' => false, 'message' => ''];

try {
    if (!isset($db) && isset($pdo)) $db = $pdo;
    if (!isset($db) || !$db instanceof PDO)   throw new Exception('Connexion base de données non disponible');
    if (!isset($_SESSION['user_id']))          throw new Exception('Non connecté');
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') throw new Exception('Méthode non autorisée');

    $action = $_POST['action'] ?? '';

    switch ($action) {

        case 'add':
            if (empty($_POST['id_groupe']))    throw new Exception('Groupe requis');
            if (empty($_POST['date_manuve'])) throw new Exception('Date et heure requises');

            $stmt = $db->prepare("
                INSERT INTO planing_manuve (id_groupe, date_manuve, commentaire)
                VALUES (?, ?, ?)
            ");
            $stmt->execute([
                (int)$_POST['id_groupe'],
                $_POST['date_manuve'],
                trim($_POST['commentaire'] ?? '')
            ]);

            $response['success'] = true;
            $response['message'] = 'Planning ajouté avec succès';
            $response['id']      = $db->lastInsertId();
            break;

        case 'update':
            if (empty($_POST['id']))           throw new Exception('ID planning requis');
            if (empty($_POST['id_groupe']))    throw new Exception('Groupe requis');
            if (empty($_POST['date_manuve'])) throw new Exception('Date et heure requises');

            $stmt = $db->prepare("
                UPDATE planing_manuve
                SET id_groupe = ?, date_manuve = ?, commentaire = ?
                WHERE id_planing = ?
            ");
            $stmt->execute([
                (int)$_POST['id_groupe'],
                $_POST['date_manuve'],
                trim($_POST['commentaire'] ?? ''),
                (int)$_POST['id']
            ]);

            $response['success'] = true;
            $response['message'] = 'Planning modifié avec succès';
            break;

        case 'delete':
            if (empty($_POST['id'])) throw new Exception('ID planning requis');

            $stmt = $db->prepare("DELETE FROM planing_manuve WHERE id_planing = ?");
            $stmt->execute([(int)$_POST['id']]);

            $response['success'] = true;
            $response['message'] = 'Planning supprimé avec succès';
            break;

        default:
            throw new Exception('Action non reconnue');
    }

} catch (PDOException $e) {
    $response['message'] = 'Erreur base de données : ' . $e->getMessage();
    error_log('PDO Error planning_ajax.php: ' . $e->getMessage());
} catch (Exception $e) {
    $response['message'] = $e->getMessage();
    error_log('Error planning_ajax.php: ' . $e->getMessage());
}

echo json_encode($response);
exit();