<?php
/**
 * Description component template
 */
if (!$atom["description"]) {
    return;
}

$tag = $atom["tag"];
?>

<<?php echo tag_escape($tag); ?> <?php echo $attributes; ?>>
    <?php echo wp_kses_post($atom["description"]); ?>
</<?php echo tag_escape($tag); ?>>
