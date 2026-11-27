import React, { useMemo, useState, useEffect } from 'react';
import HomeScreen from './components/HomeScreen';
import ReserveRoomScreen from './components/ReserveRoomScreen';
import RoomDetailsScreen from './components/RoomDetailsScreen';
import ReservationDetailsScreen from './components/ReservationDetailsScreen';
import ConfirmationScreen from './components/ConfirmationScreen';
import HotelInfoScreen from './components/HotelInfoScreen';
import GuestAccountScreen from './components/GuestAccountScreen';
import GuestRoomServiceScreen from './components/GuestRoomServiceScreen';
import { Calendar, Home, BookmarkCheck, User, Bell, Sparkles } from 'lucide-react';
import { getTodayString, getTomorrowString, formatDisplayDate, calculateNights } from './utils/dateUtils';
import echo from './echo';

import { API_BASE_URL } from './apiConfig';

export default function App() {
  const [activeScreen, setActiveScreen] = useState('home');
  const [mobileMenuOpen, setMobileMenuOpen] = useState(false);
  const [branchId, setBranchId] = useState(null);
  const [selectedRoom, setSelectedRoom] = useState(null);
  const [globalToast, setGlobalToast] = useState(null);
  const [searchParams, setSearchParams] = useState(() => {
    try {
      const stored = localStorage.getItem('rh_search_params');
      if (stored) {
        const parsed = JSON.parse(stored);
        if (parsed && parsed.checkInDate && parsed.checkOutDate) {
          return parsed;
        }
      }
    } catch (e) { }
    return {
      checkInDate: getTodayString(),
      checkOutDate: getTomorrowString(),
      adults: 2,
      roomsCount: 1
    };
  });

  useEffect(() => {
    if (searchParams) {
      try {
        localStorage.setItem('rh_search_params', JSON.stringify(searchParams));
      } catch (e) { }
    }
  }, [searchParams]);
  const [bookingDetails, setBookingDetails] = useState({
    fullName: 'John Smith',
    email: 'johnsmith@gmail.com',
    phone: '+255 712 345 678',
    adults: '2',
    children: '0'
  });

  const [hotelHeaderInfo, setHotelHeaderInfo] = useState(null);

  const hasRoomQrParams = useMemo(() => {
    const urlParams = new URLSearchParams(window.location.search);
    return Boolean(
      urlParams.get('room_id') ||
      urlParams.get('room') ||
      window.location.pathname.includes('/guest/room')
    );
  }, []);

  useEffect(() => {
    if (hasRoomQrParams) {
      setActiveScreen('guestRoomService');
    }
  }, [hasRoomQrParams]);

  useEffect(() => {
    const urlParams = new URLSearchParams(window.location.search);
    const b = urlParams.get('b') || '';
    const host = window.location.hostname || 'localhost';

    if (b) {
      try {
        const decoded = atob(b);
        setBranchId(decoded);
      } catch (e) { }
    }

    const apiUrl = b
      ? `${API_BASE_URL}/hotel/info?b=${encodeURIComponent(b)}`
      : `${API_BASE_URL}/hotel/info`;

    fetch(apiUrl)
      .then(res => res.json())
      .then(data => {
        if (data.status === 'success' && data.data) {
          setHotelHeaderInfo(data.data);
        }
      })
      .catch(err => console.error('Error fetching hotel header info:', err));

    // Restore active reservation session if stored in localStorage
    const storedBookingNumber = localStorage.getItem('rh_active_booking_number');
    if (storedBookingNumber && !hasRoomQrParams) {
      fetch(`${API_BASE_URL}/hotel/reservations/${storedBookingNumber}`)
        .then(res => res.json())
        .then(resData => {
          if (resData.status === 'success' && resData.data) {
            const data = resData.data;
            if (['cancelled', 'checked_out'].includes(data.status)) {
              localStorage.removeItem('rh_active_booking_number');
            } else {
              setBookingDetails({
                bookingNumber: data.booking_number,
                cancellationToken: localStorage.getItem(`rh_cancel_token_${data.booking_number}`),
                adults: data.adults,
                children: data.children,
                fullName: data.guest?.fullName || '',
                email: data.guest?.email || '',
                phone: data.guest?.phone || '',
                gender: data.guest?.gender || 'Male',
                nationality: data.guest?.nationality || 'Tanzanian',
                idType: data.guest?.idType || 'National ID (NIDA)',
                idNumber: data.guest?.idNumber || '',
                address: data.guest?.address || '',
                checkInDate: data.check_in_date,
                checkOutDate: data.check_out_date,
                nights: data.nights,
                roomName: data.room?.name || 'Reserved Suite',
                totalPrice: data.formatted_total_amount,
                holdingAmount: data.formatted_holding_amount,
                paymentOption: data.payment_option,
                status: data.status,
                paymentStatus: data.payment_status,
                transactionReference: data.transaction_reference,
                paymentProofUrl: data.payment_proof_url,
                payment_details: data.payment_details
              });
              if (data.room) {
                setSelectedRoom(data.room);
              }
            }
          }
        })
        .catch(err => console.error('Error restoring reservation state:', err));
    }
  }, [hasRoomQrParams]);

  // Global Reverb WebSocket Listener for real-time confirmation notifications
  useEffect(() => {
    const channel = echo.channel('hotel-reservations');

    const handleGlobalEvent = (data) => {
      if (!data) return;
      const activeBk = localStorage.getItem('rh_active_booking_number');
      const eventBk = String(data.booking_number || data.bookingNumber || '').trim().toUpperCase();

      if (activeBk && eventBk && eventBk === String(activeBk).trim().toUpperCase()) {
        console.log('⚡ [GLOBAL REACT REALTIME MATCH]:', data);
        if (data.status === 'confirmed') {
          setGlobalToast({
            title: '🎉 Reservation Confirmed!',
            message: `Congratulations! Your reservation request #${eventBk} has been successfully verified & CONFIRMED by reception.`,
            bookingNumber: eventBk
          });
          // Play audio chime
          try {
            const ctx = new (window.AudioContext || window.webkitAudioContext)();
            const osc = ctx.createOscillator();
            const gain = ctx.createGain();
            osc.type = 'sine';
            osc.frequency.setValueAtTime(523.25, ctx.currentTime);
            osc.frequency.exponentialRampToValueAtTime(659.25, ctx.currentTime + 0.25);
            gain.gain.setValueAtTime(0.3, ctx.currentTime);
            gain.gain.exponentialRampToValueAtTime(0.01, ctx.currentTime + 0.5);
            osc.connect(gain);
            gain.connect(ctx.destination);
            osc.start();
            osc.stop(ctx.currentTime + 0.5);
          } catch (e) { }

          setBookingDetails(prev => ({ ...prev, status: 'confirmed' }));
        }
      }
    };

    channel.listen('.NewReservationEvent', handleGlobalEvent)
      .listen('NewReservationEvent', handleGlobalEvent)
      .listen('App\\Events\\NewReservationEvent', handleGlobalEvent);

    return () => {
      channel.stopListening('.NewReservationEvent');
      channel.stopListening('NewReservationEvent');
      channel.stopListening('App\\Events\\NewReservationEvent');
    };
  }, []);

  const handleNavigate = (screen) => {
    setActiveScreen(screen);
    setMobileMenuOpen(false);
    window.scrollTo({ top: 0, behavior: 'smooth' });
  };

  const handleSelectRoom = (room) => {
    setSelectedRoom(room);
  };

  const handleContinueToBooking = (room) => {
    if (room) setSelectedRoom(room);
    setActiveScreen('reservationDetails');
    window.scrollTo({ top: 0, behavior: 'smooth' });
  };

  const handleConfirmBooking = (formData) => {
    setBookingDetails(formData);
    if (formData.bookingNumber) {
      localStorage.setItem('rh_active_booking_number', formData.bookingNumber);
      if (formData.cancellationToken) localStorage.setItem(`rh_cancel_token_${formData.bookingNumber}`, formData.cancellationToken);
    }
    setActiveScreen('confirmation');
    window.scrollTo({ top: 0, behavior: 'smooth' });
  };

  const handleClearActiveBooking = () => {
    localStorage.removeItem('rh_active_booking_number');
    setSelectedRoom(null);
    setBookingDetails({});
    setActiveScreen('home');
  };



  if (hasRoomQrParams || activeScreen === 'guestRoomService') {
    return <GuestRoomServiceScreen hotelHeaderInfo={hotelHeaderInfo} />;
  }

  return (
    <div className="app-container-shell" style={{ position: 'relative' }}>

      {/* Global Real-time Toast Notification */}
      {globalToast && (
        <div style={{
          position: 'fixed',
          top: '80px',
          right: '24px',
          zIndex: 99999,
          maxWidth: '420px',
          width: '90%',
          backgroundColor: '#0c1628',
          border: '2px solid #10b981',
          borderRadius: '16px',
          padding: '16px 20px',
          color: '#ffffff',
          boxShadow: '0 20px 40px rgba(0, 0, 0, 0.6), 0 0 25px rgba(16, 185, 129, 0.35)',
          animation: 'slideInRight 0.3s ease'
        }}>
          <div style={{ display: 'flex', alignItems: 'flex-start', justifyContent: 'space-between', gap: '12px' }}>
            <div style={{ display: 'flex', gap: '12px' }}>
              <div style={{ width: '40px', height: '40px', borderRadius: '50%', backgroundColor: 'rgba(16, 185, 129, 0.2)', border: '1px solid #10b981', display: 'flex', alignItems: 'center', justifyContent: 'center', flexShrink: 0 }}>
                <Bell size={20} color="#34d399" />
              </div>
              <div>
                <strong style={{ fontSize: '15px', color: '#34d399', display: 'block', marginBottom: '4px' }}>{globalToast.title}</strong>
                <p style={{ fontSize: '13px', color: '#e2e8f0', margin: '0 0 10px 0', lineHeight: 1.4 }}>{globalToast.message}</p>
                <button
                  onClick={() => {
                    setActiveScreen('confirmation');
                    setGlobalToast(null);
                  }}
                  className="btn-gold-primary"
                  style={{ padding: '6px 14px', fontSize: '12px', borderRadius: '10px' }}
                >
                  Angalia Reservation &rarr;
                </button>
              </div>
            </div>
            <button onClick={() => setGlobalToast(null)} style={{ background: 'transparent', border: 'none', color: '#94a3b8', cursor: 'pointer', fontSize: '18px' }}>✕</button>
          </div>
        </div>
      )}


      <main className="app-main-content">
        {(activeScreen === 'guestRoomService' || hasRoomQrParams) && (
          <GuestRoomServiceScreen hotelHeaderInfo={hotelHeaderInfo} />
        )}
        {activeScreen === 'home' && !hasRoomQrParams && <HomeScreen activeBooking={bookingDetails} onNavigate={handleNavigate} onSelectRoom={handleSelectRoom} searchParams={searchParams} setSearchParams={setSearchParams} />}
        {activeScreen === 'reserve' && !hasRoomQrParams && <ReserveRoomScreen hotel={hotelHeaderInfo} activeBooking={bookingDetails} onNavigate={handleNavigate} onSelectRoom={handleSelectRoom} searchParams={searchParams} setSearchParams={setSearchParams} />}
        {activeScreen === 'roomDetails' && !hasRoomQrParams && (
          <RoomDetailsScreen
            hotel={hotelHeaderInfo}
            room={selectedRoom}
            searchParams={searchParams}
            setSearchParams={setSearchParams}
            onNavigate={handleNavigate}
            onContinueToBooking={handleContinueToBooking}
          />
        )}
        {activeScreen === 'reservationDetails' && !hasRoomQrParams && (
          <ReservationDetailsScreen
            setSearchParams={setSearchParams}
            room={selectedRoom}
            searchParams={searchParams}
            onNavigate={handleNavigate}
            onConfirmBooking={handleConfirmBooking}
          />
        )}
        {activeScreen === 'confirmation' && !hasRoomQrParams && (
          <ConfirmationScreen
            bookingData={bookingDetails}
            room={selectedRoom}
            onNavigate={handleNavigate}
            onClearActiveBooking={handleClearActiveBooking}
            onBookingUpdate={setBookingDetails}
            hotelHeaderInfo={hotelHeaderInfo}
          />
        )}
        {activeScreen === 'hotelInfo' && !hasRoomQrParams && <HotelInfoScreen onNavigate={handleNavigate} />}
        {activeScreen === 'account' && !hasRoomQrParams && <GuestAccountScreen onNavigate={handleNavigate} />}
      </main>

      {/* Smart Floating Bottom Navigation Bar */}
      <div className="smart-floating-bottom-nav">
        <button
          onClick={() => handleNavigate('home')}
          className={`nav-item-btn ${activeScreen === 'home' ? 'active' : ''}`}
        >
          <div className="icon-wrapper">
            <Home size={20} />
          </div>
          <span>Home</span>
        </button>

        <button
          onClick={() => handleNavigate('reserve')}
          className={`nav-item-btn ${activeScreen === 'reserve' || activeScreen === 'roomDetails' || activeScreen === 'reservationDetails' ? 'active' : ''}`}
        >
          <div className="icon-wrapper">
            <Calendar size={20} />
          </div>
          <span>Rooms</span>
        </button>

        <button
          onClick={() => handleNavigate('confirmation')}
          className={`nav-item-btn ${activeScreen === 'confirmation' ? 'active' : ''}`}
        >
          <div className="icon-wrapper" style={{ position: 'relative' }}>
            <BookmarkCheck size={20} />
            {localStorage.getItem('rh_active_booking_number') && (
              <span className="active-booking-dot-pulse" />
            )}
          </div>
          <span>Booking</span>
        </button>

        <button
          onClick={() => handleNavigate('account')}
          className={`nav-item-btn ${activeScreen === 'account' ? 'active' : ''}`}
        >
          <div className="icon-wrapper">
            <User size={20} />
          </div>
          <span>Account</span>
        </button>

        <button
          onClick={() => handleNavigate('hotelInfo')}
          className={`nav-item-btn ${activeScreen === 'hotelInfo' ? 'active' : ''}`}
        >
          <div className="icon-wrapper">
            <Sparkles size={20} />
          </div>
          <span>Facilities</span>
        </button>
      </div>

      <style>{`
        @media (min-width: 901px) {
          .mobile-hamburger-btn {
            display: none !important;
          }
        }
      `}</style>
    </div>
  );
}
