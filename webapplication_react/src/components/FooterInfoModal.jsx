import React, { useState } from 'react';
import './FooterInfoModal.css';

export default function FooterInfoModal({ topic, onClose }) {
  const [formData, setFormData] = useState({ name: '', email: '', message: '' });
  const [formSubmitted, setFormSubmitted] = useState(false);
  const [trackingId, setTrackingId] = useState('');
  const [trackingResult, setTrackingResult] = useState('');

  const handleFormSubmit = (e) => {
    e.preventDefault();
    setFormSubmitted(true);
    setTimeout(() => {
      alert(`Asante ${formData.name}! Ujumbe wako umepokelewa kwa usalama. 🍃`);
      onClose();
    }, 1500);
  };

  const handleTrackingSubmit = (e) => {
    e.preventDefault();
    if (!trackingId.trim()) return;
    setTrackingResult(`Ona: Agizo lako ${trackingId} liko njiani! Dereva wa pikipiki yuko Posta, Dar es Salaam na atafika baada ya dakika 20. 🛵`);
  };

  // Helper to render dynamic content based on selected link
  const renderTopicContent = () => {
    switch (topic) {
      case 'About':
        return (
          <div className="info-tab-pane">
            <h2 className="info-pane-title">Kuhusu StockFlow KP</h2>
            <p className="info-paragraph">
              StockFlow KP ni mfumo thabiti na wa kisasa wa kusimamia bidhaa (inventory) na mauzo ya rejareja (retail business) nchini Tanzania. Lengo letu kuu ni kuwawezesha wauzaji wadogo na wa kati kusimamia maduka yao kwa kutumia teknolojia ya hali ya juu.
            </p>
            <p className="info-paragraph">
              Kupitia toleo letu la wavuti (v2 Web App), wateja wanaweza kuagiza bidhaa za aina mbalimbali kama vifaa vya umeme (electronics), mavazi ya kisasa (fashion), bidhaa za nyumbani (home essentials), vinywaji, pamoja na bidhaa safi za shambani kutoka kwa wauzaji wetu waaminifu kwa urahisi na usalama mkubwa.
            </p>
            <div className="highlights-grid">
              <div className="highlight-item">
                <i className="fas fa-sync hl-icon"></i>
                <strong>Laravel Live Sync</strong>
                <span>Bidhaa zinasawazishwa kutoka stoo</span>
              </div>
              <div className="highlight-item">
                <i className="fas fa-shipping-fast hl-icon"></i>
                <strong>Express Shipping</strong>
                <span>Uwasilishaji wa haraka Tanzania</span>
              </div>
            </div>
          </div>
        );

      case 'Contact':
        return (
          <div className="info-tab-pane">
            <h2 className="info-pane-title">Wasiliana Nasi (Contact Support)</h2>
            <p className="info-paragraph-sub">
              Una maswali au maoni kuhusu bidhaa zetu au mfumo wa StockFlow? Jaza fomu hii na timu yetu ya huduma kwa wateja itakujibu mara moja.
            </p>
            {formSubmitted ? (
              <div className="success-form-alert">
                <i className="fas fa-check-circle success-check"></i>
                <strong>Tuma imekamilika!</strong>
                <span>Tunashughulikia ombi lako sasa hivi...</span>
              </div>
            ) : (
              <form onSubmit={handleFormSubmit} className="support-contact-form">
                <div className="form-group-row">
                  <div className="form-input-box">
                    <label>Jina Lako *</label>
                    <input 
                      type="text" 
                      placeholder="Mfano: Peter Swai" 
                      value={formData.name}
                      onChange={(e) => setFormData({...formData, name: e.target.value})}
                      required 
                    />
                  </div>
                  <div className="form-input-box">
                    <label>Barua Pepe *</label>
                    <input 
                      type="email" 
                      placeholder="peter@example.com" 
                      value={formData.email}
                      onChange={(e) => setFormData({...formData, email: e.target.value})}
                      required 
                    />
                  </div>
                </div>
                <div className="form-input-box text-area-box">
                  <label>Ujumbe Wako *</label>
                  <textarea 
                    rows="4" 
                    placeholder="Andika ujumbe wako hapa..." 
                    value={formData.message}
                    onChange={(e) => setFormData({...formData, message: e.target.value})}
                    required
                  ></textarea>
                </div>
                <button type="submit" className="form-submit-btn">Tuma Ujumbe</button>
              </form>
            )}
          </div>
        );

      case 'Delivery':
        return (
          <div className="info-tab-pane">
            <h2 className="info-pane-title">Express Shipping & Delivery Info</h2>
            <p className="info-paragraph">
              Tunasafirisha bidhaa zetu zote kwa ufanisi mkubwa maeneo ya Dar es Salaam, Arusha, na Mwanza. Tunatumia washirika wetu thabiti wa usafirishaji wa haraka kuhakikisha vifaa vyako na bidhaa zako zingine zinafika zikiwa salama na kwa wakati.
            </p>
            <table className="delivery-rates-table">
              <thead>
                <tr>
                  <th>Eneo (Zone)</th>
                  <th>Muda (Duration)</th>
                  <th>Gharama (Fee)</th>
                </tr>
              </thead>
              <tbody>
                <tr>
                  <td>Dar es Salaam ya Kati (Posta, Sinza, Masaki)</td>
                  <td>Dakika 30 - 45</td>
                  <td>Bure ($100+) / $2.00</td>
                </tr>
                <tr>
                  <td>Dar ya Nje (Mbezi, Kigamboni, Tabata)</td>
                  <td>Masaa 1 - 2</td>
                  <td>$3.50</td>
                </tr>
                <tr>
                  <td>Mwanza & Arusha Mjini</td>
                  <td>Siku Inayofuata</td>
                  <td>$5.00</td>
                </tr>
              </tbody>
            </table>
          </div>
        );

      case 'Tracking':
        return (
          <div className="info-tab-pane">
            <h2 className="info-pane-title">Fuatilia Agizo Lako (Order Tracking)</h2>
            <p className="info-paragraph">
              Weka namba yako ya risiti au kitambulisho cha agizo (Order ID) ulichotumiwa kwenye SMS/Barua Pepe kufuatilia lilipo kwa sasa.
            </p>
            <form onSubmit={handleTrackingSubmit} className="tracking-form-box">
              <input 
                type="text" 
                placeholder="Mfano: SF-98472-TZ" 
                value={trackingId}
                onChange={(e) => setTrackingId(e.target.value)}
                className="tracking-input-field"
                required
              />
              <button type="submit" className="tracking-btn">Fuatilia</button>
            </form>
            {trackingResult && (
              <div className="tracking-result-card">
                <i className="fas fa-motorcycle tracking-moto-icon"></i>
                <p>{trackingResult}</p>
              </div>
            )}
          </div>
        );

      case 'FAQ':
        return (
          <div className="info-tab-pane">
            <h2 className="info-pane-title">Help & FAQs (Maswali ya Mara kwa Mara)</h2>
            <div className="faq-list-wrapper">
              <div className="faq-item">
                <strong className="faq-question">Q: Bidhaa hizi zinatoka wapi?</strong>
                <p className="faq-answer">A: Bidhaa zote zinasawazishwa (synced) moja kwa moja kutoka kwenye stoo za wafanyabiashara wetu nchini Tanzania kwa kutumia mfumo wa StockFlow KP Laravel database. Hii inakuhakikishia kupata bidhaa halisi.</p>
              </div>
              <div className="faq-item">
                <strong className="faq-question">Q: Njia gani za malipo zinakubalika?</strong>
                <p className="faq-answer">A: Tunapokea malipo ya M-Pesa, Tigo Pesa, Airtel Money, Kadi za Benki (Visa/Mastercard) na pia unaweza kulipa taslimu wakati bidhaa inapofikishwa (Cash on Delivery).</p>
              </div>
              <div className="faq-item">
                <strong className="faq-question">Q: Ninawezaje kughairi agizo langu?</strong>
                <p className="faq-answer">A: Unaweza kughairi agizo lako ndani ya dakika 15 baada ya kuliweka kwa kupiga simu huduma kwa wateja au kubonyeza kitufe cha WhatsApp.</p>
              </div>
            </div>
          </div>
        );

      case 'Returns':
        return (
          <div className="info-tab-pane">
            <h2 className="info-pane-title">Returns & Refunds Policy</h2>
            <p className="info-paragraph">
              Sisi katika StockFlow tunajivunia ubora wa bidhaa zilizoorodheshwa na wauzaji wetu. Hata hivyo, ikiwa haujaridhika na ubora wa bidhaa yoyote uliyopokea, tafadhali fuata utaratibu huu:
            </p>
            <ul className="returns-steps-list">
              <li><strong>Ripoti Ndani ya Masaa 24:</strong> Chukua picha ya bidhaa na ututumie kupitia WhatsApp yetu.</li>
              <li><strong>Rudisha Bure:</strong> Tutamuma dereva wetu kuchukua bidhaa hiyo bila gharama yoyote ya ziada.</li>
              <li><strong>Urejesho wa Fedha (Refund):</strong> Utarejeshewa 100% ya fedha zako au utatumiwa bidhaa mpya mbadala mara moja.</li>
            </ul>
          </div>
        );

      case 'Payments':
        return (
          <div className="info-tab-pane">
            <h2 className="info-pane-title">Payment Methods (Njia za Malipo)</h2>
            <p className="info-paragraph">
              Tunahakikisha mchakato salama wa malipo kwa kutumia mifumo iliyosimbwa (encrypted gateways). Unaweza kulipia bidhaa zako kwa njia zifuatazo:
            </p>
            <div className="payments-logos-grid">
              <div className="pay-logo-card"><i className="fab fa-cc-visa lg-pay"></i><span>Visa Card</span></div>
              <div className="pay-logo-card"><i className="fab fa-cc-mastercard lg-pay"></i><span>Mastercard</span></div>
              <div className="pay-logo-card"><i className="fas fa-mobile-alt lg-pay"></i><span>Mobile Money</span></div>
              <div className="pay-logo-card"><i className="fab fa-google-pay lg-pay"></i><span>Google Pay</span></div>
            </div>
            <p className="payment-security-note">
              <i className="fas fa-lock security-lock-icon"></i> Usalama Wako Ndio Kipaumbele Chetu. Taarifa za kadi yako hazihifadhiwi kabisa kwenye seva zetu.
            </p>
          </div>
        );

      default:
        return <p>Kurasa haipatikani kwa sasa.</p>;
    }
  };

  return (
    <div className="info-modal-overlay" onClick={onClose}>
      <div className="info-modal-box" onClick={(e) => e.stopPropagation()}>
        
        {/* Close Button */}
        <button className="info-close-trigger" onClick={onClose} aria-label="Close modal">
          &times;
        </button>

        {/* Modal content body */}
        <div className="info-modal-body">
          {renderTopicContent()}
        </div>

      </div>
    </div>
  );
}
