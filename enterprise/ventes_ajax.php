<?php
// pages/ventes_ajax.php ✅ CORRIGÉ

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
            if (empty($_POST['id_employe']))                                  throw new Exception('Employé requis');
            if (empty($_POST['id_carburant']))                                throw new Exception('Carburant requis');
            if (empty($_POST['quantite']) || (float)$_POST['quantite'] <= 0) throw new Exception('Quantité invalide');
            if (empty($_POST['montant'])  || (float)$_POST['montant']  <= 0) throw new Exception('Montant invalide');

            $stmt = $db->prepare("INSERT INTO vente (id_employe, id_carburant, quantite, montant, date_vente) VALUES (?, ?, ?, ?, NOW())");
            $stmt->execute([(int)$_POST['id_employe'], (int)$_POST['id_carburant'], (float)$_POST['quantite'], (float)$_POST['montant']]);

            $response['success'] = true;
            $response['message'] = 'Vente enregistrée avec succès';
            $response['id']      = $db->lastInsertId();
            break;

        case 'update':
            if (empty($_POST['id']))                                          throw new Exception('ID vente requis');
            if (empty($_POST['id_employe']))                                  throw new Exception('Employé requis');
            if (empty($_POST['id_carburant']))                                throw new Exception('Carburant requis');
            if (empty($_POST['quantite']) || (float)$_POST['quantite'] <= 0) throw new Exception('Quantité invalide');
            if (empty($_POST['montant'])  || (float)$_POST['montant']  <= 0) throw new Exception('Montant invalide');

            $stmt = $db->prepare("UPDATE vente SET id_employe=?, id_carburant=?, quantite=?, montant=? WHERE id_vente=?");
            $stmt->execute([(int)$_POST['id_employe'], (int)$_POST['id_carburant'], (float)$_POST['quantite'], (float)$_POST['montant'], (int)$_POST['id']]);

            $response['success'] = true;
            $response['message'] = 'Vente modifiée avec succès';
            break;

        case 'delete':
            if (empty($_POST['id'])) throw new Exception('ID vente requis');
            $id = (int)$_POST['id'];

            // Vérification safe — si table paiement n'existe pas, on supprime quand même
            try {
                $check = $db->prepare("SELECT COUNT(*) FROM paiement WHERE id_vente = ?");
                $check->execute([$id]);
                if ($check->fetchColumn() > 0) throw new Exception('Impossible : des paiements sont liés à cette vente');
            } catch (PDOException $depErr) {
                error_log('paiement check skipped: ' . $depErr->getMessage());
            }

            $stmt = $db->prepare("DELETE FROM vente WHERE id_vente = ?");
            $stmt->execute([$id]);

            $response['success'] = true;
            $response['message'] = 'Vente supprimée avec succès';
            break;

        default:
            throw new Exception('Action non reconnue');
    }

} catch (PDOException $e) {
    $response['message'] = 'Erreur base de données : ' . $e->getMessage();
    error_log('PDO Error ventes_ajax.php: ' . $e->getMessage());
} catch (Exception $e) {
    $response['message'] = $e->getMessage();
    error_log('Error ventes_ajax.php: ' . $e->getMessage());
}

echo json_encode($response);
exit();