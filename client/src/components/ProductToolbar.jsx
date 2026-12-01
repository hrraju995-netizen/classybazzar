"use client";

import { useState, useRef, useEffect } from "react";
import { useRouter, useSearchParams } from "next/navigation";
import { SlidersHorizontal, X, RotateCcw } from "lucide-react";
import { Range, getTrackBackground } from "react-range";
import { TfiLayoutGrid4Alt } from "react-icons/tfi";

const MIN_PRICE_LIMIT = 0;
const MAX_PRICE_LIMIT = 50000;
const STEP = 10;

const ProductToolbar = ({
  totalProducts,
  currentShowing,
  categories = [],
  brands = [],
}) => {
  const router = useRouter();
  const searchParams = useSearchParams();
  const [isFilterOpen, setIsFilterOpen] = useState(false);

  const [priceValues, setPriceValues] = useState([
    Math.max(MIN_PRICE_LIMIT, parseInt(searchParams.get("minPrice") || MIN_PRICE_LIMIT, 10)),
    Math.min(MAX_PRICE_LIMIT, parseInt(searchParams.get("maxPrice") || MAX_PRICE_LIMIT, 10)),
  ]);
  const [selectedCategory, setSelectedCategory] = useState(searchParams.get("category") || "all");
  const [selectedBrand, setSelectedBrand] = useState(searchParams.get("brand") || "");
  const [inStockOnly, setInStockOnly] = useState(searchParams.get("inStock") === "1");
  const [onSaleOnly, setOnSaleOnly] = useState(searchParams.get("onSale") === "1");
  const [flashSaleOnly, setFlashSaleOnly] = useState(searchParams.get("flashSale") === "1");
  const [wholesaleOnly, setWholesaleOnly] = useState(searchParams.get("wholesale") === "1");

  useEffect(() => {
    setSelectedCategory(searchParams.get("category") || "all");
    setSelectedBrand(searchParams.get("brand") || "");
    setInStockOnly(searchParams.get("inStock") === "1");
    setOnSaleOnly(searchParams.get("onSale") === "1");
    setFlashSaleOnly(searchParams.get("flashSale") === "1");
    setWholesaleOnly(searchParams.get("wholesale") === "1");
    setPriceValues([
      Math.max(MIN_PRICE_LIMIT, parseInt(searchParams.get("minPrice") || MIN_PRICE_LIMIT, 10)),
      Math.min(MAX_PRICE_LIMIT, parseInt(searchParams.get("maxPrice") || MAX_PRICE_LIMIT, 10)),
    ]);
  }, [searchParams]);

  const currentView = searchParams.get("view") || "4";
  const popupRef = useRef(null);

  useEffect(() => {
    const handleClickOutside = (event) => {
      if (popupRef.current && !popupRef.current.contains(event.target)) {
        setIsFilterOpen(false);
      }
    };
    document.addEventListener("mousedown", handleClickOutside);
    return () => document.removeEventListener("mousedown", handleClickOutside);
  }, []);

  const handleParamChange = (key, value) => {
    const params = new URLSearchParams(searchParams.toString());
    params.set(key, value);
    params.delete("page");
    router.push(`?${params.toString()}`, { scroll: false });
  };

  const applyAllFilters = () => {
    const params = new URLSearchParams(searchParams.toString());
    params.delete("page");

    if (selectedCategory && selectedCategory !== "all") {
      params.set("category", selectedCategory);
    } else {
      params.delete("category");
    }

    if (selectedBrand) {
      params.set("brand", selectedBrand);
    } else {
      params.delete("brand");
    }

    if (priceValues[0] > MIN_PRICE_LIMIT) {
      params.set("minPrice", priceValues[0].toString());
    } else {
      params.delete("minPrice");
    }

    if (priceValues[1] < MAX_PRICE_LIMIT) {
      params.set("maxPrice", priceValues[1].toString());
    } else {
      params.delete("maxPrice");
    }

    inStockOnly ? params.set("inStock", "1") : params.delete("inStock");
    onSaleOnly ? params.set("onSale", "1") : params.delete("onSale");
    flashSaleOnly ? params.set("flashSale", "1") : params.delete("flashSale");
    wholesaleOnly ? params.set("wholesale", "1") : params.delete("wholesale");

    router.push(`?${params.toString()}`, { scroll: false });
    setIsFilterOpen(false);
  };

  const resetAllFilters = () => {
    const params = new URLSearchParams();
    if (searchParams.get("q")) params.set("q", searchParams.get("q"));
    if (searchParams.get("view")) params.set("view", searchParams.get("view"));
    router.push(params.toString() ? `?${params.toString()}` : "/products", { scroll: false });
    setIsFilterOpen(false);
  };

  const activeFilterCount = [
    selectedCategory && selectedCategory !== "all",
    Boolean(selectedBrand),
    priceValues[0] > MIN_PRICE_LIMIT || priceValues[1] < MAX_PRICE_LIMIT,
    inStockOnly,
    onSaleOnly,
    flashSaleOnly,
    wholesaleOnly,
  ].filter(Boolean).length;

  return (
    <div className="bg-black px-4 md:px-6 py-4 rounded-xl flex flex-col md:flex-row md:items-center justify-between gap-4 text-white mb-6 relative">
      <div className="flex items-center justify-between md:justify-start gap-4 w-full md:w-auto border-b border-gray-800 md:border-b-0 pb-3 md:pb-0">
        <div className="relative" ref={popupRef}>
          <button
            type="button"
            onClick={() => setIsFilterOpen(!isFilterOpen)}
            className={`flex items-center gap-2 font-medium transition-all py-1.5 px-3 rounded-lg cursor-pointer border ${
              isFilterOpen || activeFilterCount > 0
                ? "border-[var(--color-primary)] bg-white/10 text-[var(--color-primary)]"
                : "border-gray-700 text-white hover:border-[var(--color-primary)]"
            }`}
          >
            <SlidersHorizontal size={17} />
            <span className="text-white font-semibold text-sm md:text-base">Filter</span>
            {activeFilterCount > 0 && (
              <span
                className="ml-0.5 w-5 h-5 rounded-full text-[11px] font-bold flex items-center justify-center text-white"
                style={{ backgroundColor: "var(--color-button, #eb6e1b)" }}
              >
                {activeFilterCount}
              </span>
            )}
          </button>

          {isFilterOpen && (
            <div className="absolute left-0 mt-3 w-[88vw] max-w-[360px] sm:w-[370px] max-h-[78vh] overflow-y-auto bg-white text-gray-900 p-5 rounded-2xl shadow-2xl border border-gray-200 z-50 space-y-5">
              <div className="flex items-center justify-between border-b border-gray-100 pb-3">
                <h3 className="font-bold text-base sm:text-lg text-gray-900">Filter Products</h3>
                <button
                  type="button"
                  onClick={() => setIsFilterOpen(false)}
                  className="text-gray-400 hover:text-black transition-colors cursor-pointer p-1"
                >
                  <X size={18} />
                </button>
              </div>

              {/* 1. Category & Subcategory Filter */}
              <div>
                <h4 className="text-xs font-bold uppercase tracking-wider text-gray-500 mb-2.5">
                  Category
                </h4>
                <div className="max-h-44 overflow-y-auto pr-1 space-y-1 border border-gray-100 rounded-xl p-2 bg-gray-50/60">
                  <button
                    type="button"
                    onClick={() => setSelectedCategory("all")}
                    className={`w-full text-left px-3 py-1.5 rounded-lg text-xs sm:text-sm font-medium transition cursor-pointer ${
                      selectedCategory === "all"
                        ? "bg-[var(--color-button,#eb6e1b)] text-white font-semibold"
                        : "text-gray-700 hover:bg-gray-100"
                    }`}
                  >
                    All Categories
                  </button>
                  {categories.map((cat) => (
                    <div key={cat.slug || cat.id} className="space-y-0.5">
                      <button
                        type="button"
                        onClick={() => setSelectedCategory(cat.slug)}
                        className={`w-full text-left px-3 py-1.5 rounded-lg text-xs sm:text-sm font-medium flex items-center justify-between transition cursor-pointer ${
                          selectedCategory === cat.slug
                            ? "bg-[var(--color-button,#eb6e1b)] text-white font-semibold"
                            : "text-gray-800 hover:bg-gray-100"
                        }`}
                      >
                        <span className="truncate">{cat.name}</span>
                      </button>
                      {Array.isArray(cat.children) &&
                        cat.children.map((sub) => (
                          <button
                            key={sub.slug || sub.id}
                            type="button"
                            onClick={() => setSelectedCategory(sub.slug)}
                            className={`w-full text-left pl-6 pr-3 py-1 rounded-lg text-xs transition cursor-pointer ${
                              selectedCategory === sub.slug
                                ? "bg-orange-100 text-[var(--color-primary,#eb6e1b)] font-semibold"
                                : "text-gray-600 hover:bg-gray-100"
                            }`}
                          >
                            ↳ {sub.name}
                          </button>
                        ))}
                    </div>
                  ))}
                </div>
              </div>

              {/* 2. Price Range Filter */}
              <div>
                <h4 className="text-xs font-bold uppercase tracking-wider text-gray-500 mb-3">
                  Price Range (৳)
                </h4>
                <div className="px-1.5">
                  <Range
                    values={priceValues}
                    step={STEP}
                    min={MIN_PRICE_LIMIT}
                    max={MAX_PRICE_LIMIT}
                    onChange={(values) => setPriceValues(values)}
                    renderTrack={({ props, children }) => (
                      <div
                        onMouseDown={props.onMouseDown}
                        onTouchStart={props.onTouchStart}
                        className="w-full flex h-2"
                      >
                        <div
                          ref={props.ref}
                          className="h-1.5 w-full rounded-full self-center"
                          style={{
                            background: getTrackBackground({
                              values: priceValues,
                              colors: ["#e5e7eb", "var(--color-primary, #eb6e1b)", "#e5e7eb"],
                              min: MIN_PRICE_LIMIT,
                              max: MAX_PRICE_LIMIT,
                            }),
                          }}
                        >
                          {children}
                        </div>
                      </div>
                    )}
                    renderThumb={({ props }) => (
                      <div
                        {...props}
                        className="h-4 w-4 bg-[var(--color-button,#eb6e1b)] border-2 border-white shadow rounded-full focus:outline-none"
                        style={{ ...props.style }}
                      />
                    )}
                  />
                </div>
                <div className="grid grid-cols-2 gap-2.5 mt-3">
                  <div>
                    <label className="text-[11px] text-gray-500 block mb-0.5">Min (৳)</label>
                    <input
                      type="number"
                      min={0}
                      max={priceValues[1]}
                      value={priceValues[0]}
                      onChange={(e) =>
                        setPriceValues([
                          Math.min(Number(e.target.value || 0), priceValues[1]),
                          priceValues[1],
                        ])
                      }
                      className="w-full border border-gray-200 rounded-lg px-2.5 py-1.5 text-xs font-semibold text-gray-900"
                    />
                  </div>
                  <div>
                    <label className="text-[11px] text-gray-500 block mb-0.5">Max (৳)</label>
                    <input
                      type="number"
                      min={priceValues[0]}
                      max={MAX_PRICE_LIMIT}
                      value={priceValues[1]}
                      onChange={(e) =>
                        setPriceValues([
                          priceValues[0],
                          Math.max(Number(e.target.value || 0), priceValues[0]),
                        ])
                      }
                      className="w-full border border-gray-200 rounded-lg px-2.5 py-1.5 text-xs font-semibold text-gray-900"
                    />
                  </div>
                </div>
              </div>

              {/* 3. Availability & Offers Checkboxes */}
              <div>
                <h4 className="text-xs font-bold uppercase tracking-wider text-gray-500 mb-2">
                  Availability & Offers
                </h4>
                <div className="grid grid-cols-2 gap-2 text-xs font-medium text-gray-700">
                  <label className="flex items-center gap-2 p-2 rounded-lg border border-gray-100 bg-gray-50/70 cursor-pointer">
                    <input
                      type="checkbox"
                      checked={inStockOnly}
                      onChange={(e) => setInStockOnly(e.target.checked)}
                      className="accent-[var(--color-primary,#eb6e1b)] w-4 h-4"
                    />
                    <span>In Stock Only</span>
                  </label>
                  <label className="flex items-center gap-2 p-2 rounded-lg border border-gray-100 bg-gray-50/70 cursor-pointer">
                    <input
                      type="checkbox"
                      checked={onSaleOnly}
                      onChange={(e) => setOnSaleOnly(e.target.checked)}
                      className="accent-[var(--color-primary,#eb6e1b)] w-4 h-4"
                    />
                    <span>On Discount</span>
                  </label>
                  <label className="flex items-center gap-2 p-2 rounded-lg border border-gray-100 bg-gray-50/70 cursor-pointer">
                    <input
                      type="checkbox"
                      checked={flashSaleOnly}
                      onChange={(e) => setFlashSaleOnly(e.target.checked)}
                      className="accent-[var(--color-primary,#eb6e1b)] w-4 h-4"
                    />
                    <span>Flash Sale</span>
                  </label>
                  <label className="flex items-center gap-2 p-2 rounded-lg border border-gray-100 bg-gray-50/70 cursor-pointer">
                    <input
                      type="checkbox"
                      checked={wholesaleOnly}
                      onChange={(e) => setWholesaleOnly(e.target.checked)}
                      className="accent-[var(--color-primary,#eb6e1b)] w-4 h-4"
                    />
                    <span>Wholesale</span>
                  </label>
                </div>
              </div>

              {/* 4. Brand Filter (if store products have brands) */}
              {brands.length > 0 && (
                <div>
                  <h4 className="text-xs font-bold uppercase tracking-wider text-gray-500 mb-2">
                    Brand
                  </h4>
                  <div className="flex flex-wrap gap-1.5">
                    <button
                      type="button"
                      onClick={() => setSelectedBrand("")}
                      className={`px-2.5 py-1 rounded-full text-xs border cursor-pointer transition ${
                        !selectedBrand
                          ? "bg-gray-900 text-white border-gray-900"
                          : "bg-white text-gray-600 border-gray-200 hover:border-gray-400"
                      }`}
                    >
                      All
                    </button>
                    {brands.map((b) => (
                      <button
                        key={b}
                        type="button"
                        onClick={() => setSelectedBrand(b === selectedBrand ? "" : b)}
                        className={`px-2.5 py-1 rounded-full text-xs border cursor-pointer transition ${
                          selectedBrand === b
                            ? "bg-[var(--color-button,#eb6e1b)] text-white border-[var(--color-button,#eb6e1b)]"
                            : "bg-white text-gray-700 border-gray-200 hover:border-gray-400"
                        }`}
                      >
                        {b}
                      </button>
                    ))}
                  </div>
                </div>
              )}

              {/* Actions */}
              <div className="flex items-center justify-between gap-2.5 pt-3 border-t border-gray-100">
                <button
                  type="button"
                  onClick={resetAllFilters}
                  className="inline-flex items-center gap-1.5 px-3.5 py-2.5 rounded-xl border border-gray-200 text-xs font-semibold text-gray-600 hover:bg-gray-50 cursor-pointer"
                >
                  <RotateCcw size={14} />
                  <span>Reset</span>
                </button>
                <button
                  type="button"
                  onClick={applyAllFilters}
                  className="flex-1 bg-[var(--color-button)] text-white font-semibold px-5 py-2.5 rounded-xl text-xs sm:text-sm transition-all shadow-sm cursor-pointer"
                >
                  Apply Filters
                </button>
              </div>
            </div>
          )}
        </div>

        <div className="hidden md:block h-5 w-[1px] bg-gray-700 mx-2"></div>

        <div className="hidden md:flex items-center gap-4">
          <button
            type="button"
            onClick={() => handleParamChange("view", "4")}
            className={`transition-colors cursor-pointer ${
              currentView === "4" ? "text-[var(--color-primary)]" : "text-white hover:text-[var(--color-primary)]"
            }`}
            title="4 Grid View"
          >
            <TfiLayoutGrid4Alt size={20} />
          </button>

          <button
            type="button"
            onClick={() => handleParamChange("view", "5")}
            className={`flex items-center gap-[2px] transition-colors cursor-pointer ${
              currentView === "5" ? "text-[var(--color-primary)]" : "text-white hover:text-[var(--color-primary)]"
            }`}
            title="5 Grid View"
          >
            <span className="grid grid-cols-3 gap-[2px] w-[11px] h-[11px]">
              <span className="bg-current rounded-[1px]"></span>
              <span className="bg-current rounded-[1px]"></span>
              <span className="bg-current rounded-[1px]"></span>
              <span className="bg-current rounded-[1px]"></span>
              <span className="bg-current rounded-[1px]"></span>
              <span className="bg-current rounded-[1px]"></span>
            </span>
            <span className="grid grid-cols-2 gap-[2px] w-[7px] h-[11px]">
              <span className="bg-current rounded-[1px]"></span>
              <span className="bg-current rounded-[1px]"></span>
              <span className="bg-current rounded-[1px]"></span>
              <span className="bg-current rounded-[1px]"></span>
            </span>
          </button>
        </div>

        <div className="md:hidden text-xs text-[var(--color-primary)] select-none font-medium">
          Showing {totalProducts === 0 ? 0 : 1}–{currentShowing} of {totalProducts}
        </div>
      </div>

      <div className="hidden md:block text-sm text-[var(--color-primary)] select-none font-medium">
        Showing {totalProducts === 0 ? 0 : 1}–{currentShowing} of {totalProducts} products
      </div>

      <div className="grid grid-cols-2 gap-3 w-full md:w-auto md:flex md:items-center md:gap-6">
        <div className="flex items-center justify-between md:justify-start gap-1.5 text-xs md:text-sm">
          <span className="text-gray-300">Show:</span>
          <select
            value={searchParams.get("limit") || "16"}
            onChange={(e) => handleParamChange("limit", e.target.value)}
            className="bg-white px-2.5 py-1.5 text-center text-xs md:text-sm text-black cursor-pointer rounded-lg focus:outline-none w-full md:w-16"
          >
            <option value="8">8</option>
            <option value="16">16</option>
            <option value="32">32</option>
          </select>
        </div>

        <div className="flex items-center justify-between md:justify-start gap-1.5 text-xs md:text-sm">
          <span className="text-gray-300 whitespace-nowrap">Sort by:</span>
          <select
            value={searchParams.get("sort") || "default"}
            onChange={(e) => handleParamChange("sort", e.target.value)}
            className="bg-white px-2.5 py-1.5 text-xs md:text-sm text-black cursor-pointer rounded-lg focus:outline-none w-full md:min-w-[155px]"
          >
            <option value="default">Default</option>
            <option value="best-selling">Best Selling</option>
            <option value="popularity">Popularity</option>
            <option value="latest">Latest</option>
            <option value="low-high">Price: Low to High</option>
            <option value="high-low">Price: High to Low</option>
          </select>
        </div>
      </div>
    </div>
  );
};

export default ProductToolbar;
