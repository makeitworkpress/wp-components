<?php
/**
 * Type component template
 */
if (!$atom["type"] || !$atom["name"]) {
    return;
}
?>

<div <?php echo $attributes; ?>>
    <?php echo wp_kses_post($atom["name"]); ?>
</div>
