<?php
namespace MakeitWorkPress\WP_Components\Components\Atoms;

use MakeitWorkPress\WP_Components\Components\Component;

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
        "schema" => ["type" => "boolean", "default" => true], // If schema microdata are used or not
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
        return $this->default_attributes($atom, [
            "itemprop" => "author",
            "itemscope" => "itemscope",
            "itemtype" => "http://schema.org/Person",
        ], (bool) $atom["schema"]);
    }
}
