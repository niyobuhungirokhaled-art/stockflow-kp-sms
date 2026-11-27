import React, { useState, useEffect } from 'react';
import './RecentlyViewed.css';

export default function RecentlyViewed({ currentProductId, onProductSelect, currentLang }) {
  const [history, setHistory] = useState([]);

  useEffect(() => {
    try {
      const saved = localStorage.getItem('recentlyViewed');
      if (saved) {
        let parsed = JSON.parse(saved);
        // Filter out current product
        parsed = parsed.filter(p => p.id !== currentProductId);
        setHistory(parsed.slice(0, 6)); // show max 6
      }
    } catch (e) {
      console.warn("Could not load recently viewed", e);
    }
  }, [currentProductId]);

  if (history.length === 0) return null;

  return (
    <div className="recently-viewed-section">
      <div className="container-fluid custom-container">
        <h3 className="recently-viewed-title">
          <i className="fas fa-history" style={{ color: '#64748b', marginRight: '8px' }}></i>
          {currentLang === 'English' ? 'Recently Viewed' : 'Ulichokiangalia Hivi Karibuni'}
        </h3>
        <div className="recently-viewed-grid">
          {history.map(item => (
            <div 
              key={item.id} 
              className="rv-card" 
              onClick={() => onProductSelect && onProductSelect(item.id)}
              style={{ cursor: 'pointer' }}
            >
              <img src={item.image} alt={item.name} className="rv-img" />
              <div className="rv-name">{item.name}</div>
              <div className="rv-price">TSh {parseFloat(item.price).toLocaleString()}</div>
            </div>
          ))}
        </div>
      </div>
    </div>
  );
}
