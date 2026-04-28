<?php
// pages/avis_ajax.php ✅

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
            if (empty($_POST['id_user']))      throw new Exception('Utilisateur requis');
            if (empty($_POST['id_station']))   throw new Exception('Station requise');
            if (empty($_POST['note']) || (int)$_POST['note'] < 1 || (int)$_POST['note'] > 5)
                throw new Exception('Note invalide (1-5)');
            if (empty(trim($_POST['commentaire'] ?? '')))
                throw new Exception('Commentaire requis');
            if (strlen(trim($_POST['commentaire'])) < 10)
                throw new Exception('Commentaire trop court (minimum 10 caractères)');

            $stmt = $db->prepare("
                INSERT INTO avis (id_user, id_station, note, commentaire)
                VALUES (?, ?, ?, ?)
            ");
            $stmt->execute([
                (int)$_POST['id_user'],
                (int)$_POST['id_station'],
                (int)$_POST['note'],
                trim($_POST['commentaire'])
            ]);

            $response['success'] = true;
            $response['message'] = 'Avis ajouté avec succès';
            $response['id']      = $db->lastInsertId();
            break;

        case 'delete':
            if (empty($_POST['id'])) throw new Exception('ID avis requis');

            $stmt = $db->prepare("DELETE FROM avis WHERE id_avis = ?");
            $stmt->execute([(int)$_POST['id']]);

            $response['success'] = true;
            $response['message'] = 'Avis supprimé avec succès';
            break;

        default:
            throw new Exception('Action non reconnue');
    }

} catch (PDOException $e) {
    $response['message'] = 'Erreur base de données : ' . $e->getMessage();
    error_log('PDO Error avis_ajax.php: ' . $e->getMessage());
} catch (Exception $e) {
    $response['message'] = $e->getMessage();
    error_log('Error avis_ajax.php: ' . $e->getMessage());
}

echo json_encode($response);
exit();