<?php
// pages/paiements_ajax.php ✅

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
            if (empty($_POST['id_vente']))       throw new Exception('Vente requise');
            if (empty($_POST['mode_paiement']))   throw new Exception('Mode de paiement requis');
            if (empty($_POST['montant']) || (float)$_POST['montant'] <= 0) throw new Exception('Montant invalide');

            $modes_valides = ['espece','carte','virement'];
            if (!in_array($_POST['mode_paiement'], $modes_valides))
                throw new Exception('Mode de paiement invalide : valeurs acceptées : espece, carte, virement');

            // Vérifier que la vente existe
            $check = $db->prepare("SELECT id_vente FROM vente WHERE id_vente = ?");
            $check->execute([(int)$_POST['id_vente']]);
            if (!$check->fetch()) throw new Exception('Vente introuvable');

            $stmt = $db->prepare("
                INSERT INTO paiement (id_vente, mode_paiement, montant, date_paiement)
                VALUES (?, ?, ?, NOW())
            ");
            $stmt->execute([
                (int)$_POST['id_vente'],
                $_POST['mode_paiement'],
                (float)$_POST['montant']
            ]);

            $response['success'] = true;
            $response['message'] = 'Paiement enregistré avec succès';
            $response['id']      = $db->lastInsertId();
            break;

        case 'delete':
            if (empty($_POST['id'])) throw new Exception('ID paiement requis');

            $stmt = $db->prepare("DELETE FROM paiement WHERE id_paiement = ?");
            $stmt->execute([(int)$_POST['id']]);

            $response['success'] = true;
            $response['message'] = 'Paiement supprimé avec succès';
            break;

        default:
            throw new Exception('Action non reconnue');
    }

} catch (PDOException $e) {
    $response['message'] = 'Erreur base de données : ' . $e->getMessage();
    error_log('PDO Error paiements_ajax.php: ' . $e->getMessage());
} catch (Exception $e) {
    $response['message'] = $e->getMessage();
    error_log('Error paiements_ajax.php: ' . $e->getMessage());
}

echo json_encode($response);
exit();