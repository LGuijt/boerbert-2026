<?php if ($user && !$mustChange){ ?>
  <nav>
    <button type="button" class="nav-toggle" aria-label="Menu" aria-expanded="false" aria-controls="nav-menu">☰</button>

    <div class="nav-menu" id="nav-menu">
      <span><?= h($user['name']) ?></span>
      <?php if (has_role('staff')): ?><a href="?v=b"
          class="<?= $view == 'b' ? 'on' : 'off' ?>">Beheer<?= $open ? ' 🔔' . count($open) : '' ?></a><?php endif ?>
      <?php if (has_role('staff')): ?><a href="?v=p" class="<?= $view == 'p' ? 'on' : 'off' ?>">Passen</a><?php endif ?>
      <?php if (has_role('admin')): ?><a href="?v=a" class="<?= $view == 'a' ? 'on' : 'off' ?>">Accounts</a><?php endif ?>
      <a href="<?= $portal == 'beheer' ? '?v=g' : 'gast.inlog' ?>" class="<?= $view == 'g' ? 'on' : 'off' ?>">Gasten</a>
      <?php if ($role == 'admin'): ?><a href="?v=b#event-ad-manager" class="<?= $view == 'b' ? 'on' : 'off' ?>">Evenementadvertentie</a><?php endif ?>
      <form method="post"><button name="x" value="logout">Uitloggen</button></form>
    </div>
  </nav>

  <script>
    (function () {
      var nav = document.querySelector('nav');
      var toggle = nav.querySelector('.nav-toggle');

      function setMenu(open) {
        nav.classList.toggle('open', open);
        toggle.setAttribute('aria-expanded', open);
        toggle.textContent = open ? '✕' : '☰';
      }

      toggle.addEventListener('click', function () {
        setMenu(!nav.classList.contains('open'));
      });

      // klik op de donkere achtergrond of buiten de nav = sluiten
      document.addEventListener('click', function (e) {
        if (e.target === nav || !nav.contains(e.target)) setMenu(false);
      });

      document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && nav.classList.contains('open')) {
          setMenu(false);
          toggle.focus();
        }
      });
    })();
  </script>
<?php } else { ?>
  <nav></nav>
<?php } ?>