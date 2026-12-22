<?php
namespace MakeitWorkPress\WP_Components\Components\Molecules;

use MakeitWorkPress\WP_Components\Components\Component;

defined("ABSPATH") or die("Go eat veggies!");

/**
 * Displays a generic section
 */
class Section extends Component
{

    /**
     * The parts that can be styled in the block editor, see Component::$parts
     * @access public
     */
    public static $parts = [
        "container" => ["label" => "Container", "selector" => '.components-container', "supports" => self::PART_BOX],
        "headings" => ["label" => "Headings", "selector" => 'h1, h2, h3, h4, h5, h6', "supports" => self::PART_TEXT],
        "links" => ["label" => "Links", "selector" => 'a:not(.wp-element-button):not(.atom-button)', "supports" => ["color"]],
        "links-hover" => ["label" => "Links (hover)", "selector" => 'a:not(.wp-element-button):not(.atom-button):hover', "supports" => ["color"]],
    ];
    public static $inner_blocks = true;

    public static $block = [
        "name" => "wpc/section",
        "title" => "Section",
        "description" => "Displays a section with columns, atoms and molecules.",
        "category" => "wpc-molecules",
        "icon" => "align-wide",
        "keywords" => ["section", "container", "layout"],
    ];

    public static $atts = [
        "atoms" => [
            "type" => "array",
            "default" => [],
            "items" => [
                "type" => "object",
                "properties" => [
                    "atom" => ["type" => "string"],
                    "properties" => ["type" => "object", "delegate" => true],
                ],
            ],
        ], // Atoms within the section
        "columns" => [
            "type" => "array",
            "default" => [],
            "items" => [
                "type" => "object",
                "properties" => [
                    "column" => ["type" => "string"],
                    "atoms" => ["type" => "array", "delegate" => true],
                    "molecules" => ["type" => "array", "delegate" => true],
                ],
            ],
        ], // Columns as ['column' => 'half', 'atoms' => [['atom' => 'name']], 'molecules' => []]
        "container" => ["type" => "boolean", "default" => true], // Wrap this component in a container
        "custom_action" => ["type" => "string", "default" => ""], // Adds custom actions next to the default section hooks. This value is sanitized.
        "grid" => ["type" => "boolean", "default" => false], // Whether to display a grid
        "grid_gap" => ["type" => "string", "default" => "default"], // The grid gap, if a grid is enabled
        "molecules" => [
            "type" => "array",
            "default" => [],
            "items" => [
                "type" => "object",
                "properties" => [
                    "molecule" => ["type" => "string"],
                    "properties" => ["type" => "object", "delegate" => true],
                ],
            ],
        ], // Molecules within the section
        "tag" => ["type" => "string", "default" => "section", "enum" => ["section", "header", "footer", "main", "div"]],
        "scroll" => ["type" => ["boolean", "object"], "default" => false], // Renders a scroll down button. Also accepts the properties for the scroll atom
        "video" => ["type" => "string", "default" => "", "url" => true], // The url for a video background
    ];

    protected function prepare_attributes(array $molecule): array
    {
        // Prevents the use of unsupported tags
        if (!in_array($molecule["tag"], ["div", "footer", "header", "main", "section"], true)) {
            $molecule["tag"] = "div";
        }

        // Adds wrapper classes if we don't have a container
        if (!$molecule["container"] && $molecule["grid"]) {
            $molecule["attributes"]["class"] .= " components-grid-wrapper components-grid-" . $molecule["grid_gap"];
        }

        return $molecule;
    }
}
