const API_ORDERS = "../api/orders/mine.php";
const API_ME = "../api/auth/me.php";

const filterBar = document.getElementById("filter-pesanan");
const stateContainer = document.getElementById("state-container");
const ordersList = document.getElementById("daftar-pesanan");
const navAuthBtn = document.querySelector(".btnMasuk");

const highlightedOrderId = new URLSearchParams(window.location.search).get("id");

let allOrders = [];
let activeFilter = "all";

function normalizeStatus(raw) {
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

const STATUS_META = {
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

const STEPS = [
  { key: "pending", title: "Menunggu Konfirmasi" },
  { key: "confirmed", title: "Dikonfirmasi / Siap COD" },
  { key: "completed", title: "Selesai" },
];

function formatRupiah(angka) {
  return "Rp " + Number(angka || 0).toLocaleString("id-ID");
}

function formatDate(value, withTime = false) {
  if (!value) return "-";
  const normalized = String(value).replace(" ", "T");
  const date = new Date(normalized);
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
  ordersList.replaceChildren();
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

function buildStepperHtml(statusKey) {
  if (statusKey === "cancelled") {
    return "";
  }

  const currentIdx = STATUS_META[statusKey].stepIndex;

  return `
    <div class="stepper" aria-label="Progres pesanan">
      ${STEPS.map((step, idx) => {
        let cls = "";
        let marker = String(idx + 1);
        if (idx < currentIdx || statusKey === "completed") {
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
      }).join("")}
    </div>
  `;
}

function renderOrders() {
  const filtered = allOrders.filter((order) => {
    if (activeFilter === "all") return true;
    return normalizeStatus(order.status) === activeFilter;
  });

  if (filtered.length === 0) {
    const emptyMsg =
      activeFilter === "all"
        ? "Kamu belum memiliki pesanan unit. Yuk jelajahi katalog ready stock kami."
        : "Tidak ada pesanan dengan status ini.";
    showState(
      "Belum Ada Pesanan",
      emptyMsg,
      activeFilter === "all" ? "katalog.html" : "",
      activeFilter === "all" ? "Lihat Katalog" : ""
    );
    return;
  }

  stateContainer.hidden = true;
  ordersList.innerHTML = filtered
    .map((order) => {
      const statusKey = normalizeStatus(order.status);
      const meta = STATUS_META[statusKey];
      const methodLabel =
        String(order.payment_method).toLowerCase() === "cod" ? "COD" : "Rekber";
      const isHighlight =
        highlightedOrderId && String(order.id) === String(highlightedOrderId);

      const codHtml =
        String(order.payment_method).toLowerCase() === "cod"
          ? `
            <span>Jadwal COD: <strong>${escapeHtml(formatDate(order.cod_date, true))}</strong></span>
            <span>Lokasi: <strong>${escapeHtml(order.cod_location || "-")}</strong></span>
          `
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
            <img
              class="foto-unit"
              src="${escapeHtml(imageUrl(order.cover))}"
              alt="${escapeHtml(order.unit_name || "Unit")}"
              onerror="this.onerror=null;this.src='../assets/img/handphone.png';"
            >
            <div class="info-unit">
              <h2>${escapeHtml(order.unit_name || "Unit Gadget")}</h2>
              <p class="info-detail">
                <span>Metode: <strong>${methodLabel}</strong></span>
                ${codHtml}
              </p>
            </div>
            <div class="harga-aksi">
              <span class="harga-unit">${formatRupiah(order.unit_price)}</span>
              ${
                order.unit_id
                  ? `<a class="link-detail" href="detail-unit.html?id=${encodeURIComponent(order.unit_id)}">Lihat Detail Unit →</a>`
                  : ""
              }
            </div>
          </div>

          ${buildStepperHtml(statusKey)}

          <div class="status-info-box ${meta.boxClass}">
            ${meta.description}
          </div>
        </article>
      `;
    })
    .join("");

  if (highlightedOrderId) {
    const el = document.getElementById(`order-${highlightedOrderId}`);
    if (el) {
      el.scrollIntoView({ behavior: "smooth", block: "center" });
    }
  }
}

async function checkNavSession() {
  if (!navAuthBtn) return;
  try {
    const res = await fetch(API_ME, { credentials: "same-origin" });
    if (!res.ok) return;
    const json = await res.json();
    if (json.data?.user?.name) {
      navAuthBtn.textContent = json.data.user.name.split(" ")[0];
      navAuthBtn.href = "profil.html";
    }
  } catch {
    // Abaikan jika gagal cek sesi
  }
}

async function loadOrders() {
  showState("Memuat Pesanan...", "Sedang mengambil daftar pesananmu dari server.");

  try {
    const res = await fetch(API_ORDERS, {
      credentials: "same-origin",
      headers: { Accept: "application/json" },
    });

    const json = await res.json();

    if (res.status === 401 || json.error?.code === "UNAUTHENTICATED") {
      showState(
        "Silakan Masuk Terlebih Dahulu",
        "Masuk ke akun Aven Rooms kamu untuk memantau status pesanan unit.",
        "login.html",
        "Masuk Sekarang"
      );
      return;
    }

    if (!res.ok || json.error) {
      throw new Error(json.error?.message || "Gagal memuat data pesanan.");
    }

    allOrders = Array.isArray(json.data) ? json.data : [];
    renderOrders();
  } catch (err) {
    showState(
      "Gagal Memuat Pesanan",
      err.message || "Terjadi kesalahan saat menghubungi server. Pastikan XAMPP aktif."
    );
  }
}

filterBar.addEventListener("click", (event) => {
  const btn = event.target.closest("button[data-status]");
  if (!btn) return;

  filterBar.querySelectorAll("button").forEach((b) => b.classList.remove("aktif"));
  btn.classList.add("aktif");
  activeFilter = btn.dataset.status;
  renderOrders();
});

checkNavSession();
loadOrders();
