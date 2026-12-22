<?php
/**
 * Logo component template
 *
 * @var array  $atom       The properties
 * @var string $attributes The rendered attributes
 */
defined("ABSPATH") or die("Go eat veggies!");

if ($atom["mode"] === "logo" && !is_numeric($atom["default"]) && !isset($atom["default"]["src"])) {
    return;
} ?>
<a <?php echo $attributes; ?>>
    <?php if ($atom["mode"] === "title") { ?>
        <span class="atom-logo-title"><?php echo wp_kses_post($atom["title"]); ?></span>
    <?php } else {
        foreach (["mobile", "mobile_transparent", "tablet", "tablet_transparent", "default", "default_transparent"] as $image) {
            if (is_numeric($atom[$image])) {
                $args = ["class" => "atom-logo-" . $image, "alt" => $atom["alt"]];
                echo wp_get_attachment_image($atom[$image], $atom["size"], false, $args);
            } elseif (!empty($atom[$image]["src"]) && !empty($atom[$image]["width"]) && !empty($atom[$image]["height"])) {
                echo '<img class="atom-logo-' . esc_attr($image) . '" src="' . esc_url($atom[$image]["src"]) . '" height="' . esc_attr($atom[$image]["height"]) . '" width="' . esc_attr($atom[$image]["width"]) . '" alt="' . esc_attr($atom["alt"]) . '"/>';
            }
        }
    } ?>
</a>
