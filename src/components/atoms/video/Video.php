<?php
namespace MakeitWorkPress\WP_Components\Components\Atoms;

use MakeitWorkPress\WP_Components\Components\Component;

defined("ABSPATH") or die("Go eat veggies!");

/**
 * Displays a video
 */
class Video extends Component
{
    public static $block = [
        "name" => "wpc/video",
        "title" => "Video",
        "description" => "Displays an embedded video.",
        "category" => "wpc-atoms",
        "icon" => "video-alt3",
        "keywords" => ["video", "embed", "youtube", "vimeo"],
    ];

    public static $atts = [
        "date" => ["type" => "string", "default" => ""], // The schematic upload date for a video
        "description" => ["type" => "string", "default" => ""], // The schematic description for the video
        "name" => ["type" => "string", "default" => ""], // The schematic name for the video
        "placer" => ["type" => "string", "default" => "atom-video-placer"], // The container class for the video, uses the 56.25% padding rule to make the video responsive
        "schema" => ["type" => "boolean", "default" => true], // If microdata is rendered or not
        "thumbnail" => ["type" => "string", "default" => "", "url" => true], // The schematic thumbnail url for the video
        "video" => ["type" => "string", "default" => "", "url" => true], // An embed code for a video, a video html tag or a video url
        "video_height" => ["type" => ["string", "integer"], "default" => ""],
        "video_width" => ["type" => ["string", "integer"], "default" => ""],
    ];

    protected function prepare_attributes(array $atom): array
    {
        // Format video if it's just a URL
        if (is_string($atom["video"]) && strpos($atom["video"], "http") === 0) {
            $height = $atom["video_height"] ? ' height="' . intval($atom["video_height"]) . '"' : "";
            $width = $atom["video_width"] ? ' width="' . intval($atom["video_width"]) . '"' : "";
            $atom["video"] = do_shortcode('[video src="' . esc_url($atom["video"]) . '"' . $height . $width . "]");
            $atom["placer"] = "atom-video-wp";
        }

        return $this->default_attributes($atom, ["itemprop" => "video"], (bool) $atom["schema"]);
    }
}
