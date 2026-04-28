<?php
session_start();

// Vérification de l'authentification et du rôle client
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'client') {
    header('Location: ../login.php');
    exit();
}

// Inclusion des fichiers de configuration
require_once __DIR__ . '/../config/database.php';

// Récupérer les informations du client
$client = null;
if (isset($_SESSION['user_id'])) {
    try {
        $stmt = $pdo->prepare("SELECT prenom, nom, email FROM utilisateur WHERE id_user = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $client = $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        $client = ['prenom' => 'Client', 'nom' => '', 'email' => ''];
    }
}

if (!$client) {
    $client = ['prenom' => 'Client', 'nom' => '', 'email' => ''];
}

// Données de notifications (exemple - à remplacer par une vraie table en BDD)
$notifications = [
    [
        'id' => 1,
        'type' => 'success',
        'icon' => 'check-circle',
        'titre' => 'Avis publié',
        'message' => 'Votre avis sur la station Total Nouakchott a été publié avec succès',
        'date' => date('Y-m-d H:i:s', strtotime('-5 minutes')),
        'lu' => false,
        'lien' => 'avis.php'
    ],
    [
        'id' => 2,
        'type' => 'info',
        'icon' => 'info-circle',
        'titre' => 'Nouvelle station',
        'message' => 'Une nouvelle station Shell a ouvert à 2.3 km de votre position',
        'date' => date('Y-m-d H:i:s', strtotime('-2 hours')),
        'lu' => false,
        'lien' => 'stations.php'
    ],
    [
        'id' => 3,
        'type' => 'warning',
        'icon' => 'exclamation-triangle',
        'titre' => 'Mise à jour des prix',
        'message' => 'Les prix du carburant ont été mis à jour pour 5 stations',
        'date' => date('Y-m-d H:i:s', strtotime('-1 day')),
        'lu' => true,
        'lien' => 'pages/carburants.php'
    ],
    [
        'id' => 4,
        'type' => 'success',
        'icon' => 'heart',
        'titre' => 'Favori ajouté',
        'message' => 'La station Mauritania Oil a été ajoutée à vos favoris',
        'date' => date('Y-m-d H:i:s', strtotime('-2 days')),
        'lu' => true,
        'lien' => 'favoris.php'
    ],
    [
        'id' => 5,
        'type' => 'info',
        'icon' => 'bell',
        'titre' => 'Rappel',
        'message' => 'N\'oubliez pas de vérifier les derniers prix avant de faire le plein',
        'date' => date('Y-m-d H:i:s', strtotime('-3 days')),
        'lu' => true,
        'lien' => 'pages/carburants.php'
    ],
    [
        'id' => 6,
        'type' => 'success',
        'icon' => 'star',
        'titre' => 'Note attribuée',
        'message' => 'Merci pour votre note de 5 étoiles sur Total Ksar',
        'date' => date('Y-m-d H:i:s', strtotime('-5 days')),
        'lu' => true,
        'lien' => 'avis.php'
    ],
    [
        'id' => 7,
        'type' => 'info',
        'icon' => 'map-marker-alt',
        'titre' => 'Stations à proximité',
        'message' => '3 stations sont disponibles dans un rayon de 5 km',
        'date' => date('Y-m-d H:i:s', strtotime('-1 week')),
        'lu' => true,
        'lien' => 'index.php'
    ],
    [
        'id' => 8,
        'type' => 'warning',
        'icon' => 'clock',
        'titre' => 'Horaires modifiés',
        'message' => 'La station Shell Tevragh-Zeina a modifié ses horaires d\'ouverture',
        'date' => date('Y-m-d H:i:s', strtotime('-1 week')),
        'lu' => true,
        'lien' => 'stations.php'
    ]
];

// Fonction pour formater la date
function formatDateNotification($dateString) {
    $date = new DateTime($dateString);
    $now = new DateTime();
    $diff = $now->diff($date);
    
    if ($diff->days == 0) {
        if ($diff->h == 0) {
            return "Il y a " . $diff->i . " minute" . ($diff->i > 1 ? 's' : '');
        }
        return "Il y a " . $diff->h . " heure" . ($diff->h > 1 ? 's' : '');
    } elseif ($diff->days == 1) {
        return "Hier à " . $date->format('H:i');
    } elseif ($diff->days < 7) {
        return "Il y a " . $diff->days . " jour" . ($diff->days > 1 ? 's' : '');
    } elseif ($diff->days < 30) {
        $weeks = floor($diff->days / 7);
        return "Il y a " . $weeks . " semaine" . ($weeks > 1 ? 's' : '');
    }
    
    return $date->format('d/m/Y à H:i');
}

// Compter les notifications non lues
$notificationsNonLues = array_filter($notifications, function($n) { return !$n['lu']; });
$countNonLues = count($notificationsNonLues);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notifications - MaStation</title>
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    
    <!-- Client Styles -->
    <link rel="stylesheet" href="assets/css/client_style.css">
    
    <style>
        /* Styles pour la page notifications */
        .notifications-page {
            padding: 30px 0;
        }
        
        .page-header {
            background: var(--card-bg);
            padding: 30px;
            border-radius: 15px;
            margin-bottom: 30px;
            box-shadow: var(--shadow);
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 20px;
        }
        
        .page-title-section h1 {
            color: var(--text-primary);
            font-size: 28px;
            margin: 0 0 8px 0;
            display: flex;
            align-items: center;
            gap: 12px;
        }
        
        .page-title-section p {
            color: var(--text-secondary);
            font-size: 14px;
            margin: 0;
        }
        
        .page-actions {
            display: flex;
            gap: 10px;
        }
        
        .btn-action {
            padding: 10px 20px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
            font-size: 14px;
            display: flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, #4A90E2, #667EEA);
            color: white;
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(74, 144, 226, 0.4);
        }
        
        .btn-secondary {
            background: var(--card-bg);
            color: var(--text-primary);
            border: 2px solid var(--border);
        }
        
        .btn-secondary:hover {
            border-color: #4A90E2;
            color: #4A90E2;
        }
        
        /* Filtres */
        .filters-bar {
            background: var(--card-bg);
            padding: 20px;
            border-radius: 12px;
            margin-bottom: 20px;
            box-shadow: var(--shadow);
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            align-items: center;
        }
        
        .filter-label {
            font-weight: 600;
            color: var(--text-secondary);
        }
        
        .filter-btn {
            padding: 8px 16px;
            border: 2px solid var(--border);
            background: var(--card-bg);
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.3s;
            font-size: 14px;
            color: var(--text-primary);
            font-weight: 500;
        }
        
        .filter-btn:hover {
            border-color: #4A90E2;
            color: #4A90E2;
        }
        
        .filter-btn.active {
            background: linear-gradient(135deg, #4A90E2, #667EEA);
            color: white;
            border-color: #4A90E2;
        }
        
        /* Liste notifications */
        .notifications-list {
            display: flex;
            flex-direction: column;
            gap: 15px;
        }
        
        .notification-card {
            background: var(--card-bg);
            border-radius: 12px;
            padding: 25px;
            box-shadow: var(--shadow);
            transition: all 0.3s;
            border-left: 4px solid transparent;
            display: flex;
            gap: 20px;
            align-items: flex-start;
        }
        
        .notification-card:hover {
            transform: translateX(5px);
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
        }
        
        .notification-card.unread {
            background: linear-gradient(to right, rgba(74, 144, 226, 0.05), var(--card-bg));
            border-left-color: #4A90E2;
        }
        
        .notification-card.success {
            border-left-color: #22c55e;
        }
        
        .notification-card.info {
            border-left-color: #3b82f6;
        }
        
        .notification-card.warning {
            border-left-color: #f59e0b;
        }
        
        .notification-icon-wrapper {
            width: 50px;
            height: 50px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }
        
        .notification-card.success .notification-icon-wrapper {
            background: rgba(34, 197, 94, 0.1);
            color: #22c55e;
        }
        
        .notification-card.info .notification-icon-wrapper {
            background: rgba(59, 130, 246, 0.1);
            color: #3b82f6;
        }
        
        .notification-card.warning .notification-icon-wrapper {
            background: rgba(245, 158, 11, 0.1);
            color: #f59e0b;
        }
        
        .notification-content {
            flex: 1;
        }
        
        .notification-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 8px;
            gap: 15px;
        }
        
        .notification-title {
            font-size: 16px;
            font-weight: 700;
            color: var(--text-primary);
            margin: 0;
        }
        
        .notification-date {
            font-size: 12px;
            color: var(--text-secondary);
            white-space: nowrap;
        }
        
        .notification-message {
            color: var(--text-secondary);
            font-size: 14px;
            line-height: 1.6;
            margin-bottom: 12px;
        }
        
        .notification-actions {
            display: flex;
            gap: 10px;
        }
        
        .btn-notif-action {
            padding: 6px 12px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 13px;
            font-weight: 600;
            transition: all 0.2s;
            display: flex;
            align-items: center;
            gap: 5px;
        }
        
        .btn-view {
            background: rgba(74, 144, 226, 0.1);
            color: #4A90E2;
        }
        
        .btn-view:hover {
            background: #4A90E2;
            color: white;
        }
        
        .btn-delete {
            background: rgba(239, 68, 68, 0.1);
            color: #ef4444;
        }
        
        .btn-delete:hover {
            background: #ef4444;
            color: white;
        }
        
        .btn-mark-read {
            background: rgba(34, 197, 94, 0.1);
            color: #22c55e;
        }
        
        .btn-mark-read:hover {
            background: #22c55e;
            color: white;
        }
        
        /* Empty state */
        .empty-state {
            text-align: center;
            padding: 80px 20px;
            background: var(--card-bg);
            border-radius: 12px;
            box-shadow: var(--shadow);
        }
        
        .empty-state i {
            font-size: 64px;
            color: var(--text-secondary);
            opacity: 0.5;
            margin-bottom: 20px;
        }
        
        .empty-state h3 {
            font-size: 24px;
            color: var(--text-primary);
            margin-bottom: 10px;
        }
        
        .empty-state p {
            color: var(--text-secondary);
        }
        
        /* Responsive */
        @media (max-width: 768px) {
            .page-header {
                flex-direction: column;
                align-items: flex-start;
            }
            
            .notification-card {
                flex-direction: column;
            }
            
            .notification-header {
                flex-direction: column;
                align-items: flex-start;
            }
            
            .notification-actions {
                flex-wrap: wrap;
            }
        }
    </style>
</head>
<body>
    <!-- Header -->
    <?php include 'includes/header.php'; ?>
    
    <!-- Navigation -->
    <?php include 'includes/nav.php'; ?>
    
    <!-- Main Content -->
    <main class="main-content">
        <div class="container">
            <div class="notifications-page">
                <!-- Page Header -->
                <div class="page-header">
                    <div class="page-title-section">
                        <h1>
                            <i class="fas fa-bell"></i>
                            Notifications
                        </h1>
                        <p><?= $countNonLues ?> notification(s) non lue(s) sur <?= count($notifications) ?> au total</p>
                    </div>
                    <div class="page-actions">
                        <button class="btn-action btn-primary" onclick="markAllAsRead()">
                            <i class="fas fa-check-double"></i>
                            Tout marquer comme lu
                        </button>
                        <button class="btn-action btn-secondary" onclick="deleteAllRead()">
                            <i class="fas fa-trash"></i>
                            Supprimer les lues
                        </button>
                    </div>
                </div>

                <!-- Filtres -->
                <div class="filters-bar">
                    <span class="filter-label">Filtrer :</span>
                    <button class="filter-btn active" onclick="filterNotifications('all')">
                        <i class="fas fa-list"></i> Toutes
                    </button>
                    <button class="filter-btn" onclick="filterNotifications('unread')">
                        <i class="fas fa-envelope"></i> Non lues
                    </button>
                    <button class="filter-btn" onclick="filterNotifications('success')">
                        <i class="fas fa-check-circle"></i> Succès
                    </button>
                    <button class="filter-btn" onclick="filterNotifications('info')">
                        <i class="fas fa-info-circle"></i> Info
                    </button>
                    <button class="filter-btn" onclick="filterNotifications('warning')">
                        <i class="fas fa-exclamation-triangle"></i> Alertes
                    </button>
                </div>

                <!-- Liste des notifications -->
                <div class="notifications-list" id="notificationsList">
                    <?php if (empty($notifications)): ?>
                        <div class="empty-state">
                            <i class="fas fa-bell-slash"></i>
                            <h3>Aucune notification</h3>
                            <p>Vous n'avez aucune notification pour le moment</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($notifications as $notif): ?>
                            <div class="notification-card <?= $notif['type'] ?> <?= !$notif['lu'] ? 'unread' : '' ?>" 
                                 data-type="<?= $notif['type'] ?>" 
                                 data-read="<?= $notif['lu'] ? 'true' : 'false' ?>"
                                 data-id="<?= $notif['id'] ?>">
                                <div class="notification-icon-wrapper">
                                    <i class="fas fa-<?= $notif['icon'] ?>" style="font-size: 24px;"></i>
                                </div>
                                <div class="notification-content">
                                    <div class="notification-header">
                                        <h3 class="notification-title"><?= htmlspecialchars($notif['titre']) ?></h3>
                                        <span class="notification-date">
                                            <i class="fas fa-clock"></i>
                                            <?= formatDateNotification($notif['date']) ?>
                                        </span>
                                    </div>
                                    <p class="notification-message"><?= htmlspecialchars($notif['message']) ?></p>
                                    <div class="notification-actions">
                                        <?php if ($notif['lien']): ?>
                                            <a href="<?= $notif['lien'] ?>" class="btn-notif-action btn-view">
                                                <i class="fas fa-external-link-alt"></i>
                                                Voir
                                            </a>
                                        <?php endif; ?>
                                        <?php if (!$notif['lu']): ?>
                                            <button class="btn-notif-action btn-mark-read" onclick="markAsRead(<?= $notif['id'] ?>)">
                                                <i class="fas fa-check"></i>
                                                Marquer comme lue
                                            </button>
                                        <?php endif; ?>
                                        <button class="btn-notif-action btn-delete" onclick="deleteNotification(<?= $notif['id'] ?>)">
                                            <i class="fas fa-trash"></i>
                                            Supprimer
                                        </button>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </main>

    <!-- Footer -->
    <?php include 'includes/footer.php'; ?>

    <!-- Client App JS -->
    <script src="assets/js/client_app.js"></script>
    
    <script>
        // Filtrer les notifications
        function filterNotifications(filter) {
            const cards = document.querySelectorAll('.notification-card');
            const buttons = document.querySelectorAll('.filter-btn');
            
            // Mettre à jour les boutons
            buttons.forEach(btn => btn.classList.remove('active'));
            event.target.classList.add('active');
            
            // Filtrer les cartes
            cards.forEach(card => {
                const type = card.dataset.type;
                const isRead = card.dataset.read === 'true';
                
                if (filter === 'all') {
                    card.style.display = 'flex';
                } else if (filter === 'unread') {
                    card.style.display = !isRead ? 'flex' : 'none';
                } else {
                    card.style.display = type === filter ? 'flex' : 'none';
                }
            });
        }

        // Marquer toutes comme lues
        function markAllAsRead() {
            const unreadCards = document.querySelectorAll('.notification-card.unread');
            unreadCards.forEach(card => {
                card.classList.remove('unread');
                card.dataset.read = 'true';
                
                // Supprimer le bouton "Marquer comme lue"
                const markBtn = card.querySelector('.btn-mark-read');
                if (markBtn) markBtn.remove();
            });
            
            // Mettre à jour le compteur
            updateCounter();
            
            alert('✅ Toutes les notifications ont été marquées comme lues');
        }

        // Marquer une notification comme lue
        function markAsRead(id) {
            const card = document.querySelector(`[data-id="${id}"]`);
            if (card) {
                card.classList.remove('unread');
                card.dataset.read = 'true';
                
                // Supprimer le bouton
                const markBtn = card.querySelector('.btn-mark-read');
                if (markBtn) markBtn.remove();
                
                updateCounter();
            }
        }

        // Supprimer une notification
        function deleteNotification(id) {
            if (confirm('Êtes-vous sûr de vouloir supprimer cette notification ?')) {
                const card = document.querySelector(`[data-id="${id}"]`);
                if (card) {
                    card.style.transform = 'translateX(100%)';
                    card.style.opacity = '0';
                    
                    setTimeout(() => {
                        card.remove();
                        updateCounter();
                        checkEmpty();
                    }, 300);
                }
            }
        }

        // Supprimer toutes les notifications lues
        function deleteAllRead() {
            const readCards = document.querySelectorAll('.notification-card[data-read="true"]');
            
            if (readCards.length === 0) {
                alert('Aucune notification lue à supprimer');
                return;
            }
            
            if (confirm(`Êtes-vous sûr de vouloir supprimer ${readCards.length} notification(s) lue(s) ?`)) {
                readCards.forEach((card, index) => {
                    setTimeout(() => {
                        card.style.transform = 'translateX(100%)';
                        card.style.opacity = '0';
                        
                        setTimeout(() => {
                            card.remove();
                            if (index === readCards.length - 1) {
                                updateCounter();
                                checkEmpty();
                            }
                        }, 300);
                    }, index * 100);
                });
            }
        }

        // Mettre à jour le compteur
        function updateCounter() {
            const unreadCount = document.querySelectorAll('.notification-card.unread').length;
            const totalCount = document.querySelectorAll('.notification-card').length;
            const counterText = document.querySelector('.page-title-section p');
            
            if (counterText) {
                counterText.textContent = `${unreadCount} notification(s) non lue(s) sur ${totalCount} au total`;
            }
        }

        // Vérifier si vide
        function checkEmpty() {
            const list = document.getElementById('notificationsList');
            const cards = document.querySelectorAll('.notification-card');
            
            if (cards.length === 0) {
                list.innerHTML = `
                    <div class="empty-state">
                        <i class="fas fa-bell-slash"></i>
                        <h3>Aucune notification</h3>
                        <p>Vous avez supprimé toutes vos notifications</p>
                    </div>
                `;
            }
        }
    </script>
</body>
</html>