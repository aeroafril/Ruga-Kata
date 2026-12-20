// Tombol "Ganti gambar" pada captcha: muat ulang gambar dengan kode baru.
document.addEventListener('DOMContentLoaded', function () {
    var img = document.getElementById('captchaImg');
    var btn = document.getElementById('captchaRefresh');
    if (!img || !btn) return;

    btn.addEventListener('click', function () {
        img.src = img.dataset.src + '?t=' + Date.now();
        document.getElementById('pin').value = '';
    });
});
