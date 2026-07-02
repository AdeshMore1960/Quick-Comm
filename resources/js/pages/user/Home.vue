<template>
  <section class="relative isolate overflow-hidden bg-slate-50 pb-14 pt-6 sm:pb-20 sm:pt-10">
    <div class="absolute inset-0 -z-10 bg-[radial-gradient(circle_at_top_right,rgba(56,189,248,0.12),transparent_48%),radial-gradient(circle_at_bottom_left,rgba(148,163,184,0.16),transparent_52%)]"></div>
    <div class="pointer-events-none absolute -right-24 top-10 -z-10 h-72 w-72 rounded-full bg-sky-200/30 blur-3xl"></div>
    <div class="pointer-events-none absolute -left-28 bottom-0 -z-10 h-72 w-72 rounded-full bg-slate-300/30 blur-3xl"></div>

    <div class="mx-auto w-full max-w-7xl px-4 sm:px-6 lg:px-8">
      <div class="overflow-hidden rounded-[1.9rem] border border-slate-200 bg-white shadow-[0_28px_80px_-50px_rgba(15,23,42,0.35)]">
        <div class="grid items-center gap-8 p-6 md:p-10 lg:grid-cols-2 xl:p-12">
          <div>
            <p class="inline-flex items-center rounded-full bg-sky-50 px-3 py-1 text-[11px] font-semibold uppercase tracking-[0.13em] text-sky-700">
              Fast Comm Marketplace
            </p>
            <h1 class="mt-4 text-4xl font-black leading-tight tracking-tight text-slate-900 sm:text-5xl">
              Discover products you'll actually love.
            </h1>
            <p class="mt-4 max-w-xl text-sm leading-relaxed text-slate-600 sm:text-base">
              Shop essentials, discover fresh deals, and track every order in one seamless experience.
            </p>

            <div class="mt-7 flex flex-wrap items-center gap-3">
              <router-link
                to="/products"
                class="inline-flex items-center rounded-xl bg-slate-900 px-5 py-3 text-sm font-bold text-white transition hover:bg-slate-800"
              >
                Explore products
              </router-link>
              <router-link
                to="/orders"
                class="inline-flex items-center rounded-xl border border-slate-300 bg-white px-5 py-3 text-sm font-semibold text-slate-700 transition hover:bg-slate-50"
              >
                Track orders
              </router-link>
            </div>

            <div class="mt-8 grid grid-cols-3 gap-3 text-center text-xs sm:max-w-md">
              <div class="rounded-xl border border-slate-200 bg-slate-50 px-3 py-3">
                <p class="font-bold text-slate-800">{{ homeStats.products }}</p>
                <p class="mt-1 text-slate-500">Products</p>
              </div>
              <div class="rounded-xl border border-slate-200 bg-slate-50 px-3 py-3">
                <p class="font-bold text-slate-800">{{ homeStats.categories }}</p>
                <p class="mt-1 text-slate-500">Categories</p>
              </div>
              <div class="rounded-xl border border-slate-200 bg-slate-50 px-3 py-3">
                <p class="font-bold text-slate-800">{{ homeStats.avgRating }}</p>
                <p class="mt-1 text-slate-500">Avg Rating</p>
              </div>
            </div>
          </div>

          <div class="relative">
            <div class="absolute -right-6 -top-6 h-24 w-24 rounded-2xl bg-sky-100 blur-2xl"></div>
            <img
              src="https://rsanimesh.github.io/images/image1.png"
              alt="Featured shopping hero"
              class="mx-auto w-full max-w-xl object-contain"
            />
          </div>
        </div>
      </div>

      <section class="mt-12 sm:mt-16">
        <h2 class="text-2xl font-black tracking-tight text-slate-900 sm:text-3xl">Why shoppers choose us</h2>
        <div class="mt-6 grid gap-5 md:grid-cols-3">
          <article
            v-for="feature in features"
            :key="feature.title"
            class="rounded-2xl border border-slate-200 bg-gradient-to-b from-white to-slate-50 p-6 shadow-sm"
          >
            <img :src="feature.icon" :alt="feature.title" class="h-14 w-14" />
            <h3 class="mt-4 text-lg font-bold text-slate-900">{{ feature.title }}</h3>
            <p class="mt-2 text-sm text-slate-600">{{ feature.description }}</p>
          </article>
        </div>
      </section>

      <section class="mt-12 sm:mt-16">
        <div class="mb-6 flex items-end justify-between">
          <h2 class="text-2xl font-black tracking-tight text-slate-900 sm:text-3xl">Top products</h2>
          <router-link to="/products" class="text-sm font-semibold text-sky-700 hover:text-sky-900">Browse catalog</router-link>
        </div>
        <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
          <article
            v-for="product in latestProducts"
            :key="product.id"
            class="group overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm transition hover:-translate-y-1 hover:shadow-lg"
            @click="$router.push({ name: 'productDetails', params: { id: product.id } })"
          >
            <img :src="product.image" :alt="product.name" class="h-56 w-full object-cover" />
            <div class="p-4">
              <h3 class="text-sm font-semibold text-slate-800">{{ product.name }}</h3>
              <div class="mt-2 flex items-center justify-between">
                <p class="text-base font-bold text-slate-900">₹{{ formatPrice(product.price) }}</p>
                <p class="text-xs font-semibold text-amber-600">{{ normalizedRating(product.rating) }}★</p>
              </div>
            </div>
          </article>
        </div>
        <p v-if="!latestProducts.length" class="mt-3 text-sm text-slate-500">No products available yet.</p>
      </section>

      <section class="mt-12 sm:mt-16">
        <AdsBanner />
      </section>

      <section class="mt-12 sm:mt-16">
        <h2 class="text-2xl font-black tracking-tight text-slate-900 sm:text-3xl">What our users say</h2>
        <div class="mt-6 grid gap-5 md:grid-cols-3">
          <article
            v-for="testimonial in testimonials"
            :key="testimonial.name"
            class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm"
          >
            <p class="text-3xl leading-none text-sky-600">"</p>
            <p class="mt-3 text-sm leading-relaxed text-slate-600">{{ testimonial.text }}</p>
            <div class="mt-4 text-sm text-amber-500">★★★★★</div>
            <div class="mt-4 flex items-center gap-3">
              <img :src="testimonial.avatar" :alt="testimonial.name" class="h-10 w-10 rounded-full object-cover" />
              <p class="text-sm font-semibold text-slate-800">{{ testimonial.name }}</p>
            </div>
          </article>
        </div>
      </section>

      <section class="mt-12 sm:mt-16">
        <div class="mb-6 flex flex-wrap items-end justify-between gap-3">
          <div>
            <h2 class="text-2xl font-black tracking-tight text-slate-900 sm:text-3xl">Trusted by popular brands</h2>
            <p class="mt-1 text-sm text-slate-500">Top partners based on live products in your marketplace.</p>
          </div>
          <router-link to="/products" class="text-sm font-semibold text-sky-700 hover:text-sky-900">Explore all products</router-link>
        </div>

        <div v-if="brandPartners.length" class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
          <div
            v-for="brand in brandPartners"
            :key="brand.name"
            class="group flex items-center gap-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm transition hover:-translate-y-1 hover:border-slate-300 hover:shadow-md"
          >
            <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-slate-100 text-sm font-black text-slate-700">
              {{ brand.initials }}
            </div>

            <div class="min-w-0">
              <p class="truncate text-sm font-bold text-slate-900">{{ brand.name }}</p>
              <p class="text-xs text-slate-500">{{ brand.count }} product{{ brand.count > 1 ? 's' : '' }} live</p>
            </div>

            <span class="ml-auto rounded-full bg-sky-50 px-2 py-1 text-[11px] font-bold uppercase tracking-[0.08em] text-sky-700">
              Partner
            </span>
          </div>
        </div>

        <div v-else class="mt-6 grid grid-cols-2 gap-4 sm:grid-cols-3 md:grid-cols-5">
          <div
            v-for="logo in brandLogos"
            :key="logo"
            class="flex items-center justify-center rounded-xl border border-slate-200 bg-white p-4"
          >
            <img :src="logo" alt="Brand logo" class="h-8 object-contain grayscale transition hover:grayscale-0" />
          </div>
        </div>
        <p v-if="!brandPartners.length" class="mt-3 text-sm text-slate-500">Showing curated partner logos while live partner data is loading.</p>
      </section>
    </div>
  </section>
</template>

<script>
import api from "../../axios";
import AdsBanner from "../../components/AdsBanner.vue";

export default {
  name: "HomePage",
  components: {
    AdsBanner,
  },
  data() {
    return {
      catalogProducts: [],
      brandPartners: [],
      homeStats: {
        products: 0,
        categories: 0,
        avgRating: '0.0★',
      },
      features: [
        {
          title: "Fast Delivery",
          description: "Lightning-fast shipping to your doorstep.",
          icon: "https://cdn-icons-png.flaticon.com/512/9561/9561688.png",
        },
        {
          title: "Secure Payments",
          description: "Shop confidently with protected transactions.",
          icon: "https://img.icons8.com/color/96/online-payment-.png",
        },
        {
          title: "Best Deals",
          description: "Unlock exclusive offers and seasonal discounts.",
          icon: "https://img.icons8.com/color/96/discount.png",
        },
      ],
      latestProducts: [],
      testimonials: [
        {
          name: "Sean Parker",
          text: "The order flow is smooth and delivery tracking is super helpful.",
          avatar: "https://rsanimesh.github.io/images/user-1.png",
        },
        {
          name: "Mike Smith",
          text: "Pricing is fair and the checkout process feels secure and quick.",
          avatar: "https://rsanimesh.github.io/images/user-2.png",
        },
        {
          name: "Mabel Joe",
          text: "I love the variety. Finding what I need takes just a few clicks.",
          avatar: "https://rsanimesh.github.io/images/user-3.png",
        },
      ],
      brandLogos: [
        "https://rsanimesh.github.io/images/logo-godrej.png",
        "https://rsanimesh.github.io/images/logo-oppo.png",
        "https://rsanimesh.github.io/images/logo-coca-cola.png",
        "https://rsanimesh.github.io/images/logo-paypal.png",
        "https://rsanimesh.github.io/images/logo-philips.png",
      ],
    };
  },
  mounted() {
    this.fetchHomeData();
  },
  methods: {
    async fetchHomeData() {
      try {
        // Pull multiple pages so home data reflects actual catalog better than a single page.
        const maxPages = 5;
        let page = 1;
        let lastPage = 1;
        const list = [];

        while (page <= maxPages && page <= lastPage) {
          const { data } = await api.get('/products', { params: { page } });
          const rows = Array.isArray(data?.data) ? data.data : [];
          list.push(...rows);
          lastPage = Number(data?.last_page || 1);
          page += 1;
        }

        const unique = Array.from(new Map(list.map((item) => [item.id, item])).values());
        this.catalogProducts = unique;

        this.latestProducts = unique
          .slice()
          .sort((a, b) => {
            const ratingDiff = (Number(b?.rating) || 0) - (Number(a?.rating) || 0);
            if (ratingDiff !== 0) return ratingDiff;
            return new Date(b?.created_at || 0).getTime() - new Date(a?.created_at || 0).getTime();
          })
          .slice(0, 8)
          .map((item) => ({
            id: item.id,
            name: item.name || 'Product',
            price: Number(item.price || 0),
            rating: Number(item.rating || 0),
            image: item.image || 'https://via.placeholder.com/400x400?text=Product',
          }));

        this.buildBrandPartners(unique);
        this.buildHomeStats(unique);
      } catch (error) {
        console.error('Failed to fetch home data:', error);
        this.latestProducts = [];
        this.brandPartners = [];
        this.catalogProducts = [];
        this.buildHomeStats([]);
      }
    },
    buildBrandPartners(products) {
      const grouped = new Map();

      products.forEach((item) => {
        const sellerName = String(item?.seller?.name || '').trim();
        if (!sellerName) return;

        const prev = grouped.get(sellerName) || { count: 0 };
        grouped.set(sellerName, { count: prev.count + 1 });
      });

      this.brandPartners = Array.from(grouped.entries())
        .sort((a, b) => b[1].count - a[1].count)
        .slice(0, 6)
        .map(([name, meta]) => ({
          name,
          count: meta.count,
          initials: this.getInitials(name),
        }));
    },
    getInitials(name) {
      const parts = String(name || '').trim().split(/\s+/).filter(Boolean);
      if (!parts.length) return 'BR';
      if (parts.length === 1) return parts[0].slice(0, 2).toUpperCase();
      return (parts[0][0] + parts[1][0]).toUpperCase();
    },
    buildHomeStats(products) {
      const total = products.length;
      const categories = new Set(products.map((item) => Number(item?.category_id || 0)).filter(Boolean)).size;
      const ratings = products.map((item) => Number(item?.rating || 0)).filter((n) => n > 0);
      const avg = ratings.length ? ratings.reduce((sum, n) => sum + n, 0) / ratings.length : 0;

      this.homeStats = {
        products: total,
        categories,
        avgRating: `${avg.toFixed(1)}★`,
      };
    },
    formatPrice(value) {
      return (Number(value) || 0).toLocaleString('en-IN');
    },
    normalizedRating(value) {
      const n = Number(value) || 0;
      return Math.max(0, Math.min(5, Number(n.toFixed(1))));
    },
  },
};
</script>
