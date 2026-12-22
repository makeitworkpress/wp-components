<?php
namespace MakeitWorkPress\WP_Components\Components\Molecules;

use MakeitWorkPress\WP_Components\Components\Component;

defined("ABSPATH") or die("Go eat veggies!");

/**
 * Displays a generic WordPress header
 */
class Header extends Component
{

    /**
     * The parts that can be styled in the block editor, see Component::$parts
     * @access public
     */
    public static $parts = [
        "container" => ["label" => "Container", "selector" => '.components-container', "supports" => self::PART_BOX],
        "links" => ["label" => "Links", "selector" => 'a:not(.wp-element-button):not(.atom-button)', "supports" => ["color"]],
        "links-hover" => ["label" => "Links (hover)", "selector" => 'a:not(.wp-element-button):not(.atom-button):hover', "supports" => ["color"]],
    ];
    public static $inner_blocks = true;

    public static $block = [
        "name" => "wpc/header",
        "title" => "Header",
        "description" => "Displays a WordPress header with navigation and atoms.",
        "category" => "wpc-molecules",
        "icon" => "minus",
        "keywords" => ["header", "top", "navigation"],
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
        ], // The atoms in the main part of the header
        "container" => ["type" => "boolean", "default" => true], // Wrap this component in a container
        "fixed" => ["type" => "boolean", "default" => true], // If we have a fixed header
        "headroom" => ["type" => "boolean", "default" => false], // If we apply a headroom effect to the header
        "shrink" => ["type" => "boolean", "default" => false], // Shrink the header when scrolling
        "socket_atoms" => [
            "type" => "array",
            "default" => [],
            "items" => [
                "type" => "object",
                "properties" => [
                    "atom" => ["type" => "string"],
                    "properties" => ["type" => "object", "delegate" => true],
                ],
            ],
        ], // An extra bottom part in the header
        "transparent" => ["type" => "boolean", "default" => false], // If the header is transparent
        "top_atoms" => [
            "type" => "array",
            "default" => [],
            "items" => [
                "type" => "object",
                "properties" => [
                    "atom" => ["type" => "string"],
                    "properties" => ["type" => "object", "delegate" => true],
                ],
            ],
        ], // An extra top part in the header
        "video" => ["type" => "string", "default" => "", "url" => true], // The url for a video background
    ];

    protected function prepare_attributes(array $molecule): array
    {
        $molecule["attributes"]["class"] .= " molecule-header-top";

        $this->extract_microdata($molecule);

        foreach (["fixed", "headroom", "shrink", "transparent"] as $option) {
            if ($molecule[$option]) {
                $molecule["attributes"]["class"] .= " molecule-header-" . $option;
            }
        }

        return $molecule;
    }
}
