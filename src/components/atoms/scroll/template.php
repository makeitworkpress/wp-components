<?php
/**
 * Scroll component template
 */
?>

<a <?php echo $attributes; ?>>
    <?php if ($atom["icon"]) { ?>
        <i class="<?php echo esc_attr($atom["icon"]); ?> fa-3x hvr-icon"></i>
    <?php } ?>
</a>
