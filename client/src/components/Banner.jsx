'use client';

import Link from 'next/link';
import { FiArrowRight, FiChevronLeft, FiChevronRight } from 'react-icons/fi';
import { FaApple } from 'react-icons/fa';
import { Autoplay, Navigation, Pagination } from 'swiper/modules';
import { Swiper, SwiperSlide } from 'swiper/react';
import 'swiper/css';
import 'swiper/css/pagination';
import bannerOne from '../assets/images/banner.jpg';
import bannerTwo from '../assets/images/banner_2.jpg';
import bannerThree from '../assets/images/banner_3.jpg';

const demoSlides = [
  {
    image: bannerOne.src,
    isApple: true,
    eyebrow: 'Iphone X Series',
    title: 'Up to 40% off Voucher',
    description: '',
    buttonLabel: 'Shop Now',
    buttonUrl: '/products?category=mobile-accessories',
  },
  {
    image: bannerTwo.src,
    eyebrow: 'Latest collection',
    title: 'Upgrade your everyday tech',
    description: 'Discover new arrivals and exclusive deals.',
    buttonLabel: 'Shop Now',
    buttonUrl: '/products',
  },
  {
    image: bannerThree.src,
    eyebrow: 'Member offer',
    title: 'Big savings on customer favourites',
    description: 'Limited-time prices across popular categories.',
    buttonLabel: 'Explore Deals',
    buttonUrl: '/products?sort=best-selling',
  },
];

const POSITION_CLASSES = {
  'bottom-left': 'bottom-6 left-5 sm:bottom-10 sm:left-10',
  'bottom-center': 'bottom-6 left-1/2 -translate-x-1/2 sm:bottom-10',
  'bottom-right': 'bottom-6 right-5 sm:bottom-10 sm:right-10',
  'center-left': 'top-1/2 -translate-y-1/2 left-5 sm:left-10',
  'center': 'top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2',
  'center-right': 'top-1/2 -translate-y-1/2 right-5 sm:right-10',
  'top-left': 'top-5 left-5 sm:top-8 sm:left-10',
  'top-center': 'top-5 left-1/2 -translate-x-1/2 sm:top-8',
  'top-right': 'top-5 right-5 sm:top-8 sm:right-10',
};

const Banner = ({ slides = [], autoplay = true, arrows = true, delay = 4500, embedded = false }) => {
  const validSlides = Array.isArray(slides) ? slides.filter((s) => s && s.image) : [];
  const items = validSlides.length > 0 ? validSlides : demoSlides;

  const slider = (
    <div className='group relative min-w-0 overflow-hidden custom-swiper rounded-none sm:rounded-xl shadow-sm w-full'>
      <Swiper
        slidesPerView={1}
        loop={items.length > 1}
        pagination={{ clickable: true }}
        navigation={arrows && items.length > 1 ? { prevEl: '.hero-prev', nextEl: '.hero-next' } : false}
        autoplay={autoplay && items.length > 1 ? { delay, disableOnInteraction: false } : false}
        modules={[Pagination, Autoplay, Navigation]}
        className='h-full'
      >
        {items.map((slide, index) => (
          <SwiperSlide key={`${slide.image}-${index}`}>
            <Slide slide={slide} embedded={embedded} />
          </SwiperSlide>
        ))}
      </Swiper>

      {arrows && items.length > 1 && (
        <>
          <button
            type='button'
            aria-label='Previous slide'
            className='hero-prev absolute left-3 top-1/2 z-20 -translate-y-1/2 flex h-9 w-9 items-center justify-center rounded-full bg-black/40 text-white backdrop-blur-sm opacity-0 transition hover:bg-black/70 group-hover:opacity-100 cursor-pointer'
          >
            <FiChevronLeft size={18} />
          </button>
          <button
            type='button'
            aria-label='Next slide'
            className='hero-next absolute right-3 top-1/2 z-20 -translate-y-1/2 flex h-9 w-9 items-center justify-center rounded-full bg-black/40 text-white backdrop-blur-sm opacity-0 transition hover:bg-black/70 group-hover:opacity-100 cursor-pointer'
          >
            <FiChevronRight size={18} />
          </button>
        </>
      )}
    </div>
  );

  if (embedded) return slider;

  return (
    <section className='w-full px-0 sm:px-4 md:px-0 pt-0 sm:pt-3'>
      <div className='container mx-auto'>{slider}</div>
    </section>
  );
};

const Slide = ({ slide, embedded }) => {
  const bgImage = slide.image || bannerOne.src;
  const heightClass = embedded
    ? 'h-[210px] xs:h-[250px] sm:h-[350px] lg:h-[445px]'
    : 'min-h-[210px] xs:min-h-[250px] sm:min-h-[350px] lg:min-h-[445px]';

  const isReadymade =
    slide.bannerMode === 'readymade' ||
    (!slide.title && !slide.eyebrow && !slide.description && Number(slide.overlayOpacity) === 0);

  // --- Mode 1: Readymade Image Banner (NO text, NO shadow, optional movable button) ---
  if (isReadymade) {
    const showBtn = slide.showButton !== false;
    const pos = slide.buttonPosition || 'bottom-left';
    const isCustomXY = pos === 'custom_xy';
    const btnBg = slide.buttonColor || 'var(--color-button, #eb6e1b)';
    const btnFg = slide.buttonTextColor || 'var(--color-button-text, #ffffff)';

    // If button is turned off, make the entire banner image clickable!
    if (!showBtn) {
      return (
        <Link href={slide.buttonUrl || '/products'} className={`block relative w-full ${heightClass}`}>
          <img
            src={bgImage}
            alt='Promotional Banner'
            className='w-full h-full object-cover block select-none'
          />
        </Link>
      );
    }

    return (
      <div className={`relative w-full ${heightClass}`}>
        <img
          src={bgImage}
          alt='Promotional Banner'
          className='w-full h-full object-cover block select-none'
        />

        <div
          className={`absolute z-10 ${isCustomXY ? '' : POSITION_CLASSES[pos] || POSITION_CLASSES['bottom-left']}`}
          style={
            isCustomXY
              ? {
                  left: `${Math.max(0, Math.min(92, Number(slide.buttonX ?? 8)))}%`,
                  top: `${Math.max(0, Math.min(90, Number(slide.buttonY ?? 78)))}%`,
                }
              : undefined
          }
        >
          <Link
            href={slide.buttonUrl || '/products'}
            style={{ backgroundColor: btnBg, color: btnFg }}
            className='inline-flex items-center gap-2 px-4 py-2 sm:px-6 sm:py-3 rounded-xl font-semibold text-xs sm:text-sm md:text-base shadow-lg hover:scale-105 transition-transform'
          >
            <span>{slide.buttonLabel || 'Shop Now'}</span>
            <FiArrowRight size={16} />
          </Link>
        </div>
      </div>
    );
  }

  // --- Mode 2: Standard Banner (Image + Configurable Shadow Overlay + Headline Text + Buttons) ---
  const isApple =
    slide.isApple ||
    slide.eyebrow?.toLowerCase().includes('iphone') ||
    slide.eyebrow?.toLowerCase().includes('apple');

  const opacityRatio = Math.max(0, Math.min(0.95, Number(slide.overlayOpacity ?? 75) / 100));
  const align = slide.textAlign || 'left';
  const alignClasses =
    align === 'center'
      ? 'items-center text-center mx-auto'
      : align === 'right'
      ? 'items-end text-right ml-auto'
      : 'items-start text-left';

  return (
    <div
      className={`relative w-full bg-cover bg-center flex items-center ${heightClass}`}
      style={{ backgroundImage: `url(${bgImage})` }}
    >
      {opacityRatio > 0 && (
        <div
          className='absolute inset-0'
          style={{
            background: `linear-gradient(90deg, rgba(0,0,0,${opacityRatio}) 0%, rgba(0,0,0,${(
              opacityRatio * 0.65
            ).toFixed(2)}) 50%, rgba(0,0,0,${(opacityRatio * 0.15).toFixed(2)}) 100%)`,
          }}
        />
      )}

      <div
        className={`relative z-10 flex flex-col justify-center px-4 sm:px-12 lg:px-14 py-5 sm:py-12 text-white w-full max-w-xl ${alignClasses}`}
      >
        {slide.eyebrow && (
          <div
            className='flex items-center gap-1.5 sm:gap-2 mb-2 sm:mb-3 text-[11px] sm:text-sm font-medium tracking-wide'
            style={{ color: slide.eyebrowColor || 'rgba(255,255,255,0.9)' }}
          >
            {isApple && <FaApple size={18} className='shrink-0' />}
            <span>{slide.eyebrow}</span>
          </div>
        )}

        {slide.title && (
          <h1
            className='text-xl sm:text-3xl lg:text-[44px] leading-tight font-bold tracking-tight max-w-md'
            style={{ color: slide.titleColor || '#ffffff' }}
          >
            {slide.title}
          </h1>
        )}

        {slide.description && (
          <p className='mt-2 sm:mt-3 text-[11px] sm:text-sm text-white/85 max-w-sm line-clamp-2'>
            {slide.description}
          </p>
        )}

        <div className='mt-3.5 sm:mt-5 flex flex-wrap items-center gap-3'>
          {slide.buttonColor ? (
            <Link
              href={slide.buttonUrl || '/products'}
              style={{
                backgroundColor: slide.buttonColor,
                color: slide.buttonTextColor || '#ffffff',
              }}
              className='inline-flex items-center gap-2 px-5 py-2.5 rounded-lg font-semibold text-xs sm:text-sm shadow-md hover:opacity-90 transition'
            >
              <span>{slide.buttonLabel || 'Shop Now'}</span>
              <FiArrowRight size={15} />
            </Link>
          ) : (
            <Link
              href={slide.buttonUrl || '/products'}
              className='inline-flex items-center gap-1.5 sm:gap-2 text-white font-medium group transition-colors'
            >
              <span className='border-b-2 border-white pb-0.5 group-hover:border-orange-400 group-hover:text-orange-400 text-xs sm:text-base'>
                {slide.buttonLabel || 'Shop Now'}
              </span>
              <FiArrowRight size={15} className='group-hover:translate-x-1 transition-transform' />
            </Link>
          )}

          {slide.secondaryButtonLabel && (
            <Link
              href={slide.secondaryButtonUrl || '/products'}
              className='inline-flex items-center gap-1.5 px-4 py-2 rounded-lg border border-white/70 text-white text-xs sm:text-sm font-medium hover:bg-white hover:text-black transition'
            >
              {slide.secondaryButtonLabel}
            </Link>
          )}
        </div>
      </div>
    </div>
  );
};

export default Banner;
