<?php
require_once 'inc/config.php';
$menu = 'product';
$cid = isset($_GET['cid']) ? intval($_GET['cid']) : 0;


//change status...
if (isset($_POST['id'], $_POST['status'])) {
    $id = intval($_POST['id']);
    $status = intval($_POST['status']);

    mysqli_query($conn, "UPDATE `" . $tblPrefix . "products` SET `status` = $status WHERE `id`=" . $id);
    exit();
}

//delete row...
if (isset($_GET['delete-this'])) {
    $id = intval($_GET['delete-this']);

    if ($id > 0 && mysqli_query($conn, "UPDATE `" . $tblPrefix . "products` SET `status`=0 WHERE `id`=$id") == true) {
        $_SESSION['toast']['type'] = "success";
        $_SESSION['toast']['msg'] = "Successfully deleted.";
    } else {
        $_SESSION['toast']['type'] = "error";
        $_SESSION['toast']['msg'] = "Something went wrong, Please try again.";
    }
    header('location:' . basename($_SERVER['PHP_SELF']));
    exit();
}
?>
<!DOCTYPE html>
<html lang="en" class="dark">

<head>
    <?php include_once 'inc/css.php'; ?>
    <title>Manage Products - MDN Link Solutions</title>
    <style>
        /* Modal Styles */
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            overflow: auto;
            background-color: rgba(0, 0, 0, 0.5);
            backdrop-filter: blur(4px);
        }

        .modal.show {
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .modal-content {
            background-color: #1f2937;
            margin: auto;
            padding: 0;
            border: 1px solid #374151;
            border-radius: 12px;
            width: 90%;
            max-width: 500px;
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.3);
            animation: slideDown 0.3s ease-out;
        }

        @keyframes slideDown {
            from {
                transform: translateY(-50px);
                opacity: 0;
            }

            to {
                transform: translateY(0);
                opacity: 1;
            }
        }

        .modal-header {
            padding: 20px 24px;
            border-bottom: 1px solid #374151;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .modal-body {
            padding: 24px;
        }

        .modal-footer {
            padding: 20px 24px;
            border-top: 1px solid #374151;
            display: flex;
            justify-content: flex-end;
            gap: 12px;
        }

        .close {
            color: #9ca3af;
            font-size: 28px;
            font-weight: bold;
            cursor: pointer;
            transition: color 0.2s;
        }

        .close:hover,
        .close:focus {
            color: #fff;
        }

        .file-upload-wrapper {
            position: relative;
        }

        .file-upload-area {
            border: 2px dashed #4b5563;
            border-radius: 8px;
            padding: 32px;
            text-align: center;
            background-color: #111827;
            transition: all 0.3s;
            cursor: pointer;
            display: block;
        }

        .file-upload-area:hover {
            border-color: #8b5cf6;
            background-color: #1f2937;
        }

        .file-upload-area.dragover {
            border-color: #8b5cf6;
            background-color: #1f2937;
        }

        .file-upload-area input[type="file"] {
            position: absolute;
            width: 1px;
            height: 1px;
            padding: 0;
            margin: -1px;
            overflow: hidden;
            clip: rect(0, 0, 0, 0);
            white-space: nowrap;
            border-width: 0;
        }

        .upload-icon {
            display: block;
            font-size: 48px;
            color: #6b7280;
            margin-bottom: 12px;
        }

        .file-info {
            display: none;
            margin-top: 16px;
            padding: 12px;
            background-color: #1f2937;
            border-radius: 8px;
            border: 1px solid #374151;
        }

        .file-info.show {
            display: block;
        }

        .file-info.show {
            display: block;
        }

        .cursor-grab {
            cursor: grab;
        }
    </style>
</head>

<body class="bg-gray-900 transition-colors duration-300">
    <!-- Top Menu Bar -->
    <?php include_once 'inc/header.php'; ?>

    <!-- Main Content -->
    <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <div class="page-content">
            <div class="flex items-center justify-between mb-6">
                <h1 class="text-2xl font-bold text-white mb-6">Manage Products</h1>
                <div class="flex gap-3">
                    <button id="importBulkBtn"
                        class="bg-blue-600 hover:bg-blue-700 text-white font-medium py-2 px-4 rounded-lg transition-colors flex items-center justify-center gap-2">
                        <span class="material-icons text-sm">upload_file</span>Import Bulk Products
                    </button>
                    <a href="add-product.php"
                        class=" bg-purple-600 hover:bg-purple-700 text-white font-medium py-2 px-4 rounded-lg transition-colors flex items-center justify-center gap-2"><span
                            class="material-icons text-sm">add_circle</span>Add New Product</a>
                </div>
            </div>
            <hr class="mb-6 border-gray-700">
            <div class="flex items-center gap-4 mb-6 bg-gray-800 p-4 rounded-lg border border-gray-700">
                <div class="flex-grow max-w-xs">
                    <label for="categoryFilter" class="block mb-2 text-sm font-medium text-gray-300">Filter by
                        Category</label>
                    <select id="categoryFilter" onchange="filterProducts(this.value)"
                        class="bg-gray-700 border p-2 border-gray-600 text-white text-sm rounded-lg focus:ring-purple-500 focus:border-purple-500 block w-full p-2.5">
                        <option value="">All Categories</option>
                        <?php
                        $catQ = mysqli_query($conn, "SELECT id, name FROM `" . $tblPrefix . "category` WHERE status > 0 ORDER BY name ASC");
                        while ($cat = mysqli_fetch_assoc($catQ)) {
                            $selected = ($cid == $cat['id']) ? 'selected' : '';
                            echo '<option value="' . $cat['id'] . '" ' . $selected . '>' . $cat['name'] . '</option>';
                        }
                        ?>
                    </select>
                </div>
                <div class="flex items-end h-full pt-7">
                    <?php if ($cid > 0): ?>
                        <button onclick="window.location.href='products.php'"
                            class="text-gray-400 hover:text-white border border-gray-600 hover:bg-gray-700 focus:ring-4 focus:outline-none focus:ring-gray-700 font-medium rounded-lg text-sm px-4 py-2.5 text-center inline-flex items-center transition-colors">
                            <span class="material-icons text-sm mr-2">close</span>
                            Reset Filter
                        </button>
                    <?php endif; ?>
                </div>
            </div>
            <div>
                <!-- Bulk Delete Button Above Table -->
                <div class="mb-4">
                    <button id="bulkDeleteBtn" class="bg-red-600 hover:bg-red-700 text-white font-medium py-2 px-4 rounded-lg transition-colors items-center gap-2" style="display: none;">
                        <span class="material-icons text-sm">delete</span>
                        Delete Selected (<span id="selectedCount">0</span>)
                    </button>
                </div>

                <div class="grid grid-cols-1 gap-6">
                    <table id="dataTable" class="w-full">
                        <thead>
                            <tr class="bg-gray-700">
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-300 uppercase tracking-wider">
                                    <input type="checkbox" id="selectAll" class="w-4 h-4 text-blue-600 bg-gray-700 border-gray-600 rounded focus:ring-blue-500">
                                </th>
                                <th
                                    class="px-6 py-3 text-left text-xs font-medium text-gray-300 uppercase tracking-wider cursor-pointer hover:text-white">
                                    SR. No.
                                </th>
                                <th
                                    class="px-6 py-3 text-left text-xs font-medium text-gray-300 uppercase tracking-wider cursor-pointer hover:text-white">
                                    Image
                                </th>
                                <th
                                    class="px-6 py-3 text-left text-xs font-medium text-gray-300 uppercase tracking-wider cursor-pointer hover:text-white">
                                    Category
                                </th>
                                <th
                                    class="px-6 py-3 text-left text-xs font-medium text-gray-300 uppercase tracking-wider cursor-pointer hover:text-white">
                                    Name
                                </th>
                                <th
                                    class="px-6 py-3 text-left text-xs font-medium text-gray-300 uppercase tracking-wider cursor-pointer hover:text-white">
                                    MRP (INR)
                                </th>
                                <th
                                    class="px-6 py-3 text-left text-xs font-medium text-gray-300 uppercase tracking-wider cursor-pointer hover:text-white">
                                    Status
                                </th>
                                <th
                                    class="px-6 py-3 text-left text-xs font-medium text-gray-300 uppercase tracking-wider cursor-pointer hover:text-white">
                                    Created Date
                                </th>
                                <th
                                    class="px-6 py-3 text-left text-xs font-medium text-gray-300 uppercase tracking-wider no-sort">
                                    Actions
                                </th>
                            </tr>
                        </thead>
                        <tbody id="sortable" data-this-val="products" class="divide-y divide-gray-700">
                            <?php
                            $whereClause = "WHERE p.status > 0";
                            if ($cid > 0) {
                                $whereClause .= " AND p.cat_id = $cid";
                            }

                            $dataQ = "SELECT p.*, c.name as category_name, c.skip_image 
                                      FROM `" . $tblPrefix . "products` p 
                                      LEFT JOIN `" . $tblPrefix . "category` c ON p.cat_id = c.id 
                                      $whereClause 
                                      ORDER BY p.item_order ASC";
                            $dataQ = mysqli_query($conn, $dataQ);

                            $i = 0;
                            while ($data = mysqli_fetch_array($dataQ)) {
                                $i++;
                                ?>
                                <tr class="table-row" data-item-id="<?= $data['id']; ?>">
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <input type="checkbox" class="row-checkbox w-4 h-4 text-blue-600 bg-gray-700 border-gray-600 rounded focus:ring-blue-500" value="<?= $data['id']; ?>">
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="flex items-center gap-2">
                                            <i class="material-icons text-gray-500 cursor-grab ui-sortable-handle"
                                                data-item-id="<?= $data['id']; ?>">drag_indicator</i>
                                            <span class="text-purple-400 font-mono font-medium">
                                                <?= $i; ?>
                                            </span>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <?php
                                        $skipImage = isset($data['skip_image']) && $data['skip_image'] == 1;
                                        if (!$skipImage):
                                            $imgSrc = ps_get_product_image_url($data['img'] ?? '');
                                        ?>
                                            <img src="<?= $imgSrc; ?>" alt="<?= htmlspecialchars((string)($data['name'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>" class="tbl-img">
                                        <?php else: ?>
                                            <span class="text-xs text-gray-500 italic">No Image Allowed</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <span
                                            class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-blue-900 text-blue-300">
                                            <?= !empty($data['category_name']) ? htmlspecialchars((string)$data['category_name'], ENT_QUOTES, 'UTF-8') : 'N/A'; ?>
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="flex items-center">
                                            <div>
                                                <div class="text-sm font-medium text-white">
                                                    <?= htmlspecialchars((string)($data['name'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>
                                                </div>
                                                <div class="text-sm text-gray-400">
                                                    <?= htmlspecialchars((string)($data['keywords'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>
                                                </div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-white font-semibold">
                                        ₹
                                        <?= number_format((float)($data['mrp'] ?? 0), 2); ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="ps-switch change-status <?php if ($data['status'] == 2) {
                                            echo 'active';
                                        } ?>" data-this-id="<?= intval($data['id']); ?>"></div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-300">
                                        <?= !empty($data['date_time']) ? date('M d, Y', strtotime($data['date_time'])) : 'N/A'; ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-300">
                                        <div class="flex space-x-2">
                                            <a href="add-product.php?id=<?= $data['id']; ?>" class="action-btn btn-view"
                                                data-title="View">
                                                <i class="material-icons">visibility</i>
                                            </a>
                                            <a href="add-product.php?id=<?= $data['id']; ?>" class="action-btn btn-edit"
                                                data-title="Edit">
                                                <i class="material-icons">edit</i>
                                            </a>
                                            <a href="javascript:;" data-this-id="<?= $data['id']; ?>"
                                                class="action-btn btn-delete delete-this" data-title="Delete">
                                                <i class="material-icons">delete</i>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            <?php } ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </main>

    <!-- Import Modal -->
    <div id="importModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="text-xl font-bold text-white">Import Products</h2>
                <span class="close">&times;</span>
            </div>
            <form id="importForm" method="post" action="inc/import-products.php" enctype="multipart/form-data">
                <div class="modal-body">
                    <div class="mb-4">
                        <label class="block text-sm font-medium text-gray-300 mb-3">
                            Select CSV File
                        </label>
                        <div class="file-upload-wrapper">
                            <label for="csvFile" class="file-upload-area" id="fileUploadArea">
                                <input type="file" id="csvFile" name="csv_file" accept=".csv" required>
                                <div id="uploadPrompt">
                                    <span class="material-icons upload-icon">cloud_upload</span>
                                    <p class="text-gray-300 font-medium mb-1">Click to upload or drag and drop</p>
                                    <p class="text-gray-500 text-sm">CSV file only (MAX. 5MB)</p>
                                </div>
                            </label>
                            <div id="fileInfo" class="file-info">
                                <div class="flex items-center justify-between">
                                    <div class="flex items-center gap-3">
                                        <span class="material-icons text-green-500">insert_drive_file</span>
                                        <div>
                                            <p class="text-white font-medium" id="fileName"></p>
                                            <p class="text-gray-400 text-sm" id="fileSize"></p>
                                        </div>
                                    </div>
                                    <button type="button" id="removeFile" class="text-red-500 hover:text-red-400">
                                        <span class="material-icons">close</span>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="mt-4 p-4 bg-blue-900 bg-opacity-30 border border-blue-700 rounded-lg">
                        <div class="flex items-start gap-3">
                            <span class="material-icons text-blue-400 text-sm mt-0.5">info</span>
                            <div>
                                <p class="text-blue-300 text-sm font-medium mb-2">Need a sample file?</p>
                                <a href="assets/samples/sample-product-import.csv"
                                    class="inline-flex items-center gap-2 text-blue-400 hover:text-blue-300 text-sm font-medium transition-colors">
                                    <span class="material-icons text-sm">download</span>
                                    Download Sample CSV
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button"
                        class="px-4 py-2 bg-gray-700 hover:bg-gray-600 text-white font-medium rounded-lg transition-colors"
                        id="cancelBtn">
                        Cancel
                    </button>
                    <button type="submit"
                        class="px-4 py-2 bg-purple-600 hover:bg-purple-700 text-white font-medium rounded-lg transition-colors flex items-center gap-2"
                        id="importBtn" disabled>
                        <span class="material-icons text-sm">upload</span>
                        Import Products
                    </button>
                </div>
            </form>
        </div>
    </div>

    <?php
    include_once 'inc/footer.php';
    include_once 'inc/js.php';
    ?>

    <script>
        // Modal functionality
        const modal = document.getElementById('importModal');
        const importBulkBtn = document.getElementById('importBulkBtn');
        const closeBtn = document.querySelector('.close');
        const cancelBtn = document.getElementById('cancelBtn');
        const fileUploadArea = document.getElementById('fileUploadArea');
        const csvFileInput = document.getElementById('csvFile');
        const fileInfo = document.getElementById('fileInfo');
        const uploadPrompt = document.getElementById('uploadPrompt');
        const importBtn = document.getElementById('importBtn');
        const removeFileBtn = document.getElementById('removeFile');

        // Open modal
        importBulkBtn.addEventListener('click', function () {
            modal.classList.add('show');
        });

        // Close modal
        closeBtn.addEventListener('click', function () {
            modal.classList.remove('show');
            resetForm();
        });

        cancelBtn.addEventListener('click', function () {
            modal.classList.remove('show');
            resetForm();
        });

        // Close modal when clicking outside
        window.addEventListener('click', function (event) {
            if (event.target === modal) {
                modal.classList.remove('show');
                resetForm();
            }
        });

        // Prevent default drag behaviors
        ['dragenter', 'dragover', 'dragleave', 'drop'].forEach(eventName => {
            fileUploadArea.addEventListener(eventName, preventDefaults, false);
        });

        function preventDefaults(e) {
            e.preventDefault();
            e.stopPropagation();
        }

        // Highlight on drag
        ['dragenter', 'dragover'].forEach(eventName => {
            fileUploadArea.addEventListener(eventName, function () {
                fileUploadArea.classList.add('dragover');
            });
        });

        ['dragleave', 'drop'].forEach(eventName => {
            fileUploadArea.addEventListener(eventName, function () {
                fileUploadArea.classList.remove('dragover');
            });
        });

        // Handle dropped files
        fileUploadArea.addEventListener('drop', function (e) {
            const dt = e.dataTransfer;
            const files = dt.files;

            if (files.length > 0) {
                csvFileInput.files = files;
                handleFileSelect(files[0]);
            }
        });

        // Handle file selection
        csvFileInput.addEventListener('change', function (e) {
            if (this.files.length > 0) {
                handleFileSelect(this.files[0]);
            }
        });

        function handleFileSelect(file) {
            // Validate file type
            if (!file.name.endsWith('.csv')) {
                alert('Please select a CSV file');
                csvFileInput.value = '';
                return;
            }

            // Validate file size (5MB)
            if (file.size > 5 * 1024 * 1024) {
                alert('File size must be less than 5MB');
                csvFileInput.value = '';
                return;
            }

            // Show file info
            document.getElementById('fileName').textContent = file.name;
            document.getElementById('fileSize').textContent = formatFileSize(file.size);
            uploadPrompt.style.display = 'none';
            fileInfo.classList.add('show');
            importBtn.disabled = false;
        }

        // Remove file
        removeFileBtn.addEventListener('click', function (e) {
            e.preventDefault();
            e.stopPropagation();
            resetForm();
        });

        function resetForm() {
            csvFileInput.value = '';
            uploadPrompt.style.display = 'block';
            fileInfo.classList.remove('show');
            importBtn.disabled = true;
        }

        function formatFileSize(bytes) {
            if (bytes === 0) return '0 Bytes';
            const k = 1024;
            const sizes = ['Bytes', 'KB', 'MB'];
            const i = Math.floor(Math.log(bytes) / Math.log(k));
            return Math.round(bytes / Math.pow(k, i) * 100) / 100 + ' ' + sizes[i];
        }

        function filterProducts(cid) {
            if (cid) {
                window.location.href = 'products.php?cid=' + cid;
            } else {
                window.location.href = 'products.php';
            }
        }

        // Disable DataTables sorting for products to respect manual order, enable stateSave
        $(document).ready(function () {
            if ($.fn.DataTable.isDataTable('#dataTable')) {
                $('#dataTable').DataTable().destroy();
                $('#dataTable').DataTable({
                    "ordering": false,
                    "stateSave": true,
                    "paging": true,
                    "info": true,
                    "searching": true
                });
            }

            // Bulk delete functionality
            // Select all checkbox
            $('#selectAll').on('change', function() {
                $('.row-checkbox').prop('checked', this.checked);
                updateBulkDeleteButton();
            });

            // Individual checkbox change
            $(document).on('change', '.row-checkbox', function() {
                updateBulkDeleteButton();

                // Update select all checkbox
                const total = $('.row-checkbox').length;
                const checked = $('.row-checkbox:checked').length;
                $('#selectAll').prop('checked', total === checked);
            });

            // Update bulk delete button visibility and count
            function updateBulkDeleteButton() {
                const checkedCount = $('.row-checkbox:checked').length;
                $('#selectedCount').text(checkedCount);

                if (checkedCount > 0) {
                    $('#bulkDeleteBtn').css('display', 'flex');
                } else {
                    $('#bulkDeleteBtn').css('display', 'none');
                }
            }

            // Bulk delete button click
            $('#bulkDeleteBtn').on('click', function() {
                const selectedIds = [];
                $('.row-checkbox:checked').each(function() {
                    selectedIds.push($(this).val());
                });

                if (selectedIds.length === 0) {
                    alert('Please select at least one product to delete.');
                    return;
                }

                const confirmMsg = `Are you sure you want to delete ${selectedIds.length} product(s)? This action cannot be undone.`;

                if (confirm(confirmMsg)) {
                    // Send AJAX request to delete
                    $.ajax({
                        url: 'inc/bulk-delete.php',
                        type: 'POST',
                        data: {
                            ids: selectedIds,
                            table: 'products'
                        },
                        success: function(response) {
                            location.reload();
                        },
                        error: function() {
                            alert('Error deleting products. Please try again.');
                        }
                    });
                }
            });
        });
    </script>
</body>

</html>