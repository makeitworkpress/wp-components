<?php
namespace MakeitWorkPress\WP_Components\Components\Atoms;

use MakeitWorkPress\WP_Components\Components\Component;

defined("ABSPATH") or die("Go eat veggies!");

/**
 * Displays clickable terms from a taxonomy
 */
class Terms extends Component
{

    /**
     * The parts that can be styled in the block editor, see Component::$parts
     * @access public
     */
    public static $parts = [
        "terms" => ["label" => "Terms", "selector" => '.atom-term', "supports" => self::PART_BUTTON],
        "terms-hover" => ["label" => "Terms (hover)", "selector" => '.atom-term:hover', "supports" => self::PART_STATE],
        "separators" => ["label" => "Separators", "selector" => '.atom-terms-seperator', "supports" => self::PART_TEXT],
    ];
    protected static $merge_deep = false;

    public static $block = [
        "name" => "wpc/terms",
        "title" => "Terms",
        "description" => "Displays clickable terms from a taxonomy.",
        "category" => "wpc-atoms",
        "icon" => "category",
        "keywords" => ["terms", "taxonomy", "filter", "tags"],
    ];

    public static $atts = [
        "after" => ["type" => "string", "default" => "", "rich" => true], // Content after each term
        "args" => ["type" => "object", "default" => ["taxonomy" => "post_tag"]], // Arguments for get_terms
        "before" => ["type" => "string", "default" => "", "rich" => true], // Content before each term
        "hover_item" => ["type" => "string", "default" => ""], // A hover.css class applied to each item. Requires hover to be set true in Boot().
        "seperator" => ["type" => "string", "default" => "/"], // Content that seperates terms
        "terms" => ["type" => "array", "default" => []], // A custom array of terms
        "term_style" => ["type" => "string", "default" => "normal", "enum" => ["normal", "button"]],
    ];

    protected function prepare_attributes(array $atom): array
    {
        if (empty($atom["terms"])) {
            $atom["terms"] = get_terms($atom["args"]);
        }

        // Save taxonomy for filtering
        if (isset($atom["args"]["taxonomy"]) && !isset($atom["attributes"]["data"]["taxonomy"])) {
            $atom["attributes"]["data"]["taxonomy"] = $atom["args"]["taxonomy"];
        }

        return $atom;
    }
}
