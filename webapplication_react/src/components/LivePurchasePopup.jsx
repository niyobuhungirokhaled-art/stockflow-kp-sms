import React, { useState, useEffect } from 'react';
import { apiService, STORAGE_BASE_URL } from '../services/apiService';
import './LivePurchasePopup.css';

const CITIES = ["Dar es Salaam", "Mwanza", "Arusha", "Dodoma", "Zanzibar", "Mbeya", "Morogoro"];
const NAMES = ["Fatma", "John", "Asha", "Emmanuel", "Neema", "Juma", "Grace", "Said"];

export default function LivePurchasePopup() {
  const [currentPopup, setCurrentPopup] = useState(null);
  const [products, setProducts] = useState([]);

  useEffect(() => {
    // Fetch products to use for simulated popups
    apiService.getExploreProducts().then(res => {
      if (res.status === 'success' && res.data) {
        const prodList = Array.isArray(res.data) ? res.data : (res.data.data || []);
        setProducts(prodList);
      }
    }).catch(e => console.warn("Live popup fetch error", e));
  }, []);

  useEffect(() => {
    if (products.length === 0) return;

    const showRandomPopup = () => {
      const randomProduct = products[Math.floor(Math.random() * products.length)];
      const randomCity = CITIES[Math.floor(Math.random() * CITIES.length)];
      const randomName = NAMES[Math.floor(Math.random() * NAMES.length)];
      const minutesAgo = Math.floor(Math.random() * 59) + 1;

      setCurrentPopup({
        name: randomName,
        city: randomCity,
        productName: randomProduct.name,
        image: randomProduct.images?.[0] ? `${STORAGE_BASE_URL}/${randomProduct.images[0].image_path}` : "https://images.unsplash.com/photo-1542838132-92c53300491e?auto=format&fit=crop&q=80&w=100",
        time: `${minutesAgo} min ago`
      });

      // Hide popup after 5 seconds
      setTimeout(() => setCurrentPopup(null), 5000);
    };

    // Initial delay before first popup
    const initialDelay = setTimeout(showRandomPopup, 10000);

    // Show popup every 20-40 seconds
    const interval = setInterval(() => {
      showRandomPopup();
    }, 30000);

    return () => {
      clearTimeout(initialDelay);
      clearInterval(interval);
    };
  }, [products]);

  if (!currentPopup) return null;

  return (
    <div className="live-popup-container">
      <img src={currentPopup.image} alt={currentPopup.productName} className="live-popup-img" />
      <div className="live-popup-content">
        <p className="live-popup-text">
          <strong>{currentPopup.name}</strong> from {currentPopup.city} just ordered<br/>
          <strong>{currentPopup.productName}</strong>
        </p>
        <span className="live-popup-time">
          <i className="fas fa-check-circle"></i> Verified Order • {currentPopup.time}
        </span>
      </div>
    </div>
  );
}
