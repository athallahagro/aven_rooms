# API Contract

Semua path relatif dari `htdocs/`. Sukses: `{ "data": ... }`.
Gagal: `{ "error": { "code", "message", "details" } }`.
Login memakai PHP session (`$_SESSION['user_id']`, `$_SESSION['role']`).

| Endpoint                              | Method | Login | Input                                                          | Pemilik |
| ---                                   | ---    | ---   | ---                                                            | ---     |
| api/auth/register.php                 | POST   | tidak | name, email, phone, password                                   | 3       |
| api/auth/login.php                    | POST   | tidak | email, password                                                | 3       |
| api/auth/logout.php                   | POST   | ya    | -                                                              | 3       |
| api/auth/me.php                       | GET    | ya    | -                                                              | 3       |
| api/units/list.php                    | GET    | tidak | category_id, last_id, limit                                    | 4       |
| api/units/detail.php                  | GET    | tidak | id                                                             | 4       |
| api/fees/calculate.php                | GET    | tidak | price                                                          | 4       | 
| api/device-requests/create.php        | POST   | ya    | device_name, storage, color, origin_pref, budget_max, criteria | 4       |
| api/device-requests/mine.php          | GET    | ya    | last_id, limit                                                 | 4       |
| api/device-requests/detail.php        | GET    | ya    | id                                                             | 4       |
| api/transactions/mine.php             | GET    | ya    | last_id, limit                                                 | 4       |
| api/orders/create.php                 | POST   | ya    | unit_id, payment_method, cod_date, cod_location                | 5       |
| api/orders/mine.php                   | GET    | ya    | last_id, limit                                                 | 5       |
| api/consignments/create.php           | POST   | ya    | device_name, storage, condition_desc, net_price                | 5       |
| api/consignments/mine.php             | GET    | ya    | last_id, limit                                                 | 5       |
| api/admin/units_create.php            | POST   | admin | data unit, foto, item QC                                       | 3       |
| api/admin/units_update.php            | POST   | admin | id + data unit                                                 | 3       |
| api/admin/orders_update.php           | POST   | admin | id, status                                                     | 5       |
| api/admin/requests_update_status.php  | POST   | admin | id, status, note                                               | 4       |
| api/admin/report_revenue.php          | GET    | admin | -                                                              | 4       |

## Daftar pakai paging
Endpoint `list` dan `mine` balas `{ "items": [...], "next_cursor": id | null }`.
Halaman berikutnya: kirim `last_id` = `next_cursor`.

## Kode error
| code               | HTTP | Arti                                    |
| ---                | ---  | ---                                     |
| VALIDATION         | 422  | Input salah. `details` berisi per field |
| UNAUTHENTICATED    | 401  | Belum login                             |
| FORBIDDEN          | 403  | Bukan admin                             |
| UNIT_NOT_FOUND     | 404  | Unit tidak ada                          |
| REQUEST_NOT_FOUND  | 404  | Request tidak ada atau bukan milik user |
| UNIT_NOT_AVAILABLE | 409  | Unit sudah booked atau sold             |
| INVALID_TRANSITION | 409  | Loncat status tidak boleh               |
| INTERNAL           | 500  | Bug server, detail ada di log           |
| NOT_IMPLEMENTED    | 501  | Endpoint belum dibuat                   |

## Aturan status request
`diterima` lalu `dicari` lalu `qc` lalu `siap_cod` lalu `selesai`.
`dibatalkan` boleh dari status mana saja yang belum `selesai`.