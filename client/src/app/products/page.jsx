import ProductCard from "@/components/ProductCard";
import ProductToolbar from "@/components/ProductToolbar";
import SubBanner from "@/components/SubBanner";
import Pagination from "@/components/Pagination";
import { getCategories, getProducts } from "@/lib/api/products";

export async function generateMetadata({ searchParams }) {
  const resolved = await searchParams;
  const category = resolved?.category && resolved.category !== "all" ? resolved.category : null;
  const query = resolved?.q ? String(resolved.q).trim() : null;

  if (query) {
    return {
      title: `Search "${query}"`,
      description: `Browse search results for "${query}" with fast Cash on Delivery across Bangladesh.`,
      alternates: { canonical: "/products" },
    };
  }

  if (category) {
    const readable = category.replace(/-/g, " ").replace(/\b\w/g, (c) => c.toUpperCase());
    return {
      title: `${readable} Products`,
      description: `Shop authentic ${readable} products online in Bangladesh at best prices with Cash on Delivery.`,
      alternates: { canonical: `/products?category=${encodeURIComponent(category)}` },
    };
  }

  return {
    title: "All Products",
    description: "Explore all gadgets, electronics, fashion, and lifestyle products with fast delivery across Bangladesh.",
    alternates: { canonical: "/products" },
  };
}

const ProductsPage = async ({ searchParams }) => {
  const resolvedSearchParams = await searchParams;
  const selectedCategory = resolvedSearchParams.category || "all";
  const selectedBrand = resolvedSearchParams.brand || undefined;
  const q = resolvedSearchParams.q || undefined;
  const sortBy = resolvedSearchParams.sort || "default";
  const limit = parseInt(resolvedSearchParams.limit || "16", 10);
  const currentPage = parseInt(resolvedSearchParams.page || "1", 10);
  const minPrice = parseInt(resolvedSearchParams.minPrice || "0", 10);
  const maxPrice = parseInt(resolvedSearchParams.maxPrice || "999999", 10);
  const inStock = resolvedSearchParams.inStock === "1" ? 1 : undefined;
  const onSale = resolvedSearchParams.onSale === "1" ? 1 : undefined;
  const flashSale = resolvedSearchParams.flashSale === "1" ? 1 : undefined;
  const wholesale = resolvedSearchParams.wholesale === "1" ? 1 : undefined;
  const view = resolvedSearchParams.view || "4";

  const [productsRes, categories] = await Promise.all([
    getProducts({
      category: selectedCategory,
      brand: selectedBrand,
      q,
      sort: sortBy,
      minPrice: minPrice > 0 ? minPrice : undefined,
      maxPrice: maxPrice >= 999999 ? undefined : maxPrice,
      inStock,
      onSale,
      flashSale,
      wholesale,
      limit,
      page: currentPage,
    }),
    getCategories().catch(() => []),
  ]);

  const displayedProducts = productsRes?.products || [];
  const totalResults = productsRes?.total || 0;
  const brands = productsRes?.brands || [];
  const currentShowing = displayedProducts.length;

  return (
    <section className="w-full overflow-hidden">
      <div>
        <SubBanner title={"All Products"} pageName={"Products"} />
      </div>
      <div className="container px-4 sm:px-6 md:px-0 pt-6 md:pt-10">
        <div className="pb-16 md:pb-26">
          <ProductToolbar
            totalProducts={totalResults}
            currentShowing={currentShowing}
            categories={Array.isArray(categories) ? categories : []}
            brands={Array.isArray(brands) ? brands : []}
          />
          <div
            className={`grid grid-cols-2 gap-3 md:gap-6 w-full ${
              view === "5"
                ? "md:grid-cols-4 lg:grid-cols-5"
                : "md:grid-cols-3 lg:grid-cols-4"
            }`}
          >
            {displayedProducts.length > 0 ? (
              displayedProducts.map((product) => (
                <div key={product.id} className="w-full flex">
                  <ProductCard product={product} />
                </div>
              ))
            ) : (
              <div className="col-span-full w-full text-center py-20 flex flex-col items-center justify-center">
                <p className="text-gray-500 font-medium text-lg md:text-2xl">
                  No matching products found!
                </p>
              </div>
            )}
          </div>
          <div className="mt-8 md:mt-12">
            <Pagination
              totalProducts={totalResults}
              limit={limit}
              currentPage={currentPage}
            />
          </div>
        </div>
      </div>
    </section>
  );
};

export default ProductsPage;
