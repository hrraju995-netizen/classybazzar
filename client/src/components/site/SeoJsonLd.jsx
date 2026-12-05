function normalizeBaseUrl(rawUrl) {
  const trimmed = String(rawUrl || '').trim().replace(/\/+$/, '');
  if (!trimmed) return 'https://www.classybazarbd.com';
  if (/^https?:\/\//i.test(trimmed)) return trimmed;
  return `https://${trimmed}`;
}

export default function SeoJsonLd({ settings = {} }) {
  const site = settings.site || {};
  const contact = settings.contact || {};
  const footer = settings.footer || {};

  const siteUrl = normalizeBaseUrl(site.url || process.env.NEXT_PUBLIC_SITE_URL);
  const siteName = site.name || 'Classy Bazar';
  const alternateNames = String(
    site.alternateNames || 'Classy Bazar, Classybazar, ClassybazarBD, classybazarbd.com'
  )
    .split(',')
    .map((s) => s.trim())
    .filter(Boolean);

  const description =
    site.metaDescription ||
    site.tagline ||
    'Trusted online shopping store in Bangladesh for genuine gadgets, electronics, fashion, and lifestyle essentials.';

  const sameAs = (Array.isArray(footer.social) ? footer.social : [])
    .map((item) => String(item?.url || '').trim())
    .filter(
      (url) =>
        /^https?:\/\//i.test(url) &&
        !/^https?:\/\/(www\.)?(facebook|instagram|youtube|tiktok|linkedin)\.com\/?$/i.test(url)
    );

  const navItems = [
    { name: 'All Products', url: `${siteUrl}/products` },
    { name: 'Order Tracking', url: `${siteUrl}/order/ordertrack` },
    { name: 'About Us', url: `${siteUrl}/about` },
    { name: 'Contact Us', url: `${siteUrl}/contact` },
  ];

  const jsonLd = {
    '@context': 'https://schema.org',
    '@graph': [
      {
        '@type': 'WebSite',
        '@id': `${siteUrl}/#website`,
        url: `${siteUrl}/`,
        name: siteName,
        alternateName: alternateNames,
        description,
        publisher: { '@id': `${siteUrl}/#organization` },
        potentialAction: {
          '@type': 'SearchAction',
          target: {
            '@type': 'EntryPoint',
            urlTemplate: `${siteUrl}/products?q={search_term_string}`,
          },
          'query-input': 'required name=search_term_string',
        },
      },
      {
        '@type': 'OnlineStore',
        '@id': `${siteUrl}/#organization`,
        name: siteName,
        alternateName: alternateNames,
        url: `${siteUrl}/`,
        description,
        ...(site.logo ? { logo: site.logo } : {}),
        ...(site.ogImage || site.logo ? { image: site.ogImage || site.logo } : {}),
        ...(contact.phone ? { telephone: contact.phone } : {}),
        ...(contact.email ? { email: contact.email } : {}),
        address: {
          '@type': 'PostalAddress',
          streetAddress: contact.address || 'Dhaka',
          addressCountry: 'BD',
        },
        priceRange: '৳৳',
        ...(sameAs.length > 0 ? { sameAs } : {}),
      },
      ...navItems.map((item, idx) => ({
        '@type': 'SiteNavigationElement',
        position: idx + 1,
        name: item.name,
        url: item.url,
      })),
    ],
  };

  return (
    <script
      type="application/ld+json"
      dangerouslySetInnerHTML={{
        __html: JSON.stringify(jsonLd).replace(/</g, '\\u003c'),
      }}
    />
  );
}
