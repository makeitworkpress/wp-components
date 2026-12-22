<?php
/**
 * Load our components using a static wrapper
 * Adds some functionalities for modifying component properties and parsing arguments
 *
 * The public static methods of this class are the public API and should remain backwards compatible.
 */
namespace MakeitWorkPress\WP_Components;

use MakeitWorkPress\WP_Components\Components\Component;

defined("ABSPATH") or die("Go eat veggies!");

class Build
{
    /**
     * Component names that can not be used as a PHP class name. The class name for these gets the type as suffix (e.g. ListAtom).
     */
    private const RESERVED_NAMES = [
        "abstract", "and", "array", "as", "bool", "break", "callable", "case", "catch", "class", "clone", "const", "continue",
        "declare", "default", "do", "echo", "else", "empty", "enum", "eval", "exit", "extends", "false", "final", "finally",
        "float", "fn", "for", "foreach", "function", "global", "goto", "if", "implements", "include", "instanceof", "insteadof",
        "int", "interface", "isset", "iterable", "list", "match", "mixed", "namespace", "never", "new", "null", "object", "or",
        "parent", "print", "private", "protected", "public", "readonly", "require", "return", "self", "static", "string",
        "switch", "throw", "trait", "true", "try", "unset", "use", "var", "void", "while", "xor", "yield",
    ];

    /**
     * Deprecated molecules, which are rendered as a section with a custom action and tag
     */
    private const DEPRECATED_MOLECULES = [
        "post-footer" => ["custom_action" => "post_footer", "tag" => "footer"],
        "post-header" => ["custom_action" => "post_header", "tag" => "header"],
    ];

    /**
     * Counts the nesting of untrusted (block) render contexts. If larger than zero, properties are sanitized.
     *
     * @var int
     */
    private static $sanitize_depth = 0;

    /**
     * The depth of the post loops rendered by components
     *
     * @var int
     */
    private static $loop_depth = 0;

    /**
     * Resolves the component class name from a component folder name.
     *
     * @param string $component The folder name (e.g. "button", "archive-title")
     * @param string $type The type of component (e.g. "atom", "molecule")
     * @return string The fully qualified class name
     */
    public static function resolve_class(string $component, string $type): string
    {
        $class_name = str_replace("-", "", ucwords($component, "-"));

        if (in_array(strtolower($class_name), self::RESERVED_NAMES, true)) {
            $class_name .= ucfirst($type);
        }

        return "MakeitWorkPress\\WP_Components\\Components\\" . ucfirst($type) . "s\\" . $class_name;
    }

    /**
     * Loads the class for a component. Component classes live in src/components/{type}s/{component}/{ClassName}.php,
     * which can not be resolved by PSR-4 autoloaders, so they are loaded here.
     *
     * @param string $component The folder name (e.g. "button", "archive-title")
     * @param string $type The type of component (e.g. "atom", "molecule")
     * @return string The fully qualified class name, or an empty string if the component does not exist
     */
    public static function load_component(string $component, string $type): string
    {
        if (!in_array($type, ["atom", "molecule"], true) || !preg_match("/^[a-z0-9]+(-[a-z0-9]+)*$/", $component)) {
            return "";
        }

        $class = self::resolve_class($component, $type);

        if (class_exists($class, false)) {
            return $class;
        }

        if (!class_exists(Component::class, false)) {
            require_once WP_COMPONENTS_PATH . "components/Component.php";
        }

        $file = WP_COMPONENTS_PATH . "components/" . $type . "s/" . $component . "/" . substr(strrchr($class, "\\"), 1) . ".php";

        if (file_exists($file)) {
            require_once $file;
        }

        return class_exists($class, false) && is_subclass_of($class, Component::class) ? $class : "";
    }

    /**
     * Renders an atom or molecule.
     *
     * @param string    $type       The type, either a molecule or atom
     * @param string    $component  The component to load, the name of the molecule or atom's folder
     * @param array     $properties The custom properties for the template
     * @param bool      $render     If the element is rendered. If set to false, the contents of the elements are returned
     *
     * @return string|void          The rendered string for the given atom or molecule, but only if render is false
     */
    private static function render(string $type, string $component, array $properties = [], bool $render = true)
    {
        if (!in_array($type, ["atom", "molecule"], true)) {
            return self::error(__("The type for rendering should be a molecule or atom.", WP_COMPONENTS_LANGUAGE), $render);
        }

        // If we have atom properties, they should have proper properties
        if (isset($properties["atoms"]) && is_array($properties["atoms"])) {
            foreach ($properties["atoms"] as $atom) {
                if (!isset($atom["atom"])) {
                    return self::error(
                        sprintf(__("The custom atoms within %s are not properly formatted and miss the atom key.", WP_COMPONENTS_LANGUAGE), $component),
                        $render,
                    );
                }
            }
        }

        // The molecules post-footer and post-header are deprecated. The following code ensures backwards compatibility.
        if ($type === "molecule" && isset(self::DEPRECATED_MOLECULES[$component])) {
            $properties = array_merge($properties, self::DEPRECATED_MOLECULES[$component]);
            $component = "section";
        }

        $class = self::load_component($component, $type);

        if (!$class) {
            return self::error(
                sprintf(__("The given template for the molecule or atom called %s does not exist.", WP_COMPONENTS_LANGUAGE), $component),
                $render,
            );
        }

        // Blocks (and the components nested within blocks) can only render components that are available as block.
        // PHP-only components, such as callback and string, execute or output their properties as given.
        if (self::is_sanitizing() && empty($class::$block)) {
            return self::error(
                sprintf(__("The %s component is not available in blocks.", WP_COMPONENTS_LANGUAGE), $component),
                $render,
            );
        }

        $instance = new $class($type, $properties);

        return $instance->render($render);
    }

    /**
     * Renders a nested atom or molecule, as defined in the properties of a molecule: ['atom' => 'name', 'properties' => []]
     * or ['molecule' => 'name', 'properties' => []]. Items that are not formatted properly are skipped.
     *
     * @param mixed  $item The nested component
     * @param string $type The type of the nested component, either atom or molecule
     */
    public static function nested($item, string $type = "atom"): void
    {
        if (!is_array($item) || !isset($item[$type]) || !is_string($item[$type]) || $item[$type] === "") {
            self::error(sprintf(__("A nested %s is not properly formatted.", WP_COMPONENTS_LANGUAGE), $type));
            return;
        }

        $properties = isset($item["properties"]) && is_array($item["properties"]) ? $item["properties"] : [];

        if ($type === "molecule") {
            self::molecule($item[$type], $properties);
        } else {
            self::atom($item[$type], $properties);
        }
    }

    /**
     * Displays any atom
     *
     * @param string    $atom           The atom to load
     * @param array     $properties     The custom properties for the atom
     * @param bool      $render         Whether to echo (true) or return (false) the atom
     *
     * @return string|void              The rendered atom, if render is false
     */
    public static function atom(string $atom, array $properties = [], bool $render = true)
    {
        if ($render == false) {
            return (string) self::render("atom", $atom, $properties, false);
        }

        self::render("atom", $atom, $properties);
    }

    /**
     * Displays any molecule
     *
     * @param string    $molecule       The molecule to load
     * @param array     $properties     The custom properties for the molecule
     * @param bool      $render         Whether to echo (true) or return (false) the molecule
     *
     * @return string|void              The rendered molecule, if render is false
     */
    public static function molecule(string $molecule, array $properties = [], bool $render = true)
    {
        if ($render == false) {
            return (string) self::render("molecule", $molecule, $properties, false);
        }

        self::render("molecule", $molecule, $properties);
    }

    /**
     * Renders a component from block attributes. Block attributes are considered untrusted input,
     * so all properties (including those of nested components) are sanitized against their schema.
     * Empty values are removed, so that the (runtime) defaults of a component apply.
     *
     * @param string $component  The component name
     * @param string $type       The type, either atom or molecule
     * @param array  $attributes   The block attributes
     * @param string $inner_blocks The rendered inner blocks, for components that support them (see Component::$inner_blocks)
     * @param array  $wrapper      The class and style of the block supports, as returned by WP_Block_Supports::apply_block_supports()
     *
     * @return string The rendered component
     */
    public static function render_block(string $component, string $type, array $attributes = [], string $inner_blocks = "", array $wrapper = []): string
    {
        $properties = array_filter($attributes, function ($value) {
            return $value !== "" && $value !== null && $value !== [];
        });

        // The rendered inner blocks are passed by WordPress, and can never be set through the (untrusted) block attributes
        unset($properties["inner_blocks"]);

        if ($inner_blocks !== "") {
            $properties["inner_blocks"] = $inner_blocks;
        }

        // The styles of the parts of the block, such as the links of a menu, are output as css for a class of the block
        // Components without parts may have a styles property of their own, such as the map
        $class = self::load_component($component, $type);
        $parts = ["class" => "", "css" => ""];

        if ($class && $class::get_parts()) {
            $parts = Parts::get($class::get_parts(), $attributes["styles"] ?? []);
            unset($properties["styles"]);
        }

        if ($parts["class"]) {
            $wrapper["class"] = trim((isset($wrapper["class"]) && is_string($wrapper["class"]) ? $wrapper["class"] : "") . " " . $parts["class"]);
        }

        $properties = self::add_block_supports($properties, $wrapper);

        self::$sanitize_depth++;

        try {
            return Parts::output($parts["css"]) . ($type === "molecule"
                ? self::molecule($component, $properties, false)
                : self::atom($component, $properties, false));
        } finally {
            self::$sanitize_depth--;
        }
    }

    /**
     * Adds the classes and inline styles of the block supports to the html attributes of a component
     *
     * @param array $properties The properties of the component
     * @param array $wrapper    The class and style of the block supports
     *
     * @return array The properties
     */
    private static function add_block_supports(array $properties, array $wrapper): array
    {
        $html = isset($properties["attributes"]) && is_array($properties["attributes"]) ? $properties["attributes"] : [];

        if (!empty($wrapper["class"]) && is_string($wrapper["class"])) {
            $html["class"] = trim((isset($html["class"]) && is_string($html["class"]) ? $html["class"] : "") . " " . $wrapper["class"]);
        }

        if (!empty($wrapper["style"]) && is_string($wrapper["style"])) {
            $styles = isset($html["style"]) && is_array($html["style"]) ? $html["style"] : self::parse_style(isset($html["style"]) && is_string($html["style"]) ? $html["style"] : "");
            $html["style"] = array_merge($styles, self::parse_style($wrapper["style"]));
        }

        if ($html) {
            $properties["attributes"] = $html;
        }

        return $properties;
    }

    /**
     * Converts an inline style into an array of css property => value, as used by the style attribute of components
     *
     * @param string $style The inline style
     *
     * @return array The styles
     */
    private static function parse_style(string $style): array
    {
        $styles = [];

        foreach (explode(";", $style) as $declaration) {
            $parts = explode(":", $declaration, 2);

            if (count($parts) === 2 && trim($parts[0]) !== "" && trim($parts[1]) !== "") {
                $styles[trim($parts[0])] = trim($parts[1]);
            }
        }

        return $styles;
    }

    /**
     * Renders content that WordPress renders itself, such as the content of a post or the widgets of a sidebar, outside the untrusted
     * context of a block. The blocks within this content are sanitized when they are rendered, and the components that plugins
     * and themes render there with the PHP API are trusted, as everywhere else. Otherwise, such components would be sanitized
     * when the content is displayed by a block, such as the content block in the template of a block theme.
     *
     * @param callable $callback The function that renders the content
     *
     * @return mixed The return value of the callback
     */
    public static function render_trusted(callable $callback)
    {
        $depth = self::$sanitize_depth;
        self::$sanitize_depth = 0;

        try {
            return $callback();
        } finally {
            self::$sanitize_depth = $depth;
        }
    }

    /**
     * Whether components are currently rendered in an untrusted (block) context, and properties should be sanitized
     *
     * @return bool
     */
    public static function is_sanitizing(): bool
    {
        return self::$sanitize_depth > 0;
    }

    /**
     * Whether the current request is a REST API request, such as the block editor previews
     *
     * @return bool
     */
    public static function is_rest_request(): bool
    {
        if (function_exists("wp_is_serving_rest_request")) {
            return wp_is_serving_rest_request();
        }

        return defined("REST_REQUEST") && REST_REQUEST;
    }

    /**
     * Whether components are rendered inside a loop of posts: the main WordPress loop or the loop of the posts molecule
     *
     * @return bool
     */
    public static function in_loop(): bool
    {
        return (function_exists("in_the_loop") && in_the_loop()) || self::$loop_depth > 0;
    }

    /**
     * Marks the start or end of a loop of posts that is rendered by a component, such as the posts molecule
     *
     * @param bool $start True when the loop starts, false when it ends
     */
    public static function set_loop(bool $start): void
    {
        self::$loop_depth = max(0, self::$loop_depth + ($start ? 1 : -1));
    }

    /**
     * Handles a rendering error. Messages are only displayed if WP_DEBUG is enabled.
     *
     * @param string $message The error message
     * @param bool   $render  Whether the component was supposed to be echoed
     *
     * @return string|void An empty string, if the output was supposed to be returned
     */
    public static function error(string $message, bool $render = true)
    {
        do_action("components_error", $message);

        $output = defined("WP_DEBUG") && WP_DEBUG ? esc_html($message) : "";

        if (!$render) {
            return $output;
        }

        echo $output;
    }

    /**
     * Turns our attributes into a usable string for use in our atoms
     *
     * @param   array   $attributes The array with attributes
     *
     * @return  string  $output     The attributes as a string
     */
    public static function attributes(array $attributes = []): string
    {
        return Props::attributes($attributes);
    }

    /**
     * Define the default attributes per template. This allows us to dynamically add attributes
     *
     * @param   string  $template   The molecule or atom name
     * @param   array   $properties The custom properties defined by the developer
     * @param   string  $type       Whether we load an atom or an molecule
     *
     * @return  array   $properties The custom properties merged with the defaults
     */
    public static function set_default_properties(string $template, array $properties, string $type = "atom"): array
    {
        return Props::set_default_properties($template, $properties, $type);
    }

    /**
     * This function exists for backwards compatibility for multiParseArgs, may they be used externally
     *
     * @param array $args       The arguments to parse
     * @param array $default    The default arguments
     *
     * @return array $array     The merged array
     */
    public static function multiParseArgs(array $args, array $default): array
    {
        return Props::multi_parse_args($args, $default);
    }

    /**
     * Allows us to parse arguments in a multidimensional array
     *
     * @param array $args       The arguments to parse
     * @param array $default    The default arguments
     *
     * @return array $array     The merged array
     */
    public static function multi_parse_args(array $args, array $default): array
    {
        return Props::multi_parse_args($args, $default);
    }

    /**
     * Retrieves older variable set-up, using camelcase to the new variations
     * This function exists for backwards compatibility
     *
     * @param array $properties     The properties for a component, either a molecule or component
     * @param array $converts       The properties that need to be converted, in the format of old => new. If empty, all camelCase keys are converted.
     *
     * @return array $properties    The modified component properties
     */
    public static function convert_camels($properties, $converts = [])
    {
        return Props::convert_camels($properties, $converts);
    }
}
