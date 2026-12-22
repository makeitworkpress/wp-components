<?php
namespace MakeitWorkPress\WP_Components\Components\Atoms;

use MakeitWorkPress\WP_Components\Components\Component;
use MakeitWorkPress\WP_Components\Props;

defined("ABSPATH") or die("Go eat veggies!");

/**
 * Displays social sharing buttons
 */
class Share extends Component
{

    /**
     * The parts that can be styled in the block editor, see Component::$parts
     * @access public
     */
    public static $parts = [
        "title" => ["label" => "Title", "selector" => '.atom-share-title', "supports" => self::PART_TEXT],
        "networks" => ["label" => "Networks", "selector" => 'a.atom-network', "supports" => self::PART_BUTTON],
        "networks-hover" => ["label" => "Networks (hover)", "selector" => 'a.atom-network:hover', "supports" => self::PART_STATE],
        "icons" => ["label" => "Icons", "selector" => 'a.atom-network i', "supports" => ["color"]],
    ];
    protected static $merge_deep = false;

    public static $block = [
        "name" => "wpc/share",
        "title" => "Share",
        "description" => "Displays social sharing buttons.",
        "category" => "wpc-atoms",
        "icon" => "share",
        "keywords" => ["share", "social", "facebook", "x", "twitter"],
    ];

    public static $atts = [
        "color_background" => ["type" => "boolean", "default" => true],
        "enabled" => [
            "type" => "array",
            "default" => ["facebook", "x", "linkedin", "pinterest", "reddit", "whatsapp"],
            "items" => ["type" => "string"],
        ],
        "fixed" => ["type" => "boolean", "default" => false],
        "hover_item" => ["type" => "string", "default" => ""], // A hover.css class applied to each item. Requires hover to be set true in Boot().
        "image" => ["type" => ["string", "null"], "default" => null], // The shared image url. Defaults to the featured image
        "networks" => ["type" => "object", "default" => []], // Custom networks, keyed by network, with an url, icon and optional title
        "share" => ["type" => "string", "default" => ""], // The label in front of the buttons
        "size" => ["type" => "string", "default" => "large"], // The size of the shared featured image
        "source" => ["type" => ["string", "null"], "default" => null], // Defaults to the site name
        "title" => ["type" => ["string", "null"], "default" => null], // The url encoded shared title. Defaults to the post title
        "url" => ["type" => ["string", "null"], "default" => null], // The url encoded shared url. Defaults to the permalink
        "via" => ["type" => "string", "default" => ""],
    ];

    protected static function runtime_defaults(): array
    {
        return ["share" => __("Share:", WP_COMPONENTS_LANGUAGE)];
    }

    protected function prepare_attributes(array $atom): array
    {
        $post_id = get_the_ID();

        if ($atom["image"] === null) {
            $atom["image"] = has_post_thumbnail($post_id) ? wp_get_attachment_image_url(get_post_thumbnail_id($post_id), $atom["size"]) : "";
        }

        if ($atom["source"] === null) {
            $atom["source"] = get_bloginfo("name");
        }

        if ($atom["title"] === null) {
            $atom["title"] = rawurlencode(get_the_title($post_id));
        }

        if ($atom["url"] === null) {
            $atom["url"] = rawurlencode(get_permalink($post_id));
        }

        if (empty($atom["networks"])) {
            $url = $atom["url"];
            $title = $atom["title"];

            $atom["networks"] = [
                "facebook" => ["url" => "http://www.facebook.com/sharer.php?u=" . $url, "icon" => "facebook"],
                "x" => ["url" => "https://x.com/intent/post?url=" . $url . "&text=" . $title . "&via=" . $atom["via"], "icon" => "twitter"], // Font Awesome 5 has no X icon
                "linkedin" => ["url" => "http://www.linkedin.com/shareArticle?mini=true&url=" . $url . "&title=" . $title . "&source=" . $atom["source"], "icon" => "linkedin"],
                "pinterest" => ["url" => "http://pinterest.com/pin/create/button/?url=" . $url . "&description=" . $title . "&media=" . $atom["image"], "icon" => "pinterest"],
                "reddit" => ["url" => "http://www.reddit.com/submit?url=" . $url . "&title=" . $title, "icon" => "reddit-alien"],
                "whatsapp" => ["url" => "whatsapp://send?text=" . $title . " " . $url, "icon" => "whatsapp"],
            ];
        }

        // Backwards compatibility: X can still be enabled and customized as twitter
        $atom["networks"] = Props::alias_keys((array) $atom["networks"], "twitter", "x");

        if ($atom["fixed"]) {
            $atom["attributes"]["class"] .= " atom-share-fixed";
        }

        if ($atom["color_background"]) {
            $atom["attributes"]["class"] .= " components-background";
        }

        return $atom;
    }
}
