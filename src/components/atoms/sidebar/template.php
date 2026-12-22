<?php
/**
 * Sidebar component template
 */
?>

<aside <?php echo $attributes; ?>>
    <?php
    foreach ($atom["sidebars"] as $sidebar) {
        if (is_active_sidebar($sidebar)) {
            // Widgets are rendered by WordPress, outside the untrusted context of a block
            MakeitWorkPress\WP_Components\Build::render_trusted(function () use ($sidebar) {
                dynamic_sidebar($sidebar);
            });
        }
    }
    ?>
</aside>
