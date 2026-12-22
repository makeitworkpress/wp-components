<?php
namespace MakeitWorkPress\WP_Components\Components\Atoms;

use MakeitWorkPress\WP_Components\Components\Component;
use MakeitWorkPress\WP_Components\Schema;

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
        "schema" => ["type" => "boolean", "default" => true], // Adds the video as VideoObject to the structured data (JSON-LD), with the name, description, date and thumbnail
        "thumbnail" => ["type" => "string", "default" => "", "url" => true], // The schematic thumbnail url for the video
        "video" => ["type" => "string", "default" => "", "url" => true], // An embed code for a video, a video html tag or a video url
        "video_height" => ["type" => ["string", "integer"], "default" => ""],
        "video_width" => ["type" => ["string", "integer"], "default" => ""],
    ];

    protected function prepare_attributes(array $atom): array
    {
        $this->extract_microdata($atom);

        // A video is described if it has a name. It belongs to the post on singular pages and within loops.
        if ($atom["schema"] && $atom["name"]) {
            $video = [
                "@type" => "VideoObject",
                "name" => wp_strip_all_tags((string) $atom["name"]),
                "description" => wp_strip_all_tags((string) $atom["description"]),
                "uploadDate" => (string) $atom["date"],
                "thumbnailUrl" => (string) $atom["thumbnail"],
                "contentUrl" => is_string($atom["video"]) && strpos($atom["video"], "http") === 0 ? esc_url_raw($atom["video"]) : "",
            ];

            if (Schema::is_post_context()) {
                Schema::post(null, ["video" => [$video]]);
            } else {
                Schema::add($video);
            }
        }

        // Format video if it's just a URL
        if (is_string($atom["video"]) && strpos($atom["video"], "http") === 0) {
            $height = $atom["video_height"] ? ' height="' . intval($atom["video_height"]) . '"' : "";
            $width = $atom["video_width"] ? ' width="' . intval($atom["video_width"]) . '"' : "";
            $atom["video"] = do_shortcode('[video src="' . esc_url($atom["video"]) . '"' . $height . $width . "]");
            $atom["placer"] = "atom-video-wp";
        }

        return $atom;
    }
}
