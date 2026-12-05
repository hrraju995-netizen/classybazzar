import Link from 'next/link';
import { MdOutlineKeyboardArrowRight } from 'react-icons/md';
import subBanner from '../assets/images/subBanner.jpg';

const SubBanner = ({ title, pageName }) => {
  return (
    <section
      style={{ backgroundImage: `url(${subBanner.src})` }}
      className="breadcrumb-banner w-full bg-cover bg-center bg-no-repeat relative flex items-center justify-center border-b border-gray-100 font-poppins py-6 sm:py-8 md:py-12"
    >
      <div
        className="absolute inset-0 backdrop-blur-[1px]"
        style={{
          backgroundColor: 'var(--breadcrumb-bg-color, #ffffff)',
          opacity: 'var(--breadcrumb-overlay-opacity, 0.6)',
        }}
      />
      <div
        className="relative z-10 text-center space-y-1.5 sm:space-y-2 px-4 w-full"
        style={{ color: 'var(--breadcrumb-text-color, #111827)' }}
      >
        <h1 className="text-xl sm:text-2xl md:text-3xl font-bold tracking-wide font-poppins capitalize leading-tight">
          {title}
        </h1>
        <nav aria-label="Breadcrumb" className="flex items-center justify-center flex-wrap gap-1.5 text-xs md:text-sm font-medium leading-none">
          <Link
            href="/"
            className="inline-flex items-center opacity-75 hover:opacity-100 hover:text-[var(--color-primary,#eb6e1b)] transition-all duration-200"
          >
            Home
          </Link>
          <MdOutlineKeyboardArrowRight size={16} className="opacity-50 shrink-0" />
          <span className="inline-flex items-center capitalize font-semibold">
            {pageName || title}
          </span>
        </nav>
      </div>
    </section>
  );
};

export default SubBanner;
