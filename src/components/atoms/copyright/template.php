<?php
/**
 * Copyright component template
 */
?>

<div <?php echo $attributes; ?>>
    <?php echo wp_kses_post($atom["copyright"]); ?> <span itemprop="copyrightYear"><?php echo esc_html($atom["date"]); ?></span>

    <span itemprop="copyrightHolder" itemscope="itemscope" itemtype="<?php echo esc_attr($atom["itemtype"]); ?>">
        <span itemprop="name"><?php echo wp_kses_post($atom["name"]); ?></span>
    </span>
</div>
