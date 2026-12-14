<?php if ($user && !$mustChange){ ?>
  <nav>
    <span><?= h($user['name']) ?></span>
    <a href="index.php" class="<?= $view == 'g' ? 'on' : 'off' ?>">Gasten</a>
    <?php if (has_role('staff')): ?><a href="?v=b"
        class="<?= $view == 'b' ? 'on' : 'off' ?>">Beheer<?= $open ? ' 🔔' . count($open) : '' ?></a><?php endif ?>
    <?php if (has_role('staff')): ?><a href="?v=p" class="<?= $view == 'p' ? 'on' : 'off' ?>">Passen</a><?php endif ?>
    <?php if (has_role('admin')): ?><a href="?v=a" class="<?= $view == 'a' ? 'on' : 'off' ?>">Accounts</a><?php endif ?>
    <?php if ($role == 'admin'): ?><a href="?v=b#event-ad-manager" class="<?= $view == 'b' ? 'on' : 'off' ?>">Evenementadvertentie</a><?php endif ?>
    <form method="post"><button name="x" value="logout">Uitloggen</button></form>
  </nav>
  <?php } else { ?>
  <nav></nav>
<?php
  }
?>