<?php
/**
 * Map component template
 */
defined("ABSPATH") or die("Go eat veggies!");

if (!wp_script_is('google-maps-js') && apply_filters('components_maps_script', true)) {
    wp_enqueue_script('google-maps-js');
}

add_action('wp_footer', function () use ($atom) {
    $json_flags = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT;

    // Styles are given as JSON. Values that are not JSON can only come from the (trusted) PHP API and are printed as before.
    $styles = is_string($atom["styles"]) ? json_decode($atom["styles"], true) : $atom["styles"];
    $styles = is_array($styles) ? wp_json_encode($styles, $json_flags) : $atom["styles"];

    echo '<script type="text/javascript">
        window[' . wp_json_encode((string) $atom["id"], $json_flags) . '] = {
            center: ' . wp_json_encode($atom["center"], $json_flags) . ',
            fit: ' . wp_json_encode($atom["fit"], $json_flags) . ',
            markers: ' . wp_json_encode($atom["markers"], $json_flags) . ',
            styles: ' . $styles . ',
            zoom: ' . intval($atom["zoom"]) . '
        }
    </script>';
});
?>

<div <?php echo $attributes; ?>>
    <div class="components-maps-canvas" data-id="<?php echo esc_attr($atom["id"]); ?>"></div>
</div>
