<?php
namespace MakeitWorkPress\WP_Components\Components\Atoms;

use MakeitWorkPress\WP_Components\Components\Component;
use MakeitWorkPress\WP_Components\Props;

defined("ABSPATH") or die("Go eat veggies!");

/**
 * Displays social links
 */
class Social extends Component
{

    /**
     * The parts that can be styled in the block editor, see Component::$parts
     * @access public
     */
    public static $parts = [
        "networks" => ["label" => "Networks", "selector" => '.atom-network', "supports" => self::PART_BUTTON],
        "networks-hover" => ["label" => "Networks (hover)", "selector" => '.atom-network:hover', "supports" => self::PART_STATE],
        "icons" => ["label" => "Icons", "selector" => '.atom-network i', "supports" => ["color"]],
    ];
    protected static $merge_deep = false;

    public static $block = [
        "name" => "wpc/social",
        "title" => "Social",
        "description" => "Displays social media profile links.",
        "category" => "wpc-atoms",
        "icon" => "share-alt2",
        "keywords" => ["social", "links", "profiles", "networks", "x", "twitter"],
    ];

    public static $atts = [
        "color_background" => ["type" => "boolean", "default" => true],
        "hover_item" => ["type" => "string", "default" => ""], // A hover.css class applied to each item. Requires hover to be set true in Boot().
        "icons" => [
            "type" => "object",
            "default" => [
                "email" => "far fa-envelope",
                "telephone" => "fas fa-phone",
                "facebook" => "fab fa-facebook",
                "instagram" => "fab fa-instagram",
                "x" => "fab fa-twitter", // Font Awesome 5 has no X icon
                "linkedin" => "fab fa-linkedin",
                "youtube" => "fab fa-youtube",
                "pinterest" => "fab fa-pinterest",
                "dribbble" => "fab fa-dribbble",
                "github" => "fab fa-github",
                "behance" => "fab fa-behance",
                "reddit" => "fab fa-reddit-alien",
                "stumbleupon" => "fab fa-stumbleupon",
                "whatsapp" => "fab fa-whatsapp",
            ],
        ],
        "titles" => ["type" => "object", "default" => []], // Titles per network
        "urls" => ["type" => "object", "default" => []], // Urls per network, as network => url
    ];

    protected function prepare_attributes(array $atom): array
    {
        // Backwards compatibility: the url, icon and title of X can still be set as twitter
        foreach (["icons", "titles"] as $key) {
            $atom[$key] = Props::alias_keys((array) $atom[$key], "twitter", "x");
        }

        if ($atom["color_background"]) {
            $atom["attributes"]["class"] .= " components-background";
        }

        return $atom;
    }
}
