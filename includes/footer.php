</main>
<footer class="pie">
    &copy; <?= date('Y') ?> <?= e(NOMBRE_NEGOCIO) ?> · Ejercicio pre-certificación Desarrollador Full Stack
</footer>
<script src="assets/js/app.js"></script>
<?php if (!empty($scripts)) foreach ($scripts as $s): ?>
<script src="<?= e($s) ?>"></script>
<?php endforeach; ?>
</body>
</html>
