<?php
require_once 'inc/config.php';

if (ps_is_authenticated()) {
    header('Location: index.php');
    exit;
}

$redirectTarget = ps_sanitize_redirect_target($_GET['redirect'] ?? $_POST['redirect'] ?? 'index.php');

$errorMessage = '';
$email = '';

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email === '' || $password === '') {
        $errorMessage = 'Email and password are required.';
    } else {
        $stmt = mysqli_prepare(
            $conn,
            "SELECT `id`, `name`, `email`, `password`, `date_time`, `status`
             FROM `" . $tblPrefix . "users`
             WHERE `email` = ?
             LIMIT 1"
        );
        $user = null;
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, 's', $email);
            mysqli_stmt_execute($stmt);
            $userQuery = mysqli_stmt_get_result($stmt);
            if ($userQuery && mysqli_num_rows($userQuery) === 1) {
                $user = mysqli_fetch_assoc($userQuery);
            }
            mysqli_stmt_close($stmt);
        }

        if ($user) {
            if ((int) $user['status'] !== 2) {
                $errorMessage = 'This account is inactive.';
            } else {
                $storedPassword = (string) $user['password'];
                $isLegacyPlaintext = !password_get_info($storedPassword)['algo'] && hash_equals($storedPassword, $password);
                $isLegacyMd5 = !password_get_info($storedPassword)['algo']
                    && strlen($storedPassword) === 32
                    && ctype_xdigit($storedPassword)
                    && hash_equals(strtolower($storedPassword), md5($password));
                $passwordMatches = password_verify($password, $storedPassword) || $isLegacyPlaintext || $isLegacyMd5;

                if ($passwordMatches) {
                    if (!password_get_info($storedPassword)['algo']) {
                        $newHash = password_hash($password, PASSWORD_DEFAULT);
                        $uid = (int) $user['id'];
                        $updStmt = mysqli_prepare($conn, "UPDATE `" . $tblPrefix . "users` SET `password`=? WHERE `id`=?");
                        if ($updStmt) {
                            mysqli_stmt_bind_param($updStmt, 'si', $newHash, $uid);
                            mysqli_stmt_execute($updStmt);
                            mysqli_stmt_close($updStmt);
                        }
                        $user['password'] = $newHash;
                    }

                    ps_login_user($user);
                    header('Location: ' . $redirectTarget);
                    exit;
                }
            }
        }

        if ($errorMessage === '') {
            $errorMessage = 'Invalid email or password.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en" class="dark">

<head>
    <?php include_once 'inc/css.php'; ?>
</head>

<body class="min-h-screen bg-slate-950 text-white">
    <main class="relative flex min-h-screen items-center justify-center overflow-hidden px-4 py-12">
        <div
            class="absolute inset-0 bg-[radial-gradient(circle_at_top,_rgba(59,130,246,0.22),_transparent_40%),radial-gradient(circle_at_bottom,_rgba(16,185,129,0.15),_transparent_35%)]">
        </div>
        <div
            class="relative w-full max-w-md overflow-hidden rounded-3xl border border-slate-800 bg-slate-900/90 shadow-2xl shadow-slate-950/60 backdrop-blur">
            <div class="border-b border-slate-800 px-8 py-8">
                <div class="mb-6 flex items-center justify-center">
                    <img src="assets/img/logo.png" alt="MLI Soft" class="h-16 w-auto">
                </div>
                <h1 class="text-3xl font-bold tracking-tight text-white">Sign in</h1>
                <p class="mt-2 text-sm text-slate-400">Use your email and password to access the billing dashboard.</p>
            </div>

            <div class="px-8 py-8">
                <?php if ($errorMessage !== ''): ?>
                    <div class="mb-5 rounded-2xl border border-red-500/30 bg-red-500/10 px-4 py-3 text-sm text-red-200">
                        <?= htmlspecialchars($errorMessage); ?>
                    </div>
                <?php endif; ?>

                <form method="post" class="space-y-5">
                    <input type="hidden" name="redirect" value="<?= htmlspecialchars($redirectTarget); ?>">

                    <div>
                        <label for="email" class="mb-2 block text-sm font-medium text-slate-300">Email</label>
                        <input id="email" name="email" type="email" required autofocus
                            value="<?= htmlspecialchars($email); ?>"
                            class="w-full rounded-2xl border border-slate-700 bg-slate-950 px-4 py-3 text-white outline-none transition focus:border-blue-500 focus:ring-2 focus:ring-blue-500/30"
                            placeholder="you@example.com">
                    </div>

                    <div>
                        <div class="mb-2 flex items-center justify-between">
                            <label for="password" class="block text-sm font-medium text-slate-300">Password</label>
                            <a href="forgot-password.php"
                                class="text-xs font-medium text-blue-400 hover:text-blue-300 transition">Forgot password?</a>
                        </div>
                        <input id="password" name="password" type="password" required
                            class="w-full rounded-2xl border border-slate-700 bg-slate-950 px-4 py-3 text-white outline-none transition focus:border-blue-500 focus:ring-2 focus:ring-blue-500/30"
                            placeholder="Enter your password">
                    </div>

                    <button type="submit"
                        class="inline-flex w-full items-center justify-center rounded-2xl bg-blue-600 px-4 py-3 text-sm font-semibold text-white transition hover:bg-blue-500">
                        Login
                    </button>
                </form>
            </div>
        </div>
    </main>
    <?php include_once 'inc/js.php'; ?>
</body>

</html>
