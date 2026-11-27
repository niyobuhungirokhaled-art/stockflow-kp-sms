import React, { useState, useEffect } from 'react';
import { translations } from '../services/translations';
import './HeroSlider.css';
import salonChairPremiumImg from '../assets/salon_chair_premium.png';
import beautyProductsSetImg from '../assets/beauty_products_set.png';
import spaTreatmentComfortImg from '../assets/spa_treatment_comfort.png';
import shoesImg from '../assets/shoes.png';
import foodCakeAssortmentImg from '../assets/food_cake_assortment.png';

export default function HeroSlider({ currentLang = "Swahili" }) {
  const [currentSlide, setCurrentSlide] = useState(0);

  const slides = [
    {
      title: translations[currentLang].heroTitle1,
      buttonText: translations[currentLang].heroBtnShop,
      buttonText2: translations[currentLang].heroBtnBook,
      image: salonChairPremiumImg,
      bgColor: "#d5ebd9", // Premium pastel green
    },
    {
      title: translations[currentLang].heroTitle2,
      buttonText: translations[currentLang].heroBtnShop,
      buttonText2: translations[currentLang].heroBtnBook,
      image: beautyProductsSetImg,
      bgColor: "#eef6eb", // Soft light cream green
    },
    {
      title: translations[currentLang].heroTitle3,
      buttonText: translations[currentLang].heroBtnShop,
      buttonText2: translations[currentLang].heroBtnBook,
      image: spaTreatmentComfortImg,
      bgColor: "#e2f2e5", // Elegant sage green
    },
    {
      title: translations[currentLang].heroTitle4,
      buttonText: translations[currentLang].heroBtnShop,
      buttonText2: translations[currentLang].heroBtnBook,
      image: shoesImg,
      bgColor: "#e8f0e6", // Light subtle green
    },
    {
      title: translations[currentLang].heroTitle5,
      buttonText: translations[currentLang].heroBtnShop,
      buttonText2: translations[currentLang].heroBtnBook,
      image: foodCakeAssortmentImg,
      bgColor: "#fff4e6", // Soft peach/bakery warm color
    }
  ];

  const nextSlide = () => {
    setCurrentSlide((prev) => (prev === slides.length - 1 ? 0 : prev + 1));
  };

  const prevSlide = () => {
    setCurrentSlide((prev) => (prev === 0 ? slides.length - 1 : prev - 1));
  };

  // Autoplay carousel slides every 7 seconds
  useEffect(() => {
    const timer = setInterval(nextSlide, 7000);
    return () => clearInterval(timer);
  }, []);

  return (
    <section className="hero-slider-section">
      <div 
        className="hero-slider-container"
        style={{ backgroundColor: slides[currentSlide].bgColor }}
      >
        {/* Background Outline Decorative Illustration Pattern */}
        <div className="bg-veg-decorations">
          <svg width="100%" height="100%" className="decorations-svg" xmlns="http://www.w3.org/2000/svg">
            {/* Outline carrots, leaves, and vegetables */}
            <path d="M100 80 Q 120 40, 150 90 T 200 70" fill="none" stroke="rgba(11, 158, 89, 0.05)" strokeWidth="3" />
            <circle cx="80" cy="150" r="12" fill="none" stroke="rgba(11, 158, 89, 0.04)" strokeWidth="2" />
            <path d="M850 120 Q 890 80, 920 150" fill="none" stroke="rgba(11, 158, 89, 0.05)" strokeWidth="3" />
            <path d="M150 250 A 40 40 0 0 1 230 250" fill="none" stroke="rgba(11, 158, 89, 0.04)" strokeWidth="2" />
          </svg>
        </div>

        {/* Left Navigation Arrow */}
        <button 
          className="slider-arrow arrow-left" 
          onClick={prevSlide} 
          type="button" 
          aria-label="Previous Slide"
        >
          <i className="fas fa-chevron-left"></i>
        </button>

        {/* Slide Content Grid Layout */}
        <div className="slide-content-wrapper flex-align-center">
          <div className="slide-text-side">
            <h1 className="slide-title animate-fade-in-up" key={`title-${currentSlide}`}>
              {slides[currentSlide].title}
            </h1>
            <div className="slide-buttons-group animate-fade-in-up" key={`btn-grp-${currentSlide}`}>
              <button className="slide-cta-btn" type="button">
                {slides[currentSlide].buttonText} <i className="fas fa-shopping-cart cart-icon"></i>
              </button>
              <button className="slide-cta-btn-outline" type="button">
                {slides[currentSlide].buttonText2} <i className="far fa-calendar-check cart-icon"></i>
              </button>
            </div>
          </div>

          <div className="slide-image-side animate-scale-fade" key={`img-${currentSlide}`}>
            <div className="image-backdrop-glow"></div>
            <img 
              src={slides[currentSlide].image} 
              alt="Fresh Organic Groceries" 
              className="slide-main-image" 
            />
          </div>
        </div>

        {/* Right Navigation Arrow */}
        <button 
          className="slider-arrow arrow-right" 
          onClick={nextSlide} 
          type="button" 
          aria-label="Next Slide"
        >
          <i className="fas fa-chevron-right"></i>
        </button>

        {/* Curved Scroll Down Notch Centered at the Bottom */}
        <div className="bottom-scroll-notch">
          <svg viewBox="0 0 100 30" preserveAspectRatio="none" className="notch-svg">
            <path 
              d="M0 0 Q 30 0, 38 12 A 15 15 0 0 0 62 12 Q 70 0, 100 0 Z" 
              fill={slides[currentSlide].bgColor}
              className="transition-fill"
            ></path>
          </svg>
          <button className="scroll-down-circle" type="button" aria-label="Scroll Down">
            <div className="dashed-arrow-wrapper">
              <span className="dashed-line"></span>
              <i className="fas fa-chevron-down arrow-tip"></i>
            </div>
          </button>
        </div>
      </div>
    </section>
  );
}
