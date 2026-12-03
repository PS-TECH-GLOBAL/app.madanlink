<?php
require_once 'inc/config.php';
$menu = 'home';

$totalCategory = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM `" . $tblPrefix . "category` WHERE `status`!=0"));
$totalProduct = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM `" . $tblPrefix . "products` WHERE `status`!=0"));
$totalCustomer = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM `" . $tblPrefix . "customers` WHERE `status`!=0"));
$totalInvoice = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM `" . $tblPrefix . "invoices` WHERE `status`!=0"));

// Fetch categories from database
$search = isset($_GET['search']) ? mysqli_real_escape_string($conn, $_GET['search']) : '';

// Get total count of categories
$countQuery = "SELECT COUNT(*) as total FROM `" . $tblPrefix . "category` WHERE `status`>0";
if (!empty($search)) {
    $countQuery .= " AND (`name` LIKE '%" . $search . "%' OR `keywords` LIKE '%" . $search . "%')";
}
$countResult = mysqli_fetch_assoc(mysqli_query($conn, $countQuery));
$totalCategories = $countResult['total'];

$categoryQuery = "SELECT * FROM `" . $tblPrefix . "category` WHERE `status`>0";
if (!empty($search)) {
    $categoryQuery .= " AND (`name` LIKE '%" . $search . "%' OR `keywords` LIKE '%" . $search . "%')";
}
$categoryQuery .= " ORDER BY `id` DESC LIMIT 50";
$categoryResult = mysqli_query($conn, $categoryQuery);
?>
<!DOCTYPE html>
<html lang="en" class="dark">

<head>

    <?php include_once 'inc/css.php'; ?>
    <style>
    </style>
</head>

<body class="bg-gray-900 transition-colors duration-300">
    <!-- Top Menu Bar -->
    <?php include_once 'inc/header.php'; ?>

    <!-- Main Content -->
    <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <!-- Dashboard Page -->
        <div id="dashboard-page" class="page-content">
            <h1 class="text-2xl font-bold text-white mb-6">Dashboard</h1>

            <!-- Stats Cards -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-8">
                <!-- Total Invoices Card -->
                <div class="bg-gray-800 rounded-lg shadow-md p-6 border border-gray-700">
                    <div class="flex items-center justify-between mb-4">
                        <div>
                            <p class="text-sm text-gray-400 mb-1">Total Invoices</p>
                            <h3 class="text-3xl font-bold text-white"><?= $totalInvoice['total']; ?>
                            </h3>
                        </div>
                        <div class="bg-blue-900 py-3 px-4 rounded-full">
                            <span class="material-icons text-white">receipt_long</span>
                        </div>
                    </div>
                    <a href="create-invoice.php"
                        class="w-full bg-blue-600 hover:bg-blue-700 text-white font-medium py-2 px-4 rounded-lg transition-colors flex items-center justify-center gap-2">
                        <span class="material-icons text-sm">add_circle</span>
                        Create Invoice
                    </a>
                </div>

                <!-- Total Categories Card -->
                <div class="bg-gray-800 rounded-lg shadow-md p-6 border border-gray-700">
                    <div class="flex items-center justify-between mb-4">
                        <div>
                            <p class="text-sm text-gray-400 mb-1">Total Categories</p>
                            <h3 class="text-3xl font-bold text-white"><?= $totalCategory['total']; ?>
                            </h3>
                        </div>
                        <div class="bg-green-900 py-3 px-4 rounded-full">
                            <span class="material-icons text-white">category</span>
                        </div>
                    </div>
                    <a href="add-category.php"
                        class="w-full bg-green-600 hover:bg-green-700 text-white font-medium py-2 px-4 rounded-lg transition-colors flex items-center justify-center gap-2">
                        <span class="material-icons text-sm">add_circle</span>
                        Add New Category
                    </a>
                </div>

                <!-- Total Products Card -->
                <div class="bg-gray-800 rounded-lg shadow-md p-6 border border-gray-700">
                    <div class="flex items-center justify-between mb-4">
                        <div>
                            <p class="text-sm text-gray-400 mb-1">Total Products</p>
                            <h3 class="text-3xl font-bold text-white"><?= $totalProduct['total']; ?>
                            </h3>
                        </div>
                        <div class="bg-purple-900 py-3 px-4 rounded-full">
                            <span class="material-icons text-white">inventory_2</span>
                        </div>
                    </div>
                    <a href="add-product.php"
                        class="w-full bg-purple-600 hover:bg-purple-700 text-white font-medium py-2 px-4 rounded-lg transition-colors flex items-center justify-center gap-2">
                        <span class="material-icons text-sm">add_circle</span>
                        Add New Product
                    </a>
                </div>

                <!-- Total Customers Card -->
                <div class="bg-gray-800 rounded-lg shadow-md p-6 border border-gray-700">
                    <div class="flex items-center justify-between mb-4">
                        <div>
                            <p class="text-sm text-gray-400 mb-1">Total Customers</p>
                            <h3 class="text-3xl font-bold text-white"><?= $totalCustomer['total']; ?>
                            </h3>
                        </div>
                        <div class="bg-orange-900 py-3 px-4 rounded-full">
                            <span class="material-icons text-white">people</span>
                        </div>
                    </div>
                    <a href="add-customer.php"
                        class="w-full bg-orange-600 hover:bg-orange-700 text-white font-medium py-2 px-4 rounded-lg transition-colors flex items-center justify-center gap-2">
                        <span class="material-icons text-sm">add_circle</span>
                        Add New Customer
                    </a>
                </div>
            </div>

            <!-- Search Bar -->
            <div class="mb-8">
                <form method="GET" action="" class="relative max-w-2xl">
                    <span class="material-icons absolute left-3 top-3 text-gray-400">search</span>
                    <input type="text" id="category-search" name="search"
                        value="<?= isset($_GET['search']) ? htmlspecialchars($_GET['search']) : ''; ?>"
                        placeholder="Search categories..."
                        class="w-full pl-12 pr-4 py-3 border border-gray-600 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent bg-gray-800 text-white">
                </form>
            </div>

            <!-- Categories Grid -->
            <div>
                <h3 class="text-xl font-semibold text-white mb-4">Categories</h3>
                <div id="categories-grid" class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-5 gap-6">
                    <?php
                    if (mysqli_num_rows($categoryResult) > 0) {
                        while ($category = mysqli_fetch_assoc($categoryResult)) {
                            ?>
                            <div
                                class="category-card bg-gray-800 rounded-lg shadow-md overflow-hidden cursor-pointer border border-gray-700 hover:shadow-lg transition-shadow duration-300">
                                <div class="category-image flex items-center justify-center">
                                    <img src="<?= ps_get_category_image_url($category['img']); ?>" alt="<?= htmlspecialchars($category['name']); ?>"
                                        class="w-full h-full object-cover">
                                </div>
                                <div class="p-3 sm:p-4 text-center">
                                    <h4 class="font-semibold text-sm sm:text-base text-white">
                                        <?= htmlspecialchars($category['name']); ?>
                                    </h4>
                                    <a href="products.php?cid=<?= $category['id']; ?>"
                                        class="text-xs sm:text-sm text-gray-400 mt-1">View Products</a>
                                </div>
                            </div>
                            <?php
                        }
                    } else {
                        echo '<div class="col-span-full text-center py-8 text-gray-400">No categories found.</div>';
                    }
                    ?>
                </div>

                <!-- View More Button -->
                <?php if ($totalCategories > 50): ?>
                <div class="mt-4 text-center">
                    <a href="categories.php"
                        class="inline-flex items-center gap-2 bg-blue-600 hover:bg-blue-700 text-white font-medium py-3 px-6 rounded-lg transition-colors">
                        <span class="material-icons">grid_view</span>
                        View More Categories
                    </a>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <?php
    include_once 'inc/footer.php';
    include_once 'inc/js.php';
    ?>

    <script>
        $(document).ready(function () {
            // Menu navigation
            $('.menu-item').click(function () {
                const page = $(this).data('page');

                // Update active state
                $('.menu-item').removeClass('active').addClass('text-gray-400');
                $(this).addClass('active').removeClass('text-gray-400');

                // Show selected page
                $('.page-content').addClass('hidden');
                $(`#${page}-page`).removeClass('hidden');
            });

            // Real-time search with debounce
            let searchTimeout;
            $('#category-search').on('input', function () {
                clearTimeout(searchTimeout);
                const searchValue = $(this).val();

                searchTimeout = setTimeout(function () {
                    window.location.href = '?search=' + encodeURIComponent(searchValue);
                }, 500);
            });
        });

        // Dark mode enforced
        function initTheme() {
            const html = document.documentElement;
            html.classList.add('dark');
        }

        // Initialize theme on page load
        initTheme();

        // Toggle listener removed
    </script>
</body>

</html>