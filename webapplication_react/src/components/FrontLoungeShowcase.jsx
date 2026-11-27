import React, { useState, useEffect } from 'react';
import { apiService, STORAGE_BASE_URL } from '../services/apiService';
import './FrontLoungeShowcase.css';

export default function FrontLoungeShowcase({ branchId }) {
  const [loungeImages, setLoungeImages] = useState([]);
  const [loading, setLoading] = useState(true);
  const [activePhoto, setActivePhoto] = useState(null);

  useEffect(() => {
    const params = new URLSearchParams(window.location.search);
    const bToken = params.get('b') || branchId || '';

    apiService.getLoungeImages(bToken)
      .then(res => {
        if (res && res.status === 'success' && Array.isArray(res.data)) {
          setLoungeImages(res.data);
        }
      })
      .catch(err => console.error('Failed to load lounge images:', err))
      .finally(() => setLoading(false));
  }, [branchId]);

  if (loading || loungeImages.length === 0) {
    return null; // Don't render if no lounge images uploaded
  }

  return (
    <div className="container mt-4 mb-4">
      <div className="lounge-showcase-card shadow-sm p-4 rounded-4 border-0">
        <div className="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
          <div>
            <h4 className="fw-bold mb-1 d-flex align-items-center text-dark">
              <i className="fas fa-glass-martini-alt text-warning me-2 fs-5"></i>
              Front Lounge & Atmosphere
            </h4>
            <p className="text-muted small mb-0">Tazama picha za eneo letu la Front Lounge na VIP spaces</p>
          </div>
          <span className="badge bg-warning text-dark px-3 py-2 rounded-pill fw-bold" style={{ fontSize: '12px' }}>
            <i className="fas fa-camera me-1"></i> {loungeImages.length} Picha
          </span>
        </div>

        {/* Lounge Image Grid */}
        <div className="row g-3">
          {loungeImages.map((img) => (
            <div key={img.id} className="col-6 col-md-4 col-lg-3">
              <div 
                className="lounge-photo-item rounded-4 overflow-hidden position-relative shadow-sm"
                onClick={() => setActivePhoto(img)}
              >
                <img 
                  src={img.image_url || `${STORAGE_BASE_URL}/${img.image_path}`} 
                  alt={img.title || "Front Lounge"} 
                  className="w-100 h-100 object-fit-cover"
                  style={{ height: '180px', transition: 'transform 0.3s ease' }}
                />
                <div className="lounge-photo-overlay p-3 d-flex flex-column justify-content-end">
                  <h6 className="fw-bold text-white mb-0 text-truncate">{img.title || 'Front Lounge'}</h6>
                  {img.description && (
                    <small className="text-white-50 text-truncate">{img.description}</small>
                  )}
                </div>
              </div>
            </div>
          ))}
        </div>
      </div>

      {/* Lightbox / Zoom Modal */}
      {activePhoto && (
        <div className="lounge-modal-backdrop" onClick={() => setActivePhoto(null)}>
          <div className="lounge-modal-content p-3 rounded-4" onClick={(e) => e.stopPropagation()}>
            <div className="d-flex justify-content-between align-items-center mb-2">
              <h6 className="fw-bold text-white mb-0">{activePhoto.title || 'Front Lounge Photo'}</h6>
              <button 
                className="btn btn-sm btn-outline-light rounded-circle" 
                onClick={() => setActivePhoto(null)}
              >
                <i className="fas fa-times"></i>
              </button>
            </div>
            <img 
              src={activePhoto.image_url || `${STORAGE_BASE_URL}/${activePhoto.image_path}`} 
              alt={activePhoto.title}
              className="w-100 rounded-3"
              style={{ maxHeight: '70vh', objectFit: 'contain' }}
            />
            {activePhoto.description && (
              <p className="text-light small mt-2 mb-0">{activePhoto.description}</p>
            )}
          </div>
        </div>
      )}
    </div>
  );
}
