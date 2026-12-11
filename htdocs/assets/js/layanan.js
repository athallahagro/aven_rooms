const semuaKartu = document.querySelectorAll(".kartu-layanan");
const semuaForm = document.querySelectorAll(".form-layanan");
const formTitip = document.getElementById("formTitipJual");
const formCari = document.getElementById("formCariDevice");

function bukaTabForm(idForm, scroll = true) {
  semuaKartu.forEach((item) => {
    item.classList.toggle("terpilih", item.getAttribute("href") === `#${idForm}`);
  });

  semuaForm.forEach((form) => {
    form.hidden = form.id !== idForm;
  });

  const target = document.getElementById(idForm);
  if (target && scroll) {
    target.scrollIntoView({ behavior: "smooth", block: "start" });
  }
}

semuaKartu.forEach((kartu) => {
  kartu.addEventListener("click", (event) => {
    event.preventDefault();
    const idForm = kartu.getAttribute("href").slice(1);
    bukaTabForm(idForm, true);
  });
});

if (window.location.hash === "#form-titip" || window.location.hash === "#form-cari") {
  bukaTabForm(window.location.hash.slice(1), false);
}

function createStatusBox(form) {
  const submitBtn = form?.querySelector('button[type="submit"]');
  const box = document.createElement("div");
  box.className = "alert mt-3 mb-0";
  box.setAttribute("role", "status");
  box.hidden = true;
  if (submitBtn && submitBtn.parentNode) {
    submitBtn.parentNode.insertBefore(box, submitBtn);
  }
  return box;
}

function setStatus(box, type, message, withLoginLink = false) {
  box.hidden = false;
  box.className = `alert alert-${type} mb-3`;
  box.replaceChildren();
  box.appendChild(document.createTextNode(message));

  if (withLoginLink) {
    box.appendChild(document.createTextNode(" "));
    const a = document.createElement("a");
    a.href = "login.html";
    a.className = "alert-link";
    a.textContent = "Masuk di sini";
    box.appendChild(a);
  }
}

function formatRupiah(angka) {
  return "Rp " + Number(angka || 0).toLocaleString("id-ID");
}

function attachFeeEstimator(inputEl, labelPrefix) {
  if (!inputEl) return;
  const helper = document.createElement("small");
  helper.className = "form-text text-muted d-block mt-1";
  const container = inputEl.closest(".input-group")?.parentNode || inputEl.parentNode;
  container.appendChild(helper);

  let timer = null;
  inputEl.addEventListener("input", () => {
    clearTimeout(timer);
    const price = Number(inputEl.value);
    if (!Number.isInteger(price) || price <= 0 || price > 999999999999) {
      helper.textContent = "";
      return;
    }

    timer = setTimeout(async () => {
      try {
        const res = await fetch(`../api/fees/calculate.php?price=${encodeURIComponent(price)}`);
        const json = await res.json();
        if (res.ok && json.data?.fee !== undefined) {
          helper.textContent = `${labelPrefix}: ${formatRupiah(json.data.fee)}`;
        } else {
          helper.textContent = "";
        }
      } catch {
        helper.textContent = "";
      }
    }, 300);
  });
}

function extractStorage(text) {
  const m = String(text || "").match(/\b(\d+\s*(?:GB|TB)(?:\s*SSD)?)\b/i);
  return m ? m[1].replace(/\s+/g, "").slice(0, 30) : null;
}

function parseStorageAndColor(raw) {
  const text = String(raw || "").trim();
  if (!text) return { storage: null, color: null };

  const storage = extractStorage(text);
  let colorText = text;
  if (storage) {
    colorText = text.replace(/\b\d+\s*(?:GB|TB)(?:\s*SSD)?\b/i, "");
  }
  colorText = colorText.replace(/^[\s/,·-]+|[\s/,·-]+$/g, "").trim();

  return {
    storage,
    color: colorText ? colorText.slice(0, 40) : null,
  };
}

// ---------- Form Titip Jual ----------
if (formTitip) {
  const titipStatus = createStatusBox(formTitip);
  const hargaHarapanInput = document.getElementById("hargaHarapan");
  attachFeeEstimator(hargaHarapanInput, "Estimasi biaya layanan Aven Rooms");

  formTitip.addEventListener("submit", async (event) => {
    event.preventDefault();
    titipStatus.hidden = true;

    const namaIg = document.getElementById("namaInstagram")?.value.trim() || "";
    const whatsapp = document.getElementById("whatsapp")?.value.trim() || "";
    const tipeGadget = document.getElementById("tipeGadget")?.value.trim() || "";
    const garansi = document.getElementById("garansiImei")?.value || "";
    const bh = document.getElementById("batteryHealth")?.value.trim() || "";
    const kondisi = document.getElementById("kondisiGadget")?.value.trim() || "";
    const servis = document.getElementById("riwayatServis")?.value || "";
    const kelengkapan = document.getElementById("kelengkapan")?.value || "";
    const netPrice = Number(hargaHarapanInput?.value || 0);
    const lokasi = document.getElementById("lokasiUnit")?.value || "";

    if (!tipeGadget || !kondisi || !Number.isInteger(netPrice) || netPrice <= 0) {
      setStatus(titipStatus, "danger", "Tipe gadget, kondisi, dan harga jual (angka > 0) wajib diisi.");
      return;
    }

    const extraInfo = [
      garansi ? `Garansi/IMEI: ${garansi}` : "",
      bh ? `BH: ${bh}` : "",
      servis ? `Servis: ${servis}` : "",
      kelengkapan ? `Kelengkapan: ${kelengkapan}` : "",
      lokasi ? `Lokasi: ${lokasi}` : "",
      namaIg ? `IG: ${namaIg}` : "",
      whatsapp ? `WA: ${whatsapp}` : "",
    ].filter(Boolean);

    const conditionDesc = extraInfo.length
      ? `${kondisi}\n[${extraInfo.join(" | ")}]`
      : kondisi;

    const btn = formTitip.querySelector('button[type="submit"]');
    const originalText = btn.textContent;
    btn.disabled = true;
    btn.textContent = "Mengirim...";

    try {
      const res = await fetch("../api/consignments/create.php", {
        method: "POST",
        credentials: "same-origin",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({
          device_name: tipeGadget.slice(0, 120),
          storage: extractStorage(tipeGadget),
          condition_desc: conditionDesc,
          net_price: netPrice,
        }),
      });

      const json = await res.json().catch(() => null);

      if (res.status === 401) {
        setStatus(titipStatus, "warning", "Masuk dulu untuk mengajukan titip jual.", true);
        return;
      }

      if (!res.ok || !json || json.error) {
        const details = json?.error?.details
          ? Object.values(json.error.details).join(" ")
          : "";
        setStatus(
          titipStatus,
          "danger",
          [json?.error?.message, details].filter(Boolean).join(" — ") || "Pengajuan gagal."
        );
        return;
      }

      setStatus(
        titipStatus,
        "success",
        `Titip jual #${json.data.consignment_id} terkirim! Harga bersih ${formatRupiah(json.data.net_price)}, biaya layanan ${formatRupiah(json.data.service_fee)}.`
      );
      formTitip.reset();
    } catch {
      setStatus(titipStatus, "danger", "Tidak dapat terhubung ke server.");
    } finally {
      btn.disabled = false;
      btn.textContent = originalText;
    }
  });
}

// ---------- Form Jasa Cari Gadget ----------
if (formCari) {
  const cariStatus = createStatusBox(formCari);
  const budgetInput = document.getElementById("budgetMaksimal");
  attachFeeEstimator(budgetInput, "Biaya jasa cari device");

  formCari.addEventListener("submit", async (event) => {
    event.preventDefault();
    cariStatus.hidden = true;

    const namaIg = document.getElementById("namaInstagramCari")?.value.trim() || "";
    const whatsapp = document.getElementById("whatsappCari")?.value.trim() || "";
    const tipeGadget = document.getElementById("tipeGadgetCari")?.value.trim() || "";
    const kapasitasWarna = document.getElementById("kapasitasWarna")?.value.trim() || "";
    const varian = document.getElementById("varianGaransi")?.value || "";
    const kondisi = document.getElementById("kondisiDiinginkan")?.value.trim() || "";
    const budgetMax = Number(budgetInput?.value || 0);
    const metode = document.getElementById("metodeTransaksi")?.value || "";
    const targetWaktu = document.getElementById("targetWaktu")?.value || "";

    if (!tipeGadget || !Number.isInteger(budgetMax) || budgetMax <= 0) {
      setStatus(cariStatus, "danger", "Tipe gadget dan budget maksimal (angka > 0) wajib diisi.");
      return;
    }

    const { storage, color } = parseStorageAndColor(kapasitasWarna);
    const extraCriteria = [
      metode ? `Metode: ${metode}` : "",
      targetWaktu ? `Target: ${targetWaktu}` : "",
      namaIg ? `IG: ${namaIg}` : "",
      whatsapp ? `WA: ${whatsapp}` : "",
    ].filter(Boolean);

    const criteriaFull = [
      kondisi,
      extraCriteria.length ? `[${extraCriteria.join(" | ")}]` : "",
    ]
      .filter(Boolean)
      .join("\n")
      .slice(0, 2000);

    const btn = formCari.querySelector('button[type="submit"]');
    const originalText = btn.textContent;
    btn.disabled = true;
    btn.textContent = "Mengajukan...";

    try {
      const res = await fetch("../api/device-requests/create.php", {
        method: "POST",
        credentials: "same-origin",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({
          device_name: tipeGadget.slice(0, 120),
          storage: storage || extractStorage(tipeGadget),
          color,
          origin_pref: varian ? varian.slice(0, 40) : null,
          budget_max: budgetMax,
          criteria: criteriaFull || null,
        }),
      });

      const json = await res.json().catch(() => null);

      if (res.status === 401) {
        setStatus(cariStatus, "warning", "Masuk dulu untuk mengajukan jasa cari device.", true);
        return;
      }

      if (!res.ok || !json || json.error) {
        const details = json?.error?.details
          ? Object.values(json.error.details).join(" ")
          : "";
        setStatus(
          cariStatus,
          "danger",
          [json?.error?.message, details].filter(Boolean).join(" — ") || "Request gagal dikirim."
        );
        return;
      }

      setStatus(
        cariStatus,
        "success",
        `Request pencarian #${json.data.id} diterima! Biaya jasa cari ${formatRupiah(json.data.service_fee)}.`
      );
      formCari.reset();
    } catch {
      setStatus(cariStatus, "danger", "Tidak dapat terhubung ke server.");
    } finally {
      btn.disabled = false;
      btn.textContent = originalText;
    }
  });
}
