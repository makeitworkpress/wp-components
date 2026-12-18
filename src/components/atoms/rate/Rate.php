<?php
namespace MakeitWorkPress\WP_Components\Components\Atoms;

use MakeitWorkPress\WP_Components\Ajax;
use MakeitWorkPress\WP_Components\Components\Component;

defined("ABSPATH") or die("Go eat veggies!");

/**
 * Displays a rating component. Visitors can rate through the public_rate ajax action.
 */
class Rate extends Component
{
    public static $block = [
        "name" => "wpc/rate",
        "title" => "Rate",
        "description" => "Displays a star rating component.",
        "category" => "wpc-atoms",
        "icon" => "star-filled",
        "keywords" => ["rate", "rating", "stars", "review"],
    ];

    public static $atts = [
        "author" => ["type" => "string", "default" => ""],
        "author_type" => ["type" => "string", "default" => "http://schema.org/Person"],
        "count" => ["type" => ["integer", "string", "null"], "default" => null], // Defaults to the stored rating count of the post
        "id" => ["type" => ["integer", "string", "null"], "default" => null], // The id for the given post. Defaults to the current post
        "max" => ["type" => "integer", "default" => 5],
        "min" => ["type" => "integer", "default" => 0],
        "rate" => ["type" => "boolean", "default" => true], // Allows visitors to rate
        "reviewed" => ["type" => "string", "default" => ""], // The title for the item reviewed
        "schema" => ["type" => "boolean", "default" => true], // If microdata is rendered or not. Also removes schematic attributes
        "value" => ["type" => ["number", "string", "null"], "default" => null], // Defaults to the stored rating of the post
    ];

    protected function prepare_attributes(array $atom): array
    {
        $atom["id"] = is_numeric($atom["id"]) && $atom["id"] > 0 ? (int) $atom["id"] : get_the_ID();

        if ($atom["count"] === null) {
            $atom["count"] = get_post_meta($atom["id"], "components_rating_count", true);
        }

        if ($atom["value"] === null) {
            $atom["value"] = get_post_meta($atom["id"], "components_rating", true) ?: 0;
        }

        if ($atom["rate"]) {
            $atom["attributes"]["class"] .= " atom-rate-can";
            $atom["attributes"]["data"]["id"] = $atom["id"];
            $atom["attributes"]["data"]["max"] = $atom["max"];
            $atom["attributes"]["data"]["min"] = $atom["min"];
            // Ties the rating range to this post, so the range send by the browser can be verified by the ajax handler
            $atom["attributes"]["data"]["verify"] = Ajax::rate_range_nonce((int) $atom["id"], (int) $atom["min"], (int) $atom["max"]);
        }

        return $this->default_attributes($atom, [
            "itemprop" => "aggregateRating",
            "itemscope" => "itemscope",
            "itemtype" => "http://schema.org/AggregateRating",
        ], (bool) $atom["schema"]);
    }
}
