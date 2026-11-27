import React, { useState, useEffect } from 'react';
import { apiService } from '../services/apiService';
import './ShopDirectoryPage.css';

export default function ShopDirectoryPage({ currentLang = "Swahili" }) {
  console.log("ShopDirectoryPage RENDERING!");
  const [shopsList, setShopsList] = useState([]);
  const [isLoading, setIsLoading] = useState(true);
  const [searchQuery, setSearchQuery] = useState("");
  const [selectedCategory, setSelectedCategory] = useState("All");

  useEffect(() => {
    const fetchShopsData = async () => {
      setIsLoading(true);
      try {
        const res = await apiService.getShops();
        if (res.status === 'success' && Array.isArray(res.data)) {
          setShopsList(res.data);
        }
      } catch (err) {
        console.warn("Could not fetch shops list", err);
      } finally {
        setIsLoading(false);
      }
    };
    fetchShopsData();
  }, []);

  // Extract unique categories from shops
  const categories = ["All", ...new Set(shopsList.map(shop => shop.business?.category?.name).filter(Boolean))];

  const filteredShops = shopsList.filter(shop => {
    // Show only shops with > 0 products and status active (online visible)
    if (shop.products_count <= 0) return false;
    if (shop.status !== 'active' && shop.status !== 'online') return false; // Basic online check

    // Category filter
    if (selectedCategory !== "All" && shop.business?.category?.name !== selectedCategory) {
      return false;
    }

    // Search query
    if (searchQuery) {
      const query = searchQuery.toLowerCase();
      const nameMatch = shop.name?.toLowerCase().includes(query);
      const addressMatch = shop.address?.toLowerCase().includes(query);
      const categoryMatch = shop.business?.category?.name?.toLowerCase().includes(query);
      return nameMatch || addressMatch || categoryMatch;
    }

    return true;
  });

  const texts = {
    title: currentLang === 'English' ? 'Explore Shops & Branches' : 'Gundua Maduka na Matawi',
    subtitle: currentLang === 'English' 
      ? 'Discover verified merchants, browse their catalog, and shop directly from their online storefronts.' 
      : 'Tafuta wafanyabiashara waliothibitishwa, angalia bidhaa zao, na ufanye manunuzi moja kwa moja kutoka kwenye maduka yao ya mtandaoni.',
    searchPlaceholder: currentLang === 'English' ? 'Search by name, category or location...' : 'Tafuta kwa jina, kundi au eneo...',
    visitShop: currentLang === 'English' ? 'Visit Shop' : 'Tembelea Duka',
    noShops: currentLang === 'English' ? 'No shops found matching your search.' : 'Hakuna maduka yaliyopatikana yanayoendana na utafutaji wako.',
    items: currentLang === 'English' ? 'Items' : 'Bidhaa',
    loading: currentLang === 'English' ? 'Loading shops...' : 'Inatafuta maduka...',
    defaultCategory: currentLang === 'English' ? 'Retail & Service' : 'Biashara & Huduma'
  };

  const handleShopClick = (shopId) => {
    const encodedId = btoa(shopId.toString());
    window.location.href = `/?b=${encodedId}`;
  };

  return (
    <div className="shop-directory-section">
      <div className="shop-directory-container">
      <div className="shop-directory-header">
        <h1 className="shop-directory-title">{texts.title}</h1>
        <p className="shop-directory-subtitle">{texts.subtitle}</p>
      </div>

      <div className="shop-directory-filters">
        <div className="shop-search-input-wrapper mb-4">
          <i className="fas fa-search shop-search-icon"></i>
          <input 
            type="text" 
            className="shop-search-input"
            placeholder={texts.searchPlaceholder}
            value={searchQuery}
            onChange={(e) => setSearchQuery(e.target.value)}
          />
        </div>
        
        {categories.length > 1 && (
          <div className="recommended-tabs-wrapper mt-3">
            {categories.map((cat, index) => (
              <button
                key={index}
                className={`tab-filter-btn ${selectedCategory === cat ? 'is-active' : ''}`}
                onClick={() => setSelectedCategory(cat)}
              >
                {cat}
              </button>
            ))}
          </div>
        )}
      </div>

      {isLoading ? (
        <div className="loading-shops">
          <i className="fas fa-circle-notch loading-icon"></i>
          <p>{texts.loading}</p>
        </div>
      ) : filteredShops.length > 0 ? (
        <div className="shop-directory-grid">
          {filteredShops.map(shop => {
            const categoryName = shop.business?.category?.name || texts.defaultCategory;
            
            return (
              <div 
                key={shop.id} 
                className="shop-directory-card"
                onClick={() => handleShopClick(shop.id)}
              >
                <div className="shop-card-header">
                  <div className="shop-card-icon">
                    <i className="fas fa-store"></i>
                  </div>
                  <div className="shop-card-info">
                    <h3 className="shop-card-name">{shop.name}</h3>
                    <span className="shop-card-category">{categoryName}</span>
                  </div>
                </div>

                <div className="shop-card-details">
                  <div className="shop-detail-item">
                    <i className="fas fa-map-marker-alt shop-detail-icon"></i>
                    <span>{shop.address || (currentLang === 'English' ? 'Tanzania' : 'Tanzania')}</span>
                  </div>
                  {shop.phone && (
                    <div className="shop-detail-item">
                      <i className="fas fa-phone-alt shop-detail-icon"></i>
                      <span>{shop.phone}</span>
                    </div>
                  )}
                </div>

                <div className="shop-card-footer">
                  <span className="shop-product-count">
                    <i className="fas fa-box-open" style={{ marginRight: '4px' }}></i>
                    {shop.products_count || 0} {texts.items}
                  </span>
                  <button className="shop-visit-btn" title={texts.visitShop}>
                    <i className="fas fa-arrow-right"></i>
                  </button>
                </div>
              </div>
            );
          })}
        </div>
      ) : (
        <div className="loading-shops">
          <i className="fas fa-store-slash mb-3" style={{ fontSize: '48px', color: '#cbd5e1' }}></i>
          <p>{texts.noShops}</p>
        </div>
      )}
      </div>
    </div>
  );
}
