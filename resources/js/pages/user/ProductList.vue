<template>
  <section class="relative isolate overflow-hidden bg-slate-50 py-8 sm:py-12">
    <div class="absolute inset-0 -z-10 bg-[radial-gradient(circle_at_top_left,rgba(56,189,248,0.12),transparent_48%),radial-gradient(circle_at_bottom_right,rgba(148,163,184,0.16),transparent_52%)]"></div>
    <div class="pointer-events-none absolute -left-20 top-12 -z-10 h-52 w-52 rounded-full bg-sky-200/30 blur-3xl"></div>
    <div class="pointer-events-none absolute -right-24 bottom-8 -z-10 h-56 w-56 rounded-full bg-slate-200/40 blur-3xl"></div>

    <div class="mx-auto w-full max-w-7xl px-4 sm:px-6 lg:px-8">
      <div class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
        <div class="mb-5 flex flex-wrap items-end justify-between gap-3">
          <div>
            <p class="text-xs font-semibold uppercase tracking-[0.14em] text-sky-700">Catalog</p>
            <h2 class="mt-1 text-2xl font-black tracking-tight text-slate-900 sm:text-3xl">All Products</h2>
          </div>
          <button
            type="button"
            class="inline-flex items-center gap-2 rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 transition hover:bg-slate-50"
            :aria-expanded="showFilters"
            @click="toggleFilters"
          >
            <svg class="h-4 w-4" viewBox="0 0 24 24" aria-hidden="true" fill="none" xmlns="http://www.w3.org/2000/svg">
              <path d="M4 6h16M7 12h10M10 18h4" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
            </svg>
            Filter
          </button>
        </div>

        <div v-if="showFilters" class="space-y-3">
          <div class="relative">
            <span class="pointer-events-none absolute inset-y-0 left-3 inline-flex items-center text-slate-400" aria-hidden="true">
              <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                <circle cx="11" cy="11" r="7" stroke="currentColor" stroke-width="2" />
                <path d="M20 20L16.65 16.65" stroke="currentColor" stroke-width="2" stroke-linecap="round" />
              </svg>
            </span>
            <input
              v-model="searchQuery"
              type="text"
              placeholder="Search products"
              class="w-full rounded-xl border border-slate-300 bg-white py-2.5 pl-10 pr-3 text-sm text-slate-800 placeholder:text-slate-400 focus:border-sky-500 focus:outline-none focus:ring-4 focus:ring-sky-100"
              @input="queueFilter"
            />
          </div>

          <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-5">
            <select
              v-model="selectedCategory"
              class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-800 focus:border-sky-500 focus:outline-none focus:ring-4 focus:ring-sky-100"
              @change="onCategoryChange"
            >
              <option value="">Category</option>
              <option v-for="cat in categories" :key="cat.id" :value="cat.id">{{ cat.name }}</option>
            </select>

            <select
              v-model="selectedSubCategory"
              class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-800 focus:border-sky-500 focus:outline-none focus:ring-4 focus:ring-sky-100 disabled:bg-slate-100 disabled:text-slate-400"
              :disabled="!selectedCategory"
              @change="applyFilters"
            >
              <option value="">Subcategory</option>
              <option v-for="sub in filteredSubcategories" :key="sub.id" :value="sub.id">{{ sub.name }}</option>
            </select>

            <input
              v-model="minPrice"
              type="number"
              min="0"
              placeholder="Min ₹"
              class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-800 placeholder:text-slate-400 focus:border-sky-500 focus:outline-none focus:ring-4 focus:ring-sky-100"
              @input="queueFilter"
              @blur="applyFilters"
            />

            <input
              v-model="maxPrice"
              type="number"
              min="0"
              placeholder="Max ₹"
              class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-800 placeholder:text-slate-400 focus:border-sky-500 focus:outline-none focus:ring-4 focus:ring-sky-100"
              @input="queueFilter"
              @blur="applyFilters"
            />

            <select
              v-model="minRating"
              class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-800 focus:border-sky-500 focus:outline-none focus:ring-4 focus:ring-sky-100"
              @change="applyFilters"
            >
              <option value="">Any rating</option>
              <option v-for="n in 5" :key="n" :value="n">{{ n }}★ and above</option>
            </select>
          </div>

          <p v-if="priceError" class="text-xs font-medium text-rose-600">
            {{ priceError }}
          </p>

          <div class="flex justify-end pt-1">
            <button
              type="button"
              class="rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 transition hover:bg-slate-50"
              @click="resetFilters"
            >
              Reset filters
            </button>
          </div>
        </div>

        <div class="mt-4 text-xs text-slate-500">
          Showing page {{ currentPage }} of {{ lastPage }}
          <span v-if="totalProducts" class="ml-1">• {{ totalProducts }} products</span>
        </div>

        <div v-if="activeFilters.length" class="mt-3 flex flex-wrap items-center gap-2">
          <span class="text-xs font-semibold uppercase tracking-[0.1em] text-slate-500">Active filters</span>
          <button
            v-for="chip in activeFilters"
            :key="chip.key"
            type="button"
            class="inline-flex items-center gap-1 rounded-full border border-sky-200 bg-sky-50 px-3 py-1 text-xs font-semibold text-sky-700"
            @click="removeFilter(chip.key)"
          >
            {{ chip.label }}
            <span aria-hidden="true">×</span>
          </button>
        </div>
      </div>

      <transition name="toast-pop">
        <div
          v-if="toast.message"
          :class="[
            'fixed bottom-6 left-1/2 z-[120] w-[calc(100%-2rem)] max-w-md -translate-x-1/2 overflow-hidden rounded-2xl border px-4 py-3 shadow-2xl backdrop-blur-sm',
            toast.type === 'success'
              ? 'border-emerald-200/80 bg-emerald-50/95 text-emerald-900'
              : 'border-rose-200/80 bg-rose-50/95 text-rose-900'
          ]"
          role="status"
          aria-live="polite"
        >
          <div class="flex items-start gap-3">
            <div
              :class="[
                'mt-0.5 inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-full text-xs font-black',
                toast.type === 'success' ? 'bg-emerald-600 text-white' : 'bg-rose-600 text-white'
              ]"
            >
              {{ toast.type === 'success' ? '✓' : '!' }}
            </div>

            <div class="min-w-0 flex-1">
              <p class="text-xs font-black uppercase tracking-[0.08em]" :class="toast.type === 'success' ? 'text-emerald-700' : 'text-rose-700'">
                {{ toast.type === 'success' ? 'Success' : 'Action failed' }}
              </p>
              <p class="mt-0.5 text-sm font-semibold text-slate-800">{{ toast.message }}</p>
            </div>

            <button
              type="button"
              class="rounded-md p-1 text-slate-400 transition hover:bg-white/70 hover:text-slate-700"
              @click="clearToast"
              aria-label="Dismiss notification"
            >
              ✕
            </button>
          </div>
        </div>
      </transition>

      <div v-if="loading" class="mt-8 grid gap-5 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
        <div v-for="n in 8" :key="n" class="animate-pulse rounded-2xl border border-slate-200 bg-white p-4">
          <div class="h-44 rounded-xl bg-slate-200"></div>
          <div class="mt-4 h-4 w-3/4 rounded bg-slate-200"></div>
          <div class="mt-3 h-3 w-1/3 rounded bg-slate-200"></div>
          <div class="mt-4 h-10 rounded-xl bg-slate-200"></div>
        </div>
      </div>

      <div v-else-if="products.length" class="mt-8 grid gap-5 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
        <article
          v-for="product in products"
          :key="product.id"
          class="group overflow-hidden rounded-2xl border border-slate-200 bg-white p-4 shadow-sm transition hover:-translate-y-1 hover:shadow-lg"
        >
          <button type="button" class="w-full text-left" @click="goToDetails(product.id)">
            <div class="flex h-48 items-center justify-center rounded-xl bg-slate-50 p-3">
              <img :src="getProductCardImage(product)" :alt="product.name" class="max-h-full w-auto object-contain transition group-hover:scale-105" />
            </div>
            <h3 class="mt-4 line-clamp-2 text-sm font-semibold text-slate-800">{{ product.name }}</h3>
            <div class="mt-2 flex items-center gap-1 text-amber-500">
              <span v-for="n in 5" :key="n" class="text-sm">{{ n <= normalizedRating(product.rating) ? '★' : '☆' }}</span>
              <span class="ml-1 text-xs text-slate-500">({{ normalizedRating(product.rating) }}/5)</span>
            </div>
            <p class="mt-2 text-base font-bold text-slate-900">₹{{ formatPrice(product.price) }}</p>
          </button>

          <button
            type="button"
            class="mt-4 w-full rounded-xl bg-slate-900 px-4 py-2.5 text-sm font-bold text-white transition hover:bg-slate-800"
            @click.stop="addToCart(product)"
          >
            Add to cart
          </button>
        </article>
      </div>

      <div v-else class="mt-8 rounded-2xl border border-slate-200 bg-white p-10 text-center">
        <p class="text-lg font-bold text-slate-800">No products found</p>
        <p class="mt-2 text-sm text-slate-500">Try changing your filters or search term.</p>
        <button
          type="button"
          class="mt-4 rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 transition hover:bg-slate-50"
          @click="resetFilters"
        >
          Clear filters
        </button>
      </div>

      <div v-if="lastPage > 1" class="mt-8 flex flex-wrap items-center justify-center gap-2">
        <button
          type="button"
          class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-semibold text-slate-700 transition hover:bg-slate-50 disabled:cursor-not-allowed disabled:opacity-50"
          :disabled="currentPage === 1"
          @click="prevPage"
        >
          Prev
        </button>

        <button
          v-for="page in visiblePages"
          :key="page"
          type="button"
          class="rounded-lg px-3 py-2 text-sm font-semibold transition"
          :class="page === currentPage ? 'bg-slate-900 text-white' : 'border border-slate-300 bg-white text-slate-700 hover:bg-slate-50'"
          @click="fetchProducts(page)"
        >
          {{ page }}
        </button>

        <button
          type="button"
          class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-semibold text-slate-700 transition hover:bg-slate-50 disabled:cursor-not-allowed disabled:opacity-50"
          :disabled="currentPage === lastPage"
          @click="nextPage"
        >
          Next
        </button>
      </div>
    </div>
  </section>
</template>


<script>
import api from "../../axios";

export default {
  name: "ProductsPage",
  data() {
    return {
      products: [],
      loading: false,
      currentPage: 1,
      lastPage: 1,
      totalProducts: 0,
      selectedCategory: "",
      selectedSubCategory: "",
      minPrice: "",
      maxPrice: "",
      priceError: "",
      minRating: "",
      searchQuery: "",
      showFilters: false,
      filterTimer: null,
      toastTimer: null,
      requestCounter: 0,
      toast: {
        type: "",
        message: "",
      },
      categories: [],
    };
  },
  computed: {
    filteredSubcategories() {
      const cat = this.categories.find((c) => c.id == this.selectedCategory);
      return cat ? cat.subcategories : [];
    },
    visiblePages() {
      const pages = [];
      const start = Math.max(1, this.currentPage - 2);
      const end = Math.min(this.lastPage, this.currentPage + 2);
      for (let i = start; i <= end; i++) pages.push(i);
      return pages;
    },
    activeFilters() {
      const chips = [];
      if (this.searchQuery) chips.push({ key: "search", label: `Search: ${this.searchQuery}` });

      const category = this.categories.find((c) => String(c.id) === String(this.selectedCategory));
      if (category) chips.push({ key: "category", label: `Category: ${category.name}` });

      const sub = this.filteredSubcategories.find((s) => String(s.id) === String(this.selectedSubCategory));
      if (sub) chips.push({ key: "subcategory", label: `Subcategory: ${sub.name}` });

      if (this.minPrice) chips.push({ key: "minPrice", label: `Min: ₹${this.minPrice}` });
      if (this.maxPrice) chips.push({ key: "maxPrice", label: `Max: ₹${this.maxPrice}` });
      if (this.minRating) chips.push({ key: "rating", label: `${this.minRating}★ & up` });

      return chips;
    },
  },
  mounted() {
    this.fetchCategories();
    this.fetchProducts();
  },
  methods: {
    async fetchCategories() {
      try {
        const res = await api.get('/taxonomies/categories');
        this.categories = Array.isArray(res.data) ? res.data : [];
      } catch (err) {
        console.error('Error fetching taxonomy:', err.response?.data || err);
        this.categories = [];
      }
    },
    toggleFilters() {
      this.showFilters = !this.showFilters;
    },
    queueFilter() {
      clearTimeout(this.filterTimer);
      this.filterTimer = setTimeout(() => {
        this.applyFilters();
      }, 350);
    },
    normalizePriceInput(value) {
      if (value === "" || value === null || value === undefined) return "";
      const num = Number(value);
      if (Number.isNaN(num)) return "";
      return String(Math.max(0, num));
    },
    sanitizePriceRange() {
      this.minPrice = this.normalizePriceInput(this.minPrice);
      this.maxPrice = this.normalizePriceInput(this.maxPrice);

      const min = this.minPrice === "" ? null : Number(this.minPrice);
      const max = this.maxPrice === "" ? null : Number(this.maxPrice);

      if (min !== null && max !== null && min > max) {
        this.priceError = "Min price cannot be greater than max price.";
        return false;
      }

      this.priceError = "";
      return true;
    },
    getFilterParams(page) {
      const params = { page };

      if (this.selectedCategory !== "") params.category_id = this.selectedCategory;
      if (this.selectedSubCategory !== "") params.subcategory_id = this.selectedSubCategory;
      if (this.minPrice !== "") params.min_price = Number(this.minPrice);
      if (this.maxPrice !== "") params.max_price = Number(this.maxPrice);
      if (this.minRating !== "") params.rating = Number(this.minRating);

      const search = this.searchQuery.trim();
      if (search) params.search = search;

      return params;
    },
    async fetchProducts(page = 1) {
      clearTimeout(this.filterTimer);
      const requestId = ++this.requestCounter;
      this.loading = true;
      try {
        if (!this.sanitizePriceRange()) {
          this.loading = false;
          return;
        }
        const params = this.getFilterParams(page);
        const res = await api.get('/products', { params });

        if (requestId !== this.requestCounter) {
          return;
        }

        this.products = res.data.data;
        this.currentPage = res.data.current_page;
        this.lastPage = res.data.last_page;
        this.totalProducts = res.data.total || 0;
      } catch (err) {
        if (requestId !== this.requestCounter) {
          return;
        }
        console.error('Error fetching products:', err.response?.data || err);
      } finally {
        if (requestId === this.requestCounter) {
          this.loading = false;
        }
      }
    },
    applyFilters() {
      this.fetchProducts(1);
    },
    onCategoryChange() {
      this.selectedSubCategory = "";
      this.applyFilters();
    },
    nextPage() {
      if (this.currentPage < this.lastPage) this.fetchProducts(this.currentPage + 1);
    },
    prevPage() {
      if (this.currentPage > 1) this.fetchProducts(this.currentPage - 1);
    },
    resetFilters() {
      clearTimeout(this.filterTimer);
      this.searchQuery = "";
      this.selectedCategory = "";
      this.selectedSubCategory = "";
      this.minPrice = "";
      this.maxPrice = "";
      this.priceError = "";
      this.minRating = "";
      this.fetchProducts(1);
    },
    removeFilter(key) {
      if (key === "search") this.searchQuery = "";
      if (key === "category") {
        this.selectedCategory = "";
        this.selectedSubCategory = "";
      }
      if (key === "subcategory") this.selectedSubCategory = "";
      if (key === "minPrice") this.minPrice = "";
      if (key === "maxPrice") this.maxPrice = "";
      this.priceError = "";
      if (key === "rating") this.minRating = "";
      this.fetchProducts(1);
    },
    goToDetails(id) {
      this.$router.push({ name: "productDetails", params: { id } });
    },
    normalizedRating(value) {
      const n = Number(value) || 0;
      return Math.max(0, Math.min(5, Math.round(n)));
    },
    normalizeImagePath(path) {
      const value = String(path || '').trim();
      if (!value) return '';
      if (/^https?:\/\//i.test(value)) return value;
      const clean = value.replace(/^\/+/, '').replace(/^storage\//, '');
      return `${import.meta.env.VITE_API_URL.replace('/api', '')}/storage/${clean}`;
    },
    extractImageList(source) {
      if (!source) return [];

      if (Array.isArray(source)) {
        return source
          .map((item) => this.normalizeImagePath(item))
          .filter(Boolean);
      }

      if (typeof source === 'string') {
        const text = source.trim();
        if (!text) return [];

        if (text.startsWith('[') && text.endsWith(']')) {
          try {
            const parsed = JSON.parse(text);
            if (Array.isArray(parsed)) {
              return parsed.map((item) => this.normalizeImagePath(item)).filter(Boolean);
            }
          } catch {
            // Fall back to separator parsing.
          }
        }

        if (text.includes(',')) {
          return text.split(',').map((item) => this.normalizeImagePath(item.trim())).filter(Boolean);
        }

        return [this.normalizeImagePath(text)].filter(Boolean);
      }

      return [];
    },
    extractGalleryFromSpecifications(specs) {
      if (!specs) return [];

      if (typeof specs === 'string') {
        try {
          return this.extractGalleryFromSpecifications(JSON.parse(specs));
        } catch {
          return [];
        }
      }

      if (Array.isArray(specs)) {
        const galleryRow = specs.find((item) => {
          if (!item || typeof item !== 'object') return false;
          const key = String(item.key || '').toLowerCase();
          return key === 'gallery_images' || key === '__gallery_images';
        });
        return galleryRow ? this.extractImageList(galleryRow.value) : [];
      }

      if (typeof specs === 'object') {
        return this.extractImageList(specs.gallery_images || specs.__gallery_images);
      }

      return [];
    },
    getProductCardImage(product) {
      const candidates = [
        ...this.extractImageList(product?.image),
        ...this.extractImageList(product?.gallery),
        ...this.extractImageList(product?.images),
        ...this.extractGalleryFromSpecifications(product?.specifications),
      ];

      return candidates.find(Boolean) || '';
    },
    formatPrice(value) {
      const n = Number(value) || 0;
      return n.toLocaleString("en-IN");
    },
    showToast(type, message) {
      clearTimeout(this.toastTimer);
      this.toast = { type, message };
      this.toastTimer = setTimeout(() => {
        this.toast = { type: "", message: "" };
      }, 2200);
    },
    clearToast() {
      clearTimeout(this.toastTimer);
      this.toast = { type: "", message: "" };
    },
    ensureAuth() {
      const token = localStorage.getItem("token");
      if (!token) {
        this.showToast("error", "Please login to add products to cart");
        this.$router.push({ path: "/login", query: { redirect: this.$route.fullPath } });
        return false;
      }
      return true;
    },
    async addToCart(product) {
      if (!this.ensureAuth()) return;
      try {
        await api.post("/cart", {
          product_id: product.id,
          quantity: 1,
        });
        this.showToast("success", `${product?.name || 'Product'} added to cart`);
      } catch (err) {
        const msg = err?.response?.data?.message || "Could not add to cart";
        this.showToast("error", msg);
      }
    },
  },
  beforeUnmount() {
    clearTimeout(this.filterTimer);
    clearTimeout(this.toastTimer);
  },
};
</script>

<style scoped>
.toast-pop-enter-active,
.toast-pop-leave-active {
  transition: opacity 0.2s ease, transform 0.2s ease;
}

.toast-pop-enter-from,
.toast-pop-leave-to {
  opacity: 0;
  transform: translate(-50%, 12px);
}
</style>
