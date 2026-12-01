'use client';

import Link from 'next/link';
import { FiChevronDown } from 'react-icons/fi';

const Topbar = ({ settings }) => {
  const header = settings?.header ?? {};
  if (header.showTopbar === false) return null;

  const topbarText = header.topbarText || 'Summer Sale For All Swim Suits And Free Express Delivery - OFF 50%!';
  const linkLabel = header.topbarLinkLabel || 'ShopNow';
  const linkUrl = header.topbarLinkUrl || '/products';

  return (
    <section
      className='w-full px-3 sm:px-4 py-2 text-xs md:text-sm transition-colors'
      style={{
        backgroundColor: 'var(--color-topbar-bg, #111111)',
        color: 'var(--color-topbar-text, #fafafa)',
      }}
    >
      <div className='container mx-auto relative flex items-center justify-center text-center'>
        <p className='text-center leading-tight text-[11px] sm:text-xs md:text-sm px-1 max-w-full'>
          <span className='opacity-95'>{topbarText}</span>
          {' '}
          <Link
            href={linkUrl}
            className='font-semibold underline hover:opacity-80 transition-opacity'
            style={{ color: 'var(--color-topbar-text, #ffffff)' }}
          >
            {linkLabel}
          </Link>
        </p>

        <div className='hidden sm:flex items-center gap-1 absolute right-0 text-xs font-normal opacity-90 cursor-pointer select-none hover:opacity-100'>
          <span>English</span>
          <FiChevronDown size={14} />
        </div>
      </div>
    </section>
  );
};

export default Topbar;
