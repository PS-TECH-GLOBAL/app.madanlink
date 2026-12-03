<?php
require_once 'inc/config.php';
$menu = 'customer';
$pageName = "Add New Customer";

if (isset($_GET['id'])) {
  $pageName = "Edit Customer";
  $thisId = intval(mysqli_real_escape_string($conn, ps_secure_string($_GET['id'])));
}

if (isset($_POST['save-this'])) {
  $name = mysqli_real_escape_string($conn, ps_secure_string($_POST['name'] ?? ''));
  $phone = trim((string) ($_POST['phone'] ?? ''));
  $phoneSql = ps_nullable_phone_sql($phone);

  if (isset($thisId)) {
    $actionQ = mysqli_query($conn, "UPDATE `" . $tblPrefix . "customers` SET `name`='$name', `phone`=$phoneSql WHERE `id`=" . $thisId);
  } else {
    $actionQ = mysqli_query($conn, "INSERT INTO `" . $tblPrefix . "customers` (`name`, `phone`, `status`, `date_time`) VALUES ('$name', $phoneSql, 2, '$now')");
    $thisId = mysqli_insert_id($conn);
  }

  if ($actionQ) {
    $_SESSION['toast']['type'] = "success";
    $_SESSION['toast']['msg'] = "Customer successfully saved.";
  } else {
    $_SESSION['toast']['type'] = "error";
    $_SESSION['toast']['msg'] = "Something went wrong, Please try again.";
  }
}

if (isset($_GET['id'])) {
  $dataQ = mysqli_query($conn, "SELECT * FROM `" . $tblPrefix . "customers` WHERE `id`=" . $thisId);
  $data = mysqli_fetch_assoc($dataQ);

}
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
  <main class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <!-- Form Page -->
    <div id="form-page" class="page-content">
      <!-- Page Header -->
      <div class="mb-6">
        <a href="customers.php" class="inline-flex items-center text-gray-400 hover:text-white transition-colors mb-4">
          <span class="material-icons mr-2">arrow_back</span>
          <span>Back</span>
        </a>
        <h1 class="text-3xl font-bold text-white"><?= $pageName; ?></h1>
        <p class="text-gray-400 mt-2">Fill in the details below and press save button.</p>
      </div>

      <!-- Form Card -->
      <div class="form-card bg-gray-800 rounded-lg shadow-md border border-gray-700 p-6 sm:p-8">
        <form method="post" enctype="multipart/form-data">
          <div class="mb-6">
            <label for="item-name" class="block text-sm font-medium text-gray-300 mb-2">
              Name <span class="text-red-500">*</span>
            </label>
            <input type="text" name="name" required placeholder="Enter name"
              class="w-full px-4 py-3 border border-gray-600 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent bg-gray-700 text-white placeholder-gray-500"
              value="<?php if (isset($_GET['id'])) {
                echo ps_show_string($data['name']);
              } ?>">
          </div>
          <div class="mb-6">
            <label for="item-name" class="block text-sm font-medium text-gray-300 mb-2">
              Phone Number
            </label>
            <input type="number" name="phone" placeholder="Enter phone number"
              class="w-full px-4 py-3 border border-gray-600 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent bg-gray-700 text-white placeholder-gray-500"
              value="<?php if (isset($_GET['id'])) {
                echo ps_show_string($data['phone']);
              } ?>">
          </div>
          <div class="flex flex-col sm:flex-row gap-3 pt-4">
            <button type="submit" name="save-this"
              class="flex-1 bg-purple-600 hover:bg-purple-700 text-white font-medium py-2 px-4 rounded-lg transition-colors flex items-center justify-center gap-2"><span
                class="material-icons text-sm">save</span>Save</button>
          </div>
        </form>
      </div>
    </div>
  </main>

  <?php
  include_once 'inc/footer.php';
  include_once 'inc/js.php';
  ?>
</body>

</html>