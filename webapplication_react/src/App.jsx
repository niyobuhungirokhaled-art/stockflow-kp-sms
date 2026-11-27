import React, { useState, useEffect } from 'react'
import Navbar from './components/Navbar'
import HeroSlider from './components/HeroSlider'
import CategoryList from './components/CategoryList'
import RecommendedGrid from './components/RecommendedGrid'
import PromoBanner from './components/PromoBanner'
import CartPage from './components/CartPage'
import AuthModal from './components/AuthModal'
import ApiServiceViewer from './components/ApiServiceViewer'
import OrderTrackingPage from './components/OrderTrackingPage'
import ProductDetailPage from './components/ProductDetailPage'
import ServiceDetailPage from './components/ServiceDetailPage'
import ServicesGrid from './components/ServicesGrid'
import StorefrontHeroBanner from './components/StorefrontHeroBanner'
import StorefrontEventsPage from './components/StorefrontEventsPage'
import Footer from './components/Footer'
import MobileBottomNav from './components/MobileBottomNav'
import ContactUsModal from './components/ContactUsModal'
import ShopLocationPage from './components/ShopLocationPage'
import GlobalEventBadge from './components/GlobalEventBadge'
import ShopDirectoryPage from './components/ShopDirectoryPage'
import GuestRoomPortal from './components/GuestRoomPortal'
import FrontLoungeShowcase from './components/FrontLoungeShowcase'
import './App.css'

// Utilities for smart URL encryption (base64 obfuscation)
const encodeParam = (val) => {
  if (!val) return val;
  try { return btoa(val.toString()); } catch (e) { return val; }
};

const decodeParam = (val) => {
  if (!val) return val;
  try { return atob(val); } catch (e) { return val; }
};

function App() {
  const [currentLang, setCurrentLang] = useState("Swahili");
  const [showApiService, setShowApiService] = useState(false)
  const [showCart, setShowCart] = useState(false)
  const [showTracking, setShowTracking] = useState(false)
  const [showWishlistOnly, setShowWishlistOnly] = useState(false);
  const [searchQuery, setSearchQuery] = useState("");
  const [showAuthModal, setShowAuthModal] = useState(false);
  const [showContactModal, setShowContactModal] = useState(false);
  const [showLocationPage, setShowLocationPage] = useState(false);
  const [showEventsPage, setShowEventsPage] = useState(false);
  const [showShopDirectory, setShowShopDirectory] = useState(false);
  const [guestRoomId, setGuestRoomId] = useState(() => {
    const params = new URLSearchParams(window.location.search);
    return params.get('room') || params.get('room_number') || params.get('room_id');
  });
  const [branchId] = useState(() => {
    const params = new URLSearchParams(window.location.search);
    const b = params.get('b');
    if (b) return decodeParam(b);
    return params.get('branch_id'); // backward compatibility
  });
  const [selectedProductId, setSelectedProductId] = useState(() => {
    const params = new URLSearchParams(window.location.search);
    const p = params.get('ref');
    if (p) return decodeParam(p);
    return params.get('product_id'); // backward compatibility
  });

  const [tableToken, setTableToken] = useState(() => {
    const params = new URLSearchParams(window.location.search);
    const t = params.get('table');
    if (t) {
      sessionStorage.setItem('sf_lounge_table', t);
      return t;
    }
    return sessionStorage.getItem('sf_lounge_table');
  });

  const [activeCatalogTab, setActiveCatalogTab] = useState('products'); // 'products' | 'services'
  const [branchHasProducts, setBranchHasProducts] = useState(true);
  const [branchHasServices, setBranchHasServices] = useState(true);
  const [selectedService, setSelectedService] = useState(null);
  const [currentUser, setCurrentUser] = useState(() => {
    const saved = localStorage.getItem('currentUser');
    return saved ? JSON.parse(saved) : null;
  });
  const [activeOrdersCount, setActiveOrdersCount] = useState(0);
  const [globalShopInfo, setGlobalShopInfo] = useState(null);

  // Check if the current shop is a Bar or Lounge
  const isLoungeOrBar = (() => {
    if (!globalShopInfo?.business?.category?.name) return false;
    const catName = globalShopInfo.business.category.name.toLowerCase();
    return catName.includes('bar') || catName.includes('lounge') || catName.includes('club');
  })();

  // Fetch shop details for global components like Navbar
  useEffect(() => {
    if (branchId) {
      import('./services/apiService').then(({ apiService }) => {
        apiService.getShopDetails(branchId)
          .then(res => {
            if (res && res.status === 'success' && res.data) {
              if (res.data.shop) {
                setGlobalShopInfo(res.data.shop);
              }
              const products = res.data.products || [];
              const services = res.data.services || [];
              const hasP = products.length > 0;
              const hasS = services.length > 0;

              setBranchHasProducts(hasP);
              setBranchHasServices(hasS);

              if (hasS && !hasP) {
                setActiveCatalogTab('services');
              } else {
                setActiveCatalogTab('products');
              }
            }
          })
          .catch(err => console.error("Failed to fetch shop details for navbar:", err));
      });
    } else {
      setBranchHasProducts(true);
      setBranchHasServices(true);
      setActiveCatalogTab('products');
    }
  }, [branchId]);

  // Fetch active orders count
  useEffect(() => {
    if (currentUser) {
      import('./services/apiService').then(({ apiService }) => {
        apiService.getMyOrders()
          .then(res => {
            if (res && res.status === 'success' && res.data) {
              const activeCount = res.data.filter(o => o.status !== 'completed' && o.status !== 'cancelled').length;
              setActiveOrdersCount(activeCount);
            }
          })
          .catch(err => console.error("Failed to fetch active orders count:", err));
      });
    } else {
      setActiveOrdersCount(0);
    }
  }, [currentUser, showTracking]); // Refresh when tracking page is opened/closed

  const handleProductSelect = (id) => {
    setSelectedProductId(id);
    const params = new URLSearchParams(window.location.search);
    if (id) {
      params.set('ref', encodeParam(id));
      params.delete('product_id');
    } else {
      params.delete('ref');
      params.delete('product_id');
    }

    // Also upgrade branch_id to encrypted 'b' if present
    const existingBranch = params.get('branch_id');
    if (existingBranch) {
      params.set('b', encodeParam(existingBranch));
      params.delete('branch_id');
    }

    const newSearch = params.toString();
    const newUrl = `${window.location.pathname}${newSearch ? '?' + newSearch : ''}`;
    window.history.pushState(null, '', newUrl);
    setShowCart(false);
    setShowApiService(false);
    setShowEventsPage(false);
    setShowShopDirectory(false);
    setSelectedService(null);
  };

  const handleServiceSelect = (id, serviceData) => {
    setSelectedService(serviceData);
    setShowCart(false);
    setShowApiService(false);
    setShowEventsPage(false);
    setShowShopDirectory(false);
    setSelectedProductId(null);
  };

  const handleLogout = () => {
    const confirmMsg = currentLang === 'English'
      ? "Do you really want to logout from your account?"
      : currentLang === 'French'
        ? "Voulez-vous vraiment vous déconnecter de votre compte ?"
        : "Je, unataka kutoka kwenye akaunti yako (Logout)?";

    if (window.confirm(confirmMsg)) {
      localStorage.removeItem('currentUser');
      localStorage.removeItem('apiToken');
      setCurrentUser(null);
    }
  };

  const clearCart = () => {
    setCartItems([]);
  };

  const handleSearchChange = (query) => {
    const safeQuery = query || "";
    setSearchQuery(safeQuery);
    if (safeQuery !== "") {
      setShowCart(false);
      setShowApiService(false); // Auto-return to home/catalog when searching!
    }
  };

  const handleEventBadgeClick = () => {
    setShowTracking(false);
    setShowCart(false);
    setShowApiService(false);
    setShowWishlistOnly(false);
    setShowShopDirectory(false);
    handleProductSelect(null);
    setSelectedService(null);
    setShowEventsPage(true);
    window.scrollTo({ top: 0, behavior: 'smooth' });
  };

  const [cartItems, setCartItems] = useState([])
  const [likedProducts, setLikedProducts] = useState(() => {
    const saved = localStorage.getItem('stockflow_wishlist');
    return saved ? JSON.parse(saved) : [];
  });

  // Initial load effect
  useEffect(() => {
    const savedCart = localStorage.getItem('stockflow_cart')
    if (savedCart) {
      setCartItems(JSON.parse(savedCart))
    }

    // Check if user is logged in via API or token
    const checkAuth = async () => {
      try {
        // Minimal verify endpoint or just assume from token if needed
        // For now we rely on explicit login
      } catch (e) {
        console.error(e)
      }
    }
    checkAuth()
  }, [])

  // Save cart changes
  useEffect(() => {
    localStorage.setItem('stockflow_cart', JSON.stringify(cartItems))
  }, [cartItems])

  // Save wishlist changes
  useEffect(() => {
    localStorage.setItem('stockflow_wishlist', JSON.stringify(likedProducts));
  }, [likedProducts]);

  const toggleLike = async (productId) => {
    // Optimistic UI update for local state
    setLikedProducts(prev => {
      if (prev.includes(productId)) {
        return prev.filter(id => id !== productId);
      } else {
        return [...prev, productId];
      }
    });

    // If user is logged in, sync with backend to affect trust rating
    if (currentUser) {
      try {
        const { apiService } = await import('./services/apiService');
        await apiService.toggleProductLike(productId);
      } catch (err) {
        console.error("Failed to sync like with server:", err);
      }
    }
  };

  const handleAddToCart = (product, quantity = 1) => {
    const newBusinessId = product.business?.id || product.business_id;
    const newBranchId = product.branch?.id || product.branch_id;

    setCartItems((prev) => {
      const existingIdx = prev.findIndex(item => item.id === product.id);
      if (existingIdx > -1) {
        const updated = [...prev];
        updated[existingIdx].qty += quantity;
        return updated;
      } else {
        return [
          ...prev,
          {
            id: product.id,
            name: product.name,
            price: product.price,
            image: product.image,
            rating: product.rating || "4.7",
            reviews: product.reviews || "85",
            badges: product.badge ? [product.badge] : ["Retail"],
            qty: quantity,
            stock: product.stocks_sum_quantity != null ? Math.max(0, parseInt(product.stocks_sum_quantity, 10) - parseInt(product.pending_reserved_quantity || 0, 10)) : (product.stock ?? product.current_stock ?? null),
            phone: product.branch?.business?.phone || product.branch?.phone || product.business?.phone || "255712345678",
            business_id: newBusinessId,
            branch_id: newBranchId
          }
        ];
      }
    });
  };

  const handleUpdateQty = (itemId, newQty) => {
    if (newQty < 0) return; // allow 0 temporarily for typing
    setCartItems(prev => prev.map(item => item.id === itemId ? { ...item, qty: newQty } : item));
  };

  const handleRemoveItem = (itemId) => {
    setCartItems(prev => prev.filter(item => item.id !== itemId));
  };

  const cartCount = cartItems.reduce((acc, item) => acc + item.qty, 0);

  if (guestRoomId) {
    return (
      <GuestRoomPortal 
        roomNumber={guestRoomId} 
        onBack={() => {
          setGuestRoomId(null);
          const params = new URLSearchParams(window.location.search);
          params.delete('room');
          params.delete('room_number');
          params.delete('room_id');
          const newSearch = params.toString();
          const newUrl = `${window.location.pathname}${newSearch ? '?' + newSearch : ''}`;
          window.history.pushState(null, '', newUrl);
        }} 
      />
    );
  }

  return (
    <>
      <Navbar
        shopInfo={globalShopInfo}
        cartCount={cartCount}
        likedCount={likedProducts.length}
        onCartClick={() => { setShowCart(true); setShowApiService(false); setShowWishlistOnly(false); setShowShopDirectory(false); }}
        onWishlistClick={() => {
          setShowWishlistOnly(!showWishlistOnly);
          setShowCart(false);
          setShowApiService(false);
          setShowShopDirectory(false);
          handleProductSelect(null);
          setSelectedService(null);
        }}
        onOrderTrackingClick={() => { setShowTracking(true); setShowShopDirectory(false); }}
        onHomeClick={() => {
          setShowTracking(false);
          setShowCart(false);
          setShowApiService(false);
          setShowWishlistOnly(false);
          setShowEventsPage(false);
          setShowShopDirectory(false);
          handleProductSelect(null);
          setSelectedService(null);
          if (branchHasProducts) {
            setActiveCatalogTab('products');
          } else if (branchHasServices) {
            setActiveCatalogTab('services');
          }
        }}
        onServicesClick={() => {
          setShowTracking(false);
          setShowCart(false);
          setShowApiService(false);
          setShowWishlistOnly(false);
          setShowEventsPage(false);
          setShowShopDirectory(false);
          handleProductSelect(null);
          setSelectedService(null);
          if (branchHasServices) {
            setActiveCatalogTab('services');
          }
        }}
        searchQuery={searchQuery}
        onSearchChange={handleSearchChange}
        currentUser={currentUser}
        onMyAccountClick={() => {
          if (currentUser) {
            handleLogout();
          } else {
            setShowAuthModal(true);
          }
        }}
        onApiClick={() => {
          setShowApiService(true);
          setShowCart(false);
          setShowShopDirectory(false);
          handleProductSelect(null);
          setSelectedService(null);
        }}
        onShopDirectoryClick={() => {
          handleProductSelect(null);
          setSelectedService(null);
          setShowTracking(false);
          setShowCart(false);
          setShowApiService(false);
          setShowWishlistOnly(false);
          setShowEventsPage(false);
          setShowShopDirectory(true);
        }}
        onEventsClick={handleEventBadgeClick}
        currentLang={currentLang}
        onLangChange={setCurrentLang}
        activeOrdersCount={activeOrdersCount}
        hasProducts={branchHasProducts}
        hasServices={branchHasServices}
        onContactClick={() => setShowContactModal(true)}
      />
      {showApiService ? (
        <ApiServiceViewer onClose={() => setShowApiService(false)} />
      ) : showTracking ? (
        <OrderTrackingPage
          currentLang={currentLang}
          onClose={() => setShowTracking(false)}
          setShowAuthModal={setShowAuthModal}
        />
      ) : showShopDirectory ? (
        <ShopDirectoryPage 
          currentLang={currentLang} 
        />
      ) : showCart ? (
        <CartPage
          cartItems={cartItems}
          onUpdateQty={handleUpdateQty}
          onRemoveItem={handleRemoveItem}
          onClose={() => setShowCart(false)}
          onProductSelect={handleProductSelect}
          currentLang={currentLang}
          clearCart={clearCart}
          currentUser={currentUser}
          setShowAuthModal={setShowAuthModal}
          tableToken={tableToken}
          setTableToken={setTableToken}
          isLoungeOrBar={isLoungeOrBar}
        />
      ) : selectedProductId ? (
        <ProductDetailPage
          productId={selectedProductId}
          onAddToCart={handleAddToCart}
          currentLang={currentLang}
          onBack={() => handleProductSelect(null)}
          onProductSelect={handleProductSelect}
        />
      ) : selectedService ? (
        <ServiceDetailPage
          service={selectedService}
          onBack={() => setSelectedService(null)}
          currentLang={currentLang}
        />
      ) : showEventsPage ? (
        <StorefrontEventsPage
          branchId={null} // Always global when opened via nav
          shopInfo={globalShopInfo}
          currentLang={currentLang}
          onClose={() => setShowEventsPage(false)}
          isDedicatedPage={true}
        />
      ) : (
        <>
          {!branchId && (
            <>
              <HeroSlider currentLang={currentLang} />
              <CategoryList
                currentLang={currentLang}
                onCategoryClick={(catName) => {
                  handleSearchChange(catName);
                  window.scrollTo({ top: document.querySelector('.category-list-section').offsetTop + 100, behavior: 'smooth' });
                }}
              />
            </>
          )}

          {/* Render Storefront Hero Banner if shop info is available */}
          {globalShopInfo && (
            <StorefrontHeroBanner shopInfo={globalShopInfo} />
          )}

          {/* Render Front Lounge Photos Showcase from API */}
          <FrontLoungeShowcase branchId={branchId} />

          {activeCatalogTab === 'products' ? (
            <RecommendedGrid
              onAddToCart={handleAddToCart}
              currentLang={currentLang}
              showWishlistOnly={showWishlistOnly}
              likedProducts={likedProducts}
              setLikedProducts={setLikedProducts}
              searchQuery={searchQuery}
              onProductSelect={handleProductSelect}
              onToggleLike={toggleLike}
              branchId={branchId}
            />
          ) : (
            <ServicesGrid
              onServiceSelect={handleServiceSelect}
              searchQuery={searchQuery}
              currentLang={currentLang}
              branchId={branchId}
            />
          )}

          {!branchId && !searchQuery && !showWishlistOnly && activeCatalogTab === 'products' && <PromoBanner currentLang={currentLang} />}
        </>
      )}

      <Footer currentLang={currentLang} />

      {!selectedProductId && (
        <MobileBottomNav
          currentLang={currentLang}
          cartCount={cartCount}
          activeOrdersCount={activeOrdersCount}
          activeTab={showCart ? 'cart' : showTracking ? 'orders' : activeCatalogTab === 'services' ? 'services' : 'home'}
          onHomeClick={() => {
            setShowTracking(false);
            setShowCart(false);
            setShowApiService(false);
            setShowWishlistOnly(false);
            setShowEventsPage(false);
            setShowShopDirectory(false);
            handleProductSelect(null);
            setSelectedService(null);
            if (branchHasProducts) {
              setActiveCatalogTab('products');
            } else if (branchHasServices) {
              setActiveCatalogTab('services');
            }
          }}
          onOrderTrackingClick={() => {
            setShowTracking(true);
            if (branchHasProducts) {
              setActiveCatalogTab('products');
            } else if (branchHasServices) {
              setActiveCatalogTab('services');
            }
          }}
          onCartClick={() => {
            setShowCart(true);
            setShowApiService(false);
            setShowWishlistOnly(false);
            setShowEventsPage(false);
            setShowShopDirectory(false);
            if (branchHasProducts) {
              setActiveCatalogTab('products');
            } else if (branchHasServices) {
              setActiveCatalogTab('services');
            }
          }}
          onServicesClick={() => {
            setShowTracking(false);
            setShowCart(false);
            setShowApiService(false);
            setShowWishlistOnly(false);
            setShowEventsPage(false);
            setShowShopDirectory(false);
            handleProductSelect(null);
            setSelectedService(null);
            if (branchHasServices) {
              setActiveCatalogTab('services');
            }
          }}
          hasProducts={branchHasProducts}
          hasServices={branchHasServices}
        />
      )}

      {/* Floating Table Badge */}
      {tableToken && !showCart && !showTracking && !selectedProductId && !selectedService && !showLocationPage && !showEventsPage && (
        <div className="position-fixed" style={{ bottom: '130px', right: '20px', zIndex: 1000, pointerEvents: 'none' }}>
          <div className="bg-success text-white px-3 py-2 shadow-lg d-flex align-items-center" style={{ animation: 'bounce 2s infinite', borderRadius: '12px' }}>
            <i className="fas fa-map-marker-alt me-2"></i>
            <span className="fw-bold" style={{ fontSize: '0.9rem' }}>Table Ordering Active</span>
          </div>
        </div>
      )}

      {/* Common Modals */}
      <AuthModal
        isOpen={showAuthModal}
        onClose={() => setShowAuthModal(false)}
        onAuthSuccess={setCurrentUser}
      />

      {/* Floating Location Button */}
      {!showLocationPage && globalShopInfo?.latitude && globalShopInfo?.longitude && (
        <button
          className="floating-location-btn"
          onClick={() => setShowLocationPage(true)}
          title={currentLang === 'English' ? 'View Shop Location' : 'Tazama Ramani ya Duka'}
        >
          <i className="fas fa-map-marked-alt"></i>
        </button>
      )}

      <ContactUsModal
        isOpen={showContactModal}
        onClose={() => setShowContactModal(false)}
        shopInfo={globalShopInfo}
        currentLang={currentLang}
        currentUser={currentUser}
        onOpenLocation={() => setShowLocationPage(true)}
      />

      <GlobalEventBadge 
        branchId={branchId}
        shopInfo={globalShopInfo}
        currentLang={currentLang}
        onClick={handleEventBadgeClick}
      />

      {showLocationPage && (
        <ShopLocationPage
          shopInfo={globalShopInfo}
          currentLang={currentLang}
          onClose={() => setShowLocationPage(false)}
        />
      )}
    </>
  )
}

export default App
