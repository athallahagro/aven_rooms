const API = {
  me: "../api/auth/me.php",
  orders: "../api/orders/mine.php",
  requests: "../api/device-requests/mine.php",
  requestDetail: "../api/device-requests/detail.php",
  consignments: "../api/consignments/mine.php",
};

const tabsBar = document.getElementById("aktivitas-tabs");
const filterBar = document.getElementById("filter-status");
const stateContainer = document.getElementById("state-container");
const listContainer = document.getElementById("daftar-aktivitas");
const navAuthBtn = document.querySelector(".btnMasuk");

const countOrdersEl = document.getElementById("count-orders");
const countRequestsEl = document.getElementById("count-requests");
const countConsignmentsEl = document.getElementById("count-consignments");

const params = new URLSearchParams(window.location.search);
const queryTab = params.get("tab");
const queryId = params.get("id");

let activeTab = queryTab || (queryId ? "requests" : "orders");
let activeFilter = "all";
let dataStore = { orders: [], requests: [], consignments: [] };
let timelineCache = new Map();

// ---------- Metadata Status ----------
function normalizeOrderStatus(raw) {
  const map = {
    menunggu: "pending",
    pending: "pending",
    dikonfirmasi: "confirmed",
    confirmed: "confirmed",
    selesai: "completed",
    completed: "completed",
    dibatalkan: "cancelled",
    cancelled: "cancelled",
  };
  return map[String(raw || "").toLowerCase()] || "pending";
}

const ORDER_STATUS = {
  pending: {
    label: "Menunggu Konfirmasi",
    badgeClass: "badge-pending",
    stepIndex: 0,
    description:
      "Formulir pemesanan telah dikirim. Unit otomatis dikunci sementara dengan status booked agar tidak dibeli oleh pengguna lain sambil menunggu konfirmasi admin.",
    boxClass: "",
  },
  confirmed: {
    label: "Dikonfirmasi / Siap COD",
    badgeClass: "badge-confirmed",
    stepIndex: 1,
    description:
      "Admin telah memverifikasi ketersediaan unit dan menyetujui jadwal COD atau rincian pembayaran rekber. Untuk pesanan COD, silakan bertemu sesuai tanggal serta lokasi yang disepakati.",
    boxClass: "",
  },
  completed: {
    label: "Selesai",
    badgeClass: "badge-completed",
    stepIndex: 2,
    description:
      "Unit telah diserahkan dan pembayaran diterima. Status unit otomatis berubah menjadi sold dan nominal pembayaran telah tercatat dalam riwayat transaksi.",
    boxClass: "is-completed",
  },
  cancelled: {
    label: "Dibatalkan",
    badgeClass: "badge-cancelled",
    stepIndex: -1,
    description:
      "Pesanan dibatalkan sebelum tahap selesai. Status unit di katalog telah dikembalikan dari booked menjadi ready agar dapat dibeli pelanggan lain.",
    boxClass: "is-cancelled",
  },
};

const ORDER_STEPS = [
  { title: "Menunggu Konfirmasi" },
  { title: "Dikonfirmasi / Siap COD" },
  { title: "Selesai" },
];

const REQUEST_STATUS = {
  diterima: {
    label: "Request Diterima",
    badgeClass: "badge-pending",
    stepIndex: 0,
    description: "Request pencarian device kamu sudah diterima dan masuk antrean tim Aven Rooms.",
    boxClass: "",
  },
  dicari: {
    label: "Sedang Dicari",
    badgeClass: "badge-pending",
    stepIndex: 1,
    description: "Tim kami sedang mencarikan unit sesuai tipe, spesifikasi, dan budget yang kamu minta.",
    boxClass: "",
  },
  qc: {
    label: "Proses QC",
    badgeClass: "badge-confirmed",
    stepIndex: 2,
    description: "Kandidat unit ditemukan dan sedang dicek menyeluruh (layar, baterai, kamera, fungsi, dan fisik).",
    boxClass: "",
  },
  siap_cod: {
    label: "Siap COD",
    badgeClass: "badge-confirmed",
    stepIndex: 3,
    description: "Unit lolos QC dan siap untuk COD atau transaksi rekber sesuai kesepakatan.",
    boxClass: "",
  },
  selesai: {
    label: "Selesai",
    badgeClass: "badge-completed",
    stepIndex: 4,
    description: "Unit telah diserahkan dan request pencarian device selesai.",
    boxClass: "is-completed",
  },
  dibatalkan: {
    label: "Dibatalkan",
    badgeClass: "badge-cancelled",
    stepIndex: -1,
    description: "Request pencarian device dibatalkan.",
    boxClass: "is-cancelled",
  },
};

const REQUEST_STEPS = [
  { title: "Diterima" },
  { title: "Sedang Dicari" },
  { title: "Proses QC" },
  { title: "Siap COD" },
  { title: "Selesai" },
];

const CONSIGN_STATUS = {
  diajukan: {
    label: "Diajukan",
    badgeClass: "badge-pending",
    stepIndex: 0,
    description: "Pengajuan titip jual sudah diterima dan menunggu penjadwalan pengecekan fisik / QC.",
    boxClass: "",
  },
  qc: {
    label: "Proses QC",
    badgeClass: "badge-confirmed",
    stepIndex: 1,
    description: "Perangkat sedang dalam tahap pengecekan kondisi fisik, fungsi, dan kelengkapan oleh tim Aven Rooms.",
    boxClass: "",
  },
  dipasarkan: {
    label: "Dipasarkan",
    badgeClass: "badge-confirmed",
    stepIndex: 2,
    description: "Perangkat sudah lolos QC dan sedang dipasarkan di katalog Aven Rooms.",
    boxClass: "",
  },
  terjual: {
    label: "Terjual",
    badgeClass: "badge-completed",
    stepIndex: 3,
    description: "Perangkat berhasil terjual. Pencairan harga bersih diproses ke pemilik sesuai kesepakatan.",
    boxClass: "is-completed",
  },
  dikembalikan: {
    label: "Dikembalikan",
    badgeClass: "badge-cancelled",
    stepIndex: -1,
    description: "Pengajuan titip jual dihentikan dan perangkat dikembalikan kepada pemilik.",
    boxClass: "is-cancelled",
  },
};

const CONSIGN_STEPS = [
  { title: "Diajukan" },
  { title: "Proses QC" },
  { title: "Dipasarkan" },
  { title: "Terjual" },
];

const TAB_FILTERS = {
  orders: [
    { key: "all", label: "Semua" },
    { key: "pending", label: "Menunggu Konfirmasi" },
    { key: "confirmed", label: "Dikonfirmasi / Siap COD" },
    { key: "completed", label: "Selesai" },
    { key: "cancelled", label: "Dibatalkan" },
  ],
  requests: [
    { key: "all", label: "Semua" },
    { key: "diterima", label: "Diterima" },
    { key: "dicari", label: "Sedang Dicari" },
    { key: "qc", label: "Proses QC" },
    { key: "siap_cod", label: "Siap COD" },
    { key: "selesai", label: "Selesai" },
    { key: "dibatalkan", label: "Dibatalkan" },
  ],
  consignments: [
    { key: "all", label: "Semua" },
    { key: "diajukan", label: "Diajukan" },
    { key: "qc", label: "Proses QC" },
    { key: "dipasarkan", label: "Dipasarkan" },
    { key: "terjual", label: "Terjual" },
    { key: "dikembalikan", label: "Dikembalikan" },
  ],
};

// ---------- Helper ----------
function formatRupiah(angka) {
  return "Rp " + Number(angka || 0).toLocaleString("id-ID");
}

function formatDate(value, withTime = false) {
  if (!value) return "-";
  const date = new Date(String(value).replace(" ", "T"));
  if (Number.isNaN(date.getTime())) return value;
  const opts = { day: "numeric", month: "short", year: "numeric" };
  if (withTime) {
    opts.hour = "2-digit";
    opts.minute = "2-digit";
  }
  return new Intl.DateTimeFormat("id-ID", opts).format(date);
}

function imageUrl(path) {
  if (!path) return "../assets/img/handphone.png";
  if (/^https?:\/\//i.test(path)) return path;
  return `../${path.replace(/^\/+/, "")}`;
}

function escapeHtml(text) {
  return String(text ?? "")
    .replaceAll("&", "&amp;")
    .replaceAll("<", "&lt;")
    .replaceAll(">", "&gt;")
    .replaceAll('"', "&quot;")
    .replaceAll("'", "&#39;");
}

function showState(title, message, actionHref = "", actionLabel = "") {
  listContainer.replaceChildren();
  stateContainer.hidden = false;
  stateContainer.innerHTML = `
    <div class="state-box">
      <h2>${escapeHtml(title)}</h2>
      <p>${escapeHtml(message)}</p>
      ${
        actionHref
          ? `<a href="${escapeHtml(actionHref)}" class="btn btn-primary">${escapeHtml(actionLabel)}</a>`
          : ""
      }
    </div>
  `;
}

function buildStepperHtml(steps, currentIdx, isFinalSuccess) {
  if (currentIdx < 0) return "";
  const extraClass =
    steps.length === 5 ? "stepper-5" : steps.length === 4 ? "stepper-4" : "";

  return `
    <div class="stepper ${extraClass}" aria-label="Progres">
      ${steps
        .map((step, idx) => {
          let cls = "";
          let marker = String(idx + 1);
          if (idx < currentIdx || isFinalSuccess) {
            cls = "is-done";
            marker = "✓";
          } else if (idx === currentIdx) {
            cls = "is-active";
          }
          return `
            <div class="step-item ${cls}">
              <div class="step-header">
                <span class="step-dot">${marker}</span>
                <span class="step-title">${step.title}</span>
              </div>
            </div>
          `;
        })
        .join("")}
    </div>
  `;
}

function renderFilterPills() {
  const filters = TAB_FILTERS[activeTab] || [];
  filterBar.innerHTML = filters
    .map(
      (f) =>
        `<button type="button" class="${activeFilter === f.key ? "aktif" : ""}" data-status="${f.key}">${f.label}</button>`
    )
    .join("");
}

function syncTabsUI() {
  tabsBar.querySelectorAll(".aktivitas-tab").forEach((btn) => {
    const isActive = btn.dataset.tab === activeTab;
    btn.classList.toggle("aktif", isActive);
    btn.setAttribute("aria-selected", String(isActive));
  });
  countOrdersEl.textContent = dataStore.orders.length;
  countRequestsEl.textContent = dataStore.requests.length;
  countConsignmentsEl.textContent = dataStore.consignments.length;
  renderFilterPills();
}

// ---------- Render Per Tab ----------
function renderOrdersTab() {
  const items = dataStore.orders.filter(
    (o) => activeFilter === "all" || normalizeOrderStatus(o.status) === activeFilter
  );

  if (items.length === 0) {
    showState(
      "Belum Ada Pesanan",
      activeFilter === "all"
        ? "Kamu belum memiliki pesanan unit. Yuk jelajahi katalog ready stock kami."
        : "Tidak ada pesanan dengan status ini.",
      activeFilter === "all" ? "katalog.html" : "",
      activeFilter === "all" ? "Lihat Katalog" : ""
    );
    return;
  }

  stateContainer.hidden = true;
  listContainer.innerHTML = items
    .map((order) => {
      const key = normalizeOrderStatus(order.status);
      const meta = ORDER_STATUS[key];
      const isCod = String(order.payment_method).toLowerCase() === "cod";
      const isHighlight = activeTab === "orders" && queryId && String(order.id) === String(queryId);

      const methodDetail = isCod
        ? `<span>Jadwal COD: <strong>${escapeHtml(formatDate(order.cod_date, true))}</strong></span>
           <span>Lokasi: <strong>${escapeHtml(order.cod_location || "-")}</strong></span>`
        : `<span>Pembayaran: <strong>Rekber (Rekening Bersama)</strong></span>`;

      return `
        <article class="kartu-pesanan ${isHighlight ? "is-highlighted" : ""}" id="order-${escapeHtml(order.id)}">
          <div class="kartu-top">
            <div class="order-meta">
              <span class="order-ref">#ORD-${escapeHtml(order.id)}</span>
              <span>•</span>
              <span>Dipesan ${escapeHtml(formatDate(order.created_at, true))}</span>
            </div>
            <span class="badge-status ${meta.badgeClass}">${meta.label}</span>
          </div>

          <div class="kartu-body">
            <img class="foto-unit" src="${escapeHtml(imageUrl(order.cover))}" alt="${escapeHtml(order.unit_name || "Unit")}" onerror="this.onerror=null;this.src='../assets/img/handphone.png';">
            <div class="info-unit">
              <h2>${escapeHtml(order.unit_name || "Unit Gadget")}</h2>
              <p class="info-detail">
                <span>Metode: <strong>${isCod ? "COD" : "Rekber"}</strong></span>
                ${methodDetail}
              </p>
            </div>
            <div class="harga-aksi">
              <span class="harga-unit">${formatRupiah(order.unit_price)}</span>
              ${order.unit_id ? `<a class="link-detail" href="detail-unit.html?id=${encodeURIComponent(order.unit_id)}">Lihat Detail Unit →</a>` : ""}
            </div>
          </div>

          ${buildStepperHtml(ORDER_STEPS, meta.stepIndex, key === "completed")}

          <div class="status-info-box ${meta.boxClass}">
            ${meta.description}
          </div>
        </article>
      `;
    })
    .join("");
}

function renderRequestsTab() {
  const items = dataStore.requests.filter(
    (r) => activeFilter === "all" || r.status === activeFilter
  );

  if (items.length === 0) {
    showState(
      "Belum Ada Request Cari Device",
      activeFilter === "all"
        ? "Belum ada permintaan pencarian gadget. Ajukan request agar tim kami carikan unit sesuai budgetmu."
        : "Tidak ada request dengan status ini.",
      activeFilter === "all" ? "Layanan.html" : "",
      activeFilter === "all" ? "Ajukan Cari Device" : ""
    );
    return;
  }

  stateContainer.hidden = true;
  listContainer.innerHTML = items
    .map((req) => {
      const meta = REQUEST_STATUS[req.status] || REQUEST_STATUS.diterima;
      const isHighlight = activeTab === "requests" && queryId && String(req.id) === String(queryId);
      const specs = [req.storage, req.color].filter(Boolean).join(" · ");

      return `
        <article class="kartu-pesanan ${isHighlight ? "is-highlighted" : ""}" id="req-${escapeHtml(req.id)}">
          <div class="kartu-top">
            <div class="order-meta">
              <span class="order-ref">#REQ-${escapeHtml(req.id)}</span>
              <span>•</span>
              <span>Diajukan ${escapeHtml(formatDate(req.created_at, true))}</span>
            </div>
            <span class="badge-status ${meta.badgeClass}">${meta.label}</span>
          </div>

          <div class="kartu-body">
            <img class="foto-unit" src="../assets/img/handphone.png" alt="${escapeHtml(req.device_name)}">
            <div class="info-unit">
              <h2>${escapeHtml(req.device_name)}${specs ? ` (${escapeHtml(specs)})` : ""}</h2>
              <p class="info-detail">
                <span>Budget Maksimal: <strong>${formatRupiah(req.budget_max)}</strong></span>
                <span>Biaya Layanan: <strong>${formatRupiah(req.service_fee)}</strong></span>
              </p>
            </div>
            <div class="harga-aksi">
              <span class="harga-unit">${formatRupiah(req.budget_max)}</span>
              <span style="font-size: 12px; color: #6F5E50;">Update ${escapeHtml(formatDate(req.updated_at || req.created_at))}</span>
            </div>
          </div>

          ${buildStepperHtml(REQUEST_STEPS, meta.stepIndex, req.status === "selesai")}

          <div class="status-info-box ${meta.boxClass}">
            ${meta.description}
          </div>

          <div class="timeline-toggle-row">
            <button type="button" class="btn-timeline-toggle" data-req-id="${escapeHtml(req.id)}">
              Lihat Riwayat &amp; Catatan Admin
            </button>
          </div>
          <div class="timeline-panel" id="timeline-panel-${escapeHtml(req.id)}" hidden></div>
        </article>
      `;
    })
    .join("");

  if (queryId && activeTab === "requests") {
    const targetCard = document.getElementById(`req-${queryId}`);
    if (targetCard) {
      targetCard.scrollIntoView({ behavior: "smooth", block: "center" });
      const btn = targetCard.querySelector(".btn-timeline-toggle");
      if (btn) toggleRequestTimeline(queryId, btn);
    }
  }
}

async function toggleRequestTimeline(reqId, button) {
  const panel = document.getElementById(`timeline-panel-${reqId}`);
  if (!panel) return;

  if (!panel.hidden) {
    panel.hidden = true;
    button.textContent = "Lihat Riwayat & Catatan Admin";
    return;
  }

  panel.hidden = false;
  button.textContent = "Sembunyikan Riwayat";

  if (!timelineCache.has(String(reqId))) {
    panel.innerHTML = '<p style="margin:0; font-size:13px; color:#6F5E50;">Memuat riwayat status...</p>';
    try {
      const res = await fetch(`${API.requestDetail}?id=${encodeURIComponent(reqId)}`, {
        credentials: "same-origin",
        headers: { Accept: "application/json" },
      });
      const json = await res.json();
      if (!res.ok || json.error) {
        throw new Error(json.error?.message || "Gagal memuat detail request.");
      }
      timelineCache.set(String(reqId), json.data);
    } catch (err) {
      panel.innerHTML = `<p style="margin:0; font-size:13px; color:#991B1B;">${escapeHtml(err.message)}</p>`;
      return;
    }
  }

  const detail = timelineCache.get(String(reqId));
  const logs = Array.isArray(detail.timeline) ? detail.timeline : [];

  const criteriaHtml = detail.criteria
    ? `<p style="margin:0 0 12px; font-size:13px; color:#4A382B;"><strong>Kriteria:</strong> ${escapeHtml(detail.criteria)}</p>`
    : "";

  const foundUnitHtml = detail.found_unit_id
    ? `<p style="margin:0 0 12px; font-size:13px;"><a class="link-detail" href="detail-unit.html?id=${encodeURIComponent(detail.found_unit_id)}">Lihat Unit yang Ditemukan →</a></p>`
    : "";

  if (logs.length === 0) {
    panel.innerHTML = `${criteriaHtml}${foundUnitHtml}<p style="margin:0; font-size:13px; color:#6F5E50;">Belum ada catatan progres tambahan dari admin.</p>`;
    return;
  }

  panel.innerHTML = `
    ${criteriaHtml}
    ${foundUnitHtml}
    <ul class="timeline-list">
      ${logs
        .map((log) => {
          const stMeta = REQUEST_STATUS[log.status] || { label: log.status };
          return `
            <li class="timeline-entry">
              <div class="timeline-entry-head">
                <span>${escapeHtml(stMeta.label)}</span>
                <span class="timeline-entry-date">${escapeHtml(formatDate(log.created_at, true))}</span>
              </div>
              ${log.note ? `<p class="timeline-entry-note">${escapeHtml(log.note)}</p>` : ""}
            </li>
          `;
        })
        .join("")}
    </ul>
  `;
}

function renderConsignmentsTab() {
  const items = dataStore.consignments.filter(
    (c) => activeFilter === "all" || c.status === activeFilter
  );

  if (items.length === 0) {
    showState(
      "Belum Ada Pengajuan Titip Jual",
      activeFilter === "all"
        ? "Kamu belum menitipkan perangkat untuk dijual. Ajukan titip jual agar kami bantu pasarkan."
        : "Tidak ada titip jual dengan status ini.",
      activeFilter === "all" ? "Layanan.html" : "",
      activeFilter === "all" ? "Ajukan Titip Jual" : ""
    );
    return;
  }

  stateContainer.hidden = true;
  listContainer.innerHTML = items
    .map((item) => {
      const meta = CONSIGN_STATUS[item.status] || CONSIGN_STATUS.diajukan;
      const title = [item.device_name, item.storage].filter(Boolean).join(" ");

      return `
        <article class="kartu-pesanan">
          <div class="kartu-top">
            <div class="order-meta">
              <span class="order-ref">#TTP-${escapeHtml(item.id)}</span>
              <span>•</span>
              <span>Diajukan ${escapeHtml(formatDate(item.created_at, true))}</span>
            </div>
            <span class="badge-status ${meta.badgeClass}">${meta.label}</span>
          </div>

          <div class="kartu-body">
            <img class="foto-unit" src="../assets/img/handphone.png" alt="${escapeHtml(title)}">
            <div class="info-unit">
              <h2>${escapeHtml(title)}</h2>
              <p class="info-detail">
                <span>Kondisi: <strong>${escapeHtml(item.condition_desc || "-")}</strong></span>
                <span>Biaya Layanan: <strong>${formatRupiah(item.service_fee)}</strong></span>
              </p>
            </div>
            <div class="harga-aksi">
              <span class="harga-unit">${formatRupiah(item.net_price)}</span>
              <span style="font-size: 12px; color: #6F5E50;">Harga bersih pemilik</span>
            </div>
          </div>

          ${buildStepperHtml(CONSIGN_STEPS, meta.stepIndex, item.status === "terjual")}

          <div class="status-info-box ${meta.boxClass}">
            ${meta.description}
          </div>
        </article>
      `;
    })
    .join("");
}

function renderActiveTab() {
  syncTabsUI();
  if (activeTab === "orders") renderOrdersTab();
  else if (activeTab === "requests") renderRequestsTab();
  else renderConsignmentsTab();
}

// ---------- Data Loading ----------
async function fetchJson(url) {
  const res = await fetch(url, {
    credentials: "same-origin",
    headers: { Accept: "application/json" },
  });
  const json = await res.json();
  if (res.status === 401 || json.error?.code === "UNAUTHENTICATED") {
    const err = new Error("UNAUTHENTICATED");
    err.code = "UNAUTHENTICATED";
    throw err;
  }
  if (!res.ok || json.error) {
    throw new Error(json.error?.message || "Gagal memuat data.");
  }
  return json.data;
}

async function checkNavSession() {
  if (!navAuthBtn) return;
  try {
    const data = await fetchJson(API.me);
    if (data?.user?.name) {
      navAuthBtn.textContent = data.user.name.split(" ")[0];
      navAuthBtn.href = "profil.html";
    }
  } catch {
    // Belum login
  }
}

async function loadAllActivities() {
  showState("Memuat Aktivitas...", "Sedang mengambil daftar pesanan, request, dan titip jual kamu.");

  try {
    const [ordersData, requestsData, consignmentsData] = await Promise.all([
      fetchJson(API.orders),
      fetchJson(API.requests),
      fetchJson(API.consignments),
    ]);

    dataStore.orders = Array.isArray(ordersData) ? ordersData : [];
    dataStore.requests = Array.isArray(requestsData?.items) ? requestsData.items : [];
    dataStore.consignments = Array.isArray(consignmentsData) ? consignmentsData : [];

    renderActiveTab();
  } catch (err) {
    if (err.code === "UNAUTHENTICATED") {
      showState(
        "Silakan Masuk Terlebih Dahulu",
        "Masuk ke akun Aven Rooms kamu untuk memantau status pesanan, request cari device, dan titip jual.",
        "login.html",
        "Masuk Sekarang"
      );
      return;
    }

    showState(
      "Gagal Memuat Aktivitas",
      err.message || "Terjadi kesalahan saat menghubungi server. Pastikan XAMPP aktif."
    );
  }
}

// ---------- Event Listeners ----------
tabsBar.addEventListener("click", (event) => {
  const btn = event.target.closest("button[data-tab]");
  if (!btn || btn.dataset.tab === activeTab) return;
  activeTab = btn.dataset.tab;
  activeFilter = "all";
  renderActiveTab();
});

filterBar.addEventListener("click", (event) => {
  const btn = event.target.closest("button[data-status]");
  if (!btn) return;
  activeFilter = btn.dataset.status;
  renderActiveTab();
});

listContainer.addEventListener("click", (event) => {
  const btn = event.target.closest(".btn-timeline-toggle");
  if (!btn) return;
  toggleRequestTimeline(btn.dataset.reqId, btn);
});

checkNavSession();
loadAllActivities();
