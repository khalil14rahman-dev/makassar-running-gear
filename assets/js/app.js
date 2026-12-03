const SH =
  '<path d="M8 50c0-9 6-11 14-13l10-9 8 6 20 4c12 3 22 6 30 12v7H8z" fill="#8a8a8a"/><path d="M8 58h84" stroke="#333" stroke-width="6" stroke-linecap="round"/>';
const TS =
  '<path d="M32 8L8 20l8 16 9-4v40h50V32l9 4 8-16L68 8c-4 6-9 8-18 8s-14-2-18-8z" fill="#b5b5b5"/>';

const P = Array.isArray(window.INITIAL_PRODUCTS) ? window.INITIAL_PRODUCTS : [];
const WA = window.STORE_WA || "6281234567890";
const ONGKIR = 20000;
const rp = (n) => "Rp " + Number(n || 0).toLocaleString("id-ID");

function esc(str) {
  return String(str || "")
    .replace(/&/g, "&amp;")
    .replace(/</g, "&lt;")
    .replace(/>/g, "&gt;")
    .replace(/"/g, "&quot;");
}

function art(p) {
  if (!p) return '<div class="img"></div>';
  if (p.img) {
    return (
      '<div class="img" style="overflow:hidden"><img src="assets/uploads/products/' +
      encodeURIComponent(p.img) +
      '" alt="' +
      esc(p.n) +
      '" style="width:100%;height:100%;object-fit:cover;display:block"></div>'
    );
  }
  const icon = p.t == "s" ? SH : TS;
  return (
    '<div class="img"><svg viewBox="0 0 100 70" role="img" aria-label="' +
    esc(p.n) +
    '">' +
    icon +
    "</svg></div>"
  );
}

function buildBrands(categoryCode, defaults) {
  const map = new Map(defaults);
  P.filter((item) => item.t == categoryCode && item.b).forEach((item) => {
    const slug = item.b.toLowerCase().replace(/[^a-z0-9]+/g, "");
    if (slug && !map.has(slug)) {
      map.set(slug, item.b);
    }
  });
  return Array.from(map.entries()).sort((a, b) => a[1].localeCompare(b[1]));
}

let cart = [];
let cat = "s";
let BR = {
  sepatu: buildBrands("s", [
    ["adidas", "Adidas"],
    ["asics", "Asics"],
    ["newbalance", "New Balance"],
    ["nike", "Nike"],
    ["oncloud", "On Cloud"],
    ["puma", "Puma"],
    ["salomon", "Salomon"],
    ["saucony", "Saucony"],
  ]),
  pakaian: buildBrands("k", [
    ["adidas", "Adidas"],
    ["alo", "Alo"],
    ["nike", "Nike"],
    ["oncloud", "On Cloud"],
    ["puma", "Puma"],
  ]),
};
let F = { q: "", g: "", z: "", b: "", po: "" };
let sort = "asc";
let pick = "";
let paid = null;
let pay = "Transfer bank";
let isSubmitting = false;

function nav(h) {
  const r = h.split("-")[0];
  const foundDet = r == "detail" ? P.find((x) => x.id == h.split("-")[1]) : null;
  const dc = foundDet ? foundDet.t : "";

  const on = (k) =>
    r == k ||
    (k == "sepatu" && (r == "produk" || dc == "s")) ||
    (k == "pakaian" && dc == "k") ||
    (k == "keranjang" && r == "checkout")
      ? "on"
      : "";

  const dd = (k, l) => {
    const items = BR[k]
      .map((b) => '<a href="#' + k + "-" + b[0] + '">' + esc(b[1]) + "</a>")
      .join("");
    return (
      '<div class="dd"><a href="#' +
      k +
      '" class="' +
      on(k) +
      '">' +
      l +
      ' &#9662;</a><div class="menu">' +
      items +
      '<a href="#' +
      k +
      '">Semua</a></div></div>'
    );
  };

  const totalQty = cart.reduce((a, c) => a + c.q, 0);
  document.getElementById("nav").innerHTML =
    '<a href="#home" class="' +
    on("home") +
    '">Home</a>' +
    dd("sepatu", "Footwear") +
    dd("pakaian", "Apparel") +
    '<a href="#tentang" class="' +
    on("tentang") +
    '">Tentang</a>' +
    '<a href="#keranjang" class="' +
    on("keranjang") +
    '">Keranjang (' +
    totalQty +
    ")</a>";
}

function card(p) {
  const poBadge = p.po
    ? ' <span class="tg" style="background:#000;color:#fff;margin-left:4px">Pre-Order</span>'
    : "";
  const stockBadge =
    typeof p.stock === "number" && p.stock <= 0
      ? p.po
        ? " &bull; Kuota PO penuh"
        : " &bull; Stok habis"
      : "";
  return (
    '<a class="card" href="#detail-' +
    p.id +
    '">' +
    art(p) +
    '<div class="n">' +
    esc(p.n) +
    poBadge +
    "</div><small>" +
    esc(p.d) +
    stockBadge +
    '</small><div class="p">' +
    rp(p.p) +
    "</div></a>"
  );
}

function home() {
  if (!P.length) {
    return '<h1>Makassar Running Gear</h1><p class="mu">Belum ada produk di katalog.</p>';
  }
  const latest = P.slice(-3).reverse().map(card).join("");
  return (
    '<div class="hero"><div><h1>Lari lebih jauh, tampil sederhana.</h1>' +
    '<p class="mu">Sepatu dan pakaian lari pilihan dari On, Adidas, Nike, dan Alo.</p>' +
    '<a class="btn" href="#sepatu">Footwear</a> <a class="btn" href="#pakaian">Apparel</a> <a class="btn o" href="#tentang">Tentang kami</a></div>' +
    art(P[0]) +
    '</div><h2>Terbaru</h2><div class="grid">' +
    latest +
    "</div>"
  );
}

function produk() {
  const BL = BR[cat == "s" ? "sepatu" : "pakaian"];
  const SZ =
    cat == "s"
      ? ["40", "41", "42", "43", "44", "45"]
      : ["S", "M", "L", "XL"];

  let l = P.filter(
    (p) =>
      p.t == cat &&
      (!F.q || p.n.toLowerCase().includes(F.q) || p.b.toLowerCase().includes(F.q)) &&
      (!F.g || p.g == F.g || p.g == "u") &&
      (!F.z || p.z.map(String).includes(F.z)) &&
      (!F.b || p.b.toLowerCase() == F.b.toLowerCase()) &&
      (!F.po || (F.po == "1" ? p.po : !p.po)),
  ).sort((a, b) =>
    sort == "asc"
      ? a.p - b.p
      : sort == "desc"
        ? b.p - a.p
        : sort == "new"
          ? b.id - a.id
          : b.pop - a.pop,
  );

  const rd = (k, v, t) =>
    '<label><input type="radio" name="' +
    k +
    '" ' +
    (F[k].toLowerCase() == String(v).toLowerCase() ? "checked" : "") +
    " onclick=\"F." +
    k +
    "='" +
    String(v).replace(/'/g, "\\'") +
    '\';draw()"> ' +
    esc(t || v) +
    "</label>";

  const title = (cat == "s" ? "Footwear" : "Apparel") + (F.b ? " / " + esc(F.b) : "");
  const sizesHtml = SZ.map((z) => rd("z", z)).join("");
  const brandsHtml = BL.map((b) => rd("b", b[1])).join("");
  const gridHtml = l.length
    ? '<div class="grid">' + l.map(card).join("") + "</div>"
    : '<p class="mu">Tidak ada produk yang cocok. Ubah atau reset filter.</p>';

  return (
    '<div class="bar"><h2 style="margin:0 auto 0 0">' +
    title +
    '</h2><select aria-label="Urutkan" onchange="sort=this.value;draw()">' +
    '<option value="asc" ' +
    (sort == "asc" ? "selected" : "") +
    ">Sort by price : low to high</option>" +
    '<option value="desc" ' +
    (sort == "desc" ? "selected" : "") +
    ">Sort by price : high to low</option>" +
    '<option value="new" ' +
    (sort == "new" ? "selected" : "") +
    ">Sort by latest</option>" +
    '<option value="pop" ' +
    (sort == "pop" ? "selected" : "") +
    ">Sort by popularity</option></select></div>" +
    '<div class="shop"><aside class="filt"><div><input type="search" placeholder="Cari produk" value="' +
    esc(F.q) +
    '" oninput="F.q=this.value.toLowerCase();draw(1)"></div>' +
    "<div><h3>Ketersediaan</h3>" +
    rd("po", "0", "Ready Stock") +
    rd("po", "1", "Pre-Order") +
    "</div>" +
    "<div><h3>Gender</h3>" +
    rd("g", "m", "Pria") +
    rd("g", "f", "Wanita") +
    "</div>" +
    "<div><h3>Ukuran</h3>" +
    sizesHtml +
    "</div>" +
    "<div><h3>Brand</h3>" +
    brandsHtml +
    "</div>" +
    '<div><button class="btn o" onclick="F={q:\'\',g:\'\',z:\'\',b:\'\',po:\'\'};draw()">Reset filter</button></div></aside>' +
    "<div>" +
    gridHtml +
    "</div></div>"
  );
}

function detail(id) {
  const p = P.find((x) => x.id == id) || P[0];
  if (!p) {
    return '<p class="mu">Produk tidak ditemukan.</p>';
  }
  const outOfStock = typeof p.stock === "number" && p.stock <= 0;
  const galleryHtml = [0, 1, 2, 3].map(() => art(p)).join("");
  const sizesBtn = p.z
    .map(
      (z) =>
        '<button class="sz ' +
        (pick == z ? "on" : "") +
        '" onclick="pick=\'' +
        String(z).replace(/'/g, "\\'") +
        '\';draw()">' +
        esc(z) +
        "</button>",
    )
    .join("");

  const statusLine = p.po
    ? '<span class="tg" style="background:#000;color:#fff">Pre-Order</span> Estimasi: <b>' +
      esc(p.po_est || "7-14 hari kerja") +
      "</b> &bull; Kuota PO: " +
      (p.stock ?? 0)
    : '<span class="tg">Ready Stock</span> &bull; Stok tersedia: ' + (p.stock ?? 0);

  const actionBtn = outOfStock
    ? '<button class="btn o" style="width:100%;cursor:not-allowed" disabled>' +
      (p.po ? "Kuota Pre-Order Penuh" : "Stok Habis") +
      "</button>"
    : '<button class="btn" style="width:100%" onclick="add(' +
      p.id +
      ')">' +
      (p.po ? "Tambah ke keranjang (Pre-Order)" : "Tambah ke keranjang") +
      "</button>";

  return (
    '<div class="det"><div><div class="gal">' +
    galleryHtml +
    '</div><div class="desc"><b>Deskripsi</b><p>' +
    esc(p.x) +
    "</p></div></div>" +
    '<div><h1 style="font-size:32px">' +
    esc(p.n) +
    '</h1><div class="mu" style="margin-bottom:8px">' +
    esc(p.d) +
    '</div><div style="font-size:14px;margin-bottom:10px">' +
    statusLine +
    '</div><div style="font-weight:800;font-size:22px;margin:8px 0 16px">' +
    rp(p.p) +
    '</div><hr style="border:0;border-top:1px solid var(--ln)"><h2 style="font-size:18px;margin-top:16px">Ukuran</h2>' +
    sizesBtn +
    "<p>" +
    actionBtn +
    '</p><p id="msg" class="mu" role="status"></p></div></div>'
  );
}

function add(id) {
  const p = P.find((x) => x.id == id);
  if (!p) return;
  if (!pick) {
    document.getElementById("msg").textContent =
      "Pilih ukuran terlebih dahulu.";
    return;
  }
  const c = cart.find((x) => x.id == id && x.z == pick);
  const nextQty = (c ? c.q : 0) + 1;
  if (typeof p.stock === "number" && nextQty > p.stock) {
    document.getElementById("msg").textContent =
      "Jumlah melebihi " +
      (p.po ? "kuota PO" : "stok") +
      " yang tersedia (" +
      p.stock +
      ").";
    return;
  }
  if (c) {
    c.q++;
  } else {
    cart.push({ id, z: pick, q: 1 });
  }
  location.hash = "keranjang";
}

const sub = () =>
  cart.reduce((a, c) => {
    const prod = P.find((p) => p.id == c.id);
    return a + (prod ? prod.p * c.q : 0);
  }, 0);

function keranjang() {
  if (!cart.length) {
    return '<h2>Keranjang kosong</h2><p class="mu">Pilih produk untuk mulai berbelanja.</p><a class="btn" href="#produk">Lihat produk</a>';
  }

  const itemsHtml = cart
    .map((c, i) => {
      const p = P.find((x) => x.id == c.id);
      if (!p) return "";
      const poInfo = p.po
        ? " &bull; <b>Pre-Order</b> (Est. " +
          esc(p.po_est || "7-14 hari kerja") +
          ")"
        : "";
      return (
        '<div class="row" style="align-items:center"><span style="width:70px">' +
        art(p) +
        '</span><span style="flex:1"><b>' +
        esc(p.n) +
        '</b><br><span class="mu">Ukuran ' +
        esc(c.z) +
        poInfo +
        '</span></span><span><button class="sz" onclick="q(' +
        i +
        ',-1)">-</button> ' +
        c.q +
        ' <button class="sz" onclick="q(' +
        i +
        ',1)">+</button></span><b>' +
        rp(p.p * c.q) +
        "</b></div>"
      );
    })
    .join("");

  return (
    '<h2>Keranjang</h2><div class="two"><div>' +
    itemsHtml +
    '</div><div class="box"><div class="row"><span>Subtotal</span><span>' +
    rp(sub()) +
    '</span></div><div class="row"><span>Ongkir</span><span>' +
    rp(ONGKIR) +
    '</span></div><div class="row"><b>Total</b><b>' +
    rp(sub() + ONGKIR) +
    '</b></div><p><a class="btn" style="width:100%;text-align:center" href="#checkout">Lanjut ke pembayaran</a></p></div></div>'
  );
}

function q(i, d) {
  const item = cart[i];
  const p = P.find((x) => x.id == item.id);
  const newQty = item.q + d;
  if (newQty < 1) {
    cart.splice(i, 1);
  } else if (!p || typeof p.stock !== "number" || newQty <= p.stock) {
    item.q = newQty;
  }
  draw();
}

function checkout() {
  if (paid) {
    return (
      "<h2>Pesanan tercatat &amp; siap dikirim</h2><p>Terima kasih, " +
      esc(paid.nama) +
      ". Nomor pesanan <b>" +
      esc(paid.no) +
      '</b> telah disimpan ke sistem. Klik tombol di bawah jika jendela WhatsApp belum terbuka.</p><p class="mu">Total ' +
      rp(paid.tot) +
      ", metode " +
      esc(paid.m) +
      '.</p><p><a class="btn" href="' +
      paid.u +
      '" target="_blank" rel="noopener">Buka WhatsApp</a></p><a class="btn o" href="#produk" onclick="paid=null">Belanja lagi</a>'
    );
  }
  if (!cart.length) {
    return keranjang();
  }

  const methodsHtml = ["Transfer bank", "QRIS", "Kartu kredit", "Bayar di tempat"]
    .map(
      (m) =>
        '<label class="opt"><input type="radio" name="pay" ' +
        (pay == m ? "checked" : "") +
        " onclick=\"pay='" +
        m +
        "'\"> " +
        m +
        "</label>",
    )
    .join("");

  const summaryHtml = cart
    .map((c) => {
      const p = P.find((x) => x.id == c.id);
      if (!p) return "";
      const poTag = p.po ? " [Pre-Order]" : "";
      return (
        '<div class="row"><span>' +
        esc(p.n) +
        " (" +
        esc(c.z) +
        ")" +
        poTag +
        " x" +
        c.q +
        "</span><span>" +
        rp(p.p * c.q) +
        "</span></div>"
      );
    })
    .join("");

  return (
    '<h2>Pembayaran</h2><div class="two"><div class="f"><h3 style="margin:0">Data pengiriman</h3>' +
    '<input id="nama" placeholder="Nama lengkap" autocomplete="name">' +
    '<input id="hp" placeholder="Nomor telepon" inputmode="tel">' +
    '<input id="almt" placeholder="Alamat lengkap">' +
    '<input id="kota" placeholder="Kota">' +
    '<select id="kurir"><option>JNE Reguler</option><option>SiCepat</option><option>J&amp;T Express</option></select>' +
    '<h3 style="margin:8px 0 0">Metode pembayaran</h3>' +
    methodsHtml +
    '<p id="err" class="mu" style="color:#b91c1c" role="alert"></p></div>' +
    '<div class="box"><h3 style="margin-top:0">Ringkasan</h3>' +
    summaryHtml +
    '<div class="row"><span>Ongkir</span><span>' +
    rp(ONGKIR) +
    '</span></div><div class="row"><b>Total</b><b>' +
    rp(sub() + ONGKIR) +
    '</b></div><p><button id="btnPay" class="btn" style="width:100%" onclick="bayar()">Pesan lewat WhatsApp</button></p></div></div>'
  );
}

async function bayar() {
  if (isSubmitting) return;

  const v = (id) => document.getElementById(id).value.trim();
  const errEl = document.getElementById("err");
  const btnEl = document.getElementById("btnPay");

  if (!v("nama") || !v("hp") || !v("almt") || !v("kota")) {
    errEl.textContent = "Lengkapi nama, telepon, alamat, dan kota.";
    return;
  }

  errEl.textContent = "";
  isSubmitting = true;
  if (btnEl) {
    btnEl.disabled = true;
    btnEl.textContent = "Menyimpan pesanan...";
  }

  const payload = {
    customer_name: v("nama"),
    phone: v("hp"),
    address: v("almt"),
    city: v("kota"),
    courier: v("kurir"),
    payment_method: pay,
    items: cart.map((c) => ({
      id: c.id,
      size: String(c.z),
      qty: c.q,
    })),
  };

  try {
    const response = await fetch("api/checkout.php", {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify(payload),
    });

    const result = await response.json();

    if (!response.ok || !result.success) {
      throw new Error(result.message || "Gagal memproses pesanan.");
    }

    cart.forEach((c) => {
      const localProd = P.find((p) => p.id == c.id);
      if (localProd && typeof localProd.stock === "number") {
        localProd.stock = Math.max(0, localProd.stock - c.q);
      }
    });

    const lines = result.items
      .map((it) => {
        const poNote = it.is_preorder
          ? " [Pre-Order" + (it.po_estimate ? " - Est. " + it.po_estimate : "") + "]"
          : "";
        return (
          "- " +
          it.name +
          " (ukuran " +
          it.size +
          ")" +
          poNote +
          " x" +
          it.qty +
          " = " +
          rp(it.price * it.qty)
        );
      })
      .join("\n");

    const waText =
      "Halo Makassar Running Gear, saya ingin memesan (" +
      result.order_code +
      "):\n" +
      lines +
      "\nOngkir: " +
      rp(result.shipping_cost) +
      "\nTotal: " +
      rp(result.total) +
      "\n\nNama: " +
      payload.customer_name +
      "\nTelepon: " +
      payload.phone +
      "\nAlamat: " +
      payload.address +
      ", " +
      payload.city +
      "\nKurir: " +
      payload.courier +
      "\nPembayaran: " +
      payload.payment_method;

    paid = {
      nama: payload.customer_name,
      no: result.order_code,
      tot: result.total,
      m: payload.payment_method,
      u: "https://wa.me/" + WA + "?text=" + encodeURIComponent(waText),
    };

    cart = [];
    draw();
    window.open(paid.u, "_blank");
  } catch (err) {
    errEl.textContent = err.message || "Terjadi kesalahan saat menyimpan pesanan.";
    if (btnEl) {
      btnEl.disabled = false;
      btnEl.textContent = "Pesan lewat WhatsApp";
    }
  } finally {
    isSubmitting = false;
  }
}

function tentang() {
  const info = window.STORE_INFO || {
    address: "Jl. Setapak Pengayoman No.4 Blk F21",
    mapsUrl:
      "https://www.google.com/maps/search/?api=1&query=Jl.+Setapak+Pengayoman+No.4+Blk+F21+Makassar",
    mapsEmbedUrl:
      "https://www.google.com/maps?q=Jl.+Setapak+Pengayoman+No.4+Blk+F21+Makassar&output=embed",
  };

  return (
    "<h1>Tentang produk kami</h1>" +
    '<p class="mu" style="max-width:60ch">Makassar Running Gear menjual sepatu dan pakaian lari yang kami coba sendiri di jalan. Kami hanya memilih produk yang nyaman dipakai, tahan lama, dan jelas gunanya.</p>' +
    '<div class="grid" style="margin-top:32px">' +
    '<div class="box"><h2>Sepatu lari</h2><p class="mu">Bantalan empuk untuk jarak jauh dan model ringan untuk latihan kecepatan. Tersedia ukuran 40 sampai 45.</p></div>' +
    '<div class="box"><h2>Pakaian lari</h2><p class="mu">Kaus pendek dan lengan panjang yang cepat kering dan tidak mengganggu gerak. Ukuran S sampai XL.</p></div>' +
    '<div class="box"><h2>Brand</h2><p class="mu">On Cloud, Adidas, Nike, dan Alo. Semua produk asli.</p></div>' +
    "</div>" +
    '<div class="two" style="margin-top:32px">' +
    '<div class="box">' +
    "<h2>Perjalanan sejak 2015</h2>" +
    '<p class="mu">[Kerangka layout profil &amp; sejarah Makassar Running Gear sejak 2015 — akan dilengkapi setelah konfirmasi narasi resmi dari pihak mitra.]</p>' +
    "</div>" +
    '<div class="box">' +
    "<h2>Sponsorship &amp; komunitas lari</h2>" +
    '<p class="mu">[Kerangka layout informasi dukungan &amp; ketentuan pengajuan sponsorship untuk komunitas maupun event lari — akan disesuaikan dengan kebijakan mitra.]</p>' +
    "</div>" +
    "</div>" +
    '<h2 style="margin-top:32px">Cara memilih ukuran</h2>' +
    '<p class="mu" style="max-width:60ch">Ukur panjang kaki di sore hari, lalu pilih ukuran yang menyisakan ruang selebar satu jempol di ujung sepatu. Untuk pakaian, pilih ukuran yang pas di badan tanpa menekan.</p>' +
    '<p><a class="btn" href="#produk">Lihat semua produk</a></p>' +
    '<h2 style="margin-top:32px">Kunjungi toko</h2>' +
    '<p class="mu">' +
    esc(info.address) +
    ", Masale, Kec. Panakkukang, Kota Makassar</p>" +
    '<div class="box" style="padding:0;overflow:hidden;margin-top:12px">' +
    '<iframe title="Lokasi Makassar Running Gear" src="' +
    esc(info.mapsEmbedUrl) +
    '" style="width:100%;height:320px;border:0;display:block" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>' +
    "</div>" +
    '<p style="margin-top:14px"><a class="btn o" href="' +
    esc(info.mapsUrl) +
    '" target="_blank" rel="noopener">Buka lokasi di Google Maps</a></p>'
  );
}

function draw(keep) {
  const h = location.hash.slice(1) || "home";
  const [r, id] = h.split("-");
  const a = document.getElementById("app");
  const f = document.activeElement;
  const fid = keep && f && f.type == "search";

  const routes = {
    home,
    produk,
    sepatu: produk,
    pakaian: produk,
    tentang,
    keranjang,
    checkout,
  };

  const view = routes[r] || (r == "detail" ? () => detail(id) : home);
  a.innerHTML = view();
  nav(h);

  if (fid) {
    const s = a.querySelector("input[type=search]");
    if (s) {
      s.focus();
      s.setSelectionRange(99, 99);
    }
  }
}

function setF() {
  const [r, s] = location.hash.slice(1).split("-");
  if (r == "sepatu" || r == "pakaian" || r == "produk") {
    cat = r == "pakaian" ? "k" : "s";
    const found = BR[r == "pakaian" ? "pakaian" : "sepatu"].find(
      (b) => b[0] == s,
    );
    F = {
      q: "",
      g: "",
      z: "",
      b: found ? found[1] : "",
      po: "",
    };
  }
}

window.addEventListener("hashchange", () => {
  pick = "";
  setF();
  draw();
  scrollTo(0, 0);
});

setF();
draw();