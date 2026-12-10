const unitId = new URLSearchParams(location.search).get("id");

function pathFoto(path) {
  if (path.startsWith("http")) return path;
  return `../${path.replace(/^\/+/, "")}`;
}

async function muatDetailUnit() {
  if (!unitId) return;

  try {
    const response = await fetch(
      `../api/units/detail.php?id=${encodeURIComponent(unitId)}`
    );
    const result = await response.json();

    if (!response.ok || !result.data) {
      throw new Error("Data unit tidak ditemukan");
    }

    const unit = result.data;
    const foto = document.getElementById("fotoUnit");
    const placeholder = document.getElementById("fotoPlaceholder");

    document.getElementById("namaUnit").textContent =
      `${unit.name} ${unit.storage} ${unit.color}`;
    document.getElementById("hargaUnit").textContent =
      `Rp ${Number(unit.price).toLocaleString("id-ID")}`;
    document.getElementById("statusUnit").textContent = unit.status;
    document.getElementById("badgeKelengkapan").textContent = unit.completeness;
    document.getElementById("badgeAsal").textContent = unit.origin;
    document.getElementById("catatanKondisi").textContent = unit.condition_notes;
    document.getElementById("warnaUnit").textContent = unit.color;
    document.getElementById("memoriUnit").textContent = unit.storage;
    document.getElementById("jaringanUnit").textContent = unit.network;

    const badgeBH = document.getElementById("badgeBH");
    if (unit.battery_health !== null) {
      badgeBH.textContent = `BH ${unit.battery_health}%`;
      badgeBH.hidden = false;
    }

    const photos = [...(unit.photos || [])]
      .filter((photo) => photo.media_type === "photo")
      .sort((a, b) => a.sort_order - b.sort_order);

    if (photos.length) {
      foto.src = pathFoto(photos[0].file_path);
      foto.alt = `${unit.name} ${unit.storage}`;
      foto.hidden = false;
      placeholder.hidden = true;

      const thumbnails = document.getElementById("thumbnailUnit");
      photos.forEach((photo) => {
        const thumb = document.createElement("img");
        thumb.src = pathFoto(photo.file_path);
        thumb.alt = `Foto ${unit.name}`;
        thumb.addEventListener("click", () => {
          foto.src = thumb.src;
        });
        thumbnails.appendChild(thumb);
      });
    }

    const qcList = document.getElementById("qcList");
    (unit.qc_items || []).forEach((item) => {
      const li = document.createElement("li");
      li.textContent = item.note
        ? `${item.label} — ${item.note}`
        : item.label;
      qcList.appendChild(li);
    });

    document.getElementById("btnBooking").href =
      `pesanUnit.html?id=${encodeURIComponent(unit.id)}`;
  } catch (error) {
    document.getElementById("namaUnit").textContent =
      "Detail unit gagal dimuat.";
    console.error(error);
  }
}

muatDetailUnit();