<?php
include 'config.php';

// Check if user is logged in
if (!isset($_SESSION['user_data']) || !$_SESSION['user_data']['is_logged_in']) {
    header('Location: signin.php');
    exit();
}

$order_number = $_GET['order'] ?? '';
if (empty($order_number)) {
    header('Location: index.php');
    exit();
}

$user_id = $_SESSION['user_data']['user_id'];

// Get order details
$order_stmt = $conn->prepare("SELECT * FROM orders WHERE order_number = ? AND user_id = ?");
$order_stmt->bind_param("si", $order_number, $user_id);
$order_stmt->execute();
$order_result = $order_stmt->get_result();

if ($order_result->num_rows == 0) {
    header('Location: index.php');
    exit();
}

$order = $order_result->fetch_assoc();
$shipping_address = json_decode($order['shipping_address'], true);

// Get order items
$items_stmt = $conn->prepare("SELECT * FROM order_items WHERE order_id = ?");
$items_stmt->bind_param("i", $order['id']);
$items_stmt->execute();
$items_result = $items_stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Confirmation - Laptop Store</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50">
    <?php include 'components/navbar.php'; ?>
    
    <div class="max-w-4xl mx-auto px-4 py-8">
        <!-- Success Message -->
        <div class="bg-green-50 border border-green-200 rounded-lg p-6 mb-8">
            <div class="flex items-center">
                <svg class="h-8 w-8 text-green-400 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                </svg>
                <div>
                    <h1 class="text-2xl font-bold text-green-800">Order Confirmed!</h1>
                    <p class="text-green-700 mt-1">Thank you for your purchase. Your order has been successfully placed.</p>
                </div>
            </div>
        </div>
        
        <!-- Order Details -->
        <div class="bg-white rounded-lg shadow-md p-6 mb-8">
            <h2 class="text-xl font-semibold mb-4">Order Details</h2>
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <h3 class="font-medium text-gray-900 mb-2">Order Information</h3>
                    <div class="space-y-1 text-sm">
                        <div><span class="font-medium">Order Number:</span> <?php echo htmlspecialchars($order['order_number']); ?></div>
                        <div><span class="font-medium">Order Date:</span> <?php echo date('M j, Y g:i A', strtotime($order['created_at'])); ?></div>
                        <div><span class="font-medium">Status:</span> 
                            <span class="inline-flex px-2 py-1 text-xs font-semibold rounded-full bg-yellow-100 text-yellow-800">
                                <?php echo ucfirst($order['status']); ?>
                            </span>
                        </div>
                        <div><span class="font-medium">Payment Method:</span> <?php echo ucwords(str_replace('_', ' ', $order['payment_method'])); ?></div>
                    </div>
                </div>
                
                <div>
                    <h3 class="font-medium text-gray-900 mb-2">Shipping Address</h3>
                    <div class="text-sm text-gray-600">
                        <div><?php echo htmlspecialchars($shipping_address['first_name'] . ' ' . $shipping_address['last_name']); ?></div>
                        <div><?php echo htmlspecialchars($shipping_address['address']); ?></div>
                        <div><?php echo htmlspecialchars($shipping_address['city'] . ', ' . $shipping_address['state'] . ' ' . $shipping_address['zip_code']); ?></div>
                        <div><?php echo htmlspecialchars($shipping_address['phone']); ?></div>
                        <div><?php echo htmlspecialchars($shipping_address['email']); ?></div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Order Items -->
        <div class="bg-white rounded-lg shadow-md p-6 mb-8">
            <h2 class="text-xl font-semibold mb-4">Order Items</h2>
            
            <div class="space-y-4">
                <?php while ($item = $items_result->fetch_assoc()): ?>
                    <div class="flex items-center justify-between py-4 border-b border-gray-200">
                        <div class="flex-1">
                            <h3 class="font-medium text-gray-900"><?php echo htmlspecialchars($item['product_name']); ?></h3>
                            <p class="text-gray-500 text-sm">Quantity: <?php echo $item['quantity']; ?></p>
                            <p class="text-gray-500 text-sm">Price: $<?php echo number_format($item['product_price'], 2); ?></p>
                        </div>
                        <div class="font-medium">
                            $<?php echo number_format($item['total_price'], 2); ?>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>
            
            <!-- Order Summary -->
            <div class="border-t pt-4 mt-4">
                <div class="flex justify-end">
                    <div class="w-64 space-y-2">
                        <div class="flex justify-between">
                            <span>Subtotal:</span>
                            <span>$<?php echo number_format($order['subtotal'], 2); ?></span>
                        </div>
                        <div class="flex justify-between">
                            <span>Tax:</span>
                            <span>$<?php echo number_format($order['tax_amount'], 2); ?></span>
                        </div>
                        <div class="flex justify-between">
                            <span>Shipping:</span>
                            <span><?php echo $order['shipping_amount'] > 0 ? '$' . number_format($order['shipping_amount'], 2) : 'Free'; ?></span>
                        </div>
                        <div class="flex justify-between font-bold text-lg border-t pt-2">
                            <span>Total:</span>
                            <span>$<?php echo number_format($order['total_amount'], 2); ?></span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Next Steps -->
        <div class="bg-blue-50 border border-blue-200 rounded-lg p-6">
            <h2 class="text-lg font-semibold text-blue-900 mb-3">What's Next?</h2>
            <div class="space-y-2 text-blue-800">
                <div class="flex items-start">
                    <svg class="h-5 w-5 text-blue-500 mr-2 mt-0.5" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"></path>
                    </svg>
                    <span>You will receive an order confirmation email shortly</span>
                </div>
                <div class="flex items-start">
                    <svg class="h-5 w-5 text-blue-500 mr-2 mt-0.5" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"></path>
                    </svg>
                    <span>Your order will be processed within 1-2 business days</span>
                </div>
                <div class="flex items-start">
                    <svg class="h-5 w-5 text-blue-500 mr-2 mt-0.5" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"></path>
                    </svg>
                    <span>You'll receive tracking information once your order ships</span>
                </div>
                <div class="flex items-start">
                    <svg class="h-5 w-5 text-blue-500 mr-2 mt-0.5" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"></path>
                    </svg>
                    <span>Estimated delivery: 3-7 business days</span>
                </div>
            </div>
        </div>
        
        <!-- Action Buttons -->
        <div class="flex flex-col sm:flex-row gap-4 mt-8">
            <a href="products.php" class="flex-1 bg-blue-600 text-white py-3 px-6 rounded-lg hover:bg-blue-700 transition-colors text-center font-medium">
                Continue Shopping
            </a>
            <a href="profile.php" class="flex-1 bg-gray-200 text-gray-700 py-3 px-6 rounded-lg hover:bg-gray-300 transition-colors text-center font-medium">
                View Order History
            </a>
        </div>
    </div>
    
    <?php include 'components/Footer.php'; ?>
</body>
</html>