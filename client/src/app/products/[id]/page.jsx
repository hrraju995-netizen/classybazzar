import ProductDetailsSection from '@/components/ProductDetailsSection';
import SectionHeading from '@/components/SectionHeading';
import SubBanner from '@/components/SubBanner';
import RelatedProductsSlider from '@/components/RelatedProductsSlider';
import { getProduct, getRelatedProducts } from '@/lib/api/products';
import { getSettingsSafe } from '@/lib/api/misc';
import { redirect } from 'next/navigation';

function stripHtml(raw = '') {
  return String(raw)
    .replace(/<[^>]+>/g, ' ')
    .replace(/\s+/g, ' ')
    .trim();
}

export async function generateMetadata({ params }) {
  const { id: productKey } = await params;
  try {
    const product = await getProduct(productKey);
    if (!product) return { title: 'Product Not Found' };

    const plainDesc =
      stripHtml(product.shortDescription || product.description || '').slice(0, 165) ||
      `Buy ${product.title} online in Bangladesh at ৳${product.price} with fast Cash on Delivery.`;

    return {
      title: product.metaTitle || product.title,
      description: product.metaDescription || plainDesc,
      alternates: {
        canonical: `/products/${product.slug || product.id}`,
      },
      openGraph: {
        title: product.title,
        description: plainDesc,
        url: `/products/${product.slug || product.id}`,
        images: product.thumbnail ? [{ url: product.thumbnail, alt: product.title }] : undefined,
      },
    };
  } catch {
    return { title: 'Product Details' };
  }
}

const ProductDetailsPage = async ({ params }) => {
  const { id: productKey } = await params;
  let findData = null;
  try {
    findData = await getProduct(productKey);
  } catch {
    findData = null;
  }

  if (!findData) {
    return <div className="text-center py-20 font-bold">Product Not Found!</div>;
  }

  if (productKey !== findData.slug) {
    redirect(`/products/${findData.slug}`);
  }

  const [{ products: relatedProducts }, settings] = await Promise.all([
    getRelatedProducts(findData.slug, 10).catch(() => ({ products: [] })),
    getSettingsSafe(),
  ]);

  const rawBase = String(settings?.site?.url || 'https://www.classybazarbd.com')
    .trim()
    .replace(/\/+$/, '');
  const siteUrl = /^https?:\/\//i.test(rawBase) ? rawBase : `https://${rawBase}`;
  const productUrl = `${siteUrl}/products/${findData.slug}`;
  const productJsonLd = {
    '@context': 'https://schema.org',
    '@type': 'Product',
    name: findData.title,
    image: [findData.thumbnail, ...(Array.isArray(findData.images) ? findData.images : [])].filter(
      Boolean
    ),
    description:
      stripHtml(findData.shortDescription || findData.description || '').slice(0, 300) ||
      findData.title,
    sku: findData.sku || String(findData.id),
    ...(findData.brand ? { brand: { '@type': 'Brand', name: findData.brand } } : {}),
    offers: {
      '@type': 'Offer',
      url: productUrl,
      priceCurrency: 'BDT',
      price: Number(findData.price || 0),
      availability:
        Number(findData.stock || 0) > 0
          ? 'https://schema.org/InStock'
          : 'https://schema.org/OutOfStock',
    },
  };

  return (
    <section>
      <script
        type="application/ld+json"
        dangerouslySetInnerHTML={{
          __html: JSON.stringify(productJsonLd).replace(/</g, '\\u003c'),
        }}
      />
      <div>
        <SubBanner title={'Product Details'} pageName={'Product Details'} />
      </div>
      <div className="container mx-auto px-4 md:px-6 lg:px-8">
        <div className="pt-6">
          <p className="hidden md:block text-black font-semibold mb-6">
            <span className="font-bold text-black">Product Name:</span> {findData.title}
          </p>

          <div className="mb-10">
            <ProductDetailsSection product={findData} />
          </div>
          {relatedProducts.length > 0 && (
            <div className="pb-16 w-full overflow-hidden">
              <div className="mb-8">
                <SectionHeading subHeading={'Related Item'} heading={'You May Also Like'} countDown={false} />
              </div>
              <RelatedProductsSlider relatedProducts={relatedProducts} />
            </div>
          )}
        </div>
      </div>
    </section>
  );
};

export default ProductDetailsPage;
