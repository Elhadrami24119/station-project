<?php
session_start();
require_once 'config/database.php';
require_once 'includes/functions.php';

// Vérifier si l'utilisateur est connecté
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$page = isset($_GET['page']) ? $_GET['page'] : 'dashboard';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - Gestion Stations Service</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <div class="admin-container" id="admin-container">
        <!-- Sidebar -->
        <aside class="sidebar" id="sidebar">
            <div class="sidebar-header">
                <div class="logo">
                    <i class="fas fa-gas-pump"></i>
                    <span>StationAdmin</span>
                </div>
                <button class="toggle-sidebar" id="toggle-sidebar">
                    <i class="fas fa-bars"></i>
                </button>
            </div>

            <div class="search-box">
                <i class="fas fa-search"></i>
                <input type="text" placeholder="Rechercher..." id="sidebar-search">
            </div>

            <nav class="sidebar-nav">
                <ul>
                    <li class="<?php echo $page == 'dashboard' ? 'active' : ''; ?>">
                        <a href="?page=dashboard">
                            <i class="fas fa-chart-line"></i>
                            <span>Tableau de bord</span>
                        </a>
                    </li>
                    <li class="<?php echo $page == 'entreprises' ? 'active' : ''; ?>">
                        <a href="?page=entreprises">
                            <i class="fas fa-building"></i>
                            <span>Entreprises</span>
                        </a>
                    </li>
                    <li class="<?php echo $page == 'stations' ? 'active' : ''; ?>">
                        <a href="?page=stations">
                            <i class="fas fa-gas-pump"></i>
                            <span>Stations</span>
                        </a>
                    </li>
                    <li class="<?php echo $page == 'employes' ? 'active' : ''; ?>">
                        <a href="?page=employes">
                            <i class="fas fa-users"></i>
                            <span>Employés</span>
                        </a>
                    </li>
                    <li class="<?php echo $page == 'carburants' ? 'active' : ''; ?>">
                        <a href="?page=carburants">
                            <i class="fas fa-oil-can"></i>
                            <span>Carburants</span>
                        </a>
                    </li>
                    <li class="<?php echo $page == 'tanks' ? 'active' : ''; ?>">
                        <a href="?page=tanks">
                            <i class="fas fa-database"></i>
                            <span>Réservoirs</span>
                        </a>
                    </li>
                    <li class="<?php echo $page == 'prix' ? 'active' : ''; ?>">
                        <a href="?page=prix">
                            <i class="fas fa-tag"></i>
                            <span>Prix</span>
                        </a>
                    </li>
                    <li class="<?php echo $page == 'ventes' ? 'active' : ''; ?>">
                        <a href="?page=ventes">
                            <i class="fas fa-shopping-cart"></i>
                            <span>Ventes</span>
                        </a>
                    </li>
                    <li class="<?php echo $page == 'paiements' ? 'active' : ''; ?>">
                        <a href="?page=paiements">
                            <i class="fas fa-credit-card"></i>
                            <span>Paiements</span>
                        </a>
                    </li>
                    <li class="<?php echo $page == 'groupes' ? 'active' : ''; ?>">
                        <a href="?page=groupes">
                            <i class="fas fa-layer-group"></i>
                            <span>Groupes de manœuvre</span>
                        </a>
                    </li>
                    <li class="<?php echo $page == 'planning' ? 'active' : ''; ?>">
                        <a href="?page=planning">
                            <i class="fas fa-calendar-alt"></i>
                            <span>Planning</span>
                        </a>
                    </li>
                    <li class="<?php echo $page == 'avis' ? 'active' : ''; ?>">
                        <a href="?page=avis">
                            <i class="fas fa-star"></i>
                            <span>Avis</span>
                        </a>
                    </li>
                    <li class="<?php echo $page == 'utilisateurs' ? 'active' : ''; ?>">
                        <a href="?page=utilisateurs">
                            <i class="fas fa-user"></i>
                            <span>Utilisateurs</span>
                        </a>
                    </li>
                    <li class="<?php echo $page == 'statistiques' ? 'active' : ''; ?>">
                        <a href="?page=statistiques">
                            <i class="fas fa-chart-pie"></i>
                            <span>Statistiques</span>
                        </a>
                    </li>
                    <li class="<?php echo $page == 'parametres' ? 'active' : ''; ?>">
                        <a href="?page=parametres">
                            <i class="fas fa-cog"></i>
                            <span>Paramètres</span>
                        </a>
                    </li>
                </ul>
            </nav>
        </aside>

        <!-- Main Content -->
        <div class="main-content">
            <!-- Header -->
            <header class="header">
                <div class="header-left">
                    <button class="mobile-toggle" id="mobile-toggle">
                        <i class="fas fa-bars"></i>
                    </button>
                    <h1 class="page-title">
                        <?php
                        $titles = [
                            'dashboard' => 'Tableau de bord',
                            'entreprises' => 'Gestion des Entreprises',
                            'stations' => 'Gestion des Stations',
                            'employes' => 'Gestion des Employés',
                            'carburants' => 'Gestion des Carburants',
                            'tanks' => 'Gestion des Réservoirs',
                            'prix' => 'Gestion des Prix',
                            'ventes' => 'Ventes',
                            'paiements' => 'Paiements',
                            'groupes' => 'Groupes de manœuvre',
                            'planning' => 'Planning',
                            'avis' => 'Avis clients',
                            'utilisateurs' => 'Utilisateurs',
                            'statistiques' => 'Statistiques',
                            'parametres' => 'Paramètres'
                        ];
                        echo $titles[$page] ?? 'Administration';
                        ?>
                    </h1>
                </div>
                <div class="header-right">
                    <button class="theme-toggle" id="theme-toggle">
                        <i class="fas fa-moon"></i>
                    </button>
                    <div class="user-menu">
                        <button class="user-btn">
                            <i class="fas fa-user-circle"></i>
                            <span><?php echo htmlspecialchars($_SESSION['user_name']); ?></span>
                            <i class="fas fa-chevron-down"></i>
                        </button>
                        <div class="user-dropdown">
                            <a href="?page=profil"><i class="fas fa-user"></i> Profil</a>
                            <a href="?page=parametres"><i class="fas fa-cog"></i> Paramètres</a>
                            <a href="logout.php"><i class="fas fa-sign-out-alt"></i> Déconnexion</a>
                        </div>
                    </div>
                </div>
            </header>

            <!-- Page Content -->
            <div class="content">
                <?php
                $allowed_pages = [
                    'dashboard', 'entreprises', 'stations', 'employes', 'carburants',
                    'tanks', 'prix', 'ventes', 'paiements', 'groupes', 'planning',
                    'avis', 'utilisateurs', 'statistiques', 'parametres'
                ];
                
                if (in_array($page, $allowed_pages)) {
                    $file_path = "pages/{$page}.php";
                    if (file_exists($file_path)) {
                        include $file_path;
                    } else {
                        echo "<div class='card'><p>Page en cours de développement...</p></div>";
                    }
                } else {
                    include "pages/dashboard.php";
                }
                ?>
            </div>
        </div>
    </div>

    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="assets/js/main.js"></script>
</body>
</html>