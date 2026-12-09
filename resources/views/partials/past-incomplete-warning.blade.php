@if (! empty($pastIncompleteBidang))
    <div class="alert alert-warning no-print" role="alert">
        <div class="fw-bold mb-1">Tanggal ini sudah lewat dan belum lengkap.</div>
        Bidang yang belum submit: <strong>{{ implode(', ', $pastIncompleteBidang) }}</strong>.
        Absensi tanggal lalu yang belum lengkap akan <strong>dihapus otomatis pukul 00:05</strong>, termasuk data bidang yang sudah submit.
        Pastikan semua bidang di atas submit hari ini.
    </div>
@endif
