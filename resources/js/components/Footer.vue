<template>
  <footer class="footer">
    <div class="footer-columns">
      <div class="column">
        <h3>QuickComm</h3>
        <p>Shopping made simple, secure, and fast.</p>
      </div>

      <div class="column">
        <h4>Explore</h4>
        <ul>
          <li><router-link to="/">Home</router-link></li>
          <li><router-link to="/products">Products</router-link></li>
          <li><router-link to="/">About</router-link></li>
          <li><router-link to="/">Contact</router-link></li>
        </ul>
      </div>

      <div class="column">
        <h4>Contact</h4>
        <p>📧 support@quickcomm.com</p>
        <p>📞 +91 98765 43210</p>
      </div>
    </div>

    <div class="footer-bottom">
      &copy; 2025 QuickComm. Built with ❤️ in India.
    </div>
  </footer>
</template>

<script>
export default {
  name: "Footer",
};
</script>

<style scoped>
.footer {
  background: #f8f8f8;
  color: #333;
  padding: 40px 20px 20px;
  border-top: 1px solid #eee;
}

.footer-columns {
  display: flex;
  justify-content: space-between;
  flex-wrap: wrap;
  gap: 40px;
  margin-bottom: 20px;
}

.column {
  flex: 1;
  min-width: 220px; /* Prevents squishing */
}

.column h3,
.column h4 {
  margin-bottom: 10px;
  color: #ff4d4f;
}

.column p,
.column li {
  margin: 6px 0;
  font-size: 14px;
}

.column ul {
  list-style: none;
  padding: 0;
}

.column a {
  text-decoration: none;
  color: #333;
  transition: 0.3s ease;
}

.column a:hover {
  color: #ff4d4f;
}

.footer-bottom {
  text-align: center;
  font-size: 13px;
  color: #666;
  margin-top: 10px;
}

/* 📱 Mobile friendly layout */
@media (max-width: 768px) {
  .footer-columns {
    flex-direction: column;
    text-align: center;
    gap: 24px;
  }

  .column {
    min-width: 100%;
  }

  .column ul {
    padding: 0;
  }
}
</style>
