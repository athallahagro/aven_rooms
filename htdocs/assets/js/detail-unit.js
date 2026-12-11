const unitId = new URLSearchParams(location.search).get("id");

const FALLBACK_IMAGES = {
  iPhone: "../assets/img/phone.png",
  iPad: "../assets/img/ipad.png",
  MacBook: "../assets/img/macbook.png",
  Android: "../assets/img/handphone.png",
  Laptop: "../assets/img/laptop.png",
};

const STATUS_LABELS = {
  ready: "Ready Stock",
  booked: "Booked",
  sold: "Terjual",
};

function pathFoto(path) {
  if (path.startsWith("http")) return path;
  return `../${path.replace(/^\/+/, "")}`;
}

function getFallbackImage(category) {
  return FALLBACK_IMAGES[category] || "../assets/img/phone.png";
}

function applyImageFallback(img, fallbackSrc) {
  img.addEventListener("error", () => {
    if (img.dataset.fallbackApplied) return;
    img.dataset.fallbackApplied = "1";
    img.src = fallbackSrc;
  });
}

function disableBookingButton(label) {
  const btn = document.getElementById("btnBooking");
  btn.textContent = label;
  btn.removeAttribute("href");
  btn.setAttribute("aria-disabled", "true");
  btn.style.pointerEvents = "none";
  btn.style.opacity = "0.6";
}

async function muatDetailUnit() {
  if (!unitId) {
    document.getElementById("namaUnit").textContent = "ID unit tidak ditemukan.";
    document.getElementById("fotoPlaceholder").textContent =
      "Pilih unit dari halaman katalog terlebih dahulu.";
    disableBookingButton("Unit Tidak Dipilih");
    return;
  }

  try {
    const response = await fetch(
      `../api/units/detail.php?id=${encodeURIComponent(unitId)}`
    );
    const result = await response.json();

    if (!response.ok || !result.data) {
      throw new Error(result.error?.message || "Data unit tidak ditemukan");
    }

    const unit = result.data;
    const foto = document.getElementById("fotoUnit");
    const placeholder = document.getElementById("fotoPlaceholder");
    const fallbackSrc = getFallbackImage(unit.category);

    const titleText =
      [unit.name, unit.storage, unit.color].filter(Boolean).join(" ") || "Unit";

    document.getElementById("namaUnit").textContent = titleText;
    document.getElementById("hargaUnit").textContent =
      `Rp ${Number(unit.price || 0).toLocaleString("id-ID")}`;
    document.getElementById("statusUnit").textContent =
      STATUS_LABELS[unit.status] || unit.status || "-";
    document.getElementById("badgeKelengkapan").textContent =
      unit.completeness || "-";
    document.getElementById("badgeAsal").textContent = unit.origin || "-";
    document.getElementById("catatanKondisi").textContent =
      unit.condition_notes || "Tidak ada catatan tambahan.";
    document.getElementById("warnaUnit").textContent = unit.color || "-";
    document.getElementById("memoriUnit").textContent = unit.storage || "-";
    document.getElementById("jaringanUnit").textContent = unit.network || "-";

    const badgeBH = document.getElementById("badgeBH");
    if (unit.battery_health !== null && unit.battery_health !== undefined) {
      badgeBH.textContent = `BH ${unit.battery_health}%`;
      badgeBH.hidden = false;
    }

    const photos = [...(unit.photos || [])]
      .filter((photo) => photo.media_type === "photo")
      .sort((a, b) => a.sort_order - b.sort_order);

    applyImageFallback(foto, fallbackSrc);
    foto.alt = titleText;
    foto.hidden = false;
    placeholder.hidden = true;

    if (photos.length) {
      foto.src = pathFoto(photos[0].file_path);

      const thumbnails = document.getElementById("thumbnailUnit");
      photos.forEach((photo) => {
        const thumb = document.createElement("img");
        applyImageFallback(thumb, fallbackSrc);
        thumb.src = pathFoto(photo.file_path);
        thumb.alt = `Foto ${unit.name || "unit"}`;
        thumb.addEventListener("click", () => {
          delete foto.dataset.fallbackApplied;
          foto.src = thumb.src;
        });
        thumbnails.appendChild(thumb);
      });
    } else {
      foto.src = fallbackSrc;
    }

    const qcList = document.getElementById("qcList");
    const qcItems = Array.isArray(unit.qc_items) ? unit.qc_items : [];
    if (qcItems.length === 0) {
      const li = document.createElement("li");
      li.textContent = "Belum ada catatan checklist QC.";
      qcList.appendChild(li);
    } else {
      qcItems.forEach((item) => {
        const li = document.createElement("li");
        const prefix = item.is_passed ? "✓" : "✕";
        li.textContent = item.note
          ? `${prefix} ${item.label} — ${item.note}`
          : `${prefix} ${item.label}`;
        qcList.appendChild(li);
      });
    }

    if (unit.status === "ready") {
      document.getElementById("btnBooking").href =
        `pesanUnit.html?id=${encodeURIComponent(unit.id)}`;
    } else if (unit.status === "booked") {
      disableBookingButton("Sudah Dibooking");
    } else {
      disableBookingButton("Sudah Terjual");
    }
  } catch (error) {
    document.getElementById("namaUnit").textContent =
      "Detail unit gagal dimuat.";
    document.getElementById("fotoPlaceholder").textContent =
      error.message || "Unit tidak ditemukan.";
    disableBookingButton("Tidak Tersedia");
    console.error(error);
  }
}

muatDetailUnit();
