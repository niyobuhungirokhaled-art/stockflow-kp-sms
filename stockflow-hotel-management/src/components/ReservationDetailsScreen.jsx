import { useRef, useState } from 'react';
import { BedDouble, Check, CreditCard, User } from 'lucide-react';
import { API_BASE_URL } from '../apiConfig';
import { addDays, calculateNights, formatDisplayDate, getTodayString, getTomorrowString } from '../utils/dateUtils';
import './ReservationDetailsScreen.css';

export default function ReservationDetailsScreen({ room, onNavigate, onConfirmBooking, searchParams, setSearchParams }) {
  const today = getTodayString();
  const defaultCheckout = getTomorrowString();
  // Auto-fill from saved profile and saved search params if available
  const getInitialFormData = () => {
    let savedProfile = {};
    try {
      const storedProfile = localStorage.getItem('rh_saved_guest_profile');
      if (storedProfile) savedProfile = JSON.parse(storedProfile);
    } catch (e) {}

    let storedParams = {};
    try {
      const storedSearch = localStorage.getItem('rh_search_params');
      if (storedSearch) storedParams = JSON.parse(storedSearch);
    } catch (e) {}

    const checkIn = searchParams?.checkInDate || storedParams.checkInDate || today;
    const checkOut = searchParams?.checkOutDate || storedParams.checkOutDate || defaultCheckout;
    const adultsVal = String(searchParams?.adults || storedParams.adults || '2');

    return {
      fullName: savedProfile.fullName || '',
      email: savedProfile.email || '',
      phone: savedProfile.phone || '',
      gender: savedProfile.gender || 'Male',
      nationality: savedProfile.nationality || 'Tanzanian',
      idType: savedProfile.idType || 'National ID (NIDA)',
      idNumber: savedProfile.idNumber || '',
      address: savedProfile.address || '',
      saveProfile: Boolean(savedProfile.fullName),
      checkInDate: checkIn,
      checkOutDate: checkOut,
      adults: adultsVal,
      children: String(searchParams?.children ?? storedParams.children ?? '0'),
      specialRequests: '',
      paymentOption: 'holding'
    };
  };

  const [formData, setFormData] = useState(getInitialFormData);
  const [hasSavedProfile, setHasSavedProfile] = useState(() => {
    try {
      return !!localStorage.getItem('rh_saved_guest_profile');
    } catch (e) {
      return false;
    }
  });

  const [submitting, setSubmitting] = useState(false);
  const [slowRequest, setSlowRequest] = useState(false);
  const inFlight = useRef(false);
  const requestKeyRef = useRef(null);
  const [errorMsg, setErrorMsg] = useState('');

  // Extract numerical price dynamically from backend room object
  const getNumericPrice = (r) => {
    if (!r) return 0;
    if (typeof r.raw_price === 'number' && r.raw_price > 0) return r.raw_price;
    if (typeof r.price_override === 'number' && r.price_override > 0) return r.price_override;
    if (typeof r.price === 'number' && r.price > 0) return r.price;
    if (typeof r.price === 'string') {
      const parsed = parseFloat(r.price.replace(/[^0-9.]/g, ''));
      if (!isNaN(parsed) && parsed > 0) return parsed;
    }
    return 0;
  };

  const currentRoom = room || {};
  const roomName = currentRoom.name || 'Reserved Hotel Room';
  const roomImage = currentRoom.image;
  const [imageFailed, setImageFailed] = useState(false);
  const capacityExceeded = currentRoom.capacity != null && Number(formData.adults) + Number(formData.children) > Number(currentRoom.capacity);
  const unitPrice = getNumericPrice(currentRoom);
  
  const nights = calculateNights(formData.checkInDate, formData.checkOutDate);
  const totalPriceNumber = unitPrice * nights;
  const holdingAmountNumber = totalPriceNumber / 2;
  const formattedUnitPrice = unitPrice > 0 ? 'TZS ' + unitPrice.toLocaleString() : 'Price on Request';
  const formattedTotalPrice = totalPriceNumber > 0 ? 'TZS ' + totalPriceNumber.toLocaleString() : (currentRoom.price || 'Price on Request');
  const formattedHoldingAmount = holdingAmountNumber > 0 ? 'TZS ' + holdingAmountNumber.toLocaleString() : 'TZS 0';

  const handleChange = (field, val) => {
    const updated = { ...formData, [field]: val };
    if (field === 'checkInDate' && updated.checkOutDate <= val) updated.checkOutDate = addDays(val, 1);
    setFormData(updated);
    if (['checkInDate', 'checkOutDate', 'adults', 'children'].includes(field)) {
      setSearchParams?.(previous => ({ ...previous, checkInDate: updated.checkInDate, checkOutDate: updated.checkOutDate, adults: Number(updated.adults), children: Number(updated.children) }));
      try {
        const storedSearch = JSON.parse(localStorage.getItem('rh_search_params') || '{}');
        Object.assign(storedSearch, { checkInDate: updated.checkInDate, checkOutDate: updated.checkOutDate, adults: Number(updated.adults), children: Number(updated.children) });
        localStorage.setItem('rh_search_params', JSON.stringify(storedSearch));
      } catch (e) {}
    }
  };

  const saveGuestProfileToStorage = () => {
    if (formData.saveProfile && formData.fullName) {
      try {
        const profileToSave = {
          fullName: formData.fullName,
          email: formData.email,
          phone: formData.phone,
          gender: formData.gender,
          nationality: formData.nationality,
          idType: formData.idType,
          idNumber: formData.idNumber,
          address: formData.address,
          lastSaved: new Date().toLocaleDateString('en-US', { year: 'numeric', month: 'short', day: 'numeric' })
        };
        localStorage.setItem('rh_saved_guest_profile', JSON.stringify(profileToSave));
      } catch (e) {
        console.error('Error saving guest profile:', e);
      }
    }

    try {
      const searchToSave = {
        checkInDate: formData.checkInDate,
        checkOutDate: formData.checkOutDate,
        adults: formData.adults,
        children: formData.children
      };
      localStorage.setItem('rh_search_params', JSON.stringify(searchToSave));
    } catch (e) {}
  };

  const handleSubmit = async (e) => {
    e.preventDefault();
    if (inFlight.current) return;
    if (capacityExceeded) { setErrorMsg(`This room accommodates up to ${currentRoom.capacity} guests.`); return; }
    if (formData.checkInDate < today || formData.checkOutDate <= formData.checkInDate) { setErrorMsg('Choose a check-out date after check-in.'); return; }
    inFlight.current = true;
    setSubmitting(true);
    setSlowRequest(false);
    const controller = new AbortController();
    const slowTimer = setTimeout(() => setSlowRequest(true), 8000);
    const timeoutTimer = setTimeout(() => controller.abort(), 30000);
    setErrorMsg('');


    try {
      const payload = {
        room_id: currentRoom.room_id || currentRoom.id,
        guest_name: formData.fullName,
        guest_email: formData.email,
        guest_phone: formData.phone,
        gender: formData.gender,
        nationality: formData.nationality,
        id_type: formData.idType,
        id_number: formData.idNumber,
        address: formData.address,
        check_in_date: formData.checkInDate,
        check_out_date: formData.checkOutDate,
        adults: parseInt(formData.adults) || 1,
        children: parseInt(formData.children) || 0,
        payment_option: formData.paymentOption,
        special_requests: formData.specialRequests
      };

      const urlParams = new URLSearchParams(window.location.search);
      const b = urlParams.get('b') || '';
      let apiUrl = `${API_BASE_URL}/hotel/reservations`;
      if (b) apiUrl += `?b=${encodeURIComponent(b)}`;

      // Keep the same UUID across retries, including a page reload, without
      // storing the submitted identity details in browser session storage.
      const body = JSON.stringify(payload);
      const digestBytes = await crypto.subtle.digest('SHA-256', new TextEncoder().encode(apiUrl + body));
      const digest = Array.from(new Uint8Array(digestBytes), byte => byte.toString(16).padStart(2, '0')).join('');
      let previous = requestKeyRef.current;
      try { previous = JSON.parse(sessionStorage.getItem('rh_reservation_request') || 'null') || previous; } catch { /* Use the in-memory request key. */ }
      const requestKey = previous?.digest === digest ? previous : { digest, id: crypto.randomUUID() };
      requestKeyRef.current = requestKey;
      try { sessionStorage.setItem('rh_reservation_request', JSON.stringify(requestKey)); } catch { /* Retries in this screen still reuse the key. */ }

      const response = await fetch(apiUrl, {
        method: 'POST',
        signal: controller.signal,
        headers: {
          'Content-Type': 'application/json',
          'Accept': 'application/json'
        },
        body: JSON.stringify({ ...payload, client_request_id: requestKey.id })
      });

      const data = await response.json();

      if (response.ok && data.status === 'success' && data.data?.booking_number) {
        saveGuestProfileToStorage();
        requestKeyRef.current = null;
        try { sessionStorage.removeItem('rh_reservation_request'); } catch { /* Booking is already saved. */ }
        onConfirmBooking({
          bookingNumber: data.data.booking_number,
          cancellationToken: data.data.cancellation_token,
          fullName: formData.fullName,
          email: formData.email,
          phone: formData.phone,
          gender: formData.gender,
          nationality: formData.nationality,
          idType: formData.idType,
          idNumber: formData.idNumber,
          address: formData.address,
          checkInDate: formData.checkInDate,
          checkOutDate: formData.checkOutDate,
          nights: nights,
          roomName: roomName,
          totalPrice: data.data.total_price || formattedTotalPrice,
          holdingAmount: data.data.holding_amount || formattedHoldingAmount,
          paymentOption: formData.paymentOption,
          status: data.data.status || 'pending',
          paymentStatus: data.data.payment_status || 'unpaid',
          transactionReference: data.data.transaction_reference,
          paymentProofUrl: data.data.payment_proof_url,
          payment_details: data.data.payment_details
        });
      } else {
        setErrorMsg(data.message || 'Error submitting reservation. Please try again.');
      }
    } catch (err) {
      console.error('Error in reservation submit:', err);
      setErrorMsg(err.name === 'AbortError'
        ? 'The hotel is taking longer than expected. Your request may already have been received. Check your booking or contact reception before sending again.'
        : 'We could not confirm the response. Your request may have reached the hotel. Check your booking or contact reception before sending again.');
    } finally {
      clearTimeout(slowTimer);
      clearTimeout(timeoutTimer);
      inFlight.current = false;
      setSlowRequest(false);
      setSubmitting(false);
    }
  };

  const field = (key, label, type = 'text', required = false, autoComplete) => <label className="guest-checkout-field" htmlFor={`guest-${key}`}><span>{label}{!required && <small>Optional</small>}</span><input id={`guest-${key}`} type={type} value={formData[key]} required={required} maxLength={({ fullName: 255, email: 255, phone: 50, nationality: 100, idNumber: 100, address: 500 })[key]} autoComplete={autoComplete} onChange={event => handleChange(key, event.target.value)} /></label>;
  if (!room) return <section className="guest-checkout-empty"><BedDouble size={36} /><h1>Choose your room first</h1><button onClick={() => onNavigate('home')}>Explore rooms</button></section>;
  return <div className="guest-checkout">
    <nav className="guest-checkout-nav"><button disabled={submitting} onClick={() => onNavigate('roomDetails')}>Back to Room Details</button><button disabled={submitting} onClick={() => onNavigate('home')}>Return home</button></nav>
    <header className="guest-checkout-heading"><p>MAKE IT YOUR NEXT STAY</p><h1>Let’s make it yours.</h1><span>Add your details and send your reservation request to the hotel.</span></header>
    <div className="guest-checkout-layout"><form onSubmit={handleSubmit} className="guest-checkout-form">
      <fieldset disabled={submitting}>
        <section className="guest-checkout-section"><h2><User size={22} />Your details</h2><p>Use the details of the main guest for this stay.</p>
          {hasSavedProfile && <div className="guest-checkout-saved"><span><Check size={18} />Your saved details have been filled in.</span><button type="button" onClick={() => { setFormData(previous => ({ ...previous, fullName: '', email: '', phone: '', idNumber: '', address: '', saveProfile: false })); setHasSavedProfile(false); }}>Clear details</button></div>}
          <div className="guest-checkout-fields">{field('fullName', 'Full name', 'text', true, 'name')}{field('email', 'Email address', 'email', true, 'email')}{field('phone', 'Phone number', 'tel', true, 'tel')}
            <label className="guest-checkout-field" htmlFor="guest-gender"><span>Gender</span><select id="guest-gender" aria-label="Gender" value={formData.gender} onChange={event => handleChange('gender', event.target.value)}><option>Male</option><option>Female</option></select></label>
          </div>
          <details className="guest-checkout-registration"><summary>Guest registration details <span>Identity, nationality and address</span></summary><div className="guest-checkout-fields"><label className="guest-checkout-field" htmlFor="guest-idType"><span>Identity type</span><select id="guest-idType" aria-label="Identity type" value={formData.idType} onChange={event => handleChange('idType', event.target.value)}>{['National ID (NIDA)', 'Passport', 'Driving License', 'Voter ID'].map(value => <option key={value}>{value}</option>)}</select></label>{field('idNumber', 'Identity number')}{field('nationality', 'Nationality', 'text', false, 'country-name')}{field('address', 'Residential address', 'text', false, 'street-address')}</div></details>
          <label className="guest-checkout-remember"><input type="checkbox" checked={formData.saveProfile} onChange={event => handleChange('saveProfile', event.target.checked)} /><span>Save my guest details on this device for next time.</span></label>
        </section>
        <section className="guest-checkout-section"><h2>Your trip</h2><div className="guest-checkout-fields"><label className="guest-checkout-field" htmlFor="guest-checkInDate"><span>Check-in</span><input id="guest-checkInDate" type="date" min={today} required value={formData.checkInDate} onChange={event => handleChange('checkInDate', event.target.value)} /></label><label className="guest-checkout-field" htmlFor="guest-checkOutDate"><span>Check-out</span><input id="guest-checkOutDate" type="date" min={addDays(formData.checkInDate || today, 1)} required value={formData.checkOutDate} onChange={event => handleChange('checkOutDate', event.target.value)} /></label>
          {['adults', 'children'].map(key => <label className="guest-checkout-field" htmlFor={`guest-${key}`} key={key}><span>{key === 'adults' ? 'Adults' : 'Children'}</span><select id={`guest-${key}`} aria-label={key === 'adults' ? 'Adults' : 'Children'} value={formData[key]} onChange={event => handleChange(key, event.target.value)}>{Array.from({ length: key === 'adults' ? 20 : 21 }, (_, index) => index + (key === 'adults' ? 1 : 0)).map(value => <option key={value} value={value}>{value}</option>)}</select></label>)}
          </div>{capacityExceeded && <p className="guest-checkout-warning" role="status">This room fits up to {currentRoom.capacity} guests. Please reduce your guest count or choose another room.</p>}
        </section>
        <section className="guest-checkout-section"><h2><CreditCard size={22} />How you plan to pay</h2><p>Choose your payment amount. Payment instructions follow after your request is submitted.</p><div className="guest-checkout-payment-options">{[{ value: 'holding', title: 'Holding deposit', subtitle: '50% of the room total', amount: formattedHoldingAmount }, { value: 'full', title: 'Full payment', subtitle: '100% of the room total', amount: formattedTotalPrice }].map(option => <label key={option.value} className={formData.paymentOption === option.value ? 'is-selected' : ''}><input type="radio" name="paymentOption" value={option.value} checked={formData.paymentOption === option.value} onChange={() => handleChange('paymentOption', option.value)} /><span><strong>{option.title}</strong><small>{option.subtitle}</small></span><b>{option.amount}</b></label>)}</div></section>
        <section className="guest-checkout-section"><h2>Anything we should know?</h2><label className="guest-checkout-field" htmlFor="guest-specialRequests"><span>Special requests<small>Optional</small></span><textarea id="guest-specialRequests" rows="3" maxLength={1000} placeholder="Late arrival, accessibility needs, or anything else…" value={formData.specialRequests} onChange={event => handleChange('specialRequests', event.target.value)} /></label><p>Requests are subject to availability. Contact reception for arrangements that need confirmation.</p></section>
        {errorMsg && <p className="guest-checkout-error" role="alert">{errorMsg}</p>}
        <div className="guest-checkout-submit">{submitting && <p role="status" aria-live="polite">{slowRequest ? 'Still waiting for the hotel. Please keep this page open; do not send another request.' : 'Sending your request to the hotel…'}</p>}<p>Your request will be reviewed by the hotel. No payment is collected when you submit this form.</p><button type="submit" disabled={submitting || capacityExceeded}>{submitting ? 'Sending your request…' : 'Request reservation'}</button></div>
      </fieldset>
    </form>
    <aside className="guest-checkout-summary"><div className="guest-checkout-room">{roomImage && !imageFailed ? <img src={roomImage} alt={roomName} onError={() => setImageFailed(true)} /> : <span className="guest-checkout-room-placeholder"><BedDouble size={28} /></span>}<div><span>Your stay</span><h2>{roomName}</h2><p>{formattedUnitPrice} / night</p></div></div><h3>Trip summary</h3><dl><div><dt>Check-in</dt><dd>{formatDisplayDate(formData.checkInDate)}</dd></div><div><dt>Check-out</dt><dd>{formatDisplayDate(formData.checkOutDate)}</dd></div><div><dt>Guests</dt><dd>{Number(formData.adults) + Number(formData.children)} guests</dd></div><div><dt>{nights} {nights === 1 ? 'night' : 'nights'} × {formattedUnitPrice}</dt><dd>{formattedTotalPrice}</dd></div></dl><div className="guest-checkout-summary-total"><span>Room total</span><strong>{formattedTotalPrice}</strong></div><div className="guest-checkout-summary-plan"><span>{formData.paymentOption === 'holding' ? 'Planned deposit (50%)' : 'Planned full payment'}</span><strong>{formData.paymentOption === 'holding' ? formattedHoldingAmount : formattedTotalPrice}</strong></div><p className="guest-checkout-summary-note">Contact the hotel for any additional charges. Your final reservation amount is provided with the booking response.</p><button disabled={submitting} onClick={() => onNavigate('roomDetails')}>Review room details</button></aside>
    </div>
  </div>;
}
