<?php
session_start();

// Vérification de l'authentification et du rôle client
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'client') {
    header('Location: ../login.php');
    exit();
}

// Inclusion des fichiers de configuration
require_once __DIR__ . '/../config/database.php';

// Récupérer les informations du client pour le header
$client = null;
if (isset($_SESSION['user_id'])) {
    try {
        $stmt = $pdo->prepare("SELECT prenom, nom, email FROM utilisateur WHERE id_user = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $client = $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        // En cas d'erreur, définir des valeurs par défaut
        $client = ['prenom' => 'Client', 'nom' => '', 'email' => ''];
    }
}

// Si pas de client trouvé, valeurs par défaut
if (!$client) {
    $client = ['prenom' => 'Client', 'nom' => '', 'email' => ''];
}

// Configuration des flux RSS
$rss_feeds = [
    [
        'name' => 'Reuters Energy',
        'url' => 'https://www.reutersagency.com/feed/?taxonomy=best-topics&post_type=best',
        'category' => 'Énergie'
    ],
    [
        'name' => 'Oil Price',
        'url' => 'https://oilprice.com/rss/main',
        'category' => 'Pétrole'
    ],
    [
        'name' => 'Bloomberg Energy',
        'url' => 'https://feeds.bloomberg.com/energy/news.rss',
        'category' => 'Marchés'
    ]
];

// Fonction pour parser un flux RSS
function parseRSSFeed($url, $limit = 5) {
    try {
        $context = stream_context_create([
            'http' => [
                'user_agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36',
                'timeout' => 10
            ],
            'ssl' => [
                'verify_peer' => false,
                'verify_peer_name' => false
            ]
        ]);
        
        libxml_use_internal_errors(true);
        
        // Charger le contenu avec le contexte
        $xmlContent = @file_get_contents($url, false, $context);
        
        if ($xmlContent === false) {
            return ['error' => 'Impossible de charger le flux RSS'];
        }
        
        // Parser le XML
        $rss = @simplexml_load_string($xmlContent, 'SimpleXMLElement', LIBXML_NOCDATA);
        
        if ($rss === false) {
            return ['error' => 'Impossible de charger le flux RSS'];
        }
        
        $articles = [];
        $count = 0;
        
        if (isset($rss->channel->item)) {
            foreach ($rss->channel->item as $item) {
                if ($count >= $limit) break;
                
                $articles[] = [
                    'title' => (string)$item->title,
                    'link' => (string)$item->link,
                    'description' => strip_tags((string)$item->description),
                    'pubDate' => (string)$item->pubDate,
                    'category' => isset($item->category) ? (string)$item->category : 'Actualité'
                ];
                
                $count++;
            }
        } elseif (isset($rss->entry)) {
            foreach ($rss->entry as $entry) {
                if ($count >= $limit) break;
                
                $articles[] = [
                    'title' => (string)$entry->title,
                    'link' => (string)$entry->link['href'],
                    'description' => strip_tags((string)$entry->summary),
                    'pubDate' => (string)$entry->updated,
                    'category' => 'Actualité'
                ];
                
                $count++;
            }
        }
        
        return ['articles' => $articles];
        
    } catch (Exception $e) {
        return ['error' => 'Erreur lors de la lecture du flux : ' . $e->getMessage()];
    }
}

// Fonction pour formater la date
function formatDate($dateString) {
    try {
        $date = new DateTime($dateString);
        $now = new DateTime();
        $diff = $now->diff($date);
        
        if ($diff->days == 0) {
            if ($diff->h == 0) {
                return "Il y a " . $diff->i . " minute(s)";
            }
            return "Il y a " . $diff->h . " heure(s)";
        } elseif ($diff->days == 1) {
            return "Hier";
        } elseif ($diff->days < 7) {
            return "Il y a " . $diff->days . " jour(s)";
        }
        
        return $date->format('d/m/Y à H:i');
    } catch (Exception $e) {
        return $dateString;
    }
}

// Récupérer tous les articles
$all_articles = [];
foreach ($rss_feeds as $feed) {
    $result = parseRSSFeed($feed['url'], 5);
    if (isset($result['articles'])) {
        foreach ($result['articles'] as $article) {
            $article['source'] = $feed['name'];
            $article['source_category'] = $feed['category'];
            $all_articles[] = $article;
        }
    }
}

// Trier par date
usort($all_articles, function($a, $b) {
    return strtotime($b['pubDate']) - strtotime($a['pubDate']);
});

// Limiter à 20 articles
$all_articles = array_slice($all_articles, 0, 20);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Actualités Pétrole & Énergie - MaStation</title>
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    
    <!-- Client Styles -->
    <link rel="stylesheet" href="assets/css/client_style.css">
    
    <style>
        /* Styles additionnels pour la page RSS */
        .rss-header {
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
        
        .rss-header-content h1 {
            color: var(--text-primary);
            font-size: 28px;
            margin-bottom: 8px;
            display: flex;
            align-items: center;
            gap: 12px;
        }
        
        .rss-header-content p {
            color: var(--text-secondary);
            font-size: 14px;
        }
        
        .rss-actions {
            display: flex;
            gap: 10px;
        }
        
        .btn-refresh {
            padding: 10px 20px;
            background: linear-gradient(135deg, #4A90E2, #667EEA);
            color: white;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 8px;
            transition: transform 0.3s;
        }
        
        .btn-refresh:hover {
            transform: translateY(-2px);
        }
        
        .refresh-info {
            background: var(--card-bg);
            border-left: 4px solid #4A90E2;
            padding: 15px 20px;
            border-radius: 8px;
            margin-bottom: 30px;
            display: flex;
            align-items: center;
            gap: 10px;
            color: var(--text-secondary);
        }
        
        .filters-section {
            background: var(--card-bg);
            padding: 20px;
            border-radius: 12px;
            margin-bottom: 30px;
            box-shadow: var(--shadow);
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            align-items: center;
        }
        
        .filter-label {
            font-weight: 600;
            color: var(--text-secondary);
            margin-right: 10px;
        }
        
        .filter-btn {
            padding: 8px 16px;
            border: 2px solid rgba(102, 126, 234, 0.2);
            background: var(--card-bg);
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.3s;
            font-size: 14px;
            color: var(--text-primary);
            font-weight: 500;
        }
        
        .filter-btn:hover {
            border-color: #667eea;
            color: #667eea;
        }
        
        .filter-btn.active {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            border-color: #667eea;
        }
        
        .articles-container {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            gap: 25px;
        }
        
        .article-card {
            background: var(--card-bg);
            border-radius: 12px;
            padding: 25px;
            box-shadow: var(--shadow);
            transition: all 0.3s;
            cursor: pointer;
            border: 1px solid rgba(102, 126, 234, 0.1);
        }
        
        .article-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 16px rgba(0,0,0,0.15);
        }
        
        .article-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 15px;
            gap: 10px;
        }
        
        .article-badge {
            display: inline-block;
            padding: 5px 12px;
            border-radius: 6px;
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
        }
        
        .badge-petrole {
            background: #fef3c7;
            color: #92400e;
        }
        
        body.dark-mode .badge-petrole {
            background: #78350f;
            color: #fef3c7;
        }
        
        .badge-energie {
            background: #d1fae5;
            color: #065f46;
        }
        
        body.dark-mode .badge-energie {
            background: #065f46;
            color: #d1fae5;
        }
        
        .badge-marches {
            background: #dbeafe;
            color: #1e40af;
        }
        
        body.dark-mode .badge-marches {
            background: #1e3a8a;
            color: #dbeafe;
        }
        
        .article-source {
            font-size: 12px;
            color: var(--text-secondary);
            font-weight: 500;
        }
        
        .article-title {
            font-size: 18px;
            font-weight: 600;
            color: var(--text-primary);
            margin-bottom: 12px;
            line-height: 1.4;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }
        
        .article-description {
            color: var(--text-secondary);
            font-size: 14px;
            line-height: 1.6;
            margin-bottom: 15px;
            display: -webkit-box;
            -webkit-line-clamp: 3;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }
        
        .article-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding-top: 15px;
            border-top: 1px solid rgba(102, 126, 234, 0.1);
        }
        
        .article-date {
            font-size: 13px;
            color: var(--text-secondary);
            display: flex;
            align-items: center;
            gap: 5px;
        }
        
        .article-link {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            color: #4A90E2;
            text-decoration: none;
            font-size: 14px;
            font-weight: 500;
            transition: gap 0.3s;
        }
        
        .article-link:hover {
            gap: 8px;
        }
        
        .empty-state {
            text-align: center;
            padding: 60px 20px;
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
        
        @media (max-width: 768px) {
            .articles-container {
                grid-template-columns: 1fr;
            }
            
            .rss-header {
                flex-direction: column;
                align-items: flex-start;
            }
            
            .filters-section {
                flex-direction: column;
                align-items: stretch;
            }
            
            .filter-btn {
                width: 100%;
                text-align: center;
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
            <!-- Page Header -->
            <div class="rss-header">
                <div class="rss-header-content">
                    <h1>
                        <i class="fas fa-newspaper"></i>
                        Actualités Pétrole & Énergie
                    </h1>
                    <p>Informations en temps réel sur les marchés énergétiques</p>
                </div>
                <div class="rss-actions">
                    <button class="btn-refresh" onclick="location.reload()">
                        <i class="fas fa-sync-alt"></i>
                        Actualiser
                    </button>
                </div>
            </div>

            <!-- Refresh Info -->
            <div class="refresh-info">
                <i class="fas fa-info-circle"></i>
                <span>Les actualités sont mises à jour automatiquement toutes les 5 minutes</span>
            </div>

            <!-- Filters -->
            <div class="filters-section">
                <span class="filter-label">Filtrer par :</span>
                <button class="filter-btn active" onclick="filterArticles('all')" data-category="all">
                    <i class="fas fa-globe"></i> Tous
                </button>
                <button class="filter-btn" onclick="filterArticles('Pétrole')" data-category="Pétrole">
                    <i class="fas fa-oil-can"></i> Pétrole
                </button>
                <button class="filter-btn" onclick="filterArticles('Énergie')" data-category="Énergie">
                    <i class="fas fa-bolt"></i> Énergie
                </button>
                <button class="filter-btn" onclick="filterArticles('Marchés')" data-category="Marchés">
                    <i class="fas fa-chart-line"></i> Marchés
                </button>
            </div>

            <!-- Articles Grid -->
            <div class="articles-container" id="articlesContainer">
                <?php if (empty($all_articles)): ?>
                    <div class="empty-state" style="grid-column: 1/-1;">
                        <i class="fas fa-newspaper"></i>
                        <h3>Aucune actualité disponible</h3>
                        <p>Les flux RSS sont temporairement indisponibles. Veuillez réessayer dans quelques instants.</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($all_articles as $article): ?>
                        <div class="article-card" data-category="<?= htmlspecialchars($article['source_category']) ?>">
                            <div class="article-header">
                                <span class="article-badge badge-<?= strtolower($article['source_category']) ?>">
                                    <?= htmlspecialchars($article['source_category']) ?>
                                </span>
                                <span class="article-source">
                                    <i class="fas fa-rss"></i> <?= htmlspecialchars($article['source']) ?>
                                </span>
                            </div>
                            
                            <h3 class="article-title">
                                <?= htmlspecialchars($article['title']) ?>
                            </h3>
                            
                            <p class="article-description">
                                <?= htmlspecialchars(substr($article['description'], 0, 200)) ?>...
                            </p>
                            
                            <div class="article-footer">
                                <span class="article-date">
                                    <i class="fas fa-clock"></i>
                                    <?= formatDate($article['pubDate']) ?>
                                </span>
                                <a href="<?= htmlspecialchars($article['link']) ?>" 
                                   target="_blank" 
                                   rel="noopener noreferrer" 
                                   class="article-link">
                                    Lire l'article
                                    <i class="fas fa-external-link-alt"></i>
                                </a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <!-- Footer -->
    <?php include 'includes/footer.php'; ?>

    <!-- Client App JS -->
    <script src="assets/js/client_app.js"></script>
    
    <!-- RSS Scripts -->
    <script>
        // Filter Articles
        function filterArticles(category) {
            const articles = document.querySelectorAll('.article-card');
            const buttons = document.querySelectorAll('.filter-btn');
            
            // Update active button
            buttons.forEach(btn => btn.classList.remove('active'));
            event.target.classList.add('active');
            
            // Filter articles
            articles.forEach(article => {
                const articleCategory = article.dataset.category;
                
                if (category === 'all' || articleCategory === category) {
                    article.style.display = 'block';
                } else {
                    article.style.display = 'none';
                }
            });
            
            console.log('Filtre appliqué:', category);
            console.log('Articles visibles:', document.querySelectorAll('.article-card[style="display: block;"]').length);
        }

        // Auto-refresh every 5 minutes
        setInterval(function() {
            location.reload();
        }, 5 * 60 * 1000);
    </script>
</body>
</html>