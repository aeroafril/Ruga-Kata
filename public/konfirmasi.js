// Form yang punya atribut data-konfirmasi="..." meminta konfirmasi dulu sebelum dikirim
// (dipakai untuk tombol hapus, ban, dan sejenisnya).
document.addEventListener('submit', function (e) {
    var pesan = e.target.getAttribute('data-konfirmasi');
    if (pesan && !window.confirm(pesan)) {
        e.preventDefault();
    }
});
