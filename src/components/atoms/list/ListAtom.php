<?php
namespace MakeitWorkPress\WP_Components\Components\Atoms;

use MakeitWorkPress\WP_Components\Components\Component;

defined("ABSPATH") or die("Go eat veggies!");

/**
 * Displays a list of items. Named ListAtom because list is a reserved word in PHP.
 */
class ListAtom extends Component
{

    /**
     * The parts that can be styled in the block editor, see Component::$parts
     * @access public
     */
    public static $parts = [
        "items" => ["label" => "Items", "selector" => '.components-list-item', "supports" => self::PART_BOX],
        "icons" => ["label" => "Icons", "selector" => '.components-list-item > i', "supports" => self::PART_TEXT],
        "titles" => ["label" => "Titles", "selector" => '.components-list-item-title', "supports" => self::PART_TEXT],
        "title-links" => ["label" => "Title Links", "selector" => '.components-list-item-title a', "supports" => ["color"]],
        "text" => ["label" => "Text", "selector" => '.components-list-item-content p', "supports" => self::PART_TEXT],
    ];
    public static $block = [
        "name" => "wpc/list",
        "title" => "List",
        "description" => "Displays a list of items with icons.",
        "category" => "wpc-atoms",
        "icon" => "list-view",
        "keywords" => ["list", "items", "features"],
    ];

    public static $atts = [
        "grid" => ["type" => "boolean", "default" => false], // Displays the list in a grid
        "grid_gap" => ["type" => "string", "default" => "default"],
        "hover_item" => ["type" => "string", "default" => ""], // A hover.css class applied to each item. Requires hover to be set true in Boot().
        "items" => [
            "type" => "array",
            "default" => [],
            "items" => [
                "type" => "object",
                "properties" => [
                    "column" => ["type" => "string"],
                    "description" => ["type" => "string", "rich" => true],
                    "icon" => ["type" => "string"],
                    "link" => ["type" => "string", "url" => true],
                    "title" => ["type" => "string", "rich" => true],
                ],
            ],
        ],
        "style" => ["type" => "string", "default" => "default", "enum" => ["default", "card"]],
        "title_tag" => ["type" => "string", "default" => "h4", "enum" => ["h2", "h3", "h4", "h5", "h6", "p", "div", "span", "strong"]],
    ];

    protected function prepare_attributes(array $atom): array
    {
        $atom["attributes"]["class"] .= " components-list-" . $atom["style"];

        if ($atom["grid"]) {
            $atom["attributes"]["class"] .= " components-grid-wrapper components-grid-" . $atom["grid_gap"];
        }

        return $atom;
    }
}
