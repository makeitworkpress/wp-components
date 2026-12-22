<?php
/**
 * Registers Gutenberg blocks for WP-Components atoms and molecules.
 *
 * Every component with a non-empty static $block property is registered as a dynamic (server side rendered) block,
 * named wpc/{component}. The editor interface is the compiled edit.tsx (public/blocks/wpc-{component}-edit.min.js),
 * which registers the block on the client and renders a preview using ServerSideRender.
 */
namespace MakeitWorkPress\WP_Components;

defined("ABSPATH") || exit();

class Blocks
{
    /**
     * The block categories used by the components
     */
    public const CATEGORIES = [
        "wpc-atoms" => "Atoms",
        "wpc-molecules" => "Molecules",
    ];

    /**
     * List of components to register, keyed by type
     *
     * @var array
     */
    private $components = [];

    /**
     * Initialize the Blocks registration.
     */
    public function __construct()
    {
        foreach (["atom", "molecule"] as $type) {
            $folders = glob(WP_COMPONENTS_PATH . "components/" . $type . "s/*", GLOB_ONLYDIR);
            $this->components[$type] = array_map("basename", $folders ?: []);
        }

        $this->register_hooks();
    }

    /**
     * Register WordPress hooks.
     */
    private function register_hooks(): void
    {
        add_action("init", [$this, "register_blocks"]);
        add_filter("block_categories_all", [$this, "register_categories"]);
        add_action("enqueue_block_editor_assets", [$this, "enqueue_editor_styles"]);

        // The post template of the query loop block renders a loop of posts
        add_filter("pre_render_block", [$this, "start_post_template_loop"], PHP_INT_MAX, 2);
        add_filter("render_block_core/post-template", [$this, "end_post_template_loop"], PHP_INT_MIN);
    }

    /**
     * Marks the start of the loop of the post template block (the inner part of the query loop block)
     *
     * @param string|null $pre_render   The pre-rendered content, null if the block is rendered as usual
     * @param array       $parsed_block The block that is rendered
     *
     * @return string|null The unchanged pre-rendered content
     */
    public function start_post_template_loop($pre_render, $parsed_block)
    {
        // This filter runs last, so the block is only rendered (and the loop ended) if nothing has pre-rendered it
        if ($pre_render === null && is_array($parsed_block) && ($parsed_block["blockName"] ?? "") === "core/post-template") {
            Build::set_loop(true);
        }

        return $pre_render;
    }

    /**
     * Marks the end of the loop of the post template block
     *
     * @param string $content The rendered block
     *
     * @return string The unchanged rendered block
     */
    public function end_post_template_loop($content)
    {
        Build::set_loop(false);

        return $content;
    }

    /**
     * Adds the categories for our blocks
     *
     * @param array $categories The existing block categories
     *
     * @return array The block categories
     */
    public function register_categories($categories): array
    {
        $categories = is_array($categories) ? $categories : [];
        $existing = array_column($categories, "slug");

        foreach (self::CATEGORIES as $slug => $title) {
            if (!in_array($slug, $existing, true)) {
                $categories[] = [
                    "slug" => $slug,
                    "title" => sprintf(__("Components: %s", WP_COMPONENTS_LANGUAGE), __($title, WP_COMPONENTS_LANGUAGE)),
                    "icon" => null,
                ];
            }
        }

        return $categories;
    }

    /**
     * Adds the styles for the interface of the Part Styles panel in the block editor
     */
    public function enqueue_editor_styles(): void
    {
        wp_register_style("wpc-editor-ui", false, [], WP_COMPONENTS_VERSION);
        wp_enqueue_style("wpc-editor-ui");
        wp_add_inline_style(
            "wpc-editor-ui",
            ".wpc-part-item{grid-column:1/-1}.wpc-part-item .components-dropdown{display:block;width:100%}" .
                ".wpc-part-toggle.components-button{width:100%;gap:8px;justify-content:flex-start;box-shadow:inset 0 0 0 1px #ddd}" .
                ".wpc-part-swatch{flex-shrink:0;width:20px;height:20px;border-radius:50%;box-shadow:inset 0 0 0 1px rgba(0,0,0,.2)}" .
                ".wpc-part-label{flex:1;text-align:left}" .
                ".wpc-part-count{min-width:18px;padding:0 5px;border-radius:9px;background:#1e1e1e;color:#fff;font-size:11px;line-height:18px;text-align:center}" .
                ".wpc-part-controls{display:grid;gap:16px;width:260px}",
        );
    }

    /**
     * Registers all WPC blocks.
     */
    public function register_blocks(): void
    {
        if (!function_exists("register_block_type")) {
            return;
        }

        foreach ($this->components as $type => $components) {
            foreach ($components as $component) {
                $this->register_block($component, $type);
            }
        }
    }

    /**
     * Registers a block.
     *
     * @param string $component The component (and folder) name (e.g. "button", "archive-title")
     * @param string $type The type of component (e.g. "atom", "molecule")
     */
    private function register_block(string $component, string $type): void
    {
        $class = Build::load_component($component, $type);

        if (!$class) {
            return;
        }

        $settings = $class::get_block_settings();

        if (!$settings || empty($settings["name"])) {
            return;
        }

        $script_handle = "wpc-" . $component . "-edit";
        $script_file = "blocks/wpc-" . $component . "-edit.min.js";

        if (file_exists(dirname(WP_COMPONENTS_PATH) . "/public/" . $script_file)) {
            wp_register_script(
                $script_handle,
                WP_COMPONENTS_ASSETS . $script_file,
                ["wp-blocks", "wp-element", "wp-block-editor", "wp-components", "wp-i18n", "wp-server-side-render"],
                WP_COMPONENTS_VERSION,
                true,
            );
            $settings["editor_script"] = $script_handle;

            // The parts of the block that can be styled, used by the Part Styles panel of the editor
            if ($class::get_parts()) {
                wp_add_inline_script(
                    $script_handle,
                    "window.wpcParts = window.wpcParts || {}; window.wpcParts[" . wp_json_encode($settings["name"]) . "] = " . wp_json_encode($class::get_parts()) . ";",
                    "before",
                );
            }
        }

        $settings["api_version"] = $settings["api_version"] ?? 3;
        $settings["title"] = __($settings["title"] ?? $component, WP_COMPONENTS_LANGUAGE);
        $settings["description"] = __($settings["description"] ?? "", WP_COMPONENTS_LANGUAGE);
        $settings["render_callback"] = function ($attributes, $content = "") use ($class, $component, $type) {
            if ($class::$requires_post && !self::has_post_context()) {
                return "";
            }

            // Blocks with inner blocks, such as the header, footer and section, display the rendered inner blocks
            $inner_blocks = $class::$inner_blocks && is_string($content) ? $content : "";

            // The classes and styles of the block supports, such as colors, typography and spacing
            $wrapper = class_exists("WP_Block_Supports") ? \WP_Block_Supports::get_instance()->apply_block_supports() : [];

            return Build::render_block($component, $type, is_array($attributes) ? $attributes : [], $inner_blocks, $wrapper);
        };

        register_block_type($settings["name"], apply_filters("components_block_settings", $settings, $component, $type));
    }

    /**
     * Whether a block that displays post data has a post to display: on singular pages, within loops of posts
     * (including the query loop block) and in the previews of the block editor.
     *
     * @return bool
     */
    private static function has_post_context(): bool
    {
        // The postId block context can't be used, because WordPress also sets it for blocks outside loops (from the global post)
        return is_singular() || Build::in_loop() || Build::is_rest_request();
    }
}
