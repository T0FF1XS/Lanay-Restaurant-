<?php
$asset = static fn(string $path): string => App\Core\View::asset($path);
$icon = static fn(string $name): string => '<svg class="i" aria-hidden="true"><use href="' . App\Core\View::asset('assets/icons.svg') . '#i-' . $name . '" /></svg>';
$today = date('Y-m-d');
$events = [
    ['party-popper', 'Birthdays & celebrations', 'Platters and party trays for the whole family.'],
    ['users', 'Office & corporate', 'Bento boxes and shared platters for meetings and team lunches.'],
    ['star', 'Weddings & milestones', 'Filipino favorites and Japanese classics for your big day.'],
    ['utensils', 'Reunions & gatherings', 'Generous spreads for large groups, from 10 to 10,000 guests.'],
];
$menu = [
    ['sushi', 'Maki & sushi platters', 'California Maki, Futo Maki, Crunchy Crab Roll, Baked Sushi and Salmon Sashimi, packed as 36 or 58 piece platters.'],
    ['package', 'Bento boxes', 'Tonkatsu, chicken teriyaki, tempura and gyoza with rice and vegetables, one box per guest.'],
    ['soup', 'Ramen & Korean noodles', 'Tantanmen, Shoyu and Miso Ramen, Samyang, Chapsae and cheesy Ttoekbokki.'],
    ['chef-hat', 'Filipino party dishes', 'Crispy Pata, Beef Kare-Kare, Lechon Kawali, Beef Kaldereta and Pork Sisig.'],
    ['croissant', 'Starters & sides', 'Gyoza, Takoyaki, Samgyup Bites, mixed Tempura and fresh salads.'],
    ['cooking-pot', 'Rice & more', 'Chahan, Crab Rice, Garlic Fried Rice and plain rice by the tray.'],
];
$steps = [
    ['Send an inquiry', 'Tell us your date, guest count and what you have in mind.'],
    ['We get in touch', 'Our team calls you to talk through the menu and your event.'],
    ['Review your quote', 'We share pricing and confirm availability for your date.'],
    ['Enjoy the food', 'We prepare everything so you can focus on your guests.'],
];
?>
<!doctype html>
<html lang="en">
  <head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover" />
    <meta name="theme-color" content="#b3262c" />
    <meta name="description" content="Lanay Restaurant catering for birthdays, office lunches, weddings and reunions. Send an inquiry and we will get back to you." />
    <link
      href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&family=Great+Vibes&display=swap"
      rel="stylesheet"
    />
    <link rel="stylesheet" href="<?= $asset('assets/css/catering.css') ?>" />
    <title>Lanay Restaurant | Catering</title>
  </head>
  <body>
    <header class="nav">
      <div class="wrap nav-in">
        <a class="logo" href="#top" aria-label="Lanay Restaurant catering home">
          <img id="logo" alt="" width="44" height="44" />
          <span>Lanay <em>Catering</em></span>
        </a>
        <nav aria-label="Primary">
          <a href="#events">Events</a>
          <a href="#menu">Menu</a>
          <a href="#delivery">Delivery</a>
          <a href="#how">How it works</a>
          <a class="pill" href="#inquire">Request a quote</a>
          <a class="staff-link" href="<?= $asset('index.php?page=staff') ?>">Staff sign in</a>
        </nav>
      </div>
    </header>

    <main id="top">
      <section class="hero">
        <div class="wrap hero-in">
          <div class="hero-tx">
            <p class="script">Bring Lanay to your table</p>
            <h1>Japanese and Filipino catering for every occasion</h1>
            <p class="lead">From sushi platters and bento boxes to party-size Filipino dishes. Tell us about your event and we will build a menu around it.</p>
            <div class="cta">
              <a class="btn" href="#inquire">Request a quote</a>
              <a class="btn ghost" href="#delivery">Order delivery</a>
            </div>
          </div>
          <div class="hero-art" aria-hidden="true">
            <img id="logo-big" alt="" width="260" height="260" />
            <span class="orb o1"><?= $icon('sushi') ?></span>
            <span class="orb o2"><?= $icon('soup') ?></span>
            <span class="orb o3"><?= $icon('chef-hat') ?></span>
          </div>
        </div>
      </section>

      <section id="events" class="sec">
        <div class="wrap">
          <p class="eyebrow">Events we cater</p>
          <h2>Big or small, we have the spread</h2>
          <div class="grid g4">
<?php foreach ($events as [$ic, $name, $text]): ?>
            <article class="tile">
              <span class="ico"><?= $icon($ic) ?></span>
              <h3><?= htmlspecialchars($name, ENT_QUOTES, 'UTF-8') ?></h3>
              <p><?= htmlspecialchars($text, ENT_QUOTES, 'UTF-8') ?></p>
            </article>
<?php endforeach; ?>
          </div>
        </div>
      </section>

      <section id="menu" class="sec alt">
        <div class="wrap">
          <p class="eyebrow">What we serve</p>
          <h2>Straight from the Lanay menu</h2>
          <p class="sub">Mix and match across categories. Quantities and pricing depend on your event, so we quote each one individually.</p>
          <div class="grid g3">
<?php foreach ($menu as [$ic, $name, $text]): ?>
            <article class="tile">
              <span class="ico"><?= $icon($ic) ?></span>
              <h3><?= htmlspecialchars($name, ENT_QUOTES, 'UTF-8') ?></h3>
              <p><?= htmlspecialchars($text, ENT_QUOTES, 'UTF-8') ?></p>
            </article>
<?php endforeach; ?>
          </div>
        </div>
      </section>

      <section id="delivery" class="sec">
        <div class="wrap form-wrap">
          <div class="form-tx">
            <p class="eyebrow">Delivery</p>
            <h2>Order Lanay for delivery</h2>
            <p class="sub">Choose your dishes, tell us where to bring them, and the restaurant will confirm availability, the delivery fee and how to pay. Sending a delivery request does not take payment.</p>
            <ul class="perks">
              <li><?= $icon('map-pin') ?><span>Pin your location so the rider finds you faster.</span></li>
              <li><?= $icon('bike') ?><span>Track the status and message the restaurant from the replies page.</span></li>
            </ul>
          </div>
          <div class="form-card" id="deliveryCard">
            <form id="deliveryForm" novalidate>
              <label for="dName">Contact name</label>
              <input id="dName" name="name" maxlength="120" autocomplete="name" required placeholder="Your name" />
              <label for="dPhone">Phone number</label>
              <input id="dPhone" name="phone" maxlength="30" autocomplete="tel" inputmode="tel" required placeholder="Phone number" />
              <label for="dAddress">Delivery address</label>
              <textarea id="dAddress" name="address" maxlength="500" rows="3" autocomplete="street-address" required placeholder="Street, building, barangay, city"></textarea>
              <div class="two">
                <div>
                  <label for="dWhen">Deliver when</label>
                  <input id="dWhen" name="requestedFor" type="datetime-local" />
                </div>
                <div>
                  <label for="dAsap">&nbsp;</label>
                  <label class="asap" for="dAsap"><input id="dAsap" name="asap" type="checkbox" checked /> As soon as possible</label>
                </div>
              </div>
              <label for="dNote">Notes for the rider (optional)</label>
              <textarea id="dNote" name="note" maxlength="500" rows="2" placeholder="Landmarks, gate color, allergies, anything we should know"></textarea>
              <button class="btn ghost full pin" type="button" id="pinBtn"><?= $icon('map-pin') ?><span>Pin my location (helps the rider find you)</span></button>
              <fieldset class="dishes">
                <legend>Dishes to deliver</legend>
                <p class="hint" id="dDishHint">Loading the menu...</p>
                <div id="dDishList"></div>
              </fieldset>
              <p class="total" id="dTotal" hidden><span>Estimated food total</span><b id="dTotalValue"></b></p>
              <p class="msg" id="dMsg" role="alert" aria-live="polite"></p>
              <button class="btn full" type="submit" id="dSubmit">Send delivery request</button>
            </form>
            <div class="done" id="dDone" hidden>
              <span class="ico big"><?= $icon('bike') ?></span>
              <h3>Delivery request sent</h3>
              <p>Thank you! The Lanay team will confirm your order, the delivery fee and payment. No payment has been taken.</p>
              <div class="cta center">
                <a class="btn" href="<?= $asset('index.php?page=customer&view=delivery') ?>">Track my delivery</a>
                <button class="btn ghost" type="button" id="dAgain">Order again</button>
              </div>
            </div>
          </div>
        </div>
      </section>

      <section id="how" class="sec alt">
        <div class="wrap">
          <p class="eyebrow">How it works</p>
          <h2>Four simple steps</h2>
          <ol class="steps">
<?php foreach ($steps as $i => [$name, $text]): ?>
            <li>
              <b><?= $i + 1 ?></b>
              <h3><?= htmlspecialchars($name, ENT_QUOTES, 'UTF-8') ?></h3>
              <p><?= htmlspecialchars($text, ENT_QUOTES, 'UTF-8') ?></p>
            </li>
<?php endforeach; ?>
          </ol>
        </div>
      </section>

      <section id="inquire" class="sec">
        <div class="wrap form-wrap">
          <div class="form-tx">
            <p class="eyebrow">Catering inquiry</p>
            <h2>Tell us about your event</h2>
            <p class="sub">Pick the dishes you have in mind, add your event details, and the restaurant team will contact you by phone. Sending an inquiry does not confirm pricing or availability.</p>
          </div>
          <div class="form-card" id="formCard">
            <form id="cateringForm" novalidate>
              <label for="name">Contact name</label>
              <input id="name" name="name" maxlength="120" autocomplete="name" required placeholder="Your name" />
              <label for="phone">Phone number</label>
              <input id="phone" name="phone" maxlength="30" autocomplete="tel" inputmode="tel" required placeholder="Phone number" />
              <div class="two">
                <div>
                  <label for="eventDate">Event date</label>
                  <input id="eventDate" name="eventDate" type="date" min="<?= $today ?>" required />
                </div>
                <div>
                  <label for="guestCount">Guests</label>
                  <input id="guestCount" name="guestCount" type="number" min="1" max="10000" step="1" inputmode="numeric" required placeholder="Estimated number" />
                </div>
              </div>
              <fieldset class="dishes">
                <legend>Dishes you are interested in</legend>
                <p class="hint" id="dishHint">Loading the menu...</p>
                <div id="dishList"></div>
              </fieldset>
              <label for="requirements">Event details</label>
              <textarea id="requirements" name="requirements" maxlength="3000" rows="5" required placeholder="Tell us about the event, preferred dishes, location and any dietary requirements"></textarea>
              <p class="msg" id="formMsg" role="alert" aria-live="polite"></p>
              <button class="btn full" type="submit" id="submitBtn">Send catering inquiry</button>
            </form>
            <div class="done" id="done" hidden>
              <span class="ico big"><?= $icon('party-popper') ?></span>
              <h3>Inquiry sent</h3>
              <p>Thank you! The Lanay team will contact you to discuss your event. This is an inquiry only. No quote or payment has been made.</p>
              <div class="cta center">
                <a class="btn" href="<?= $asset('index.php?page=customer&view=catering') ?>">See replies from Lanay</a>
                <button class="btn ghost" type="button" id="again">Send another inquiry</button>
              </div>
            </div>
          </div>
        </div>
      </section>
    </main>

    <footer class="foot">
      <div class="wrap foot-in">
        <span>&copy; <?= date('Y') ?> Lanay Restaurant</span>
        <a href="<?= $asset('index.php?page=staff') ?>">Staff sign in</a>
      </div>
    </footer>

    <script src="<?= $asset('assets/js/fullscreen.js') ?>"></script>
    <script src="<?= $asset('assets/js/logo.js') ?>"></script>
    <script src="<?= $asset('assets/js/catering.js') ?>"></script>
  </body>
</html>
