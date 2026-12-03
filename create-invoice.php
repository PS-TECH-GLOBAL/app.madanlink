<?php
require_once 'inc/config.php';
$menu = 'invoice';

ps_ensure_invoice_schema($conn, $tblPrefix);

$editInvoiceId = isset($_GET['inv']) ? intval($_GET['inv']) : 0;
$editParams = [];

if ($editInvoiceId > 0) {
    $invoicesTable = $tblPrefix . 'invoices';
    $customersTable = $tblPrefix . 'customers';
    $itemsTable = $tblPrefix . 'invoice_items';
    $productsTable = $tblPrefix . 'products';

    $sql = "SELECT i.*, c.name as customer_name, c.phone as customer_phone
            FROM `$invoicesTable` i
            LEFT JOIN `$customersTable` c ON i.customer_id = c.id
            WHERE i.id = $editInvoiceId";
    $res = mysqli_query($conn, $sql);

    if ($res && mysqli_num_rows($res) > 0) {
        $editInvoice = mysqli_fetch_assoc($res);

        $sqlItems = "SELECT ii.*, p.mrp as catalog_mrp
                     FROM `$itemsTable` ii
                     LEFT JOIN `$productsTable` p ON ii.product_id = p.id
                     WHERE ii.invoice_id = $editInvoiceId
                     ORDER BY ii.id ASC";
        $resItems = mysqli_query($conn, $sqlItems);
        $editItems = [];

        while ($row = mysqli_fetch_assoc($resItems)) {
            $editItems[] = [
                'productId' => (string) ($row['product_id'] ?? ''),
                'name' => (string) ($row['product_name'] ?? ''),
                'mrp' => $row['catalog_mrp'] !== null ? floatval($row['catalog_mrp']) : null,
                'totalPieces' => floatval($row['total_pieces'] ?? 0),
                'pricePerPiece' => floatval($row['price_per_piece'] ?? 0),
                'totalPrice' => floatval($row['total_price'] ?? 0)
            ];
        }

        $editParams['invoice'] = $editInvoice;
        $editParams['items'] = $editItems;
    }
}
?>
<!DOCTYPE html>
<html lang="en" class="dark">

<head>
    <?php include_once 'inc/css.php'; ?>
    <style>
        @media print {
            body {
                background: white !important;
            }

            .no-print {
                display: none;
            }

            .invoice-container {
                box-shadow: none;
                border: none;
                background: white !important;
                color: black !important;
            }

            .invoice-container * {
                color: black !important;
                border-color: #e5e7eb !important;
            }

            .invoice-container table thead {
                background: #f3f4f6 !important;
            }
        }

        .material-icons {
            vertical-align: middle;
        }

        body {
            background: #0f172a;
        }

        input[type="date"] {
            color-scheme: light;
        }

        input[type="date"]::-webkit-calendar-picker-indicator {
            filter: invert(1);
            opacity: 0.95;
            cursor: pointer;
        }

        .suggestion-active {
            background-color: #374151 !important;
        }

        .product-grid {
            display: grid;
            grid-template-columns: repeat(10, 1fr);
            gap: 1rem;
        }

        @media (max-width: 1600px) {
            .product-grid {
                grid-template-columns: repeat(8, 1fr);
            }
        }

        @media (max-width: 1280px) {
            .product-grid {
                grid-template-columns: repeat(6, 1fr);
            }
        }

        @media (max-width: 1024px) {
            .product-grid {
                grid-template-columns: repeat(5, 1fr);
            }
        }

        @media (max-width: 768px) {
            .product-grid {
                grid-template-columns: repeat(3, 1fr);
            }
        }

        @media (max-width: 480px) {
            .product-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        .product-card {
            background: #1e293b;
            border: 2px solid #334155;
            border-radius: 0.5rem;
            padding: 0.85rem;
            cursor: pointer;
            transition: all 0.2s ease;
        }

        .product-card:hover,
        .product-card:focus {
            border-color: #3b82f6;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(59, 130, 246, 0.3);
            outline: none;
        }

        .product-card img {
            width: 100%;
            aspect-ratio: 1;
            object-fit: cover;
            border-radius: 0.375rem;
            margin-bottom: 0.6rem;
        }

        .product-name {
            font-size: 0.875rem;
            color: #e2e8f0;
            margin-bottom: 0.45rem;
            font-weight: 500;
            line-height: 1.3;
            min-height: 1rem;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }

        .product-info {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 0.4rem;
        }

        .product-price {
            color: #10b981;
            font-weight: 700;
            font-size: 0.95rem;
        }

        .product-sku {
            color: #94a3b8;
            font-size: 0.72rem;
        }
    </style>
</head>

<body class="bg-slate-900 w-full min-h-screen">
    <?php include_once('inc/header.php'); ?>
    <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <div class="flex items-center justify-between mb-6">
            <h1 class="text-2xl font-bold text-white">Create Invoice</h1>
        </div>
        <hr class="mb-6 border-gray-700">
        <div class="bg-gray-800 rounded-lg shadow-2xl p-6 sm:p-8 invoice-container w-full mx-auto border border-gray-700">
            <!-- Customer Details -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-6 mb-8 border-b border-gray-700 pb-8">
                <div>
                    <div class="relative">
                        <div class="flex items-center gap-2 mb-2">
                            <label for="customerName" class="block text-sm font-semibold text-gray-300">Customer Name</label>
                            <button type="button" onclick="openAddCustomerModal()"
                                class="text-blue-400 hover:text-blue-300 transition" title="Add New Customer">
                                <span class="material-icons text-xl">add_circle</span>
                            </button>
                        </div>
                        <input type="text" id="customerName"
                            class="w-full min-h-[44px] px-4 py-2.5 bg-gray-900 border border-gray-600 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 text-white placeholder-gray-500"
                            placeholder="Search customer..." autocomplete="off">
                        <div id="customerSuggestions"
                            class="absolute z-20 w-full bg-gray-900 border border-gray-600 rounded-lg mt-1 hidden max-h-56 overflow-y-auto shadow-xl">
                        </div>
                        <input type="hidden" id="selectedCustomerId">
                        <input type="hidden" id="existingInvoiceId" value="0">
                    </div>
                </div>
                <div>
                    <label for="customerPhone" class="block text-sm font-semibold text-gray-300 mb-2">Phone Number</label>
                    <input type="tel" id="customerPhone" inputmode="numeric"
                        class="w-full min-h-[44px] px-4 py-2.5 bg-gray-900 border border-gray-600 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 text-white placeholder-gray-500"
                        placeholder="Enter phone number">
                </div>
                <div>
                    <label for="invoiceDate" class="block text-sm font-semibold text-gray-300 mb-2">Invoice Date</label>
                    <input type="date" id="invoiceDate"
                        class="w-full min-h-[44px] px-4 py-2.5 bg-gray-900 border border-gray-600 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 text-white">
                </div>
                <div>
                    <label for="invoiceNo" class="block text-sm font-semibold text-gray-300 mb-2">Invoice #</label>
                    <input type="text" id="invoiceNo"
                        class="w-full min-h-[44px] px-4 py-2.5 bg-gray-900 border border-gray-600 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 text-white placeholder-gray-500"
                        placeholder="Auto-generated">
                </div>
            </div>

            <!-- Items Section -->
            <div class="mb-8">
                <div class="flex items-center gap-3 mb-4">
                    <h2 class="text-2xl font-bold text-gray-200">Items</h2>
                    <button type="button" onclick="openAddProductModal()"
                        class="flex items-center gap-1 text-purple-400 hover:text-purple-300 transition py-1 px-2 rounded-lg">
                        <span class="material-icons">add_circle</span>
                        <span class="text-sm font-medium">New Product</span>
                    </button>
                </div>

                <!-- Add Item Row (POS & Tablet Friendly) -->
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3 mb-5 no-print items-end">
                    <div class="relative lg:col-span-4">
                        <label for="itemSearch" class="block text-xs font-semibold text-gray-400 mb-1">Item Name</label>
                        <input type="text" id="itemSearch" readonly data-no-autoselect="1"
                            class="w-full min-h-[44px] px-3 py-2.5 bg-gray-900 border border-gray-600 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 text-white placeholder-gray-500 cursor-pointer text-sm"
                            placeholder="Tap or press Enter to search product...">
                        <input type="hidden" id="selectedProductId">
                        <input type="hidden" id="productMRP">
                    </div>
                    <div class="lg:col-span-2">
                        <label for="totalPieces" class="block text-xs font-semibold text-gray-400 mb-1">Pieces</label>
                        <input type="number" min="1" step="1" id="totalPieces" inputmode="numeric"
                            class="w-full min-h-[44px] px-3 py-2.5 bg-gray-900 border border-gray-600 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 text-white placeholder-gray-500 text-sm"
                            placeholder="0">
                    </div>
                    <div class="lg:col-span-1">
                        <label for="itemUnit" class="block text-xs font-semibold text-gray-400 mb-1">Unit</label>
                        <input type="text" id="itemUnit" value="Pcs." readonly
                            class="w-full min-h-[44px] px-3 py-2.5 bg-gray-950 border border-gray-600 rounded-lg text-gray-400 text-sm text-center">
                    </div>
                    <div class="lg:col-span-1">
                        <label for="itemMrpDisplay" class="block text-xs font-semibold text-gray-400 mb-1">MRP</label>
                        <input type="text" id="itemMrpDisplay" readonly
                            class="w-full min-h-[44px] px-3 py-2.5 bg-gray-950 border border-gray-600 rounded-lg text-green-400 font-medium text-sm text-right"
                            placeholder="-">
                    </div>
                    <div class="lg:col-span-2">
                        <label for="itemPrice" class="block text-xs font-semibold text-blue-300 mb-1">New Price</label>
                        <input type="number" min="0" step="0.01" id="itemPrice" inputmode="decimal"
                            class="w-full min-h-[44px] px-3 py-2.5 bg-gray-900 border border-blue-500/70 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 text-white placeholder-gray-500 text-sm text-right"
                            placeholder="Enter price">
                    </div>
                    <div class="lg:col-span-1">
                        <label for="itemTotalPrice" class="block text-xs font-semibold text-gray-400 mb-1">Amount</label>
                        <input type="text" id="itemTotalPrice" readonly
                            class="w-full min-h-[44px] px-3 py-2.5 bg-gray-950 border border-gray-600 rounded-lg text-gray-200 font-semibold text-sm text-right"
                            placeholder="0.00">
                    </div>
                    <div class="lg:col-span-1">
                        <button type="button" id="addItemBtn" onclick="addItem()"
                            class="w-full min-h-[44px] flex items-center justify-center gap-1 bg-green-600 text-white px-3 py-2.5 rounded-lg hover:bg-green-700 transition font-semibold">
                            <span class="material-icons text-lg">add</span>
                            <span class="text-sm">Add</span>
                        </button>
                    </div>
                </div>

                <!-- Items Table -->
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead>
                            <tr class="bg-gray-700 border-b-2 border-gray-600">
                                <th class="px-4 py-3 text-center text-sm font-semibold text-gray-300 w-16">Sr. No.</th>
                                <th class="px-4 py-3 text-left text-sm font-semibold text-gray-300">Item</th>
                                <th class="px-4 py-3 text-center text-sm font-semibold text-gray-300">Pieces</th>
                                <th class="px-4 py-3 text-center text-sm font-semibold text-gray-300">Unit</th>
                                <th class="px-4 py-3 text-right text-sm font-semibold text-gray-300">MRP</th>
                                <th class="px-4 py-3 text-right text-sm font-semibold text-gray-300">New Price</th>
                                <th class="px-4 py-3 text-right text-sm font-semibold text-gray-300">Amount</th>
                                <th class="px-4 py-3 text-center text-sm font-semibold text-gray-300 no-print">Action</th>
                            </tr>
                        </thead>
                        <tbody id="itemsTable">
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Totals Section -->
            <div class="border-t border-gray-700 pt-6">
                <div class="flex justify-end">
                    <div class="w-full sm:w-96">
                        <div class="flex justify-between mb-2 text-lg">
                            <span class="text-gray-400">Total Pieces:</span>
                            <span class="font-semibold text-gray-200"><span id="totalPiecesSum">0</span> Pcs.</span>
                        </div>

                        <div class="flex justify-between mb-4 text-lg">
                            <span class="font-semibold text-gray-300">Gross Total:</span>
                            <span class="font-semibold text-gray-200">₹ <span id="subtotal">0.00</span></span>
                        </div>

                        <!-- Packing & Bc / Sc Charges -->
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 mb-4 no-print p-4 bg-gray-900 rounded-lg border border-gray-700">
                            <div>
                                <label for="packingAmount" class="block text-sm font-semibold text-gray-300 mb-2">Packing</label>
                                <input type="number" min="0" step="0.01" id="packingAmount" inputmode="decimal"
                                    class="w-full min-h-[42px] px-3 py-2 bg-gray-950 border border-gray-600 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 text-white placeholder-gray-500 text-right"
                                    placeholder="0" value="0">
                            </div>
                            <div>
                                <label for="bcScAmount" class="block text-sm font-semibold text-gray-300 mb-2">Bc / Sc</label>
                                <input type="number" min="0" step="0.01" id="bcScAmount" inputmode="decimal"
                                    class="w-full min-h-[42px] px-3 py-2 bg-gray-950 border border-gray-600 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 text-white placeholder-gray-500 text-right"
                                    placeholder="0" value="0">
                            </div>
                        </div>

                        <!-- Divide By -->
                        <div
                            class="flex justify-between items-center mb-5 no-print p-4 bg-gray-900 rounded-lg border border-gray-700">
                            <div class="flex-1">
                                <label for="divideBy" class="block text-sm font-semibold text-gray-300 mb-2">Divide By</label>
                                <input type="number" id="divideBy" inputmode="decimal"
                                    class="w-full min-h-[42px] px-3 py-2 bg-gray-950 border border-gray-600 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 text-white placeholder-gray-500"
                                    placeholder="1" value="1" min="0.01" step="0.01">
                            </div>
                            <div class="ml-4">
                                <p class="text-sm text-gray-400 mb-2">Info</p>
                                <p class="text-xs text-yellow-400">For print/export only</p>
                            </div>
                        </div>

                        <div
                            class="border-t-2 border-gray-600 pt-4 flex justify-between text-2xl font-bold text-blue-400">
                            <span>Net Total:</span>
                            <span>₹ <span id="total">0.00</span></span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Action Buttons at Bottom of Invoice -->
            <div class="border-t border-gray-700 mt-8 pt-6 flex flex-wrap items-center justify-end gap-3 no-print">
                <button type="button" id="btnSaveInvoice" onclick="saveInvoice('save')"
                    class="min-h-[46px] bg-blue-600 hover:bg-blue-700 text-white font-semibold py-2.5 px-5 rounded-lg transition-colors flex items-center justify-center gap-2">
                    <span class="material-icons text-sm">save</span> Save
                </button>
                <button type="button" id="btnSavePrintInvoice" onclick="saveInvoice('print')"
                    class="min-h-[46px] bg-purple-600 hover:bg-purple-700 text-white font-semibold py-2.5 px-5 rounded-lg transition-colors flex items-center justify-center gap-2">
                    <span class="material-icons text-sm">print</span> Save & Print
                </button>
                <div class="flex bg-green-600 rounded-lg overflow-hidden">
                    <button type="button" id="btnExportXls" onclick="saveInvoice('export_xls')"
                        class="min-h-[46px] hover:bg-green-700 text-white font-semibold py-2.5 px-5 transition-colors flex items-center justify-center gap-2 border-r border-green-500">
                        <span class="material-icons text-sm">download</span> Export XLS
                    </button>
                    <button type="button" id="btnExportCsv" onclick="saveInvoice('export_csv')"
                        class="min-h-[46px] hover:bg-green-700 text-white font-semibold py-2.5 px-5 transition-colors flex items-center justify-center gap-2">
                        <span class="material-icons text-sm">description</span> CSV
                    </button>
                </div>
            </div>
        </div>
    </main>

    <!-- Product Search Popup -->
    <div id="productPopup" class="modal">
        <div class="modal-content"
            style="max-width: 98%; width: 98%; height: 95vh; display: flex; flex-direction: column;">
            <div class="modal-header">
                <h2 class="text-xl font-bold text-white">Select Product</h2>
                <span class="close" onclick="closeProductPopup()">&times;</span>
            </div>
            <div class="modal-body" style="flex: 1; overflow-y: auto;">
                <!-- Search Filters -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-6">
                    <div class="relative">
                        <label for="popupCategorySearch" class="block text-sm font-semibold text-gray-300 mb-2">Category</label>
                        <div class="relative">
                            <input type="text" id="popupCategorySearch" autocomplete="off"
                                class="w-full min-h-[46px] px-4 py-3 pr-10 bg-gray-800 border border-gray-600 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 text-white placeholder-gray-400"
                                placeholder="Type to search category (or leave blank for All)...">
                            <button type="button" id="clearCategoryBtn" title="Reset to All Categories"
                                class="hidden absolute right-2 top-1/2 -translate-y-1/2 text-gray-400 hover:text-white p-1">
                                <span class="material-icons text-lg">close</span>
                            </button>
                        </div>
                        <input type="hidden" id="popupCategory" value="">
                        <div id="popupCategoryDropdown"
                            class="absolute z-30 w-full bg-gray-900 border border-gray-600 rounded-lg mt-1 hidden max-h-64 overflow-y-auto shadow-2xl">
                        </div>
                    </div>
                    <div>
                        <label for="popupSearch" class="block text-sm font-semibold text-gray-300 mb-2">Search Product</label>
                        <input type="text" id="popupSearch"
                            class="w-full min-h-[46px] px-4 py-3 bg-gray-800 border border-gray-600 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 text-white placeholder-gray-400"
                            placeholder="Search by name, SKU, or keywords...">
                    </div>
                </div>

                <!-- Loading/Results -->
                <div id="popupResults" class="min-h-[400px]">
                    <div class="text-center text-gray-400 py-12">
                        <span class="material-icons text-6xl mb-4">search</span>
                        <p>Search for products or select a category</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Quick Add Customer Modal -->
    <div id="addCustomerModal" class="modal">
        <div class="modal-content" style="max-width: 24rem;">
            <div class="modal-header">
                <h3 class="text-xl font-bold text-white">Add New Customer</h3>
                <span class="close" onclick="closeAddCustomerModal()">&times;</span>
            </div>
            <div class="modal-body">
                <form id="quickAddCustomerForm" data-custom-enter="1">
                    <div class="mb-4">
                        <label class="block text-sm font-semibold text-gray-300 mb-2">Name <span
                                class="text-red-500">*</span></label>
                        <input type="text" id="quickCustName" required
                            class="w-full min-h-[42px] px-4 py-2 bg-gray-900 border border-gray-600 rounded-lg text-white focus:outline-none focus:border-blue-500">
                    </div>
                    <div class="mb-6">
                        <label class="block text-sm font-semibold text-gray-300 mb-2">Phone Number (Optional)</label>
                        <input type="number" id="quickCustPhone" inputmode="numeric"
                            class="w-full min-h-[42px] px-4 py-2 bg-gray-900 border border-gray-600 rounded-lg text-white focus:outline-none focus:border-blue-500">
                    </div>
                    <button type="submit"
                        class="w-full min-h-[44px] bg-blue-600 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded-lg transition text-center flex justify-center items-center">
                        <span id="quickCustBtnText">Save Customer</span>
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- Print Preview Modal -->
    <div id="printPreviewModal" class="modal">
        <div class="modal-content"
            style="max-width: 215mm; width: 95%; height: 90vh; display: flex; flex-direction: column; background: #525659;">
            <div class="modal-header"
                style="background: #333; color: white; padding: 10px 20px; display: flex; justify-content: space-between; align-items: center;">
                <h3 class="text-xl font-bold">Print Preview</h3>
                <span class="close text-2xl cursor-pointer hover:text-gray-300"
                    onclick="closePrintPreviewModal()">&times;</span>
            </div>
            <div class="modal-body"
                style="flex: 1; padding: 0; overflow: hidden; background: #525659; display: flex; justify-content: center;">
                <iframe id="printFrame" name="printFrame"
                    style="width: 100%; height: 100%; border: none; background: white; max-width: 210mm;"></iframe>
            </div>
        </div>
    </div>

    <!-- Quick Add Product Modal -->
    <div id="addProductModal" class="modal">
        <div class="modal-content" style="max-width: 28rem;">
            <div class="modal-header">
                <h3 class="text-xl font-bold text-white">Add New Product</h3>
                <span class="close" onclick="closeAddProductModal()">&times;</span>
            </div>
            <div class="modal-body">
                <form id="quickAddProductForm" data-custom-enter="1">
                    <div class="mb-4">
                        <label class="block text-sm font-semibold text-gray-300 mb-2">Category <span
                                class="text-red-500">*</span></label>
                        <select id="quickProdCat" required
                            class="w-full min-h-[42px] px-4 py-2 bg-gray-900 border border-gray-600 rounded-lg text-white focus:outline-none focus:border-blue-500">
                        </select>
                    </div>
                    <div class="mb-4">
                        <label class="block text-sm font-semibold text-gray-300 mb-2">Product Name <span
                                class="text-red-500">*</span></label>
                        <input type="text" id="quickProdName" required
                            class="w-full min-h-[42px] px-4 py-2 bg-gray-900 border border-gray-600 rounded-lg text-white focus:outline-none focus:border-blue-500">
                    </div>
                    <div class="grid grid-cols-2 gap-4 mb-6">
                        <div>
                            <label class="block text-sm font-semibold text-gray-300 mb-2">MRP (₹) <span
                                    class="text-red-500">*</span></label>
                            <input type="number" step="0.01" id="quickProdMRP" required inputmode="decimal"
                                class="w-full min-h-[42px] px-4 py-2 bg-gray-900 border border-gray-600 rounded-lg text-white focus:outline-none focus:border-blue-500">
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-gray-300 mb-2">Pieces/Pack <span
                                    class="text-red-500">*</span></label>
                            <input type="number" min="1" id="quickProdPieces" required inputmode="numeric"
                                class="w-full min-h-[42px] px-4 py-2 bg-gray-900 border border-gray-600 rounded-lg text-white focus:outline-none focus:border-blue-500">
                        </div>
                    </div>
                    <div class="mb-6">
                        <label class="block text-sm font-semibold text-gray-300 mb-2">Keywords</label>
                        <input type="text" id="quickProdKeywords"
                            class="tag-input w-full px-4 py-3 bg-gray-900 border border-gray-600 rounded-lg text-white placeholder-gray-500"
                            placeholder="e.g., switch, pin, adapter, RC Box...">
                        <p class="text-xs text-gray-500 mt-2">Press ENTER to add new keyword</p>
                    </div>
                    <div class="mb-6">
                        <label class="block text-sm font-semibold text-gray-300 mb-2">Product Image
                            (Optional)</label>
                        <input type="file" id="quickProdImage" accept="image/*" class="dropify"
                            data-allowed-file-extensions="jpg png webp" data-max-file-size="5M">
                        <p class="text-xs text-gray-500 mt-2">Supported formats: JPG, PNG, WebP (Max 5MB)</p>
                    </div>
                    <button type="submit"
                        class="w-full min-h-[44px] bg-purple-600 hover:bg-purple-700 text-white font-bold py-2 px-4 rounded-lg transition text-center flex justify-center items-center">
                        <span id="quickProdBtnText">Save Product</span>
                    </button>
                </form>
            </div>
        </div>
    </div>

    <?php
    include_once('inc/footer.php');
    include_once 'inc/js.php';
    ?>
    <script>
        let invoiceItems = [];
        let searchTimeout;
        let allCategories = [];
        let filteredCategories = [];
        let activeCategoryIndex = -1;
        let currentPopupProducts = [];
        let currentCustomerSuggestions = [];

        function escapeHtml(text) {
            return String(text ?? '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#39;');
        }

        // Enter-key navigation for POS & tablet billing
        function setupEnterKeyNavigation() {
            const orderedInputs = [
                '#customerName',
                '#customerPhone',
                '#invoiceDate',
                '#invoiceNo',
                '#itemSearch',
                '#totalPieces',
                '#itemPrice'
            ];

            orderedInputs.forEach(function (selector, index) {
                $(selector).on('keydown', function (e) {
                    if (e.key !== 'Enter') {
                        return;
                    }

                    // Let customer suggestion handler pick highlighted item first
                    if (selector === '#customerName') {
                        const suggestions = $('#customerSuggestions');
                        if (!suggestions.hasClass('hidden') && suggestions.find('.suggestion-item').length > 0 && activeSuggestionIndex > -1) {
                            return;
                        }
                        $('#customerSuggestions').addClass('hidden');
                    }

                    e.preventDefault();

                    if (selector === '#itemSearch') {
                        openProductPopup();
                        return;
                    }

                    if (selector === '#itemPrice') {
                        addItem();
                        return;
                    }

                    for (let i = index + 1; i < orderedInputs.length; i++) {
                        const nextInput = $(orderedInputs[i]);
                        if (nextInput.length > 0 && nextInput.is(':visible')) {
                            nextInput.focus();
                            if (nextInput.attr('id') === 'itemSearch') {
                                openProductPopup();
                            }
                            return;
                        }
                    }
                });
            });

            // Bottom charges & totals Enter progression
            $('#packingAmount').on('keydown', function (e) {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    $('#bcScAmount').focus();
                }
            });

            $('#bcScAmount').on('keydown', function (e) {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    $('#divideBy').focus();
                }
            });

            $('#divideBy').on('keydown', function (e) {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    $('#btnSavePrintInvoice').focus();
                }
            });

            // Quick-add customer modal Enter progression
            $('#quickCustName').on('keydown', function (e) {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    $('#quickCustPhone').focus();
                }
            });

            // Quick-add product modal Enter progression
            $('#quickProdCat').on('keydown', function (e) {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    $('#quickProdName').focus();
                }
            });
            $('#quickProdName').on('keydown', function (e) {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    $('#quickProdMRP').focus();
                }
            });
            $('#quickProdMRP').on('keydown', function (e) {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    $('#quickProdPieces').focus();
                }
            });
            $('#quickProdPieces').on('keydown', function (e) {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    $('#quickAddProductForm').find('button[type="submit"]').focus();
                }
            });
        }

        // Initialize
        $(document).ready(function () {
            setupEnterKeyNavigation();

            const editData = <?php echo !empty($editParams) ? json_encode($editParams) : 'null'; ?>;

            if (editData) {
                $('#existingInvoiceId').val(editData.invoice.id);
                $('#invoiceNo').val(editData.invoice.invoice_num);
                const datePart = (editData.invoice.date_time || '').split(' ')[0];
                if (datePart) {
                    $('#invoiceDate').val(datePart);
                }

                $('#selectedCustomerId').val(editData.invoice.customer_id);
                $('#customerName').val(editData.invoice.customer_name || '');
                $('#customerPhone').val(editData.invoice.customer_phone || '');

                $('#packingAmount').val(parseFloat(editData.invoice.packing_amount || 0));
                $('#bcScAmount').val(parseFloat(editData.invoice.bc_sc_amount || 0));

                invoiceItems = editData.items || [];
                renderItems();
                calculateTotals();
            } else {
                const now = new Date();
                const today = now.getFullYear() + '-' + String(now.getMonth() + 1).padStart(2, '0') + '-' + String(now.getDate()).padStart(2, '0');
                $('#invoiceDate').val(today);
                getInvoiceNo();
            }

            loadCategories();

            // Open popup when clicking/tapping item search
            $('#itemSearch').on('click', function () {
                openProductPopup();
            });

            // Category searchable combobox handlers
            $('#popupCategorySearch').on('focus click', function () {
                renderCategoryDropdown($(this).val());
            });

            $('#popupCategorySearch').on('input', function () {
                const val = $(this).val();
                if (val.trim() === '') {
                    $('#popupCategory').val('');
                    $('#clearCategoryBtn').addClass('hidden');
                } else {
                    $('#clearCategoryBtn').removeClass('hidden');
                }
                activeCategoryIndex = -1;
                renderCategoryDropdown(val);
            });

            $('#popupCategorySearch').on('keydown', function (e) {
                const dropdown = $('#popupCategoryDropdown');
                const items = dropdown.find('.category-option');

                if (e.key === 'ArrowDown') {
                    e.preventDefault();
                    if (dropdown.hasClass('hidden')) {
                        renderCategoryDropdown($(this).val());
                    }
                    const currentItems = dropdown.find('.category-option');
                    if (currentItems.length > 0) {
                        activeCategoryIndex = (activeCategoryIndex + 1) % currentItems.length;
                        updateActiveCategoryOption(currentItems);
                    }
                } else if (e.key === 'ArrowUp') {
                    e.preventDefault();
                    if (!dropdown.hasClass('hidden') && items.length > 0) {
                        activeCategoryIndex = activeCategoryIndex <= 0 ? items.length - 1 : activeCategoryIndex - 1;
                        updateActiveCategoryOption(items);
                    }
                } else if (e.key === 'Enter') {
                    e.preventDefault();
                    if (!dropdown.hasClass('hidden') && items.length > 0) {
                        const targetIdx = activeCategoryIndex > -1 ? activeCategoryIndex : 0;
                        const selected = filteredCategories[targetIdx];
                        if (selected) {
                            selectPopupCategory(selected.id, selected.name);
                            return;
                        }
                    }
                    dropdown.addClass('hidden');
                    $('#popupSearch').focus();
                } else if (e.key === 'Escape') {
                    dropdown.addClass('hidden');
                }
            });

            $('#clearCategoryBtn').on('click', function () {
                selectPopupCategory('', '');
                $('#popupCategorySearch').focus();
            });

            $(document).on('click', function (e) {
                if (!$(e.target).closest('#popupCategorySearch, #popupCategoryDropdown, #clearCategoryBtn').length) {
                    $('#popupCategoryDropdown').addClass('hidden');
                }
            });

            // Popup product search
            $('#popupSearch').on('input', function () {
                clearTimeout(searchTimeout);
                const query = $(this).val().trim();
                const categoryId = $('#popupCategory').val();

                if (query.length < 1 && !categoryId) {
                    currentPopupProducts = [];
                    $('#popupResults').html('<div class="text-center text-gray-400 py-12"><span class="material-icons text-6xl mb-4">search</span><p>Search for products or select a category</p></div>');
                    return;
                }

                searchTimeout = setTimeout(function () {
                    searchProducts(query, categoryId);
                }, 250);
            });

            // Keyboard navigation from popupSearch to product cards
            $('#popupSearch').on('keydown', function (e) {
                if (e.key === 'Enter' || e.key === 'ArrowDown' || (e.key === 'Tab' && !e.shiftKey)) {
                    const firstCard = $('.product-card').first();
                    if (firstCard.length > 0) {
                        e.preventDefault();
                        firstCard.focus();
                    } else if (e.key === 'Enter') {
                        e.preventDefault();
                        const query = $(this).val().trim();
                        const categoryId = $('#popupCategory').val();
                        if (query.length > 0 || categoryId) {
                            searchProducts(query, categoryId, true);
                        }
                    }
                }
            });

            // Calculate row total when pieces or new price changes
            $('#totalPieces, #itemPrice').on('change input', function () {
                calculateRowTotals();
            });

            // Packing & Bc/Sc recalculation
            $('#packingAmount, #bcScAmount').on('change input', function () {
                calculateTotals();
            });

            // Divide By validation (only affects print/export)
            $('#divideBy').on('change input', function () {
                const val = parseFloat($(this).val());
                if ($(this).val() !== '' && (isNaN(val) || val <= 0)) {
                    $(this).val(1);
                }
            });

            // Close popups on Escape key
            $(document).on('keydown', function (e) {
                if (e.key === 'Escape') {
                    if (!$('#popupCategoryDropdown').hasClass('hidden')) {
                        $('#popupCategoryDropdown').addClass('hidden');
                        return;
                    }
                    closeProductPopup();
                }
            });

            $('.dropify').dropify();
        });

        function loadCategories() {
            $.ajax({
                type: 'POST',
                url: 'inc/get-categories.php',
                dataType: 'json',
                success: function (response) {
                    if (response.success && response.data.length > 0) {
                        allCategories = response.data;
                        let options = '<option value="">All Categories</option>';
                        response.data.forEach(function (cat) {
                            options += `<option value="${escapeHtml(cat.id)}">${escapeHtml(cat.name)}</option>`;
                        });
                        $('#quickProdCat').html(options);
                    }
                },
                error: function (xhr, status, error) {
                    console.error('Error loading categories:', error);
                }
            });
        }

        function renderCategoryDropdown(filterText) {
            const term = (filterText || '').trim().toLowerCase();
            filteredCategories = [{ id: '', name: 'All Categories', keywords: '' }];

            allCategories.forEach(function (cat) {
                const nameMatch = (cat.name || '').toLowerCase().includes(term);
                const keyMatch = (cat.keywords || '').toLowerCase().includes(term);
                if (term === '' || nameMatch || keyMatch) {
                    filteredCategories.push(cat);
                }
            });

            let html = '';
            if (filteredCategories.length === 0) {
                html = '<div class="px-4 py-3 text-sm text-gray-400">No matching categories</div>';
            } else {
                filteredCategories.forEach(function (cat, idx) {
                    const isAll = cat.id === '';
                    html += `
                        <div class="category-option px-4 py-2.5 text-sm cursor-pointer border-b border-gray-800 hover:bg-gray-700 ${isAll ? 'text-blue-300 font-semibold' : 'text-gray-200'}"
                             data-index="${idx}">
                            ${escapeHtml(cat.name)}
                        </div>
                    `;
                });
            }

            const dropdown = $('#popupCategoryDropdown');
            dropdown.html(html).removeClass('hidden');

            dropdown.find('.category-option').on('mousedown click', function (e) {
                e.preventDefault();
                const idx = parseInt($(this).data('index'), 10);
                const cat = filteredCategories[idx];
                if (cat) {
                    selectPopupCategory(cat.id, cat.id === '' ? '' : cat.name);
                }
            });
        }

        function updateActiveCategoryOption(items) {
            items.removeClass('suggestion-active');
            if (activeCategoryIndex > -1 && activeCategoryIndex < items.length) {
                const activeItem = items.eq(activeCategoryIndex);
                activeItem.addClass('suggestion-active');

                const container = $('#popupCategoryDropdown');
                const itemTop = activeItem.position().top;
                const itemBottom = itemTop + activeItem.outerHeight();
                const containerHeight = container.height();

                if (itemTop < 0) {
                    container.scrollTop(container.scrollTop() + itemTop);
                } else if (itemBottom > containerHeight) {
                    container.scrollTop(container.scrollTop() + (itemBottom - containerHeight));
                }
            }
        }

        function selectPopupCategory(categoryId, categoryName) {
            $('#popupCategory').val(categoryId || '');
            $('#popupCategorySearch').val(categoryName || '');
            $('#popupCategoryDropdown').addClass('hidden');
            activeCategoryIndex = -1;

            if (categoryId) {
                $('#clearCategoryBtn').removeClass('hidden');
            } else {
                $('#clearCategoryBtn').addClass('hidden');
            }

            const query = $('#popupSearch').val().trim();
            if (categoryId || query.length > 0) {
                searchProducts(query, categoryId);
            } else {
                currentPopupProducts = [];
                $('#popupResults').html('<div class="text-center text-gray-400 py-12"><span class="material-icons text-6xl mb-4">search</span><p>Search for products or select a category</p></div>');
            }

            $('#popupSearch').focus();
        }

        function openProductPopup() {
            $('#productPopup').addClass('show');
            $('body').css('overflow', 'hidden');
            setTimeout(function () {
                $('#popupCategorySearch').focus();
            }, 50);
        }

        function closeProductPopup() {
            $('#productPopup').removeClass('show');
            $('body').css('overflow', 'auto');
            $('#popupSearch').val('');
            $('#popupCategory').val('');
            $('#popupCategorySearch').val('');
            $('#clearCategoryBtn').addClass('hidden');
            $('#popupCategoryDropdown').addClass('hidden');
            currentPopupProducts = [];
            $('#popupResults').html('<div class="text-center text-gray-400 py-12"><span class="material-icons text-6xl mb-4">search</span><p>Search for products or select a category</p></div>');
        }

        function searchProducts(query, categoryId, focusFirstOnLoad) {
            $('#popupResults').html('<div class="text-center text-gray-400 py-12"><span class="material-icons text-6xl mb-4 animate-spin">refresh</span><p>Searching...</p></div>');

            $.ajax({
                type: 'POST',
                url: 'inc/search-product.php',
                data: {
                    query: query,
                    category_id: categoryId
                },
                dataType: 'json',
                success: function (response) {
                    if (response.success && response.data.length > 0) {
                        currentPopupProducts = response.data;
                        renderProducts(response.data);
                        if (focusFirstOnLoad) {
                            $('.product-card').first().focus();
                        }
                    } else {
                        currentPopupProducts = [];
                        $('#popupResults').html('<div class="text-center text-gray-400 py-12"><span class="material-icons text-6xl mb-4">inventory_2</span><p>No products found</p></div>');
                    }
                },
                error: function (xhr, status, error) {
                    console.error('Search error:', error);
                    currentPopupProducts = [];
                    $('#popupResults').html('<div class="text-center text-red-400 py-12"><span class="material-icons text-6xl mb-4">error</span><p>Error searching products</p></div>');
                }
            });
        }

        function renderProducts(products) {
            let html = '<div class="product-grid">';

            products.forEach(function (product, index) {
                const shouldSkipImage = product.skip_image == 1;
                let imgHtml = '';
                if (!shouldSkipImage) {
                    const fallbackSrc = SITE_URL + '/assets/img/no-image.jpg';
                    const imgSrc = product.img ? product.img : fallbackSrc;
                    imgHtml = `<img src="${escapeHtml(imgSrc)}" alt="${escapeHtml(product.name)}" onerror="this.src='${escapeHtml(fallbackSrc)}'">`;
                }

                html += `
                    <div class="product-card" tabindex="0" data-product-index="${index}">
                        ${imgHtml}
                        <div class="product-name">${escapeHtml(product.name)}</div>
                        <div class="product-info">
                            <div class="product-price">₹${parseFloat(product.mrp || 0).toFixed(2)}</div>
                            <div class="product-sku">${escapeHtml(product.sku)}</div>
                        </div>
                    </div>
                `;
            });

            html += '</div>';
            $('#popupResults').html(html);

            setupProductCardNavigation();
        }

        function setupProductCardNavigation() {
            $('.product-card').on('click', function () {
                const idx = parseInt($(this).data('product-index'), 10);
                if (currentPopupProducts[idx]) {
                    selectProductFromPopup(currentPopupProducts[idx]);
                }
            });

            $('.product-card').on('keydown', function (e) {
                const cards = $('.product-card');
                const idx = cards.index(this);

                if (e.key === 'Enter' || e.key === ' ') {
                    e.preventDefault();
                    if (currentPopupProducts[idx]) {
                        selectProductFromPopup(currentPopupProducts[idx]);
                    }
                } else if (e.key === 'ArrowRight') {
                    e.preventDefault();
                    if (idx + 1 < cards.length) {
                        cards.eq(idx + 1).focus();
                    }
                } else if (e.key === 'ArrowLeft') {
                    e.preventDefault();
                    if (idx - 1 >= 0) {
                        cards.eq(idx - 1).focus();
                    } else {
                        $('#popupSearch').focus();
                    }
                } else if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
                    e.preventDefault();
                    const gridEl = document.querySelector('.product-grid');
                    const cols = gridEl ? getComputedStyle(gridEl).gridTemplateColumns.split(' ').length : 1;
                    const targetIdx = e.key === 'ArrowDown' ? idx + cols : idx - cols;
                    if (targetIdx >= 0 && targetIdx < cards.length) {
                        cards.eq(targetIdx).focus();
                    } else if (e.key === 'ArrowUp') {
                        $('#popupSearch').focus();
                    }
                }
            });
        }

        function calculateRowTotals() {
            const totalPieces = parseFloat($('#totalPieces').val()) || 0;
            const newPrice = parseFloat($('#itemPrice').val()) || 0;
            const totalPrice = totalPieces * newPrice;
            $('#itemTotalPrice').val(totalPrice.toFixed(2));
        }

        function addItem() {
            const itemName = $('#itemSearch').val().trim();
            const productId = $('#selectedProductId').val();
            const mrpVal = $('#productMRP').val();
            const mrp = mrpVal !== '' ? parseFloat(mrpVal) : null;
            const totalPieces = parseFloat($('#totalPieces').val()) || 0;
            const rawPrice = $('#itemPrice').val().trim();
            const pricePerPiece = parseFloat(rawPrice);

            if (!itemName) {
                alert('Please select a product');
                $('#itemSearch').focus();
                return;
            }
            if (totalPieces <= 0) {
                alert('Please enter valid pieces');
                $('#totalPieces').focus();
                return;
            }
            if (rawPrice === '' || isNaN(pricePerPiece) || pricePerPiece < 0) {
                alert('Please enter New Price');
                $('#itemPrice').focus();
                return;
            }

            const totalPrice = parseFloat((totalPieces * pricePerPiece).toFixed(2));

            // Check duplicate product
            const existingIndex = invoiceItems.findIndex(item => String(item.productId) === String(productId) && productId !== '');
            if (existingIndex > -1) {
                if (confirm('This item is already listed. Do you want to add this quantity to the existing item?')) {
                    const existingItem = invoiceItems[existingIndex];
                    const newTotalPieces = existingItem.totalPieces + totalPieces;
                    existingItem.totalPieces = newTotalPieces;
                    existingItem.pricePerPiece = pricePerPiece;
                    existingItem.totalPrice = parseFloat((newTotalPieces * pricePerPiece).toFixed(2));
                    renderItems();
                    calculateTotals();
                    clearItemForm();
                    return;
                }
                return;
            }

            invoiceItems.push({
                productId: productId,
                name: itemName,
                mrp: mrp,
                totalPieces: totalPieces,
                pricePerPiece: pricePerPiece,
                totalPrice: totalPrice
            });

            renderItems();
            calculateTotals();
            clearItemForm();
        }

        function renderItems() {
            const table = $('#itemsTable');
            table.html('');

            invoiceItems.forEach((item, idx) => {
                const mrpDisplay = (item.mrp !== null && item.mrp !== undefined && !isNaN(parseFloat(item.mrp)))
                    ? '₹' + parseFloat(item.mrp).toFixed(2)
                    : '-';

                table.append(`
                    <tr class="border-b border-gray-700 hover:bg-gray-750" data-row-index="${idx}">
                        <td class="px-4 py-3 text-center text-gray-400 font-medium">${idx + 1}</td>
                        <td class="px-4 py-3 text-gray-200">${escapeHtml(item.name)}</td>
                        <td class="px-4 py-3 text-center text-gray-400">
                            <input type="number" min="1" step="1" inputmode="numeric"
                                class="row-pieces-input w-24 min-h-[38px] px-2 py-1 bg-gray-800 border border-gray-600 rounded text-center text-white focus:outline-none focus:border-blue-500"
                                value="${item.totalPieces}"
                                data-idx="${idx}"
                                onchange="updateItem(${idx}, 'totalPieces', this.value)">
                        </td>
                        <td class="px-4 py-3 text-center text-gray-400">Pcs.</td>
                        <td class="px-4 py-3 text-right text-green-400 font-medium">${mrpDisplay}</td>
                        <td class="px-4 py-3 text-right text-gray-400">
                            <input type="number" min="0" step="0.01" inputmode="decimal"
                                class="row-price-input w-28 min-h-[38px] px-2 py-1 bg-gray-800 border border-blue-500/60 rounded text-right text-white focus:outline-none focus:border-blue-500"
                                value="${parseFloat(item.pricePerPiece).toFixed(2)}"
                                data-idx="${idx}"
                                onchange="updateItem(${idx}, 'pricePerPiece', this.value)">
                        </td>
                        <td class="px-4 py-3 text-right font-semibold text-gray-200" id="row-total-${idx}">₹${parseFloat(item.totalPrice).toFixed(2)}</td>
                        <td class="px-4 py-3 text-center no-print">
                            <button type="button" onclick="removeItem(${idx})" class="text-red-400 hover:text-red-300 transition p-1">
                                <span class="material-icons">delete</span>
                            </button>
                        </td>
                    </tr>
                `);
            });

            // Keyboard Enter navigation inside table rows
            table.find('.row-pieces-input').off('keydown').on('keydown', function (e) {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    const idx = parseInt($(this).data('idx'), 10);
                    updateItem(idx, 'totalPieces', $(this).val(), function () {
                        $(`.row-price-input[data-idx="${idx}"]`).focus();
                    });
                }
            });

            table.find('.row-price-input').off('keydown').on('keydown', function (e) {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    const idx = parseInt($(this).data('idx'), 10);
                    updateItem(idx, 'pricePerPiece', $(this).val(), function () {
                        const nextPieces = $(`.row-pieces-input[data-idx="${idx + 1}"]`);
                        if (nextPieces.length > 0) {
                            nextPieces.focus();
                        } else {
                            $('#packingAmount').focus();
                        }
                    });
                }
            });
        }

        function updateItem(index, field, value, afterRenderCallback) {
            const item = invoiceItems[index];
            if (!item) {
                return;
            }
            const val = parseFloat(value);

            if (isNaN(val) || val < 0) {
                renderItems();
                return;
            }

            if (field === 'totalPieces') {
                if (val <= 0) {
                    alert('Pieces must be greater than 0');
                    renderItems();
                    return;
                }
                item.totalPieces = val;
            } else if (field === 'pricePerPiece') {
                item.pricePerPiece = val;
            }

            item.totalPrice = parseFloat((item.totalPieces * item.pricePerPiece).toFixed(2));

            renderItems();
            calculateTotals();

            if (typeof afterRenderCallback === 'function') {
                afterRenderCallback();
            }
        }

        function selectProductFromPopup(product) {
            const mrp = parseFloat(product.mrp || 0);

            $('#itemSearch').val(product.name);
            $('#selectedProductId').val(product.id);
            $('#productMRP').val(mrp.toFixed(2));
            $('#itemMrpDisplay').val('₹' + mrp.toFixed(2));

            // Keep New Price EMPTY so user types the billing price directly
            $('#itemPrice').val('');
            $('#itemTotalPrice').val('0.00');

            closeProductPopup();
            $('#totalPieces').val('').focus();
        }

        function removeItem(idx) {
            invoiceItems.splice(idx, 1);
            renderItems();
            calculateTotals();
        }

        function clearItemForm() {
            $('#itemSearch').val('');
            $('#selectedProductId').val('');
            $('#productMRP').val('');
            $('#itemMrpDisplay').val('');
            $('#totalPieces').val('');
            $('#itemPrice').val('');
            $('#itemTotalPrice').val('0.00');
            $('#itemSearch').focus();
        }

        function calculateTotals() {
            const totalPiecesSum = invoiceItems.reduce((sum, item) => sum + (parseFloat(item.totalPieces) || 0), 0);
            const subtotal = invoiceItems.reduce((sum, item) => sum + (parseFloat(item.totalPrice) || 0), 0);
            const packing = Math.max(0, parseFloat($('#packingAmount').val()) || 0);
            const bcSc = Math.max(0, parseFloat($('#bcScAmount').val()) || 0);
            const netTotal = subtotal + packing + bcSc;

            $('#totalPiecesSum').text(totalPiecesSum);
            $('#subtotal').text(subtotal.toFixed(2));
            $('#total').text(netTotal.toFixed(2));
        }

        function getInvoiceNo() {
            $.ajax({
                type: 'GET',
                url: 'inc/get-next-invoice-no.php',
                dataType: 'json',
                success: function (response) {
                    if (response.success) {
                        $('#invoiceNo').val(response.invoice_no);
                    }
                }
            });
        }

        function saveInvoice(action) {
            if (invoiceItems.length === 0) {
                alert('Please add items to the invoice before saving');
                return;
            }

            const customerName = $('#customerName').val().trim();
            if (!customerName) {
                alert('Please select a customer');
                $('#customerName').focus();
                return;
            }

            const divideBy = parseFloat($('#divideBy').val()) || 1;
            const packingAmount = Math.max(0, parseFloat($('#packingAmount').val()) || 0);
            const bcScAmount = Math.max(0, parseFloat($('#bcScAmount').val()) || 0);

            const data = {
                invoice_id: $('#existingInvoiceId').val(),
                invoice_no: $('#invoiceNo').val(),
                invoice_date: $('#invoiceDate').val(),
                customer_id: $('#selectedCustomerId').val() || 0,
                sub_total: parseFloat($('#subtotal').text()) || 0,
                packing_amount: packingAmount,
                bc_sc_amount: bcScAmount,
                grand_total: parseFloat($('#total').text()) || 0,
                items: JSON.stringify(invoiceItems),
                divide_by: divideBy
            };

            $.ajax({
                type: 'POST',
                url: 'inc/ajax-save-invoice.php',
                data: data,
                dataType: 'json',
                success: function (response) {
                    if (response.success) {
                        $('#existingInvoiceId').val(response.invoice_id);

                        if (typeof alertify !== 'undefined') {
                            alertify.success('Invoice saved successfully!');
                        } else {
                            alert('Invoice saved successfully!');
                        }

                        if (action === 'print') {
                            $('#printFrame').attr('src', 'print-invoice.php?id=' + response.invoice_id + '&divide_by=' + divideBy);
                            $('#printPreviewModal').addClass('show');
                        } else if (action === 'export_xls') {
                            window.location.href = 'inc/export-invoice.php?type=xls&id=' + response.invoice_id + '&divide_by=' + divideBy;
                        } else if (action === 'export_csv') {
                            window.location.href = 'inc/export-invoice.php?type=csv&id=' + response.invoice_id + '&divide_by=' + divideBy;
                        }
                    } else {
                        if (typeof alertify !== 'undefined') {
                            alertify.error('Error saving invoice: ' + response.message);
                        } else {
                            alert('Error saving invoice: ' + response.message);
                        }
                    }
                },
                error: function (xhr, status, error) {
                    console.error('Save error:', error);
                    alert('An error occurred while saving the invoice.');
                }
            });
        }

        // Customer search
        let customerSearchTimeout;
        let activeSuggestionIndex = -1;

        $('#customerName').on('input', function () {
            const query = $(this).val().trim();
            const suggestions = $('#customerSuggestions');

            activeSuggestionIndex = -1;
            clearTimeout(customerSearchTimeout);

            if (query.length < 2) {
                currentCustomerSuggestions = [];
                suggestions.addClass('hidden');
                $('#customerPhone').val('');
                $('#selectedCustomerId').val('');
                return;
            }

            suggestions.removeClass('hidden').html('<div class="px-4 py-2 text-gray-500">Searching...</div>');

            customerSearchTimeout = setTimeout(function () {
                $.ajax({
                    type: 'POST',
                    url: 'inc/search-customers.php',
                    data: { query: query },
                    dataType: 'json',
                    success: function (response) {
                        if (response.success && response.data.length > 0) {
                            currentCustomerSuggestions = response.data;
                            let html = '';
                            response.data.forEach(function (customer, index) {
                                html += `
                                    <div class="suggestion-item px-4 py-3 hover:bg-gray-700 cursor-pointer border-b border-gray-700 transition-colors"
                                         data-index="${index}">
                                        <div class="text-gray-200 font-medium">${escapeHtml(customer.name)}</div>
                                        <div class="text-sm text-gray-400">${escapeHtml(customer.phone || '')}</div>
                                    </div>
                                `;
                            });
                            suggestions.html(html);
                            suggestions.find('.suggestion-item').on('mousedown click', function (e) {
                                e.preventDefault();
                                const idx = parseInt($(this).data('index'), 10);
                                if (currentCustomerSuggestions[idx]) {
                                    selectCustomer(currentCustomerSuggestions[idx]);
                                }
                            });
                        } else {
                            currentCustomerSuggestions = [];
                            suggestions.html('<div class="px-4 py-2 text-gray-500">No customers found</div>');
                        }
                    },
                    error: function (xhr, status, error) {
                        console.error('Customer search error:', error);
                        currentCustomerSuggestions = [];
                        suggestions.html('<div class="px-4 py-2 text-red-400">Error searching customers</div>');
                    }
                });
            }, 250);
        });

        $('#customerName').on('keydown', function (e) {
            const suggestions = $('#customerSuggestions');
            const items = suggestions.find('.suggestion-item');

            if (suggestions.hasClass('hidden') || items.length === 0) {
                return;
            }

            if (e.key === 'ArrowDown') {
                e.preventDefault();
                activeSuggestionIndex = (activeSuggestionIndex + 1) % items.length;
                updateActiveSuggestion(items);
            } else if (e.key === 'ArrowUp') {
                e.preventDefault();
                activeSuggestionIndex = activeSuggestionIndex <= 0 ? items.length - 1 : activeSuggestionIndex - 1;
                updateActiveSuggestion(items);
            } else if (e.key === 'Enter' && activeSuggestionIndex > -1 && activeSuggestionIndex < items.length) {
                e.preventDefault();
                if (currentCustomerSuggestions[activeSuggestionIndex]) {
                    selectCustomer(currentCustomerSuggestions[activeSuggestionIndex]);
                }
            } else if (e.key === 'Escape') {
                suggestions.addClass('hidden');
            }
        });

        function updateActiveSuggestion(items) {
            items.removeClass('suggestion-active');
            if (activeSuggestionIndex > -1 && activeSuggestionIndex < items.length) {
                const activeItem = items.eq(activeSuggestionIndex);
                activeItem.addClass('suggestion-active');

                const container = $('#customerSuggestions');
                const itemTop = activeItem.position().top;
                const itemBottom = itemTop + activeItem.outerHeight();
                const containerHeight = container.height();

                if (itemTop < 0) {
                    container.scrollTop(container.scrollTop() + itemTop);
                } else if (itemBottom > containerHeight) {
                    container.scrollTop(container.scrollTop() + (itemBottom - containerHeight));
                }
            }
        }

        $(document).on('click', function (e) {
            if (!$(e.target).closest('#customerName, #customerSuggestions').length) {
                $('#customerSuggestions').addClass('hidden');
            }
        });

        function selectCustomer(customer) {
            $('#customerName').val(customer.name || '');
            $('#customerPhone').val(customer.phone || '');
            $('#selectedCustomerId').val(customer.id || '');
            $('#customerSuggestions').addClass('hidden');
            activeSuggestionIndex = -1;
            $('#customerPhone').focus();
        }

        // Quick Add Customer Logic
        function openAddCustomerModal() {
            $('#addCustomerModal').addClass('show');
            setTimeout(function () {
                $('#quickCustName').focus();
            }, 50);
        }

        function closeAddCustomerModal() {
            $('#addCustomerModal').removeClass('show');
            $('#quickAddCustomerForm')[0].reset();
        }

        $('#quickAddCustomerForm').on('submit', function (e) {
            e.preventDefault();
            const btn = $(this).find('button[type="submit"]');
            const originalText = $('#quickCustBtnText').text();

            btn.prop('disabled', true);
            $('#quickCustBtnText').text('Saving...');

            $.ajax({
                type: 'POST',
                url: 'inc/ajax-add-customer.php',
                data: {
                    name: $('#quickCustName').val(),
                    phone: $('#quickCustPhone').val()
                },
                dataType: 'json',
                success: function (response) {
                    if (response.success) {
                        const customer = response.data;
                        $('#customerName').val(customer.name);
                        $('#customerPhone').val(customer.phone || '');
                        $('#selectedCustomerId').val(customer.id);

                        closeAddCustomerModal();
                        alertify.success(response.message);
                        $('#itemSearch').focus();
                    } else {
                        alertify.error(response.message);
                    }
                },
                error: function () {
                    alertify.error('Error adding customer');
                },
                complete: function () {
                    btn.prop('disabled', false);
                    $('#quickCustBtnText').text(originalText);
                }
            });
        });

        // Quick Add Product Logic
        function openAddProductModal() {
            $('#addProductModal').addClass('show');
            if ($('#quickProdCat option').length <= 1) {
                loadCategories();
            }
            setTimeout(function () {
                $('#quickProdName').focus();
            }, 50);
        }

        function closeAddProductModal() {
            $('#addProductModal').removeClass('show');
            $('#quickAddProductForm')[0].reset();

            var drEvent = $('.dropify').dropify();
            drEvent = drEvent.data('dropify');
            if (drEvent) {
                drEvent.resetPreview();
                drEvent.clearElement();
            }

            $('#quickProdKeywords').val('');
        }

        $('#quickAddProductForm').on('submit', function (e) {
            e.preventDefault();
            const btn = $(this).find('button[type="submit"]');
            const originalText = $('#quickProdBtnText').text();

            if (!$('#quickProdCat').val() || !$('#quickProdName').val() || !$('#quickProdMRP').val() || !$('#quickProdPieces').val()) {
                alert('Please fill all required fields');
                return;
            }

            btn.prop('disabled', true);
            $('#quickProdBtnText').text('Saving...');

            const formData = new FormData();
            formData.append('name', $('#quickProdName').val());
            formData.append('category_id', $('#quickProdCat').val());
            formData.append('mrp', $('#quickProdMRP').val());
            formData.append('pieces_per_pack', $('#quickProdPieces').val());
            formData.append('keywords', $('#quickProdKeywords').val());

            const fileInput = $('#quickProdImage')[0];
            if (fileInput.files.length > 0) {
                formData.append('img', fileInput.files[0]);
            }

            $.ajax({
                type: 'POST',
                url: 'inc/ajax-add-product.php',
                data: formData,
                processData: false,
                contentType: false,
                dataType: 'json',
                success: function (response) {
                    if (response.success) {
                        const product = response.data;
                        closeAddProductModal();

                        const mrp = parseFloat(product.mrp || 0);
                        $('#itemSearch').val(product.name);
                        $('#selectedProductId').val(product.id);
                        $('#productMRP').val(mrp.toFixed(2));
                        $('#itemMrpDisplay').val('₹' + mrp.toFixed(2));
                        $('#itemPrice').val('');
                        $('#itemTotalPrice').val('0.00');

                        $('#totalPieces').val('').focus();

                        if (typeof alertify !== 'undefined') {
                            alertify.success(response.message);
                        } else {
                            alert(response.message);
                        }
                    } else {
                        if (typeof alertify !== 'undefined') {
                            alertify.error(response.message);
                        } else {
                            alert(response.message);
                        }
                    }
                },
                error: function (xhr, status, error) {
                    console.error('Add product error:', error);
                    if (typeof alertify !== 'undefined') {
                        alertify.error('Error adding product. Please try again.');
                    } else {
                        alert('Error adding product. Please try again.');
                    }
                },
                complete: function () {
                    btn.prop('disabled', false);
                    $('#quickProdBtnText').text(originalText);
                }
            });
        });

        // Print Preview functions
        function closePrintPreviewModal() {
            $('#printPreviewModal').removeClass('show');
            $('#printFrame').attr('src', 'about:blank');
        }

        // Close modals on clicking outside
        $(window).on('click', function (e) {
            if ($(e.target).is('#addCustomerModal')) {
                closeAddCustomerModal();
            }
            if ($(e.target).is('#addProductModal')) {
                closeAddProductModal();
            }
            if ($(e.target).is('#printPreviewModal')) {
                closePrintPreviewModal();
            }
        });
    </script>
</body>

</html>
