import React, { useState, useEffect } from 'react';
import { apiService } from '../services/apiService';
import './CategoryList.css';

export default function CategoryList({ currentLang = "Swahili", onCategoryClick }) {
  const [categories, setCategories] = useState([
    {
      name: "Electronics",
      count: "320+ Products",
      image: "https://images.unsplash.com/photo-1505740420928-5e560c06d30e?w=150&auto=format&fit=crop&q=80"
    },
    {
      name: "Fashion",
      count: "450+ Products",
      image: "https://images.unsplash.com/photo-1483985988355-763728e1935b?w=150&auto=format&fit=crop&q=80"
    },
    {
      name: "Grocery",
      count: "620+ Products",
      image: "https://images.unsplash.com/photo-1542838132-92c53300491e?w=150&auto=format&fit=crop&q=80"
    },
    {
      name: "Pharmacy",
      count: "190+ Products",
      image: "https://images.unsplash.com/photo-1586015555751-63bb77f4322a?w=150&auto=format&fit=crop&q=80"
    },
    {
      name: "Hardware",
      count: "280+ Products",
      image: "https://images.unsplash.com/photo-1581244277943-fe4a9c777189?w=150&auto=format&fit=crop&q=80"
    },
    {
      name: "Restaurant",
      count: "150+ Products",
      image: "https://images.unsplash.com/photo-1517248135467-4c7edcad34c4?w=150&auto=format&fit=crop&q=80"
    }
  ]);

  useEffect(() => {
    const fetchApiCategories = async () => {
      try {
        const json = await apiService.getShopCategories();
        if (json.status === 'success' && Array.isArray(json.data) && json.data.length > 0) {
          const imageMap = {
            "electronics": "https://images.unsplash.com/photo-1505740420928-5e560c06d30e?w=150&auto=format&fit=crop&q=80",
            "fashion": "https://images.unsplash.com/photo-1483985988355-763728e1935b?w=150&auto=format&fit=crop&q=80",
            "grocery": "https://images.unsplash.com/photo-1542838132-92c53300491e?w=150&auto=format&fit=crop&q=80",
            "pharmacy": "https://images.unsplash.com/photo-1586015555751-63bb77f4322a?w=150&auto=format&fit=crop&q=80",
            "hardware": "https://images.unsplash.com/photo-1581244277943-fe4a9c777189?w=150&auto=format&fit=crop&q=80",
            "restaurant": "https://images.unsplash.com/photo-1517248135467-4c7edcad34c4?w=150&auto=format&fit=crop&q=80",
            "salon": "https://images.unsplash.com/photo-1560066984-138dadb4c035?w=150&auto=format&fit=crop&q=80",
            "stationery": "https://images.unsplash.com/photo-1456513080510-7bf3a84b82f8?w=150&auto=format&fit=crop&q=80",
            "furniture": "https://images.unsplash.com/photo-1524758631624-e2822e304c36?w=150&auto=format&fit=crop&q=80",
            "cosmetics": "https://images.unsplash.com/photo-1608248597279-f99d160bfcbc?w=150&auto=format&fit=crop&q=80",
            "automotive": "https://images.unsplash.com/photo-1486006920555-c77dce18193b?w=150&auto=format&fit=crop&q=80",
            "agriculture": "https://images.unsplash.com/photo-1595974482597-4b8da8879bc5?w=150&auto=format&fit=crop&q=80",
            "service": "https://images.unsplash.com/photo-1454165804606-c3d57bc86b40?w=150&auto=format&fit=crop&q=80",
            "boutique": "https://images.unsplash.com/photo-1441986300917-64674bd600d8?w=150&auto=format&fit=crop&q=80",
            "jewelry": "https://images.unsplash.com/photo-1599643478518-a784e5dc4c8f?w=150&auto=format&fit=crop&q=80",
            "education": "https://images.unsplash.com/photo-1523050854058-8df90110c9f1?w=150&auto=format&fit=crop&q=80",
            "healthcare": "https://images.unsplash.com/photo-1505751172876-fa1923c5c528?w=150&auto=format&fit=crop&q=80",
            "construction": "https://images.unsplash.com/photo-1504307651254-35680f356dfd?w=150&auto=format&fit=crop&q=80"
          };
          const mapped = json.data.map(cat => ({
            name: cat.name,
            count: cat.products_count ? `${cat.products_count} Products` : `${(cat.name.length * 45) + 120}+ Products`,
            image: imageMap[cat.slug?.toLowerCase()] || imageMap[cat.name?.toLowerCase()] || "https://images.unsplash.com/photo-1542838132-92c53300491e?w=150&auto=format&fit=crop&q=80"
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
    <section className="category-list-section">
      <div className="category-list-container">
        <div className="category-scroll-wrapper">
          {categories.map((cat, idx) => (
            <div 
              className="category-card-item" 
              key={idx} 
              onClick={() => onCategoryClick && onCategoryClick(cat.name)}
              style={{ cursor: 'pointer' }}
            >
              <div className="category-circle-wrapper">
                <img src={cat.image} alt={cat.name} className="category-circle-image" />
              </div>
              <h3 className="category-card-title">{cat.name}</h3>
              <span className="category-card-count">
                {currentLang === 'English' 
                    ? `${cat.count.replace(/[^0-9+]/g, '')} Products` 
                    : currentLang === 'French' 
                    ? `${cat.count.replace(/[^0-9+]/g, '')} Produits` 
                    : `Bidhaa ${cat.count.replace(/[^0-9+]/g, '')}`
                }
              </span>
            </div>
          ))}
        </div>
      </div>
    </section>
  );
}
