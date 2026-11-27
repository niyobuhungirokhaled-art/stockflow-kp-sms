import React, { useState, useEffect } from 'react';
import { apiService, STORAGE_BASE_URL } from '../services/apiService';
import './ProductDetailPage.css';
import RecommendedGrid from './RecommendedGrid';
import Footer from './Footer';

const localTranslations = {
  English: {
    backBtn: "Back to Home",
    shareBtn: "Share Product",
    linkCopied: "Link Copied!",
    merchantLabel: "Merchant Store",
    addToCart: "Add to Cart",
    buyNowWhatsApp: "Order via WhatsApp",
    quantity: "Quantity",
    inStock: "Live Stock Available",
    specifications: "Product Details & Specifications",
    retailPrice: "Retail Price",
    loading: "Fetching Premium Product Details...",
    errorTitle: "Product Unavailable",
    skuLabel: "SKU / Barcode",
    unitLabel: "Measurement Unit",
    alertLabel: "Stock Status",
    specialOffer: "Special Offer:",
    timerRemains: "Remains until the end of the offer",
    soldOutWarning: "Products are almost sold out",
    availableOnly: "Available only:",
    viewStore: "VIEW STORE",
    byPrefix: "by",
    fastDelivery: "Fast Delivery",
    fastDeliveryDesc: "Lightning-fast shipping, guaranteed.",
    returns: "Free 90-day returns",
    returnsDesc: "Shop risk-free with easy returns.",
    pickup: "Pickup at Shop location",
    pickupDesc: "Usually ready in 24 hours",
    payment: "Payment Options",
    paymentDesc: "Cash on delivery, mobile money, or cards.",
    warranty: "Official Warranty",
    warrantyDesc: "Guarantees enforced by Consumer Protection.",
    packaging: "Premium Packaging",
    packagingDesc: "Express delivery with secure parcel packaging.",
    wishlistLabel: "Add to Wishlist",
    compareLabel: "Compare",
    ratingSuffix: "Star Rating",
    verifiedBullets: [
      "StockFlow Verified Merchant Partner",
      "100% Secure Checkout & Live Order Routing",
      "Official Brand Warranty & Returns Covered"
    ]
  },
  Swahili: {
    backBtn: "Rudi Nyumbani",
    shareBtn: "Share Bidhaa",
    linkCopied: "Link Imenakiliwa!",
    merchantLabel: "Duka la Muuzaji",
    addToCart: "Weka Kwenye Kikapu",
    buyNowWhatsApp: "Agiza kwa WhatsApp",
    quantity: "Kiasi",
    inStock: "Mzigo Upo Live",
    specifications: "Maelezo ya Bidhaa & Sifa",
    retailPrice: "Bei ya Reja Reja",
    loading: "Inapakia Taarifa za Bidhaa...",
    errorTitle: "Bidhaa Haipatikani",
    skuLabel: "Msimbo (SKU / Barcode)",
    unitLabel: "Kizio cha Upimaji",
    alertLabel: "Hali ya Mzigo",
    specialOffer: "Ofa Maalum:",
    timerRemains: "Zimesalia kabla ya ofa kuisha",
    soldOutWarning: "Mzigo unakaribia kuisha stoo",
    availableOnly: "Zimebaki chache pekee:",
    viewStore: "TEMBELEA DUKA",
    byPrefix: "na",
    fastDelivery: "Usafirishaji Haraka",
    fastDeliveryDesc: "Usafirishaji wa haraka na salama uliodhaminiwa.",
    returns: "Kurudisha ndani ya Siku 90",
    returnsDesc: "Nunua bila wasiwasi na ubadilishe bidhaa kwa urahisi.",
    pickup: "Inapatikana kwa Kuchukua Dukani",
    pickupDesc: "Kawaida tayari ndani ya saa 24",
    payment: "Njia za Malipo",
    paymentDesc: "Malipo ya simu (Lipa kwa Simu), taslimu au kadi.",
    warranty: "Dhamana Rasmi",
    warrantyDesc: "Dhamana inalindwa kisheria kwa mlaji dukani.",
    packaging: "Ufungashaji Bora",
    packagingDesc: "Usafirishaji na kifurushi salama kilichofungwa vizuri.",
    wishlistLabel: "Weka Kwenye Wishlist",
    compareLabel: "Linganisha",
    ratingSuffix: "Nyota ya Ukadiriaji",
    verifiedBullets: [
      "Muuzaji Aliyethibitishwa na StockFlow",
      "Malipo Salama 100% & Ushughulikiaji Haraka",
      "Dhamana Rasmi ya Bidhaa & Kurudisha Mzigo"
    ]
  },
  French: {
    backBtn: "Retour à l'Accueil",
    shareBtn: "Partager l'article",
    linkCopied: "Lien Copié!",
    merchantLabel: "Boutique du Marchand",
    addToCart: "Ajouter au Panier",
    buyNowWhatsApp: "Commander via WhatsApp",
    quantity: "Quantité",
    inStock: "Stock Disponible en Direct",
    specifications: "Détails & Spécifications du Produit",
    retailPrice: "Prix de Détail",
    loading: "Chargement des détails...",
    errorTitle: "Produit Non Disponible",
    skuLabel: "SKU / Code-barres",
    unitLabel: "Unité de Mesure",
    alertLabel: "État du Stock",
    specialOffer: "Offre Spéciale:",
    timerRemains: "Reste avant la fin de l'offre",
    soldOutWarning: "Les articles sont presque épuisés",
    availableOnly: "Disponible seulement:",
    viewStore: "VOIR LA BOUTIQUE",
    byPrefix: "par",
    fastDelivery: "Livraison Rapide",
    fastDeliveryDesc: "Expédition ultra-rapide et sécurisée garantie.",
    returns: "Retours gratuits sous 90 jours",
    returnsDesc: "Achetez sans risque avec des retours faciles.",
    pickup: "Retrait disponible au magasin",
    pickupDesc: "Généralement prêt en 24 heures",
    payment: "Options de Paiement",
    paymentDesc: "Paiement à la livraison, mobile money ou cartes.",
    warranty: "Garantie Officielle",
    warrantyDesc: "Garanties appliquées par la protection des consommateurs.",
    packaging: "Emballage Premium",
    packagingDesc: "Livraison express avec emballage de colis sécurisé.",
    wishlistLabel: "Ajouter à la Liste",
    compareLabel: "Comparer",
    ratingSuffix: "Étoiles d'évaluation",
    verifiedBullets: [
      "Partenaire Marchand Validé StockFlow",
      "Paiement 100% Sécurisé & Acheminement en Direct",
      "Garantie de la Marque Officielle & Retours Couverts"
    ]
  }
};

// Helper to format currency with proper thousands separators
// Helper to format currency with proper thousands separators
const formatPrice = (value, currencyCode = 'TZS') => {
  try {
    return new Intl.NumberFormat('en-TZ', {
      style: 'currency',
      currency: currencyCode || 'TZS',
      minimumFractionDigits: 0
    }).format(value);
  } catch (e) {
    return new Intl.NumberFormat('en-TZ', {
      style: 'currency',
      currency: 'TZS',
      minimumFractionDigits: 0
    }).format(value);
  }
};

export default function ProductDetailPage({ productId, onAddToCart, currentLang = "Swahili", onBack, onProductSelect }) {
  const [product, setProduct] = useState(null);
  const [isLoading, setIsLoading] = useState(true);
  const [error, setError] = useState(null);
  const [activeThumb, setActiveThumb] = useState(0);
  const [quantity, setQuantity] = useState(1);
  const [copySuccess, setCopySuccess] = useState(false);
  const [isZoomed, setIsZoomed] = useState(false);
  const [isMagnified, setIsMagnified] = useState(false);
  const [isAddedToCart, setIsAddedToCart] = useState(false);
  const [timeLeft, setTimeLeft] = useState({ h: 8, m: 24, s: 45 });

  const langKey = localTranslations[currentLang] ? currentLang : "Swahili";
  const t = localTranslations[langKey];

  // Scroll to top when product changes
  useEffect(() => {
    window.scrollTo({ top: 0, behavior: 'smooth' });
  }, [productId]);

  // Ticking countdown timer logic
  useEffect(() => {
    const timer = setInterval(() => {
      setTimeLeft((prev) => {
        if (prev.s > 0) return { ...prev, s: prev.s - 1 };
        if (prev.m > 0) return { h: prev.h, m: prev.m - 1, s: 59 };
        if (prev.h > 0) return { h: prev.h - 1, m: 59, s: 59 };
        clearInterval(timer);
        return prev;
      });
    }, 1000);
    return () => clearInterval(timer);
  }, []);

  useEffect(() => {
    if (!productId) return;
    const fetchProduct = async () => {
      setIsLoading(true);
      setError(null);
      try {
        const response = await apiService.getExploreProductDetails(productId);
        if (response.status === 'success' && response.data) {
          setProduct(response.data);
          
          // Track for Recently Viewed
          try {
            const pData = response.data;
            const imgPath = pData.images?.[0] 
              ? `${STORAGE_BASE_URL}/${pData.images[0].image_path}` 
              : "https://images.unsplash.com/photo-1542838132-92c53300491e?auto=format&fit=crop&q=80&w=100";
            
            let history = JSON.parse(localStorage.getItem('recentlyViewed') || '[]');
            history = history.filter(item => item.id !== pData.id);
            history.unshift({
              id: pData.id,
              name: pData.name,
              price: pData.sell_price,
              image: imgPath
            });
            localStorage.setItem('recentlyViewed', JSON.stringify(history.slice(0, 10)));
          } catch(e) { console.warn("Failed to save history", e); }
          
        } else {
          throw new Error("Failed to load product");
        }
      } catch (err) {
        console.error("Error loading product details:", err);
        setError(err.message || "Failed to load product details.");
      } finally {
        setIsLoading(false);
      }
    };
    fetchProduct();
  }, [productId]);

  useEffect(() => {
    window.scrollTo(0, 0);
  }, []);

  const handleShareLink = () => {
    const shareUrl = window.location.href;
    const phone = product?.branch?.business?.phone || product?.branch?.phone || product?.business?.phone || '255712345678';

    // Construct WhatsApp message
    const message = currentLang === 'English'
      ? `Hi, I'm interested in this product: ${name}\n\nCheck it out here: ${shareUrl}`
      : currentLang === 'French'
        ? `Bonjour, je suis intéressé par ce produit : ${name}\n\nDécouvrez-le ici : ${shareUrl}`
        : `Habari, nimevutiwa na bidhaa hii: ${name}\n\nIangalie hapa: ${shareUrl}`;

    const encoded = encodeURIComponent(message);
    const cleanedPhone = phone.replace(/[^0-9]/g, '');
    window.open(`https://wa.me/${cleanedPhone}?text=${encoded}`, '_blank');
  };

  const resolveImageUrl = (img) => {
    if (!img) return "https://images.unsplash.com/photo-1542838132-92c53300491e?auto=format&fit=crop&q=80&w=1000";
    let imgUrl = typeof img === 'object' ? img.url : img;
    if (!imgUrl || typeof imgUrl !== 'string') return "https://images.unsplash.com/photo-1542838132-92c53300491e?auto=format&fit=crop&q=80&w=1000";
    if (imgUrl.startsWith('http://') || imgUrl.startsWith('https://')) return imgUrl;
    return `${STORAGE_BASE_URL}/${imgUrl}`;
  };

  if (isLoading) {
    return (
      <div className="product-details-container details-loading-wrapper">
        <div className="spinner-border" role="status" style={{ width: '3.5rem', height: '3.5rem', border: '5px solid var(--border)', borderTop: '5px solid var(--accent)', borderRadius: '50%', animation: 'spin 1s linear infinite' }}></div>
        <style>{`@keyframes spin { 0% { transform: rotate(0deg); } 100% { transform: rotate(360deg); } }`}</style>
        <p className="loading-message-text">{t.loading}</p>
      </div>
    );
  }

  if (error || !product) {
    return (
      <div className="product-details-container details-error-wrapper">
        <i className="fas fa-exclamation-circle error-icon-pulse"></i>
        <h3>{t.errorTitle}</h3>
        <p>{error || "The requested item is not currently active on the storefront."}</p>
        <button className="back-error-home-btn" onClick={onBack}>
          <i className="fas fa-arrow-left"></i> {t.backBtn}
        </button>
      </div>
    );
  }

  // Parse product descriptions and values
  const desc = product.descriptions && product.descriptions.length > 0 ? product.descriptions[0] : null;
  const name = desc?.title || product.name || "StockFlow Item";

  const parsedPrice = parseFloat(product.sell_price || 0);
  const currencyCode = product.branch?.business?.setting?.currency || 'TZS';
  const priceStr = formatPrice(parsedPrice, currencyCode);
  const originalVal = formatPrice(parsedPrice * 1.4, currencyCode);
  const fullDesc = desc?.full_description || desc?.short_description || product.description || "Live synchronized StockFlow inventory item.";

  const isLoungeOrBar = () => {
    if (!product) return false;
    const category = product.business?.category?.name || product.branch?.business?.category?.name || product.category?.name || "";
    const c = category.toLowerCase();
    return c.includes('lounge') || c.includes('bar') || c.includes('club');
  };
  const isMenuMode = isLoungeOrBar();

  const getGalleryImages = () => {
    const list = [];
    if (product.image) {
      list.push(resolveImageUrl(product.image));
    }
    if (desc && Array.isArray(desc.images)) {
      desc.images.forEach(img => {
        const resolved = resolveImageUrl(img);
        if (resolved && !list.includes(resolved)) {
          list.push(resolved);
        }
      });
    }
    if (list.length === 0) {
      list.push("https://images.unsplash.com/photo-1542838132-92c53300491e?auto=format&fit=crop&q=80&w=1000");
    }
    return list;
  };

  const thumbs = getGalleryImages();
  const resolvedThumb = thumbs[activeThumb] || resolveImageUrl(product.image);

  const handleWhatsAppOrder = () => {
    const text = encodeURIComponent(
      `Habari StockFlow! I would like to order: ${name} (Quantity: ${quantity}) for ${priceStr} directly from ${product.branch?.name || 'Live Merchant'}.`
    );
    window.open(`https://wa.me/255712345678?text=${text}`, '_blank');
  };

  const handleAddToCartClick = () => {
    const cartProd = {
      id: product.id,
      name: name,
      price: priceStr,
      originalPrice: originalVal,
      rating: product.trust_rating || "3.5",
      reviews: ((product.likes_count || 0) + (product.completed_orders_count || 0)) || "0",
      badge: desc?.tags?.[0] || null,
      image: resolvedThumb,
    };
    onAddToCart(cartProd, quantity);
    
    // Micro-Interaction: Add to Cart Animation
    setIsAddedToCart(true);
    setTimeout(() => setIsAddedToCart(false), 2000);
  };

  return (
    <>
      <section className="product-details-section">
        <div className="product-details-page-view">
          <div className="details-navigation-header">
            <button className="details-back-arrow-btn" onClick={onBack} type="button">
              <i className="fas fa-arrow-left"></i> {t.backBtn}
            </button>
          </div>

          <div className="product-details-grid">

            {/* COLUMN 1: Gallery Section */}
            <div className="details-gallery-column">
              <div className="details-display-card-wrapper">
                {thumbs.length > 1 && (
                  <>
                    <button
                      className="gallery-nav-btn gallery-prev-btn"
                      onClick={(e) => { e.stopPropagation(); setActiveThumb((prev) => (prev === 0 ? thumbs.length - 1 : prev - 1)); }}
                      type="button"
                      aria-label="Previous image"
                    >
                      <i className="fas fa-chevron-left"></i>
                    </button>
                    <button
                      className="gallery-nav-btn gallery-next-btn"
                      onClick={(e) => { e.stopPropagation(); setActiveThumb((prev) => (prev === thumbs.length - 1 ? 0 : prev + 1)); }}
                      type="button"
                      aria-label="Next image"
                    >
                      <i className="fas fa-chevron-right"></i>
                    </button>

                    <span className="gallery-index-badge">
                      {activeThumb + 1} / {thumbs.length}
                    </span>
                  </>
                )}

                <img
                  src={resolvedThumb}
                  alt={name}
                  className="details-main-showcase-image"
                  onClick={() => setIsZoomed(true)}
                  title="Bonyeza kukuza picha"
                />

                <button
                  className="details-share-float-btn"
                  onClick={(e) => { e.stopPropagation(); handleShareLink(); }}
                  type="button"
                  title="Share via WhatsApp"
                  style={{ backgroundColor: '#25D366', color: 'white', borderColor: '#25D366' }}
                >
                  <i className="fab fa-whatsapp" style={{ fontSize: '1.2rem' }}></i>
                </button>
              </div>

              <div className="details-thumbnails-gallery">
                {thumbs.map((img, idx) => (
                  <button
                    key={idx}
                    className={`details-thumb-button ${activeThumb === idx ? 'is-active-border' : ''}`}
                    onClick={() => setActiveThumb(idx)}
                    type="button"
                  >
                    <img src={img} alt={`Thumbnail ${idx + 1}`} className="details-thumb-img" />
                  </button>
                ))}
              </div>
            </div>

            {/* COLUMN 2: Specifications, Timer and Actions Column */}
            <div className="details-specification-column">
              <div className="specs-category-badge-row">
                <span className="specs-main-category-tag">
                  {product.category?.name || "Retail Store"}
                </span>
                <span className="specs-live-pill">
                  <span className="live-pulse-dot"></span> {t.inStock}
                </span>
              </div>

              <h1 className="specs-product-title">{name}</h1>

              {/* Elegant Ratings Line adapted from modal style */}
              {!isMenuMode && (
                <div className="modal-ratings-sku-line" style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', fontSize: '13px', color: 'var(--text)', opacity: 0.85 }}>
                  <div className="ratings-stars">
                    <i className="fas fa-star" style={{ color: '#f59e0b', marginRight: '3px' }}></i>
                    <i className="fas fa-star" style={{ color: '#f59e0b', marginRight: '3px' }}></i>
                    <i className="fas fa-star" style={{ color: '#f59e0b', marginRight: '3px' }}></i>
                    <i className="fas fa-star" style={{ color: '#f59e0b', marginRight: '3px' }}></i>
                    <i className="fas fa-star-half-alt" style={{ color: '#f59e0b', marginRight: '3px' }}></i>
                    <strong style={{ color: 'var(--text-h)', fontWeight: '700', marginLeft: '4px' }}> {product.trust_rating || "3.5"} {t.ratingSuffix}</strong>
                    <span> ({((product.likes_count || 0) + (product.completed_orders_count || 0)) || "0"})</span>
                  </div>
                  <span className="sku-label" style={{ fontWeight: '500' }}>SKU: <strong style={{ color: 'var(--accent)', fontWeight: '700' }}>SF-{product.id}09-TZ</strong></span>
                </div>
              )}

              {desc?.tags && Array.isArray(desc.tags) && desc.tags.length > 0 && (
                <div className="product-tags-row">
                  {desc.tags.map((tag, idx) => (
                    <span key={idx} className="product-pill-tag">
                      <i className="fas fa-tag"></i> {tag}
                    </span>
                  ))}
                </div>
              )}


              <div className="specs-price-matrix-row">
                <div>
                  <small className="price-matrix-label">{isMenuMode ? 'Food Price' : t.retailPrice}</small>
                  <div className="price-matrix-values">
                    <span className="price-matrix-active">{priceStr}</span>
                    {!isMenuMode && <span className="price-matrix-crossed">{originalVal}</span>}
                    {!isMenuMode && <span className="price-matrix-qty-lbl">/ Qty</span>}
                  </div>
                </div>
              </div>

              {/* Ticking Special Offer Countdown Box adapted from modal */}
              {!isMenuMode && (
                <div className="modal-special-offer-banner" style={{ background: 'var(--accent-bg)', border: '1.5px dashed var(--accent-border)', borderRadius: '14px', padding: '14px 20px', display: 'flex', alignItems: 'center', gap: '12px', flexWrap: 'wrap', boxSizing: 'border-box' }}>
                  <span className="offer-title" style={{ fontSize: '13.5px', fontWeight: '800', color: 'var(--text-h)' }}>{t.specialOffer}</span>
                  <div className="countdown-timer-box" style={{ display: 'flex', gap: '5px', alignItems: 'center', fontWeight: '800', color: 'var(--accent)', fontSize: '15px' }}>
                    <span className="timer-digit" style={{ background: 'var(--bg)', border: '1px solid var(--border)', borderRadius: '8px', padding: '3px 8px', fontSize: '13.5px', color: 'var(--text-h)', boxShadow: '0 2px 4px rgba(0,0,0,0.02)' }}>{String(timeLeft.h).padStart(2, '0')}</span> :
                    <span className="timer-digit" style={{ background: 'var(--bg)', border: '1px solid var(--border)', borderRadius: '8px', padding: '3px 8px', fontSize: '13.5px', color: 'var(--text-h)', boxShadow: '0 2px 4px rgba(0,0,0,0.02)' }}>{String(timeLeft.m).padStart(2, '0')}</span> :
                    <span className="timer-digit" style={{ background: 'var(--bg)', border: '1px solid var(--border)', borderRadius: '8px', padding: '3px 8px', fontSize: '13.5px', color: 'var(--text-h)', boxShadow: '0 2px 4px rgba(0,0,0,0.02)' }}>{String(timeLeft.s).padStart(2, '0')}</span>
                  </div>
                  <span className="offer-end-label" style={{ fontSize: '12px', fontWeight: '600', color: 'var(--text)' }}>{t.timerRemains}</span>
                </div>
              )}


              {!isMenuMode && (() => {
                const totalStock = parseInt(product.stocks_sum_quantity || 0, 10);
                const reservedStock = parseInt(product.pending_reserved_quantity || 0, 10);
                const actualStock = Math.max(0, totalStock - reservedStock);
                
                const alertLevel = parseInt(product.stock_alert_level || 5, 10);
                
                // Always render so spacing doesn't jump, but change style dramatically for low stock
                const isLowStock = actualStock <= alertLevel && actualStock > 0;
                const isOutOfStock = actualStock === 0;
                const progressPercent = isOutOfStock ? 0 : Math.min(100, Math.max(5, (actualStock / Math.max(alertLevel * 3, 20)) * 100));

                return (
                  <div className="modal-inventory-depletion-section" style={{ 
                    display: 'flex', flexDirection: 'column', 
                    backgroundColor: isOutOfStock ? 'rgba(156, 163, 175, 0.1)' : isLowStock ? 'rgba(239, 68, 68, 0.08)' : 'transparent', 
                    padding: isLowStock || isOutOfStock ? '14px' : '0', 
                    borderRadius: '10px', 
                    border: isOutOfStock ? '1px solid #d1d5db' : isLowStock ? '1.5px dashed #ef4444' : 'none', 
                    marginTop: isLowStock || isOutOfStock ? '15px' : '5px',
                    marginBottom: '10px'
                  }}>
                    <div className="depletion-label-line" style={{ 
                      display: 'flex', alignItems: 'center', gap: '8px', 
                      fontSize: isLowStock ? '14.5px' : '13.5px', 
                      fontWeight: '800', 
                      color: isOutOfStock ? '#6b7280' : isLowStock ? '#ef4444' : '#10b981', 
                      marginBottom: '10px', 
                      animation: isLowStock ? 'pulseText 2s infinite' : 'none' 
                    }}>
                      <i className={`fas ${isOutOfStock ? 'fa-times-circle' : isLowStock ? 'fa-fire' : 'fa-bolt'} warning-bolt-icon`} style={{ animation: 'boltFlickerDetail 1.5s infinite alternate' }}></i>
                      <span>
                        {isOutOfStock 
                          ? (currentLang === 'English' ? 'Out of Stock' : currentLang === 'French' ? 'Rupture de stock' : 'Mzigo Umeisha') 
                          : isLowStock 
                            ? (currentLang === 'English' ? 'Hurry! High Demand!' : currentLang === 'French' ? 'Vite ! Très Demandé !' : 'Wahi Haraka! Mzigo Unagombewa!') 
                            : t.inStock}
                      </span>
                    </div>
                    <style>{`
                      @keyframes boltFlickerDetail { 0% { opacity: 0.7; } 100% { opacity: 1; } }
                      @keyframes pulseText { 0%, 100% { opacity: 1; } 50% { opacity: 0.7; } }
                    `}</style>
                    <div className="depletion-progress-bar" style={{ width: '100%', height: '8px', backgroundColor: 'var(--border)', borderRadius: '4px', overflow: 'hidden', marginBottom: '8px' }}>
                      <div className="depletion-progress-fill" style={{ 
                        height: '100%', 
                        width: `${progressPercent}%`, 
                        background: isOutOfStock ? '#9ca3af' : isLowStock ? 'linear-gradient(90deg, #f87171 0%, #ef4444 100%)' : 'linear-gradient(90deg, #34d399 0%, #10b981 100%)', 
                        borderRadius: '4px',
                        transition: 'width 1s ease-in-out'
                      }}></div>
                    </div>
                    
                    {isOutOfStock ? (
                      <span className="available-units-label" style={{ fontSize: '13px', fontWeight: '700', color: '#6b7280' }}>
                        {currentLang === 'English' ? 'Please check back later or contact the seller.' : currentLang === 'French' ? 'Veuillez revenir plus tard ou contacter le vendeur.' : 'Tafadhali rudi baadaye au wasiliana na muuzaji.'}
                      </span>
                    ) : isLowStock ? (
                      <span className="available-units-label" style={{ fontSize: '13px', fontWeight: '700', color: '#ef4444' }}>
                        <i className="fas fa-exclamation-triangle" style={{ marginRight: '6px' }}></i>
                        {currentLang === 'English' ? `Only ${actualStock} ${product.unit?.name || ''} left - order soon!` : currentLang === 'French' ? `Plus que ${actualStock} ${product.unit?.name || ''} en stock - commandez vite !` : `Zimebaki ${actualStock} ${product.unit?.name || 'pekee'} stoo - Fanya manunuzi sasa!`}
                      </span>
                    ) : (
                      <span className="available-units-label" style={{ fontSize: '12px', fontWeight: '600', color: 'var(--text)', textAlign: 'left' }}>
                        {t.availableOnly} {actualStock} {product.unit?.name || ''}
                      </span>
                    )}
                  </div>
                );
              })()}

              {/* Checkout Adjustment Panel & Actions */}
              <div className="specs-checkout-adjustment-panel">
                <div className="quantity-adjustment-card">
                  <label className="quantity-adjustment-lbl">{t.quantity}</label>
                  <div className="quantity-counter-widget">
                    <button
                      className="counter-action-btn minus-btn"
                      onClick={() => setQuantity(prev => Math.max(1, prev - 1))}
                      type="button"
                    >
                      -
                    </button>
                    <span className="counter-display-value">{quantity}</span>
                    <button
                      className="counter-action-btn plus-btn"
                      onClick={() => setQuantity(prev => prev + 1)}
                      type="button"
                    >
                      +
                    </button>
                  </div>
                </div>

                <div className="checkout-action-buttons-stack">
                  <button
                    className={`checkout-add-to-cart-btn ${isAddedToCart ? 'added-success' : ''}`}
                    onClick={handleAddToCartClick}
                    type="button"
                    style={isAddedToCart ? { backgroundColor: '#10b981', color: 'white', borderColor: '#10b981' } : {}}
                  >
                    {isAddedToCart ? (
                      <><i className="fas fa-check"></i> Added</>
                    ) : (
                      <>{t.addToCart} <i className="fas fa-shopping-cart"></i></>
                    )}
                  </button>

                  <button
                    className="checkout-whatsapp-order-btn"
                    onClick={handleWhatsAppOrder}
                    type="button"
                  >
                    {t.buyNowWhatsApp} <i className="fab fa-whatsapp"></i>
                  </button>
                </div>

                {/* Auxiliary actions: wishlist, compare, share adapted from modal */}
                <div className="modal-auxiliary-actions" style={{ display: 'flex', gap: '10px', justifyContent: 'center', marginTop: '10px' }}>
                  <button className="aux-action-circle" title={t.wishlistLabel} style={{ width: '42px', height: '42px', borderRadius: '50%', border: '1px solid var(--border)', backgroundColor: 'var(--bg)', color: 'var(--text)', display: 'flex', alignItems: 'center', justifyContent: 'center', fontSize: '15px', cursor: 'pointer', transition: 'all 0.25s ease' }} type="button">
                    <i className="far fa-heart"></i>
                  </button>
                  <button className="aux-action-circle" title={t.compareLabel} style={{ width: '42px', height: '42px', borderRadius: '50%', border: '1px solid var(--border)', backgroundColor: 'var(--bg)', color: 'var(--text)', display: 'flex', alignItems: 'center', justifyContent: 'center', fontSize: '15px', cursor: 'pointer', transition: 'all 0.25s ease' }} type="button">
                    <i className="fas fa-random"></i>
                  </button>
                  <button className="aux-action-circle" title={t.shareBtn} onClick={handleShareLink} style={{ width: '42px', height: '42px', borderRadius: '50%', border: '1px solid var(--border)', backgroundColor: 'var(--bg)', color: 'var(--text)', display: 'flex', alignItems: 'center', justifyContent: 'center', fontSize: '15px', cursor: 'pointer', transition: 'all 0.25s ease' }} type="button">
                    <i className="fas fa-share-alt"></i>
                  </button>
                </div>
              </div>

              {/* Verified Bullet List items adapted from modal */}
              {!isMenuMode && (
                <ul className="modal-bullets-list" style={{ listStyle: 'none', padding: 0, margin: 0, display: 'flex', flexDirection: 'column', gap: '8px', borderTop: '1px dashed var(--border)', paddingTop: '18px' }}>
                  {t.verifiedBullets.map((bulletText, idx) => (
                    <li key={idx} style={{ fontSize: '13px', fontWeight: '600', color: 'var(--text)', position: 'relative', paddingLeft: '14px', textAlign: 'left' }}>
                      <span style={{ color: 'var(--accent)', fontSize: '16px', position: 'absolute', left: 0, top: '-2px' }}>•</span>
                      {bulletText}
                    </li>
                  ))}
                </ul>
              )}

              {/* Details Specifications */}
              <div className="specs-details-accordion-section">
                <h3 className="accordion-heading-text">{isMenuMode ? 'Food Description / Ingredients' : t.specifications}</h3>
                <p className="specs-detailed-description">{fullDesc}</p>

                {!isMenuMode && (
                  <div className="specs-technical-attributes-grid">
                    {product.sku && (
                      <div className="attribute-card">
                        <span className="attribute-lbl">{t.skuLabel}</span>
                        <strong className="attribute-val">{product.sku}</strong>
                      </div>
                    )}
                    {product.unit?.name && (
                      <div className="attribute-card">
                        <span className="attribute-lbl">{t.unitLabel}</span>
                        <strong className="attribute-val">{product.unit.name}</strong>
                      </div>
                    )}
                    <div className="attribute-card">
                      <span className="attribute-lbl">{t.alertLabel}</span>
                      <strong className="attribute-val text-success" style={{ color: 'var(--accent)' }}>Active / Online</strong>
                    </div>
                  </div>
                )}

                {/* Dynamic Specifications Table */}
                {!isMenuMode && (() => {
                  let specsObj = desc?.specifications;
                  if (typeof specsObj === 'string') {
                    try { specsObj = JSON.parse(specsObj); } catch(e) {}
                  }
                  
                  let parsedSpecs = [];
                  if (Array.isArray(specsObj)) {
                    parsedSpecs = specsObj.map(s => {
                      if (s && typeof s === 'object') {
                        if ('key' in s && 'value' in s) return [s.key, s.value];
                        return Object.entries(s)[0];
                      }
                      return [null, s];
                    }).filter(Boolean);
                  } else if (specsObj && typeof specsObj === 'object') {
                    parsedSpecs = Object.entries(specsObj);
                  }

                  if (parsedSpecs.length === 0) return null;

                  return (
                    <div className="specs-dynamic-table-container animate-fade-in">
                      <h4 className="specs-dynamic-table-heading">
                        <i className="fas fa-list-ul"></i> Sifa na Tabia (Specifications)
                      </h4>
                      <div className="specs-dynamic-elegant-table">
                        {parsedSpecs.map(([key, val], idx) => (
                          <div key={idx} className="specs-dynamic-table-row">
                            <span className="specs-dynamic-row-key">{key || "Sifa"}</span>
                            <span className="specs-dynamic-row-val">{val}</span>
                          </div>
                        ))}
                      </div>
                    </div>
                  );
                })()}
              </div>
            </div>

            {/* COLUMN 3: Right Guarantee Sidebar Section adapted from modal */}
            {!isMenuMode && (
              <div className="product-modal-right-guarantees">

                {/* Merchant Header Details */}
                <div className="modal-merchant-card" style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', borderBottom: '1px solid var(--border)', paddingBottom: '18px', marginBottom: '18px' }}>
                  <div className="merchant-info-block" style={{ display: 'flex', alignItems: 'center', gap: '10px', minWidth: 0, flex: 1, paddingRight: '10px' }}>
                    <div className="merchant-logo-badge" style={{ width: '36px', height: '36px', minWidth: '36px', borderRadius: '50%', backgroundColor: 'var(--accent-bg)', color: 'var(--accent)', display: 'flex', alignItems: 'center', justifyContent: 'center', fontSize: '15px', flexShrink: 0 }}>
                      <i className="fas fa-store"></i>
                    </div>
                    <div className="merchant-text-group" style={{ display: 'flex', flexDirection: 'column', alignItems: 'flex-start', minWidth: 0, flex: 1 }}>
                      <span className="merchant-by-prefix" style={{ fontSize: '10px', color: 'var(--text)', opacity: 0.7, lineHeight: 1, fontWeight: '500' }}>{t.byPrefix}</span>
                      <span className="merchant-name-text" style={{ fontSize: '13px', fontWeight: '750', color: 'var(--text-h)', lineHeight: 1.2, wordBreak: 'break-word', overflowWrap: 'break-word', whiteSpace: 'normal', display: 'block', maxWidth: '100%' }}>{product.branch?.name || "StockFlow Merchant"}</span>
                    </div>
                  </div>
                  <button className="merchant-view-store-btn" style={{ border: '1.5px solid var(--accent)', backgroundColor: 'transparent', color: 'var(--accent)', fontWeight: '800', padding: '6px 14px', borderRadius: '20px', fontSize: '11px', cursor: 'pointer', transition: 'all 0.25s ease', flexShrink: 0, whiteSpace: 'nowrap' }} type="button">{t.viewStore}</button>
                </div>

                {/* Standard Guarantees column layout */}
                <div className="modal-guarantees-list" style={{ display: 'flex', flexDirection: 'column', gap: '16px', textAlign: 'left' }}>
                  <div className="guarantee-row-item" style={{ display: 'flex', gap: '12px', alignItems: 'flex-start' }}>
                    <div className="guarantee-icon-wrapper" style={{ color: 'var(--accent)', fontSize: '16px', marginTop: '2px' }}><i className="fas fa-truck"></i></div>
                    <div className="guarantee-text-block" style={{ display: 'flex', flexDirection: 'column', alignItems: 'flex-start' }}>
                      <strong className="guarantee-title" style={{ fontSize: '12.5px', fontWeight: '800', color: 'var(--text-h)' }}>{t.fastDelivery}</strong>
                      <p className="guarantee-desc" style={{ fontSize: '11px', color: 'var(--text)', opacity: 0.9, margin: 0 }}>{t.fastDeliveryDesc}</p>
                    </div>
                  </div>

                  <div className="guarantee-row-item" style={{ display: 'flex', gap: '12px', alignItems: 'flex-start' }}>
                    <div className="guarantee-icon-wrapper" style={{ color: 'var(--accent)', fontSize: '16px', marginTop: '2px' }}><i className="fas fa-undo-alt"></i></div>
                    <div className="guarantee-text-block" style={{ display: 'flex', flexDirection: 'column', alignItems: 'flex-start' }}>
                      <strong className="guarantee-title" style={{ fontSize: '12.5px', fontWeight: '800', color: 'var(--text-h)' }}>{t.returns}</strong>
                      <p className="guarantee-desc" style={{ fontSize: '11px', color: 'var(--text)', opacity: 0.9, margin: 0 }}>{t.returnsDesc}</p>
                    </div>
                  </div>

                  <div className="guarantee-row-item" style={{ display: 'flex', gap: '12px', alignItems: 'flex-start' }}>
                    <div className="guarantee-icon-wrapper" style={{ color: 'var(--accent)', fontSize: '16px', marginTop: '2px' }}><i className="fas fa-map-marker-alt"></i></div>
                    <div className="guarantee-text-block" style={{ display: 'flex', flexDirection: 'column', alignItems: 'flex-start' }}>
                      <strong className="guarantee-title" style={{ fontSize: '12.5px', fontWeight: '800', color: 'var(--text-h)' }}>{t.pickup}</strong>
                      <p className="guarantee-desc" style={{ fontSize: '11px', color: 'var(--text)', opacity: 0.9, margin: 0 }}>{t.pickupDesc}</p>
                    </div>
                  </div>

                  <div className="guarantee-row-item" style={{ display: 'flex', gap: '12px', alignItems: 'flex-start' }}>
                    <div className="guarantee-icon-wrapper" style={{ color: 'var(--accent)', fontSize: '16px', marginTop: '2px' }}><i className="fas fa-credit-card"></i></div>
                    <div className="guarantee-text-block" style={{ display: 'flex', flexDirection: 'column', alignItems: 'flex-start' }}>
                      <strong className="guarantee-title" style={{ fontSize: '12.5px', fontWeight: '800', color: 'var(--text-h)' }}>{t.payment}</strong>
                      <p className="guarantee-desc" style={{ fontSize: '11px', color: 'var(--text)', opacity: 0.9, margin: 0 }}>{t.paymentDesc}</p>
                    </div>
                  </div>

                  <div className="guarantee-row-item" style={{ display: 'flex', gap: '12px', alignItems: 'flex-start' }}>
                    <div className="guarantee-icon-wrapper" style={{ color: 'var(--accent)', fontSize: '16px', marginTop: '2px' }}><i className="fas fa-check-circle"></i></div>
                    <div className="guarantee-text-block" style={{ display: 'flex', flexDirection: 'column', alignItems: 'flex-start' }}>
                      <strong className="guarantee-title" style={{ fontSize: '12.5px', fontWeight: '800', color: 'var(--text-h)' }}>{t.warranty}</strong>
                      <p className="guarantee-desc" style={{ fontSize: '11px', color: 'var(--text)', opacity: 0.9, margin: 0 }}>{t.warrantyDesc}</p>
                    </div>
                  </div>

                  <div className="guarantee-row-item" style={{ display: 'flex', gap: '12px', alignItems: 'flex-start' }}>
                    <div className="guarantee-icon-wrapper" style={{ color: 'var(--accent)', fontSize: '16px', marginTop: '2px' }}><i className="fas fa-box"></i></div>
                    <div className="guarantee-text-block" style={{ display: 'flex', flexDirection: 'column', alignItems: 'flex-start' }}>
                      <strong className="guarantee-title" style={{ fontSize: '12.5px', fontWeight: '800', color: 'var(--text-h)' }}>{t.packaging}</strong>
                      <p className="guarantee-desc" style={{ fontSize: '11px', color: 'var(--text)', opacity: 0.9, margin: 0 }}>{t.packagingDesc}</p>
                    </div>
                  </div>
                </div>

              </div>
            )}

          </div>
        </div>
      </section>

      {product?.branch?.id && (
        <RecommendedGrid
          onAddToCart={onAddToCart}
          onProductSelect={onProductSelect}
          currentLang={currentLang}
          branchId={product.branch.id}
        />
      )}

      {/* PREMIUM LIGHTBOX OVERLAY */}
      {isZoomed && (
        <div className="product-lightbox-overlay" onClick={() => { setIsZoomed(false); setIsMagnified(false); }}>
          <button className="lightbox-close-btn" onClick={(e) => { e.stopPropagation(); setIsZoomed(false); setIsMagnified(false); }}>
            <i className="fas fa-times"></i>
          </button>

          {thumbs.length > 1 && (
            <>
              <button
                className="lightbox-nav-btn lightbox-prev-btn"
                onClick={(e) => {
                  e.stopPropagation();
                  setActiveThumb((prev) => (prev === 0 ? thumbs.length - 1 : prev - 1));
                }}
                type="button"
                aria-label="Previous image"
              >
                <i className="fas fa-chevron-left"></i>
              </button>
              <button
                className="lightbox-nav-btn lightbox-next-btn"
                onClick={(e) => {
                  e.stopPropagation();
                  setActiveThumb((prev) => (prev === thumbs.length - 1 ? 0 : prev + 1));
                }}
                type="button"
                aria-label="Next image"
              >
                <i className="fas fa-chevron-right"></i>
              </button>

              <span className="lightbox-index-badge">
                {activeThumb + 1} / {thumbs.length}
              </span>
            </>
          )}

          <div className="lightbox-image-wrapper">
            <img
              src={resolvedThumb}
              alt="Zoomed Product"
              className={`lightbox-zoomed-image ${isMagnified ? 'is-magnified' : ''}`}
              onClick={(e) => { e.stopPropagation(); setIsMagnified(!isMagnified); }}
            />
          </div>
        </div>
      )}

      {/* Sticky Mobile Bottom Navigation/Checkout Bar */}
      <div className="mobile-sticky-checkout-bar">
        <div className="sticky-price-qty-block">
          <span className="sticky-price">{priceStr}</span>
          <div className="sticky-qty-controls">
            <button type="button" className="sticky-qty-btn" onClick={() => setQuantity(prev => Math.max(1, prev - 1))}>-</button>
            <span className="sticky-qty-val">{quantity}</span>
            <button type="button" className="sticky-qty-btn" onClick={() => setQuantity(prev => prev + 1)}>+</button>
          </div>
        </div>
        <div className="sticky-action-buttons">
          <button 
            className="sticky-cart-btn" 
            onClick={handleAddToCartClick} 
            type="button" 
            title={t.addToCart}
            style={isAddedToCart ? { backgroundColor: '#10b981', color: 'white' } : {}}
          >
            {isAddedToCart ? <i className="fas fa-check"></i> : <i className="fas fa-shopping-cart"></i>}
          </button>
          <button className="sticky-whatsapp-btn" onClick={handleWhatsAppOrder} type="button">
            {t.buyNowWhatsApp} <i className="fab fa-whatsapp" style={{ fontSize: '1.2rem' }}></i>
          </button>
        </div>
      </div>
      
      <Footer currentLang={currentLang} />
    </>
  );
}
