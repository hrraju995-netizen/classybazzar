import ContactFormSection from "@/components/ContacFormSection";
import SubBanner from "@/components/SubBanner";
import { getSettingsSafe } from "@/lib/api/misc";

export async function generateMetadata() {
  const settings = await getSettingsSafe();
  const phone = settings?.contact?.phone ? ` (${settings.contact.phone})` : "";
  return {
    title: "Contact Us",
    description: `Contact ${settings?.site?.name || "Classy Bazar"} customer support${phone} for orders, inquiries, and assistance across Bangladesh.`,
    alternates: { canonical: "/contact" },
  };
}

const Contact = async () => {
  const settings = await getSettingsSafe();

  return (
    <section>
      <div>
        <SubBanner title={"Contact"} pageName={"Contact"} />
      </div>
      <div className="container">
        <div>
          <ContactFormSection contact={settings?.contact} />
        </div>
      </div>
    </section>
  );
};

export default Contact;
