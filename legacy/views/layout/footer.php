</main>

<?php
$visible = [];
foreach ($menu as $item) {
    if (in_array($role, $item[2])) {
        $visible[] = $item;
    }
}
?>

<?php if ($staffPage && $user && count($visible) > 1): ?>
<nav class="tabs d-print-none">
    <?php foreach ($visible as $item): ?>
        <a class="tab <?= $item[0] == $current ? 'active' : '' ?>" href="<?= url($item[0]) ?>"><?= $item[1] ?></a>
    <?php endforeach; ?>
</nav>
<?php endif; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
