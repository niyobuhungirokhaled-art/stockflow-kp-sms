import React, { useState } from 'react';
import { API_DIRECTORY } from '../services/apiService';
import './ApiServiceViewer.css';

export default function ApiServiceViewer({ onClose }) {
  const [activeCategory, setActiveCategory] = useState('All');
  const [expandedRoute, setExpandedRoute] = useState(null);
  const [copiedUrl, setCopiedUrl] = useState(null);

  const categories = ['All', ...API_DIRECTORY.map(dir => dir.category)];

  const handleCopyUrl = (url, index) => {
    navigator.clipboard.writeText(url);
    setCopiedUrl(index);
    setTimeout(() => setCopiedUrl(null), 2000);
  };

  const filteredDirectory = activeCategory === 'All'
    ? API_DIRECTORY
    : API_DIRECTORY.filter(dir => dir.category === activeCategory);

  return (
    <div className="api-viewer-container animate-fade-in">
      <div className="api-viewer-header">
        <div className="api-header-left">
          <div className="api-pulse-indicator">
            <span className="pulse-dot"></span>
            Laravel API Live
          </div>
          <h2 className="api-viewer-title">StockFlow KP — Centralized API Service</h2>
          <p className="api-viewer-subtitle">
            Hati za matumizi ya endpoints za Laravel backend zinazowezesha duka kufanya kazi.
          </p>
        </div>
        <button className="api-close-btn animate-hover" onClick={onClose} type="button">
          Rudi Nyumbani (Home) <i className="fas fa-arrow-right ms-2"></i>
        </button>
      </div>

      {/* Categories Switchers */}
      <div className="api-categories-tabs">
        {categories.map((cat, idx) => (
          <button
            key={idx}
            className={`api-cat-tab ${activeCategory === cat ? 'is-active' : ''}`}
            onClick={() => setActiveCategory(cat)}
            type="button"
          >
            {cat}
          </button>
        ))}
      </div>

      {/* Main Routes Showcase Grid */}
      <div className="api-routes-grid">
        {filteredDirectory.map((catDir, catIdx) => (
          <div className="api-category-block" key={catIdx}>
            <h3 className="api-block-title">
              <i className="fas fa-folder-open text-success me-2"></i> {catDir.category}
            </h3>

            <div className="api-routes-list">
              {catDir.endpoints.map((route, routeIdx) => {
                const uniqueKey = `${catIdx}-${routeIdx}`;
                const isExpanded = expandedRoute === uniqueKey;
                const isCopied = copiedUrl === uniqueKey;

                return (
                  <div className={`api-route-card ${isExpanded ? 'is-expanded' : ''}`} key={routeIdx}>
                    
                    {/* Compact Header Summary */}
                    <div 
                      className="api-route-header-summary"
                      onClick={() => setExpandedRoute(isExpanded ? null : uniqueKey)}
                    >
                      <div className="api-route-method-badge-group">
                        <span className={`api-method-badge badge-${route.method.toLowerCase()}`}>
                          {route.method}
                        </span>
                        <code className="api-route-url-code">{route.url}</code>
                      </div>

                      <div className="api-route-info-aside">
                        <span className="api-route-friendly-name">{route.name}</span>
                        <i className={`fas fa-chevron-${isExpanded ? 'up' : 'down'} collapse-arrow`}></i>
                      </div>
                    </div>

                    {/* Collapsible Deep Details */}
                    {isExpanded && (
                      <div className="api-route-details-panel animate-scale-in">
                        <div className="api-detail-row">
                          <strong>Maelezo (Description):</strong>
                          <p className="api-desc-en">{route.description}</p>
                          <p className="api-desc-sw"><i className="fas fa-info-circle me-1 text-success"></i> {route.swahiliDescription}</p>
                        </div>

                        {/* Interactive Copy Actions */}
                        <div className="api-actions-bar">
                          <button 
                            className="api-copy-btn animate-hover"
                            onClick={() => handleCopyUrl(route.url, uniqueKey)}
                            type="button"
                          >
                            {isCopied ? (
                              <><i className="fas fa-check text-success me-1"></i> Imenakiliwa!</>
                            ) : (
                              <><i className="far fa-copy me-1"></i> Nakili URL (Copy Endpoint)</>
                            )}
                          </button>
                        </div>

                        {/* Request / Response JSON Mockups */}
                        <div className="api-json-showcase-row">
                          {route.payload && (
                            <div className="api-json-block">
                              <span className="api-json-label">Request Payload (JSON)</span>
                              <pre className="api-json-pre">
                                {JSON.stringify(route.payload, null, 2)}
                              </pre>
                            </div>
                          )}

                          <div className="api-json-block">
                            <span className="api-json-label">Response Example (JSON)</span>
                            <pre className="api-json-pre response-pre">
                              {JSON.stringify(route.response, null, 2)}
                            </pre>
                          </div>
                        </div>

                      </div>
                    )}

                  </div>
                );
              })}
            </div>
          </div>
        ))}
      </div>

      <div className="api-viewer-footer">
        <i className="fas fa-server me-1"></i> Connected to Laravel Gateway on host: <strong>192.168.167.223</strong> on port <strong>8000</strong>.
      </div>
    </div>
  );
}
