<?php
/**
 * Pagination component template
 *
 * @var array  $atom       The properties
 * @var string $attributes The rendered attributes
 */
defined("ABSPATH") or die("Go eat veggies!");

$pagination = $atom["pagination"];

if ($atom["type"] == "numbers" && !$pagination && is_object($atom["query"])) {
    $query = $atom["query"];

    $pagination = paginate_links([
        "base" => $atom["base"] ? $atom["base"] : str_replace(999999999, "%#%", get_pagenum_link(999999999)),
        "current" => !empty($query->query_vars["paged"]) ? $query->query_vars["paged"] : max(1, get_query_var("paged")),
        "format" => $atom["base"] ? "" : $atom["format"],
        "mid_size" => $atom["size"],
        "next_text" => $atom["next"],
        "prev_text" => $atom["prev"],
        "total" => isset($query->max_num_pages) ? $query->max_num_pages : 1,
    ]);
}

if ($atom["type"] == "arrows" && !$pagination) {
    $pagination = get_previous_posts_link($atom["prev"]);
    $pagination .= get_next_posts_link($atom["next"]);
}

if ($atom["type"] == "post" && !$pagination) {
    $next = $atom["next"] == "&rsaquo;" ? "%title <span>&rsaquo;</span>" : $atom["next"];
    $prev = $atom["prev"] == "&lsaquo;" ? "<span>&lsaquo;</span> %title" : $atom["prev"];

    $pagination = get_previous_post_link("%link", $prev);
    $pagination .= get_next_post_link("%link", $next);
}

if (!$pagination) {
    return;
} ?>
<nav <?php echo $attributes; ?>>
    <?php echo $pagination; ?>
</nav>
