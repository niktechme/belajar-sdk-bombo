<?php
/**
 * Komponen sidebar: menampilkan menu sesuai peran pengguna yang login.
 *
 * @var string $role
 */
$role = $role ?? current_role();
$menu = menu_items($role);
?>
<?php if ($menu === []) : ?>
    <div class="sidebar-empty p-3 text-white-50 small">
        <i class="fas fa-info-circle mr-1"></i> Menu belum tersedia untuk peran ini.
    </div>
<?php endif; ?>

<?php foreach ($menu as $group) : ?>
    <?php if (! empty($group['header'])) : ?>
        <p class="sidebar-group-title"><?= esc($group['header']) ?></p>
    <?php endif; ?>
    <nav class="mt-2">
        <ul class="nav nav-pills nav-sidebar flex-column" data-widget="treeview" role="menu" data-accordion="false">
            <?php foreach ($group['items'] as $item) : ?>
                <li class="nav-item">
                    <a href="<?= esc($item['url']) ?>" class="nav-link<?= menu_is_active($item) ? ' active' : '' ?>">
                        <i class="<?= esc($item['icon']) ?> nav-icon"></i>
                        <p><?= esc($item['label']) ?></p>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
    </nav>
<?php endforeach; ?>
