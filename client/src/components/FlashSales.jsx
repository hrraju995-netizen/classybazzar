'use client';

import Link from 'next/link';
import { useEffect, useMemo, useState } from 'react';
import { FiChevronLeft, FiChevronRight } from 'react-icons/fi';
import { Navigation } from 'swiper/modules';
import { Swiper, SwiperSlide } from 'swiper/react';
import 'swiper/css';
import { getFlashSaleProducts } from '@/lib/api/products';
import Button from './Button';
import ProductCard from './ProductCard';
import SectionHeading from './SectionHeading';

const FlashSales = ({ config = {}, startsAt = null, endsAt = null }) => {
  const [products, setProducts] = useState([]);
  const limit = Number(config.limit) || 8;

  useEffect(() => {
    let active = true;
    getFlashSaleProducts(limit)
      .then((data) => active && setProducts(data.products || []))
      .catch(() => active && setProducts([]));
    return () => {
      active = false;
    };
  }, [limit]);

  // Resolve end timestamp: prefer global Flash Sale schedule set by admin; otherwise fallback to product-level flashSaleEndsAt
  const resolvedEndsAt = useMemo(() => {
    if (endsAt) return endsAt;
    const productDates = products
      .map((p) => p?.flashSaleEndsAt)
      .filter(Boolean)
      .map((d) => new Date(d).getTime())
      .filter((ms) => Number.isFinite(ms) && ms > Date.now());
    if (productDates.length > 0) {
      return new Date(Math.max(...productDates)).toISOString();
    }
    return null;
  }, [endsAt, products]);

  // If admin set a global Flash Sale End Date/Time and it has already passed, hide expired campaign
  if (endsAt && new Date(endsAt).getTime() <= Date.now()) {
    return null;
  }

  if (!products.length) return null;

  return (
    <section className='w-full pt-4 sm:pt-5 md:pt-6 pb-8 md:pb-12'>
      <div className='container mx-auto px-3 sm:px-4 md:px-0 border-b pb-8 md:pb-10'>
        <SectionHeading
          subHeading={config.eyebrow || 'Today'}
          heading={config.title || 'Flash Sales'}
          countDown={Boolean(startsAt || resolvedEndsAt)}
          startsAt={startsAt}
          endsAt={resolvedEndsAt}
          navigationButtons={
            <div className='flex gap-2'>
              <Circle className='flash-prev' icon={<FiChevronLeft />} />
              <Circle className='flash-next' icon={<FiChevronRight />} />
            </div>
          }
        />
        <div className='mt-6 sm:mt-8'>
          <Swiper
            modules={[Navigation]}
            navigation={{ prevEl: '.flash-prev', nextEl: '.flash-next' }}
            spaceBetween={10}
            breakpoints={{
              320: { slidesPerView: 2, spaceBetween: 10 },
              640: { slidesPerView: 2, spaceBetween: 16 },
              768: { slidesPerView: 3, spaceBetween: 18 },
              1024: { slidesPerView: 4, spaceBetween: 20 },
            }}
            className='equal-height-swiper'
          >
            {products.slice(0, limit).map((product) => (
              <SwiperSlide key={product.id} className='!h-auto flex'>
                <ProductCard product={product} />
              </SwiperSlide>
            ))}
          </Swiper>
        </div>
        <div className='text-center mt-8'>
          <Button TagName={Link} href='/products'>
            View All Products
          </Button>
        </div>
      </div>
    </section>
  );
};

const Circle = ({ className, icon }) => (
  <button
    className={`${className} w-10 h-10 rounded-full flex items-center justify-center cursor-pointer transition`}
    style={{ backgroundColor: 'var(--color-button)', color: 'var(--color-button-text)' }}
  >
    {icon}
  </button>
);

export default FlashSales;
