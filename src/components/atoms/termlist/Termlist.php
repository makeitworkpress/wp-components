<?php
namespace MakeitWorkPress\WP_Components\Components\Atoms;

use MakeitWorkPress\WP_Components\Components\Component;

defined("ABSPATH") or die("Go eat veggies!");

/**
 * Displays terms related to a post in a list
 */
class Termlist extends Component
{
    public static $block = [
        "name" => "wpc/termlist",
        "title" => "Term List",
        "description" => "Displays terms related to a post.",
        "category" => "wpc-atoms",
        "icon" => "tag",
        "keywords" => ["terms", "categories", "tags", "taxonomy"],
    ];

    public static $atts = [
        "id" => ["type" => "integer", "default" => 0], // The post id. Defaults to the current post
        "schema" => ["type" => "boolean", "default" => true], // Whether to incorporate schema.org microdata or not
        "taxonomies" => ["type" => "object", "default" => []], // Format: 'category' => ['after' => '', 'before' => '', 'icon' => '', 'schema' => 'genre', 'seperator' => ', ']
    ];

    protected static function runtime_defaults(): array
    {
        return ["id" => get_the_ID()];
    }

    protected function prepare_attributes(array $atom): array
    {
        if (!$atom["id"]) {
            $post = get_post();
            $atom["id"] = isset($post->ID) ? $post->ID : 0;
        }

        // Show the default taxonomies of a post if none are given
        if (empty($atom["taxonomies"])) {
            foreach ((array) get_post_taxonomies($atom["id"]) as $taxonomy) {
                // Skip polylang taxonomies
                if (in_array($taxonomy, ["language", "post_translations"])) {
                    continue;
                }

                $schema = "";
                if ($taxonomy == "category") {
                    $schema = "genre";
                } elseif ($taxonomy == "post_tag") {
                    $schema = "keywords";
                }

                $atom["taxonomies"][$taxonomy] = [
                    "after" => "",
                    "before" => "",
                    "icon" => $taxonomy == "post_tag" ? "fas fa-tag" : "fas fa-dot-circle",
                    "schema" => $schema,
                    "seperator" => ", ",
                ];
            }
        }

        return $atom;
    }
}
