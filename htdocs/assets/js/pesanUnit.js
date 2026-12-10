const pilihanMetode = document.querySelectorAll('input[name="metode"]');
const bagianCod = document.getElementById("jadwalCod");

function perbaruiFormTransaksi() {
  const codDipilih =
    document.querySelector('input[name="metode"]:checked')?.value === "cod";

  bagianCod.hidden = !codDipilih;

  bagianCod.querySelectorAll("input, select, textarea").forEach((field) => {
    field.required = codDipilih;
  });
}

pilihanMetode.forEach((radio) => {
  radio.addEventListener("change", perbaruiFormTransaksi);
});

perbaruiFormTransaksi();