<?php
/**
 * Description component template
 */
// Falls back to the description of the current archive (such as a category, tag, term, author or post type), but not within loops of posts
if (!$atom["description"] && $atom["archive"] && is_archive() && !MakeitWorkPress\WP_Components\Build::in_loop()) {
    $atom["description"] = get_the_archive_description();

    // Archive descriptions are formatted with paragraphs, which can not be nested within a paragraph or span
    $atom["tag"] = "div";
}

if (!$atom["description"]) {
    return;
}

$tag = $atom["tag"];
?>

<<?php echo tag_escape($tag); ?> <?php echo $attributes; ?>>
    <?php echo wp_kses_post($atom["description"]); ?>
</<?php echo tag_escape($tag); ?>>
