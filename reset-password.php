<?php
session_start();
require_once __DIR__ . '/config/db.php';

// This page only makes sense right after verify-email.php confirmed
// a real account — if that never happened, send them back to start
if (empty($_SESSION['reset_user_id'])) {
  header('Location: forgot-password.php');
  exit;
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Reset Password — Western Mobile</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link
    href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,400;12..96,500;12..96,600;12..96,700;12..96,800&family=Inter:wght@400;500;600;700&family=IBM+Plex+Mono:wght@400;500;600&display=swap"
    rel="stylesheet">
  <script>
    tailwind.config = {
      theme: {
        extend: {
          colors: { glacial: '#EBF1ED', tropical: '#B9CABE', wethersfield: '#81938A', siberian: '#50605A', carbon: '#2D2E2B', ink: '#121212' },
          fontFamily: { display: ['"Bricolage Grotesque"', 'sans-serif'], body: ['Inter', 'sans-serif'], mono: ['"IBM Plex Mono"', 'monospace'] }
        }
      }
    }
  </script>
  <style>
    body {
      font-family: 'Inter', sans-serif;
      background: #EBF1ED;
    }

    .font-display {
      font-family: 'Bricolage Grotesque', sans-serif;
    }

    .btn-primary {
      transition: background .3s ease, transform .2s ease;
    }

    .btn-primary:hover {
      background: #3f4c47;
      transform: translateY(-1px);
    }

    ::selection {
      background: #B9CABE;
      color: #121212;
    }

    input:focus {
      outline: none;
      border-color: #50605A;
    }
  </style>
</head>

<body class="text-carbon">

  <div class="min-h-screen flex items-center justify-center p-6">
    <div class="w-full max-w-sm">
      <a href="index.php" class="font-display font-bold text-2xl text-ink tracking-tight block mb-10 text-center">
        Western<span class="text-siberian">Mobile</span>
      </a>

      <div class="bg-white border border-tropical/50 rounded-2xl p-8">
        <p class="font-display font-semibold text-xl text-ink mb-2">Set a new password</p>
        <p class="text-sm text-wethersfield mb-7">
          Hi <?= htmlspecialchars($_SESSION['reset_user_name']) ?> — choose a new password for your account.
        </p>

        <?php if (!empty($_SESSION['reset_error'])): ?>
          <div class="bg-carbon/5 border border-carbon/20 text-carbon text-sm rounded-xl px-4 py-3 mb-5">
            <?= htmlspecialchars($_SESSION['reset_error']) ?>
            <?php unset($_SESSION['reset_error']); ?>
          </div>
        <?php endif; ?>

        <form action="api/auth/reset-password.php" method="POST" class="space-y-5">
          <div>
            <label class="text-xs font-mono uppercase tracking-widest text-wethersfield mb-2 block">New Password</label>
            <input type="password" name="new_password" required placeholder="Minimum 8 characters"
              class="w-full border border-tropical rounded-xl px-4 py-3 text-sm">
          </div>
          <div>
            <label class="text-xs font-mono uppercase tracking-widest text-wethersfield mb-2 block">Confirm New
              Password</label>
            <input type="password" name="confirm_password" required placeholder="Re-enter password"
              class="w-full border border-tropical rounded-xl px-4 py-3 text-sm">
          </div>
          <button type="submit"
            class="btn-primary w-full bg-siberian text-glacial py-3.5 rounded-full font-semibold text-sm">Reset
            Password</button>
        </form>

        <p class="text-center text-sm text-wethersfield mt-6">
          <a href="login.php" class="text-siberian font-semibold hover:underline">← Back to Sign In</a>
        </p>
      </div>
    </div>
  </div>

</body>

</html>