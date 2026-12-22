<?php
namespace MakeitWorkPress\WP_Components\Components\Atoms;

use MakeitWorkPress\WP_Components\Components\Component;

defined("ABSPATH") or die("Go eat veggies!");

/**
 * Displays tabbed content
 */
class Tabs extends Component
{

    /**
     * The parts that can be styled in the block editor, see Component::$parts
     * @access public
     */
    public static $parts = [
        "navigation" => ["label" => "Navigation", "selector" => '.atom-tabs-navigation', "supports" => self::PART_BOX],
        "tabs" => ["label" => "Tabs", "selector" => '.atom-tabs-navigation .atom-tab', "supports" => self::PART_BUTTON],
        "tabs-hover" => ["label" => "Tabs (hover)", "selector" => '.atom-tabs-navigation .atom-tab:hover', "supports" => self::PART_STATE],
        "tab-active" => ["label" => "Active Tab", "selector" => '.atom-tabs-navigation .atom-tab.active', "supports" => self::PART_STATE],
        "content" => ["label" => "Content", "selector" => '.atom-tabs-content', "supports" => self::PART_BOX],
        "text" => ["label" => "Text", "selector" => '.atom-tabs-content section', "supports" => self::PART_TEXT],
    ];
    protected static $merge_deep = false;

    public static $block = [
        "name" => "wpc/tabs",
        "title" => "Tabs",
        "description" => "Displays tabbed content sections.",
        "category" => "wpc-atoms",
        "icon" => "table-row-after",
        "keywords" => ["tabs", "sections", "content"],
    ];

    public static $atts = [
        "hover_item" => ["type" => "string", "default" => ""], // A hover.css class applied to each item. Requires hover to be set true in Boot().
        "position" => ["type" => "string", "default" => "top", "enum" => ["top", "bottom", "left", "right"]],
        "tabs" => [
            "type" => ["object", "array"],
            "default" => [],
            "items" => [
                "type" => "object",
                "properties" => [
                    "content" => ["type" => "string", "rich" => true],
                    "icon" => ["type" => "string"],
                    "link" => ["type" => "string", "url" => true],
                    "title" => ["type" => "string", "rich" => true],
                ],
            ],
        ], // Tabs keyed by an id, each with content, icon, link or title
    ];

    protected function prepare_attributes(array $atom): array
    {
        $atom["attributes"]["class"] .= " atom-tabs-" . $atom["position"];

        return $atom;
    }
}
