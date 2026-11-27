import React from 'react';
import { translations } from '../services/translations';
import './PromoBanner.css';
import scooterBoyImg from '../assets/delivery_scooter_boy.png';
import smartRetailProductsImg from '../assets/smart_retail_products.png';

export default function PromoBanner({ currentLang = "Swahili" }) {
  return (
    <section className="promo-banner-section">
      <div className="promo-banner-card">
        
        {/* Transparent outline svg backdrop decoration */}
        <div className="promo-bg-illustrations">
          <svg width="100%" height="100%" className="promo-svg-decorations" xmlns="http://www.w3.org/2000/svg">
            <path d="M150 40 Q 180 10, 210 40 T 270 20" fill="none" stroke="rgba(255, 255, 255, 0.05)" strokeWidth="3" />
            <circle cx="480" cy="90" r="28" fill="none" stroke="rgba(255, 255, 255, 0.04)" strokeWidth="2" />
            <path d="M920 140 Q 950 110, 980 140" fill="none" stroke="rgba(255, 255, 255, 0.05)" strokeWidth="3" />
          </svg>
        </div>

        {/* Left Floating Graphic: 3D Delivery boy on Vespa */}
        <div className="promo-left-graphic">
          <img 
            src={scooterBoyImg} 
            alt="3D Delivery Boy on Green Vespa" 
            className="promo-scooter-boy-image" 
          />
        </div>

        {/* Center Text Block */}
        <div className="promo-center-text">
          <h2 className="promo-main-heading">
            {translations[currentLang].promoTitle}
          </h2>
          <p className="promo-sub-heading">{translations[currentLang].promoSubtitle}</p>
          <button className="promo-cta-btn" type="button">
            {translations[currentLang].promoBtn} <i className="fas fa-arrow-right promo-arrow-icon"></i>
          </button>
        </div>

        {/* Right Floating Graphic: 3D Smart Gadgets Spread */}
        <div className="promo-right-graphic">
          <img 
            src={smartRetailProductsImg} 
            alt="Premium 3D Smart Electronics synced with StockFlow" 
            className="promo-bakery-image" 
          />
        </div>

      </div>
    </section>
  );
}
