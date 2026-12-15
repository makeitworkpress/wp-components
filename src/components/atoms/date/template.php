<?php
/**
 * Date component template
 */
?>

<time <?php echo $attributes; ?>>
    <?php if ($atom["icon"]) { ?>
        <i class="<?php echo esc_attr($atom["icon"]); ?> hvr-icon"></i>
    <?php } ?>
    <?php echo wp_kses_post($atom["date"]); ?>
</time>
