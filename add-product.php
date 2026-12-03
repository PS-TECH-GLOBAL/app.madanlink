<?php
require_once 'inc/config.php';
$menu = 'product';
$pageName = "Add New Product";

if (isset($_GET['id'])) {
  $pageName = "Edit Product";
  $thisId = intval($_GET['id']);
}

if (isset($_POST['save-this'])) {
  $name = ps_secure_string($_POST['name'] ?? '');
  $mrp = (float)($_POST['price'] ?? 0);
  $piece = max(1, intval($_POST['piece'] ?? 1));
  $category = intval($_POST['category'] ?? 0);
  $keywords = ps_secure_string($_POST['keywords'] ?? '');

  $sku = generateSKU();

  if (isset($thisId) && $thisId > 0) {
    $stmt = mysqli_prepare($conn, "UPDATE `" . $tblPrefix . "products` SET `cat_id`=?, `name`=?, `mrp`=?, `total_piece`=?, `keywords`=? WHERE `id`=?");
    mysqli_stmt_bind_param($stmt, 'isdisi', $category, $name, $mrp, $piece, $keywords, $thisId);
    $actionQ = mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
  } else {
    $stmt = mysqli_prepare($conn, "INSERT INTO `" . $tblPrefix . "products`(`cat_id`, `sku`, `name`, `mrp`, `total_piece`, `keywords`, `date_time`, `status`) VALUES (?, ?, ?, ?, ?, ?, ?, 2)");
    mysqli_stmt_bind_param($stmt, 'issdiss', $category, $sku, $name, $mrp, $piece, $keywords, $now);
    $actionQ = mysqli_stmt_execute($stmt);
    $thisId = mysqli_insert_id($conn);
    mysqli_stmt_close($stmt);
  }

  if ($actionQ) {
    $tmpName = $_FILES['img']['tmp_name'] ?? '';
    $uploadError = intval($_FILES['img']['error'] ?? UPLOAD_ERR_NO_FILE);

    if ($uploadError === UPLOAD_ERR_OK && $tmpName !== '' && is_uploaded_file($tmpName)) {
      $allowed = ['jpg', 'jpeg', 'png', 'webp'];
      $ext = strtolower(pathinfo((string)($_FILES['img']['name'] ?? ''), PATHINFO_EXTENSION));
      if (in_array($ext, $allowed, true) && @getimagesize($tmpName) !== false) {
        $fileName = 'pr-' . intval($thisId) . '.' . $ext;
        if (move_uploaded_file($tmpName, ps_media_upload_path('assets/img/product-img/' . $fileName))) {
          $imgStmt = mysqli_prepare($conn, "UPDATE `" . $tblPrefix . "products` SET `img`=? WHERE `id`=?");
          mysqli_stmt_bind_param($imgStmt, 'si', $fileName, $thisId);
          mysqli_stmt_execute($imgStmt);
          mysqli_stmt_close($imgStmt);
        }
      } else {
        $_SESSION['toast']['type'] = "error";
        $_SESSION['toast']['msg'] = "Invalid image format. Only JPG, PNG, or WebP images are allowed.";
      }
    }
    if (empty($_SESSION['toast']['type'])) {
      $_SESSION['toast']['type'] = "success";
      $_SESSION['toast']['msg'] = "Product successfully saved.";
    }
  } else {
    $_SESSION['toast']['type'] = "error";
    $_SESSION['toast']['msg'] = "Something went wrong, Please try again.";
  }
}

// Delete Image Logic
if (isset($_GET['del_img']) && isset($_GET['id'])) {
  $thisId = intval($_GET['id']);

  // Get current image
  $res = mysqli_query($conn, "SELECT `img` FROM `" . $tblPrefix . "products` WHERE `id`=" . $thisId);
  $row = $res ? mysqli_fetch_assoc($res) : null;

  if (!empty($row['img'])) {
    $safeImg = basename((string)$row['img']);
    $filePath = ps_media_upload_path('assets/img/product-img/' . $safeImg);
    if (file_exists($filePath)) {
      unlink($filePath);
    }

    mysqli_query($conn, "UPDATE `" . $tblPrefix . "products` SET `img`=NULL WHERE `id`=" . $thisId);

    $_SESSION['toast']['type'] = "success";
    $_SESSION['toast']['msg'] = "Image deleted successfully.";

    // Redirect to remove query param
    header('Location: add-product.php?id=' . $thisId);
    exit;
  }
}

$data = [];
if (isset($_GET['id']) && $thisId > 0) {
  $dataQ = mysqli_query($conn, "SELECT * FROM `" . $tblPrefix . "products` WHERE `id`=" . $thisId);
  $data = ($dataQ ? mysqli_fetch_assoc($dataQ) : null) ?: [];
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
        <a href="products.php" class="inline-flex items-center text-gray-400 hover:text-white transition-colors mb-4">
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
            <label for="category" class="block text-sm font-medium text-gray-300 mb-2">
              Category <span class="text-red-500">*</span>
            </label>
            <div class="relative">
              <select name="category" required
                class="w-full px-4 py-3 border border-gray-600 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent bg-gray-700 text-white appearance-none cursor-pointer">
                <option value="" disabled selected>Select a category</option>
                <?php
                $catQ = "SELECT * FROM `" . $tblPrefix . "category` WHERE `status`=2 ORDER BY `name` ASC";
                $catQ = mysqli_query($conn, $catQ);
                while ($catData = mysqli_fetch_array($catQ)) {
                  ?>
                  <option value="<?= $catData['id']; ?>" <?php if (!empty($data)) {
                      if ($catData['id'] == ($data['cat_id'] ?? 0)) {
                        echo ' selected';
                      }
                    } ?>><?= ps_show_string($catData['name'] ?? ''); ?>
                  </option>
                <?php } ?>
              </select>
              <span class="material-icons absolute right-3 top-3 text-gray-400 pointer-events-none">expand_more</span>
            </div>
          </div>
          <div class="mb-6">
            <label for="item-name" class="block text-sm font-medium text-gray-300 mb-2">
              Name <span class="text-red-500">*</span>
            </label>
            <input type="text" name="name" required placeholder="Enter name"
              class="w-full px-4 py-3 border border-gray-600 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent bg-gray-700 text-white placeholder-gray-500"
              value="<?php if (!empty($data)) {
                echo ps_show_string($data['name'] ?? '');
              } ?>">
          </div>
          <div class="mb-6">
            <label for="price" class="block text-sm font-medium text-gray-300 mb-2">
              MRP (INR) <span class="text-red-500">*</span>
            </label>
            <input type="number" step="0.01" min="0" name="price" required placeholder="Enter MRP"
              class="w-full px-4 py-3 border border-gray-600 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent bg-gray-700 text-white placeholder-gray-500"
              value="<?php if (!empty($data)) {
                echo ps_show_string($data['mrp'] ?? '');
              } ?>">
          </div>
          <div class="mb-6">
            <label for="pieces" class="block text-sm font-medium text-gray-300 mb-2">
              Pieces/Pack <span class="text-red-500">*</span>
            </label>
            <input type="number" min="1" name="piece" required placeholder="Enter pieces"
              class="w-full px-4 py-3 border border-gray-600 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent bg-gray-700 text-white placeholder-gray-500"
              value="<?php if (!empty($data)) {
                echo ps_show_string($data['total_piece'] ?? '');
              } ?>">
          </div>
          <div class="mb-6">
            <label for="keywords" class="block text-sm font-medium text-gray-300 mb-2">
              Keywords
            </label>
            <input type="text" name="keywords" placeholder="e.g., switch, pin, adapter, RC Box..."
              class="tag-input w-full px-4 py-3 border border-gray-600 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent bg-gray-700 text-white placeholder-gray-500"
              value="<?php if (!empty($data)) {
                echo ps_show_string($data['keywords'] ?? '');
              } ?>">
            <p class="text-xs text-gray-400 mt-2">Press ENTER to add new keyword</p>
          </div>
          <div class="mb-6">
            <label for="item-image" class="block text-sm font-medium text-gray-300 mb-2">
              Image <span class="text-red-500">*</span>
            </label>
            <div class="space-y-4">
              <input type="file" name="img" accept="image/*" class="dropify" data-allowed-file-extensions="jpg png webp"
                data-max-file-size="5M" data-default-file="<?php if (!empty($data) && !empty($data['img']) && $data['img'] !== 'default.png') {
                  echo ps_get_product_image_url($data['img']);
                } ?>" />
              <p class="text-xs text-gray-400">Supported formats: JPG, PNG, WebP (Max 5MB)</p>
              <?php if (!empty($data) && !empty($data['img']) && $data['img'] !== 'default.png') { ?>
                <a href="add-product.php?id=<?= intval($data['id']); ?>&del_img=1"
                  onclick="return confirm('Are you sure you want to delete this image?');"
                  class="text-red-500 hover:text-red-700 text-sm font-medium inline-flex items-center mt-2">
                  <span class="material-icons text-sm mr-1">delete</span> DELETE IMAGE
                </a>
              <?php } ?>
            </div>
          </div>

          <!-- Form Actions -->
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
