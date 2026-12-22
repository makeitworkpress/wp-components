<?php
namespace MakeitWorkPress\WP_Components\Components\Molecules;

use MakeitWorkPress\WP_Components\Components\Component;

defined("ABSPATH") or die("Go eat veggies!");

/**
 * Displays a generic WordPress footer
 */
class Footer extends Component
{

    /**
     * The parts that can be styled in the block editor, see Component::$parts
     * @access public
     */
    public static $parts = [
        "sidebars" => ["label" => "Widget Area", "selector" => '.molecule-footer-sidebars', "supports" => self::PART_BOX],
        "widget-titles" => ["label" => "Widget Titles", "selector" => '.molecule-footer-sidebars .widget-title, .molecule-footer-sidebars .widgettitle', "supports" => self::PART_TEXT],
        "socket" => ["label" => "Socket", "selector" => '.molecule-footer-socket', "supports" => self::PART_BOX],
        "container" => ["label" => "Container", "selector" => '.components-container', "supports" => self::PART_BOX],
        "links" => ["label" => "Links", "selector" => 'a:not(.wp-element-button):not(.atom-button)', "supports" => ["color"]],
        "links-hover" => ["label" => "Links (hover)", "selector" => 'a:not(.wp-element-button):not(.atom-button):hover', "supports" => ["color"]],
    ];
    public static $inner_blocks = true;

    public static $block = [
        "name" => "wpc/footer",
        "title" => "Footer",
        "description" => "Displays a WordPress footer with sidebars and atoms.",
        "category" => "wpc-molecules",
        "icon" => "minus",
        "keywords" => ["footer", "bottom", "sidebars"],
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
        ], // Atoms in the footer socket, each as ['atom' => 'name', 'properties' => []]
        "container" => ["type" => "boolean", "default" => true], // Wrap this component in a container
        "grid_gap" => ["type" => "string", "default" => "default"],
        "sidebars" => ["type" => "object", "default" => []], // The sidebar ids as keys and the grid class as value
        "video" => ["type" => "string", "default" => "", "url" => true], // The url for a video background
    ];

    protected function prepare_attributes(array $molecule): array
    {
        $this->extract_microdata($molecule);

        return $molecule;
    }
}
