<?php if ($user && !$mustChange){ ?>
  <nav>
    <span><?= h($user['name']) ?></span>
    <?php if (has_role('staff')): ?><a href="?v=b"
        class="<?= $view == 'b' ? 'on' : 'off' ?>">Beheer<?= $open ? ' 🔔' . count($open) : '' ?></a><?php endif ?>
    <?php if (has_role('staff')): ?><a href="?v=p" class="<?= $view == 'p' ? 'on' : 'off' ?>">Passen</a><?php endif ?>
    <?php if (has_role('admin')): ?><a href="?v=a" class="<?= $view == 'a' ? 'on' : 'off' ?>">Accounts</a><?php endif ?>
    <a href="<?= $portal == 'beheer' ? '?v=g' : 'gast.inlog' ?>" class="<?= $view == 'g' ? 'on' : 'off' ?>">Gasten</a>
    <form method="post"><button name="x" value="logout">Uitloggen</button></form>
  </nav>
  <?php } else { ?>
  <nav></nav>
<?php
  }
?>