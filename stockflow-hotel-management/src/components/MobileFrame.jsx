import React from 'react';

export default function MobileFrame({ children, isDark = false }) {
  return (
    <div className={`app-viewport ${isDark ? 'dark-theme' : ''}`}>
      <div className="app-screen-body">
        {children}
      </div>
    </div>
  );
}
