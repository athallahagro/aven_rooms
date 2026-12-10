const halamanSekarang = new URL(window.location.href);

document.querySelectorAll(".navlist a[href]").forEach((link) => {
  const href = link.getAttribute("href");

  if (href === "#") return;

  const urlLink = new URL(href, halamanSekarang);

  if (urlLink.pathname === halamanSekarang.pathname) {
    link.classList.add("aktif");
  }
});