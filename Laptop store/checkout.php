<?php
include 'config.php';

// Check if user is logged in
if (!isset($_SESSION['user_data']) || !$_SESSION['user_data']['is_logged_in']) {
    header('Location: signin.php');
    exit();
}

$user_id = $_SESSION['user_data']['user_id'];

// Get cart items
$cart_query = "
    SELECT c.*, p.name, p.price, p.sale_price, p.image, p.stock_quantity 
    FROM cart c 
    JOIN products p ON c.item = p.id 
    WHERE c.user = ? AND p.is_active = 1
";
$cart_stmt = $conn->prepare($cart_query);
$cart_stmt->bind_param("i", $user_id);
$cart_stmt->execute();
$cart_result = $cart_stmt->get_result();

$cart_items = [];
$subtotal = 0;

while ($item = $cart_result->fetch_assoc()) {
    $price = $item['sale_price'] ?? $item['price'];
    $item['total'] = $price * $item['quantity'];
    $subtotal += $item['total'];
    $cart_items[] = $item;
}

if (empty($cart_items)) {
    header('Location: cart.php');
    exit();
}

// Calculate totals
$tax_rate = 0.08; // 8% tax
$tax_amount = $subtotal * $tax_rate;
$shipping_amount = $subtotal > 100 ? 0 : 15.99; // Free shipping over $100
$total_amount = $subtotal + $tax_amount + $shipping_amount;

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $first_name = trim($_POST['first_name']);
    $last_name = trim($_POST['last_name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $address = trim($_POST['address']);
    $city = trim($_POST['city']);
    $state = trim($_POST['state']);
    $zip_code = trim($_POST['zip_code']);
    $payment_method = $_POST['payment_method'];
    
    // Validation
    $errors = [];
    if (empty($first_name)) $errors[] = 'First name is required';
    if (empty($last_name)) $errors[] = 'Last name is required';
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Valid email is required';
    if (empty($phone)) $errors[] = 'Phone number is required';
    if (empty($address)) $errors[] = 'Address is required';
    if (empty($city)) $errors[] = 'City is required';
    if (empty($state)) $errors[] = 'State is required';
    if (empty($zip_code)) $errors[] = 'ZIP code is required';
    if (empty($payment_method)) $errors[] = 'Payment method is required';
    
    if (empty($errors)) {
        // Create order
        $order_number = 'ORD-' . date('Ymd') . '-' . strtoupper(substr(uniqid(), -6));
        $shipping_address = json_encode([
            'first_name' => $first_name,
            'last_name' => $last_name,
            'email' => $email,
            'phone' => $phone,
            'address' => $address,
            'city' => $city,
            'state' => $state,
            'zip_code' => $zip_code
        ]);
        
        $conn->begin_transaction();
        
        try {
            // Insert order
            $order_stmt = $conn->prepare("
                INSERT INTO orders (user_id, order_number, status, total_amount, subtotal, tax_amount, shipping_amount, payment_method, shipping_address) 
                VALUES (?, ?, 'pending', ?, ?, ?, ?, ?, ?)
            ");
            $order_stmt->bind_param("isddddss", $user_id, $order_number, $total_amount, $subtotal, $tax_amount, $shipping_amount, $payment_method, $shipping_address);
            $order_stmt->execute();
            $order_id = $conn->insert_id;
            
            // Insert order items
            $item_stmt = $conn->prepare("
                INSERT INTO order_items (order_id, product_id, product_name, product_price, quantity, total_price) 
                VALUES (?, ?, ?, ?, ?, ?)
            ");
            
            foreach ($cart_items as $item) {
                $price = $item['sale_price'] ?? $item['price'];
                $item_stmt->bind_param("iisdid", $order_id, $item['item'], $item['name'], $price, $item['quantity'], $item['total']);
                $item_stmt->execute();
                
                // Update stock
                $stock_stmt = $conn->prepare("UPDATE products SET stock_quantity = stock_quantity - ? WHERE id = ?");
                $stock_stmt->bind_param("ii", $item['quantity'], $item['item']);
                $stock_stmt->execute();
            }
            
            // Clear cart
            $clear_cart = $conn->prepare("DELETE FROM cart WHERE user = ?");
            $clear_cart->bind_param("i", $user_id);
            $clear_cart->execute();
            
            $conn->commit();
            
            $_SESSION['success_message'] = 'Order placed successfully! Order number: ' . $order_number;
            header('Location: order-confirmation.php?order=' . $order_number);
            exit();
            
        } catch (Exception $e) {
            $conn->rollback();
            $errors[] = 'Failed to process order. Please try again.';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout - Laptop Store</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50">
    <?php include 'components/navbar.php'; ?>
    
    <div class="max-w-7xl mx-auto px-4 py-8">
        <h1 class="text-3xl font-bold text-gray-900 mb-8">Checkout</h1>
        
        <?php if (!empty($errors)): ?>
            <div class="mb-6 bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg">
                <ul class="list-disc list-inside">
                    <?php foreach ($errors as $error): ?>
                        <li><?php echo htmlspecialchars($error); ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>
        
        <form method="POST" class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            <!-- Shipping Information -->
            <div class="lg:col-span-2 space-y-6">
                <div class="bg-white rounded-lg shadow-md p-6">
                    <h2 class="text-xl font-semibold mb-4">Shipping Information</h2>
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label for="first_name" class="block text-sm font-medium text-gray-700 mb-2">First Name *</label>
                            <input type="text" id="first_name" name="first_name" required 
                                   value="<?php echo htmlspecialchars($_POST['first_name'] ?? ''); ?>"
                                   class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                        </div>
                        
                        <div>
                            <label for="last_name" class="block text-sm font-medium text-gray-700 mb-2">Last Name *</label>
                            <input type="text" id="last_name" name="last_name" required 
                                   value="<?php echo htmlspecialchars($_POST['last_name'] ?? ''); ?>"
                                   class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                        </div>
                        
                        <div>
                            <label for="email" class="block text-sm font-medium text-gray-700 mb-2">Email *</label>
                            <input type="email" id="email" name="email" required 
                                   value="<?php echo htmlspecialchars($_POST['email'] ?? $_SESSION['user_data']['email']); ?>"
                                   class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                        </div>
                        
                        <div>
                            <label for="phone" class="block text-sm font-medium text-gray-700 mb-2">Phone *</label>
                            <input type="tel" id="phone" name="phone" required 
                                   value="<?php echo htmlspecialchars($_POST['phone'] ?? ''); ?>"
                                   class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                        </div>
                        
                        <div class="md:col-span-2">
                            <label for="address" class="block text-sm font-medium text-gray-700 mb-2">Address *</label>
                            <input type="text" id="address" name="address" required 
                                   value="<?php echo htmlspecialchars($_POST['address'] ?? ''); ?>"
                                   class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                        </div>
                        
                        <div>
                            <label for="city" class="block text-sm font-medium text-gray-700 mb-2">City *</label>
                            <input type="text" id="city" name="city" required 
                                   value="<?php echo htmlspecialchars($_POST['city'] ?? ''); ?>"
                                   class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                        </div>
                        
                        <div>
                            <label for="state" class="block text-sm font-medium text-gray-700 mb-2">State *</label>
                            <input type="text" id="state" name="state" required 
                                   value="<?php echo htmlspecialchars($_POST['state'] ?? ''); ?>"
                                   class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                        </div>
                        
                        <div>
                            <label for="zip_code" class="block text-sm font-medium text-gray-700 mb-2">ZIP Code *</label>
                            <input type="text" id="zip_code" name="zip_code" required 
                                   value="<?php echo htmlspecialchars($_POST['zip_code'] ?? ''); ?>"
                                   class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                        </div>
                    </div>
                </div>
                
                <!-- Payment Method -->
                <div class="bg-white rounded-lg shadow-md p-6">
                    <h2 class="text-xl font-semibold mb-4">Payment Method</h2>
                    
                    <div class="space-y-3">
                        <label class="flex items-center">
                            <input type="radio" name="payment_method" value="credit_card" class="mr-3" required>
                            <span>Credit Card</span>
                        </label>
                        <label class="flex items-center">
                            <input type="radio" name="payment_method" value="paypal" class="mr-3" required>
                            <span>PayPal</span>
                        </label>
                        <label class="flex items-center">
                            <input type="radio" name="payment_method" value="bank_transfer" class="mr-3" required>
                            <span>Bank Transfer</span>
                        </label>
                    </div>
                </div>
            </div>
            
            <!-- Order Summary -->
            <div class="space-y-6">
                <div class="bg-white rounded-lg shadow-md p-6">
                    <h2 class="text-xl font-semibold mb-4">Order Summary</h2>
                    
                    <div class="space-y-4">
                        <?php foreach ($cart_items as $item): ?>
                            <div class="flex items-center space-x-3">
                                <img src="assets/img/<?php echo htmlspecialchars($item['image']); ?>" 
                                     alt="<?php echo htmlspecialchars($item['name']); ?>" 
                                     class="w-16 h-16 object-cover rounded">
                                <div class="flex-1">
                                    <h3 class="font-medium text-sm"><?php echo htmlspecialchars($item['name']); ?></h3>
                                    <p class="text-gray-500 text-sm">Qty: <?php echo $item['quantity']; ?></p>
                                </div>
                                <span class="font-medium">$<?php echo number_format($item['total'], 2); ?></span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    
                    <div class="border-t pt-4 mt-4 space-y-2">
                        <div class="flex justify-between">
                            <span>Subtotal:</span>
                            <span>$<?php echo number_format($subtotal, 2); ?></span>
                        </div>
                        <div class="flex justify-between">
                            <span>Tax:</span>
                            <span>$<?php echo number_format($tax_amount, 2); ?></span>
                        </div>
                        <div class="flex justify-between">
                            <span>Shipping:</span>
                            <span><?php echo $shipping_amount > 0 ? '$' . number_format($shipping_amount, 2) : 'Free'; ?></span>
                        </div>
                        <div class="flex justify-between font-bold text-lg border-t pt-2">
                            <span>Total:</span>
                            <span>$<?php echo number_format($total_amount, 2); ?></span>
                        </div>
                    </div>
                    
                    <button type="submit" class="w-full mt-6 bg-blue-600 text-white py-3 rounded-lg hover:bg-blue-700 transition-colors font-medium">
                        Place Order
                    </button>
                </div>
                
                <div class="bg-blue-50 border border-blue-200 rounded-lg p-4">
                    <div class="flex">
                        <svg class="h-5 w-5 text-blue-400 mr-2" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M5 9V7a5 5 0 0110 0v2a2 2 0 012 2v5a2 2 0 01-2 2H5a2 2 0 01-2-2v-5a2 2 0 012-2zm8-2v2H7V7a3 3 0 016 0z" clip-rule="evenodd"></path>
                        </svg>
                        <div>
                            <h3 class="text-sm font-medium text-blue-800">Secure Checkout</h3>
                            <p class="text-sm text-blue-700 mt-1">Your payment information is encrypted and secure.</p>
                        </div>
                    </div>
                </div>
            </div>
        </form>
    </div>
    
    <?php include 'components/Footer.php'; ?>
</body>
</html>