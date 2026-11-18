<?php
/**
 * Fully editable, server-rendered specimen/product explorer.
 *
 * @package TFV\Studio
 *
 * @var array $attributes Native Gutenberg block attributes.
 */

defined( 'ABSPATH' ) || exit;

$tfv_a          = wp_parse_args(
	$attributes,
	array(
		'heading'           => 'Entdecken Sie die Sammlung',
		'intro'             => '',
		'searchLabel'       => 'Suche',
		'searchPlaceholder' => 'Name oder Beschreibung suchen',
		'categoryLabel'     => 'Kategorie',
		'allLabel'          => 'Alle Kategorien',
		'detailLabel'       => 'Mehr erfahren',
		'emptyLabel'        => 'Keine passenden Einträge gefunden.',
		'resultsLabel'      => 'Treffer',
		'disclaimer'        => '',
		'items'             => array(),
	)
);
$tfv_entries    = array();
$tfv_categories = array();

foreach ( array_slice( (array) $tfv_a['items'], 0, 100 ) as $tfv_entry ) {
	if ( ! is_array( $tfv_entry ) ) {
		continue;
	}
	$tfv_item      = array(
		'name'        => sanitize_text_field( (string) ( isset( $tfv_entry['name'] ) ? $tfv_entry['name'] : '' ) ),
		'category'    => sanitize_text_field( (string) ( isset( $tfv_entry['category'] ) ? $tfv_entry['category'] : '' ) ),
		'description' => sanitize_textarea_field( (string) ( isset( $tfv_entry['description'] ) ? $tfv_entry['description'] : '' ) ),
		'priceLabel'  => sanitize_text_field( (string) ( isset( $tfv_entry['priceLabel'] ) ? $tfv_entry['priceLabel'] : '' ) ),
		'credit'      => sanitize_text_field( (string) ( isset( $tfv_entry['credit'] ) ? $tfv_entry['credit'] : '' ) ),
		'imageId'     => absint( isset( $tfv_entry['imageId'] ) ? $tfv_entry['imageId'] : 0 ),
		'imageUrl'    => esc_url_raw( (string) ( isset( $tfv_entry['imageUrl'] ) ? $tfv_entry['imageUrl'] : '' ) ),
		'imageAlt'    => sanitize_text_field( (string) ( isset( $tfv_entry['imageAlt'] ) ? $tfv_entry['imageAlt'] : '' ) ),
	);
	$tfv_entries[] = $tfv_item;
	if ( '' !== $tfv_item['category'] ) {
		$tfv_categories[ $tfv_item['category'] ] = true;
	}
}
$tfv_categories = array_keys( $tfv_categories );
sort( $tfv_categories, SORT_NATURAL | SORT_FLAG_CASE );

$tfv_uid     = wp_unique_id( 'tfv-collection-' );
$tfv_wrapper = get_block_wrapper_attributes( array( 'class' => 'tfv-collection-explorer' ) );

echo '<section ' . $tfv_wrapper . ' data-tfv-collection-explorer>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- WordPress block wrapper attributes.
echo '<header class="tfv-collection-explorer__header"><h2>' . esc_html( $tfv_a['heading'] ) . '</h2><p>' . esc_html( $tfv_a['intro'] ) . '</p></header>';
echo '<div class="tfv-collection-explorer__filters" role="search">';
echo '<label for="' . esc_attr( $tfv_uid . 'search' ) . '">' . esc_html( $tfv_a['searchLabel'] );
echo '<input type="search" id="' . esc_attr( $tfv_uid . 'search' ) . '" data-tfv-search placeholder="' . esc_attr( $tfv_a['searchPlaceholder'] ) . '" /></label>';
echo '<label for="' . esc_attr( $tfv_uid . 'category' ) . '">' . esc_html( $tfv_a['categoryLabel'] );
echo '<select id="' . esc_attr( $tfv_uid . 'category' ) . '" data-tfv-category><option value="">' . esc_html( $tfv_a['allLabel'] ) . '</option>';
foreach ( $tfv_categories as $tfv_category ) {
	echo '<option value="' . esc_attr( $tfv_category ) . '">' . esc_html( $tfv_category ) . '</option>';
}
echo '</select></label>';
echo '<p data-tfv-results data-tfv-label="' . esc_attr( $tfv_a['resultsLabel'] ) . '" role="status" aria-live="polite"></p>';
echo '</div><div class="tfv-collection-explorer__grid">';
foreach ( $tfv_entries as $tfv_item ) {
	$tfv_search = $tfv_item['name'] . ' ' . $tfv_item['description'] . ' ' . $tfv_item['category'];
	echo '<article class="tfv-collection-explorer__card" data-tfv-entry data-tfv-category="' . esc_attr( $tfv_item['category'] ) . '" data-tfv-search="' . esc_attr( $tfv_search ) . '">';
	$tfv_img = '';
	if ( $tfv_item['imageId'] && wp_attachment_is_image( $tfv_item['imageId'] ) ) {
		$tfv_img = wp_get_attachment_image(
			$tfv_item['imageId'],
			'medium_large',
			false,
			array(
				'alt'     => $tfv_item['imageAlt'],
				'loading' => 'lazy',
			)
		);
	} elseif ( $tfv_item['imageUrl'] ) {
		$tfv_img = '<img src="' . esc_url( $tfv_item['imageUrl'] ) . '" alt="' . esc_attr( $tfv_item['imageAlt'] ) . '" loading="lazy" />';
	}
	if ( $tfv_img ) {
		echo '<div class="tfv-collection-explorer__image">' . $tfv_img . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Media API or safely escaped img element.
	}
	if ( $tfv_item['category'] ) {
		echo '<p class="tfv-collection-explorer__category">' . esc_html( $tfv_item['category'] ) . '</p>';
	}
	echo '<h3>' . esc_html( $tfv_item['name'] ) . '</h3>';
	if ( $tfv_item['priceLabel'] ) {
		echo '<p><strong>' . esc_html( $tfv_item['priceLabel'] ) . '</strong></p>';
	}
	echo '<details class="tfv-collection-explorer__detail"><summary>' . esc_html( $tfv_a['detailLabel'] ) . '</summary>';
	echo '<p>' . nl2br( esc_html( $tfv_item['description'] ) ) . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped text with trusted line break markup.
	if ( $tfv_item['credit'] ) {
		echo '<p class="tfv-collection-explorer__credit">' . esc_html( $tfv_item['credit'] ) . '</p>';
	}
	echo '</details></article>';
}
echo '</div>';
echo '<p data-tfv-empty hidden>' . esc_html( $tfv_a['emptyLabel'] ) . '</p>';
echo '<p class="tfv-collection-explorer__notice">' . esc_html( $tfv_a['disclaimer'] ) . '</p>';
echo '</section>';
