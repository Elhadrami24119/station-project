<?php
// Détecter si on est dans un sous-dossier (pages/) ou à la racine (client/)
$inSubfolder = strpos($_SERVER['PHP_SELF'], '/pages/') !== false;
$baseUrl = $inSubfolder ? '../' : '';
$currentPage = basename($_SERVER['PHP_SELF']);
?>
<nav class="nav">
    <div class="nav-container">
        <a href="<?= $baseUrl ?>index.php" class="nav-link <?= $currentPage == 'index.php' ? 'active' : '' ?>">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="m3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path>
                <polyline points="9 22 9 12 15 12 15 22"></polyline>
            </svg>
            <span>Accueil</span>
        </a>
        
        <a href="<?= $baseUrl ?>stations.php" class="nav-link <?= $currentPage == 'stations.php' ? 'active' : '' ?>">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <rect x="2" y="7" width="20" height="15" rx="2" ry="2"></rect>
                <polyline points="17 2 12 7 7 2"></polyline>
            </svg>
            <span>Stations</span>
        </a>
        
        <a href="<?= $baseUrl ?>pages/carburants.php" class="nav-link <?= $currentPage == 'carburants.php' ? 'active' : '' ?>">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <line x1="3" y1="22" x2="15" y2="22"></line>
                <line x1="4" y1="9" x2="14" y2="9"></line>
                <path d="M14 22V4a2 2 0 0 0-2-2H6a2 2 0 0 0-2 2v18"></path>
                <path d="M14 13h2a2 2 0 0 1 2 2v2a2 2 0 0 0 2 2 2 2 0 0 0 2-2V9.83a2 2 0 0 0-.59-1.42L18 5"></path>
            </svg>
            <span>Carburants</span>
        </a>
        
        <a href="<?= $baseUrl ?>pages/recherche.php" class="nav-link <?= $currentPage == 'recherche.php' ? 'active' : '' ?>">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <circle cx="11" cy="11" r="8"></circle>
                <path d="m21 21-4.35-4.35"></path>
            </svg>
            <span>Recherche</span>
        </a>
        
        <!-- ✅ NOUVEAU : Actualités RSS -->
        <a href="<?= $baseUrl ?>Actualites_rss.php" class="nav-link <?= $currentPage == 'Actualites_rss.php' ? 'active' : '' ?>">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M4 22h16a2 2 0 0 0 2-2V4a2 2 0 0 0-2-2H8a2 2 0 0 0-2 2v16a2 2 0 0 1-2 2Zm0 0a2 2 0 0 1-2-2v-9c0-1.1.9-2 2-2h2"></path>
                <path d="M18 14h-8"></path>
                <path d="M15 18h-5"></path>
                <path d="M10 6h8v4h-8V6Z"></path>
            </svg>
            <span>Actualités</span>
        </a>
        
        <a href="<?= $baseUrl ?>avis.php" class="nav-link <?= $currentPage == 'avis.php' ? 'active' : '' ?>">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"></polygon>
            </svg>
            <span>Mes Avis</span>
        </a>
        
        <a href="<?= $baseUrl ?>favoris.php" class="nav-link <?= $currentPage == 'favoris.php' ? 'active' : '' ?>">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"></path>
            </svg>
            <span>Favoris</span>
        </a>
    </div>
</nav>