import React, { useState, useEffect } from 'react';
import './GuestAccountScreen.css';
import { User, Mail, Phone, MapPin, CreditCard, ShieldCheck, Sparkles, Trash2, Edit3, Save, CheckCircle2, BookmarkCheck, Home } from 'lucide-react';

export default function GuestAccountScreen({ onNavigate }) {
  const [profile, setProfile] = useState(null);
  const [isEditing, setIsEditing] = useState(false);
  const [formData, setFormData] = useState({
    fullName: '',
    email: '',
    phone: '',
    gender: 'Male',
    nationality: 'Tanzanian',
    idType: 'National ID (NIDA)',
    idNumber: '',
    address: ''
  });
  const [savedSuccess, setSavedSuccess] = useState(false);
  const [activeBookingNo, setActiveBookingNo] = useState(null);

  useEffect(() => {
    // Load stored guest profile
    try {
      const stored = localStorage.getItem('rh_saved_guest_profile');
      if (stored) {
        const parsed = JSON.parse(stored);
        setProfile(parsed);
        setFormData(parsed);
      }
    } catch (e) {
      console.error('Error loading guest profile:', e);
    }

    // Check active booking reference
    const bNo = localStorage.getItem('rh_active_booking_number');
    if (bNo) {
      setActiveBookingNo(bNo);
    }
  }, []);

  const handleChange = (field, val) => {
    setFormData({ ...formData, [field]: val });
  };

  const handleSaveProfile = (e) => {
    e.preventDefault();
    try {
      const updatedProfile = {
        ...formData,
        lastSaved: new Date().toLocaleDateString('en-US', { year: 'numeric', month: 'short', day: 'numeric' })
      };
      localStorage.setItem('rh_saved_guest_profile', JSON.stringify(updatedProfile));
      setProfile(updatedProfile);
      setIsEditing(false);
      setSavedSuccess(true);
      setTimeout(() => setSavedSuccess(false), 3000);
    } catch (e) {
      console.error('Error saving profile:', e);
    }
  };

  const handleClearProfile = () => {
    if (window.confirm('Je, una uhakika unataka kufuta taarifa zako zilizohifadhiwa?')) {
      localStorage.removeItem('rh_saved_guest_profile');
      setProfile(null);
      setFormData({
        fullName: '',
        email: '',
        phone: '',
        gender: 'Male',
        nationality: 'Tanzanian',
        idType: 'National ID (NIDA)',
        idNumber: '',
        address: ''
      });
      setIsEditing(false);
    }
  };

  return (
    <div className="guest-account" style={{ maxWidth: '760px', margin: '0 auto', width: '100%', display: 'flex', flexDirection: 'column', gap: '20px', padding: '0 4px' }}>

      <div className="guest-account-heading">
        <p>Account</p>
        <h1>Personal info</h1>
        <span>Manage your details for a smoother next stay.</span>
      </div>
      {/* Account Screen Header */}
      <div className="guest-account-card" style={{ padding: '24px', borderRadius: '20px', background: '#ffffff', border: '1px solid #dddddd' }}>
        <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between', flexWrap: 'wrap', gap: '16px' }}>
          <div style={{ display: 'flex', alignItems: 'center', gap: '16px' }}>
            <div style={{
              width: '56px',
              height: '56px',
              borderRadius: '50%',
              background: '#222222',
              display: 'flex',
              alignItems: 'center',
              justifyContent: 'center',
              color: '#ffffff',
              fontWeight: 800,
              fontSize: '22px',
              flexShrink: 0
            }}>
              {profile?.fullName ? profile.fullName.charAt(0).toUpperCase() : <User size={28} />}
            </div>
            <div>
              <h2 className="guest-account-name" style={{ fontSize: '20px', fontWeight: 800, color: '#222222', margin: 0 }}>
                {profile?.fullName || 'Guest Profile Account'}
              </h2>
              <span style={{ fontSize: '12px', color: '#717171', display: 'flex', alignItems: 'center', gap: '6px', marginTop: '2px' }}>
                <ShieldCheck size={14} color="#10b981" />
                {profile ? `Saved for your next stay (Last saved: ${profile.lastSaved || 'Recently'})` : 'No saved profile found'}
              </span>
            </div>
          </div>

          <div style={{ display: 'flex', gap: '10px' }}>
            {profile && !isEditing && (
              <button onClick={() => setIsEditing(true)} className="guest-account-button guest-account-button-secondary" style={{ padding: '8px 14px', fontSize: '12px', display: 'flex', alignItems: 'center', gap: '6px' }}>
                <Edit3 size={14} />
                <span>Edit Info</span>
              </button>
            )}
            <button onClick={() => onNavigate('home')} className="guest-account-button guest-account-button-primary" style={{ padding: '8px 16px', fontSize: '12px', display: 'flex', alignItems: 'center', gap: '6px' }}>
              <Home size={14} />
              <span>Explore stays</span>
            </button>
          </div>
        </div>
      </div>

      {/* Active Booking Banner */}
      {activeBookingNo && (
        <div style={{
          backgroundColor: '#f3faf7',
          border: '1px solid #10b981',
          borderRadius: '16px',
          padding: '16px 20px',
          display: 'flex',
          alignItems: 'center',
          justifyContent: 'space-between',
          flexWrap: 'wrap',
          gap: '12px',
          boxShadow: 'none'
        }}>
          <div style={{ display: 'flex', alignItems: 'center', gap: '12px' }}>
            <BookmarkCheck size={24} color="#008a6a" />
            <div>
              <strong style={{ fontSize: '14px', color: '#222222', display: 'block' }}>Your reservation</strong>
              <span style={{ fontSize: '11px', color: '#717171' }}>Booking Reference: <strong style={{ color: '#222222' }}>#{activeBookingNo}</strong></span>
            </div>
          </div>
          <button onClick={() => onNavigate('confirmation')} className="guest-account-button guest-account-button-primary" style={{ padding: '8px 16px', fontSize: '12px' }}>
            <span>View reservation</span>

          </button>
        </div>
      )}

      {savedSuccess && (
        <div style={{ backgroundColor: '#f3faf7', border: '1px solid rgba(16, 185, 129, 0.4)', borderRadius: '12px', padding: '12px 16px', color: '#222222', fontSize: '13px', display: 'flex', alignItems: 'center', gap: '10px' }}>
          <CheckCircle2 size={18} color="#10b981" />
          <span>Taarifa zako zimehifadhiwa kikamilifu! Zitatumika kiotomatiki wakati wa kuweka nafasi ya chumba.</span>
        </div>
      )}

      {/* Guest Profile Details or Edit Form Card */}
      <div className="guest-account-card" style={{ padding: '24px', borderRadius: '20px', backgroundColor: '#ffffff', border: '1px solid #dddddd' }}>

        <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', marginBottom: '20px', borderBottom: '1px solid #ebebeb', paddingBottom: '12px' }}>
          <h3 style={{ fontSize: '16px', fontWeight: 800, color: '#222222', margin: 0, display: 'flex', alignItems: 'center', gap: '8px' }}>
            <User size={18} />
            <span>Personal details</span>
          </h3>
          {profile && (
            <button onClick={handleClearProfile} style={{ background: 'none', border: 'none', color: '#ef4444', fontSize: '12px', cursor: 'pointer', display: 'flex', alignItems: 'center', gap: '4px', fontWeight: 600 }}>
              <Trash2 size={14} />
              <span>Delete profile</span>
            </button>
          )}
        </div>

        {isEditing || !profile ? (
          /* Profile Edit Form */
          <form onSubmit={handleSaveProfile} style={{ display: 'flex', flexDirection: 'column', gap: '16px' }}>

            <div style={{ display: 'grid', gridTemplateColumns: 'repeat(auto-fit, minmax(min(240px, 100%), 1fr))', gap: '16px' }}>
              <div>
                <label style={labelStyle}>Full Name (Jina Kamili)</label>
                <input
                  type="text"
                  required
                  placeholder="e.g. Elizabeth Vedastus"
                  value={formData.fullName}
                  onChange={(e) => handleChange('fullName', e.target.value)}
                  style={inputStyle}
                />
              </div>

              <div>
                <label style={labelStyle}>Phone Number (Namba ya Simu)</label>
                <input
                  type="tel"
                  required
                  placeholder="e.g. 0754123456"
                  value={formData.phone}
                  onChange={(e) => handleChange('phone', e.target.value)}
                  style={inputStyle}
                />
              </div>
            </div>

            <div style={{ display: 'grid', gridTemplateColumns: 'repeat(auto-fit, minmax(min(240px, 100%), 1fr))', gap: '16px' }}>
              <div>
                <label style={labelStyle}>Email Address</label>
                <input
                  type="email"
                  required
                  placeholder="e.g. guest@example.com"
                  value={formData.email}
                  onChange={(e) => handleChange('email', e.target.value)}
                  style={inputStyle}
                />
              </div>

              <div>
                <label style={labelStyle}>Gender (Jinsia)</label>
                <select
                  value={formData.gender}
                  onChange={(e) => handleChange('gender', e.target.value)}
                  style={inputStyle}
                >
                  <option value="Male" style={{ backgroundColor: '#ffffff' }}>Male (Mwanaume)</option>
                  <option value="Female" style={{ backgroundColor: '#ffffff' }}>Female (Mwanamke)</option>
                </select>
              </div>
            </div>

            <div style={{ display: 'grid', gridTemplateColumns: 'repeat(auto-fit, minmax(min(240px, 100%), 1fr))', gap: '16px' }}>
              <div>
                <label style={labelStyle}>Identity Type (Aina ya Kitambulisho)</label>
                <select
                  value={formData.idType}
                  onChange={(e) => handleChange('idType', e.target.value)}
                  style={inputStyle}
                >
                  <option value="National ID (NIDA)" style={{ backgroundColor: '#ffffff' }}>National ID (NIDA)</option>
                  <option value="Voter ID" style={{ backgroundColor: '#ffffff' }}>Voter ID (Mpiga Kura)</option>
                  <option value="Passport" style={{ backgroundColor: '#ffffff' }}>Passport</option>
                  <option value="Driver License" style={{ backgroundColor: '#ffffff' }}>Driver License</option>
                </select>
              </div>

              <div>
                <label style={labelStyle}>Identity Number (Namba ya Kitambulisho)</label>
                <input
                  type="text"
                  placeholder="e.g. 19950812-12345-00001-12"
                  value={formData.idNumber}
                  onChange={(e) => handleChange('idNumber', e.target.value)}
                  style={inputStyle}
                />
              </div>
            </div>

            <div>
              <label style={labelStyle}>Residential Address (Mahali Unapoishi)</label>
              <input
                type="text"
                placeholder="e.g. Dodoma, Tanzania"
                value={formData.address}
                onChange={(e) => handleChange('address', e.target.value)}
                style={inputStyle}
              />
            </div>

            <div style={{ display: 'flex', gap: '12px', marginTop: '8px' }}>
              <button type="submit" className="guest-account-button guest-account-button-primary" style={{ flex: 1, padding: '12px' }}>
                <Save size={16} />
                <span>Save Profile Details</span>
              </button>
              {profile && (
                <button type="button" onClick={() => setIsEditing(false)} className="guest-account-button guest-account-button-secondary" style={{ padding: '12px 20px' }}>
                  <span>Cancel</span>
                </button>
              )}
            </div>

          </form>
        ) : (
          /* Profile Summary Card */
          <div style={{ display: 'flex', flexDirection: 'column', gap: '14px' }}>

            <div className="guest-account-field" style={fieldRow}>
              <span style={fieldLabel}><User size={14} /> Full Name:</span>
              <strong style={fieldValue}>{profile.fullName}</strong>
            </div>

            <div className="guest-account-field" style={fieldRow}>
              <span style={fieldLabel}><Phone size={14} /> Phone Number:</span>
              <strong style={fieldValue}>{profile.phone}</strong>
            </div>

            <div className="guest-account-field" style={fieldRow}>
              <span style={fieldLabel}><Mail size={14} /> Email Address:</span>
              <span style={fieldValue}>{profile.email}</span>
            </div>

            <div className="guest-account-field" style={fieldRow}>
              <span style={fieldLabel}><CreditCard size={14} /> Identity ({profile.idType}):</span>
              <span style={fieldValue}>{profile.idNumber || 'Not Provided'}</span>
            </div>

            <div className="guest-account-field" style={fieldRow}>
              <span style={fieldLabel}><MapPin size={14} /> Residential Address:</span>
              <span style={fieldValue}>{profile.address || 'Dodoma, Tanzania'}</span>
            </div>

            <div style={{ backgroundColor: '#f7f7f7', border: '1px solid #ebebeb', borderRadius: '12px', padding: '12px 14px', marginTop: '10px', display: 'flex', alignItems: 'center', gap: '10px' }}>
              <Sparkles size={18} color="#222222" />
              <span style={{ fontSize: '12px', color: '#717171' }}>
                Your saved details will be filled in automatically when you book your next stay.
              </span>
            </div>

          </div>
        )}

      </div>

    </div>
  );
}

const labelStyle = {
  fontSize: '14px',
  fontWeight: 600,
  color: '#717171',
  display: 'block',
  marginBottom: '6px'
};

const inputStyle = {
  width: '100%',
  padding: '12px 14px',
  borderRadius: '12px',
  backgroundColor: '#ffffff',
  border: '1px solid #b0b0b0',
  color: '#222222',
  fontSize: '14px',
  outline: 'none'
};

const fieldRow = {
  display: 'flex',
  justifyContent: 'space-between',
  alignItems: 'center',
  padding: '10px 14px',
  backgroundColor: '#ffffff',
  borderRadius: '12px',
  border: '1px solid #ebebeb'
};

const fieldLabel = {
  fontSize: '14px',
  color: '#717171',
  display: 'flex',
  alignItems: 'center',
  gap: '6px'
};

const fieldValue = {
  fontSize: '14px',
  color: '#222222',
  overflowWrap: 'anywhere',
  fontWeight: 500
};
