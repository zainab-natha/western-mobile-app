<?php session_start(); ?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Sign In — Western Mobile</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link
    href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,400;12..96,500;12..96,600;12..96,700;12..96,800&family=Inter:wght@400;500;600;700&family=IBM+Plex+Mono:wght@400;500;600&display=swap"
    rel="stylesheet">
  <script>
    tailwind.config = {
      theme: {
        extend: {
          colors: {
            glacial: '#EBF1ED', tropical: '#B9CABE', wethersfield: '#81938A',
            siberian: '#50605A', carbon: '#2D2E2B', ink: '#121212',
          },
          fontFamily: {
            display: ['"Bricolage Grotesque"', 'sans-serif'],
            body: ['Inter', 'sans-serif'],
            mono: ['"IBM Plex Mono"', 'monospace'],
          }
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

    input {
      transition: border-color .2s ease;
    }

    .tab-btn {
      transition: color .3s ease;
      position: relative;
    }

    .tab-btn.active {
      color: #121212;
    }

    .tab-underline {
      position: absolute;
      bottom: 0;
      height: 2px;
      background: #50605A;
      transition: transform .35s ease, width .35s ease;
    }

    .form-panel {
      transition: opacity .3s ease, transform .3s ease;
    }

    .form-panel.hidden-form {
      display: none;
      opacity: 0;
    }

    @keyframes float-slow {

      0%,
      100% {
        transform: translateY(0);
      }

      50% {
        transform: translateY(-14px);
      }
    }

    .float-slow {
      animation: float-slow 7s ease-in-out infinite;
    }
  </style>
</head>

<body class="text-carbon">

  <div class="min-h-screen grid lg:grid-cols-2">

    <!-- ============ LEFT: IMAGE PANEL ============ -->
    <div class="hidden lg:block relative bg-ink overflow-hidden">
      <img src="https://i.pinimg.com/736x/81/01/d1/8101d1cb079f5e09e94ad5aa3ab3b352.jpg"
        class="absolute inset-0 w-full h-full object-cover opacity-70" alt="Smartphone shopping">
      <div class="absolute inset-0 bg-gradient-to-t from-ink via-ink/60 to-ink/20"></div>

      <div class="relative z-10 h-full flex flex-col justify-between p-12">
        <a href="index.php" class="font-display font-bold text-2xl text-glacial tracking-tight">
          Western<span class="text-tropical">Mobile</span>
        </a>

        <div class="max-w-sm">
          <p class="font-mono text-xs tracking-[0.25em] text-tropical uppercase mb-4">Eravur · Sri Lanka</p>
          <h2 class="font-display text-4xl font-bold text-glacial leading-tight">
            Your shop, <br>now in your pocket.
          </h2>
          <p class="text-wethersfield text-sm mt-4 leading-relaxed">
            Sign in to track orders, save your favourite models, and check out faster next time.
          </p>

          <div class="flex gap-3 mt-8">
            <div
              class="float-slow bg-carbon/80 backdrop-blur border border-wethersfield/30 rounded-xl px-4 py-3 font-mono text-xs">
              <p class="text-tropical">ORDERS</p>
              <p class="text-glacial font-semibold mt-0.5">Tracked live</p>
            </div>
            <div
              class="float-slow bg-carbon/80 backdrop-blur border border-wethersfield/30 rounded-xl px-4 py-3 font-mono text-xs"
              style="animation-delay: 1.2s;">
              <p class="text-tropical">STOCK</p>
              <p class="text-glacial font-semibold mt-0.5">Always real</p>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- ============ RIGHT: FORM PANEL ============ -->
    <div class="flex items-center justify-center p-6 sm:p-12">
      <div class="w-full max-w-sm">

        <!-- Mobile-only logo -->
        <a href="index.php"
          class="lg:hidden font-display font-bold text-2xl text-ink tracking-tight block mb-10 text-center">
          Western<span class="text-siberian">Mobile</span>
        </a>

        <!-- Tabs -->
        <div class="relative flex gap-8 border-b border-tropical/50 mb-9">
          <button id="tabLogin" onclick="switchTab('login')"
            class="tab-btn active font-display font-semibold text-lg text-wethersfield pb-4">Sign In</button>
          <button id="tabRegister" onclick="switchTab('register')"
            class="tab-btn font-display font-semibold text-lg text-wethersfield pb-4">Create Account</button>
          <div id="underline" class="tab-underline w-[52px]" style="transform: translateX(0px);"></div>
        </div>

        <!-- ============ LOGIN FORM ============ -->
        <form id="loginForm" class="form-panel space-y-5" action="api/auth/login_handler.php" method="POST">
          
          <?php if (!empty($_SESSION['register_success'])): ?>
            <div class="bg-siberian/10 border border-siberian/30 text-siberian text-sm rounded-xl px-4 py-3">
              <?= htmlspecialchars($_SESSION['register_success']) ?>
              <?php unset($_SESSION['register_success']); ?>
            </div>
          <?php endif; ?>
          
          <?php if (!empty($_SESSION['login_success'])): ?>
            <div class="bg-siberian/10 border border-siberian/30 text-siberian text-sm rounded-xl px-4 py-3">
              <?= htmlspecialchars($_SESSION['login_success']) ?>
              <?php unset($_SESSION['login_success']); ?>
            </div>
          <?php endif; ?>
          
          <?php if (!empty($_SESSION['login_error'])): ?>
            <div class="bg-carbon/5 border border-carbon/20 text-carbon text-sm rounded-xl px-4 py-3">
              <?= htmlspecialchars($_SESSION['login_error']) ?>
              <?php unset($_SESSION['login_error']); ?>
            </div>
          <?php endif; ?>
          
          <div>
            <label class="text-xs font-mono uppercase tracking-widest text-wethersfield mb-2 block">Email or
              Phone</label>
            <input type="text" name="identifier" required placeholder="you@example.com"
              class="w-full border border-tropical rounded-xl px-4 py-3 text-sm">
          </div>
          <div>
            <div class="flex justify-between items-center mb-2">
              <label class="text-xs font-mono uppercase tracking-widest text-wethersfield block">Password</label>
              <a href="forgot-password.php" class="text-xs text-siberian hover:underline">Forgot?</a>
            </div>
            <input type="password" name="password" required placeholder="••••••••"
              class="w-full border border-tropical rounded-xl px-4 py-3 text-sm">
          </div>
          <label class="flex items-center gap-2.5 text-sm">
            <input type="checkbox" name="remember" class="accent-siberian"> Keep me signed in
          </label>
          <button type="submit"
            class="btn-primary w-full bg-siberian text-glacial py-3.5 rounded-full font-semibold text-sm">Sign
            In</button>

          <p class="text-center text-sm text-wethersfield">
            New to Western Mobile? <button type="button" onclick="switchTab('register')"
              class="text-siberian font-semibold hover:underline">Create an account</button>
          </p>
        </form>

        <!-- ============ REGISTER FORM ============ -->
        <form id="registerForm" class="form-panel hidden-form space-y-5" action="api/auth/register.php" method="POST">
          <?php if (!empty($_SESSION['register_error'])): ?>
            <div class="bg-carbon/5 border border-carbon/20 text-carbon text-sm rounded-xl px-4 py-3">
              <?= htmlspecialchars($_SESSION['register_error']) ?>
              <?php unset($_SESSION['register_error']); ?>
            </div>
          <?php endif; ?>
          <div class="grid grid-cols-2 gap-4">
            <div>
              <label class="text-xs font-mono uppercase tracking-widest text-wethersfield mb-2 block">Full Name</label>
              <input type="text" name="name" required placeholder="Your name"
                class="w-full border border-tropical rounded-xl px-4 py-3 text-sm">
            </div>
            <div>
              <label class="text-xs font-mono uppercase tracking-widest text-wethersfield mb-2 block">Phone</label>
              <input type="tel" name="phone" required placeholder="07X XXX XXXX"
                class="w-full border border-tropical rounded-xl px-4 py-3 text-sm">
            </div>
          </div>
          <div>
            <label class="text-xs font-mono uppercase tracking-widest text-wethersfield mb-2 block">Email
              Address</label>
            <input type="email" name="email" required placeholder="you@example.com"
              class="w-full border border-tropical rounded-xl px-4 py-3 text-sm">
          </div>
          <div>
            <label class="text-xs font-mono uppercase tracking-widest text-wethersfield mb-2 block">Password</label>
            <input type="password" name="password" required placeholder="Minimum 8 characters"
              class="w-full border border-tropical rounded-xl px-4 py-3 text-sm">
          </div>
          <div>
            <label class="text-xs font-mono uppercase tracking-widest text-wethersfield mb-2 block">Confirm
              Password</label>
            <input type="password" name="confirm_password" required placeholder="Re-enter password"
              class="w-full border border-tropical rounded-xl px-4 py-3 text-sm">
          </div>
          <label class="flex items-start gap-2.5 text-xs text-wethersfield leading-relaxed">
            <input type="checkbox" required class="accent-siberian mt-0.5"> I agree to the Terms of Service and Privacy
            Policy
          </label>
          <button type="submit"
            class="btn-primary w-full bg-siberian text-glacial py-3.5 rounded-full font-semibold text-sm">Create
            Account</button>

          <p class="text-center text-sm text-wethersfield">
            Already have an account? <button type="button" onclick="switchTab('login')"
              class="text-siberian font-semibold hover:underline">Sign in</button>
          </p>
        </form>

        <p class="text-center text-xs text-wethersfield font-mono mt-8">
          <a href="index.php" class="hover:text-siberian">← Back to homepage</a>
        </p>
      </div>
    </div>
  </div>

  <script>
    function switchTab(tab) {
      const isLogin = tab === 'login';
      document.getElementById('loginForm').classList.toggle('hidden-form', !isLogin);
      document.getElementById('registerForm').classList.toggle('hidden-form', isLogin);
      document.getElementById('tabLogin').classList.toggle('active', isLogin);
      document.getElementById('tabRegister').classList.toggle('active', !isLogin);
      document.getElementById('underline').style.transform = isLogin ? 'translateX(0px)' : 'translateX(115px)';
      document.getElementById('underline').style.width = isLogin ? '52px' : '135px';
      document.title = isLogin ? 'Sign In — Western Mobile' : 'Create Account — Western Mobile';
    }

    <?php if (!empty($_SESSION['register_error'])): ?>
      switchTab('register');
    <?php endif; ?>
  </script>

</body>

</html>