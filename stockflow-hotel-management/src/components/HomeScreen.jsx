import { useEffect, useState } from 'react';
import { API_BASE_URL } from '../apiConfig';
import StaySearch from './StaySearch';
import ReserveRoomScreen from './ReserveRoomScreen';
import {
  ChevronRight, Building2, Heart, Star, Award, Tag
} from 'lucide-react';

const Homescreen = ({ onNavigate, onSelectRoom, searchParams, setSearchParams, activeBooking }) => {
  // Hotel data state
  const [hotels, setHotels] = useState([]);
  const [isLoading, setIsLoading] = useState(true);
  const [searchDestination, setSearchDestination] = useState('');
  const [wishlist, setWishlist] = useState({});
  const [showFeesBanner, setShowFeesBanner] = useState(true);
  const [searchSubmitted, setSearchSubmitted] = useState(false);
  const [loadError, setLoadError] = useState('');

  // Exact API Call
  useEffect(() => {
    const branch = new URLSearchParams(window.location.search).get('b');
    const infoUrl = `${API_BASE_URL}/hotel/info${branch ? `?b=${encodeURIComponent(branch)}` : ''}`;
    fetch(infoUrl)
      .then(response => { if (!response.ok) throw new Error('Hotel search unavailable'); return response.json(); })
      .then(data => {
        if (data.status === 'success' && data.data) {
          const safeHotelList = Array.isArray(data.data) ? data.data : [data.data];
          setHotels(safeHotelList);
        } else {
          setHotels([]);
        }
        setIsLoading(false);
      })
      .catch(error => {
        console.error('Error fetching hotel info:', error);
        setLoadError('We could not load hotels. Please refresh to try again.');
        setIsLoading(false);
      });
  }, []);

  const handleSelectHotel = (hotel) => {
    const branchId = hotel.branch_id || hotel.id;
    let b = '';
    if (branchId) {
      try {
        b = btoa(String(branchId));
        const url = new URL(window.location.href);
        url.searchParams.set('b', b);
        window.history.pushState({}, '', url);
      } catch (e) {
        console.error('Error setting branch URL parameter:', e);
      }
    }

    onNavigate?.('reserve');
  };

  const toggleWishlist = (e, hotelId) => {
    e.stopPropagation();
    setWishlist(prev => ({
      ...prev,
      [hotelId]: !prev[hotelId]
    }));
  };



  // Filtered hotels search logic
  const filteredHotels = hotels.filter(hotel => {
    if (!searchDestination.trim()) return true;
    const query = searchDestination.trim().toLowerCase();
    const name = (hotel.business_name || hotel.name || '').toLowerCase();
    const location = [hotel.address, hotel.city, hotel.country].filter(Boolean).join(' ').toLowerCase();
    return name.includes(query) || location.includes(query);
  });


  // Loading State
  if (isLoading) {
    return (
      <div style={{ padding: '80px 20px', textAlign: 'center', color: '#64748b', backgroundColor: '#ffffff' }}>
        <div style={{
          width: '48px',
          height: '48px',
          border: '3px solid rgba(229, 193, 88, 0.2)',
          borderTopColor: '#d4af37',
          borderRadius: '50%',
          animation: 'spin 1s linear infinite',
          margin: '0 auto 16px auto'
        }} />
        <p style={{ fontSize: '16px', fontWeight: 500 }}>Discovering top luxury hotels & stays...</p>
      </div>
    );
  }

  // A hotel-specific page opens its rooms immediately, without an extra hotel-card step.
  if (hotels.length === 1) {
    const hotel = hotels[0];
    const branchId = hotel.branch_id || hotel.id;
    const branchToken = new URLSearchParams(window.location.search).get('b') || (branchId ? btoa(String(branchId)) : '');
    return <ReserveRoomScreen embedded hotel={hotel} activeBooking={activeBooking} branchToken={branchToken} onNavigate={onNavigate} onSelectRoom={onSelectRoom} searchParams={searchParams} setSearchParams={setSearchParams} />;
  }

  return (
    <div style={{ paddingBottom: '80px', color: '#222222', backgroundColor: '#ffffff' }}>



      <StaySearch searchParams={searchParams} setSearchParams={setSearchParams}
        destination={searchDestination} onDestinationChange={value => { setSearchDestination(value); setSearchSubmitted(false); }}
        onSearch={() => {
          setSearchSubmitted(true);
          if (filteredHotels.length === 1) handleSelectHotel(filteredHotels[0]);
        }} />
      {loadError && <p role="alert" style={{ marginBottom: 24 }}>{loadError}</p>}
      {searchSubmitted && <p role="status" style={{ marginBottom: 24 }}>{filteredHotels.length} {filteredHotels.length === 1 ? 'hotel' : 'hotels'} found. Choose a hotel to see rooms for your stay.</p>}

      {/* POPULAR HOMES & STAYS */}
      <div style={{ marginBottom: '44px' }}>
        {/* Section Header with Arrows */}
        <div style={{
          display: 'flex',
          alignItems: 'center',
          justifyContent: 'space-between',
          marginBottom: '20px'
        }}>
          <h2 style={{
            fontSize: '22px',
            fontWeight: 800,
            color: '#222222',
            display: 'flex',
            alignItems: 'center',
            gap: '8px'
          }}>
            <span>Find your next stay</span>
            <ChevronRight size={20} color="#222222" />
          </h2>


        </div>

        {filteredHotels.length === 0 ? (
          <div style={{ padding: '60px 20px', textAlign: 'center', color: '#64748b' }}>
            <Building2 size={48} style={{ opacity: 0.4, marginBottom: '12px' }} />
            <h3 style={{ fontSize: '18px', fontWeight: 700, color: '#1e293b', margin: '0 0 6px 0' }}>No stays found</h3>
            <p style={{ fontSize: '14px', margin: 0 }}>No hotels match your current search.</p>
          </div>
        ) : (
          /* AIRBNB CARD GRID */
          <div style={{
            display: 'grid',
            gridTemplateColumns: 'repeat(auto-fill, minmax(270px, 1fr))',
            gap: '24px'
          }}>
            {filteredHotels.map((hotel, idx) => {
              const hotelId = hotel.branch_id || hotel.id || `h-${idx}`;
              const heroImg = hotel.hero_image || hotel.logo || 'https://images.unsplash.com/photo-1542314831-068cd1dbfeeb?w=800&auto=format&fit=crop&q=80';
              const hotelName = hotel.business_name || hotel.name || 'Luxury Hotel';
              const locationText = hotel.address ? `${hotel.address}${hotel.country ? `, ${hotel.country}` : ''}` : (hotel.country || hotel.city || '');
              const rating = hotel.rating || null;
              const price = hotel.price_per_night || hotel.starting_price || hotel.price;
              const isFav = Boolean(wishlist[hotelId]);
              const isGuestFav = Boolean(hotel.is_guest_favorite);

              return (
                <div
                  key={hotelId}
                  role="link" tabIndex={0} aria-label={`View rooms at ${hotelName}`}
                  onKeyDown={event => { if (event.target === event.currentTarget && event.key === 'Enter') handleSelectHotel(hotel); }}
                  onClick={() => handleSelectHotel(hotel)}
                  style={{
                    cursor: 'pointer',
                    display: 'flex',
                    flexDirection: 'column',
                    gap: '10px'
                  }}
                >
                  {/* Image Container with Airbnb Badges */}
                  <div style={{
                    position: 'relative',
                    width: '100%',
                    height: '240px',
                    borderRadius: '16px',
                    overflow: 'hidden',
                    background: '#f1f5f9',
                    boxShadow: '0 2px 10px rgba(0, 0, 0, 0.06)'
                  }}>
                    <img
                      src={heroImg}
                      alt={hotelName}
                      style={{
                        width: '100%',
                        height: '100%',
                        objectFit: 'cover',
                        transition: 'transform 0.4s ease'
                      }}
                      onMouseEnter={(e) => e.currentTarget.style.transform = 'scale(1.06)'}
                      onMouseLeave={(e) => e.currentTarget.style.transform = 'scale(1)'}
                    />

                    {/* Airbnb "Guest favorite" Pill Badge */}
                    {isGuestFav && (
                      <div style={{
                        position: 'absolute',
                        top: '12px',
                        left: '12px',
                        background: '#ffffff',
                        color: '#222222',
                        fontSize: '12px',
                        fontWeight: 700,
                        padding: '5px 12px',
                        borderRadius: '20px',
                        boxShadow: '0 2px 8px rgba(0,0,0,0.12)',
                        border: '1px solid rgba(0,0,0,0.06)',
                        display: 'flex',
                        alignItems: 'center',
                        gap: '4px'
                      }}>
                        <Award size={13} color="#d4af37" />
                        <span>Guest favorite</span>
                      </div>
                    )}

                    {/* Wishlist Heart Icon */}
                    <button
                      onClick={(e) => toggleWishlist(e, hotelId)}
                      style={{
                        position: 'absolute',
                        top: '12px',
                        right: '12px',
                        background: 'rgba(255, 255, 255, 0.9)',
                        backdropFilter: 'blur(4px)',
                        border: 'none',
                        borderRadius: '50%',
                        width: '34px',
                        height: '34px',
                        display: 'flex',
                        alignItems: 'center',
                        justifyContent: 'center',
                        cursor: 'pointer',
                        boxShadow: '0 2px 8px rgba(0, 0, 0, 0.12)',
                        transition: 'transform 0.15s ease'
                      }}
                    >
                      <Heart
                        size={18}
                        fill={isFav ? '#ff385c' : 'rgba(0,0,0,0.15)'}
                        color={isFav ? '#ff385c' : '#222222'}
                      />
                    </button>
                  </div>

                  {/* Card Info Below Image */}
                  <div>
                    <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'flex-start', gap: '8px' }}>
                      <h3 style={{
                        fontSize: '15px',
                        fontWeight: 700,
                        color: '#222222',
                        margin: 0,
                        lineHeight: '1.3',
                        overflow: 'hidden',
                        textOverflow: 'ellipsis',
                        whiteSpace: 'nowrap'
                      }}>
                        {hotelName}
                      </h3>
                      {rating && (
                        <div style={{ display: 'flex', alignItems: 'center', gap: '4px', fontSize: '13px', fontWeight: 600, color: '#222222' }}>
                          <Star size={13} fill="#222222" color="#222222" />
                          <span>{rating}</span>
                        </div>
                      )}
                    </div>

                    {locationText && (
                      <p style={{
                        fontSize: '13px',
                        color: '#717171',
                        margin: '3px 0 0 0',
                        overflow: 'hidden',
                        textOverflow: 'ellipsis',
                        whiteSpace: 'nowrap'
                      }}>
                        {locationText}
                      </p>
                    )}

                    {price && (
                      <div style={{ margin: '6px 0 0 0', fontSize: '14px', color: '#222222' }}>
                        <span style={{ fontWeight: 800, color: '#222222' }}>${price}</span>
                        <span style={{ color: '#717171', fontSize: '13px' }}> / night</span>
                      </div>
                    )}
                  </div>
                </div>
              );
            })}
          </div>
        )}
      </div>

      {/* 5. AIRBNB SIGNATURE FLOATING "PRICES INCLUDE ALL FEES" CAPSULE BANNER */}
      {showFeesBanner && (
        <div style={{
          position: 'fixed',
          bottom: '24px',
          left: '50%',
          transform: 'translateX(-50%)',
          zIndex: 99,
          background: '#ffffff',
          color: '#222222',
          padding: '10px 20px',
          borderRadius: '30px',
          fontSize: '13px',
          fontWeight: 700,
          boxShadow: '0 6px 24px rgba(0, 0, 0, 0.15)',
          border: '1px solid #e2e8f0',
          display: 'flex',
          alignItems: 'center',
          gap: '8px',
          backdropFilter: 'blur(10px)',
          animation: 'fadeInUp 0.3s ease-out'
        }}>
          <Tag size={15} color="#ff385c" fill="#ff385c" />
          <span>Review the full price before reserving</span>
          <button
            onClick={() => setShowFeesBanner(false)}
            style={{
              background: 'transparent',
              border: 'none',
              color: '#717171',
              cursor: 'pointer',
              marginLeft: '6px',
              fontSize: '14px',
              fontWeight: 800
            }}
          >
            ✕
          </button>
        </div>
      )}

    </div>
  );
};

export default Homescreen;
export { Homescreen };