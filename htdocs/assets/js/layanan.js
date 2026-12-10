const semuaKartu = document.querySelectorAll(".kartu-layanan");
const semuaForm = document.querySelectorAll(".form-layanan");

semuaKartu.forEach((kartu) => {
  kartu.addEventListener("click", (event) => {
    event.preventDefault();

    semuaKartu.forEach((item) => {
      item.classList.remove("terpilih");
    });

    kartu.classList.add("terpilih");

    semuaForm.forEach((form) => {
      form.hidden = true;
    });

    const idForm = kartu.getAttribute("href").slice(1);
    const formTerpilih = document.getElementById(idForm);

    if (formTerpilih) {
      formTerpilih.hidden = false;
      formTerpilih.scrollIntoView({
        behavior: "smooth",
        block: "start"
      });
    }
  });
});