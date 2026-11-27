import { useEffect, useRef, useState } from 'react';
import { Minus, Plus, Search } from 'lucide-react';
import { addDays, getTodayString } from '../utils/dateUtils';
import './StaySearch.css';

export default function StaySearch({ searchParams, setSearchParams, destination, onDestinationChange, onSearch, busy = false }) {
  const [guestsOpen, setGuestsOpen] = useState(false);
  const guestsRef = useRef(null);
  const guestButtonRef = useRef(null);
  const params = searchParams || {};
  const adults = Number(params.adults) || 2;
  const children = Number(params.children) || 0;

  useEffect(() => {
    if (!guestsOpen) return;
    const closeOutside = (event) => {
      if (!guestsRef.current?.contains(event.target)) setGuestsOpen(false);
    };
    const closeOnEscape = (event) => {
      if (event.key === 'Escape') {
        setGuestsOpen(false);
        guestButtonRef.current?.focus();
      }
    };
    document.addEventListener('pointerdown', closeOutside);
    document.addEventListener('keydown', closeOnEscape);
    return () => {
      document.removeEventListener('pointerdown', closeOutside);
      document.removeEventListener('keydown', closeOnEscape);
    };
  }, [guestsOpen]);

  const changeCheckIn = (value) => setSearchParams(prev => ({
    ...prev,
    checkInDate: value,
    checkOutDate: !prev.checkOutDate || prev.checkOutDate <= value ? addDays(value, 1) : prev.checkOutDate,
  }));

  return (
    <form className="stay-search" aria-label="Search stays" onSubmit={event => {
      event.preventDefault();
      setGuestsOpen(false);
      onSearch();
    }}>
      {onDestinationChange && <label className="stay-search-field stay-search-destination">
        <span>Where</span>
        <input type="search" placeholder="Destination or hotel" value={destination} onChange={event => onDestinationChange(event.target.value)} />
      </label>}
      <label className="stay-search-field">
        <span>Check-in</span>
        <input type="date" required min={getTodayString()} value={params.checkInDate || ''} onChange={event => changeCheckIn(event.target.value)} />
      </label>
      <label className="stay-search-field">
        <span>Check-out</span>
        <input type="date" required min={addDays(params.checkInDate || getTodayString(), 1)} value={params.checkOutDate || ''} onChange={event => setSearchParams(prev => ({ ...prev, checkOutDate: event.target.value }))} />
      </label>
      <div className="stay-search-guests" ref={guestsRef}>
        <button className="stay-search-field stay-guest-trigger" type="button" aria-expanded={guestsOpen} aria-controls="stay-guest-picker" ref={guestButtonRef} onClick={() => setGuestsOpen(open => !open)}>
          <span>Who</span><span>{adults + children} guests</span>
        </button>
        {guestsOpen && <div id="stay-guest-picker" className="stay-guest-picker" role="group" aria-label="Guest counts">
          {[{ key: 'adults', label: 'Adults', value: adults, min: 1 }, { key: 'children', label: 'Children', value: children, min: 0 }].map(guest => (
            <div className="stay-guest-row" key={guest.key}>
              <span>{guest.label}</span>
              <div className="stay-guest-controls">
                <button type="button" aria-label={`Decrease ${guest.label}`} disabled={guest.value <= guest.min} onClick={() => setSearchParams(prev => ({ ...prev, [guest.key]: guest.value - 1 }))}><Minus size={16} /></button>
                <output aria-live="polite" aria-label={guest.label}>{guest.value}</output>
                <button type="button" aria-label={`Increase ${guest.label}`} disabled={guest.value >= 20} onClick={() => setSearchParams(prev => ({ ...prev, [guest.key]: guest.value + 1 }))}><Plus size={16} /></button>
              </div>
            </div>
          ))}
          <button type="button" className="stay-guest-done" onClick={() => { setGuestsOpen(false); guestButtonRef.current?.focus(); }}>Done</button>
        </div>}
      </div>
      <button className="stay-search-submit" type="submit" disabled={busy}><Search size={20} /><span>{busy ? 'Searching…' : 'Search'}</span></button>
    </form>
  );
}
