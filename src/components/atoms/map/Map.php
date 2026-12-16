<?php
namespace MakeitWorkPress\WP_Components\Components\Atoms;

use MakeitWorkPress\WP_Components\Build;
use MakeitWorkPress\WP_Components\Components\Component;

defined("ABSPATH") or die("Go eat veggies!");

/**
 * Displays a Google Maps canvas. Requires the maps API key to be set in the Boot configurations.
 */
class Map extends Component
{
    public static $block = [
        "name" => "wpc/map",
        "title" => "Map",
        "description" => "Displays a Google Maps canvas.",
        "category" => "wpc-atoms",
        "icon" => "location",
        "keywords" => ["map", "google", "location", "address"],
    ];

    public static $atts = [
        "center" => ["type" => "object", "default" => ["lat" => "52.090736", "lng" => "5.121420"]],
        "fit" => ["type" => "boolean", "default" => true], // Fits the map to the markers
        "id" => ["type" => "string", "default" => "wpcDefaultMap"], // The global javascript variable to which map configurations are saved
        "markers" => ["type" => "array", "default" => []], // Use ['lat' => $lat, 'lng' => $lng, 'icon' => 'icon.png'] or ['address' => $address, 'icon' => 'icon.png']
        "styles" => ["type" => "string", "default" => "[]"], // Custom map styles, as JSON
        "zoom" => ["type" => "integer", "default" => 12],
    ];

    protected function prepare_attributes(array $atom): array
    {
        // Block properties are untrusted: the id becomes a global javascript variable and styles are printed as javascript
        if (Build::is_sanitizing()) {
            if (!is_string($atom["id"]) || !preg_match("/^[A-Za-z_$][A-Za-z0-9_$]*$/", $atom["id"])) {
                $atom["id"] = "wpcDefaultMap";
            }
            if (!is_string($atom["styles"]) || !is_array(json_decode($atom["styles"], true))) {
                $atom["styles"] = "[]";
            }
        }

        return $atom;
    }
}
