/**
 * CARTE AMÉLIORÉE AVEC LOCALISATION CLIENT
 * Fichier : client/assets/js/map_enhanced.js
 * Version : 2.0
 */

console.log('🗺️ Initialisation de la carte améliorée...');

// Configuration
const MAP_CONFIG = {
    center: [18.0735, -15.9582], // Nouakchott
    defaultZoom: 12,
    locateZoom: 15,
    tileLayer: 'https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png',
    attribution: '© OpenStreetMap contributors'
};

// Vérifier que Leaflet est chargé
if (typeof L === 'undefined') {
    console.error('❌ Leaflet non chargé !');
    document.getElementById('map').innerHTML = `
        <div style="padding: 50px; text-align: center; color: #E53E3E;">
            <i class="fas fa-exclamation-triangle" style="font-size: 48px; margin-bottom: 15px;"></i>
            <p style="font-size: 18px;">Erreur de chargement de la carte</p>
        </div>
    `;
} else {
    console.log('✅ Leaflet chargé');
    console.log('📍 Nombre de stations:', window.stationsData ? window.stationsData.length : 0);
    
    try {
        // Créer la carte
        const map = L.map('map').setView(MAP_CONFIG.center, MAP_CONFIG.defaultZoom);
        console.log('✅ Carte initialisée');
        
        // Ajouter les tuiles
        L.tileLayer(MAP_CONFIG.tileLayer, {
            attribution: MAP_CONFIG.attribution,
            maxZoom: 19
        }).addTo(map);
        console.log('✅ Tuiles ajoutées');
        
        // Variables globales
        let userMarker = null;
        let userCircle = null;
        const stationMarkers = [];
        
        // Icône station
        const stationIcon = L.divIcon({
            className: 'custom-station-marker',
            html: `
                <div style="
                    background: linear-gradient(135deg, #4A90E2, #667EEA);
                    color: white;
                    width: 40px;
                    height: 40px;
                    border-radius: 50%;
                    display: flex;
                    align-items: center;
                    justify-content: center;
                    border: 3px solid white;
                    box-shadow: 0 3px 10px rgba(0,0,0,0.3);
                    cursor: pointer;
                    transition: transform 0.2s;
                ">
                    <i class="fas fa-gas-pump" style="font-size: 18px;"></i>
                </div>
            `,
            iconSize: [40, 40],
            iconAnchor: [20, 20]
        });
        
        // Icône utilisateur
        const userIcon = L.divIcon({
            className: 'custom-user-marker',
            html: `
                <div style="
                    background: linear-gradient(135deg, #48BB78, #38A169);
                    color: white;
                    width: 45px;
                    height: 45px;
                    border-radius: 50%;
                    display: flex;
                    align-items: center;
                    justify-content: center;
                    border: 4px solid white;
                    box-shadow: 0 4px 15px rgba(72,187,120,0.6);
                    animation: userPulse 2s infinite;
                ">
                    <i class="fas fa-user" style="font-size: 20px;"></i>
                </div>
            `,
            iconSize: [45, 45],
            iconAnchor: [22.5, 22.5]
        });
        
        // Ajouter styles CSS
        const style = document.createElement('style');
        style.textContent = `
            @keyframes userPulse {
                0%, 100% {
                    transform: scale(1);
                    box-shadow: 0 4px 15px rgba(72,187,120,0.6);
                }
                50% {
                    transform: scale(1.1);
                    box-shadow: 0 6px 20px rgba(72,187,120,0.8);
                }
            }
            .custom-station-marker:hover > div {
                transform: scale(1.15);
            }
            .distance-badge {
                background: linear-gradient(135deg, #667eea, #764ba2);
                color: white;
                padding: 4px 10px;
                border-radius: 12px;
                font-size: 12px;
                font-weight: 600;
                display: inline-block;
                margin-top: 5px;
            }
            @keyframes slideInRight {
                from { transform: translateX(400px); opacity: 0; }
                to { transform: translateX(0); opacity: 1; }
            }
            @keyframes slideOutRight {
                from { transform: translateX(0); opacity: 1; }
                to { transform: translateX(400px); opacity: 0; }
            }
        `;
        document.head.appendChild(style);
        
        // Fonction calcul de distance
        function calculateDistance(lat1, lon1, lat2, lon2) {
            const R = 6371;
            const dLat = (lat2 - lat1) * Math.PI / 180;
            const dLon = (lon2 - lon1) * Math.PI / 180;
            const a = Math.sin(dLat/2) * Math.sin(dLat/2) +
                     Math.cos(lat1 * Math.PI / 180) * Math.cos(lat2 * Math.PI / 180) *
                     Math.sin(dLon/2) * Math.sin(dLon/2);
            const c = 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1-a));
            return R * c;
        }
        
        // Ajouter marqueurs stations
        if (window.stationsData && Array.isArray(window.stationsData)) {
            let markersAdded = 0;
            
            window.stationsData.forEach((station) => {
                if (station.localisation) {
                    const coords = station.localisation.split(',');
                    
                    if (coords.length === 2) {
                        const lat = parseFloat(coords[0].trim());
                        const lon = parseFloat(coords[1].trim());
                        
                        if (!isNaN(lat) && !isNaN(lon)) {
                            const marker = L.marker([lat, lon], { icon: stationIcon }).addTo(map);
                            
                            const popupContent = `
                                <div style="font-family: 'Inter', sans-serif; min-width: 220px;">
                                    <h3 style="margin: 0 0 10px 0; color: #4A90E2; font-size: 16px;">
                                        <i class="fas fa-gas-pump"></i> ${station.nom_station}
                                    </h3>
                                    <p style="margin: 5px 0; color: #718096; font-size: 13px;">
                                        <strong><i class="fas fa-building"></i> ${station.nom_entreprise || 'N/A'}</strong>
                                    </p>
                                    ${station.note_moyenne > 0 ? 
                                        `<p style="color: #F59E0B; font-weight: 600; margin: 8px 0;">
                                            <i class="fas fa-star"></i> ${parseFloat(station.note_moyenne).toFixed(1)} 
                                            <span style="color: #94A3B8;">(${station.nb_avis} avis)</span>
                                        </p>` : 
                                        '<p style="color: #A0AEC0;">Pas encore d\'avis</p>'
                                    }
                                    <div id="distance-${station.id_station}"></div>
                                    <a href="station_detail.php?id=${station.id_station}" 
                                       style="display: inline-block; margin-top: 10px; padding: 8px 16px; 
                                              background: linear-gradient(135deg, #4A90E2, #667EEA); 
                                              color: white; text-decoration: none; border-radius: 8px; font-size: 13px;">
                                        <i class="fas fa-info-circle"></i> Voir détails
                                    </a>
                                </div>
                            `;
                            
                            marker.bindPopup(popupContent);
                            stationMarkers.push({ marker, station, lat, lon });
                            markersAdded++;
                        }
                    }
                }
            });
            
            console.log(`✅ ${markersAdded} marqueurs ajoutés`);
        }
        
        // Mettre à jour les distances
        function updateDistances(userLat, userLon) {
            stationMarkers.forEach(({station, lat, lon}) => {
                const distance = calculateDistance(userLat, userLon, lat, lon);
                const distanceElement = document.getElementById(`distance-${station.id_station}`);
                if (distanceElement) {
                    distanceElement.innerHTML = `
                        <span class="distance-badge">
                            <i class="fas fa-route"></i> ${distance.toFixed(1)} km
                        </span>
                    `;
                }
            });
        }
        
        // Fonction de localisation
        window.locateMe = function() {
            console.log('📍 Demande de localisation...');
            
            const btnLocate = document.querySelector('.btn-locate');
            if (btnLocate) {
                btnLocate.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Localisation...';
                btnLocate.disabled = true;
            }
            
            if ("geolocation" in navigator) {
                navigator.geolocation.getCurrentPosition(
                    function(position) {
                        const lat = position.coords.latitude;
                        const lon = position.coords.longitude;
                        const accuracy = position.coords.accuracy;
                        
                        console.log('✅ Position:', lat, lon, '- Précision: ±' + Math.round(accuracy) + 'm');
                        
                        map.setView([lat, lon], MAP_CONFIG.locateZoom);
                        
                        if (userMarker) map.removeLayer(userMarker);
                        if (userCircle) map.removeLayer(userCircle);
                        
                        userCircle = L.circle([lat, lon], {
                            color: '#48BB78',
                            fillColor: '#48BB78',
                            fillOpacity: 0.15,
                            radius: accuracy
                        }).addTo(map);
                        
                        userMarker = L.marker([lat, lon], { icon: userIcon }).addTo(map);
                        userMarker.bindPopup(`
                            <div style="text-align: center; font-family: 'Inter', sans-serif;">
                                <h3 style="margin: 0 0 8px 0; color: #48BB78; font-size: 16px;">
                                    <i class="fas fa-map-marker-alt"></i> Vous êtes ici !
                                </h3>
                                <p style="margin: 5px 0; color: #718096; font-size: 12px;">
                                    Précision : ±${Math.round(accuracy)}m
                                </p>
                                <p style="margin: 8px 0; color: #4A90E2; font-size: 12px;">
                                    ${lat.toFixed(6)}, ${lon.toFixed(6)}
                                </p>
                            </div>
                        `).openPopup();
                        
                        updateDistances(lat, lon);
                        
                        const nearbyStations = stationMarkers
                            .map(({station, lat: sLat, lon: sLon}) => ({
                                station,
                                distance: calculateDistance(lat, lon, sLat, sLon)
                            }))
                            .sort((a, b) => a.distance - b.distance)
                            .slice(0, 3);
                        
                        if (nearbyStations.length > 0) {
                            console.log('🏆 Stations les plus proches:');
                            nearbyStations.forEach(({station, distance}, index) => {
                                console.log(`  ${index + 1}. ${station.nom_station}: ${distance.toFixed(2)} km`);
                            });
                            
                            const notif = document.createElement('div');
                            notif.style.cssText = `
                                position: fixed; bottom: 30px; right: 30px;
                                background: linear-gradient(135deg, #48BB78, #38A169);
                                color: white; padding: 20px 30px; border-radius: 12px;
                                box-shadow: 0 10px 30px rgba(72,187,120,0.4);
                                z-index: 10000; max-width: 350px;
                                animation: slideInRight 0.5s;
                            `;
                            notif.innerHTML = `
                                <h4 style="margin: 0 0 10px 0; font-size: 16px;">
                                    <i class="fas fa-check-circle"></i> Position détectée !
                                </h4>
                                <p style="margin: 0 0 10px 0; font-size: 14px;">
                                    Station la plus proche :
                                </p>
                                <p style="margin: 0; font-size: 15px; font-weight: 600;">
                                    ${nearbyStations[0].station.nom_station}
                                    <br>
                                    <span style="font-size: 13px; opacity: 0.9;">
                                        <i class="fas fa-route"></i> ${nearbyStations[0].distance.toFixed(1)} km
                                    </span>
                                </p>
                            `;
                            document.body.appendChild(notif);
                            setTimeout(() => {
                                notif.style.animation = 'slideOutRight 0.5s';
                                setTimeout(() => notif.remove(), 500);
                            }, 5000);
                        }
                        
                        if (btnLocate) {
                            btnLocate.innerHTML = '<i class="fas fa-check"></i> Localisé';
                            setTimeout(() => {
                                btnLocate.innerHTML = '<i class="fas fa-location-arrow"></i> Me localiser';
                                btnLocate.disabled = false;
                            }, 2000);
                        }
                    },
                    function(error) {
                        console.error('❌ Erreur de localisation:', error);
                        
                        let errorMsg = '';
                        switch(error.code) {
                            case error.PERMISSION_DENIED:
                                errorMsg = "Vous avez refusé l'accès à votre position.";
                                break;
                            case error.POSITION_UNAVAILABLE:
                                errorMsg = "Position indisponible.";
                                break;
                            case error.TIMEOUT:
                                errorMsg = "La demande a expiré.";
                                break;
                            default:
                                errorMsg = "Erreur inconnue.";
                        }
                        
                        alert('❌ Localisation impossible\n\n' + errorMsg);
                        
                        if (btnLocate) {
                            btnLocate.innerHTML = '<i class="fas fa-location-arrow"></i> Me localiser';
                            btnLocate.disabled = false;
                        }
                    },
                    {
                        enableHighAccuracy: true,
                        timeout: 10000,
                        maximumAge: 0
                    }
                );
            } else {
                alert('❌ Votre navigateur ne supporte pas la géolocalisation');
                if (btnLocate) {
                    btnLocate.innerHTML = '<i class="fas fa-location-arrow"></i> Me localiser';
                    btnLocate.disabled = false;
                }
            }
        };
        
        console.log('✅ Carte prête ! Cliquez sur "Me localiser".');
        
    } catch (error) {
        console.error('❌ Erreur lors de l\'initialisation:', error);
    }
}

// Gestion des favoris
try {
    const favoris = JSON.parse(localStorage.getItem('favoris') || '[]');
    const favCountElement = document.getElementById('favorisCount');
    if (favCountElement) {
        favCountElement.textContent = favoris.length;
    }
} catch (e) {
    console.error('Erreur favoris:', e);
}