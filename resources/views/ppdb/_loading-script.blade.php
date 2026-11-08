<script>
    // Cegah kirim ganda: tombol dinonaktifkan dan diberi teks proses saat formulir dikirim.
    document.querySelectorAll('form[data-loading-form]').forEach(function (form) {
        form.addEventListener('submit', function () {
            var button = form.querySelector('button[type=submit]');
            if (!button || button.disabled) return;
            button.disabled = true;
            button.setAttribute('aria-busy', 'true');
            if (button.dataset.loadingText) button.textContent = button.dataset.loadingText;
        });
    });

    // Setelah gagal validasi, arahkan fokus ke isian pertama yang salah.
    var firstInvalid = document.querySelector('[aria-invalid=true]');
    if (firstInvalid) {
        firstInvalid.focus({ preventScroll: true });
        firstInvalid.scrollIntoView({ block: 'center' });
    }
</script>
