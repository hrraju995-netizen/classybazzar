'use client';

import Link from 'next/link';
import { useEffect, useState } from 'react';
import { FiChevronLeft, FiChevronRight } from 'react-icons/fi';
import { Navigation } from 'swiper/modules';
import { Swiper, SwiperSlide } from 'swiper/react';
import 'swiper/css';
import { getBestSellingProducts } from '@/lib/api/products';
import Button from './Button';
import ProductCard from './ProductCard';
import SectionHeading from './SectionHeading';

const BestSelling = ({ config = {} }) => {
  const [products, setProducts] = useState([]);
  const limit = Math.max(Number(config.limit) || 8, 8);

  useEffect(() => {
    let active = true;
    getBestSellingProducts(limit)
      .then((data) => active && setProducts(data.products || []))
      .catch(() => active && setProducts([]));
    return () => {
      active = false;
    };
  }, [limit]);

  if (!products.length) return null;

  return (
    <section className='w-full py-8 sm:py-10 md:py-16'>
      <div className='container mx-auto px-3 sm:px-4 md:px-0'>
        <SectionHeading
          subHeading={config.eyebrow || 'This Month'}
          heading={config.title || 'Best Selling Products'}
        />

        <div className='flex items-center justify-between border-t border-gray-100 pt-4 mt-1 gap-3'>
          <Button TagName={Link} href='/products?sort=best-selling' className='!py-2 !px-4 md:!py-2.5 md:!px-6 !text-xs sm:!text-sm'>
            View All
          </Button>
          <div className='flex items-center gap-2 shrink-0'>
            <button
              type='button'
              aria-label='Previous best selling'
              className='best-prev w-9 h-9 sm:w-10 sm:h-10 rounded-full flex items-center justify-center cursor-pointer shadow-xs hover:opacity-90 transition'
              style={{ backgroundColor: 'var(--color-button)', color: 'var(--color-button-text)' }}
            >
              <FiChevronLeft size={18} />
            </button>
            <button
              type='button'
              aria-label='Next best selling'
              className='best-next w-9 h-9 sm:w-10 sm:h-10 rounded-full flex items-center justify-center cursor-pointer shadow-xs hover:opacity-90 transition'
              style={{ backgroundColor: 'var(--color-button)', color: 'var(--color-button-text)' }}
            >
              <FiChevronRight size={18} />
            </button>
          </div>
        </div>

        <div className='mt-6 sm:mt-8'>
          <Swiper
            modules={[Navigation]}
            navigation={{ prevEl: '.best-prev', nextEl: '.best-next' }}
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
      </div>
    </section>
  );
};

export default BestSelling;
