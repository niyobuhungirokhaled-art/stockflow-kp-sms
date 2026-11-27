import React, { useEffect, useState } from 'react';
import StorefrontEvents from './StorefrontEvents';
import { translations } from '../services/translations';
import './StorefrontEventsPage.css';

export default function StorefrontEventsPage({ branchId, shopInfo, currentLang = "Swahili", onClose, isDedicatedPage = false }) {
  const [scrolled, setScrolled] = useState(false);

  useEffect(() => {
    const handleScroll = () => {
      setScrolled(window.scrollY > 20);
    };
    window.addEventListener('scroll', handleScroll);
    return () => window.removeEventListener('scroll', handleScroll);
  }, []);

  const t = (en, sw, fr) => {
    if (currentLang === 'English') return en;
    if (currentLang === 'French') return fr || en;
    return sw;
  };

  return (
    <div className="sfe-page-wrapper">
      {/* Cinematic Hero Header */}
      <div className="sfe-page-hero">
        <div className="sfe-hero-ambient">
          <span className="sfe-hero-orb sfe-hero-orb-1"></span>
          <span className="sfe-hero-orb sfe-hero-orb-2"></span>
        </div>

        <div className="sfe-hero-content">
          <button className="sfe-back-btn" onClick={onClose}>
            <i className="fas fa-arrow-left"></i>
            <span>{translations[currentLang]?.home || 'Home'}</span>
          </button>

          <div className="sfe-hero-titles">
            <span className="sfe-hero-eyebrow">
              <span className="sfe-hero-ping"></span>
              {t('Exclusive Experiences', 'Uzoefu wa Kipekee', 'Expériences Exclusives')}
            </span>
            <h1 className="sfe-hero-title">
              {t('Live Events', 'Matukio Live', 'Événements en direct')}
            </h1>
            <p className="sfe-hero-subtitle">
              {t('Discover what\'s happening tonight and reserve your spot.', 'Gundua kinachoendelea leo na uweke nafasi yako.', 'Découvrez ce qui se passe ce soir et réservez votre place.')}
            </p>
          </div>
        </div>
      </div>

      <div className="sfe-page-content">
        <StorefrontEvents
          branchId={branchId}
          shopInfo={shopInfo}
          currentLang={currentLang}
          isDedicatedPage={isDedicatedPage}
        />
      </div>
    </div>
  );
}
