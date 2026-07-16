    <footer class="main-footer text-sm" style="background:#1e1e28">
        <strong>Genshin ✧ MyGame</strong> Admin Panel v1.0
        <div class="float-right d-none d-sm-inline-block">
            Пользователь: <b><?= e(currentUser()['name'] ?? '') ?></b>
        </div>
    </footer>
</div>

<!-- AdminLTE JS -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.6.0/jquery.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/admin-lte@3.2/dist/js/adminlte.min.js"></script>

<script>
// Показ flash-сообщений
<?php $flash = getFlash(); if ($flash): ?>
$(document).Toasts('create', {
    class: 'bg-<?= e($flash['type']) ?>',
    title: 'Уведомление',
    body: '<?= e($flash['message']) ?>',
    autohide: true,
    delay: 4000
});
<?php endif; ?>
</script>
</body>
</html>