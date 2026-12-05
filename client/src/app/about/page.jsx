import AboutDetailsSection from "@/components/AboutDetailsSection";
import OurSupport from "@/components/OurSupport";
import SubBanner from "@/components/SubBanner";
import { getSettingsSafe } from "@/lib/api/misc";

export async function generateMetadata() {
  const settings = await getSettingsSafe();
  const title = settings.about?.metaTitle || "About Us";
  const description =
    settings.about?.metaDescription ||
    "Learn about Classy Bazar — trusted online shopping platform in Bangladesh.";

  return {
    title,
    description,
    alternates: { canonical: "/about" },
  };
}

const About = async () => {
  const settings = await getSettingsSafe();
  const about = settings.about || {};
  const bannerTitle = about.bannerTitle || "About Us";

  return (
    <section>
      <SubBanner title={bannerTitle} pageName={bannerTitle} />
      <div className="container mx-auto">
        <AboutDetailsSection about={about} />
        {about.showSupport !== false && (
          <OurSupport items={settings.home?.supportItems || []} />
        )}
      </div>
    </section>
  );
};

export default About;
