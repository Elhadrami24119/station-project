<?php
// pages/tanks_ajax.php ✅ CORRIGÉ
// niveau_critique et niveau_alerte sont des colonnes GÉNÉRÉES → ne JAMAIS les écrire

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
            $nom      = trim($_POST['nom_cuve'] ?? '');
            $id_st    = (int)($_POST['id_station'] ?? 0);
            $id_carb  = (int)($_POST['id_carburant'] ?? 0);
            $cap_max  = (float)($_POST['capacite_max'] ?? 0);
            $niveau   = (float)($_POST['niveau_actuel'] ?? 0);
            $s_alerte = (float)($_POST['seuil_alerte'] ?? 0);
            $s_crit   = (float)($_POST['seuil_critique'] ?? 0);

            if (empty($nom))          throw new Exception('Nom de la cuve requis');
            if (!$id_st)              throw new Exception('Station requise');
            if (!$id_carb)            throw new Exception('Carburant requis');
            if ($cap_max <= 0)        throw new Exception('Capacité max invalide');
            if ($niveau > $cap_max)   throw new Exception('Niveau actuel ne peut pas dépasser la capacité max');
            if ($s_crit >= $s_alerte) throw new Exception('Seuil critique doit être inférieur au seuil alerte');

            $statut = $niveau <= $s_crit ? 'critique' : ($niveau <= $s_alerte ? 'alerte' : 'active');

            // ✅ niveau_critique et niveau_alerte sont des colonnes générées → ne pas les inclure
            $stmt = $db->prepare("
                INSERT INTO cuve (id_station, id_carburant, nom_cuve, capacite_max,
                                  niveau_actuel, seuil_critique, seuil_alerte, statut)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([$id_st, $id_carb, $nom, $cap_max, $niveau, $s_crit, $s_alerte, $statut]);

            $response['success'] = true;
            $response['message'] = 'Cuve ajoutée avec succès';
            $response['id']      = $db->lastInsertId();
            break;

        case 'update':
            $id       = (int)($_POST['id'] ?? 0);
            $nom      = trim($_POST['nom_cuve'] ?? '');
            $id_st    = (int)($_POST['id_station'] ?? 0);
            $id_carb  = (int)($_POST['id_carburant'] ?? 0);
            $cap_max  = (float)($_POST['capacite_max'] ?? 0);
            $niveau   = (float)($_POST['niveau_actuel'] ?? 0);
            $s_alerte = (float)($_POST['seuil_alerte'] ?? 0);
            $s_crit   = (float)($_POST['seuil_critique'] ?? 0);

            if (!$id)               throw new Exception('ID cuve requis');
            if (empty($nom))        throw new Exception('Nom de la cuve requis');
            if (!$id_st)            throw new Exception('Station requise');
            if (!$id_carb)          throw new Exception('Carburant requis');
            if ($cap_max <= 0)      throw new Exception('Capacité max invalide');
            if ($niveau > $cap_max) throw new Exception('Niveau actuel ne peut pas dépasser la capacité max');
            if ($s_crit >= $s_alerte) throw new Exception('Seuil critique doit être inférieur au seuil alerte');

            $statut = $niveau <= $s_crit ? 'critique' : ($niveau <= $s_alerte ? 'alerte' : 'active');

            // ✅ niveau_critique et niveau_alerte sont des colonnes générées → ne pas les inclure
            $stmt = $db->prepare("
                UPDATE cuve
                SET id_station    = ?,
                    id_carburant  = ?,
                    nom_cuve      = ?,
                    capacite_max  = ?,
                    niveau_actuel = ?,
                    seuil_critique= ?,
                    seuil_alerte  = ?,
                    statut        = ?
                WHERE id_cuve = ?
            ");
            $stmt->execute([$id_st, $id_carb, $nom, $cap_max, $niveau, $s_crit, $s_alerte, $statut, $id]);

            $response['success'] = true;
            $response['message'] = 'Cuve modifiée avec succès';
            break;

        case 'delete':
            $id = (int)($_POST['id'] ?? 0);
            if (!$id) throw new Exception('ID cuve requis');

            // vente n'a pas de id_cuve — suppression directe autorisée

            $stmt = $db->prepare("DELETE FROM cuve WHERE id_cuve = ?");
            $stmt->execute([$id]);

            $response['success'] = true;
            $response['message'] = 'Cuve supprimée avec succès';
            break;

        default:
            throw new Exception('Action non reconnue');
    }

} catch (PDOException $e) {
    $response['message'] = 'Erreur base de données : ' . $e->getMessage();
    error_log('PDO Error tanks_ajax.php: ' . $e->getMessage());
} catch (Exception $e) {
    $response['message'] = $e->getMessage();
    error_log('Error tanks_ajax.php: ' . $e->getMessage());
}

echo json_encode($response);
exit();