import React from 'react';
import { STORAGE_BASE_URL } from '../services/apiService';
import './StorefrontHeroBanner.css';

export default function StorefrontHeroBanner({ shopInfo }) {
  if (!shopInfo) return null;

  return (
    <div 
      className="storefront-hero-banner"
      style={shopInfo.business?.banner ? { '--dynamic-banner': `url(${STORAGE_BASE_URL}/${shopInfo.business.banner})` } : {}}
    >
      {/* Main content container */}
      <div className="storefront-hero-content">
         {/* Left side: Logo and Info */}
         <div className="storefront-brand-section">
           <div className="storefront-logo" style={{ padding: shopInfo.business?.logo ? 0 : undefined, overflow: 'hidden' }}>
             {shopInfo.business?.logo ? (
               <img 
                 src={`${STORAGE_BASE_URL}/${shopInfo.business.logo}`} 
                 alt={`${shopInfo.name} Logo`} 
                 style={{ width: '100%', height: '100%', objectFit: 'cover' }} 
               />
             ) : (
               <i className="fas fa-store"></i>
             )}
           </div>
           
           <div className="storefront-name-block">
             <h1 className="storefront-name">
               {shopInfo.name}
             </h1>
             <div className="storefront-meta">
               <span className="storefront-meta-item">
                 <i className="fas fa-map-marker-alt text-success me-2"></i> 
                 {shopInfo.address || "Duka Lipo Hewani (StockFlow Partner)"}
               </span>
               <span className="storefront-verified-badge">
                 <i className="fas fa-shield-check me-1"></i> THIBITISHWA
               </span>
             </div>
           </div>
         </div>

         {/* Right side: Branches Selector */}
         {shopInfo.business?.branches && shopInfo.business.branches.length > 1 && (
           <div className="storefront-branches-section">
             <span className="storefront-branches-title">
               <i className="fas fa-code-branch me-2"></i>Matawi Mengine
             </span>
             <div className="storefront-branches-list">
               {shopInfo.business.branches.filter(b => b.id !== shopInfo.id).map(branch => {
                 const encodedId = window.btoa ? window.btoa(branch.id.toString()) : branch.id;
                 return (
                   <a 
                     key={branch.id} 
                     href={`/?b=${encodedId}`}
                     className="storefront-branch-pill"
                   >
                     {branch.name}
                   </a>
                 );
               })}
             </div>
           </div>
         )}
      </div>
    </div>
  );
}
