import React from 'react';
import './SkeletonLoader.css';

export function SkeletonCard() {
  return (
    <div className="skeleton-card">
      <div className="skeleton-img skeleton-shimmer"></div>
      <div className="skeleton-content">
        <div className="skeleton-text-lg skeleton-shimmer"></div>
        <div className="skeleton-text-sm skeleton-shimmer"></div>
        <div className="skeleton-footer">
          <div className="skeleton-price skeleton-shimmer"></div>
          <div className="skeleton-btn skeleton-shimmer"></div>
        </div>
      </div>
    </div>
  );
}

export function SkeletonGrid({ count = 8 }) {
  return (
    <div className="skeleton-grid-container">
      {Array.from({ length: count }).map((_, idx) => (
        <SkeletonCard key={idx} />
      ))}
    </div>
  );
}
