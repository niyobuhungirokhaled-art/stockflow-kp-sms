import React, { useEffect, useRef } from 'react';
import './ShopLocationPage.css';

export default function ShopLocationPage({ shopInfo, onClose, currentLang = "Swahili" }) {
  const mapRef = useRef(null);
  const mapInstanceRef = useRef(null);

  useEffect(() => {
    if (!shopInfo?.latitude || !shopInfo?.longitude) return;

    // Load Leaflet CSS
    if (!document.getElementById('leaflet-css')) {
      const link = document.createElement('link');
      link.id = 'leaflet-css';
      link.rel = 'stylesheet';
      link.href = 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.css';
      document.head.appendChild(link);
    }

    // Load Leaflet JS
    if (!document.getElementById('leaflet-js')) {
      const script = document.createElement('script');
      script.id = 'leaflet-js';
      script.src = 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.js';
      script.onload = () => initMap();
      document.head.appendChild(script);
    } else if (window.L) {
      initMap();
    }

    function initMap() {
      if (mapRef.current && !mapInstanceRef.current) {
        const L = window.L;
        const shopLat = parseFloat(shopInfo.latitude);
        const shopLon = parseFloat(shopInfo.longitude);

        const map = L.map(mapRef.current).setView([shopLat, shopLon], 16);
        mapInstanceRef.current = map;

        // Premium CartoDB Positron TileLayer
        L.tileLayer('https://{s}.basemaps.cartocdn.com/light_all/{z}/{x}/{y}{r}.png', {
          attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors &copy; <a href="https://carto.com/attributions">CARTO</a>',
          subdomains: 'abcd',
          maxZoom: 20
        }).addTo(map);

        // Create a premium custom marker
        const customIcon = L.divIcon({
          className: 'premium-shop-marker',
          html: `
            <div class="marker-pin"></div>
            <div class="marker-pulse"></div>
          `,
          iconSize: [40, 40],
          iconAnchor: [20, 20],
          popupAnchor: [0, -15]
        });

        L.marker([shopLat, shopLon], { icon: customIcon }).addTo(map)
          .bindPopup(`<b>${shopInfo.name || 'Duka'}</b><br/>${shopInfo.address || 'Tanzania'}`)
          .openPopup();
      }
    }

    return () => {
      if (mapInstanceRef.current) {
        mapInstanceRef.current.remove();
        mapInstanceRef.current = null;
      }
    };
  }, [shopInfo]);

  if (!shopInfo || !shopInfo.latitude || !shopInfo.longitude) {
    return (
      <div className="location-page-overlay animate-fade-in">
        <div className="location-page-error animate-scale-in">
          <button className="back-btn" onClick={onClose}><i className="fas fa-arrow-left"></i></button>
          <h2>{currentLang === 'English' ? 'Location Not Set' : 'Eneo halijawekwa'}</h2>
          <p>{currentLang === 'English' ? 'The shop has not set their coordinates on the map.' : 'Duka halijaweka kuratibu zake (coordinates) kwenye ramani.'}</p>
        </div>
      </div>
    );
  }

  const handleOpenGoogleMaps = () => {
    const shopLat = shopInfo.latitude;
    const shopLon = shopInfo.longitude;
    // Use the 'dir' endpoint to automatically calculate the path/directions to the destination using Native GPS via Google Maps App
    const url = `https://www.google.com/maps/dir/?api=1&destination=${shopLat},${shopLon}`;
    window.open(url, '_blank');
  };

  return (
    <div className="location-page-overlay animate-fade-in">
      <div className="location-page-content animate-scale-in">
        <div className="location-page-header">
          <button className="back-btn" onClick={onClose}>
            <i className="fas fa-arrow-left"></i> {currentLang === 'English' ? 'Back' : 'Rudi'}
          </button>
          <h2>{currentLang === 'English' ? 'Shop Location' : 'Eneo la Duka'}</h2>
        </div>

        <div className="location-page-body">
          <div className="map-full-container" ref={mapRef}>
            {/* Leaflet map injects here */}
          </div>

          <div className="location-page-footer">
            <div className="shop-address">
              <i className="fas fa-map-marker-alt"></i>
              <span>{shopInfo.address || shopInfo.location || 'Tanzania'}</span>
            </div>
            
            <div className="ride-hailing-buttons">
               <button type="button" onClick={handleOpenGoogleMaps} className="btn-ride-app btn-google-maps" style={{ width: '100%' }}>
                 <i className="fas fa-directions"></i>
                 <span>{currentLang === 'English' ? 'Get Directions (Google Maps)' : 'Pata Njia (Google Maps)'}</span>
               </button>
            </div>
          </div>
        </div>
      </div>
    </div>
  );
}
