<?php
/**
 * Share component template
 *
 * @var array  $atom       The properties
 * @var string $attributes The rendered attributes
 */
defined("ABSPATH") or die("Go eat veggies!"); ?>
<div <?php echo $attributes; ?>>
    <?php if ($atom["share"]) { ?>
        <span class="atom-network atom-share-title">
            <?php echo wp_kses_post($atom["share"]); ?>
        </span>
    <?php } ?>

    <?php foreach ((array) $atom["enabled"] as $network) {
        if (!isset($atom["networks"][$network]["url"])) {
            continue;
        } ?>
        <a class="atom-network components-<?php echo esc_attr(in_array($network, ["x", "twitter"], true) ? "x components-twitter" : $network); ?><?php if ($atom["hover_item"]) { ?> hvr-<?php echo esc_attr($atom["hover_item"]); ?><?php } ?>" href="<?php echo esc_url($atom["networks"][$network]["url"], array_merge(wp_allowed_protocols(), ["whatsapp"])); ?>" target="_blank" rel="nofollow">
            <?php if (isset($atom["networks"][$network]["icon"])) { ?>
                <i class="fab fa-<?php echo esc_attr($atom["networks"][$network]["icon"]); ?> hvr-icon"></i>
            <?php } ?>
            <?php if (isset($atom["networks"][$network]["title"])) { ?>
                <span><?php echo wp_kses_post($atom["networks"][$network]["title"]); ?></span>
            <?php } ?>
        </a>
    <?php } ?>
</div>
