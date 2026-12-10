/* Ranaya Outdoor — interaksi ringan (tanpa framework) */
document.addEventListener('DOMContentLoaded', function () {
    // Toggle navigasi mobile & sidebar admin
    document.querySelectorAll('[data-toggle]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var t = document.querySelector(btn.dataset.toggle);
            if (t) t.classList.toggle('open');
        });
    });

    // Modal
    document.querySelectorAll('[data-modal]').forEach(function (btn) {
        btn.addEventListener('click', function (e) {
            e.preventDefault();
            var m = document.getElementById(btn.dataset.modal);
            if (m) m.classList.add('open');
        });
    });
    document.querySelectorAll('.modal').forEach(function (m) {
        m.addEventListener('click', function (e) {
            if (e.target === m || e.target.closest('[data-close]')) m.classList.remove('open');
        });
    });
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') document.querySelectorAll('.modal.open').forEach(function (m) { m.classList.remove('open'); });
    });

    // Konfirmasi sebelum submit
    document.querySelectorAll('form[data-confirm]').forEach(function (f) {
        f.addEventListener('submit', function (e) {
            if (!confirm(f.dataset.confirm)) e.preventDefault();
        });
    });

    // Tombol jumlah +/-
    document.querySelectorAll('.qty').forEach(function (q) {
        var input = q.querySelector('input');
        q.querySelectorAll('button').forEach(function (b) {
            b.addEventListener('click', function () {
                var v = parseInt(input.value || '1', 10) + parseInt(b.dataset.step, 10);
                var min = parseInt(input.min || '1', 10), max = parseInt(input.max || '999', 10);
                input.value = Math.max(min, Math.min(max, v));
                input.dispatchEvent(new Event('input', { bubbles: true }));
            });
        });
    });

    // Nama berkas pada dropzone
    document.querySelectorAll('.dropzone input[type=file]').forEach(function (inp) {
        inp.addEventListener('change', function () {
            var lbl = inp.closest('.dropzone').querySelector('[data-filename]');
            if (lbl && inp.files.length) lbl.textContent = inp.files[0].name;
        });
    });

    // Hitung mundur batas pembayaran
    document.querySelectorAll('[data-countdown]').forEach(function (el) {
        var end = parseInt(el.dataset.countdown, 10) * 1000;
        function tick() {
            var s = Math.max(0, Math.floor((end - Date.now()) / 1000));
            el.textContent = String(Math.floor(s / 60)).padStart(2, '0') + ':' + String(s % 60).padStart(2, '0');
            if (s <= 0) { clearInterval(t); setTimeout(function () { location.reload(); }, 1500); }
        }
        var t = setInterval(tick, 1000); tick();
    });

    // Estimasi biaya di halaman detail produk
    var est = document.getElementById('form-booking');
    if (est) {
        var harga = parseInt(est.dataset.harga, 10);
        var fmt = function (n) { return 'Rp' + n.toLocaleString('id-ID'); };
        var hitung = function () {
            var m = new Date(est.querySelector('[name=tanggal_mulai]').value);
            var s = new Date(est.querySelector('[name=tanggal_selesai]').value);
            var j = parseInt(est.querySelector('[name=jumlah]').value || '1', 10);
            var d = Math.round((s - m) / 86400000);
            d = isNaN(d) || d < 1 ? 0 : d;
            document.getElementById('est-durasi').textContent = d + ' hari';
            document.getElementById('est-jumlah').textContent = j + ' unit';
            document.getElementById('est-total').textContent = fmt(harga * j * d);
        };
        est.addEventListener('input', hitung); hitung();
    }

    // Tanggal selesai minimal sehari setelah tanggal mulai
    document.querySelectorAll('[name=tanggal_mulai]').forEach(function (a) {
        var form = a.form; if (!form) return;
        var b = form.querySelector('[name=tanggal_selesai]'); if (!b) return;
        a.addEventListener('change', function () {
            if (!a.value) return;
            var d = new Date(a.value); d.setDate(d.getDate() + 1);
            var min = d.toISOString().slice(0, 10);
            b.min = min;
            if (!b.value || b.value < min) b.value = min;
        });
    });
});
