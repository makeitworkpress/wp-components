<?php
namespace MakeitWorkPress\WP_Components\Components\Atoms;

use MakeitWorkPress\WP_Components\Components\Component;
use MakeitWorkPress\WP_Components\Schema;

defined("ABSPATH") or die("Go eat veggies!");

/**
 * Displays terms related to a post in a list
 */
class Termlist extends Component
{

    /**
     * The parts that can be styled in the block editor, see Component::$parts
     * @access public
     */
    public static $parts = [
        "items" => ["label" => "Taxonomies", "selector" => '.atom-termlist-item', "supports" => self::PART_TEXT],
        "icons" => ["label" => "Icons", "selector" => '.atom-termlist-item > i', "supports" => ["color"]],
        "links" => ["label" => "Terms", "selector" => '.atom-termlist-item a', "supports" => self::PART_BUTTON],
        "links-hover" => ["label" => "Terms (hover)", "selector" => '.atom-termlist-item a:hover', "supports" => self::PART_STATE],
    ];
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
        "schema" => ["type" => "boolean", "default" => true], // Adds the terms to the structured data (JSON-LD) of the post, with the schema property of each taxonomy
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

        // The terms are added to the post with the property set for their taxonomy, such as keywords for tags
        if ($atom["schema"] && Schema::is_post_context($atom["id"])) {
            foreach ($atom["taxonomies"] as $taxonomy => $properties) {
                $terms = !empty($properties["schema"]) ? get_the_terms($atom["id"], $taxonomy) : [];

                if ($terms && !is_wp_error($terms)) {
                    Schema::post($atom["id"], [(string) $properties["schema"] => implode(", ", wp_list_pluck($terms, "name"))]);
                }
            }
        }

        return $atom;
    }
}
