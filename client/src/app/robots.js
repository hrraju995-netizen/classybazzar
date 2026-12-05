import { getSettingsSafe } from '@/lib/api/misc';

function normalizeBaseUrl(rawUrl) {
  const trimmed = String(rawUrl || '').trim().replace(/\/+$/, '');
  if (!trimmed) return 'https://www.classybazarbd.com';
  if (/^https?:\/\//i.test(trimmed)) return trimmed;
  return `https://${trimmed}`;
}

export default async function robots() {
  const settings = await getSettingsSafe();
  const siteUrl = normalizeBaseUrl(settings?.site?.url || process.env.NEXT_PUBLIC_SITE_URL);
  const allowIndexing = settings?.site?.allowIndexing !== false;

  if (!allowIndexing) {
    return {
      rules: [{ userAgent: '*', disallow: '/' }],
      sitemap: `${siteUrl}/sitemap.xml`,
    };
  }

  return {
    rules: [
      {
        userAgent: '*',
        allow: '/',
        disallow: ['/checkout', '/cart', '/thank-you', '/user/', '/api/'],
      },
    ],
    sitemap: `${siteUrl}/sitemap.xml`,
    host: siteUrl,
  };
}
