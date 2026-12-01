'use client';

import { useEffect, useState } from 'react';
import Link from 'next/link';
import {
  FiChevronRight,
  FiCoffee,
  FiCompass,
  FiDroplet,
  FiFeather,
  FiGrid,
  FiHome,
  FiLayers,
  FiShoppingBag,
  FiSmartphone,
  FiTag,
  FiTv,
  FiWatch,
} from 'react-icons/fi';
import { getCategories } from '@/lib/api/products';

export function getCategoryIcon(name = '', slug = '') {
  const text = `${name} ${slug}`.toLowerCase();
  if (text.includes('beauty') || text.includes('cosmetic') || text.includes('personal')) return <FiFeather size={15} />;
  if (text.includes('fragrance') || text.includes('perfume') || text.includes('scent')) return <FiDroplet size={15} />;
  if (text.includes('furniture') || text.includes('chair') || text.includes('sofa')) return <FiLayers size={15} />;
  if (text.includes('grocer') || text.includes('food')) return <FiShoppingBag size={15} />;
  if (text.includes('home') || text.includes('house') || text.includes('decor') || text.includes('living')) return <FiHome size={15} />;
  if (text.includes('kitchen') || text.includes('cook') || text.includes('pot')) return <FiCoffee size={15} />;
  if (text.includes('laptop') || text.includes('computer') || text.includes('electronic')) return <FiTv size={15} />;
  if (text.includes('shirt') || text.includes('fashion') || text.includes('cloth') || text.includes('men') || text.includes('women')) return <FiTag size={15} />;
  if (text.includes('shoe') || text.includes('footwear')) return <FiCompass size={15} />;
  if (text.includes('watch') || text.includes('clock')) return <FiWatch size={15} />;
  if (text.includes('mobile') || text.includes('phone') || text.includes('gadget')) return <FiSmartphone size={15} />;
  return <FiGrid size={15} />;
}

/**
 * Renders the uploaded category/subcategory icon image if available,
 * falling back cleanly to a matching vector icon if missing or broken.
 */
export function CategoryIcon({ category, size = 20, className = '' }) {
  const [imgError, setImgError] = useState(false);
  const src = category?.image;

  if (src && !imgError) {
    return (
      <img
        src={src}
        alt={category?.name || 'Category'}
        width={size}
        height={size}
        onError={() => setImgError(true)}
        style={{ width: `${size}px`, height: `${size}px` }}
        className={`rounded object-contain shrink-0 ${className}`}
      />
    );
  }

  return (
    <span className={`inline-flex items-center justify-center shrink-0 ${className}`}>
      {getCategoryIcon(category?.name, category?.slug)}
    </span>
  );
}

export default function CategorySidebar({ limit = 20, onSelect, initialCategories = [] }) {
  const [categories, setCategories] = useState(
    Array.isArray(initialCategories) ? initialCategories : []
  );

  useEffect(() => {
    if (Array.isArray(initialCategories) && initialCategories.length > 0) {
      setCategories(limit ? initialCategories.slice(0, limit) : initialCategories);
    }
  }, [initialCategories, limit]);

  useEffect(() => {
    let active = true;
    getCategories()
      .then((data) => {
        if (!active) return;
        if (Array.isArray(data)) {
          setCategories(limit ? data.slice(0, limit) : data);
        }
      })
      .catch(() => {});
    return () => {
      active = false;
    };
  }, [limit]);

  if (!categories.length) {
    return null;
  }

  return (
    <ul className='flex flex-col w-full py-1 bg-white font-poppins rounded-b-md relative'>
      {categories.map((category, index) => {
        const hasChildren = Array.isArray(category.children) && category.children.length > 0;

        return (
          <li key={category.slug || index} className='relative group/cat'>
            <Link
              href={`/products?category=${category.slug}`}
              onClick={onSelect}
              className='flex items-center justify-between px-4 py-2.5 text-sm text-gray-700 hover:text-[var(--color-primary,#eb6e1b)] hover:bg-orange-50/50 transition-colors border-b border-gray-100 last:border-b-0'
            >
              <div className='flex items-center gap-3 min-w-0'>
                <span className='text-gray-400 group-hover/cat:text-[var(--color-primary,#eb6e1b)] transition-colors shrink-0 flex items-center justify-center w-5 h-5'>
                  <CategoryIcon category={category} size={20} />
                </span>
                <span className='truncate font-normal group-hover/cat:font-medium'>
                  {category.name}
                </span>
              </div>

              {/* Right arrow ONLY if category has subcategories */}
              {hasChildren && (
                <FiChevronRight
                  size={14}
                  className='text-gray-400 group-hover/cat:text-[var(--color-primary,#eb6e1b)] group-hover/cat:translate-x-0.5 transition-all shrink-0'
                />
              )}
            </Link>

            {/* Smooth Flyout Subcategory Menu on Hover */}
            {hasChildren && (
              <div className='absolute left-full top-0 pl-1.5 z-[120] opacity-0 invisible translate-x-2 group-hover/cat:opacity-100 group-hover/cat:visible group-hover/cat:translate-x-0 transition-all duration-200 ease-out pointer-events-none group-hover/cat:pointer-events-auto'>
                <ul className='min-w-[230px] bg-white rounded-xl shadow-2xl border border-gray-100 py-2 divide-y divide-gray-50'>
                  {category.children.map((sub, subIdx) => {
                    const hasGrandChildren = Array.isArray(sub.children) && sub.children.length > 0;

                    return (
                      <li key={sub.slug || subIdx} className='relative group/sub'>
                        <Link
                          href={`/products?category=${sub.slug}`}
                          onClick={onSelect}
                          className='flex items-center justify-between px-4 py-2.5 text-sm text-gray-600 hover:text-[var(--color-primary,#eb6e1b)] hover:bg-orange-50/40 transition-colors'
                        >
                          <div className='flex items-center gap-2.5 min-w-0'>
                            <span className='text-gray-400 group-hover/sub:text-[var(--color-primary,#eb6e1b)] transition-colors shrink-0 flex items-center justify-center w-[18px] h-[18px]'>
                              <CategoryIcon category={sub} size={18} />
                            </span>
                            <span className='truncate'>{sub.name}</span>
                          </div>
                          {hasGrandChildren && (
                            <FiChevronRight
                              size={14}
                              className='text-gray-400 group-hover/sub:text-[var(--color-primary,#eb6e1b)] group-hover/sub:translate-x-0.5 transition-all shrink-0 ml-2'
                            />
                          )}
                        </Link>

                        {/* 3rd-level nested flyout if subcategory also has children */}
                        {hasGrandChildren && (
                          <div className='absolute left-full top-0 pl-1.5 z-[130] opacity-0 invisible translate-x-2 group-hover/sub:opacity-100 group-hover/sub:visible group-hover/sub:translate-x-0 transition-all duration-200 ease-out pointer-events-none group-hover/sub:pointer-events-auto'>
                            <ul className='min-w-[210px] bg-white rounded-xl shadow-2xl border border-gray-100 py-2 divide-y divide-gray-50'>
                              {sub.children.map((grand, gIdx) => (
                                <li key={grand.slug || gIdx}>
                                  <Link
                                    href={`/products?category=${grand.slug}`}
                                    onClick={onSelect}
                                    className='flex items-center gap-2.5 px-4 py-2 text-sm text-gray-600 hover:text-[var(--color-primary,#eb6e1b)] hover:bg-orange-50/40 transition-colors'
                                  >
                                    <span className='text-gray-400 shrink-0 flex items-center justify-center w-4 h-4'>
                                      <CategoryIcon category={grand} size={16} />
                                    </span>
                                    <span className='truncate'>{grand.name}</span>
                                  </Link>
                                </li>
                              ))}
                            </ul>
                          </div>
                        )}
                      </li>
                    );
                  })}
                </ul>
              </div>
            )}
          </li>
        );
      })}
    </ul>
  );
}
