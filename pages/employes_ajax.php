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
            if (empty($_POST['id_user']))      throw new Exception('Utilisateur requis');
            if (empty($_POST['id_station']))   throw new Exception('Station requise');
            if (empty(trim($_POST['poste'] ?? ''))) throw new Exception('Poste requis');

            // Vérifier que l'utilisateur n'est pas déjà employé dans cette station
            $check = $db->prepare("SELECT COUNT(*) FROM employe WHERE id_user = ? AND id_station = ?");
            $check->execute([(int)$_POST['id_user'], (int)$_POST['id_station']]);
            if ($check->fetchColumn() > 0) throw new Exception('Cet utilisateur est déjà employé dans cette station');

            $stmt = $db->prepare("
                INSERT INTO employe (id_user, id_station, poste)
                VALUES (?, ?, ?)
            ");
            $stmt->execute([
                (int)$_POST['id_user'],
                (int)$_POST['id_station'],
                trim($_POST['poste'])
            ]);

            $response['success'] = true;
            $response['message'] = 'Employé ajouté avec succès';
            $response['id']      = $db->lastInsertId();
            break;

        case 'update':
            if (empty($_POST['id']))           throw new Exception('ID employé requis');
            if (empty($_POST['id_user']))      throw new Exception('Utilisateur requis');
            if (empty($_POST['id_station']))   throw new Exception('Station requise');
            if (empty(trim($_POST['poste'] ?? ''))) throw new Exception('Poste requis');

            $stmt = $db->prepare("
                UPDATE employe
                SET id_user = ?, id_station = ?, poste = ?
                WHERE id_employe = ?
            ");
            $stmt->execute([
                (int)$_POST['id_user'],
                (int)$_POST['id_station'],
                trim($_POST['poste']),
                (int)$_POST['id']
            ]);

            $response['success'] = true;
            $response['message'] = 'Employé modifié avec succès';
            break;

        case 'delete':
            if (empty($_POST['id'])) throw new Exception('ID employé requis');

            // Vérifier les ventes associées
            $check = $db->prepare("SELECT COUNT(*) FROM vente WHERE id_employe = ?");
            $check->execute([(int)$_POST['id']]);
            if ($check->fetchColumn() > 0) throw new Exception('Impossible : des ventes sont associées à cet employé');

            $stmt = $db->prepare("DELETE FROM employe WHERE id_employe = ?");
            $stmt->execute([(int)$_POST['id']]);

            $response['success'] = true;
            $response['message'] = 'Employé supprimé avec succès';
            break;

        default:
            throw new Exception('Action non reconnue');
    }

} catch (PDOException $e) {
    $response['message'] = 'Erreur base de données : ' . $e->getMessage();
    error_log('PDO Error employes_ajax.php: ' . $e->getMessage());
} catch (Exception $e) {
    $response['message'] = $e->getMessage();
    error_log('Error employes_ajax.php: ' . $e->getMessage());
}

echo json_encode($response);
exit();