<?php
namespace MakeitWorkPress\WP_Components\Components\Atoms;

use MakeitWorkPress\WP_Components\Components\Component;

defined("ABSPATH") or die("Go eat veggies!");

/**
 * Displays a modal popup
 */
class Modal extends Component
{
    public static $block = [
        "name" => "wpc/modal",
        "title" => "Modal",
        "description" => "Displays a modal popup.",
        "category" => "wpc-atoms",
        "icon" => "welcome-widgets-menus",
        "keywords" => ["modal", "popup", "dialog"],
    ];

    public static $atts = [
        "content" => ["type" => "string", "default" => "", "rich" => true],
    ];

    protected function prepare_attributes(array $atom): array
    {
        if (empty($atom["attributes"]["data"]["id"])) {
            $atom["attributes"]["data"]["id"] = uniqid();
        }

        return $atom;
    }
}
