<?php
/**
 * Component library: definitions of the advanced blocks added in 0.3.
 *
 * @package TFV\Studio
 */

namespace TFV\Studio;

defined( 'ABSPATH' ) || exit;

/**
 * Every block is declared once here (attributes, supports, editor controls)
 * and rendered by a method of Components. The editor script receives the
 * definitions and builds the sidebar from the `controls` schema, so a new
 * component needs one definition, one render method and (optionally) a
 * canvas component – nothing else.
 */
final class Library {

	/**
	 * Registers hooks.
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'register' ), 10 );
	}

	/**
	 * String attribute.
	 *
	 * @param string $fallback Default.
	 * @param bool   $content  Whether it is customer content.
	 * @return array
	 */
	private static function s( $fallback = '', $content = false ) {
		return $content ? array(
			'type'    => 'string',
			'default' => $fallback,
			'role'    => 'content',
		) : array(
			'type'    => 'string',
			'default' => $fallback,
		);
	}

	/**
	 * Number attribute.
	 *
	 * @param float $fallback Default.
	 * @return array
	 */
	private static function n( $fallback = 0 ) {
		return array(
			'type'    => 'number',
			'default' => $fallback,
		);
	}

	/**
	 * Boolean attribute.
	 *
	 * @param bool $fallback Default.
	 * @return array
	 */
	private static function b( $fallback = false ) {
		return array(
			'type'    => 'boolean',
			'default' => $fallback,
		);
	}

	/**
	 * Array attribute.
	 *
	 * @param string $items Item type.
	 * @return array
	 */
	private static function a( $items = 'object' ) {
		return array(
			'type'    => 'array',
			'default' => array(),
			'items'   => array( 'type' => $items ),
			'role'    => 'content',
		);
	}

	/**
	 * Editor field.
	 *
	 * @param string $key   Attribute key.
	 * @param string $type  Field type.
	 * @param string $label Label.
	 * @param array  $extra Extra settings.
	 * @return array
	 */
	private static function f( $key, $type, $label, $extra = array() ) {
		return array_merge(
			array(
				'key'   => $key,
				'type'  => $type,
				'label' => $label,
			),
			$extra
		);
	}

	/**
	 * Options helper for select fields.
	 *
	 * @param array $map Value => label.
	 * @return array
	 */
	private static function opts( $map ) {
		$out = array();
		foreach ( $map as $value => $label ) {
			$out[] = array(
				'value' => (string) $value,
				'label' => $label,
			);
		}
		return array( 'options' => $out );
	}

	/**
	 * Responsive column attributes.
	 *
	 * @param int $desktop Desktop columns.
	 * @return array
	 */
	private static function column_attributes( $desktop = 3 ) {
		return array(
			'columns'       => self::n( $desktop ),
			'columnsTablet' => self::n( min( 2, $desktop ) ),
			'columnsMobile' => self::n( 1 ),
			'gap'           => self::n( 28 ),
		);
	}

	/**
	 * Responsive column fields.
	 *
	 * @return array
	 */
	private static function column_fields() {
		return array(
			self::f(
				'columns',
				'range',
				__( 'Columns (desktop)', 'tfv-dynamic-studio' ),
				array(
					'min' => 1,
					'max' => 6,
				)
			),
			self::f(
				'columnsTablet',
				'range',
				__( 'Columns (tablet)', 'tfv-dynamic-studio' ),
				array(
					'min' => 1,
					'max' => 4,
				)
			),
			self::f(
				'columnsMobile',
				'range',
				__( 'Columns (mobile)', 'tfv-dynamic-studio' ),
				array(
					'min' => 1,
					'max' => 3,
				)
			),
			self::f(
				'gap',
				'range',
				__( 'Gap (px)', 'tfv-dynamic-studio' ),
				array(
					'min' => 0,
					'max' => 80,
				)
			),
		);
	}

	/**
	 * All component definitions.
	 *
	 * @return array
	 */
	public static function definitions() {
		static $defs = null;
		if ( null !== $defs && did_action( 'init' ) ) {
			return $defs;
		}
		$variants = self::opts(
			array(
				'primary'   => __( 'Primary', 'tfv-dynamic-studio' ),
				'secondary' => __( 'Outline', 'tfv-dynamic-studio' ),
				'ghost'     => __( 'Glass', 'tfv-dynamic-studio' ),
				'link'      => __( 'Text link', 'tfv-dynamic-studio' ),
			)
		);
		$tags     = self::opts(
			array(
				'h2' => 'H2',
				'h3' => 'H3',
				'h4' => 'H4',
				'p'  => __( 'Paragraph', 'tfv-dynamic-studio' ),
			)
		);
		$slider   = array(
			self::f( 'showArrows', 'toggle', __( 'Show arrows', 'tfv-dynamic-studio' ) ),
			self::f( 'showDots', 'toggle', __( 'Show position indicator', 'tfv-dynamic-studio' ) ),
			self::f( 'autoplay', 'toggle', __( 'Autoplay', 'tfv-dynamic-studio' ) ),
			self::f(
				'autoplayDelay',
				'range',
				__( 'Autoplay interval (ms)', 'tfv-dynamic-studio' ),
				array(
					'min'  => 2000,
					'max'  => 20000,
					'step' => 500,
				)
			),
		);
		$wide     = array(
			'align'   => array( 'wide', 'full' ),
			'anchor'  => true,
			'html'    => false,
			'color'   => array(
				'background' => true,
				'text'       => true,
			),
			'spacing' => array(
				'margin'  => array( 'top', 'bottom' ),
				'padding' => true,
			),
		);
		$plain    = array(
			'anchor' => true,
			'html'   => false,
		);
		$child    = array(
			'html'     => false,
			'reusable' => false,
		);

		$defs = array(
			/* ---------------------------------------------------------- Accordion */
			'tfv/accordion'      => array(
				'title'            => __( 'Accordion / FAQ', 'tfv-dynamic-studio' ),
				'description'      => __( 'Expandable questions and answers. Works without JavaScript and can output FAQ structured data.', 'tfv-dynamic-studio' ),
				'icon'             => 'list-view',
				'keywords'         => array( 'faq', 'accordion', 'toggle', 'questions' ),
				'supports'         => $wide,
				'allowed_blocks'   => array( 'tfv/accordion-item' ),
				'provides_context' => array(
					'tfv/accordion/titleTag' => 'titleTag',
				),
				'attributes'       => array(
					'exclusive' => self::b( false ),
					'faqSchema' => self::b( false ),
					'variant'   => self::s( 'lines' ),
					'titleTag'  => self::s( 'h3' ),
				),
				'mode'             => 'inner',
				'template'         => array( array( 'tfv/accordion-item' ), array( 'tfv/accordion-item' ), array( 'tfv/accordion-item' ) ),
				'controls'         => array(
					array(
						'title'  => __( 'Accordion', 'tfv-dynamic-studio' ),
						'fields' => array(
							self::f(
								'variant',
								'select',
								__( 'Style', 'tfv-dynamic-studio' ),
								self::opts(
									array(
										'lines' => __( 'Lines', 'tfv-dynamic-studio' ),
										'cards' => __( 'Cards', 'tfv-dynamic-studio' ),
									)
								)
							),
							self::f( 'exclusive', 'toggle', __( 'Only one item open at a time', 'tfv-dynamic-studio' ) ),
							self::f( 'faqSchema', 'toggle', __( 'Output FAQ structured data for search engines', 'tfv-dynamic-studio' ) ),
							self::f( 'titleTag', 'select', __( 'Question heading level', 'tfv-dynamic-studio' ), $tags ),
						),
					),
				),
			),
			'tfv/accordion-item' => array(
				'title'        => __( 'Accordion Item', 'tfv-dynamic-studio' ),
				'description'  => __( 'One question with its answer.', 'tfv-dynamic-studio' ),
				'icon'         => 'editor-help',
				'parent'       => array( 'tfv/accordion' ),
				'supports'     => $child,
				'uses_context' => array( 'tfv/accordion/titleTag' ),
				'attributes'   => array(
					'title' => self::s( '', true ),
					'open'  => self::b( false ),
				),
				'mode'         => 'pane',
				'titleAttr'    => 'title',
				'titleHint'    => __( 'Question…', 'tfv-dynamic-studio' ),
				'controls'     => array(
					array(
						'title'  => __( 'Item', 'tfv-dynamic-studio' ),
						'fields' => array( self::f( 'open', 'toggle', __( 'Open by default', 'tfv-dynamic-studio' ) ) ),
					),
				),
			),

			/* -------------------------------------------------------- Configurator */
			'tfv/configurator'   => array(
				'title'          => __( 'Configurator', 'tfv-dynamic-studio' ),
				'description'    => __( 'Product configurator: large image with thumbnails, steps with options (colours, wheels, interior, packages), rules for options that do not go together, summary, undo, reset and a shareable link. All data is edited here in the editor.', 'tfv-dynamic-studio' ),
				'icon'           => 'car',
				'keywords'       => array( 'configurator', 'konfigurator', 'options', 'car', 'product' ),
				'supports'       => $wide,
				'allowed_blocks' => array( 'tfv/config-step', 'tfv/config-photo' ),
				'attributes'     => array(
					'model'               => self::s( '', true ),
					'baseImages'          => self::a(),
					'showPrices'          => self::b( false ),
					'basePrice'           => self::n( 0 ),
					'currency'            => self::s( 'EUR' ),
					'priceNote'           => self::s( '', true ),
					'summaryTitle'        => self::s( '', true ),
					'stickyTop'           => self::n( 24 ),
					'imageFit'            => self::s( 'cover' ),
					'selectionStyle'      => self::s( 'classic' ),
					'imageRatio'          => self::s( '16/9' ),
					'mobileImageRatio'    => self::s( '16/8' ),
					'undoText'            => self::s( '', true ),
					'resetText'           => self::s( '', true ),
					'shareText'           => self::s( '', true ),
					'copiedText'          => self::s( '', true ),
					'totalText'           => self::s( '', true ),
					'noImageText'         => self::s( '', true ),
					'noPhotoText'         => self::s( '', true ),
					'prevImageText'       => self::s( '', true ),
					'nextImageText'       => self::s( '', true ),
					'photoCountText'      => self::s( '', true ),
					'retryImageText'      => self::s( '', true ),
					'imageLoadFailedText' => self::s( '', true ),
					/* translators: placeholders are shown to the editor literally, as a hint. */
					'excludedText'        => self::s( '', true ),
					/* translators: placeholders are shown to the editor literally, as a hint. */
					'addedText'           => self::s( '', true ),
					/* translators: placeholders are shown to the editor literally, as a hint. */
					'removedText'         => self::s( '', true ),
					'noneText'            => self::s( '', true ),
					'align'               => self::s( 'wide' ),
				),
				'mode'           => 'inner',
				'template'       => array(
					array(
						'tfv/config-step',
						array(
							'title'       => 'Exterior colour',
							'imageSource' => true,
						),
						array(
							array(
								'tfv/config-option',
								array(
									'label'     => 'Black',
									'code'      => 'black',
									'color'     => '#111111',
									'isDefault' => true,
								),
							),
							array(
								'tfv/config-option',
								array(
									'label' => 'White',
									'code'  => 'white',
									'color' => '#f2f2f2',
								),
							),
						),
					),
					array(
						'tfv/config-step',
						array( 'title' => 'Wheels' ),
						array(
							array(
								'tfv/config-option',
								array(
									'label'     => '19-inch',
									'code'      => 'w19',
									'isDefault' => true,
								),
							),
							array(
								'tfv/config-option',
								array(
									'label' => '20-inch',
									'code'  => 'w20',
								),
							),
						),
					),
				),
				'controls'       => array(
					array(
						'title'  => __( 'Configurator', 'tfv-dynamic-studio' ),
						'fields' => array(
							self::f( 'model', 'text', __( 'Model name', 'tfv-dynamic-studio' ) ),
							self::f( 'baseImages', 'gallery', __( 'Standard images (shown when the selection has no picture of its own)', 'tfv-dynamic-studio' ) ),
							self::f( 'summaryTitle', 'text', __( 'Summary heading', 'tfv-dynamic-studio' ) ),
							self::f(
								'selectionStyle',
								'select',
								__( 'Selection appearance', 'tfv-dynamic-studio' ),
								self::opts(
									array(
										'classic' => __( 'Classic outlined options', 'tfv-dynamic-studio' ),
										'soft'    => __( 'Soft selections with round markers', 'tfv-dynamic-studio' ),
									)
								)
							),
							self::f(
								'imageFit',
								'select',
								__( 'Vehicle picture framing', 'tfv-dynamic-studio' ),
								self::opts(
									array(
										'cover'   => __( 'Fill frame (crop if needed)', 'tfv-dynamic-studio' ),
										'contain' => __( 'Show the entire car (no crop)', 'tfv-dynamic-studio' ),
									)
								)
							),
							self::f(
								'imageRatio',
								'select',
								__( 'Desktop photo proportions', 'tfv-dynamic-studio' ),
								self::opts(
									array(
										'16/9' => '16:9',
										'3/2'  => '3:2',
										'4/3'  => '4:3',
									)
								)
							),
							self::f(
								'mobileImageRatio',
								'select',
								__( 'Mobile photo proportions', 'tfv-dynamic-studio' ),
								self::opts(
									array(
										'16/8' => '2:1',
										'16/9' => '16:9',
										'4/3'  => '4:3',
									)
								)
							),
							self::f(
								'stickyTop',
								'range',
								__( 'Distance from the top while scrolling (px, e.g. height of a fixed header)', 'tfv-dynamic-studio' ),
								array(
									'min' => 0,
									'max' => 200,
								)
							),
						),
					),
					array(
						'title'  => __( 'Prices', 'tfv-dynamic-studio' ),
						'fields' => array(
							self::f( 'showPrices', 'toggle', __( 'Show prices', 'tfv-dynamic-studio' ) ),
							self::f( 'basePrice', 'number', __( 'Base price', 'tfv-dynamic-studio' ) ),
							self::f( 'currency', 'text', __( 'Currency (ISO code, e.g. EUR)', 'tfv-dynamic-studio' ) ),
							self::f( 'priceNote', 'text', __( 'Note under the price (e.g. “Price simulation, no offer”)', 'tfv-dynamic-studio' ) ),
						),
					),
					array(
						'title'  => __( 'Texts (empty = default)', 'tfv-dynamic-studio' ),
						'fields' => array(
							self::f( 'undoText', 'text', __( 'Undo button', 'tfv-dynamic-studio' ) ),
							self::f( 'resetText', 'text', __( 'Start again button', 'tfv-dynamic-studio' ) ),
							self::f( 'shareText', 'text', __( 'Copy link button', 'tfv-dynamic-studio' ) ),
							self::f( 'copiedText', 'text', __( 'Message after copying the link', 'tfv-dynamic-studio' ) ),
							self::f( 'totalText', 'text', __( 'Price label', 'tfv-dynamic-studio' ) ),
							self::f( 'noImageText', 'text', __( 'Notice when there is no matching picture', 'tfv-dynamic-studio' ) ),
							self::f( 'noPhotoText', 'text', __( 'Notice when no preview photo exists at all', 'tfv-dynamic-studio' ) ),
							self::f( 'prevImageText', 'text', __( 'Previous photo button (screen reader)', 'tfv-dynamic-studio' ) ),
							self::f( 'nextImageText', 'text', __( 'Next photo button (screen reader)', 'tfv-dynamic-studio' ) ),
							/* translators: placeholders are shown literally: %1$d is the current photo number, %2$d the number of photos. */
							self::f( 'photoCountText', 'text', __( 'Photo counter (%1$d = current, %2$d = total)', 'tfv-dynamic-studio' ) ),
							self::f( 'retryImageText', 'text', __( 'Photo retry button (after a load failure)', 'tfv-dynamic-studio' ) ),
							self::f( 'imageLoadFailedText', 'text', __( 'Message when all vehicle photos fail to load', 'tfv-dynamic-studio' ) ),
							/* translators: placeholders are shown to the editor literally, as a hint. */
							self::f( 'excludedText', 'text', __( 'Clash note (%s = options)', 'tfv-dynamic-studio' ) ),
							/* translators: placeholders are shown to the editor literally, as a hint. */
							self::f( 'addedText', 'text', __( 'Message when options are added (%s = options)', 'tfv-dynamic-studio' ) ),
							/* translators: placeholders are shown to the editor literally, as a hint. */
							self::f( 'removedText', 'text', __( 'Message when options are removed (%1$s = option, %2$s = removed options)', 'tfv-dynamic-studio' ) ),
							self::f( 'noneText', 'text', __( 'Text when nothing is chosen', 'tfv-dynamic-studio' ) ),
						),
					),
				),
			),
			'tfv/config-step'    => array(
				'title'          => __( 'Configurator step', 'tfv-dynamic-studio' ),
				'description'    => __( 'One choice in the configurator, e.g. exterior colour. Contains the options.', 'tfv-dynamic-studio' ),
				'icon'           => 'list-view',
				'parent'         => array( 'tfv/configurator' ),
				'supports'       => $child,
				'allowed_blocks' => array( 'tfv/config-option' ),
				'attributes'     => array(
					'title'       => self::s( '', true ),
					'display'     => self::s( 'tiles' ),
					'multiple'    => self::b( false ),
					'imageSource' => self::b( false ),
				),
				'mode'           => 'pane',
				'titleAttr'      => 'title',
				'titleHint'      => __( 'Step title, e.g. Exterior colour…', 'tfv-dynamic-studio' ),
				'template'       => array( array( 'tfv/config-option' ), array( 'tfv/config-option' ) ),
				'controls'       => array(
					array(
						'title'  => __( 'Step', 'tfv-dynamic-studio' ),
						'fields' => array(
							self::f(
								'display',
								'select',
								__( 'Show options as', 'tfv-dynamic-studio' ),
								self::opts(
									array(
										'swatches' => __( 'Colour swatches', 'tfv-dynamic-studio' ),
										'tiles'    => __( 'Tiles with image', 'tfv-dynamic-studio' ),
										'list'     => __( 'List', 'tfv-dynamic-studio' ),
									)
								)
							),
							self::f( 'multiple', 'toggle', __( 'Several options can be chosen (packages, extras)', 'tfv-dynamic-studio' ) ),
							self::f( 'imageSource', 'toggle', __( 'The chosen option changes the large image', 'tfv-dynamic-studio' ) ),
						),
					),
				),
			),
			'tfv/config-option'  => array(
				'title'       => __( 'Configurator option', 'tfv-dynamic-studio' ),
				'description' => __( 'One option of a step: name, code, colour, images, price and rules.', 'tfv-dynamic-studio' ),
				'icon'        => 'yes-alt',
				'parent'      => array( 'tfv/config-step' ),
				'supports'    => $child,
				'attributes'  => array(
					'label'       => self::s( '', true ),
					'description' => self::s( '', true ),
					'code'        => self::s( '' ),
					'color'       => self::s( '' ),
					'imageId'     => self::n( 0 ),
					'imageUrl'    => self::s( '' ),
					'images'      => self::a(),
					'price'       => self::n( 0 ),
					'isDefault'   => self::b( false ),
					'excludes'    => self::a( 'string' ),
					'requires'    => self::a( 'string' ),
				),
				'mode'        => 'custom',
				'controls'    => array(
					array(
						'title'  => __( 'Option', 'tfv-dynamic-studio' ),
						'fields' => array(
							self::f( 'code', 'text', __( 'Code (short, unique, e.g. gt-silver; used in the share link and in rules)', 'tfv-dynamic-studio' ) ),
							self::f( 'isDefault', 'toggle', __( 'Chosen at the start', 'tfv-dynamic-studio' ) ),
							self::f( 'color', 'text', __( 'Swatch colour (e.g. #c0c0c0), for colour swatches', 'tfv-dynamic-studio' ) ),
							self::f( 'imageId', 'image', __( 'Small picture (wheel, interior, package)', 'tfv-dynamic-studio' ), array( 'urlKey' => 'imageUrl' ) ),
							self::f( 'images', 'gallery', __( 'Large images for this option (vehicle views)', 'tfv-dynamic-studio' ) ),
							self::f( 'price', 'number', __( 'Extra price (only shown when prices are on)', 'tfv-dynamic-studio' ) ),
						),
					),
					array(
						'title'  => __( 'Rules', 'tfv-dynamic-studio' ),
						'fields' => array(
							self::f( 'excludes', 'lines', __( 'Cannot be combined with (codes)', 'tfv-dynamic-studio' ) ),
							self::f( 'requires', 'lines', __( 'Also selects (codes)', 'tfv-dynamic-studio' ) ),
						),
					),
				),
			),

			'tfv/config-photo'   => array(
				'title'       => __( 'Configurator image match', 'tfv-dynamic-studio' ),
				'description' => __( 'Show these images only for the selected model, paint and other option codes. The most specific complete match wins.', 'tfv-dynamic-studio' ),
				'icon'        => 'format-image',
				'parent'      => array( 'tfv/configurator' ),
				'supports'    => $child,
				'attributes'  => array(
					'title'  => self::s( '', true ),
					'match'  => self::a( 'string' ),
					'images' => self::a(),
				),
				'mode'        => 'custom',
				'titleAttr'   => 'title',
				'titleHint'   => __( 'Photo mapping name (e.g. Carrera T · White)…', 'tfv-dynamic-studio' ),
				'controls'    => array(
					array(
						'title'  => __( 'Exact image match', 'tfv-dynamic-studio' ),
						'fields' => array(
							self::f( 'match', 'lines', __( 'Required option codes (one per line, e.g. carrera-t and weiss)', 'tfv-dynamic-studio' ) ),
							self::f( 'images', 'gallery', __( 'Large images of precisely that combination', 'tfv-dynamic-studio' ) ),
						),
					),
				),
			),

			/* --------------------------------------------------------------- Tabs */
			'tfv/tabs'           => array(
				'title'          => __( 'Tabs', 'tfv-dynamic-studio' ),
				'description'    => __( 'Content in tabs with keyboard navigation. Without JavaScript all panels are shown one below the other.', 'tfv-dynamic-studio' ),
				'icon'           => 'table-row-after',
				'keywords'       => array( 'tabs', 'register' ),
				'supports'       => $wide,
				'allowed_blocks' => array( 'tfv/tab' ),
				'attributes'     => array(
					'variant'   => self::s( 'underline' ),
					'align'     => self::s( '' ),
					'tabsAlign' => self::s( 'left' ),
				),
				'mode'           => 'inner',
				'template'       => array( array( 'tfv/tab' ), array( 'tfv/tab' ), array( 'tfv/tab' ) ),
				'controls'       => array(
					array(
						'title'  => __( 'Tabs', 'tfv-dynamic-studio' ),
						'fields' => array(
							self::f(
								'variant',
								'select',
								__( 'Style', 'tfv-dynamic-studio' ),
								self::opts(
									array(
										'underline' => __( 'Underline', 'tfv-dynamic-studio' ),
										'pills'     => __( 'Pills', 'tfv-dynamic-studio' ),
									)
								)
							),
							self::f(
								'tabsAlign',
								'select',
								__( 'Tab alignment', 'tfv-dynamic-studio' ),
								self::opts(
									array(
										'left'   => __( 'Left', 'tfv-dynamic-studio' ),
										'center' => __( 'Center', 'tfv-dynamic-studio' ),
									)
								)
							),
						),
					),
				),
			),
			'tfv/tab'            => array(
				'title'       => __( 'Tab', 'tfv-dynamic-studio' ),
				'description' => __( 'One tab with its content.', 'tfv-dynamic-studio' ),
				'icon'        => 'table-row-after',
				'parent'      => array( 'tfv/tabs' ),
				'supports'    => $child,
				'attributes'  => array( 'title' => self::s( '', true ) ),
				'mode'        => 'pane',
				'titleAttr'   => 'title',
				'titleHint'   => __( 'Tab title…', 'tfv-dynamic-studio' ),
				'controls'    => array(),
			),

			/* -------------------------------------------------------------- Modal */
			'tfv/modal'          => array(
				'title'       => __( 'Popup / Modal', 'tfv-dynamic-studio' ),
				'description' => __( 'A button that opens any content in an accessible dialog. Can also open automatically after a delay.', 'tfv-dynamic-studio' ),
				'icon'        => 'external',
				'keywords'    => array( 'popup', 'modal', 'dialog', 'lightbox' ),
				'supports'    => $plain,
				'attributes'  => array(
					'buttonText'     => self::s( '', true ),
					'variant'        => self::s( 'primary' ),
					'title'          => self::s( '', true ),
					'size'           => self::s( 'm' ),
					'autoOpen'       => self::n( 0 ),
					'oncePerSession' => self::b( true ),
					'hideButton'     => self::b( false ),
				),
				'mode'        => 'pane',
				'titleAttr'   => 'buttonText',
				'titleHint'   => __( 'Button text…', 'tfv-dynamic-studio' ),
				'titleClass'  => 'tfv-button tfv-button--primary',
				'controls'    => array(
					array(
						'title'  => __( 'Popup', 'tfv-dynamic-studio' ),
						'fields' => array(
							self::f( 'title', 'text', __( 'Dialog title', 'tfv-dynamic-studio' ) ),
							self::f( 'variant', 'select', __( 'Button style', 'tfv-dynamic-studio' ), $variants ),
							self::f(
								'size',
								'select',
								__( 'Dialog width', 'tfv-dynamic-studio' ),
								self::opts(
									array(
										's' => __( 'Small', 'tfv-dynamic-studio' ),
										'm' => __( 'Medium', 'tfv-dynamic-studio' ),
										'l' => __( 'Large', 'tfv-dynamic-studio' ),
									)
								)
							),
							self::f(
								'autoOpen',
								'range',
								__( 'Open automatically after (seconds, 0 = never)', 'tfv-dynamic-studio' ),
								array(
									'min' => 0,
									'max' => 120,
								)
							),
							self::f( 'oncePerSession', 'toggle', __( 'Open automatically only once per visit', 'tfv-dynamic-studio' ) ),
							self::f( 'hideButton', 'toggle', __( 'Hide the button (automatic popup only)', 'tfv-dynamic-studio' ) ),
						),
					),
				),
			),

			/* ------------------------------------------------------------ Counter */
			'tfv/counter'        => array(
				'title'       => __( 'Animated Counter', 'tfv-dynamic-studio' ),
				'description' => __( 'A key figure that counts up when it scrolls into view.', 'tfv-dynamic-studio' ),
				'icon'        => 'chart-bar',
				'keywords'    => array( 'counter', 'number', 'statistics', 'figure' ),
				'supports'    => $plain + array(
					'color' => array(
						'text'       => true,
						'background' => false,
					),
				),
				'attributes'  => array(
					'value'    => self::n( 0 ) + array( 'role' => 'content' ),
					'prefix'   => self::s( '', true ),
					'suffix'   => self::s( '', true ),
					'label'    => self::s( '', true ),
					'duration' => self::n( 1600 ),
					'align'    => self::s( 'left' ),
				),
				'mode'        => 'custom',
				'controls'    => array(
					array(
						'title'  => __( 'Counter', 'tfv-dynamic-studio' ),
						'fields' => array(
							self::f( 'value', 'number', __( 'Number', 'tfv-dynamic-studio' ) ),
							self::f( 'prefix', 'text', __( 'Prefix', 'tfv-dynamic-studio' ) ),
							self::f( 'suffix', 'text', __( 'Suffix (e.g. +, %, m²)', 'tfv-dynamic-studio' ) ),
							self::f(
								'duration',
								'range',
								__( 'Count duration (ms)', 'tfv-dynamic-studio' ),
								array(
									'min'  => 400,
									'max'  => 5000,
									'step' => 100,
								)
							),
							self::f(
								'align',
								'select',
								__( 'Alignment', 'tfv-dynamic-studio' ),
								self::opts(
									array(
										'left'   => __( 'Left', 'tfv-dynamic-studio' ),
										'center' => __( 'Center', 'tfv-dynamic-studio' ),
									)
								)
							),
						),
					),
				),
			),

			/* ------------------------------------------------------------ Pricing */
			'tfv/pricing'        => array(
				'title'          => __( 'Pricing Table', 'tfv-dynamic-studio' ),
				'description'    => __( 'Packages or rates side by side, with one highlighted plan.', 'tfv-dynamic-studio' ),
				'icon'           => 'money-alt',
				'keywords'       => array( 'pricing', 'plans', 'packages', 'rates' ),
				'supports'       => $wide,
				'allowed_blocks' => array( 'tfv/pricing-plan' ),
				'attributes'     => self::column_attributes( 3 ),
				'mode'           => 'inner',
				'grid'           => true,
				'template'       => array( array( 'tfv/pricing-plan' ), array( 'tfv/pricing-plan', array( 'featured' => true ) ), array( 'tfv/pricing-plan' ) ),
				'controls'       => array(
					array(
						'title'  => __( 'Layout', 'tfv-dynamic-studio' ),
						'fields' => self::column_fields(),
					),
				),
			),
			'tfv/pricing-plan'   => array(
				'title'       => __( 'Pricing Plan', 'tfv-dynamic-studio' ),
				'description' => __( 'One package inside a pricing table.', 'tfv-dynamic-studio' ),
				'icon'        => 'money-alt',
				'parent'      => array( 'tfv/pricing' ),
				'supports'    => $child,
				'attributes'  => array(
					'name'        => self::s( '', true ),
					'price'       => self::s( '', true ),
					'period'      => self::s( '', true ),
					'description' => self::s( '', true ),
					'features'    => self::a( 'string' ),
					'buttonText'  => self::s( '', true ),
					'buttonUrl'   => self::s( '', true ),
					'featured'    => self::b( false ),
					'badge'       => self::s( '', true ),
				),
				'mode'        => 'custom',
				'controls'    => array(
					array(
						'title'  => __( 'Plan', 'tfv-dynamic-studio' ),
						'fields' => array(
							self::f( 'features', 'lines', __( 'Included (one per line)', 'tfv-dynamic-studio' ) ),
							self::f( 'buttonUrl', 'link', __( 'Button link', 'tfv-dynamic-studio' ) ),
							self::f( 'featured', 'toggle', __( 'Highlight this plan', 'tfv-dynamic-studio' ) ),
							self::f( 'badge', 'text', __( 'Badge (e.g. “Popular”)', 'tfv-dynamic-studio' ) ),
						),
					),
				),
			),

			/* ------------------------------------------------------- Before/After */
			'tfv/before-after'   => array(
				'title'       => __( 'Before / After', 'tfv-dynamic-studio' ),
				'description' => __( 'Two images compared with a draggable, keyboard-operable divider.', 'tfv-dynamic-studio' ),
				'icon'        => 'image-flip-horizontal',
				'keywords'    => array( 'before', 'after', 'compare', 'slider' ),
				'supports'    => $wide,
				'attributes'  => array(
					'beforeId'    => self::n( 0 ) + array( 'role' => 'content' ),
					'beforeUrl'   => self::s( '', true ),
					'afterId'     => self::n( 0 ) + array( 'role' => 'content' ),
					'afterUrl'    => self::s( '', true ),
					'beforeLabel' => self::s( '', true ),
					'afterLabel'  => self::s( '', true ),
					'alt'         => self::s( '', true ),
					'start'       => self::n( 50 ),
					'ratio'       => self::s( '16/9' ),
				),
				'mode'        => 'ssr',
				'controls'    => array(
					array(
						'title'  => __( 'Images', 'tfv-dynamic-studio' ),
						'fields' => array(
							self::f( 'beforeId', 'image', __( 'Before image', 'tfv-dynamic-studio' ), array( 'urlKey' => 'beforeUrl' ) ),
							self::f( 'afterId', 'image', __( 'After image', 'tfv-dynamic-studio' ), array( 'urlKey' => 'afterUrl' ) ),
							self::f( 'beforeLabel', 'text', __( 'Before label', 'tfv-dynamic-studio' ) ),
							self::f( 'afterLabel', 'text', __( 'After label', 'tfv-dynamic-studio' ) ),
							self::f( 'alt', 'text', __( 'Description of the comparison (alternative text)', 'tfv-dynamic-studio' ) ),
							self::f(
								'start',
								'range',
								__( 'Start position (%)', 'tfv-dynamic-studio' ),
								array(
									'min' => 5,
									'max' => 95,
								)
							),
							self::f( 'ratio', 'ratio', __( 'Image ratio', 'tfv-dynamic-studio' ) ),
						),
					),
				),
			),

			/* ----------------------------------------------------------- Hotspots */
			'tfv/hotspots'       => array(
				'title'       => __( 'Image Hotspots', 'tfv-dynamic-studio' ),
				'description' => __( 'An image with clickable points that reveal short explanations.', 'tfv-dynamic-studio' ),
				'icon'        => 'location',
				'keywords'    => array( 'hotspot', 'map', 'points', 'tooltip' ),
				'supports'    => $wide,
				'attributes'  => array(
					'imageId'  => self::n( 0 ) + array( 'role' => 'content' ),
					'imageUrl' => self::s( '', true ),
					'imageAlt' => self::s( '', true ),
					'points'   => self::a(),
				),
				'mode'        => 'ssr',
				'controls'    => array(
					array(
						'title'  => __( 'Image', 'tfv-dynamic-studio' ),
						'fields' => array(
							self::f( 'imageId', 'image', __( 'Image', 'tfv-dynamic-studio' ), array( 'urlKey' => 'imageUrl' ) ),
							self::f( 'imageAlt', 'text', __( 'Alternative text', 'tfv-dynamic-studio' ) ),
						),
					),
					array(
						'title'  => __( 'Points', 'tfv-dynamic-studio' ),
						'fields' => array(
							self::f(
								'points',
								'repeater',
								__( 'Points', 'tfv-dynamic-studio' ),
								array(
									'addLabel' => __( 'Add point', 'tfv-dynamic-studio' ),
									'defaults' => array(
										'x'     => 50,
										'y'     => 50,
										'title' => '',
										'text'  => '',
									),
									'fields'   => array(
										self::f( 'title', 'text', __( 'Title', 'tfv-dynamic-studio' ) ),
										self::f( 'text', 'textarea', __( 'Text', 'tfv-dynamic-studio' ) ),
										self::f(
											'x',
											'range',
											__( 'Horizontal position (%)', 'tfv-dynamic-studio' ),
											array(
												'min' => 0,
												'max' => 100,
											)
										),
										self::f(
											'y',
											'range',
											__( 'Vertical position (%)', 'tfv-dynamic-studio' ),
											array(
												'min' => 0,
												'max' => 100,
											)
										),
									),
								)
							),
						),
					),
				),
			),

			/* -------------------------------------------------------------- Logos */
			'tfv/logos'          => array(
				'title'       => __( 'Logo Carousel', 'tfv-dynamic-studio' ),
				'description' => __( 'Partner or award logos as a calm running band or a grid.', 'tfv-dynamic-studio' ),
				'icon'        => 'images-alt2',
				'keywords'    => array( 'logos', 'partners', 'clients', 'marquee' ),
				'supports'    => $wide,
				'attributes'  => array(
					'images'    => self::a(),
					'layout'    => self::s( 'marquee' ),
					'height'    => self::n( 48 ),
					'grayscale' => self::b( true ),
					'speed'     => self::n( 40 ),
				) + self::column_attributes( 5 ),
				'mode'        => 'ssr',
				'controls'    => array(
					array(
						'title'  => __( 'Logos', 'tfv-dynamic-studio' ),
						'fields' => array(
							self::f( 'images', 'gallery', __( 'Logos', 'tfv-dynamic-studio' ) ),
							self::f(
								'layout',
								'select',
								__( 'Presentation', 'tfv-dynamic-studio' ),
								self::opts(
									array(
										'marquee' => __( 'Running band', 'tfv-dynamic-studio' ),
										'grid'    => __( 'Grid', 'tfv-dynamic-studio' ),
									)
								)
							),
							self::f(
								'height',
								'range',
								__( 'Logo height (px)', 'tfv-dynamic-studio' ),
								array(
									'min' => 20,
									'max' => 140,
								)
							),
							self::f( 'grayscale', 'toggle', __( 'Show logos in grayscale', 'tfv-dynamic-studio' ) ),
							self::f(
								'speed',
								'range',
								__( 'Duration of one round (seconds)', 'tfv-dynamic-studio' ),
								array(
									'min' => 10,
									'max' => 120,
								)
							),
						),
					),
				),
			),

			/* ------------------------------------------------------------- Button */
			'tfv/button'         => array(
				'title'       => __( 'Advanced Button', 'tfv-dynamic-studio' ),
				'description' => __( 'A button with icon, sizes and styles that follows the site design.', 'tfv-dynamic-studio' ),
				'icon'        => 'button',
				'keywords'    => array( 'button', 'cta', 'link' ),
				'supports'    => $plain,
				'attributes'  => array(
					'text'         => self::s( '', true ),
					'url'          => self::s( '', true ),
					'newTab'       => self::b( false ),
					'variant'      => self::s( 'primary' ),
					'size'         => self::s( 'm' ),
					'icon'         => self::s( '' ),
					'iconPosition' => self::s( 'right' ),
					'align'        => self::s( 'left' ),
					'fullMobile'   => self::b( false ),
				),
				'mode'        => 'custom',
				'controls'    => array(
					array(
						'title'  => __( 'Button', 'tfv-dynamic-studio' ),
						'fields' => array(
							self::f( 'url', 'link', __( 'Link', 'tfv-dynamic-studio' ), array( 'newTabKey' => 'newTab' ) ),
							self::f( 'variant', 'select', __( 'Style', 'tfv-dynamic-studio' ), $variants ),
							self::f(
								'size',
								'select',
								__( 'Size', 'tfv-dynamic-studio' ),
								self::opts(
									array(
										's' => __( 'Small', 'tfv-dynamic-studio' ),
										'm' => __( 'Medium', 'tfv-dynamic-studio' ),
										'l' => __( 'Large', 'tfv-dynamic-studio' ),
									)
								)
							),
							self::f( 'icon', 'icon', __( 'Icon', 'tfv-dynamic-studio' ) ),
							self::f(
								'iconPosition',
								'select',
								__( 'Icon position', 'tfv-dynamic-studio' ),
								self::opts(
									array(
										'left'  => __( 'Before the text', 'tfv-dynamic-studio' ),
										'right' => __( 'After the text', 'tfv-dynamic-studio' ),
									)
								)
							),
							self::f(
								'align',
								'select',
								__( 'Alignment', 'tfv-dynamic-studio' ),
								self::opts(
									array(
										'left'   => __( 'Left', 'tfv-dynamic-studio' ),
										'center' => __( 'Center', 'tfv-dynamic-studio' ),
										'right'  => __( 'Right', 'tfv-dynamic-studio' ),
									)
								)
							),
							self::f( 'fullMobile', 'toggle', __( 'Full width on phones', 'tfv-dynamic-studio' ) ),
						),
					),
				),
			),

			/* ----------------------------------------------------------- Icon box */
			'tfv/icon-box'       => array(
				'title'       => __( 'Icon Box', 'tfv-dynamic-studio' ),
				'description' => __( 'Icon, title and short text – for services, benefits and amenities.', 'tfv-dynamic-studio' ),
				'icon'        => 'star-filled',
				'keywords'    => array( 'icon', 'feature', 'service', 'benefit' ),
				'supports'    => $plain + array(
					'color'   => array(
						'text'       => true,
						'background' => true,
					),
					'spacing' => array( 'padding' => true ),
				),
				'attributes'  => array(
					'icon'      => self::s( 'star' ),
					'title'     => self::s( '', true ),
					'text'      => self::s( '', true ),
					'linkText'  => self::s( '', true ),
					'url'       => self::s( '', true ),
					'layout'    => self::s( 'top' ),
					'iconStyle' => self::s( 'plain' ),
					'titleTag'  => self::s( 'h3' ),
				),
				'mode'        => 'custom',
				'controls'    => array(
					array(
						'title'  => __( 'Icon box', 'tfv-dynamic-studio' ),
						'fields' => array(
							self::f( 'icon', 'icon', __( 'Icon', 'tfv-dynamic-studio' ) ),
							self::f(
								'iconStyle',
								'select',
								__( 'Icon style', 'tfv-dynamic-studio' ),
								self::opts(
									array(
										'plain'  => __( 'Plain', 'tfv-dynamic-studio' ),
										'circle' => __( 'In a circle', 'tfv-dynamic-studio' ),
										'filled' => __( 'Filled circle', 'tfv-dynamic-studio' ),
									)
								)
							),
							self::f(
								'layout',
								'select',
								__( 'Layout', 'tfv-dynamic-studio' ),
								self::opts(
									array(
										'top'    => __( 'Icon on top', 'tfv-dynamic-studio' ),
										'left'   => __( 'Icon on the left', 'tfv-dynamic-studio' ),
										'center' => __( 'Centered', 'tfv-dynamic-studio' ),
									)
								)
							),
							self::f( 'url', 'link', __( 'Link', 'tfv-dynamic-studio' ) ),
							self::f( 'titleTag', 'select', __( 'Title heading level', 'tfv-dynamic-studio' ), $tags ),
						),
					),
				),
			),

			/* ---------------------------------------------------------- Flip card */
			'tfv/flip-card'      => array(
				'title'       => __( 'Flip Card', 'tfv-dynamic-studio' ),
				'description' => __( 'A card that turns on hover, focus or tap to reveal its back.', 'tfv-dynamic-studio' ),
				'icon'        => 'image-rotate',
				'keywords'    => array( 'flip', 'card', 'hover' ),
				'supports'    => $plain,
				'attributes'  => array(
					'imageId'    => self::n( 0 ) + array( 'role' => 'content' ),
					'imageUrl'   => self::s( '', true ),
					'frontTitle' => self::s( '', true ),
					'frontText'  => self::s( '', true ),
					'backTitle'  => self::s( '', true ),
					'backText'   => self::s( '', true ),
					'buttonText' => self::s( '', true ),
					'url'        => self::s( '', true ),
					'height'     => self::n( 360 ),
					'direction'  => self::s( 'horizontal' ),
				),
				'mode'        => 'custom',
				'controls'    => array(
					array(
						'title'  => __( 'Flip card', 'tfv-dynamic-studio' ),
						'fields' => array(
							self::f( 'imageId', 'image', __( 'Front image', 'tfv-dynamic-studio' ), array( 'urlKey' => 'imageUrl' ) ),
							self::f( 'url', 'link', __( 'Button link', 'tfv-dynamic-studio' ) ),
							self::f(
								'height',
								'range',
								__( 'Height (px)', 'tfv-dynamic-studio' ),
								array(
									'min'  => 200,
									'max'  => 640,
									'step' => 10,
								)
							),
							self::f(
								'direction',
								'select',
								__( 'Flip direction', 'tfv-dynamic-studio' ),
								self::opts(
									array(
										'horizontal' => __( 'Horizontal', 'tfv-dynamic-studio' ),
										'vertical'   => __( 'Vertical', 'tfv-dynamic-studio' ),
									)
								)
							),
						),
					),
				),
			),

			/* ----------------------------------------------------------- Progress */
			'tfv/progress'       => array(
				'title'       => __( 'Progress Bars', 'tfv-dynamic-studio' ),
				'description' => __( 'Labelled bars that fill when they scroll into view.', 'tfv-dynamic-studio' ),
				'icon'        => 'chart-bar',
				'keywords'    => array( 'progress', 'bars', 'skills', 'rating' ),
				'supports'    => $wide,
				'attributes'  => array(
					'items'     => self::a(),
					'showValue' => self::b( true ),
					'thickness' => self::n( 6 ),
				),
				'mode'        => 'ssr',
				'controls'    => array(
					array(
						'title'  => __( 'Bars', 'tfv-dynamic-studio' ),
						'fields' => array(
							self::f(
								'items',
								'repeater',
								__( 'Bars', 'tfv-dynamic-studio' ),
								array(
									'addLabel' => __( 'Add bar', 'tfv-dynamic-studio' ),
									'defaults' => array(
										'label' => '',
										'value' => 80,
									),
									'fields'   => array(
										self::f( 'label', 'text', __( 'Label', 'tfv-dynamic-studio' ) ),
										self::f(
											'value',
											'range',
											__( 'Value (%)', 'tfv-dynamic-studio' ),
											array(
												'min' => 0,
												'max' => 100,
											)
										),
									),
								)
							),
							self::f( 'showValue', 'toggle', __( 'Show the percentage', 'tfv-dynamic-studio' ) ),
							self::f(
								'thickness',
								'range',
								__( 'Bar thickness (px)', 'tfv-dynamic-studio' ),
								array(
									'min' => 2,
									'max' => 24,
								)
							),
						),
					),
				),
			),

			/* ---------------------------------------------------------- Countdown */
			'tfv/countdown'      => array(
				'title'       => __( 'Countdown Timer', 'tfv-dynamic-studio' ),
				'description' => __( 'Counts down to a date – for openings, offers and events.', 'tfv-dynamic-studio' ),
				'icon'        => 'clock',
				'keywords'    => array( 'countdown', 'timer', 'event', 'date' ),
				'supports'    => $plain + array(
					'color'   => array(
						'text'       => true,
						'background' => true,
					),
					'spacing' => array( 'padding' => true ),
				),
				'attributes'  => array(
					'date'        => self::s( '', true ),
					'expiredText' => self::s( '', true ),
					'showSeconds' => self::b( true ),
					'align'       => self::s( 'left' ),
				),
				'mode'        => 'ssr',
				'controls'    => array(
					array(
						'title'  => __( 'Countdown', 'tfv-dynamic-studio' ),
						'fields' => array(
							self::f( 'date', 'datetime', __( 'Target date and time (site time zone)', 'tfv-dynamic-studio' ) ),
							self::f( 'expiredText', 'text', __( 'Text after the date has passed', 'tfv-dynamic-studio' ) ),
							self::f( 'showSeconds', 'toggle', __( 'Show seconds', 'tfv-dynamic-studio' ) ),
							self::f(
								'align',
								'select',
								__( 'Alignment', 'tfv-dynamic-studio' ),
								self::opts(
									array(
										'left'   => __( 'Left', 'tfv-dynamic-studio' ),
										'center' => __( 'Center', 'tfv-dynamic-studio' ),
									)
								)
							),
						),
					),
				),
			),

			/* ---------------------------------------------------------------- Map */
			'tfv/map'            => array(
				'title'       => __( 'Interactive Map', 'tfv-dynamic-studio' ),
				'description' => __( 'OpenStreetMap map that only loads after the visitor agrees (no API key, privacy-friendly).', 'tfv-dynamic-studio' ),
				'icon'        => 'location-alt',
				'keywords'    => array( 'map', 'location', 'directions', 'openstreetmap' ),
				'supports'    => $wide,
				'attributes'  => array(
					'lat'         => self::n( 43.5081 ) + array( 'role' => 'content' ),
					'lng'         => self::n( 16.4402 ) + array( 'role' => 'content' ),
					'zoom'        => self::n( 13 ),
					'height'      => self::n( 420 ),
					'title'       => self::s( '', true ),
					'address'     => self::s( '', true ),
					'consentText' => self::s( '', true ),
					'buttonText'  => self::s( '', true ),
				),
				'mode'        => 'ssr',
				'controls'    => array(
					array(
						'title'  => __( 'Location', 'tfv-dynamic-studio' ),
						'fields' => array(
							self::f( 'title', 'text', __( 'Name of the place', 'tfv-dynamic-studio' ) ),
							self::f( 'address', 'textarea', __( 'Address (shown next to the map)', 'tfv-dynamic-studio' ) ),
							self::f(
								'lat',
								'number',
								__( 'Latitude', 'tfv-dynamic-studio' ),
								array(
									'step' => 0.0001,
									'help' => __( 'Right-click a place on openstreetmap.org → “Show address” to read its coordinates.', 'tfv-dynamic-studio' ),
								)
							),
							self::f( 'lng', 'number', __( 'Longitude', 'tfv-dynamic-studio' ), array( 'step' => 0.0001 ) ),
							self::f(
								'zoom',
								'range',
								__( 'Zoom', 'tfv-dynamic-studio' ),
								array(
									'min' => 3,
									'max' => 18,
								)
							),
							self::f(
								'height',
								'range',
								__( 'Height (px)', 'tfv-dynamic-studio' ),
								array(
									'min'  => 200,
									'max'  => 800,
									'step' => 10,
								)
							),
							self::f( 'consentText', 'textarea', __( 'Privacy notice before loading', 'tfv-dynamic-studio' ) ),
							self::f( 'buttonText', 'text', __( 'Button label', 'tfv-dynamic-studio' ) ),
						),
					),
				),
			),

			/* ------------------------------------------------------------- Slider */
			'tfv/slider'         => array(
				'title'          => __( 'Advanced Slider', 'tfv-dynamic-studio' ),
				'description'    => __( 'Slides with any content: images, text, buttons or other blocks.', 'tfv-dynamic-studio' ),
				'icon'           => 'slides',
				'keywords'       => array( 'slider', 'carousel', 'slideshow' ),
				'supports'       => $wide + array( 'interactivity' => true ),
				'allowed_blocks' => array( 'tfv/slide' ),
				'attributes'     => array(
					'showArrows'    => self::b( true ),
					'showDots'      => self::b( true ),
					'autoplay'      => self::b( false ),
					'autoplayDelay' => self::n( 6000 ),
					'minHeight'     => self::n( 420 ),
					'heightVh'      => self::n( 0 ),
					'controlsOn'    => self::s( 'below' ),
				) + self::column_attributes( 1 ),
				'mode'           => 'inner',
				'template'       => array( array( 'tfv/slide' ), array( 'tfv/slide' ) ),
				'controls'       => array(
					array(
						'title'  => __( 'Slider', 'tfv-dynamic-studio' ),
						'fields' => array_merge(
							array(
								self::f(
									'minHeight',
									'range',
									__( 'Minimum height (px)', 'tfv-dynamic-studio' ),
									array(
										'min'  => 0,
										'max'  => 900,
										'step' => 10,
									)
								),
								self::f(
									'heightVh',
									'range',
									__( 'Height as % of the screen (0 = off, e.g. 85 for a full-screen hero)', 'tfv-dynamic-studio' ),
									array(
										'min' => 0,
										'max' => 100,
									)
								),
								self::f(
									'controlsOn',
									'select',
									__( 'Controls', 'tfv-dynamic-studio' ),
									self::opts(
										array(
											'below'   => __( 'Below the slides', 'tfv-dynamic-studio' ),
											'overlay' => __( 'On the image, with line indicators', 'tfv-dynamic-studio' ),
										)
									)
								),
							),
							self::column_fields(),
							$slider
						),
					),
				),
			),
			'tfv/slide'          => array(
				'title'       => __( 'Slide', 'tfv-dynamic-studio' ),
				'description' => __( 'One slide with optional background image.', 'tfv-dynamic-studio' ),
				'icon'        => 'slides',
				'parent'      => array( 'tfv/slider' ),
				'supports'    => $child + array(
					'color' => array(
						'background' => true,
						'text'       => true,
					),
				),
				'attributes'  => array(
					'imageId'  => self::n( 0 ) + array( 'role' => 'content' ),
					'imageUrl' => self::s( '', true ),
					'overlay'  => self::n( 40 ),
					'tone'     => self::s( 'light' ),
					'valign'   => self::s( 'center' ),
				),
				'mode'        => 'pane',
				'controls'    => array(
					array(
						'title'  => __( 'Slide', 'tfv-dynamic-studio' ),
						'fields' => array(
							self::f( 'imageId', 'image', __( 'Background image', 'tfv-dynamic-studio' ), array( 'urlKey' => 'imageUrl' ) ),
							self::f(
								'overlay',
								'range',
								__( 'Image darkening (%)', 'tfv-dynamic-studio' ),
								array(
									'min' => 0,
									'max' => 90,
								)
							),
							self::f(
								'tone',
								'select',
								__( 'Text color', 'tfv-dynamic-studio' ),
								self::opts(
									array(
										'light' => __( 'Light', 'tfv-dynamic-studio' ),
										'dark'  => __( 'Dark', 'tfv-dynamic-studio' ),
									)
								)
							),
							self::f(
								'valign',
								'select',
								__( 'Vertical position', 'tfv-dynamic-studio' ),
								self::opts(
									array(
										'top'    => __( 'Top', 'tfv-dynamic-studio' ),
										'center' => __( 'Center', 'tfv-dynamic-studio' ),
										'bottom' => __( 'Bottom', 'tfv-dynamic-studio' ),
									)
								)
							),
						),
					),
				),
			),

			/* ------------------------------------------------------------- Sticky */
			'tfv/sticky'         => array(
				'title'       => __( 'Sticky Section', 'tfv-dynamic-studio' ),
				'description' => __( 'Content that stays in view while the visitor scrolls past the neighbouring column.', 'tfv-dynamic-studio' ),
				'icon'        => 'sticky',
				'keywords'    => array( 'sticky', 'fixed', 'scroll' ),
				'supports'    => $plain,
				'attributes'  => array(
					'offset'      => self::n( 32 ),
					'desktopOnly' => self::b( true ),
				),
				'mode'        => 'pane',
				'controls'    => array(
					array(
						'title'  => __( 'Sticky', 'tfv-dynamic-studio' ),
						'fields' => array(
							self::f(
								'offset',
								'range',
								__( 'Distance from the top (px)', 'tfv-dynamic-studio' ),
								array(
									'min' => 0,
									'max' => 240,
								)
							),
							self::f( 'desktopOnly', 'toggle', __( 'Only on larger screens', 'tfv-dynamic-studio' ) ),
						),
					),
				),
			),

			/* ------------------------------------------------------------- Toggle */
			'tfv/toggle'         => array(
				'title'          => __( 'Content Toggle', 'tfv-dynamic-studio' ),
				'description'    => __( 'Switch between two versions of a content area, e.g. summer and winter or monthly and yearly.', 'tfv-dynamic-studio' ),
				'icon'           => 'controls-repeat',
				'keywords'       => array( 'toggle', 'switch', 'compare' ),
				'supports'       => $wide,
				'allowed_blocks' => array( 'tfv/toggle-pane' ),
				'attributes'     => array(
					'labelA' => self::s( '', true ),
					'labelB' => self::s( '', true ),
				),
				'mode'           => 'inner',
				'locked'         => true,
				'template'       => array( array( 'tfv/toggle-pane' ), array( 'tfv/toggle-pane' ) ),
				'controls'       => array(
					array(
						'title'  => __( 'Labels', 'tfv-dynamic-studio' ),
						'fields' => array(
							self::f( 'labelA', 'text', __( 'First label', 'tfv-dynamic-studio' ) ),
							self::f( 'labelB', 'text', __( 'Second label', 'tfv-dynamic-studio' ) ),
						),
					),
				),
			),
			'tfv/toggle-pane'    => array(
				'title'       => __( 'Toggle Content', 'tfv-dynamic-studio' ),
				'description' => __( 'One of the two content areas of a content toggle.', 'tfv-dynamic-studio' ),
				'icon'        => 'controls-repeat',
				'parent'      => array( 'tfv/toggle' ),
				'supports'    => $child,
				'attributes'  => array(),
				'mode'        => 'pane',
				'controls'    => array(),
			),

			/* ---------------------------------------------------------- Container */
			'tfv/container'      => array(
				'title'       => __( 'Grid / Container', 'tfv-dynamic-studio' ),
				'description' => __( 'Responsive grid, row or stack for any blocks, with separate column counts per device.', 'tfv-dynamic-studio' ),
				'icon'        => 'layout',
				'keywords'    => array( 'grid', 'container', 'columns', 'layout', 'row' ),
				'supports'    => $wide,
				'attributes'  => array(
					'layout'  => self::s( 'grid' ),
					'valign'  => self::s( 'stretch' ),
					'justify' => self::s( 'start' ),
					'tagName' => self::s( 'div' ),
				) + self::column_attributes( 3 ),
				'mode'        => 'pane',
				'grid'        => true,
				'controls'    => array(
					array(
						'title'  => __( 'Layout', 'tfv-dynamic-studio' ),
						'fields' => array_merge(
							array(
								self::f(
									'layout',
									'select',
									__( 'Arrangement', 'tfv-dynamic-studio' ),
									self::opts(
										array(
											'grid'  => __( 'Grid (columns)', 'tfv-dynamic-studio' ),
											'row'   => __( 'Row (wraps when narrow)', 'tfv-dynamic-studio' ),
											'stack' => __( 'Stack', 'tfv-dynamic-studio' ),
										)
									)
								),
							),
							self::column_fields(),
							array(
								self::f(
									'valign',
									'select',
									__( 'Vertical alignment', 'tfv-dynamic-studio' ),
									self::opts(
										array(
											'stretch' => __( 'Equal height', 'tfv-dynamic-studio' ),
											'start'   => __( 'Top', 'tfv-dynamic-studio' ),
											'center'  => __( 'Center', 'tfv-dynamic-studio' ),
											'end'     => __( 'Bottom', 'tfv-dynamic-studio' ),
										)
									)
								),
								self::f(
									'justify',
									'select',
									__( 'Horizontal alignment (row)', 'tfv-dynamic-studio' ),
									self::opts(
										array(
											'start'  => __( 'Left', 'tfv-dynamic-studio' ),
											'center' => __( 'Center', 'tfv-dynamic-studio' ),
											'end'    => __( 'Right', 'tfv-dynamic-studio' ),
											'space-between' => __( 'Space between', 'tfv-dynamic-studio' ),
										)
									)
								),
								self::f(
									'tagName',
									'select',
									__( 'HTML element', 'tfv-dynamic-studio' ),
									self::opts(
										array(
											'div'     => 'div',
											'section' => 'section',
											'aside'   => 'aside',
										)
									)
								),
							)
						),
					),
				),
			),

			/* ------------------------------------------------------ Theme builder */
			'tfv/site-header'    => array(
				'title'       => __( 'Site Header', 'tfv-dynamic-studio' ),
				'description' => __( 'Header bar for logo, navigation and buttons – optionally sticky or transparent over the hero.', 'tfv-dynamic-studio' ),
				'icon'        => 'align-full-width',
				'keywords'    => array( 'header', 'navigation', 'sticky', 'menu' ),
				'supports'    => array(
					'align'   => array( 'full' ),
					'html'    => false,
					'color'   => array(
						'background' => true,
						'text'       => true,
					),
					'spacing' => array( 'padding' => true ),
				),
				'attributes'  => array(
					'align'       => self::s( 'full' ),
					'sticky'      => self::b( true ),
					'transparent' => self::b( false ),
					'shrink'      => self::b( true ),
					'border'      => self::b( false ),
				),
				'mode'        => 'pane',
				'template'    => array(
					array( 'core/site-title' ),
					array( 'core/navigation', array( 'overlayMenu' => 'mobile' ) ),
					array(
						'tfv/button',
						array(
							'text' => 'Anfragen',
							'url'  => '#anfrage',
							'size' => 's',
						),
					),
				),
				'controls'    => array(
					array(
						'title'  => __( 'Header behaviour', 'tfv-dynamic-studio' ),
						'fields' => array(
							self::f( 'sticky', 'toggle', __( 'Stay at the top while scrolling', 'tfv-dynamic-studio' ) ),
							self::f( 'transparent', 'toggle', __( 'Transparent over the first section (light text) until scrolled', 'tfv-dynamic-studio' ) ),
							self::f( 'shrink', 'toggle', __( 'Become more compact after scrolling', 'tfv-dynamic-studio' ) ),
							self::f( 'border', 'toggle', __( 'Line below the header', 'tfv-dynamic-studio' ) ),
						),
					),
				),
			),
			'tfv/mega-menu'      => array(
				'title'       => __( 'Mega Menu', 'tfv-dynamic-studio' ),
				'description' => __( 'A menu entry that opens a wide panel with any content: link columns, images, cards.', 'tfv-dynamic-studio' ),
				'icon'        => 'menu-alt',
				'keywords'    => array( 'mega', 'menu', 'dropdown', 'navigation' ),
				'supports'    => $child,
				'attributes'  => array(
					'label' => self::s( '', true ),
					'width' => self::s( 'wide' ),
				),
				'mode'        => 'pane',
				'titleAttr'   => 'label',
				'titleHint'   => __( 'Menu label…', 'tfv-dynamic-studio' ),
				'controls'    => array(
					array(
						'title'  => __( 'Mega menu', 'tfv-dynamic-studio' ),
						'fields' => array(
							self::f(
								'width',
								'select',
								__( 'Panel width', 'tfv-dynamic-studio' ),
								self::opts(
									array(
										'wide' => __( 'Content width', 'tfv-dynamic-studio' ),
										'full' => __( 'Full width', 'tfv-dynamic-studio' ),
										'auto' => __( 'As wide as its content', 'tfv-dynamic-studio' ),
									)
								)
							),
						),
					),
				),
			),
			'tfv/breadcrumbs'    => array(
				'title'       => __( 'Breadcrumbs', 'tfv-dynamic-studio' ),
				'description' => __( 'Shows the path to the current page, including structured data for search engines.', 'tfv-dynamic-studio' ),
				'icon'        => 'arrow-right-alt',
				'keywords'    => array( 'breadcrumbs', 'path', 'navigation' ),
				'supports'    => $plain + array(
					'color' => array(
						'text'       => true,
						'background' => false,
					),
					'align' => array( 'wide' ),
				),
				'attributes'  => array(
					'showHome'  => self::b( true ),
					'homeLabel' => self::s( '', true ),
					'separator' => self::s( '/' ),
				),
				'mode'        => 'ssr',
				'controls'    => array(
					array(
						'title'  => __( 'Breadcrumbs', 'tfv-dynamic-studio' ),
						'fields' => array(
							self::f( 'showHome', 'toggle', __( 'Start with the homepage', 'tfv-dynamic-studio' ) ),
							self::f( 'homeLabel', 'text', __( 'Label of the homepage', 'tfv-dynamic-studio' ) ),
							self::f(
								'separator',
								'select',
								__( 'Separator', 'tfv-dynamic-studio' ),
								self::opts(
									array(
										'/' => '/',
										'›' => '›',
										'→' => '→',
										'·' => '·',
									)
								)
							),
						),
					),
				),
			),
		);

		/**
		 * Filters the component library definitions.
		 *
		 * @param array $defs Definitions keyed by block name.
		 */
		// Theme Builder remains intentionally excluded from this release.
		unset( $defs['tfv/site-header'], $defs['tfv/mega-menu'], $defs['tfv/breadcrumbs'] );
		$defs = apply_filters( 'tfv_studio_library', $defs );
		return $defs;
	}

	/**
	 * Registers the stylesheet, the frontend script and all components.
	 */
	public static function register() {
		// Use standalone, dependency-declared assets so recovery does not rely
		// on missing build/library artifacts from the original Claude session.
		$version = TFV_STUDIO_VERSION;
		wp_register_style( 'tfv-studio-library', TFV_STUDIO_URL . 'assets/css/library.css', array( 'tfv-studio-base' ), $version );
		wp_register_style( 'tfv-studio-library-editor', TFV_STUDIO_URL . 'assets/css/library-editor.css', array( 'wp-components', 'tfv-studio-library' ), $version );
		wp_register_script( 'tfv-studio-library-editor', TFV_STUDIO_URL . 'assets/js/library-editor.js', array( 'wp-blocks', 'wp-block-editor', 'wp-element', 'wp-components', 'wp-data', 'wp-i18n', 'wp-server-side-render' ), $version, true );
		wp_register_script(
			'tfv-studio-ui',
			TFV_STUDIO_URL . 'assets/js/ui.js',
			array(),
			$version,
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);
		wp_register_script(
			'tfv-studio-configurator',
			TFV_STUDIO_URL . 'assets/js/configurator.js',
			array(),
			$version,
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);
		wp_add_inline_script( 'tfv-studio-library-editor', 'window.tfvStudioLibrary = ' . wp_json_encode( self::editor_data() ) . ';', 'before' );
		wp_set_script_translations( 'tfv-studio-library-editor', 'tfv-dynamic-studio' );
		foreach ( self::definitions() as $name => $def ) {
			$method = 'render_' . str_replace( '-', '_', substr( $name, 4 ) );
			$args   = array(
				'api_version'           => 3,
				'title'                 => $def['title'],
				'description'           => $def['description'],
				'category'              => 'tfv-studio',
				'icon'                  => $def['icon'],
				'keywords'              => isset( $def['keywords'] ) ? $def['keywords'] : array(),
				'textdomain'            => 'tfv-dynamic-studio',
				'attributes'            => $def['attributes'],
				'supports'              => $def['supports'],
				'editor_script_handles' => array( 'tfv-studio-library-editor' ),
				'editor_style_handles'  => array( 'tfv-studio-library-editor' ),
				'style_handles'         => array( 'tfv-studio-base', 'tfv-studio-library' ),
				'render_callback'       => array( Components::class, $method ),
			);
			foreach ( array( 'parent', 'allowed_blocks', 'provides_context', 'uses_context' ) as $key ) {
				if ( isset( $def[ $key ] ) ) {
					$args[ $key ] = $def[ $key ];
				}
			}
			register_block_type( $name, $args );
		}
	}

	/**
	 * Definitions for the editor script (controls, edit mode, templates).
	 *
	 * @return array
	 */
	public static function editor_data() {
		$out = array();
		foreach ( self::definitions() as $name => $def ) {
			$out[ $name ] = array_intersect_key( $def, array_flip( array( 'mode', 'controls', 'template', 'titleAttr', 'titleHint', 'titleClass', 'grid', 'locked', 'allowed_blocks', 'parent', 'title', 'description', 'attributes', 'icon', 'supports', 'provides_context', 'uses_context' ) ) );
		}
		return $out;
	}
}
