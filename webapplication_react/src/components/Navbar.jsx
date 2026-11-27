import React, { useState, useEffect } from 'react';
import { apiService, STORAGE_BASE_URL } from '../services/apiService';
import { translations } from '../services/translations';
import './Navbar.css';

export default function Navbar({ shopInfo, activeOrdersCount = 0, cartCount = 0, likedCount = 0, onCartClick, onWishlistClick, onOrderTrackingClick, onHomeClick, onServicesClick, onContactClick, searchQuery = "", onSearchChange, currentUser, onMyAccountClick, onApiClick, onShopDirectoryClick, onEventsClick, currentLang = "Swahili", onLangChange, hasProducts = true, hasServices = true }) {
  const [isSticky, setIsSticky] = useState(false);
  const [isMobileMenuOpen, setIsMobileMenuOpen] = useState(false);
  const [isCategoryOpen, setIsCategoryOpen] = useState(false);
  const [selectedCategory, setSelectedCategory] = useState("All Categories");
  const [isSearchCatOpen, setIsSearchCatOpen] = useState(false);
  const [isLangOpen, setIsLangOpen] = useState(false);
  const [userLocation, setUserLocation] = useState(translations[currentLang].darEsSalaam);
  const [isLocationOpen, setIsLocationOpen] = useState(false);

  const [liveSearchProducts, setLiveSearchProducts] = useState([]);
  const [isSearchFocused, setIsSearchFocused] = useState(false);

  useEffect(() => {
    const fetchSearchData = async () => {
      try {
        const res = await apiService.getExploreProducts();
        if (res.status === 'success' && res.data) {
          const prodList = Array.isArray(res.data) ? res.data : (res.data.data || []);
          setLiveSearchProducts(prodList);
        }
      } catch (e) {
        console.warn("Live search fetch failed", e);
      }
    };
    fetchSearchData();
  }, []);

  const filteredSearchProducts = (searchQuery || "").length >= 2 
    ? liveSearchProducts.filter(p => (p.name || "").toLowerCase().includes((searchQuery || "").toLowerCase()))
    : [];

  const fetchGPSLocation = () => {
    setUserLocation("Inatafuta...");
    if (navigator.geolocation) {
      navigator.geolocation.getCurrentPosition(
        async (position) => {
          try {
            const { latitude, longitude } = position.coords;
            const res = await fetch(`https://nominatim.openstreetmap.org/reverse?format=json&lat=${latitude}&lon=${longitude}&zoom=10`);
            const data = await res.json();
            if (data && data.address) {
              const city = data.address.city || data.address.town || data.address.village || data.address.county || data.address.state;
              if (city) {
                setUserLocation(city);
                setIsLocationOpen(false);
              }
            } else {
               setUserLocation("Haikupatikana");
            }
          } catch (error) {
            console.warn("Could not reverse geocode location", error);
            setUserLocation("Haikupatikana");
          }
        },
        (error) => {
          console.warn("Geolocation blocked or failed", error);
          setUserLocation("Ruhusa Imekataliwa");
        }
      );
    } else {
       setUserLocation("GPS Haikubaliki");
    }
  };

  // Fetch real GPS location on load optionally
  useEffect(() => {
     // We can leave this empty if we want them to click first, but let's keep it to auto-detect if possible
     // Or actually, let's just let them choose, so we don't spam the API on every page reload
  }, []);

  // Sticky header scroll detector
  useEffect(() => {
    const handleScroll = () => {
      if (window.scrollY > 100) {
        setIsSticky(true);
      } else {
        setIsSticky(false);
      }
    };
    window.addEventListener('scroll', handleScroll);
    return () => window.removeEventListener('scroll', handleScroll);
  }, []);

  const [categories, setCategories] = useState([
    { name: "Electronics", icon: "fa-laptop" },
    { name: "Fashion", icon: "fa-tshirt" },
    { name: "Grocery", icon: "fa-shopping-basket" },
    { name: "Pharmacy", icon: "fa-first-aid" },
    { name: "Hardware", icon: "fa-tools" },
    { name: "Restaurant", icon: "fa-utensils" },
    { name: "Salon", icon: "fa-cut" },
    { name: "Stationery", icon: "fa-pen-fancy" }
  ]);

  // Fetch dynamic business categories from Laravel Shop API
  useEffect(() => {
    const fetchApiCategories = async () => {
      try {
        const json = await apiService.getShopCategories();
        if (json.status === 'success' && Array.isArray(json.data) && json.data.length > 0) {
          const iconMap = {
            "electronics": "fa-laptop",
            "fashion": "fa-tshirt",
            "grocery": "fa-shopping-basket",
            "pharmacy": "fa-first-aid",
            "hardware": "fa-tools",
            "restaurant": "fa-utensils",
            "salon": "fa-cut",
            "stationery": "fa-pen-fancy",
            "furniture": "fa-couch",
            "cosmetics": "fa-magic",
            "automotive": "fa-car",
            "agriculture": "fa-seedling",
            "service": "fa-handshake",
            "boutique": "fa-socks",
            "jewelry": "fa-gem",
            "education": "fa-graduation-cap",
            "healthcare": "fa-heartbeat",
            "construction": "fa-building"
          };
          const mapped = json.data.map(cat => ({
            id: cat.id,
            name: cat.name,
            icon: iconMap[cat.slug?.toLowerCase()] || iconMap[cat.name?.toLowerCase()] || "fa-tags"
          }));
          setCategories(mapped);
        }
      } catch (err) {
        console.warn("Kutumia makundi chaguomsingi kwa sababu API haipatikani hivi sasa:", err);
      }
    };
    fetchApiCategories();
  }, []);

  return (
    <header className={`navbar-wrapper ${isSticky ? 'is-sticky' : ''}`}>
      {/* Tier 1: Top Bar (Desktop Only) */}
      <div className="navbar-top-bar">
        <div className="navbar-container flex-justify">
          <div className="top-bar-left">
            <span className="live-sync-badge-wrapper animate-pulse">
              <span className="live-sync-dot"></span>
              <strong>{translations[currentLang].laravelSync}</strong>
            </span>
            <span className="divider">|</span>
            <a href="#" className="top-link animate-hover">{translations[currentLang].becomeSeller}</a>
            <span className="divider">|</span>
            <a href="#" className="top-link animate-hover">{translations[currentLang].aboutUs}</a>
            <span className="divider">|</span>
            <a href="#" className="top-link animate-hover">{translations[currentLang].expressShipping}</a>
          </div>
          <div className="top-bar-right">
            <div className="dropdown-trigger animate-hover">
              {translations[currentLang].helpCenter} <i className="fas fa-chevron-down small-arrow"></i>
            </div>
            <span className="divider">|</span>
            <div
              className="dropdown-trigger animate-hover position-relative"
              onClick={() => setIsLangOpen(!isLangOpen)}
              style={{ cursor: 'pointer', userSelect: 'none' }}
            >
              <i className="fas fa-globe me-1"></i> {currentLang} <i className="fas fa-chevron-down small-arrow"></i>

              {isLangOpen && (
                <div className="lang-dropdown-menu shadow animate-fade-in">
                  <div
                    className="lang-dropdown-item"
                    onClick={() => { onLangChange("English"); setIsLangOpen(false); }}
                  >
                    🇺🇸 English
                  </div>
                  <div
                    className="lang-dropdown-item"
                    onClick={() => { onLangChange("Swahili"); setIsLangOpen(false); }}
                  >
                    🇹🇿 Swahili
                  </div>
                  <div
                    className="lang-dropdown-item"
                    onClick={() => { onLangChange("French"); setIsLangOpen(false); }}
                  >
                    🇫🇷 French
                  </div>
                </div>
              )}
            </div>
            <span className="divider">|</span>
            <div className="dropdown-trigger animate-hover">
              TZS <i className="fas fa-chevron-down small-arrow"></i>
            </div>
            <span className="divider">|</span>
            <div className="my-account-btn animate-hover" onClick={onMyAccountClick} style={{ cursor: 'pointer' }}>
              <i className="far fa-user user-icon"></i> {currentUser ? `${translations[currentLang].greeting}${currentUser.name.split(' ')[0]}` : translations[currentLang].myAccount}
            </div>
          </div>
        </div>
      </div>

      {/* Tier 2: Main Middle Bar */}
      <div className="navbar-middle-bar">
        <div className="navbar-container flex-align-center">
          {/* Mobile Hamburg menu trigger */}
          <button
            className="mobile-menu-toggle d-mobile-only"
            onClick={() => setIsMobileMenuOpen(!isMobileMenuOpen)}
            aria-label="Toggle Menu"
            type="button"
          >
            <i className={`fas ${isMobileMenuOpen ? 'fa-times' : 'fa-bars'}`}></i>
          </button>

          {/* Logo */}
          <div className="navbar-logo" onClick={onHomeClick} style={{ cursor: 'pointer', display: 'flex', alignItems: 'center', gap: '8px' }}>
            {shopInfo?.business?.logo ? (
              <img 
                src={`${STORAGE_BASE_URL}/${shopInfo.business.logo}`} 
                alt={`${shopInfo.name} Logo`} 
                style={{ width: '38px', height: '38px', objectFit: 'cover', borderRadius: '50%', boxShadow: '0 2px 8px rgba(0,0,0,0.1)' }} 
              />
            ) : (
              <div className="logo-basket">
                <i className="fas fa-store"></i>
              </div>
            )}
            <span className="logo-text" style={{ fontSize: '22px', fontWeight: '800', color: '#0d0b14', letterSpacing: '-0.5px' }}>
              {shopInfo?.name ? (
                shopInfo.name.length > 15 ? shopInfo.name.substring(0, 15) + '...' : shopInfo.name
              ) : (
                <>Stock<span className="logo-text-highlight" style={{ color: '#0b9e59' }}>Flow</span></>
              )}
            </span>
          </div>

          {/* Search Bar (Dynamic and Responsive) */}
          <div className="navbar-search-wrapper d-desktop-only">
            <div
              className="search-category-dropdown"
              onClick={() => setIsSearchCatOpen(!isSearchCatOpen)}
            >
              <span>{selectedCategory === "All Categories" ? translations[currentLang].allCategories : selectedCategory}</span>
              <i className="fas fa-chevron-down small-arrow"></i>

              {/* Category Search Dropdown Menu */}
              {isSearchCatOpen && (
                <div className="search-cat-menu animate-fade-in shadow">
                  <div
                    className="search-cat-item"
                    onClick={() => {
                      setSelectedCategory("All Categories");
                      onSearchChange("");
                      setIsSearchCatOpen(false);
                    }}
                  >
                    {translations[currentLang].allCategories}
                  </div>
                  {categories.map((cat, idx) => (
                    <div
                      key={idx}
                      className="search-cat-item"
                      onClick={() => {
                        setSelectedCategory(cat.name || "All Categories");
                        onSearchChange(cat.name || "");
                        setIsSearchCatOpen(false);
                      }}
                    >
                      {cat.name}
                    </div>
                  ))}
                </div>
              )}
            </div>
            <div className="search-divider"></div>
            <input
              type="text"
              className="search-input"
              placeholder={translations[currentLang].searchPlaceholder}
              value={searchQuery}
              onChange={(e) => onSearchChange(e.target.value)}
              onFocus={() => setIsSearchFocused(true)}
              onBlur={() => setTimeout(() => setIsSearchFocused(false), 200)}
            />
            <button className="search-btn-circle" type="button">
              <i className="fas fa-search"></i>
            </button>

            {/* LIVE SEARCH DROPDOWN */}
            {isSearchFocused && searchQuery.length >= 2 && (
              <div className="live-search-dropdown shadow-lg animate-scale-in" style={{ position: 'absolute', top: '110%', left: 0, right: 0, background: 'white', borderRadius: '16px', border: '1px solid #e2e8f0', zIndex: 1000, overflow: 'hidden' }}>
                {filteredSearchProducts.length > 0 ? (
                  <>
                    <div style={{ padding: '8px 15px', fontSize: '11px', fontWeight: 'bold', color: '#64748b', textTransform: 'uppercase', letterSpacing: '1px', backgroundColor: '#f8fafc' }}>
                      Instant Results
                    </div>
                    {filteredSearchProducts.slice(0, 5).map(prod => (
                      <div key={prod.id} className="live-search-item" style={{ display: 'flex', padding: '12px 15px', borderBottom: '1px solid #f1f5f9', cursor: 'pointer', alignItems: 'center', transition: 'all 0.2s' }} onClick={() => { onSearchChange(prod.name); setIsSearchFocused(false); }}>
                        <img src={prod.images?.[0] ? `${STORAGE_BASE_URL}/${prod.images[0].image_path}` : "https://images.unsplash.com/photo-1542838132-92c53300491e?auto=format&fit=crop&q=80&w=100"} alt="" style={{ width: '48px', height: '48px', objectFit: 'cover', borderRadius: '8px', marginRight: '15px' }} />
                        <div>
                          <div style={{ fontWeight: 'bold', fontSize: '14px', color: '#0f172a' }}>{prod.name}</div>
                          <div style={{ fontSize: '13px', color: '#10b981', fontWeight: 'bold', marginTop: '2px' }}>TSh {parseFloat(prod.price).toLocaleString()}</div>
                        </div>
                        <i className="fas fa-chevron-right ms-auto" style={{ color: '#cbd5e1', fontSize: '12px' }}></i>
                      </div>
                    ))}
                  </>
                ) : (
                  <div style={{ padding: '20px', textAlign: 'center', color: '#64748b' }}>
                    <i className="fas fa-search" style={{ fontSize: '24px', color: '#cbd5e1', marginBottom: '10px' }}></i>
                    <p style={{ margin: 0 }}>Hakuna bidhaa iliyopatikana.</p>
                  </div>
                )}
              </div>
            )}
          </div>

          {/* Location Selector (Desktop Only) */}
          <div 
            className="navbar-location-selector d-desktop-only animate-hover position-relative" 
            onClick={() => setIsLocationOpen(!isLocationOpen)}
            style={{ cursor: 'pointer' }}
          >
            <i className="fas fa-map-marker-alt location-pin"></i>
            <div className="location-info">
              <span className="location-label">{translations[currentLang].yourLocation}</span>
              <span className="location-value">
                {userLocation} <i className="fas fa-chevron-down small-arrow text-black"></i>
              </span>
            </div>

            {isLocationOpen && (
              <div className="location-dropdown-menu shadow animate-fade-in" style={{ position: 'absolute', top: '100%', left: 0, backgroundColor: 'white', border: '1px solid var(--border)', borderRadius: '8px', zIndex: 1000, width: '200px', padding: '10px 0' }}>
                <div 
                  className="location-dropdown-item" 
                  onClick={(e) => { e.stopPropagation(); fetchGPSLocation(); }}
                  style={{ padding: '8px 15px', cursor: 'pointer', borderBottom: '1px solid var(--border)', color: 'var(--accent)', fontWeight: 'bold' }}
                >
                  <i className="fas fa-crosshairs me-2"></i> Tumia GPS Yangu
                </div>
                {['Dar es Salaam', 'Dodoma', 'Mwanza', 'Arusha', 'Mbeya'].map(loc => (
                  <div 
                    key={loc}
                    className="location-dropdown-item" 
                    onClick={(e) => { e.stopPropagation(); setUserLocation(loc); setIsLocationOpen(false); }}
                    style={{ padding: '8px 15px', cursor: 'pointer', color: 'var(--text)' }}
                  >
                    {loc}
                  </div>
                ))}
              </div>
            )}
          </div>

          {/* Right Action Buttons */}
          <div className="navbar-actions">
            
            {hasServices && (
              <div className="navbar-action-item animate-hover" onClick={onServicesClick} style={{ cursor: 'pointer' }}>
                <div className="action-icon-wrapper">
                  <i className="fas fa-tools"></i>
                </div>
                <span className="action-label d-desktop-only">{translations[currentLang].services || (currentLang === 'English' ? 'Services' : 'Huduma')}</span>
              </div>
            )}

            <div className="navbar-action-item animate-hover" onClick={onWishlistClick} style={{ cursor: 'pointer' }}>
              <div className="action-icon-wrapper">
                <i className="far fa-heart"></i>
                <span className="action-badge">{likedCount}</span>
              </div>
              <span className="action-label d-desktop-only">{translations[currentLang].wishlist}</span>
            </div>

            <div className="navbar-action-item animate-hover" onClick={onCartClick} style={{ cursor: 'pointer' }}>
              <div className="action-icon-wrapper">
                <i className="fas fa-shopping-cart"></i>
                <span className="action-badge">{cartCount}</span>
              </div>
              <span className="action-label d-desktop-only">{translations[currentLang].cart}</span>
            </div>
          </div>
        </div>
      </div>

      {/* Mobile Search Bar Row (Only on mobile screens below 1024px) */}
      <div className="mobile-search-row d-mobile-only">
        <div className="navbar-search-wrapper">
          <input
            type="text"
            className="search-input"
            placeholder={translations[currentLang].searchPlaceholder}
            value={searchQuery}
            onChange={(e) => onSearchChange(e.target.value)}
          />
          <button className="search-btn-circle" type="button">
            <i className="fas fa-search"></i>
          </button>
        </div>
      </div>

      {/* Tier 3: Bottom Menu Bar (Desktop Only) */}
      <div className="navbar-bottom-bar d-desktop-only">
        <div className="navbar-container flex-justify">
          <div className="bottom-bar-left flex-align-center">
            {/* All Categories Trigger Button - Removed */}

            {/* Navigation Links */}
            <nav className="navbar-menu-links">
              <div className="menu-link-item" onClick={onHomeClick} style={{ cursor: 'pointer' }}>
                <span className="menu-anchor">{translations[currentLang].home} <i className="fas fa-chevron-down small-arrow"></i></span>
              </div>
              <div className="menu-link-item" onClick={(e) => { e.preventDefault(); if(onShopDirectoryClick) onShopDirectoryClick(); }} style={{ cursor: 'pointer' }}>
                <span className="menu-anchor">{translations[currentLang].shop}</span>
              </div>
              <div className="menu-link-item position-relative" onClick={(e) => { e.preventDefault(); if(onEventsClick) onEventsClick(); }} style={{ cursor: 'pointer' }}>
                <span className="badge-new yellow-badge">Live</span>
                <span className="menu-anchor">{translations[currentLang].showcase}</span>
              </div>
              <div className="menu-link-item" onClick={() => onOrderTrackingClick && onOrderTrackingClick()} style={{ cursor: 'pointer', position: 'relative' }}>
                <span className="menu-anchor">
                  {translations[currentLang].orderTracking}
                  {activeOrdersCount > 0 && (
                    <span className="nav-text-badge animate-pulse">
                      {activeOrdersCount}
                    </span>
                  )}
                </span>
              </div>
              <div className="menu-link-item">
                <a href="#" className="menu-anchor">{translations[currentLang].bookService}</a>
              </div>
              <div className="menu-link-item" onClick={(e) => { e.preventDefault(); if(onContactClick) onContactClick(); }}>
                <a href="#" className="menu-anchor" onClick={(e) => e.preventDefault()}>{translations[currentLang].contactUs}</a>
              </div>
            </nav>
          </div>

          {/* Phone Section (Right side) */}
          <div className="bottom-bar-right flex-align-center">
            <div className="phone-contact-box">
              <i className="fas fa-phone-alt phone-icon"></i>
              <a href="tel:+255712345678" style={{ color: 'inherit', textDecoration: 'none', fontWeight: 700 }} className="phone-number">{translations[currentLang].phoneContact}</a>
            </div>
          </div>
        </div>
      </div>

      {/* --- MOBILE DRAWER SLIDE-IN OVERLAY --- */}
      {isMobileMenuOpen && (
        <div className="mobile-drawer-backdrop animate-fade-in" onClick={() => setIsMobileMenuOpen(false)}>
          <div className="mobile-drawer shadow-lg animate-slide-right" onClick={(e) => e.stopPropagation()}>
            <div className="drawer-header">
              <div className="navbar-logo" onClick={() => { onHomeClick(); setIsMobileMenuOpen(false); }} style={{ cursor: 'pointer', display: 'flex', alignItems: 'center', gap: '8px' }}>
                {shopInfo?.business?.logo ? (
                  <img 
                    src={`${STORAGE_BASE_URL}/${shopInfo.business.logo}`} 
                    alt={`${shopInfo.name} Logo`} 
                    style={{ width: '38px', height: '38px', objectFit: 'cover', borderRadius: '50%', boxShadow: '0 2px 8px rgba(0,0,0,0.1)' }} 
                  />
                ) : (
                  <div className="logo-basket">
                    <i className="fas fa-shopping-basket"></i>
                  </div>
                )}
                <span className="logo-text" style={{ fontSize: '22px', fontWeight: '800', color: '#0d0b14', letterSpacing: '-0.5px' }}>
                  {shopInfo?.name ? (
                    shopInfo.name.length > 15 ? shopInfo.name.substring(0, 15) + '...' : shopInfo.name
                  ) : (
                    <>Stock<span className="logo-text-highlight" style={{ color: '#0b9e59' }}>Flow</span></>
                  )}
                </span>
              </div>
              <button className="drawer-close-btn" onClick={() => setIsMobileMenuOpen(false)}>
                <i className="fas fa-times"></i>
              </button>
            </div>

            <div className="drawer-content">
              {/* Location selector inside mobile drawer */}
              <div 
                className="drawer-location-box" 
                onClick={() => setIsLocationOpen(!isLocationOpen)}
                style={{ cursor: 'pointer', position: 'relative' }}
              >
                <i className="fas fa-map-marker-alt text-success me-2"></i>
                <div>
                  <div className="small text-muted">{translations[currentLang].yourLocation} <i className="fas fa-chevron-down ms-1" style={{ fontSize: '10px' }}></i></div>
                  <strong className="text-dark">{userLocation}</strong>
                </div>

                {isLocationOpen && (
                  <div className="mobile-location-dropdown shadow" style={{ marginTop: '10px', backgroundColor: 'var(--bg)', border: '1px solid var(--border)', borderRadius: '8px', padding: '5px 0' }}>
                    <div 
                      onClick={(e) => { e.stopPropagation(); fetchGPSLocation(); }}
                      style={{ padding: '10px 15px', borderBottom: '1px solid var(--border)', color: 'var(--accent)', fontWeight: 'bold' }}
                    >
                      <i className="fas fa-crosshairs me-2"></i> Tumia GPS Yangu
                    </div>
                    {['Dar es Salaam', 'Dodoma', 'Mwanza', 'Arusha', 'Mbeya'].map(loc => (
                      <div 
                        key={loc}
                        onClick={(e) => { e.stopPropagation(); setUserLocation(loc); setIsLocationOpen(false); }}
                        style={{ padding: '10px 15px', color: 'var(--text)' }}
                      >
                        {loc}
                      </div>
                    ))}
                  </div>
                )}
              </div>

              <hr className="drawer-divider" />

              {/* Main Links */}
              <div className="drawer-section-title">{translations[currentLang].navigation}</div>
              <nav className="drawer-menu-nav">
                <span className="drawer-nav-item" onClick={() => { onHomeClick(); setIsMobileMenuOpen(false); }} style={{ cursor: 'pointer', display: 'block' }}>
                  {translations[currentLang].home} <i className="fas fa-chevron-right float-end"></i>
                </span>
                <span className="drawer-nav-item" onClick={(e) => { e.preventDefault(); if(onShopDirectoryClick) { onShopDirectoryClick(); setIsMobileMenuOpen(false); } }} style={{ cursor: 'pointer', display: 'block' }}>{translations[currentLang].shop} <i className="fas fa-chevron-right float-end"></i></span>
                <span className="drawer-nav-item" onClick={(e) => { e.preventDefault(); if(onEventsClick) { onEventsClick(); setIsMobileMenuOpen(false); } }} style={{ cursor: 'pointer', display: 'block' }}>
                  {translations[currentLang].showcase} <span className="badge bg-warning text-dark float-end">Live</span>
                </span>

                <span className="drawer-nav-item" onClick={() => { onOrderTrackingClick && onOrderTrackingClick(); setIsMobileMenuOpen(false); }} style={{ cursor: 'pointer', display: 'block' }}>
                  <div style={{ display: 'flex', alignItems: 'center' }}>
                    {translations[currentLang].orderTracking} 
                    {activeOrdersCount > 0 && (
                      <span className="nav-text-badge animate-pulse">
                        {activeOrdersCount}
                      </span>
                    )}
                    <i className="fas fa-chevron-right ms-auto"></i>
                  </div>
                </span>
                <a href="#" className="drawer-nav-item">{translations[currentLang].bookService} <i className="fas fa-chevron-right float-end"></i></a>
                <a href="#" className="drawer-nav-item" onClick={(e) => { e.preventDefault(); if(onContactClick) { onContactClick(); setIsMobileMenuOpen(false); } }}>{translations[currentLang].contactUs}</a>
              </nav>

              <hr className="drawer-divider" />

              {/* Categories Links - Removed */}

              <hr className="drawer-divider" />

              {/* Language selector in mobile drawer */}
              <div className="drawer-section-title">{translations[currentLang].badiliLugha}</div>
              <div className="flex-gap-2 mb-3" style={{ display: 'flex', gap: '8px', marginBottom: '20px' }}>
                <button
                  className={`btn-lang-pill ${currentLang === 'English' ? 'active' : ''}`}
                  onClick={() => onLangChange("English")}
                  style={{ flex: 1, padding: '8px', borderRadius: '6px', border: '1px solid #e5e7eb', background: currentLang === 'English' ? '#f3f9f5' : '#fff', color: currentLang === 'English' ? '#0b9e59' : '#374151', fontWeight: 600, fontSize: '12px' }}
                  type="button"
                >
                  🇺🇸 Eng
                </button>
                <button
                  className={`btn-lang-pill ${currentLang === 'Swahili' ? 'active' : ''}`}
                  onClick={() => onLangChange("Swahili")}
                  style={{ flex: 1, padding: '8px', borderRadius: '6px', border: '1px solid #e5e7eb', background: currentLang === 'Swahili' ? '#f3f9f5' : '#fff', color: currentLang === 'Swahili' ? '#0b9e59' : '#374151', fontWeight: 600, fontSize: '12px' }}
                  type="button"
                >
                  🇹🇿 Swa
                </button>
                <button
                  className={`btn-lang-pill ${currentLang === 'French' ? 'active' : ''}`}
                  onClick={() => onLangChange("French")}
                  style={{ flex: 1, padding: '8px', borderRadius: '6px', border: '1px solid #e5e7eb', background: currentLang === 'French' ? '#f3f9f5' : '#fff', color: currentLang === 'French' ? '#0b9e59' : '#374151', fontWeight: 600, fontSize: '12px' }}
                  type="button"
                >
                  🇫🇷 Fra
                </button>
              </div>

              <hr className="drawer-divider" style={{ margin: '10px 0 20px 0' }} />

              {/* Info & Settings */}
              <div className="drawer-info-box">
                <div className="mb-2"><i className="fas fa-phone-alt me-2 text-success"></i> +255 712 345 678</div>
                <div className="mb-2"><i className="far fa-envelope me-2 text-success"></i> support@stockflowkp.online</div>
              </div>
            </div>
          </div>
        </div>
      )}
    </header>
  );
}
