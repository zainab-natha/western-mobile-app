<?php
session_start();
$redirectPrefix = '../';
require_once __DIR__ . '/../includes/admin-guard.php';
require_once __DIR__ . '/../config/db.php';

/**
 * ============================================================
 * ADMIN PRODUCTS PAGE — admin/products.php
 * Lists real products with search/filter, and provides an
 * add/edit modal that POSTs to api/admin/products/save.php
 * ============================================================
 */

$search = trim($_GET['search'] ?? '');
$categoryId = $_GET['category'] ?? '';
$stockFilter = $_GET['stock'] ?? '';

$where = [];
$params = [];

if ($search !== '') {
    $where[] = "(p.name LIKE :search OR p.sku LIKE :search)";
    $params['search'] = "%{$search}%";
}
if ($categoryId !== '') {
    $where[] = "p.category_id = :category_id";
    $params['category_id'] = $categoryId;
}
if ($stockFilter === 'in_stock') {
    $where[] = "p.stock_quantity > p.low_stock_threshold";
} elseif ($stockFilter === 'low_stock') {
    $where[] = "p.stock_quantity > 0 AND p.stock_quantity <= p.low_stock_threshold";
} elseif ($stockFilter === 'out_of_stock') {
    $where[] = "p.stock_quantity = 0";
}

$whereSql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

$stmt = $pdo->prepare("
    SELECT p.id, p.name, p.sku, p.price, p.stock_quantity, p.low_stock_threshold,
           p.description, p.is_published, p.brand_id, p.category_id,
           b.name AS brand_name, c.name AS category_name,
           (SELECT image_url FROM product_images WHERE product_id = p.id ORDER BY sort_order LIMIT 1) AS image_url
    FROM products p
    LEFT JOIN brands b ON p.brand_id = b.id
    LEFT JOIN categories c ON p.category_id = c.id
    {$whereSql}
    ORDER BY p.created_at DESC
");
$stmt->execute($params);
$products = $stmt->fetchAll();

$categories = $pdo->query("SELECT id, name FROM categories ORDER BY name")->fetchAll();
$brands = $pdo->query("SELECT id, name FROM brands ORDER BY name")->fetchAll();

$totalProducts = count($products);

function formatPrice($price)
{
    return 'Rs. ' . number_format($price, 0);
}

function stockStatus($product)
{
    if ($product['stock_quantity'] == 0) {
        return ['label' => 'Out of Stock', 'class' => 'bg-wethersfield/10 text-wethersfield'];
    }
    if ($product['stock_quantity'] <= $product['low_stock_threshold']) {
        return ['label' => 'Low Stock', 'class' => 'bg-carbon/10 text-carbon'];
    }
    return ['label' => 'In Stock', 'class' => 'bg-siberian/10 text-siberian'];
}

function getProductImage($imageUrl)
{
    if (empty($imageUrl)) {
        return 'https://images.unsplash.com/photo-1511707171634-5f897ff02aa9?q=80&w=150&auto=format&fit=crop';
    }
    if (strpos($imageUrl, 'http://') === 0 || strpos($imageUrl, 'https://') === 0) {
        return $imageUrl;
    }
    if (strpos($imageUrl, 'assets/') === 0) {
        return '../' . $imageUrl;
    }
    if (strpos($imageUrl, 'uploads/') === 0) {
        return '../assets/' . $imageUrl;
    }
    return '../' . $imageUrl;
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Products — Western Mobile Admin</title>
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

        .sidebar-link {
            transition: background .2s ease, color .2s ease;
        }

        .sidebar-link:hover {
            background: rgba(235, 241, 237, 0.06);
        }

        .sidebar-link.active {
            background: #50605A;
            color: #EBF1ED;
        }

        .btn-primary {
            transition: background .3s ease, transform .2s ease;
        }

        .btn-primary:hover {
            background: #3f4c47;
            transform: translateY(-1px);
        }

        #mobileSidebar {
            transition: transform .3s ease;
        }

        tbody tr:hover {
            background: #EBF1ED;
        }

        #productModal {
            transition: opacity .25s ease;
        }

        #productModal .modal-panel {
            transition: transform .3s ease;
        }

        input:focus,
        select:focus,
        textarea:focus {
            outline: none;
            border-color: #50605A;
        }

        .image-source-tab {
            transition: background .2s ease, color .2s ease;
        }

        .image-source-tab.active {
            background: #50605A;
            color: #EBF1ED;
        }

        .image-source-tab:not(.active) {
            background: #EBF1ED;
            color: #50605A;
        }

        /* Dynamic spec rows */
        .spec-row {
            transition: background .2s ease;
        }
        .spec-row:hover {
            background: #EBF1ED;
        }
        .spec-row .remove-spec {
            opacity: 0;
            transition: opacity .2s ease;
        }
        .spec-row:hover .remove-spec {
            opacity: 1;
        }
    </style>
</head>

<body class="text-carbon bg-glacial">

    <div class="flex min-h-screen">

        <?php require_once __DIR__ . '/includes/sidebar.php'; ?>

        <!-- ============ MAIN ============ -->
        <div class="flex-1 min-w-0">
            <header
                class="bg-white border-b border-tropical/40 h-20 flex items-center justify-between px-6 lg:px-10 sticky top-0 z-40">
                <div class="flex items-center gap-4">
                    <button onclick="document.getElementById('mobileSidebar').classList.remove('-translate-x-full')"
                        class="lg:hidden">
                        <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M3.75 6.75h16.5M3.75 12h16.5M3.75 17.25h16.5" />
                        </svg>
                    </button>
                    <div>
                        <h1 class="font-display font-bold text-xl text-ink">Products</h1>
                        <p class="text-xs text-wethersfield font-mono hidden sm:block"><?= $totalProducts ?> products
                            found</p>
                    </div>
                </div>
            </header>

            <div class="p-6 lg:p-10">

                <?php if (!empty($_SESSION['admin_message'])): ?>
                    <div class="bg-siberian/10 border border-siberian/30 text-siberian text-sm rounded-xl px-5 py-4 mb-6">
                        <?= htmlspecialchars($_SESSION['admin_message']) ?>
                        <?php unset($_SESSION['admin_message']); ?>
                    </div>
                <?php endif; ?>

                <!-- Toolbar -->
                <form method="GET" action="products.php" class="flex flex-wrap items-center justify-between gap-4 mb-6">
                    <div class="flex flex-wrap items-center gap-3">
                        <input type="text" name="search" value="<?= htmlspecialchars($search) ?>"
                            placeholder="Search name or SKU..."
                            class="pl-4 pr-4 py-2.5 border border-tropical rounded-full text-sm w-64 bg-white">
                        <select name="category" onchange="this.form.submit()"
                            class="border border-tropical rounded-full px-4 py-2.5 text-sm bg-white">
                            <option value="">All Categories</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?= $cat['id'] ?>" <?= $categoryId == $cat['id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($cat['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <select name="stock" onchange="this.form.submit()"
                            class="border border-tropical rounded-full px-4 py-2.5 text-sm bg-white">
                            <option value="">All Stock Status</option>
                            <option value="in_stock" <?= $stockFilter === 'in_stock' ? 'selected' : '' ?>>In Stock</option>
                            <option value="low_stock" <?= $stockFilter === 'low_stock' ? 'selected' : '' ?>>Low Stock
                            </option>
                            <option value="out_of_stock" <?= $stockFilter === 'out_of_stock' ? 'selected' : '' ?>>Out of
                                Stock</option>
                        </select>
                        <button type="submit" class="text-xs font-mono text-siberian hover:underline">Search</button>
                    </div>
                    <div class="flex items-center gap-3">
                        <a href="catalog.php" class="text-xs font-mono text-wethersfield hover:text-siberian">Manage
                            Brands/Categories</a>
                        <button type="button" onclick="openModal()"
                            class="btn-primary flex items-center gap-2 bg-siberian text-glacial px-5 py-2.5 rounded-full font-semibold text-sm">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                            </svg>
                            Add Product
                        </button>
                    </div>
                </form>

                <!-- Products table -->
                <div class="bg-white border border-tropical/50 rounded-2xl overflow-hidden">
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm min-w-[820px]">
                            <thead>
                                <tr
                                    class="text-left font-mono text-xs uppercase tracking-widest text-wethersfield border-b border-tropical/40 bg-glacial">
                                    <th class="px-6 py-4">Product</th>
                                    <th class="px-6 py-4">Category</th>
                                    <th class="px-6 py-4">Price</th>
                                    <th class="px-6 py-4">Stock</th>
                                    <th class="px-6 py-4">Status</th>
                                    <th class="px-6 py-4 text-right">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-tropical/30">
                                <?php if (empty($products)): ?>
                                    <tr>
                                        <td colspan="6" class="px-6 py-12 text-center text-wethersfield">No products match
                                            this search.</td>
                                    </tr>
                                <?php endif; ?>
                                <?php foreach ($products as $product):
                                    $status = stockStatus($product);
                                    $imagePath = getProductImage($product['image_url']);
                                    ?>
                                    <tr>
                                        <td class="px-6 py-4">
                                            <div class="flex items-center gap-3">
                                                <img src="<?= htmlspecialchars($imagePath) ?>"
                                                    class="w-11 h-11 rounded-lg object-contain bg-glacial p-1"
                                                    onerror="this.src='https://images.unsplash.com/photo-1511707171634-5f897ff02aa9?q=80&w=150&auto=format&fit=crop'">
                                                <div>
                                                    <p class="font-medium text-ink">
                                                        <?= htmlspecialchars($product['name']) ?>
                                                    </p>
                                                    <p class="text-xs text-wethersfield font-mono">
                                                        <?= htmlspecialchars($product['sku']) ?> ·
                                                        <?= htmlspecialchars($product['brand_name'] ?? '—') ?>
                                                    </p>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="px-6 py-4 text-wethersfield">
                                            <?= htmlspecialchars($product['category_name'] ?? '—') ?>
                                        </td>
                                        <td class="px-6 py-4 font-mono"><?= formatPrice($product['price']) ?></td>
                                        <td class="px-6 py-4 font-mono"><?= $product['stock_quantity'] ?></td>
                                        <td class="px-6 py-4"><span
                                                class="font-mono text-xs <?= $status['class'] ?> px-3 py-1.5 rounded-full"><?= $status['label'] ?></span>
                                        </td>
                                        <td class="px-6 py-4 text-right">
                                            <button onclick='openModal(<?= json_encode($product) ?>)'
                                                class="text-wethersfield hover:text-siberian mr-3">
                                                <svg class="w-4 h-4 inline" fill="none" viewBox="0 0 24 24"
                                                    stroke="currentColor" stroke-width="1.6">
                                                    <path stroke-linecap="round" stroke-linejoin="round"
                                                        d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931z" />
                                                </svg>
                                            </button>
                                            <form action="../api/admin/products/delete.php" method="POST" class="inline"
                                                onsubmit="return confirm('Remove this product from the catalogue? This will also delete its image file.');">
                                                <input type="hidden" name="product_id" value="<?= $product['id'] ?>">
                                                <button type="submit" class="text-wethersfield hover:text-carbon">
                                                    <svg class="w-4 h-4 inline" fill="none" viewBox="0 0 24 24"
                                                        stroke="currentColor" stroke-width="1.6">
                                                        <path stroke-linecap="round" stroke-linejoin="round"
                                                            d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0" />
                                                    </svg>
                                                </button>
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

    <!-- ============ ADD/EDIT PRODUCT MODAL ============ -->
    <div id="productModal" class="fixed inset-0 z-[80] hidden opacity-0">
        <div class="absolute inset-0 bg-ink/60" onclick="closeModal()"></div>
        <form id="productForm" action="../api/admin/products/save.php" method="POST" enctype="multipart/form-data"
            class="modal-panel absolute right-0 top-0 h-full w-full sm:w-[580px] bg-white overflow-y-auto translate-x-full">
            <input type="hidden" name="product_id" id="f_product_id">
            <input type="hidden" name="existing_image" id="f_existing_image" value="">

            <div class="flex items-center justify-between p-7 border-b border-tropical/40 sticky top-0 bg-white z-10">
                <p id="modalTitle" class="font-display font-semibold text-xl text-ink">Add Product</p>
                <button type="button" onclick="closeModal()"
                    class="text-2xl leading-none text-wethersfield hover:text-carbon">&times;</button>
            </div>

            <div class="p-7 space-y-5">
                <div>
                    <label class="text-xs font-mono uppercase tracking-widest text-wethersfield mb-2 block">Product
                        Name</label>
                    <input type="text" name="name" id="f_name" required placeholder="e.g. Titan Pro Max"
                        class="w-full border border-tropical rounded-xl px-4 py-3 text-sm">
                </div>
                <div>
                    <label class="text-xs font-mono uppercase tracking-widest text-wethersfield mb-2 block">SKU</label>
                    <input type="text" name="sku" id="f_sku" required placeholder="e.g. SKU-1042"
                        class="w-full border border-tropical rounded-xl px-4 py-3 text-sm font-mono">
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label
                            class="text-xs font-mono uppercase tracking-widest text-wethersfield mb-2 block">Brand</label>
                        <select name="brand_id" id="f_brand_id"
                            class="w-full border border-tropical rounded-xl px-4 py-3 text-sm bg-white">
                            <option value="">— Select Brand —</option>
                            <?php foreach ($brands as $brand): ?>
                                <option value="<?= $brand['id'] ?>"><?= htmlspecialchars($brand['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label
                            class="text-xs font-mono uppercase tracking-widest text-wethersfield mb-2 block">Category</label>
                        <select name="category_id" id="f_category_id"
                            class="w-full border border-tropical rounded-xl px-4 py-3 text-sm bg-white">
                            <option value="">— Select Category —</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?= $cat['id'] ?>"><?= htmlspecialchars($cat['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="text-xs font-mono uppercase tracking-widest text-wethersfield mb-2 block">Price
                            (Rs.)</label>
                        <input type="number" step="0.01" name="price" id="f_price" required
                            class="w-full border border-tropical rounded-xl px-4 py-3 text-sm font-mono">
                    </div>
                    <div>
                        <label class="text-xs font-mono uppercase tracking-widest text-wethersfield mb-2 block">Stock
                            Quantity</label>
                        <input type="number" name="stock_quantity" id="f_stock_quantity" required
                            class="w-full border border-tropical rounded-xl px-4 py-3 text-sm font-mono">
                    </div>
                </div>

                <!-- ============ IMAGE UPLOAD WITH URL SUPPORT ============ -->
                <div>
                    <label class="text-xs font-mono uppercase tracking-widest text-wethersfield mb-2 block">Product
                        Image</label>

                    <div class="flex gap-2 mb-3 font-mono text-xs">
                        <button type="button" onclick="switchImageSource('upload', this)"
                            class="image-source-tab active px-4 py-1.5 rounded-full">Upload File</button>
                        <button type="button" onclick="switchImageSource('url', this)"
                            class="image-source-tab px-4 py-1.5 rounded-full">Image URL</button>
                    </div>

                    <div id="imageUploadOption">
                        <input type="file" name="image" accept="image/*"
                            class="w-full border-2 border-dashed border-tropical rounded-xl p-4 text-xs font-mono">
                        <p class="text-[11px] text-wethersfield mt-1">Leave empty when editing to keep the current
                            image.</p>
                    </div>

                    <div id="imageUrlOption" style="display:none;">
                        <input type="url" name="image_url" id="f_image_url"
                            placeholder="https://example.com/product-image.jpg"
                            class="w-full border border-tropical rounded-xl px-4 py-3 text-sm">
                        <p class="text-[11px] text-wethersfield mt-1">Enter a full URL to an image hosted online.</p>
                    </div>

                    <div id="currentImagePreview" style="display:none;" class="mt-3">
                        <p class="text-xs font-mono text-wethersfield mb-2">Current Image:</p>
                        <img id="f_current_image_preview" src="" alt="Current product image"
                            class="h-20 rounded-lg object-contain bg-glacial p-1 border border-tropical/50"
                            onerror="this.src='https://images.unsplash.com/photo-1511707171634-5f897ff02aa9?q=80&w=150&auto=format&fit=crop'">
                    </div>
                </div>

                <div>
                    <label
                        class="text-xs font-mono uppercase tracking-widest text-wethersfield mb-2 block">Description</label>
                    <textarea name="description" id="f_description" rows="3"
                        class="w-full border border-tropical rounded-xl px-4 py-3 text-sm resize-none"></textarea>
                </div>

                <!-- ============ DYNAMIC SPECIFICATIONS ============ -->
                <div>
                    <div class="flex items-center justify-between mb-3">
                        <label class="text-xs font-mono uppercase tracking-widest text-wethersfield">Full
                            Specifications</label>
                        <button type="button" onclick="addSpecRow()"
                            class="text-xs font-mono text-siberian hover:underline flex items-center gap-1">
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                            </svg>
                            Add Specification
                        </button>
                    </div>

                    <!-- Hidden textarea to store specs as text for form submission -->
                    <textarea name="specifications" id="f_specifications_hidden" style="display:none;"></textarea>

                    <!-- Dynamic spec rows container -->
                    <div id="specRowsContainer" class="space-y-2 border border-tropical rounded-xl p-3 bg-glacial/30">
                        <!-- Rows will be added here dynamically -->
                        <p id="noSpecsMessage" class="text-xs text-wethersfield text-center py-4 font-mono">No specifications added yet. Click "Add Specification" to start.</p>
                    </div>

                    <!-- Template row (hidden) -->
                    <div id="specRowTemplate" style="display:none;" class="spec-row flex items-center gap-2 p-2 bg-white rounded-lg border border-tropical/50">
                        <input type="text" placeholder="Key (e.g. RAM)" 
                            class="spec-key flex-1 border-0 bg-transparent text-sm font-medium focus:outline-none">
                        <span class="text-wethersfield font-mono text-xs">:</span>
                        <input type="text" placeholder="Value (e.g. 8 GB)" 
                            class="spec-value flex-[2] border-0 bg-transparent text-sm focus:outline-none">
                        <button type="button" onclick="removeSpecRow(this)" 
                            class="remove-spec text-wethersfield hover:text-carbon text-lg leading-none px-1">
                            ×
                        </button>
                    </div>
                </div>

                <div class="flex items-center justify-between border border-tropical rounded-xl px-5 py-4">
                    <div>
                        <p class="text-sm font-medium text-ink">Publish to storefront</p>
                        <p class="text-xs text-wethersfield font-mono">Visible to customers immediately</p>
                    </div>
                    <label class="relative inline-flex items-center cursor-pointer">
                        <input type="checkbox" name="is_published" id="f_is_published" value="1" checked
                            class="sr-only peer">
                        <div class="w-11 h-6 bg-tropical rounded-full peer-checked:bg-siberian transition-colors"></div>
                        <div
                            class="absolute left-1 top-1 w-4 h-4 bg-white rounded-full transition-transform peer-checked:translate-x-5">
                        </div>
                    </label>
                </div>
            </div>

            <div class="flex gap-3 p-7 border-t border-tropical/40 sticky bottom-0 bg-white">
                <button type="button" onclick="closeModal()"
                    class="flex-1 border border-tropical py-3 rounded-full font-semibold text-sm">Cancel</button>
                <button type="submit" onclick="prepareSpecsForSubmit()"
                    class="btn-primary flex-1 bg-siberian text-glacial py-3 rounded-full font-semibold text-sm">Save
                    Product</button>
            </div>
        </form>
    </div>

    <script>
        // ============ IMAGE SOURCE SWITCH ============
        let currentImageSource = 'upload';

        function switchImageSource(source, btn) {
            currentImageSource = source;
            document.querySelectorAll('.image-source-tab').forEach(t => t.classList.remove('active'));
            btn.classList.add('active');

            document.getElementById('imageUploadOption').style.display = source === 'upload' ? 'block' : 'none';
            document.getElementById('imageUrlOption').style.display = source === 'url' ? 'block' : 'none';

            if (source === 'upload') {
                document.getElementById('f_image_url').value = '';
            } else {
                document.querySelector('input[name="image"]').value = '';
            }
        }

        // ============ SPECIFICATION ROWS ============
        let specRowCount = 0;

        function addSpecRow(key, value) {
            const container = document.getElementById('specRowsContainer');
            const template = document.getElementById('specRowTemplate');
            
            // Hide the "no specs" message
            document.getElementById('noSpecsMessage').style.display = 'none';
            
            // Clone the template
            const row = template.cloneNode(true);
            row.style.display = 'flex';
            row.id = 'spec-row-' + (++specRowCount);
            
            // Set values if provided
            if (key) {
                row.querySelector('.spec-key').value = key;
            }
            if (value) {
                row.querySelector('.spec-value').value = value;
            }
            
            // Remove the template's hidden attribute
            row.removeAttribute('id');
            row.removeAttribute('style');
            row.style.display = 'flex';
            
            container.appendChild(row);
        }

        function removeSpecRow(btn) {
            const row = btn.closest('.spec-row');
            row.remove();
            
            // Show "no specs" message if no rows left
            const container = document.getElementById('specRowsContainer');
            if (container.querySelectorAll('.spec-row').length === 0) {
                document.getElementById('noSpecsMessage').style.display = 'block';
            }
        }

        function prepareSpecsForSubmit() {
            // Collect all spec rows and build the text format
            const rows = document.querySelectorAll('#specRowsContainer .spec-row');
            const specs = [];
            
            rows.forEach(row => {
                const key = row.querySelector('.spec-key').value.trim();
                const value = row.querySelector('.spec-value').value.trim();
                if (key !== '' && value !== '') {
                    specs.push(key + ': ' + value);
                }
            });
            
            document.getElementById('f_specifications_hidden').value = specs.join('\n');
        }

        // ============ OPEN MODAL ============
        function openModal(product) {
            const modal = document.getElementById('productModal');
            const panel = modal.querySelector('.modal-panel');
            modal.classList.remove('hidden');
            requestAnimationFrame(() => {
                modal.classList.remove('opacity-0');
                panel.classList.remove('translate-x-full');
            });

            document.getElementById('modalTitle').textContent = product ? 'Edit Product' : 'Add Product';
            document.getElementById('f_product_id').value = product ? product.id : '';
            document.getElementById('f_name').value = product ? product.name : '';
            document.getElementById('f_sku').value = product ? product.sku : '';
            document.getElementById('f_price').value = product ? product.price : '';
            document.getElementById('f_stock_quantity').value = product ? product.stock_quantity : '';
            document.getElementById('f_description').value = product ? (product.description || '') : '';
            document.getElementById('f_is_published').checked = product ? (product.is_published == 1) : true;

            // Reset spec rows
            const container = document.getElementById('specRowsContainer');
            container.querySelectorAll('.spec-row').forEach(row => row.remove());
            document.getElementById('noSpecsMessage').style.display = 'block';
            specRowCount = 0;

            // Load specifications if editing
            if (product && product.id) {
                fetch('../api/admin/products/get-specs.php?id=' + product.id)
                    .then(response => response.json())
                    .then(specs => {
                        if (specs && specs.length > 0) {
                            specs.forEach(spec => {
                                addSpecRow(spec.spec_key, spec.spec_value);
                            });
                        }
                    })
                    .catch(() => {
                        // Fallback: try text format
                        fetch('../api/admin/products/get-specs.php?id=' + product.id + '&format=text')
                            .then(response => response.text())
                            .then(text => {
                                if (text) {
                                    const lines = text.split('\n');
                                    lines.forEach(line => {
                                        const parts = line.split(':');
                                        if (parts.length >= 2) {
                                            addSpecRow(parts[0].trim(), parts.slice(1).join(':').trim());
                                        }
                                    });
                                }
                            })
                            .catch(() => {});
                    });
            }

            // Set brand and category
            if (product) {
                document.getElementById('f_brand_id').value = product.brand_id || '';
                document.getElementById('f_category_id').value = product.category_id || '';
            } else {
                document.getElementById('f_brand_id').value = '';
                document.getElementById('f_category_id').value = '';
            }

            // Handle existing image
            if (product && product.image_url) {
                document.getElementById('f_existing_image').value = product.image_url;
                document.getElementById('currentImagePreview').style.display = 'block';
                let previewUrl = product.image_url;
                if (previewUrl && previewUrl.indexOf('http') !== 0 && previewUrl.indexOf('assets/') === 0) {
                    previewUrl = '../' + previewUrl;
                }
                document.getElementById('f_current_image_preview').src = previewUrl;
            } else {
                document.getElementById('f_existing_image').value = '';
                document.getElementById('currentImagePreview').style.display = 'none';
            }

            // Reset image source tabs
            document.querySelectorAll('.image-source-tab').forEach(t => t.classList.remove('active'));
            document.querySelector('.image-source-tab').classList.add('active');
            document.getElementById('imageUploadOption').style.display = 'block';
            document.getElementById('imageUrlOption').style.display = 'none';
            document.querySelector('input[name="image"]').value = '';
            document.getElementById('f_image_url').value = '';
            currentImageSource = 'upload';
        }

        // ============ CLOSE MODAL ============
        function closeModal() {
            const modal = document.getElementById('productModal');
            const panel = modal.querySelector('.modal-panel');
            modal.classList.add('opacity-0');
            panel.classList.add('translate-x-full');
            setTimeout(() => modal.classList.add('hidden'), 300);
            document.getElementById('productForm').reset();
            document.getElementById('f_product_id').value = '';
            document.getElementById('f_existing_image').value = '';
            document.getElementById('currentImagePreview').style.display = 'none';
            // Clear spec rows
            document.querySelectorAll('#specRowsContainer .spec-row').forEach(row => row.remove());
            document.getElementById('noSpecsMessage').style.display = 'block';
            specRowCount = 0;
        }
    </script>

</body>

</html>