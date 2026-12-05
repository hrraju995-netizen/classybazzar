'use client';

import { useState } from 'react';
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
  'bottom-left': 'bottom-5 left-3 sm:bottom-9 sm:left-10',
  'bottom-center': 'bottom-5 left-1/2 -translate-x-1/2 sm:bottom-9',
  'bottom-right': 'bottom-5 right-3 sm:bottom-9 sm:right-10',
  'center-left': 'top-1/2 -translate-y-1/2 left-3 sm:left-10',
  'center': 'top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2',
  'center-right': 'top-1/2 -translate-y-1/2 right-3 sm:right-10',
  'top-left': 'top-3 left-3 sm:top-8 sm:left-10',
  'top-center': 'top-3 left-1/2 -translate-x-1/2 sm:top-8',
  'top-right': 'top-3 right-3 sm:top-8 sm:right-10',
};

const Banner = ({ slides = [], autoplay = true, arrows = true, delay = 4500, embedded = false }) => {
  const [swiperInstance, setSwiperInstance] = useState(null);
  const validSlides = Array.isArray(slides) ? slides.filter((s) => s && s.image) : [];
  const items = validSlides.length > 0 ? validSlides : demoSlides;

  const handleImageLoad = () => {
    if (swiperInstance && !swiperInstance.destroyed) {
      swiperInstance.updateAutoHeight(150);
    }
  };

  const slider = (
    <div className='group relative min-w-0 overflow-hidden custom-swiper rounded-none sm:rounded-xl shadow-xs w-full bg-neutral-950'>
      <Swiper
        onSwiper={setSwiperInstance}
        slidesPerView={1}
        autoHeight={true}
        observer={true}
        observeParents={true}
        loop={items.length > 1}
        pagination={{ clickable: true }}
        navigation={arrows && items.length > 1 ? { prevEl: '.hero-prev', nextEl: '.hero-next' } : false}
        autoplay={autoplay && items.length > 1 ? { delay, disableOnInteraction: false } : false}
        modules={[Pagination, Autoplay, Navigation]}
        className='w-full'
      >
        {items.map((slide, index) => (
          <SwiperSlide key={`${slide.image}-${index}`}>
            <Slide slide={slide} embedded={embedded} onImageLoad={handleImageLoad} />
          </SwiperSlide>
        ))}
      </Swiper>

      {arrows && items.length > 1 && (
        <>
          <button
            type='button'
            aria-label='Previous slide'
            className='hero-prev absolute left-2 sm:left-3 top-1/2 z-20 -translate-y-1/2 flex h-7 w-7 sm:h-9 sm:w-9 items-center justify-center rounded-full bg-black/45 text-white backdrop-blur-xs opacity-80 sm:opacity-0 transition hover:bg-black/75 sm:group-hover:opacity-100 cursor-pointer'
          >
            <FiChevronLeft size={16} />
          </button>
          <button
            type='button'
            aria-label='Next slide'
            className='hero-next absolute right-2 sm:right-3 top-1/2 z-20 -translate-y-1/2 flex h-7 w-7 sm:h-9 sm:w-9 items-center justify-center rounded-full bg-black/45 text-white backdrop-blur-xs opacity-80 sm:opacity-0 transition hover:bg-black/75 sm:group-hover:opacity-100 cursor-pointer'
          >
            <FiChevronRight size={16} />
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

const ResponsiveBannerPicture = ({ desktopSrc, mobileSrc, alt, className, onLoad }) => (
  <picture className='block w-full'>
    {mobileSrc && <source media='(max-width: 639px)' srcSet={mobileSrc} />}
    <img
      src={desktopSrc}
      alt={alt}
      onLoad={onLoad}
      className={className}
    />
  </picture>
);

const Slide = ({ slide, embedded, onImageLoad }) => {
  const bgImage = slide.image || bannerOne.src;
  const mobileImage = slide.mobileImage || null;
  const useCoverMode = slide.imageFit === 'cover';
  const coverHeightClass = embedded
    ? 'h-[200px] xs:h-[230px] sm:h-[340px] lg:h-[430px]'
    : 'h-[200px] xs:h-[230px] sm:h-[350px] lg:h-[445px]';

  const isReadymade =
    slide.bannerMode === 'readymade' ||
    (!slide.title && !slide.eyebrow && !slide.description && Number(slide.overlayOpacity) === 0);

  // --- Mode 1: Readymade Image Banner (Full responsive natural aspect ratio — zero cropping!) ---
  if (isReadymade) {
    const showBtn = slide.showButton !== false;
    const pos = slide.buttonPosition || 'bottom-left';
    const isCustomXY = pos === 'custom_xy';
    const btnBg = slide.buttonColor || 'var(--color-button, #eb6e1b)';
    const btnFg = slide.buttonTextColor || 'var(--color-button-text, #ffffff)';
    const imgClasses = useCoverMode
      ? `w-full ${coverHeightClass} object-cover block select-none`
      : 'w-full h-auto block select-none';

    if (!showBtn) {
      return (
        <Link href={slide.buttonUrl || '/products'} className='block relative w-full'>
          <ResponsiveBannerPicture
            desktopSrc={bgImage}
            mobileSrc={mobileImage}
            alt={slide.buttonLabel || 'Promotional Banner'}
            onLoad={onImageLoad}
            className={imgClasses}
          />
        </Link>
      );
    }

    return (
      <div className='relative w-full'>
        <ResponsiveBannerPicture
          desktopSrc={bgImage}
          mobileSrc={mobileImage}
          alt={slide.buttonLabel || 'Promotional Banner'}
          onLoad={onImageLoad}
          className={imgClasses}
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
            className='inline-flex items-center gap-1.5 sm:gap-2 px-3 py-1.5 sm:px-5 sm:py-2.5 md:px-6 md:py-3 rounded-lg sm:rounded-xl font-semibold text-[11px] sm:text-sm md:text-base shadow-lg hover:scale-105 transition-transform whitespace-nowrap'
          >
            <span>{slide.buttonLabel || 'Shop Now'}</span>
            <FiArrowRight className='w-3.5 h-3.5 sm:w-4 sm:h-4' />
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

  const standardImgClasses = useCoverMode
    ? `w-full ${coverHeightClass} object-cover block select-none`
    : 'w-full h-auto min-h-[175px] xs:min-h-[195px] sm:min-h-[280px] lg:min-h-[360px] max-h-[500px] object-cover block select-none';

  return (
    <div className='relative w-full overflow-hidden'>
      <ResponsiveBannerPicture
        desktopSrc={bgImage}
        mobileSrc={mobileImage}
        alt={slide.title || 'Promotional Banner'}
        onLoad={onImageLoad}
        className={standardImgClasses}
      />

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

      <div className='absolute inset-0 z-10 flex items-center'>
        <div
          className={`flex flex-col justify-center px-4 sm:px-10 lg:px-14 py-4 sm:py-10 text-white w-full max-w-xl ${alignClasses}`}
        >
          {slide.eyebrow && (
            <div
              className='flex items-center gap-1.5 sm:gap-2 mb-1 sm:mb-2.5 text-[10px] xs:text-[11px] sm:text-sm font-medium tracking-wide'
              style={{ color: slide.eyebrowColor || 'rgba(255,255,255,0.9)' }}
            >
              {isApple && <FaApple size={16} className='shrink-0' />}
              <span>{slide.eyebrow}</span>
            </div>
          )}

          {slide.title && (
            <h2
              className='text-base xs:text-lg sm:text-3xl lg:text-[42px] leading-snug sm:leading-tight font-bold tracking-tight max-w-md line-clamp-2'
              style={{ color: slide.titleColor || '#ffffff' }}
            >
              {slide.title}
            </h2>
          )}

          {slide.description && (
            <p className='mt-1 sm:mt-2.5 text-[10px] sm:text-sm text-white/85 max-w-sm line-clamp-2 hidden xs:block'>
              {slide.description}
            </p>
          )}

          <div className='mt-2.5 sm:mt-5 flex flex-wrap items-center gap-2.5 sm:gap-3'>
            {slide.buttonColor ? (
              <Link
                href={slide.buttonUrl || '/products'}
                style={{
                  backgroundColor: slide.buttonColor,
                  color: slide.buttonTextColor || '#ffffff',
                }}
                className='inline-flex items-center gap-1.5 sm:gap-2 px-3.5 py-1.5 sm:px-5 sm:py-2.5 rounded-lg font-semibold text-[11px] sm:text-sm shadow-md hover:opacity-90 transition'
              >
                <span>{slide.buttonLabel || 'Shop Now'}</span>
                <FiArrowRight size={14} />
              </Link>
            ) : (
              <Link
                href={slide.buttonUrl || '/products'}
                className='inline-flex items-center gap-1.5 sm:gap-2 text-white font-medium group transition-colors'
              >
                <span className='border-b-2 border-white pb-0.5 group-hover:border-orange-400 group-hover:text-orange-400 text-xs sm:text-base'>
                  {slide.buttonLabel || 'Shop Now'}
                </span>
                <FiArrowRight size={14} className='group-hover:translate-x-1 transition-transform' />
              </Link>
            )}

            {slide.secondaryButtonLabel && (
              <Link
                href={slide.secondaryButtonUrl || '/products'}
                className='inline-flex items-center gap-1.5 px-3 py-1.5 sm:px-4 sm:py-2 rounded-lg border border-white/70 text-white text-[11px] sm:text-sm font-medium hover:bg-white hover:text-black transition'
              >
                {slide.secondaryButtonLabel}
              </Link>
            )}
          </div>
        </div>
      </div>
    </div>
  );
};

export default Banner;
