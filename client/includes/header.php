<header class="header">
    <div class="header-container">
        <!-- Logo - MÊME QUE ADMIN -->
        <a href="index.php" class="logo">
            <i class="fas fa-gas-pump logo-icon"></i>
            <span class="logo-text">StationAdmin</span>
            <span class="logo-badge">Client</span>
        </a>
        
        <!-- Search Bar -->
        <div class="search-bar">
            <svg class="search-icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <circle cx="11" cy="11" r="8"></circle>
                <path d="m21 21-4.35-4.35"></path>
            </svg>
            <input 
                type="text" 
                id="globalSearch" 
                placeholder="Rechercher une station, carburant..."
                onkeyup="searchStations(this.value)"
            >
        </div>
        
        <!-- Header Actions -->
        <div class="header-actions">
            <!-- Theme Toggle -->
            <button class="icon-btn" id="themeToggle" title="Changer le thème">
                <svg class="sun-icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <circle cx="12" cy="12" r="5"></circle>
                    <line x1="12" y1="1" x2="12" y2="3"></line>
                    <line x1="12" y1="21" x2="12" y2="23"></line>
                    <line x1="4.22" y1="4.22" x2="5.64" y2="5.64"></line>
                    <line x1="18.36" y1="18.36" x2="19.78" y2="19.78"></line>
                    <line x1="1" y1="12" x2="3" y2="12"></line>
                    <line x1="21" y1="12" x2="23" y2="12"></line>
                    <line x1="4.22" y1="19.78" x2="5.64" y2="18.36"></line>
                    <line x1="18.36" y1="5.64" x2="19.78" y2="4.22"></line>
                </svg>
                <svg class="moon-icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"></path>
                </svg>
            </button>
            
            <!-- Notifications -->
            <div style="position: relative;">
                <button class="icon-btn" id="notificationBtn" title="Notifications">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"></path>
                        <path d="M13.73 21a2 2 0 0 1-3.46 0"></path>
                    </svg>
                    <span class="badge" id="notifBadge">3</span>
                </button>
                
                <!-- Dropdown Notifications -->
                <div class="notification-dropdown" id="notificationDropdown">
                    <div class="notification-header">
                        <h3>Notifications</h3>
                        <button class="btn-mark-all" onclick="markAllAsRead()">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <polyline points="20 6 9 17 4 12"></polyline>
                            </svg>
                            Tout marquer
                        </button>
                    </div>
                    
                    <div class="notification-list">
                        <div class="notification-item unread">
                            <div class="notif-icon success">
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <polyline points="20 6 9 17 4 12"></polyline>
                                </svg>
                            </div>
                            <div class="notif-content">
                                <p>Votre avis a été publié avec succès</p>
                                <span>Il y a 5 minutes</span>
                            </div>
                            <button class="btn-remove" onclick="removeNotif(this)">&times;</button>
                        </div>
                        
                        <div class="notification-item unread">
                            <div class="notif-icon info">
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <circle cx="12" cy="12" r="10"></circle>
                                    <line x1="12" y1="16" x2="12" y2="12"></line>
                                    <line x1="12" y1="8" x2="12.01" y2="8"></line>
                                </svg>
                            </div>
                            <div class="notif-content">
                                <p>Nouvelle station ajoutée près de vous</p>
                                <span>Il y a 2 heures</span>
                            </div>
                            <button class="btn-remove" onclick="removeNotif(this)">&times;</button>
                        </div>
                        
                        <div class="notification-item">
                            <div class="notif-icon warning">
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"></path>
                                    <line x1="12" y1="9" x2="12" y2="13"></line>
                                    <line x1="12" y1="17" x2="12.01" y2="17"></line>
                                </svg>
                            </div>
                            <div class="notif-content">
                                <p>Mise à jour des prix disponible</p>
                                <span>Hier</span>
                            </div>
                            <button class="btn-remove" onclick="removeNotif(this)">&times;</button>
                        </div>
                    </div>
                    
                    <div class="notification-footer">
                        <a href="notifications.php">Voir toutes les notifications</a>
                    </div>
                </div>
            </div>
            
            <!-- User Menu -->
            <div class="user-menu">
                <button class="user-btn">
                    <div class="user-avatar">
                        <?php 
                        if (isset($client['prenom']) && isset($client['nom'])) {
                            echo strtoupper(substr($client['prenom'], 0, 1) . substr($client['nom'], 0, 1));
                        } else {
                            echo 'UT';
                        }
                        ?>
                    </div>
                    <div class="user-info">
                        <span class="user-name">
                            <?php 
                            if (isset($client['prenom']) && isset($client['nom'])) {
                                echo htmlspecialchars($client['prenom'] . ' ' . $client['nom']);
                            } else {
                                echo 'Utilisateur Test';
                            }
                            ?>
                        </span>
                        <span class="user-role">Client</span>
                    </div>
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <polyline points="6 9 12 15 18 9"></polyline>
                    </svg>
                </button>
                
                <!-- Dropdown Menu -->
                <div class="user-dropdown">
                    <a href="profil.php">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                            <circle cx="12" cy="7" r="4"></circle>
                        </svg>
                        Mon Profil
                    </a>
                    <a href="favoris.php">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"></path>
                        </svg>
                        Mes Favoris
                    </a>
                    <a href="avis.php">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"></polygon>
                        </svg>
                        Mes Avis
                    </a>
                    <hr>
                    <a href="../logout.php" class="logout">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path>
                            <polyline points="16 17 21 12 16 7"></polyline>
                            <line x1="21" y1="12" x2="9" y2="12"></line>
                        </svg>
                        Déconnexion
                    </a>
                </div>
            </div>
        </div>
    </div>
</header>

<style>
/* ===== STYLES NOTIFICATIONS ===== */

/* Dropdown notifications */
.notification-dropdown {
    position: absolute;
    top: calc(100% + 10px);
    right: 0;
    width: 380px;
    background: var(--card-bg);
    border: 1px solid var(--border);
    border-radius: 12px;
    box-shadow: 0 10px 40px rgba(0, 0, 0, 0.15);
    opacity: 0;
    visibility: hidden;
    transform: translateY(-10px);
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    z-index: 1000;
    max-height: 500px;
    overflow: hidden;
}

.notification-dropdown.show {
    opacity: 1;
    visibility: visible;
    transform: translateY(0);
}

.notification-header {
    padding: 20px;
    border-bottom: 1px solid var(--border);
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.notification-header h3 {
    font-size: 18px;
    font-weight: 600;
    margin: 0;
    color: var(--text-primary);
}

.btn-mark-all {
    background: none;
    border: none;
    color: var(--primary);
    font-size: 13px;
    cursor: pointer;
    padding: 5px 10px;
    border-radius: 6px;
    display: flex;
    align-items: center;
    gap: 5px;
    transition: all 0.2s;
    font-family: inherit;
}

.btn-mark-all:hover {
    background: rgba(59, 130, 246, 0.1);
}

.notification-list {
    max-height: 350px;
    overflow-y: auto;
}

.notification-item {
    padding: 15px 20px;
    border-bottom: 1px solid var(--border);
    display: flex;
    gap: 12px;
    align-items: flex-start;
    transition: all 0.3s;
    position: relative;
}

.notification-item:hover {
    background: var(--hover-bg);
}

.notification-item.unread {
    background: rgba(59, 130, 246, 0.05);
}

body.dark-mode .notification-item.unread {
    background: rgba(59, 130, 246, 0.1);
}

.notif-icon {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}

.notif-icon.success {
    background: rgba(34, 197, 94, 0.1);
    color: #22c55e;
}

.notif-icon.info {
    background: rgba(59, 130, 246, 0.1);
    color: #3b82f6;
}

.notif-icon.warning {
    background: rgba(245, 158, 11, 0.1);
    color: #f59e0b;
}

.notif-content {
    flex: 1;
}

.notif-content p {
    font-size: 14px;
    color: var(--text-primary);
    margin: 0 0 5px 0;
    line-height: 1.4;
}

.notif-content span {
    font-size: 12px;
    color: var(--text-secondary);
}

.btn-remove {
    background: none;
    border: none;
    color: var(--text-secondary);
    font-size: 20px;
    cursor: pointer;
    padding: 0;
    width: 24px;
    height: 24px;
    border-radius: 4px;
    transition: all 0.2s;
    opacity: 0;
    line-height: 1;
}

.notification-item:hover .btn-remove {
    opacity: 1;
}

.btn-remove:hover {
    background: rgba(239, 68, 68, 0.1);
    color: #ef4444;
}

.notification-footer {
    padding: 15px 20px;
    border-top: 1px solid var(--border);
    text-align: center;
}

.notification-footer a {
    color: var(--primary);
    text-decoration: none;
    font-size: 14px;
    font-weight: 500;
}

.notification-footer a:hover {
    text-decoration: underline;
}

/* Badge animation */
.badge {
    animation: badge-pulse 2s infinite;
}

@keyframes badge-pulse {
    0%, 100% {
        transform: scale(1);
    }
    50% {
        transform: scale(1.1);
    }
}

/* Scrollbar */
.notification-list::-webkit-scrollbar {
    width: 6px;
}

.notification-list::-webkit-scrollbar-track {
    background: var(--bg);
}

.notification-list::-webkit-scrollbar-thumb {
    background: var(--border);
    border-radius: 3px;
}

.notification-list::-webkit-scrollbar-thumb:hover {
    background: var(--text-secondary);
}

/* Responsive */
@media (max-width: 768px) {
    .notification-dropdown {
        width: 320px;
        right: -50px;
    }
}
</style>

<script>
// Gestion des notifications
document.addEventListener('DOMContentLoaded', function() {
    const notifBtn = document.getElementById('notificationBtn');
    const notifDropdown = document.getElementById('notificationDropdown');
    const userBtn = document.querySelector('.user-btn');
    const userDropdown = document.querySelector('.user-dropdown');
    
    // Toggle dropdown notifications
    if (notifBtn && notifDropdown) {
        notifBtn.addEventListener('click', function(e) {
            e.stopPropagation();
            notifDropdown.classList.toggle('show');
            
            // Fermer user dropdown si ouvert
            if (userDropdown) {
                userDropdown.classList.remove('show');
            }
        });
    }
    
    // Fermer en cliquant ailleurs
    document.addEventListener('click', function(e) {
        if (notifDropdown && !notifDropdown.contains(e.target) && !notifBtn.contains(e.target)) {
            notifDropdown.classList.remove('show');
        }
        if (userDropdown && !userDropdown.contains(e.target) && !userBtn.contains(e.target)) {
            userDropdown.classList.remove('show');
        }
    });
    
    // Empêcher fermeture en cliquant dans le dropdown
    if (notifDropdown) {
        notifDropdown.addEventListener('click', function(e) {
            e.stopPropagation();
        });
    }
});

// Marquer toutes les notifications comme lues
function markAllAsRead() {
    const unreadItems = document.querySelectorAll('.notification-item.unread');
    unreadItems.forEach(item => item.classList.remove('unread'));
    
    // Mettre à jour le badge
    const badge = document.getElementById('notifBadge');
    if (badge) {
        badge.textContent = '0';
        setTimeout(() => badge.style.display = 'none', 300);
    }
    
    console.log('✅ Toutes les notifications marquées comme lues');
}

// Supprimer une notification
function removeNotif(btn) {
    const item = btn.closest('.notification-item');
    if (item) {
        item.style.transform = 'translateX(100%)';
        item.style.opacity = '0';
        
        setTimeout(() => {
            item.remove();
            updateNotifCount();
            
            // Vérifier s'il reste des notifications
            const remaining = document.querySelectorAll('.notification-item');
            if (remaining.length === 0) {
                const notifList = document.querySelector('.notification-list');
                if (notifList) {
                    notifList.innerHTML = `
                        <div style="padding: 40px; text-align: center; color: var(--text-secondary);">
                            <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="margin-bottom: 15px; opacity: 0.5;">
                                <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"></path>
                                <path d="M13.73 21a2 2 0 0 1-3.46 0"></path>
                            </svg>
                            <p>Aucune notification</p>
                        </div>
                    `;
                }
            }
        }, 300);
    }
}

// Mettre à jour le compteur de notifications
function updateNotifCount() {
    const unreadCount = document.querySelectorAll('.notification-item.unread').length;
    const badge = document.getElementById('notifBadge');
    
    if (badge) {
        badge.textContent = unreadCount;
        if (unreadCount === 0) {
            badge.style.display = 'none';
        } else {
            badge.style.display = 'flex';
        }
    }
}
</script>