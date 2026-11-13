<?php
/**
 * Convert TFV blocks to WordPress core blocks.
 *
 * @package TFV\Studio
 */

namespace TFV\Studio;

use TFV\Studio\Markup as M;

defined( 'ABSPATH' ) || exit;

/**
 * Makes a page independent of the plugin: the result uses only core blocks
 * (cover, heading, paragraph, buttons, details, gallery, columns, group), so
 * it keeps working and stays editable if TFV Dynamic Studio is removed or the
 * site moves to another theme. Blocks without a faithful core equivalent
 * (collection feeds, maps, sliders, forms …) are kept and listed.
 */
final class Core_Converter {

	/**
	 * Convert blocks recursively.
	 *
	 * @param array $blocks Parsed blocks.
	 * @param array $report Counters (by reference).
	 * @return array Blocks.
	 */
	public static function convert( $blocks, &$report ) {
		$out = array();
		foreach ( $blocks as $block ) {
			if ( null === $block['blockName'] ) {
				$out[] = $block;
				continue;
			}
			$name   = $block['blockName'];
			$markup = null;
			switch ( $name ) {
				case 'tfv/hero':
					$markup = self::hero( $block['attrs'] );
					break;
				case 'tfv/button':
					$markup = self::button( $block['attrs'] );
					break;
				case 'tfv/accordion':
					$markup = self::accordion( $block, $report );
					break;
				case 'tfv/gallery':
					$markup = self::gallery( $block['attrs'] );
					break;
				case 'tfv/cards':
					$markup = self::cards( $block, $report );
					break;
				case 'tfv/card':
					$markup = self::card( $block['attrs'] );
					break;
			}
			if ( null !== $markup ) {
				$report['converted'][ $name ] = isset( $report['converted'][ $name ] ) ? $report['converted'][ $name ] + 1 : 1;
				$out                          = array_merge( $out, parse_blocks( $markup ) );
				continue;
			}
			if ( 0 === strpos( $name, 'tfv/' ) ) {
				$report['kept'][ $name ] = isset( $report['kept'][ $name ] ) ? $report['kept'][ $name ] + 1 : 1;
			}
			if ( ! empty( $block['innerBlocks'] ) ) {
				$block['innerBlocks'] = self::convert( $block['innerBlocks'], $report );
			}
			$out[] = $block;
		}
		return $out;
	}

	/**
	 * Inline text allowed in converted headings and paragraphs.
	 *
	 * @param string $text Text.
	 * @return string
	 */
	private static function text( $text ) {
		return wp_kses(
			(string) $text,
			array(
				'em'     => array(),
				'strong' => array(),
				'br'     => array(),
				'a'      => array( 'href' => true ),
			)
		);
	}

	/**
	 * Image URL of an attachment or attribute.
	 *
	 * @param int    $id Attachment.
	 * @param string $url Fallback URL.
	 * @return string
	 */
	private static function url( $id, $url ) {
		if ( $id ) {
			$src = wp_get_attachment_image_url( $id, 'full' );
			if ( $src ) {
				return $src;
			}
		}
		return (string) $url;
	}

	/**
	 * Buttons from TFV button lists.
	 *
	 * @param array $buttons { text, url, variant }.
	 * @return string
	 */
	private static function buttons( $buttons ) {
		$list = array();
		foreach ( (array) $buttons as $button ) {
			if ( empty( $button['text'] ) ) {
				continue;
			}
			$list[] = array(
				'text'    => self::text( $button['text'] ),
				'url'     => isset( $button['url'] ) ? $button['url'] : '#',
				'outline' => isset( $button['variant'] ) && 'primary' !== $button['variant'],
			);
		}
		return $list ? M::buttons( $list ) : '';
	}

	/**
	 * Hero (tfv/hero) → core/cover.
	 *
	 * @param array $a Attributes.
	 * @return string
	 */
	private static function hero( $a ) {
		$id      = isset( $a['imageId'] ) ? (int) $a['imageId'] : 0;
		$url     = 'image' === ( isset( $a['mediaType'] ) ? $a['mediaType'] : 'image' ) ? self::url( $id, isset( $a['imageUrl'] ) ? $a['imageUrl'] : '' ) : '';
		$overlay = isset( $a['overlayColor'] ) && sanitize_hex_color( $a['overlayColor'] ) ? sanitize_hex_color( $a['overlayColor'] ) : '#0d0d0d';
		$dim     = isset( $a['overlayOpacity'] ) ? (int) ( 10 * round( (int) $a['overlayOpacity'] / 10 ) ) : 50;
		$heights = array(
			'full'   => 720,
			'large'  => 620,
			'medium' => 440,
			'small'  => 320,
		);
		$height  = isset( $a['height'] ) && isset( $heights[ $a['height'] ] ) ? $heights[ $a['height'] ] : 520;
		if ( isset( $a['height'] ) && 'custom' === $a['height'] && ! empty( $a['customHeight'] ) ) {
			$height = max( 200, (int) $a['customHeight'] );
		}
		$vertical   = isset( $a['verticalAlign'] ) && in_array( $a['verticalAlign'], array( 'top', 'center', 'bottom' ), true ) ? $a['verticalAlign'] : 'center';
		$horizontal = isset( $a['contentAlign'] ) && in_array( $a['contentAlign'], array( 'left', 'center', 'right' ), true ) ? $a['contentAlign'] : 'left';
		$position   = ( 'center' === $vertical ? 'center' : $vertical ) . ' ' . $horizontal;
		$level      = isset( $a['headingLevel'] ) ? max( 1, min( 6, (int) $a['headingLevel'] ) ) : 1;

		$inner = '';
		if ( ! empty( $a['eyebrow'] ) ) {
			$inner .= M::paragraph( self::text( $a['eyebrow'] ), 'is-style-tfv-eyebrow' );
		}
		if ( ! empty( $a['heading'] ) ) {
			$inner .= M::heading( self::text( $a['heading'] ), $level );
		}
		if ( ! empty( $a['text'] ) ) {
			$inner .= M::paragraph( self::text( $a['text'] ) );
		}
		$inner .= self::buttons( isset( $a['buttons'] ) ? $a['buttons'] : array() );

		$attrs = array();
		if ( $url ) {
			$attrs['url'] = $url;
			if ( $id ) {
				$attrs['id'] = $id;
			}
			if ( ! empty( $a['imageAlt'] ) ) {
				$attrs['alt'] = (string) $a['imageAlt'];
			}
		}
		$attrs['dimRatio']           = $dim;
		$attrs['customOverlayColor'] = $overlay;
		$attrs['minHeight']          = $height;
		$attrs['minHeightUnit']      = 'px';
		$custom_position             = 'center center' !== $position;
		if ( $custom_position ) {
			$attrs['contentPosition'] = $position;
		}
		$attrs['isDark'] = true;
		$attrs['align']  = 'full';

		$root = array( 'wp-block-cover', 'alignfull' );
		if ( $custom_position ) {
			$root[] = 'has-custom-content-position';
			$root[] = 'is-position-' . str_replace( ' ', '-', $position );
		}
		$span = array( 'wp-block-cover__background' );
		if ( 50 !== $dim ) {
			// WordPress omits the class only for the default 50 % overlay.
			$span[] = 'has-background-dim-' . $dim;
		}
		$span[] = 'has-background-dim';
		$html   = '<div class="' . implode( ' ', $root ) . '" style="min-height:' . $height . 'px">';
		if ( $url ) {
			$html .= '<img class="wp-block-cover__image-background' . ( $id ? ' wp-image-' . $id : '' ) . '" alt="' . esc_attr( isset( $a['imageAlt'] ) ? $a['imageAlt'] : '' ) . '" src="' . esc_url( $url ) . '" data-object-fit="cover"/>';
		}
		$html .= '<span aria-hidden="true" class="' . implode( ' ', $span ) . '" style="background-color:' . $overlay . '"></span>';
		$html .= '<div class="wp-block-cover__inner-container">' . $inner . '</div></div>';
		return M::block( 'cover', $attrs, $html );
	}

	/**
	 * Button (tfv/button) → core/buttons.
	 *
	 * @param array $a Attributes.
	 * @return string
	 */
	private static function button( $a ) {
		return self::buttons(
			array(
				array(
					'text'    => isset( $a['text'] ) ? $a['text'] : '',
					'url'     => isset( $a['url'] ) ? $a['url'] : '#',
					'variant' => isset( $a['variant'] ) ? $a['variant'] : 'primary',
				),
			)
		);
	}

	/**
	 * Accordion (tfv/accordion) → core/details per item, inner blocks kept.
	 *
	 * @param array $block Block.
	 * @param array $report Report.
	 * @return string
	 */
	private static function accordion( $block, &$report ) {
		if ( \WP_Block_Type_Registry::get_instance()->is_registered( 'core/accordion' ) ) {
			return self::core_accordion( $block, $report );
		}
		$out = '';
		foreach ( $block['innerBlocks'] as $item ) {
			if ( 'tfv/accordion-item' !== $item['blockName'] ) {
				continue;
			}
			$inner = serialize_blocks( self::convert( $item['innerBlocks'], $report ) );
			$attrs = array( 'className' => 'is-style-tfv-faq' );
			if ( ! empty( $item['attrs']['open'] ) ) {
				$attrs['showContent'] = true;
			}
			$out .= M::block(
				'details',
				$attrs,
				'<details class="wp-block-details is-style-tfv-faq"' . ( ! empty( $item['attrs']['open'] ) ? ' open' : '' ) . '><summary>' . self::text( isset( $item['attrs']['title'] ) ? $item['attrs']['title'] : '' ) . '</summary>' . $inner . '</details>'
			);
		}
		return $out;
	}

	/**
	 * Accordion (tfv/accordion) → core/accordion of WordPress 7: the
	 * customer edits each question in place and adds items with the inserter.
	 * Markup as the block editor saves it.
	 *
	 * @param array $block  Parsed tfv/accordion block.
	 * @param array $report Conversion report, by reference.
	 * @return string
	 */
	private static function core_accordion( $block, &$report ) {
		$items = '';
		foreach ( $block['innerBlocks'] as $item ) {
			if ( 'tfv/accordion-item' !== $item['blockName'] ) {
				continue;
			}
			$open   = ! empty( $item['attrs']['open'] );
			$attrs  = $open ? array( 'openByDefault' => true ) : array();
			$inner  = serialize_blocks( self::convert( $item['innerBlocks'], $report ) );
			$head   = M::block( 'accordion-heading', $attrs, '<h3 class="wp-block-accordion-heading has-icon has-icon-right"><button type="button" class="wp-block-accordion-heading__toggle"><span class="wp-block-accordion-heading__toggle-title">' . self::text( isset( $item['attrs']['title'] ) ? $item['attrs']['title'] : '' ) . '</span><span class="wp-block-accordion-heading__toggle-icon" aria-hidden="true">+</span></button></h3>' );
			$panel  = M::block( 'accordion-panel', array(), '<div role="region" class="wp-block-accordion-panel">' . $inner . '</div>' );
			$items .= M::block( 'accordion-item', $attrs, '<div class="wp-block-accordion-item' . ( $open ? ' is-open' : '' ) . '">' . $head . $panel . '</div>' );
		}
		return M::block( 'accordion', array(), '<div role="group" class="wp-block-accordion">' . $items . '</div>' );
	}

	/**
	 * Gallery (tfv/gallery) → core/gallery with nested images.
	 *
	 * @param array $a Attributes.
	 * @return string
	 */
	private static function gallery( $a ) {
		$columns = isset( $a['columns'] ) ? max( 1, min( 8, (int) $a['columns'] ) ) : 3;
		$images  = '';
		foreach ( isset( $a['images'] ) ? (array) $a['images'] : array() as $image ) {
			$id  = isset( $image['id'] ) ? (int) $image['id'] : 0;
			$url = self::url( $id, isset( $image['url'] ) ? $image['url'] : '' );
			if ( $url ) {
				$images .= M::image( $url, isset( $image['alt'] ) ? $image['alt'] : '', $id, '' );
			}
		}
		if ( '' === $images ) {
			return '';
		}
		return M::block(
			'gallery',
			array(
				'columns'  => $columns,
				'linkTo'   => 'none',
				'sizeSlug' => 'large',
			),
			'<figure class="wp-block-gallery has-nested-images columns-' . $columns . ' is-cropped">' . $images . '</figure>'
		);
	}

	/**
	 * One card's inner blocks.
	 *
	 * @param array $a Card attributes.
	 * @return string
	 */
	private static function card_inner( $a ) {
		$out = '';
		$id  = isset( $a['imageId'] ) ? (int) $a['imageId'] : 0;
		$url = self::url( $id, isset( $a['imageUrl'] ) ? $a['imageUrl'] : '' );
		if ( $url ) {
			$out .= M::image( $url, isset( $a['imageAlt'] ) ? $a['imageAlt'] : '', $id, '' );
		}
		if ( ! empty( $a['badge'] ) ) {
			$out .= M::paragraph( self::text( $a['badge'] ), 'is-style-tfv-eyebrow' );
		}
		if ( ! empty( $a['title'] ) ) {
			$out .= M::heading( self::text( $a['title'] ), 3 );
		}
		if ( ! empty( $a['text'] ) ) {
			$out .= M::paragraph( self::text( $a['text'] ) );
		}
		if ( ! empty( $a['features'] ) && is_array( $a['features'] ) ) {
			$out .= M::bullets( array_map( array( __CLASS__, 'text' ), array_filter( array_map( 'strval', $a['features'] ) ) ) );
		}
		$price = trim( ( isset( $a['pricePrefix'] ) ? $a['pricePrefix'] . ' ' : '' ) . ( isset( $a['price'] ) ? $a['price'] : '' ) . ( isset( $a['priceSuffix'] ) ? ' ' . $a['priceSuffix'] : '' ) );
		if ( ! empty( $a['price'] ) ) {
			$out .= M::paragraph( '<strong>' . self::text( $price ) . '</strong>' );
		}
		if ( ! empty( $a['buttonText'] ) ) {
			$out .= self::buttons(
				array(
					array(
						'text' => $a['buttonText'],
						'url'  => isset( $a['buttonUrl'] ) ? $a['buttonUrl'] : '#',
					),
				)
			);
		}
		return $out;
	}

	/**
	 * Card (tfv/card) → core/group.
	 *
	 * @param array $a Attributes.
	 * @return string
	 */
	private static function card( $a ) {
		return M::group( self::card_inner( $a ), array( 'class' => 'is-style-tfv-price-card' ) );
	}

	/**
	 * Cards (tfv/cards, manual) → core/columns of cards. Collection feeds stay dynamic.
	 *
	 * @param array $block Block.
	 * @param array $report Report.
	 * @return string|null Null to keep the block.
	 */
	private static function cards( $block, &$report ) {
		if ( isset( $block['attrs']['source'] ) && 'manual' !== $block['attrs']['source'] ) {
			return null;
		}
		$cards = array();
		foreach ( $block['innerBlocks'] as $card ) {
			if ( 'tfv/card' === $card['blockName'] ) {
				$cards[] = self::card_inner( $card['attrs'] );
			}
		}
		if ( ! $cards ) {
			return '';
		}
		$per_row = isset( $block['attrs']['columns'] ) ? max( 1, min( 6, (int) $block['attrs']['columns'] ) ) : 3;
		$out     = '';
		foreach ( array_chunk( $cards, $per_row ) as $row ) {
			$out .= M::columns( $row, array( 'align' => 'wide' ) );
		}
		$report['converted']['tfv/card'] = ( isset( $report['converted']['tfv/card'] ) ? $report['converted']['tfv/card'] : 0 ) + count( $cards );
		return $out;
	}

	/**
	 * Convert a page: a draft copy (default) or in place.
	 *
	 * @param int    $post_id Page.
	 * @param string $mode copy, replace or dry_run.
	 * @return array|\WP_Error
	 */
	public static function convert_page( $post_id, $mode = 'copy' ) {
		$post = Page_Builder::editable_post( $post_id );
		if ( is_wp_error( $post ) ) {
			return $post;
		}
		$report = array(
			'converted' => array(),
			'kept'      => array(),
		);
		$blocks = self::convert( parse_blocks( $post->post_content ), $report );
		$result = array(
			'summary'   => 'Converted to core blocks: ' . array_sum( $report['converted'] ) . ' block(s), kept ' . array_sum( $report['kept'] ),
			'converted' => $report['converted'],
			'kept'      => $report['kept'],
			'mode'      => $mode,
		);
		if ( $report['kept'] ) {
			$result['note'] = 'Kept blocks have no faithful core equivalent (dynamic feeds, forms, maps, sliders …) and still need TFV Dynamic Studio.';
		}
		if ( 'dry_run' === $mode ) {
			return $result;
		}
		$content = serialize_blocks( $blocks );
		if ( 'replace' === $mode ) {
			// Saving through wp_update_post keeps the old version as a revision.
			$saved = wp_update_post(
				wp_slash(
					array(
						'ID'           => $post->ID,
						'post_content' => $content,
					)
				),
				true
			);
			if ( is_wp_error( $saved ) ) {
				return $saved;
			}
			$result['post_id'] = (int) $post->ID;
		} else {
			$copy = wp_insert_post(
				wp_slash(
					array(
						'post_type'    => $post->post_type,
						'post_status'  => 'draft',
						'post_title'   => $post->post_title . ' (core blocks)',
						'post_content' => $content,
						'post_parent'  => $post->post_parent,
					)
				),
				true
			);
			if ( is_wp_error( $copy ) ) {
				return $copy;
			}
			$template = get_post_meta( $post->ID, '_wp_page_template', true );
			if ( $template ) {
				update_post_meta( $copy, '_wp_page_template', $template );
			}
			$result['post_id'] = (int) $copy;
		}
		$result['edit_url'] = admin_url( 'post.php?post=' . $result['post_id'] . '&action=edit' );
		return $result;
	}
}
