<html>
  <head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-yEPZ7jP9S0QKiUQ0m3jjsO4ProIW7wvR9gXkI7JOGa2XVsw53Yke2bsdkBbjmmiX" crossorigin="anonymous">
    <link rel="stylesheet" href="../assets/css/katalog.css">
    <title>Katalog Avenrooms</title>
  </head>

  <body>
    <header class="header">
      <nav class="navbarInti">
        <a class="brand" href="#">
        <img class="logo" src="../assets/img/logo%20aven.png">
        <span>Aven Rooms</span>
        </a>

        <ul class="navlist">
          <li><a href="beranda.html">Beranda</a></li>
          <li><a href="katalog.html">Katalog</a></li>
          <li><a href="Layanan.html">Layanan</a></li>
          <li><a href="detail-unit.html">Aktivitas</a></li>
          <li><a href="profil.html">Profil</a></li>
        </ul>

        <a class="btnMasuk" href="login.html">Masuk</a>
      </nav>
    </header>

    <section class="s5">
      <div class="jk">
        <h1>Katalog Unit Ready</h1>
        <span>Semua unit sudah lolos QC tim Aven Rooms dan siap COD sekitar jakarta atau rekber</span>
      </div>
      
      <div>
        <form class="f1">
          <input type="search" placeholder="🔍︎ Cari iPhone, iPad, MacBook">
          <button type="submit">Cari</button>
        </form>
      </div>
    </section>

    <nav aria-label="Filter kategori katalog">
      <ul class="filter-kategori">
        <li><a href="?kategori=semua">Semua</a></li>
        <li><a href="?kategori=iphone">iPhone</a></li>
        <li><a href="?kategori=ipad">iPad</a></li>
        <li><a href="?kategori=macbook">MacBook</a></li>
        <li><a href="?kategori=android">Android</a></li>
        <li><a href="?kategori=laptop">Laptop</a></li>
      </ul>
    </nav>

    <section class="grid-katalog">
      <?php foreach ($units as $unit): ?>
        <a class="kartu-unit" href="detail-unit.php?id=<?= $unit["id"] ?>">
          <img src="<?= htmlspecialchars($unit["foto"]) ?>"
              alt="<?= htmlspecialchars($unit["nama"]) ?>">

          <span><?= htmlspecialchars($unit["badge"]) ?></span>
          <h2><?= htmlspecialchars($unit["nama"]) ?></h2>
          <strong>Rp <?= number_format($unit["harga"], 0, ",", ".") ?></strong>
          <p><?= htmlspecialchars($unit["deskripsi"]) ?></p>
        </a>
      <?php endforeach; ?>
    </section>
  </body>
</html>