<?php
// === [PILAR 2: AUTHORIZATION - 2.4.2 PROTEKSI AKSES FILE LANGSUNG] ===
if (!defined('AKSES_AMAN')) {
    die('Akses langsung tidak diizinkan!');
}
?>
</div>
<footer class="text-center text-muted py-3 mt-4 no-print" style="font-size:0.84rem;border-top:1px solid #e2e8f0;">
    <div class="container">
        <strong>SIMLAB</strong> &mdash; Sistem Informasi Inventaris &amp; Peminjaman Alat Laboratorium (Implementasi 5 Pilar Keamanan Informasi A5)
    </div>
</footer>
<script>
// Handler konfirmasi form yang aman dari XSS (membaca data-confirm-msg, bukan string JS inline)
document.addEventListener('submit', function(ev) {
    var form = ev.target;
    if (form && form.getAttribute) {
        var pesan = form.getAttribute('data-confirm-msg');
        if (pesan && !window.confirm(pesan)) {
            ev.preventDefault();
        }
    }
});
</script>
</body>
</html>
