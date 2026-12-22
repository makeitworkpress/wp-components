<?php
namespace MakeitWorkPress\WP_Components\Components\Atoms;

use MakeitWorkPress\WP_Components\Ajax;
use MakeitWorkPress\WP_Components\Components\Component;
use MakeitWorkPress\WP_Components\Schema;

defined("ABSPATH") or die("Go eat veggies!");

/**
 * Displays a rating component. Visitors can rate through the public_rate ajax action.
 */
class Rate extends Component
{

    /**
     * The parts that can be styled in the block editor, see Component::$parts
     * @access public
     */
    public static $parts = [
        "stars" => ["label" => "Stars", "selector" => '.atom-rate-star', "supports" => self::PART_TEXT],
        "rating" => ["label" => "Rating", "selector" => '.atom-rate-anchor', "supports" => self::PART_TEXT],
    ];
    public static $block = [
        "name" => "wpc/rate",
        "title" => "Rate",
        "description" => "Displays a star rating component.",
        "category" => "wpc-atoms",
        "icon" => "star-filled",
        "keywords" => ["rate", "rating", "stars", "review"],
    ];

    public static $atts = [
        "author" => ["type" => "string", "default" => ""], // Deprecated: was the author in the microdata
        "author_type" => ["type" => "string", "default" => "http://schema.org/Person"], // Deprecated: was the type of the author in the microdata
        "count" => ["type" => ["integer", "string", "null"], "default" => null], // Defaults to the stored rating count of the post
        "id" => ["type" => ["integer", "string", "null"], "default" => null], // The id for the given post. Defaults to the current post
        "max" => ["type" => "integer", "default" => 5],
        "min" => ["type" => "integer", "default" => 0],
        "rate" => ["type" => "boolean", "default" => true], // Allows visitors to rate
        "reviewed" => ["type" => "string", "default" => ""], // Deprecated: was the title of the reviewed item in the microdata
        "schema" => ["type" => "boolean", "default" => true], // Adds the visitor rating as aggregateRating to the structured data (JSON-LD) of the post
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

        $microdata = $this->extract_microdata($atom);
        $aggregate = !isset($microdata["itemtype"]) || preg_match("#schema\.org/AggregateRating$#", (string) $microdata["itemtype"]);

        // Only ratings by visitors (an aggregate rating) of the post itself are added, and only if the post has been rated
        if ($atom["schema"] && $aggregate && (int) $atom["count"] > 0 && Schema::is_post_context($atom["id"])) {
            Schema::post($atom["id"], [
                "aggregateRating" => [
                    "@type" => "AggregateRating",
                    "ratingValue" => (float) $atom["value"],
                    "bestRating" => (int) $atom["max"],
                    "worstRating" => (int) $atom["min"],
                    "ratingCount" => (int) $atom["count"],
                ],
            ]);
        }

        return $atom;
    }
}
