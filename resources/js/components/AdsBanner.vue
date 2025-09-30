<template>
  <section class="ads-banner" v-if="banners.length" @keydown.left.prevent="prev" @keydown.right.prevent="next" tabindex="0">
    <div class="banner-wrap" @mouseenter="pause" @mouseleave="resume" ref="wrap"
         @touchstart.passive="onTouchStart" @touchmove.passive="onTouchMove" @touchend="onTouchEnd">
      <button class="nav prev" @click="prev" aria-label="Previous slide">‹</button>

      <div class="viewport">
        <div class="track" :style="trackStyle">
          <div
            v-for="(b, idx) in banners"
            :key="b.id"
            class="slide"
            :aria-hidden="idx !== current"
          >
            <div class="slide-left">
              <img
                :src="b.image || placeholder"
                :alt="b.title || 'ad banner'"
                loading="lazy"
                @error="onImgError($event)"
              />
            </div>

            <div class="slide-right">
              <p v-if="b.tagline" class="tagline">{{ b.tagline }}</p>
              <h2 v-if="b.title" class="title">{{ b.title }}</h2>

              <div class="meta-row">
                <div v-if="b.offer_price" class="offer">Now: ₹{{ formatPrice(b.offer_price) }}</div>
                <div v-else-if="b.price" class="price">₹{{ formatPrice(b.price) }}</div>
                <!-- Example countdown hook - uncomment if your back-end returns ends_at -->
                <!-- <div v-if="remaining[idx] !== undefined" class="countdown">Ends in: {{ remaining[idx] }}</div> -->
              </div>

              <a
                v-if="b.product_id || b.target_url"
                :href="safeTarget(b)"
                class="btn-buy"
                target="_blank"
                rel="noopener noreferrer"
                @click="trackClick(b)"
              >
                Buy Now →
              </a>
            </div>
          </div>
        </div>
      </div>

      <button class="nav next" @click="next" aria-label="Next slide">›</button>
    </div>

    <div class="dots" role="tablist" aria-label="Slide dots">
      <button
        v-for="(b, idx) in banners"
        :key="b.id"
        :class="{ active: idx === current }"
        @click="goTo(idx)"
        :aria-selected="idx === current"
        role="tab"
      ></button>
    </div>
  </section>

  <div v-else class="ads-placeholder">No banners available</div>
</template>

<script>
import api from '../axios'; // keep your import path

export default {
  name: 'AdsBanner',
  data() {
    return {
      banners: [],
      current: 0,
      intervalId: null,
      intervalTime: 5000,
      startX: 0,
      deltaX: 0,
      placeholder: '/images/placeholder-banner.png', // change if you have one
      // remaining: [] // optional: for countdown times per slide
    };
  },
  computed: {
    trackStyle() {
      const pct = -(this.current * 100);
      const translate = `translateX(${pct}%)`;
      return {
        transform: translate,
        transition: 'transform 500ms cubic-bezier(.22,.9,.3,1)'
      };
    },
  },
  mounted() {
    this.fetchBanners();
    this.startAutoSlide();
    // keyboard focus support: element is focusable via tabindex="0"
    // Optional: you can auto-focus: this.$el.focus();
  },
  beforeUnmount() {
    this.clearAutoSlide();
    // clear any other timers or listeners if added
  },
  methods: {
    async fetchBanners() {
  try {
    const res = await api.get('/ads/banners');
    this.banners = (res.data || []).map(b => ({
      id: b.id,
      title: b.title || '',
      tagline: b.tagline || '',
      image: b.image || '',
      product_id: b.product_id || null,
      target_url: b.target_url || '',
      offer_price: b.offer_price ?? b.offerPrice ?? null,
      price: b.price ?? null,
      ends_at: b.ends_at || null,
      raw: b
    }));
    console.log('banners fetched', this.banners); // <— put it here
  } catch (err) {
    console.error('Failed to load banners', err);
  }
},

    /* Navigation */
    goTo(i) { this.current = i; },
    prev() { if (!this.banners.length) return; this.current = (this.current - 1 + this.banners.length) % this.banners.length; },
    next() { if (!this.banners.length) return; this.current = (this.current + 1) % this.banners.length; },

    /* Auto slide (important: keep arrow fn to preserve `this`) */
    startAutoSlide() {
      this.clearAutoSlide();
      this.intervalId = setInterval(() => this.next(), this.intervalTime);
    },
    clearAutoSlide() {
      if (this.intervalId) {
        clearInterval(this.intervalId);
        this.intervalId = null;
      }
    },
    pause() { this.clearAutoSlide(); },
    resume() { this.startAutoSlide(); },

    /* Safety helpers */
    safeTarget(b) {
      if (b.target_url) return b.target_url;
      if (b.product_id) return `/product/${b.product_id}`;
      return '#';
    },

    /* Track click (call your tracking endpoint) */
    async trackClick(b) {
      try {
        if (!b || !b.id) return;
        // best-effort: fire & forget
        api.post(`/ads/${b.id}/click`).catch(() => {});
      } catch (e) {
        console.log(e);
      }
    },

    /* Image fallback */
    onImgError(ev) {
      ev.target.src = this.placeholder;
    },

    /* Price formatting */
    formatPrice(v) {
      if (v === null || v === undefined) return '';
      // ensure number formatting (no external libs)
      return Number(v).toLocaleString('en-IN');
    },

    /* Touch handlers for swipe */
    onTouchStart(e) {
      this.startX = e.touches[0].clientX;
      this.deltaX = 0;
      this.pause();
    },
    onTouchMove(e) {
      if (!e.touches || !e.touches.length) return;
      this.deltaX = e.touches[0].clientX - this.startX;
    },
    onTouchEnd() {
      const threshold = 60; 
      if (this.deltaX > threshold) this.prev();
      else if (this.deltaX < -threshold) this.next();
      this.deltaX = 0;
      this.resume();
    },
  }
};
</script>

<style scoped>
.ads-banner {
  width: 100%;
  max-width: 1400px;
  margin: 40px auto;
  background: linear-gradient(135deg, #fff, #ffecec);
  border-radius: 16px;
  box-shadow: 0 8px 24px rgba(0,0,0,0.05);
  position: relative;
  overflow: hidden;
}

.banner-wrap {
  position: relative;
}

.viewport {
  overflow: hidden;
  width: 100%;
}

.track {
  display: flex;
  transition: transform 0.6s ease-in-out;
}

.slide {
  flex: 0 0 100%;
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 30px 40px;
}

.slide-left img {
  width: 100%;
  max-width: 450px;
  border-radius: 16px;
  box-shadow: 0 8px 24px rgba(0, 0, 0, 0.1);
  object-fit: cover;
}

.slide-right {
  flex: 1;
  padding: 0 30px;
}

.slide-right .tagline {
  font-size: 16px;
  font-weight: 500;
  color: #666;
  margin-bottom: 6px;
}

.slide-right .title {
  font-size: 40px;
  font-weight: 700;
  color: #ff4d4f;
  margin-bottom: 14px;
}

.meta-row .offer {
  font-size: 22px;
  color: #ff4d4f;
  font-weight: bold;
  margin-bottom: 16px;
}

.meta-row .price {
  font-size: 20px;
  color: #444;
  margin-bottom: 16px;
}

.btn-buy {
  display: inline-block;
  background: #ff4d4f;
  color: #fff;
  padding: 10px 35px;
  border-radius: 40px;
  text-decoration: none;
  font-weight: 600;
  transition: all 0.3s ease;
}

.btn-buy:hover {
  background: #fff;
  color: #ff4d4f;
  border: 2px solid #ff4d4f;
}

.nav {
  position: absolute;
  top: 50%;
  transform: translateY(-50%);
  background: rgba(255,255,255,0.9);
  border: none;
  font-size: 2rem;
  color: #ff4d4f;
  padding: 8px 14px;
  border-radius: 50%;
  cursor: pointer;
  box-shadow: 0 4px 12px rgba(0,0,0,0.1);
  z-index: 10;
}
.nav.prev { left: 15px; }
.nav.next { right: 15px; }

.dots {
  text-align: center;
  margin: 20px 0 10px;
}

.dots button {
  width: 12px;
  height: 12px;
  margin: 0 6px;
  background: #ccc;
  border: none;
  border-radius: 50%;
  cursor: pointer;
  transition: background 0.3s ease;
}
.dots button.active,
.dots button:hover {
  background: #ff4d4f;
}

</style>
