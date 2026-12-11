const API = {
  profile: "../api/auth/me.php",
  purchases: "../api/orders/mine.php",
  deviceRequests: "../api/device-requests/mine.php",
  consignments: "../api/consignments/mine.php",
  logout: "../api/auth/logout.php"
};

const profileName = document.getElementById("nama-profil");
const profileInitials = document.getElementById("inisial-profil");
const profilePhone = document.getElementById("whatsapp-profil");
const profileEmail = document.getElementById("email-profil");
const historyFilters = document.getElementById("filter-transaksi");
const historyStatus = document.getElementById("status-riwayat");
const historyList = document.getElementById("daftar-riwayat");

async function fetchData(url, options = {}) {
  const response = await fetch(url, {
    credentials: "same-origin",
    headers: { Accept: "application/json" },
    ...options
  });

  const result = await response.json();

  if (
    response.status === 401 ||
    result.error?.code === "UNAUTHENTICATED"
  ) {
    window.location.href = "login.html";
    throw new Error("Silakan login.");
  }

  if (!response.ok || result.error) {
    throw new Error(result.error?.message || "Data gagal dimuat.");
  }

  return result.data;
}

async function loadProfile() {
  try {
    const data = await fetchData(API.profile);
    const user = data.user;

    profileName.textContent = user.name || "Nama belum tersedia";
    profilePhone.textContent = user.phone || "Belum tersedia";
    profileEmail.textContent = user.email || "Belum tersedia";

    profileInitials.textContent = (user.name || "A")
      .trim()
      .split(/\s+/)
      .slice(0, 2)
      .map((word) => word[0])
      .join("")
      .toUpperCase();
  } catch (error) {
    profileName.textContent = error.message;
  }
}

function rupiah(value) {
  return `Rp ${Number(value || 0).toLocaleString("id-ID")}`;
}

function formatDate(value) {
  if (!value) return "";

  const date = new Date(value);
  if (Number.isNaN(date.getTime())) return "";

  return new Intl.DateTimeFormat("id-ID", {
    day: "numeric",
    month: "short",
    year: "numeric"
  }).format(date);
}

function statusLabel(status) {
  const labels = {
    menunggu: "Menunggu Konfirmasi",
    pending: "Menunggu Konfirmasi",
    dikonfirmasi: "Dikonfirmasi / Siap COD",
    confirmed: "Dikonfirmasi / Siap COD",
    selesai: "Selesai",
    dibatalkan: "Dibatalkan",
    searching: "Sedang dicari",
    in_progress: "Diproses",
    completed: "Selesai",
    success: "Selesai",
    ready: "Siap",
    paid: "Lunas",
    sold: "Terjual",
    cancelled: "Dibatalkan"
  };

  return labels[status] || (status || "Status belum tersedia").replaceAll("_", " ");
}

function imageUrl(path) {
  if (!path) return "../assets/img/handphone.png";
  if (/^https?:\/\//i.test(path)) return path;

  return `../${path.replace(/^\/+/, "")}`;
}

function makeRecord(type, item) {
  if (type === "purchase") {
    return {
      type,
      id: item.id,
      title: item.unit_name || "Pembelian unit",
      image: item.cover,
      status: item.status,
      date: item.created_at,
      detail: [
        item.payment_method,
        item.cod_location
      ].filter(Boolean).join(" · "),
      amount: item.unit_price,
      reference: `ORD-${item.id}`,
      link: `status-pesanan.html?id=${encodeURIComponent(item.id)}`
    };
  }

  if (type === "search") {
    return {
      type,
      id: item.id,
      title: `Cari Device: ${[item.device_name, item.storage, item.color]
        .filter(Boolean)
        .join(" ")}`,
      status: item.status,
      date: item.created_at,
      detail: `Budget maksimal ${rupiah(item.budget_max)} · Biaya layanan ${rupiah(item.service_fee)}`,
      reference: `REQ-${item.id}`,
      link: `status-request.html?id=${encodeURIComponent(item.id)}`
    };
  }

  return {
    type: "consignment",
    id: item.id,
    title: `Titip Jual: ${[item.device_name, item.storage]
      .filter(Boolean)
      .join(" ")}`,
    status: item.status,
    date: item.created_at,
    detail: item.condition_desc || "",
    amount: item.net_price,
    reference: `TTP-${item.id}`
  };
}

function renderRecord(record) {
  const card = document.createElement("article");
  card.className = "item-riwayat";

  const image = document.createElement("img");
  image.className = "foto-riwayat";
  image.src = imageUrl(record.image);
  image.alt = "";
  image.addEventListener("error", () => {
    image.onerror = null;
    image.src = "../assets/img/handphone.png";
  });

  const info = document.createElement("div");
  info.className = "info-riwayat";

  const meta = document.createElement("div");
  meta.className = "meta-riwayat";

  const badge = document.createElement("span");
  badge.className = "status-badge";
  badge.textContent = statusLabel(record.status);

  if (["completed", "selesai", "success", "paid", "sold"].includes(record.status)) {
    badge.classList.add("selesai");
  }

  const reference = document.createElement("span");
  reference.textContent =
    `#${record.reference} · ${formatDate(record.date)}`;

  meta.append(badge, reference);

  const title = document.createElement("h3");
  title.textContent = record.title;

  const detail = document.createElement("p");
  detail.textContent = record.detail || "";

  info.append(meta, title, detail);

  const action = document.createElement("div");
  action.className = "aksi-riwayat";

  if (record.amount !== undefined && record.amount !== null) {
    const amount = document.createElement("strong");
    amount.textContent = rupiah(record.amount);
    action.appendChild(amount);
  }

  if (record.link) {
    const link = document.createElement("a");
    link.href = record.link;
    link.textContent = record.type === "search" || record.type === "purchase" ? "Pantau Status" : "Lihat Detail";
    action.appendChild(link);
  }

  card.append(image, info, action);
  return card;
}

async function getRecords(type) {
  if (type === "purchase") {
    const data = await fetchData(API.purchases);
    return (Array.isArray(data) ? data : []).map((item) =>
      makeRecord("purchase", item)
    );
  }

  if (type === "search") {
    const data = await fetchData(API.deviceRequests);
    return (data.items || []).map((item) => makeRecord("search", item));
  }

  if (type === "consignment") {
    const data = await fetchData(API.consignments);
    return (Array.isArray(data) ? data : []).map((item) =>
      makeRecord("consignment", item)
    );
  }

  const [purchases, requests, consignments] = await Promise.all([
    getRecords("purchase"),
    getRecords("search"),
    getRecords("consignment")
  ]);

  return [...purchases, ...requests, ...consignments]
    .sort((a, b) => new Date(b.date || 0) - new Date(a.date || 0));
}

async function loadHistory(type = "all") {
  historyList.replaceChildren();
  historyStatus.hidden = false;
  historyStatus.textContent = "Memuat riwayat transaksi...";

  try {
    const records = await getRecords(type);

    if (records.length === 0) {
      historyStatus.textContent = "Belum ada riwayat transaksi.";
      return;
    }

    historyStatus.hidden = true;
    records.forEach((record) => {
      historyList.appendChild(renderRecord(record));
    });
  } catch (error) {
    historyStatus.textContent = error.message || "Riwayat gagal dimuat.";
  }
}

historyFilters.addEventListener("click", (event) => {
  const button = event.target.closest("button[data-type]");
  if (!button) return;

  historyFilters.querySelectorAll("button").forEach((item) => {
    item.classList.remove("aktif");
  });

  button.classList.add("aktif");
  loadHistory(button.dataset.type);
});

document.querySelector(".tautan-keluar")?.addEventListener("click", async (event) => {
  event.preventDefault();

  try {
    await fetchData(API.logout, { method: "POST" });
  } finally {
    window.location.href = "login.html";
  }
});

loadProfile();
loadHistory();