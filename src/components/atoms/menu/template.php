<?php
/**
 * Menu component template
 *
 * @var array  $atom       The properties
 * @var string $attributes The rendered attributes
 */
defined("ABSPATH") or die("Go eat veggies!");

$menu = $atom["menu"];

if (!$menu) {
    $menu = wp_nav_menu(array_merge(is_array($atom["args"]) ? $atom["args"] : [], ["echo" => false]));
} ?>
<nav <?php echo $attributes; ?>>
    <?php echo $menu; ?>

    <?php if ($atom["hamburger"]) { ?>
        <a class="atom-menu-hamburger" href="#"><span></span><span></span><span></span></a>
    <?php } ?>
</nav>
