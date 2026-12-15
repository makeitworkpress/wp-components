<?php
/**
 * List component template
 */
if (!$atom["items"]) {
    return;
}

$title_tag = $atom["title_tag"];
?>

<ul <?php echo $attributes; ?>>
    <?php foreach ($atom["items"] as $item) { ?>
        <li class="components-list-item<?php if (isset($item["column"]) && $item["column"]) { ?> components-<?php echo esc_attr($item["column"]); ?>-grid<?php } ?><?php if ($atom["hover_item"]) { ?> hvr-<?php echo esc_attr($atom["hover_item"]); ?><?php } ?>">

            <?php if (isset($item["icon"]) && $item["icon"]) { ?>
                <i class="<?php echo esc_attr($item["icon"]); ?> hvr-icon"></i>
            <?php } ?>

            <div class="components-list-item-content">
                <<?php echo tag_escape($title_tag); ?> class="components-list-item-title">
                    <?php if (isset($item["link"]) && $item["link"]) { ?>
                        <a href="<?php echo esc_url($item["link"]); ?>">
                    <?php } ?>

                    <?php echo wp_kses_post($item["title"]); ?>

                    <?php if (isset($item["link"]) && $item["link"]) { ?>
                        </a>
                    <?php } ?>
                </<?php echo tag_escape($title_tag); ?>>

                <?php if (isset($item["description"]) && $item["description"]) { ?>
                    <p><?php echo wp_kses_post($item["description"]); ?></p>
                <?php } ?>
            </div>
        </li>
    <?php } ?>
</ul>
