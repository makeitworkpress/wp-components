<?php
/**
 * Handles the ajax actions used by the components
 */
namespace MakeitWorkPress\WP_Components;

defined('ABSPATH') or die('Go eat veggies!');

class Ajax {

    /**
     * The ajax actions, mapped to the method handling them.
     * Actions prefixed with public_ are also available for visitors that are not logged in.
     */
    public const ACTIONS = ['public_rate', 'public_search'];

    /**
     * The values accepted for the appear property of searched posts
     */
    private const APPEAR = ['', 'bottom', 'left', 'right', 'top'];

    /**
     * Initialize our components
     *
     * @param array $configurations The basic configurations for the components
     */
    public function __construct( array $configurations = [] ) {

        foreach( self::ACTIONS as $action ) {
            if( strpos($action, 'public_') === 0 ) {
                add_action('wp_ajax_nopriv_' . $action, [$this, $action] );
            }

            add_action('wp_ajax_' . $action, [$this, $action] );
        }

    }

    /**
     * Returns the nonce that ties a rating range to a post.
     * This prevents visitors from submitting ratings outside of the range of the rate atom.
     *
     * @param int $id   The post id
     * @param int $min  The minimum rating
     * @param int $max  The maximum rating
     *
     * @return string The nonce
     */
    public static function rate_range_nonce( int $id, int $min, int $max ): string {
        return wp_create_nonce( 'components_rate_' . $id . '_' . $min . '_' . $max );
    }

    /**
     * Adds a rating to a given post
     */
    public function public_rate(): void {

        // Check nonce
        check_ajax_referer('cucumber', 'nonce');

        // Check values
        if( ! isset($_POST['id'], $_POST['rating']) || ! is_numeric($_POST['id']) || ! is_numeric($_POST['rating']) ) {
            wp_send_json_error();
        }

        $user_rating    = intval($_POST['rating']);
        $id             = intval($_POST['id']);
        $post           = get_post($id);

        // Only published, public and unprotected posts can be rated
        if( ! $post || $post->post_status !== 'publish' || post_password_required($post) || ! is_post_type_viewable($post->post_type) ) {
            wp_send_json_error();
        }

        // The range send by the browser is only used if it is verified for this post. Otherwise, the default range applies.
        $range = (array) apply_filters( 'components_rate_range', ['min' => 0, 'max' => 5], $id );
        $min   = isset($_POST['min']) && is_numeric($_POST['min']) ? intval($_POST['min']) : null;
        $max   = isset($_POST['max']) && is_numeric($_POST['max']) ? intval($_POST['max']) : null;
        $nonce = isset($_POST['verify']) && is_string($_POST['verify']) ? sanitize_text_field( wp_unslash($_POST['verify']) ) : '';

        if( $min !== null && $max !== null && $nonce && wp_verify_nonce($nonce, 'components_rate_' . $id . '_' . $min . '_' . $max) ) {
            $range = ['min' => $min, 'max' => $max];
        }

        // Proceed if the rating is within the range
        if( $user_rating > intval($range['min']) && $user_rating <= intval($range['max']) ) {

            // Visitors can rate a post once in a given period
            $period = (int) apply_filters( 'components_rate_throttle', DAY_IN_SECONDS, $id );
            $voter  = is_user_logged_in() ? 'user' . get_current_user_id() : 'ip' . ( isset($_SERVER['REMOTE_ADDR']) ? sanitize_text_field( wp_unslash($_SERVER['REMOTE_ADDR']) ) : '' );
            $key    = 'wpc_rate_' . md5( $id . '|' . $voter );

            if( $period > 0 && get_transient($key) ) {
                wp_send_json_error( ['message' => __('You have already rated this.', WP_COMPONENTS_LANGUAGE)] );
            }

            $count      = intval( get_post_meta($id, 'components_rating_count', true) );
            $rating     = floatval( get_post_meta($id, 'components_rating', true) );

            $newCount   = $count ? $count + 1 : 1;
            $newRating  = ($rating * $count + $user_rating)/$newCount;

            update_post_meta($id, 'components_rating_count', $newCount);
            update_post_meta($id, 'components_rating', $newRating);

            if( $period > 0 ) {
                set_transient($key, 1, $period);
            }

            wp_send_json_success( ['rating' => $newRating, 'count' => $newCount] );

        }

        wp_send_json_error();

    }

    /**
     * Loads posts that are searched
     */
    public function public_search(): void {

        // Check nonce
        check_ajax_referer('cucumber', 'nonce');

        if( empty($_POST['search']) || ! is_string($_POST['search']) || ! isset($_POST['number']) || ! is_numeric($_POST['number']) ) {
            wp_send_json_error();
        }

        // Some initial vars
        $none   = isset($_POST['none']) && is_string($_POST['none']) ? sanitize_text_field( wp_unslash($_POST['none']) ) : '';
        $types  = isset($_POST['types']) && is_string($_POST['types']) ? Props::public_post_types( wp_unslash($_POST['types']) ) : '';
        $appear = isset($_POST['appear']) && is_string($_POST['appear']) ? sanitize_key( wp_unslash($_POST['appear']) ) : '';
        $number = max( 1, min( intval($_POST['number']), (int) apply_filters('components_ajax_search_max_number', 20) ) );

        // Developers can filter the arguments
        $args       = apply_filters( 'components_ajax_search_posts_args', [
            'query_args' => [
                'ep_integrate'      => true,
                'posts_per_page'    => $number,
                'post_type'         => $types ? explode(',', $types) : 'any',
                'post_status'       => 'publish',
                's'                 => sanitize_text_field( wp_unslash($_POST['search']) )
            ],
            'none'          => $none ? $none : __('Bummer! No posts found.', WP_COMPONENTS_LANGUAGE),
            'pagination'    => false,
            'post_properties' => [
                'appear'        => in_array($appear, self::APPEAR, true) ? $appear : '',
                'content_atoms' => [],
                'footer_atoms'  => [],
                'header_atoms'  => [
                    'title' => ['atom' => 'title', 'properties' => ['tag' => 'h4', 'link' => 'post']],
                    'type'  => ['atom' => 'type',  'properties' => []]
                ],
                'image'     => ['link' => 'post', 'size' => 'thumbnail', 'rounded' => true]
            ]
        ] );

        $list = Build::molecule( 'posts', $args , false );

        // Return search results
        if( $list ) {
            wp_send_json_success( $list );
        }

        wp_send_json_error();

    }

}
