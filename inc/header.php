<nav class="bg-gray-800 shadow-md border-b border-gray-700">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex items-center justify-between h-20">
            <!-- Logo -->
            <div class="shrink-0 flex items-center gap-3">
                <img src="assets/img/logo.png" alt="Logo" class="h-16 w-full">
            </div>

            <!-- Menu Items -->
            <div class="flex items-center space-x-2 sm:space-x-4 md:space-x-8">
                <a href="index.php" class="menu-item cursor-pointer flex flex-col items-center text-center text-gray-300 hover:text-white transition-colors <?php if ($menu == "home") {
                    echo 'active';
                } ?>">
                    <span class="material-icons mb-1">dashboard</span>
                    <span class="text-xs sm:text-sm font-medium">Dashboard</span>
                </a>
                <a href="invoices.php" class="menu-item cursor-pointer flex flex-col items-center text-center text-gray-300 hover:text-white transition-colors <?php if ($menu == "invoice") {
                    echo 'active';
                } ?>">
                    <span class="material-icons mb-1">receipt_long</span>
                    <span class="text-xs sm:text-sm font-medium">Invoices</span>
                </a>
                <a href="categories.php" class="menu-item cursor-pointer flex flex-col items-center text-center text-gray-300 hover:text-white transition-colors <?php if ($menu == "category") {
                    echo 'active';
                } ?>">
                    <span class="material-icons mb-1">category</span>
                    <span class="text-xs sm:text-sm font-medium hidden sm:inline">Categories</span>
                    <span class="text-xs sm:text-sm font-medium inline sm:hidden">Category</span>
                </a>
                <a href="products.php" class="menu-item cursor-pointer flex flex-col items-center text-center text-gray-300 hover:text-white transition-colors <?php if ($menu == "product") {
                    echo 'active';
                } ?>">
                    <span class="material-icons mb-1">inventory_2</span>
                    <span class="text-xs sm:text-sm font-medium">Products</span>
                </a>
                <a href="customers.php" class="menu-item cursor-pointer flex flex-col items-center text-center text-gray-300 hover:text-white transition-colors <?php if ($menu == "customer") {
                    echo 'active';
                } ?>">
                    <span class="material-icons mb-1">people</span>
                    <span class="text-xs sm:text-sm font-medium hidden sm:inline">Customers</span>
                    <span class="text-xs sm:text-sm font-medium inline sm:hidden">Customer</span>
                </a>
            </div>

            <!-- Dark Mode Toggle removed as per request -->
            <div class="relative flex items-center gap-3">
                <?php $authUser = ps_get_auth_user(); ?>
                <button type="button"
                    class="account-menu-toggle inline-flex h-11 w-11 items-center justify-center rounded-full border border-gray-600 text-gray-200 transition-colors hover:border-blue-500 hover:text-white"
                    aria-expanded="false" aria-haspopup="true" aria-label="Open account menu">
                    <i class="fa fa-user text-lg" aria-hidden="true"></i>
                </button>
                <div class="account-menu absolute right-0 top-14 z-50 hidden min-w-64 overflow-hidden rounded-2xl border border-gray-700 bg-gray-900 shadow-2xl shadow-black/40">
                    <div class="border-b border-gray-800 px-4 py-3">
                        <div class="text-sm font-semibold text-white"><?= htmlspecialchars($authUser['name'] ?? 'Admin'); ?></div>
                        <div class="text-xs text-gray-400"><?= htmlspecialchars($authUser['email'] ?? ''); ?></div>
                    </div>
                    <div class="py-2">
                        <a href="profile.php"
                            class="flex items-center gap-3 px-4 py-3 text-sm text-gray-200 transition-colors hover:bg-gray-800 hover:text-white">
                            <i class="fa fa-user text-sm" aria-hidden="true"></i>
                            <span>Profile</span>
                        </a>
                        <a href="logout.php"
                            class="flex items-center gap-3 px-4 py-3 text-sm text-gray-200 transition-colors hover:bg-gray-800 hover:text-white">
                            <span class="material-icons text-base">logout</span>
                            <span>Logout</span>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</nav>
