'use client';

import React, { useState, useEffect, useMemo } from "react";
import Image from "next/image";
import Link from "next/link";
import AddToCartButton from "./AddToCartButton";
import BuyNowButton from "./BuyNowButton";
import { IoEyeOutline } from "react-icons/io5";
import WishListButton from "./WishListButton";

export default function ProductCard({ product }) {
  const allImages = useMemo(() => {
    const list = [product?.thumbnail, ...(Array.isArray(product?.images) ? product.images : [])].filter(Boolean);
    return [...new Set(list)];
  }, [product?.thumbnail, product?.images]);

  const [activeIndex, setActiveIndex] = useState(0);
  const [isHovered, setIsHovered] = useState(false);
  const [isMobileOrTouch, setIsMobileOrTouch] = useState(false);
  const [touchStartX, setTouchStartX] = useState(null);

  useEffect(() => {
    if (typeof window === "undefined") return;
    const mq = window.matchMedia("(max-width: 767px), (hover: none)");
    const update = () => setIsMobileOrTouch(mq.matches);
    update();
    if (mq.addEventListener) {
      mq.addEventListener("change", update);
      return () => mq.removeEventListener("change", update);
    }
  }, []);

  useEffect(() => {
    if (allImages.length <= 1) {
      setActiveIndex(0);
      return;
    }

    // Mobile / touch version: auto-slide continuously without needing hover (#21)
    if (isMobileOrTouch) {
      const mobileTimer = setInterval(() => {
        setActiveIndex((prev) => (prev + 1) % allImages.length);
      }, 2200);
      return () => clearInterval(mobileTimer);
    }

    // Desktop version: slide on hover
    if (!isHovered) {
      setActiveIndex(0);
      return;
    }

    setActiveIndex(1);
    const hoverTimer = setInterval(() => {
      setActiveIndex((prev) => (prev + 1) % allImages.length);
    }, 1200);

    return () => clearInterval(hoverTimer);
  }, [isHovered, isMobileOrTouch, allImages.length]);

  if (allImages.length === 0) return null;

  const currentPrice = Number(product?.price || 0);
  const regularPrice = Number(product?.originalPrice || 0);
  const hasDiscount =
    regularPrice > currentPrice || Number(product?.discountPercentage || 0) > 0;
  const discountPct = hasDiscount
    ? Math.round(
        Number(product?.discountPercentage) ||
          ((regularPrice - currentPrice) / Math.max(1, regularPrice)) * 100
      )
    : 0;
  const displayRegularPrice =
    regularPrice > currentPrice
      ? regularPrice
      : discountPct > 0
      ? Math.round(currentPrice / (1 - discountPct / 100))
      : 0;

  return (
    <div
      onMouseEnter={() => setIsHovered(true)}
      onMouseLeave={() => setIsHovered(false)}
      onTouchStart={(e) => setTouchStartX(e.touches?.[0]?.clientX ?? null)}
      onTouchEnd={(e) => {
        if (touchStartX === null || allImages.length <= 1) return;
        const endX = e.changedTouches?.[0]?.clientX ?? touchStartX;
        const delta = touchStartX - endX;
        if (Math.abs(delta) > 35) {
          setActiveIndex((prev) =>
            delta > 0 ? (prev + 1) % allImages.length : (prev - 1 + allImages.length) % allImages.length
          );
        }
        setTouchStartX(null);
      }}
      style={{ backgroundColor: "var(--color-card-bg, #ffffff)" }}
      className="group w-full mx-auto rounded-xl overflow-hidden shadow-2xs hover:shadow-xl sm:hover:-translate-y-1 transition-all duration-300 border border-gray-200/80 hover:border-gray-300 will-change-transform flex flex-col justify-between h-full"
    >
      <Link href={`/products/${product.slug || product.id}`} className="flex flex-col flex-1">
        <div className="relative w-full aspect-square sm:aspect-auto sm:h-[210px] md:h-[240px] flex items-center justify-center overflow-hidden bg-white border-b border-gray-100">
          {/* Top-Left: Discount % Badge (#5) */}
          {hasDiscount && discountPct > 0 && (
            <span
              className="absolute top-2 left-2 z-10 px-1.5 sm:px-2 py-0.5 rounded text-[10px] sm:text-xs font-bold text-white leading-tight shadow-2xs select-none"
              style={{ backgroundColor: "var(--color-badge, #DB4444)" }}
            >
              -{discountPct}%
            </span>
          )}

          {/* Top-Right: In Stock / Out of Stock Badge (#19) */}
          <div className="absolute top-2 right-2 z-10 flex flex-col items-end gap-1.5">
            {product?.stock > 0 ? (
              <span className="px-1.5 sm:px-2 py-0.5 bg-emerald-50/95 text-emerald-700 border border-emerald-200 rounded text-[9px] sm:text-[11px] font-semibold leading-tight shadow-2xs">
                In Stock
              </span>
            ) : (
              <span className="px-1.5 sm:px-2 py-0.5 bg-red-50/95 text-red-600 border border-red-200 rounded text-[9px] sm:text-[11px] font-semibold leading-tight shadow-2xs">
                Out of Stock
              </span>
            )}

            {/* Floating Wishlist & Quick View icons right below Stock badge */}
            <div className="flex flex-col items-center gap-1.5 mt-0.5 md:translate-x-6 md:opacity-0 md:group-hover:translate-x-0 md:group-hover:opacity-100 transition-all duration-300 ease-in-out">
              <WishListButton product={product} />
              <span className="hidden sm:flex bg-white w-7 h-7 sm:w-8 sm:h-8 items-center justify-center rounded-full shadow-sm border border-gray-100 hover:bg-gray-100 transition-colors cursor-pointer shrink-0">
                <IoEyeOutline className="w-3.5 h-3.5 sm:w-4 sm:h-4 text-black" strokeWidth={1.5} />
              </span>
            </div>
          </div>

          {/* Sliding Product Images on Hover (#12a) */}
          <div className="relative w-full h-full overflow-hidden">
            <div
              className="flex h-full w-full transition-transform duration-500 ease-out"
              style={{ transform: `translateX(-${activeIndex * 100}%)` }}
            >
              {allImages.map((imgUrl, idx) => (
                <div key={idx} className="relative min-w-full h-full flex items-center justify-center p-2 sm:p-3">
                  <Image
                    src={imgUrl}
                    height={250}
                    width={250}
                    alt={`${product.title || "Product"} - ${idx + 1}`}
                    className="object-contain w-full h-full rounded-md transition-transform duration-300 group-hover:scale-105"
                  />
                </div>
              ))}
            </div>
          </div>

          {/* Dots indicator when multiple images exist */}
          {allImages.length > 1 && (
            <div className="absolute bottom-2 left-1/2 -translate-x-1/2 z-10 flex items-center gap-1 bg-black/30 backdrop-blur-[2px] px-2 py-0.5 rounded-full">
              {allImages.map((_, idx) => (
                <span
                  key={idx}
                  className={`h-1.5 rounded-full transition-all duration-300 ${
                    activeIndex === idx ? "w-3.5 bg-white" : "w-1.5 bg-white/60"
                  }`}
                />
              ))}
            </div>
          )}
        </div>

        <div className="pt-2.5 pb-2 px-2.5 sm:px-3 flex flex-col flex-1">
          <h3 className="text-xs sm:text-sm md:text-[15px] font-medium text-gray-900 line-clamp-2 min-h-[2rem] sm:min-h-[2.5rem] font-poppins leading-snug">
            {product.title}
          </h3>

          <div className="mt-auto pt-1.5 space-y-0.5">
            {/* Price Row: Discount Price + Regular Crossed-Out Price (#5) */}
            <div className="flex items-baseline flex-wrap gap-1.5">
              <span className="text-[#DB4444] text-sm sm:text-base font-bold leading-tight">
                <span className="font-bold text-xs sm:text-sm font-inter text-black mr-0.5">৳</span>
                {product.productType === "variable" ? "From " : ""}
                {currentPrice}
              </span>
              {hasDiscount && displayRegularPrice > currentPrice && (
                <span className="text-gray-400 text-[11px] sm:text-sm line-through font-normal leading-tight">
                  ৳{displayRegularPrice}
                </span>
              )}
            </div>

            {/* Wholesale summary line */}
            {product.isWholesale && product.wholesalePrice && (
              <p className="text-[10px] sm:text-xs font-semibold text-emerald-700 truncate pt-0.5">
                Wholesale ৳{product.wholesalePrice}/unit (Min {product.wholesaleMinQuantity})
              </p>
            )}
          </div>
        </div>
      </Link>

      <div className="flex flex-col gap-1.5 sm:gap-2 px-2.5 sm:px-3 pb-2.5 sm:pb-3.5">
        <AddToCartButton product={product} />
        <BuyNowButton product={product} />
      </div>
    </div>
  );
}
