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
            if (empty(trim($_POST['nom'] ?? '')))           throw new Exception('Nom station requis');
            if (empty(trim($_POST['localisation'] ?? '')))  throw new Exception('Localisation requise');
            if (empty($_POST['id_entreprise']))             throw new Exception('Entreprise requise');

            $stmt = $db->prepare("
                INSERT INTO station (nom_station, localisation, id_entreprise, statut)
                VALUES (?, ?, ?, 'active')
            ");
            $stmt->execute([
                trim($_POST['nom']),
                trim($_POST['localisation']),
                (int)$_POST['id_entreprise']
            ]);

            $response['success'] = true;
            $response['message'] = 'Station ajoutée avec succès';
            $response['id']      = $db->lastInsertId();
            break;

        case 'update':
            if (empty($_POST['id']))                        throw new Exception('ID station requis');
            if (empty(trim($_POST['nom'] ?? '')))           throw new Exception('Nom station requis');
            if (empty(trim($_POST['localisation'] ?? '')))  throw new Exception('Localisation requise');
            if (empty($_POST['id_entreprise']))             throw new Exception('Entreprise requise');

            $statut = in_array($_POST['statut'] ?? '', ['active', 'inactive']) ? $_POST['statut'] : 'active';

            $stmt = $db->prepare("
                UPDATE station
                SET nom_station = ?, localisation = ?, id_entreprise = ?, statut = ?
                WHERE id_station = ?
            ");
            $stmt->execute([
                trim($_POST['nom']),
                trim($_POST['localisation']),
                (int)$_POST['id_entreprise'],
                $statut,
                (int)$_POST['id']
            ]);

            $response['success'] = true;
            $response['message'] = 'Station modifiée avec succès';
            break;

        case 'delete':
            if (empty($_POST['id'])) throw new Exception('ID station requis');

            // Vérifier les dépendances
            $checks = [
                'employe'  => 'employé(s)',
                'tank'     => 'réservoir(s)',
                'prix'     => 'prix associé(s)'
            ];
            foreach ($checks as $table => $label) {
                $col = $table === 'prix' ? 'id_station' : 'id_station';
                $c = $db->prepare("SELECT COUNT(*) FROM $table WHERE id_station = ?");
                $c->execute([(int)$_POST['id']]);
                if ($c->fetchColumn() > 0) {
                    throw new Exception("Impossible de supprimer : des $label sont associés");
                }
            }

            $stmt = $db->prepare("DELETE FROM station WHERE id_station = ?");
            $stmt->execute([(int)$_POST['id']]);

            $response['success'] = true;
            $response['message'] = 'Station supprimée avec succès';
            break;

        default:
            throw new Exception('Action non reconnue');
    }

} catch (PDOException $e) {
    $response['message'] = 'Erreur base de données : ' . $e->getMessage();
    error_log('PDO Error stations_ajax.php: ' . $e->getMessage());
} catch (Exception $e) {
    $response['message'] = $e->getMessage();
    error_log('Error stations_ajax.php: ' . $e->getMessage());
}

echo json_encode($response);
exit();