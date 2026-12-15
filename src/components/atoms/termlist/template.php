<?php
/**
 * Termlist component template
 *
 * @var array  $atom       The properties
 * @var string $attributes The rendered attributes
 */
defined("ABSPATH") or die("Go eat veggies!");

// Retrieve term lists
$has_terms = false;

foreach ($atom["taxonomies"] as $taxonomy => $properties) {
    $termlist = get_the_term_list(
        $atom["id"],
        $taxonomy,
        $properties["before"] ?? "",
        $properties["seperator"] ?? ", ",
        $properties["after"] ?? "",
    );

    if ($termlist && !is_wp_error($termlist)) {
        $atom["taxonomies"][$taxonomy]["list"] = $termlist;
        $has_terms = true;
    }
}

if (!$has_terms) {
    return;
} ?>
<div <?php echo $attributes; ?>>
    <?php foreach ($atom["taxonomies"] as $taxonomy => $properties) { ?>
        <?php if (!empty($properties["list"])) { ?>
            <div class="atom-termlist-item entry-<?php echo esc_attr($taxonomy); ?>" <?php if (!empty($properties["schema"]) && $atom["schema"]) {
                echo 'itemprop="' . esc_attr($properties["schema"]) . '"';
            } ?>>
                <?php if (!empty($properties["icon"])) { ?>
                    <i class="<?php echo esc_attr($properties["icon"]); ?> hvr-icon"></i>
                <?php } ?>
                <?php echo $properties["list"]; ?>
            </div>
        <?php } ?>
    <?php } ?>
</div>
