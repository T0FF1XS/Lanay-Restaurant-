<?php
$title = 'Lanay Staff';
$extraHead = '<meta name="robots" content="noindex, nofollow" />';
require __DIR__ . '/layout/head.php';
$icons = App\Core\View::asset('assets/icons.svg');
$stationUrl = static fn(string $page): string => App\Core\View::asset('index.php?page=' . $page);
?>
    <script src="<?= App\Core\View::asset('assets/js/fullscreen.js') ?>"></script>
    <script src="<?= App\Core\View::asset('assets/js/logo.js') ?>"></script>
    <script>
      document.getElementById('app').innerHTML = `
        <div class="login">
          <img class="brand" src="${LOGO}" alt="Lanay Restaurant" />
          <p class="mut">Staff only. Open your own station.</p>
          <div class="grid">
            <a class="card hov" data-role="waiter" href="<?= $stationUrl('waiter') ?>">
              <div class="dish">
                <svg class="i"><use href="<?= $icons ?>#i-concierge-bell" /></svg>
              </div>
              <b style="display: block; margin-top: 8px">Waiter</b>
              <span class="mut">Tables and orders</span>
            </a>
            <a class="card hov" data-role="kitchen" href="<?= $stationUrl('kitchen') ?>">
              <div class="dish">
                <svg class="i"><use href="<?= $icons ?>#i-flame" /></svg>
              </div>
              <b style="display: block; margin-top: 8px">Kitchen</b>
              <span class="mut">Tickets and timers</span>
            </a>
            <a class="card hov" data-role="cashier" href="<?= $stationUrl('cashier') ?>">
              <div class="dish">
                <svg class="i"><use href="<?= $icons ?>#i-wallet" /></svg>
              </div>
              <b style="display: block; margin-top: 8px">Cashier</b>
              <span class="mut">Bills and payments</span>
            </a>
            <a class="card hov" data-role="driver" href="<?= $stationUrl('driver') ?>">
              <div class="dish">
                <svg class="i"><use href="<?= $icons ?>#i-bike" /></svg>
              </div>
              <b style="display: block; margin-top: 8px">Driver</b>
              <span class="mut">Deliveries and map</span>
            </a>
            <a class="card hov" data-role="owner" href="<?= $stationUrl('owner') ?>">
              <div class="dish">
                <svg class="i"><use href="<?= $icons ?>#i-store" /></svg>
              </div>
              <b style="display: block; margin-top: 8px">Owner</b>
              <span class="mut">Menu, stock and reports</span>
            </a>
          </div>
        </div>
      `;
    </script>
  </body>
</html>
