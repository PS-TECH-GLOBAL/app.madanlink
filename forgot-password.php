<?php
require_once 'inc/config.php';
require_once 'inc/mailer-functions.php';

if (ps_is_authenticated()) {
    header('Location: index.php');
    exit;
}

ps_ensure_password_reset_schema($conn, $tblPrefix);

if (empty($_SESSION['forgot_csrf'])) {
    $_SESSION['forgot_csrf'] = bin2hex(random_bytes(16));
}
$csrfToken = $_SESSION['forgot_csrf'];

$statusType = '';
$statusMessage = '';
$email = '';

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $postedCsrf = (string) ($_POST['csrf_token'] ?? '');
    $email = strtolower(trim((string) ($_POST['email'] ?? '')));

    if (!hash_equals($csrfToken, $postedCsrf)) {
        $statusType = 'error';
        $statusMessage = 'Invalid request token. Please refresh the page and try again.';
    } elseif ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $statusType = 'error';
        $statusMessage = 'Please enter a valid email address.';
    } else {
        $stmt = mysqli_prepare(
            $conn,
            "SELECT `id`, `name`, `email`, `status` FROM `" . $tblPrefix . "users` WHERE `email` = ? LIMIT 1"
        );
        $user = null;
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, 's', $email);
            mysqli_stmt_execute($stmt);
            $res = mysqli_stmt_get_result($stmt);
            $user = $res ? mysqli_fetch_assoc($res) : null;
            mysqli_stmt_close($stmt);
        }

        $sendFailed = false;
        if ($user && (int) $user['status'] === 2) {
            $uid = (int) $user['id'];
            $rawToken = bin2hex(random_bytes(32));
            $tokenHash = hash('sha256', $rawToken);
            $expiresAt = date('Y-m-d H:i:s', time() + 3600);
            $createdAt = date('Y-m-d H:i:s');

            // Invalidate previous unused reset tokens for this account
            $delStmt = mysqli_prepare(
                $conn,
                "UPDATE `" . $tblPrefix . "password_resets` SET `used_at` = ? WHERE `user_id` = ? AND `used_at` IS NULL"
            );
            if ($delStmt) {
                mysqli_stmt_bind_param($delStmt, 'si', $createdAt, $uid);
                mysqli_stmt_execute($delStmt);
                mysqli_stmt_close($delStmt);
            }

            $insStmt = mysqli_prepare(
                $conn,
                "INSERT INTO `" . $tblPrefix . "password_resets` (`user_id`, `token_hash`, `expires_at`, `created_at`) VALUES (?, ?, ?, ?)"
            );
            if ($insStmt) {
                mysqli_stmt_bind_param($insStmt, 'isss', $uid, $tokenHash, $expiresAt, $createdAt);
                mysqli_stmt_execute($insStmt);
                mysqli_stmt_close($insStmt);
            }

            $resetUrl = rtrim(SITE_URL, '/') . '/reset-password.php?token=' . urlencode($rawToken);
            $mailResult = ps_send_password_reset_email($user['email'], $user['name'], $resetUrl);
            if (!$mailResult['success']) {
                $sendFailed = true;
            }
        }

        if ($sendFailed) {
            $statusType = 'error';
            $statusMessage = 'Could not connect to the mail server to deliver the reset email. Please check server SMTP connectivity or use the phpMyAdmin recovery method.';
        } else {
            $statusType = 'success';
            $statusMessage = 'If an active account exists for that email address, a password recovery link has been sent.';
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
                <h1 class="text-2xl font-bold tracking-tight text-white">Recover password</h1>
                <p class="mt-2 text-sm text-slate-400">Enter your account email and we will send a password reset link.</p>
            </div>

            <div class="px-8 py-8">
                <?php if ($statusMessage !== ''): ?>
                    <div
                        class="mb-5 rounded-2xl border px-4 py-3 text-sm <?= $statusType === 'success' ? 'border-emerald-500/30 bg-emerald-500/10 text-emerald-200' : 'border-red-500/30 bg-red-500/10 text-red-200'; ?>">
                        <?= htmlspecialchars($statusMessage, ENT_QUOTES, 'UTF-8'); ?>
                    </div>
                <?php endif; ?>

                <form method="post" class="space-y-5">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8'); ?>">

                    <div>
                        <label for="email" class="mb-2 block text-sm font-medium text-slate-300">Email</label>
                        <input id="email" name="email" type="email" required autofocus
                            value="<?= htmlspecialchars($email, ENT_QUOTES, 'UTF-8'); ?>"
                            class="w-full rounded-2xl border border-slate-700 bg-slate-950 px-4 py-3 text-white outline-none transition focus:border-blue-500 focus:ring-2 focus:ring-blue-500/30"
                            placeholder="you@example.com">
                    </div>

                    <button type="submit"
                        class="inline-flex w-full items-center justify-center rounded-2xl bg-blue-600 px-4 py-3 text-sm font-semibold text-white transition hover:bg-blue-500">
                        Send Recovery Email
                    </button>
                </form>

                <div class="mt-6 text-center">
                    <a href="login.php" class="text-sm font-medium text-slate-400 hover:text-white transition">
                        &larr; Back to Sign in
                    </a>
                </div>
            </div>
        </div>
    </main>
    <?php include_once 'inc/js.php'; ?>
</body>

</html>
