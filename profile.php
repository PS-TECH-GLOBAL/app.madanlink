<?php
require_once 'inc/config.php';
$menu = 'profile';
$authUser = ps_get_auth_user();

if (!$authUser) {
    header('Location: login.php');
    exit;
}

$userId = (int) $authUser['id'];
$profileQuery = mysqli_query(
    $conn,
    "SELECT `id`, `name`, `email`, `password`, `date_time`, `status`
     FROM `" . $tblPrefix . "users`
     WHERE `id` = $userId
     LIMIT 1"
);
$profileData = $profileQuery ? mysqli_fetch_assoc($profileQuery) : null;

if (!$profileData) {
    ps_logout_user();
    header('Location: login.php');
    exit;
}

if (isset($_POST['save-profile'])) {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');

    if ($name === '' || $email === '') {
        $_SESSION['toast']['type'] = 'error';
        $_SESSION['toast']['msg'] = 'Name and email are required.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $_SESSION['toast']['type'] = 'error';
        $_SESSION['toast']['msg'] = 'Please enter a valid email address.';
    } else {
        $cleanName = ps_secure_string($name);
        $lowerEmail = strtolower($email);

        $dupStmt = mysqli_prepare(
            $conn,
            "SELECT `id` FROM `" . $tblPrefix . "users` WHERE `email` = ? AND `id` != ? LIMIT 1"
        );
        $isDuplicate = false;
        if ($dupStmt) {
            mysqli_stmt_bind_param($dupStmt, 'si', $lowerEmail, $userId);
            mysqli_stmt_execute($dupStmt);
            $duplicateQuery = mysqli_stmt_get_result($dupStmt);
            $isDuplicate = $duplicateQuery && mysqli_num_rows($duplicateQuery) > 0;
            mysqli_stmt_close($dupStmt);
        }

        if ($isDuplicate) {
            $_SESSION['toast']['type'] = 'error';
            $_SESSION['toast']['msg'] = 'That email address is already in use.';
        } else {
            $updStmt = mysqli_prepare(
                $conn,
                "UPDATE `" . $tblPrefix . "users` SET `name` = ?, `email` = ? WHERE `id` = ?"
            );
            $updated = false;
            if ($updStmt) {
                mysqli_stmt_bind_param($updStmt, 'ssi', $cleanName, $lowerEmail, $userId);
                $updated = mysqli_stmt_execute($updStmt);
                mysqli_stmt_close($updStmt);
            }

            if ($updated) {
                $profileData['name'] = $cleanName;
                $profileData['email'] = $lowerEmail;
                ps_update_auth_user($profileData);
                $_SESSION['toast']['type'] = 'success';
                $_SESSION['toast']['msg'] = 'Profile details updated successfully.';
            } else {
                $_SESSION['toast']['type'] = 'error';
                $_SESSION['toast']['msg'] = 'Unable to update profile details right now.';
            }
        }
    }

    header('Location: profile.php');
    exit;
}

if (isset($_POST['change-password'])) {
    $currentPassword = $_POST['current_password'] ?? '';
    $newPassword = $_POST['new_password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';
    $storedPassword = (string) $profileData['password'];
    $currentMatches = password_verify($currentPassword, $storedPassword) || hash_equals($storedPassword, $currentPassword);

    if ($currentPassword === '' || $newPassword === '' || $confirmPassword === '') {
        $_SESSION['toast']['type'] = 'error';
        $_SESSION['toast']['msg'] = 'Please complete all password fields.';
    } elseif (!$currentMatches) {
        $_SESSION['toast']['type'] = 'error';
        $_SESSION['toast']['msg'] = 'Current password is incorrect.';
    } elseif (strlen($newPassword) < 8) {
        $_SESSION['toast']['type'] = 'error';
        $_SESSION['toast']['msg'] = 'New password must be at least 8 characters long.';
    } elseif ($newPassword !== $confirmPassword) {
        $_SESSION['toast']['type'] = 'error';
        $_SESSION['toast']['msg'] = 'New password and confirm password do not match.';
    } else {
        $newHash = password_hash($newPassword, PASSWORD_DEFAULT);
        $pwStmt = mysqli_prepare(
            $conn,
            "UPDATE `" . $tblPrefix . "users` SET `password` = ? WHERE `id` = ?"
        );
        $updated = false;
        if ($pwStmt) {
            mysqli_stmt_bind_param($pwStmt, 'si', $newHash, $userId);
            $updated = mysqli_stmt_execute($pwStmt);
            mysqli_stmt_close($pwStmt);
        }

        if ($updated) {
            $_SESSION['toast']['type'] = 'success';
            $_SESSION['toast']['msg'] = 'Password changed successfully.';
        } else {
            $_SESSION['toast']['type'] = 'error';
            $_SESSION['toast']['msg'] = 'Unable to update password right now.';
        }
    }

    header('Location: profile.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en" class="dark">
<head>
    <?php include_once 'inc/css.php'; ?>
</head>
<body class="bg-gray-900 transition-colors duration-300">
    <?php include_once 'inc/header.php'; ?>

    <main class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <div class="mb-8">
            <h1 class="text-3xl font-bold text-white">Admin Profile</h1>
            <p class="mt-2 text-sm text-gray-400">Manage your account details and password from here.</p>
        </div>

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
            <section class="rounded-2xl border border-gray-700 bg-gray-800 p-6 shadow-lg">
                <div class="mb-6">
                    <h2 class="text-xl font-semibold text-white">Profile Details</h2>
                    <p class="mt-2 text-sm text-gray-400">Update the admin name and email shown across the panel.</p>
                </div>

                <form method="post" class="space-y-5">
                    <div>
                        <label for="name" class="mb-2 block text-sm font-medium text-gray-300">Name</label>
                        <input
                            id="name"
                            name="name"
                            type="text"
                            required
                            value="<?= htmlspecialchars($profileData['name']); ?>"
                            class="w-full rounded-xl border border-gray-600 bg-gray-700 px-4 py-3 text-white outline-none transition focus:border-blue-500 focus:ring-2 focus:ring-blue-500/30">
                    </div>

                    <div>
                        <label for="email" class="mb-2 block text-sm font-medium text-gray-300">Email</label>
                        <input
                            id="email"
                            name="email"
                            type="email"
                            required
                            value="<?= htmlspecialchars($profileData['email']); ?>"
                            class="w-full rounded-xl border border-gray-600 bg-gray-700 px-4 py-3 text-white outline-none transition focus:border-blue-500 focus:ring-2 focus:ring-blue-500/30">
                    </div>

                    <button
                        type="submit"
                        name="save-profile"
                        class="inline-flex items-center justify-center rounded-xl bg-blue-600 px-5 py-3 text-sm font-semibold text-white transition hover:bg-blue-500">
                        Save Profile
                    </button>
                </form>
            </section>

            <section class="rounded-2xl border border-gray-700 bg-gray-800 p-6 shadow-lg">
                <div class="mb-6">
                    <h2 class="text-xl font-semibold text-white">Change Password</h2>
                    <p class="mt-2 text-sm text-gray-400">Keep this separate from profile details so password updates stay explicit.</p>
                </div>

                <form method="post" class="space-y-5">
                    <div>
                        <label for="current_password" class="mb-2 block text-sm font-medium text-gray-300">Current Password</label>
                        <input
                            id="current_password"
                            name="current_password"
                            type="password"
                            required
                            class="w-full rounded-xl border border-gray-600 bg-gray-700 px-4 py-3 text-white outline-none transition focus:border-blue-500 focus:ring-2 focus:ring-blue-500/30">
                    </div>

                    <div>
                        <label for="new_password" class="mb-2 block text-sm font-medium text-gray-300">New Password</label>
                        <input
                            id="new_password"
                            name="new_password"
                            type="password"
                            required
                            minlength="8"
                            class="w-full rounded-xl border border-gray-600 bg-gray-700 px-4 py-3 text-white outline-none transition focus:border-blue-500 focus:ring-2 focus:ring-blue-500/30">
                    </div>

                    <div>
                        <label for="confirm_password" class="mb-2 block text-sm font-medium text-gray-300">Confirm New Password</label>
                        <input
                            id="confirm_password"
                            name="confirm_password"
                            type="password"
                            required
                            minlength="8"
                            class="w-full rounded-xl border border-gray-600 bg-gray-700 px-4 py-3 text-white outline-none transition focus:border-blue-500 focus:ring-2 focus:ring-blue-500/30">
                    </div>

                    <button
                        type="submit"
                        name="change-password"
                        class="inline-flex items-center justify-center rounded-xl bg-emerald-600 px-5 py-3 text-sm font-semibold text-white transition hover:bg-emerald-500">
                        Change Password
                    </button>
                </form>
            </section>
        </div>
    </main>

    <?php
    include_once 'inc/footer.php';
    include_once 'inc/js.php';
    ?>
</body>
</html>
