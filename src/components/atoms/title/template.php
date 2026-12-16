<?php
/**
 * Title component template
 *
 * @var array  $atom       The properties
 * @var string $attributes The rendered attributes
 */
defined("ABSPATH") or die("Go eat veggies!");

if (!$atom["title"]) {
    return;
} ?>
<<?php echo tag_escape($atom["tag"]); ?> <?php echo $attributes; ?>>
    <?php if ($atom["link"]) { ?>
        <a href="<?php echo esc_url($atom["link"]); ?>" rel="bookmark" <?php if ($atom["schema"]) { ?>itemprop="url"<?php } ?> title="<?php echo esc_attr(wp_strip_all_tags($atom["title"])); ?>">
    <?php } ?>
        <?php echo wp_kses_post($atom["title"]); ?>
    <?php if ($atom["link"]) { ?>
        </a>
    <?php } ?>
</<?php echo tag_escape($atom["tag"]); ?>>
