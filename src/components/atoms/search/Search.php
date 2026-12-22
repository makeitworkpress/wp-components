<?php
namespace MakeitWorkPress\WP_Components\Components\Atoms;

use MakeitWorkPress\WP_Components\Components\Component;
use MakeitWorkPress\WP_Components\Props;

defined("ABSPATH") or die("Go eat veggies!");

/**
 * Displays a search form, optionally with live (ajax) results through the public_search ajax action
 */
class Search extends Component
{

    /**
     * The parts that can be styled in the block editor, see Component::$parts
     * @access public
     */
    public static $parts = [
        "field" => ["label" => "Search Field", "selector" => '.search-field', "supports" => self::PART_BUTTON],
        "button" => ["label" => "Search Button", "selector" => '.search-submit', "supports" => self::PART_BUTTON],
        "button-hover" => ["label" => "Search Button (hover)", "selector" => '.search-submit:hover', "supports" => self::PART_STATE],
        "results" => ["label" => "Results", "selector" => '.atom-search-results', "supports" => self::PART_BOX],
        "result-links" => ["label" => "Result Links", "selector" => '.atom-search-results a', "supports" => self::PART_TEXT],
        "all" => ["label" => "All Results Link", "selector" => '.atom-search-all', "supports" => self::PART_BUTTON],
        "expand" => ["label" => "Expand Icon", "selector" => '.atom-search-expand', "supports" => self::PART_TEXT],
    ];
    public static $block = [
        "name" => "wpc/search",
        "title" => "Search",
        "description" => "Displays a search form with optional AJAX.",
        "category" => "wpc-atoms",
        "icon" => "search",
        "keywords" => ["search", "form", "find"],
    ];

    public static $atts = [
        "ajax" => ["type" => "boolean", "default" => false], // Enables the ajax live search
        "all" => ["type" => "string", "default" => ""], // The text for the link to all search results
        "collapse" => ["type" => "boolean", "default" => false], // If collapsed, only shows a search icon that opens a form upon click
        "form" => ["type" => "string", "default" => ""], // The search form html. Defaults to get_search_form()
        "link" => ["type" => "string", "default" => "", "url" => true], // The link to all search results
        "types" => ["type" => "array", "default" => [], "items" => ["type" => "string"]], // Post types to include in search
    ];

    protected static function runtime_defaults(): array
    {
        return [
            "all" => __("View all search results", WP_COMPONENTS_LANGUAGE),
            "form" => get_search_form(false),
            "link" => esc_url(get_search_link("")),
        ];
    }

    protected function prepare_attributes(array $atom): array
    {
        // The data attributes used by the live search script. These can be overwritten through the attributes property.
        $atom["attributes"]["data"] = wp_parse_args(isset($atom["attributes"]["data"]) ? $atom["attributes"]["data"] : [], [
            "appear" => "bottom", // Determines from which direction posts appear. Accepts bottom, top, left or right
            "delay" => 500, // Delay to start searching after typing
            "length" => 3, // The length of the search string to start querying with ajax
            "none" => __("Bummer! No results found", WP_COMPONENTS_LANGUAGE),
            "number" => 5, // The amount of posts to query with ajax
            "types" => "", // Post types to search for, seperated by ,
        ]);

        if ($atom["collapse"]) {
            $atom["attributes"]["class"] .= " atom-search-collapse";
        }

        if ($atom["ajax"]) {
            $atom["attributes"]["class"] .= " atom-search-ajax";
        }

        // Modify search for certain post types
        $types = isset($_GET["post_type"]) && is_string($_GET["post_type"]) ? Props::public_post_types(wp_unslash($_GET["post_type"])) : "";

        if ($atom["types"]) {
            $types = $types ? $types : implode(",", $atom["types"]);
        }

        if ($types) {
            $atom["attributes"]["data"]["types"] = $types;
            $atom["form"] = str_replace(
                "</form>",
                '<input type="hidden" name="post_type" value="' . esc_attr($types) . '"></form>',
                $atom["form"],
            );
        }

        return $atom;
    }
}
