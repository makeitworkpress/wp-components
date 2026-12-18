<?php
/**
 * Map component template
 */
defined("ABSPATH") or die("Go eat veggies!");

/**
 * Google Maps loads the google-maps-js script. MapLibre loads its styles here, while the library itself is imported
 * by the map script, so it is only downloaded on pages with a map. Return false in the filter to load your own scripts.
 */
if ($atom["type"] === "maplibre") {
    if (!wp_style_is("maplibre-css") && apply_filters("components_maps_script", true, $atom["type"])) {
        wp_enqueue_style("maplibre-css");
    }
} elseif (!wp_script_is("google-maps-js") && apply_filters("components_maps_script", true, $atom["type"])) {
    wp_enqueue_script("google-maps-js");
}

add_action("wp_footer", function () use ($atom) {
    $json_flags = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT;

    // Styles are given as JSON. For MapLibre, they may also be a style name or url.
    // Other values that are not JSON can only come from the (trusted) PHP API and are printed as before.
    $styles = is_string($atom["styles"]) ? json_decode($atom["styles"], true) : $atom["styles"];

    if (is_array($styles) || $atom["type"] === "maplibre") {
        $styles = wp_json_encode(is_array($styles) ? $styles : (string) $atom["styles"], $json_flags);
    } else {
        $styles = $atom["styles"];
    }

    echo '<script type="text/javascript">
        window[' . wp_json_encode((string) $atom["id"], $json_flags) . '] = {
            center: ' . wp_json_encode($atom["center"], $json_flags) . ',
            cluster: ' . wp_json_encode($atom["cluster"], $json_flags) . ',
            fit: ' . wp_json_encode($atom["fit"], $json_flags) . ',
            markers: ' . wp_json_encode($atom["markers"], $json_flags) . ',
            styles: ' . $styles . ',
            type: ' . wp_json_encode($atom["type"], $json_flags) . ',
            zoom: ' . intval($atom["zoom"]) . '
        }
    </script>';
});
?>

<div <?php echo $attributes; ?>>
    <div class="components-maps-canvas" data-id="<?php echo esc_attr($atom["id"]); ?>"></div>
</div>
