<template>

  <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/font-awesome/4.7.0/css/font-awesome.min.css" />


  <div class="product-details-page" v-if="loaded && product">
    

    <div class="product-layout">
      <!-- Left: Gallery -->
      <div class="gallery">
        <div class="main-image">
          <img :src="currentImage" :alt="product.name || 'product image'" />
          <div class="badges">
            <span v-if="isNew" class="badge new">New</span>
            <span v-if="product.stock <= 5" class="badge low">Low Stock</span>
            <span v-if="product.rating >= 4.5" class="badge best">Best Rated</span>
          </div>
        </div>
        <div class="thumbs">
          <button v-for="(img, idx) in galleryImages" :key="idx" :class="['thumb', { active: img === currentImage }]"
            @click="currentImage = img">
            <img :src="img" :alt="product.name + ' thumbnail ' + (idx + 1)" />
          </button>
        </div>
      </div>

      <!-- Right: Info -->
      <div class="info">
        <h1 class="title">{{ product.name }}</h1>

        <div class="meta-row">
          <div class="rating">
            <i v-for="n in 5" :key="n" class="fa"
              :class="n <= Math.round(product.rating) ? 'fa-star' : 'fa-star-o'"></i>
            <span class="rating-text">{{ product.rating?.toFixed(1) || '—' }} / 5</span>
          </div>
          <div class="sku">#{{ product.id }}</div>
        </div>

        <div class="price-stock">
          <div class="price">₹{{ formatPrice(product.price) }}</div>
          <div :class="['stock', { 'in-stock': product.stock > 0, 'out-of-stock': product.stock === 0 }]">
            <i class="fa" :class="product.stock > 0 ? 'fa-check-circle' : 'fa-times-circle'"></i>
            <span>{{ product.stock > 0 ? 'In Stock' : 'Out of Stock' }}</span>
          </div>
        </div>

        <p class="desc">{{ product.description }}</p>

        <div class="selectors">
          <label class="qty-label" for="qty">Quantity</label>
          <div class="qty-control">
            <button class="qty-btn" @click="decQty" :disabled="quantity <= 1">−</button>
            <input id="qty" type="number" v-model.number="quantity" min="1" :max="maxQty" />
            <button class="qty-btn" @click="incQty" :disabled="quantity >= maxQty">＋</button>
          </div>
        </div>

        <div class="cta">
          <button class="btn primary" :disabled="!canBuy" @click="addToCart">
            <i class="fa fa-shopping-cart"></i> Add to Cart
          </button>
          <button class="btn ghost" :disabled="!canBuy" @click="buyNow">
            <i class="fa fa-bolt"></i> Buy Now
          </button>
        </div>

        <div class="trust">
          <div><i class="fa fa-truck"></i> Fast Delivery</div>
          <div><i class="fa fa-shield"></i> Secure Payment</div>
          <div><i class="fa fa-refresh"></i> Easy Returns</div>
        </div>
      </div>
    </div>

    <!-- Specifications -->
    <section class="specs" v-if="specEntries.length">
      <h2>Specifications</h2>
      <div class="spec-grid">
        <div class="spec" v-for="[key, val] in specEntries" :key="key">
          <div class="k">{{ key }}</div>
          <div class="v">{{ val }}</div>
        </div>
      </div>
    </section>


    <!-- Related products -->
    <section class="related" v-if="related.length">
      <div class="related-head">
        <h2>Related Products</h2>
        <button class="mini-link" @click="$router.push('/products')">View all</button>
      </div>
      <div class="related-grid">
        <div class="card" v-for="r in related" :key="r.id" @click="goTo(r.id)">
          <img :src="r.image" :alt="r.name" />
          <div class="card-body">
            <h3>{{ r.name }}</h3>
            <div class="card-row">
              <div class="rp">₹{{ formatPrice(r.price) }}</div>
              <div class="rr">
                <i v-for="n in 5" :key="n" class="fa" :class="n <= Math.round(r.rating) ? 'fa-star' : 'fa-star-o'"></i>
              </div>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- Toasts -->
    <transition name="toast-fade">
      <div class="toast success" v-if="toast.type === 'success'">{{ toast.message }}</div>
    </transition>
    <transition name="toast-fade">
      <div class="toast error" v-if="toast.type === 'error'">{{ toast.message }}</div>
    </transition>
  </div>

  <!-- Loading / Error states -->
  <div v-else class="state-wrap">
    <div v-if="loading" class="loader">Loading product…</div>
    <div v-else class="error-box">
      <h3>Product not found</h3>
      <p>We couldn't find what you're looking for. Try exploring other products.</p>
      <button class="btn" @click="$router.push('/products')">Browse Products</button>
    </div>
  </div>
</template>

<script>
import axios from 'axios';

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
    };
  },
  computed: {
    isNew() {
      if (!this.product) return false;
      return !!this.product.is_new || false;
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

        return Object.entries(parsed || {});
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
      await this.fetchProduct();
      if (this.product) {
        this.prepareGallery();
        this.fetchRelated();
        document.title = `${this.product.name} | QuickComm`;
      }
      this.loading = false;
      this.loaded = !!this.product;
    },
    async fetchProduct() {
      try {
        const id = this.$route.params.id;
        const { data } = await axios.get(
          `http://127.0.0.1:8000/api/products/${id}`
        );
        this.product = data;
      } catch (err) {
        console.error('Failed to load product', err);
        this.product = null;
      }
    },
    prepareGallery() {
      const base = this.product?.image ? [this.product.image] : [];
      this.galleryImages = [...new Set(base)];
      this.currentImage = this.galleryImages[0] || '';
    },
    async fetchRelated() {
      try {
        const params = { category_id: this.product.category_id, page: 1 };
        const { data } = await axios.get(
          'http://127.0.0.1:8000/api/products',
          { params }
        );
        this.related = (data?.data || [])
          .filter((p) => p.id !== this.product.id)
          .slice(0, 8);
      } catch (err) {
        console.warn('Unable to load related products', err);
      }
    },
    formatPrice(v) {
      const n = Number(v) || 0;
      return n.toLocaleString('en-IN');
    },
    incQty() {
      if (this.quantity < this.maxQty) this.quantity++;
    },
    decQty() {
      if (this.quantity > 1) this.quantity--;
    },

    /** -------------------- 🛒 CART -------------------- **/
    async addToCart() {
      if (!this.ensureAuth()) return;
      try {
        const token = localStorage.getItem('token');
        const payload = {
          product_id: this.product.id,
          quantity: this.quantity,
        };
        const { data } = await axios.post(
          'http://127.0.0.1:8000/api/cart',
          payload,
          {
            headers: { Authorization: `Bearer ${token}` },
          }
        );
        this.toastOk(data.message || 'Added to cart');
      } catch (err) {
        console.error('Add to cart failed', err);
        const msg = err?.response?.data?.message || 'Could not add to cart';
        this.toastFail(msg);
      }
    },

    async buyNow() {
      if (!this.ensureAuth()) return;
      try {
        await this.addToCart();
        this.$router.push('/cart');
      } catch {
        this.toastFail('Could not proceed to checkout');
      }
    },

    ensureAuth() {
      const token = localStorage.getItem('token');
      if (!token) {
        this.toastFail('Please login to continue');
        this.$router.push({
          path: '/login',
          query: { redirect: this.$route.fullPath },
        });
        return false;
      }
      return true;
    },
    /** ------------------------------------------------- **/

    goTo(id) {
      this.$router.push({ name: 'productDetails', params: { id } });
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
.product-details-page {
  max-width: 1200px;
  margin: 24px auto 40px;
  padding: 0 20px;
}

/* Breadcrumbs */
.breadcrumbs {
  display: flex;
  gap: 8px;
  align-items: center;
  font-size: 13px;
  margin-bottom: 14px;
}

.breadcrumbs a {
  color: #666;
  text-decoration: none;
}

.breadcrumbs a:hover {
  color: #ff4d4f;
}

.breadcrumbs .current {
  color: #111;
}

/* Layout */
.product-layout {
  display: grid;
  grid-template-columns: 1.05fr 1fr;
  gap: 28px;
}

/* Gallery */
.gallery .main-image {
  position: relative;
  background: #fff;
  border-radius: 14px;
  box-shadow: 0 2px 10px rgba(0, 0, 0, 0.08);
  display: grid;
  place-items: center;
  padding: 20px;
  min-height: 380px;
}

.gallery .main-image img {
  width: 100%;
  max-width: 520px;
  max-height: 460px;
  object-fit: contain;
  transition: transform .35s ease;
}

.gallery .main-image:hover img {
  transform: scale(1.03);
}

.badges {
  position: absolute;
  left: 16px;
  top: 16px;
  display: flex;
  gap: 8px;
}

.badge {
  padding: 6px 10px;
  border-radius: 999px;
  font-size: 12px;
  font-weight: 600;
  color: #fff;
}

.badge.new {
  background: #2dbf6a;
}

.badge.low {
  background: #ff9800;
}

.badge.best {
  background: #3f51b5;
}

.thumbs {
  display: flex;
  gap: 10px;
  margin-top: 12px;
  flex-wrap: wrap;
}

.thumb {
  background: #fff;
  border: 1px solid #eee;
  border-radius: 10px;
  padding: 6px;
  width: 70px;
  height: 70px;
  display: grid;
  place-items: center;
  cursor: pointer;
  transition: .25s ease;
}

.thumb img {
  width: 100%;
  height: 100%;
  object-fit: contain;
}

.thumb.active,
.thumb:hover {
  border-color: #ff4d4f;
  box-shadow: 0 0 0 3px rgba(255, 77, 79, 0.15);
}

/* Info */
.info .title {
  font-size: 26px;
  font-weight: 700;
  color: #222;
  margin: 6px 0 8px;
}

.meta-row {
  display: flex;
  align-items: center;
  justify-content: space-between;
  margin-bottom: 8px;
}

.rating {
  display: flex;
  align-items: center;
  gap: 6px;
  color: #fadb14;
}

.rating .rating-text {
  color: #555;
  margin-left: 6px;
  font-size: 13px;
}

.sku {
  color: #888;
  font-size: 12px;
}

.price-stock {
  display: flex;
  align-items: center;
  gap: 16px;
  margin: 10px 0 12px;
}

.price {
  font-size: 28px;
  font-weight: 800;
  color: #ff4d4f;
}

.stock {
  display: flex;
  align-items: center;
  gap: 6px;
  font-weight: 600;
}

.stock.in-stock {
  color: #2dbf6a;
}

.stock.out-of-stock {
  color: #d9534f;
}

.desc {
  color: #444;
  line-height: 1.6;
  margin: 12px 0 18px;
}

.selectors {
  display: grid;
  grid-template-columns: auto 1fr;
  align-items: center;
  gap: 10px 14px;
  max-width: 210px;
}

.qty-label {
  font-weight: 600;
  color: #333;
}

.qty-control {
  display: flex;
  align-items: center;
  border: 1px solid #ddd;
  border-radius: 10px;
  overflow: hidden;
}

.qty-control input {
  width: 72px;
  height: 38px;
  border: 0;
  text-align: center;
  font-size: 16px;
  outline: none;
}

.qty-btn {
  width: 40px;
  height: 38px;
  border: 0;
  background: #f7f7f7;
  cursor: pointer;
  font-size: 18px;
}

.qty-btn:disabled {
  opacity: .5;
  cursor: not-allowed;
}

.cta {
  display: flex;
  gap: 12px;
  margin: 16px 0;
  flex-wrap: wrap;
}

.btn {
  border: none;
  border-radius: 10px;
  padding: 10px 16px;
  cursor: pointer;
  font-weight: 700;
  box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
}

.btn.primary {
  background: #ff4d4f;
  color: #fff;
}

.btn.primary:hover {
  background: #e63d3f;
}

.btn.ghost {
  background: #fff;
  color: #ff4d4f;
  border: 1px solid #ff4d4f;
}

.btn.ghost:hover {
  background: #fff6f6;
}

.trust {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 10px;
  margin-top: 8px;
}

.trust>div {
  background: #fafafa;
  padding: 10px 12px;
  border-radius: 12px;
  color: #555;
  display: flex;
  gap: 8px;
  align-items: center;
}

/* Specs */
.specs {
  margin-top: 28px;
}

.specs h2 {
  font-size: 20px;
  color: #222;
  margin-bottom: 12px;
}

.spec-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
  gap: 10px;
}

.spec {
  background: #fff;
  border: 1px solid #eee;
  border-radius: 12px;
  padding: 12px;
}

.spec .k {
  font-weight: 600;
  color: #555;
  margin-bottom: 4px;
}

.spec .v {
  color: #333;
}

/* Related */
.related {
  margin-top: 34px;
}

.related-head {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 12px;
}

.related-head h2 {
  font-size: 20px;
  margin: 0;
}

.mini-link {
  background: transparent;
  border: none;
  color: #ff4d4f;
  cursor: pointer;
}

.related-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
  gap: 16px;
}

.card {
  background: #fff;
  border-radius: 12px;
  box-shadow: 0 2px 8px rgba(0, 0, 0, .08);
  overflow: hidden;
  cursor: pointer;
  transition: .25s;
}

.card:hover {
  transform: translateY(-4px);
  box-shadow: 0 6px 16px rgba(0, 0, 0, .15);
}

.card img {
  width: 100%;
  height: 170px;
  object-fit: contain;
  background: #fff;
  padding: 10px;
}

.card-body {
  padding: 10px 12px;
}

.card-body h3 {
  font-size: 14px;
  color: #333;
  margin-bottom: 6px;
  height: 38px;
  overflow: hidden;
}

.card-row {
  display: flex;
  justify-content: space-between;
  align-items: center;
}

.rp {
  color: #ff4d4f;
  font-weight: 800;
}

.rr {
  color: #fadb14;
}

/* States */
.state-wrap {
  display: grid;
  place-items: center;
  min-height: 60vh;
}

.loader {
  padding: 16px 18px;
  background: #fff;
  border-radius: 12px;
  box-shadow: 0 2px 8px rgba(0, 0, 0, .08);
}

.error-box {
  text-align: center;
}

.error-box h3 {
  margin-bottom: 6px;
}

/* Toasts */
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

/* Responsive */
@media (max-width: 960px) {
  .product-layout {
    grid-template-columns: 1fr;
  }

  .gallery .main-image {
    min-height: 300px;
  }
}
</style>
