<?php 
include 'config.php';

// Handle Add to Cart
if (isset($_POST['add_to_cart']) && isset($_SESSION['user_data']) && $_SESSION['user_data']['is_logged_in']) {
    $product_id = (int)$_POST['product_id'];
    $user_id = (int)$_SESSION['user_data']['user_id'];
    $quantity = (int)($_POST['quantity'] ?? 1);
    
    // Validate inputs
    if ($product_id > 0 && $user_id > 0 && $quantity > 0) {
        // Check if item already exists in cart using prepared statement
        $check_stmt = $conn->prepare("SELECT cart_id FROM cart WHERE user = ? AND item = ?");
        $check_stmt->bind_param("ii", $user_id, $product_id);
        $check_stmt->execute();
        $check_result = $check_stmt->get_result();
        
        if ($check_result->num_rows > 0) {
            // Update quantity if item exists
            $update_stmt = $conn->prepare("UPDATE cart SET quantity = quantity + ? WHERE user = ? AND item = ?");
            $update_stmt->bind_param("iii", $quantity, $user_id, $product_id);
            $update_stmt->execute();
            $update_stmt->close();
        } else {
            // Add new item to cart
            $insert_stmt = $conn->prepare("INSERT INTO cart (user, item, quantity) VALUES (?, ?, ?)");
            $insert_stmt->bind_param("iii", $user_id, $product_id, $quantity);
            $insert_stmt->execute();
            $insert_stmt->close();
        }
        $check_stmt->close();
        
        $_SESSION['success_message'] = 'Product added to cart successfully!';
    } else {
        $_SESSION['error_message'] = 'Invalid product or quantity.';
    }
}

// Sample products data with EXACT image filenames from assets/img folder
$sample_products = [
    [
        'id' => 1,
        'name' => 'ASUS ROG Strix G15',
        'description' => 'High-performance gaming laptop with AMD Ryzen 9 and NVIDIA RTX 3070. Advanced cooling and RGB keyboard for immersive gaming.',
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
        'image' => 'assets/msi-creator-z16.jpg.jpg',
        'rating' => 4.5,
        'stock' => 8
    ],
    [
        'id' => 7,
        'name' => 'Surface Laptop Studio',
        'description' => 'Microsoft Surface Laptop Studio with Intel Core i7 and RTX 3050 Ti. Versatile 2-in-1 design for creative professionals.',
        'price' => 1899.99,
        'sale_price' => 1699.99,
        'category' => 'Workstations',
        'brand' => 'Microsoft',
        'image' => 'assets/macbook-pro-14.jpg.webp',
        'rating' => 4.4,
        'stock' => 18
    ],
    [
        'id' => 8,
        'name' => 'Acer Predator Helios 300',
        'description' => 'Gaming powerhouse with Intel Core i7 and RTX 3070. Advanced cooling system and RGB keyboard for ultimate gaming experience.',
        'price' => 1599.99,
        'sale_price' => null,
        'category' => 'Gaming Laptops',
        'brand' => 'Acer',
        'image' => 'assets/asus-rog-strix-g15.jpg.jpg',
        'rating' => 4.6,
        'stock' => 22
    ]
];

// Get filter parameters
$search = trim($_GET['search'] ?? '');
$category = $_GET['category'] ?? '';
$min_price = $_GET['min_price'] ?? '';
$max_price = $_GET['max_price'] ?? '';
$sort = $_GET['sort'] ?? 'newest';

// Try to get products from database, fallback to sample data
$all_products = [];
try {
    $result = $conn->query("SELECT * FROM products ORDER BY id DESC");
    if ($result && $result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $all_products[] = $row;
        }
    }
} catch (Exception $e) {
    // Database error, use sample data
}

// If no products from database, use sample data
if (empty($all_products)) {
    $all_products = $sample_products;
}

// Apply filters to products
$filtered_products = $all_products;

// Search filter
if ($search !== '') {
    $filtered_products = array_filter($filtered_products, function($product) use ($search) {
        return stripos($product['name'], $search) !== false || 
               stripos($product['description'], $search) !== false;
    });
}

// Category filter
if ($category !== '') {
    $filtered_products = array_filter($filtered_products, function($product) use ($category) {
        return isset($product['category']) && $product['category'] === $category;
    });
}

// Price filters
if ($min_price !== '') {
    $filtered_products = array_filter($filtered_products, function($product) use ($min_price) {
        $price = isset($product['sale_price']) && $product['sale_price'] ? $product['sale_price'] : $product['price'];
        return $price >= floatval($min_price);
    });
}

if ($max_price !== '') {
    $filtered_products = array_filter($filtered_products, function($product) use ($max_price) {
        $price = isset($product['sale_price']) && $product['sale_price'] ? $product['sale_price'] : $product['price'];
        return $price <= floatval($max_price);
    });
}

// Sort products
switch($sort) {
    case 'price_low':
        usort($filtered_products, function($a, $b) {
            $price_a = isset($a['sale_price']) && $a['sale_price'] ? $a['sale_price'] : $a['price'];
            $price_b = isset($b['sale_price']) && $b['sale_price'] ? $b['sale_price'] : $b['price'];
            return $price_a <=> $price_b;
        });
        break;
    case 'price_high':
        usort($filtered_products, function($a, $b) {
            $price_a = isset($a['sale_price']) && $a['sale_price'] ? $a['sale_price'] : $a['price'];
            $price_b = isset($b['sale_price']) && $b['sale_price'] ? $b['sale_price'] : $b['price'];
            return $price_b <=> $price_a;
        });
        break;
    case 'name':
        usort($filtered_products, function($a, $b) {
            return strcmp($a['name'], $b['name']);
        });
        break;
    case 'rating':
        usort($filtered_products, function($a, $b) {
            $rating_a = $a['rating'] ?? 4.5;
            $rating_b = $b['rating'] ?? 4.5;
            return $rating_b <=> $rating_a;
        });
        break;
    default: // newest
        usort($filtered_products, function($a, $b) {
            return $b['id'] <=> $a['id'];
        });
        break;
}

// Get unique categories for filter
$categories = array_unique(array_column($all_products, 'category'));
sort($categories);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Products - Laptop Store</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body class="bg-gray-50">
    <?php include 'components/navbar.php'; ?>
    
    <div class="max-w-7xl mx-auto px-4 py-8">
        <!-- Page Header -->
        <div class="mb-8">
            <h1 class="text-3xl font-bold text-gray-900 mb-2">Our Laptop Collection</h1>
            <p class="text-gray-600">Discover the perfect laptop for your needs from our extensive collection</p>
        </div>

        <!-- Success Message -->
        <?php if (isset($_SESSION['success_message'])): ?>
            <div class="mb-6 bg-green-50 border border-green-200 text-green-700 px-4 py-3 rounded-lg">
                <div class="flex items-center">
                    <svg class="h-5 w-5 text-green-400 mr-2" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"></path>
                    </svg>
                    <span><?php echo $_SESSION['success_message']; ?></span>
                </div>
            </div>
            <?php unset($_SESSION['success_message']); ?>
        <?php endif; ?>

        <!-- Error Message -->
        <?php if (isset($_SESSION['error_message'])): ?>
            <div class="mb-6 bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg">
                <div class="flex items-center">
                    <svg class="h-5 w-5 text-red-400 mr-2" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"></path>
                    </svg>
                    <span><?php echo $_SESSION['error_message']; ?></span>
                </div>
            </div>
            <?php unset($_SESSION['error_message']); ?>
        <?php endif; ?>

        <div class="flex flex-col lg:flex-row gap-8">
            <!-- Filters Sidebar -->
            <div class="lg:w-1/4">
                <div class="bg-white rounded-lg shadow-md p-6 sticky top-24">
                    <h3 class="text-lg font-semibold mb-4">Filters</h3>
                    
                    <form method="GET" class="space-y-6">
                        <!-- Search -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Search</label>
                            <input type="text" 
                                   name="search" 
                                   value="<?php echo htmlspecialchars($search); ?>" 
                                   placeholder="Search laptops..." 
                                   class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                        </div>

                        <!-- Category -->
                        <?php if (!empty($categories)): ?>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Category</label>
                            <select name="category" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                                <option value="">All Categories</option>
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?php echo htmlspecialchars($cat); ?>" <?php echo $category === $cat ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($cat); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <?php endif; ?>

                        <!-- Price Range -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Price Range</label>
                            <div class="flex gap-2">
                                <input type="number" 
                                       name="min_price" 
                                       value="<?php echo htmlspecialchars($min_price); ?>" 
                                       placeholder="Min" 
                                       class="w-1/2 px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                                <input type="number" 
                                       name="max_price" 
                                       value="<?php echo htmlspecialchars($max_price); ?>" 
                                       placeholder="Max" 
                                       class="w-1/2 px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                            </div>
                        </div>

                        <!-- Sort -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Sort By</label>
                            <select name="sort" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                                <option value="newest" <?php echo $sort === 'newest' ? 'selected' : ''; ?>>Newest First</option>
                                <option value="oldest" <?php echo $sort === 'oldest' ? 'selected' : ''; ?>>Oldest First</option>
                                <option value="price_low" <?php echo $sort === 'price_low' ? 'selected' : ''; ?>>Price: Low to High</option>
                                <option value="price_high" <?php echo $sort === 'price_high' ? 'selected' : ''; ?>>Price: High to Low</option>
                                <option value="name" <?php echo $sort === 'name' ? 'selected' : ''; ?>>Name A-Z</option>
                            </select>
                        </div>

                        <!-- Filter Buttons -->
                        <div class="flex gap-2">
                            <button type="submit" class="flex-1 bg-blue-600 text-white py-2 px-4 rounded-lg hover:bg-blue-700 transition-colors">
                                Apply Filters
                            </button>
                            <a href="products.php" class="flex-1 bg-gray-200 text-gray-700 py-2 px-4 rounded-lg hover:bg-gray-300 transition-colors text-center">
                                Clear
                            </a>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Products Grid -->
            <div class="lg:w-3/4">
                <!-- Results Info -->
                <div class="flex justify-between items-center mb-6">
                    <p class="text-gray-600">
                        <?php 
                        $total_products = count($filtered_products);
                        echo "Showing $total_products " . ($total_products === 1 ? 'product' : 'products');
                        if ($search) echo " for \"" . htmlspecialchars($search) . "\"";
                        ?>
                    </p>
                </div>

                <!-- Products Grid -->
                <?php if (!empty($filtered_products)): ?>
                    <div class="grid gap-8 sm:grid-cols-2 lg:grid-cols-3">
                        <?php foreach ($filtered_products as $product): ?>
                            <div class="bg-white rounded-xl shadow-lg overflow-hidden hover:shadow-2xl transition-all duration-300 transform hover:-translate-y-2"<!-- Product Image -->
                                <div class="relative">
                                    <?php
                                        // Clean image path handling
                                        $imgFile = isset($product['image']) ? trim($product['image']) : '';
                                        // Remove any leading slashes and ensure proper path
                                        $imgFile = ltrim($imgFile, '/\\');
                                        // If image already starts with assets/, use as is, otherwise prepend assets/
                                        if (stripos($imgFile, 'assets/') === 0) {
                                            $imgPath = $imgFile;
                                        } else {
                                            $imgPath = 'assets/' . $imgFile;
                                        }
                                        // Default fallback image
                                        $defaultImg = 'assets/lenovo-thinkpad-x1.jpg.jpg';
                                        // Check if file exists, if not use default
                                        if (!$imgFile || !file_exists($imgPath)) {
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
                                                    <svg class="w-4 h-4 fill-current <?php echo $i <= $rating ? 'text-yellow-400' : 'text-gray-300'; ?>" viewBox="0 0 20 20">
                                                        <path d="M10 15l-5.878 3.09 1.123-6.545L.489 6.91l6.572-.955L10 0l2.939 5.955 6.572.955-4.756 4.635 1.123 6.545z"/>
                                                    </svg>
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
                <?php else: ?>
                    <!-- No Products Found -->
                    <div class="text-center py-16">
                        <div class="mb-4">
                            <svg class="w-24 h-24 mx-auto text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.172 16.172a4 4 0 015.656 0M9 12h6m-6-4h6m2 5.291A7.962 7.962 0 0112 15c-2.34 0-4.5-.816-6.207-2.175C5.25 12.825 5.25 12.825 5.25 12.825V6.375c0-1.036.84-1.875 1.875-1.875h9.75c1.035 0 1.875.84 1.875 1.875v6.45c0 0 0 0-.043 0A7.962 7.962 0 0112 15z"></path>
                            </svg>
                        </div>
                        <h3 class="text-xl font-semibold text-gray-600 mb-2">No products found</h3>
                        <p class="text-gray-500 mb-6">
                            <?php if ($search || $category || $min_price || $max_price): ?>
                                Try adjusting your filters or search terms.
                            <?php else: ?>
                                We're currently updating our inventory. Please check back soon!
                            <?php endif; ?>
                        </p>
                        <a href="products.php" class="bg-blue-600 text-white px-6 py-3 rounded-lg hover:bg-blue-700 transition-colors">
                            View All Products
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <?php include 'components/Footer.php'; ?>

    <script>
        // Auto-submit form when sort changes
        document.querySelector('select[name="sort"]').addEventListener('change', function() {
            this.form.submit();
        });

        // Add loading state to add to cart buttons
        document.querySelectorAll('button[name="add_to_cart"]').forEach(button => {
            button.addEventListener('click', function() {
                this.innerHTML = '<svg class="animate-spin -ml-1 mr-3 h-4 w-4 text-white inline" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>Adding...';
                this.disabled = true;
            });
        });
    </script>
</body>
</html>