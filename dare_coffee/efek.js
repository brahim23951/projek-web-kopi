/* =========================================================
   efek.js — Dare Coffee
   Menjalankan semua efek visual yang didefinisikan di efek.css:
   1. Reveal-on-scroll untuk kartu/kotak/tabel
   2. Hover lift otomatis untuk kartu & kotak
   3. Ripple efek klik di tombol/link aksi
   4. Toast notifikasi (dipicu antar-halaman lewat sessionStorage)
   5. Dekorasi mengambang (biji kopi / uap) yang subtle
   ========================================================= */

document.addEventListener('DOMContentLoaded', function () {

  /* ---------- 1 & 2. Tandai elemen untuk reveal + hover lift ---------- */
  var selectorReveal = [
    '.pcard', '.box', '.summary-card', '.qris-box', '.cart-item',
    '.info-grid', '.form-box', '.auth-box', '.login-box', '.hero',
    'table'
  ].join(', ');

  document.querySelectorAll(selectorReveal).forEach(function (el, i) {
    el.classList.add('df-reveal');
    el.style.transitionDelay = Math.min(i * 60, 300) + 'ms';
  });

  var selectorLift = [
    '.pcard', '.box', '.summary-card', '.qris-box', '.cart-item'
  ].join(', ');
  document.querySelectorAll(selectorLift).forEach(function (el) {
    el.classList.add('df-hover-lift');
  });

  if ('IntersectionObserver' in window) {
    var observer = new IntersectionObserver(function (entries) {
      entries.forEach(function (entry) {
        if (entry.isIntersecting) {
          entry.target.classList.add('df-in');
          observer.unobserve(entry.target);
        }
      });
    }, { threshold: 0.08 });

    document.querySelectorAll('.df-reveal').forEach(function (el) {
      observer.observe(el);
    });
  } else {
    // Fallback: langsung tampilkan semua kalau browser tidak mendukung
    document.querySelectorAll('.df-reveal').forEach(function (el) {
      el.classList.add('df-in');
    });
  }

  /* ---------- 3. Ripple efek klik ---------- */
  var selectorRipple = [
    'button', '.btn', '.btn-mini', '.btn-wa', '.btn-nav',
    '.btn-back', 'a.btn', 'input[type="submit"]'
  ].join(', ');

  document.querySelectorAll(selectorRipple).forEach(function (el) {
    el.classList.add('df-ripple-host');
  });

  document.addEventListener('click', function (e) {
    var host = e.target.closest(selectorRipple);
    if (!host) return;

    var rect = host.getBoundingClientRect();
    var ripple = document.createElement('span');
    var size = Math.max(rect.width, rect.height);

    ripple.className = 'df-ripple';
    ripple.style.width = ripple.style.height = size + 'px';
    ripple.style.left = (e.clientX - rect.left - size / 2) + 'px';
    ripple.style.top = (e.clientY - rect.top - size / 2) + 'px';

    host.appendChild(ripple);
    setTimeout(function () { ripple.remove(); }, 600);
  });

  /* ---------- 4. Toast notifikasi ---------- */
  var wrap = document.getElementById('df-toast-wrap');
  if (!wrap) {
    wrap = document.createElement('div');
    wrap.id = 'df-toast-wrap';
    document.body.appendChild(wrap);
  }

  window.showToast = function (message, durasi) {
    durasi = durasi || 2400;
    var toast = document.createElement('div');
    toast.className = 'df-toast';
    toast.textContent = message;
    wrap.appendChild(toast);

    setTimeout(function () {
      toast.classList.add('df-toast-out');
      setTimeout(function () { toast.remove(); }, 300);
    }, durasi);
  };

  // Tampilkan toast yang "dititipkan" dari halaman sebelumnya (mis. setelah redirect)
  var pesanTitipan = sessionStorage.getItem('df_toast');
  if (pesanTitipan) {
    window.showToast(pesanTitipan);
    sessionStorage.removeItem('df_toast');
  }

  // Titipkan toast otomatis untuk aksi keranjang & perubahan status
  document.querySelectorAll('a[href*="keranjang_add.php"]').forEach(function (a) {
    a.addEventListener('click', function () {
      sessionStorage.setItem('df_toast', '☕ Ditambahkan ke keranjang!');
    });
  });
  document.querySelectorAll('a[href*="keranjang_hapus.php"]').forEach(function (a) {
    a.addEventListener('click', function () {
      sessionStorage.setItem('df_toast', '🗑️ Item dihapus dari keranjang');
    });
  });
  document.querySelectorAll('.status-select').forEach(function (sel) {
    sel.addEventListener('change', function () {
      sessionStorage.setItem('df_toast', '✅ Status pesanan diperbarui: ' + sel.value);
    });
  });

  /* ---------- 5. Dekorasi mengambang (biji kopi / uap) ---------- */
  var decor = document.createElement('div');
  decor.id = 'df-decor';

  var simbol = ['☕', '🫘', '☁️'];
  var jumlah = window.innerWidth < 700 ? 4 : 7;

  for (var i = 0; i < jumlah; i++) {
    var item = document.createElement('span');
    item.className = 'df-decor-item';
    item.textContent = simbol[i % simbol.length];
    item.style.left = (Math.random() * 96) + 'vw';
    item.style.animationDuration = (14 + Math.random() * 12) + 's';
    item.style.animationDelay = (Math.random() * 14) + 's';
    item.style.fontSize = (16 + Math.random() * 14) + 'px';
    decor.appendChild(item);
  }
  document.body.prepend(decor);

  /* ---------- 6. Progress bar scroll ---------- */
  var progress = document.createElement('div');
  progress.id = 'df-progress';
  document.body.appendChild(progress);

  function updateProgress() {
    var h = document.documentElement;
    var scrollTop = h.scrollTop || document.body.scrollTop;
    var scrollHeight = (h.scrollHeight || document.body.scrollHeight) - h.clientHeight;
    var pct = scrollHeight > 0 ? (scrollTop / scrollHeight) * 100 : 0;
    progress.style.width = pct + '%';
  }
  window.addEventListener('scroll', updateProgress, { passive: true });
  updateProgress();

  /* ---------- 7. Blob gradient lembut di hero ---------- */
  var heroSection = document.querySelector('.hero');
  if (heroSection) {
    var blobData = [
      { top: '-70px', left: '6%', size: '260px', color: 'rgba(201,123,42,.55)', delay: '0s' },
      { top: '45%', right: '3%', size: '220px', color: 'rgba(232,164,74,.45)', delay: '2.2s' }
    ];
    blobData.forEach(function (b) {
      var blob = document.createElement('div');
      blob.className = 'df-blob';
      blob.style.width = b.size;
      blob.style.height = b.size;
      blob.style.background = b.color;
      if (b.top) blob.style.top = b.top;
      if (b.left) blob.style.left = b.left;
      if (b.right) blob.style.right = b.right;
      blob.style.animationDelay = b.delay;
      heroSection.appendChild(blob);
    });
  }

  /* ---------- 8. Reveal kata demi kata pada judul hero ---------- */
  function wrapWords(el) {
    Array.prototype.slice.call(el.childNodes).forEach(function (node) {
      if (node.nodeType === 3) {
        var frag = document.createDocumentFragment();
        node.textContent.split(/(\s+)/).forEach(function (part) {
          if (part.trim() === '') {
            frag.appendChild(document.createTextNode(part));
          } else {
            var span = document.createElement('span');
            span.className = 'df-word';
            span.textContent = part;
            frag.appendChild(span);
          }
        });
        node.parentNode.replaceChild(frag, node);
      } else if (node.nodeType === 1) {
        wrapWords(node);
      }
    });
  }

  var heroTitle = document.querySelector('.hero h1');
  if (heroTitle) {
    wrapWords(heroTitle);
    var wDelay = 0;
    heroTitle.querySelectorAll('.df-word').forEach(function (w) {
      w.style.animationDelay = wDelay + 'ms';
      wDelay += 70;
    });
  }

  /* ---------- 9. Count-up angka statistik hero ---------- */
  document.querySelectorAll('.hero-stat strong').forEach(function (el) {
    var raw = el.textContent.trim();
    var match = raw.match(/([\d.,]+)/);
    if (!match) return;
    var numStr = match[1].replace(',', '.');
    var suffix = raw.replace(match[1], '');
    var isDecimal = numStr.indexOf('.') !== -1;
    var target = parseFloat(numStr);
    if (isNaN(target)) return;

    var steps = 30, count = 0, current = 0;
    var increment = target / steps;
    el.textContent = (isDecimal ? '0.0' : '0') + suffix;

    var timer = setInterval(function () {
      count++;
      current += increment;
      var display = count >= steps ? target : current;
      el.textContent = (isDecimal ? display.toFixed(1) : Math.round(display)) + suffix;
      if (count >= steps) clearInterval(timer);
    }, 1000 / steps);
  });

  /* ---------- 10. Shimmer otomatis: badge promo & stok rendah ---------- */
  document.querySelectorAll('.promo-tag, .stok-badge.low').forEach(function (el) {
    el.classList.add('df-shimmer');
  });

  /* ---------- 11. Tilt 3D halus pada gambar utama hero (khusus desktop) ---------- */
  if (window.matchMedia('(hover: hover) and (pointer: fine)').matches) {
    var tiltImg = document.querySelector('.hero-img-main');
    if (tiltImg) {
      tiltImg.classList.add('df-tilt');
      tiltImg.addEventListener('mousemove', function (e) {
        var rect = tiltImg.getBoundingClientRect();
        var x = (e.clientX - rect.left) / rect.width - 0.5;
        var y = (e.clientY - rect.top) / rect.height - 0.5;
        tiltImg.style.transform = 'perspective(700px) rotateY(' + (x * 8) + 'deg) rotateX(' + (-y * 8) + 'deg) scale(1.02)';
      });
      tiltImg.addEventListener('mouseleave', function () {
        tiltImg.style.transform = '';
      });
    }
  }

  /* ---------- 12. Menu mobile (hamburger) ---------- */
  (function () {
    var header = document.querySelector('header');
    if (!header) return;
    var inner = header.querySelector('.header-inner');
    var nav = header.querySelector('nav');
    if (!inner || !nav) return;

    var btn = document.createElement('button');
    btn.type = 'button';
    btn.className = 'df-hamburger';
    btn.setAttribute('aria-label', 'Buka menu');
    btn.innerHTML = '<span></span><span></span><span></span>';
    inner.appendChild(btn);

    function closeNav() {
      nav.classList.remove('df-nav-open');
      btn.classList.remove('df-active');
      document.body.classList.remove('df-noscroll');
    }

    btn.addEventListener('click', function (e) {
      e.stopPropagation();
      var willOpen = !nav.classList.contains('df-nav-open');
      nav.classList.toggle('df-nav-open', willOpen);
      btn.classList.toggle('df-active', willOpen);
      document.body.classList.toggle('df-noscroll', willOpen);
    });

    nav.querySelectorAll('a').forEach(function (a) {
      a.addEventListener('click', closeNav);
    });

    document.addEventListener('click', function (e) {
      if (!header.contains(e.target)) closeNav();
    });

    window.addEventListener('resize', function () {
      if (window.innerWidth > 760) closeNav();
    });
  })();

  /* ---------- 13. Fade + blur-up saat gambar dimuat ---------- */
  document.querySelectorAll('.pcard-img img, .hero-img-main').forEach(function (img) {
    img.classList.add('df-img-fade');
    if (img.complete && img.naturalWidth > 0) {
      img.classList.add('df-img-loaded');
    } else {
      img.addEventListener('load', function () { img.classList.add('df-img-loaded'); });
    }
  });

  /* ---------- 14. Tombol kembali ke atas ---------- */
  var topBtn = document.createElement('button');
  topBtn.id = 'df-top-btn';
  topBtn.type = 'button';
  topBtn.setAttribute('aria-label', 'Kembali ke atas');
  topBtn.innerHTML = '↑';
  document.body.appendChild(topBtn);
  topBtn.addEventListener('click', function () {
    window.scrollTo({ top: 0, behavior: 'smooth' });
  });
  window.addEventListener('scroll', function () {
    topBtn.classList.toggle('df-show', window.scrollY > 420);
  }, { passive: true });

  /* ---------- 15. Glow pada tombol-tombol utama ---------- */
  document.querySelectorAll(
    '.btn-hero-primary, .btn-add-cart, .btn-nav, button[type="submit"], input[type="submit"]'
  ).forEach(function (el) {
    el.classList.add('df-glow-host');
  });

  /* ---------- 16. Bump ikon keranjang saat produk ditambahkan ---------- */
  document.querySelectorAll('a[href*="keranjang_add.php"]').forEach(function (a) {
    a.addEventListener('click', function () {
      sessionStorage.setItem('df_cart_bump', '1');
    });
  });
  if (sessionStorage.getItem('df_cart_bump')) {
    var cartLink = document.querySelector('.btn-cart, .fab-cart');
    if (cartLink) {
      cartLink.classList.add('df-cart-bump');
      setTimeout(function () { cartLink.classList.remove('df-cart-bump'); }, 550);
    }
    sessionStorage.removeItem('df_cart_bump');
  }

  /* ---------- 17. Transisi halus saat berpindah halaman ---------- */
  document.querySelectorAll(
    'a[href]:not([target="_blank"]):not([href^="#"]):not([href^="http"]):not([href^="mailto:"]):not([href^="tel:"]):not([onclick])'
  ).forEach(function (a) {
    a.addEventListener('click', function (e) {
      if (e.defaultPrevented || e.metaKey || e.ctrlKey || e.shiftKey) return;
      var url = a.getAttribute('href');
      if (!url) return;
      e.preventDefault();
      document.body.classList.add('df-leaving');
      setTimeout(function () { window.location.href = url; }, 200);
    });
  });

});
