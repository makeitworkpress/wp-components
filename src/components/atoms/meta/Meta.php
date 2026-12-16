<?php
namespace MakeitWorkPress\WP_Components\Components\Atoms;

use MakeitWorkPress\WP_Components\Build;
use MakeitWorkPress\WP_Components\Components\Component;

defined("ABSPATH") or die("Go eat veggies!");

/**
 * Displays raw post metadata
 */
class Meta extends Component
{
    protected static $merge_deep = false;

    public static $block = [
        "name" => "wpc/meta",
        "title" => "Meta",
        "description" => "Displays raw post metadata.",
        "category" => "wpc-atoms",
        "icon" => "info",
        "keywords" => ["meta", "custom field", "data"],
    ];

    public static $atts = [
        "after" => ["type" => "string", "default" => "", "rich" => true], // Custom string echoed after the meta information
        "before" => ["type" => "string", "default" => "", "rich" => true], // Custom string echoed before the meta information
        "key" => ["type" => "string", "default" => ""], // Key for retrieving meta information
        "id" => ["type" => "integer", "default" => 0], // The post id. Defaults to the current post
        "meta" => ["type" => "string", "default" => "", "rich" => true], // The meta information itself
    ];

    protected static function runtime_defaults(): array
    {
        return ["id" => get_the_ID()];
    }

    protected function prepare_attributes(array $atom): array
    {
        // Block properties are untrusted: only show public meta of published, unprotected posts
        if (Build::is_sanitizing() && $atom["key"]) {
            $post = get_post((int) $atom["id"]);
            if (
                is_protected_meta((string) $atom["key"], "post") ||
                !$post ||
                ($post->ID !== get_the_ID() && ($post->post_status !== "publish" || post_password_required($post) || !is_post_type_viewable($post->post_type)))
            ) {
                $atom["key"] = "";
            }
        }

        if (!$atom["meta"] && $atom["key"]) {
            $atom["meta"] = get_post_meta($atom["id"], $atom["key"], true);
        }

        return $atom;
    }
}
