// ═══════════════════════════════════════════════════════════════
// SYSTÈME DE RECHERCHE COMPLET - CLIENT
// ═══════════════════════════════════════════════════════════════

/**
 * Fonction de recherche globale
 * Recherche dans les stations et redirige vers la page appropriée
 */
function searchStations(query) {
    const searchInput = document.getElementById('globalSearch');
    
    if (!query || query.trim().length === 0) {
        // Réinitialiser si la recherche est vide
        hideSearchResults();
        return;
    }
    
    query = query.toLowerCase().trim();
    
    // Afficher l'indicateur de chargement
    showSearchLoading();
    
    // Simuler un délai pour éviter trop de requêtes
    clearTimeout(window.searchTimeout);
    window.searchTimeout = setTimeout(() => {
        performSearch(query);
    }, 300);
}

/**
 * Effectuer la recherche
 */
function performSearch(query) {
    // Faire une requête AJAX pour chercher les stations
    fetch(`search.php?q=${encodeURIComponent(query)}`)
        .then(response => response.json())
        .then(data => {
            displaySearchResults(data, query);
        })
        .catch(error => {
            console.error('Erreur de recherche:', error);
            showSearchError();
        });
}

/**
 * Afficher les résultats de recherche
 */
function displaySearchResults(results, query) {
    hideSearchLoading();
    
    // Créer ou obtenir le conteneur de résultats
    let resultsContainer = document.getElementById('searchResults');
    
    if (!resultsContainer) {
        resultsContainer = document.createElement('div');
        resultsContainer.id = 'searchResults';
        resultsContainer.className = 'search-results-dropdown';
        
        const searchBar = document.querySelector('.search-bar');
        searchBar.appendChild(resultsContainer);
    }
    
    // Vider les résultats précédents
    resultsContainer.innerHTML = '';
    
    if (results.stations.length === 0 && results.carburants.length === 0) {
        resultsContainer.innerHTML = `
            <div class="search-no-results">
                <i class="fas fa-search"></i>
                <p>Aucun résultat pour "<strong>${escapeHtml(query)}</strong>"</p>
            </div>
        `;
        resultsContainer.style.display = 'block';
        return;
    }
    
    let html = '';
    
    // Afficher les stations trouvées
    if (results.stations.length > 0) {
        html += '<div class="search-section">';
        html += '<div class="search-section-title"><i class="fas fa-gas-pump"></i> Stations</div>';
        
        results.stations.slice(0, 5).forEach(station => {
            const highlightedName = highlightMatch(station.nom_station, query);
            const highlightedEntreprise = highlightMatch(station.nom_entreprise, query);
            
            html += `
                <a href="station_detail.php?id=${station.id_station}" class="search-result-item">
                    <div class="search-item-icon">
                        <i class="fas fa-gas-pump"></i>
                    </div>
                    <div class="search-item-content">
                        <div class="search-item-title">${highlightedName}</div>
                        <div class="search-item-subtitle">${highlightedEntreprise}</div>
                    </div>
                    ${station.note_moyenne > 0 ? `
                        <div class="search-item-rating">
                            <i class="fas fa-star"></i>
                            ${parseFloat(station.note_moyenne).toFixed(1)}
                        </div>
                    ` : ''}
                </a>
            `;
        });
        
        if (results.stations.length > 5) {
            html += `
                <a href="stations.php?search=${encodeURIComponent(query)}" class="search-view-all">
                    Voir tous les résultats (${results.stations.length}) →
                </a>
            `;
        }
        
        html += '</div>';
    }
    
    // Afficher les carburants trouvés
    if (results.carburants.length > 0) {
        html += '<div class="search-section">';
        html += '<div class="search-section-title"><i class="fas fa-oil-can"></i> Carburants</div>';
        
        results.carburants.slice(0, 3).forEach(carburant => {
            const highlightedName = highlightMatch(carburant.nom_carburant, query);
            
            html += `
                <a href="pages/carburants.php?carburant=${carburant.id_carburant}" class="search-result-item">
                    <div class="search-item-icon carburant">
                        <i class="fas fa-oil-can"></i>
                    </div>
                    <div class="search-item-content">
                        <div class="search-item-title">${highlightedName}</div>
                        <div class="search-item-subtitle">${carburant.type_carburant}</div>
                    </div>
                </a>
            `;
        });
        
        html += '</div>';
    }
    
    resultsContainer.innerHTML = html;
    resultsContainer.style.display = 'block';
}

/**
 * Surligner les correspondances dans le texte
 */
function highlightMatch(text, query) {
    if (!text) return '';
    
    const regex = new RegExp(`(${escapeRegex(query)})`, 'gi');
    return text.replace(regex, '<mark>$1</mark>');
}

/**
 * Échapper les caractères spéciaux pour regex
 */
function escapeRegex(string) {
    return string.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
}

/**
 * Échapper HTML
 */
function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

/**
 * Afficher l'indicateur de chargement
 */
function showSearchLoading() {
    let resultsContainer = document.getElementById('searchResults');
    
    if (!resultsContainer) {
        resultsContainer = document.createElement('div');
        resultsContainer.id = 'searchResults';
        resultsContainer.className = 'search-results-dropdown';
        
        const searchBar = document.querySelector('.search-bar');
        searchBar.appendChild(resultsContainer);
    }
    
    resultsContainer.innerHTML = `
        <div class="search-loading">
            <div class="search-spinner"></div>
            <p>Recherche en cours...</p>
        </div>
    `;
    resultsContainer.style.display = 'block';
}

/**
 * Masquer l'indicateur de chargement
 */
function hideSearchLoading() {
    const resultsContainer = document.getElementById('searchResults');
    if (resultsContainer) {
        const loading = resultsContainer.querySelector('.search-loading');
        if (loading) {
            loading.remove();
        }
    }
}

/**
 * Afficher une erreur de recherche
 */
function showSearchError() {
    const resultsContainer = document.getElementById('searchResults');
    
    if (resultsContainer) {
        resultsContainer.innerHTML = `
            <div class="search-error">
                <i class="fas fa-exclamation-triangle"></i>
                <p>Erreur lors de la recherche</p>
            </div>
        `;
        resultsContainer.style.display = 'block';
    }
}

/**
 * Masquer les résultats de recherche
 */
function hideSearchResults() {
    const resultsContainer = document.getElementById('searchResults');
    if (resultsContainer) {
        resultsContainer.style.display = 'none';
    }
}

// ═══════════════════════════════════════════════════════════════
// ÉVÉNEMENTS
// ═══════════════════════════════════════════════════════════════

document.addEventListener('DOMContentLoaded', () => {
    const searchInput = document.getElementById('globalSearch');
    
    if (searchInput) {
        // Fermer les résultats si on clique ailleurs
        document.addEventListener('click', (e) => {
            if (!e.target.closest('.search-bar')) {
                hideSearchResults();
            }
        });
        
        // Empêcher la fermeture si on clique dans les résultats
        searchInput.addEventListener('click', (e) => {
            e.stopPropagation();
        });
        
        // Navigation au clavier
        searchInput.addEventListener('keydown', (e) => {
            const resultsContainer = document.getElementById('searchResults');
            if (!resultsContainer || resultsContainer.style.display === 'none') return;
            
            const items = resultsContainer.querySelectorAll('.search-result-item');
            if (items.length === 0) return;
            
            let currentIndex = -1;
            items.forEach((item, index) => {
                if (item.classList.contains('active')) {
                    currentIndex = index;
                }
            });
            
            if (e.key === 'ArrowDown') {
                e.preventDefault();
                currentIndex = (currentIndex + 1) % items.length;
            } else if (e.key === 'ArrowUp') {
                e.preventDefault();
                currentIndex = currentIndex <= 0 ? items.length - 1 : currentIndex - 1;
            } else if (e.key === 'Enter' && currentIndex >= 0) {
                e.preventDefault();
                items[currentIndex].click();
                return;
            } else if (e.key === 'Escape') {
                hideSearchResults();
                searchInput.blur();
                return;
            } else {
                return;
            }
            
            // Retirer la classe active de tous les items
            items.forEach(item => item.classList.remove('active'));
            
            // Ajouter la classe active à l'item courant
            if (currentIndex >= 0) {
                items[currentIndex].classList.add('active');
                items[currentIndex].scrollIntoView({ block: 'nearest' });
            }
        });
    }
});

// Export pour utilisation globale
window.searchStations = searchStations;
window.hideSearchResults = hideSearchResults;
