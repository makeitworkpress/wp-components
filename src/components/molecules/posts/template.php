<?php
defined("ABSPATH") or die("Go eat veggies!");

/**
 * Custom queries on pages that are not singular (such as archives, the blog and the front page) are paginated with a query argument.
 * WordPress returns a 404 for /page/{n}/ if the main query of an archive has less pages than the custom query.
 */
$query_paging = !$molecule['query'] && (!is_singular() || is_front_page()) && !wp_doing_ajax() && !MakeitWorkPress\WP_Components\Build::is_rest_request();
$paged = $query_paging && isset($_GET['wpc_page']) ? absint($_GET['wpc_page']) : 0;

// Query vars for pagination, also supporting /page/{n}/ for existing links
if (!$paged) {
    $paged = absint(get_query_var('paged'));
}

if ($paged && !isset($molecule['query_args']['paged'])) {
    $molecule['query_args']['paged'] = $paged;
}

// Get our posts
if (!$molecule['query']) {
    $molecule['query'] = new WP_Query($molecule['query_args']);
}

// Pagination accepts the properties for the pagination atom, true for the default pagination or false
if ($molecule['pagination'] === true) {
    $molecule['pagination'] = ['type' => 'numbers'];
}

// Set the query for pagination
if (is_array($molecule['pagination']) && $molecule['pagination'] && !isset($molecule['pagination']['query'])) {
    $molecule['pagination']['query'] = $molecule['query'];

    if ($query_paging && !isset($molecule['pagination']['base'])) {
        $molecule['pagination']['base'] = add_query_arg('wpc_page', '%#%', get_pagenum_link(1, false));
    }
}

// Output arguments for filter
if ($molecule['filter']) {
    add_action('wp_footer', function() use ($molecule) {
        // Only expose the settings that front-end scripts may need, never the query object itself
        $settings = array_intersect_key($molecule, array_flip(['ajax', 'filter', 'infinite', 'query_args', 'view']));
        $flags = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT;
        echo '<script type="text/javascript">window[' . wp_json_encode('posts' . $molecule['attributes']['data']['id'], $flags) . '] = ' . wp_json_encode($settings, $flags) . ';</script>';
    });
}

// Wrapper classes
$wrapper_class = $molecule['wrapper'];
if (isset($molecule['post_properties']['grid']) && $molecule['post_properties']['grid']) {
    $wrapper_class .= ' components-grid-wrapper components-grid-' . $molecule['grid_gap'];
}

// Infinite scroll pagination adjustment
if ($molecule['infinite']) {
    $molecule['pagination']['size'] = 99999;
    $molecule['pagination']['type'] = 'numbers';
}

// Post class initial
$post_class = isset($molecule['post_properties']['attributes']['class']) ? $molecule['post_properties']['attributes']['class'] : '';

// Remove schemas if disabled
if (!$molecule['schema']) {
    unset($molecule['post_properties']['attributes']['itemprop']);
    unset($molecule['post_properties']['attributes']['itemscope']);
    unset($molecule['post_properties']['attributes']['itemtype']);

    if (isset($molecule['post_properties']['content_atoms']['content'])) {
        $molecule['post_properties']['content_atoms']['content']['properties']['schema'] = false;
    }
    if (isset($molecule['post_properties']['header_atoms']['title'])) {
        $molecule['post_properties']['header_atoms']['title']['properties']['schema'] = false;
    }
    if (isset($molecule['post_properties']['image']) && $molecule['post_properties']['image']) {
        $molecule['post_properties']['image']['schema'] = false;
    }
}

$key = 0;
?>

<div <?php echo $attributes; ?>>

    <?php do_action('components_posts_before', $molecule); ?>

    <?php
        if ($molecule['filter']) {
            MakeitWorkPress\WP_Components\Build::atom('terms', is_array($molecule['filter']) ? $molecule['filter'] : []);
        }
    ?>

    <div class="molecule-posts-wrapper <?php echo esc_attr($wrapper_class); ?>">

        <?php
            // The current post is restored after the loop, so components after the posts (or an outer loop) keep their post
            $original_post = isset($GLOBALS['post']) ? $GLOBALS['post'] : null;
            MakeitWorkPress\WP_Components\Build::set_loop(true);
        ?>

        <?php if ($molecule['query']->posts) { ?>

            <?php foreach ($molecule['query']->posts as $post) { ?>

                <?php
                    $postID = isset($post->ID) && is_numeric($post->ID) ? $post->ID : $post;
                    $molecule['post_properties']['attributes']['class'] = $post_class;
                    $molecule['query']->the_post();
                    $molecule['post_properties']['attributes']['class'] .= implode(' ', get_post_class(' molecule-post', $postID));

                    if (isset($molecule['post_properties']['grid'][$key]) && is_array($molecule['post_properties']['grid'])) {
                        $molecule['post_properties']['attributes']['class'] .= ' components-' . $molecule['post_properties']['grid'][$key] . '-grid';
                    }

                    $key++;
                    // Allows our posts to have default attributes and common properties as regular atoms and molecules can have.
                    $post_properties = MakeitWorkPress\WP_Components\Props::set_default_properties('post', $molecule['post_properties']);
                    $post_attributes = MakeitWorkPress\WP_Components\Props::attributes($post_properties['attributes']);
                ?>

                <article <?php echo $post_attributes; ?>>

                    <?php if ($molecule['schema'] && $molecule['post_properties']['blog_schema']) { ?>
                        <span class="components-structured-data" itemprop="author" itemscope="itemscope" itemtype="http://schema.org/Person">
                            <meta itemprop="name" content="<?php the_author(); ?>">
                        </span>
                        <span class="components-structured-data" itemprop="publisher" itemscope="itemscope" itemtype="http://schema.org/Organization">
                            <span itemprop="logo" itemscope="itemscope" itemtype="http://schema.org/ImageObject">
                                <?php if (strpos($molecule['post_properties']['logo'], '.svg')) { ?>
                                    <meta itemprop="contentUrl" content="<?php echo esc_attr($molecule['post_properties']['logo']); ?>" />
                                    <meta itemprop="url" content="<?php bloginfo('url'); ?>" />
                                <?php } else { ?>
                                    <meta itemprop="url" content="<?php echo esc_attr($molecule['post_properties']['logo']); ?>" />
                                <?php } ?>
                            </span>
                            <meta itemprop="name" content="<?php echo esc_attr($molecule['post_properties']['organization'] ?: get_bloginfo('name')); ?>" />
                        </span>
                        <meta itemprop="mainEntityOfPage" content="<?php the_permalink(); ?>" />
                        <meta itemprop="datePublished" content="<?php echo esc_attr(get_the_date('c')); ?>" />
                        <meta itemprop="dateModified" content="<?php echo esc_attr(get_the_modified_date('c')); ?>" />
                    <?php } ?>

                    <?php
                        do_action('components_posts_post_before', $postID, $molecule);

                        if ($molecule['post_properties']['image']) {
                            MakeitWorkPress\WP_Components\Build::atom('image', $molecule['post_properties']['image']);
                        }
                    ?>

                    <?php if ($molecule['post_properties']['header_atoms']) { ?>
                        <header class="entry-header">
                            <?php
                                foreach ($molecule['post_properties']['header_atoms'] as $atom) {
                                    MakeitWorkPress\WP_Components\Build::atom($atom['atom'], $atom['properties'] ?? []);
                                }
                            ?>
                        </header>
                    <?php } ?>

                    <?php if ($molecule['post_properties']['content_atoms']) { ?>
                        <div class="entry-content">
                            <?php
                                foreach ($molecule['post_properties']['content_atoms'] as $atom) {
                                    MakeitWorkPress\WP_Components\Build::atom($atom['atom'], $atom['properties'] ?? []);
                                }
                            ?>
                        </div>
                    <?php } ?>

                    <?php if ($molecule['post_properties']['footer_atoms']) { ?>
                        <footer class="entry-footer">
                            <?php
                                foreach ($molecule['post_properties']['footer_atoms'] as $atom) {
                                    MakeitWorkPress\WP_Components\Build::atom($atom['atom'], $atom['properties'] ?? []);
                                }
                            ?>
                        </footer>
                    <?php } ?>

                    <?php do_action('components_posts_post_after', $postID, $molecule); ?>

                </article>

            <?php } ?>

            <?php
                // Fill remainder with empty spans for grid styling
                if (isset($molecule['post_properties']['grid']) && !is_array($molecule['post_properties']['grid'])) {
                    $columns = match($molecule['post_properties']['grid']) {
                        'half' => 2,
                        'third' => 3,
                        'fourth' => 4,
                        'fifth' => 5,
                        default => 1,
                    };
                    $remainder = ($columns - ($molecule['query']->post_count % $columns)) % $columns;
                    for ($i = 1; $i <= $remainder; $i++) {
                        echo '<span class="components-' . esc_attr($molecule['post_properties']['grid']) . '-grid"></span>';
                    }
                }
            ?>

        <?php } else { ?>
            <p class="atom-posts-none">
                <?php echo esc_html($molecule['none']); ?>
            </p>
        <?php } ?>

    </div>

    <?php
        if (is_array($molecule['pagination']) && $molecule['pagination']) {
            MakeitWorkPress\WP_Components\Build::atom('pagination', $molecule['pagination']);
        }

        MakeitWorkPress\WP_Components\Build::set_loop(false);

        // An inherited main query should be usable again by the rest of the template
        $molecule['query']->rewind_posts();
        $molecule['query']->in_the_loop = false;

        wp_reset_query();

        if ($original_post instanceof WP_Post) {
            $GLOBALS['post'] = $original_post;
            setup_postdata($original_post);
        }

        do_action('components_posts_after', $molecule);
    ?>

</div>
