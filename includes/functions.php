<?php
// ===================== UTILISATEURS =====================
function loginUser($db, $email, $password) {
    $query = "SELECT * FROM utilisateur WHERE email = :email LIMIT 1";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':email', $email);
    $stmt->execute();
    
    if ($stmt->rowCount() > 0) {
        $user = $stmt->fetch();
        if (password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id_user'];
            $_SESSION['user_name'] = $user['prenom'] . ' ' . $user['nom'];
            $_SESSION['role'] = $user['role']; // ✅ معدّل: 'role' بدل 'user_role'
            return true;
        }
    }
    return false;
}

function registerUser($db, $nom, $prenom, $email, $password, $role = 'client') {
    // ✅ التحقق من صحة الدور
    $validRoles = ['client', 'employe', 'gerant', 'admin'];
    if (!in_array($role, $validRoles)) {
        $role = 'client';
    }
    
    $query = "INSERT INTO utilisateur (nom, prenom, email, password, role) VALUES (:nom, :prenom, :email, :password, :role)";
    $stmt = $db->prepare($query);
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
    
    $stmt->bindParam(':nom', $nom);
    $stmt->bindParam(':prenom', $prenom);
    $stmt->bindParam(':email', $email);
    $stmt->bindParam(':password', $hashed_password);
    $stmt->bindParam(':role', $role);
    
    return $stmt->execute();
}

function getUsers($db, $limit = 50, $offset = 0) {
    $query = "SELECT * FROM utilisateur ORDER BY id_user DESC LIMIT :limit OFFSET :offset";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
    $stmt->bindParam(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll();
}

function updateUser($db, $id, $nom, $prenom, $email, $role) {
    // ✅ التحقق من صحة الدور
    $validRoles = ['client', 'employe', 'gerant', 'admin'];
    if (!in_array($role, $validRoles)) {
        $role = 'client';
    }
    
    $query = "UPDATE utilisateur SET nom = :nom, prenom = :prenom, email = :email, role = :role WHERE id_user = :id";
    $stmt = $db->prepare($query);
    
    $stmt->bindParam(':nom', $nom);
    $stmt->bindParam(':prenom', $prenom);
    $stmt->bindParam(':email', $email);
    $stmt->bindParam(':role', $role);
    $stmt->bindParam(':id', $id);
    
    return $stmt->execute();
}

function deleteUser($db, $id) {
    $query = "DELETE FROM utilisateur WHERE id_user = :id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':id', $id);
    return $stmt->execute();
}

function getUserRole($db, $id) {
    $query = "SELECT role FROM utilisateur WHERE id_user = :id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':id', $id);
    $stmt->execute();
    $result = $stmt->fetch();
    return $result ? $result['role'] : 'client';
}

// ===================== ENTREPRISES =====================
function addEntreprise($db, $nom, $adresse, $telephone) {
    $query = "INSERT INTO entreprise (nom_entreprise, adresse, telephone, created_at) VALUES (:nom, :adresse, :telephone, NOW())";
    $stmt = $db->prepare($query);
    
    $stmt->bindParam(':nom', $nom);
    $stmt->bindParam(':adresse', $adresse);
    $stmt->bindParam(':telephone', $telephone);
    
    return $stmt->execute();
}

function getEntreprises($db, $limit = 50, $offset = 0) {
    $query = "SELECT * FROM entreprise ORDER BY created_at DESC LIMIT :limit OFFSET :offset";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
    $stmt->bindParam(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll();
}

function updateEntreprise($db, $id, $nom, $adresse, $telephone) {
    $query = "UPDATE entreprise SET nom_entreprise = :nom, adresse = :adresse, telephone = :telephone WHERE id_entreprise = :id";
    $stmt = $db->prepare($query);
    
    $stmt->bindParam(':nom', $nom);
    $stmt->bindParam(':adresse', $adresse);
    $stmt->bindParam(':telephone', $telephone);
    $stmt->bindParam(':id', $id);
    
    return $stmt->execute();
}

function deleteEntreprise($db, $id) {
    $query = "DELETE FROM entreprise WHERE id_entreprise = :id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':id', $id);
    return $stmt->execute();
}

// ===================== STATIONS =====================
function addStation($db, $nom, $localisation, $id_entreprise) {
    $query = "INSERT INTO station (nom_station, localisation, id_entreprise) VALUES (:nom, :localisation, :id_entreprise)";
    $stmt = $db->prepare($query);
    
    $stmt->bindParam(':nom', $nom);
    $stmt->bindParam(':localisation', $localisation);
    $stmt->bindParam(':id_entreprise', $id_entreprise);
    
    return $stmt->execute();
}

function getStations($db, $limit = 50, $offset = 0) {
    $query = "SELECT s.*, e.nom_entreprise FROM station s 
              LEFT JOIN entreprise e ON s.id_entreprise = e.id_entreprise 
              ORDER BY s.id_station DESC LIMIT :limit OFFSET :offset";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
    $stmt->bindParam(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll();
}

function getStationDetails($db, $id) {
    $query = "SELECT s.*, e.nom_entreprise FROM station s 
              LEFT JOIN entreprise e ON s.id_entreprise = e.id_entreprise 
              WHERE s.id_station = :id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':id', $id);
    $stmt->execute();
    return $stmt->fetch();
}

function updateStation($db, $id, $nom, $localisation, $id_entreprise) {
    $query = "UPDATE station SET nom_station = :nom, localisation = :localisation, id_entreprise = :id_entreprise WHERE id_station = :id";
    $stmt = $db->prepare($query);
    
    $stmt->bindParam(':nom', $nom);
    $stmt->bindParam(':localisation', $localisation);
    $stmt->bindParam(':id_entreprise', $id_entreprise);
    $stmt->bindParam(':id', $id);
    
    return $stmt->execute();
}

function deleteStation($db, $id) {
    $query = "DELETE FROM station WHERE id_station = :id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':id', $id);
    return $stmt->execute();
}

// ===================== CARBURANTS =====================
function addCarburant($db, $nom) {
    $query = "INSERT INTO carburant (nom_carburant) VALUES (:nom)";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':nom', $nom);
    return $stmt->execute();
}

function getCarburants($db) {
    $query = "SELECT * FROM carburant ORDER BY nom_carburant";
    $stmt = $db->prepare($query);
    $stmt->execute();
    return $stmt->fetchAll();
}

function updateCarburant($db, $id, $nom) {
    $query = "UPDATE carburant SET nom_carburant = :nom WHERE id_carburant = :id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':nom', $nom);
    $stmt->bindParam(':id', $id);
    return $stmt->execute();
}

function deleteCarburant($db, $id) {
    $query = "DELETE FROM carburant WHERE id_carburant = :id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':id', $id);
    return $stmt->execute();
}

// ===================== RÉSERVOIRS =====================
function addTank($db, $capacite, $id_station, $id_carburant) {
    $query = "INSERT INTO tank (capacite, id_station, id_carburant) VALUES (:capacite, :id_station, :id_carburant)";
    $stmt = $db->prepare($query);
    
    $stmt->bindParam(':capacite', $capacite);
    $stmt->bindParam(':id_station', $id_station);
    $stmt->bindParam(':id_carburant', $id_carburant);
    
    return $stmt->execute();
}

function getTanksByStation($db, $id_station) {
    $query = "SELECT t.*, c.nom_carburant, s.nom_station 
              FROM tank t
              JOIN carburant c ON t.id_carburant = c.id_carburant
              JOIN station s ON t.id_station = s.id_station
              WHERE t.id_station = :id_station";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':id_station', $id_station);
    $stmt->execute();
    return $stmt->fetchAll();
}

function getAllTanks($db, $limit = 50, $offset = 0) {
    $query = "SELECT t.*, c.nom_carburant, s.nom_station 
              FROM tank t
              JOIN carburant c ON t.id_carburant = c.id_carburant
              JOIN station s ON t.id_station = s.id_station
              ORDER BY t.id_tank DESC LIMIT :limit OFFSET :offset";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
    $stmt->bindParam(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll();
}

function updateTank($db, $id, $capacite, $id_station, $id_carburant) {
    $query = "UPDATE tank SET capacite = :capacite, id_station = :id_station, id_carburant = :id_carburant WHERE id_tank = :id";
    $stmt = $db->prepare($query);
    
    $stmt->bindParam(':capacite', $capacite);
    $stmt->bindParam(':id_station', $id_station);
    $stmt->bindParam(':id_carburant', $id_carburant);
    $stmt->bindParam(':id', $id);
    
    return $stmt->execute();
}

function deleteTank($db, $id) {
    $query = "DELETE FROM tank WHERE id_tank = :id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':id', $id);
    return $stmt->execute();
}

// ===================== PRIX =====================
function addPrix($db, $id_station, $id_carburant, $prix) {
    $query = "INSERT INTO prix (id_station, id_carburant, prix, date_prix) VALUES (:id_station, :id_carburant, :prix, NOW())";
    $stmt = $db->prepare($query);
    
    $stmt->bindParam(':id_station', $id_station);
    $stmt->bindParam(':id_carburant', $id_carburant);
    $stmt->bindParam(':prix', $prix);
    
    return $stmt->execute();
}

function getPrixByStation($db, $id_station) {
    $query = "SELECT p.*, c.nom_carburant, s.nom_station 
              FROM prix p
              JOIN carburant c ON p.id_carburant = c.id_carburant
              JOIN station s ON p.id_station = s.id_station
              WHERE p.id_station = :id_station
              ORDER BY p.date_prix DESC";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':id_station', $id_station);
    $stmt->execute();
    return $stmt->fetchAll();
}

function getAllPrix($db, $limit = 50, $offset = 0) {
    $query = "SELECT p.*, c.nom_carburant, s.nom_station 
              FROM prix p
              JOIN carburant c ON p.id_carburant = c.id_carburant
              JOIN station s ON p.id_station = s.id_station
              ORDER BY p.date_prix DESC LIMIT :limit OFFSET :offset";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
    $stmt->bindParam(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll();
}

function getLastPrix($db, $id_station = null) {
    if ($id_station) {
        $query = "SELECT p.*, c.nom_carburant, s.nom_station 
                  FROM prix p
                  JOIN carburant c ON p.id_carburant = c.id_carburant
                  JOIN station s ON p.id_station = s.id_station
                  WHERE p.id_station = :id_station
                  GROUP BY p.id_carburant
                  ORDER BY p.date_prix DESC";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':id_station', $id_station);
    } else {
        $query = "SELECT p.*, c.nom_carburant, s.nom_station 
                  FROM prix p
                  JOIN carburant c ON p.id_carburant = c.id_carburant
                  JOIN station s ON p.id_station = s.id_station
                  ORDER BY p.date_prix DESC
                  LIMIT 10";
        $stmt = $db->prepare($query);
    }
    $stmt->execute();
    return $stmt->fetchAll();
}

function updatePrix($db, $id, $id_station, $id_carburant, $prix) {
    $query = "UPDATE prix SET id_station = :id_station, id_carburant = :id_carburant, prix = :prix WHERE id_prix = :id";
    $stmt = $db->prepare($query);
    
    $stmt->bindParam(':id_station', $id_station);
    $stmt->bindParam(':id_carburant', $id_carburant);
    $stmt->bindParam(':prix', $prix);
    $stmt->bindParam(':id', $id);
    
    return $stmt->execute();
}

function deletePrix($db, $id) {
    $query = "DELETE FROM prix WHERE id_prix = :id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':id', $id);
    return $stmt->execute();
}

// ===================== EMPLOYÉS =====================
function addEmploye($db, $id_user, $id_station, $poste) {
    $query = "INSERT INTO employe (id_user, id_station, poste) VALUES (:id_user, :id_station, :poste)";
    $stmt = $db->prepare($query);
    
    $stmt->bindParam(':id_user', $id_user);
    $stmt->bindParam(':id_station', $id_station);
    $stmt->bindParam(':poste', $poste);
    
    return $stmt->execute();
}

function getEmployes($db, $limit = 50, $offset = 0) {
    $query = "SELECT e.*, u.nom, u.prenom, u.email, s.nom_station 
              FROM employe e
              JOIN utilisateur u ON e.id_user = u.id_user
              JOIN station s ON e.id_station = s.id_station
              ORDER BY e.id_employe DESC LIMIT :limit OFFSET :offset";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
    $stmt->bindParam(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll();
}

function updateEmploye($db, $id, $id_user, $id_station, $poste) {
    $query = "UPDATE employe SET id_user = :id_user, id_station = :id_station, poste = :poste WHERE id_employe = :id";
    $stmt = $db->prepare($query);
    
    $stmt->bindParam(':id_user', $id_user);
    $stmt->bindParam(':id_station', $id_station);
    $stmt->bindParam(':poste', $poste);
    $stmt->bindParam(':id', $id);
    
    return $stmt->execute();
}

function deleteEmploye($db, $id) {
    $query = "DELETE FROM employe WHERE id_employe = :id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':id', $id);
    return $stmt->execute();
}

// ===================== VENTES =====================
function addVente($db, $id_employe, $id_carburant, $quantite, $montant) {
    $query = "INSERT INTO vente (id_employe, id_carburant, quantite, montant, date_vente) VALUES (:id_employe, :id_carburant, :quantite, :montant, NOW())";
    $stmt = $db->prepare($query);
    
    $stmt->bindParam(':id_employe', $id_employe);
    $stmt->bindParam(':id_carburant', $id_carburant);
    $stmt->bindParam(':quantite', $quantite);
    $stmt->bindParam(':montant', $montant);
    
    return $stmt->execute();
}

function getVentes($db, $limit = 50, $offset = 0) {
    $query = "SELECT v.*, c.nom_carburant, u.nom, u.prenom, s.nom_station 
              FROM vente v
              JOIN carburant c ON v.id_carburant = c.id_carburant
              JOIN employe e ON v.id_employe = e.id_employe
              JOIN utilisateur u ON e.id_user = u.id_user
              JOIN station s ON e.id_station = s.id_station
              ORDER BY v.date_vente DESC LIMIT :limit OFFSET :offset";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
    $stmt->bindParam(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll();
}

function getVentesParJour($db, $date = null) {
    if (!$date) {
        $date = date('Y-m-d');
    }
    $query = "SELECT SUM(montant) as total, COUNT(*) as nombre FROM vente WHERE DATE(date_vente) = :date";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':date', $date);
    $stmt->execute();
    return $stmt->fetch();
}

function getTopCarburant($db, $limit = 5) {
    $query = "SELECT c.nom_carburant, SUM(v.quantite) as total_quantite, SUM(v.montant) as total_montant 
              FROM vente v
              JOIN carburant c ON v.id_carburant = c.id_carburant
              GROUP BY v.id_carburant
              ORDER BY total_quantite DESC
              LIMIT :limit";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll();
}

// ===================== PAIEMENTS =====================
function addPaiement($db, $id_vente, $mode_paiement, $montant) {
    $query = "INSERT INTO paiement (id_vente, mode_paiement, montant, date_paiement) VALUES (:id_vente, :mode_paiement, :montant, NOW())";
    $stmt = $db->prepare($query);
    
    $stmt->bindParam(':id_vente', $id_vente);
    $stmt->bindParam(':mode_paiement', $mode_paiement);
    $stmt->bindParam(':montant', $montant);
    
    return $stmt->execute();
}

function getPaiements($db, $limit = 50, $offset = 0) {
    $query = "SELECT p.*, v.quantite, c.nom_carburant 
              FROM paiement p
              JOIN vente v ON p.id_vente = v.id_vente
              JOIN carburant c ON v.id_carburant = c.id_carburant
              ORDER BY p.date_paiement DESC LIMIT :limit OFFSET :offset";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
    $stmt->bindParam(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll();
}

// ===================== AVIS =====================
function addAvis($db, $id_user, $id_station, $commentaire, $note) {
    $query = "INSERT INTO avis (id_user, id_station, commentaire, note, date_avis) VALUES (:id_user, :id_station, :commentaire, :note, NOW())";
    $stmt = $db->prepare($query);
    
    $stmt->bindParam(':id_user', $id_user);
    $stmt->bindParam(':id_station', $id_station);
    $stmt->bindParam(':commentaire', $commentaire);
    $stmt->bindParam(':note', $note);
    
    return $stmt->execute();
}

function getAvis($db, $limit = 50, $offset = 0) {
    $query = "SELECT a.*, u.nom, u.prenom, s.nom_station 
              FROM avis a
              JOIN utilisateur u ON a.id_user = u.id_user
              JOIN station s ON a.id_station = s.id_station
              ORDER BY a.date_avis DESC LIMIT :limit OFFSET :offset";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
    $stmt->bindParam(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll();
}

function getAvisByStation($db, $id_station) {
    $query = "SELECT a.*, u.nom, u.prenom, s.nom_station 
              FROM avis a
              JOIN utilisateur u ON a.id_user = u.id_user
              JOIN station s ON a.id_station = s.id_station
              WHERE a.id_station = :id_station
              ORDER BY a.date_avis DESC";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':id_station', $id_station);
    $stmt->execute();
    return $stmt->fetchAll();
}

// ===================== NOTE MOYENNE =====================
function getNoteMoyenne($db, $id_station = null) {
    if ($id_station !== null) {
        $query = "SELECT AVG(note) as moyenne FROM avis WHERE id_station = :id_station";
        $stmt = $db->prepare($query);
        $stmt->bindValue(':id_station', $id_station, PDO::PARAM_INT);
    } else {
        $query = "SELECT AVG(note) as moyenne FROM avis";
        $stmt = $db->prepare($query);
    }
    $stmt->execute();
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // ✅ التعامل الآمن مع NULL
    $moyenne = $result && isset($result['moyenne']) 
        ? (float) $result['moyenne'] 
        : 0.0;
    
    return round($moyenne, 2);
}

// ===================== GROUPES & PLANNING =====================
function addGroupe($db, $nom_groupe) {
    $query = "INSERT INTO groupe_manuve (nom_groupe) VALUES (:nom_groupe)";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':nom_groupe', $nom_groupe);
    return $stmt->execute();
}

function getGroupes($db) {
    $query = "SELECT * FROM groupe_manuve ORDER BY nom_groupe";
    $stmt = $db->prepare($query);
    $stmt->execute();
    return $stmt->fetchAll();
}

function updateGroupe($db, $id, $nom_groupe) {
    $query = "UPDATE groupe_manuve SET nom_groupe = :nom_groupe WHERE id_groupe = :id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':nom_groupe', $nom_groupe);
    $stmt->bindParam(':id', $id);
    return $stmt->execute();
}

function deleteGroupe($db, $id) {
    $query = "DELETE FROM groupe_manuve WHERE id_groupe = :id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':id', $id);
    return $stmt->execute();
}

function addPlanning($db, $id_groupe, $date_manuve, $commentaire) {
    $query = "INSERT INTO planing_manuve (id_groupe, date_manuve, commentaire) VALUES (:id_groupe, :date_manuve, :commentaire)";
    $stmt = $db->prepare($query);
    
    $stmt->bindParam(':id_groupe', $id_groupe);
    $stmt->bindParam(':date_manuve', $date_manuve);
    $stmt->bindParam(':commentaire', $commentaire);
    
    return $stmt->execute();
}

function getPlanning($db, $limit = 50, $offset = 0) {
    $query = "SELECT p.*, g.nom_groupe 
              FROM planing_manuve p
              JOIN groupe_manuve g ON p.id_groupe = g.id_groupe
              ORDER BY p.date_manuve DESC LIMIT :limit OFFSET :offset";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
    $stmt->bindParam(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll();
}

function updatePlanning($db, $id, $id_groupe, $date_manuve, $commentaire) {
    $query = "UPDATE planing_manuve SET id_groupe = :id_groupe, date_manuve = :date_manuve, commentaire = :commentaire WHERE id_planing = :id";
    $stmt = $db->prepare($query);
    
    $stmt->bindParam(':id_groupe', $id_groupe);
    $stmt->bindParam(':date_manuve', $date_manuve);
    $stmt->bindParam(':commentaire', $commentaire);
    $stmt->bindParam(':id', $id);
    
    return $stmt->execute();
}

function deletePlanning($db, $id) {
    $query = "DELETE FROM planing_manuve WHERE id_planing = :id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':id', $id);
    return $stmt->execute();
}

// ===================== STATISTIQUES =====================
function getTotalUsers($db) {
    $query = "SELECT COUNT(*) as total FROM utilisateur";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $result = $stmt->fetch();
    return $result['total'];
}

function getTotalStations($db) {
    $query = "SELECT COUNT(*) as total FROM station";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $result = $stmt->fetch();
    return $result['total'];
}

function getTotalEmployes($db) {
    $query = "SELECT COUNT(*) as total FROM employe";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $result = $stmt->fetch();
    return $result['total'];
}

// ===================== معلومات المستخدم (اختياري) =====================
function getUserDetails($db, $id) {
    $query = "SELECT u.*, e.id_employe, e.id_station, s.nom_station 
              FROM utilisateur u
              LEFT JOIN employe e ON u.id_user = e.id_user
              LEFT JOIN station s ON e.id_station = s.id_station
              WHERE u.id_user = :id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':id', $id);
    $stmt->execute();
    return $stmt->fetch();
}
?>