import React, { useState, useEffect } from 'react';
import './GuestRoomPortal.css';

export default function GuestRoomPortal({ 
  roomNumber: initialRoomNumber = "101", 
  onBack 
}) {
  const [theme, setTheme] = useState('light'); // 'light' (Default Smart White Theme) | 'dark'
  const [selectedService, setSelectedService] = useState('housekeeping');
  const [requestDetails, setRequestDetails] = useState('');
  const [guestName, setGuestName] = useState('');
  const [guestPhone, setGuestPhone] = useState('');
  const [isSubmitted, setIsSubmitted] = useState(false);
  const [activeTab, setActiveTab] = useState('home'); // 'home' | 'my_requests' | 'notifications' | 'account'
  const [currentTime, setCurrentTime] = useState('');
  const [loading, setLoading] = useState(true);
  const [wifiCopied, setWifiCopied] = useState(false);

  // Dynamic Room State
  const [roomData, setRoomData] = useState(null);
  const [requestsList, setRequestsList] = useState([]);

  // Preset Quick Request Chips
  const presetChips = [
    "Taulo 2 za ziada",
    "Maji ya kunywa",
    "Mashuka mapya",
    "Usafi wa chumba",
    "Sabuni & Shampoo",
    "Chajia ya simu"
  ];

  // Fetch dynamic room data from backend API
  useEffect(() => {
    let isMounted = true;

    const fetchRoomDetails = async () => {
      try {
        setLoading(true);
        const host = window.location.hostname || '192.168.174.223';
        const apiUrl = `http://${host}:8000/api/guest/room-details/${initialRoomNumber}`;
        const response = await fetch(apiUrl, { mode: 'cors' });
        if (response.ok) {
          const data = await response.json();
          if (isMounted && data.success && data.room) {
            setRoomData(data.room);
            if (data.room.guest_name) setGuestName(data.room.guest_name);
            if (data.room.guest_phone) setGuestPhone(data.room.guest_phone);
            if (data.recent_requests) {
              setRequestsList(data.recent_requests.map(r => ({
                id: r.id,
                service: r.service_title || r.service_type_label || r.service_type,
                details: r.request_details,
                notes: r.notes || '',
                status: r.status,
                status_label: r.status_label || r.status,
                time: new Date(r.created_at).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' })
              })));
            }
          }
        }
      } catch (error) {
        console.warn("Using fallback room data:", error);
      } finally {
        if (isMounted) setLoading(false);
      }
    };

    fetchRoomDetails();
    const interval = setInterval(fetchRoomDetails, 5000);
    return () => { isMounted = false; clearInterval(interval); };
  }, [initialRoomNumber]);

  // Clock Timer
  useEffect(() => {
    const updateClock = () => {
      const now = new Date();
      setCurrentTime(now.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit', hour12: true }));
    };
    updateClock();
    const interval = setInterval(updateClock, 30000);
    return () => clearInterval(interval);
  }, []);

  const toggleTheme = () => {
    setTheme(prev => prev === 'light' ? 'dark' : 'light');
  };

  const handleCopyWifi = () => {
    navigator.clipboard.writeText("Luxury2026");
    setWifiCopied(true);
    setTimeout(() => setWifiCopied(false), 2500);
  };

  const handleAddPresetChip = (chipText) => {
    if (requestDetails.includes(chipText)) return;
    setRequestDetails(prev => prev ? `${prev}, ${chipText}` : chipText);
  };

  const handleSubmit = async (e) => {
    e.preventDefault();
    if (!requestDetails.trim()) return;

    const serviceLabels = {
      housekeeping: 'Housekeeping',
      food_drink: 'Room Service',
      amenity: 'Vifaa vya Ziadi',
      maintenance: 'Matengenezo'
    };

    const newReq = {
      id: Date.now(),
      service: serviceLabels[selectedService] || 'Ombi la Huduma',
      details: requestDetails,
      status: 'pending',
      time: 'Hivi punde'
    };

    setRequestsList([newReq, ...requestsList]);
    setIsSubmitted(true);

    try {
      const host = window.location.hostname || '192.168.174.223';
      const roomId = roomData?.id || initialRoomNumber;
      const apiUrl = `http://${host}:8000/guest/room/${roomId}/request`;
      
      const formData = new FormData();
      formData.append('service_type', selectedService);
      formData.append('request_details', requestDetails);
      if (guestName) formData.append('guest_name', guestName);
      if (guestPhone) formData.append('guest_phone', guestPhone);

      await fetch(apiUrl, {
        method: 'POST',
        headers: {
          'Accept': 'application/json',
        },
        body: formData
      });
    } catch (err) {
      console.warn("Request saved locally:", err);
    }

    setRequestDetails('');
  };

  // Loading Screen Spinner
  if (loading && !roomData) {
    return (
      <div className={`guest-portal-root ${theme}-mode`}>
        <div className="guest-portal-mobile-box d-flex flex-column align-items-center justify-content-center p-4">
          <div className="spinner-border text-primary mb-3" style={{ width: '3rem', height: '3rem' }} role="status">
            <span className="visually-hidden">Loading...</span>
          </div>
          <h6 className="fw-bold mb-1">Inapakia taarifa za chumba...</h6>
          <p className="text-muted" style={{ fontSize: '0.8rem' }}>Room {initialRoomNumber}</p>
        </div>
      </div>
    );
  }

  const activeRoom = roomData || {
    room_number: initialRoomNumber,
    room_type: "Delex Room",
    status: "Vacant",
    business_name: "kiswaswadu",
    branch_name: "Main Branch",
    room_image: "https://images.unsplash.com/photo-1618773928121-c32242e63f39?q=80&w=1200&auto=format&fit=crop",
    assigned_to: "Juma Lokole",
    est_time: "Dk 25",
  };

  return (
    <div className={`guest-portal-root ${theme}-mode`}>
      <div className="guest-portal-mobile-box">

        {/* Scrollable Main Content */}
        <div className="flex-grow-1 overflow-y-auto" style={{ paddingBottom: '90px' }}>

          {/* Dynamic Hero Banner */}
          <div 
            className="guest-hero-banner" 
            style={{ 
              backgroundImage: theme === 'light' 
                ? `linear-gradient(180deg, rgba(255, 255, 255, 0.75) 0%, rgba(255, 255, 255, 0.98) 100%), url(${activeRoom.room_image})` 
                : `linear-gradient(180deg, rgba(6, 12, 29, 0.5) 0%, rgba(6, 12, 29, 0.98) 100%), url(${activeRoom.room_image})` 
            }}
          >
            
            {/* Top Bar with Branch Pill & Right Action Icons */}
            <div className="d-flex justify-content-between align-items-center mb-3">
              <div className="guest-branch-pill">
                <i className="bi bi-building text-primary"></i> {activeRoom.business_name} • {activeRoom.branch_name}
                <i className="bi bi-chevron-down ms-1"></i>
              </div>

              <div className="d-flex align-items-center gap-2">
                {/* Theme Toggle Button (☀️ / 🌙) */}
                <div className="top-circle-icon-btn" onClick={toggleTheme} title="Badilisha Theme">
                  {theme === 'light' ? <i className="bi bi-moon-stars-fill text-primary"></i> : <i className="bi bi-sun-fill text-warning"></i>}
                </div>

                <div className="top-circle-icon-btn" onClick={() => setActiveTab('notifications')}>
                  <i className="bi bi-bell"></i>
                  {requestsList.length > 0 && (
                    <span className="badge bg-danger rounded-circle position-absolute top-0 start-100 translate-middle px-1" style={{ fontSize: '0.65rem' }}>
                      {requestsList.length}
                    </span>
                  )}
                </div>

                <div className="top-circle-icon-btn">
                  <i className="bi bi-qr-code-scan"></i>
                </div>
              </div>
            </div>

            {/* Room Number & Vacant/Occupied Status Badge */}
            <div className="mb-2">
              <h1 className="fw-extrabold mb-0 display-6" style={{ letterSpacing: '-0.5px' }}>
                Room {activeRoom.room_number}
              </h1>
              <p className="text-primary fw-semibold mb-2" style={{ fontSize: '0.92rem' }}>
                {activeRoom.room_type}
              </p>
              <div className={activeRoom.status?.toLowerCase() === 'occupied' ? 'occupied-badge' : 'vacant-badge'}>
                <span className={`rounded-circle ${activeRoom.status?.toLowerCase() === 'occupied' ? 'bg-danger' : 'bg-success'}`} style={{ width: '7px', height: '7px' }}></span>
                {activeRoom.status?.toLowerCase() === 'occupied' ? 'Occupied' : (activeRoom.status || 'Vacant')}
              </div>
            </div>

            {/* 3 Mini Status Cards Row */}
            <div className="mini-info-cards-row">
              <div className="mini-info-card">
                <div className="mini-icon-square" style={{ background: 'rgba(168, 85, 247, 0.15)', color: '#a855f7' }}>
                  <i className="bi bi-calendar-event"></i>
                </div>
                <div>
                  <div className="text-muted" style={{ fontSize: '0.62rem' }}>Status Today</div>
                  <div className="fw-bold" style={{ fontSize: '0.72rem' }}>Needs Cleaning</div>
                </div>
              </div>

              <div className="mini-info-card">
                <div className="mini-icon-square" style={{ background: 'rgba(18, 100, 244, 0.15)', color: '#1264f4' }}>
                  <i className="bi bi-person"></i>
                </div>
                <div>
                  <div className="text-muted" style={{ fontSize: '0.62rem' }}>Assigned To</div>
                  <div className="fw-bold text-truncate" style={{ fontSize: '0.72rem', maxWidth: '75px' }}>
                    {activeRoom.assigned_to}
                  </div>
                </div>
              </div>

              <div className="mini-info-card">
                <div className="mini-icon-square" style={{ background: 'rgba(20, 184, 166, 0.15)', color: '#0d9488' }}>
                  <i className="bi bi-clock"></i>
                </div>
                <div>
                  <div className="text-muted" style={{ fontSize: '0.62rem' }}>Est. Time</div>
                  <div className="fw-bold" style={{ fontSize: '0.72rem' }}>{activeRoom.est_time}</div>
                </div>
              </div>
            </div>

          </div>

          <div className="px-3">

            {/* Success Alert Card */}
            {isSubmitted && (
              <div className="guest-success-card">
                <div className="rounded-circle d-flex align-items-center justify-content-center flex-shrink-0" style={{ width: '38px', height: '38px', background: '#16a34a', color: '#ffffff' }}>
                  <i className="bi bi-check-lg fs-5"></i>
                </div>
                <div className="w-100">
                  <div className="fw-bold small" style={{ fontSize: '0.86rem' }}>Ombi lako limetumwa kikamilifu!</div>
                  <div style={{ fontSize: '0.76rem', opacity: 0.9 }}>Mhudumu anashughulikia hivi punde.</div>
                </div>
                <button type="button" className="btn-close ms-auto small" onClick={() => setIsSubmitted(false)}></button>
              </div>
            )}

            {/* TAB 1: HOME REQUEST SHEET */}
            {activeTab === 'home' && (
              <div className="guest-sheet-card">

                {/* Service Request Header with 3D Bell Graphic */}
                <div className="d-flex align-items-center justify-content-between mb-4">
                  <div className="d-flex align-items-center gap-3">
                    <div className="rounded-circle d-flex align-items-center justify-content-center flex-shrink-0" style={{ width: '48px', height: '48px', background: 'rgba(18, 100, 244, 0.12)', color: '#1264f4' }}>
                      <i className="bi bi-bell-fill fs-5"></i>
                    </div>
                    <div>
                      <h5 className="fw-bold mb-0">
                        Omba Huduma / <span style={{ color: '#1264f4' }}>Service Request</span>
                      </h5>
                      <p className="text-muted small mb-0 mt-0.5" style={{ fontSize: '0.78rem', lineHeight: '1.3' }}>
                        Chagua huduma unayohitaji na mhudumu wa hoteli ataishughulikia mara moja.
                      </p>
                    </div>
                  </div>

                  <div className="flex-shrink-0 ms-2">
                    <img 
                      src="https://cdn-icons-png.flaticon.com/512/2933/2933890.png" 
                      alt="Room Service Bell" 
                      style={{ width: '65px', height: '65px', objectFit: 'contain', filter: 'drop-shadow(0 4px 10px rgba(0,0,0,0.12))' }}
                      onError={(e) => { e.target.onerror = null; e.target.style.display = 'none'; }}
                    />
                  </div>
                </div>

                <form onSubmit={handleSubmit} id="guestServiceForm">
                  
                  {/* Step 1 Title */}
                  <div className="d-flex align-items-center gap-2 mb-3">
                    <h6 className="fw-bold mb-0" style={{ fontSize: '0.88rem' }}>
                      1. Chagua aina ya huduma <span className="text-danger">*</span>
                    </h6>
                  </div>

                  {/* 4 Service Grid Cards */}
                  <div className="guest-service-grid">
                    
                    {/* Housekeeping */}
                    <div 
                      className={`guest-service-card ${selectedService === 'housekeeping' ? 'selected' : ''}`}
                      onClick={() => setSelectedService('housekeeping')}
                    >
                      {selectedService === 'housekeeping' && (
                        <div className="card-check-badge">
                          <i className="bi bi-check-lg"></i>
                        </div>
                      )}
                      <div className="guest-icon-box guest-icon-housekeeping">
                        <i className="bi bi-stars"></i>
                      </div>
                      <div className="fw-bold small" style={{ fontSize: '0.88rem' }}>Housekeeping</div>
                      <div className="text-muted mt-0.5" style={{ fontSize: '0.72rem' }}>Usafi & Mashuka</div>
                    </div>

                    {/* Room Service */}
                    <div 
                      className={`guest-service-card ${selectedService === 'food_drink' ? 'selected' : ''}`}
                      onClick={() => setSelectedService('food_drink')}
                    >
                      {selectedService === 'food_drink' && (
                        <div className="card-check-badge">
                          <i className="bi bi-check-lg"></i>
                        </div>
                      )}
                      <div className="guest-icon-box guest-icon-roomservice">
                        <i className="bi bi-cup-hot-fill"></i>
                      </div>
                      <div className="fw-bold small" style={{ fontSize: '0.88rem' }}>Room Service</div>
                      <div className="text-muted mt-0.5" style={{ fontSize: '0.72rem' }}>Chakula & Vinywaji</div>
                    </div>

                    {/* Vifaa vya Ziadi */}
                    <div 
                      className={`guest-service-card ${selectedService === 'amenity' ? 'selected' : ''}`}
                      onClick={() => setSelectedService('amenity')}
                    >
                      {selectedService === 'amenity' && (
                        <div className="card-check-badge">
                          <i className="bi bi-check-lg"></i>
                        </div>
                      )}
                      <div className="guest-icon-box guest-icon-extra">
                        <i className="bi bi-box-seam-fill"></i>
                      </div>
                      <div className="fw-bold small" style={{ fontSize: '0.88rem' }}>Vifaa vya Ziadi</div>
                      <div className="text-muted mt-0.5" style={{ fontSize: '0.72rem' }}>Taulo, Mto, N.k</div>
                    </div>

                    {/* Matengenezo */}
                    <div 
                      className={`guest-service-card ${selectedService === 'maintenance' ? 'selected' : ''}`}
                      onClick={() => setSelectedService('maintenance')}
                    >
                      {selectedService === 'maintenance' && (
                        <div className="card-check-badge">
                          <i className="bi bi-check-lg"></i>
                        </div>
                      )}
                      <div className="guest-icon-box guest-icon-maintenance">
                        <i className="bi bi-tools"></i>
                      </div>
                      <div className="fw-bold small" style={{ fontSize: '0.88rem' }}>Matengenezo</div>
                      <div className="text-muted mt-0.5" style={{ fontSize: '0.72rem' }}>Fixing & Maintenance</div>
                    </div>

                  </div>

                  {/* Preset Chips Quick Select */}
                  <div className="mb-3">
                    <div className="small fw-bold mb-2" style={{ fontSize: '0.8rem' }}>
                      ⚡ Chagua kwa haraka (Preset Chips):
                    </div>
                    <div className="d-flex flex-wrap gap-1.5">
                      {presetChips.map((chip, idx) => (
                        <button key={idx} type="button" className="preset-chip-btn" onClick={() => handleAddPresetChip(chip)}>
                          + {chip}
                        </button>
                      ))}
                    </div>
                  </div>

                  {/* Step 2: Request Details Input */}
                  <div className="mb-3">
                    <label className="form-label small fw-bold mb-1" style={{ fontSize: '0.82rem' }}>
                      Maelezo ya Ombi Lako <span className="text-danger">*</span>
                    </label>
                    <textarea 
                      className="form-control rounded-3" 
                      rows="3" 
                      required 
                      value={requestDetails}
                      onChange={(e) => setRequestDetails(e.target.value)}
                      placeholder="Tafadhali andika maelezo ya unachohitaji (mfano: Naomba taulo 2 za ziada, au maji ya kunywa)..." 
                      style={{ fontSize: '0.88rem' }}
                    ></textarea>
                  </div>

                  {/* Guest Name & Phone */}
                  <div className="row g-2 mb-4">
                    <div className="col-6">
                      <input 
                        type="text" 
                        className="form-control rounded-3" 
                        value={guestName}
                        onChange={(e) => setGuestName(e.target.value)}
                        placeholder="Jina lako (Hiari)" 
                        style={{ fontSize: '0.82rem' }}
                      />
                    </div>
                    <div className="col-6">
                      <input 
                        type="text" 
                        className="form-control rounded-3" 
                        value={guestPhone}
                        onChange={(e) => setGuestPhone(e.target.value)}
                        placeholder="Simu (Hiari)" 
                        style={{ fontSize: '0.82rem' }}
                      />
                    </div>
                  </div>

                  {/* Submit Button */}
                  <button 
                    type="submit" 
                    className="btn btn-primary w-100 py-3 fw-bold rounded-pill shadow-lg d-flex align-items-center justify-content-center gap-2 text-white mb-4" 
                    style={{ backgroundColor: '#1264f4', borderColor: '#1264f4', fontSize: '0.95rem' }}
                  >
                    <i className="bi bi-send-fill"></i> Tuma Ombi Kwa Mhudumu
                  </button>

                </form>

                {/* Trust Points Dark / Light Strip */}
                <div className="guest-trust-strip mb-3">
                  <div className="d-flex align-items-center gap-2 text-start">
                    <i className="bi bi-lightning-charge-fill text-primary fs-5"></i>
                    <div>
                      <div className="fw-bold text-primary" style={{ fontSize: '0.75rem' }}>Haraka</div>
                      <div className="text-muted" style={{ fontSize: '0.62rem' }}>Majibu ya haraka ndani ya dakika 5</div>
                    </div>
                  </div>
                  <div className="d-flex align-items-center gap-2 text-start">
                    <i className="bi bi-shield-check text-info fs-5"></i>
                    <div>
                      <div className="fw-bold text-info" style={{ fontSize: '0.75rem' }}>Salama</div>
                      <div className="text-muted" style={{ fontSize: '0.62rem' }}>Huduma ya uhakika na iliyothibitishwa</div>
                    </div>
                  </div>
                  <div className="d-flex align-items-center gap-2 text-start">
                    <i className="bi bi-star-fill text-warning fs-5"></i>
                    <div>
                      <div className="fw-bold text-primary" style={{ fontSize: '0.75rem' }}>Ubora</div>
                      <div className="text-muted" style={{ fontSize: '0.62rem' }}>Satisfaction ni kipaumbele chetu</div>
                    </div>
                  </div>
                </div>

              </div>
            )}

            {/* TAB 2: MY REQUESTS TIMELINE */}
            {activeTab === 'my_requests' && (
              <div className="guest-sheet-card">
                <h6 className="fw-bold mb-3 d-flex align-items-center gap-2" style={{ fontSize: '0.92rem' }}>
                  <i className="bi bi-clipboard-check text-info"></i> Orodha ya Huduma Zako ({requestsList.length})
                </h6>

                {requestsList.length === 0 ? (
                  <div className="text-center py-4">
                    <i className="bi bi-inbox fs-1 text-muted opacity-50"></i>
                    <p className="text-muted mt-2" style={{ fontSize: '0.82rem' }}>Bado hujatuma ombi lolote la huduma.</p>
                  </div>
                ) : (
                  <div className="d-flex flex-column gap-2.5">
                    {requestsList.map((req) => (
                      <div key={req.id} className="p-3 rounded-3 d-flex justify-content-between align-items-start border border-secondary border-opacity-25" style={{ backgroundColor: 'var(--bg-subtle)' }}>
                        <div>
                          <div className="fw-bold small d-flex align-items-center gap-2" style={{ fontSize: '0.85rem' }}>
                            <i className="bi bi-stars text-info"></i> {req.service}
                          </div>
                          <div className="text-muted mt-1" style={{ fontSize: '0.78rem' }}>{req.details}</div>
                          {req.notes && (
                            <div className="mt-2 p-2 rounded bg-info bg-opacity-10 text-info border border-info border-opacity-25" style={{ fontSize: '0.76rem' }}>
                              <i className="bi bi-reply-fill me-1"></i> <b>Jibu la Mapokezi:</b> {req.notes}
                            </div>
                          )}
                          <div className="text-muted mt-1" style={{ fontSize: '0.7rem' }}>{req.time}</div>
                        </div>
                        <div>
                          {req.status === 'pending' ? (
                            <span className="badge bg-warning-subtle text-warning border border-warning-subtle px-2.5 py-1 rounded-pill fw-bold" style={{ fontSize: '0.7rem' }}>Subiri ⏳</span>
                          ) : req.status === 'in_progress' || req.status === 'accepted' ? (
                            <span className="badge bg-info-subtle text-info border border-info-subtle px-2.5 py-1 rounded-pill fw-bold" style={{ fontSize: '0.7rem' }}>Inashughulikiwa 🛠️</span>
                          ) : req.status === 'completed' ? (
                            <span className="badge bg-success-subtle text-success border border-success-subtle px-2.5 py-1 rounded-pill fw-bold" style={{ fontSize: '0.7rem' }}>Imekamilika ✅</span>
                          ) : (
                            <span className="badge bg-danger-subtle text-danger border border-danger-subtle px-2.5 py-1 rounded-pill fw-bold" style={{ fontSize: '0.7rem' }}>Imehairishwa ❌</span>
                          )}
                        </div>
                      </div>
                    ))}
                  </div>
                )}
              </div>
            )}

            {/* TAB 3: NOTIFICATIONS */}
            {activeTab === 'notifications' && (
              <div className="guest-sheet-card">
                <h6 className="fw-bold mb-3 d-flex align-items-center gap-2" style={{ fontSize: '0.92rem' }}>
                  <i className="bi bi-bell-fill text-warning"></i> Taarifa na Mabadiliko ({requestsList.length})
                </h6>

                <div className="p-3 rounded-3 mb-2 border border-info border-opacity-25" style={{ backgroundColor: 'rgba(56, 189, 248, 0.08)' }}>
                  <div className="fw-bold text-info small">ℹ️ Karibu {activeRoom.business_name}!</div>
                  <div className="text-muted mt-1" style={{ fontSize: '0.76rem' }}>
                    Unapata huduma zote za chumba Room {activeRoom.room_number} bure saa 24/7 kupitia portal hii.
                  </div>
                </div>
              </div>
            )}

            {/* TAB 4: ACCOUNT & WI-FI */}
            {activeTab === 'account' && (
              <div className="guest-sheet-card">
                <h6 className="fw-bold mb-3 d-flex align-items-center gap-2" style={{ fontSize: '0.92rem' }}>
                  <i className="bi bi-person-circle text-primary"></i> Taarifa za Akaunti & Wi-Fi
                </h6>

                {/* Wi-Fi Card */}
                <div className="p-3 rounded-3 mb-3 border border-secondary border-opacity-25 d-flex justify-content-between align-items-center" style={{ backgroundColor: 'var(--bg-subtle)' }}>
                  <div>
                    <div className="fw-bold small d-flex align-items-center gap-2">
                      <i className="bi bi-wifi text-success fs-5"></i> Wi-Fi ya Chumba
                    </div>
                    <div className="text-muted mt-1" style={{ fontSize: '0.78rem' }}>Network: <b>{activeRoom.business_name}_Guest</b></div>
                    <div className="text-muted" style={{ fontSize: '0.72rem' }}>Password: <b>Luxury2026</b></div>
                  </div>
                  <button type="button" className={`btn btn-sm ${wifiCopied ? 'btn-success' : 'btn-outline-primary'} rounded-pill px-3 fw-bold`} onClick={handleCopyWifi} style={{ fontSize: '0.75rem' }}>
                    {wifiCopied ? 'Imenakiliwa! ✓' : 'Nakili Password'}
                  </button>
                </div>

                <div className="p-3 rounded-3 border border-secondary border-opacity-25" style={{ backgroundColor: 'var(--bg-subtle)' }}>
                  <div className="fw-bold small">🏢 {activeRoom.business_name} • {activeRoom.branch_name}</div>
                  <div className="text-muted mt-1" style={{ fontSize: '0.78rem' }}>Chumba: <b>Room {activeRoom.room_number} ({activeRoom.room_type})</b></div>
                  <div className="text-muted mt-1" style={{ fontSize: '0.72rem' }}>Status: <span className="badge bg-success">{activeRoom.status}</span></div>
                </div>
              </div>
            )}

          </div>

        </div>

        {/* Fixed App Bottom Navigation Bar */}
        <div className="guest-bottom-nav">
          <button className={`guest-nav-item ${activeTab === 'home' ? 'active' : ''}`} onClick={() => setActiveTab('home')}>
            <i className="bi bi-house-door-fill"></i>
            <span>Nyumbani</span>
          </button>

          <button className={`guest-nav-item ${activeTab === 'my_requests' ? 'active' : ''}`} onClick={() => setActiveTab('my_requests')}>
            <i className="bi bi-clipboard-check"></i>
            <span>Huduma Zangu</span>
          </button>

          {/* Center Floating Action Button */}
          <button className="guest-center-action-btn" onClick={() => { setActiveTab('home'); setTimeout(() => document.getElementById('guestServiceForm')?.scrollIntoView({ behavior: 'smooth' }), 100); }}>
            <i className="bi bi-plus-lg"></i>
          </button>

          <button className={`guest-nav-item ${activeTab === 'notifications' ? 'active' : ''}`} onClick={() => setActiveTab('notifications')}>
            <i className="bi bi-bell-fill"></i>
            <span>Taarifa</span>
            {requestsList.length > 0 && (
              <span className="badge bg-danger rounded-circle position-absolute top-0 start-50 translate-middle px-1" style={{ fontSize: '0.6rem' }}>
                {requestsList.length}
              </span>
            )}
          </button>

          <button className={`guest-nav-item ${activeTab === 'account' ? 'active' : ''}`} onClick={() => setActiveTab('account')}>
            <i className="bi bi-person-fill"></i>
            <span>Akaunti</span>
          </button>
        </div>

      </div>
    </div>
  );
}
