import CategorySidebar from './CategorySidebar';
import Banner from './Banner';

export default function HomeHero({ home = {}, categories = [] }) {
  if (home.sliderEnabled === false) {
    return null;
  }

  const bannerProps = {
    slides: home.slides || [],
    autoplay: home.sliderAutoplay !== false,
    arrows: home.sliderArrows !== false,
    delay: home.sliderDelay || 4500,
  };

  return (
    <section className='w-full px-3 sm:px-4 lg:px-4 xl:px-0 pt-3 sm:pt-3.5 lg:pt-0 pb-1 sm:pb-2 md:pb-2'>
      <div className='container mx-auto !px-0 lg:grid lg:grid-cols-[17rem_1fr] lg:gap-5 items-start'>
        {/* Left Column: All Categories Dropdown/Sidebar (flush with Browse Categories button) */}
        <aside className='hidden lg:block w-[17rem] bg-white border border-t-0 border-gray-200 rounded-b-md shadow-sm relative z-30'>
          <CategorySidebar initialCategories={categories} />
        </aside>

        {/* Right Column: Hero Banner Slider with clean top spacing below MenuBar */}
        <div className='min-w-0 w-full lg:pt-3.5'>
          <Banner {...bannerProps} embedded />
        </div>
      </div>
    </section>
  );
}
