import React, { useState, useEffect } from 'react';
import { apiService } from '../services/apiService';
import { translations } from '../services/translations';
import './OrderTrackingPage.css';

export default function OrderTrackingPage({ currentLang = "Swahili", onClose, setShowAuthModal }) {
  const [orders, setOrders] = useState([]);
  const [isLoading, setIsLoading] = useState(true);
  const [error, setError] = useState(null);

  useEffect(() => {
    fetchOrders();
  }, []);

  const fetchOrders = async () => {
    setIsLoading(true);
    try {
      const response = await apiService.getMyOrders();
      if (response && response.status === 'success') {
        setOrders(response.data || []);
      }
    } catch (err) {
      console.error("Failed to fetch orders:", err);
      // Handle unauthenticated
      if (err.message && (err.message.includes('Unauthenticated') || err.message.includes('401'))) {
        setError(currentLang === 'English' ? 'Please login to track your orders.' : 'Tafadhali ingia kwenye akaunti yako kuona oda zako.');
        if (setShowAuthModal) setShowAuthModal(true);
      } else {
        setError(currentLang === 'English' ? 'Failed to load orders.' : 'Imeshindwa kupakia oda zako.');
      }
    } finally {
      setIsLoading(false);
    }
  };

  const getStatusColor = (status) => {
    switch (status?.toLowerCase()) {
      case 'completed': return 'status-completed';
      case 'processing': return 'status-processing';
      case 'cancelled': return 'status-cancelled';
      default: return 'status-pending';
    }
  };

  const formatPrice = (value) => {
    return new Intl.NumberFormat('en-TZ', {
      style: 'currency',
      currency: 'TZS',
      minimumFractionDigits: 0
    }).format(value);
  };

  const formatDate = (dateString) => {
    const options = { year: 'numeric', month: 'short', day: 'numeric', hour: '2-digit', minute: '2-digit' };
    return new Date(dateString).toLocaleDateString(currentLang === 'English' ? 'en-US' : 'sw-TZ', options);
  };

  const handleConfirmReceipt = async (orderId) => {
    if (!window.confirm(currentLang === 'English' ? 'Are you sure you have received this order?' : 'Una uhakika umeshapokea oda hii?')) {
      return;
    }
    
    try {
      const response = await apiService.confirmOrderReceipt(orderId);
      if (response && response.status === 'success') {
        // Update local state to reflect confirmation
        setOrders(orders.map(o => o.id === orderId ? { ...o, customer_confirmed_at: response.data.customer_confirmed_at } : o));
        alert(currentLang === 'English' ? 'Receipt confirmed successfully!' : 'Uthibitisho umepokelewa kikamilifu!');
      }
    } catch (err) {
      console.error("Failed to confirm receipt:", err);
      alert(currentLang === 'English' ? 'Failed to confirm receipt.' : 'Imeshindwa kuthibitisha.');
    }
  };

  return (
    <div className="order-tracking-wrapper">
      <div className="tracking-header-bar">
        <div className="tracking-inner">
          <h1 className="tracking-title">{currentLang === 'English' ? 'Track My Orders' : currentLang === 'French' ? 'Suivre mes commandes' : 'Fuatilia Oda Zangu'}</h1>
          <div className="tracking-links">
            <span className="link-home" onClick={onClose}>
              <i className="fas fa-home"></i> {translations[currentLang].home}
            </span>
            <span className="link-separator">&gt;</span>
            <span className="link-current">{currentLang === 'English' ? 'My Orders' : 'Oda Zangu'}</span>
          </div>
        </div>
      </div>

      <div className="tracking-content-container">
        {isLoading ? (
          <div className="tracking-loading">
            <div className="smart-spinner mx-auto"></div>
            <p className="mt-3">{currentLang === 'English' ? 'Loading your orders...' : 'Inapakia oda zako...'}</p>
          </div>
        ) : error ? (
          <div className="tracking-error">
            <i className="fas fa-exclamation-circle error-icon"></i>
            <h2>Oops!</h2>
            <p>{error}</p>
            <button className="back-home-btn mt-4" onClick={onClose}>
              {translations[currentLang].home}
            </button>
          </div>
        ) : orders.length === 0 ? (
          <div className="empty-tracking-state">
            <i className="fas fa-box-open empty-box-icon"></i>
            <h2>{currentLang === 'English' ? 'No orders yet' : 'Huna oda yoyote bado'}</h2>
            <p>
              {currentLang === 'English' 
                ? "Looks like you haven't placed any orders yet. Start shopping to see them here!" 
                : "Inaonekana bado hujatengeneza oda yoyote. Anza manunuzi yako sasa!"}
            </p>
            <button className="continue-shopping-btn" onClick={onClose}>
              {translations[currentLang].startShopping}
            </button>
          </div>
        ) : (
          <div className="orders-list">
            {orders.map(order => (
              <div className="order-card shadow-sm" key={order.id}>
                <div className="order-card-header">
                  <div className="order-meta">
                    <div className="order-number">
                      <i className="fas fa-receipt me-2 text-muted"></i>
                      {order.order_number}
                    </div>
                    <div className="order-date">
                      {formatDate(order.created_at)}
                    </div>
                  </div>
                  <div className="order-badges">
                    <span className={`order-badge ${getStatusColor(order.status)}`}>
                      {order.status?.toUpperCase()}
                    </span>
                    <span className={`order-badge ${order.payment_status === 'paid' ? 'status-completed' : 'status-pending'}`}>
                      {order.payment_status === 'paid' ? 'PAID' : 'UNPAID'}
                    </span>
                  </div>
                </div>

                {/* Visual Tracking Timeline */}
                <div className="order-timeline-wrapper">
                  {order.status?.toLowerCase() === 'cancelled' ? (
                    <div className="timeline-cancelled">
                      <i className="fas fa-times-circle me-2"></i> 
                      {currentLang === 'English' ? 'This order was cancelled.' : 'Oda hii imesitishwa.'}
                    </div>
                  ) : (
                    <div className="timeline-steps">
                      {/* Step 1: Pending */}
                      <div className={`timeline-step ${order.status?.toLowerCase() !== 'cancelled' ? 'active' : ''}`}>
                        <div className="step-icon"><i className="fas fa-clipboard-check"></i></div>
                        <div className="step-label">{currentLang === 'English' ? 'Pending' : 'Inasubiri'}</div>
                      </div>
                      
                      <div className={`timeline-connector ${['processing', 'completed'].includes(order.status?.toLowerCase()) ? 'active' : ''}`}></div>
                      
                      {/* Step 2: Processing */}
                      <div className={`timeline-step ${['processing', 'completed'].includes(order.status?.toLowerCase()) ? 'active' : ''} ${order.status?.toLowerCase() === 'processing' ? 'pulse' : ''}`}>
                        <div className="step-icon"><i className="fas fa-box-open"></i></div>
                        <div className="step-label">{currentLang === 'English' ? 'Processing' : 'Inashughulikiwa'}</div>
                      </div>
                      
                      <div className={`timeline-connector ${order.status?.toLowerCase() === 'completed' ? 'active' : ''}`}></div>
                      
                      {/* Step 3: Completed */}
                      <div className={`timeline-step ${order.status?.toLowerCase() === 'completed' ? 'active' : ''}`}>
                        <div className="step-icon"><i className="fas fa-check-circle"></i></div>
                        <div className="step-label">{currentLang === 'English' ? 'Completed' : 'Imekamilika'}</div>
                      </div>
                    </div>
                  )}

                  {/* Customer Receipt Confirmation Section */}
                  {order.status?.toLowerCase() === 'completed' && (
                    <div className="receipt-confirmation-box mt-4 text-center">
                      {order.customer_confirmed_at ? (
                        <div className="receipt-confirmed-badge">
                          <i className="fas fa-shield-check text-success me-2"></i>
                          {currentLang === 'English' 
                            ? `Received on ${new Date(order.customer_confirmed_at).toLocaleDateString()}` 
                            : `Mteja Amethibitisha Kupokea: ${new Date(order.customer_confirmed_at).toLocaleDateString()}`}
                        </div>
                      ) : (
                        <div className="confirm-receipt-action">
                          <p className="small text-muted mb-2">
                            {currentLang === 'English' ? 'Have you received your items?' : 'Je, umeshapokea mzigo wako?'}
                          </p>
                          <button 
                            className="btn-confirm-receipt"
                            onClick={() => handleConfirmReceipt(order.id)}
                          >
                            <i className="fas fa-hand-holding-box me-2"></i>
                            {currentLang === 'English' ? 'Yes, I received this order' : 'Ndiyo, Nimepokea Oda Hii'}
                          </button>
                        </div>
                      )}
                    </div>
                  )}
                </div>
                
                <div className="order-card-body">
                  <h6 className="items-title">{currentLang === 'English' ? 'Items Ordered:' : 'Bidhaa Ulizoagiza:'}</h6>
                  <div className="order-items-scroll">
                    {order.items?.map(item => (
                      <div className="order-item-row" key={item.id}>
                        <div className="item-details">
                          <span className="item-qty">{item.quantity}x</span>
                          <span className="item-name">{item.product?.name || 'Unknown Product'}</span>
                        </div>
                        <div className="item-price">
                          {formatPrice(item.total_price)}
                        </div>
                      </div>
                    ))}
                  </div>
                </div>

                <div className="order-card-footer">
                  <div className="store-info">
                    <i className="fas fa-store text-muted me-1"></i>
                    {order.business?.name} - {order.branch?.name}
                    <div className="store-contact-btn mt-2" onClick={() => window.open(`https://wa.me/255712345678?text=Hello, I am following up on my order ${order.order_number}`, '_blank')}>
                      <i className="fab fa-whatsapp"></i> {currentLang === 'English' ? 'Contact Support' : 'Wasiliana Nasi'}
                    </div>
                  </div>
                  <div className="order-total-box">
                    <div className="order-total">
                      <span className="total-label">{currentLang === 'English' ? 'Total:' : 'Jumla:'}</span>
                      <span className="total-amount">{formatPrice(order.total_amount)}</span>
                    </div>
                  </div>
                </div>
              </div>
            ))}
          </div>
        )}
      </div>
    </div>
  );
}
