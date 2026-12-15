<?php
namespace MakeitWorkPress\WP_Components\Components\Molecules;

use MakeitWorkPress\WP_Components\Components\Component;

defined("ABSPATH") or die("Go eat veggies!");

/**
 * Displays a generic WordPress footer
 */
class Footer extends Component
{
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
        return $this->default_attributes($molecule, [
            "itemscope" => "itemscope",
            "itemtype" => "http://schema.org/WPFooter",
        ]);
    }
}
