<?php
/**
 * Content component template
 */
$content = $atom["content"];
$pages = wp_link_pages(['echo' => false]);

if (!$content) {
    if ($atom["type"] == "excerpt") {
        global $post;

        if (is_numeric($post)) {
            $post = get_post($post);
        }

        if (!$post instanceof WP_Post) {
            return;
        }

        if (strpos($post->post_content, '<!--more-->') >= 1) {
            global $more;
            $more = 0;
            $content = MakeitWorkPress\WP_Components\Build::render_trusted(function () {
                return wpautop(get_the_content());
            });
        } else {
            $content = MakeitWorkPress\WP_Components\Build::render_trusted(function () use ($post) {
                return wpautop(get_the_excerpt($post));
            });
        }
    } elseif ($atom["type"] == "content") {
        $rendering = &MakeitWorkPress\WP_Components\Components\Atoms\Content::$rendering;
        $post_id = (int) get_the_ID();

        // The content is already being rendered higher up, for example if this block is placed in the content itself
        if (isset($rendering[$post_id])) {
            return;
        }

        $rendering[$post_id] = true;

        try {
            // The blocks of the content are rendered by WordPress, outside the untrusted context of this block
            $content = MakeitWorkPress\WP_Components\Build::render_trusted(function () {
                return apply_filters('the_content', get_the_content());
            });
        } finally {
            unset($rendering[$post_id]);
        }
    }
}

if (!$content) {
    return;
}
?>

<div <?php echo $attributes; ?>>
    <?php do_action('components_content_before'); ?>

    <?php
    echo $content;

    if ($atom["type"] == "content") {
        echo $pages;
    }
    ?>

    <?php do_action('components_content_after'); ?>
</div>
