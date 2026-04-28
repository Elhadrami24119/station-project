<?php
session_start();
header('Content-Type: application/json');

// Vérification de l'authentification
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'client') {
    echo json_encode(['error' => 'Non authentifié']);
    exit();
}

// Inclusion des fichiers
require_once __DIR__ . '/../config/database.php';

// Récupérer le terme de recherche
$query = isset($_GET['q']) ? trim($_GET['q']) : '';

if (empty($query)) {
    echo json_encode([
        'stations' => [],
        'carburants' => []
    ]);
    exit();
}

// Préparer la recherche (protéger contre les injections SQL)
$searchTerm = '%' . $query . '%';

try {
    // Rechercher les stations
    $stmtStations = $pdo->prepare("
        SELECT 
            s.id_station,
            s.nom_station,
            s.localisation,
            e.nom_entreprise,
            COALESCE(AVG(a.note), 0) as note_moyenne,
            COUNT(DISTINCT a.id_avis) as nb_avis
        FROM station s
        LEFT JOIN entreprise e ON s.id_entreprise = e.id_entreprise
        LEFT JOIN avis a ON s.id_station = a.id_station
        WHERE 
            s.nom_station LIKE :search
            OR e.nom_entreprise LIKE :search
            OR s.localisation LIKE :search
        GROUP BY s.id_station
        ORDER BY 
            CASE 
                WHEN s.nom_station LIKE :exactSearch THEN 1
                WHEN s.nom_station LIKE :startSearch THEN 2
                ELSE 3
            END,
            note_moyenne DESC
        LIMIT 10
    ");
    
    $exactSearch = $query;
    $startSearch = $query . '%';
    
    $stmtStations->execute([
        'search' => $searchTerm,
        'exactSearch' => $exactSearch,
        'startSearch' => $startSearch
    ]);
    
    $stations = $stmtStations->fetchAll(PDO::FETCH_ASSOC);
    
    // Rechercher les carburants
    $stmtCarburants = $pdo->prepare("
        SELECT DISTINCT
            c.id_carburant,
            c.nom_carburant,
            c.type_carburant
        FROM carburant c
        WHERE 
            c.nom_carburant LIKE :search
            OR c.type_carburant LIKE :search
        ORDER BY
            CASE
                WHEN c.nom_carburant LIKE :exactSearch THEN 1
                WHEN c.nom_carburant LIKE :startSearch THEN 2
                ELSE 3
            END
        LIMIT 5
    ");
    
    $stmtCarburants->execute([
        'search' => $searchTerm,
        'exactSearch' => $exactSearch,
        'startSearch' => $startSearch
    ]);
    
    $carburants = $stmtCarburants->fetchAll(PDO::FETCH_ASSOC);
    
    // Retourner les résultats
    echo json_encode([
        'stations' => $stations,
        'carburants' => $carburants,
        'query' => $query
    ], JSON_UNESCAPED_UNICODE);
    
} catch (PDOException $e) {
    error_log("Erreur de recherche: " . $e->getMessage());
    echo json_encode([
        'error' => 'Erreur lors de la recherche',
        'stations' => [],
        'carburants' => []
    ]);
}
