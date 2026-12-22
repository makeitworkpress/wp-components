<?php
namespace MakeitWorkPress\WP_Components\Components\Molecules;

use MakeitWorkPress\WP_Components\Build;
use MakeitWorkPress\WP_Components\Components\Component;
use MakeitWorkPress\WP_Components\Props;

defined("ABSPATH") or die("Go eat veggies!");

/**
 * Displays a generic post grid or list
 */
class Posts extends Component
{

    /**
     * The parts that can be styled in the block editor, see Component::$parts
     * @access public
     */
    public static $parts = [
        "items" => ["label" => "Posts", "selector" => '.molecule-post', "supports" => self::PART_BOX],
        "image" => ["label" => "Images", "selector" => '.entry-image img', "supports" => self::PART_BOX],
        "titles" => ["label" => "Titles", "selector" => '.entry-title, .entry-title a', "supports" => self::PART_TEXT],
        "titles-hover" => ["label" => "Titles (hover)", "selector" => '.entry-title a:hover', "supports" => ["color"]],
        "header" => ["label" => "Header", "selector" => '.entry-header', "supports" => self::PART_TEXT],
        "text" => ["label" => "Text", "selector" => '.entry-content', "supports" => self::PART_TEXT],
        "footer" => ["label" => "Footer", "selector" => '.entry-footer', "supports" => self::PART_TEXT],
        "buttons" => ["label" => "Buttons", "selector" => '.entry-footer .atom-button', "supports" => self::PART_BUTTON],
        "buttons-hover" => ["label" => "Buttons (hover)", "selector" => '.entry-footer .atom-button:hover', "supports" => self::PART_STATE],
        "pagination" => ["label" => "Pagination", "selector" => '.atom-pagination .page-numbers', "supports" => self::PART_BUTTON],
        "pagination-current" => ["label" => "Current Page", "selector" => '.atom-pagination .page-numbers.current', "supports" => self::PART_STATE],
        "none" => ["label" => "No Posts Text", "selector" => '.atom-posts-none', "supports" => self::PART_TEXT],
    ];
    public static $block = [
        "name" => "wpc/posts",
        "title" => "Posts",
        "description" => "Displays a post grid or list with customizable atoms.",
        "category" => "wpc-molecules",
        "icon" => "grid-view",
        "keywords" => ["posts", "grid", "list", "blog"],
    ];

    public static $atts = [
        "ajax" => ["type" => "boolean", "default" => true], // To paginate using ajax
        "filter" => ["type" => ["boolean", "object"], "default" => false], // Adds a terms filter. Accepts the properties for the terms atom
        "grid_gap" => ["type" => "string", "default" => "default"], // The gap between posts
        "infinite" => ["type" => "boolean", "default" => false], // To allow infinite scroll
        "inherit" => ["type" => "boolean", "default" => false], // Uses the current (main) query, such as the posts of an archive or search. Overrides query and query_args
        "none" => ["type" => "string", "default" => ""], // The text if no posts are found
        "pagination" => ["type" => ["object", "boolean"], "default" => ["type" => "numbers"]], // Properties for the pagination atom, or false to disable
        "post_properties" => ["type" => "object", "default" => []], // Properties for each post. See runtime_defaults
        "query" => ["type" => ["object", "null"], "default" => null], // A custom WP_Query. Useful in existing WordPress templates
        "query_args" => ["type" => "object", "default" => []], // Query arguments for retrieving posts
        "schema" => ["type" => "boolean", "default" => true], // Adds the posts as ItemList to the structured data (JSON-LD)
        "view" => ["type" => "string", "default" => "list"], // Type of display. Accepts list, grid or a custom class
        "wrapper" => ["type" => "string", "default" => ""], // Wrapper class for posts
    ];

    protected static function runtime_defaults(): array
    {
        return [
            "none" => __("Bummer! No posts found.", WP_COMPONENTS_LANGUAGE),
            "post_properties" => [
                "attributes" => [],
                "blog_schema" => true, // Deprecated: the posts are described as a list (ItemList) in the structured data
                "content_atoms" => [
                    "content" => ["atom" => "content", "properties" => ["type" => "excerpt"]],
                ],
                "footer_atoms" => [
                    "button" => [
                        "atom" => "button",
                        "properties" => ["float" => "right", "label" => __("View post", WP_COMPONENTS_LANGUAGE), "link" => "post", "size" => "small"],
                    ],
                ],
                "header_atoms" => [
                    "title" => [
                        "atom" => "title",
                        "properties" => ["attributes" => ["class" => "entry-title"], "tag" => "h2", "link" => "post"],
                    ],
                ],
                "image" => ["attributes" => ["class" => "entry-image"], "link" => "post", "size" => "medium", "enlarge" => true],
                "logo" => "data:image/gif;base64,R0lGODlhAQABAAAAACH5BAEKAAEALAAAAAABAAEAAAICTAEAOw==",
                "organization" => get_bloginfo("name"),
                "publisher" => "Organization", // Accepts organization or person
            ],
        ];
    }

    protected static function convert_legacy_properties(array $props): array
    {
        if (isset($props["post_properties"]) && is_array($props["post_properties"])) {
            $props["post_properties"] = Props::convert_camels($props["post_properties"]);
        }

        return $props;
    }

    protected function prepare_attributes(array $molecule): array
    {
        // Used to match requests for ajax. Must be unique if multiple elements are on one page
        if (empty($molecule["attributes"]["data"]["id"])) {
            $molecule["attributes"]["data"]["id"] = "molecule-posts";
        }

        $this->extract_microdata($molecule);

        foreach (["ajax" => "ajax", "infinite" => "infinite"] as $option => $class) {
            if ($molecule[$option]) {
                $molecule["attributes"]["class"] .= " molecule-posts-" . $class;
            }
        }

        if ($molecule["view"]) {
            $molecule["attributes"]["class"] .= " molecule-posts-" . $molecule["view"];
        }

        // Block properties are untrusted: a custom query can't be passed and query arguments are restricted to published, public posts
        if (Build::is_sanitizing()) {
            $molecule["query"] = null;
            $molecule["query_args"] = self::sanitize_block_query_args(is_array($molecule["query_args"]) ? $molecule["query_args"] : []);
        }

        // Uses the current query. Previews in the block editor have no meaningful main query, so those fall back to the query arguments
        if ($molecule["inherit"] && !Build::is_rest_request()) {
            global $wp_query;
            $molecule["query"] = $wp_query;
        }

        return $molecule;
    }

    /**
     * Restricts query arguments coming from a block to an allowlist, public post types and published posts
     *
     * @param array $args The query arguments
     *
     * @return array The sanitized query arguments
     */
    public static function sanitize_block_query_args(array $args): array
    {
        $allowed = (array) apply_filters("components_block_query_args", [
            "author", "author__in", "author__not_in", "author_name", "cat", "category__and", "category__in", "category__not_in",
            "category_name", "ignore_sticky_posts", "offset", "order", "orderby", "post__in", "post__not_in", "post_parent",
            "post_parent__in", "post_parent__not_in", "post_type", "posts_per_page", "s", "tag", "tag__and", "tag__in",
            "tag__not_in", "tag_id", "tax_query",
        ]);

        $args = array_intersect_key($args, array_flip($allowed));

        // Public post types only
        $public = get_post_types(["public" => true]);
        $types = isset($args["post_type"]) ? array_intersect((array) $args["post_type"], $public) : [];
        $args["post_type"] = $types ? array_values($types) : "post";

        // Only published posts, and a sensible maximum amount
        $args["post_status"] = "publish";
        if (isset($args["posts_per_page"])) {
            $number = intval($args["posts_per_page"]);
            $args["posts_per_page"] = $number < 1 ? 100 : min($number, 100);
        }

        if (isset($args["orderby"]) && !in_array($args["orderby"], ["author", "comment_count", "date", "ID", "menu_order", "modified", "name", "none", "parent", "post__in", "rand", "relevance", "title"], true)) {
            unset($args["orderby"]);
        }

        if (isset($args["order"]) && !in_array(strtoupper((string) $args["order"]), ["ASC", "DESC"], true)) {
            unset($args["order"]);
        }

        return $args;
    }
}
