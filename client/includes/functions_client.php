<?php
/**
 * ═══════════════════════════════════════════════════════════════════════════════
 * FONCTIONS CLIENT - Sans doublons avec functions.php
 * ═══════════════════════════════════════════════════════════════════════════════
 * 
 * Ce fichier contient UNIQUEMENT les fonctions spécifiques au client
 * qui ne sont PAS dans includes/functions.php
 */

// ═══════════════════════════════════════════════════════════════════════════════
// FONCTIONS STATISTIQUES CLIENT
// ═══════════════════════════════════════════════════════════════════════════════

/**
 * Obtenir les statistiques pour le dashboard client
 */
function getClientDashboardStats($pdo) {
    try {
        $stats = [];
        
        // Total stations
        $stmt = $pdo->query("SELECT COUNT(*) as total FROM station");
        $stats['totalStations'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
        
        // Total carburants
        $stmt = $pdo->query("SELECT COUNT(*) as total FROM carburant");
        $stats['totalCarburants'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
        
        // Note moyenne globale
        $stmt = $pdo->query("SELECT COALESCE(AVG(note), 0) as moyenne FROM avis");
        $stats['noteMoyenne'] = round($stmt->fetch(PDO::FETCH_ASSOC)['moyenne'], 1);
        
        return $stats;
    } catch (PDOException $e) {
        error_log("Erreur getClientDashboardStats: " . $e->getMessage());
        return [
            'totalStations' => 0,
            'totalCarburants' => 0,
            'noteMoyenne' => 0
        ];
    }
}

/**
 * Obtenir le top 5 des stations
 */
function getClientTopStations($pdo, $limit = 5) {
    try {
        $stmt = $pdo->prepare("
            SELECT 
                s.*,
                e.nom_entreprise,
                COALESCE(AVG(a.note), 0) as note_moyenne,
                COUNT(DISTINCT a.id_avis) as nb_avis
            FROM station s
            LEFT JOIN entreprise e ON s.id_entreprise = e.id_entreprise
            LEFT JOIN avis a ON s.id_station = a.id_station
            GROUP BY s.id_station
            HAVING note_moyenne > 0
            ORDER BY note_moyenne DESC, nb_avis DESC
            LIMIT ?
        ");
        $stmt->execute([$limit]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Erreur getClientTopStations: " . $e->getMessage());
        return [];
    }
}

/**
 * Obtenir toutes les stations pour la carte
 */
function getClientAllStations($pdo) {
    try {
        $stmt = $pdo->query("
            SELECT 
                s.*,
                e.nom_entreprise,
                COALESCE(AVG(a.note), 0) as note_moyenne,
                COUNT(DISTINCT a.id_avis) as nb_avis
            FROM station s
            LEFT JOIN entreprise e ON s.id_entreprise = e.id_entreprise
            LEFT JOIN avis a ON s.id_station = a.id_station
            GROUP BY s.id_station
            ORDER BY s.nom_station
        ");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Erreur getClientAllStations: " . $e->getMessage());
        return [];
    }
}

// ═══════════════════════════════════════════════════════════════════════════════
// FONCTIONS AVIS CLIENT
// ═══════════════════════════════════════════════════════════════════════════════

/**
 * Obtenir les avis d'un utilisateur
 */
function getClientAvisUtilisateur($pdo, $id_user) {
    try {
        $stmt = $pdo->prepare("
            SELECT 
                a.*,
                s.nom_station,
                e.nom_entreprise
            FROM avis a
            JOIN station s ON a.id_station = s.id_station
            LEFT JOIN entreprise e ON s.id_entreprise = e.id_entreprise
            WHERE a.id_user = ?
            ORDER BY a.date_avis DESC
        ");
        $stmt->execute([$id_user]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Erreur getClientAvisUtilisateur: " . $e->getMessage());
        return [];
    }
}

/**
 * Ajouter un avis
 */
function ajouterClientAvis($pdo, $id_user, $id_station, $note, $commentaire) {
    try {
        // Vérifier si l'utilisateur a déjà un avis sur cette station
        $check = $pdo->prepare("SELECT id_avis FROM avis WHERE id_user = ? AND id_station = ?");
        $check->execute([$id_user, $id_station]);
        
        if ($check->fetch()) {
            return ['success' => false, 'message' => 'Vous avez déjà laissé un avis sur cette station'];
        }
        
        $stmt = $pdo->prepare("
            INSERT INTO avis (id_user, id_station, note, commentaire, date_avis) 
            VALUES (?, ?, ?, ?, NOW())
        ");
        $stmt->execute([$id_user, $id_station, $note, $commentaire]);
        
        return ['success' => true, 'message' => 'Avis ajouté avec succès'];
    } catch (PDOException $e) {
        error_log("Erreur ajouterClientAvis: " . $e->getMessage());
        return ['success' => false, 'message' => 'Erreur lors de l\'ajout de l\'avis'];
    }
}

/**
 * Modifier un avis
 */
function modifierClientAvis($pdo, $id_avis, $id_user, $note, $commentaire) {
    try {
        $stmt = $pdo->prepare("
            UPDATE avis 
            SET note = ?, commentaire = ?, date_avis = NOW()
            WHERE id_avis = ? AND id_user = ?
        ");
        $stmt->execute([$note, $commentaire, $id_avis, $id_user]);
        
        if ($stmt->rowCount() > 0) {
            return ['success' => true, 'message' => 'Avis modifié avec succès'];
        } else {
            return ['success' => false, 'message' => 'Avis introuvable ou non autorisé'];
        }
    } catch (PDOException $e) {
        error_log("Erreur modifierClientAvis: " . $e->getMessage());
        return ['success' => false, 'message' => 'Erreur lors de la modification'];
    }
}

/**
 * Supprimer un avis
 */
function supprimerClientAvis($pdo, $id_avis, $id_user) {
    try {
        $stmt = $pdo->prepare("DELETE FROM avis WHERE id_avis = ? AND id_user = ?");
        $stmt->execute([$id_avis, $id_user]);
        
        if ($stmt->rowCount() > 0) {
            return ['success' => true, 'message' => 'Avis supprimé avec succès'];
        } else {
            return ['success' => false, 'message' => 'Avis introuvable ou non autorisé'];
        }
    } catch (PDOException $e) {
        error_log("Erreur supprimerClientAvis: " . $e->getMessage());
        return ['success' => false, 'message' => 'Erreur lors de la suppression'];
    }
}

// ═══════════════════════════════════════════════════════════════════════════════
// FONCTIONS DÉTAILS STATION
// ═══════════════════════════════════════════════════════════════════════════════

/**
 * Obtenir les détails complets d'une station
 */
function getClientStationDetails($pdo, $id_station) {
    try {
        $stmt = $pdo->prepare("
            SELECT 
                s.*,
                e.nom_entreprise,
                e.adresse as entreprise_adresse,
                e.telephone as entreprise_telephone,
                COALESCE(AVG(a.note), 0) as note_moyenne,
                COUNT(DISTINCT a.id_avis) as nb_avis
            FROM station s
            LEFT JOIN entreprise e ON s.id_entreprise = e.id_entreprise
            LEFT JOIN avis a ON s.id_station = a.id_station
            WHERE s.id_station = ?
            GROUP BY s.id_station
        ");
        $stmt->execute([$id_station]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Erreur getClientStationDetails: " . $e->getMessage());
        return null;
    }
}

/**
 * Obtenir les prix des carburants d'une station
 */
function getClientPrixCarburantsStation($pdo, $id_station) {
    try {
        $stmt = $pdo->prepare("
            SELECT 
                p.*,
                c.nom_carburant,
                c.type_carburant
            FROM prix p
            JOIN carburant c ON p.id_carburant = c.id_carburant
            WHERE p.id_station = ?
            ORDER BY p.date_prix DESC
        ");
        $stmt->execute([$id_station]);
        
        // Garder seulement le dernier prix pour chaque carburant
        $prix = [];
        $carburants_vus = [];
        
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            if (!in_array($row['id_carburant'], $carburants_vus)) {
                $prix[] = $row;
                $carburants_vus[] = $row['id_carburant'];
            }
        }
        
        return $prix;
    } catch (PDOException $e) {
        error_log("Erreur getClientPrixCarburantsStation: " . $e->getMessage());
        return [];
    }
}

// ═══════════════════════════════════════════════════════════════════════════════
// FONCTIONS UTILITAIRES
// ═══════════════════════════════════════════════════════════════════════════════

/**
 * Calculer la distance entre deux points GPS (Haversine)
 */
function calculerDistanceGPS($lat1, $lon1, $lat2, $lon2) {
    $earthRadius = 6371; // Rayon de la Terre en km
    
    $lat1 = deg2rad($lat1);
    $lon1 = deg2rad($lon1);
    $lat2 = deg2rad($lat2);
    $lon2 = deg2rad($lon2);
    
    $dlat = $lat2 - $lat1;
    $dlon = $lon2 - $lon1;
    
    $a = sin($dlat / 2) * sin($dlat / 2) + 
         cos($lat1) * cos($lat2) * 
         sin($dlon / 2) * sin($dlon / 2);
    
    $c = 2 * atan2(sqrt($a), sqrt(1 - $a));
    
    return round($earthRadius * $c, 2);
}

/**
 * Obtenir les stations les plus proches d'une position
 */
function getClientStationsProches($pdo, $latitude, $longitude, $limit = 10) {
    try {
        $stmt = $pdo->query("
            SELECT 
                s.*,
                e.nom_entreprise,
                COALESCE(AVG(a.note), 0) as note_moyenne
            FROM station s
            LEFT JOIN entreprise e ON s.id_entreprise = e.id_entreprise
            LEFT JOIN avis a ON s.id_station = a.id_station
            WHERE s.localisation IS NOT NULL
            GROUP BY s.id_station
        ");
        
        $stations = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $stations_avec_distance = [];
        
        foreach ($stations as $station) {
            if ($station['localisation']) {
                $coords = explode(',', $station['localisation']);
                if (count($coords) == 2) {
                    $lat = floatval(trim($coords[0]));
                    $lon = floatval(trim($coords[1]));
                    
                    $distance = calculerDistanceGPS($latitude, $longitude, $lat, $lon);
                    $station['distance'] = $distance;
                    $stations_avec_distance[] = $station;
                }
            }
        }
        
        // Trier par distance
        usort($stations_avec_distance, function($a, $b) {
            return $a['distance'] <=> $b['distance'];
        });
        
        return array_slice($stations_avec_distance, 0, $limit);
    } catch (PDOException $e) {
        error_log("Erreur getClientStationsProches: " . $e->getMessage());
        return [];
    }
}

/**
 * Rechercher des stations
 */
function rechercherClientStations($pdo, $query) {
    try {
        $searchTerm = '%' . $query . '%';
        
        $stmt = $pdo->prepare("
            SELECT 
                s.*,
                e.nom_entreprise,
                COALESCE(AVG(a.note), 0) as note_moyenne,
                COUNT(DISTINCT a.id_avis) as nb_avis
            FROM station s
            LEFT JOIN entreprise e ON s.id_entreprise = e.id_entreprise
            LEFT JOIN avis a ON s.id_station = a.id_station
            WHERE s.nom_station LIKE ? 
               OR e.nom_entreprise LIKE ?
               OR s.adresse LIKE ?
            GROUP BY s.id_station
            ORDER BY note_moyenne DESC
        ");
        $stmt->execute([$searchTerm, $searchTerm, $searchTerm]);
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Erreur rechercherClientStations: " . $e->getMessage());
        return [];
    }
}

/**
 * Obtenir tous les carburants
 */
function getAllClientCarburants($pdo) {
    try {
        $stmt = $pdo->query("SELECT * FROM carburant ORDER BY nom_carburant");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Erreur getAllClientCarburants: " . $e->getMessage());
        return [];
    }
}

/**
 * Obtenir toutes les entreprises
 */
function getAllClientEntreprises($pdo) {
    try {
        $stmt = $pdo->query("SELECT * FROM entreprise ORDER BY nom_entreprise");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Erreur getAllClientEntreprises: " . $e->getMessage());
        return [];
    }
}

// ═══════════════════════════════════════════════════════════════════════════════
// FIN DES FONCTIONS CLIENT
// ═══════════════════════════════════════════════════════════════════════════════
?>