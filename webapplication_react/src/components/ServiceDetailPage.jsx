import React, { useState, useEffect } from 'react';
import { apiService, STORAGE_BASE_URL } from '../services/apiService';
import './ServiceDetailPage.css';

const translations = {
  English: {
    popular: "Popular",
    verified: "Verified",
    startingFrom: "Starting From",
    duration: "Est. Duration",
    instantBooking: "Instant Booking",
    instantBookingDesc: "Fast confirmation",
    secureService: "Secure Service",
    secureServiceDesc: "100% vetted providers",
    aboutService: "About Service",
    noDescription: "No additional description provided for this service.",
    gallery: "Service Gallery",
    howItWorks: "How it Works",
    step1Title: "Book Online",
    step1Desc: "Choose date & enter details",
    step2Title: "Provider Confirms",
    step2Desc: "We reach out via phone/WhatsApp",
    step3Title: "Get Served",
    step3Desc: "Enjoy professional service",
    vettedProfessionals: "Vetted Professionals",
    vettedProfessionalsDesc: "Experienced and background checked staff",
    satisfactionGuarantee: "Satisfaction Guarantee",
    satisfactionGuaranteeDesc: "100% money back if not satisfied",
    totalPriceLabel: "Total Price",
    bookNowBtn: "Book Now",
    bookServiceTitle: "Book Service",
    fullName: "Full Name *",
    fullNamePlh: "E.g. John Doe",
    phone: "Phone Number *",
    phonePlh: "E.g. 0712345678",
    prefDate: "Preferred Date (Optional)",
    specialInstructions: "Special Instructions (Optional)",
    specialInstructionsPlh: "Any request or detail we should know...",
    submitting: "Submitting...",
    confirmBooking: "Confirm Booking",
    linkCopied: "Link copied to clipboard!",
    availableToday: "Available Today"
  },
  Swahili: {
    popular: "Inapendwa",
    verified: "Kaminika",
    startingFrom: "Gharama Kuanzia",
    duration: "Muda (Takribani)",
    instantBooking: "Oda Papo Hapo",
    instantBookingDesc: "Uthibitisho wa papo hapo",
    secureService: "Ulinzi & Salama",
    secureServiceDesc: "Watoa huduma salama",
    aboutService: "Kuhusu Huduma Hii",
    noDescription: "Maelezo zaidi kuhusu huduma hii hayajawekwa.",
    gallery: "Picha za Huduma",
    howItWorks: "Mchakato wa Kuagiza",
    step1Title: "Weka Oda Papo Hapo",
    step1Desc: "Chagua tarehe na uweke taarifa zako",
    step2Title: "Thibitisha Nasi",
    step2Desc: "Tutawasiliana nawe haraka kwa simu/WhatsApp",
    step3Title: "Pata Huduma",
    step3Desc: "Furahia huduma ya kiwango cha juu kabisa",
    vettedProfessionals: "Wataalamu Waliothibitishwa",
    vettedProfessionalsDesc: "Wafanyakazi wenye ujuzi mkubwa na uzoefu wa kazi",
    satisfactionGuarantee: "Hakikisho la Ubora",
    satisfactionGuaranteeDesc: "Tutafanya marekebisho au kurudisha gharama usiporidhika",
    totalPriceLabel: "Gharama ya Chini",
    bookNowBtn: "Weka Oda Sasa",
    bookServiceTitle: "Weka Oda ya Huduma",
    fullName: "Jina Kamili *",
    fullNamePlh: "Mfn: John Doe",
    phone: "Namba ya Simu *",
    phonePlh: "Mfn: 0712345678",
    prefDate: "Tarehe Unayohitaji Huduma (Hiari)",
    specialInstructions: "Maelezo ya Ziada (Hiari)",
    specialInstructionsPlh: "Tafadhali elezea shida yako au maelekezo ya ziada...",
    submitting: "Inatuma...",
    confirmBooking: "Thibitisha Oda",
    linkCopied: "Kiungo kimenakiliwa!",
    availableToday: "Inapatikana Leo"
  },
  French: {
    popular: "Populaire",
    verified: "Vérifié",
    startingFrom: "À partir de",
    duration: "Durée Est.",
    instantBooking: "Réservation Instantanée",
    instantBookingDesc: "Confirmation rapide",
    secureService: "Service Sécurisé",
    secureServiceDesc: "Prestataires 100% vérifiés",
    aboutService: "À propos du Service",
    noDescription: "Aucune description supplémentaire fournie pour ce service.",
    gallery: "Galerie du Service",
    howItWorks: "Comment ça fonctionne",
    step1Title: "Réserver en ligne",
    step1Desc: "Choisissez la date et saisissez les détails",
    step2Title: "Le fournisseur confirme",
    step2Desc: "Nous vous contactons par téléphone/WhatsApp",
    step3Title: "Soyez servi",
    step3Desc: "Profitez d'un service professionnel",
    vettedProfessionals: "Professionnels Qualifiés",
    vettedProfessionalsDesc: "Personnel expérimenté et vérifié",
    satisfactionGuarantee: "Garantie de Satisfaction",
    satisfactionGuaranteeDesc: "Remboursement à 100% si non satisfait",
    totalPriceLabel: "Prix Total",
    bookNowBtn: "Réserver Maintenant",
    bookServiceTitle: "Réserver le Service",
    fullName: "Nom Complet *",
    fullNamePlh: "Ex. John Doe",
    phone: "Numéro de Téléphone *",
    phonePlh: "Ex. 0712345678",
    prefDate: "Date Préférée (Optionnel)",
    specialInstructions: "Instructions Spéciales (Optionnel)",
    specialInstructionsPlh: "Toute demande ou détail que nous devrions savoir...",
    submitting: "Soumission...",
    confirmBooking: "Confirmer la Réservation",
    linkCopied: "Lien copié dans le presse-papiers!",
    availableToday: "Disponible Aujourd'hui"
  }
};

export default function ServiceDetailPage({ service, onBack, currentLang = "Swahili" }) {
  const t = translations[currentLang] || translations.Swahili;
  const [activeImageIndex, setActiveImageIndex] = useState(0);
  const [showBookingModal, setShowBookingModal] = useState(false);
  const [isSubmitting, setIsSubmitting] = useState(false);
  const [scrolled, setScrolled] = useState(false);
  const [isZoomed, setIsZoomed] = useState(false);
  const [isMagnified, setIsMagnified] = useState(false);
  const [touchStart, setTouchStart] = useState(0);
  const [touchEnd, setTouchEnd] = useState(0);
  const [showToast, setShowToast] = useState(false);
  const [isDescExpanded, setIsDescExpanded] = useState(false);
  
  const [bookingForm, setBookingForm] = useState({
    customer_name: '',
    customer_phone: '',
    target_date: '',
    note: ''
  });
  const images = service.images && service.images.length > 0 
    ? service.images.map(img => `${STORAGE_BASE_URL}/${img.image_path}`)
    : service.image ? [service.image] : [];

  const handleTouchStart = (e) => {
    setTouchStart(e.targetTouches[0].clientX);
    setTouchEnd(e.targetTouches[0].clientX);
  };

  const handleTouchMove = (e) => {
    setTouchEnd(e.targetTouches[0].clientX);
  };

  const handleTouchEnd = () => {
    if (touchStart - touchEnd > 50) {
      if (activeImageIndex < images.length - 1) {
        setActiveImageIndex(prev => prev + 1);
      }
    }
    if (touchStart - touchEnd < -50) {
      if (activeImageIndex > 0) {
        setActiveImageIndex(prev => prev - 1);
      }
    }
  };

  useEffect(() => {
    const handleScroll = () => {
      setScrolled(window.scrollY > 50);
    };
    window.addEventListener('scroll', handleScroll);
    return () => window.removeEventListener('scroll', handleScroll);
  }, []);

  // Pre-fill user data if logged in
  useEffect(() => {
    const savedUser = localStorage.getItem('currentUser');
    if (savedUser) {
      try {
        const user = JSON.parse(savedUser);
        setBookingForm(prev => ({
          ...prev,
          customer_name: user.name || '',
          customer_phone: user.phone || ''
        }));
      } catch(e) {}
    }
  }, []);

  const handleBookingChange = (e) => {
    setBookingForm({ ...bookingForm, [e.target.name]: e.target.value });
  };

  const handleShare = () => {
    if (navigator.share) {
      navigator.share({
        title: service.name,
        text: `Angalia huduma hii ya ${service.name} kutoka kwa ${service.merchant}`,
        url: window.location.href,
      }).catch(console.error);
    } else {
      navigator.clipboard.writeText(window.location.href);
      setShowToast(true);
      setTimeout(() => setShowToast(false), 2500);
    }
  };

  const submitBooking = async (e) => {
    e.preventDefault();
    if (!bookingForm.customer_name || !bookingForm.customer_phone) {
      alert(currentLang === 'English' ? 'Name and Phone are required' : 'Jina na Namba ya Simu ni lazima');
      return;
    }
    
    setIsSubmitting(true);
    try {
      const response = await apiService.requestService({
        service_id: service.id,
        ...bookingForm
      });
      
      if (response.status === 'success') {
        alert(currentLang === 'English' ? 'Service requested successfully! We will contact you soon.' : 'Umefanikiwa kuweka oda ya huduma! Tutakutafuta hivi punde.');
        setShowBookingModal(false);
        setBookingForm({ ...bookingForm, target_date: '', note: '' }); // reset form partly
      } else {
        throw new Error("Failed");
      }
    } catch (err) {
      console.error(err);
      alert(currentLang === 'English' ? 'Failed to request service. Please try again.' : 'Imeshindwa kuweka oda. Tafadhali jaribu tena.');
    } finally {
      setIsSubmitting(false);
    }
  };


  return (
    <div className="service-detail-page">
      {/* Floating Header */}
      <div className={`service-floating-header ${scrolled ? 'scrolled' : ''}`}>
        <button 
          className={`back-btn ${scrolled ? 'dark' : 'light'}`} 
          onClick={onBack}
          aria-label="Back"
        >
          <i className="fas fa-arrow-left"></i>
        </button>
        {scrolled && <span className="scrolled-title">{service.name}</span>}
        <button 
          className={`share-btn ${scrolled ? 'dark' : 'light'}`} 
          onClick={handleShare}
          aria-label="Share"
        >
          <i className="fas fa-share-alt"></i>
        </button>
      </div>

      {/* Hero Section */}
      <div className="service-hero">
        {images.length > 0 ? (
          <div 
            className="service-hero-slider-wrapper"
            onTouchStart={handleTouchStart}
            onTouchMove={handleTouchMove}
            onTouchEnd={handleTouchEnd}
          >
            <div 
              className="service-hero-slider"
              style={{ transform: `translateX(-${activeImageIndex * 100}%)` }}
            >
              {images.map((imgUrl, idx) => (
                <div key={idx} className="service-slide" onClick={() => setIsZoomed(true)}>
                  <img 
                    src={imgUrl} 
                    alt={`${service.name} ${idx + 1}`} 
                    className="service-hero-bg"
                    onError={(e) => {
                      e.target.onerror = null;
                      e.target.style.display = 'none';
                    }}
                  />
                </div>
              ))}
            </div>
            <div className="service-hero-gradient"></div>
            
            {/* Slider Navigation Arrows (Desktop / Hover) */}
            {images.length > 1 && (
              <>
                <button 
                  className="slider-nav-btn prev-arrow" 
                  onClick={(e) => { e.stopPropagation(); if (activeImageIndex > 0) setActiveImageIndex(prev => prev - 1); }}
                  disabled={activeImageIndex === 0}
                  aria-label="Previous image"
                  type="button"
                >
                  <i className="fas fa-chevron-left"></i>
                </button>
                <button 
                  className="slider-nav-btn next-arrow" 
                  onClick={(e) => { e.stopPropagation(); if (activeImageIndex < images.length - 1) setActiveImageIndex(prev => prev + 1); }}
                  disabled={activeImageIndex === images.length - 1}
                  aria-label="Next image"
                  type="button"
                >
                  <i className="fas fa-chevron-right"></i>
                </button>
              </>
            )}

            {/* Dot Indicators */}
            {images.length > 1 && (
              <div className="slider-dots">
                {images.map((_, idx) => (
                  <span 
                    key={idx} 
                    className={`slider-dot ${activeImageIndex === idx ? 'active' : ''}`}
                    onClick={(e) => { e.stopPropagation(); setActiveImageIndex(idx); }}
                  ></span>
                ))}
              </div>
            )}

            {images.length > 1 && (
              <div className="image-counter-badge">
                {activeImageIndex + 1} / {images.length}
              </div>
            )}
          </div>
        ) : (
          <div className="service-hero-fallback">
            <div className="fallback-glow"></div>
            <i className="fas fa-magic fallback-icon"></i>
            <span className="fallback-text">{service.category || 'Service'}</span>
          </div>
        )}
      </div>

      {/* Main Content Card */}
      <div className="service-content-card">
        {/* Category & Rating Badges */}
        <div className="badge-row">
          {service.category && (
            <span className="service-category-badge">
              <i className="fas fa-tag me-1"></i>
              {service.category}
            </span>
          )}
          <span className="service-rating-badge">
            <i className="fas fa-star text-warning me-1"></i>
            4.9 ({t.popular})
          </span>
        </div>
        
        <h1 className="service-title">{service.name}</h1>

        {/* Merchant Card */}
        <div className="merchant-info-card">
          <div className="merchant-avatar">
            <i className="fas fa-store"></i>
          </div>
          <div className="merchant-details">
            <div className="merchant-name">{service.merchant}</div>
            <div className="merchant-meta-row">
              <span className="merchant-status-pill open">
                <span className="pulse-dot"></span>
                {t.availableToday}
              </span>
              <span className="merchant-rating-mini">
                <i className="fas fa-star text-warning me-1"></i> 4.9
              </span>
            </div>
          </div>
          <div className="merchant-action-badge">
            <i className="fas fa-check-circle verified-icon"></i>
            <span>{t.verified}</span>
          </div>
        </div>

        {/* Info Grid */}
        <div className="service-stats-grid">
          <div className="stat-card">
            <div className="stat-icon-wrapper green">
              <i className="fas fa-wallet"></i>
            </div>
            <div className="stat-info-block">
              <div className="stat-label">
                {t.startingFrom}
              </div>
              <div className="stat-value highlight">{service.cost}</div>
            </div>
          </div>
          
          {service.duration && (
            <div className="stat-card">
              <div className="stat-icon-wrapper blue">
                <i className="far fa-clock"></i>
              </div>
              <div className="stat-info-block">
                <div className="stat-label">
                  {t.duration}
                </div>
                <div className="stat-value">
                  {service.duration} {currentLang === 'Swahili' ? 'Dakika' : 'Min'}
                </div>
              </div>
            </div>
          )}
        </div>

        {/* Key Attributes / Highlights */}
        <div className="service-highlights-row">
          <div className="highlight-item">
            <i className="fas fa-bolt highlight-icon green"></i>
            <div className="highlight-text">
              <h6>{t.instantBooking}</h6>
              <p>{t.instantBookingDesc}</p>
            </div>
          </div>
          <div className="highlight-item">
            <i className="fas fa-shield-alt highlight-icon blue"></i>
            <div className="highlight-text">
              <h6>{t.secureService}</h6>
              <p>{t.secureServiceDesc}</p>
            </div>
          </div>
        </div>

        {/* Premium Description Section */}
        <div className="premium-description-wrapper">
          <div className="premium-description-header">
            <div className="desc-icon-box">
              <i className="fas fa-info-circle"></i>
            </div>
            <h5 className="service-section-title mb-0">
              {t.aboutService}
            </h5>
          </div>
          
          <div className={`premium-description-content ${isDescExpanded ? 'expanded' : 'collapsed'}`}>
            <div className="desc-text-inner">
              {service.description || t.noDescription}
            </div>
            
            {(service.description && service.description.length > 120) && (
              <div className="desc-fade-overlay">
                <button 
                  className="btn-read-more-premium"
                  onClick={() => setIsDescExpanded(!isDescExpanded)}
                  type="button"
                >
                  {isDescExpanded ? (
                    <>
                      {currentLang === 'English' ? 'Read Less' : currentLang === 'French' ? 'Moins' : 'Soma Kwa Ufupi'}
                      <i className="fas fa-chevron-up ms-2"></i>
                    </>
                  ) : (
                    <>
                      {currentLang === 'English' ? 'Read More' : currentLang === 'French' ? 'Lire la suite' : 'Soma Zaidi'}
                      <i className="fas fa-chevron-down ms-2"></i>
                    </>
                  )}
                </button>
              </div>
            )}
          </div>
        </div>

        {/* Location Section */}
        {service.branch && (service.branch.address || (service.branch.latitude && service.branch.longitude)) && (
          <div className="service-location-section">
            <h5 className="service-section-title">
              {currentLang === 'English' ? 'Service Location' : currentLang === 'French' ? 'Lieu du Service' : 'Mahali pa Huduma'}
            </h5>
            <div className="location-card-modern">
              <div className="location-card-header">
                <div className="location-pin-icon">
                  <i className="fas fa-map-marked-alt"></i>
                </div>
                <div className="location-address-details">
                  <h6>{service.branch.name || service.merchant}</h6>
                  <p>{service.branch.address || (currentLang === 'English' ? 'Dar es Salaam, Tanzania' : 'Dar es Salaam, Tanzania')}</p>
                </div>
              </div>
              
              {service.branch.latitude && service.branch.longitude && (
                <a 
                  href={`https://www.google.com/maps/search/?api=1&query=${service.branch.latitude},${service.branch.longitude}`}
                  target="_blank"
                  rel="noopener noreferrer"
                  className="btn-location-direction animate-hover"
                >
                  <i className="fas fa-directions me-2"></i>
                  {currentLang === 'English' ? 'Get Directions on Maps' : currentLang === 'French' ? 'Obtenir l\'itinéraire' : 'Fungua Google Maps'}
                </a>
              )}
            </div>
          </div>
        )}


        {/* Mchakato wa Kuagiza (How It Works) */}
        <div className="service-steps-section">
          <h5 className="service-section-title">
            {t.howItWorks}
          </h5>
          <div className="steps-container">
            <div className="step-card">
              <div className="step-number">1</div>
              <div className="step-text">
                <h6>{t.step1Title}</h6>
                <p>{t.step1Desc}</p>
              </div>
            </div>
            <div className="step-card">
              <div className="step-number">2</div>
              <div className="step-text">
                <h6>{t.step2Title}</h6>
                <p>{t.step2Desc}</p>
              </div>
            </div>
            <div className="step-card">
              <div className="step-number">3</div>
              <div className="step-text">
                <h6>{t.step3Title}</h6>
                <p>{t.step3Desc}</p>
              </div>
            </div>
          </div>
        </div>

        {/* Guarantee / Satisfaction Cards */}
        <div className="service-trust-grid">
          <div className="trust-card">
            <div className="trust-icon-wrapper">
              <i className="fas fa-user-shield"></i>
            </div>
            <div className="trust-content">
              <h6>{t.vettedProfessionals}</h6>
              <p>{t.vettedProfessionalsDesc}</p>
            </div>
          </div>
          <div className="trust-card">
            <div className="trust-icon-wrapper">
              <i className="fas fa-hand-holding-heart"></i>
            </div>
            <div className="trust-content">
              <h6>{t.satisfactionGuarantee}</h6>
              <p>{t.satisfactionGuaranteeDesc}</p>
            </div>
          </div>
        </div>
      </div>

      {/* Sticky Bottom Action Bar with Pricing Split */}
      <div className="sticky-action-bar-split">
        <div className="pricing-info">
          <span className="price-label">
            {t.totalPriceLabel}
          </span>
          <span className="price-amount">{service.cost}</span>
        </div>
        <button 
          className="btn-book-primary-split"
          onClick={() => setShowBookingModal(true)}
        >
          {t.bookNowBtn}
        </button>
      </div>

      {/* Booking Modal */}
      {showBookingModal && (
        <div className="booking-modal-overlay" onClick={() => setShowBookingModal(false)}>
          <div className="booking-modal-content" onClick={e => e.stopPropagation()}>
            {/* Immersive Preloader Overlay */}
            {isSubmitting && (
              <div className="booking-preloader-overlay">
                <div className="booking-preloader-card">
                  <div className="preloader-glow-ring"></div>
                  <div className="preloader-icon-wrapper">
                    <i className="fas fa-calendar-check animate-bounce-custom"></i>
                  </div>
                  <h4>
                    {currentLang === 'English' 
                      ? 'Securing Slot...' 
                      : currentLang === 'French' 
                      ? 'Sécurisation...' 
                      : 'Kuhifadhi Nafasi...'}
                  </h4>
                  <p>
                    {currentLang === 'English' 
                      ? 'Please wait while we process your request.' 
                      : currentLang === 'French' 
                      ? 'Veuillez patienter pendant le traitement.' 
                      : 'Tafadhali subiri kidogo tunapopokea ombi lako.'}
                  </p>
                  <div className="preloader-progress-bar">
                    <div className="preloader-progress-fill"></div>
                  </div>
                </div>
              </div>
            )}
            
            {/* Grabber indicator for mobile sheet feel */}
            <div className="modal-grabber"></div>
            
            <div className="modal-header-custom">
              <h5>{t.bookServiceTitle}</h5>
              <button className="btn-close-custom" onClick={() => setShowBookingModal(false)}>
                <i className="fas fa-times"></i>
              </button>
            </div>
            
            <div className="modal-body-custom">
              <form onSubmit={submitBooking}>
                <div className="form-group-custom">
                  <label className="form-label-custom">
                    {t.fullName}
                  </label>
                  <div className="input-with-icon">
                    <i className="fas fa-user input-prefix-icon"></i>
                    <input 
                      type="text" 
                      className="form-control-custom has-prefix" 
                      name="customer_name" 
                      value={bookingForm.customer_name} 
                      onChange={handleBookingChange} 
                      required 
                      placeholder={t.fullNamePlh} 
                    />
                  </div>
                </div>
                
                <div className="form-group-custom">
                  <label className="form-label-custom">
                    {t.phone}
                  </label>
                  <div className="input-with-icon">
                    <i className="fas fa-phone-alt input-prefix-icon"></i>
                    <input 
                      type="tel" 
                      className="form-control-custom has-prefix" 
                      name="customer_phone" 
                      value={bookingForm.customer_phone} 
                      onChange={handleBookingChange} 
                      required 
                      placeholder={t.phonePlh} 
                    />
                  </div>
                </div>
                
                <div className="form-group-custom">
                  <label className="form-label-custom">
                    {t.prefDate}
                  </label>
                  <div className="input-with-icon">
                    <i className="fas fa-calendar-alt input-prefix-icon"></i>
                    <input 
                      type="date" 
                      className="form-control-custom has-prefix" 
                      name="target_date" 
                      value={bookingForm.target_date} 
                      onChange={handleBookingChange} 
                    />
                  </div>
                </div>
                
                <div className="form-group-custom">
                  <label className="form-label-custom">
                    {t.specialInstructions}
                  </label>
                  <textarea 
                    className="form-control-custom" 
                    name="note" 
                    value={bookingForm.note} 
                    onChange={handleBookingChange} 
                    rows="3"
                    placeholder={t.specialInstructionsPlh} 
                  ></textarea>
                </div>
                
                <button 
                  type="submit" 
                  className="btn-book-primary mt-4" 
                  disabled={isSubmitting}
                >
                  {isSubmitting ? (
                    <><i className="fas fa-spinner fa-spin me-2"></i> {t.submitting}</>
                  ) : (
                    <>{t.confirmBooking}</>
                  )}
                </button>
              </form>
            </div>
          </div>
        </div>
      )}

      {/* LIGHTBOX OVERLAY FOR ZOOM */}
      {isZoomed && images.length > 0 && (
        <div className="service-lightbox-overlay" onClick={() => { setIsZoomed(false); setIsMagnified(false); }}>
          <button className="lightbox-close-btn" onClick={(e) => { e.stopPropagation(); setIsZoomed(false); setIsMagnified(false); }} aria-label="Close zoom">
            <i className="fas fa-times"></i>
          </button>
          <div className="lightbox-image-wrapper">
            <img 
              src={images[activeImageIndex]} 
              alt="Zoomed Service" 
              className={`lightbox-zoomed-image ${isMagnified ? 'is-magnified' : ''}`} 
              onClick={(e) => { e.stopPropagation(); setIsMagnified(!isMagnified); }} 
            />
          </div>
        </div>
      )}

      {/* TOAST MESSAGE FOR COPIED LINKS */}
      {showToast && (
        <div className="toast-notification animate-toast">
          <i className="fas fa-check-circle toast-icon animate-pulse"></i>
          <span>{t.linkCopied}</span>
        </div>
      )}
    </div>
  );
}