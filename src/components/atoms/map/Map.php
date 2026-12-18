<?php
namespace MakeitWorkPress\WP_Components\Components\Atoms;

use MakeitWorkPress\WP_Components\Build;
use MakeitWorkPress\WP_Components\Components\Component;

defined("ABSPATH") or die("Go eat veggies!");

/**
 * Displays a map, either with Google Maps (default, requires the maps API key in the Boot configurations)
 * or with the open source MapLibre GL JS and OpenStreetMap data (type maplibre, no API key needed).
 */
class Map extends Component
{
    /**
     * The map types. The keys are the accepted values for the type property, the values the type used by the scripts.
     */
    public const TYPES = [
        "google" => "google",
        "maplibre" => "maplibre",
        "openstreetmap" => "maplibre",
        "osm" => "maplibre",
    ];

    /**
     * The map styles of OpenFreeMap that can be used by name for MapLibre maps
     */
    public const MAPLIBRE_STYLES = ["liberty", "bright", "positron", "dark", "fiord"];

    /**
     * The number of addresses that have been geocoded during this request
     */
    private static $geocoded = 0;

    public static $block = [
        "name" => "wpc/map",
        "title" => "Map",
        "description" => "Displays a map with Google Maps or OpenStreetMap (MapLibre).",
        "category" => "wpc-atoms",
        "icon" => "location",
        "keywords" => ["map", "google", "openstreetmap", "maplibre", "location", "address"],
    ];

    public static $atts = [
        "center" => ["type" => "object", "default" => ["lat" => "52.090736", "lng" => "5.121420"]],
        "cluster" => ["type" => ["boolean", "object"], "default" => false], // Clusters markers (maplibre). Accepts true or ['radius' => 50, 'max_zoom' => 14]
        "fit" => ["type" => "boolean", "default" => true], // Fits the map to the markers
        "id" => ["type" => "string", "default" => "wpcDefaultMap"], // The global javascript variable to which map configurations are saved
        "markers" => ["type" => "array", "default" => []], // Use ['lat' => $lat, 'lng' => $lng, 'icon' => 'icon.png'] or ['address' => $address, 'icon' => 'icon.png']. Optionally with a 'title'.
        "styles" => ["type" => "string", "default" => "[]"], // Google: custom map styles as JSON. MapLibre: a style name (liberty, bright, positron, dark, fiord), style url or style JSON
        "type" => ["type" => "string", "default" => "google", "enum" => ["google", "maplibre", "openstreetmap", "osm"]], // The map type
        "zoom" => ["type" => "integer", "default" => 12],
    ];

    protected function prepare_attributes(array $atom): array
    {
        $atom["type"] = is_string($atom["type"]) && isset(self::TYPES[strtolower($atom["type"])]) ? self::TYPES[strtolower($atom["type"])] : "google";

        // Block properties are untrusted: the id becomes a global javascript variable and styles are printed as javascript
        if (Build::is_sanitizing()) {
            if (!is_string($atom["id"]) || !preg_match("/^[A-Za-z_$][A-Za-z0-9_$]*$/", $atom["id"])) {
                $atom["id"] = "wpcDefaultMap";
            }

            $atom["styles"] = $atom["type"] === "maplibre" ? self::sanitize_maplibre_style($atom["styles"]) : $atom["styles"];

            if ($atom["type"] === "google" && (!is_string($atom["styles"]) || !is_array(json_decode($atom["styles"], true)))) {
                $atom["styles"] = "[]";
            }

            $atom["cluster"] = is_array($atom["cluster"])
                ? array_map("floatval", array_intersect_key($atom["cluster"], ["radius" => 0, "max_zoom" => 0]))
                : (bool) $atom["cluster"];
        }

        // MapLibre has no geocoder of its own, so addresses are geocoded (and cached) on the server
        if ($atom["type"] === "maplibre" && is_array($atom["markers"])) {
            $atom["markers"] = self::geocode_markers($atom["markers"]);
        }

        return $atom;
    }

    /**
     * Sanitizes the style of a MapLibre map from untrusted input: a style name, a http(s) style url or a style JSON object
     *
     * @param mixed $style The style
     *
     * @return string The sanitized style
     */
    private static function sanitize_maplibre_style($style): string
    {
        if (!is_string($style) || $style === "") {
            return "";
        }

        if (in_array($style, self::MAPLIBRE_STYLES, true)) {
            return $style;
        }

        if (preg_match("#^https?://#i", $style)) {
            return esc_url_raw($style);
        }

        $decoded = json_decode($style, true);

        // Style objects are associative arrays, such as ['version' => 8, 'sources' => [], 'layers' => []]
        return is_array($decoded) && $decoded && !array_is_list($decoded) ? $style : "";
    }

    /**
     * Adds the coordinates to markers that only have an address
     *
     * @param array $markers The markers
     *
     * @return array The markers with coordinates where possible
     */
    private static function geocode_markers(array $markers): array
    {
        foreach ($markers as $index => $marker) {
            if (!is_array($marker) || empty($marker["address"]) || !is_string($marker["address"])) {
                continue;
            }

            if (isset($marker["lat"], $marker["lng"]) && $marker["lat"] !== "" && $marker["lng"] !== "") {
                continue;
            }

            $location = self::geocode($marker["address"]);

            if ($location) {
                $markers[$index]["lat"] = $location["lat"];
                $markers[$index]["lng"] = $location["lng"];
            }
        }

        return $markers;
    }

    /**
     * Geocodes an address using Nominatim (OpenStreetMap). Results are cached, as required by the Nominatim usage policy,
     * and the number of lookups per request is limited, as Nominatim allows at most one request per second.
     *
     * @param string $address The address
     *
     * @return array|null The location with lat and lng, or null if it could not be found
     */
    private static function geocode(string $address): ?array
    {
        $address = trim($address);

        // Allows using another geocoding service. Return an array with lat and lng.
        $location = apply_filters("components_map_geocode", null, $address);

        if (is_array($location) && isset($location["lat"], $location["lng"]) && is_numeric($location["lat"]) && is_numeric($location["lng"])) {
            return ["lat" => (string) (float) $location["lat"], "lng" => (string) (float) $location["lng"]];
        }

        $key = "wpc_geocode_" . md5(strtolower($address));
        $cached = get_transient($key);

        // Failed lookups are cached as an empty array
        if (is_array($cached)) {
            return $cached ? $cached : null;
        }

        if (self::$geocoded >= (int) apply_filters("components_map_geocode_limit", 5)) {
            return null;
        }

        // Nominatim allows one request per second
        if (self::$geocoded > 0) {
            sleep(1);
        }

        self::$geocoded++;

        $url = apply_filters("components_map_geocode_url", "https://nominatim.openstreetmap.org/search");
        $response = wp_remote_get($url . "?" . http_build_query(["format" => "jsonv2", "limit" => 1, "q" => $address]), [
            "timeout" => 5,
            "user-agent" => "WP Components/" . WP_COMPONENTS_VERSION . "; " . home_url("/"),
            "headers" => ["Referer" => home_url("/")],
        ]);

        if (is_wp_error($response) || wp_remote_retrieve_response_code($response) !== 200) {
            set_transient($key, [], HOUR_IN_SECONDS);
            return null;
        }

        $data = json_decode(wp_remote_retrieve_body($response), true);

        if (!isset($data[0]["lat"], $data[0]["lon"]) || !is_numeric($data[0]["lat"]) || !is_numeric($data[0]["lon"])) {
            set_transient($key, [], DAY_IN_SECONDS);
            return null;
        }

        $location = ["lat" => (string) (float) $data[0]["lat"], "lng" => (string) (float) $data[0]["lon"]];
        set_transient($key, $location, (int) apply_filters("components_map_geocode_cache", 30 * DAY_IN_SECONDS));

        return $location;
    }
}
