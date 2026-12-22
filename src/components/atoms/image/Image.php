<?php
namespace MakeitWorkPress\WP_Components\Components\Atoms;

use MakeitWorkPress\WP_Components\Components\Component;
use MakeitWorkPress\WP_Components\Schema;

defined("ABSPATH") or die("Go eat veggies!");

/**
 * Displays an image, by default the featured image
 */
class Image extends Component
{
    protected static $merge_deep = false;

    public static $block = [
        "name" => "wpc/image",
        "title" => "Image",
        "description" => "Displays a featured image.",
        "category" => "wpc-atoms",
        "icon" => "format-image",
        "keywords" => ["image", "picture", "thumbnail", "featured"],
    ];

    public static $atts = [
        "enlarge" => ["type" => "boolean", "default" => false],
        "image" => ["type" => ["integer", "string"], "default" => ""], // An attachment id, image html or a meta key that holds an attachment id. Defaults to the featured image
        "link" => ["type" => "string", "default" => "", "url" => true], // A custom link from the image. Also accepts 'post' to load the permalink for the post
        "post" => ["type" => ["integer", "string", "null"], "default" => null], // The post to retrieve the featured image from
        "schema" => ["type" => "boolean", "default" => true], // Adds the featured image to the structured data (JSON-LD) of the post
        "size" => ["type" => "string", "default" => "large"],
    ];

    protected function prepare_attributes(array $atom): array
    {
        // Only a post id (or a post object passed through PHP) is a valid post
        if (isset($atom["post"]) && !is_object($atom["post"])) {
            $atom["post"] = is_numeric($atom["post"]) && $atom["post"] > 0 ? (int) $atom["post"] : null;
        }

        // Link to post
        if ($atom["link"] == "post") {
            $atom["link"] = is_numeric($atom["post"]) || is_object($atom["post"])
                ? esc_url(get_permalink($atom["post"]))
                : esc_url(get_permalink());
        }

        if ($atom["enlarge"]) {
            $atom["attributes"]["class"] .= " atom-image-enlarge";
        }

        // The featured image describes the post it belongs to
        $this->extract_microdata($atom);
        $post = get_post($atom["post"] ?? null);

        if ($atom["schema"] && empty($atom["image"]) && $post && Schema::is_post_context($post) && has_post_thumbnail($post)) {
            Schema::post($post, ["image" => (string) get_the_post_thumbnail_url($post, "full")]);
        }

        return $atom;
    }
}
