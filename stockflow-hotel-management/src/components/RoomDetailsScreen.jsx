import { useRef, useState } from 'react';
import { BedDouble, Check, ChevronLeft, ChevronRight, Coffee, Grid2X2, Heart, MapPin, Share2, ShieldCheck, Star, Tv, Users, Wifi, Wind, X } from 'lucide-react';
import { addDays, calculateNights, getTodayString } from '../utils/dateUtils';
import { API_BASE_URL } from '../apiConfig';
import './RoomDetailsScreen.css';

function RoomPhoto({ url, name }) {
  const [failed, setFailed] = useState(false);
  return url && !failed ? <img src={url} alt={name} onError={() => setFailed(true)} /> : <div className="room-detail-photo-empty"><BedDouble size={36} /><span>Photo unavailable</span></div>;
}
const amenityIcon = name => {
  const value = name.toLowerCase();
  if (/wi.?fi|internet/.test(value)) return Wifi;
  if (/air|conditioning|fan/.test(value)) return Wind;
  if (/television|tv/.test(value)) return Tv;
  if (/coffee|breakfast/.test(value)) return Coffee;
  if (/safe|security/.test(value)) return ShieldCheck;
  return Check;
};

export default function RoomDetailsScreen({ room, onNavigate, onContinueToBooking, searchParams, setSearchParams, hotel }) {
  const currentRoom = room || {};
  const name = currentRoom.name || 'Your room';
  const branch = new URLSearchParams(window.location.search).get('b') || '';
  const savedKey = `${branch}:${currentRoom.id ?? currentRoom.room_type_id ?? currentRoom.name}`;
  const [saved, setSaved] = useState(() => { try { return Boolean(JSON.parse(localStorage.getItem('rh_saved_rooms') || '{}')?.[savedKey]); } catch { return false; } });
  const [expanded, setExpanded] = useState(false);
  const [photoIndex, setPhotoIndex] = useState(0);
  const [message, setMessage] = useState('');
  const [error, setError] = useState('');
  const [checking, setChecking] = useState(false);
  const galleryRef = useRef(null);
  const formRef = useRef(null);
  const photos = [...new Set([currentRoom.image, ...(Array.isArray(currentRoom.images) ? currentRoom.images : [])].filter(Boolean))];
  const amenities = (Array.isArray(currentRoom.amenities) ? currentRoom.amenities : []).map(item => typeof item === 'string' ? item : item?.name).filter(Boolean);
  const currency = currentRoom.currency || hotel?.currency || 'TZS';
  const rawPrice = Number(currentRoom.raw_price ?? String(currentRoom.price || '').replace(/[^0-9.]/g, ''));
  const hasPrice = Number.isFinite(rawPrice) && rawPrice > 0;
  const nights = calculateNights(searchParams?.checkInDate, searchParams?.checkOutDate);
  const guests = Number(searchParams?.adults || 2) + Number(searchParams?.children || 0);
  const capacityExceeded = currentRoom.capacity != null && guests > Number(currentRoom.capacity);
  const format = value => `${currency} ${value.toLocaleString('en-US', { maximumFractionDigits: 0 })}`;
  const hotelName = hotel?.business_name || hotel?.name;
  const location = [hotel?.address || hotel?.city, hotel?.country].filter(Boolean).join(', ');
  const updateParams = update => { setSearchParams(previous => ({ ...previous, ...update })); setError(''); };
  const toggleSave = () => {
    try {
      const stored = JSON.parse(localStorage.getItem('rh_saved_rooms') || '{}');
      const values = stored && typeof stored === 'object' && !Array.isArray(stored) ? stored : {};
      localStorage.setItem('rh_saved_rooms', JSON.stringify({ ...values, [savedKey]: !saved }));
      setSaved(value => !value);
    } catch { setMessage('Could not save this room. Please allow browser storage and try again.'); }
  };
  const share = async () => {
    const url = new URL(window.location.href); url.hash = '';
    try {
      if (navigator.share) await navigator.share({ title: name, text: `Explore ${name}${hotelName ? ` at ${hotelName}` : ''}.`, url: url.href });
      else { await navigator.clipboard.writeText(url.href); setMessage(`Hotel link copied. Share the room name: ${name}.`); }
    } catch (failure) { if (failure.name !== 'AbortError') setMessage('Could not share the link. Copy the hotel address from your browser.'); }
  };
  const continueBooking = async event => {
    event.preventDefault(); setError('');
    if (capacityExceeded) { setError(`This room accommodates up to ${currentRoom.capacity} guests. Please update your guest count.`); return; }
    setChecking(true);
    try {
      const params = new URLSearchParams({ check_in: searchParams.checkInDate, check_out: searchParams.checkOutDate });
      if (branch) params.set('b', branch);
      const response = await fetch(`${API_BASE_URL}/hotel/rooms?${params}`);
      const data = await response.json();
      if (!response.ok || data.status !== 'success') throw new Error('We could not check availability. Please try again.');
      const rooms = Array.isArray(data.data) ? data.data : Array.isArray(data.room_types) ? data.room_types : [];
      const available = rooms.find(item => String(item.room_type_id ?? item.id) === String(currentRoom.room_type_id ?? currentRoom.id));
      if (!available || (available.available_count != null && Number(available.available_count) < 1)) throw new Error('This room is no longer available for these dates. Try different dates or browse other rooms.');
      if (available.capacity != null && guests > Number(available.capacity)) throw new Error(`This room accommodates up to ${available.capacity} guests. Please update your guest count.`);
      onContinueToBooking({ ...currentRoom, ...available });
    } catch (failure) { setError(failure.message || 'Connection failed. Please try again.'); }
    finally { setChecking(false); }
  };
  if (!room) return <section className="room-detail-empty"><BedDouble size={36} /><h1>Choose a room first</h1><button onClick={() => onNavigate('home')}>Explore rooms</button></section>;

  return <div className="room-detail-page">
    <nav className="room-detail-nav" aria-label="Room navigation"><button onClick={() => onNavigate('reserve')}>Back to All Rooms</button><button onClick={() => onNavigate('home')}>Return home</button></nav>
    <header className="room-detail-heading"><div><h1>{name}</h1><p>{currentRoom.rating && <span><Star size={14} fill="currentColor" />{currentRoom.rating}</span>}{location && <span><MapPin size={15} />{location}</span>}{hotelName && <span>{hotelName}</span>}</p></div><div className="room-detail-tools"><button onClick={share}><Share2 size={17} />Share</button><button aria-pressed={saved} onClick={toggleSave}><Heart size={17} fill={saved ? '#ff385c' : 'none'} color={saved ? '#ff385c' : 'currentColor'} />{saved ? 'Saved' : 'Save'}</button></div></header>
    {message && <p className="room-detail-message" role="status">{message}</p>}
    <section className={`room-detail-gallery ${photos.length < 2 ? 'is-single' : photos.length < 3 ? 'is-double' : ''}`} aria-label="Room photos">
      {photos.length ? photos.slice(0, 3).map((url, index) => <button key={url} className={`room-detail-gallery-photo photo-${index}`} aria-label={`Open room photo ${index + 1}`} onClick={() => { setPhotoIndex(index); galleryRef.current.showModal(); }}><RoomPhoto url={url} name={`${name}, photo ${index + 1}`} /></button>) : <RoomPhoto name={name} />}
      {photos.length > 0 && <button className="room-detail-show-photos" onClick={() => { setPhotoIndex(0); galleryRef.current.showModal(); }}><Grid2X2 size={16} />{photos.length === 1 ? 'View photo' : `Show all ${photos.length} photos`}</button>}
    </section>
    <div className="room-detail-layout"><div className="room-detail-content">
      <section className="room-detail-overview"><h2>{currentRoom.category || 'A space to make your own'}</h2><p>{[currentRoom.guests || (currentRoom.capacity ? `Up to ${currentRoom.capacity} guests` : ''), currentRoom.beds, currentRoom.size || currentRoom.area, currentRoom.view].filter(Boolean).join(' · ') || 'Private hotel room'}</p><div className="room-detail-highlights"><div><BedDouble size={25} /><span><strong>Your own space</strong><small>A private room for your stay.</small></span></div>{currentRoom.capacity && <div><Users size={25} /><span><strong>Room for {currentRoom.capacity} guests</strong><small>Choose the guest count that fits your group.</small></span></div>}</div></section>
      {currentRoom.description && <section className="room-detail-section"><h2>About this room</h2><p className={`room-detail-description ${expanded ? '' : 'is-collapsed'}`}>{currentRoom.description}</p>{currentRoom.description.length > 300 && <button className="room-detail-text-button" aria-expanded={expanded} onClick={() => setExpanded(value => !value)}>{expanded ? 'Show less' : 'Read more'}</button>}</section>}
      {amenities.length > 0 && <section className="room-detail-section"><h2>What this room offers</h2><div className="room-detail-amenities">{amenities.map((amenity, index) => { const Icon = amenityIcon(amenity); return <div key={`${amenity}-${index}`}><Icon size={23} /><span>{amenity}</span></div>; })}</div></section>}
      <section className="room-detail-section"><h2>Before you reserve</h2><p className="room-detail-description">Review your dates and guests, then continue to enter your details. Your reservation is subject to hotel approval.</p><button className="room-detail-text-button" onClick={() => onNavigate('hotelInfo')}>Hotel information and contact</button></section>
    </div>
    <aside className="room-detail-booking" id="room-booking"><div className="room-detail-rate"><strong>{currentRoom.price || (hasPrice ? format(rawPrice) : 'Price on request')}</strong>{hasPrice && <span> / night</span>}</div>
      <form ref={formRef} onSubmit={continueBooking}>
        <div className="room-detail-dates"><label>Check-in<input type="date" required min={getTodayString()} value={searchParams?.checkInDate || ''} onChange={event => { const value = event.target.value; updateParams({ checkInDate: value, checkOutDate: !searchParams?.checkOutDate || searchParams.checkOutDate <= value ? addDays(value, 1) : searchParams.checkOutDate }); }} /></label><label>Check-out<input type="date" required min={addDays(searchParams?.checkInDate || getTodayString(), 1)} value={searchParams?.checkOutDate || ''} onChange={event => updateParams({ checkOutDate: event.target.value })} /></label></div>
        <div className="room-detail-guests"><label>Adults<select aria-label="Adults" value={searchParams?.adults || 2} onChange={event => updateParams({ adults: Number(event.target.value) })}>{Array.from({ length: 20 }, (_, index) => index + 1).map(value => <option key={value} value={value}>{value} {value === 1 ? 'adult' : 'adults'}</option>)}</select></label><label>Children<select aria-label="Children" value={searchParams?.children || 0} onChange={event => updateParams({ children: Number(event.target.value) })}>{Array.from({ length: 21 }, (_, index) => index).map(value => <option key={value} value={value}>{value} {value === 1 ? 'child' : 'children'}</option>)}</select></label></div>
        {capacityExceeded && <p className="room-detail-capacity" role="status">This room fits up to {currentRoom.capacity} guests. Reduce your guest count or choose another room.</p>}
        {error && <p className="room-detail-error" role="alert">{error}</p>}
        <button className="room-detail-reserve" type="submit" disabled={checking || capacityExceeded}>{checking ? 'Checking availability…' : 'Continue to reservation'}</button>
        <p className="room-detail-no-charge">No payment is collected at this step.</p>
        {hasPrice && <div className="room-detail-price-breakdown"><div><span>{format(rawPrice)} × {nights} {nights === 1 ? 'night' : 'nights'}</span><span>{format(rawPrice * nights)}</span></div><div><strong>Room total</strong><strong>{format(rawPrice * nights)}</strong></div></div>}
        <p className="room-detail-price-note">Availability is checked again when you continue. Contact the hotel for any additional charges.</p>
      </form>
    </aside></div>
    <div className="room-detail-mobile-bar"><div><strong>{currentRoom.price || 'Price on request'}</strong><span>{nights} {nights === 1 ? 'night' : 'nights'} · {guests} guests</span></div><button onClick={() => { formRef.current?.scrollIntoView({ behavior: 'smooth', block: 'center' }); formRef.current?.querySelector('input')?.focus({ preventScroll: true }); }}>Review dates</button></div>
    <dialog className="room-detail-photo-dialog" ref={galleryRef} aria-label="Room photo gallery" onKeyDown={event => { if (event.key === 'ArrowRight') setPhotoIndex(index => (index + 1) % photos.length); if (event.key === 'ArrowLeft') setPhotoIndex(index => (index - 1 + photos.length) % photos.length); }}><header><span>{photoIndex + 1} / {photos.length}</span><button aria-label="Close room photos" onClick={() => galleryRef.current.close()}><X size={22} /></button></header>{photos[photoIndex] && <RoomPhoto key={photos[photoIndex]} url={photos[photoIndex]} name={`${name}, photo ${photoIndex + 1}`} />}{photos.length > 1 && <footer><button aria-label="Previous room photo" onClick={() => setPhotoIndex(index => (index - 1 + photos.length) % photos.length)}><ChevronLeft size={22} /></button><button aria-label="Next room photo" onClick={() => setPhotoIndex(index => (index + 1) % photos.length)}><ChevronRight size={22} /></button></footer>}</dialog>
  </div>;
}
