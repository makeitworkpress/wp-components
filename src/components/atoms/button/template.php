<?php
/**
 * Represents a button
 *
 * @var array  $atom       The properties
 * @var string $attributes The rendered attributes
 */
defined("ABSPATH") or die("Go eat veggies!");

// Buttons should have a label
if (!$atom["label"]) {
    return;
} ?>
<a <?php echo $attributes; ?>>

    <?php if ($atom["icon_before"]) { ?>
        <i class="<?php echo esc_attr($atom["icon_before"]); ?> hvr-icon"></i>
    <?php } ?>

    <span class="atom-button-label">
        <?php echo wp_kses_post($atom["label"]); ?>
    </span>

    <?php if ($atom["icon_after"]) { ?>
        <i class="<?php echo esc_attr($atom["icon_after"]); ?> hvr-icon"></i>
    <?php } ?>

</a>
