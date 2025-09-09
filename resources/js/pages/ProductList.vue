<template>
  <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/font-awesome/4.7.0/css/font-awesome.min.css" />
  <div class="small-container">
    <!-- Filter Bar -->
    <div class="filter-bar">
      <h2>All Products</h2>

      <!-- Search -->
      <input type="text" v-model="searchQuery" placeholder="🔍 Search products..." @input="applyFilters" />

      <!-- Category -->
      <select v-model="selectedCategory" @change="onCategoryChange">
        <option value="">Select Category</option>
        <option v-for="cat in categories" :key="cat.id" :value="cat.id">
          {{ cat.name }}
        </option>
      </select>

      <!-- Subcategory -->
      <select v-model="selectedSubCategory" @change="applyFilters" :disabled="!selectedCategory">
        <option value="">Select Subcategory</option>
        <option v-for="sub in filteredSubcategories" :key="sub.id" :value="sub.id">
          {{ sub.name }}
        </option>
      </select>

      <!-- Price Range -->
      <input type="number" v-model="minPrice" placeholder="Min ₹" @change="applyFilters" />
      <input type="number" v-model="maxPrice" placeholder="Max ₹" @change="applyFilters" />

      <!-- Rating -->
      <select v-model="minRating" @change="applyFilters">
        <option value="">Any Rating</option>
        <option v-for="n in 4" :key="n" :value="n">{{ n }}★ & above</option>
      </select>
    </div>

    <!-- Products Grid -->
    <div class="row">
      <div class="col-4" v-for="product in products" :key="product.id">
        <div class="product-card" @click="goToDetails(product.id)">
          <img :src="product.image" :alt="product.name" />
          <h4>{{ product.name }}</h4>

          <!-- Rating -->
          <div class="rating">
            <i v-for="n in 5" :key="n" class="fa" :class="n <= product.rating ? 'fa-star' : 'fa-star-o'"></i>
          </div>

          <p>₹{{ product.price }}</p>
          <button class="add-to-cart">Add to Cart</button>
        </div>
      </div>
    </div>

    <!-- Pagination -->
    <div class="pagination">
      <button @click="prevPage" :disabled="currentPage === 1">Prev</button>
      <button v-for="page in lastPage" :key="page" @click="fetchProducts(page)" :class="{ active: page === currentPage }">
        {{ page }}
      </button>
      <button @click="nextPage" :disabled="currentPage === lastPage">Next</button>
    </div>
  </div>
</template>

<script>
import axios from "axios";

export default {
  name: "ProductsPage",
  data() {
    return {
      products: [],
      currentPage: 1,
      lastPage: 1,
      selectedCategory: "",
      selectedSubCategory: "",
      minPrice: "",
      maxPrice: "",
      minRating: "",
      searchQuery: "",
      categories: [
        {
          id: 1,
          name: "Electronics",
          subcategories: [
            { id: 101, name: "Mobile Phones" },
            { id: 102, name: "Computers" },
            { id: 103, name: "Smart Home Devices" },
            { id: 104, name: "Televisions" },
            { id: 105, name: "Cameras" },
          ],
        },
        {
          id: 2,
          name: "Fashion",
          subcategories: [
            { id: 201, name: "Clothes" },
            { id: 202, name: "Shoes" },
            { id: 203, name: "Accessories" },
            { id: 204, name: "Watches" },
          ],
        },
        {
          id: 3,
          name: "Books",
          subcategories: [
            { id: 301, name: "Fiction" },
            { id: 302, name: "Non-fiction" },
            { id: 303, name: "Educational" },
          ],
        },
        {
          id: 4,
          name: "Home & Kitchen",
          subcategories: [
            { id: 401, name: "Furniture" },
            { id: 402, name: "Kitchen Appliances" },
            { id: 403, name: "Home Decor" },
          ],
        },
        {
          id: 5,
          name: "Beauty & Personal Care",
          subcategories: [
            { id: 501, name: "Skincare" },
            { id: 502, name: "Haircare" },
            { id: 503, name: "Makeup" },
          ],
        },
        {
          id: 6,
          name: "Sports & Outdoors",
          subcategories: [
            { id: 601, name: "Fitness Equipment" },
            { id: 602, name: "Outdoor Gear" },
          ],
        },
        {
          id: 7,
          name: "Toys & Games",
          subcategories: [
            { id: 701, name: "Educational Toys" },
            { id: 702, name: "Board Games" },
            { id: 703, name: "Action Figures" },
          ],
        },
      ],
    };
  },
  computed: {
    filteredSubcategories() {
      const cat = this.categories.find((c) => c.id == this.selectedCategory);
      return cat ? cat.subcategories : [];
    },
  },
  mounted() {
    this.fetchProducts();
  },
  methods: {
    async fetchProducts(page = 1) {
      try {
        const params = {
          page,
          category_id: this.selectedCategory || null,
          subcategory_id: this.selectedSubCategory || null,
          min_price: this.minPrice || null,
          max_price: this.maxPrice || null,
          rating: this.minRating || null,
          search: this.searchQuery || null,
        };
        const res = await axios.get("http://127.0.0.1:8000/api/products", { params });
        this.products = res.data.data;
        this.currentPage = res.data.current_page;
        this.lastPage = res.data.last_page;
      } catch (err) {
        console.error("Error fetching products:", err);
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
    goToDetails(id) {
  this.$router.push({ name: "productDetails", params: { id } });
}

  },
};
</script>

<style scoped>
.small-container {
  max-width: 1200px;
  margin: auto;
  padding: 30px 20px;
}

/* Filter Bar */
.filter-bar {
  display: flex;
  flex-wrap: wrap;
  gap: 12px;
  margin-bottom: 30px;
  align-items: center;
}
.filter-bar h2 {
  flex: 1 1 100%;
  font-size: 26px;
  font-weight: 600;
  margin-bottom: 10px;
}
.filter-bar input,
.filter-bar select {
  border: 1px solid #ddd;
  padding: 8px 12px;
  border-radius: 8px;
  font-size: 14px;
  transition: 0.3s ease;
}
.filter-bar input:focus,
.filter-bar select:focus {
  border-color: #ff4d4f;
  box-shadow: 0 0 5px rgba(255, 77, 79, 0.3);
}

/* Product Grid */
.row {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(240px, 1fr));
  gap: 20px;
}
.product-card {
  background: #fff;
  padding: 16px;
  border-radius: 12px;
  text-align: center;
  transition: 0.3s ease;
  box-shadow: 0 2px 8px rgba(0,0,0,0.08);
}
.product-card:hover {
  transform: translateY(-6px);
  box-shadow: 0 6px 16px rgba(0,0,0,0.15);
}
.product-card img {
  width: 160px;
  height: 160px;
  object-fit: contain;
  margin: auto;
  transition: 0.4s ease;
}
.product-card:hover img {
  transform: scale(1.05);
}
.product-card h4 {
  margin: 10px 0 6px;
  font-size: 16px;
  font-weight: 600;
  color: #333;
}
.product-card p {
  color: #ff4d4f;
  font-size: 15px;
  font-weight: bold;
}
.rating .fa {
  color: #fadb14;
  margin: 0 1px;
}

/* Add to cart */
.add-to-cart {
  margin-top: 10px;
  padding: 8px 14px;
  border: none;
  background: #ff4d4f;
  color: white;
  border-radius: 6px;
  cursor: pointer;
  transition: 0.3s;
}
.add-to-cart:hover {
  background: #e63946;
}

/* Pagination */
.pagination {
  margin-top: 25px;
  display: flex;
  justify-content: center;
  gap: 8px;
  flex-wrap: wrap;
}
.pagination button {
  padding: 8px 14px;
  background: #f5f5f5;
  border: none;
  border-radius: 6px;
  cursor: pointer;
}
.pagination button.active {
  background: #ff4d4f;
  color: #fff;
}
.pagination button:disabled {
  background: #ccc;
  cursor: not-allowed;
}
</style>
