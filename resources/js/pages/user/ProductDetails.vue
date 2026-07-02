<template>
  <section class="relative isolate overflow-hidden bg-slate-50 py-8 sm:py-12">
    <div class="absolute inset-0 -z-10 bg-[radial-gradient(circle_at_top_left,rgba(56,189,248,0.12),transparent_48%),radial-gradient(circle_at_bottom_right,rgba(148,163,184,0.16),transparent_52%)]"></div>
    <div class="pointer-events-none absolute -left-20 top-12 -z-10 h-52 w-52 rounded-full bg-sky-200/30 blur-3xl"></div>
    <div class="pointer-events-none absolute -right-24 bottom-8 -z-10 h-56 w-56 rounded-full bg-slate-200/40 blur-3xl"></div>

    <div v-if="loaded && product" class="mx-auto w-full max-w-7xl px-4 sm:px-6 lg:px-8">
      <div class="grid gap-6 rounded-3xl border border-slate-200 bg-white p-5 shadow-sm lg:grid-cols-[1.02fr_1fr] sm:p-6 lg:p-8">
        <div>
          <div class="relative flex min-h-[360px] items-center justify-center rounded-2xl border border-slate-200 bg-slate-50 p-4 sm:min-h-[420px]">
            <img :src="currentImage" :alt="product.name || 'product image'" class="max-h-[460px] w-auto object-contain" />
            <div class="absolute left-4 top-4 flex flex-wrap gap-2">
              <span v-if="isNew" class="rounded-full bg-emerald-100 px-2.5 py-1 text-[11px] font-bold uppercase tracking-wide text-emerald-700">New</span>
              <span v-if="product.stock <= 5" class="rounded-full bg-amber-100 px-2.5 py-1 text-[11px] font-bold uppercase tracking-wide text-amber-700">Low stock</span>
              <span v-if="(Number(product.rating) || 0) >= 4.5" class="rounded-full bg-sky-100 px-2.5 py-1 text-[11px] font-bold uppercase tracking-wide text-sky-700">Top rated</span>
            </div>
          </div>

          <div class="mt-3 flex flex-wrap gap-2">
            <button
              v-for="(img, idx) in galleryImages"
              :key="idx"
              type="button"
              :class="[
                'flex h-16 w-16 items-center justify-center rounded-xl border bg-white p-1.5 transition',
                img === currentImage ? 'border-sky-400 ring-2 ring-sky-100' : 'border-slate-200 hover:border-slate-300',
              ]"
              @click="currentImage = img"
            >
              <img :src="img" :alt="product.name + ' thumbnail ' + (idx + 1)" class="h-full w-full object-contain" />
            </button>
          </div>
        </div>

        <div>
          <h1 class="text-2xl font-black tracking-tight text-slate-900 sm:text-3xl">{{ product.name }}</h1>

          <div class="mt-3 flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-1 text-amber-500">
              <span v-for="n in 5" :key="n" class="text-base">{{ n <= normalizedRating(product.rating) ? '★' : '☆' }}</span>
              <span class="ml-2 text-xs font-semibold text-slate-500">{{ Number(product.rating || 0).toFixed(1) }} / 5</span>
            </div>
            <div class="text-xs font-medium text-slate-500">SKU #{{ product.id }}</div>
          </div>

          <div class="mt-4 flex flex-wrap items-center gap-4">
            <p class="text-3xl font-black text-slate-900">₹{{ formatPrice(product.price) }}</p>
            <div :class="['inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-semibold', product.stock > 0 ? 'bg-emerald-100 text-emerald-700' : 'bg-rose-100 text-rose-700']">
              <span>{{ product.stock > 0 ? 'In stock' : 'Out of stock' }}</span>
            </div>
          </div>

          <p class="mt-4 text-sm leading-relaxed text-slate-600">{{ product.description }}</p>

          <div class="mt-5 max-w-[145px]">
            <label class="mb-2 block text-xs font-bold uppercase tracking-[0.12em] text-slate-500" for="qty">Quantity</label>
            <div class="inline-flex w-fit items-center overflow-hidden rounded-xl border border-slate-300">
              <button type="button" class="h-8 w-8 bg-slate-50 text-sm font-bold text-slate-700 disabled:opacity-50" @click="decQty" :disabled="quantity <= 1">−</button>
              <input id="qty" type="number" v-model.number="quantity" min="1" :max="maxQty" class="h-8 w-10 border-0 text-center text-xs font-semibold text-slate-800 [appearance:textfield] focus:outline-none [&::-webkit-inner-spin-button]:appearance-none [&::-webkit-outer-spin-button]:appearance-none" />
              <button type="button" class="h-8 w-8 bg-slate-50 text-sm font-bold text-slate-700 disabled:opacity-50" @click="incQty" :disabled="quantity >= maxQty">+</button>
            </div>
          </div>

          <div class="mt-6 flex flex-wrap gap-3">
            <button
              type="button"
              class="inline-flex items-center rounded-xl bg-slate-900 px-5 py-3 text-sm font-bold text-white transition hover:bg-slate-800 disabled:cursor-not-allowed disabled:opacity-60"
              :disabled="!canBuy"
              @click="addToCart"
            >
              Add to cart
            </button>
            <button
              type="button"
              class="inline-flex items-center rounded-xl border border-slate-300 bg-white px-5 py-3 text-sm font-bold text-slate-700 transition hover:bg-slate-50 disabled:cursor-not-allowed disabled:opacity-60"
              :disabled="!canBuy"
              @click="buyNow"
            >
              Buy now
            </button>
          </div>

          <div class="mt-5 grid gap-2 sm:grid-cols-3">
            <div class="rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-medium text-slate-600">Fast Delivery</div>
            <div class="rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-medium text-slate-600">Secure Payment</div>
            <div class="rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-medium text-slate-600">Easy Returns</div>
          </div>
        </div>
      </div>

      <section v-if="specEntries.length" class="mt-8 rounded-3xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
        <h2 class="text-xl font-black tracking-tight text-slate-900">Specifications</h2>
        <div class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
          <div v-for="entry in specEntries" :key="entry.key" class="rounded-xl border border-slate-200 bg-slate-50 px-4 py-3">
            <div class="text-xs font-bold uppercase tracking-[0.08em] text-slate-500">{{ entry.label }}</div>
            <div class="mt-1 text-sm font-medium text-slate-800">{{ entry.value }}</div>
          </div>
        </div>
      </section>

      <!-- =================== REVIEWS =================== -->
      <section class="mt-8 rounded-3xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
        <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
          <div>
            <h2 class="text-xl font-black tracking-tight text-slate-900">Reviews &amp; Ratings</h2>
            <p class="mt-0.5 text-sm text-slate-500">
              {{ reviews.total }} review{{ reviews.total !== 1 ? 's' : '' }}
              <template v-if="reviews.average_rating"> · Avg {{ reviews.average_rating }}/5</template>
            </p>
          </div>
          <div v-if="reviews.average_rating" class="flex items-center gap-1 text-amber-500 text-lg">
            <span v-for="n in 5" :key="n">{{ n <= Math.round(reviews.average_rating) ? '★' : '☆' }}</span>
          </div>
        </div>

        <!-- Write / Edit review form -->
        <div v-if="isLoggedIn" class="mb-6 rounded-2xl border border-slate-200 bg-slate-50 p-4">
          <h3 class="mb-3 text-sm font-bold text-slate-700">{{ reviews.userReview ? 'Edit your review' : 'Write a review' }}</h3>

          <div class="mb-3 flex items-center gap-1">
            <button
              v-for="n in 5"
              :key="n"
              type="button"
              class="text-2xl transition hover:scale-110"
              :class="n <= reviewForm.rating ? 'text-amber-400' : 'text-slate-300'"
              @click="reviewForm.rating = n"
            >★</button>
            <span class="ml-2 text-xs text-slate-500">{{ reviewForm.rating ? reviewForm.rating + '/5' : 'Tap to rate' }}</span>
          </div>

          <textarea
            v-model.trim="reviewForm.comment"
            rows="3"
            placeholder="Share your experience with this product... (optional)"
            class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm text-slate-800 focus:border-sky-400 focus:outline-none focus:ring-2 focus:ring-sky-100"
          ></textarea>

          <div class="mt-3 flex flex-wrap items-center gap-2">
            <button
              type="button"
              class="rounded-xl bg-slate-900 px-4 py-2 text-sm font-bold text-white transition hover:bg-slate-800 disabled:opacity-50"
              :disabled="!reviewForm.rating || reviewForm.submitting"
              @click="submitReview"
            >{{ reviewForm.submitting ? 'Submitting...' : (reviews.userReview ? 'Update Review' : 'Submit Review') }}</button>

            <button
              v-if="reviews.userReview"
              type="button"
              class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-2 text-sm font-bold text-rose-700 transition hover:bg-rose-100"
              @click="deleteReview"
            >Delete my review</button>

            <span v-if="reviewForm.error" class="text-xs font-medium text-rose-600">{{ reviewForm.error }}</span>
          </div>
        </div>
        <div v-else class="mb-6 rounded-2xl border border-dashed border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-500">
          <router-link to="/login" class="font-semibold text-sky-700 hover:text-sky-900">Log in</router-link> to leave a review.
        </div>

        <!-- Reviews list -->
        <div v-if="reviews.loading" class="space-y-3">
          <div v-for="i in 3" :key="i" class="animate-pulse rounded-2xl border border-slate-100 bg-slate-50 p-4">
            <div class="h-3 w-24 rounded bg-slate-200"></div>
            <div class="mt-2 h-3 w-48 rounded bg-slate-100"></div>
          </div>
        </div>

        <div v-else-if="reviews.list.length" class="space-y-4">
          <article
            v-for="review in reviews.list"
            :key="review.id"
            class="rounded-2xl border border-slate-100 bg-slate-50 p-4"
          >
            <div class="flex flex-wrap items-center justify-between gap-2">
              <div class="flex items-center gap-2">
                <span class="flex h-8 w-8 items-center justify-center rounded-full bg-slate-200 text-xs font-bold text-slate-700">
                  {{ (review.user?.name || '?').charAt(0).toUpperCase() }}
                </span>
                <div>
                  <p class="text-sm font-bold text-slate-800">{{ review.user?.name || 'Anonymous' }}</p>
                  <p class="text-xs text-slate-400">{{ formatReviewDate(review.created_at) }}</p>
                </div>
              </div>
              <div class="flex items-center gap-0.5 text-amber-400">
                <span v-for="n in 5" :key="n" class="text-sm">{{ n <= review.rating ? '★' : '☆' }}</span>
                <span class="ml-1 text-xs text-slate-500">{{ review.rating }}/5</span>
              </div>
            </div>
            <p v-if="review.comment" class="mt-3 text-sm leading-relaxed text-slate-700">{{ review.comment }}</p>
          </article>
        </div>

        <p v-else class="text-sm text-slate-400">No reviews yet. Be the first to review this product!</p>
      </section>
      <!-- ================================================ -->

      <section v-if="related.length" class="mt-8 rounded-3xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
        <div class="mb-4 flex items-center justify-between gap-2">
          <h2 class="text-xl font-black tracking-tight text-slate-900">Related Products</h2>
          <button type="button" class="text-sm font-semibold text-sky-700 hover:text-sky-900" @click="$router.push('/products')">View all</button>
        </div>

        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
          <article
            v-for="r in related"
            :key="r.id"
            class="group cursor-pointer overflow-hidden rounded-2xl border border-slate-200 bg-white p-3 transition hover:-translate-y-1 hover:shadow-md"
            @click="goTo(r.id)"
          >
            <div class="flex h-40 items-center justify-center rounded-xl bg-slate-50 p-2">
              <img :src="r.image" :alt="r.name" class="max-h-full w-auto object-contain" />
            </div>
            <h3 class="mt-3 min-h-[2.5rem] text-sm font-semibold text-slate-800">{{ r.name }}</h3>
            <div class="mt-2 flex items-center justify-between">
              <p class="text-sm font-black text-slate-900">₹{{ formatPrice(r.price) }}</p>
              <div class="text-xs text-amber-500">{{ normalizedRating(r.rating) }}★</div>
            </div>
          </article>
        </div>
      </section>

      <transition name="toast-fade">
        <div class="toast success" v-if="toast.type === 'success'">{{ toast.message }}</div>
      </transition>
      <transition name="toast-fade">
        <div class="toast error" v-if="toast.type === 'error'">{{ toast.message }}</div>
      </transition>
    </div>

    <div v-else class="mx-auto grid min-h-[60vh] w-full max-w-7xl place-items-center px-4 sm:px-6 lg:px-8">
      <div v-if="loading" class="rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm font-medium text-slate-700 shadow-sm">Loading product...</div>
      <div v-else class="max-w-md rounded-2xl border border-slate-200 bg-white p-6 text-center shadow-sm">
        <h3 class="text-lg font-bold text-slate-900">Product not found</h3>
        <p class="mt-2 text-sm text-slate-600">We couldn't find what you're looking for. Try exploring other products.</p>
        <button
          type="button"
          class="mt-4 rounded-xl bg-slate-900 px-4 py-2 text-sm font-semibold text-white transition hover:bg-slate-800"
          @click="$router.push('/products')"
        >
          Browse Products
        </button>
      </div>
    </div>
  </section>
</template>

<script>
import api from "../../axios";

export default {
  name: 'ProductDetails',
  data() {
    return {
      product: null,
      related: [],
      currentImage: '',
      galleryImages: [],
      quantity: 1,
      loaded: false,
      loading: true,
      toast: { type: '', message: '' },
      reviews: {
        list: [],
        total: 0,
        average_rating: null,
        userReview: null,
        loading: false,
      },
      reviewForm: {
        rating: 0,
        comment: '',
        submitting: false,
        error: '',
      },
      skipReviewPrefill: false,
    };
  },
  computed: {
    isNew() {
      if (!this.product) return false;
      return !!this.product.is_new || false;
    },
    isLoggedIn() {
      return !!localStorage.getItem('token');
    },
    maxQty() {
      return Math.max(1, this.product?.stock || 1);
    },
    canBuy() {
      return this.product && this.product.stock > 0;
    },
    specEntries() {
      if (!this.product || !this.product.specifications) return [];
      try {
        const parsed =
          typeof this.product.specifications === 'string'
            ? JSON.parse(this.product.specifications)
            : this.product.specifications;

        const hiddenKeys = new Set([
          'gallery_images',
          '__gallery_images',
          'images',
          'thumbnails',
          'thumbnail',
          'gallery',
          'api_source',
        ]);

        if (Array.isArray(parsed)) {
          return parsed
            .map((row) => {
              if (!row || typeof row !== 'object') return null;

              const key = String(row.key || '').trim();
              if (!key || hiddenKeys.has(key.toLowerCase())) return null;

              const rawValue = row.value;
              if (rawValue === null || rawValue === undefined) return null;
              if (typeof rawValue === 'string' && !rawValue.trim()) return null;
              if (Array.isArray(rawValue) && rawValue.length === 0) return null;

              return {
                key,
                label: this.formatSpecKey(key),
                value: this.formatSpecValue(rawValue),
              };
            })
            .filter(Boolean);
        }

        return Object.entries(parsed || {})
          .filter(([key, val]) => {
            if (!key || hiddenKeys.has(String(key).toLowerCase())) return false;
            if (val === null || val === undefined) return false;
            if (typeof val === 'string' && !val.trim()) return false;
            if (Array.isArray(val) && val.length === 0) return false;
            return true;
          })
          .map(([key, val]) => ({
            key,
            label: this.formatSpecKey(key),
            value: this.formatSpecValue(val),
          }));
      } catch (e) {
        return [];
      }
    },
  },
  watch: {
    '$route.params.id': {
      handler() {
        this.init();
      },
    },
  },
  mounted() {
    this.init();
  },
  methods: {
    async init() {
      this.loaded = false;
      this.loading = true;
      this.product = null;
      this.related = [];
      this.quantity = 1;
      this.reviews = { list: [], total: 0, average_rating: null, userReview: null, loading: false };
      this.reviewForm = { rating: 0, comment: '', submitting: false, error: '' };
      await this.fetchProduct();
      if (this.product) {
        this.prepareGallery();
        this.fetchRelated();
        this.fetchReviews();
        document.title = `${this.product.name} | QuickComm`;
      }
      this.loading = false;
      this.loaded = !!this.product;
    },
    async fetchProduct() {
      try {
        const id = this.$route.params.id;
        const { data } = await api.get(`/products/${id}`);
        this.product = data;
      } catch (err) {
        console.error('Failed to load product', err);
        this.product = null;
      }
    },
    prepareGallery() {
      const specImages = this.extractGalleryFromSpecifications(this.product?.specifications)
      const imageFields = [
        this.product?.image,
        this.product?.images,
        this.product?.gallery,
        this.product?.thumbnails,
        specImages,
      ];

      const allImages = imageFields.flatMap((field) => this.extractImageList(field));
      this.galleryImages = [...new Set(allImages.filter(Boolean))];
      this.currentImage = this.galleryImages[0] || '';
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

        // Handle JSON array strings from backend storage.
        if (text.startsWith('[') && text.endsWith(']')) {
          try {
            const parsed = JSON.parse(text);
            if (Array.isArray(parsed)) {
              return parsed
                .map((item) => this.normalizeImagePath(item))
                .filter(Boolean);
            }
          } catch {
            // Fall through to comma split.
          }
        }

        // Handle comma-separated URL strings.
        if (text.includes(',')) {
          return text
            .split(',')
            .map((item) => this.normalizeImagePath(item.trim()))
            .filter(Boolean);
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
    async fetchRelated() {
      const targetCount = 8;
      const currentId = this.product?.id;
      const related = [];
      const seen = new Set([currentId]);

      const appendRelated = async (params = {}) => {
        if (related.length >= targetCount) return;

        try {
          const { data } = await api.get('/products', {
            params: {
              ...params,
              page: 1,
            },
          });

          const rows = Array.isArray(data?.data) ? data.data : [];
          rows.forEach((product) => {
            if (!product || seen.has(product.id)) return;
            seen.add(product.id);
            related.push(product);
          });
        } catch (err) {
          console.warn('Unable to load related products for params:', params, err);
        }
      };

      if (this.product?.subcategory_id) {
        await appendRelated({
          category_id: this.product?.category_id,
          subcategory_id: this.product.subcategory_id,
        });
      }

      if (related.length < targetCount && this.product?.category_id) {
        await appendRelated({ category_id: this.product.category_id });
      }

      if (related.length < targetCount) {
        await appendRelated({});
      }

      this.related = related.slice(0, targetCount);
    },
    formatPrice(v) {
      const n = Number(v) || 0;
      return n.toLocaleString('en-IN');
    },
    normalizedRating(v) {
      const n = Number(v) || 0;
      return Math.max(0, Math.min(5, Math.round(n)));
    },
    formatSpecKey(key) {
      const text = String(key || '').replace(/_/g, ' ').trim();
      if (!text) return 'Detail';

      return text
        .split(' ')
        .map((part) => part.charAt(0).toUpperCase() + part.slice(1))
        .join(' ');
    },
    formatSpecValue(value) {
      if (Array.isArray(value)) {
        return value
          .map((item) => this.formatSpecValue(item))
          .filter(Boolean)
          .join(', ');
      }

      if (value && typeof value === 'object') {
        return Object.entries(value)
          .map(([k, v]) => `${this.formatSpecKey(k)}: ${this.formatSpecValue(v)}`)
          .join(' | ');
      }

      if (typeof value === 'boolean') {
        return value ? 'Yes' : 'No';
      }

      return String(value);
    },
    incQty() {
      if (this.quantity < this.maxQty) this.quantity++;
    },
    decQty() {
      if (this.quantity > 1) this.quantity--;
    },

    /** -------------------- 🛒 CART -------------------- **/
    async addToCart() {
      if (!this.ensureAuth(false)) return false;
      try {
        const payload = {
          product_id: this.product.id,
          quantity: this.quantity,
        };
        const { data } = await api.post('/cart', payload);
        this.toastOk(data.message || 'Added to cart');
        return true;
      } catch (err) {
        console.error('Add to cart failed', err);
        if (err?.response?.status === 401) {
          this.redirectToLoginWithIntent(false);
          return false;
        }
        const msg = err?.response?.data?.message || 'Could not add to cart';
        this.toastFail(msg);
        return false;
      }
    },

    async buyNow() {
      if (!this.ensureAuth(true)) return;
      try {
        const added = await this.addToCart();
        if (!added) return;
        this.$router.push({ path: '/cart', query: { buy_now: '1' } });
      } catch {
        this.toastFail('Could not proceed to checkout');
      }
    },

    ensureAuth(goToCart = false) {
      const token = localStorage.getItem('token');
      if (!token) {
        this.redirectToLoginWithIntent(goToCart);
        return false;
      }
      return true;
    },

    redirectToLoginWithIntent(goToCart = false) {
      if (this.product?.id) {
        localStorage.setItem('pending_cart_action', JSON.stringify({
          product_id: this.product.id,
          quantity: this.quantity,
          go_to_cart: !!goToCart,
          buy_now: !!goToCart,
          created_at: Date.now(),
        }));
      }

      this.toastFail('Please login to continue');
      this.$router.push({
        path: '/login',
        query: { redirect: this.$route.fullPath },
      });
    },
    /** ------------------------------------------------- **/

    goTo(id) {
      this.$router.push({ name: 'productDetails', params: { id } });
    },
    async fetchReviews() {
      this.reviews.loading = true;
      try {
        const { data } = await api.get(`/products/${this.product.id}/reviews`);
        this.reviews.list = data.reviews || [];
        this.reviews.total = data.total || 0;
        this.reviews.average_rating = data.average_rating || null;

        // Pre-fill form if user already reviewed
        const token = localStorage.getItem('token');
        if (token) {
          const me = JSON.parse(localStorage.getItem('user') || '{}');
          const myReview = this.reviews.list.find(r => r.user?.id === me?.id || r.user_id === me?.id);
          if (myReview) {
            this.reviews.userReview = myReview;
            if (!this.skipReviewPrefill) {
              this.reviewForm.rating = myReview.rating;
              this.reviewForm.comment = myReview.comment || '';
            }
          }
        }

        // Update displayed rating on the product from live average
        if (data.average_rating && this.product) {
          this.product.rating = data.average_rating;
        }
      } catch (err) {
        console.warn('Failed to load reviews', err);
      } finally {
        this.reviews.loading = false;
        this.skipReviewPrefill = false;
      }
    },
    async submitReview() {
      this.reviewForm.submitting = true;
      this.reviewForm.error = '';
      try {
        const token = localStorage.getItem('token');
        const { data } = await api.post(
          `/products/${this.product.id}/reviews`,
          { rating: this.reviewForm.rating, comment: this.reviewForm.comment },
          { headers: { Authorization: `Bearer ${token}` } }
        );
        this.toastOk('Review submitted!');
        if (this.product) this.product.rating = data.average_rating;
        this.skipReviewPrefill = true;
        await this.fetchReviews();
        this.reviewForm.rating = 0;
        this.reviewForm.comment = '';
      } catch (err) {
        const msg = err?.response?.data?.message || err?.response?.data?.errors?.rating?.[0] || 'Failed to submit review.';
        this.reviewForm.error = msg;
      } finally {
        this.reviewForm.submitting = false;
      }
    },
    async deleteReview() {
      if (!confirm('Delete your review?')) return;
      this.reviewForm.submitting = true;
      this.reviewForm.error = '';
      try {
        const token = localStorage.getItem('token');
        await api.delete(`/products/${this.product.id}/reviews`, {
          headers: { Authorization: `Bearer ${token}` },
        });
        this.toastOk('Review deleted.');
        this.reviewForm.rating = 0;
        this.reviewForm.comment = '';
        this.reviews.userReview = null;
        await this.fetchReviews();
      } catch (err) {
        this.reviewForm.error = err?.response?.data?.message || 'Failed to delete review.';
      } finally {
        this.reviewForm.submitting = false;
      }
    },
    formatReviewDate(dateStr) {
      if (!dateStr) return '';
      const d = new Date(dateStr);
      if (isNaN(d.getTime())) return '';
      return d.toLocaleDateString('en-IN', { day: '2-digit', month: 'short', year: 'numeric' });
    },
    toastOk(message) {
      this.toast = { type: 'success', message };
      setTimeout(() => (this.toast = { type: '', message: '' }), 1800);
    },
    toastFail(message) {
      this.toast = { type: 'error', message };
      setTimeout(() => (this.toast = { type: '', message: '' }), 2200);
    },
  },
};
</script>


<style scoped>
.toast {
  position: fixed;
  left: 50%;
  transform: translateX(-50%);
  bottom: 22px;
  padding: 10px 14px;
  border-radius: 10px;
  color: #fff;
  font-weight: 700;
  box-shadow: 0 6px 16px rgba(0, 0, 0, .2);
  z-index: 9999;
}

.toast.success {
  background: #2dbf6a;
}

.toast.error {
  background: #e63d3f;
}

.toast-fade-enter-active,
.toast-fade-leave-active {
  transition: opacity .25s;
}

.toast-fade-enter-from,
.toast-fade-leave-to {
  opacity: 0;
}
</style>
