import React, { useState, useEffect } from 'react';
import { apiService, STORAGE_BASE_URL } from '../services/apiService';
import './ContactUsModal.css';

export default function ContactUsModal({ isOpen, onClose, shopInfo, currentLang = "Swahili", currentUser, onOpenLocation }) {
  const [formData, setFormData] = useState({
    name: '',
    email: '',
    phone: '',
    subject: '',
    message: ''
  });
  const [isSubmitting, setIsSubmitting] = useState(false);
  const [submitStatus, setSubmitStatus] = useState(null); // 'success' or 'error'

  useEffect(() => {
    if (isOpen && currentUser) {
      setFormData(prev => ({
        ...prev,
        name: currentUser.name || prev.name,
        email: currentUser.email || prev.email,
        phone: currentUser.phone || prev.phone
      }));
    }
  }, [isOpen, currentUser]);

  if (!isOpen) return null;

  const handleChange = (e) => {
    setFormData({
      ...formData,
      [e.target.name]: e.target.value
    });
  };

  const handleSubmit = async (e) => {
    e.preventDefault();
    setIsSubmitting(true);
    setSubmitStatus(null);

    try {
      const payload = {
        ...formData,
        branch_id: shopInfo?.id,
        business_id: shopInfo?.business_id
      };
      
      const response = await apiService.sendContactMessage(payload);
      
      if (response && response.status === 'success') {
        setSubmitStatus('success');
        setFormData({ name: '', email: '', phone: '', subject: '', message: '' });
        setTimeout(() => {
          onClose();
          setSubmitStatus(null);
        }, 3000);
      } else {
        throw new Error('Failed to send message');
      }
    } catch (error) {
      console.error("Contact message error:", error);
      setSubmitStatus('error');
    } finally {
      setIsSubmitting(false);
    }
  };

  const renderContactInfo = () => {
    if (!shopInfo) return null;
    
    // Fallbacks to business if branch is missing details
    const phone = shopInfo.phone || shopInfo.business?.phone || "+255 000 000 000";
    const email = shopInfo.email || shopInfo.business?.email || "N/A";
    const address = shopInfo.address || shopInfo.location || shopInfo.business?.address || "Tanzania";
    
    return (
      <div className="contact-info-panel">
        <h3 className="contact-info-title">
          {currentLang === 'English' ? 'Branch Details' : currentLang === 'French' ? 'Détails de la Succursale' : 'Taarifa za Duka'}
        </h3>
        
        <div className="info-item">
          <div className="info-icon"><i className="fas fa-map-marker-alt"></i></div>
          <div className="info-text">
            <strong>{currentLang === 'English' ? 'Address' : 'Mahali'}</strong>
            <span>{address}</span>
          </div>
        </div>

        <div className="info-item">
          <div className="info-icon"><i className="fas fa-phone-alt"></i></div>
          <div className="info-text">
            <strong>{currentLang === 'English' ? 'Phone' : 'Simu'}</strong>
            <span><a href={`tel:${phone}`}>{phone}</a></span>
          </div>
        </div>

        {email !== "N/A" && (
          <div className="info-item">
            <div className="info-icon"><i className="far fa-envelope"></i></div>
            <div className="info-text">
              <strong>{currentLang === 'English' ? 'Email' : 'Barua Pepe'}</strong>
              <span><a href={`mailto:${email}`}>{email}</a></span>
            </div>
          </div>
        )}

        {shopInfo.latitude && shopInfo.longitude && (
          <button 
            type="button" 
            className="btn-view-map-dedicated"
            onClick={() => {
              onClose(); // close contact modal
              if (onOpenLocation) onOpenLocation();
            }}
          >
            <i className="fas fa-map-marked-alt"></i>
            {currentLang === 'English' ? 'View on Map' : 'Tazama kwenye Ramani'}
          </button>
        )}
      </div>
    );
  };

  return (
    <div className="contact-modal-overlay animate-fade-in" onClick={onClose}>
      <div className="contact-modal-content animate-scale-in" onClick={(e) => e.stopPropagation()}>
        <button className="contact-close-btn" onClick={onClose}>
          <i className="fas fa-times"></i>
        </button>

        <div className="contact-modal-header">
          <div className="contact-brand-logo">
             {shopInfo?.business?.logo ? (
              <img src={`${STORAGE_BASE_URL}/${shopInfo.business.logo}`} alt="Logo" />
            ) : (
              <i className="fas fa-store"></i>
            )}
          </div>
          <h2>{currentLang === 'English' ? 'Contact Us' : currentLang === 'French' ? 'Contactez-nous' : 'Wasiliana Nasi'}</h2>
          <p className="contact-subtitle">
             {shopInfo?.name ? `${shopInfo.name}` : 'StockFlow Partner'}
          </p>
        </div>

        <div className="contact-modal-body">
          {renderContactInfo()}

          <div className="contact-form-panel">
            {submitStatus === 'success' ? (
              <div className="contact-success-message animate-fade-in">
                <i className="fas fa-check-circle"></i>
                <h3>{currentLang === 'English' ? 'Message Sent!' : 'Ujumbe Umetumwa!'}</h3>
                <p>{currentLang === 'English' ? 'We will get back to you shortly.' : 'Tutarudi kwako hivi punde.'}</p>
              </div>
            ) : (
              <form onSubmit={handleSubmit} className="contact-form">
                {submitStatus === 'error' && (
                   <div className="contact-error-alert animate-fade-in">
                     <i className="fas fa-exclamation-triangle"></i>
                     <span>{currentLang === 'English' ? 'Failed to send message. Try again.' : 'Imeshindwa kutuma ujumbe. Jaribu tena.'}</span>
                   </div>
                )}
                
                <div className="form-row">
                  <div className="form-group">
                    <label>{currentLang === 'English' ? 'Your Name' : 'Jina Lako'} *</label>
                    <input 
                      type="text" 
                      name="name" 
                      required 
                      value={formData.name} 
                      onChange={handleChange}
                      placeholder={currentLang === 'English' ? 'John Doe' : 'Mfano: John Doe'}
                    />
                  </div>
                  <div className="form-group">
                    <label>{currentLang === 'English' ? 'Phone Number' : 'Namba ya Simu'}</label>
                    <input 
                      type="tel" 
                      name="phone" 
                      value={formData.phone} 
                      onChange={handleChange}
                      placeholder="+255 700 000 000"
                    />
                  </div>
                </div>

                <div className="form-group">
                  <label>{currentLang === 'English' ? 'Email Address' : 'Barua Pepe'} *</label>
                  <input 
                    type="email" 
                    name="email" 
                    required 
                    value={formData.email} 
                    onChange={handleChange}
                    placeholder="example@mail.com"
                  />
                </div>

                <div className="form-group">
                  <label>{currentLang === 'English' ? 'Subject' : 'Kichwa cha Habari'} *</label>
                  <input 
                    type="text" 
                    name="subject" 
                    required 
                    value={formData.subject} 
                    onChange={handleChange}
                    placeholder={currentLang === 'English' ? 'Order Inquiry' : 'Kuhusu Oda Yangu'}
                  />
                </div>

                <div className="form-group">
                  <label>{currentLang === 'English' ? 'Message' : 'Ujumbe Wako'} *</label>
                  <textarea 
                    name="message" 
                    required 
                    rows="4" 
                    value={formData.message} 
                    onChange={handleChange}
                    placeholder={currentLang === 'English' ? 'How can we help you?' : 'Tunawezaje kukusaidia?'}
                  ></textarea>
                </div>

                <button type="submit" className="contact-submit-btn" disabled={isSubmitting}>
                  {isSubmitting ? (
                    <><i className="fas fa-spinner fa-spin"></i> {currentLang === 'English' ? 'Sending...' : 'Inatuma...'}</>
                  ) : (
                    <><i className="fas fa-paper-plane"></i> {currentLang === 'English' ? 'Send Message' : 'Tuma Ujumbe'}</>
                  )}
                </button>
              </form>
            )}
          </div>
        </div>
      </div>
    </div>
  );
}
