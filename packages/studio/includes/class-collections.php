<?php
/**
 * Dynamic content collections (custom post types + registered post meta).
 *
 * @package TFV\Studio
 */

namespace TFV\Studio;

defined( 'ABSPATH' ) || exit;

/**
 * Collections are plain WordPress custom post types with registered,
 * REST-visible post meta. No custom tables, no external storage: content is
 * isolated per site in Multisite and is reachable through the standard REST
 * API (and therefore through generic MCP content tools).
 */
final class Collections {

	const TAXONOMY = 'tfv_category';

	/**
	 * Registers hooks.
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'register' ), 9 );
		add_filter( 'the_content', array( __CLASS__, 'append_details' ), 20 );
	}

	/**
	 * Field definitions shared by every collection.
	 *
	 * @return array
	 */
	private static function common_fields() {
		return array(
			'tfv_subtitle'     => array(
				'type'  => 'string',
				'label' => __( 'Subtitle', 'tfv-dynamic-studio' ),
			),
			'tfv_badge'        => array(
				'type'  => 'string',
				'label' => __( 'Badge / label', 'tfv-dynamic-studio' ),
				'help'  => __( 'Short label shown on the card image, e.g. “New”.', 'tfv-dynamic-studio' ),
			),
			'tfv_price'        => array(
				'type'  => 'number',
				'label' => __( 'Price', 'tfv-dynamic-studio' ),
				'help'  => __( 'Numbers only. Leave empty to hide the price.', 'tfv-dynamic-studio' ),
			),
			'tfv_price_prefix' => array(
				'type'  => 'string',
				'label' => __( 'Price prefix', 'tfv-dynamic-studio' ),
				'help'  => __( 'E.g. “from”.', 'tfv-dynamic-studio' ),
			),
			'tfv_price_suffix' => array(
				'type'  => 'string',
				'label' => __( 'Price suffix', 'tfv-dynamic-studio' ),
				'help'  => __( 'E.g. “per person” or “per night”.', 'tfv-dynamic-studio' ),
			),
			'tfv_features'     => array(
				'type'  => 'list',
				'label' => __( 'Features', 'tfv-dynamic-studio' ),
				'help'  => __( 'One feature per line.', 'tfv-dynamic-studio' ),
			),
			'tfv_cta_label'    => array(
				'type'  => 'string',
				'label' => __( 'Button label', 'tfv-dynamic-studio' ),
			),
			'tfv_cta_url'      => array(
				'type'  => 'url',
				'label' => __( 'Button link', 'tfv-dynamic-studio' ),
				'help'  => __( 'Leave empty to link to the detail page.', 'tfv-dynamic-studio' ),
			),
		);
	}

	/**
	 * Builds a "fact" field definition (short free text shown with an icon).
	 *
	 * @param string $label Field label.
	 * @param string $icon  Icon slug.
	 * @return array
	 */
	private static function fact( $label, $icon ) {
		return array(
			'type'  => 'string',
			'label' => $label,
			'fact'  => true,
			'icon'  => $icon,
		);
	}

	/**
	 * All collection definitions.
	 *
	 * @return array<string,array>
	 */
	public static function definitions() {
		static $defs = null;
		if ( null !== $defs && did_action( 'init' ) ) {
			return $defs;
		}

		$built = array(
			'tfv_room'        => array(
				'group'    => 'hotel',
				'singular' => __( 'Room', 'tfv-dynamic-studio' ),
				'plural'   => __( 'Rooms', 'tfv-dynamic-studio' ),
				'slug'     => 'rooms',
				'icon'     => 'bed',
				'fields'   => array(
					'tfv_size'      => self::fact( __( 'Size', 'tfv-dynamic-studio' ), 'size' ),
					'tfv_occupancy' => self::fact( __( 'Occupancy', 'tfv-dynamic-studio' ), 'people' ),
					'tfv_bed'       => self::fact( __( 'Bed type', 'tfv-dynamic-studio' ), 'bed' ),
				),
			),
			'tfv_service'     => array(
				'group'    => 'hotel',
				'singular' => __( 'Service', 'tfv-dynamic-studio' ),
				'plural'   => __( 'Services', 'tfv-dynamic-studio' ),
				'slug'     => 'services',
				'icon'     => 'star',
				'fields'   => array(),
			),
			'tfv_restaurant'  => array(
				'group'    => 'hotel',
				'singular' => __( 'Restaurant', 'tfv-dynamic-studio' ),
				'plural'   => __( 'Restaurants', 'tfv-dynamic-studio' ),
				'slug'     => 'restaurants',
				'icon'     => 'food',
				'fields'   => array(
					'tfv_cuisine' => self::fact( __( 'Cuisine', 'tfv-dynamic-studio' ), 'food' ),
					'tfv_hours'   => self::fact( __( 'Opening hours', 'tfv-dynamic-studio' ), 'clock' ),
				),
			),
			'tfv_offer'       => array(
				'group'    => 'hotel',
				'singular' => __( 'Offer', 'tfv-dynamic-studio' ),
				'plural'   => __( 'Offers', 'tfv-dynamic-studio' ),
				'slug'     => 'offers',
				'icon'     => 'tag',
				'fields'   => array(
					'tfv_duration'    => self::fact( __( 'Duration', 'tfv-dynamic-studio' ), 'clock' ),
					'tfv_valid_until' => self::fact( __( 'Valid until', 'tfv-dynamic-studio' ), 'calendar' ),
				),
			),
			'tfv_experience'  => array(
				'group'    => 'hotel',
				'singular' => __( 'Experience', 'tfv-dynamic-studio' ),
				'plural'   => __( 'Experiences', 'tfv-dynamic-studio' ),
				'slug'     => 'experiences',
				'icon'     => 'sun',
				'fields'   => array(
					'tfv_duration' => self::fact( __( 'Duration', 'tfv-dynamic-studio' ), 'clock' ),
					'tfv_location' => self::fact( __( 'Location', 'tfv-dynamic-studio' ), 'pin' ),
				),
			),
			'tfv_tour'        => array(
				'group'    => 'tour',
				'singular' => __( 'Tour', 'tfv-dynamic-studio' ),
				'plural'   => __( 'Tours', 'tfv-dynamic-studio' ),
				'slug'     => 'tours',
				'icon'     => 'route',
				'fields'   => array(
					'tfv_duration'   => self::fact( __( 'Duration', 'tfv-dynamic-studio' ), 'clock' ),
					'tfv_start'      => self::fact( __( 'Start / finish', 'tfv-dynamic-studio' ), 'pin' ),
					'tfv_distance'   => self::fact( __( 'Distance', 'tfv-dynamic-studio' ), 'route' ),
					'tfv_group_size' => self::fact( __( 'Group size', 'tfv-dynamic-studio' ), 'people' ),
					'tfv_season'     => self::fact( __( 'Season', 'tfv-dynamic-studio' ), 'calendar' ),
					'tfv_itinerary'  => array(
						'type'  => 'itinerary',
						'label' => __( 'Itinerary', 'tfv-dynamic-studio' ),
						'help'  => __( 'Steps or days shown by a connected Timeline block.', 'tfv-dynamic-studio' ),
					),
				),
			),
			'tfv_destination' => array(
				'group'    => 'tour',
				'singular' => __( 'Destination', 'tfv-dynamic-studio' ),
				'plural'   => __( 'Destinations', 'tfv-dynamic-studio' ),
				'slug'     => 'destinations',
				'icon'     => 'pin',
				'fields'   => array(
					'tfv_region'    => self::fact( __( 'Region', 'tfv-dynamic-studio' ), 'pin' ),
					'tfv_best_time' => self::fact( __( 'Best time to visit', 'tfv-dynamic-studio' ), 'sun' ),
				),
			),
			'tfv_vehicle'     => array(
				'group'    => 'tour',
				'singular' => __( 'Vehicle', 'tfv-dynamic-studio' ),
				'plural'   => __( 'Vehicles', 'tfv-dynamic-studio' ),
				'slug'     => 'vehicles',
				'icon'     => 'car',
				'fields'   => array(
					'tfv_make'  => self::fact( __( 'Make / model', 'tfv-dynamic-studio' ), 'car' ),
					'tfv_year'  => self::fact( __( 'Year of manufacture', 'tfv-dynamic-studio' ), 'calendar' ),
					'tfv_seats' => self::fact( __( 'Seats', 'tfv-dynamic-studio' ), 'people' ),
				),
			),
			'tfv_activity'    => array(
				'group'    => 'tour',
				'singular' => __( 'Activity', 'tfv-dynamic-studio' ),
				'plural'   => __( 'Activities', 'tfv-dynamic-studio' ),
				'slug'     => 'activities',
				'icon'     => 'flag',
				'fields'   => array(
					'tfv_duration' => self::fact( __( 'Duration', 'tfv-dynamic-studio' ), 'clock' ),
					'tfv_location' => self::fact( __( 'Location', 'tfv-dynamic-studio' ), 'pin' ),
				),
			),
			'tfv_testimonial' => array(
				'group'       => 'general',
				'singular'    => __( 'Testimonial', 'tfv-dynamic-studio' ),
				'plural'      => __( 'Testimonials', 'tfv-dynamic-studio' ),
				'slug'        => 'testimonials',
				'icon'        => 'quote',
				'public'      => false,
				'only_fields' => true,
				'fields'      => array(
					'tfv_author_role' => array(
						'type'  => 'string',
						'label' => __( 'Role / origin of the guest', 'tfv-dynamic-studio' ),
					),
					'tfv_rating'      => array(
						'type'  => 'number',
						'label' => __( 'Rating (0–5, 0 hides the stars)', 'tfv-dynamic-studio' ),
						'min'   => 0,
						'max'   => 5,
					),
				),
			),
		);

		foreach ( $built as $type => $def ) {
			if ( empty( $def['only_fields'] ) ) {
				$built[ $type ]['fields'] = array_merge( self::common_fields(), $def['fields'] );
			}
		}

		/**
		 * Filters the collection definitions.
		 *
		 * @param array $built Definitions keyed by post type.
		 */
		$defs = apply_filters( 'tfv_studio_collections', $built );
		return $defs;
	}

	/**
	 * Enabled collection definitions for the current site.
	 *
	 * @return array<string,array>
	 */
	public static function enabled() {
		$enabled = (array) Settings::get( 'collections' );
		return array_intersect_key( self::definitions(), array_flip( $enabled ) );
	}

	/**
	 * Whether a post type is an enabled collection.
	 *
	 * @param string $post_type Post type.
	 * @return bool
	 */
	public static function is_collection( $post_type ) {
		$enabled = self::enabled();
		return isset( $enabled[ $post_type ] );
	}

	/**
	 * Registers post types, taxonomy and meta.
	 */
	public static function register() {
		$enabled = self::enabled();
		if ( ! $enabled ) {
			return;
		}

		foreach ( $enabled as $type => $def ) {
			$public = ! isset( $def['public'] ) || $def['public'];
			register_post_type(
				$type,
				array(
					'labels'       => array(
						'name'          => $def['plural'],
						'singular_name' => $def['singular'],
						/* translators: %s: collection item name, e.g. Room. */
						'add_new_item'  => sprintf( __( 'Add %s', 'tfv-dynamic-studio' ), $def['singular'] ),
						/* translators: %s: collection item name, e.g. Room. */
						'edit_item'     => sprintf( __( 'Edit %s', 'tfv-dynamic-studio' ), $def['singular'] ),
						/* translators: %s: collection item name, e.g. Room. */
						'new_item'      => sprintf( __( 'New %s', 'tfv-dynamic-studio' ), $def['singular'] ),
						/* translators: %s: collection name, e.g. Rooms. */
						'search_items'  => sprintf( __( 'Search %s', 'tfv-dynamic-studio' ), $def['plural'] ),
						'menu_name'     => $def['plural'],
						'all_items'     => $def['plural'],
					),
					'public'       => $public,
					'show_ui'      => true,
					'show_in_menu' => 'tfv-studio',
					'show_in_rest' => true,
					'rest_base'    => str_replace( '_', '-', $type ),
					'has_archive'  => $public,
					'rewrite'      => $public ? array(
						'slug'       => $def['slug'],
						'with_front' => false,
					) : false,
					'supports'     => array( 'title', 'editor', 'excerpt', 'thumbnail', 'custom-fields', 'revisions', 'page-attributes' ),
					'map_meta_cap' => true,
				)
			);

			foreach ( $def['fields'] as $key => $field ) {
				self::register_field( $type, $key, $field );
			}
		}

		register_taxonomy(
			self::TAXONOMY,
			array_keys( $enabled ),
			array(
				'labels'            => array(
					'name'          => __( 'Collection categories', 'tfv-dynamic-studio' ),
					'singular_name' => __( 'Collection category', 'tfv-dynamic-studio' ),
					'menu_name'     => __( 'Categories', 'tfv-dynamic-studio' ),
				),
				'public'            => false,
				'show_ui'           => true,
				'show_in_menu'      => false,
				'show_in_rest'      => true,
				'show_admin_column' => true,
				'hierarchical'      => true,
				'rewrite'           => false,
			)
		);
	}

	/**
	 * Registers a single meta field.
	 *
	 * @param string $type  Post type.
	 * @param string $key   Meta key.
	 * @param array  $field Field definition.
	 */
	private static function register_field( $type, $key, $field ) {
		$args = array(
			'single'        => true,
			'auth_callback' => static function ( $allowed, $meta_key, $post_id ) {
				unset( $allowed, $meta_key );
				return current_user_can( 'edit_post', $post_id );
			},
		);

		switch ( $field['type'] ) {
			case 'number':
				$min                       = isset( $field['min'] ) ? (float) $field['min'] : 0;
				$max                       = isset( $field['max'] ) ? (float) $field['max'] : 100000000;
				$args['type']              = 'string';
				$args['default']           = '';
				$args['show_in_rest']      = true;
				$args['sanitize_callback'] = static function ( $value ) use ( $min, $max ) {
					return Collections::sanitize_number( $value, $min, $max );
				};
				break;

			case 'url':
				$args['type']              = 'string';
				$args['default']           = '';
				$args['show_in_rest']      = true;
				$args['sanitize_callback'] = 'esc_url_raw';
				break;

			case 'list':
				$args['type']              = 'array';
				$args['default']           = array();
				$args['show_in_rest']      = array(
					'schema' => array(
						'type'  => 'array',
						'items' => array( 'type' => 'string' ),
					),
				);
				$args['sanitize_callback'] = array( __CLASS__, 'sanitize_list' );
				break;

			case 'itinerary':
				$args['type']              = 'array';
				$args['default']           = array();
				$args['show_in_rest']      = array(
					'schema' => array(
						'type'  => 'array',
						'items' => array(
							'type'                 => 'object',
							'properties'           => array(
								'label' => array( 'type' => 'string' ),
								'title' => array( 'type' => 'string' ),
								'text'  => array( 'type' => 'string' ),
							),
							'additionalProperties' => false,
						),
					),
				);
				$args['sanitize_callback'] = array( __CLASS__, 'sanitize_itinerary' );
				break;

			default:
				$args['type']              = 'string';
				$args['default']           = '';
				$args['show_in_rest']      = true;
				$args['sanitize_callback'] = 'sanitize_text_field';
		}

		register_post_meta( $type, $key, $args );
	}

	/**
	 * Sanitizes a numeric field. Invalid input becomes an empty string so the
	 * frontend simply hides the value instead of printing garbage.
	 *
	 * @param mixed $value Raw value.
	 * @param float $min   Minimum.
	 * @param float $max   Maximum.
	 * @return string
	 */
	public static function sanitize_number( $value, $min = 0, $max = 100000000 ) {
		if ( is_string( $value ) ) {
			$value = str_replace( ',', '.', trim( $value ) );
		}
		if ( '' === $value || null === $value || ! is_numeric( $value ) ) {
			return '';
		}
		$number = (float) $value;
		if ( $number < $min || $number > $max ) {
			return '';
		}
		return (string) ( floor( $number ) === $number ? (int) $number : round( $number, 2 ) );
	}

	/**
	 * Sanitizes a list of strings.
	 *
	 * @param mixed $value Raw value.
	 * @return array
	 */
	public static function sanitize_list( $value ) {
		if ( ! is_array( $value ) ) {
			return array();
		}
		$out = array();
		foreach ( $value as $item ) {
			if ( ! is_scalar( $item ) ) {
				continue;
			}
			$item = sanitize_text_field( (string) $item );
			if ( '' !== $item ) {
				$out[] = $item;
			}
		}
		return array_slice( $out, 0, 30 );
	}

	/**
	 * Sanitizes itinerary steps.
	 *
	 * @param mixed $value Raw value.
	 * @return array
	 */
	public static function sanitize_itinerary( $value ) {
		if ( ! is_array( $value ) ) {
			return array();
		}
		$out = array();
		foreach ( $value as $step ) {
			if ( ! is_array( $step ) ) {
				continue;
			}
			$clean = array(
				'label' => isset( $step['label'] ) ? sanitize_text_field( (string) $step['label'] ) : '',
				'title' => isset( $step['title'] ) ? sanitize_text_field( (string) $step['title'] ) : '',
				'text'  => isset( $step['text'] ) ? sanitize_textarea_field( (string) $step['text'] ) : '',
			);
			if ( '' !== $clean['title'] || '' !== $clean['text'] ) {
				$out[] = $clean;
			}
		}
		return array_slice( $out, 0, 60 );
	}

	/**
	 * Formats a stored price for display.
	 *
	 * @param mixed $amount Stored amount.
	 * @return string Empty string when the amount is not a valid number.
	 */
	public static function format_price( $amount ) {
		$amount = self::sanitize_number( $amount );
		if ( '' === $amount ) {
			return '';
		}
		$decimals = (int) Settings::get( 'price_decimals' );
		$number   = number_format_i18n( (float) $amount, $decimals );
		$symbol   = (string) Settings::get( 'currency_symbol' );
		return 'before' === Settings::get( 'currency_position' ) ? $symbol . "\u{00A0}" . $number : $number . "\u{00A0}" . $symbol;
	}

	/**
	 * Normalized, display-ready data of a collection item.
	 *
	 * Returns null for missing, deleted, unpublished or foreign posts so that
	 * callers can skip them safely.
	 *
	 * @param int|\WP_Post $post Post.
	 * @return array|null
	 */
	public static function item_data( $post ) {
		$post = get_post( $post );
		if ( ! $post || ! self::is_collection( $post->post_type ) ) {
			return null;
		}
		if ( 'publish' !== $post->post_status && ! current_user_can( 'read_post', $post->ID ) ) {
			return null;
		}
		if ( post_password_required( $post ) ) {
			return null;
		}

		$defs = self::definitions();
		$def  = $defs[ $post->post_type ];
		$meta = static function ( $key ) use ( $post ) {
			$value = get_post_meta( $post->ID, $key, true );
			return is_scalar( $value ) ? trim( (string) $value ) : $value;
		};

		$facts = array();
		foreach ( $def['fields'] as $key => $field ) {
			if ( empty( $field['fact'] ) ) {
				continue;
			}
			$value = $meta( $key );
			if ( is_string( $value ) && '' !== $value ) {
				$facts[] = array(
					'key'   => $key,
					'label' => $field['label'],
					'value' => $value,
					'icon'  => $field['icon'],
				);
			}
		}

		$features = get_post_meta( $post->ID, 'tfv_features', true );
		$terms    = get_the_terms( $post, self::TAXONOMY );
		$public   = is_post_type_viewable( $post->post_type );
		$cta_url  = (string) $meta( 'tfv_cta_url' );

		$excerpt = has_excerpt( $post ) ? $post->post_excerpt : wp_trim_words( wp_strip_all_tags( strip_shortcodes( excerpt_remove_blocks( $post->post_content ) ) ), 24, '…' );

		return array(
			'id'           => $post->ID,
			'type'         => $post->post_type,
			'title'        => get_the_title( $post ),
			'subtitle'     => (string) $meta( 'tfv_subtitle' ),
			'excerpt'      => $excerpt,
			'content'      => $post->post_content,
			'image_id'     => (int) get_post_thumbnail_id( $post ),
			'badge'        => (string) $meta( 'tfv_badge' ),
			'category'     => ( is_array( $terms ) && $terms ) ? $terms[0]->name : '',
			'price'        => self::format_price( $meta( 'tfv_price' ) ),
			'price_prefix' => (string) $meta( 'tfv_price_prefix' ),
			'price_suffix' => (string) $meta( 'tfv_price_suffix' ),
			'features'     => is_array( $features ) ? self::sanitize_list( $features ) : array(),
			'facts'        => $facts,
			'url'          => '' !== $cta_url ? $cta_url : ( $public ? get_permalink( $post ) : '' ),
			'cta_label'    => (string) $meta( 'tfv_cta_label' ),
			'author_role'  => (string) $meta( 'tfv_author_role' ),
			'rating'       => (int) self::sanitize_number( $meta( 'tfv_rating' ), 0, 5 ),
			'itinerary'    => self::sanitize_itinerary( get_post_meta( $post->ID, 'tfv_itinerary', true ) ),
		);
	}

	/**
	 * Queries display-ready items of a collection.
	 *
	 * @param string $post_type Collection post type.
	 * @param array  $args      { count, orderby, order, category }.
	 * @return array[] List of item_data() arrays. Empty when the collection is
	 *                 unknown, disabled or has no published items.
	 */
	public static function query( $post_type, $args = array() ) {
		if ( ! self::is_collection( $post_type ) ) {
			return array();
		}
		$orderby = isset( $args['orderby'] ) && in_array( $args['orderby'], array( 'date', 'title', 'menu_order', 'modified' ), true ) ? $args['orderby'] : 'menu_order';
		$order   = isset( $args['order'] ) && 'desc' === strtolower( (string) $args['order'] ) ? 'DESC' : 'ASC';
		$count   = isset( $args['count'] ) ? min( 48, max( 1, (int) $args['count'] ) ) : 6;

		$query_args = array(
			'post_type'              => $post_type,
			'post_status'            => 'publish',
			'posts_per_page'         => $count,
			'orderby'                => 'menu_order' === $orderby ? array(
				'menu_order' => $order,
				'date'       => 'DESC',
			) : $orderby,
			'order'                  => $order,
			'no_found_rows'          => true,
			'ignore_sticky_posts'    => true,
			'has_password'           => false,
			'update_post_term_cache' => true,
		);
		if ( ! empty( $args['category'] ) ) {
			$query_args['tax_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
				array(
					'taxonomy' => self::TAXONOMY,
					'field'    => 'term_id',
					'terms'    => (int) $args['category'],
				),
			);
		}

		$query = new \WP_Query( $query_args );
		if ( $query->posts ) {
			update_post_thumbnail_cache( $query );
		}

		$items = array();
		foreach ( $query->posts as $post ) {
			$data = self::item_data( $post );
			if ( $data ) {
				$items[] = $data;
			}
		}
		return $items;
	}

	/**
	 * Appends the item details block to single collection views when the
	 * content does not already contain one.
	 *
	 * @param string $content Post content.
	 * @return string
	 */
	public static function append_details( $content ) {
		if ( ! Settings::get( 'append_details' ) || ! is_singular() || ! in_the_loop() || ! is_main_query() ) {
			return $content;
		}
		$post = get_post();
		if ( ! $post || ! self::is_collection( $post->post_type ) || 'tfv_testimonial' === $post->post_type ) {
			return $content;
		}
		if ( has_block( 'tfv/item-details', $post ) ) {
			return $content;
		}
		return $content . do_blocks( '<!-- wp:tfv/item-details /-->' );
	}

	/**
	 * Data for the block editor (collection list + field schemas).
	 *
	 * @return array
	 */
	public static function editor_data() {
		$out = array();
		foreach ( self::enabled() as $type => $def ) {
			$fields = array();
			foreach ( $def['fields'] as $key => $field ) {
				$fields[] = array(
					'key'   => $key,
					'type'  => $field['type'],
					'label' => $field['label'],
					'help'  => isset( $field['help'] ) ? $field['help'] : '',
					'min'   => isset( $field['min'] ) ? $field['min'] : null,
					'max'   => isset( $field['max'] ) ? $field['max'] : null,
				);
			}
			$out[ $type ] = array(
				'label'    => $def['plural'],
				'singular' => $def['singular'],
				'restBase' => str_replace( '_', '-', $type ),
				'fields'   => $fields,
			);
		}
		return $out;
	}
}
