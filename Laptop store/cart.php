<?php 
include 'config.php';

$cart_items = [];
$total_price = 0;

// Handle item removal
if (isset($_GET['user']) && isset($_GET['item'])) {
    $user_id = $_GET['user'];
    $item_id = $_GET['item'];
    
    // Remove item from cart
    mysqli_query($conn, "DELETE FROM cart WHERE user = '$user_id' AND item = '$item_id'");
    header("Location: cart.php");
    exit();
}

// Handle quantity update
if (isset($_POST['update_quantity'])) {
    $cart_id = $_POST['cart_id'];
    $new_quantity = $_POST['quantity'];
    
    mysqli_query($conn, "UPDATE cart SET quantity = '$new_quantity' WHERE cart_id = '$cart_id'");
    header("Location: cart.php");
    exit();
}

if (isset($_SESSION['user_data']) && $_SESSION['user_data']['is_logged_in']) {
    $user_id = $_SESSION['user_data']['user_id'];
    
    // Fetch cart items for the logged-in user
    $query = "SELECT c.cart_id, c.item, c.quantity AS cart_quantity, p.id AS item_id, p.name AS item_name, p.description, p.price, p.image AS image_url 
              FROM cart c 
              JOIN products p ON c.item = p.id 
              WHERE c.user = '$user_id'";
    $result = mysqli_query($conn, $query);
    
    while ($row = mysqli_fetch_assoc($result)) {
        $cart_items[] = $row;
        $total_price += $row['price'] * $row['cart_quantity'];
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Shopping Cart - Laptop Store</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100">
    <?php include 'components/navbar.php'; ?>
    
    <div class="max-w-6xl mx-auto py-8 px-4">
        <h1 class="text-3xl font-bold mb-8 text-center">Shopping Cart</h1>
        
        <?php if (empty($cart_items)): ?>
            <div class="text-center py-16">
                <div class="mb-4">
                    <svg class="w-24 h-24 mx-auto text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4m0 0L7 13m0 0l-1.5 6M7 13l-1.5 6m0 0h9M17 13v6a2 2 0 01-2 2H9a2 2 0 01-2-2v-6"></path>
                    </svg>
                </div>
                <h2 class="text-xl font-semibold text-gray-600 mb-4">Your cart is empty</h2>
                <p class="text-gray-500 mb-6">Add some laptops to your cart to get started!</p>
                <a href="products.php" class="bg-blue-600 text-white px-6 py-3 rounded-lg hover:bg-blue-700 transition-colors">
                    Continue Shopping
                </a>
            </div>
        <?php else: ?>
            <div class="grid gap-6 lg:grid-cols-3">
                <!-- Cart Items -->
                <div class="lg:col-span-2 space-y-4">
                    <?php foreach($cart_items as $item): ?>
                        <div class="bg-white rounded-lg shadow-md p-6">
                            <div class="flex flex-col md:flex-row gap-4">
                                <!-- Product Image -->
                                <div class="flex-shrink-0">
                                    <img src="assets/img/<?php echo $item['image_url']; ?>" 
                                         alt="<?php echo $item['item_name']; ?>" 
                                         class="w-32 h-32 object-cover rounded-lg">
                                </div>
                                
                                <!-- Product Details -->
                                <div class="flex-grow">
                                    <h3 class="text-lg font-semibold mb-2"><?php echo $item['item_name']; ?></h3>
                                    <p class="text-gray-600 text-sm mb-4"><?php echo substr($item['description'], 0, 100); ?>...</p>
                                    
                                    <div class="flex items-center justify-between">
                                        <div class="text-xl font-bold text-blue-600">
                                            $<?php echo number_format($item['price'], 2); ?>
                                        </div>
                                        
                                        <!-- Quantity Controls -->
                                        <form method="POST" class="flex items-center gap-2">
                                            <input type="hidden" name="cart_id" value="<?php echo $item['cart_id']; ?>">
                                            <label class="text-sm text-gray-600">Qty:</label>
                                            <input type="number" 
                                                   name="quantity" 
                                                   value="<?php echo $item['cart_quantity']; ?>" 
                                                   min="1" 
                                                   max="10"
                                                   class="w-16 px-2 py-1 border border-gray-300 rounded text-center">
                                            <button type="submit" 
                                                    name="update_quantity" 
                                                    class="bg-gray-500 text-white px-3 py-1 rounded text-sm hover:bg-gray-600 transition-colors">
                                                Update
                                            </button>
                                        </form>
                                    </div>
                                    
                                    <!-- Remove Button -->
                                    <div class="mt-4">
                                        <a href="cart.php?user=<?php echo $_SESSION['user_data']['user_id']; ?>&item=<?php echo $item['item_id']; ?>" 
                                           class="text-red-600 hover:text-red-800 text-sm font-medium"
                                           onclick="return confirm('Are you sure you want to remove this item?')">
                                            Remove from Cart
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                
                <!-- Order Summary -->
                <div class="bg-white rounded-lg shadow-md p-6 h-fit">
                    <h3 class="text-lg font-semibold mb-4">Order Summary</h3>
                    
                    <div class="space-y-2 mb-4">
                        <div class="flex justify-between">
                            <span>Items (<?php echo count($cart_items); ?>):</span>
                            <span>$<?php echo number_format($total_price, 2); ?></span>
                        </div>
                        <div class="flex justify-between">
                            <span>Shipping:</span>
                            <span>Free</span>
                        </div>
                        <hr class="my-2">
                        <div class="flex justify-between font-bold text-lg">
                            <span>Total:</span>
                            <span class="text-blue-600">$<?php echo number_format($total_price, 2); ?></span>
                        </div>
                    </div>
                    
                    <a href="checkout.php" class="block w-full bg-blue-600 text-white py-3 rounded-lg font-semibold hover:bg-blue-700 transition-colors mb-3 text-center">
                        Proceed to Checkout
                    </a>
                    
                    <a href="products.php" class="block text-center text-blue-600 hover:text-blue-800 text-sm">
                        Continue Shopping
                    </a>
                </div>
            </div>
        <?php endif; ?>
    </div>
    
    <?php include 'components/Footer.php'; ?>
</body>
</html>