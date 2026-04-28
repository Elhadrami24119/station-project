<?php
/**
 * ═══════════════════════════════════════════════════════════════════════════════
 * CONFIGURATION DE LA BASE DE DONNÉES - StationAdmin
 * ═══════════════════════════════════════════════════════════════════════════════
 * 
 * Fichier de connexion PDO à la base de données MySQL
 * Emplacement : config/database.php
 * 
 * ═══════════════════════════════════════════════════════════════════════════════
 */

// ═══════════════════════════════════════════════════════════════════════════════
// PARAMÈTRES DE CONNEXION
// ═══════════════════════════════════════════════════════════════════════════════

define('DB_HOST', 'localhost');           // Hôte de la base de données
define('DB_NAME', 'mastation');           // Nom de votre base de données
define('DB_USER', 'root');                // Utilisateur MySQL (par défaut: root)
define('DB_PASS', '');                    // Mot de passe MySQL (vide par défaut sur WAMP)
define('DB_CHARSET', 'utf8mb4');          // Encodage des caractères

// ═══════════════════════════════════════════════════════════════════════════════
// CONNEXION PDO
// ═══════════════════════════════════════════════════════════════════════════════

try {
    // Construction du DSN (Data Source Name)
    $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
    
    // Options PDO pour une connexion optimale
    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,     // Mode d'erreur : exceptions
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,           // Mode de récupération par défaut
        PDO::ATTR_EMULATE_PREPARES   => false,                      // Désactiver l'émulation des requêtes préparées
        PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES " . DB_CHARSET   // Définir l'encodage
    ];
    
    // Création de la connexion PDO
    $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
    
    // Variable alternative pour compatibilité avec l'ancien code
    $db = $pdo;
    
} catch (PDOException $e) {
    // En cas d'erreur de connexion
    error_log("Erreur de connexion à la base de données : " . $e->getMessage());
    
    // Message d'erreur pour l'utilisateur (en production, ne jamais afficher les détails)
    die("
        <div style='font-family: Arial, sans-serif; max-width: 600px; margin: 50px auto; padding: 30px; 
                    background: #fff3cd; border-left: 5px solid #ffc107; border-radius: 8px;'>
            <h2 style='color: #856404; margin: 0 0 15px 0;'>
                <i style='font-size: 24px;'>⚠️</i> Erreur de connexion à la base de données
            </h2>
            <p style='color: #856404; line-height: 1.6; margin: 0;'>
                Impossible de se connecter à la base de données. Veuillez vérifier :
            </p>
            <ul style='color: #856404; line-height: 1.8; margin: 10px 0;'>
                <li>Que le serveur MySQL est démarré (icône WAMP verte)</li>
                <li>Que la base de données '<strong>" . DB_NAME . "</strong>' existe</li>
                <li>Que les identifiants sont corrects</li>
            </ul>
            <p style='color: #856404; font-size: 13px; margin: 15px 0 0 0;'>
                <strong>Pour les développeurs :</strong> Consultez les logs d'erreur PHP pour plus de détails.
            </p>
        </div>
    ");
}

// ═══════════════════════════════════════════════════════════════════════════════
// FONCTIONS UTILITAIRES
// ═══════════════════════════════════════════════════════════════════════════════

/**
 * Tester la connexion à la base de données
 * @return bool True si connecté, False sinon
 */
function testDatabaseConnection() {
    global $pdo;
    try {
        $pdo->query("SELECT 1");
        return true;
    } catch (PDOException $e) {
        return false;
    }
}

/**
 * Obtenir la version de MySQL
 * @return string Version de MySQL
 */
function getMySQLVersion() {
    global $pdo;
    try {
        $stmt = $pdo->query("SELECT VERSION() as version");
        $result = $stmt->fetch();
        return $result['version'];
    } catch (PDOException $e) {
        return "Inconnue";
    }
}

/**
 * Obtenir des informations sur la connexion
 * @return array Informations de connexion
 */
function getDatabaseInfo() {
    return [
        'host' => DB_HOST,
        'database' => DB_NAME,
        'charset' => DB_CHARSET,
        'connected' => testDatabaseConnection(),
        'mysql_version' => getMySQLVersion()
    ];
}

// ═══════════════════════════════════════════════════════════════════════════════
// CONFIGURATION GLOBALE PHP
// ═══════════════════════════════════════════════════════════════════════════════

// Définir le fuseau horaire (à adapter selon votre localisation)
date_default_timezone_set('Africa/Nouakchott');

// Affichage des erreurs (à désactiver en production)
if ($_SERVER['SERVER_NAME'] === 'localhost' || $_SERVER['SERVER_ADDR'] === '127.0.0.1') {
    // Mode développement
    ini_set('display_errors', 1);
    ini_set('display_startup_errors', 1);
    error_reporting(E_ALL);
} else {
    // Mode production
    ini_set('display_errors', 0);
    ini_set('display_startup_errors', 0);
    error_reporting(E_ALL);
}

// ═══════════════════════════════════════════════════════════════════════════════
// CONSTANTES DE L'APPLICATION
// ═══════════════════════════════════════════════════════════════════════════════

// Chemin de base de l'application
define('BASE_PATH', dirname(__DIR__));

// URL de base (à adapter selon votre configuration)
$protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
$host = $_SERVER['HTTP_HOST'];
$scriptPath = dirname($_SERVER['SCRIPT_NAME']);
define('BASE_URL', $protocol . '://' . $host . $scriptPath);

// Dossier d'upload
define('UPLOAD_PATH', BASE_PATH . '/uploads');
define('MAX_UPLOAD_SIZE', 5 * 1024 * 1024); // 5 MB

// ═══════════════════════════════════════════════════════════════════════════════
// INFORMATIONS DE DÉBOGAGE (UNIQUEMENT EN DÉVELOPPEMENT)
// ═══════════════════════════════════════════════════════════════════════════════

// Décommenter pour voir les informations de connexion
/*
if ($_SERVER['SERVER_NAME'] === 'localhost') {
    echo "<pre style='background: #f4f4f4; padding: 15px; border-left: 4px solid #4A90E2;'>";
    echo "<strong>🔌 Connexion Base de Données :</strong>\n";
    print_r(getDatabaseInfo());
    echo "</pre>";
}
*/

// ═══════════════════════════════════════════════════════════════════════════════
// FIN DU FICHIER
// ═══════════════════════════════════════════════════════════════════════════════
?>