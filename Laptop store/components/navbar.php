<nav class="sticky top-0 bg-white shadow-md z-50 px-6 py-4">
    <div class="flex items-center justify-between max-w-6xl mx-auto">
        <!-- Logo -->
        <div class="text-2xl font-bold">
            <span class="bg-blue-600 text-white px-3 py-1 rounded-lg mr-2">LAPTOP</span>Store
        </div>

        <!-- Navigation Links -->
        <div class="flex items-center gap-8 text-sm font-medium">
            <a href="index.php" class="hover:text-blue-600 transition-colors">Store</a>
            <a href="products.php" class="hover:text-blue-600 transition-colors">Products</a>
            <?php
            if (isset($_SESSION['user_data']) && $_SESSION['user_data']['is_logged_in']) {
                echo '<a href="profile.php" class="hover:text-blue-600 transition-colors">Profile</a>';
                echo '<a href="cart.php" class="hover:text-blue-600 transition-colors">Cart</a>';
            }
            ?>
        </div>

        <!-- Action Buttons -->
        <div class="flex items-center gap-4">
            <!-- Cart Icon with Count -->
            <a href="cart.php" class="relative">
                <svg class="w-6 h-6 text-gray-600 hover:text-blue-600 transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4m0 0L7 13m0 0l-1.5 6M7 13l-1.5 6m0 0h9M17 13v6a2 2 0 01-2 2H9a2 2 0 01-2-2v-6"></path>
                </svg>
                <?php if (isset($_SESSION['user_data']) && $_SESSION['user_data']['is_logged_in']): ?>
                    <span class="absolute -top-2 -right-2 bg-blue-600 text-white text-xs rounded-full h-5 w-5 flex items-center justify-center">
                        <?php
                        $cart_count = mysqli_fetch_array(mysqli_query(
                            $conn,
                            "SELECT COUNT(cart_id) as cart_count FROM cart WHERE user = '{$_SESSION['user_data']['user_id']}'"
                        ))['cart_count'];
                        echo $cart_count;
                        ?>
                    </span>
                <?php endif; ?>
            </a>

            <!-- Sign In/Out Button -->
            <?php if (isset($_SESSION['user_data']) && $_SESSION['user_data']['is_logged_in']): ?>
                <a href="logout.php" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg transition-colors">
                    Sign Out
                </a>
            <?php else: ?>
                <a href="signin.php" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg transition-colors">
                    Sign In
                </a>
            <?php endif; ?>
        </div>
    </div>
</nav>