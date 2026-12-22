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

const IC = {
  arrow:
    '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14M13 6l6 6-6 6"/></svg>',
  search:
    '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>',
  check:
    '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12.5 10 17.5 19 7"/></svg>',
  shield:
    '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3 5 6v6c0 4.4 3 7.4 7 9 4-1.6 7-4.6 7-9V6l-7-3z"/><path d="m9 12 2 2 4-4"/></svg>',
  foot:
    '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M3 17c0-3 2-4 4-5l3-4 3 2 4 1c2 .5 4 1.500 4 4v2H3z"/><path d="M3 19h18"/></svg>',
  chat:
    '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12a8 8 0 0 1-11.800 7L4 20l1.200-4.600A8 8 0 1 1 21 12z"/></svg>',
  truck:
    '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M3 6h11v10H3zM14 9h4l3 3v4h-7"/><circle cx="7" cy="17.500" r="1.800"/><circle cx="17" cy="17.500" r="1.800"/></svg>',
};

function art(p) {
  if (!p) return '<div class="img"></div>';
  if (p.img) {
    return (
      '<div class="img"><img src="assets/uploads/products/' +
      encodeURIComponent(p.img) +
      '" alt="' +
      esc(p.n) +
      '" loading="lazy"></div>'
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

function artBadges(p) {
  const b = [];
  if (p.po) b.push('<span class="badge dark">Pre-Order</span>');
  if (typeof p.stock === "number" && p.stock <= 0) {
    b.push('<span class="badge">' + (p.po ? "Kuota penuh" : "Stok habis") + "</span>");
  } else if (typeof p.stock === "number" && p.stock > 0 && p.stock <= 5 && !p.po) {
    b.push('<span class="badge lime">Sisa ' + p.stock + "</span>");
  }
  return b.length ? '<div class="badges">' + b.join("") + "</div>" : "";
}

function crumbs(list) {
  return (
    '<nav class="crumbs" aria-label="Breadcrumb">' +
    list
      .map((c, i) =>
        c[1] ? '<a href="' + c[1] + '">' + esc(c[0]) + "</a>" : "<span>" + esc(c[0]) + "</span>",
      )
      .join("<i>&rarr;</i>") +
    "</nav>"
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
let F = { q: "", g: "", z: "", b: "", po: "", pr: "" };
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
      '<svg class="caret" viewBox="0 0 10 10" fill="currentColor"><path d="M1 3l4 4 4-4z"/></svg></a><div class="menu">' +
      '<a href="#' +
      k +
      '">Semua ' +
      l +
      "</a>" +
      items +
      "</div></div>"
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
    '">Tentang</a>';

  const cc = document.getElementById("cartCount");
  if (cc) {
    cc.textContent = totalQty || "";
    cc.dataset.n = String(totalQty);
  }
  const hd = document.getElementById("siteHeader");
  if (hd) {
    hd.classList.remove("open");
    const bg = document.getElementById("burger");
    if (bg) bg.setAttribute("aria-expanded", "false");
  }
}

function card(p) {
  const gender = { m: "Pria", f: "Wanita", u: "Unisex" }[p.g] || "";
  const sizes = p.z && p.z.length ? p.z.length + " ukuran" : "";
  return (
    '<a class="card" href="#detail-' +
    p.id +
    '">' +
    '<div class="imgwrap" style="position:relative">' +
    artBadges(p) +
    art(p) +
    '</div><div class="meta"><div class="n">' +
    esc(p.n) +
    '</div><span class="sub">' +
    esc(p.d) +
    '</span><span class="sub">' +
    esc([p.b, gender].filter(Boolean).join(" · ")) +
    '</span><span class="sub">' +
    esc(sizes) +
    '</span></div><div class="foot"><span class="p">' +
    rp(p.p) +
    '</span><span class="cta">Lihat detail</span></div></a>'
  );
}

function home() {
  if (!P.length) {
    return '<div class="page"><h1>Makassar Running Gear</h1><p class="mu">Belum ada produk di katalog.</p></div>';
  }
  const hero = P.find((x) => x.t == "s" && x.img) || P.find((x) => x.img) || P[0];
  const shoe = P.find((x) => x.t == "s" && x.img) || P.find((x) => x.t == "s");
  const tee = P.find((x) => x.t == "k" && x.img) || P.find((x) => x.t == "k");
  const latest = P.slice(-4).reverse().map(card).join("");
  const nShoes = P.filter((x) => x.t == "s").length;
  const nApparel = P.filter((x) => x.t == "k").length;
  const brands = new Set(P.map((x) => x.b)).size;

  return (
    '<section class="hero"><div class="hero-copy">' +
    '<span class="eyebrow">Running store · Makassar</span>' +
    "<h1>Lari lebih jauh, <mark>tampil</mark> sederhana.</h1>" +
    '<p class="lead">Sepatu dan pakaian lari pilihan dari On, Adidas, Nike, dan Alo. Dipilih karena nyaman dipakai, tahan lama, dan jelas gunanya.</p>' +
    '<div class="hero-actions"><a class="btn lime" href="#sepatu">Belanja Footwear ' +
    IC.arrow.replace("<svg", '<svg width="16" height="16"') +
    '</a><a class="btn o" href="#pakaian">Apparel</a></div>' +
    '<div class="hero-meta"><div><b>' +
    P.length +
    "</b><span>Produk</span></div><div><b>" +
    brands +
    "</b><span>Brand</span></div><div><b>100%</b><span>Original</span></div></div></div>" +
    '<div class="hero-visual">' +
    art(hero) +
    '<div class="hero-tag"><div><span class="mu">Pilihan utama</span><b>' +
    esc(hero.n) +
    "</b>" +
    rp(hero.p) +
    '</div><a href="#detail-' +
    hero.id +
    '">Lihat detail</a></div></div></section>' +
    '<section class="section"><div class="cats">' +
    '<a class="cat" href="#sepatu">' +
    (shoe ? art(shoe) : "") +
    '<div><h3>Footwear</h3><p>' +
    nShoes +
    ' sepatu lari untuk jarak jauh, latihan cepat, dan trail.</p></div><span class="go">Lihat koleksi <span>' +
    IC.arrow +
    "</span></span></a>" +
    '<a class="cat lime" href="#pakaian">' +
    (tee ? art(tee) : "") +
    '<div><h3>Apparel</h3><p>' +
    nApparel +
    ' pakaian lari ringan yang cepat kering dan tidak mengganggu gerak.</p></div><span class="go">Lihat koleksi <span>' +
    IC.arrow +
    "</span></span></a></div></section>" +
    '<section class="section tint" style="padding-top:clamp(36px,5vw,64px);padding-bottom:clamp(36px,5vw,72px)"><div class="section-head"><h2>Terbaru</h2><a class="link" href="#produk">Lihat semua</a></div><div class="grid four">' +
    latest +
    "</div></section>" +
    '<section class="section" style="padding-top:0;padding-bottom:clamp(36px,5vw,64px)"><div class="values">' +
    '<div class="value">' +
    IC.shield +
    "<h3>100% original</h3><p>Semua produk asli dari brand resmi.</p></div>" +
    '<div class="value">' +
    IC.foot +
    "<h3>Dicoba sendiri</h3><p>Kami hanya memilih yang nyaman di jalan.</p></div>" +
    '<div class="value">' +
    IC.chat +
    "<h3>Pesan via WhatsApp</h3><p>Checkout cepat, pesanan tercatat otomatis.</p></div>" +
    '<div class="value">' +
    IC.truck +
    "<h3>Kirim ke mana saja</h3><p>Pilih kurir JNE, SiCepat, atau J&amp;T.</p></div>" +
    "</div></section>"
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
      (!F.po || (F.po == "1" ? p.po : !p.po)) &&
      (!F.pr || p.p <= Number(F.pr)),
  ).sort((a, b) =>
    sort == "asc"
      ? a.p - b.p
      : sort == "desc"
        ? b.p - a.p
        : sort == "new"
          ? b.id - a.id
          : b.pop - a.pop,
  );

  const sel = (key, label, opts) =>
    '<label class="sel' +
    (F[key] ? " active" : "") +
    '"><select aria-label="' +
    esc(label) +
    "\" onchange=\"F." +
    key +
    '=this.value;draw()">' +
    '<option value="">' +
    esc(label) +
    "</option>" +
    opts
      .map(
        (o) =>
          '<option value="' +
          esc(o[0]) +
          '" ' +
          (String(F[key]).toLowerCase() == String(o[0]).toLowerCase() ? "selected" : "") +
          ">" +
          esc(o[1]) +
          "</option>",
      )
      .join("") +
    "</select></label>";

  const catName = cat == "s" ? "Footwear" : "Apparel";
  const crumbList = [["Home", "#home"], [catName, F.b ? "#" + (cat == "s" ? "sepatu" : "pakaian") : null]];
  if (F.b) crumbList.push([F.b, null]);

  const active = F.q || F.g || F.z || F.b || F.po || F.pr;

  const gridHtml = l.length
    ? l.map(card).join("")
    : '<div class="empty"><h2>Produk tidak ditemukan</h2><p>Coba ubah kata kunci atau reset filter.</p></div>';

  return (
    crumbs(crumbList) +
    '<div class="page-head"><h1>' +
    (F.b ? esc(F.b) + " " : "") +
    (cat == "s" ? "Sepatu Lari" : "Pakaian Lari") +
    '</h1><div class="count">' +
    catName +
    "<br>&mdash; <b>" +
    l.length +
    " hasil</b></div></div>" +
    '<div class="filterbar">' +
    '<label class="search">' +
    IC.search +
    '<input type="search" placeholder="Cari produk" aria-label="Cari produk" value="' +
    esc(F.q) +
    '" oninput="F.q=this.value.toLowerCase();draw(1)"></label>' +
    sel("b", "Brand", BL.map((b) => [b[1], b[1]])) +
    sel("g", "Gender", [["m", "Pria"], ["f", "Wanita"]]) +
    sel("z", "Ukuran", SZ.map((z) => [z, cat == "s" ? "EU " + z : z])) +
    sel("pr", "Harga", [
      ["500000", "Di bawah Rp 500 rb"],
      ["1000000", "Di bawah Rp 1 jt"],
      ["2000000", "Di bawah Rp 2 jt"],
      ["3000000", "Di bawah Rp 3 jt"],
    ]) +
    sel("po", "Ketersediaan", [["0", "Ready Stock"], ["1", "Pre-Order"]]) +
    (active
      ? '<button class="reset" onclick="F={q:\'\',g:\'\',z:\'\',b:\'\',po:\'\',pr:\'\'};draw()">Reset</button>'
      : "") +
    '<span class="spacer"></span>' +
    '<label class="sel"><select aria-label="Urutkan" onchange="sort=this.value;draw()">' +
    [
      ["asc", "Harga: rendah ke tinggi"],
      ["desc", "Harga: tinggi ke rendah"],
      ["new", "Terbaru"],
      ["pop", "Terpopuler"],
    ]
      .map((o) => '<option value="' + o[0] + '" ' + (sort == o[0] ? "selected" : "") + ">" + o[1] + "</option>")
      .join("") +
    "</select></label></div>" +
    '<div class="grid pad">' +
    gridHtml +
    "</div>"
  );
}

function detail(id) {
  const p = P.find((x) => x.id == id) || P[0];
  if (!p) {
    return '<div class="page"><p class="mu">Produk tidak ditemukan.</p></div>';
  }
  const outOfStock = typeof p.stock === "number" && p.stock <= 0;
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
    ? '<span class="badge dark">Pre-Order</span><span>Estimasi <b>' +
      esc(p.po_est || "7-14 hari kerja") +
      "</b> &bull; Kuota " +
      (p.stock ?? 0) +
      "</span>"
    : '<span class="badge lime">Ready Stock</span><span>' +
      (p.stock ?? 0) +
      " tersedia</span>";

  const actionBtn = outOfStock
    ? '<button class="btn o block" disabled>' + (p.po ? "Kuota Pre-Order Penuh" : "Stok Habis") + "</button>"
    : '<button class="btn block" style="padding:17px" onclick="add(' +
      p.id +
      ')">' +
      (p.po ? "Tambah ke keranjang (Pre-Order)" : "Tambah ke keranjang") +
      "</button>";

  const catName = p.t == "s" ? "Footwear" : "Apparel";
  const catHash = p.t == "s" ? "#sepatu" : "#pakaian";
  const related = P.filter((x) => x.t == p.t && x.id != p.id)
    .slice(0, 4)
    .map(card)
    .join("");

  return (
    crumbs([["Home", "#home"], [catName, catHash], [p.n, null]]) +
    '<div class="det"><div>' +
    '<div style="position:relative">' +
    artBadges(p) +
    art(p) +
    '</div></div><div class="buy"><div class="brand">' +
    esc(p.b) +
    "</div><h1>" +
    esc(p.n) +
    '</h1><div class="mu">' +
    esc(p.d) +
    '</div><div class="price">' +
    rp(p.p) +
    '</div><div class="status">' +
    statusLine +
    '</div><hr class="rule"><div class="label-row"><span>Pilih ukuran</span><span class="mu" style="font-weight:400;font-size:13px">' +
    (p.t == "s" ? "EU" : "") +
    '</span></div><div class="sizes">' +
    sizesBtn +
    "</div>" +
    actionBtn +
    '<p id="msg" class="msg" role="status"></p>' +
    '<hr class="rule"><div class="desc"><h3>Deskripsi</h3><p>' +
    esc(p.x) +
    "</p></div></div></div>" +
    (related
      ? '<section class="section tint"><div class="section-head"><h2>Produk serupa</h2><a class="link" href="' +
        catHash +
        '">Lihat semua</a></div><div class="grid four">' +
        related +
        "</div></section>"
      : "")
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
    return (
      crumbs([["Home", "#home"], ["Keranjang", null]]) +
      '<div class="page"><div class="empty" style="padding:96px 0"><h2>Keranjang kosong</h2><p>Pilih produk untuk mulai berbelanja.</p><a class="btn" href="#produk">Lihat produk</a></div></div>'
    );
  }

  const itemsHtml = cart
    .map((c, i) => {
      const p = P.find((x) => x.id == c.id);
      if (!p) return "";
      const poInfo = p.po ? " &bull; Pre-Order (Est. " + esc(p.po_est || "7-14 hari kerja") + ")" : "";
      return (
        '<div class="line-item">' +
        art(p) +
        '<div class="info"><b>' +
        esc(p.n) +
        "</b><span>" +
        esc(p.d) +
        "<br>Ukuran " +
        esc(c.z) +
        poInfo +
        '</span></div><div class="amt"><b>' +
        rp(p.p * c.q) +
        '</b><div class="qty"><button aria-label="Kurangi" onclick="q(' +
        i +
        ',-1)">&minus;</button><span>' +
        c.q +
        '</span><button aria-label="Tambah" onclick="q(' +
        i +
        ',1)">+</button></div></div></div>'
      );
    })
    .join("");

  return (
    crumbs([["Home", "#home"], ["Keranjang", null]]) +
    '<div class="page-head"><h1>Keranjang</h1><div class="count"><b>' +
    cart.reduce((a, c) => a + c.q, 0) +
    " item</b></div></div>" +
    '<div class="page"><div class="two"><div>' +
    itemsHtml +
    '</div><div class="box sticky"><h3 style="margin-bottom:8px;font-size:17px">Ringkasan</h3><div class="row"><span>Subtotal</span><span>' +
    rp(sub()) +
    '</span></div><div class="row"><span>Ongkir</span><span>' +
    rp(ONGKIR) +
    '</span></div><div class="row total"><b>Total</b><b>' +
    rp(sub() + ONGKIR) +
    '</b></div><a class="btn block" style="margin-top:14px;padding:16px" href="#checkout">Lanjut ke pembayaran</a></div></div></div>'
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
      '<div class="page"><div class="success"><div class="tick">' +
      IC.check +
      "</div><h1 style=\"font-size:34px\">Pesanan tercatat</h1><p>Terima kasih, " +
      esc(paid.nama) +
      ". Nomor pesanan <b>" +
      esc(paid.no) +
      '</b> telah disimpan ke sistem. Klik tombol di bawah jika jendela WhatsApp belum terbuka.</p><p class="mu">Total ' +
      rp(paid.tot) +
      ", metode " +
      esc(paid.m) +
      '.</p><p style="display:flex;gap:10px;justify-content:center;flex-wrap:wrap;margin-top:24px"><a class="btn lime" href="' +
      paid.u +
      '" target="_blank" rel="noopener">Buka WhatsApp</a><a class="btn o" href="#produk" onclick="paid=null">Belanja lagi</a></p></div></div>'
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
        " &times;" +
        c.q +
        "</span><span>" +
        rp(p.p * c.q) +
        "</span></div>"
      );
    })
    .join("");

  return (
    crumbs([["Home", "#home"], ["Keranjang", "#keranjang"], ["Pembayaran", null]]) +
    '<div class="page-head"><h1>Pembayaran</h1></div>' +
    '<div class="page"><div class="two"><div class="f"><h3 style="font-size:17px;margin-bottom:2px">Data pengiriman</h3>' +
    '<input id="nama" placeholder="Nama lengkap" autocomplete="name">' +
    '<input id="hp" placeholder="Nomor telepon" inputmode="tel" autocomplete="tel">' +
    '<input id="almt" placeholder="Alamat lengkap" autocomplete="street-address">' +
    '<input id="kota" placeholder="Kota">' +
    '<select id="kurir"><option>JNE Reguler</option><option>SiCepat</option><option>J&amp;T Express</option></select>' +
    '<h3 style="font-size:17px;margin:16px 0 2px">Metode pembayaran</h3>' +
    methodsHtml +
    '<p id="err" class="err" role="alert"></p></div>' +
    '<div class="box sticky"><h3 style="margin-bottom:8px;font-size:17px">Ringkasan</h3>' +
    summaryHtml +
    '<div class="row"><span>Ongkir</span><span>' +
    rp(ONGKIR) +
    '</span></div><div class="row total"><b>Total</b><b>' +
    rp(sub() + ONGKIR) +
    '</b></div><button id="btnPay" class="btn lime block" style="margin-top:14px;padding:16px" onclick="bayar()">Pesan lewat WhatsApp</button></div></div></div>'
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
    crumbs([["Home", "#home"], ["Tentang", null]]) +
    '<div class="about-hero"><span class="eyebrow">Tentang kami</span><h1>Lari tanpa ribet.</h1>' +
    '<p>Makassar Running Gear menjual sepatu dan pakaian lari yang kami coba sendiri di jalan. Kami hanya memilih produk yang nyaman dipakai, tahan lama, dan jelas gunanya.</p></div>' +
    '<section class="section"><div class="tri">' +
    '<div class="box"><h2>Sepatu lari</h2><p class="mu">Bantalan empuk untuk jarak jauh dan model ringan untuk latihan kecepatan. Tersedia ukuran 40 sampai 45.</p></div>' +
    '<div class="box"><h2>Pakaian lari</h2><p class="mu">Kaus pendek dan lengan panjang yang cepat kering dan tidak mengganggu gerak. Ukuran S sampai XL.</p></div>' +
    '<div class="box"><h2>Brand</h2><p class="mu">On Cloud, Adidas, Nike, dan Alo. Semua produk asli.</p></div>' +
    "</div>" +
    '<div class="two" style="margin-top:16px;grid-template-columns:1fr 1fr;gap:16px">' +
    '<div class="box">' +
    "<h2>Perjalanan sejak 2015</h2>" +
    '<p class="mu">[Kerangka layout profil &amp; sejarah Makassar Running Gear sejak 2015 — akan dilengkapi setelah konfirmasi narasi resmi dari pihak mitra.]</p>' +
    "</div>" +
    '<div class="box">' +
    "<h2>Sponsorship &amp; komunitas lari</h2>" +
    '<p class="mu">[Kerangka layout informasi dukungan &amp; ketentuan pengajuan sponsorship untuk komunitas maupun event lari — akan disesuaikan dengan kebijakan mitra.]</p>' +
    "</div></div></section>" +
    '<section class="section tint"><h2>Cara memilih ukuran</h2>' +
    '<p style="max-width:60ch;color:#555">Ukur panjang kaki di sore hari, lalu pilih ukuran yang menyisakan ruang selebar satu jempol di ujung sepatu. Untuk pakaian, pilih ukuran yang pas di badan tanpa menekan.</p>' +
    '<a class="btn" href="#produk">Lihat semua produk</a></section>' +
    '<section class="section"><div class="section-head"><div><h2 style="margin-bottom:6px">Kunjungi toko</h2><p class="mu" style="margin:0">' +
    esc(info.address) +
    ", Masale, Kec. Panakkukang, Kota Makassar</p></div>" +
    '<a class="btn o" href="' +
    esc(info.mapsUrl) +
    '" target="_blank" rel="noopener">Buka di Google Maps</a></div>' +
    '<div class="map"><iframe title="Lokasi Makassar Running Gear" src="' +
    esc(info.mapsEmbedUrl) +
    '" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe></div></section>'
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
      pr: "",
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

const burger = document.getElementById("burger");
if (burger) {
  burger.addEventListener("click", () => {
    const hd = document.getElementById("siteHeader");
    const open = hd.classList.toggle("open");
    burger.setAttribute("aria-expanded", open ? "true" : "false");
  });
}

const searchBtn = document.getElementById("searchBtn");
if (searchBtn) {
  searchBtn.addEventListener("click", () => {
    setTimeout(() => {
      const s = document.querySelector("#app input[type=search]");
      if (s) s.focus();
    }, 60);
  });
}