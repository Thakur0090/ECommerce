<?php
require 'includes/config.php';
require 'includes/header.php';
require 'classes/Product.php';

$productObj = new Product($pdo);
$filter = isset($_GET['filter']) ? trim($_GET['filter']) : null;
$products = $productObj->readAll($filter);
?>

<!-- Search (no container; matches product width) -->
<section class="search-strip">
  <div class="search-track">
    <div class="search-bar" id="searchBar">
      <span class="search-icon" aria-hidden="true">🔎</span>
      <input 
        type="text" 
        id="liveSearch" 
        placeholder="Search products…"
        value="<?php echo htmlspecialchars($filter ?? '', ENT_QUOTES, 'UTF-8'); ?>"
        autocomplete="off"
        aria-label="Search products"
      />
      <div id="suggestions" class="suggestions" role="listbox" aria-label="Search suggestions"></div>
    </div>
  </div>
</section>

<!-- Product Grid -->
<section id="products">
  <div class="product-list">
    <?php if (!empty($products)) : ?>
      <?php foreach ($products as $product): ?>
        <?php
          $id    = urlencode((string)$product['id']);
          $name  = htmlspecialchars($product['name'] ?? 'Untitled', ENT_QUOTES, 'UTF-8');
          $desc  = htmlspecialchars($product['description'] ?? '', ENT_QUOTES, 'UTF-8');
          $img   = htmlspecialchars($product['image'] ?? '', ENT_QUOTES, 'UTF-8');
          $price = number_format((float)($product['price'] ?? 0), 2);
          $imgSrc = $img ? "assets/images/{$img}" : "assets/images/placeholder.png";
        ?>
        <article class="product-item" aria-label="<?php echo $name; ?>">
          <img
            src="<?php echo $imgSrc; ?>"
            alt="<?php echo $name; ?>"
            onerror="this.onerror=null;this.src='assets/images/placeholder.png';"
          />
          <h3><?php echo $name; ?></h3>
          <p><?php echo $desc; ?></p>
          <div class="product-price">$<?php echo $price; ?></div>
          <div style="display:flex; gap:10px; justify-content:center; flex-wrap: wrap; margin-top:8px;">
            <a class="btn" href="product.php?id=<?php echo $id; ?>" aria-label="View details for <?php echo $name; ?>">View Details</a>
          </div>
        </article>
      <?php endforeach; ?>
    <?php else: ?>
      <div class="product-item" style="grid-column: 1 / -1;">
        <h3>No products found</h3>
        <p>Try a different search keyword or <a href="index.php" class="btn" style="margin-top:10px;">Clear Search</a></p>
      </div>
    <?php endif; ?>
  </div>
</section>

<!-- Search UI styles -->
<style>
 /* ========================================
   Search UI styles — Black & White Version
======================================== */
.search-strip {
  background: transparent;
  padding: 10px 0 6px;
  border-bottom: 1px dashed rgba(0, 0, 0, .08);
}
.search-track {
  width: min(100% - 24px, var(--max-width));
  margin: 0 auto;
}

/* Search bar */
.search-bar {
  --ring: rgba(0, 0, 0, .3);
  position: relative;
  z-index: 10;
  width: clamp(240px, 44vw, 520px);
  transition: width .28s ease, box-shadow .25s ease, background .25s ease;
  border-radius: 999px;
  padding: 10px 14px 10px 42px;
  border: 1px solid rgba(0, 0, 0, .15);
  background: rgba(255, 255, 255, .6);
  backdrop-filter: blur(8px);
  box-shadow: 0 8px 20px rgba(0, 0, 0, .06);
}
.search-bar:hover,
.search-bar:focus-within {
  width: 100%;
  box-shadow: 0 10px 24px rgba(0, 0, 0, .18), 0 2px 10px rgba(0, 0, 0, .08);
  background: rgba(255, 255, 255, .75);
}

/* Border ring animation in grayscale */
.search-bar::before {
  content: "";
  position: absolute;
  inset: -1px;
  border-radius: 999px;
  padding: 1px;
  background: linear-gradient(90deg, #000, #555, #000);
  background-size: 200% 100%;
  -webkit-mask:
    linear-gradient(#000 0 0) content-box,
    linear-gradient(#000 0 0);
  -webkit-mask-composite: xor;
  mask-composite: exclude;
  animation: borderFlow 5s linear infinite;
  opacity: 0;
  transition: opacity .25s ease;
  z-index: 0;
  pointer-events: none;
}
.search-bar:hover::before,
.search-bar:focus-within::before {
  opacity: .6;
}

.search-icon {
  position: absolute;
  left: 14px;
  top: 50%;
  transform: translateY(-50%);
  font-size: 16px;
  opacity: .75;
  transition: transform .25s ease;
  pointer-events: none;
  z-index: 0;
}
.search-bar:hover .search-icon,
.search-bar:focus-within .search-icon {
  transform: translateY(-50%) scale(1.05) rotate(-6deg);
}

#liveSearch {
  width: 100%;
  border: none;
  outline: none;
  background: transparent;
  font-size: 15px;
  color: #111;
  position: relative;
  z-index: 1;
}
#liveSearch::placeholder {
  background: linear-gradient(90deg, #888, #ccc, #888);
  -webkit-background-clip: text;
  background-clip: text;
  color: transparent;
  background-size: 200% 100%;
  animation: textShift 3s ease infinite;
}

.suggestions {
  position: absolute;
  top: calc(100% + 10px);
  left: 0;
  width: 100%;
  max-height: 360px;
  overflow-y: auto;
  background: rgba(255, 255, 255, .98);
  border: 1px solid rgba(0, 0, 0, .1);
  border-radius: 14px;
  box-shadow: 0 16px 34px rgba(0, 0, 0, .16);
  display: none;
  z-index: 1000;
}
.suggestions.open {
  display: block;
  animation: fadeInUp .22s ease both;
}

.suggestion-item {
  display: grid;
  grid-template-columns: 60px 1fr auto;
  align-items: center;
  gap: 12px;
  padding: 10px 12px;
  text-decoration: none;
  color: #111;
  transition: transform .12s ease, background .12s ease;
}
.suggestion-item:hover {
  background: #f6f6f6;
  transform: translateY(-1px);
}
.suggestion-item.selected {
  background: #eee;
}

.suggestion-thumb {
  width: 60px;
  height: 60px;
  object-fit: cover;
  border-radius: 10px;
  background: #f1f1f1;
}
.suggestion-title {
  font-weight: 600;
  font-size: 14px;
  line-height: 1.25;
}
.suggestion-price {
  font-weight: 700;
  color: #000;
  font-size: 14px;
  margin-left: 8px;
}
.suggestion-empty {
  padding: 12px;
  color: #666;
  font-size: 14px;
}

@keyframes borderFlow {
  0% { background-position: 0% 50% }
  100% { background-position: 200% 50% }
}
@keyframes fadeInUp {
  from { transform: translateY(6px); opacity: 0 }
  to { transform: translateY(0); opacity: 1 }
}
@keyframes textShift {
  0% { background-position: 0% 50% }
  50% { background-position: 100% 50% }
  100% { background-position: 0% 50% }
}

@media (max-width: 600px) {
  .search-bar { width: 100%; }
}

</style>

<script>
(function(){
  const input = document.getElementById('liveSearch');
  const bar   = document.getElementById('searchBar');
  const list  = document.getElementById('suggestions');
  let keyboardIndex = -1;

  // Focus input when clicking anywhere on the bar
  bar.addEventListener('click', (e) => {
    if (e.target !== input) input.focus();
  });

  const debounce = (fn, d=200) => { let t; return (...a)=>{clearTimeout(t); t=setTimeout(()=>fn(...a), d);} };

  function hide() { list.classList.remove('open'); list.innerHTML=''; keyboardIndex = -1; }

  function render(items){
    if (!items || !items.length){
      list.innerHTML = '<div class="suggestion-empty">No matches</div>';
      list.classList.add('open');
      return;
    }
    list.innerHTML = items.map((it, idx) => `
      <a href="product.php?id=${Number(it.id)}" class="suggestion-item" data-index="${idx}">
        <img class="suggestion-thumb" src="${it.image || 'assets/images/placeholder.png'}" alt="${it.name}"
             onerror="this.onerror=null;this.src='assets/images/placeholder.png';" />
        <div class="suggestion-title">${it.name}</div>
        <div class="suggestion-price">$${it.price}</div>
      </a>
    `).join('');
    list.classList.add('open');
    keyboardIndex = -1;
  }

  const fetchSug = debounce(async (q)=>{
    q = q.trim();
    if (!q){ hide(); return; }
    try{
      const res = await fetch('search_suggestions.php?q=' + encodeURIComponent(q), {
        headers: { 'X-Requested-With': 'XMLHttpRequest' }
      });
      const data = await res.json();
      render((data && data.items) ? data.items : []);
    }catch(e){ console.error(e); hide(); }
  });

  input.addEventListener('input', e => fetchSug(e.target.value));
  input.addEventListener('focus', () => { if (list.innerHTML.trim()) list.classList.add('open'); });
  document.addEventListener('click', (e)=>{ if(!bar.contains(e.target)) hide(); });

  input.addEventListener('keydown', (e)=>{
    const items = Array.from(list.querySelectorAll('.suggestion-item'));
    if (!items.length) return;
    if (e.key === 'ArrowDown'){
      e.preventDefault();
      keyboardIndex = (keyboardIndex + 1) % items.length;
    } else if (e.key === 'ArrowUp'){
      e.preventDefault();
      keyboardIndex = (keyboardIndex - 1 + items.length) % items.length;
    } else if (e.key === 'Enter'){
      if (keyboardIndex >= 0){ e.preventDefault(); items[keyboardIndex].click(); }
      else { window.location = 'index.php?filter=' + encodeURIComponent(input.value.trim()); }
      return;
    } else if (e.key === 'Escape'){ hide(); input.blur(); return; }
    items.forEach(el => el.classList.remove('selected'));
    if (keyboardIndex >= 0) items[keyboardIndex].classList.add('selected');
    if (keyboardIndex >= 0) items[keyboardIndex].scrollIntoView({ block:'nearest' });
  });

  // Quick shortcut: focus search with "/"
  document.addEventListener('keydown', (e)=>{
    if (e.key === '/' && !/input|textarea/i.test(document.activeElement.tagName)) {
      e.preventDefault(); input.focus();
    }
  });
})();
</script>

<?php require 'includes/footer.php'; ?>
