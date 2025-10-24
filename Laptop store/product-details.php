<?php
include 'config.php';

// Get product ID from URL
$product_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($product_id <= 0) {
    header('Location: products.php');
    exit();
}

// Handle Add to Cart
if (isset($_POST['add_to_cart']) && isset($_SESSION['user_data']) && $_SESSION['user_data']['is_logged_in']) {
    $user_id = (int)$_SESSION['user_data']['user_id'];
    $quantity = (int)($_POST['quantity'] ?? 1);
    
    if ($quantity > 0) {
        // Check if item already exists in cart
        $check_stmt = $conn->prepare("SELECT cart_id FROM cart WHERE user = ? AND item = ?");
        $check_stmt->bind_param("ii", $user_id, $product_id);
        $check_stmt->execute();
        $check_result = $check_stmt->get_result();
        
        if ($check_result->num_rows > 0) {
            // Update quantity
            $update_stmt = $conn->prepare("UPDATE cart SET quantity = quantity + ? WHERE user = ? AND item = ?");
            $update_stmt->bind_param("iii", $quantity, $user_id, $product_id);
            $update_stmt->execute();
            $update_stmt->close();
        } else {
            // Add new item
            $insert_stmt = $conn->prepare("INSERT INTO cart (user, item, quantity) VALUES (?, ?, ?)");
            $insert_stmt->bind_param("iii", $user_id, $product_id, $quantity);
            $insert_stmt->execute();
            $insert_stmt->close();
        }
        $check_stmt->close();
        
        $_SESSION['success_message'] = 'Product added to cart successfully!';
    }
}

// Handle Add to Wishlist
if (isset($_POST['add_to_wishlist']) && isset($_SESSION['user_data']) && $_SESSION['user_data']['is_logged_in']) {
    $user_id = (int)$_SESSION['user_data']['user_id'];
    
    // Check if already in wishlist
    $check_stmt = $conn->prepare("SELECT id FROM wishlist WHERE user_id = ? AND product_id = ?");
    $check_stmt->bind_param("ii", $user_id, $product_id);
    $check_stmt->execute();
    $check_result = $check_stmt->get_result();
    
    if ($check_result->num_rows == 0) {
        $insert_stmt = $conn->prepare("INSERT INTO wishlist (user_id, product_id) VALUES (?, ?)");
        $insert_stmt->bind_param("ii", $user_id, $product_id);
        $insert_stmt->execute();
        $insert_stmt->close();
        $_SESSION['success_message'] = 'Product added to wishlist!';
    } else {
        $_SESSION['info_message'] = 'Product is already in your wishlist.';
    }
    $check_stmt->close();
}

// Get product details
$stmt = $conn->prepare("SELECT * FROM products WHERE id = ? AND is_active = 1");
$stmt->bind_param("i", $product_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows == 0) {
    header('Location: products.php');
    exit();
}

$product = $result->fetch_assoc();
$stmt->close();

// Get related products
$related_stmt = $conn->prepare("SELECT * FROM products WHERE category = ? AND id != ? AND is_active = 1 LIMIT 4");
$related_stmt->bind_param("si", $product['category'], $product_id);
$related_stmt->execute();
$related_result = $related_stmt->get_result();

// Get reviews
$reviews_stmt = $conn->prepare("
    SELECT r.*, u.username 
    FROM reviews r 
    JOIN users u ON r.user_id = u.id 
    WHERE r.product_id = ? AND r.is_approved = 1 
    ORDER BY r.created_at DESC 
    LIMIT 10
");
$reviews_stmt->bind_param("i", $product_id);
$reviews_stmt->execute();
$reviews_result = $reviews_stmt->get_result();

// Calculate average rating
$rating_stmt = $conn->prepare("SELECT AVG(rating) as avg_rating, COUNT(*) as total_reviews FROM reviews WHERE product_id = ? AND is_approved = 1");
$rating_stmt->bind_param("i", $product_id);
$rating_stmt->execute();
$rating_result = $rating_stmt->get_result();
$rating_data = $rating_result->fetch_assoc();
$avg_rating = round($rating_data['avg_rating'], 1);
$total_reviews = $rating_data['total_reviews'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($product['name']); ?> - Laptop Store</title>
    <meta name="description" content="<?php echo htmlspecialchars($product['short_description'] ?? substr($product['description'], 0, 160)); ?>">
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50">
    <?php include 'components/navbar.php'; ?>
    
    <div class="max-w-7xl mx-auto px-4 py-8">
        <!-- Breadcrumb -->
        <nav class="flex mb-8" aria-label="Breadcrumb">
            <ol class="inline-flex items-center space-x-1 md:space-x-3">
                <li class="inline-flex items-center">
                    <a href="index.php" class="text-gray-700 hover:text-blue-600">Home</a>
                </li>
                <li>
                    <div class="flex items-center">
                        <svg class="w-6 h-6 text-gray-400" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M7.293 14.707a1 1 0 010-1.414L10.586 10 7.293 6.707a1 1 0 011.414-1.414l4 4a1 1 0 010 1.414l-4 4a1 1 0 01-1.414 0z" clip-rule="evenodd"></path>
                        </svg>
                        <a href="products.php" class="ml-1 text-gray-700 hover:text-blue-600">Products</a>
                    </div>
                </li>
                <li>
                    <div class="flex items-center">
                        <svg class="w-6 h-6 text-gray-400" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M7.293 14.707a1 1 0 010-1.414L10.586 10 7.293 6.707a1 1 0 011.414-1.414l4 4a1 1 0 010 1.414l-4 4a1 1 0 01-1.414 0z" clip-rule="evenodd"></path>
                        </svg>
                        <span class="ml-1 text-gray-500"><?php echo htmlspecialchars($product['name']); ?></span>
                    </div>
                </li>
            </ol>
        </nav>

        <!-- Success/Error Messages -->
        <?php if (isset($_SESSION['success_message'])): ?>
            <div class="mb-6 bg-green-50 border border-green-200 text-green-700 px-4 py-3 rounded-lg">
                <?php echo $_SESSION['success_message']; unset($_SESSION['success_message']); ?>
            </div>
        <?php endif; ?>

        <?php if (isset($_SESSION['info_message'])): ?>
            <div class="mb-6 bg-blue-50 border border-blue-200 text-blue-700 px-4 py-3 rounded-lg">
                <?php echo $_SESSION['info_message']; unset($_SESSION['info_message']); ?>
            </div>
        <?php endif; ?>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-12 mb-12">
            <!-- Product Images -->
            <div class="space-y-4">
                <div class="aspect-square bg-white rounded-lg shadow-md overflow-hidden">
                    <img src="assets/img/<?php echo htmlspecialchars($product['image']); ?>" 
                         alt="<?php echo htmlspecialchars($product['name']); ?>" 
                         class="w-full h-full object-cover">
                </div>
            </div>

            <!-- Product Info -->
            <div class="space-y-6">
                <div>
                    <h1 class="text-3xl font-bold text-gray-900 mb-2"><?php echo htmlspecialchars($product['name']); ?></h1>
                    <div class="flex items-center space-x-4 mb-4">
                        <div class="flex items-center">
                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                <svg class="w-5 h-5 <?php echo $i <= $avg_rating ? 'text-yellow-400' : 'text-gray-300'; ?> fill-current" viewBox="0 0 20 20">
                                    <path d="M10 15l-5.878 3.09 1.123-6.545L.489 6.91l6.572-.955L10 0l2.939 5.955 6.572.955-4.756 4.635 1.123 6.545z"/>
                                </svg>
                            <?php endfor; ?>
                            <span class="ml-2 text-sm text-gray-600">(<?php echo $total_reviews; ?> reviews)</span>
                        </div>
                        <?php if ($product['stock_quantity'] > 0): ?>
                            <span class="text-green-600 text-sm font-medium">In Stock (<?php echo $product['stock_quantity']; ?>)</span>
                        <?php else: ?>
                            <span class="text-red-600 text-sm font-medium">Out of Stock</span>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Price -->
                <div class="space-y-2">
                    <?php if ($product['sale_price']): ?>
                        <div class="flex items-center space-x-3">
                            <span class="text-3xl font-bold text-red-600">$<?php echo number_format($product['sale_price'], 2); ?></span>
                            <span class="text-xl text-gray-500 line-through">$<?php echo number_format($product['price'], 2); ?></span>
                            <span class="bg-red-100 text-red-800 text-sm font-medium px-2.5 py-0.5 rounded">
                                Save $<?php echo number_format($product['price'] - $product['sale_price'], 2); ?>
                            </span>
                        </div>
                    <?php else: ?>
                        <span class="text-3xl font-bold text-gray-900">$<?php echo number_format($product['price'], 2); ?></span>
                    <?php endif; ?>
                </div>

                <!-- Short Description -->
                <?php if ($product['short_description']): ?>
                    <p class="text-gray-600 text-lg"><?php echo htmlspecialchars($product['short_description']); ?></p>
                <?php endif; ?>

                <!-- Key Specifications -->
                <div class="bg-gray-50 rounded-lg p-4">
                    <h3 class="font-semibold text-gray-900 mb-3">Key Specifications</h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-sm">
                        <?php if ($product['processor']): ?>
                            <div><span class="font-medium">Processor:</span> <?php echo htmlspecialchars($product['processor']); ?></div>
                        <?php endif; ?>
                        <?php if ($product['ram']): ?>
                            <div><span class="font-medium">RAM:</span> <?php echo htmlspecialchars($product['ram']); ?></div>
                        <?php endif; ?>
                        <?php if ($product['storage']): ?>
                            <div><span class="font-medium">Storage:</span> <?php echo htmlspecialchars($product['storage']); ?></div>
                        <?php endif; ?>
                        <?php if ($product['graphics']): ?>
                            <div><span class="font-medium">Graphics:</span> <?php echo htmlspecialchars($product['graphics']); ?></div>
                        <?php endif; ?>
                        <?php if ($product['screen_size']): ?>
                            <div><span class="font-medium">Display:</span> <?php echo htmlspecialchars($product['screen_size']); ?></div>
                        <?php endif; ?>
                        <?php if ($product['operating_system']): ?>
                            <div><span class="font-medium">OS:</span> <?php echo htmlspecialchars($product['operating_system']); ?></div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Add to Cart Form -->
                <?php if ($product['stock_quantity'] > 0): ?>
                    <form method="POST" class="space-y-4">
                        <div class="flex items-center space-x-4">
                            <label for="quantity" class="font-medium text-gray-700">Quantity:</label>
                            <select name="quantity" id="quantity" class="border border-gray-300 rounded-md px-3 py-2">
                                <?php for ($i = 1; $i <= min(10, $product['stock_quantity']); $i++): ?>
                                    <option value="<?php echo $i; ?>"><?php echo $i; ?></option>
                                <?php endfor; ?>
                            </select>
                        </div>
                        
                        <div class="flex space-x-4">
                            <?php if (isset($_SESSION['user_data']) && $_SESSION['user_data']['is_logged_in']): ?>
                                <button type="submit" name="add_to_cart" class="flex-1 bg-blue-600 text-white py-3 px-6 rounded-lg hover:bg-blue-700 transition-colors font-medium">
                                    Add to Cart
                                </button>
                                <button type="submit" name="add_to_wishlist" class="bg-gray-200 text-gray-700 py-3 px-6 rounded-lg hover:bg-gray-300 transition-colors">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"></path>
                                    </svg>
                                </button>
                            <?php else: ?>
                                <a href="signin.php" class="flex-1 bg-blue-600 text-white py-3 px-6 rounded-lg hover:bg-blue-700 transition-colors font-medium text-center">
                                    Sign In to Purchase
                                </a>
                            <?php endif; ?>
                        </div>
                    </form>
                <?php else: ?>
                    <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg">
                        This product is currently out of stock.
                    </div>
                <?php endif; ?>

                <!-- Additional Info -->
                <div class="border-t pt-6 space-y-3 text-sm text-gray-600">
                    <?php if ($product['sku']): ?>
                        <div><span class="font-medium">SKU:</span> <?php echo htmlspecialchars($product['sku']); ?></div>
                    <?php endif; ?>
                    <?php if ($product['brand']): ?>
                        <div><span class="font-medium">Brand:</span> <?php echo htmlspecialchars($product['brand']); ?></div>
                    <?php endif; ?>
                    <?php if ($product['warranty']): ?>
                        <div><span class="font-medium">Warranty:</span> <?php echo htmlspecialchars($product['warranty']); ?></div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Product Details Tabs -->
        <div class="bg-white rounded-lg shadow-md">
            <div class="border-b border-gray-200">
                <nav class="-mb-px flex space-x-8" aria-label="Tabs">
                    <button class="tab-button active border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300 whitespace-nowrap py-4 px-1 border-b-2 font-medium text-sm" data-tab="description">
                        Description
                    </button>
                    <button class="tab-button border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300 whitespace-nowrap py-4 px-1 border-b-2 font-medium text-sm" data-tab="specifications">
                        Specifications
                    </button>
                    <button class="tab-button border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300 whitespace-nowrap py-4 px-1 border-b-2 font-medium text-sm" data-tab="reviews">
                        Reviews (<?php echo $total_reviews; ?>)
                    </button>
                </nav>
            </div>
            
            <div class="p-6">
                <!-- Description Tab -->
                <div id="description" class="tab-content">
                    <div class="prose max-w-none">
                        <?php echo nl2br(htmlspecialchars($product['description'])); ?>
                    </div>
                </div>

                <!-- Specifications Tab -->
                <div id="specifications" class="tab-content hidden">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <?php
                        $specs = [
                            'Brand' => $product['brand'],
                            'Model' => $product['model'],
                            'Processor' => $product['processor'],
                            'RAM' => $product['ram'],
                            'Storage' => $product['storage'],
                            'Graphics' => $product['graphics'],
                            'Screen Size' => $product['screen_size'],
                            'Operating System' => $product['operating_system'],
                            'Weight' => $product['weight'],
                            'Color' => $product['color'],
                            'Warranty' => $product['warranty']
                        ];
                        
                        foreach ($specs as $label => $value):
                            if ($value):
                        ?>
                            <div class="flex justify-between py-2 border-b border-gray-200">
                                <span class="font-medium text-gray-700"><?php echo $label; ?>:</span>
                                <span class="text-gray-600"><?php echo htmlspecialchars($value); ?></span>
                            </div>
                        <?php 
                            endif;
                        endforeach; 
                        ?>
                    </div>
                </div>

                <!-- Reviews Tab -->
                <div id="reviews" class="tab-content hidden">
                    <?php if ($total_reviews > 0): ?>
                        <div class="space-y-6">
                            <?php while ($review = $reviews_result->fetch_assoc()): ?>
                                <div class="border-b border-gray-200 pb-6">
                                    <div class="flex items-center justify-between mb-2">
                                        <div class="flex items-center space-x-2">
                                            <span class="font-medium text-gray-900"><?php echo htmlspecialchars($review['username']); ?></span>
                                            <div class="flex">
                                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                                    <svg class="w-4 h-4 <?php echo $i <= $review['rating'] ? 'text-yellow-400' : 'text-gray-300'; ?> fill-current" viewBox="0 0 20 20">
                                                        <path d="M10 15l-5.878 3.09 1.123-6.545L.489 6.91l6.572-.955L10 0l2.939 5.955 6.572.955-4.756 4.635 1.123 6.545z"/>
                                                    </svg>
                                                <?php endfor; ?>
                                            </div>
                                        </div>
                                        <span class="text-sm text-gray-500"><?php echo date('M j, Y', strtotime($review['created_at'])); ?></span>
                                    </div>
                                    <?php if ($review['title']): ?>
                                        <h4 class="font-medium text-gray-900 mb-2"><?php echo htmlspecialchars($review['title']); ?></h4>
                                    <?php endif; ?>
                                    <p class="text-gray-600"><?php echo nl2br(htmlspecialchars($review['comment'])); ?></p>
                                </div>
                            <?php endwhile; ?>
                        </div>
                    <?php else: ?>
                        <p class="text-gray-500 text-center py-8">No reviews yet. Be the first to review this product!</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Related Products -->
        <?php if ($related_result->num_rows > 0): ?>
            <div class="mt-16">
                <h2 class="text-2xl font-bold text-gray-900 mb-8">Related Products</h2>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
                    <?php while ($related = $related_result->fetch_assoc()): ?>
                        <div class="bg-white rounded-lg shadow-md overflow-hidden hover:shadow-xl transition-shadow">
                            <img src="assets/img/<?php echo htmlspecialchars($related['image']); ?>" 
                                 alt="<?php echo htmlspecialchars($related['name']); ?>" 
                                 class="w-full h-48 object-cover">
                            <div class="p-4">
                                <h3 class="font-semibold text-lg mb-2"><?php echo htmlspecialchars($related['name']); ?></h3>
                                <div class="flex justify-between items-center">
                                    <span class="font-bold text-blue-600">$<?php echo number_format($related['sale_price'] ?? $related['price'], 2); ?></span>
                                    <a href="product-details.php?id=<?php echo $related['id']; ?>" class="text-sm bg-blue-600 text-white px-3 py-1 rounded hover:bg-blue-700">
                                        View
                                    </a>
                                </div>
                            </div>
                        </div>
                    <?php endwhile; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <?php include 'components/Footer.php'; ?>

    <script>
        // Tab functionality
        document.querySelectorAll('.tab-button').forEach(button => {
            button.addEventListener('click', () => {
                const tabId = button.getAttribute('data-tab');
                
                // Remove active class from all buttons and contents
                document.querySelectorAll('.tab-button').forEach(btn => {
                    btn.classList.remove('active', 'border-blue-500', 'text-blue-600');
                    btn.classList.add('border-transparent', 'text-gray-500');
                });
                document.querySelectorAll('.tab-content').forEach(content => {
                    content.classList.add('hidden');
                });
                
                // Add active class to clicked button and show content
                button.classList.add('active', 'border-blue-500', 'text-blue-600');
                button.classList.remove('border-transparent', 'text-gray-500');
                document.getElementById(tabId).classList.remove('hidden');
            });
        });
    </script>
</body>
</html>