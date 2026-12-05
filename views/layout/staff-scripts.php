<script src="<?= App\Core\View::asset('assets/js/fullscreen.js') ?>"></script>
<script src="<?= App\Core\View::asset('assets/js/logo.js') ?>"></script>
<?php if (!empty($qr)): ?>
<script src="<?= App\Core\View::asset('assets/js/qrcode.js') ?>"></script>
<?php endif; ?>
<script src="<?= App\Core\View::asset('assets/js/api-public.js') ?>"></script>
<script src="<?= App\Core\View::asset('assets/js/common.js') ?>"></script>
<?= $beforeStation ?? '' ?>
<script src="<?= App\Core\View::asset('assets/js/' . $station . '.js') ?>"></script>
  </body>
</html>
