import React, { useState, useEffect, useRef } from 'react';
import { createPortal } from 'react-dom';
import { apiService, STORAGE_BASE_URL } from '../services/apiService';
import './StorefrontEvents.css';

export default function StorefrontEvents({ branchId, shopInfo, currentLang = "Swahili", isDedicatedPage = false }) {
    const [events, setEvents] = useState([]);
    const [isLoading, setIsLoading] = useState(true);
    const [bookingModalOpen, setBookingModalOpen] = useState(false);
    const [selectedEvent, setSelectedEvent] = useState(null);
    const [bookingData, setBookingData] = useState({
        customer_name: '',
        customer_phone: '',
        guests_count: 2,
    });
    const [isSubmitting, setIsSubmitting] = useState(false);
    const [bookingSuccess, setBookingSuccess] = useState(false);
    const scrollerRef = useRef(null);

    const isLoungeOrBar = () => {
        if (!shopInfo) return false;
        const category = shopInfo.business?.category?.name || shopInfo.category?.name || "";
        const c = category.toLowerCase();
        return c.includes('lounge') || c.includes('bar') || c.includes('club');
    };

    useEffect(() => {
        const fetchEvents = async () => {
            try {
                setIsLoading(true);
                let res;
                if (isDedicatedPage) {
                    res = await apiService.getAllEvents();
                } else if (branchId && isLoungeOrBar()) {
                    res = await apiService.getBranchEvents(branchId);
                } else {
                    setIsLoading(false);
                    return;
                }
                
                if (res?.status === 'success') setEvents(res.data);
            } catch (e) {
                console.error("Failed to fetch events", e);
            } finally {
                setIsLoading(false);
            }
        };
        fetchEvents();
    }, [branchId, shopInfo, isDedicatedPage]);

    // Lock body scroll while modal is open
    useEffect(() => {
        if (bookingModalOpen) {
            const prev = document.body.style.overflow;
            document.body.style.overflow = 'hidden';
            return () => { document.body.style.overflow = prev; };
        }
    }, [bookingModalOpen]);

    if (!isDedicatedPage && !isLoungeOrBar()) return null;
    if (isLoading) return null;
    if (events.length === 0) return null;

    const handleOpenBooking = (event) => {
        setSelectedEvent(event);
        setBookingSuccess(false);
        setBookingData({ customer_name: '', customer_phone: '', guests_count: 2 });
        setBookingModalOpen(true);
    };

    const handleBookingSubmit = async (e) => {
        e.preventDefault();
        setIsSubmitting(true);
        try {
            const currentBranchId = branchId || selectedEvent.branch_id;
            const res = await apiService.bookBranchEvent(currentBranchId, selectedEvent.id, bookingData);
            if (res.status === 'success') {
                setBookingSuccess(true);
                setTimeout(() => setBookingModalOpen(false), 3200);
            } else {
                alert(res.message || "Failed to make reservation.");
            }
        } catch (error) {
            console.error("Booking error:", error);
            alert("Something went wrong. Please try again.");
        } finally {
            setIsSubmitting(false);
        }
    };

    const resolveImageUrl = (img) => {
        if (!img) return null;
        if (img.startsWith('http://') || img.startsWith('https://')) return img;
        return `${STORAGE_BASE_URL}/${img}`;
    };

    const formatDate = (d) => new Date(d).toLocaleDateString('en-GB', { day: 'numeric', month: 'short', year: 'numeric' });
    const formatTime = (d) => new Date(d).toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit' });
    const weekday = (d) => new Date(d).toLocaleDateString('en-US', { weekday: 'short' });

    const isEventLive = (event) => {
        const now = Date.now();
        return now >= new Date(event.start_time).getTime() && now <= new Date(event.end_time).getTime();
    };

    const daysUntil = (event) => {
        const diff = new Date(event.start_time).getTime() - Date.now();
        const days = Math.ceil(diff / (1000 * 60 * 60 * 24));
        if (days <= 0) return null;
        if (days === 1) return t('Tomorrow', 'Kesho');
        if (days < 7) return t(`In ${days} days`, `Baada ya siku ${days}`);
        return null;
    };

    const t = (en, sw) => (currentLang === 'English' ? en : sw);

    const scrollBy = (dir) => {
        if (!scrollerRef.current) return;
        scrollerRef.current.scrollBy({ left: dir * 340, behavior: 'smooth' });
    };

    return (
        <section className="sfe-section">
            {/* Ambient glow */}
            {!isDedicatedPage && (
                <div className="sfe-ambient" aria-hidden="true">
                    <span className="sfe-orb sfe-orb-1" />
                    <span className="sfe-orb sfe-orb-2" />
                </div>
            )}

            {/* Header */}
            {!isDedicatedPage && (
                <div className="sfe-header">
                <div className="sfe-header-main">
                    <span className="sfe-eyebrow">
                        <span className="sfe-eyebrow-dot" />
                        {t('What’s On Tonight', 'Yanayoendelea')}
                    </span>
                    <h2 className="sfe-title">
                        {t('Live Shows', 'Burudani')}
                        <span className="sfe-title-accent"> &amp; {t('Experiences', 'Matukio')}</span>
                    </h2>
                    <p className="sfe-subtitle">
                        {t('Reserve your table for the unmissable nights.', 'Weka nafasi ya meza yako mapema.')}
                    </p>
                </div>

                <div className="sfe-header-actions">
                    <div className="sfe-count-pill">
                        <i className="fas fa-bolt"></i>
                        <span>{events.length} {t('live', 'matukio')}</span>
                    </div>
                    <div className="sfe-nav">
                        <button className="sfe-nav-btn" aria-label="Previous" onClick={() => scrollBy(-1)}>
                            <i className="fas fa-chevron-left"></i>
                        </button>
                        <button className="sfe-nav-btn" aria-label="Next" onClick={() => scrollBy(1)}>
                            <i className="fas fa-chevron-right"></i>
                        </button>
                    </div>
                </div>
            </div>
            )}

            {/* Cards */}
            <div className="sfe-scroll" ref={scrollerRef}>
                {events.map((event) => {
                    const live = isEventLive(event);
                    const soon = daysUntil(event);
                    return (
                        <article
                            key={event.id}
                            className={`sfe-card ${live ? 'is-live' : ''}`}
                        >
                            <div className="sfe-card-border" />
                            <div className="sfe-card-inner">
                                <div
                                    className="sfe-card-banner"
                                    style={{
                                        backgroundImage: event.banner_image
                                            ? `url(${resolveImageUrl(event.banner_image)})`
                                            : undefined,
                                    }}
                                >
                                    {!event.banner_image && (
                                        <div className="sfe-card-fallback">
                                            <i className="fas fa-music"></i>
                                        </div>
                                    )}
                                    <div className="sfe-card-gradient" />
                                    <div className="sfe-card-shine" />

                                    {/* Top row */}
                                    <div className="sfe-card-top">
                                        <div className="sfe-date">
                                            <span className="sfe-date-day">{new Date(event.start_time).getDate()}</span>
                                            <span className="sfe-date-month">
                                                {new Date(event.start_time).toLocaleDateString('en-US', { month: 'short' })}
                                            </span>
                                        </div>
                                        {live ? (
                                            <div className="sfe-live">
                                                <span className="sfe-live-dot" /> LIVE
                                            </div>
                                        ) : soon ? (
                                            <div className="sfe-soon">{soon}</div>
                                        ) : null}
                                    </div>

                                     {/* Bottom title */}
                                    <div className="sfe-card-overlay">
                                        <span className="sfe-card-weekday">{weekday(event.start_time)} · {formatTime(event.start_time)}</span>
                                        {isDedicatedPage && event.branch && (
                                            <span className="sfe-card-branch" style={{fontSize: '11px', opacity: 0.8, display: 'block', marginBottom: '2px'}}>
                                                <i className="fas fa-map-marker-alt"></i> {event.branch.name}
                                            </span>
                                        )}
                                        <h3 className="sfe-card-title">{event.title}</h3>
                                    </div>
                                </div>

                                {/* Ticket tear */}
                                <div className="sfe-perforation">
                                    <span className="sfe-notch sfe-notch-l" />
                                    <span className="sfe-dashed" />
                                    <span className="sfe-notch sfe-notch-r" />
                                </div>

                                {/* Body */}
                                <div className="sfe-card-body">
                                    <p className="sfe-card-desc">
                                        {event.description || t('A night curated to be remembered.', 'Usiku wa kipekee, usikose!')}
                                    </p>

                                    <div className="sfe-card-meta">
                                        <div className="sfe-meta-item">
                                            <i className="far fa-clock"></i>
                                            <span>{formatTime(event.start_time)} – {formatTime(event.end_time)}</span>
                                        </div>
                                        <div className="sfe-meta-dot" />
                                        <div className="sfe-meta-item">
                                            <i className="fas fa-ticket-alt"></i>
                                            <span>{t('Free entry', 'Bure')}</span>
                                        </div>
                                    </div>

                                    <button className="sfe-btn" onClick={() => handleOpenBooking(event)}>
                                        <span>{t('Reserve a Table', 'Weka Nafasi')}</span>
                                        <span className="sfe-btn-arrow"><i className="fas fa-arrow-right"></i></span>
                                    </button>
                                </div>
                            </div>
                        </article>
                    );
                })}
            </div>

            {/* Modal */}
            {bookingModalOpen && createPortal(
                <div className="sfe-modal-backdrop" onClick={() => setBookingModalOpen(false)}>
                    <div className="sfe-modal" onClick={(e) => e.stopPropagation()}>
                        <div
                            className="sfe-modal-hero"
                            style={{
                                backgroundImage: selectedEvent?.banner_image
                                    ? `url(${resolveImageUrl(selectedEvent.banner_image)})`
                                    : undefined,
                            }}
                        >
                            <div className="sfe-modal-hero-overlay" />
                            <button className="sfe-modal-close" onClick={() => setBookingModalOpen(false)}>
                                <i className="fas fa-times"></i>
                            </button>

                            <div className="sfe-modal-hero-text">
                                <span className="sfe-modal-eyebrow">
                                    <i className="fas fa-bookmark"></i> {t('Reservation', 'Hifadhi')}
                                </span>
                                <h4>{selectedEvent?.title}</h4>
                                <div className="sfe-modal-meta">
                                    <span><i className="far fa-calendar-alt"></i> {selectedEvent ? formatDate(selectedEvent.start_time) : ''}</span>
                                    <span className="sfe-meta-dot-light" />
                                    <span><i className="far fa-clock"></i> {selectedEvent ? formatTime(selectedEvent.start_time) : ''}</span>
                                </div>
                            </div>
                        </div>

                        <div className="sfe-modal-body">
                            {bookingSuccess ? (
                                <div className="sfe-success">
                                    <div className="sfe-success-check">
                                        <svg viewBox="0 0 52 52" className="sfe-success-svg">
                                            <circle cx="26" cy="26" r="24" fill="none" />
                                            <path fill="none" d="M14 27 l8 8 l16 -16" />
                                        </svg>
                                    </div>
                                    <h3>{t('You’re on the list!', 'Imethibitishwa!')}</h3>
                                    <p>{t("Your table is locked in. We can't wait to host you.", 'Nafasi yako imehifadhiwa. Karibu sana!')}</p>
                                    <div className="sfe-success-chip">
                                        <i className="fas fa-mobile-alt"></i>
                                        {t('Confirmation sent via SMS', 'SMS ya uthibitisho imetumwa')}
                                    </div>
                                </div>
                            ) : (
                                <form onSubmit={handleBookingSubmit} className="sfe-form">
                                    <div className="sfe-field">
                                        <label htmlFor="customerName">{t('Full Name', 'Jina Kamili')}</label>
                                        <div className="sfe-input-wrap">
                                            <i className="far fa-user"></i>
                                            <input
                                                id="customerName"
                                                type="text"
                                                required
                                                value={bookingData.customer_name}
                                                onChange={(e) => setBookingData({ ...bookingData, customer_name: e.target.value })}
                                                placeholder={t('e.g. Jane Doe', 'mfano: Asha Juma')}
                                            />
                                        </div>
                                    </div>

                                    <div className="sfe-field">
                                        <label htmlFor="customerPhone">{t('Phone Number', 'Namba ya Simu')}</label>
                                        <div className="sfe-input-wrap">
                                            <i className="fas fa-mobile-alt"></i>
                                            <input
                                                id="customerPhone"
                                                type="tel"
                                                required
                                                value={bookingData.customer_phone}
                                                onChange={(e) => setBookingData({ ...bookingData, customer_phone: e.target.value })}
                                                placeholder="07XX XXX XXX"
                                            />
                                        </div>
                                    </div>

                                    <div className="sfe-field">
                                        <label>{t('Party Size', 'Idadi ya Watu')}</label>
                                        <div className="sfe-stepper">
                                            <button
                                                type="button"
                                                aria-label="Decrease"
                                                onClick={() => setBookingData({ ...bookingData, guests_count: Math.max(1, Number(bookingData.guests_count) - 1) })}
                                            >
                                                <i className="fas fa-minus"></i>
                                            </button>
                                            <div className="sfe-stepper-value">
                                                <span className="sfe-stepper-num">{bookingData.guests_count}</span>
                                                <span className="sfe-stepper-label">
                                                    {bookingData.guests_count === 1 ? t('guest', 'mtu') : t('guests', 'watu')}
                                                </span>
                                            </div>
                                            <button
                                                type="button"
                                                aria-label="Increase"
                                                onClick={() => setBookingData({ ...bookingData, guests_count: Math.min(50, Number(bookingData.guests_count) + 1) })}
                                            >
                                                <i className="fas fa-plus"></i>
                                            </button>
                                        </div>
                                        <div className="sfe-quick">
                                            {[2, 4, 6, 8].map((n) => (
                                                <button
                                                    key={n}
                                                    type="button"
                                                    className={`sfe-quick-btn ${Number(bookingData.guests_count) === n ? 'is-active' : ''}`}
                                                    onClick={() => setBookingData({ ...bookingData, guests_count: n })}
                                                >
                                                    {n}
                                                </button>
                                            ))}
                                        </div>
                                    </div>

                                    <button type="submit" className="sfe-submit" disabled={isSubmitting}>
                                        {isSubmitting ? (
                                            <>
                                                <span className="spinner-border spinner-border-sm me-2"></span>
                                                {t('Securing your table…', 'Inahifadhi…')}
                                            </>
                                        ) : (
                                            <>
                                                <i className="fas fa-lock"></i>
                                                {t('Confirm Reservation', 'Thibitisha Hifadhi')}
                                            </>
                                        )}
                                    </button>

                                    <p className="sfe-fineprint">
                                        <i className="fas fa-shield-alt"></i>
                                        {t('No payment required. We’ll text you to confirm.', 'Hakuna malipo sasa. Tutakutumia ujumbe wa uthibitisho.')}
                                    </p>
                                </form>
                            )}
                        </div>
                    </div>
                </div>,
                document.body
            )}
        </section>
    );
}

