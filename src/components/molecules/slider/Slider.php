<?php
namespace MakeitWorkPress\WP_Components\Components\Molecules;

use MakeitWorkPress\WP_Components\Components\Component;

defined("ABSPATH") or die("Go eat veggies!");

/**
 * Displays a slider component based upon Tiny Slider
 */
class Slider extends Component
{

    /**
     * The parts that can be styled in the block editor, see Component::$parts
     * @access public
     */
    public static $parts = [
        "slides" => ["label" => "Slides", "selector" => '.molecule-slide-wrapper', "supports" => self::PART_BOX],
        "captions" => ["label" => "Captions", "selector" => '.molecule-slide-caption', "supports" => self::PART_BUTTON],
        "thumbnails" => ["label" => "Thumbnails", "selector" => '.slider-thumbnail', "supports" => self::PART_BOX],
    ];
    public static $block = [
        "name" => "wpc/slider",
        "title" => "Slider",
        "description" => "Displays a slider/carousel with slides containing atoms.",
        "category" => "wpc-molecules",
        "icon" => "slides",
        "keywords" => ["slider", "carousel", "slideshow"],
    ];

    public static $atts = [
        "options" => [
            "type" => "object",
            "default" => [
                "arrowKeys" => true,
                "autoHeight" => true,
                "controlsText" => ['<i class="fas fa-angle-left"></i>', '<i class="fas fa-angle-right"></i>'],
                "navPosition" => "bottom",
                "mode" => "carousel", // Type of animation
                "mouseDrag" => true,
                "speed" => 500, // Speed of animation
            ],
        ], // Tiny Slider options
        "schema" => ["type" => "boolean", "default" => true], // Deprecated: slides are not part of the structured data
        "scroll" => ["type" => ["boolean", "object"], "default" => false], // Adds a scroll down button. Also accepts the properties for the scroll atom
        "slides" => [
            "type" => "array",
            "default" => [],
            "items" => [
                "type" => "object",
                "properties" => [
                    "atoms" => ["type" => "array", "delegate" => true],
                    "attributes" => ["type" => "object"],
                    "image" => ["type" => "object", "delegate" => true],
                    "video" => ["type" => "object", "delegate" => true],
                ],
            ],
        ], // Slides with atoms, image and video properties and html attributes
        "thumbnail_size" => ["type" => "string", "default" => ""], // The size for thumbnails. If set, enables thumbnail navigation. Requires attachment ids for slide images.
    ];

    protected function prepare_attributes(array $molecule): array
    {
        // A unique id to link the slider to its options
        if (empty($molecule["attributes"]["data"]["id"])) {
            $molecule["attributes"]["data"]["id"] = substr(str_shuffle(str_repeat("abcdefghijklmnopqrstuvwxyz", 5)), 0, 8);
        }

        return $molecule;
    }
}
