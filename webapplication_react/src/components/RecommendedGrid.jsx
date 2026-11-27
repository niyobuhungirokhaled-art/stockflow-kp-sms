import React, { useState, useEffect } from 'react';
import { translations } from '../services/translations';
import { apiService, STORAGE_BASE_URL } from '../services/apiService';
import { SkeletonGrid } from './SkeletonLoader';
import './RecommendedGrid.css';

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

export default function RecommendedGrid({ onAddToCart, onProductSelect, searchQuery = "", currentLang = "Swahili", branchId, likedProducts = [], onToggleLike, showWishlistOnly = false }) {
  const [activeTab, setActiveTab] = useState("All");
  const [selectedProduct, setSelectedProduct] = useState(null);
  const [expandedDesc, setExpandedDesc] = useState({});

  const toggleDesc = (e, id) => {
    e.stopPropagation();
    setExpandedDesc(prev => ({ ...prev, [id]: !prev[id] }));
  };

  const [loadedProducts, setLoadedProducts] = useState([]);
  const [shopInfo, setShopInfo] = useState(null);
  const [categoriesList, setCategoriesList] = useState([]);
  const [isLoading, setIsLoading] = useState(false);
  const [error, setError] = useState(null);

  // Fetch branch data once
  useEffect(() => {
    if (branchId) {
      const fetchBranchData = async () => {
        setIsLoading(true);
        try {
          const response = await apiService.getShopDetails(branchId);
          if (response.status === 'success' && response.data) {
            setShopInfo(response.data.shop);
            setLoadedProducts(response.data.products || []);
            if (Array.isArray(response.data.categories)) {
              setCategoriesList(response.data.categories);
            }
          } else {
            throw new Error("Failed to fetch branch details");
          }
        } catch (err) {
          setError(err.message || "Failed to load products.");
        } finally {
          setIsLoading(false);
        }
      }
      fetchBranchData();
    }
  }, [branchId]);

  // Fetch categories for explore once
  useEffect(() => {
    if (!branchId) {
      const fetchCats = async () => {
        try {
          const catResponse = await apiService.getShopCategories();
          if (catResponse.status === 'success' && Array.isArray(catResponse.data)) {
            setCategoriesList(catResponse.data);
          }
        } catch (e) { }
      }
      fetchCats();
    }
  }, [branchId]);

  // Fetch explore products with search/tab filters
  useEffect(() => {
    if (!branchId) {
      const fetchExploreData = async () => {
        setIsLoading(true);
        try {
          const params = {};
          if (searchQuery) params.search = searchQuery;
          if (activeTab && activeTab !== "All") params.category_name = activeTab;

          const response = await apiService.getExploreProducts(params);
          if (response.status === 'success') {
            const prodList = Array.isArray(response.data) ? response.data : (response.data.data || []);
            setLoadedProducts(prodList);
            setShopInfo(null);
          } else {
            throw new Error("Failed to fetch explore products");
          }
        } catch (err) {
          setError(err.message || "Failed to load products.");
        } finally {
          setIsLoading(false);
        }
      }

      const timeoutId = setTimeout(() => {
        fetchExploreData();
      }, 300);

      return () => clearTimeout(timeoutId);
    }
  }, [branchId, searchQuery, activeTab]);



  // Scroll visibility logic removed to prevent overlap with Location FAB

  const resolveImageUrl = (img) => {
    if (!img) return "https://images.unsplash.com/photo-1542838132-92c53300491e?auto=format&fit=crop&q=80&w=1000";
    let imgUrl = typeof img === 'object' ? img.url : img;
    if (!imgUrl || typeof imgUrl !== 'string') return "https://images.unsplash.com/photo-1542838132-92c53300491e?auto=format&fit=crop&q=80&w=1000";
    if (imgUrl.startsWith('http://') || imgUrl.startsWith('https://')) return imgUrl;
    return `${STORAGE_BASE_URL}/${imgUrl}`;
  };

  const normalizedProducts = loadedProducts.map((p) => {
    if (!p) return null;

    const desc = p.descriptions && p.descriptions.length > 0 ? p.descriptions[0] : null;
    const name = desc?.title || p.name || "StockFlow Item";

    const parsedPrice = parseFloat(p.sell_price || 0);
    const currencyCode = p.business?.setting?.currency || p.branch?.business?.setting?.currency || 'TZS';
    const priceStr = formatPrice(parsedPrice, currencyCode);
    const originalVal = formatPrice(parsedPrice * 1.4, currencyCode);

    let image = "https://images.unsplash.com/photo-1542838132-92c53300491e?auto=format&fit=crop&q=80&w=1000";
    if (desc && Array.isArray(desc.images) && desc.images.length > 0) {
      image = resolveImageUrl(desc.images[0]);
    } else if (p.image) {
      image = resolveImageUrl(p.image);
    }

    const tags = desc?.tags || [];
    const badge = tags.length > 0 ? tags[0] : null;

    const categoryName = p.category?.name || "Retail";
    const businessCategoryName = p.branch?.business?.category?.name || "Retail";

    return {
      id: p.id,
      name: name,
      category: categoryName,
      businessCategory: businessCategoryName,
      merchant: shopInfo?.name || p.branch?.name || "StockFlow Partner",
      price: priceStr,
      originalPrice: originalVal,
      rating: p.trust_rating || "3.5",
      reviews: ((p.likes_count || 0) + (p.completed_orders_count || 0)) || "0",
      badge: badge,
      badgeType: "new",
      image: image,
      images: desc?.images || [],
      description: desc?.full_description || desc?.short_description || p.description || ""
    };
  }).filter(Boolean);

  const availableCategories = new Set(
    normalizedProducts.map(p => ((branchId ? p.category : p.businessCategory) || "Retail").toLowerCase())
  );

  const tabs = Array.isArray(categoriesList) && categoriesList.length > 0
    ? ["All", ...categoriesList.map(cat => cat?.name || cat).filter(c => c && availableCategories.has(c.toLowerCase()))]
    : ["All", ...Array.from(new Set(normalizedProducts.map(p => (branchId ? p.category : p.businessCategory) || "Retail")))];


  const filteredProducts = normalizedProducts.filter(p => {
    if (!p) return false;
    if (showWishlistOnly && !likedProducts.includes(p.id)) return false;

    const pCategory = (branchId ? p.category : p.businessCategory) || "Retail";
    const pName = p.name || "";
    const pMerchant = p.merchant || "";

    const matchesCategory = activeTab === "All" || pCategory.toLowerCase() === activeTab.toLowerCase();
    const matchesSearch = pName.toLowerCase().includes((searchQuery || "").toLowerCase()) ||
      pMerchant.toLowerCase().includes((searchQuery || "").toLowerCase()) ||
      pCategory.toLowerCase().includes((searchQuery || "").toLowerCase());
    return matchesCategory && matchesSearch;
  });

  const activeLang = currentLang && translations[currentLang] ? currentLang : "Swahili";

  const isLoungeOrBar = () => {
    if (!shopInfo) return false;
    const category = shopInfo.business?.category?.name || shopInfo.category?.name || "";
    const c = category.toLowerCase();
    return c.includes('lounge') || c.includes('bar') || c.includes('club');
  };
  const isMenuMode = isLoungeOrBar();

  if (isLoading) {
    return (
      <section className="recommended-section" style={{ minHeight: '350px' }}>
        <div className="container-fluid custom-container">
          <div className="section-header text-center mb-5">
            <h2 className="section-title fw-bold" style={{ fontSize: '2.5rem', color: 'var(--text-dark)' }}>
              {translations[activeLang].recommendedProducts}
            </h2>
            <p className="section-subtitle text-muted" style={{ fontSize: '1.1rem' }}>
              Fetching Premium Storefront Catalog...
            </p>
          </div>
          <SkeletonGrid count={8} />
        </div>
      </section>
    );
  }

  if (error) {
    return (
      <section className="recommended-section" style={{ minHeight: '300px', display: 'flex', alignItems: 'center', justifyContent: 'center' }}>
        <div style={{ textAlign: 'center', padding: '2rem', background: '#fff0f0', borderRadius: '16px', border: '1px solid #ffcccc', maxWidth: '500px' }}>
          <i className="fas fa-exclamation-circle text-danger" style={{ fontSize: '2.5rem', marginBottom: '1rem' }}></i>
          <h3 style={{ color: '#dc3545', marginBottom: '0.5rem' }}>Storefront Unavailable</h3>
          <p style={{ color: '#6c757d', margin: 0 }}>{error}</p>
        </div>
      </section>
    );
  }

  return (
    <section className="recommended-section" style={{ paddingTop: shopInfo ? 0 : undefined, flexDirection: 'column', alignItems: 'center' }}>

      <div className="recommended-container">
        <div className="recommended-header">
          <div>
            {!shopInfo && (
              <h2 className="recommended-title" style={{ fontSize: '1.8rem', fontWeight: '800', color: '#1e293b' }}>
                {showWishlistOnly ? translations[activeLang].wishlist || "My Wishlist" : translations[activeLang].recommendedTitle}
              </h2>
            )}

            {!showWishlistOnly && (
              <div className="recommended-tabs-wrapper">
                <div className="recommended-tabs">
                  {tabs.map((tab, idx) => (
                    <button
                      key={idx}
                      className={`tab-filter-btn ${activeTab === tab ? 'is-active' : ''}`}
                      onClick={() => setActiveTab(tab)}
                      type="button"
                    >
                      {tab === "All" ? translations[activeLang].tabAll : tab}
                    </button>
                  ))}
                </div>
              </div>
            )}
          </div>
        </div>

        {isMenuMode ? (
          <div className="menu-list-showcase">
            {filteredProducts.length === 0 ? (
              <div className="empty-wishlist-state" style={{ textAlign: 'center', padding: '4rem 2rem', background: '#f8faf9', borderRadius: '16px', gridColumn: '1 / -1' }}>
                <i className={showWishlistOnly ? "far fa-heart" : "fas fa-glass-martini-alt"} style={{ fontSize: '3rem', color: '#cbd5e1', marginBottom: '1rem' }}></i>
                <h3 style={{ color: '#475569', marginBottom: '0.5rem', fontWeight: 600 }}>
                  {showWishlistOnly ? (currentLang === 'English' ? "No Liked Drinks" : "Hakuna Vinywaji Ulivyopenda") : (currentLang === 'English' ? "No Items Found" : "Hakuna Kilichopatikana")}
                </h3>
              </div>
            ) :
              filteredProducts.map((prod) => (
                <div className="menu-row-card animate-fade-in" key={prod.id}>
                  <div className="menu-row-left" onClick={() => onProductSelect(prod.id)}>
                    <div className="menu-row-img-wrap">
                      <img src={prod.image} alt={prod.name} className="menu-row-img" />
                    </div>
                    <div className="menu-row-info">
                      <h4 className="menu-row-title">{prod.name}</h4>
                      {prod.description && (
                        <div
                          className="menu-row-desc-container"
                          onClick={(e) => toggleDesc(e, prod.id)}
                          style={{
                            marginTop: '6px',
                            cursor: 'pointer',
                            backgroundColor: expandedDesc[prod.id] ? '#f8fafc' : 'transparent',
                            padding: expandedDesc[prod.id] ? '8px 12px' : '0',
                            borderRadius: '8px',
                            border: expandedDesc[prod.id] ? '1px solid #e2e8f0' : '1px solid transparent',
                            transition: 'all 0.2s ease-in-out'
                          }}
                        >
                          <p
                            className="menu-row-desc"
                            style={{
                              fontSize: expandedDesc[prod.id] ? '14px' : '13px',
                              color: expandedDesc[prod.id] ? '#334155' : '#64748b',
                              margin: 0,
                              lineHeight: 1.5,
                              display: expandedDesc[prod.id] ? 'block' : '-webkit-box',
                              WebkitLineClamp: expandedDesc[prod.id] ? 'unset' : 2,
                              WebkitBoxOrient: 'vertical',
                              overflow: 'hidden',
                              whiteSpace: expandedDesc[prod.id] ? 'pre-wrap' : 'normal'
                            }}
                          >
                            {prod.description}
                          </p>
                          {expandedDesc[prod.id] && (
                            <div style={{ fontSize: '12px', color: '#3b82f6', marginTop: '6px', fontWeight: '500', textAlign: 'right' }}>
                              Ficha maelezo <i className="fas fa-chevron-up"></i>
                            </div>
                          )}
                          {!expandedDesc[prod.id] && prod.description.length > 60 && (
                            <div style={{ fontSize: '12px', color: '#3b82f6', marginTop: '4px', fontWeight: '500' }}>
                              Soma zaidi <i className="fas fa-chevron-down"></i>
                            </div>
                          )}
                        </div>
                      )}
                      {prod.badge && <span className="menu-row-badge" style={{ marginTop: prod.description ? '6px' : '0' }}>{prod.badge}</span>}
                    </div>
                  </div>
                  <div className="menu-row-right">
                    <span className="menu-row-price">{prod.price}</span>
                    <button
                      className="menu-row-add-btn"
                      onClick={() => onAddToCart(prod, 1)}
                      type="button"
                    >
                      <i className="fas fa-plus"></i>
                    </button>
                  </div>
                </div>
              ))}
          </div>
        ) : (
          <div className="products-grid-showcase">
            {filteredProducts.length === 0 ? (
              <div className="empty-wishlist-state" style={{ textAlign: 'center', padding: '4rem 2rem', background: '#f8f9fa', borderRadius: '16px', gridColumn: '1 / -1' }}>
                <i className={showWishlistOnly ? "far fa-heart" : "fas fa-box-open"} style={{ fontSize: '4rem', color: '#cbd5e1', marginBottom: '1rem' }}></i>
                <h3 style={{ color: '#475569', marginBottom: '0.5rem', fontWeight: 700 }}>
                  {showWishlistOnly ? (currentLang === 'English' ? "No Liked Products" : "Hakuna Bidhaa Ulizopenda") : (currentLang === 'English' ? "No Products Found" : "Bidhaa Hazijapatikana")}
                </h3>
                <p style={{ color: '#94a3b8', fontSize: '1.1rem' }}>
                  {showWishlistOnly
                    ? (currentLang === 'English' ? "Explore the shop and click the heart icon to save your favorite products here." : "Tembelea duka na ubonyeze alama ya moyo kuhifadhi bidhaa unazozipenda hapa.")
                    : (currentLang === 'English' ? "Try adjusting your search or category filters." : "Jaribu kubadilisha maneno ya kutafuta au kategoria.")}
                </p>
              </div>
            ) :
              filteredProducts.map((prod) => (
                <div className="product-showcase-card animate-fade-in" key={prod.id}>

                  {/* Product Badge Overlay */}
                  {prod.badge && (
                    <span className={`prod-badge badge-${prod.badgeType}`}>
                      {prod.badge}
                    </span>
                  )}

                  {/* Heart Icon Overlay */}
                  <button
                    className={`prod-heart-btn ${likedProducts.includes(prod.id) ? 'is-liked' : ''}`}
                    type="button"
                    aria-label="Add to wishlist"
                    onClick={(e) => {
                      e.stopPropagation();
                      onToggleLike && onToggleLike(prod.id);
                    }}
                  >
                    <i className={`${likedProducts.includes(prod.id) ? 'fas' : 'far'} fa-heart`}></i>
                  </button>

                  {/* Image Circle Wrapper */}
                  <div
                    className="prod-img-wrapper"
                    onClick={() => onProductSelect(prod.id)}
                    style={{ cursor: 'pointer' }}
                  >
                    <img src={prod.image} alt={prod.name} className="prod-main-image" />
                  </div>

                  {/* Product Info Block */}
                  <div className="prod-info-block">
                    <h3
                      className="prod-title-text"
                      title={prod.name}
                      onClick={() => onProductSelect(prod.id)}
                      style={{ cursor: 'pointer' }}
                    >
                      {prod.name}
                    </h3>

                    <div className="prod-merchant-line">
                      <i className="fas fa-store store-merchant-icon"></i>
                      <span>By {prod.merchant}</span>
                    </div>

                    {/* Price and Original cross-off */}
                    <div className="prod-price-row">
                      <span className="prod-active-price">{prod.price}</span>
                      <span className="prod-original-price">/Qty {prod.originalPrice}</span>
                    </div>

                    {/* Rating star review line */}
                    <div className="prod-rating-line">
                      <i className="fas fa-star rating-star-icon"></i>
                      <strong className="rating-score">{prod.rating}</strong>
                      <span className="rating-volume">({prod.reviews})</span>
                    </div>
                  </div>

                  {/* Add To Cart Light Green Button */}
                  <div className="prod-action-btn-wrapper">
                    <button
                      className="prod-add-cart-btn"
                      onClick={() => onAddToCart(prod, 1)}
                      type="button"
                    >
                      {translations[activeLang].addToCart} <i className="fas fa-shopping-cart cart-btn-icon"></i>
                    </button>
                  </div>

                </div>
              ))}
          </div>
        )}

      </div>
    </section>
  );
}
