import { getPages, getSettingsSafe } from '@/lib/api/misc';
import { getCategories, getProducts } from '@/lib/api/products';

function normalizeBaseUrl(rawUrl) {
  const trimmed = String(rawUrl || '').trim().replace(/\/+$/, '');
  if (!trimmed) return 'https://www.classybazarbd.com';
  if (/^https?:\/\//i.test(trimmed)) return trimmed;
  return `https://${trimmed}`;
}

export default async function sitemap() {
  const [settings, categories, pages, productsRes] = await Promise.all([
    getSettingsSafe(),
    getCategories().catch(() => []),
    getPages().catch(() => []),
    getProducts({ limit: 500, page: 1 }).catch(() => ({ products: [] })),
  ]);

  const baseUrl = normalizeBaseUrl(settings?.site?.url || process.env.NEXT_PUBLIC_SITE_URL);
  const now = new Date();

  const coreRoutes = [
    { url: `${baseUrl}/`, lastModified: now, changeFrequency: 'daily', priority: 1.0 },
    { url: `${baseUrl}/products`, lastModified: now, changeFrequency: 'daily', priority: 0.9 },
    { url: `${baseUrl}/about`, lastModified: now, changeFrequency: 'monthly', priority: 0.8 },
    { url: `${baseUrl}/contact`, lastModified: now, changeFrequency: 'monthly', priority: 0.8 },
    { url: `${baseUrl}/order/ordertrack`, lastModified: now, changeFrequency: 'monthly', priority: 0.7 },
  ];

  const pageRoutes = (Array.isArray(pages) ? pages : [])
    .filter((p) => p?.slug && !['about', 'contact', 'products'].includes(String(p.slug)))
    .map((page) => ({
      url: `${baseUrl}/${page.slug}`,
      lastModified: page.updatedAt ? new Date(page.updatedAt) : now,
      changeFrequency: 'monthly',
      priority: 0.7,
    }));

  const flattenCategories = (items = []) => {
    const out = [];
    for (const item of items) {
      if (item?.slug) out.push(item);
      if (Array.isArray(item?.children) && item.children.length > 0) {
        out.push(...flattenCategories(item.children));
      }
    }
    return out;
  };

  const categoryRoutes = flattenCategories(Array.isArray(categories) ? categories : []).map((cat) => ({
    url: `${baseUrl}/products?category=${encodeURIComponent(cat.slug)}`,
    lastModified: now,
    changeFrequency: 'weekly',
    priority: 0.8,
  }));

  const productList = Array.isArray(productsRes?.products) ? productsRes.products : [];
  const productRoutes = productList
    .filter((product) => product?.slug || product?.id)
    .map((product) => ({
      url: `${baseUrl}/products/${product.slug || product.id}`,
      lastModified: product.updatedAt ? new Date(product.updatedAt) : now,
      changeFrequency: 'weekly',
      priority: 0.8,
    }));

  return [...coreRoutes, ...pageRoutes, ...categoryRoutes, ...productRoutes];
}
