import { useEffect, useRef, useState } from 'react';
import { BedDouble, Building2, Car, Check, ChevronLeft, ChevronRight, Clock, Coffee, Copy, Dumbbell, Grid2X2, Mail, MapPin, Phone, ShieldCheck, Utensils, Waves, Wifi, X } from 'lucide-react';
import { API_BASE_URL } from '../apiConfig';
import './HotelInfoScreen.css';

function HotelPhoto({ photo, className = '' }) {
  const [failed, setFailed] = useState(false);
  return <div className={`hotel-info-photo ${className}`}>
    {photo?.url && !failed ? <img src={photo.url} alt={photo.title || 'Hotel photo'} onError={() => setFailed(true)} /> : <div className="hotel-info-photo-empty"><Building2 size={34} /><span>Photo unavailable</span></div>}
  </div>;
}

const facilityIcon = name => {
  const value = name.toLowerCase();
  if (/wifi|wi-fi|internet/.test(value)) return Wifi;
  if (/pool|swim/.test(value)) return Waves;
  if (/park|car/.test(value)) return Car;
  if (/gym|fitness/.test(value)) return Dumbbell;
  if (/restaurant|dining|food/.test(value)) return Utensils;
  if (/coffee|breakfast/.test(value)) return Coffee;
  if (/security|safe/.test(value)) return ShieldCheck;
  return Check;
};

export default function HotelInfoScreen({ onNavigate }) {
  const [hotel, setHotel] = useState(null);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState('');
  const [copied, setCopied] = useState(false);
  const [photoIndex, setPhotoIndex] = useState(0);
  const [expanded, setExpanded] = useState(false);
  const [attempt, setAttempt] = useState(0);
  const galleryRef = useRef(null);
  useEffect(() => {
    const controller = new AbortController();
    const branch = new URLSearchParams(window.location.search).get('b');
    setLoading(true); setError('');
    fetch(`${API_BASE_URL}/hotel/info${branch ? `?b=${encodeURIComponent(branch)}` : ''}`, { signal: controller.signal })
      .then(async response => {
        const data = await response.json();
        if (!response.ok || data.status !== 'success' || !data.data || Array.isArray(data.data)) throw new Error('We could not load this hotel’s information. Please try again.');
        setHotel(data.data);
      })
      .catch(failure => { if (failure.name !== 'AbortError') setError(failure.message || 'Connection failed. Please try again.'); })
      .finally(() => { if (!controller.signal.aborted) setLoading(false); });
    return () => controller.abort();
  }, [attempt]);

  const name = hotel?.business_name || hotel?.name || 'Your hotel';
  const address = [hotel?.address || hotel?.city, hotel?.country].filter(Boolean).join(', ');
  const mapsUrl = `https://www.google.com/maps/search/?api=1&query=${encodeURIComponent(`${name} ${address}`)}`;
  const lounge = Array.isArray(hotel?.lounge_images) ? hotel.lounge_images : [];
  const photos = [hotel?.hero_image ? { url: hotel.hero_image, title: name } : null, ...lounge.map(photo => ({ url: photo.image_url, title: photo.title || 'Hotel lounge', description: photo.description }))].filter(photo => photo?.url).filter((photo, index, all) => all.findIndex(item => item.url === photo.url) === index);
  const facilities = Array.isArray(hotel?.facilities) ? hotel.facilities.map(item => typeof item === 'string' ? item : item?.name).filter(Boolean) : [];
  const facts = [
    { label: 'Check-in', value: hotel?.check_in_time, Icon: Clock },
    { label: 'Check-out', value: hotel?.check_out_time, Icon: Clock },
    { label: 'Wi-Fi', value: hotel?.wifi_status, Icon: Wifi },
    { label: 'Breakfast', value: hotel?.breakfast_hours, Icon: Coffee },
  ].filter(fact => fact.value);
  const openGallery = index => { setPhotoIndex(index); galleryRef.current?.showModal(); };
  const copyAddress = async () => {
    try { await navigator.clipboard.writeText(address); setCopied(true); }
    catch { setError('Could not copy the address. You can select the address and copy it.'); }
  };

  return <div className="hotel-info-page">
    <header className="hotel-info-nav">
      <button className="hotel-info-brand" onClick={() => onNavigate('home')}><BedDouble size={23} /><span>{name}</span></button>
      <button className="hotel-info-back" onClick={() => onNavigate('home')}>Back to stays</button>
    </header>
    {error && <div className="hotel-info-error" role="alert"><p>{error}</p>{!hotel && <button onClick={() => setAttempt(value => value + 1)}>Try again</button>}</div>}
    {loading ? <div className="hotel-info-loading" role="status">Loading hotel information…<div /></div> : hotel && <>
      <header className="hotel-info-title"><p>GET TO KNOW YOUR STAY</p><h1>{name}</h1><div>{address && <a href={mapsUrl} target="_blank" rel="noopener noreferrer"><MapPin size={16} />{address}</a>}{hotel.tagline && <span>{hotel.tagline}</span>}</div></header>
      {photos.length > 0 && <section className={`hotel-info-gallery ${photos.length === 1 ? 'has-one-photo' : photos.length < 3 ? 'has-two-photos' : ''}`} aria-label="Hotel photos">
        {photos.slice(0, 3).map((photo, index) => <button key={photo.url} className={`hotel-info-gallery-item photo-${index}`} aria-label={`Open photo ${index + 1}: ${photo.title}`} onClick={() => openGallery(index)}><HotelPhoto photo={photo} /></button>)}
        <button className="hotel-info-show-photos" onClick={() => openGallery(0)}><Grid2X2 size={16} />{photos.length === 1 ? 'View photo' : `Show all ${photos.length} photos`}</button>
      </section>}
      <div className="hotel-info-layout">
        <div className="hotel-info-content">
          <section className="hotel-info-about"><h2>A little about {name}</h2>{hotel.name && hotel.name !== name && <p className="hotel-info-branch">{hotel.name}</p>}
            {hotel.description ? <><p className={!expanded ? 'hotel-info-description is-collapsed' : 'hotel-info-description'}>{hotel.description}</p>{hotel.description.length > 300 && <button className="hotel-info-text-button" aria-expanded={expanded} onClick={() => setExpanded(value => !value)}>{expanded ? 'Show less' : 'Read more'}</button>}</> : <p>Find room availability, contact reception, and plan your arrival below.</p>}
          </section>
          {facts.length > 0 && <section className="hotel-info-section"><h2>Good to know</h2><div className="hotel-info-facts">{facts.map(({ label, value, Icon }) => <div key={label}><Icon size={24} /><div><h3>{label}</h3><p>{value}</p></div></div>)}</div></section>}
          {facilities.length > 0 && <section className="hotel-info-section"><h2>What this hotel offers</h2><div className="hotel-info-facilities">{facilities.map((facility, index) => { const Icon = facilityIcon(facility); return <div key={`${facility}-${index}`}><Icon size={23} /><span>{facility}</span></div>; })}</div></section>}
          {address && <section className="hotel-info-section"><h2>Where you’ll stay</h2><p className="hotel-info-location-text">{address}</p><div className="hotel-info-location"><div className="hotel-info-location-icon"><MapPin size={30} /></div><div><strong>{name}</strong><p>{address}</p><span>Open Maps for directions and location details.</span></div></div><div className="hotel-info-location-actions"><a className="hotel-info-secondary" href={mapsUrl} target="_blank" rel="noopener noreferrer">Open in Google Maps</a><button className="hotel-info-text-button" onClick={copyAddress}>{copied ? <Check size={16} /> : <Copy size={16} />}{copied ? 'Address copied' : 'Copy address'}</button></div></section>}
        </div>
        <aside className="hotel-info-contact"><div className="hotel-info-contact-heading"><span><Phone size={23} /></span><div><h2>Here to help</h2><p>Get in touch with reception</p></div></div>
          {hotel.phone && <a className="hotel-info-contact-row" href={`tel:${hotel.phone}`}><Phone size={20} /><span><small>Phone</small><strong>{hotel.phone}</strong></span></a>}
          {hotel.email && <a className="hotel-info-contact-row" href={`mailto:${hotel.email}`}><Mail size={20} /><span><small>Email</small><strong>{hotel.email}</strong></span></a>}
          {hotel.phone ? <a className="hotel-info-primary" href={`tel:${hotel.phone}`}>Call reception</a> : <p className="hotel-info-contact-note">{hotel.email ? 'Email reception for help with your stay.' : 'Contact details have not been provided by the hotel yet.'}</p>}
          <button className="hotel-info-secondary" onClick={() => onNavigate('home')}>Explore rooms</button>
          <p className="hotel-info-contact-note">For arrival arrangements, special requests, or questions about your booking.</p>
        </aside>
      </div>
      <footer className="hotel-info-footer"><span>{name}</span><button onClick={() => onNavigate('home')}>Return home</button></footer>
    </>}
    <dialog ref={galleryRef} className="hotel-info-photo-dialog" aria-label="Hotel photo gallery" onKeyDown={event => {
      if (event.key === 'ArrowRight') setPhotoIndex(index => (index + 1) % photos.length);
      if (event.key === 'ArrowLeft') setPhotoIndex(index => (index - 1 + photos.length) % photos.length);
    }}>
      <header><span>{photoIndex + 1} / {photos.length}</span><button aria-label="Close photo gallery" onClick={() => galleryRef.current.close()}><X size={22} /></button></header>
      {photos[photoIndex] && <><HotelPhoto key={photos[photoIndex].url} photo={photos[photoIndex]} /><div className="hotel-info-photo-caption"><h2>{photos[photoIndex].title}</h2>{photos[photoIndex].description && <p>{photos[photoIndex].description}</p>}</div></>}
      {photos.length > 1 && <div className="hotel-info-photo-controls"><button aria-label="Previous hotel photo" onClick={() => setPhotoIndex(index => (index - 1 + photos.length) % photos.length)}><ChevronLeft size={22} /></button><button aria-label="Next hotel photo" onClick={() => setPhotoIndex(index => (index + 1) % photos.length)}><ChevronRight size={22} /></button></div>}
    </dialog>
  </div>;
}
