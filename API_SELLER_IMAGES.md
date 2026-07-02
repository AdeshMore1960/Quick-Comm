# Seller Product Request - Image Upload API Guide

## Endpoint
```
POST /api/seller/product-request
```

## Image Submission Options

The seller product request endpoint accepts images in **THREE different ways**. You can use one or more of these methods:

### Option 1: Image URL (Paste Link)
Paste a direct image URL from the internet.

**Field Name:** `image`  
**Type:** String (URL)  
**Validation:** Must be a valid URL  
**Max Length:** 2048 characters

**Example:**
```javascript
{
  "name": "Product Name",
  "price": 999,
  "stock": 10,
  "subcategory_id": 5,
  "image": "https://example.com/product-image.jpg"
}
```

### Option 2: Single Image File Upload
Upload a single image file from the user's computer.

**Field Name:** `image_file`  
**Type:** File (multipart/form-data)  
**Validation:** Must be an image file  
**Max Size:** 5MB (5120 KB)  
**Supported Formats:** JPG, PNG, GIF, WebP, etc.

**Example (JavaScript/FormData):**
```javascript
const formData = new FormData();
formData.append('name', 'Product Name');
formData.append('price', 999);
formData.append('stock', 10);
formData.append('subcategory_id', 5);
formData.append('image_file', fileInput.files[0]);

fetch('/api/seller/product-request', {
  method: 'POST',
  body: formData
});
```

### Option 3: Multiple Image Files (Gallery)
Upload multiple image files for a product gallery.

**Field Name:** `image_files[]`  
**Type:** File Array (multipart/form-data)  
**Validation:** Must be image files  
**Max Per File:** 5MB (5120 KB)  
**Max Files:** 10 files  
**Supported Formats:** JPG, PNG, GIF, WebP, etc.

**Example (JavaScript/FormData):**
```javascript
const formData = new FormData();
formData.append('name', 'Product Name');
formData.append('price', 999);
formData.append('stock', 10);
formData.append('subcategory_id', 5);

// Add multiple image files
for (let file of imageInput.files) {
  formData.append('image_files[]', file);
}

fetch('/api/seller/product-request', {
  method: 'POST',
  body: formData
});
```

## Complete Request Example

```javascript
const formData = new FormData();

// Basic product info
formData.append('name', 'Apple Laptop');
formData.append('description', 'High-performance laptop');
formData.append('price', 1000);
formData.append('stock', 5);
formData.append('subcategory_id', 15);

// Option 1: Add URL image
formData.append('image', 'https://example.com/laptop.jpg');

// Option 2: Add single file upload
formData.append('image_file', document.getElementById('mainImage').files[0]);

// Option 3: Add multiple gallery images
const galleryInput = document.getElementById('galleryImages');
for (let file of galleryInput.files) {
  formData.append('image_files[]', file);
}

// Add specifications
const specs = [
  { key: 'RAM', value: '16GB' },
  { key: 'Storage', value: '512GB SSD' },
  { key: 'Processor', value: 'Intel i7' }
];
formData.append('specifications', JSON.stringify(specs));

fetch('/api/seller/product-request', {
  method: 'POST',
  headers: {
    'Authorization': 'Bearer ' + token
  },
  body: formData
});
```

## Response

When an image is submitted, it will be stored and returned in these formats:

```json
{
  "id": 1,
  "name": "Apple Laptop",
  "price": 1000,
  "image": "http://localhost:8000/storage/product_requests/uuid.jpg",
  "gallery": [
    "http://localhost:8000/storage/product_requests/uuid1.jpg",
    "http://localhost:8000/storage/product_requests/uuid2.jpg",
    "http://localhost:8000/storage/product_requests/uuid3.jpg"
  ],
  "status": "pending"
}
```

## Key Points

✅ **Both URL and File Upload are supported** - Sellers can paste image links OR upload files  
✅ **Images are automatically converted to accessible URLs** - Backend handles URL conversion  
✅ **Gallery images are extracted and returned in array** - All images visible in `gallery` field  
✅ **Main image can be from any source** - URL or uploaded file  
✅ **All images are publicly accessible** - Via the `/storage/` endpoint after storage symlink setup

## Frontend Form Recommendations

### Simple Form (Single Image)
```html
<form id="productForm">
  <input type="text" name="name" required>
  <input type="number" name="price" required>
  <input type="number" name="stock" required>
  
  <!-- Image URL Option -->
  <input type="url" name="image" placeholder="Paste image URL...">
  
  <!-- OR File Upload Option -->
  <input type="file" name="image_file" accept="image/*">
  
  <button type="submit">Submit</button>
</form>
```

### Advanced Form (Multiple Images)
```html
<form id="productForm">
  <input type="text" name="name" required>
  <input type="number" name="price" required>
  <input type="number" name="stock" required>
  
  <!-- Image URL Option -->
  <label>
    <input type="radio" name="imageSource" value="url">
    Paste Image URL
  </label>
  <input type="url" name="image" placeholder="https://example.com/image.jpg">
  
  <!-- OR File Upload Option -->
  <label>
    <input type="radio" name="imageSource" value="file">
    Upload from Computer
  </label>
  <input type="file" name="image_file" accept="image/*">
  <input type="file" name="image_files[]" accept="image/*" multiple>
  
  <button type="submit">Submit</button>
</form>
```

---

**Last Updated:** June 7, 2026  
**API Version:** 1.0
