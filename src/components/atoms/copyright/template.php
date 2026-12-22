<?php
/**
 * Copyright component template
 */
?>

<div <?php echo $attributes; ?>>
    <?php echo wp_kses_post($atom["copyright"]); ?> <span class="atom-copyright-year"><?php echo esc_html($atom["date"]); ?></span>

    <span class="atom-copyright-holder">
        <span class="atom-copyright-name"><?php echo wp_kses_post($atom["name"]); ?></span>
    </span>
</div>
