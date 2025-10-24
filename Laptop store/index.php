<?php 
include 'config.php'; 

// Handle Add to Cart
if (isset($_POST['add_to_cart']) && isset($_SESSION['user_data']) && $_SESSION['user_data']['is_logged_in']) {
    $product_id = (int)$_POST['product_id'];
    $user_id = (int)$_SESSION['user_data']['user_id'];
    $quantity = (int)($_POST['quantity'] ?? 1);
    
    if ($product_id > 0 && $user_id > 0 && $quantity > 0) {
        $check_stmt = $conn->prepare("SELECT cart_id FROM cart WHERE user = ? AND item = ?");
        $check_stmt->bind_param("ii", $user_id, $product_id);
        $check_stmt->execute();
        $check_result = $check_stmt->get_result();
        
        if ($check_result->num_rows > 0) {
            $update_stmt = $conn->prepare("UPDATE cart SET quantity = quantity + ? WHERE user = ? AND item = ?");
            $update_stmt->bind_param("iii", $quantity, $user_id, $product_id);
            $update_stmt->execute();
            $update_stmt->close();
        } else {
            $insert_stmt = $conn->prepare("INSERT INTO cart (user, item, quantity) VALUES (?, ?, ?)");
            $insert_stmt->bind_param("iii", $user_id, $product_id, $quantity);
            $insert_stmt->execute();
            $insert_stmt->close();
        }
        $check_stmt->close();
        $_SESSION['success_message'] = 'Product added to cart successfully!';
    }
}

// Sample products data with EXACT image filenames from assets/img folder
$sample_products = [
  [
    'id' => 1,
    'name' => 'ASUS ROG Strix G15',
    'description' => 'High-performance gaming laptop with AMD Ryzen 7 processor and NVIDIA RTX 3060 graphics card. Perfect for gaming and content creation with 144Hz display.',
    'price' => 1299.99,
    'sale_price' => 1199.99,
    'category' => 'Gaming Laptops',
    'brand' => 'ASUS',
    'image' => 'assets/asus-rog-strix-g15.jpg.jpg',
    'rating' => 4.8,
    'stock' => 15
  ],
  [
    'id' => 2,
    'name' => 'Dell XPS 13',
    'description' => 'Premium ultrabook with Intel Core i7 processor and stunning InfinityEdge display. Ultra-portable design perfect for professionals.',
    'price' => 1499.99,
    'sale_price' => null,
    'category' => 'Ultrabooks',
    'brand' => 'Dell',
    'image' => 'assets/dell-xps-13.jpg.webp',
    'rating' => 4.7,
    'stock' => 20
  ],
  [
    'id' => 3,
    'name' => 'HP Pavilion 15',
    'description' => 'Affordable laptop perfect for students and everyday computing. Great balance of performance and value with modern design.',
    'price' => 649.99,
    'sale_price' => 599.99,
    'category' => 'Budget Laptops',
    'brand' => 'HP',
    'image' => 'assets/hp-pavilion-15.jpg.webp',
    'rating' => 4.3,
    'stock' => 25
  ],
  [
    'id' => 4,
    'name' => 'MacBook Pro 14"',
    'description' => 'Apple MacBook Pro with M2 Pro chip. Professional-grade performance for creative workflows and development with Retina display.',
    'price' => 2399.99,
    'sale_price' => null,
    'category' => 'Workstations',
    'brand' => 'Apple',
    'image' => 'assets/macbook-pro-14.jpg.webp',
    'rating' => 4.9,
    'stock' => 10
  ],
  [
    'id' => 5,
    'name' => 'Lenovo ThinkPad X1 Carbon',
    'description' => 'Business ultrabook with enterprise-grade security and durability. Perfect for professionals on the go with military-grade testing.',
    'price' => 1899.99,
    'sale_price' => 1799.99,
    'category' => 'Business Laptops',
    'brand' => 'Lenovo',
    'image' => 'assets/lenovo-thinkpad-x1.jpg.jpg',
    'rating' => 4.6,
    'stock' => 12
  ],
  [
    'id' => 6,
    'name' => 'MSI Creator Z16',
    'description' => 'Content creation laptop with RTX 3070 Ti and 4K display. Designed for video editing and 3D rendering with professional color accuracy.',
    'price' => 2299.99,
    'sale_price' => null,
    'category' => 'Workstations',
    'brand' => 'MSI',
    'image' => 'assets/macbook-pro-14.jpg.webp',
    'rating' => 4.5,
    'stock' => 8
  ]
];

// Try to get products from database, fallback to sample data
$products = [];
try {
    $result = $conn->query("SELECT * FROM products ORDER BY id DESC LIMIT 6");
    if ($result && $result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $products[] = $row;
        }
    }
} catch (Exception $e) {
    // Database error, use sample data
}

// If no products from database, use sample data
if (empty($products)) {
    $products = $sample_products;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Premium Laptop Store - Find Your Perfect Device</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body class="bg-gray-50 text-gray-800">
  <?php include 'components/navbar.php'; ?>

  <!-- Success Message -->
  <?php if (isset($_SESSION['success_message'])): ?>
    <div class="bg-green-50 border-l-4 border-green-400 p-4 mb-4">
      <div class="flex">
        <div class="flex-shrink-0">
          <i class="fas fa-check-circle text-green-400"></i>
        </div>
        <div class="ml-3">
          <p class="text-sm text-green-700"><?php echo $_SESSION['success_message']; ?></p>
        </div>
      </div>
    </div>
    <?php unset($_SESSION['success_message']); ?>
  <?php endif; ?>

  <!-- Hero Section -->
  <section class="bg-gradient-to-r from-blue-600 to-blue-800 text-white py-20">
    <div class="max-w-7xl mx-auto px-4 text-center">
      <h1 class="text-5xl font-bold mb-6">Find Your Perfect Laptop</h1>
      <p class="text-xl mb-8 max-w-2xl mx-auto">Discover premium laptops from top brands with cutting-edge technology, exceptional performance, and unbeatable prices.</p>
      <div class="flex flex-col sm:flex-row gap-4 justify-center">
        <a href="products.php" class="bg-white text-blue-600 px-8 py-4 rounded-lg font-semibold hover:bg-gray-100 transition-colors inline-flex items-center">
          <i class="fas fa-laptop mr-2"></i>
          Shop Now
        </a>
        <a href="#featured" class="border-2 border-white text-white px-8 py-4 rounded-lg font-semibold hover:bg-white hover:text-blue-600 transition-colors inline-flex items-center">
          <i class="fas fa-star mr-2"></i>
          View Featured
        </a>
      </div>
    </div>
  </section>

  <!-- Features Section -->
  <section class="py-16 bg-white">
    <div class="max-w-7xl mx-auto px-4">
      <div class="grid md:grid-cols-3 gap-8">
        <div class="text-center">
          <div class="bg-blue-100 w-16 h-16 rounded-full flex items-center justify-center mx-auto mb-4">
            <i class="fas fa-shipping-fast text-blue-600 text-2xl"></i>
          </div>
          <h3 class="text-xl font-semibold mb-2">Free Shipping</h3>
          <p class="text-gray-600">Free delivery on orders over $500</p>
        </div>
        <div class="text-center">
          <div class="bg-green-100 w-16 h-16 rounded-full flex items-center justify-center mx-auto mb-4">
            <i class="fas fa-shield-alt text-green-600 text-2xl"></i>
          </div>
          <h3 class="text-xl font-semibold mb-2">Warranty Protection</h3>
          <p class="text-gray-600">Extended warranty on all products</p>
        </div>
        <div class="text-center">
          <div class="bg-purple-100 w-16 h-16 rounded-full flex items-center justify-center mx-auto mb-4">
            <i class="fas fa-headset text-purple-600 text-2xl"></i>
          </div>
          <h3 class="text-xl font-semibold mb-2">24/7 Support</h3>
          <p class="text-gray-600">Expert customer support anytime</p>
        </div>
      </div>
    </div>
  </section>

  <!-- Featured Products -->
  <section id="featured" class="max-w-7xl mx-auto py-16 px-4">
    <div class="text-center mb-12">
      <h2 class="text-4xl font-bold mb-4">Featured Laptops</h2>
      <p class="text-gray-600 text-lg">Discover our handpicked selection of premium laptops</p>
    </div>
    
    <div class="grid gap-8 sm:grid-cols-2 lg:grid-cols-3">
      <?php foreach ($products as $product): ?>
      <div class="bg-white rounded-xl shadow-lg overflow-hidden hover:shadow-2xl transition-all duration-300 transform hover:-translate-y-2">
        <!-- Product Image -->
        <div class="relative">
          <?php
            // Determine image path
            $sample_products = isset($product['image']) ? trim($product['image']) : '';
            // Remove any accidental leading/trailing slashes
            $sample_products = ltrim($sample_products, '/\\');
            // If the image field already contains 'assets/img/', don't prepend again
            if (stripos($sample_products, 'assets/') === 0) {
                $imgPath = $sample_products;
            } else {
                $imgPath = 'assets/' . $sample_products;
            }
            // Fallback if file does not exist
            $defaultImg = 'assets/msi-creator-z16.jpg.jpg';
            if (!file_exists($imgPath) || !$sample_products) {
                $imgPath = $defaultImg;
            }
          ?>
          <img src="<?php echo htmlspecialchars($imgPath); ?>"
               alt="<?php echo htmlspecialchars($product['name']); ?>"
               class="w-full h-64 object-cover"
               onerror="this.src='<?php echo $defaultImg; ?>'">
          <?php if (isset($product['sale_price']) && $product['sale_price']): ?>
            <div class="absolute top-4 left-4 bg-red-500 text-white px-3 py-1 rounded-full text-sm font-semibold">
              SALE
            </div>
          <?php endif; ?>
          <?php if (isset($product['category'])): ?>
            <div class="absolute top-4 right-4 bg-blue-600 text-white px-3 py-1 rounded-full text-xs font-medium">
              <?php echo htmlspecialchars($product['category']); ?>
            </div>
          <?php endif; ?>
        </div>

        <!-- Product Info -->
        <div class="p-6">
          <div class="flex items-center justify-between mb-2">
            <span class="text-sm text-gray-500 font-medium"><?php echo htmlspecialchars($product['brand'] ?? 'Premium Brand'); ?></span>
            <div class="flex items-center">
              <div class="flex text-yellow-400">
                <?php 
                $rating = $product['rating'] ?? 4.5;
                for ($i = 1; $i <= 5; $i++): 
                ?>
                  <i class="fas fa-star <?php echo $i <= $rating ? 'text-yellow-400' : 'text-gray-300'; ?>"></i>
                <?php endfor; ?>
              </div>
              <span class="text-gray-500 text-sm ml-1">(<?php echo $rating; ?>)</span>
            </div>
          </div>
          
          <h3 class="font-bold text-xl mb-3 text-gray-900 line-clamp-2">
            <?php echo htmlspecialchars($product['name']); ?>
          </h3>
          
          <p class="text-gray-600 text-sm mb-4 line-clamp-3">
            <?php echo htmlspecialchars(mb_strimwidth($product['description'], 0, 120, '...')); ?>
          </p>
          
          <!-- Price -->
          <div class="flex items-center justify-between mb-6">
            <div class="flex items-center space-x-2">
              <?php if (isset($product['sale_price']) && $product['sale_price']): ?>
                <span class="text-2xl font-bold text-red-600">$<?php echo number_format($product['sale_price'], 2); ?></span>
                <span class="text-lg text-gray-500 line-through">$<?php echo number_format($product['price'], 2); ?></span>
              <?php else: ?>
                <span class="text-2xl font-bold text-blue-600">$<?php echo number_format($product['price'], 2); ?></span>
              <?php endif; ?>
            </div>
            
            <?php if (isset($product['stock']) && $product['stock'] <= 10): ?>
              <span class="text-orange-500 text-sm font-medium">
                <i class="fas fa-exclamation-triangle mr-1"></i>
                Only <?php echo $product['stock']; ?> left
              </span>
            <?php endif; ?>
          </div>

          <!-- Action Buttons -->
          <div class="flex gap-3">
            <a href="product-details.php?id=<?php echo $product['id']; ?>" 
               class="flex-1 bg-gray-100 text-gray-700 py-3 px-4 rounded-lg hover:bg-gray-200 transition-colors text-center font-medium inline-flex items-center justify-center">
              <i class="fas fa-eye mr-2"></i>
              View Details
            </a>
            
            <?php if (isset($_SESSION['user_data']) && $_SESSION['user_data']['is_logged_in']): ?>
              <form method="POST" class="flex-1">
                <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>">
                <input type="hidden" name="quantity" value="1">
                <button type="submit" 
                        name="add_to_cart" 
                        class="w-full bg-blue-600 text-white py-3 px-4 rounded-lg hover:bg-blue-700 transition-colors font-medium inline-flex items-center justify-center">
                  <i class="fas fa-shopping-cart mr-2"></i>
                  Add to Cart
                </button>
              </form>
            <?php else: ?>
              <a href="signin.php" 
                 class="flex-1 bg-blue-600 text-white py-3 px-4 rounded-lg hover:bg-blue-700 transition-colors text-center font-medium inline-flex items-center justify-center">
                <i class="fas fa-sign-in-alt mr-2"></i>
                Sign In to Buy
              </a>
            <?php endif; ?>
          </div>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
    
    <div class="text-center mt-12">
      <a href="products.php" class="bg-blue-600 text-white px-8 py-4 rounded-lg font-semibold hover:bg-blue-700 transition-colors inline-flex items-center">
        <i class="fas fa-th-large mr-2"></i>
        View All Products
      </a>
    </div>
  </section>

  <?php include 'components/Footer.php'; ?>

  <script>
    // Add loading state to add to cart buttons
    document.querySelectorAll('button[name="add_to_cart"]').forEach(button => {
      button.addEventListener('click', function() {
        this.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Adding...';
        this.disabled = true;
      });
    });
  </script>
</body>
</html>