import React, { useState, useEffect } from 'react';
import { apiService } from '../services/apiService';
import './StorefrontEvents.css'; // Inherit the same styling

export default function GlobalEventBadge({ branchId, shopInfo, currentLang, onClick }) {
    const [eventsCount, setEventsCount] = useState(0);

    const isLoungeOrBar = () => {
        if (!shopInfo) return false;
        const category = shopInfo.business?.category?.name || shopInfo.category?.name || "";
        const c = category.toLowerCase();
        return c.includes('lounge') || c.includes('bar') || c.includes('club');
    };

    useEffect(() => {
        if (branchId && isLoungeOrBar()) {
            const fetchEvents = async () => {
                try {
                    const res = await apiService.getBranchEvents(branchId);
                    if (res.status === 'success') {
                        // Only count active events (optional check) or just all returned
                        setEventsCount(res.data.length);
                    }
                } catch (e) {
                    console.error("Failed to fetch events for global badge", e);
                }
            };
            fetchEvents();
        }
    }, [branchId, shopInfo]);

    if (!isLoungeOrBar() || eventsCount === 0) return null;

    const t = (en, sw) => (currentLang === 'English' ? en : sw);

    return (
        <div 
            className="sfe-floating-badge" 
            onClick={onClick}
            style={{ zIndex: 2147483647 }} // Maximum possible z-index
        >
            <div className="sfe-badge-icon">
                <div className="sfe-badge-pulse"></div>
                <i className="fas fa-glass-cheers"></i>
            </div>
            <div className="sfe-badge-info">
                <span className="sfe-badge-title">{t('Live Now', 'Inaendelea Sasa')}</span>
                <span className="sfe-badge-subtitle">{eventsCount} {t('events', 'matukio')}</span>
            </div>
        </div>
    );
}
