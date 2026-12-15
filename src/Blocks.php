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
        }

        $settings["api_version"] = $settings["api_version"] ?? 3;
        $settings["title"] = __($settings["title"] ?? $component, WP_COMPONENTS_LANGUAGE);
        $settings["description"] = __($settings["description"] ?? "", WP_COMPONENTS_LANGUAGE);
        $settings["render_callback"] = function ($attributes) use ($component, $type) {
            return Build::render_block($component, $type, is_array($attributes) ? $attributes : []);
        };

        register_block_type($settings["name"], apply_filters("components_block_settings", $settings, $component, $type));
    }
}
