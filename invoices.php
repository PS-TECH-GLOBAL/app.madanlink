<?php
require_once 'inc/config.php';
$menu = 'invoice';
?>
<!DOCTYPE html>
<html lang="en" class="dark">

<head>
    <?php include_once 'inc/css.php'; ?>
</head>

<body class="bg-gray-900 transition-colors duration-300">
    <!-- Top Menu Bar -->
    <?php include_once 'inc/header.php'; ?>

    <!-- Main Content -->
    <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <!-- Dashboard Page -->
        <div id="dashboard-page" class="page-content">
            <div class="flex items-center justify-between mb-6">
                <h1 class="text-2xl font-bold text-white mb-6">Invoices</h1>
            </div>
            <!-- Categories Grid -->
            <div>
                <!-- Date Filter -->
                <div class="bg-gray-800 rounded-lg p-4 mb-6 border border-gray-700">
                    <form method="GET" class="flex flex-wrap gap-4 items-end">
                        <div>
                            <label class="block text-sm font-medium text-gray-400 mb-1">Start Date</label>
                            <input type="date" name="start_date"
                                value="<?php echo htmlspecialchars((string) ($_GET['start_date'] ?? '')); ?>"
                                style="min-width: 170px;" class="bg-gray-700 border border-gray-600 text-white text-sm rounded-lg focus:ring-blue-500 focus:border-blue-500 block w-full px-4 py-2">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-400 mb-1">End Date</label>
                            <input type="date" name="end_date"
                                value="<?php echo htmlspecialchars((string) ($_GET['end_date'] ?? '')); ?>"
                                style="min-width: 170px;" class="bg-gray-700 border border-gray-600 text-white text-sm rounded-lg focus:ring-blue-500 focus:border-blue-500 block w-full px-4 py-2">
                        </div>
                        <div class="flex gap-2">
                            <button type="submit"
                                class="text-white bg-blue-600 hover:bg-blue-700 focus:ring-4 focus:ring-blue-300 font-medium rounded-lg text-sm px-4 py-2">
                                Filter
                            </button>
                            <a href="invoices.php"
                                class="text-gray-300 bg-gray-700 hover:bg-gray-600 focus:ring-4 focus:ring-gray-300 font-medium rounded-lg text-sm px-4 py-2">
                                Reset
                            </a>
                        </div>
                    </form>
                </div>

                <!-- Bulk Delete Button Above Table -->
                <div class="mb-4">
                    <button id="bulkDeleteBtn" class="bg-red-600 hover:bg-red-700 text-white font-medium py-2 px-4 rounded-lg transition-colors items-center gap-2" style="display: none;">
                        <span class="material-icons text-sm">delete</span>
                        Delete Selected (<span id="selectedCount">0</span>)
                    </button>
                </div>

                <div class="grid grid-cols-1 gap-6">
                    <table id="invoicesTable" class="w-full">
                        <thead>
                            <tr class="bg-gray-700">
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-300 uppercase tracking-wider no-sort">
                                    <input type="checkbox" id="selectAll" class="w-4 h-4 text-blue-600 bg-gray-700 border-gray-600 rounded focus:ring-blue-500">
                                </th>
                                <th
                                    class="px-6 py-3 text-left text-xs font-medium text-gray-300 uppercase tracking-wider cursor-pointer hover:text-white">
                                    SR. No. <i class="fas fa-sort ml-1"></i>
                                </th>
                                <th
                                    class="px-6 py-3 text-left text-xs font-medium text-gray-300 uppercase tracking-wider cursor-pointer hover:text-white">
                                    Invoice. No. <i class="fas fa-sort ml-1"></i>
                                </th>
                                <th
                                    class="px-6 py-3 text-left text-xs font-medium text-gray-300 uppercase tracking-wider cursor-pointer hover:text-white">
                                    Customer Name <i class="fas fa-sort ml-1"></i>
                                </th>
                                <th
                                    class="px-6 py-3 text-left text-xs font-medium text-gray-300 uppercase tracking-wider cursor-pointer hover:text-white">
                                    Customer Phone
                                </th>
                                <th
                                    class="px-6 py-3 text-left text-xs font-medium text-gray-300 uppercase tracking-wider cursor-pointer hover:text-white">
                                    Total Amount
                                </th>
                                <th
                                    class="px-6 py-3 text-left text-xs font-medium text-gray-300 uppercase tracking-wider cursor-pointer hover:text-white">
                                    Created Date <i class="fas fa-sort ml-1"></i>
                                </th>
                                <th
                                    class="px-6 py-3 text-left text-xs font-medium text-gray-300 uppercase tracking-wider">
                                    Actions
                                </th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-700">
                            <?php
                            $sql = "SELECT i.*, c.name as customer_name, c.phone as customer_phone FROM `ps_invoices` i LEFT JOIN `ps_customers` c ON i.customer_id = c.id WHERE i.status != 0";

                            // Date Filter Logic
                            if (isset($_GET['start_date']) && !empty($_GET['start_date']) && isset($_GET['end_date']) && !empty($_GET['end_date'])) {
                                $start = mysqli_real_escape_string($conn, $_GET['start_date'] . ' 00:00:00');
                                $end = mysqli_real_escape_string($conn, $_GET['end_date'] . ' 23:59:59');
                                $sql .= " AND i.date_time BETWEEN '$start' AND '$end'";
                            }

                            $sql .= " ORDER BY i.id DESC";

                            $result = mysqli_query($conn, $sql);
                            $sr = 1;

                            if (mysqli_num_rows($result) > 0) {
                                while ($row = mysqli_fetch_assoc($result)) {
                                    ?>
                                    <!-- Row -->
                                    <tr class="table-row">
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <input type="checkbox" class="row-checkbox w-4 h-4 text-blue-600 bg-gray-700 border-gray-600 rounded focus:ring-blue-500" value="<?php echo $row['id']; ?>">
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-gray-300">
                                            <?php echo $sr++; ?>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <span
                                                class="text-purple-400 font-mono font-medium"><?php echo htmlspecialchars((string) ($row['invoice_num'] ?? '')); ?></span>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-gray-200">
                                            <?php echo htmlspecialchars($row['customer_name'] ?? 'Walk-in'); ?>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-gray-300">
                                            <?php echo htmlspecialchars($row['customer_phone'] ?? '-'); ?>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-white font-semibold">
                                            ₹<?php echo number_format((float) ($row['grand_total'] ?? 0), 2); ?>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-400">
                                            <?php echo date('M d, Y', strtotime($row['date_time'])); ?>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-300">
                                            <div class="flex space-x-2">
                                                <a href="create-invoice.php?inv=<?php echo $row['id']; ?>"
                                                    class="action-btn btn-edit text-blue-400 hover:text-blue-300"
                                                    title="Edit Invoice">
                                                    <i class="material-icons">edit</i>
                                                </a>
                                                <a href="print-invoice.php?id=<?php echo $row['id']; ?>" target="_blank"
                                                    class="action-btn btn-print text-green-400 hover:text-green-300"
                                                    title="Print Invoice">
                                                    <i class="material-icons">print</i>
                                                </a>
                                                <!-- Add other actions like View/Delete later if needed -->
                                            </div>
                                        </td>
                                    </tr>
                                    <?php
                                } // end while
                            } ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </main>

    <?php
    include_once 'inc/footer.php';
    include_once 'inc/js.php';
    ?>

    <script>
        $(document).ready(function() {
            // Initialize DataTable for invoices table
            $('#invoicesTable').DataTable({
                columnDefs: [
                    { orderable: false, targets: 'no-sort' }
                ],
                order: [[1, 'asc']], // Sort by SR. No. column by default
                language: {
                    emptyTable: 'No invoices found.'
                }
            });
            // Select all checkbox
            $('#selectAll').on('change', function() {
                $('.row-checkbox').prop('checked', this.checked);
                updateBulkDeleteButton();
            });

            // Individual checkbox change
            $('.row-checkbox').on('change', function() {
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
                    alert('Please select at least one invoice to delete.');
                    return;
                }

                const confirmMsg = `Are you sure you want to delete ${selectedIds.length} invoice(s)? This action cannot be undone.`;

                if (confirm(confirmMsg)) {
                    // Send AJAX request to delete
                    $.ajax({
                        url: 'inc/bulk-delete.php',
                        type: 'POST',
                        data: {
                            ids: selectedIds,
                            table: 'invoices'
                        },
                        success: function(response) {
                            location.reload();
                        },
                        error: function() {
                            alert('Error deleting invoices. Please try again.');
                        }
                    });
                }
            });
        });
    </script>
</body>

</html>
