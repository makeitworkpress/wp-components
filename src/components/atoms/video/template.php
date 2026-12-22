<?php
/**
 * Video component template
 */
if (!$atom["video"]) {
    return;
}
?>

<div <?php echo $attributes; ?>>
    <div class="<?php echo esc_attr($atom["placer"]); ?>">
        <?php echo $atom["video"]; ?>
    </div>
</div>
