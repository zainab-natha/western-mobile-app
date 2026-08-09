<?php
session_start();
$redirectPrefix = '../';
require_once __DIR__ . '/../includes/admin-guard.php';
require_once __DIR__ . '/../config/db.php';

/**
 * ============================================================
 * ADMIN CATALOG PAGE — admin/catalog.php
 * Lets the shop owner add, edit, and delete brands and categories.
 * ============================================================
 */

$brands = $pdo->query("
    SELECT b.id, b.name, COUNT(p.id) AS product_count
    FROM brands b LEFT JOIN products p ON p.brand_id = b.id
    GROUP BY b.id, b.name ORDER BY b.name
")->fetchAll();

// Fetch categories with their icons
$categories = $pdo->query("
    SELECT c.id, c.name, c.slug, c.icon, COUNT(p.id) AS product_count
    FROM categories c LEFT JOIN products p ON p.category_id = c.id
    GROUP BY c.id, c.name, c.slug, c.icon ORDER BY c.name
")->fetchAll();

// ---- Predefined mobile-related icons (SVG paths) ----
$availableIcons = [
    'mobile' => '<path stroke-linecap="round" stroke-linejoin="round" d="M10.5 1.5H8.25A2.25 2.25 0 006 3.75v16.5a2.25 2.25 0 002.25 2.25h7.5A2.25 2.25 0 0018 20.25V3.75a2.25 2.25 0 00-2.25-2.25H13.5m-3 0V3h3V1.5m-3 0h3m-3 18.75h3"/>',
    'smartphone' => '<path stroke-linecap="round" stroke-linejoin="round" d="M10.5 1.5H8.25A2.25 2.25 0 006 3.75v16.5a2.25 2.25 0 002.25 2.25h7.5A2.25 2.25 0 0018 20.25V3.75a2.25 2.25 0 00-2.25-2.25H13.5m-3 0V3h3V1.5m-3 0h3m-3 18.75h3"/>',
    'tablet' => '<path stroke-linecap="round" stroke-linejoin="round" d="M9.75 3.75h4.5a.75.75 0 01.75.75v15a.75.75 0 01-.75.75h-4.5a.75.75 0 01-.75-.75v-15a.75.75 0 01.75-.75zM12 18.75h.008v.008H12v-.008z"/>',
    'laptop' => '<path stroke-linecap="round" stroke-linejoin="round" d="M9 17.25v1.007a3 3 0 01-.879 2.122L7.5 21h9l-.621-.621A3 3 0 0115 18.257V17.25m6-12V15a2.25 2.25 0 01-2.25 2.25H5.25A2.25 2.25 0 013 15V5.25m18 0A2.25 2.25 0 0018.75 3H5.25A2.25 2.25 0 003 5.25m18 0V12a2.25 2.25 0 01-2.25 2.25H5.25A2.25 2.25 0 013 12V5.25"/>',
    'headphones' => '<path stroke-linecap="round" stroke-linejoin="round" d="M19.114 5.636a9 9 0 010 12.728M16.463 8.288a5.25 5.25 0 010 7.424M6.75 8.25l4.72-4.72a.75.75 0 011.28.53v15.88a.75.75 0 01-1.28.53l-4.72-4.72H4.51c-.88 0-1.704-.507-1.938-1.354A9.01 9.01 0 012.25 12c0-.83.112-1.633.322-2.396C2.806 8.756 3.63 8.25 4.51 8.25H6.75z"/>',
    'earbuds' => '<path stroke-linecap="round" stroke-linejoin="round" d="M19.114 5.636a9 9 0 010 12.728M16.463 8.288a5.25 5.25 0 010 7.424M6.75 8.25l4.72-4.72a.75.75 0 011.28.53v15.88a.75.75 0 01-1.28.53l-4.72-4.72H4.51c-.88 0-1.704-.507-1.938-1.354A9.01 9.01 0 012.25 12c0-.83.112-1.633.322-2.396C2.806 8.756 3.63 8.25 4.51 8.25H6.75z"/>',
    'watch' => '<path stroke-linecap="round" stroke-linejoin="round" d="M12 6.75a.75.75 0 01.75.75v3.75a.75.75 0 01-.75.75h-3.75a.75.75 0 010-1.5h3V7.5a.75.75 0 01.75-.75zM12 9.75h3.75a.75.75 0 010 1.5H12v3.75a.75.75 0 01-1.5 0V12H6.75a.75.75 0 010-1.5h3.75V6.75a.75.75 0 011.5 0v3z"/>',
    'charger' => '<path stroke-linecap="round" stroke-linejoin="round" d="M3.75 13.5l10.5-11.25L12 10.5h8.25L9.75 21.75 12 13.5H3.75z"/>',
    'accessory' => '<path stroke-linecap="round" stroke-linejoin="round" d="M9 9V4.5M9 9H4.5M9 9L3.75 3.75M15 9h4.5M15 9V4.5M15 9l5.25-5.25M9 15v4.5M9 15H4.5M9 15l-5.25 5.25M15 15h4.5M15 15v4.5m0-4.5l5.25 5.25"/>',
    'camera' => '<path stroke-linecap="round" stroke-linejoin="round" d="M6.827 6.175A2.31 2.31 0 015.186 7.23c-.38.054-.757.112-1.134.175C2.999 7.58 2.25 8.507 2.25 9.574V18a2.25 2.25 0 002.25 2.25h15A2.25 2.25 0 0021.75 18V9.574c0-1.067-.75-1.994-1.802-2.169a47.865 47.865 0 00-1.134-.175 2.31 2.31 0 01-1.64-1.055l-.822-1.316a2.192 2.192 0 00-1.736-1.039 48.774 48.774 0 00-5.232 0 2.192 2.192 0 00-1.736 1.039l-.821 1.316z"/>',
    'speaker' => '<path stroke-linecap="round" stroke-linejoin="round" d="M19.114 5.636a9 9 0 010 12.728M16.463 8.288a5.25 5.25 0 010 7.424M6.75 8.25l4.72-4.72a.75.75 0 011.28.53v15.88a.75.75 0 01-1.28.53l-4.72-4.72H4.51c-.88 0-1.704-.507-1.938-1.354A9.01 9.01 0 012.25 12c0-.83.112-1.633.322-2.396C2.806 8.756 3.63 8.25 4.51 8.25H6.75z"/>',
    'gamepad' => '<path stroke-linecap="round" stroke-linejoin="round" d="M9.53 16.122a3 3 0 00-5.78 1.128 2.25 2.25 0 01-2.4 2.245 4.5 4.5 0 008.4-2.245c0-.399-.078-.78-.22-1.128zm0 0a15.998 15.998 0 003.388-1.62m-5.043-.025a15.994 15.994 0 011.622-3.395m3.42 3.42a15.995 15.995 0 004.764-4.648l3.876-5.814a1.151 1.151 0 00-1.597-1.597L14.146 6.32a15.996 15.996 0 00-4.649 4.763m3.42 3.42a6.776 6.776 0 00-3.42-3.42"/>',
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Brands &amp; Categories — Western Mobile Admin</title>
<script src="https://cdn.tailwindcss.com"></script>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,400;12..96,500;12..96,600;12..96,700;12..96,800&family=Inter:wght@400;500;600;700&family=IBM+Plex+Mono:wght@400;500;600&display=swap" rel="stylesheet">
<script>
  tailwind.config = { theme: { extend: {
    colors: { glacial:'#EBF1ED', tropical:'#B9CABE', wethersfield:'#81938A', siberian:'#50605A', carbon:'#2D2E2B', ink:'#121212' },
    fontFamily: { display:['"Bricolage Grotesque"','sans-serif'], body:['Inter','sans-serif'], mono:['"IBM Plex Mono"','monospace'] }
  }}}
</script>
<style>
  body { font-family: 'Inter', sans-serif; background:#EBF1ED; }
  .font-display { font-family: 'Bricolage Grotesque', sans-serif; }
  .sidebar-link { transition: background .2s ease, color .2s ease; }
  .sidebar-link:hover { background: rgba(235,241,237,0.06); }
  .sidebar-link.active { background: #50605A; color: #EBF1ED; }
  .btn-primary { transition: background .3s ease, transform .2s ease; }
  .btn-primary:hover { background: #3f4c47; transform: translateY(-1px); }
  #mobileSidebar { transition: transform .3s ease; }
  input:focus { outline: none; border-color: #50605A; }
  tbody tr:hover { background: #EBF1ED; }
  
  #editModal { transition: opacity .25s ease; }
  #editModal .modal-panel { transition: transform .3s ease; }
  .icon-option { transition: border-color .2s ease, transform .2s ease; }
  .icon-option:hover { transform: scale(1.05); }
  .icon-option.active { border-color: #50605A; background: #EBF1ED; }
</style>
</head>
<body class="text-carbon bg-glacial">

<div class="flex min-h-screen">
  
  <?php require_once __DIR__ . '/includes/sidebar.php'; ?>

  <!-- ============ MAIN ============ -->
  <div class="flex-1 min-w-0">
    <header class="bg-white border-b border-tropical/40 h-20 flex items-center justify-between px-6 lg:px-10 sticky top-0 z-40">
      <div class="flex items-center gap-4">
        <button onclick="document.getElementById('mobileSidebar').classList.remove('-translate-x-full')" class="lg:hidden">
          <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5M3.75 17.25h16.5"/></svg>
        </button>
        <div>
          <h1 class="font-display font-bold text-xl text-ink">Brands &amp; Categories</h1>
          <p class="text-xs text-wethersfield font-mono hidden sm:block">These populate the dropdowns when adding a product</p>
        </div>
      </div>
      <a href="products.php" class="text-sm font-semibold text-siberian hover:underline">← Back to Products</a>
    </header>

    <div class="p-6 lg:p-10">

      <?php if (!empty($_SESSION['admin_message'])): ?>
        <div class="bg-siberian/10 border border-siberian/30 text-siberian text-sm rounded-xl px-5 py-4 mb-6">
          <?= htmlspecialchars($_SESSION['admin_message']) ?>
          <?php unset($_SESSION['admin_message']); ?>
        </div>
      <?php endif; ?>
      <?php if (!empty($_SESSION['admin_error'])): ?>
        <div class="bg-carbon/5 border border-carbon/20 text-carbon text-sm rounded-xl px-5 py-4 mb-6">
          <?= htmlspecialchars($_SESSION['admin_error']) ?>
          <?php unset($_SESSION['admin_error']); ?>
        </div>
      <?php endif; ?>

      <div class="grid lg:grid-cols-2 gap-6">

        <!-- ============ CATEGORIES ============ -->
        <div class="bg-white border border-tropical/50 rounded-2xl overflow-hidden">
          <div class="p-6 border-b border-tropical/40">
            <p class="font-display font-semibold text-lg text-ink mb-4">Categories</p>
            <form action="../api/admin/categories/save.php" method="POST" class="flex gap-2">
              <input type="text" name="name" required placeholder="e.g. Smart Watches" class="flex-1 border border-tropical rounded-full px-4 py-2.5 text-sm">
              <button type="submit" class="btn-primary bg-siberian text-glacial px-5 rounded-full text-sm font-semibold shrink-0">Add</button>
            </form>
          </div>
          <table class="w-full text-sm">
            <tbody class="divide-y divide-tropical/30">
              <?php if (empty($categories)): ?>
                <tr><td class="px-6 py-6 text-center text-wethersfield">No categories yet.</td></tr>
              <?php endif; ?>
              <?php foreach ($categories as $cat): ?>
                <tr>
                  <td class="px-6 py-3.5 font-medium text-ink"><?= htmlspecialchars($cat['name']) ?></td>
                  <td class="px-6 py-3.5 text-wethersfield font-mono text-xs">
                    <?php if ($cat['icon']): ?>
                      <span class="inline-block w-5 h-5"><?= $availableIcons[$cat['icon']] ?? '📱' ?></span>
                    <?php endif; ?>
                    <?= $cat['product_count'] ?> product<?= $cat['product_count'] == 1 ? '' : 's' ?>
                  </td>
                  <td class="px-6 py-3.5 text-right">
                    <button onclick="openEditModal('category', <?= $cat['id'] ?>, '<?= htmlspecialchars($cat['name']) ?>', '<?= htmlspecialchars($cat['icon'] ?? '') ?>')" 
                        class="text-wethersfield hover:text-siberian mr-3 text-xs font-mono">
                      Edit
                    </button>
                    <form action="../api/admin/categories/delete.php" method="POST" class="inline" onsubmit="return confirm('Delete this category? Products using it will become uncategorized.');">
                      <input type="hidden" name="category_id" value="<?= $cat['id'] ?>">
                      <button type="submit" class="text-wethersfield hover:text-carbon text-xs font-mono">Delete</button>
                    </form>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>

        <!-- ============ BRANDS ============ -->
        <div class="bg-white border border-tropical/50 rounded-2xl overflow-hidden">
          <div class="p-6 border-b border-tropical/40">
            <p class="font-display font-semibold text-lg text-ink mb-4">Brands</p>
            <form action="../api/admin/brands/save.php" method="POST" class="flex gap-2">
              <input type="text" name="name" required placeholder="e.g. Realme" class="flex-1 border border-tropical rounded-full px-4 py-2.5 text-sm">
              <button type="submit" class="btn-primary bg-siberian text-glacial px-5 rounded-full text-sm font-semibold shrink-0">Add</button>
            </form>
          </div>
          <table class="w-full text-sm">
            <tbody class="divide-y divide-tropical/30">
              <?php if (empty($brands)): ?>
                <tr><td class="px-6 py-6 text-center text-wethersfield">No brands yet.</td></tr>
              <?php endif; ?>
              <?php foreach ($brands as $brand): ?>
                <tr>
                  <td class="px-6 py-3.5 font-medium text-ink"><?= htmlspecialchars($brand['name']) ?></td>
                  <td class="px-6 py-3.5 text-wethersfield font-mono text-xs"><?= $brand['product_count'] ?> product<?= $brand['product_count'] == 1 ? '' : 's' ?></td>
                  <td class="px-6 py-3.5 text-right">
                    <button onclick="openEditModal('brand', <?= $brand['id'] ?>, '<?= htmlspecialchars($brand['name']) ?>')" 
                        class="text-wethersfield hover:text-siberian mr-3 text-xs font-mono">
                      Edit
                    </button>
                    <form action="../api/admin/brands/delete.php" method="POST" class="inline" onsubmit="return confirm('Delete this brand? Products using it will become unbranded.');">
                      <input type="hidden" name="brand_id" value="<?= $brand['id'] ?>">
                      <button type="submit" class="text-wethersfield hover:text-carbon text-xs font-mono">Delete</button>
                    </form>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- ============ EDIT MODAL (with Icon Selection) ============ -->
<div id="editModal" class="fixed inset-0 z-[80] hidden opacity-0">
  <div class="absolute inset-0 bg-ink/60" onclick="closeEditModal()"></div>
  <div class="modal-panel absolute inset-0 flex items-center justify-center p-6 opacity-0 translate-y-4">
    <div class="bg-white rounded-2xl w-full max-w-lg p-7 border border-tropical/50 max-h-[90vh] overflow-y-auto">
      <div class="flex items-center justify-between mb-6">
        <p id="editModalTitle" class="font-display font-semibold text-xl text-ink">Edit Category</p>
        <button type="button" onclick="closeEditModal()" class="text-2xl leading-none text-wethersfield hover:text-carbon">&times;</button>
      </div>
      
      <form id="editForm" method="POST">
        <input type="hidden" name="id" id="edit_id">
        <input type="hidden" name="type" id="edit_type">
        <input type="hidden" name="icon" id="edit_icon" value="">
        
        <div class="mb-4">
          <label class="text-xs font-mono uppercase tracking-widest text-wethersfield mb-2 block">Name</label>
          <input type="text" name="name" id="edit_name" required placeholder="Enter new name"
            class="w-full border border-tropical rounded-xl px-4 py-3 text-sm focus:border-siberian">
        </div>
        
        <!-- ============ ICON SELECTION ============ -->
        <div id="iconSelection" class="mb-4">
          <label class="text-xs font-mono uppercase tracking-widest text-wethersfield mb-2 block">Choose Icon</label>
          <p class="text-xs text-wethersfield font-mono mb-3">Click an icon to select it. Click again to deselect.</p>
          
          <div class="grid grid-cols-4 sm:grid-cols-5 gap-2">
            <?php foreach ($availableIcons as $key => $svg): ?>
              <button type="button" 
                  onclick="selectIcon(this, '<?= $key ?>')"
                  class="icon-option border-2 border-tropical/50 rounded-xl p-3 flex flex-col items-center gap-1 hover:border-siberian"
                  data-icon="<?= $key ?>">
                <svg class="w-7 h-7 text-siberian" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                  <?= $svg ?>
                </svg>
                <span class="text-[8px] font-mono text-wethersfield uppercase"><?= str_replace('_', ' ', $key) ?></span>
              </button>
            <?php endforeach; ?>
          </div>
          
          <div class="mt-3 flex items-center gap-3">
            <button type="button" onclick="clearIconSelection()" class="text-xs font-mono text-wethersfield hover:text-carbon">
              ✕ Clear icon (use default)
            </button>
            <span class="text-xs text-wethersfield font-mono">|</span>
            <span id="selectedIconPreview" class="text-xs font-mono text-siberian">No icon selected</span>
          </div>
        </div>
        
        <div class="flex gap-3 mt-6">
          <button type="button" onclick="closeEditModal()" class="flex-1 border border-tropical py-3 rounded-full font-semibold text-sm">Cancel</button>
          <button type="submit" class="btn-primary flex-1 bg-siberian text-glacial py-3 rounded-full font-semibold text-sm">Update</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
// ============ ICON SELECTION (TOGGLE SUPPORT) ============
let selectedIconKey = '';

function selectIcon(btn, key) {
  // Check if this icon is already selected (toggle behavior)
  if (btn.classList.contains('active')) {
    // If already selected, deselect it (click again to unselect)
    btn.classList.remove('active');
    selectedIconKey = '';
    document.getElementById('edit_icon').value = '';
    document.getElementById('selectedIconPreview').textContent = 'No icon selected (default)';
  } else {
    // Remove active class from all
    document.querySelectorAll('.icon-option').forEach(el => el.classList.remove('active'));
    // Select this one
    btn.classList.add('active');
    selectedIconKey = key;
    document.getElementById('edit_icon').value = key;
    document.getElementById('selectedIconPreview').textContent = 'Selected: ' + key.replace('_', ' ');
  }
}

function clearIconSelection() {
  document.querySelectorAll('.icon-option').forEach(el => el.classList.remove('active'));
  selectedIconKey = '';
  document.getElementById('edit_icon').value = '';
  document.getElementById('selectedIconPreview').textContent = 'No icon selected (default)';
}

// ============ EDIT MODAL ============
function openEditModal(type, id, name, icon) {
  const modal = document.getElementById('editModal');
  const panel = modal.querySelector('.modal-panel');
  
  modal.classList.remove('hidden');
  setTimeout(() => {
    modal.classList.remove('opacity-0');
    panel.classList.remove('opacity-0', 'translate-y-4');
  }, 10);
  
  document.getElementById('editModalTitle').textContent = type === 'category' ? 'Edit Category' : 'Edit Brand';
  document.getElementById('edit_id').value = id;
  document.getElementById('edit_type').value = type;
  document.getElementById('edit_name').value = name;
  
  // Show/hide icon selection
  const iconSection = document.getElementById('iconSelection');
  if (type === 'category') {
    iconSection.style.display = 'block';
    // Pre-select the icon if it exists
    if (icon) {
      document.querySelectorAll('.icon-option').forEach(el => {
        el.classList.remove('active');
        if (el.dataset.icon === icon) {
          el.classList.add('active');
          selectedIconKey = icon;
          document.getElementById('edit_icon').value = icon;
          document.getElementById('selectedIconPreview').textContent = 'Selected: ' + icon.replace('_', ' ');
        }
      });
    } else {
      clearIconSelection();
    }
  } else {
    iconSection.style.display = 'none';
  }
  
  // Set the form action based on type
  document.getElementById('editForm').action = type === 'category' 
    ? '../api/admin/categories/update.php' 
    : '../api/admin/brands/update.php';
}

function closeEditModal() {
  const modal = document.getElementById('editModal');
  const panel = modal.querySelector('.modal-panel');
  modal.classList.add('opacity-0');
  panel.classList.add('opacity-0', 'translate-y-4');
  setTimeout(() => modal.classList.add('hidden'), 300);
}
</script>

</body>
</html>