import React, { useState } from 'react';
import { translations } from '../services/translations';
import FooterInfoModal from './FooterInfoModal';
import './Footer.css';

export default function Footer({ currentLang = "Swahili" }) {
  const [activeTopic, setActiveTopic] = useState(null);
  const [newsletterEmail, setNewsletterEmail] = useState('');

  const handleSubmit = (e) => {
    e.preventDefault();
    const successMsg = currentLang === 'English'
      ? `Thank you! Your email (${newsletterEmail}) has been subscribed to StockFlow updates! 🥬✨`
      : currentLang === 'French'
      ? `Merci! Votre e-mail (${newsletterEmail}) a été inscrit aux mises à jour StockFlow ! 🥬✨`
      : `Asante sana! Barua pepe yako (${newsletterEmail}) imejiunga na StockFlow fresh updates! 🥬✨`;
    alert(successMsg);
    setNewsletterEmail('');
  };

  const handleCategoryClick = (category, e) => {
    e.preventDefault();
    window.dispatchEvent(new CustomEvent('filterCategory', { detail: category }));
  };

  return (
    <footer className="footer-section">
      <div className="footer-container">
        
        {/* Main Columns Directory */}
        <div className="footer-top-grid">
          
          {/* Brand Info Column */}
          <div className="footer-col brand-col">
            <h3 className="footer-logo">
              Stock<span className="logo-accent">Flow</span>
            </h3>
            <p className="footer-brand-desc">
              {currentLang === 'English'
                ? "Your one-stop premium destination for organic, fresh, and handpicked daily grocery essentials. Delivered express to your doorstep."
                : currentLang === 'French'
                ? "Votre destination premium unique pour des produits essentiels du quotidien bio et frais, livrés à votre porte."
                : "Sehemu yako moja kuu ya bidhaa bora, mboga mbichi na mahitaji muhimu ya kila siku ya nyumbani."}
            </p>
            <div className="social-links-row">
              <a href="#" className="social-circle-link" aria-label="Facebook">
                <i className="fab fa-facebook-f"></i>
              </a>
              <a href="#" className="social-circle-link" aria-label="Twitter">
                <i className="fab fa-twitter"></i>
              </a>
              <a href="#" className="social-circle-link" aria-label="Instagram">
                <i className="fab fa-instagram"></i>
              </a>
              <a href="#" className="social-circle-link" aria-label="LinkedIn">
                <i className="fab fa-linkedin-in"></i>
              </a>
            </div>
          </div>

          {/* Categories Link Column */}
          <div className="footer-col Links-col">
            <h4 className="footer-col-title">{currentLang === 'English' ? 'Categories' : currentLang === 'French' ? 'Catégories' : 'Makundi'}</h4>
            <ul className="footer-links-list">
              <li><a href="#" onClick={(e) => handleCategoryClick("Vegetables", e)}>Fresh Vegetables</a></li>
              <li><a href="#" onClick={(e) => handleCategoryClick("Fruits", e)}>Organic Fruits</a></li>
              <li><a href="#" onClick={(e) => handleCategoryClick("Juices", e)}>Drinks & Juices</a></li>
              <li><a href="#" onClick={(e) => handleCategoryClick("Organic Foods", e)}>Dairy & Eggs</a></li>
              <li><a href="#" onClick={(e) => handleCategoryClick("Snacks", e)}>Desserts & Bakery</a></li>
              <li><a href="#" onClick={(e) => handleCategoryClick("Snacks", e)}>Yummy Snacks</a></li>
            </ul>
          </div>

          {/* Quick Links Column */}
          <div className="footer-col Links-col">
            <h4 className="footer-col-title">{currentLang === 'English' ? 'Quick Links' : currentLang === 'French' ? 'Liens Rapides' : 'Viunganishi'}</h4>
            <ul className="footer-links-list">
              <li><a href="#" onClick={(e) => { e.preventDefault(); setActiveTopic("About"); }}>About StockFlow</a></li>
              <li><a href="#" onClick={(e) => { e.preventDefault(); setActiveTopic("Contact"); }}>Contact Support</a></li>
              <li><a href="#" onClick={(e) => { e.preventDefault(); setActiveTopic("Delivery"); }}>Express Delivery Info</a></li>
              <li><a href="#" onClick={(e) => { e.preventDefault(); setActiveTopic("Tracking"); }}>Secure Order Tracking</a></li>
              <li><a href="#" onClick={(e) => { e.preventDefault(); setActiveTopic("Delivery"); }}>Store Locations</a></li>
              <li><a href="#" onClick={(e) => { e.preventDefault(); setActiveTopic("About"); }}>Partner Program</a></li>
            </ul>
          </div>

          {/* Help & Support Column */}
          <div className="footer-col Links-col">
            <h4 className="footer-col-title">{currentLang === 'English' ? 'Customer Care' : currentLang === 'French' ? 'Service Client' : 'Huduma kwa Wateja'}</h4>
            <ul className="footer-links-list">
              <li><a href="#" onClick={(e) => { e.preventDefault(); setActiveTopic("FAQ"); }}>Help & FAQs</a></li>
              <li><a href="#" onClick={(e) => { e.preventDefault(); setActiveTopic("Returns"); }}>Returns & Refunds</a></li>
              <li><a href="#" onClick={(e) => { e.preventDefault(); setActiveTopic("Payments"); }}>Payment Methods</a></li>
              <li><a href="#" onClick={(e) => { e.preventDefault(); setActiveTopic("About"); }}>Privacy Policy</a></li>
              <li><a href="#" onClick={(e) => { e.preventDefault(); setActiveTopic("About"); }}>Terms & Conditions</a></li>
              <li><a href="#" onClick={(e) => { e.preventDefault(); setActiveTopic("About"); }}>Affiliate Program</a></li>
            </ul>
          </div>

          {/* Newsletter subscription Column */}
          <div className="footer-col newsletter-col">
            <h4 className="footer-col-title">{currentLang === 'English' ? 'Newsletter' : currentLang === 'French' ? 'Newsletter' : 'Barua Pepe'}</h4>
            <p className="newsletter-desc">
              {currentLang === 'English'
                ? "Subscribe to get exclusive weekly deals, recipe ideas, and $15 off your first order!"
                : currentLang === 'French'
                ? "Abonnez-vous pour obtenir des offres hebdomadaires exclusives et 15 $ de réduction sur votre première commande !"
                : "Jiunge ili kupata ofa za kila wiki, mawazo ya mapishi na punguzo la $15 kwenye oda yako ya kwanza!"}
            </p>
            <form onSubmit={handleSubmit} className="newsletter-form-wrapper">
              <input 
                type="email" 
                placeholder={currentLang === 'English' ? 'Your email address' : currentLang === 'French' ? 'Votre adresse e-mail' : 'Barua pepe yako'} 
                className="newsletter-email-input" 
                value={newsletterEmail}
                onChange={(e) => setNewsletterEmail(e.target.value)}
                required 
              />
              <button className="newsletter-submit-btn" type="submit">
                {currentLang === 'English' ? 'Subscribe' : currentLang === 'French' ? "S'abonner" : 'Jiunge'}
              </button>
            </form>
            <div className="footer-contact-details">
              <div className="contact-detail-item">
                <i className="fas fa-phone-alt contact-icon"></i>
                <a href="tel:+255712345678" style={{ color: 'inherit', textDecoration: 'none' }}>+255 712 345 678</a>
              </div>
              <div className="contact-detail-item">
                <i className="fas fa-envelope contact-icon"></i>
                <a href="mailto:support@stockflowkp.online" style={{ color: 'inherit', textDecoration: 'none' }}>support@stockflowkp.online</a>
              </div>
            </div>
          </div>

        </div>

        {/* Divider Line */}
        <hr className="footer-divider-line" />

        {/* Bottom Bar: Copyright and Safe Payments */}
        <div className="footer-bottom-bar">
          <p className="copyright-text">
            {currentLang === 'English'
              ? "© 2026 StockFlow. All rights reserved. Created with absolute premium quality."
              : currentLang === 'French'
              ? "© 2026 StockFlow. Tous droits réservés. Créé avec une qualité absolument supérieure."
              : "© 2026 StockFlow. Haki zote zimehifadhiwa. Imeundwa kwa ubora wa kiwango cha juu kabisa."}
          </p>
          <div className="safe-payments-badges">
            <i className="fab fa-cc-visa payment-badge-icon" title="Visa"></i>
            <i className="fab fa-cc-mastercard payment-badge-icon" title="Mastercard"></i>
            <i className="fab fa-cc-paypal payment-badge-icon" title="Paypal"></i>
            <i className="fab fa-cc-apple-pay payment-badge-icon" title="Apple Pay"></i>
            <i className="fab fa-google-pay payment-badge-icon" title="Google Pay"></i>
          </div>
        </div>

      </div>

      {/* Dynamic Information Modal overlay */}
      {activeTopic && (
        <FooterInfoModal 
          topic={activeTopic} 
          onClose={() => setActiveTopic(null)} 
        />
      )}

    </footer>
  );
}
