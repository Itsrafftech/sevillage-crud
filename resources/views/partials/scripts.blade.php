<script>
(function () {
    "use strict";

    // 1) Tombol submit: tandai is-loading + disabled supaya tidak diklik dobel.
    document.addEventListener("submit", function (e) {
        var form = e.target;
        if (!(form instanceof HTMLFormElement)) return;
        var tombol = form.querySelector('button[type="submit"], input[type="submit"]');
        if (!tombol || tombol.disabled) return;
        setTimeout(function () {
            tombol.classList.add("is-loading");
            tombol.disabled = true;
        }, 0);
    });

    // 2) Alert sukses hilang otomatis setelah 5 detik (alert error tetap tampil).
    document.querySelectorAll(".alert-success").forEach(function (el) {
        setTimeout(function () {
            el.style.transition = "opacity .3s ease";
            el.style.opacity = "0";
            setTimeout(function () { el.remove(); }, 300);
        }, 5000);
    });

    // 3) Tanggal check-out minimal = check-in + 1 hari.
    document.querySelectorAll('input[name="tgl_check_in"]').forEach(function (checkIn) {
        var form = checkIn.closest("form");
        if (!form) return;
        var checkOut = form.querySelector('input[name="tgl_check_out"]');
        if (!checkOut) return;

        function perbaruiMin() {
            if (!checkIn.value) return;
            var tgl = new Date(checkIn.value + "T00:00:00");
            tgl.setDate(tgl.getDate() + 1);
            var min = tgl.toISOString().slice(0, 10);
            checkOut.min = min;
            if (checkOut.value && checkOut.value < min) {
                checkOut.value = min;
            }
        }

        checkIn.addEventListener("change", perbaruiMin);
        perbaruiMin();
    });

    // 4) Toggle menu navigasi publik (mobile).
    var navToggle = document.getElementById("navToggle");
    var navUtama = document.getElementById("navUtama");
    if (navToggle && navUtama) {
        navToggle.addEventListener("click", function () {
            var terbuka = navUtama.classList.toggle("is-open");
            navToggle.setAttribute("aria-expanded", terbuka ? "true" : "false");
        });
    }

    // 5) Toggle sidebar internal (mobile).
    var sidebarToggle = document.getElementById("sidebarToggle");
    var sidebarEl = document.getElementById("sidebarUtama");
    if (sidebarToggle && sidebarEl) {
        sidebarToggle.addEventListener("click", function () {
            var terbuka = sidebarEl.classList.toggle("is-open");
            sidebarToggle.setAttribute("aria-expanded", terbuka ? "true" : "false");
        });
    }
})();
</script>
