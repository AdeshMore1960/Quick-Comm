<template>
  <div class="cart-page">
    <h2>Your Shopping Cart 🛒</h2>

    <div v-if="cartItems.length > 0" class="cart-container">
      <div class="cart-item" v-for="(item, index) in cartItems" :key="index">
        <img :src="item.image" alt="product" class="item-image" />
        <div class="item-details">
          <h3>{{ item.name }}</h3>
          <p>Price: ₹{{ item.price }}</p>
          <div class="quantity-control">
            <button @click="decreaseQuantity(index)">−</button>
            <span>{{ item.quantity }}</span>
            <button @click="increaseQuantity(index)">+</button>
          </div>
          <button class="remove-btn" @click="removeItem(index)">Remove</button>
        </div>
      </div>

      <div class="cart-summary">
        <h3>Total: ₹{{ totalAmount }}</h3>
        <router-link to="/checkout">
          <button class="checkout-btn">Proceed to Checkout</button>
        </router-link>
      </div>
    </div>

    <div v-else class="empty-cart">
      <img src="https://cdn-icons-png.flaticon.com/512/11329/11329188.png" alt="Empty Cart" />
      <p>Your cart is empty. <router-link to="/products">Shop now!</router-link></p>
    </div>
  </div>
</template>

<script>
export default {
  name: "Cart",
  data() {
    return {
      cartItems: [
        {
          name: "Wireless Headphones",
          price: 1999,
          quantity: 1,
          image: "https://blogger.googleusercontent.com/img/b/R29vZ2xl/AVvXsEgNrTRqLYJe-6zaaZPnv4W8khkIELY-RS1E_fGRFiqJv1-pL9icMKiNGQSeNuly2nQzvRUtFCjuJ9B4v3X5pW7_sb3l-TVQy8BVOd9gdiQUcJkoMPgaykvn9vctLgrj2so_TUmxCvi4AbCi8B3VOeq-1PLHPiz2c-T4Oim-0_7ROxqiqzCbmgWgd4hxh2k/s320/product-5.jpg",
        },
        {
          name: "Bluetooth Speaker",
          price: 1499,
          quantity: 2,
          image: "https://blogger.googleusercontent.com/img/b/R29vZ2xl/AVvXsEjMXJZNRiJ1V-YsUyMEiY-f7YZs1UocdcByypSgNQAhn-NRzZyCUEv98IwbJT1nxg2NFuoUsWcyrRmogCF3JXgTCqortoMUSTrOc5AiPbanh-G7_fmN9D1msYu-9wl7PER94VcYs_NQKMuv03du9UuMBIv3VdazhfAAQAImcG7exC31ho4CRQxw-5GCAUk/s320/product-6.jpg",
        },
      ],
    };
  },
  computed: {
    totalAmount() {
      return this.cartItems.reduce((sum, item) => sum + item.price * item.quantity, 0);
    },
  },
  methods: {
    increaseQuantity(index) {
      this.cartItems[index].quantity++;
    },
    decreaseQuantity(index) {
      if (this.cartItems[index].quantity > 1) {
        this.cartItems[index].quantity--;
      }
    },
    removeItem(index) {
      this.cartItems.splice(index, 1);
    },
  },
};
</script>

<style scoped>
.cart-page {
  padding: 40px 16px;
  max-width: 1000px;
  margin: auto;
}

h2 {
  text-align: center;
  margin-bottom: 30px;
  color: #ff4d4f;
}

.cart-container {
  display: flex;
  flex-direction: column;
  gap: 20px;
}

.cart-item {
  display: flex;
  background: #fff;
  border: 1px solid #eee;
  padding: 20px;
  border-radius: 12px;
  box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
  gap: 20px;
  align-items: center;
}

.item-image {
  width: 100px;
  height: 100px;
  object-fit: contain;
  border-radius: 8px;
}

.item-details {
  flex: 1;
}

.item-details h3 {
  margin: 0;
  font-size: 18px;
  color: #333;
}

.item-details p {
  margin: 6px 0;
  font-size: 15px;
}

.quantity-control {
  display: flex;
  align-items: center;
  gap: 10px;
  margin: 10px 0;
}

.quantity-control button {
  padding: 5px 12px;
  font-size: 18px;
  background-color: #eee;
  border: none;
  border-radius: 5px;
  cursor: pointer;
}

.remove-btn {
  background-color: transparent;
  border: none;
  color: #ff4d4f;
  font-weight: 500;
  cursor: pointer;
  margin-top: 5px;
}

.cart-summary {
  margin-top: 20px;
  text-align: right;
}

.cart-summary h3 {
  font-size: 22px;
  color: #222;
  margin-bottom: 10px;
}

.checkout-btn {
  background-color: #ff4d4f;
  color: white;
  padding: 12px 24px;
  border: none;
  border-radius: 10px;
  font-weight: bold;
  font-size: 16px;
  cursor: pointer;
  transition: 0.3s ease;
}

.checkout-btn:hover {
  background-color: #e04345;
}

.empty-cart {
  text-align: center;
  margin-top: 40px;
}

.empty-cart img {
  width: 160px;
  margin-bottom: 16px;
}

.empty-cart p {
  font-size: 16px;
  color: #555;
}

.empty-cart a {
  color: #ff4d4f;
  font-weight: bold;
  text-decoration: none;
}
</style>
