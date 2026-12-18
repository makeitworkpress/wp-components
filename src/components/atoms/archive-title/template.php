<?php
/**
 * Archive Title template
 *
 * @var array  $atom       The properties
 * @var string $attributes The rendered attributes
 */
defined("ABSPATH") or die("Go eat veggies!");

$archive_title = "";

// Loop through our types and see which title matches the current archive
foreach ($atom["types"] as $type => $title) {
    $condition = $type === "not_found" ? "is_404" : "is_" . $type;

    if (function_exists($condition) && $condition()) {
        if ($type == "author") {
            $current = get_query_var("author_name") ? get_user_by("slug", get_query_var("author_name")) : get_userdata(get_query_var("author"));
            $title = $current ? sprintf(__("Posts written by: %s", WP_COMPONENTS_LANGUAGE), "<span>" . $current->display_name . "</span>") : $title;
        }
        $archive_title = $title;
    }
}

if (!$archive_title) {
    $archive_title = $atom["types"]["default"] ?? "";
}

if ($atom["custom"]) {
    $archive_title = $atom["custom"];
}

if (!$archive_title) {
    return;
} ?>
<h1 <?php echo $attributes; ?>>
    <?php echo wp_kses_post($archive_title); ?>
</h1>
