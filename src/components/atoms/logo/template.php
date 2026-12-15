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
            $itemprop = "";

            if ($image == "default" && $atom["schema"]) {
                $itemprop = isset($atom["attributes"]["itemtype"]) && $atom["attributes"]["itemtype"] == "http://schema.org/Organization" ? "logo" : "image";
            }

            if (is_numeric($atom[$image])) {
                $args = ["itemprop" => $itemprop, "class" => "atom-logo-" . $image, "alt" => $atom["alt"]];
                if (!$atom["schema"]) {
                    unset($args["itemprop"]);
                }
                echo wp_get_attachment_image($atom[$image], $atom["size"], false, $args);
            } elseif (!empty($atom[$image]["src"]) && !empty($atom[$image]["width"]) && !empty($atom[$image]["height"])) {
                $itemprop_attr = $atom["schema"] ? ' itemprop="' . $itemprop . '"' : "";
                echo '<img class="atom-logo-' . esc_attr($image) . '" src="' . esc_url($atom[$image]["src"]) . '" height="' . esc_attr($atom[$image]["height"]) . '" width="' . esc_attr($atom[$image]["width"]) . '" alt="' . esc_attr($atom["alt"]) . '"' . $itemprop_attr . "/>";
            }
        }
    } ?>

    <?php if ($atom["schema"]) { ?>
        <meta itemprop="name" content="<?php echo esc_attr(wp_strip_all_tags($atom["title"])); ?>" />
        <meta itemprop="url" content="<?php echo esc_url($atom["url"]); ?>" />
    <?php } ?>
</a>
