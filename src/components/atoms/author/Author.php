<?php
namespace MakeitWorkPress\WP_Components\Components\Atoms;

use MakeitWorkPress\WP_Components\Components\Component;
use MakeitWorkPress\WP_Components\Schema;

defined("ABSPATH") or die("Go eat veggies!");

/**
 * Displays the author description and bio
 */
class Author extends Component
{
    public static $block = [
        "name" => "wpc/author",
        "title" => "Author",
        "description" => "Displays author information with avatar and bio.",
        "category" => "wpc-atoms",
        "icon" => "admin-users",
        "keywords" => ["author", "user", "bio", "avatar"],
    ];

    public static $requires_post = true;

    public static $atts = [
        "avatar" => ["type" => "string", "default" => ""], // The avatar html. Defaults to the avatar of the post author
        "description" => ["type" => "string", "default" => "", "rich" => true],
        "image_float" => ["type" => "string", "default" => "none", "enum" => ["none", "left", "right"]],
        "image_rounded" => ["type" => "boolean", "default" => true],
        "job_title" => ["type" => "string", "default" => ""],
        "name" => ["type" => "string", "default" => ""],
        "prepend" => ["type" => "string", "default" => ""], // Prepend the author name with a custom description
        "schema" => ["type" => "boolean", "default" => true], // Adds the author to the structured data (JSON-LD) of the post
        "url" => ["type" => "string", "default" => "", "url" => true],
    ];

    protected static function runtime_defaults(): array
    {
        $post = get_post();
        $author = isset($post->post_author) ? $post->post_author : 0;

        return [
            "avatar" => $author ? get_avatar($author, 100) : "",
            "description" => $author ? get_the_author_meta("description", $author) : "",
            "name" => get_the_author(),
            "url" => $author ? esc_url(get_author_posts_url($author)) : "",
        ];
    }

    protected function prepare_attributes(array $atom): array
    {
        $this->extract_microdata($atom);

        if ($atom["schema"] && Schema::is_post_context()) {
            Schema::post(null, [
                "author" => [
                    "@type" => "Person",
                    "name" => wp_strip_all_tags((string) $atom["name"]),
                    "url" => (string) $atom["url"],
                    "jobTitle" => wp_strip_all_tags((string) $atom["job_title"]),
                ],
            ]);
        }

        return $atom;
    }
}
