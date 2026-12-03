<?php
require_once 'inc/config.php';

if (ps_is_authenticated()) {
    header('Location: index.php');
    exit;
}

ps_ensure_password_reset_schema($conn, $tblPrefix);

if (empty($_SESSION['reset_csrf'])) {
    $_SESSION['reset_csrf'] = bin2hex(random_bytes(16));
}
$csrfToken = $_SESSION['reset_csrf'];

$rawToken = trim((string) ($_GET['token'] ?? $_POST['token'] ?? ''));
$isTokenShapeValid = ($rawToken !== '' && strlen($rawToken) === 64 && ctype_xdigit($rawToken));

$resetRecord = null;
if ($isTokenShapeValid) {
    $tokenHash = hash('sha256', $rawToken);
    $nowSql = date('Y-m-d H:i:s');
    $stmt = mysqli_prepare(
        $conn,
        "SELECT pr.id AS reset_id, pr.user_id, u.email, u.name
         FROM `" . $tblPrefix . "password_resets` pr
         INNER JOIN `" . $tblPrefix . "users` u ON u.id = pr.user_id
         WHERE pr.token_hash = ?
           AND pr.used_at IS NULL
           AND pr.expires_at > ?
           AND u.status = 2
         LIMIT 1"
    );
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, 'ss', $tokenHash, $nowSql);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        $resetRecord = $res ? mysqli_fetch_assoc($res) : null;
        mysqli_stmt_close($stmt);
    }
}

$statusType = '';
$statusMessage = '';
$resetComplete = false;

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $postedCsrf = (string) ($_POST['csrf_token'] ?? '');
    $newPassword = (string) ($_POST['new_password'] ?? '');
    $confirmPassword = (string) ($_POST['confirm_password'] ?? '');

    if (!hash_equals($csrfToken, $postedCsrf)) {
        $statusType = 'error';
        $statusMessage = 'Invalid request token. Please reload the reset link.';
    } elseif (!$resetRecord) {
        $statusType = 'error';
        $statusMessage = 'This password reset link is invalid or has expired.';
    } elseif (strlen($newPassword) < 8) {
        $statusType = 'error';
        $statusMessage = 'New password must be at least 8 characters long.';
    } elseif ($newPassword !== $confirmPassword) {
        $statusType = 'error';
        $statusMessage = 'New password and confirm password do not match.';
    } else {
        $newHash = password_hash($newPassword, PASSWORD_DEFAULT);
        $usedAt = date('Y-m-d H:i:s');
        $uid = (int) $resetRecord['user_id'];
        $rid = (int) $resetRecord['reset_id'];

        mysqli_begin_transaction($conn);
        try {
            $uStmt = mysqli_prepare($conn, "UPDATE `" . $tblPrefix . "users` SET `password` = ? WHERE `id` = ?");
            mysqli_stmt_bind_param($uStmt, 'si', $newHash, $uid);
            if (!mysqli_stmt_execute($uStmt)) {
                throw new RuntimeException('Failed updating password.');
            }
            mysqli_stmt_close($uStmt);

            $rStmt = mysqli_prepare($conn, "UPDATE `" . $tblPrefix . "password_resets` SET `used_at` = ? WHERE `id` = ?");
            mysqli_stmt_bind_param($rStmt, 'si', $usedAt, $rid);
            if (!mysqli_stmt_execute($rStmt)) {
                throw new RuntimeException('Failed closing reset token.');
            }
            mysqli_stmt_close($rStmt);

            mysqli_commit($conn);
            $resetComplete = true;
            $statusType = 'success';
            $statusMessage = 'Your password has been updated successfully. You can now sign in.';
        } catch (Throwable $e) {
            mysqli_rollback($conn);
            error_log('Password reset failed: ' . $e->getMessage());
            $statusType = 'error';
            $statusMessage = 'Unable to update password right now. Please try again.';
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
                <h1 class="text-2xl font-bold tracking-tight text-white">Set new password</h1>
                <p class="mt-2 text-sm text-slate-400">
                    <?= $resetRecord ? 'Resetting password for ' . htmlspecialchars($resetRecord['email'], ENT_QUOTES, 'UTF-8') : 'Verify your recovery link below.'; ?>
                </p>
            </div>

            <div class="px-8 py-8">
                <?php if ($statusMessage !== ''): ?>
                    <div
                        class="mb-5 rounded-2xl border px-4 py-3 text-sm <?= $statusType === 'success' ? 'border-emerald-500/30 bg-emerald-500/10 text-emerald-200' : 'border-red-500/30 bg-red-500/10 text-red-200'; ?>">
                        <?= htmlspecialchars($statusMessage, ENT_QUOTES, 'UTF-8'); ?>
                    </div>
                <?php endif; ?>

                <?php if ($resetComplete): ?>
                    <a href="login.php"
                        class="inline-flex w-full items-center justify-center rounded-2xl bg-blue-600 px-4 py-3 text-sm font-semibold text-white transition hover:bg-blue-500">
                        Go to Sign in
                    </a>
                <?php elseif (!$resetRecord): ?>
                    <div class="mb-5 rounded-2xl border border-red-500/30 bg-red-500/10 px-4 py-3 text-sm text-red-200">
                        This password reset link is invalid or has expired.
                    </div>
                    <a href="forgot-password.php"
                        class="inline-flex w-full items-center justify-center rounded-2xl bg-blue-600 px-4 py-3 text-sm font-semibold text-white transition hover:bg-blue-500">
                        Request a New Link
                    </a>
                <?php else: ?>
                    <form method="post" class="space-y-5">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8'); ?>">
                        <input type="hidden" name="token" value="<?= htmlspecialchars($rawToken, ENT_QUOTES, 'UTF-8'); ?>">

                        <div>
                            <label for="new_password" class="mb-2 block text-sm font-medium text-slate-300">New Password</label>
                            <input id="new_password" name="new_password" type="password" required minlength="8" autofocus
                                class="w-full rounded-2xl border border-slate-700 bg-slate-950 px-4 py-3 text-white outline-none transition focus:border-blue-500 focus:ring-2 focus:ring-blue-500/30"
                                placeholder="At least 8 characters">
                        </div>

                        <div>
                            <label for="confirm_password" class="mb-2 block text-sm font-medium text-slate-300">Confirm New Password</label>
                            <input id="confirm_password" name="confirm_password" type="password" required minlength="8"
                                class="w-full rounded-2xl border border-slate-700 bg-slate-950 px-4 py-3 text-white outline-none transition focus:border-blue-500 focus:ring-2 focus:ring-blue-500/30"
                                placeholder="Re-enter new password">
                        </div>

                        <button type="submit"
                            class="inline-flex w-full items-center justify-center rounded-2xl bg-blue-600 px-4 py-3 text-sm font-semibold text-white transition hover:bg-blue-500">
                            Update Password
                        </button>
                    </form>
                <?php endif; ?>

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
