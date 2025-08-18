<template>
  <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/font-awesome/4.7.0/css/font-awesome.min.css" />
  <div class="small-container">
    <!-- Top Bar -->
    <div class="row row-2 filters">
      <h2>All Products</h2>
      <!-- Search -->
      <input type="text" v-model="searchQuery" placeholder="Search products..." @input="applyFilters" />

      <!-- Category -->
      <select v-model="selectedCategory" @change="applyFilters">
        <option value="">All Categories</option>
        <option value="1">Cloth</option>
        <option value="2">Electronics</option>
        <option value="3">Home goods</option>
        <option value="4">Beauty</option>
      </select>

      <!-- Subcategory -->
      <select v-model="selectedSubCategory" @change="applyFilters">
        <option value="">All Subcategories</option>
        <option value="1">Shirts</option>
        <option value="2">Mobiles</option>
        <option value="3">Furniture</option>
        <option value="4">Cosmetics</option>
      </select>

      <!-- Price Range -->
      <input type="number" v-model="minPrice" placeholder="Min Price" @change="applyFilters" />
      <input type="number" v-model="maxPrice" placeholder="Max Price" @change="applyFilters" />

      <!-- Rating -->
      <select v-model="minRating" @change="applyFilters">
        <option value="">Any Rating</option>
        <option value="1">1★ & above</option>
        <option value="2">2★ & above</option>
        <option value="3">3★ & above</option>
        <option value="4">4★ & above</option>
      </select>
    </div>

    <!-- Products Grid -->
    <div class="row">
      <div class="col-4" v-for="product in products" :key="product.id">
        <img :src="product.image" :alt="product.name" />
        <h4>{{ product.name }}</h4>

        <!-- Rating Stars -->
        <div class="rating">
          <i v-for="n in 5" :key="n" class="fa" :class="n <= product.rating ? 'fa-star' : 'fa-star-o'"></i>
        </div>

        <p>${{ product.price }}</p>
      </div>
    </div>

    <!-- Pagination Controls -->
    <div class="pagination">
      <button @click="prevPage" :disabled="currentPage === 1">Prev</button>

      <button v-for="page in lastPage" :key="page" @click="fetchProducts(page)"
        :class="{ active: page === currentPage }">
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
    };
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


        const res = await axios.get("http://127.0.0.1:8000/api/products", {
          params,
        });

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
    nextPage() {
      if (this.currentPage < this.lastPage) {
        this.fetchProducts(this.currentPage + 1);
      }
    },
    prevPage() {
      if (this.currentPage > 1) {
        this.fetchProducts(this.currentPage - 1);
      }
    },
  },
};
</script>


<style scoped>
* {
  margin: 0;
  padding: 0;
  box-sizing: border-box;
  font-family: "Segoe UI", Tahoma, Geneva, Verdana, sans-serif;
}

.small-container {
  max-width: 1200px;
  margin: auto;
  padding: 40px 20px;
}

/* Grid Layout */
.row {
  display: flex;
  flex-wrap: wrap;
  gap: 20px;
}

/* Top bar */
.row-2 {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin: 30px 0 40px;
  flex-wrap: wrap;
  gap: 16px;
}

h2 {
  font-size: 28px;
  font-weight: 600;
  color: #333;
}

/* Dropdown */
select {
  border: 1px solid #ff4d4f;
  padding: 8px 14px;
  border-radius: 8px;
  font-size: 14px;
  cursor: pointer;
  transition: 0.3s ease;
  background: #fff;
  color: #333;
}

select:hover {
  border-color: #ff7875;
}

select:focus {
  outline: none;
  border-color: #ff4d4f;
  box-shadow: 0 0 6px rgba(255, 77, 79, 0.3);
}

/* Product Card */
.col-4 {
  flex: 1 1 calc(25% - 20px);
  /* 4 per row */
  max-width: calc(25% - 20px);
  background: #fff;
  padding: 14px;
  border-radius: 12px;
  box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
  transition: transform 0.3s ease, box-shadow 0.3s ease;
  text-align: center;
}

.col-4 img {
  width: 180px;
  height: 180px;
  object-fit: contain;
  margin: 0 auto;
  display: block;
  border-radius: 10px;
  transition: transform 0.4s ease;
}

.col-4:hover {
  transform: translateY(-8px);
  box-shadow: 0 6px 16px rgba(0, 0, 0, 0.15);
}

.col-4:hover img {
  transform: scale(1.05);
}

h4 {
  color: #333;
  font-weight: 600;
  margin: 12px 0 8px;
  font-size: 16px;
}

.col-4 p {
  font-size: 15px;
  color: #ff4d4f;
  font-weight: bold;
  margin-top: 6px;
}

.rating .fa {
  color: #fadb14;
  margin-right: 2px;
  font-size: 14px;
}

/* Pagination */
.pagination {
  margin-top: 20px;
  display: flex;
  justify-content: center;
  gap: 8px;
  align-items: center;
  flex-wrap: wrap;
}

.pagination button {
  padding: 8px 14px;
  background: #ff4d4f;
  color: #fff;
  border: none;
  border-radius: 6px;
  cursor: pointer;
  transition: 0.3s;
}

.pagination button:disabled {
  background: #ccc;
  cursor: not-allowed;
}

.pagination button:hover:not(:disabled) {
  background: #e63c3f;
}

.pagination button.active {
  background: #333;
}

.filters {
  gap: 10px;
  flex-wrap: wrap;
}

.filters input,
.filters select {
  border: 1px solid #ff4d4f;
  padding: 6px 12px;
  border-radius: 6px;
  font-size: 14px;
}
</style>
