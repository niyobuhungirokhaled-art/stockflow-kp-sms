import React, { useState } from 'react';
import { apiService } from '../services/apiService';
import './AuthModal.css';

export default function AuthModal({ isOpen, onClose, onAuthSuccess }) {
  const [mode, setMode] = useState('login'); // 'login' or 'register'
  const [formData, setFormData] = useState({
    name: '',
    email: '',
    phone: '',
    password: '',
    confirmPassword: ''
  });
  
  const [loading, setLoading] = useState(false);
  const [errorMsg, setErrorMsg] = useState('');
  const [successMsg, setSuccessMsg] = useState('');

  if (!isOpen) return null;

  const handleChange = (e) => {
    setFormData({
      ...formData,
      [e.target.name]: e.target.value
    });
    setErrorMsg('');
  };

  const handleSubmit = async (e) => {
    e.preventDefault();
    setErrorMsg('');
    setSuccessMsg('');
    setLoading(true);

    try {
      if (mode === 'login') {
        const data = await apiService.loginCustomer(formData.email, formData.password);

        // Store Token & User details
        localStorage.setItem('apiToken', data.token);
        localStorage.setItem('currentUser', JSON.stringify(data.user));
        
        setSuccessMsg('Safi kabisa! Umeingia kwa mafanikio.');
        setTimeout(() => {
          onAuthSuccess(data.user);
          onClose();
        }, 1500);

      } else {
        // Validate password match
        if (formData.password !== formData.confirmPassword) {
          throw new Error('Nenosiri hazilingani! Passwords do not match.');
        }

        let finalEmail = formData.email;
        if (!finalEmail || finalEmail.trim() === '') {
          // Auto-generate email based on name
          const cleanName = formData.name.replace(/\s+/g, '').toLowerCase() || 'user';
          finalEmail = `${cleanName}@stockflow.com`;
        }

        const data = await apiService.registerCustomer(
          formData.name,
          finalEmail,
          formData.phone,
          formData.password
        );

        // Store Token & User details
        localStorage.setItem('apiToken', data.token);
        localStorage.setItem('currentUser', JSON.stringify(data.user));

        setSuccessMsg('Marekebisho yamekamilika! Akaunti imetengenezwa.');
        setTimeout(() => {
          onAuthSuccess(data.user);
          onClose();
        }, 1500);
      }
    } catch (err) {
      console.error(err);
      setErrorMsg(err.message || 'Itilafu imetokea. Tafadhali jaribu tena baadaye.');
    } finally {
      setLoading(false);
    }
  };

  return (
    <div className="auth-modal-overlay" onClick={onClose}>
      <div className="auth-modal-card animate-scale-in" onClick={(e) => e.stopPropagation()}>
        
        {/* Modal Close Button */}
        <button className="auth-close-btn" onClick={onClose} aria-label="Close modal">
          <i className="fas fa-times"></i>
        </button>

        {/* Brand Header */}
        <div className="auth-brand-header">
          <div className="auth-logo-basket">
            <i className="fas fa-shopping-basket"></i>
          </div>
          <h3 className="auth-brand-title">Stock<span>Flow</span> KP</h3>
          <p className="auth-brand-subtitle">Duka Online & Live Sync Dashboard</p>
        </div>

        {/* Tab switchers */}
        <div className="auth-tabs-row">
          <button 
            className={`auth-tab-btn ${mode === 'login' ? 'is-active' : ''}`}
            onClick={() => { setMode('login'); setErrorMsg(''); setSuccessMsg(''); }}
            type="button"
          >
            <i className="fas fa-sign-in-alt me-2"></i> Ingia (Login)
          </button>
          <button 
            className={`auth-tab-btn ${mode === 'register' ? 'is-active' : ''}`}
            onClick={() => { setMode('register'); setErrorMsg(''); setSuccessMsg(''); }}
            type="button"
          >
            <i className="fas fa-user-plus me-2"></i> Jisajili (Register)
          </button>
        </div>

        {/* Status Messages */}
        {errorMsg && (
          <div className="auth-alert alert-danger animate-fade-in">
            <i className="fas fa-exclamation-circle me-2"></i>
            <span>{errorMsg}</span>
          </div>
        )}

        {successMsg && (
          <div className="auth-alert alert-success animate-fade-in">
            <i className="fas fa-check-circle me-2"></i>
            <span>{successMsg}</span>
          </div>
        )}

        {/* Authentication Form */}
        <form className="auth-fields-form" onSubmit={handleSubmit}>
          {mode === 'register' && (
            <div className="auth-input-group">
              <label className="auth-input-label">Jina Kamili (Full Name)</label>
              <div className="auth-input-wrapper">
                <i className="far fa-user auth-field-icon"></i>
                <input 
                  type="text" 
                  name="name"
                  className="auth-text-input" 
                  placeholder="Mfano: John Doe" 
                  value={formData.name}
                  onChange={handleChange}
                  required
                />
              </div>
            </div>
          )}

          <div className="auth-input-group">
            <label className="auth-input-label">Barua Pepe (Email Address)</label>
            <div className="auth-input-wrapper">
              <i className="far fa-envelope auth-field-icon"></i>
              <input 
                type="email" 
                name="email"
                className="auth-text-input" 
                placeholder={mode === 'register' ? "Hiari (Optional) au mteja@stockflow.com" : "Mfano: mteja@stockflow.com"} 
                value={formData.email}
                onChange={handleChange}
                required={mode === 'login'}
              />
            </div>
          </div>

          {mode === 'register' && (
            <div className="auth-input-group">
              <label className="auth-input-label">Namba ya Simu (Phone Number)</label>
              <div className="auth-input-wrapper">
                <i className="fas fa-phone-alt auth-field-icon"></i>
                <input 
                  type="tel" 
                  name="phone"
                  className="auth-text-input" 
                  placeholder="Mfano: +255 712 345 678" 
                  value={formData.phone}
                  onChange={handleChange}
                />
              </div>
            </div>
          )}

          <div className="auth-input-group">
            <label className="auth-input-label">Nenosiri (Password)</label>
            <div className="auth-input-wrapper">
              <i className="fas fa-lock auth-field-icon"></i>
              <input 
                type="password" 
                name="password"
                className="auth-text-input" 
                placeholder="Kiwango cha juu cha nenosiri" 
                value={formData.password}
                onChange={handleChange}
                required
                minLength={8}
              />
            </div>
          </div>

          {mode === 'register' && (
            <div className="auth-input-group">
              <label className="auth-input-label">Thibitisha Nenosiri (Confirm Password)</label>
              <div className="auth-input-wrapper">
                <i className="fas fa-shield-alt auth-field-icon"></i>
                <input 
                  type="password" 
                  name="confirmPassword"
                  className="auth-text-input" 
                  placeholder="Rudia nenosiri hapa" 
                  value={formData.confirmPassword}
                  onChange={handleChange}
                  required
                  minLength={8}
                />
              </div>
            </div>
          )}

          {/* Submit Action Button */}
          <button 
            type="submit" 
            className="auth-submit-btn" 
            disabled={loading}
          >
            {loading ? (
              <span className="auth-spinner"></span>
            ) : mode === 'login' ? (
              <>Ingia Sasa <i className="fas fa-arrow-right ms-2"></i></>
            ) : (
              <>Kamilisha Usajili <i className="fas fa-check ms-2"></i></>
            )}
          </button>
        </form>

        {/* Footer Guarantee */}
        <div className="auth-modal-footer">
          <i className="fas fa-shield-alt text-success me-1"></i> Ulinzi thabiti wa data yako na muunganisho wa Laravel SSL.
        </div>

      </div>
    </div>
  );
}
