import React, { useState, useEffect, useRef } from 'react';
import { apiService } from '../services/apiService';
import { translations } from '../services/translations';
import { Html5QrcodeScanner } from 'html5-qrcode';
import './CartPage.css';

// Sound play helper using Web Audio API (Dual-tone chime)
const playNotificationSound = (audioCtx, type = 'progress') => {
  try {
    const ctx = audioCtx || new (window.AudioContext || window.webkitAudioContext)();
    if (!ctx) return;

    if (ctx.state === 'suspended') {
      ctx.resume();
    }

    // Dynamics Compressor to boost volume without clipping / distortion
    const compressor = ctx.createDynamicsCompressor();
    compressor.threshold.setValueAtTime(-12, ctx.currentTime);
    compressor.knee.setValueAtTime(20, ctx.currentTime);
    compressor.ratio.setValueAtTime(10, ctx.currentTime);
    compressor.attack.setValueAtTime(0.003, ctx.currentTime);
    compressor.release.setValueAtTime(0.2, ctx.currentTime);
    compressor.connect(ctx.destination);

    const playTone = (freq, start, duration, volume = 0.5, typeNode = 'sine') => {
      try {
        const osc = ctx.createOscillator();
        const subOsc = ctx.createOscillator();
        const gainNode = ctx.createGain();
        const filter = ctx.createBiquadFilter();

        // Chorus / detune effect
        osc.detune.setValueAtTime(-6, ctx.currentTime + start);
        subOsc.detune.setValueAtTime(6, ctx.currentTime + start);

        osc.type = typeNode;
        osc.frequency.setValueAtTime(freq, ctx.currentTime + start);

        subOsc.type = 'sine';
        subOsc.frequency.setValueAtTime(freq / 2, ctx.currentTime + start); // sub-octave warmth

        // Filter Sweep: Lowpass filter sweeps from bright down to warm/mellow
        filter.type = 'lowpass';
        filter.frequency.setValueAtTime(freq * 3.5, ctx.currentTime + start);
        filter.frequency.exponentialRampToValueAtTime(freq * 1.2, ctx.currentTime + start + duration);

        // Soft ADSR-like volume envelope
        gainNode.gain.setValueAtTime(0, ctx.currentTime + start);
        gainNode.gain.linearRampToValueAtTime(volume, ctx.currentTime + start + 0.04);
        gainNode.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + start + duration);

        // Routing via Dynamics Compressor
        osc.connect(filter);
        subOsc.connect(filter);
        filter.connect(gainNode);
        gainNode.connect(compressor);

        osc.start(ctx.currentTime + start);
        subOsc.start(ctx.currentTime + start);
        osc.stop(ctx.currentTime + start + duration);
        subOsc.stop(ctx.currentTime + start + duration);
      } catch (err) {
        console.warn("Failed to play tone node:", err);
      }
    };

    if (type === 'completed') {
      // Celebratory arpeggio: C5 -> E5 -> G5 -> C6 -> E6 (Boosted Volumes)
      const playAprpeggio = (delayOffset) => {
        playTone(523.25, delayOffset + 0, 0.5, 0.55, 'triangle');
        playTone(659.25, delayOffset + 0.1, 0.5, 0.55, 'triangle');
        playTone(783.99, delayOffset + 0.2, 0.5, 0.55, 'triangle');
        playTone(1046.50, delayOffset + 0.3, 0.8, 0.65, 'sine');
        playTone(1318.51, delayOffset + 0.45, 1.0, 0.45, 'sine');
      };

      // Play 3 times with a pleasant pause in between
      playArpeggio(0);
      playArpeggio(1.5);
      playArpeggio(3.0);
    } else {
      // Standard bell chime: E5 (659.25 Hz) then A5 (880 Hz) (Boosted Volumes)
      playTone(659.25, 0, 0.4, 0.55);
      playTone(880.00, 0.15, 0.6, 0.55);
    }
  } catch (e) {
    console.warn('Web Audio API play failed:', e);
  }
};

// Helper to format currency with proper thousands separators
const formatPrice = (value, currencyCode = 'TZS') => {
  try {
    return new Intl.NumberFormat('en-TZ', {
      style: 'currency',
      currency: currencyCode || 'TZS',
      minimumFractionDigits: 0
    }).format(value);
  } catch (e) {
    return new Intl.NumberFormat('en-TZ', {
      style: 'currency',
      currency: 'TZS',
      minimumFractionDigits: 0
    }).format(value);
  }
};

export default function CartPage({ cartItems, onUpdateQty, onRemoveItem, onClose, onProductSelect, currentLang = "Swahili", clearCart, currentUser, setShowAuthModal, tableToken, setTableToken, isLoungeOrBar }) {
  const prevStatusesRef = useRef({});
  const audioContextRef = useRef(null);
  const [isProcessing, setIsProcessing] = useState(false);
  const [orderSuccess, setOrderSuccess] = useState(false);
  const [showScannerModal, setShowScannerModal] = useState(false);
  const [showTableConfirmModal, setShowTableConfirmModal] = useState(false);
  const [showLiveTracking, setShowLiveTracking] = useState(false);
  const [placedOrderNumbers, setPlacedOrderNumbers] = useState([]);
  const [trackedOrdersData, setTrackedOrdersData] = useState([]);

  // Pre-initialize and unlock AudioContext on user interaction to bypass autoplay policies
  useEffect(() => {
    const unlockAudio = () => {
      try {
        const AudioContextClass = window.AudioContext || window.webkitAudioContext;
        if (AudioContextClass && !audioContextRef.current) {
          audioContextRef.current = new AudioContextClass();
        }
        if (audioContextRef.current && audioContextRef.current.state === 'suspended') {
          audioContextRef.current.resume();
        }
      } catch (e) {
        console.warn('AudioContext pre-unlock failed:', e);
      }
    };

    window.addEventListener('click', unlockAudio);
    window.addEventListener('touchstart', unlockAudio);
    return () => {
      window.removeEventListener('click', unlockAudio);
      window.removeEventListener('touchstart', unlockAudio);
    };
  }, []);

  useEffect(() => {
    let scanner = null;
    if (showScannerModal) {
      scanner = new Html5QrcodeScanner("reader", { fps: 10, qrbox: { width: 250, height: 250 } }, false);
      scanner.render(
        (decodedText) => {
          try {
            const url = new URL(decodedText);
            const token = url.searchParams.get("table");
            if (token) {
              if (setTableToken) {
                setTableToken(token);
                sessionStorage.setItem('sf_lounge_table', token);
              }
              scanner.clear();
              setShowScannerModal(false);
              alert(currentLang === 'English' ? 'Table successfully linked!' : 'Meza imeunganishwa kikamilifu!');
            } else {
              alert(currentLang === 'English' ? 'Invalid Table QR Code.' : 'QR Code ya Meza si sahihi.');
            }
          } catch (e) {
            alert(currentLang === 'English' ? 'Invalid QR Code format.' : 'Muundo wa QR Code si sahihi.');
          }
        },
        (error) => {
          // ignore scan errors (they happen every frame when no QR is found)
        }
      );
    }
    return () => {
      if (scanner) {
        scanner.clear().catch(err => console.error("Failed to clear scanner", err));
      }
    };
  }, [showScannerModal, setTableToken, currentLang]);

  // Polling active orders for tracking
  useEffect(() => {
    let intervalId = null;

    if (showLiveTracking && placedOrderNumbers.length > 0) {
      const fetchLiveStatus = async () => {
        try {
          const response = await apiService.getMyOrders();
          if (response && response.status === 'success' && response.data) {
            // Filter only the orders we just placed
            const matched = response.data.filter(o => placedOrderNumbers.includes(o.order_number));

            // Check for status changes to trigger a chime sound
            let statusChanged = false;
            let soundType = 'progress';
            matched.forEach(order => {
              const currentStatus = order.status?.toLowerCase() || 'pending';
              const previousStatus = prevStatusesRef.current[order.id];

              if (previousStatus && previousStatus !== currentStatus) {
                statusChanged = true;
                if (currentStatus === 'completed') {
                  soundType = 'completed';
                }
              }
              // Cache the new status
              prevStatusesRef.current[order.id] = currentStatus;
            });

            if (statusChanged) {
              playNotificationSound(audioContextRef.current, soundType);
            }

            setTrackedOrdersData(matched);

            // Check if all matched orders are finished (completed or cancelled)
            const allFinished = matched.length > 0 && matched.every(o =>
              ['completed', 'cancelled'].includes(o.status?.toLowerCase())
            );
            if (allFinished) {
              clearInterval(intervalId);
            }
          }
        } catch (err) {
          console.error("Error polling tracked orders status:", err);
        }
      };

      // Initial fetch immediately
      fetchLiveStatus();

      // Poll every 5 seconds
      intervalId = setInterval(fetchLiveStatus, 5000);
    }

    return () => {
      if (intervalId) clearInterval(intervalId);
    };
  }, [showLiveTracking, placedOrderNumbers]);

  // Calculate cart calculations
  const subtotal = cartItems.reduce((acc, item) => acc + (parseFloat(String(item.price).replace(/[^0-9.-]+/g, "")) * item.qty), 0);
  const total = subtotal;

  const handleCheckout = () => {
    if (cartItems.length === 0) return;

    // Require authentication
    if (!currentUser) {
      if (setShowAuthModal) setShowAuthModal(true); // Open login modal
      return;
    }

    // Require table selection for Lounge or Bar
    if (isLoungeOrBar) {
      if (!tableToken) {
        alert(currentLang === 'English'
          ? 'Please scan the table QR code to select your table before ordering.'
          : 'Tafadhali scan QR Code ya meza ili kuchagua meza kabla ya kutuma oda yako.');
        setShowScannerModal(true);
        return;
      } else {
        // Confirm table if token exists
        setShowTableConfirmModal(true);
        return;
      }
    }

    proceedWithOrder();
  };

  const proceedWithOrder = async () => {
    setShowTableConfirmModal(false);
    setIsProcessing(true);
    try {
      // 1. Send Order to Backend
      const orderPayload = {
        cart_items: cartItems.map(item => ({
          id: item.id,
          qty: item.qty,
          price: parseFloat(String(item.price).replace(/[^0-9.-]+/g, ""))
        })),
        customer_name: currentUser.name || "Registered Customer",
        customer_phone: currentUser.phone || "",
        note: "Storefront Web Order",
        table_token: tableToken || null
      };

      const response = await apiService.placeStorefrontOrder(orderPayload);

      const orderNums = response?.data?.order_numbers ||
        (response?.data?.order_number ? [response.data.order_number] : []);

      // Show Success Animation
      setOrderSuccess(true);
      if (clearCart) clearCart();

      if (isLoungeOrBar && orderNums.length > 0) {
        // Lounge or Bar Mode: transition to Live Order Tracking
        setPlacedOrderNumbers(orderNums);
        setTimeout(() => {
          setOrderSuccess(false);
          setIsProcessing(false);
          setShowLiveTracking(true);
        }, 2000);
      } else {
        // Retail Mode: close cart as before
        setTimeout(() => {
          onClose();
          setIsProcessing(false);
        }, 3000);
      }

    } catch (error) {
      console.error("Failed to place order:", error);
      setIsProcessing(false);

      // Handle Unauthenticated specifically
      if (error.message.includes('Unauthenticated') || error.message.includes('401')) {
        alert(currentLang === 'English'
          ? 'Your session has expired. Please login again to place your order.'
          : 'Muda wa akaunti yako umeisha. Tafadhali ingia tena kutuma oda yako.');
        onClose();
        if (setShowAuthModal) setShowAuthModal(true);
      } else {
        alert(currentLang === 'English' ? 'Failed to process order. Please try again.' : 'Imeshindwa kutuma oda. Tafadhali jaribu tena.');
      }
    }
  };

  return (
    <div className="cart-page-wrapper">
      {/* Breadcrumb Header */}
      <div className="cart-breadcrumb-bar">
        <div className="breadcrumb-inner">
          <h1 className="breadcrumb-title">
            {showLiveTracking
              ? (currentLang === 'English' ? 'Live Order Tracking' : 'Kufuatilia Oda Yako')
              : translations[currentLang].shoppingCart}
          </h1>
          <div className="breadcrumb-links">
            <span className="link-home" onClick={onClose}>
              <i className="fas fa-home"></i> {translations[currentLang].home}
            </span>
            <span className="link-separator">&gt;</span>
            <span className="link-current">
              {showLiveTracking
                ? (currentLang === 'English' ? 'Live Tracking' : 'Kufuatilia Oda')
                : translations[currentLang].cart}
            </span>
          </div>
        </div>
      </div>

      <div className="cart-content-container">
        {showLiveTracking ? (
          <div className="live-tracker-panel">
            <div className="tracker-card-header text-center mb-4">
              <div className="live-badge">
                <span className="live-dot"></span>
                {currentLang === 'English' ? 'LIVE ORDER TRACKER' : 'UFUATILIAJI WA ODA TAYARI'}
              </div>
              <h2 className="tracker-main-title mt-2">
                {currentLang === 'English' ? 'Bar & Lounge Table Service' : 'Huduma ya Meza ya Bar & Lounge'}
              </h2>
              <div className="tracker-table-badge">
                <i className="fas fa-chair me-2"></i>
                {currentLang === 'English' ? `Table: ` : `Meza: `}
                <strong>{tableToken}</strong>
              </div>
            </div>

            {trackedOrdersData.length === 0 ? (
              <div className="tracker-loading-box">
                <div className="smart-spinner mx-auto mb-3"></div>
                <p>{currentLang === 'English' ? 'Connecting to kitchen queue...' : 'Inaunganisha na foleni ya jikoni...'}</p>
                {placedOrderNumbers.map((num) => (
                  <div key={num} className="small text-muted">Order: {num}</div>
                ))}
              </div>
            ) : (
              <div className="tracked-orders-list">
                {trackedOrdersData.map((order) => {
                  const status = order.status?.toLowerCase() || 'pending';
                  const isCancelled = status === 'cancelled';
                  const isProcessing = status === 'processing';
                  const isCompleted = status === 'completed';

                  // Determine active steps
                  const step1Active = !isCancelled;
                  const step2Active = isProcessing || isCompleted;
                  const step3Active = isCompleted;

                  return (
                    <div className="tracked-order-card" key={order.id}>
                      <div className="order-header-row">
                        <div className="order-num-block">
                          <i className="fas fa-receipt text-muted me-2"></i>
                          <span className="fw-bold">{order.order_number}</span>
                        </div>
                        <span className={`status-badge-pill ${status}`}>
                          {status.toUpperCase()}
                        </span>
                      </div>

                      {/* Visual Timeline Tracker */}
                      <div className="tracker-timeline">
                        {isCancelled ? (
                          <div className="timeline-cancelled-notice">
                            <i className="fas fa-exclamation-triangle me-2"></i>
                            {currentLang === 'English' ? 'This order was cancelled by the staff.' : 'Oda hii imefutwa na wahudumu.'}
                          </div>
                        ) : isCompleted ? (
                          <div className="timeline-completed-celebration">
                            <div className="serving-plate-animation">
                              <div className="plate-base"></div>
                              <div className="cloche-cover">
                                <div className="cloche-handle"></div>
                              </div>
                              <div className="steam-line steam-1"></div>
                              <div className="steam-line steam-2"></div>
                              <div className="steam-line steam-3"></div>
                            </div>
                            <h3 className="celebration-title">
                              {currentLang === 'English' ? 'Served & Ready!' : 'Oda Yako Imefika Mezani! 🍻'}
                            </h3>
                            <p className="celebration-desc">
                              {currentLang === 'English'
                                ? 'Your order has been served to your table. Enjoy your time with us!'
                                : 'Oda yako imeshapelekwa mezani kwako. Karibu na ufurahie huduma yetu!'}
                            </p>
                            <div className="celebration-badge-row">
                              <span className="celebration-badge"><i className="fas fa-smile"></i> Enjoy</span>
                              <span className="celebration-badge"><i className="fas fa-star text-warning"></i> Premium Service</span>
                            </div>
                          </div>
                        ) : (
                          <div className="timeline-steps-vertical">
                            {/* Step 1: Placed */}
                            <div className={`timeline-step-v ${step1Active ? 'active' : ''}`}>
                              <div className="step-v-indicator">
                                <div className="step-v-dot">
                                  <i className="fas fa-check"></i>
                                </div>
                                <div className="step-v-line"></div>
                              </div>
                              <div className="step-v-content">
                                <h4 className="step-v-title">{currentLang === 'English' ? 'Order Placed' : 'Oda Imepokelewa'}</h4>
                                <p className="step-v-desc">
                                  {currentLang === 'English'
                                    ? 'Received by kitchen & bartender queue.'
                                    : 'Imepokelewa na kuwekwa kwenye foleni ya maandalizi.'}
                                </p>
                              </div>
                            </div>

                            {/* Step 2: Preparing */}
                            <div className={`timeline-step-v ${step2Active ? 'active' : ''} ${isProcessing ? 'pulse' : ''}`}>
                              <div className="step-v-indicator">
                                <div className="step-v-dot">
                                  {isCompleted ? (
                                    <i className="fas fa-check"></i>
                                  ) : (
                                    <i className="fas fa-fire-burner"></i>
                                  )}
                                </div>
                                <div className="step-v-line"></div>
                              </div>
                              <div className="step-v-content">
                                <h4 className="step-v-title">{currentLang === 'English' ? 'Preparing Items' : 'Inatayarishwa'}</h4>
                                <p className="step-v-desc">
                                  {currentLang === 'English'
                                    ? 'Bartender/Chef is preparing your drinks & food.'
                                    : 'Vinywaji na chakula chako vinatayarishwa sasa hivi.'}
                                </p>
                              </div>
                            </div>

                            {/* Step 3: Served */}
                            <div className={`timeline-step-v ${step3Active ? 'active' : ''}`}>
                              <div className="step-v-indicator">
                                <div className="step-v-dot">
                                  <i className="fas fa-glass-cheers"></i>
                                </div>
                              </div>
                              <div className="step-v-content">
                                <h4 className="step-v-title">{currentLang === 'English' ? 'Served & Ready' : 'Imesahaniwa mezani'}</h4>
                                <p className="step-v-desc">
                                  {currentLang === 'English'
                                    ? 'Served directly to your table. Enjoy!'
                                    : 'Imeletwa mezani kwako. Karibu na ufurahie!'}
                                </p>
                              </div>
                            </div>
                          </div>
                        )}
                      </div>

                      {/* Items Summary list */}
                      <div className="tracker-items-summary mt-4">
                        <h4 className="summary-title">{currentLang === 'English' ? 'Items in this order' : 'Bidhaa kwenye oda hii'}</h4>
                        <div className="summary-list">
                          {order.items?.map((item) => (
                            <div className="summary-item-row" key={item.id}>
                              <div className="d-flex align-items-center gap-2">
                                <span className="item-qty-badge">{item.quantity}x</span>
                                <span className="item-name-text">{item.product?.name || 'Unknown Item'}</span>
                              </div>
                              <span className="item-price-text">{formatPrice(item.total_price)}</span>
                            </div>
                          ))}
                        </div>
                        <div className="summary-total-row mt-3 pt-2">
                          <span className="fw-bold">{currentLang === 'English' ? 'Total' : 'Jumla'}</span>
                          <span className="fw-bold text-success">{formatPrice(order.total_amount)}</span>
                        </div>
                      </div>
                    </div>
                  );
                })}
              </div>
            )}

            <div className="tracker-actions-footer mt-5">
              <button className="order-more-btn" onClick={onClose}>
                <i className="fas fa-plus me-2"></i>
                {currentLang === 'English' ? 'Order More Items' : 'Agiza Zaidi / Angalia Menu'}
              </button>
              <button className="close-tracker-btn" onClick={onClose}>
                {currentLang === 'English' ? 'Close Tracker' : 'Funga Kifuatiliaji'}
              </button>
            </div>
          </div>
        ) : cartItems.length === 0 ? (
          <div className="empty-cart-state">
            <i className="fas fa-shopping-basket empty-basket-icon"></i>
            <h2>{translations[currentLang].cartEmpty}</h2>
            <p>
              {currentLang === 'English'
                ? "Browse our collections and select from premium synchronized merchant inventories."
                : currentLang === 'French'
                  ? "Explorez nos collections et choisissez parmi les inventaires premium des marchands."
                  : "Boresha dukaako na upakie bidhaa mpya au chagua bidhaa bora kutoka kwa wauzaji wetu."}
            </p>
            <button className="continue-shopping-btn" onClick={onClose}>
              {translations[currentLang].startShopping}
            </button>
          </div>
        ) : (
          <div className="cart-layout-grid">

            {/* LEFT COLUMN: Cart Table Items list */}
            <div className="cart-table-panel">
              {isLoungeOrBar ? (
                <div className="pos-smart-table-wrapper">
                  <table className="pos-smart-table">
                    <thead>
                      <tr>
                        <th>{currentLang === 'English' ? 'Product Name' : currentLang === 'French' ? 'Nom du Produit' : 'Jina la Bidhaa'}</th>
                        <th className="pos-hide-mobile">{currentLang === 'English' ? 'Price' : currentLang === 'French' ? 'Prix' : 'Bei'}</th>
                        <th style={{ textAlign: 'center' }}>{currentLang === 'English' ? 'Qty' : currentLang === 'French' ? 'Qté' : 'Kiasi'}</th>
                        <th style={{ textAlign: 'right' }}>{currentLang === 'English' ? 'Subtotal' : currentLang === 'French' ? 'Sous-total' : 'Jumla'}</th>
                        <th style={{ textAlign: 'center', width: '60px' }}></th>
                      </tr>
                    </thead>
                    <tbody>
                      {cartItems.map((item) => {
                        const priceVal = parseFloat(String(item.price).replace(/[^0-9.-]+/g, ""));
                        const itemSubtotal = priceVal * item.qty;

                        return (
                          <tr key={item.id} className="pos-smart-tr">
                            <td className="pos-name-cell">
                              <span className="pos-product-name">{item.name}</span>
                              <div className="pos-mobile-price-tag pos-show-mobile">{formatPrice(priceVal)}</div>
                              {item.stock != null && item.stock !== 9999 && (
                                <span className="pos-stock-badge">{currentLang === 'English' ? `Stock: ${item.stock}` : `Stock: ${item.stock}`}</span>
                              )}
                            </td>
                            <td className="pos-price-cell pos-hide-mobile">{formatPrice(priceVal)}</td>
                            <td className="pos-qty-cell">
                              <div className="pos-qty-adjuster">
                                <button
                                  className="pos-qty-btn"
                                  onClick={() => onUpdateQty(item.id, item.qty - 1)}
                                  disabled={item.qty <= 1}
                                >
                                  <i className="fas fa-minus"></i>
                                </button>
                                <span className="pos-qty-val">{item.qty}</span>
                                <button
                                  className="pos-qty-btn"
                                  onClick={() => {
                                    const maxStock = (item.stock != null && item.stock !== 9999) ? item.stock : Infinity;
                                    if (item.qty + 1 > maxStock) {
                                      alert(currentLang === 'English' ? `Sorry, only ${maxStock} items available in stock.` : `Samahani, bidhaa hii ina idadi ya ${maxStock} pekee.`);
                                    } else {
                                      onUpdateQty(item.id, item.qty + 1);
                                    }
                                  }}
                                >
                                  <i className="fas fa-plus"></i>
                                </button>
                              </div>
                            </td>
                            <td className="pos-subtotal-cell">{formatPrice(itemSubtotal)}</td>
                            <td className="pos-action-cell">
                              <button
                                className="pos-remove-btn"
                                onClick={() => onRemoveItem(item.id)}
                                aria-label="Remove item"
                                title="Remove"
                              >
                                <i className="far fa-trash-alt"></i>
                              </button>
                            </td>
                          </tr>
                        );
                      })}
                    </tbody>
                  </table>
                </div>
              ) : (
                <>
                  <div className="cart-table-header">
                    <div className="col-delete">{currentLang === 'English' ? 'Delete' : currentLang === 'French' ? 'Supprimer' : 'Futa'}</div>
                    <div className="col-product">{currentLang === 'English' ? 'Product Name' : currentLang === 'French' ? 'Nom du Produit' : 'Jina la Bidhaa'}</div>
                    <div className="col-price">{currentLang === 'English' ? 'Price' : currentLang === 'French' ? 'Prix' : 'Bei'}</div>
                    <div className="col-qty">{currentLang === 'English' ? 'Quantity' : currentLang === 'French' ? 'Quantité' : 'Kiasi'}</div>
                    <div className="col-subtotal">{currentLang === 'English' ? 'Subtotal' : currentLang === 'French' ? 'Sous-total' : 'Jumla Ndogo'}</div>
                  </div>

                  <div className="cart-items-list">
                    {cartItems.map((item) => {
                      const priceVal = parseFloat(String(item.price).replace(/[^0-9.-]+/g, ""));
                      const itemSubtotal = priceVal * item.qty;

                      return (
                        <div className="cart-item-row" key={item.id}>
                          {/* Delete / Remove Column */}
                          <div className="col-delete item-cell">
                            <button
                              className="cart-remove-trigger"
                              onClick={() => onRemoveItem(item.id)}
                              aria-label="Remove item"
                            >
                              <i className="far fa-times-circle close-icon"></i> {currentLang === 'English' ? 'Remove' : currentLang === 'French' ? 'Retirer' : 'Ondoa'}
                            </button>
                          </div>

                          {/* Product Thumbnail & Details Column */}
                          <div className="col-product item-cell flex-align-center">
                            <div
                              className="cart-thumb-box"
                              onClick={() => onProductSelect && onProductSelect(item.id)}
                              style={{ cursor: 'pointer' }}
                            >
                              <img src={item.image || "https://images.unsplash.com/photo-1542838132-92c53300491e?auto=format&fit=crop&q=80&w=1000"} alt={item.name} className="cart-item-image" />
                            </div>
                            <div className="cart-item-meta-group">
                              <h3
                                className="cart-item-name"
                                onClick={() => onProductSelect && onProductSelect(item.id)}
                                style={{ cursor: 'pointer' }}
                              >
                                {item.name}
                              </h3>
                              <div className="cart-item-rating-row">
                                <span className="star-rating"><i className="fas fa-star gold-star"></i> {item.rating}</span>
                                <span className="rating-divider">|</span>
                                <span className="reviews-count">{item.reviews} {currentLang === 'English' ? 'Reviews' : currentLang === 'French' ? 'Avis' : 'Maoni'}</span>
                              </div>
                              <div className="cart-tags-row">
                                {item.badges && item.badges.map((badge, bIdx) => (
                                  <span className="cart-badge" key={bIdx}>{badge}</span>
                                ))}
                                {item.stock != null && item.stock !== 9999 && (
                                  <span className="cart-badge" style={{ backgroundColor: '#e2e8f0', color: '#475569' }}>
                                    {currentLang === 'English' ? `Stock: ${item.stock}` : currentLang === 'French' ? `En Stock: ${item.stock}` : `Stock: ${item.stock}`}
                                  </span>
                                )}
                              </div>
                            </div>
                          </div>

                          {/* Price Column */}
                          <div className="col-price item-cell">
                            <span className="price-bold">{formatPrice(priceVal)}</span>
                          </div>

                          {/* Quantity Selector Column */}
                          <div className="col-qty item-cell">
                            <div className="cart-qty-adjuster">
                              <button
                                className="qty-adjust-btn"
                                onClick={() => onUpdateQty(item.id, item.qty - 1)}
                                disabled={item.qty <= 1}
                              >
                                -
                              </button>
                              <input
                                type="number"
                                className="qty-current-value-input"
                                value={item.qty === 0 ? '' : item.qty}
                                onChange={(e) => {
                                  const val = e.target.value;
                                  if (val === '') {
                                    // temporarily allow empty string so user can clear and type "5"
                                    onUpdateQty(item.id, 0);
                                    return;
                                  }
                                  const newQty = parseInt(val, 10);
                                  if (!isNaN(newQty)) {
                                    const maxStock = (item.stock != null && item.stock !== 9999) ? item.stock : Infinity;
                                    if (newQty > maxStock) {
                                      alert(currentLang === 'English' ? `Sorry, only ${maxStock} items available in stock.` : `Samahani, bidhaa hii ina idadi ya ${maxStock} pekee.`);
                                      onUpdateQty(item.id, maxStock);
                                    } else {
                                      onUpdateQty(item.id, newQty);
                                    }
                                  }
                                }}
                                onBlur={(e) => {
                                  // If they leave it empty or 0, revert to 1
                                  if (item.qty === 0 || isNaN(item.qty)) {
                                    onUpdateQty(item.id, 1);
                                  }
                                }}
                                style={{
                                  width: '45px',
                                  textAlign: 'center',
                                  border: 'none',
                                  backgroundColor: 'transparent',
                                  fontWeight: '600',
                                  color: 'var(--text-dark)',
                                  appearance: 'textfield',
                                  WebkitAppearance: 'none'
                                }}
                              />
                              <button
                                className="qty-adjust-btn"
                                onClick={() => {
                                  const maxStock = (item.stock != null && item.stock !== 9999) ? item.stock : Infinity;
                                  if (item.qty + 1 > maxStock) {
                                    alert(currentLang === 'English' ? `Sorry, only ${maxStock} items available in stock.` : `Samahani, bidhaa hii ina idadi ya ${maxStock} pekee.`);
                                  } else {
                                    onUpdateQty(item.id, item.qty + 1);
                                  }
                                }}
                              >
                                +
                              </button>
                            </div>
                          </div>

                          {/* Subtotal Column */}
                          <div className="col-subtotal item-cell">
                            <span className="subtotal-bold">{formatPrice(itemSubtotal)}</span>
                          </div>
                        </div>
                      );
                    })}
                  </div>
                </>
              )}
            </div>

            {/* RIGHT COLUMN: Cart Totals card panel */}
            <div className="cart-totals-sidebar">
              <div className="totals-card">
                <h2 className="totals-card-title">{currentLang === 'English' ? 'Cart Totals' : currentLang === 'French' ? 'Totaux du Panier' : 'Jumla ya Kikapu'}</h2>

                <div className="totals-breakdown-panel">
                  <div className="breakdown-row">
                    <span className="breakdown-label">{translations[currentLang].subtotal}</span>
                    <span className="breakdown-value">{formatPrice(subtotal)}</span>
                  </div>
                </div>

                <div className="total-highlight-row">
                  <span className="final-total-label">{translations[currentLang].total}</span>
                  <span className="final-total-val">{formatPrice(total)}</span>
                </div>

                {/* Table Scanning Section for Bars and Lounges */}
                {isLoungeOrBar && (
                  <div className="cart-table-scan-section">
                    <h3 className="table-scan-title">
                      <i className="fas fa-map-marker-alt"></i> {currentLang === 'English' ? 'Table Order' : 'Oda ya Mezani'}
                    </h3>
                    {tableToken ? (
                      <div className="table-linked-state">
                        <div className="table-linked-info">
                          <i className="fas fa-check-circle text-success"></i>
                          <span>{currentLang === 'English' ? 'Table Attached' : 'Meza Imeunganishwa'}</span>
                        </div>
                        <button className="change-table-btn" onClick={() => {
                          sessionStorage.removeItem('sf_lounge_table');
                          if (setTableToken) setTableToken(null);
                          setShowScannerModal(true);
                        }}>
                          {currentLang === 'English' ? 'Change Table' : 'Badilisha Meza'}
                        </button>
                      </div>
                    ) : (
                      <div className="table-unlinked-state">
                        <p className="table-scan-prompt">
                          {currentLang === 'English'
                            ? 'Please scan your table QR code before ordering.'
                            : 'Tafadhali scan QR Code ya meza yako kabla ya kulipa.'}
                        </p>
                        <button className="scan-table-btn" onClick={() => setShowScannerModal(true)}>
                          <i className="fas fa-qrcode"></i> {currentLang === 'English' ? 'Scan Table QR' : 'Scan QR ya Meza'}
                        </button>
                      </div>
                    )}
                  </div>
                )}

                {currentUser ? (
                  <button
                    className="proceed-checkout-btn"
                    onClick={handleCheckout}
                    disabled={isProcessing}
                  >
                    <i className={isProcessing ? "fas fa-spinner fa-spin" : "fas fa-lock"}></i>
                    {isProcessing
                      ? (currentLang === 'English' ? 'Processing...' : 'Inashughulikiwa...')
                      : (currentLang === 'English' ? 'Secure Checkout' : 'Lipa kwa Usalama')}
                  </button>
                ) : (
                  <button
                    className="proceed-checkout-btn"
                    onClick={handleCheckout}
                  >
                    <i className="fas fa-user-circle"></i>
                    {currentLang === 'English' ? 'Login to Order' : 'Ingia Kufanya Oda'}
                  </button>
                )}
              </div>
            </div>

          </div>
        )}
      </div>

      {/* --- SMART PRELOADER & SUCCESS OVERLAY --- */}
      {(isProcessing || orderSuccess) && (
        <div className="cart-checkout-overlay">
          <div className="cart-checkout-modal">
            {orderSuccess ? (
              <div className="checkout-success-state">
                <div className="success-icon-wrapper">
                  <i className="fas fa-check"></i>
                </div>
                <h2>
                  {currentLang === 'English' ? 'Order Placed!'
                    : currentLang === 'French' ? 'Commande Passée!'
                      : 'Oda Imetumwa!'}
                </h2>
                <p>
                  {currentLang === 'English' ? 'Your order has been successfully placed. Sellers have been notified.'
                    : currentLang === 'French' ? 'Votre commande a été passée avec succès. Les vendeurs ont été informés.'
                      : 'Oda yako imetumwa kikamilifu. Wauzaji wataipata mara moja.'}
                </p>
              </div>
            ) : (
              <div className="checkout-processing-state">
                <div className="premium-preloader-container">
                  <div className="premium-pulse-ring"></div>
                  <div className="premium-pulse-ring"></div>
                  <div className="premium-pulse-ring"></div>
                  <div className="premium-preloader-icon">
                    <i className="fas fa-shopping-bag"></i>
                  </div>
                </div>
                <h2>
                  {currentLang === 'English' ? 'Processing Order...'
                    : currentLang === 'French' ? 'Traitement de la commande...'
                      : 'Inatuma Oda Yako...'}
                </h2>
                <p>
                  {currentLang === 'English' ? 'Please wait while we secure your items.'
                    : currentLang === 'French' ? 'Veuillez patienter pendant que nous sécurisons vos articles.'
                      : 'Tafadhali subiri wakati tunathibitisha oda yako.'}
                </p>
              </div>
            )}
          </div>
        </div>
      )}

      {/* --- TABLE CONFIRMATION MODAL OVERLAY --- */}
      {showTableConfirmModal && (
        <div className="cart-checkout-overlay" style={{ zIndex: 9999 }}>
          <div className="cart-checkout-modal p-4" style={{ textAlign: 'center' }}>
            <div className="mb-4">
              <div style={{ width: '64px', height: '64px', borderRadius: '50%', background: '#f0fdf4', color: '#0b9e59', display: 'flex', alignItems: 'center', justifyContent: 'center', margin: '0 auto', fontSize: '28px' }}>
                <i className="fas fa-chair"></i>
              </div>
            </div>
            <h3 className="fw-bold mb-2" style={{ color: '#0f172a', fontSize: '20px' }}>
              {currentLang === 'English' ? 'Confirm Your Table' : 'Thibitisha Meza Yako'}
            </h3>
            <p className="text-muted mb-4" style={{ fontSize: '14.5px', lineHeight: '1.5' }}>
              {currentLang === 'English'
                ? `You previously scanned Table: `
                : `Awali ulikuwa kwenye Meza: `}
              <strong style={{ color: '#0b9e59' }}>{tableToken}</strong>.
              {currentLang === 'English'
                ? ` Are you still seated here?`
                : ` Je, bado unatumia meza hii hii?`}
            </p>
            <div className="d-flex flex-column gap-3">
              <button
                className="proceed-checkout-btn m-0"
                style={{ backgroundColor: '#0b9e59', boxShadow: '0 4px 12px rgba(11, 158, 89, 0.25)' }}
                onClick={() => proceedWithOrder()}
              >
                {currentLang === 'English' ? 'Yes, I am here' : 'Ndiyo, Bado nipo hapa'}
              </button>
              <button
                className="btn text-muted fw-bold p-0 m-0"
                style={{ background: 'none', border: 'none', fontSize: '14px', textDecoration: 'underline' }}
                onClick={() => {
                  setShowTableConfirmModal(false);
                  sessionStorage.removeItem('sf_lounge_table');
                  if (setTableToken) setTableToken(null);
                  setShowScannerModal(true);
                }}
              >
                {currentLang === 'English' ? 'No, I changed tables' : 'Hapana, Nimehama meza (Scan Upya)'}
              </button>
            </div>
          </div>
        </div>
      )}

      {/* --- SCANNER MODAL OVERLAY --- */}
      {showScannerModal && (
        <div className="cart-checkout-overlay" style={{ zIndex: 9999 }}>
          <div className="cart-checkout-modal scanner-modal">
            <div className="scanner-header d-flex justify-content-between align-items-center mb-3">
              <h4 className="m-0 fw-bold">{currentLang === 'English' ? 'Scan Table QR' : 'Scan QR ya Meza'}</h4>
              <button className="btn-close" onClick={() => setShowScannerModal(false)}></button>
            </div>
            <div id="reader" style={{ width: '100%', maxWidth: '400px', margin: '0 auto' }}></div>
            <p className="text-muted text-center small mt-3">
              {currentLang === 'English'
                ? 'Align the QR code on your table within the frame to link it to your order.'
                : 'Elekeza kamera yako kwenye QR Code ya meza yako ili kuunganisha oda yako.'}
            </p>
          </div>
        </div>
      )}

      {/* --- Sticky Mobile Checkout Bar --- */}
      {cartItems.length > 0 && (
        <div className="cart-mobile-sticky-checkout">
          <div className="sticky-totals-block">
            <span className="sticky-totals-label">{translations[currentLang].total}</span>
            <span className="sticky-totals-value">{formatPrice(total)}</span>
          </div>
          {currentUser ? (
            <button
              className="sticky-checkout-action-btn"
              onClick={handleCheckout}
              disabled={isProcessing}
            >
              <i className={isProcessing ? "fas fa-spinner fa-spin" : "fas fa-lock"}></i>
              {isProcessing
                ? (currentLang === 'English' ? 'Processing...' : 'Inashughulikiwa...')
                : (currentLang === 'English' ? 'Checkout' : 'Kamilisha Oda')}
            </button>
          ) : (
            <button
              className="sticky-checkout-action-btn"
              onClick={handleCheckout}
            >
              <i className="fas fa-user-circle"></i>
              {currentLang === 'English' ? 'Login to Order' : 'Ingia Kufanya Oda'}
            </button>
          )}
        </div>
      )}
    </div>
  );
}
