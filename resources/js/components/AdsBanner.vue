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
                :target="isExternal(safeTarget(b)) ? '_blank' : null"
                :rel="isExternal(safeTarget(b)) ? 'noopener noreferrer' : null"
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
        this.banners = (res.data || []).map((b) => ({
          id: b.id,
          title: b.title || '',
          tagline: b.tagline || '',
          image: b.image || '',
          product_id: b.product_id || null,
          target_url: b.target_url || '',
          offer_price: b.offer_price ?? b.offerPrice ?? null,
          price: b.price ?? null,
          ends_at: b.ends_at || null,
          raw: b,
        }));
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
    isExternal(url) {
      return /^https?:\/\//i.test(String(url || ''));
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
  margin: 2rem auto;
  background: linear-gradient(145deg, #f8fafc, #ffffff);
  border-radius: 1.2rem;
  border: 1px solid #e2e8f0;
  box-shadow: 0 8px 24px rgba(15, 23, 42, 0.06);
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
  padding: 1.8rem 2rem;
  gap: 1rem;
}

.slide-left img {
  width: 100%;
  max-width: 450px;
  border-radius: 1rem;
  border: 1px solid #e2e8f0;
  box-shadow: 0 10px 28px rgba(15, 23, 42, 0.08);
  object-fit: cover;
}

.slide-right {
  flex: 1;
  padding: 0 0.5rem;
}

.slide-right .tagline {
  font-size: 0.9rem;
  font-weight: 700;
  color: #0369a1;
  margin-bottom: 0.3rem;
  letter-spacing: 0.04em;
  text-transform: uppercase;
}

.slide-right .title {
  font-size: clamp(1.5rem, 4vw, 2.3rem);
  font-weight: 900;
  color: #0f172a;
  margin-bottom: 0.6rem;
  line-height: 1.15;
}

.meta-row .offer {
  font-size: 1.15rem;
  color: #0284c7;
  font-weight: 800;
  margin-bottom: 0.9rem;
}

.meta-row .price {
  font-size: 1.05rem;
  color: #334155;
  margin-bottom: 0.9rem;
  font-weight: 700;
}

.btn-buy {
  display: inline-block;
  background: #0f172a;
  color: #fff;
  padding: 0.62rem 1.4rem;
  border-radius: 9999px;
  text-decoration: none;
  font-weight: 700;
  transition: all 0.2s ease;
}

.btn-buy:hover {
  background: #0369a1;
}

.nav {
  position: absolute;
  top: 50%;
  transform: translateY(-50%);
  background: rgba(255, 255, 255, 0.94);
  border: 1px solid #e2e8f0;
  font-size: 2rem;
  color: #0f172a;
  padding: 0.4rem 0.78rem;
  border-radius: 50%;
  cursor: pointer;
  box-shadow: 0 4px 12px rgba(15, 23, 42, 0.12);
  z-index: 10;
}
.nav:hover { background: #f8fafc; }
.nav.prev { left: 15px; }
.nav.next { right: 15px; }

.dots {
  text-align: center;
  margin: 0.9rem 0 0.65rem;
}

.dots button {
  width: 10px;
  height: 10px;
  margin: 0 5px;
  background: #cbd5e1;
  border: none;
  border-radius: 50%;
  cursor: pointer;
  transition: all 0.2s ease;
}
.dots button.active,
.dots button:hover {
  background: #0ea5e9;
}

.ads-placeholder {
  margin: 1.2rem auto;
  max-width: 1400px;
  border: 1px dashed #cbd5e1;
  border-radius: 0.9rem;
  background: #f8fafc;
  color: #64748b;
  text-align: center;
  padding: 1rem;
  font-size: 0.9rem;
}

@media (max-width: 900px) {
  .slide {
    flex-direction: column;
    align-items: stretch;
    padding: 1rem;
  }

  .slide-left img {
    max-width: 100%;
  }

  .slide-right {
    padding: 0;
  }

  .nav {
    display: none;
  }
}

</style>
