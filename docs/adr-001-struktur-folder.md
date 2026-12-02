# ADR-001: Struktur folder Aven Rooms

**Status:** Accepted

## Konteks
HTML/CSS/JS murni, PHP, MySQL. Deploy InfinityFree (gratis, tanpa Composer dan SSH). 
Tim 5 orang kerja paralel (agile), masih belajar PHP.

## Keputusan
- Satu file PHP per aksi di `htdocs/api/<modul>/`.
- Semua halaman di `htdocs/pages/`, admin di `pages/admin/`. Hanya
  `index.html` di `htdocs/`.
- CSS dan JS ringkas, dibagi per pemilik, bukan per halaman.
- Kode bersama di `htdocs/includes/`.
- Skema lewat file SQL bernomor di `database/`.

## Opsi yang dipertimbangkan
| Opsi                       | Kompleksitas | Cocok hosting gratis | Kerja paralel         |
| ---                        | ---          | ---                  | ---                   |
| A. File per aksi (dipilih) | Rendah       | Ya                   | Mudah, jarang bentrok |
| B. Framework MVC (Laravel) | Tinggi       | Sulit                | Perlu belajar dulu    |
| C. Satu api.php + switch   | Rendah       | Ya                   | Sering bentrok        |

## Konsekuensi
- Mudah: tiap orang pegang file sendiri, deploy tinggal upload `htdocs/`.
- Susah: path relatif ikut kedalaman folder, ada kode mirip antar endpoint.
- Tinjau ulang kalau endpoint lebih dari 40 file.