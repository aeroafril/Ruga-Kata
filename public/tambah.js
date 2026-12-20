// Halaman Tambah karya: tampilkan hanya isian yang sesuai jenis (gambar atau teks).
// Tanpa JavaScript semua isian tetap tampil, dan server memakai yang sesuai jenis yang dipilih.
document.addEventListener('DOMContentLoaded', function () {
    var radios = document.querySelectorAll('input[name="jenis"]');
    var blok   = document.querySelectorAll('[data-untuk]');

    function atur() {
        var dipilih = document.querySelector('input[name="jenis"]:checked');
        var jenis = dipilih ? dipilih.value : 'gambar';
        blok.forEach(function (el) {
            el.hidden = el.getAttribute('data-untuk').split(' ').indexOf(jenis) === -1;
        });
    }

    radios.forEach(function (r) { r.addEventListener('change', atur); });
    atur();
});
