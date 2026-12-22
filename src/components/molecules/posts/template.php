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

/**
 * The posts are described as one list (ItemList) in the structured data, so the atoms within the posts don't describe them.
 * Microdata for the posts, which may be passed as attributes, is no longer used.
 */
unset($molecule['post_properties']['attributes']['itemprop']);
unset($molecule['post_properties']['attributes']['itemscope']);
unset($molecule['post_properties']['attributes']['itemtype']);

foreach (['header_atoms', 'content_atoms', 'footer_atoms'] as $atoms) {
    if (!empty($molecule['post_properties'][$atoms]) && is_array($molecule['post_properties'][$atoms])) {
        foreach ($molecule['post_properties'][$atoms] as $name => $atom) {
            if (is_array($atom)) {
                $molecule['post_properties'][$atoms][$name]['properties']['schema'] = false;
                unset($molecule['post_properties'][$atoms][$name]['properties']['attributes']['itemprop']);
            }
        }
    }
}

if (isset($molecule['post_properties']['image']) && is_array($molecule['post_properties']['image'])) {
    $molecule['post_properties']['image']['schema'] = false;
}

// The items of the list, numbered from the first post of the current page
$schema_items = [];
$schema_position = max(0, (int) $molecule['query']->get('paged') - 1) * max(0, (int) $molecule['query']->get('posts_per_page'));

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

                    <?php
                        $schema_items[] = [
                            '@type' => 'ListItem',
                            'position' => $schema_position + count($schema_items) + 1,
                            'url' => get_permalink(),
                            'name' => MakeitWorkPress\WP_Components\Schema::text(get_the_title()),
                        ];
                    ?>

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
                                    MakeitWorkPress\WP_Components\Build::nested($atom);
                                }
                            ?>
                        </header>
                    <?php } ?>

                    <?php if ($molecule['post_properties']['content_atoms']) { ?>
                        <div class="entry-content">
                            <?php
                                foreach ($molecule['post_properties']['content_atoms'] as $atom) {
                                    MakeitWorkPress\WP_Components\Build::nested($atom);
                                }
                            ?>
                        </div>
                    <?php } ?>

                    <?php if ($molecule['post_properties']['footer_atoms']) { ?>
                        <footer class="entry-footer">
                            <?php
                                foreach ($molecule['post_properties']['footer_atoms'] as $atom) {
                                    MakeitWorkPress\WP_Components\Build::nested($atom);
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

        if ($molecule['schema'] && $schema_items) {
            MakeitWorkPress\WP_Components\Schema::add([
                '@id' => MakeitWorkPress\WP_Components\Schema::current_url() . '#' . sanitize_html_class($molecule['attributes']['data']['id']),
                '@type' => 'ItemList',
                'itemListElement' => $schema_items,
            ]);
        }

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
