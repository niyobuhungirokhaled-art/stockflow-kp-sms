import { useEffect, useRef, useState } from 'react';
import { Check, CheckCircle2, Clock, Copy, FileText, Home, Upload, X, XCircle } from 'lucide-react';
import echo from '../echo';
import { API_BASE_URL } from '../apiConfig';
import { formatDisplayDate } from '../utils/dateUtils';
import './ConfirmationScreen.css';

export default function ConfirmationScreen({ bookingData, room, onNavigate, onClearActiveBooking, onBookingUpdate, hotelHeaderInfo }) {
  const bookingNumber = bookingData?.bookingNumber || bookingData?.booking_number;
  const [status, setStatus] = useState(bookingData?.status || 'pending');
  const [paymentStatus, setPaymentStatus] = useState(bookingData?.paymentStatus || 'unpaid');
  const [proofUrl, setProofUrl] = useState(bookingData?.paymentProofUrl || '');
  const [proofFile, setProofFile] = useState(null);
  const [transactionCode, setTransactionCode] = useState(bookingData?.transactionReference || '');
  const [uploadOpen, setUploadOpen] = useState(false);
  const [voucherOpen, setVoucherOpen] = useState(false);
  const [uploading, setUploading] = useState(false);
  const [cancelOpen, setCancelOpen] = useState(false);
  const [cancelling, setCancelling] = useState(false);
  const [message, setMessage] = useState('');
  const [error, setError] = useState('');
  const [copied, setCopied] = useState(false);
  const dialogRef = useRef(null);
  const cancelButtonRef = useRef(null);

  useEffect(() => {
    if (!bookingNumber) return;
    const channel = echo.channel('hotel-reservations');
    const update = data => {
      if (String(data?.booking_number || data?.bookingNumber) !== String(bookingNumber)) return;
      if (data.status) setStatus(data.status);
      if (data.payment_status) setPaymentStatus(data.payment_status);
      if (data.payment_proof_url) setProofUrl(data.payment_proof_url);
    };
    channel.listen('.NewReservationEvent', update);
    return () => channel.stopListening('.NewReservationEvent', update);
  }, [bookingNumber]);

  useEffect(() => {
    onBookingUpdate?.(previous => ({ ...previous, status, paymentStatus, paymentProofUrl: proofUrl }));
  }, [status, paymentStatus, proofUrl, onBookingUpdate]);

  useEffect(() => {
    if (cancelOpen) dialogRef.current?.showModal();
    else dialogRef.current?.close();
  }, [cancelOpen]);

  const normalized = status.toLowerCase();
  const cancelled = normalized === 'cancelled';
  const rejected = normalized === 'rejected';
  const confirmed = ['confirmed', 'approved', 'checked_in', 'checked_out', 'completed'].includes(normalized);
  const ended = cancelled || rejected || ['checked_out', 'completed'].includes(normalized);
  const canCancel = ['pending', 'waiting_verification', 'under_review', 'in_progress', 'confirmed', 'approved'].includes(normalized);
  const title = cancelled ? 'Reservation cancelled' : rejected ? 'Reservation declined' : normalized === 'checked_in' ? 'Enjoy your stay' : ['checked_out', 'completed'].includes(normalized) ? 'Thanks for staying with us' : confirmed ? 'Your stay is confirmed' : 'Your request is with the hotel';
  const description = cancelled ? 'Your reservation has been cancelled. You can return home and find another stay.' : rejected ? 'The hotel could not accept this request. Please contact reception for details.' : confirmed ? 'Your booking details are below. We look forward to welcoming you.' : 'The hotel will review your request. You can return home and check this booking later.';
  const StatusIcon = cancelled || rejected ? XCircle : confirmed ? CheckCircle2 : Clock;
  const hotelName = hotelHeaderInfo?.name || hotelHeaderInfo?.business_name || 'Your hotel';
  const payment = bookingData?.payment_details || {};
  const amount = bookingData?.paymentOption === 'holding' ? bookingData?.holdingAmount : bookingData?.totalPrice;
  const paidLabel = ({ paid: 'Paid', partially_paid: 'Partially paid', unpaid: 'Not paid', refunded: 'Refunded' })[paymentStatus] || 'Payment under review';
  const roomImage = room?.image || bookingData?.room_image;
  const contactPhone = hotelHeaderInfo?.phone || hotelHeaderInfo?.contact_phone;
  let cancellationToken = bookingData?.cancellationToken;
  if (!cancellationToken && bookingNumber) {
    try { cancellationToken = localStorage.getItem(`rh_cancel_token_${bookingNumber}`); } catch { /* Storage may be unavailable. */ }
  }

  const copyReference = async () => {
    try {
      await navigator.clipboard.writeText(bookingNumber);
      setCopied(true);
    } catch { setError('Could not copy the reference. You can select and copy it below.'); }
  };

  const uploadProof = async event => {
    event.preventDefault();
    setError(''); setMessage('');
    if (!proofFile) { setError('Choose a payment receipt first.'); return; }
    if (!proofFile.type.startsWith('image/') || proofFile.size > 5 * 1024 * 1024) {
      setError('Choose an image smaller than 5 MB.'); return;
    }
    setUploading(true);
    const form = new FormData();
    form.append('payment_proof_image', proofFile);
    form.append('transaction_reference', transactionCode);
    try {
      const response = await fetch(`${API_BASE_URL}/hotel/reservations/${encodeURIComponent(bookingNumber)}/upload-proof`, { method: 'POST', headers: { Accept: 'application/json' }, body: form });
      const data = await response.json();
      if (!response.ok || data.status !== 'success') throw new Error(data.message || 'Could not upload your receipt. Please try again.');
      setProofUrl(data.data?.payment_proof_url || '');
      setStatus(data.data?.status || 'waiting_verification');
      setMessage('Receipt received. The hotel will verify your payment.');
      setUploadOpen(false);
    } catch (failure) { setError(failure.message || 'Connection failed. Your receipt has not been uploaded.'); }
    finally { setUploading(false); }
  };

  const cancelReservation = async () => {
    setCancelling(true); setError('');
    try {
      const response = await fetch(`${API_BASE_URL}/hotel/reservations/${encodeURIComponent(bookingNumber)}/cancel`, {
        method: 'POST', headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
        body: JSON.stringify({ cancellation_token: cancellationToken }),
      });
      const data = await response.json();
      if (!response.ok || data.status !== 'success') throw new Error(data.message || 'Could not cancel your reservation. Please try again.');
      setStatus('cancelled');
      setCancelOpen(false);
      setUploadOpen(false);
      setMessage('Reservation cancelled. Any payment refund must be arranged with the hotel.');
      try {
        localStorage.removeItem('rh_active_booking_number');
        localStorage.removeItem(`rh_cancel_token_${bookingNumber}`);
      } catch { /* The server cancellation already succeeded. */ }
    } catch (failure) {
      setError(failure.message || 'Connection failed. Your reservation is still active.');
      setCancelOpen(false);
    } finally { setCancelling(false); }
  };

  if (!bookingNumber) return <section className="booking-page booking-empty">
    <FileText size={32} /><h1>No reservation yet</h1><p>Choose a room to start planning your stay.</p>
    <button className="booking-primary" onClick={() => onNavigate('home')}>Return home</button>
  </section>;

  return <section className="booking-page">
    <button className="booking-home-link no-print" onClick={() => cancelled ? onClearActiveBooking() : onNavigate('home')}><Home size={17} />Return home</button>
    <header className="booking-status" aria-live="polite">
      <span className={`booking-status-icon ${cancelled || rejected ? 'is-ended' : confirmed ? 'is-confirmed' : ''}`}><StatusIcon size={26} /></span>
      <div><p className="booking-eyebrow">{hotelName}</p><h1>{title}</h1><p>{description}</p></div>
    </header>
    {message && <p className="booking-notice" role="status">{message}</p>}
    {error && <p className="booking-error" role="alert">{error}</p>}

    <div className="booking-layout">
      <article className="booking-summary">
        <div className="booking-room">
          {roomImage && <img src={roomImage} alt={bookingData?.roomName || room?.name || 'Your room'} />}
          <div><p className="booking-eyebrow">Your stay</p><h2>{bookingData?.roomName || room?.name || 'Reserved room'}</h2><p>{hotelName}</p></div>
        </div>
        <dl className="booking-details">
          <div><dt>Check-in</dt><dd>{formatDisplayDate(bookingData?.checkInDate) || 'Contact hotel'}</dd></div>
          <div><dt>Check-out</dt><dd>{formatDisplayDate(bookingData?.checkOutDate) || 'Contact hotel'}</dd></div>
          <div><dt>Guests</dt><dd>{bookingData?.adults || 2} {Number(bookingData?.adults || 2) === 1 ? 'adult' : 'adults'}{Number(bookingData?.children) > 0 ? `, ${bookingData.children} ${Number(bookingData.children) === 1 ? 'child' : 'children'}` : ''}</dd></div>
          <div><dt>Length of stay</dt><dd>{bookingData?.nights || 1} {(bookingData?.nights || 1) === 1 ? 'night' : 'nights'}</dd></div>
        </dl>
        <div className="booking-reference"><div><span>Booking reference</span><strong>{bookingNumber}</strong></div><button className="booking-icon-button no-print" onClick={copyReference} aria-label="Copy booking reference">{copied ? <Check size={18} /> : <Copy size={18} />}</button></div>
        <div className="booking-payment"><div><span>{bookingData?.paymentOption === 'holding' ? 'Holding deposit' : 'Booking total'}</span><strong>{amount || 'Contact hotel for price'}</strong></div><span className="booking-payment-status">{paidLabel}</span></div>
        {bookingData?.paymentOption === 'holding' && bookingData?.totalPrice && <p className="booking-total-note">Total for your stay: {bookingData.totalPrice}</p>}
      </article>

      <aside className="booking-actions no-print">
        <h2>{ended ? 'What’s next?' : 'Manage your reservation'}</h2>
        {!ended && paymentStatus !== 'paid' && <>
          <p>{proofUrl ? 'Your receipt has been submitted. The hotel will review it.' : 'Already paid? Send your receipt to the hotel for verification.'}</p>
          <button className="booking-primary" aria-expanded={uploadOpen} aria-controls="booking-upload" disabled={cancelling} onClick={() => setUploadOpen(open => !open)}><Upload size={18} />{proofUrl ? 'Update payment receipt' : 'Upload payment receipt'}</button>
        </>}
        <button className="booking-secondary" aria-expanded={voucherOpen} aria-controls="booking-voucher" onClick={() => setVoucherOpen(open => !open)}><FileText size={18} />{voucherOpen ? 'Hide booking details' : 'View booking details'}</button>
        <button className="booking-secondary" onClick={() => cancelled ? onClearActiveBooking() : onNavigate('home')}>Return home</button>
        {!ended && <p className="booking-helper">Your booking stays available in the Booking tab.</p>}
        {canCancel && <button ref={cancelButtonRef} className="booking-cancel-link" disabled={uploading || cancelling} onClick={() => { setError(''); setCancelOpen(true); }}>Cancel reservation</button>}
        {contactPhone && <a className="booking-contact" href={`tel:${contactPhone}`}>Contact reception</a>}
      </aside>
    </div>

    {uploadOpen && !ended && <section id="booking-upload" className="booking-panel no-print">
      <div className="booking-panel-heading"><h2>Payment receipt</h2><button className="booking-icon-button" aria-label="Close payment receipt" onClick={() => setUploadOpen(false)}><X size={20} /></button></div>
      {(payment.lipa_namba || payment.bank_account_number) ? <div className="booking-payment-instructions">
        {payment.lipa_namba && <p>Merchant number: <strong>{payment.lipa_namba}</strong>{payment.lipa_name && ` · ${payment.lipa_name}`}</p>}
        {payment.bank_account_number && <p>{payment.bank_name || 'Bank account'}: <strong>{payment.bank_account_number}</strong>{payment.bank_account_name && ` · ${payment.bank_account_name}`}</p>}
        {payment.payment_instructions && <p>{payment.payment_instructions}</p>}
        <p>Use <strong>{bookingNumber}</strong> as your payment reference.</p>
      </div> : <p>Contact reception for payment instructions before sending money.</p>}
      <form onSubmit={uploadProof} className="booking-upload-form">
        <label>Receipt image<input type="file" accept="image/*" required onChange={event => setProofFile(event.target.files?.[0] || null)} /><small>JPG or PNG, up to 5 MB</small></label>
        <label>Transaction reference (optional)<input type="text" value={transactionCode} maxLength={255} onChange={event => setTransactionCode(event.target.value)} placeholder="Your payment reference" /></label>
        {proofUrl && <a href={proofUrl} target="_blank" rel="noreferrer">View submitted receipt</a>}
        <button className="booking-primary" type="submit" disabled={uploading || cancelling}>{uploading ? 'Uploading…' : 'Send receipt'}</button>
      </form>
    </section>}

    <section id="booking-voucher" className={`booking-panel booking-voucher ${voucherOpen ? 'is-open' : ''}`}>
      <div className="booking-panel-heading"><h2>Booking details</h2><button className="booking-secondary no-print" onClick={() => window.print()}>Print / save PDF</button></div>
      <p>{hotelName} · {bookingNumber}</p>
      <dl className="booking-details"><div><dt>Guest</dt><dd>{bookingData?.fullName || 'Guest'}</dd></div><div><dt>Booking status</dt><dd>{normalized.replaceAll('_', ' ')}</dd></div><div><dt>Email</dt><dd>{bookingData?.email || 'Not provided'}</dd></div><div><dt>Phone</dt><dd>{bookingData?.phone || 'Not provided'}</dd></div></dl>
      {!confirmed && !ended && <p>This is a reservation request. Confirmation is subject to hotel approval.</p>}
    </section>

    <dialog ref={dialogRef} className="booking-dialog" aria-labelledby="cancel-booking-title" onCancel={event => { if (cancelling) event.preventDefault(); else setCancelOpen(false); }} onClose={() => { setCancelOpen(false); cancelButtonRef.current?.focus(); }}>
      <h2 id="cancel-booking-title">{cancellationToken ? 'Cancel this reservation?' : 'Contact the hotel to cancel'}</h2>
      {cancellationToken ? <>
        <p>This cancels booking <strong>{bookingNumber}</strong>. If you have paid, contact the hotel about its cancellation and refund policy. Cancelling does not issue a refund.</p>
        <button className="booking-danger" disabled={cancelling} onClick={cancelReservation}>{cancelling ? 'Cancelling…' : 'Yes, cancel reservation'}</button>
        <button className="booking-secondary" disabled={cancelling} onClick={() => setCancelOpen(false)}>Keep reservation</button>
      </> : <>
        <p>This older booking does not have a secure cancellation link in this browser. Give reception your reference <strong>{bookingNumber}</strong> to cancel it.</p>
        {contactPhone && <a className="booking-primary" href={`tel:${contactPhone}`}>Call reception</a>}
        <button className="booking-secondary" onClick={() => setCancelOpen(false)}>Keep reservation</button>
        <button className="booking-secondary" onClick={() => { setCancelOpen(false); onNavigate('home'); }}>Return home</button>
      </>}
    </dialog>
  </section>;
}
