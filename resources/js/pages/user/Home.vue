<template>
  <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/font-awesome/4.7.0/css/font-awesome.min.css">
  <div class="container">
    <div class="row">
      <div class="col-2">
        <h1>Give Your Workout<br> A New Style</h1>
        <p>Success isn't always about greatness.It's about consistency . Consistency<br>hard work gains success.
          Greatness
          will come.</p>
        <router-link to="/products" class="btn">Explore Now &#8594;</router-link>
      </div>
      <div class="col-2">
        <img
          src="https://rsanimesh.github.io/images/image1.png">
      </div>
    </div>
  </div>


  <!-----------featured categories----------->

  <div class="categories">
    <div class="small-container">
      <h2 class="title">Our Categories</h2>
      <div class="row">
        <div class="col-3">
          <img
            src="https://rsanimesh.github.io/images/category-1.jpg">
        </div>
        <div class="col-3">
          <img
            src="https://rsanimesh.github.io/images/category-2.jpg">
        </div>
        <div class="col-3">
          <img
            src="https://rsanimesh.github.io/images/category-3.jpg">
        </div>
      </div>
    </div>
  </div>

  <!-----------featured products----------->

  <div class="small-container">
    <h2 class="title">Feature Of QuickComm</h2>
    <div class="row">
      <div class="feature-card">
        <img src="https://cdn-icons-png.flaticon.com/512/9561/9561688.png" alt="Fast Delivery" />
        <h3>Fast Delivery</h3>
        <p>Lightning-fast shipping to your doorstep.</p>
      </div>
      <div class="feature-card">
        <img src="https://img.icons8.com/color/96/online-payment-.png" alt="Secure Payments" />
        <h3>Secure Payments</h3>
        <p>Shop with confidence using safe transactions.</p>
      </div>
      <div class="feature-card">
        <img src="https://img.icons8.com/color/96/discount.png" alt="Best Deals" />
        <h3>Best Deals</h3>
        <p>Save big with exclusive offers & discounts.</p>
      </div>
    </div>

    <h2 class="title">Latest Products</h2>

    <div class="row">
      <div class="col-4">
        <img
          src="https://rsanimesh.github.io/images/product-5.jpg">
        <h4>Red Printed T-Shirt</h4>
        <div class="rating">
          <i class="fa fa-star" aria-hidden="true"></i>
          <i class="fa fa-star"></i>
          <i class="fa fa-star"></i>
          <i class="fa fa-star"></i>
          <i class="fa fa-star-o"></i>
        </div>
        <p>$50.00</p>
      </div>

      <div class="col-4">
        <img
          src="https://rsanimesh.github.io/images/product-6.jpg">
        <h4>Red Printed T-Shirt</h4>
        <div class="rating">
          <i class="fa fa-star" aria-hidden="true"></i>
          <i class="fa fa-star"></i>
          <i class="fa fa-star"></i>
          <i class="fa fa-star-half-o"></i>
          <i class="fa fa-star-o"></i>
        </div>
        <p>$50.00</p>
      </div>

      <div class="col-4">
        <img
          src="https://rsanimesh.github.io/images/product-7.jpg">
        <h4>Red Printed T-Shirt</h4>
        <div class="rating">
          <i class="fa fa-star" aria-hidden="true"></i>
          <i class="fa fa-star"></i>
          <i class="fa fa-star"></i>
          <i class="fa fa-star"></i>
          <i class="fa fa-star-half-o"></i>
        </div>
        <p>$50.00</p>
      </div>

      <div class="col-4">
        <img
          src="https://rsanimesh.github.io/images/product-8.jpg">
        <h4>Red Printed T-Shirt</h4>
        <div class="rating">
          <i class="fa fa-star" aria-hidden="true"></i>
          <i class="fa fa-star"></i>
          <i class="fa fa-star"></i>
          <i class="fa fa-star"></i>
          <i class="fa fa-star-o"></i>
        </div>
        <p>$50.00</p>
      </div>
    </div>

    <div class="row">
      <div class="col-4">
        <img
          src="https://rsanimesh.github.io/images/product-9.jpg">
        <h4>Red Printed T-Shirt</h4>
        <div class="rating">
          <i class="fa fa-star" aria-hidden="true"></i>
          <i class="fa fa-star"></i>
          <i class="fa fa-star"></i>
          <i class="fa fa-star"></i>
          <i class="fa fa-star-o"></i>
        </div>
        <p>$50.00</p>
      </div>

      <div class="col-4">
        <img
          src="https://rsanimesh.github.io/images/product-10.jpg">
        <h4>Red Printed T-Shirt</h4>
        <div class="rating">
          <i class="fa fa-star" aria-hidden="true"></i>
          <i class="fa fa-star"></i>
          <i class="fa fa-star"></i>
          <i class="fa fa-star-half-o"></i>
          <i class="fa fa-star-o"></i>
        </div>
        <p>$50.00</p>
      </div>

      <div class="col-4">
        <img
          src="https://rsanimesh.github.io/images/product-11.jpg">
        <h4>Red Printed T-Shirt</h4>
        <div class="rating">
          <i class="fa fa-star" aria-hidden="true"></i>
          <i class="fa fa-star"></i>
          <i class="fa fa-star"></i>
          <i class="fa fa-star"></i>
          <i class="fa fa-star-half-o"></i>
        </div>
        <p>$50.00</p>
      </div>

      <div class="col-4">
        <img
          src="https://rsanimesh.github.io/images/product-12.jpg">
        <h4>Red Printed T-Shirt</h4>
        <div class="rating">
          <i class="fa fa-star" aria-hidden="true"></i>
          <i class="fa fa-star"></i>
          <i class="fa fa-star"></i>
          <i class="fa fa-star"></i>
          <i class="fa fa-star-o"></i>
        </div>
        <p>$50.00</p>
      </div>
    </div>

    <!-- ✅ Ads Banner Component -->
    <AdsBanner />

  </div>

  <!-----------testimonial------------>

  <div class="testimonial">
    <div class="small-container">
      <div class="row">
        <div class="col-3">
          <i class="fa fa-quote-left"></i>
          <p>Lorem Ipsum is simple dummy text of the printing and typesetting industry. Lorem Ipsum has been
            the
            industry's standard dummy text ever</p>
          <div class="rating">
            <i class="fa fa-star" aria-hidden="true"></i>
            <i class="fa fa-star"></i>
            <i class="fa fa-star"></i>
            <i class="fa fa-star"></i>
            <i class="fa fa-star-o"></i>
          </div>
          <img
            src="https://rsanimesh.github.io/images/user-1.png"
            alt="">
          <h3>Sean Parker</h3>
        </div>

        <div class="col-3">
          <i class="fa fa-quote-left"></i>
          <p>Lorem Ipsum is simple dummy text of the printing and typesetting industry. Lorem Ipsum has been
            the
            industry's standard dummy text ever</p>
          <div class="rating">
            <i class="fa fa-star" aria-hidden="true"></i>
            <i class="fa fa-star"></i>
            <i class="fa fa-star"></i>
            <i class="fa fa-star"></i>
            <i class="fa fa-star-o"></i>
          </div>
          <img
            src="https://rsanimesh.github.io/images/user-2.png"
            alt="">
          <h3>Mike Smith</h3>
        </div>

        <div class="col-3">
          <i class="fa fa-quote-left"></i>
          <p>Lorem Ipsum is simple dummy text of the printing and typesetting industry. Lorem Ipsum has been
            the
            industry's standard dummy text ever</p>
          <div class="rating">
            <i class="fa fa-star" aria-hidden="true"></i>
            <i class="fa fa-star"></i>
            <i class="fa fa-star"></i>
            <i class="fa fa-star"></i>
            <i class="fa fa-star-o"></i>
          </div>
          <img
            src="https://rsanimesh.github.io/images/user-3.png"
            alt="">
          <h3>Mabel Joe</h3>
        </div>
      </div>
    </div>
  </div>

  <!---------brands--------->

  <div class="brands">
    <div class="small-container">
      <div class="row">
        <div class="col-5">
          <img
            src="https://rsanimesh.github.io/images/logo-godrej.png">
        </div>
        <div class="col-5">
          <img
            src="https://rsanimesh.github.io/images/logo-oppo.png">
        </div>
        <div class="col-5">
          <img
            src="https://rsanimesh.github.io/images/logo-coca-cola.png">
        </div>
        <div class="col-5">
          <img
            src="https://rsanimesh.github.io/images/logo-paypal.png">
        </div>
        <div class="col-5">
          <img
            src="https://rsanimesh.github.io/images/logo-philips.png">
        </div>
      </div>
    </div>
  </div>
</template>


<script>
import AdsBanner from '../../components/AdsBanner.vue'; // adjust path as needed

export default {
  name: "HomePage",
  components: {
    AdsBanner
  },
};
</script>


<style scoped>
* {
  margin: 0;
  padding: 0;
  box-sizing: border-box;
  font-family: 'Poppins', sans-serif;

}

.container {
  max-width: 1300px;
  margin: auto;
  padding-left: 25px;
  padding-right: 25px;
}

.row {
  display: flex;
  align-items: center;
  flex-wrap: wrap;
  justify-content: space-around;
}

.col-2 {
  flex-basis: 50%;
  min-width: 300px;
}

.col-2 img {
  height: 600px;
  width: 600px;
  padding: 50px 0;
}

.col-2 h1 {
  font-size: 50px;
  line-height: 60px;
  margin: 25px 0;
}

.btn {
  display: inline-block;
  background: red;
  color: #fff;
  padding: 8px 30px;
  margin: 30px 0;
  border-radius: 30px;
  transition: 0.5s;
  text-decoration: none;
}

.btn:hover {
  background: transparent;
  border: 1px solid red;
  color: black;
}



.categories {
  margin: 70px 0;
}

.col-3 {
  flex-basis: 30%;
  min-width: 250px;
  margin-bottom: 30px;
}

.col-3 img {
  width: 100%;
}

.small-container {
  max-width: 1080px;
  margin: auto;
  /* padding-left: 25px;
    padding-right: 25px; */
}

.col-4 {
  flex-basis: 25%;
  padding: 10px;
  min-width: 200px;
  margin-bottom: 50px;
  transition: transform 0.5s;
}

.col-4 img {
  width: 100%;
}

.title {
  text-align: center;
  margin: 0 auto 80px;
  position: relative;
  line-height: 60px;
  color: #555;
}

.title::after {
  content: '';
  background: #ff523b;
  width: 80px;
  height: 5px;
  border-radius: 5px;
  position: absolute;
  bottom: 0;
  left: 50%;
  transform: translateX(-50%);
}

h4 {
  color: #555;
  font-weight: normal;
}

.col-4 p {
  font-size: 14px;
}

.rating .fa {
  color: red;
}

.col-4:hover {
  transform: translateY(-5px);
}

.feature-card {
  flex: 1;
  min-width: 260px;
  text-align: center;
  padding: 30px 20px;
  background: radial-gradient(#fff, #ffd6d6);
  border-radius: 12px;
  box-shadow: 0 4px 16px rgba(0, 0, 0, 0.08);
  transition: transform 0.3s ease, box-shadow 0.3s ease;
  margin: 30px;
}

.feature-card:hover {
  transform: translateY(-6px);
  box-shadow: 0 6px 20px rgba(0, 0, 0, 0.12);
}

.feature-card img {
  width: 80px;
  margin-bottom: 16px;
}

.feature-card h3 {
  font-size: 18px;
  color: #ff4d4f;
  margin-bottom: 10px;
}

.feature-card p {
  font-size: 14px;
  color: #555;
}

.offer {

  background: radial-gradient(#fff, #ffd6d6);
  margin-top: 80px;
  padding: 30px 0;
}

.col-2 .offer-img {
  padding: 50px;
}

small {
  color: #555;
}

.testimonial {
  padding-top: 100px;
}

.testimonial .col-3 {
  text-align: center;
  padding: 40px 20px;
  box-shadow: 0 0 20px 0px rgba(0, 0, 0, 0, 1);
  cursor: pointer;
  transition: transform 0.5s;
}

.testimonial .col-3 img {
  width: 50px;
  margin-top: 20px;
  border-radius: 50%;
}

.testimonial .col-3:hover {
  transform: translateY(-10px);
}

.fa.fa-quote-left {
  font-size: 34px;
  color: #ff523b;
}

.col-3 p {
  font-size: 12px;
  margin: 12px 0;
  color: #777;
}

.testimonial .col-3 h3 {
  font-weight: 600;
  color: #555;
  font-size: 16px;
}

/* ✅ Ads Banner styling */
.ads-banner {
  width: 100%;
  max-width: 1300px;
  margin: 60px auto;
  text-align: center;
}

.ads-banner img {
  width: 100%;
  border-radius: 12px;
  box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
  transition: transform 0.3s ease;
}

.ads-banner img:hover {
  transform: scale(1.02);
}

/*----------------brands---------------*/

.brands {
  margin: 100px auto;
}

.col-5 {
  width: 160px;
}

.col-5 img {
  width: 100%;
  cursor: pointer;
  filter: grayscale(100%);
}

.col-5 img:hover {
  filter: grayscale(0);
}
</style>