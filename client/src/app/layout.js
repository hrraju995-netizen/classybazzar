import { Poppins, Inter } from "next/font/google";
import "./globals.css";
import Topbar from "@/components/Topbar";
import Navbar from "@/components/Navbar";
import Footer from "@/components/Footer";
import { ToastContainer } from "react-toastify";
import 'react-toastify/dist/ReactToastify.css';
import MenuBar from "@/components/MenuBar";
import MultiChatFAB from "@/components/MultiChatFAB";
import ThemeStyles from "@/components/site/ThemeStyles";
import TrackingScripts from "@/components/site/TrackingScripts";
import SeoJsonLd from "@/components/site/SeoJsonLd";
import { getSettingsSafe } from "@/lib/api/misc";
import CartDrawer from "@/components/CartDrawer";

const poppins = Poppins({
  variable: "--font-poppins",
  subsets: ["latin"],
  weight: ["400", "500", "600", "700"],
});

const inter = Inter({
  variable: "--font-inter",
  subsets: ["latin"],
  weight: ["400", "500", "600", "700"],
});

function resolveSiteUrl(rawUrl) {
  const trimmed = String(rawUrl || "").trim().replace(/\/+$/, "");
  const candidate = trimmed
    ? /^https?:\/\//i.test(trimmed)
      ? trimmed
      : `https://${trimmed}`
    : process.env.NEXT_PUBLIC_SITE_URL || "https://www.classybazarbd.com";
  try {
    return new URL(candidate);
  } catch {
    return new URL("https://www.classybazarbd.com");
  }
}

/** Title, description, keywords, OpenGraph, robots, and Search Console verification come from the admin panel. */
export async function generateMetadata() {
  const settings = await getSettingsSafe();
  const site = settings.site || {};
  const siteName = site.name || "Classy Bazar";
  const defaultTitle =
    site.metaTitle || `${siteName} — Best Gadgets & Online Shopping in Bangladesh`;
  const description =
    site.metaDescription ||
    site.tagline ||
    "Shop genuine gadgets, electronics, fashion, and lifestyle essentials at Classy Bazar with fast delivery across Bangladesh.";
  const keywords = site.metaKeywords || undefined;
  const metadataBase = resolveSiteUrl(site.url);
  const allowIndexing = site.allowIndexing !== false;
  const ogImage = site.ogImage || site.logo || undefined;

  return {
    metadataBase,
    applicationName: siteName,
    title: {
      default: defaultTitle,
      template: `%s | ${siteName}`,
    },
    description,
    keywords,
    alternates: {
      canonical: "/",
    },
    robots: allowIndexing
      ? {
          index: true,
          follow: true,
          googleBot: {
            index: true,
            follow: true,
            "max-video-preview": -1,
            "max-image-preview": "large",
            "max-snippet": -1,
          },
        }
      : { index: false, follow: false },
    openGraph: {
      type: "website",
      locale: "en_US",
      url: metadataBase.toString(),
      siteName,
      title: defaultTitle,
      description,
      ...(ogImage
        ? {
            images: [
              {
                url: ogImage,
                width: 1200,
                height: 630,
                alt: siteName,
              },
            ],
          }
        : {}),
    },
    twitter: {
      card: "summary_large_image",
      title: defaultTitle,
      description,
      ...(ogImage ? { images: [ogImage] } : {}),
    },
    ...(site.googleVerification
      ? { verification: { google: site.googleVerification } }
      : {}),
    icons: site.favicon ? { icon: site.favicon, apple: site.favicon } : undefined,
  };
}

export default async function RootLayout({ children }) {
  const settings = await getSettingsSafe();
  return (
    <html 
      suppressHydrationWarning
      data-theme="light"
      lang="en"
      className={`${poppins.variable} ${inter.variable} h-full antialiased`}
    >
      <head>
        <ThemeStyles theme={settings.theme} />
        <SeoJsonLd settings={settings} />
      </head>
      <body suppressHydrationWarning className="min-h-full flex flex-col">
        <TrackingScripts tracking={settings.tracking} />
        <Topbar settings={settings} />
        <Navbar settings={settings} />
        <MenuBar settings={settings} />
        <CartDrawer />
        <main className="flex-1 pb-28 lg:pb-0">
          {children}
        </main>
        <MultiChatFAB settings={settings} />
        <Footer settings={settings} />
        <ToastContainer 
          position="top-center" 
          autoClose={3000} 
          style={{ 
            width: "max-content", 
            maxWidth: "75vw",
            left: "50%", 
            transform: "translateX(-50%)", 
            marginTop: "10px", 
            display: "flex",
            justifyContent: "center"
          }} 
        />
      </body>
    </html>
  );
}
