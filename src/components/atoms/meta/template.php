<?php
/**
 * Meta component template
 */
if (!$atom["meta"]) {
    return;
}
?>

<div <?php echo $attributes; ?>>
    <?php
    if ($atom["before"]) {
        echo wp_kses_post($atom["before"]);
    }

    echo is_scalar($atom["meta"]) ? wp_kses_post((string) $atom["meta"]) : "";

    if ($atom["after"]) {
        echo wp_kses_post($atom["after"]);
    }
    ?>
</div>
