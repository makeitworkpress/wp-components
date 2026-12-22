<?php
/**
 * Collects the schema.org structured data of components and outputs it as one JSON-LD graph.
 *
 * Components with the schema property enabled add the data they display as nodes to the graph, instead of microdata.
 * Examples are the headline, image and dates of a post, the breadcrumbs, a list of posts and the logo of the organization.
 * Nodes with the same @id are merged. Components that display parts of the same post, such as the title, date and author,
 * therefore describe one entity: the node returned by Schema::post().
 *
 * The graph is printed in wp_footer, after all components have been rendered. Themes and plugins can add their own nodes
 * with Schema::add() and change the graph with the components_schema_graph filter.
 */
namespace MakeitWorkPress\WP_Components;

use WP_Post;

defined("ABSPATH") or die("Go eat veggies!");

final class Schema
{
    /**
     * The schema.org context
     */
    public const CONTEXT = "https://schema.org";

    /**
     * Whether structured data is enabled, as set by the schema configuration of Boot
     *
     * @var bool
     */
    private static $enabled = true;

    /**
     * Whether the output is hooked to wp_footer
     *
     * @var bool
     */
    private static $hooked = false;

    /**
     * The nodes of the graph, keyed by their @id
     *
     * @var array
     */
    private static $nodes = [];

    /**
     * Sets up the output of the graph. Called by Boot.
     *
     * @param bool $enabled Whether structured data is enabled
     */
    public static function init(bool $enabled = true): void
    {
        self::$enabled = $enabled;

        if (!self::$hooked) {
            add_action("wp_footer", [self::class, "output"], 20);
            self::$hooked = true;
        }
    }

    /**
     * Whether structured data is collected. It is not collected for block editor previews, ajax requests, feeds and admin pages.
     *
     * @return bool
     */
    public static function is_enabled(): bool
    {
        $enabled = self::$enabled && !is_admin() && !wp_doing_ajax() && !Build::is_rest_request() && !is_feed();

        return (bool) apply_filters("components_schema_enabled", $enabled);
    }

    /**
     * Adds a node to the graph, or merges it with an existing node with the same @id.
     * Values of an existing node are kept, so the first component or theme that sets a value determines it.
     *
     * @param array $node The node, with at least an @type. Without an @id, an id is generated.
     *
     * @return string The @id of the node, or an empty string if structured data is disabled or the node is invalid
     */
    public static function add(array $node): string
    {
        if (!self::is_enabled() || empty($node["@type"])) {
            return "";
        }

        $node = self::clean($node);
        $id = isset($node["@id"]) && is_string($node["@id"]) && $node["@id"] ? $node["@id"] : "#components-" . (count(self::$nodes) + 1);
        $node = ["@id" => $id] + $node;

        self::$nodes[$id] = isset(self::$nodes[$id]) ? self::merge(self::$nodes[$id], $node) : $node;

        return $id;
    }

    /**
     * Returns a node of the graph
     *
     * @param string $id The @id of the node
     *
     * @return array|null The node, or null if it does not exist
     */
    public static function get(string $id): ?array
    {
        return self::$nodes[$id] ?? null;
    }

    /**
     * Returns all nodes of the graph
     *
     * @return array The nodes
     */
    public static function get_nodes(): array
    {
        return array_values(self::$nodes);
    }

    /**
     * Removes a node from the graph
     *
     * @param string $id The @id of the node
     */
    public static function remove(string $id): void
    {
        unset(self::$nodes[$id]);
    }

    /**
     * Adds properties to the node that describes a post. By default, this is a CreativeWork with the permalink of the post.
     * Themes can change the @id and @type, for example to describe the main post as BlogPosting, or prevent the node with the
     * components_schema_post filter.
     *
     * @param int|WP_Post|null  $post       The post, or the current post if not given
     * @param array             $properties The properties of the post, such as the headline or datePublished
     *
     * @return string The @id of the node, or an empty string if it was not added
     */
    public static function post($post = null, array $properties = []): string
    {
        $post = get_post($post);

        if (!$post instanceof WP_Post || !self::is_enabled()) {
            return "";
        }

        $url = get_permalink($post);

        /**
         * The @id and @type of the node for a post. Return false to leave the post out of the structured data.
         *
         * @param array|false   $node   The @id and @type of the node
         * @param WP_Post       $post   The post
         */
        $node = apply_filters("components_schema_post", ["@id" => $url . "#post", "@type" => "CreativeWork", "url" => $url], $post);

        if (!is_array($node) || empty($node["@id"]) || empty($node["@type"])) {
            return "";
        }

        return self::add($node + $properties);
    }

    /**
     * Whether the given post is displayed as the post of a component: the main post on singular pages, or the post within a loop.
     * Components only describe posts in these contexts, and not for example a post title used elsewhere.
     *
     * @param int|WP_Post|null $post The post, or the current post if not given
     *
     * @return bool
     */
    public static function is_post_context($post = null): bool
    {
        $post = get_post($post);

        return $post instanceof WP_Post && (Build::in_loop() || (is_singular() && get_queried_object_id() === $post->ID));
    }

    /**
     * Returns the url of the current page, used for the @id of nodes that describe the page, such as its breadcrumbs
     *
     * @return string The url
     */
    public static function current_url(): string
    {
        global $wp;

        if (is_singular()) {
            return (string) get_permalink(get_queried_object_id());
        }

        $request = isset($wp->request) && is_string($wp->request) ? $wp->request : "";

        return $request ? home_url(user_trailingslashit($request)) : home_url("/");
    }

    /**
     * Returns the @id of the organization or person that publishes the site, as described by the logo component.
     *
     * @return string The @id
     */
    public static function publisher_id(): string
    {
        return home_url("/#organization");
    }

    /**
     * Returns text for structured data: without html tags and with decoded entities, such as for titles
     *
     * @param mixed $text The text
     *
     * @return string The text
     */
    public static function text($text): string
    {
        return trim(html_entity_decode(wp_strip_all_tags((string) $text), ENT_QUOTES | ENT_HTML5, get_bloginfo("charset") ?: "UTF-8"));
    }

    /**
     * Returns a reference to a node
     *
     * @param string $id The @id of the node
     *
     * @return array The reference
     */
    public static function reference(string $id): array
    {
        return ["@id" => $id];
    }

    /**
     * Outputs the graph as JSON-LD. Hooked to wp_footer.
     */
    public static function output(): void
    {
        if (!self::is_enabled()) {
            return;
        }

        /**
         * Filters the nodes of the graph, before it is printed
         *
         * @param array $graph The nodes
         */
        $graph = apply_filters("components_schema_graph", self::get_nodes());

        if (!is_array($graph) || !$graph) {
            return;
        }

        // Encodes floats with their shortest representation, such as 4.2 instead of 4.2000000000000002
        $precision = ini_get("serialize_precision");
        @ini_set("serialize_precision", "-1");

        $json = wp_json_encode(
            ["@context" => self::CONTEXT, "@graph" => array_values($graph)],
            JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP,
        );

        @ini_set("serialize_precision", (string) $precision);

        if ($json) {
            echo '<script type="application/ld+json" class="components-schema">' . $json . "</script>";
        }

        // The graph is only printed once
        self::$nodes = [];
    }

    /**
     * Removes empty values from a node, such as an image that does not exist
     *
     * @param array $node The node
     *
     * @return array The node
     */
    private static function clean(array $node): array
    {
        foreach ($node as $key => $value) {
            if (is_array($value)) {
                $value = self::clean($value);
                $node[$key] = $value;
            }

            if ($value === null || $value === "" || $value === [] || $value === false) {
                unset($node[$key]);
            }
        }

        return $node;
    }

    /**
     * Merges a node into an existing node. Existing values are kept, and lists of values are combined.
     *
     * @param array $existing   The existing node
     * @param array $node       The node that is added
     *
     * @return array The merged node
     */
    private static function merge(array $existing, array $node): array
    {
        foreach ($node as $key => $value) {
            if (!array_key_exists($key, $existing)) {
                $existing[$key] = $value;
            } elseif (is_array($existing[$key]) && is_array($value) && array_is_list($existing[$key]) && array_is_list($value)) {
                $existing[$key] = array_values(array_unique(array_merge($existing[$key], $value), SORT_REGULAR));
            }
        }

        return $existing;
    }
}
