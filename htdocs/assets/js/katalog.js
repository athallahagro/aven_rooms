const gridEl = document.getElementById('grid-katalog');
const statusEl = document.getElementById('katalog-status');
const searchForm = document.getElementById('search-form');
const searchInput = document.getElementById('search-input');
const categoryFilter = document.getElementById('category-filter');
const sortOrder = document.getElementById('sort-order');
const loadMoreWrap = document.getElementById('load-more-wrap');
const loadMoreBtn = document.getElementById('load-more-btn');

const FALLBACK_IMAGES = {
  iPhone: '../assets/img/phone.png',
  iPad: '../assets/img/ipad.png',
  MacBook: '../assets/img/macbook.png',
  Android: '../assets/img/handphone.png',
  Laptop: '../assets/img/laptop.png'
};

let activeCategoryId = '';
let activeQuery = '';
let activeSort = sortOrder?.value || 'newest';
let nextCursor = null;

function formatRupiah(angka) {
  return 'Rp ' + Number(angka || 0).toLocaleString('id-ID');
}

function getFallbackImage(category) {
  return FALLBACK_IMAGES[category] || '../assets/img/phone.png';
}

function buildMetaText(unit) {
  const parts = [];
  if (unit.storage) parts.push(unit.storage);
  if (unit.battery_health !== null && unit.battery_health !== undefined) {
    parts.push(`BH ${unit.battery_health}%`);
  }
  if (unit.completeness) parts.push(unit.completeness);
  if (unit.origin) parts.push(unit.origin);
  return parts.join(' · ') || 'Siap pakai';
}

function createUnitCard(unit) {
  const card = document.createElement('a');
  card.className = 'kartu-unit';
  card.href = `detail-unit.html?id=${encodeURIComponent(unit.id)}`;

  const fallbackSrc = getFallbackImage(unit.category);
  const img = document.createElement('img');
  img.className = 'gambar-unit';
  img.alt = unit.name || 'Unit gadget';
  img.src = unit.cover ? `../${unit.cover}` : fallbackSrc;
  img.addEventListener('error', () => {
    if (img.dataset.fallbackApplied) return;
    img.dataset.fallbackApplied = '1';
    img.src = fallbackSrc;
  });

  const badge = document.createElement('span');
  badge.textContent = unit.category || 'Gadget';

  const title = document.createElement('h2');
  title.textContent = unit.name || 'Unit';

  const price = document.createElement('strong');
  price.textContent = formatRupiah(unit.price);

  const meta = document.createElement('p');
  meta.textContent = buildMetaText(unit);

  card.append(img, badge, title, price, meta);
  return card;
}

async function loadUnits(append = false) {
  if (!append) {
    gridEl.replaceChildren();
    statusEl.hidden = false;
    statusEl.textContent = 'Memuat unit...';
  } else {
    loadMoreBtn.disabled = true;
    loadMoreBtn.textContent = 'Memuat...';
  }

  const params = new URLSearchParams({ limit: '12' });
  if (activeCategoryId) params.set('category_id', activeCategoryId);
  if (activeQuery) params.set('q', activeQuery);
  if (append && nextCursor) params.set('last_id', String(nextCursor));
  if (activeSort) params.set('sort', activeSort);

  try {
    const res = await fetch(`../api/units/list.php?${params.toString()}`, {
      credentials: 'same-origin'
    });
    const json = await res.json();

    if (!res.ok || json.error) {
      throw new Error(json.error?.message || 'Gagal memuat katalog.');
    }

    const items = Array.isArray(json.data?.items) ? json.data.items : [];
    nextCursor = json.data?.next_cursor ?? null;

    if (!append && items.length === 0) {
      statusEl.hidden = false;
      statusEl.textContent = 'Belum ada unit ready yang sesuai pencarian.';
      loadMoreWrap.hidden = true;
      return;
    }

    statusEl.hidden = true;
    items.forEach((unit) => gridEl.appendChild(createUnitCard(unit)));
    loadMoreWrap.hidden = !nextCursor;
  } catch (err) {
    if (!append) {
      statusEl.hidden = false;
      statusEl.textContent = err.message || 'Gagal memuat katalog unit.';
    }
    loadMoreWrap.hidden = true;
  } finally {
    loadMoreBtn.disabled = false;
    loadMoreBtn.textContent = 'Muat Lebih Banyak';
  }
}

categoryFilter.addEventListener('click', (event) => {
  const link = event.target.closest('a[data-category-id]');
  if (!link) return;
  event.preventDefault();

  categoryFilter.querySelectorAll('a').forEach((a) => a.classList.remove('aktif'));
  link.classList.add('aktif');

  activeCategoryId = link.dataset.categoryId || '';
  nextCursor = null;
  loadUnits(false);
});

searchForm.addEventListener('submit', (event) => {
  event.preventDefault();
  activeQuery = searchInput.value.trim();
  nextCursor = null;
  loadUnits(false);
});

sortOrder?.addEventListener('change', () => {
  activeSort = sortOrder.value;
  nextCursor = null;
  loadUnits(false);
});

loadMoreBtn.addEventListener('click', () => {
  if (nextCursor) {
    loadUnits(true);
  }
});

loadUnits(false);
