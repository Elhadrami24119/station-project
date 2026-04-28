<?php
// pages/utilisateurs_ajax.php ✅ CORRIGÉ

if (session_status() === PHP_SESSION_NONE) {
    session_name('PHPSESSID'); // ✅ Même nom que index.php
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
    // ✅ Vérification rôle admin (accepte aussi user_id seul si admin non stocké)
    if (isset($_SESSION['role']) && $_SESSION['role'] !== 'admin') throw new Exception('Accès refusé : réservé aux administrateurs');
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') throw new Exception('Méthode non autorisée');

    $action     = $_POST['action'] ?? '';
    $validRoles = ['client','employe','gerant','admin'];

    switch ($action) {

        case 'add':
            if (empty(trim($_POST['nom']??'')))    throw new Exception('Nom requis');
            if (empty(trim($_POST['prenom']??''))) throw new Exception('Prénom requis');
            if (empty(trim($_POST['email']??'')))  throw new Exception('Email requis');
            if (!filter_var($_POST['email'], FILTER_VALIDATE_EMAIL)) throw new Exception('Email invalide');
            if (empty($_POST['password']))         throw new Exception('Mot de passe requis');
            if (strlen($_POST['password']) < 6)    throw new Exception('Mot de passe trop court (min. 6 caractères)');

            $role = in_array($_POST['role']??'', $validRoles) ? $_POST['role'] : 'client';

            $check = $db->prepare("SELECT COUNT(*) FROM utilisateur WHERE email = ?");
            $check->execute([trim($_POST['email'])]);
            if ($check->fetchColumn() > 0) throw new Exception('Cet email est déjà utilisé');

            $stmt = $db->prepare("INSERT INTO utilisateur (nom, prenom, email, password, role) VALUES (?,?,?,?,?)");
            $stmt->execute([
                trim($_POST['nom']),
                trim($_POST['prenom']),
                trim($_POST['email']),
                password_hash($_POST['password'], PASSWORD_DEFAULT),
                $role
            ]);
            $newId = $db->lastInsertId();

            // Si gérant avec station — mettre à jour id_gerant dans station
            if ($role === 'gerant' && !empty($_POST['id_station'])) {
                $db->prepare("UPDATE station SET id_gerant=? WHERE id_station=?")
                   ->execute([$newId, (int)$_POST['id_station']]);
            }

            $response['success'] = true;
            $response['message'] = 'Utilisateur ajouté avec succès';
            $response['id']      = $newId;
            break;

        case 'update':
            if (empty($_POST['id']))               throw new Exception('ID utilisateur requis');
            if (empty(trim($_POST['nom']??'')))    throw new Exception('Nom requis');
            if (empty(trim($_POST['prenom']??''))) throw new Exception('Prénom requis');
            if (empty(trim($_POST['email']??'')))  throw new Exception('Email requis');
            if (!filter_var($_POST['email'], FILTER_VALIDATE_EMAIL)) throw new Exception('Email invalide');

            $role = in_array($_POST['role']??'', $validRoles) ? $_POST['role'] : 'client';
            $id   = (int)$_POST['id'];

            $check = $db->prepare("SELECT COUNT(*) FROM utilisateur WHERE email=? AND id_user!=?");
            $check->execute([trim($_POST['email']), $id]);
            if ($check->fetchColumn() > 0) throw new Exception('Cet email est déjà utilisé');

            if (!empty($_POST['password'])) {
                if (strlen($_POST['password']) < 6) throw new Exception('Mot de passe trop court (min. 6 caractères)');
                $stmt = $db->prepare("UPDATE utilisateur SET nom=?,prenom=?,email=?,password=?,role=? WHERE id_user=?");
                $stmt->execute([trim($_POST['nom']),trim($_POST['prenom']),trim($_POST['email']),password_hash($_POST['password'],PASSWORD_DEFAULT),$role,$id]);
            } else {
                $stmt = $db->prepare("UPDATE utilisateur SET nom=?,prenom=?,email=?,role=? WHERE id_user=?");
                $stmt->execute([trim($_POST['nom']),trim($_POST['prenom']),trim($_POST['email']),$role,$id]);
            }

            // Mise à jour station pour les gérants
            if ($role === 'gerant' && !empty($_POST['id_station'])) {
                // Retirer l'ancienne affectation
                $db->prepare("UPDATE station SET id_gerant=NULL WHERE id_gerant=?")->execute([$id]);
                // Nouvelle affectation
                $db->prepare("UPDATE station SET id_gerant=? WHERE id_station=?")->execute([$id,(int)$_POST['id_station']]);
            } elseif ($role !== 'gerant') {
                // Retirer affectation si changement de rôle
                $db->prepare("UPDATE station SET id_gerant=NULL WHERE id_gerant=?")->execute([$id]);
            }

            $response['success'] = true;
            $response['message'] = 'Utilisateur modifié avec succès';
            break;

        case 'delete':
            if (empty($_POST['id'])) throw new Exception('ID utilisateur requis');
            $id = (int)$_POST['id'];

            if ($id === (int)($_SESSION['user_id']??0))
                throw new Exception('Impossible de supprimer votre propre compte');

            $chk = $db->prepare("SELECT COUNT(*) FROM employe WHERE id_user=?");
            $chk->execute([$id]);
            if ($chk->fetchColumn() > 0) throw new Exception('Impossible : cet utilisateur est un employé actif');

            // Libérer les stations éventuellement liées
            $db->prepare("UPDATE station SET id_gerant=NULL WHERE id_gerant=?")->execute([$id]);

            $db->prepare("DELETE FROM utilisateur WHERE id_user=?")->execute([$id]);

            $response['success'] = true;
            $response['message'] = 'Utilisateur supprimé avec succès';
            break;

        default:
            throw new Exception('Action non reconnue');
    }

} catch (PDOException $e) {
    $response['message'] = 'Erreur base de données : ' . $e->getMessage();
    error_log('PDO Error utilisateurs_ajax.php: ' . $e->getMessage());
} catch (Exception $e) {
    $response['message'] = $e->getMessage();
    error_log('Error utilisateurs_ajax.php: ' . $e->getMessage());
}

echo json_encode($response);
exit();