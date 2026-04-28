// ===== THEME TOGGLE - MÊME QUE ADMIN =====
const themeToggle = document.getElementById('themeToggle');
const body = document.body;

// Charger le thème sauvegardé
const savedTheme = localStorage.getItem('theme');
if (savedTheme === 'dark') {
    body.classList.add('dark-mode');
}

// Toggle theme
if (themeToggle) {
    themeToggle.addEventListener('click', () => {
        body.classList.toggle('dark-mode');
        const isDark = body.classList.contains('dark-mode');
        localStorage.setItem('theme', isDark ? 'dark' : 'light');
    });
}

// ===== SEARCH FUNCTIONALITY =====
const globalSearch = document.getElementById('globalSearch');

if (globalSearch) {
    globalSearch.addEventListener('input', function(e) {
        const query = e.target.value.toLowerCase();
        console.log('Recherche:', query);
        // Implémenter la logique de recherche ici
    });
}

// ===== USER DROPDOWN =====
const userBtn = document.querySelector('.user-btn');
const userDropdown = document.querySelector('.user-dropdown');

if (userBtn && userDropdown) {
    // Le dropdown s'ouvre au hover (CSS)
    // Mais on peut ajouter un toggle au clic pour mobile
    userBtn.addEventListener('click', (e) => {
        e.stopPropagation();
        userDropdown.classList.toggle('show');
    });

    // Fermer au clic extérieur
    document.addEventListener('click', () => {
        userDropdown.classList.remove('show');
    });
}

// ===== MAP INITIALIZATION =====
let map;
let userMarker;

function initMap() {
    if (typeof L === 'undefined') {
        console.error('Leaflet non chargé');
        return;
    }

    const mapElement = document.getElementById('map');
    if (!mapElement) return;

    // Initialiser la carte
    map = L.map('map').setView([18.0735, -15.9582], 12); // Nouakchott

    // Tuiles OpenStreetMap
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '© OpenStreetMap contributors',
        maxZoom: 19
    }).addTo(map);

    // Ajouter les marqueurs des stations
    if (typeof stationsData !== 'undefined') {
        stationsData.forEach(station => {
            if (station.localisation) {
                const coords = station.localisation.split(',');
                if (coords.length === 2) {
                    const lat = parseFloat(coords[0].trim());
                    const lon = parseFloat(coords[1].trim());

                    if (!isNaN(lat) && !isNaN(lon)) {
                        // Icône personnalisée pour les stations
                        const stationIcon = L.divIcon({
                            html: '<i class="fas fa-gas-pump" style="color: #4A90E2; font-size: 24px;"></i>',
                            className: 'custom-marker',
                            iconSize: [30, 30],
                            iconAnchor: [15, 30]
                        });

                        const marker = L.marker([lat, lon], { icon: stationIcon }).addTo(map);

                        // Popup
                        marker.bindPopup(`
                            <div style="font-family: 'Segoe UI', sans-serif; min-width: 200px;">
                                <h3 style="margin: 0 0 8px 0; color: #4A90E2; font-size: 16px;">
                                    <i class="fas fa-gas-pump"></i> ${station.nom_station}
                                </h3>
                                <p style="margin: 5px 0; color: #718096; font-size: 14px;">
                                    <strong>${station.nom_entreprise || 'N/A'}</strong>
                                </p>
                                <a href="station_detail.php?id=${station.id_station}" 
                                   style="display: inline-block; margin-top: 8px; padding: 6px 12px; 
                                          background: linear-gradient(135deg, #4A90E2, #667EEA); 
                                          color: white; text-decoration: none; border-radius: 6px; 
                                          font-size: 13px; font-weight: 600;">
                                    Voir détails
                                </a>
                            </div>
                        `);
                    }
                }
            }
        });
    }
}

// Géolocalisation utilisateur
function locateUser() {
    if (!navigator.geolocation) {
        alert('La géolocalisation n\'est pas supportée par votre navigateur');
        return;
    }

    navigator.geolocation.getCurrentPosition(
        position => {
            const lat = position.coords.latitude;
            const lon = position.coords.longitude;

            // Centrer la carte
            map.setView([lat, lon], 15);

            // Supprimer l'ancien marqueur utilisateur
            if (userMarker) {
                map.removeLayer(userMarker);
            }

            // Icône personnalisée pour l'utilisateur
            const userIcon = L.divIcon({
                html: `<div style="
                    width: 20px; 
                    height: 20px; 
                    background: #F56565; 
                    border: 3px solid white; 
                    border-radius: 50%; 
                    box-shadow: 0 2px 10px rgba(0,0,0,0.3);
                "></div>`,
                className: '',
                iconSize: [20, 20],
                iconAnchor: [10, 10]
            });

            // Ajouter le marqueur utilisateur
            userMarker = L.marker([lat, lon], { icon: userIcon }).addTo(map);
            userMarker.bindPopup('<strong>Vous êtes ici</strong>').openPopup();

            // Trouver les stations les plus proches
            findNearestStations(lat, lon);
        },
        error => {
            console.error('Erreur de géolocalisation:', error);
            alert('Impossible de vous localiser');
        }
    );
}

// Trouver les stations les plus proches
function findNearestStations(userLat, userLon) {
    if (typeof stationsData === 'undefined') return;

    const stationsWithDistance = stationsData
        .map(station => {
            if (station.localisation) {
                const coords = station.localisation.split(',');
                if (coords.length === 2) {
                    const lat = parseFloat(coords[0].trim());
                    const lon = parseFloat(coords[1].trim());

                    if (!isNaN(lat) && !isNaN(lon)) {
                        const distance = calculateDistance(userLat, userLon, lat, lon);
                        return { ...station, distance };
                    }
                }
            }
            return null;
        })
        .filter(s => s !== null)
        .sort((a, b) => a.distance - b.distance)
        .slice(0, 5);

    console.log('Stations les plus proches:', stationsWithDistance);
}

// Calculer la distance entre deux points (Haversine)
function calculateDistance(lat1, lon1, lat2, lon2) {
    const R = 6371; // Rayon de la Terre en km
    const dLat = deg2rad(lat2 - lat1);
    const dLon = deg2rad(lon2 - lon1);

    const a = 
        Math.sin(dLat / 2) * Math.sin(dLat / 2) +
        Math.cos(deg2rad(lat1)) * Math.cos(deg2rad(lat2)) *
        Math.sin(dLon / 2) * Math.sin(dLon / 2);

    const c = 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
    const distance = R * c;

    return Math.round(distance * 100) / 100;
}

function deg2rad(deg) {
    return deg * (Math.PI / 180);
}

// ===== FAVORIS =====
function toggleFavoris(stationId) {
    // Récupérer les favoris du localStorage
    let favoris = JSON.parse(localStorage.getItem('favoris') || '[]');

    const index = favoris.indexOf(stationId);
    if (index > -1) {
        // Retirer des favoris
        favoris.splice(index, 1);
        console.log('Station retirée des favoris');
    } else {
        // Ajouter aux favoris
        favoris.push(stationId);
        console.log('Station ajoutée aux favoris');
    }

    // Sauvegarder
    localStorage.setItem('favoris', JSON.stringify(favoris));

    // Mettre à jour le compteur
    updateFavorisCount();

    return favoris.includes(stationId);
}

function updateFavorisCount() {
    const favoris = JSON.parse(localStorage.getItem('favoris') || '[]');
    const countElement = document.getElementById('favoris-count');
    if (countElement) {
        countElement.textContent = favoris.length;
    }
}

// ===== SMOOTH SCROLL =====
document.querySelectorAll('a[href^="#"]').forEach(anchor => {
    anchor.addEventListener('click', function (e) {
        e.preventDefault();
        const target = document.querySelector(this.getAttribute('href'));
        if (target) {
            target.scrollIntoView({
                behavior: 'smooth',
                block: 'start'
            });
        }
    });
});

// ===== ANIMATION ON SCROLL =====
function animateOnScroll() {
    const elements = document.querySelectorAll('.stat-card, .widget, .map-section');

    const observer = new IntersectionObserver(entries => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.style.opacity = '1';
                entry.target.style.transform = 'translateY(0)';
            }
        });
    }, {
        threshold: 0.1
    });

    elements.forEach(el => {
        el.style.opacity = '0';
        el.style.transform = 'translateY(20px)';
        el.style.transition = 'opacity 0.6s ease, transform 0.6s ease';
        observer.observe(el);
    });
}

// ===== INITIALIZATION =====
document.addEventListener('DOMContentLoaded', () => {
    // Initialiser la carte
    initMap();

    // Mettre à jour le compteur de favoris
    updateFavorisCount();

    // Animations
    animateOnScroll();

    console.log('Client app initialized');
});

// ===== NOTIFICATIONS =====
function showNotification(message, type = 'info') {
    // Créer l'élément notification
    const notification = document.createElement('div');
    notification.className = `notification notification-${type}`;
    notification.innerHTML = `
        <i class="fas fa-${type === 'success' ? 'check-circle' : 'info-circle'}"></i>
        <span>${message}</span>
    `;

    // Styles inline
    notification.style.cssText = `
        position: fixed;
        top: 100px;
        right: 30px;
        background: white;
        padding: 15px 20px;
        border-radius: 10px;
        box-shadow: 0 10px 25px rgba(0,0,0,0.1);
        display: flex;
        align-items: center;
        gap: 10px;
        z-index: 9999;
        animation: slideInRight 0.3s ease;
    `;

    document.body.appendChild(notification);

    // Retirer après 3 secondes
    setTimeout(() => {
        notification.style.animation = 'slideOutRight 0.3s ease';
        setTimeout(() => notification.remove(), 300);
    }, 3000);
}

// Export functions pour utilisation globale
window.locateUser = locateUser;
window.toggleFavoris = toggleFavoris;
window.showNotification = showNotification;
