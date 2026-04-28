<?php
// pages/groupes_ajax.php ✅
// table: groupe_manuve(id_groupe, nom_groupe)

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
            $nom = trim($_POST['nom_groupe'] ?? '');
            if (empty($nom)) throw new Exception('Le nom du groupe est requis');
            if (strlen($nom) < 2) throw new Exception('Le nom doit contenir au moins 2 caractères');

            // ✅ table correcte: groupe_manuve
            $stmt = $db->prepare("INSERT INTO groupe_manuve (nom_groupe) VALUES (?)");
            $stmt->execute([$nom]);

            $response['success'] = true;
            $response['message'] = 'Groupe ajouté avec succès';
            $response['id']      = $db->lastInsertId();
            break;

        case 'update':
            $id  = (int)($_POST['id'] ?? 0);
            $nom = trim($_POST['nom_groupe'] ?? '');
            if (!$id)        throw new Exception('ID groupe requis');
            if (empty($nom)) throw new Exception('Le nom du groupe est requis');
            if (strlen($nom) < 2) throw new Exception('Le nom doit contenir au moins 2 caractères');

            // ✅ table correcte: groupe_manuve
            $stmt = $db->prepare("UPDATE groupe_manuve SET nom_groupe = ? WHERE id_groupe = ?");
            $stmt->execute([$nom, $id]);

            $response['success'] = true;
            $response['message'] = 'Groupe modifié avec succès';
            break;

        case 'delete':
            $id = (int)($_POST['id'] ?? 0);
            if (!$id) throw new Exception('ID groupe requis');

            // Vérifier dépendances (planing_manuve)
            try {
                $c = $db->prepare("SELECT COUNT(*) FROM planing_manuve WHERE id_groupe = ?");
                $c->execute([$id]);
                if ($c->fetchColumn() > 0)
                    throw new Exception('Impossible : ce groupe est utilisé dans un planning');
            } catch (PDOException $depErr) {
                error_log('dep check skipped: ' . $depErr->getMessage());
            }

            // ✅ table correcte: groupe_manuve
            $stmt = $db->prepare("DELETE FROM groupe_manuve WHERE id_groupe = ?");
            $stmt->execute([$id]);

            $response['success'] = true;
            $response['message'] = 'Groupe supprimé avec succès';
            break;

        default:
            throw new Exception('Action non reconnue');
    }

} catch (PDOException $e) {
    $response['message'] = 'Erreur base de données : ' . $e->getMessage();
    error_log('PDO Error groupes_ajax.php: ' . $e->getMessage());
} catch (Exception $e) {
    $response['message'] = $e->getMessage();
    error_log('Error groupes_ajax.php: ' . $e->getMessage());
}

echo json_encode($response);
exit();