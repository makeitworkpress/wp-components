<?php
namespace MakeitWorkPress\WP_Components\Components\Atoms;

use MakeitWorkPress\WP_Components\Components\Component;

defined("ABSPATH") or die("Go eat veggies!");

/**
 * Displays an archive title
 */
class ArchiveTitle extends Component
{

    /**
     * The parts that can be styled in the block editor, see Component::$parts
     * @access public
     */
    public static $parts = [
        "highlight" => ["label" => "Highlighted Text", "selector" => 'span', "supports" => self::PART_TEXT],
    ];
    public static $block = [
        "name" => "wpc/archive-title",
        "title" => "Archive Title",
        "description" => "Displays the current archive title.",
        "category" => "wpc-atoms",
        "icon" => "archive",
        "keywords" => ["archive", "title", "heading"],
    ];

    public static $atts = [
        "custom" => ["type" => "string", "default" => "", "rich" => true], // A custom title, overwriting the automatic title
        "types" => ["type" => "object", "default" => []], // The titles per archive type, keyed by the is_{type} conditional (not_found for is_404)
    ];

    protected static function runtime_defaults(): array
    {
        global $wp_query;

        $found_posts = isset($wp_query->found_posts) ? $wp_query->found_posts : 0;
        $queried = get_queried_object();

        return [
            "types" => [
                "author" => __("Posts Author Archive: %s", WP_COMPONENTS_LANGUAGE),
                "category" => single_cat_title("", false),
                "day" => sprintf(__("Daily Archives: %s", WP_COMPONENTS_LANGUAGE), "<span>" . get_the_date() . "</span>"),
                "default" => isset($queried->labels->name) ? $queried->labels->name : __("Blog Archives", WP_COMPONENTS_LANGUAGE),
                "home" => isset($queried->post_title) ? $queried->post_title : __("Blog Archives", WP_COMPONENTS_LANGUAGE),
                "not_found" => __("404 - Page not found", WP_COMPONENTS_LANGUAGE), // Uses is_404
                "month" => sprintf(__("Monthly Archives: %s", WP_COMPONENTS_LANGUAGE), "<span>" . get_the_date("F Y") . "</span>"),
                "search" => sprintf(
                    _n("%1\$s result for: %2\$s", "%1\$s results for: %2\$s", $found_posts, WP_COMPONENTS_LANGUAGE),
                    "<span>" . number_format_i18n($found_posts) . "</span>",
                    "<span>" . get_search_query() . "</span>",
                ),
                "tag" => sprintf(__("Posts tagged: %s", WP_COMPONENTS_LANGUAGE), "<span>" . single_tag_title("", false) . "</span>"),
                "tax" => single_term_title("", false),
                "year" => sprintf(__("Yearly Archives: <span>%s</span>", WP_COMPONENTS_LANGUAGE), get_the_date("Y")),
            ],
        ];
    }
}
