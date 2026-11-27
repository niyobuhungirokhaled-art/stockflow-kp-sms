import React from 'react';
import './MobileBottomNav.css';

export default function MobileBottomNav({ 
  currentLang = "Swahili", 
  cartCount = 0, 
  activeOrdersCount = 0,
  onHomeClick,
  onCartClick,
  onOrderTrackingClick,
  onServicesClick,
  activeTab = 'home', // 'home', 'services', 'orders', 'cart', 'contact'
  hasProducts = true,
  hasServices = true
}) {
  return (
    <div className="mobile-bottom-nav">
      {hasProducts && (
        <button 
          className={`bottom-nav-item ${activeTab === 'home' ? 'active' : ''}`} 
          onClick={onHomeClick}
        >
          <i className="fas fa-store"></i>
          <span>{currentLang === 'English' ? 'Home' : 'Dukani'}</span>
        </button>
      )}

      {hasServices && (
        <button 
          className={`bottom-nav-item ${activeTab === 'services' ? 'active' : ''}`} 
          onClick={onServicesClick}
        >
          <i className="fas fa-tools"></i>
          <span>{currentLang === 'English' ? 'Services' : 'Huduma'}</span>
        </button>
      )}
      
      <button 
        className={`bottom-nav-item ${activeTab === 'orders' ? 'active' : ''}`} 
        onClick={onOrderTrackingClick}
      >
        <div className="icon-wrapper">
          <i className="fas fa-receipt"></i>
          {activeOrdersCount > 0 && <span className="nav-badge">{activeOrdersCount}</span>}
        </div>
        <span>{currentLang === 'English' ? 'Orders' : 'Oda Zangu'}</span>
      </button>

      <button 
        className={`bottom-nav-item ${activeTab === 'cart' ? 'active' : ''}`} 
        onClick={onCartClick}
      >
        <div className="icon-wrapper">
          <i className="fas fa-shopping-cart"></i>
          {cartCount > 0 && <span className="nav-badge">{cartCount}</span>}
        </div>
        <span>{currentLang === 'English' ? 'Cart' : 'Kikapu'}</span>
      </button>

      {/* Contact uses an anchor tag styled like a button to open WhatsApp */}
      <a 
        href="https://wa.me/255712345678?text=Habari,%20nahitaji%20msaada%20kutoka%20dukani%20kwako"
        target="_blank"
        rel="noopener noreferrer"
        className="bottom-nav-item"
      >
        <i className="fab fa-whatsapp" style={{ fontSize: '1.5rem', color: '#25D366' }}></i>
        <span>{currentLang === 'English' ? 'Contact' : 'Wasiliana'}</span>
      </a>
    </div>
  );
}
