<?php
namespace MakeitWorkPress\WP_Components\Components\Atoms;

use MakeitWorkPress\WP_Components\Components\Component;

defined("ABSPATH") or die("Go eat veggies!");

/**
 * Displays breadcrumb navigation
 */
class Breadcrumbs extends Component
{

    /**
     * The parts that can be styled in the block editor, see Component::$parts
     * @access public
     */
    public static $parts = [
        "links" => ["label" => "Links", "selector" => 'a', "supports" => self::PART_TEXT],
        "links-hover" => ["label" => "Links (hover)", "selector" => 'a:hover', "supports" => self::PART_STATE],
        "current" => ["label" => "Current Page", "selector" => 'li:last-child a', "supports" => self::PART_TEXT],
        "separators" => ["label" => "Separators", "selector" => '.atom-breadcrumbs-seperator', "supports" => self::PART_TEXT],
    ];
    public static $block = [
        "name" => "wpc/breadcrumbs",
        "title" => "Breadcrumbs",
        "description" => "Displays breadcrumb navigation.",
        "category" => "wpc-atoms",
        "icon" => "carrot",
        "keywords" => ["breadcrumbs", "navigation", "path"],
    ];

    public static $atts = [
        "archive" => ["type" => ["boolean", "object"], "default" => false], // Shows the post archive link for posts. Also accepts a ['title' => '', 'url' => ''] array
        "home" => ["type" => "string", "default" => ""], // Text for the homepage link
        "schema" => ["type" => "boolean", "default" => true], // Adds the breadcrumbs to the structured data (JSON-LD) as BreadcrumbList
        "seperator" => ["type" => "string", "default" => "&rsaquo;"], // The seperator between breadcrumbs
        "taxonomy" => ["type" => ["boolean", "string"], "default" => false], // Shows the terms of a post. True takes the first taxonomy of a post, a string a specific taxonomy
        "locations" => ["type" => "object", "default" => []], // The titles per location, keyed by the is_{location} conditional
    ];

    protected static function runtime_defaults(): array
    {
        $queried = get_queried_object();

        return [
            "home" => __("Home", WP_COMPONENTS_LANGUAGE),
            "locations" => [
                "404" => __("404", WP_COMPONENTS_LANGUAGE),
                "archive" => isset($queried->labels->name) ? $queried->labels->name : "",
                "author" => "",
                "category" => single_cat_title("", false),
                "day" => get_the_date(),
                "home" => isset($queried->post_title) ? $queried->post_title : "",
                "month" => get_the_date("F Y"),
                "page" => get_the_title(),
                "search" => sprintf(__("Search Results: %s", WP_COMPONENTS_LANGUAGE), urldecode(get_query_var("s"))),
                "single" => get_the_title(),
                "tag" => single_tag_title("", false),
                "tax" => single_term_title("", false),
                "year" => get_the_date("Y"),
            ],
        ];
    }

    protected function prepare_attributes(array $atom): array
    {
        $this->extract_microdata($atom);

        return $atom;
    }

    /**
     * Builds the list of breadcrumbs for the current request, as done in version 1 of the breadcrumbs atom.
     *
     * @param array $atom The properties of the breadcrumbs
     *
     * @return array The breadcrumbs, each with a title and url
     */
    public static function get_breadcrumbs(array $atom): array
    {
        $queried = get_queried_object();
        $page = isset($queried->ID) ? $queried->ID : 0;
        $shop = class_exists("WooCommerce") && function_exists("wc_get_page_id") ? wc_get_page_id("shop") : 0;
        $breadcrumbs = [];

        // Loop through our locations and see which matches the current request. If multiple match, the last one wins.
        foreach ($atom["locations"] as $location => $title) {
            $condition = "is_" . $location;

            if (!function_exists($condition) || !$condition()) {
                continue;
            }

            $breadcrumbs = [];
            $url = "";

            if ($location == "home") {
                $url = get_permalink($page);
            }

            if ($location == "404") {
                $url = "#";
            }

            // Post type archives
            if ($location == "archive") {
                $url = isset($queried->name) ? get_post_type_archive_link($queried->name) : "";

                if ($shop && isset($queried->name) && $queried->name == "product") {
                    $url = get_permalink($shop);
                    $title = get_the_title($shop);
                }
            }

            // Author Archives
            if ($location == "author") {
                $author = get_userdata(get_query_var("author"));
                $title = $author ? $author->display_name : $title;
                $url = $author ? get_author_posts_url($author->ID) : "";
            }

            // Date, Month or Yearly archives
            if ($location == "day") {
                $url = get_day_link(get_query_var("year"), get_query_var("monthnum"), get_query_var("day"));
            } elseif ($location == "month") {
                $url = get_month_link(get_query_var("year"), get_query_var("monthnum"));
            } elseif ($location == "year") {
                $url = get_year_link(get_query_var("year"));
            }

            // Single or page
            if ($location == "page" || $location == "single") {
                $url = get_permalink();
                $post = get_post();

                if (!$post) {
                    continue;
                }

                // Archive link
                if ($atom["archive"] && $location == "single") {
                    if (isset($atom["archive"]["title"]) && isset($atom["archive"]["url"])) {
                        $breadcrumbs[] = ["title" => $atom["archive"]["title"], "url" => $atom["archive"]["url"]];
                    } elseif ($post->post_type == "product" && $shop) {
                        $breadcrumbs[] = ["title" => get_the_title($shop), "url" => get_permalink($shop)];
                    } elseif ($post->post_type == "post" && get_option("page_for_posts") && get_option("show_on_front") == "page") {
                        $breadcrumbs[] = ["title" => get_the_title(get_option("page_for_posts")), "url" => get_permalink(get_option("page_for_posts"))];
                    } elseif ($object = get_post_type_object($post->post_type)) {
                        $breadcrumbs[] = ["title" => $object->labels->name, "url" => get_post_type_archive_link($post->post_type)];
                    }
                }

                // Page/Post Ancestors can display if we do not display our taxonomies
                $ancestors = get_ancestors($post->ID, $post->post_type);

                if ($ancestors && !$atom["taxonomy"]) {
                    foreach (array_reverse($ancestors) as $ancestor) {
                        $breadcrumbs[] = ["title" => get_the_title($ancestor), "url" => get_permalink($ancestor)];
                    }
                }

                // If we list taxonomies
                if ($atom["taxonomy"] && $location == "single") {
                    $breadcrumbs = array_merge($breadcrumbs, self::get_term_breadcrumbs($post, $atom["taxonomy"], (bool) $shop));
                }
            }

            // Search
            if ($location == "search") {
                $url = get_search_link(get_query_var("s"));
            }

            // Terms
            if (($location == "category" || $location == "tag" || $location == "tax") && isset($queried->term_id)) {
                $url = get_term_link($queried);

                // We can prefix the post type for products or custom values
                if ($shop && $queried->taxonomy == "product_cat") {
                    $breadcrumbs[] = ["title" => get_the_title($shop), "url" => get_permalink($shop)];
                } elseif (isset($atom["archive"]["title"]) && isset($atom["archive"]["url"])) {
                    $breadcrumbs[] = ["title" => $atom["archive"]["title"], "url" => $atom["archive"]["url"]];
                } elseif ($atom["archive"]) {
                    $taxonomy = get_taxonomy($queried->taxonomy);
                    $object = isset($taxonomy->object_type[0]) ? get_post_type_object($taxonomy->object_type[0]) : null;
                    if ($object) {
                        $breadcrumbs[] = ["title" => $object->labels->name, "url" => get_post_type_archive_link($object->name)];
                    }
                }

                // Ancestors
                $ancestors = get_ancestors($queried->term_id, $queried->taxonomy);

                if (is_array($ancestors) && $ancestors) {
                    foreach (array_reverse($ancestors) as $ancestor) {
                        $term = get_term($ancestor);
                        $breadcrumbs[] = ["title" => isset($term->name) ? $term->name : "", "url" => get_term_link($ancestor)];
                    }
                }
            }

            $breadcrumbs[] = ["title" => $title, "url" => is_wp_error($url) ? "" : $url];
        }

        // Allow breadcrumbs to be filtered
        return (array) apply_filters("components_breadcrumbs", $breadcrumbs);
    }

    /**
     * Retrieves the breadcrumbs for the terms of a post
     *
     * @param \WP_Post    $post      The post
     * @param bool|string $taxonomy  True for the first taxonomy of the post, or a taxonomy name
     * @param bool        $is_shop   Whether WooCommerce is active
     *
     * @return array The term breadcrumbs
     */
    private static function get_term_breadcrumbs($post, $taxonomy, bool $is_shop): array
    {
        $breadcrumbs = [];

        // Products are an exception, we always look for the product category
        if ($post->post_type == "product" && $is_shop) {
            $taxonomy = "product_cat";
        } elseif ($taxonomy === true) {
            $taxonomy = false;
            foreach ((array) get_post_taxonomies($post) as $post_taxonomy) {
                // Skip polylang taxonomies
                if (!in_array($post_taxonomy, ["language", "post_translations"])) {
                    $taxonomy = $post_taxonomy;
                    break;
                }
            }
        }

        if (!$taxonomy) {
            return $breadcrumbs;
        }

        $terms = get_the_terms($post, $taxonomy);
        $term = is_array($terms) ? $terms[0] : false;

        if (!$term) {
            return $breadcrumbs;
        }

        // Term ancestors
        foreach ((array) get_ancestors($term->term_id, $taxonomy) as $ancestor) {
            $ancestor_term = get_term($ancestor);
            $breadcrumbs[] = ["title" => isset($ancestor_term->name) ? $ancestor_term->name : "", "url" => get_term_link($ancestor)];
        }

        $breadcrumbs[] = ["title" => $term->name, "url" => get_term_link($term)];

        // Term children, but only those that are also attached to the post
        $children = get_term_children($term->term_id, $taxonomy);

        if ($children && !is_wp_error($children)) {
            $term_ids = wp_list_pluck($terms, "term_id");

            foreach ($children as $child) {
                if (!in_array($child, $term_ids)) {
                    continue;
                }

                $child_term = get_term($child);
                $breadcrumbs[] = ["title" => isset($child_term->name) ? $child_term->name : "", "url" => get_term_link($child)];
            }
        }

        return $breadcrumbs;
    }
}
