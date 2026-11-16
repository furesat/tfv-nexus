<?php
/**
 * WordPress Abilities API + REST fallback for the existing Easy MCP AI adapter.
 *
 * @package TFV\Studio
 */

namespace TFV\Studio\Network;

defined( 'ABSPATH' ) || exit;

/**
 * Abilities operations for authorized network administrators.
 */
final class Abilities {
	const CATEGORY = 'tfv-network';

	/**
	 * Handle init for the network.
	 *
	 * @return mixed
	 */
	public static function init() {
		add_action( 'wp_abilities_api_categories_init', array( __CLASS__, 'category' ) );
		add_action( 'wp_abilities_api_init', array( __CLASS__, 'register' ) );
		add_action( 'rest_api_init', array( __CLASS__, 'rest' ) );
	}

	/**
	 * Handle category for the network.
	 *
	 * @return mixed
	 */
	public static function category() {
		if ( function_exists( 'wp_register_ability_category' ) ) {
			wp_register_ability_category(
				self::CATEGORY,
				array(
					'label'       => 'TFV Network Manager',
					'description' => 'Secure, previewed Multisite management for authorized Super Admins.',
				)
			);
		}
	}

	/**
	 * Handle str for the network.
	 *
	 * @param mixed $description Parameter for str.
	 * @return mixed
	 */
	private static function str( $description = '' ) {
		return array(
			'type'        => 'string',
			'description' => $description,
		);
	}

	/**
	 * Handle int for the network.
	 *
	 * @return mixed
	 */
	private static function int() {
		return array(
			'type'    => 'integer',
			'minimum' => 1,
		);
	}

	/**
	 * Handle input schema for the network.
	 *
	 * @param mixed $properties Parameter for input_schema.
	 * @param mixed $required Parameter for input_schema.
	 * @return mixed
	 */
	private static function input_schema( $properties = array(), $required = array() ) {
		$schema = array(
			'type'                 => 'object',
			'properties'           => $properties ? $properties : new \stdClass(),
			'additionalProperties' => false,
		);
		if ( $required ) {
			$schema['required'] = $required; }
		return $schema;
	}

	/**
	 * Handle definitions for the network.
	 *
	 * @return mixed
	 */
	public static function definitions() {
		$site  = self::int();
		$str   = self::str();
		$write = self::input_schema(
			array(
				'preview_token' => $str,
				'confirmation'  => $str,
			),
			array( 'preview_token', 'confirmation' )
		);
		return array(
			'list-sites'              => array(
				'description' => 'List network sites with pagination and per-site locale/status.',
				'cap'         => 'manage_network',
				'readonly'    => true,
				'schema'      => self::input_schema(
					array(
						'page'     => $site,
						'per_page' => $site,
					)
				),
			),
			'get-site'                => array(
				'description' => 'Read network site, theme, plugin, language and URL details.',
				'cap'         => 'manage_network',
				'readonly'    => true,
				'schema'      => self::input_schema( array( 'site_id' => $site ), array( 'site_id' ) ),
			),
			'get-locale-diagnostics'  => array(
				'description' => 'Read locale settings from one Multisite blog: stored database WPLANG, effective filtered WPLANG, request locale and option-filter activity. Read-only, network admin only.',
				'cap'         => 'manage_network',
				'readonly'    => true,
				'schema'      => self::input_schema( array( 'site_id' => $site ), array( 'site_id' ) ),
			),
			'get-network-health'      => array(
				'description' => 'Read network health, plugin activation and URL conflict inventory.',
				'cap'         => 'manage_network',
				'readonly'    => true,
				'schema'      => self::input_schema(),
			),
			'list-languages'          => array(
				'description' => 'Read supported locales and assigned network sites.',
				'cap'         => 'manage_network',
				'readonly'    => true,
				'schema'      => self::input_schema(),
			),
			'get-sync-preview'        => array(
				'description' => 'Prepare a 10-minute, actor-bound, no-write preview token, then call the matching ability with preview_token and the returned confirmation string. Payload keys per action: create-site {language, title} for a language site, or {slug (e.g. innovation-lab), title, language? (locale only, default en), admin_user_id? (existing user, default actor), public? 0|1 (default 0)} for an independent site; path /innovation-lab/ is an alternative to slug; update-site {site_id, title?, archived? 0|1, public? 0|1} (main site cannot be archived); configure-language {site_id, language}; link-translations {group, entries:[{language, site_id, post_id}]}; sync-design {source_site_id, target_site_id, overwrite?}; sync-content {source_site_id, target_site_id, post_id, overwrite?} (copies one page as a draft); migrate-content {source_site_id, target_site_id, post_id} (stages a draft, no URL change); sync-layout {source_site_id, target_site_id, kind: header|footer|navigation|global-styles, slug? (header/footer), source_post_id? (navigation), overwrite?}; publish-page {site_id, post_id} (publishes an existing draft); migrate-section {source_site_id, source_root_page_id (0 = main-site root), target_site_id, mode: draft|publish, overwrite_policy: skip|replace}; prepare-site {source_site_id, target_site_id, language, title?, activate_site?}; sync-site-layout {source_site_id, target_site_id, include?: [navigation, template-part, global-styles], overwrite?} (copies all menus, customized header/footer and Global Styles, run after migrate-section publish); manage-page {site_id, operation: create|update|publish|unpublish|trash|restore|set-front, post_id? (not for create; also a post, wp_template or wp_template_part ID for update/trash/restore), title?, slug?, content?, excerpt?, status?, parent?, menu_order?, template?} (any page on any network site); redirect-section {source_site_id, source_root_page_id, target_site_id}; configure-root-redirect {enabled}; cutover-language {language, target_site_id, source_root_page_id (0 = main-site root), source_site_id?, title?, mode? publish|draft (default publish), overwrite_policy?, sync_layout? (default true), layout_overwrite?, link_translations? (default true)} (prepare + migrate/publish + layout + translation links in one step); link-translations-auto {site_ids?}; manage-navigation {site_id, operation: create|rename|add-link|remove-link|move-link|delete, navigation_id?, title?, label?, url? or page_id?, index?, to?}; update-site-settings {site_id, settings:{blogname, blogdescription, show_on_front, page_on_front, page_for_posts, posts_per_page, blog_public, timezone_string, date_format, time_format, site_icon}}; upload-media {site_id, url or data (base64, max 10 MiB) + filename, title?, alt?}; update-global-styles {site_id, css? (replaces the Styles panel custom CSS), palette_add? [{slug, name, color}], expected_css_hash? (from get-global-styles)}; fix-media {site_id, post_ids? (default: all pages, posts, templates, parts, patterns), alts? {"<attachment ID or file name>": "alt text"}, import? (default true: copy images that live on another network site, e.g. a logo on the main site)} (links URL-only images to the media library by ID and fills empty alt text; the preview lists every image it will touch); apply-block-style {site_id, class (existing CSS class, e.g. "cct-section"), style? (block style slug from tfv-studio/save-block-style), block? (only this block type), remove_class? (default false), post_ids?; or map: [{class, style, block?, remove_class?}, …] for several at once} (adds is-style-<style> to every block with the class, optionally drops the class); sync-block-styles {source_site_id, target_site_id, names?} (copies block styles to another site); manage-page also accepts meta {SEO/tfv keys} and featured_image. rollback-operation {backup_id}. Start with get-cutover-status to see the next step per language. Use list-sites for site IDs and list-drafts for draft page IDs.',
				'cap'         => 'manage_network',
				'readonly'    => true,
				'schema'      => self::input_schema(
					array(
						'action'  => array(
							'type' => 'string',
							'enum' => array( 'create-site', 'update-site', 'configure-language', 'link-translations', 'sync-design', 'sync-content', 'migrate-content', 'sync-layout', 'publish-page', 'rollback-operation', 'migrate-section', 'prepare-site', 'redirect-section', 'configure-root-redirect', 'sync-site-layout', 'manage-page', 'create-synced-pattern', 'cutover-language', 'link-translations-auto', 'manage-navigation', 'update-site-settings', 'upload-media', 'update-global-styles', 'fix-media', 'apply-block-style', 'sync-block-styles' ),
						),
						'payload' => array(
							'type'                 => 'object',
							'additionalProperties' => true,
						),
					),
					array( 'action', 'payload' )
				),
			),
			'verify-site'             => array(
				'description' => 'Read-only HTTP checks of migrated URLs, or a bounded five-page published-site batch when no migration manifest exists. page selects the batch; output includes scope, pagination, batch_ready and errors.',
				'cap'         => 'manage_network',
				'readonly'    => true,
				'schema'      => self::input_schema(
					array(
						'site_id' => $site,
						'page'    => array(
							'type'    => 'integer',
							'minimum' => 1,
						),
					),
					array( 'site_id' )
				),
			),
			'list-pages'              => array(
				'description' => 'Read-only list of pages on any Multisite blog, with status, parent, front-page flag and link. status: publish, draft, pending, private, future, trash or any (default any, which excludes trash).',
				'cap'         => 'manage_network',
				'readonly'    => true,
				'schema'      => self::input_schema(
					array(
						'site_id'  => $site,
						'status'   => array(
							'type' => 'string',
							'enum' => array( 'publish', 'draft', 'pending', 'private', 'future', 'trash', 'any' ),
						),
						'page'     => $site,
						'per_page' => $site,
					),
					array( 'site_id' )
				),
			),
			'list-drafts'             => array(
				'description' => 'List draft pages on a selected Multisite blog for review before publishing.',
				'cap'         => 'manage_network',
				'readonly'    => true,
				'schema'      => self::input_schema(
					array(
						'site_id'  => $site,
						'page'     => $site,
						'per_page' => $site,
					),
					array( 'site_id' )
				),
			),
			'list-synced-patterns'    => array(
				'description' => 'Read the native Gutenberg synced-pattern inventory of one authorized Multisite blog, without revealing content.',
				'cap'         => 'manage_network',
				'readonly'    => true,
				'schema'      => self::input_schema( array( 'site_id' => $site ), array( 'site_id' ) ),
			),
			'get-layout-inventory'    => array(
				'description' => 'Read-only inventory of header/footer template parts, navigation menus and Global Styles for an existing blog.',
				'cap'         => 'manage_network',
				'readonly'    => true,
				'schema'      => self::input_schema( array( 'site_id' => $site ), array( 'site_id' ) ),
			),
			'get-page'                => array(
				'description' => 'Read one page, post, template (wp_template) or template part (wp_template_part) on any network site: title, slug, status, parent, template, block content, block outline, featured image, SEO meta, link and translation group. Pages over 60 KB return the outline only; then read one block with block ("2" or "2.1") or page through with offset/length.',
				'cap'         => 'manage_network',
				'readonly'    => true,
				'schema'      => self::input_schema(
					array(
						'site_id' => $site,
						'post_id' => $site,
						'block'   => $str,
						'offset'  => array( 'type' => 'integer' ),
						'length'  => $site,
					),
					array( 'site_id', 'post_id' )
				),
			),
			'list-navigation'         => array(
				'description' => 'Read the menus (wp_navigation) of any network site with their top-level links and indexes, for manage-navigation.',
				'cap'         => 'manage_network',
				'readonly'    => true,
				'schema'      => self::input_schema( array( 'site_id' => $site ), array( 'site_id' ) ),
			),
			'get-global-styles'       => array(
				'description' => 'Read the Global Styles (Site Editor Styles panel) of any network site: settings (palette, fonts, layout), styles, custom CSS with its length, number of !important and a hash for update-global-styles.',
				'cap'         => 'manage_network',
				'readonly'    => true,
				'schema'      => self::input_schema(
					array(
						'site_id'     => $site,
						'include_css' => array( 'type' => 'boolean' ),
					),
					array( 'site_id' )
				),
			),
			'get-cutover-status'      => array(
				'description' => 'One report of the language network: per DE/EN/FR/HR site whether it is prepared, migrated, published, has layout and translation links, is public, plus the exact next ability to call. Start here.',
				'cap'         => 'manage_network',
				'readonly'    => true,
				'schema'      => self::input_schema(),
			),
			'get-audit-log'           => array(
				'description' => 'Read network changes and their actors, never secrets.',
				'cap'         => 'manage_network',
				'readonly'    => true,
				'schema'      => self::input_schema( array( 'limit' => $site ) ),
			),
			'create-site'             => array(
				'description' => 'Create a language or independent site with an existing site administrator after explicit matching preview. Independent sites never join language mappings. No existing sites are modified.',
				'cap'         => 'manage_sites',
				'schema'      => $write,
			),
			'update-site'             => array(
				'description' => 'Update safe network site metadata, never domain/path in v1.',
				'cap'         => 'manage_network_options',
				'schema'      => $write,
			),
			'configure-language'      => array(
				'description' => 'Assign site language and WordPress locale after confirmation.',
				'cap'         => 'manage_network_options',
				'schema'      => $write,
			),
			'link-translations'       => array(
				'description' => 'Save verified translated-page mappings after confirmation.',
				'cap'         => 'manage_network_options',
				'schema'      => $write,
			),
			'sync-design'             => array(
				'description' => 'Copy TFV design settings one way, with customization protection and rollback.',
				'cap'         => 'manage_network_options',
				'schema'      => $write,
			),
			'sync-layout'             => array(
				'description' => 'Copy a confirmed header/footer, navigation or Global Styles resource across same-theme sites with ID remapping and rollback.',
				'cap'         => 'manage_network_options',
				'schema'      => $write,
			),
			'sync-content'            => array(
				'description' => 'Copy a page and images to an unpublished draft on another site.',
				'cap'         => 'manage_network_options',
				'schema'      => $write,
			),
			'migrate-content'         => array(
				'description' => 'Stage a page as a draft only. Never performs a live URL migration.',
				'cap'         => 'manage_network_options',
				'schema'      => $write,
			),
			'publish-page'            => array(
				'description' => 'Publish one existing reviewed draft page on a selected site with explicit preview, confirmation, backup and conflict-aware rollback.',
				'cap'         => 'manage_network_options',
				'schema'      => $write,
			),
			'migrate-section'         => array(
				'description' => 'Copy an entire translated page tree to a language site with media and link remapping and rollback. mode draft stages it; mode publish also publishes it once nothing is unresolved.',
				'cap'         => 'manage_network_options',
				'schema'      => $write,
			),
			'prepare-site'            => array(
				'description' => 'Copy locale, theme mods and TFV design options; keep exposure gated until verified.',
				'cap'         => 'manage_network_options',
				'schema'      => $write,
			),
			'sync-site-layout'        => array(
				'description' => 'Copy all menus, customized header/footer template parts and Global Styles from one site to another in one confirmed step, with links remapped to the target pages and per-resource rollback.',
				'cap'         => 'manage_network_options',
				'schema'      => $write,
			),
			'create-synced-pattern'   => array(
				'description' => 'Create a native WordPress synced pattern from one matching top-level core/group in a selected site page. Preview+confirm, rollback, no page changes. Payload: site_id, source_post_id, title, slug, group_class.',
				'cap'         => 'manage_network_options',
				'schema'      => $write,
			),
			'manage-page'             => array(
				'description' => 'Create, edit, publish, unpublish, trash or restore any page on any network site, or make it the front page, with a reversible backup. Posts, templates (wp_template) and template parts (wp_template_part) take post_id too: posts support update/publish/unpublish/trash/restore, templates and parts update (title, content)/trash/restore.',
				'cap'         => 'manage_network_options',
				'schema'      => $write,
			),
			'cutover-language'        => array(
				'description' => 'Run a whole language cutover in one confirmed step: prepare the language site, copy and publish the section, copy menus/header/footer/Global Styles and link translations. Stops at the first failure and reports the next step; one rollback undoes everything.',
				'cap'         => 'manage_network_options',
				'schema'      => $write,
			),
			'link-translations-auto'  => array(
				'description' => 'Create translation groups automatically from migration manifests, so the language switcher and hreflang work without page-by-page mapping.',
				'cap'         => 'manage_network_options',
				'schema'      => $write,
			),
			'manage-navigation'       => array(
				'description' => 'Create, rename or delete a menu on any network site, or add, remove and reorder its top-level links.',
				'cap'         => 'manage_network_options',
				'schema'      => $write,
			),
			'update-site-settings'    => array(
				'description' => 'Change site title, tagline, front/posts page, posts per page, search visibility, timezone, date/time format or site icon on any network site.',
				'cap'         => 'manage_network_options',
				'schema'      => $write,
			),
			'update-global-styles'    => array(
				'description' => 'Replace the custom CSS and/or add palette colors in the Global Styles of any network site, with a WordPress revision and a rollback backup. Pass expected_css_hash from get-global-styles to refuse when the CSS changed meanwhile.',
				'cap'         => 'manage_network_options',
				'schema'      => $write,
			),
			'fix-media'               => array(
				'description' => 'Make images replaceable and accessible on any network site: link images that are only referenced by URL to the site media library (copying files that live on another network site), and fill empty alt text from an alts map {"<attachment ID or file name>": "alt"} or the attachment alt. The preview lists each image; rollback restores the content and removes copies.',
				'cap'         => 'manage_network_options',
				'schema'      => $write,
			),
			'apply-block-style'       => array(
				'description' => 'Convert blocks that are styled by a custom CSS class to native settings on any network site, so the customer edits the look in the editor. Per rule (or map: [rules]) give class and block (optional filter) and any of: style (block style is-style-<style>, create it first with tfv-studio/save-block-style), remove_class, add_class (e.g. is-style-tfv-mobile-button), attributes (settings merged into blocks rendered on the server, e.g. core/navigation {"overlayBackgroundColor":"navy"}) or remove_block (delete leftover blocks such as old language links). Preview lists the posts; rollback restores the content.',
				'cap'         => 'manage_network_options',
				'schema'      => $write,
			),
			'sync-block-styles'       => array(
				'description' => 'Copy block styles (all, or names) from one network site to another, e.g. after designing them on one language site. Same names are replaced. Rollback restores the previous styles.',
				'cap'         => 'manage_network_options',
				'schema'      => $write,
			),
			'upload-media'            => array(
				'description' => 'Upload an image, PDF or other allowed file to the media library of any network site from a URL or base64 data.',
				'cap'         => 'manage_network_options',
				'schema'      => $write,
			),
			'redirect-section'        => array(
				'description' => 'Stage old 301 paths only when all destination URLs return 200.',
				'cap'         => 'manage_network_options',
				'schema'      => $write,
			),
			'configure-root-redirect' => array(
				'description' => 'Toggle root-only 302 language negotiation after preview and verification.',
				'cap'         => 'manage_network_options',
				'schema'      => $write,
			),
			'rollback-operation'      => array(
				'description' => 'Restore an available operation backup after preview and confirmation.',
				'cap'         => 'manage_network_options',
				'schema'      => $write,
			),
		);
	}

	/**
	 * Handle register for the network.
	 *
	 * @return mixed
	 */
	public static function register() {
		if ( ! function_exists( 'wp_register_ability' ) ) {
			return; }
		foreach ( self::definitions() as $name => $definition ) {
			wp_register_ability(
				self::CATEGORY . '/' . $name,
				array(
					'label'               => ucwords( str_replace( '-', ' ', $name ) ),
					'description'         => $definition['description'],
					'category'            => self::CATEGORY,
					'input_schema'        => $definition['schema'],
					'output_schema'       => array(
						'type'                 => 'object',
						'additionalProperties' => true,
					),
					'execute_callback'    => static function ( $input = array() ) use ( $name ) {
						return Abilities::run( $name, $input ); },
					'permission_callback' => static function () use ( $name ) {
						return Abilities::can( $name ); },
					'meta'                => array(
						'show_in_rest' => true,
						'annotations'  => array(
							'readonly'    => ! empty( $definition['readonly'] ),
							'destructive' => empty( $definition['readonly'] ),
							'idempotent'  => ! empty( $definition['readonly'] ),
						),
						'mcp'          => array(
							'public' => true,
							'type'   => 'tool',
						),
					),
				)
			);
		}
	}

	/**
	 * Handle rest for the network.
	 *
	 * @return mixed
	 */
	public static function rest() {
		register_rest_route(
			'tfv-network/v1',
			'/run/(?P<name>[a-z0-9-]+)',
			array(
				'methods'             => 'POST',
				'permission_callback' => static function ( $request ) {
					return Abilities::can( $request['name'] ); },
				'callback'            => static function ( $request ) {
					$input = $request->get_json_params();
					return rest_ensure_response( Abilities::run( $request['name'], is_array( $input ) ? $input : array() ) );
				},
			)
		);
	}

	/**
	 * Handle can for the network.
	 *
	 * @param mixed $name Parameter for can.
	 * @return mixed
	 */
	public static function can( $name ) {
		$defs = self::definitions();
		return isset( $defs[ $name ] ) && Core::permitted( $defs[ $name ]['cap'] );
	}

	/**
	 * Handle run for the network.
	 *
	 * @param mixed $name Parameter for run.
	 * @param mixed $input Parameter for run.
	 * @return mixed
	 */
	public static function run( $name, $input = array() ) {
		$definitions = self::definitions();
		if ( ! isset( $definitions[ $name ] ) ) {
			return new \WP_Error( 'tfv_nm_unknown_ability', 'Unknown network ability.', array( 'status' => 404 ) );
		}
		if ( ! self::can( $name ) ) {
			return Core::guard( $definitions[ $name ]['cap'] );
		}
		if ( ! is_array( $input ) ) {
			$input = array(); }
		// REST clients often wrap the arguments in "input" or flatten the preview payload.
		if ( isset( $input['input'] ) && is_array( $input['input'] ) && 1 === count( $input ) ) {
			$input = $input['input'];
		}
		if ( 'get-sync-preview' === $name && isset( $input['action'] ) && ! isset( $input['payload'] ) ) {
			$payload = $input;
			unset( $payload['action'] );
			$input = array(
				'action'  => $input['action'],
				'payload' => $payload,
			);
		}
		if ( isset( $input['token'] ) && ! isset( $input['preview_token'] ) ) {
			$input['preview_token'] = $input['token'];
			unset( $input['token'] );
		}
		if ( isset( $input['confirm'] ) && ! isset( $input['confirmation'] ) ) {
			$input['confirmation'] = $input['confirm'];
			unset( $input['confirm'] );
		}
		$valid = rest_validate_value_from_schema( $input, $definitions[ $name ]['schema'], 'input' );
		if ( is_wp_error( $valid ) ) {
			return new \WP_Error( 'tfv_nm_invalid_input', $valid->get_error_message(), array( 'status' => 400 ) );
		}
		switch ( $name ) {
			case 'list-sites':
				return Core::list_sites( isset( $input['page'] ) ? $input['page'] : 1, isset( $input['per_page'] ) ? $input['per_page'] : 25 );
			case 'get-site':
				return Core::site_info( $input['site_id'] );
			case 'get-locale-diagnostics':
				return Core::locale_diagnostics( (int) $input['site_id'] );
			case 'get-network-health':
				return Core::health();
			case 'list-languages':
				return array(
					'languages'      => Core::LOCALES,
					'assigned_sites' => Links::roots(),
				);
			case 'list-synced-patterns':
				return Pattern_Sync::inventory( (int) $input['site_id'] );
			case 'get-layout-inventory':
				return Layout_Sync::inventory( $input['site_id'] );
			case 'list-pages':
				return Publication::list_pages(
					$input['site_id'],
					isset( $input['status'] ) ? $input['status'] : 'any',
					isset( $input['page'] ) ? $input['page'] : 1,
					isset( $input['per_page'] ) ? $input['per_page'] : 25
				);
			case 'list-drafts':
				return Publication::list_drafts(
					$input['site_id'],
					isset( $input['page'] ) ? $input['page'] : 1,
					isset( $input['per_page'] ) ? $input['per_page'] : 25
				);
			case 'verify-site':
				return Section_Verification::run( $input['site_id'], true, isset( $input['page'] ) ? (int) $input['page'] : 1 );
			case 'get-sync-preview':
				$preview = Operations::preview( $input );
				return is_wp_error( $preview ) ? Assistant::hint( $preview ) : $preview;
			case 'get-page':
				return Assistant::get_page( (int) $input['site_id'], (int) $input['post_id'], $input );
			case 'list-navigation':
				return Assistant::list_navigation( (int) $input['site_id'] );
			case 'get-cutover-status':
				return Assistant::status();
			case 'get-global-styles':
				return Global_Styles::read( (int) $input['site_id'], ! isset( $input['include_css'] ) || ! empty( $input['include_css'] ) );
			case 'get-audit-log':
				return array( 'entries' => Core::logs( isset( $input['limit'] ) ? $input['limit'] : 50 ) );
			default:
				$result = Operations::execute( $input, $name );
				return is_wp_error( $result ) ? Assistant::hint( $result ) : $result;
		}
	}
}
