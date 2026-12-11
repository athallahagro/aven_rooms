const pilihanMetode = document.querySelectorAll('input[name="metode"]');
const bagianCod = document.getElementById("jadwalCod");
const formPemesanan = document.getElementById("formPemesanan");
const unitIdInput = document.getElementById("unitId");
const fotoUnitEl = document.getElementById("fotoUnit");
const badgeUnitEl = document.getElementById("badgeUnit");
const namaUnitEl = document.getElementById("namaUnit");
const hargaUnitEl = document.getElementById("hargaUnit");
const backLinkEl = document.querySelector(".sp1");
const submitBtn = formPemesanan?.querySelector('button[type="submit"]');

const FALLBACK_IMAGES = {
  iPhone: "../assets/img/phone.png",
  iPad: "../assets/img/ipad.png",
  MacBook: "../assets/img/macbook.png",
  Android: "../assets/img/handphone.png",
  Laptop: "../assets/img/laptop.png",
};

const unitId = new URLSearchParams(window.location.search).get("id");
let activeUnit = null;

// Kotak pesan status tepat di atas tombol submit
const statusBox = document.createElement("div");
statusBox.className = "alert mt-3 mb-3";
statusBox.setAttribute("role", "status");
statusBox.hidden = true;
if (submitBtn && submitBtn.parentNode) {
  submitBtn.parentNode.insertBefore(statusBox, submitBtn);
}

function showStatus(type, message, withLoginLink = false) {
  statusBox.hidden = false;
  statusBox.className = `alert alert-${type} mt-3 mb-3`;
  statusBox.replaceChildren();
  statusBox.appendChild(document.createTextNode(message));

  if (withLoginLink) {
    statusBox.appendChild(document.createTextNode(" "));
    const link = document.createElement("a");
    link.href = "login.html";
    link.className = "alert-link";
    link.textContent = "Masuk di sini";
    statusBox.appendChild(link);
  }
}

function clearStatus() {
  statusBox.hidden = true;
  statusBox.replaceChildren();
}

function formatRupiah(angka) {
  return "Rp " + Number(angka || 0).toLocaleString("id-ID");
}

function getFallbackImage(category) {
  return FALLBACK_IMAGES[category] || "../assets/img/phone.png";
}

function perbaruiFormTransaksi() {
  const codDipilih =
    document.querySelector('input[name="metode"]:checked')?.value === "cod";

  bagianCod.hidden = !codDipilih;

  bagianCod.querySelectorAll("input, select").forEach((field) => {
    field.required = codDipilih;
  });
}

function disableOrder(label, message) {
  if (submitBtn) {
    submitBtn.disabled = true;
    submitBtn.textContent = label;
  }
  if (message) {
    showStatus("warning", message);
  }
}

function parseCodDate(dateVal, jamVal) {
  if (!dateVal || !jamVal) return null;
  const match = String(jamVal).match(/(\d{2})[.:](\d{2})/);
  const hhmm = match ? `${match[1]}:${match[2]}:00` : "10:00:00";
  return `${dateVal} ${hhmm}`;
}

async function muatUnit() {
  if (!unitId) {
    namaUnitEl.textContent = "Unit belum dipilih";
    badgeUnitEl.textContent = "-";
    hargaUnitEl.textContent = "-";
    fotoUnitEl.src = getFallbackImage("");
    disableOrder("Unit Tidak Dipilih", "Pilih unit terlebih dahulu dari halaman katalog.");
    return;
  }

  unitIdInput.value = unitId;
  if (backLinkEl) {
    backLinkEl.href = `detail-unit.html?id=${encodeURIComponent(unitId)}`;
  }

  try {
    const res = await fetch(`../api/units/detail.php?id=${encodeURIComponent(unitId)}`, {
      credentials: "same-origin",
    });
    const json = await res.json();

    if (!res.ok || !json.data) {
      throw new Error(json.error?.message || "Unit tidak ditemukan.");
    }

    const unit = json.data;
    activeUnit = unit;
    const fallback = getFallbackImage(unit.category);

    const photos = Array.isArray(unit.photos) ? unit.photos : [];
    const coverPath = photos[0]?.file_path;
    fotoUnitEl.src = coverPath ? `../${coverPath.replace(/^\/+/, "")}` : fallback;
    fotoUnitEl.alt = unit.name || "Unit";
    fotoUnitEl.addEventListener(
      "error",
      () => {
        if (fotoUnitEl.dataset.fallbackApplied) return;
        fotoUnitEl.dataset.fallbackApplied = "1";
        fotoUnitEl.src = fallback;
      },
      { once: true }
    );

    const title = [unit.name, unit.storage, unit.color].filter(Boolean).join(" ");
    badgeUnitEl.textContent = [unit.category, unit.origin].filter(Boolean).join(" · ") || "Unit";
    namaUnitEl.textContent = title || unit.name || "Unit";
    hargaUnitEl.textContent = formatRupiah(unit.price);

    if (unit.status !== "ready") {
      disableOrder(
        unit.status === "booked" ? "Sudah Dibooking" : "Sudah Terjual",
        "Unit ini sudah tidak tersedia untuk dipesan."
      );
    }
  } catch (err) {
    namaUnitEl.textContent = "Gagal memuat data unit";
    fotoUnitEl.src = getFallbackImage("");
    disableOrder("Tidak Tersedia", err.message || "Gagal memuat detail unit.");
  }
}

pilihanMetode.forEach((radio) => {
  radio.addEventListener("change", perbaruiFormTransaksi);
});

formPemesanan?.addEventListener("submit", async (event) => {
  event.preventDefault();
  clearStatus();

  if (!unitId || !activeUnit) {
    showStatus("danger", "Data unit tidak valid. Kembali ke katalog dan pilih unit lagi.");
    return;
  }

  const paymentMethod =
    document.querySelector('input[name="metode"]:checked')?.value || "cod";
  const nama = document.getElementById("namaPembeli")?.value.trim() || "";
  const wa = document.getElementById("waPembeli")?.value.trim() || "";

  if (!nama || !wa) {
    showStatus("danger", "Nama lengkap dan nomor WhatsApp wajib diisi.");
    return;
  }

  const payload = {
    unit_id: Number(unitId),
    payment_method: paymentMethod,
  };

  if (paymentMethod === "cod") {
    const tanggalCod = document.getElementById("tanggalCod")?.value || "";
    const jamCod = document.getElementById("jamCod")?.value || "";
    const lokasiCod = document.getElementById("lokasiCod")?.value || "";

    if (!tanggalCod || !jamCod || !lokasiCod) {
      showStatus("danger", "Tanggal, jam, dan lokasi COD wajib diisi.");
      return;
    }

    payload.cod_date = parseCodDate(tanggalCod, jamCod);
    payload.cod_location = lokasiCod;
  }

  const originalBtnText = submitBtn.textContent;
  submitBtn.disabled = true;
  submitBtn.textContent = "Mengajukan...";

  try {
    const res = await fetch("../api/orders/create.php", {
      method: "POST",
      credentials: "same-origin",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify(payload),
    });

    let json = null;
    try {
      json = await res.json();
    } catch {
      json = null;
    }

    if (res.status === 401) {
      showStatus("warning", "Kamu harus masuk dulu untuk mengajukan pemesanan.", true);
      submitBtn.disabled = false;
      submitBtn.textContent = originalBtnText;
      return;
    }

    if (!res.ok || !json || json.error) {
      const details = json?.error?.details
        ? Object.values(json.error.details).join(" ")
        : "";
      const msg = [json?.error?.message, details].filter(Boolean).join(" — ");
      showStatus("danger", msg || `Pemesanan gagal diajukan (HTTP ${res.status}).`);
      submitBtn.disabled = false;
      submitBtn.textContent = originalBtnText;
      return;
    }

    const orderId = json.data?.order_id;
    showStatus(
      "success",
      `Pemesanan #${orderId} berhasil diajukan! Admin akan segera menghubungi WhatsApp ${wa} untuk konfirmasi.`
    );
    statusBox.appendChild(document.createTextNode(" "));
    const trackLink = document.createElement("a");
    trackLink.href = `status-pesanan.html?id=${encodeURIComponent(orderId)}`;
    trackLink.className = "alert-link";
    trackLink.textContent = "Pantau Status Pesanan →";
    statusBox.appendChild(trackLink);
    submitBtn.textContent = "Pemesanan Terkirim";
  } catch {
    showStatus("danger", "Gagal terhubung ke server. Periksa koneksi lalu coba lagi.");
    submitBtn.disabled = false;
    submitBtn.textContent = originalBtnText;
  }
});

perbaruiFormTransaksi();
muatUnit();
