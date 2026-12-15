<?php
/**
 * Image component template
 *
 * @var array  $atom       The properties
 * @var string $attributes The rendered attributes
 */
defined("ABSPATH") or die("Go eat veggies!");

$args = $atom["schema"] ? ["itemprop" => "image"] : [];
$image = $atom["image"];

if (is_numeric($image)) {
    // An attachment id
    $image = wp_get_attachment_image($image, $atom["size"], false, $args);
} elseif (is_string($image) && strlen($image) > 3 && strpos($image, "<img") !== false) {
    // Already an image tag
} elseif (is_string($image) && strlen($image) > 2) {
    // A meta key that contains an attachment id
    $image = wp_get_attachment_image(get_post_meta(get_the_ID(), $image, true), $atom["size"], false, $args);
} elseif (empty($image) && isset($atom["post"])) {
    $image = get_the_post_thumbnail($atom["post"], $atom["size"], $args);
} else {
    $image = get_the_post_thumbnail(get_post(), $atom["size"], $args);
}

if (!$image) {
    return;
} ?>
<figure <?php echo $attributes; ?>>
    <?php if ($atom["link"]) { ?>
        <a href="<?php echo esc_url($atom["link"]); ?>" rel="bookmark">
    <?php } ?>

    <?php echo $image; ?>

    <?php if ($atom["link"]) { ?>
        </a>
    <?php } ?>
</figure>
