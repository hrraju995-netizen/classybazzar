"use client";

import { Swiper, SwiperSlide } from "swiper/react";
import { Autoplay } from "swiper/modules";
import ProductCard from "./ProductCard";
import "swiper/css";
export default function RelatedProductsSlider({ relatedProducts }) {
  return (
    <div className="w-full relative pt-4">
      <Swiper
        modules={[Autoplay]}
        spaceBetween={10}
        slidesPerView={2}
        observer={true}
        observeParents={true}
        watchOverflow={true}
        autoplay={{
          delay: 2500,
          disableOnInteraction: false,
          pauseOnMouseEnter: true,
        }}
        breakpoints={{
          640: { slidesPerView: 2, spaceBetween: 16 },
          768: { slidesPerView: 3, spaceBetween: 18 },
          1024: { slidesPerView: 4, spaceBetween: 20 },
        }}
        className="mySwiper equal-height-swiper !overflow-visible"
      >
        {relatedProducts.map((product) => (
          <SwiperSlide key={product.id} className="!h-auto flex">
            <div className="pb-4 w-full flex">
              <ProductCard product={product} />
            </div>
          </SwiperSlide>
        ))}
      </Swiper>
    </div>
  );
}