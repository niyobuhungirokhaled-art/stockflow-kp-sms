import React, { useState, useEffect } from 'react';
import { translations } from '../services/translations';
import { apiService, STORAGE_BASE_URL } from '../services/apiService';
import { SkeletonGrid } from './SkeletonLoader';
import './ServicesGrid.css';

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

const localTranslations = {
  English: {
    loading: "Loading Premium Services...",
    errorTitle: "An Error Occurred",
    noServices: "No Services Found",
    noServicesDesc: "Please try searching with a different name or check back later.",
    servicesTitle: "Available Services",
    servicesDesc: "Discover our high-quality premium services. Choose what you need and place an order.",
    noExtraDesc: "No additional description available for this service.",
    generalService: "General Service",
    partner: "StockFlow Partner",
    min: "Min"
  },
  Swahili: {
    loading: "Inapakia Huduma...",
    errorTitle: "Hitilafu Imelikutokea",
    noServices: "Hakuna Huduma Zilizopatikana",
    noServicesDesc: "Tafadhali jaribu kutafuta kwa jina jingine au angalia baadaye.",
    servicesTitle: "Huduma Zinazotolewa",
    servicesDesc: "Gundua huduma zetu bora na zenye kiwango cha juu. Chagua unayohitaji kisha weka oda.",
    noExtraDesc: "Hakuna maelezo ya ziada kwa huduma hii.",
    generalService: "Huduma ya Kawaida",
    partner: "Mshirika wa StockFlow",
    min: "Dak"
  },
  French: {
    loading: "Chargement des services...",
    errorTitle: "Une erreur est survenue",
    noServices: "Aucun service trouvé",
    noServicesDesc: "Veuillez essayer de chercher avec un autre nom ou revenez plus tard.",
    servicesTitle: "Services Disponibles",
    servicesDesc: "Découvrez nos services haut de gamme. Choisissez ce dont vous avez besoin et passez commande.",
    noExtraDesc: "Aucune description supplémentaire disponible pour ce service.",
    generalService: "Service Général",
    partner: "Partenaire StockFlow",
    min: "Min"
  }
};

export default function ServicesGrid({ onServiceSelect, searchQuery = "", currentLang = "Swahili", branchId }) {
  const t = localTranslations[currentLang] || localTranslations['Swahili'];
  const [loadedServices, setLoadedServices] = useState([]);
  const [shopInfo, setShopInfo] = useState(null);
  const [isLoading, setIsLoading] = useState(false);
  const [error, setError] = useState(null);

  useEffect(() => {
    const fetchServices = async () => {
      setIsLoading(true);
      setError(null);
      try {
        if (branchId) {
          const response = await apiService.getShopDetails(branchId);
          if (response.status === 'success' && response.data) {
            setShopInfo(response.data.shop);
            setLoadedServices(response.data.services || []);
          } else {
            throw new Error("Failed to fetch branch details");
          }
        } else {
          const response = await apiService.getExploreServices();
          if (response.status === 'success') {
            const svcList = Array.isArray(response.data) ? response.data : (response.data.data || []);
            setLoadedServices(svcList);
            setShopInfo(null);
          } else {
            throw new Error("Failed to fetch explore services");
          }
        }
      } catch (err) {
        console.error("Error loading services data:", err);
        setError(err.message || "Failed to load services.");
      } finally {
        setIsLoading(false);
      }
    };

    fetchServices();
  }, [branchId]);

  const resolveImageUrl = (img) => {
    if (!img) return null;
    let imgUrl = typeof img === 'object' ? (img.image_path || img.url) : img;
    if (!imgUrl || typeof imgUrl !== 'string') return null;
    if (imgUrl.startsWith('http://') || imgUrl.startsWith('https://')) return imgUrl;
    return `${STORAGE_BASE_URL}/${imgUrl}`;
  };

  const normalizedServices = loadedServices.map((s) => {
    if (!s) return null;
    const parsedCost = parseFloat(s.cost || 0);
    const currencyCode = s.business?.setting?.currency || s.branch?.business?.setting?.currency || 'TZS';
    
    let primaryImage = null;
    if (s.images && s.images.length > 0) {
      primaryImage = s.images.find(img => img.is_primary)?.image_path || s.images[0].image_path;
    }

    return {
      id: s.id,
      name: s.name,
      category: s.category?.name || t.generalService,
      merchant: shopInfo?.name || s.branch?.name || s.branch?.business?.name || t.partner,
      cost: formatPrice(parsedCost, currencyCode),
      duration: s.duration,
      description: s.description || "",
      image: resolveImageUrl(primaryImage || s.image),
      images: s.images || [],
      branch: s.branch || shopInfo || null,
      rawObj: s
    };
  }).filter(Boolean);

  const filteredServices = normalizedServices.filter(s => {
    if (!s) return false;
    const sName = (s.name || "").toLowerCase();
    const sDesc = (s.description || "").toLowerCase();
    const sMerchant = (s.merchant || "").toLowerCase();
    const q = (searchQuery || "").toLowerCase();
    return sName.includes(q) || sDesc.includes(q) || sMerchant.includes(q);
  });

  if (isLoading) {
    return (
      <section className="services-grid-section" style={{ minHeight: '350px' }}>
        <div className="container-fluid custom-container">
          <div className="section-header text-center mb-5">
            <h2 className="section-title fw-bold" style={{ fontSize: '2.5rem', color: 'var(--text-dark)' }}>
              {t.servicesTitle}
            </h2>
            <p className="section-subtitle text-muted" style={{ fontSize: '1.1rem' }}>
              {t.loading}
            </p>
          </div>
          <SkeletonGrid count={4} />
        </div>
      </section>
    );
  }

  if (error) {
    return (
      <section className="services-grid-section" style={{ minHeight: '300px', display: 'flex', alignItems: 'center', justifyContent: 'center' }}>
        <div style={{ textAlign: 'center', padding: '2rem', background: '#fff0f0', borderRadius: '16px', border: '1px solid #ffcccc' }}>
          <i className="fas fa-exclamation-circle text-danger" style={{ fontSize: '2.5rem', marginBottom: '1rem' }}></i>
          <h3 style={{ color: '#dc3545', marginBottom: '0.5rem' }}>{t.errorTitle}</h3>
          <p style={{ color: '#6c757d', margin: 0 }}>{error}</p>
        </div>
      </section>
    );
  }

  if (filteredServices.length === 0) {
    return (
      <section className="services-grid-section" style={{ padding: '3rem 1rem', textAlign: 'center' }}>
        <div style={{ background: '#f8f9fa', borderRadius: '16px', padding: '3rem', maxWidth: '600px', margin: '0 auto' }}>
          <i className="fas fa-tools text-muted mb-3" style={{ fontSize: '3rem', opacity: 0.5 }}></i>
          <h4>{t.noServices}</h4>
          <p className="text-muted">{t.noServicesDesc}</p>
        </div>
      </section>
    );
  }

  return (
    <section className="services-grid-section" style={{ paddingBottom: '100px', width: '100%', display: 'flex', justifyContent: 'center' }}>
      <div className="services-container" style={{ maxWidth: '1400px', width: '100%', padding: '0 24px', boxSizing: 'border-box' }}>
      <div className="services-header position-relative" style={{ display: 'flex', flexDirection: 'column', alignItems: 'center', justifyContent: 'center', textAlign: 'center', marginBottom: '40px', paddingBottom: '20px', borderBottom: '1px solid #f0f0f2', marginTop: '20px' }}>
         <div style={{ display: 'flex', flexDirection: 'column', alignItems: 'center' }}>
           <h2 className="fw-bold mb-2" style={{ fontSize: '32px', color: '#0d0b14', letterSpacing: '-0.8px', fontFamily: "'Outfit', system-ui, -apple-system, BlinkMacSystemFont, sans-serif", margin: 0, fontWeight: 800 }}>
             <span style={{ 
               background: 'linear-gradient(135deg, #10b981 0%, #3b82f6 100%)', 
               WebkitBackgroundClip: 'text', 
               WebkitTextFillColor: 'transparent',
               marginRight: '8px'
             }}>
               <i className="fas fa-layer-group"></i>
             </span>
             {t.servicesTitle}
           </h2>
           <p className="mb-0 mt-2" style={{ fontSize: '1rem', color: '#64748b', maxWidth: '600px', lineHeight: '1.5' }}>
             {t.servicesDesc}
           </p>
         </div>
      </div>

      <div className="services-list-container">
        {filteredServices.map(service => (
          <div className="service-showcase-card" key={service.id} onClick={() => onServiceSelect(service.id, service)}>
            <div className="service-image-wrapper">
              <i className="fas fa-tools service-fallback-icon"></i>
              {service.image && (
                <img 
                  src={service.image} 
                  alt={service.name} 
                  className="service-main-image" 
                  onError={(e) => {
                    e.target.onerror = null;
                    e.target.style.display = 'none';
                  }}
                />
              )}
              <div className="service-badge-floating">{service.category}</div>
            </div>
            
            <div className="service-info-block">
              <div className="service-merchant-tag">
                <i className="fas fa-store"></i> {service.merchant}
              </div>
              
              <h3 className="service-title-text" title={service.name}>{service.name}</h3>
              
              <p className="service-description-text line-clamp-2">
                {service.description || t.noExtraDesc}
              </p>

              <div className="service-footer-row">
                <div className="service-price-block">
                  {service.cost && service.cost.includes('TSh') ? (
                    <>
                      <span className="currency-symbol">TSh</span>
                      <span className="price-value">{service.cost.replace('TSh', '').trim()}</span>
                    </>
                  ) : (
                    <span className="price-value">{service.cost}</span>
                  )}
                </div>
                {service.duration && (
                  <div className="service-duration-pill">
                    <i className="far fa-clock"></i> {service.duration} {t.min}
                  </div>
                )}
              </div>
            </div>
          </div>
        ))}
      </div>
      </div>
    </section>
  );
}
