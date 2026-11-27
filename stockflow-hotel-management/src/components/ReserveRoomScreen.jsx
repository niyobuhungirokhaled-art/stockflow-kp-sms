import { useEffect, useRef, useState } from 'react';
import { BedDouble, BookmarkCheck, Check, ChevronLeft, ChevronRight, Heart, MapPin, SlidersHorizontal, Star, X } from 'lucide-react';
import StaySearch from './StaySearch';
import { API_BASE_URL } from '../apiConfig';
import { calculateNights } from '../utils/dateUtils';
import './RoomDiscovery.css';

const priceOf = room => {
  if (room.raw_price != null && Number.isFinite(Number(room.raw_price))) return Number(room.raw_price);
  const parsed = Number(String(room.price || '').replace(/[^0-9.]/g, ''));
  return parsed > 0 ? parsed : null;
};
const amenitiesOf = room => (Array.isArray(room.amenities) ? room.amenities : []).map(item => typeof item === 'string' ? item : item?.name).filter(Boolean);
const emptyFilters = { min: '', max: '', amenities: [] };

function RoomCard({ room, saved, onSave, onSelect, nights, currency, tooSmall }) {
  const [photo, setPhoto] = useState(0);
  const [failedImages, setFailedImages] = useState({});
  const name = room.name || room.title || 'Hotel room';
  const images = [...new Set([room.image, ...(Array.isArray(room.images) ? room.images : [])].filter(Boolean))];
  const currentImage = images[photo];
  const amount = priceOf(room);
  const format = value => `${currency} ${value.toLocaleString('en-US', { maximumFractionDigits: 0 })}`;
  return <article className="discovery-card">
    <div className="discovery-photo">
      <button className="discovery-open" role="link" aria-label={`View ${name}`} onClick={onSelect}>
        {currentImage && !failedImages[currentImage] ? <img src={currentImage} alt={`${name}, photo ${photo + 1}`} loading="lazy" onError={() => setFailedImages(previous => ({ ...previous, [currentImage]: true }))} /> : <div className="discovery-photo-empty"><BedDouble size={38} /><span>Room photo coming soon</span></div>}
      </button>
      {room.available_count != null && <span className="discovery-availability">{Number(room.available_count) === 1 ? 'Last room available' : `${room.available_count} rooms available`}</span>}
      <button className={`discovery-save ${saved ? 'is-saved' : ''}`} aria-label={`${saved ? 'Unsave' : 'Save'} ${name}`} aria-pressed={saved} onClick={onSave}><Heart size={23} fill={saved ? '#ff385c' : '#0006'} /></button>
      {images.length > 1 && <>
        <button className="discovery-photo-prev" aria-label={`Previous photo of ${name}`} onClick={() => setPhoto(index => (index - 1 + images.length) % images.length)}><ChevronLeft size={17} /></button>
        <button className="discovery-photo-next" aria-label={`Next photo of ${name}`} onClick={() => setPhoto(index => (index + 1) % images.length)}><ChevronRight size={17} /></button>
        <div className="discovery-photo-dots" aria-label={`Photo ${photo + 1} of ${images.length}`}>{images.slice(0, 7).map((image, index) => <span key={image} className={index === photo ? 'is-current' : ''} />)}</div>
      </>}
    </div>
    <div className="discovery-card-title"><button onClick={onSelect}>{name}</button>{room.rating && <span><Star size={13} fill="currentColor" />{room.rating}</span>}</div>
    <p className="discovery-card-meta">{[room.guests || (room.capacity ? `Up to ${room.capacity} guests` : ''), room.beds, room.size || room.area].filter(Boolean).join(' · ') || 'Private hotel room'}</p>
    <p className="discovery-card-meta discovery-amenities">{amenitiesOf(room).slice(0, 3).join(' · ') || room.category || 'Hotel stay'}</p>
    <p className="discovery-price"><strong>{room.price || (amount != null ? format(amount) : 'Price on request')}</strong>{amount != null && <span> / night</span>}</p>
    {amount != null && <p className="discovery-card-total">{format(amount * nights)} for {nights} {nights === 1 ? 'night' : 'nights'}</p>}
    {tooSmall && <p className="discovery-capacity-note">Choose fewer guests for this room</p>}
  </article>;
}

export default function ReserveRoomScreen({ onNavigate, onSelectRoom, searchParams, setSearchParams, embedded = false, branchToken, hotel, activeBooking }) {
  const [activeCategory, setActiveCategory] = useState('All rooms');
  const [wishlist, setWishlist] = useState(() => {
    try {
      const saved = JSON.parse(localStorage.getItem('rh_saved_rooms') || '{}');
      return saved && typeof saved === 'object' && !Array.isArray(saved) ? saved : {};
    } catch { return {}; }
  });
  const [apiRooms, setApiRooms] = useState([]);
  const [loading, setLoading] = useState(true);
  const [loadError, setLoadError] = useState('');
  const [filterGuests, setFilterGuests] = useState(!embedded);
  const [appliedSearch, setAppliedSearch] = useState(searchParams);
  const [savedOnly, setSavedOnly] = useState(false);
  const [sort, setSort] = useState('recommended');
  const [filters, setFilters] = useState(emptyFilters);
  const [draftFilters, setDraftFilters] = useState(emptyFilters);
  const dialogRef = useRef(null);
  const requestRef = useRef(null);
  const branch = branchToken || new URLSearchParams(window.location.search).get('b') || '';
  const hotelName = hotel?.business_name || hotel?.name || 'Find your next stay';
  const location = [hotel?.address || hotel?.city, hotel?.country].filter(Boolean).join(', ');
  const roomKey = room => `${branch}:${room.id ?? room.room_type_id ?? room.name}`;
  const guests = Number(appliedSearch?.adults || 2) + Number(appliedSearch?.children || 0);
  const nights = calculateNights(appliedSearch?.checkInDate, appliedSearch?.checkOutDate);
  const filterCount = Number(filters.min !== '') + Number(filters.max !== '') + filters.amenities.length;

  const fetchRooms = async (applyGuestFilter = false) => {
    requestRef.current?.abort();
    const controller = new AbortController(); requestRef.current = controller;
    if (applyGuestFilter) setFilterGuests(true);
    setLoading(true); setLoadError(''); setAppliedSearch({ ...searchParams });
    const params = new URLSearchParams();
    if (branch) params.set('b', branch);
    if (searchParams?.checkInDate) params.set('check_in', searchParams.checkInDate);
    if (searchParams?.checkOutDate) params.set('check_out', searchParams.checkOutDate);
    try {
      const response = await fetch(`${API_BASE_URL}/hotel/rooms?${params}`, { signal: controller.signal });
      const data = await response.json();
      if (!response.ok || data.status !== 'success') throw new Error('We could not load the rooms. Please try again.');
      setApiRooms(Array.isArray(data.data) ? data.data : Array.isArray(data.room_types) ? data.room_types : []);
    } catch (error) {
      if (error.name !== 'AbortError') { setApiRooms([]); setLoadError(error.message || 'Connection failed. Please try again.'); }
    } finally { if (!controller.signal.aborted) setLoading(false); }
  };
  useEffect(() => { fetchRooms(); return () => requestRef.current?.abort(); }, [branch]);

  const saveRoom = room => setWishlist(previous => {
    const next = { ...previous, [roomKey(room)]: !previous[roomKey(room)] };
    try { localStorage.setItem('rh_saved_rooms', JSON.stringify(next)); } catch { /* Saves remain available for this visit. */ }
    return next;
  });
  const categories = [...new Set(apiRooms.map(room => room.category || room.name).filter(Boolean))];
  const availableAmenities = [...new Set(apiRooms.flatMap(amenitiesOf))];
  const displayRooms = apiRooms.filter(room => {
    const price = priceOf(room);
    return (activeCategory === 'All rooms' || (room.category || room.name) === activeCategory) &&
      (room.available_count == null || Number(room.available_count) > 0) &&
      (!filterGuests || room.capacity == null || Number(room.capacity) >= guests) &&
      (!savedOnly || wishlist[roomKey(room)]) &&
      (filters.min === '' || (price != null && price >= Number(filters.min))) &&
      (filters.max === '' || (price != null && price <= Number(filters.max))) &&
      filters.amenities.every(amenity => amenitiesOf(room).includes(amenity));
  }).sort((left, right) => sort === 'price-low' ? (priceOf(left) ?? Infinity) - (priceOf(right) ?? Infinity) : sort === 'price-high' ? (priceOf(right) ?? -Infinity) - (priceOf(left) ?? -Infinity) : 0);
  const savedCount = apiRooms.filter(room => wishlist[roomKey(room)]).length;
  const resetFilters = () => { setActiveCategory('All rooms'); setFilters(emptyFilters); setFilterGuests(false); setSavedOnly(false); setSort('recommended'); setLoadError(''); };
  const selectRoom = room => {
    if (room.capacity != null && Number(room.capacity) < guests) {
      setLoadError(`This room accommodates up to ${room.capacity} guests. Update your guest count and search to continue.`);
      window.scrollTo({ top: 0, behavior: 'smooth' }); return;
    }
    if (branch) { const url = new URL(window.location.href); url.searchParams.set('b', branch); window.history.replaceState({}, '', url); }
    setSearchParams({ ...appliedSearch }); onSelectRoom(room); onNavigate('roomDetails');
  };

  return <div className="room-discovery">
    <header className="discovery-topbar">
      <button className="discovery-brand" onClick={() => onNavigate('home')}><span className="discovery-brand-mark"><BedDouble size={24} /></span><span>{hotelName}</span></button>
      <nav aria-label="Hotel navigation">
        <button className={!savedOnly ? 'is-active' : ''} onClick={() => setSavedOnly(false)}>Stays</button>
        <button aria-label="Saved rooms" className={savedOnly ? 'is-active' : ''} onClick={() => setSavedOnly(true)}><Heart size={17} />Saved{savedCount > 0 && <span className="discovery-nav-count">{savedCount}</span>}</button>
      </nav>
      <button aria-label={activeBooking?.bookingNumber ? 'Your reservation' : 'Your booking'} className="discovery-booking-link" onClick={() => onNavigate('confirmation')}><BookmarkCheck size={18} /><span>{activeBooking?.bookingNumber ? 'Your reservation' : 'Your booking'}</span>{activeBooking?.bookingNumber && <span className="discovery-booking-dot" aria-label="Active reservation" />}</button>
    </header>
    <div className="discovery-intro">
      <p className="discovery-kicker">{savedOnly ? 'YOUR PERSONAL SHORTLIST' : 'A LITTLE TIME AWAY'}</p>
      <h1>{savedOnly ? 'Stays you’re dreaming of.' : 'Find a room. Make yourself at home.'}</h1>
      <p>{location ? <><MapPin size={15} />{location}<span className="discovery-intro-divider">·</span></> : null}{savedOnly ? 'All your favourites, in one place.' : 'Discover your space for a good night’s stay.'}</p>
    </div>
    <div className="discovery-search-wrap"><StaySearch searchParams={searchParams} setSearchParams={setSearchParams} onSearch={() => fetchRooms(true)} busy={loading} /></div>
    <div className="discovery-toolbar">
      <div className="discovery-tabs" role="group" aria-label="Room category">
        {['All rooms', ...categories].map(category => <button key={category} aria-pressed={activeCategory === category} onClick={() => setActiveCategory(category)}><BedDouble size={20} /><span>{category}</span></button>)}
      </div>
      <button className="discovery-filter-button" onClick={() => { setDraftFilters({ ...filters, amenities: [...filters.amenities] }); dialogRef.current.showModal(); }}><SlidersHorizontal size={17} />Filters{filterCount > 0 && <span>{filterCount}</span>}</button>
    </div>
    {loadError && <div className="discovery-error" role="alert">{loadError}<button onClick={() => fetchRooms(filterGuests)}>Try again</button></div>}
    <div className="discovery-results-heading"><div><h2>{savedOnly ? 'Your saved rooms' : embedded ? 'Rooms at this hotel' : 'Available rooms'}</h2><p role="status">{loading ? 'Finding your next stay…' : `${displayRooms.length} ${displayRooms.length === 1 ? 'room' : 'rooms'}${filterGuests ? ' for your stay' : ' to explore'}`}</p></div><label className="discovery-sort">Sort by<select value={sort} onChange={event => setSort(event.target.value)}><option value="recommended">Recommended</option><option value="price-low">Price: low to high</option><option value="price-high">Price: high to low</option></select></label></div>
    {loading ? <div className="discovery-grid" aria-label="Loading rooms">{[1, 2, 3, 4].map(key => <div key={key} className="discovery-skeleton"><div /><span /><span /></div>)}</div> : displayRooms.length === 0 ? <div className="discovery-empty"><BedDouble size={34} /><h3>{savedOnly ? 'Your next favourite is waiting' : 'No rooms match just yet'}</h3><p>{savedOnly ? 'Tap the heart on a room to save it here.' : 'Try different dates, fewer guests, or clear your filters.'}</p><button onClick={resetFilters}>{savedOnly ? 'Explore rooms' : 'Clear filters'}</button></div> : <div className="discovery-grid">{displayRooms.map(room => <RoomCard key={roomKey(room)} room={room} saved={Boolean(wishlist[roomKey(room)])} onSave={() => saveRoom(room)} onSelect={() => selectRoom(room)} nights={nights} currency={room.currency || hotel?.currency || 'TZS'} tooSmall={room.capacity != null && Number(room.capacity) < guests} />)}</div>}
    <footer className="discovery-footer"><span>{hotelName}</span><button onClick={() => onNavigate('hotelInfo')}>About the hotel</button><span>Room totals are based on your selected dates.</span></footer>

    <dialog className="discovery-filter-dialog" ref={dialogRef} aria-labelledby="room-filters-title">
      <form onSubmit={event => { event.preventDefault(); setFilters(draftFilters); dialogRef.current.close(); }}>
        <header><button type="button" aria-label="Close filters" onClick={() => dialogRef.current.close()}><X size={20} /></button><h2 id="room-filters-title">Filters</h2></header>
        <div className="discovery-filter-body"><h3>Price range</h3><p>Nightly room price in {hotel?.currency || 'TZS'}</p><div className="discovery-price-inputs"><label>Minimum<input type="number" min="0" step="any" value={draftFilters.min} onChange={event => setDraftFilters(previous => ({ ...previous, min: event.target.value }))} placeholder="No minimum" /></label><label>Maximum<input type="number" min={draftFilters.min || '0'} step="any" value={draftFilters.max} onChange={event => setDraftFilters(previous => ({ ...previous, max: event.target.value }))} placeholder="No maximum" /></label></div>
        {availableAmenities.length > 0 && <><h3>Amenities</h3><div className="discovery-amenity-options">{availableAmenities.map(amenity => <label key={amenity}><input type="checkbox" checked={draftFilters.amenities.includes(amenity)} onChange={event => setDraftFilters(previous => ({ ...previous, amenities: event.target.checked ? [...previous.amenities, amenity] : previous.amenities.filter(value => value !== amenity) }))} /><span>{amenity}</span>{draftFilters.amenities.includes(amenity) && <Check size={16} />}</label>)}</div></>}
        </div><footer><button type="button" onClick={() => setDraftFilters(emptyFilters)}>Clear all</button><button type="submit">Show rooms</button></footer>
      </form>
    </dialog>
  </div>;
}
