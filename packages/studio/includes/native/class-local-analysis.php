<?php
/**
 * Local analysis algorithms for bounded caller-supplied data.
 *
 * @package TFV\Studio
 */

namespace TFV\Studio\Native;

defined( 'ABSPATH' ) || exit;

/** No file paths, network requests, database queries or content writes. */
final class Local_Analysis {

	/**
	 * List the stable local tool contracts.
	 *
	 * @return array Tool contracts.
	 */
	public static function catalogue() {
		return array(
			'csvdata_inspect_delimiter'                    => array(
				'description' => 'Determine candidate delimiter from consistent record widths; no import.',
				'fields'      => array( 'csv' => 's' ),
			),
			'csvdata_inspect_encoding'                     => array(
				'description' => 'Inspect supplied base64 bytes for UTF BOM and valid UTF-8; ambiguous legacy encodings remain unknown.',
				'fields'      => array( 'base64' => 's' ),
			),
			'csvdata_profile_columns'                      => array(
				'description' => 'Count empty/nonempty/distinct values for each header in a supplied CSV.',
				'fields'      => array( 'csv' => 's' ),
			),
			'csvdata_infer_column_types'                   => array(
				'description' => 'Infer observed boolean, integer, number or text types; preserve leading-zero identifiers as text.',
				'fields'      => array( 'csv' => 's' ),
			),
			'csvdata_detect_duplicate_keys'                => array(
				'description' => 'Find repeated nonempty values in an explicitly selected CSV key column.',
				'fields'      => array(
					'csv' => 's',
					'key' => 's',
				),
			),
			'csvdata_detect_missing_required_columns'      => array(
				'description' => 'Compare required header names against supplied CSV headers.',
				'fields'      => array(
					'csv'      => 's',
					'required' => 'a',
				),
			),
			'csvdata_validate_column_mapping'              => array(
				'description' => 'Validate a source-to-target column mapping for missing sources and duplicate targets.',
				'fields'      => array(
					'csv'     => 's',
					'mapping' => 'o',
				),
			),
			'csvdata_preview_row_transform'                => array(
				'description' => 'Preview mapped rows, without saving; reject missing source or duplicate target mappings.',
				'fields'      => array(
					'csv'     => 's',
					'mapping' => 'o',
				),
			),
			'csvdata_quarantine_invalid_rows'              => array(
				'description' => 'Identify rows missing required values; returns row numbers and reasons, not a persisted quarantine.',
				'fields'      => array(
					'csv'      => 's',
					'required' => 'a',
				),
			),
			'csvdata_generate_import_checkpoint'           => array(
				'description' => 'Generate a deterministic checkpoint fingerprint for supplied CSV and next row; no persisted import session.',
				'fields'      => array(
					'csv'      => 's',
					'next_row' => 'i',
				),
			),
			'colorqa_calculate_relative_luminance'         => array(
				'description' => 'WCAG relative luminance of an opaque sRGB hex color.',
				'fields'      => array( 'color' => 's' ),
			),
			'colorqa_calculate_palette_contrast_matrix'    => array(
				'description' => 'Pairwise WCAG contrast ratios for up to 32 opaque sRGB hex colors.',
				'fields'      => array( 'colors' => 'a' ),
			),
			'colorqa_convert_color_spaces'                 => array(
				'description' => 'Convert opaque sRGB hex to RGB, linear RGB and OKLab coordinates.',
				'fields'      => array( 'color' => 's' ),
			),
			'colorqa_detect_out_of_gamut_colors'           => array(
				'description' => 'Check supplied OKLab triples for sRGB gamut before clipping.',
				'fields'      => array( 'colors' => 'a' ),
			),
			'colorqa_preview_oklch_palette_steps'          => array(
				'description' => 'Generate constant chroma/hue OKLCH lightness steps, reporting gamut failures without clipping.',
				'fields'      => array(
					'lightness' => 'a',
					'chroma'    => 'n',
					'hue'       => 'n',
				),
			),
			'colorqa_inspect_gradient_stop_contrast'       => array(
				'description' => 'Contrast against explicitly supplied opaque gradient stops only; not a continuous gradient or composited-background audit.',
				'fields'      => array(
					'foreground' => 's',
					'stops'      => 'a',
				),
			),
			'colorqa_validate_color_token_references'      => array(
				'description' => 'Resolve hex color tokens and {token} references, reporting missing references and cycles.',
				'fields'      => array( 'tokens' => 'o' ),
			),
			'colorqa_compare_palette_perceptual_distance'  => array(
				'description' => 'Compute Euclidean OKLab distance between two opaque sRGB colors.',
				'fields'      => array(
					'first'  => 's',
					'second' => 's',
				),
			),
			'colorqa_preview_color_token_aliases'          => array(
				'description' => 'Create explicit semantic token aliases for a supplied palette; reject invalid aliases.',
				'fields'      => array(
					'tokens'  => 'o',
					'aliases' => 'o',
				),
			),
			'geodata_validate_geojson_geometry'            => array(
				'description' => 'Validate supported GeoJSON geometry structure and coordinate dimensions (not topology).',
				'fields'      => array( 'geojson' => 'o' ),
			),
			'geodata_inspect_geojson_properties'           => array(
				'description' => 'Inventory property keys and observed JSON value types of supplied GeoJSON features.',
				'fields'      => array( 'geojson' => 'o' ),
			),
			'geodata_preview_marker_dataset'               => array(
				'description' => 'Extract Point features as bounded marker records; no geocoding or tile request.',
				'fields'      => array( 'geojson' => 'o' ),
			),
			'geodata_preview_polyline_dataset'             => array(
				'description' => 'Extract LineString and MultiLineString coordinates from validated input.',
				'fields'      => array( 'geojson' => 'o' ),
			),
			'geodata_preview_polygon_dataset'              => array(
				'description' => 'Extract Polygon and MultiPolygon rings; ring closure checked, topology not checked.',
				'fields'      => array( 'geojson' => 'o' ),
			),
			'geodata_calculate_dataset_bounds'             => array(
				'description' => 'Compute naive min/max longitude and latitude; antimeridian wrapping is not inferred.',
				'fields'      => array( 'geojson' => 'o' ),
			),
			'geodata_validate_coordinate_ranges'           => array(
				'description' => 'Validate supplied longitude/latitude pairs against WGS84 ranges.',
				'fields'      => array( 'positions' => 'a' ),
			),
			'geodata_detect_duplicate_locations'           => array(
				'description' => 'Find repeated coordinates among Point features at a chosen decimal precision.',
				'fields'      => array(
					'geojson'  => 'o',
					'decimals' => 'i',
				),
			),
			'geodata_preview_map_accessible_list'          => array(
				'description' => 'Produce a text-only marker list with labels and coordinates, no interactive map generated.',
				'fields'      => array( 'geojson' => 'o' ),
			),
			'geodata_export_geojson_collection'            => array(
				'description' => 'Wrap supplied validated GeoJSON features or geometry as a FeatureCollection.',
				'fields'      => array( 'geojson' => 'o' ),
			),
			'captionqa_parse_srt_cues'                     => array(
				'description' => 'Parse plain-text SRT cue identifiers, times and text; reject unsupported timing syntax.',
				'fields'      => array( 'text' => 's' ),
			),
			'captionqa_parse_vtt_cues'                     => array(
				'description' => 'Parse WebVTT text cues and supported timing; reject STYLE/REGION blocks and cue settings instead of silently losing them.',
				'fields'      => array( 'text' => 's' ),
			),
			'captionqa_validate_cue_sequence'              => array(
				'description' => 'Check supplied cue records for nonpositive durations and decreasing starts.',
				'fields'      => array( 'cues' => 'a' ),
			),
			'captionqa_detect_overlapping_cues'            => array(
				'description' => 'Find intersecting time intervals in supplied cue records.',
				'fields'      => array( 'cues' => 'a' ),
			),
			'captionqa_detect_caption_reading_speed'       => array(
				'description' => 'Calculate Unicode characters per second for positive-duration cues and flag above supplied threshold.',
				'fields'      => array(
					'cues'    => 'a',
					'max_cps' => 'n',
				),
			),
			'captionqa_detect_caption_line_length'         => array(
				'description' => 'Flag plain-text cue lines above the selected Unicode character count.',
				'fields'      => array(
					'cues'      => 'a',
					'max_chars' => 'i',
				),
			),
			'captionqa_detect_missing_speaker_labels'      => array(
				'description' => 'Heuristically flag cues without an explicit SPEAKER: prefix or WebVTT voice tag; speaker changes not inferred.',
				'fields'      => array( 'cues' => 'a' ),
			),
			'captionqa_preview_caption_time_shift'         => array(
				'description' => 'Shift cue timestamps by a signed millisecond offset; reject negative or invalid resulting intervals.',
				'fields'      => array(
					'cues'      => 'a',
					'offset_ms' => 'i',
				),
			),
			'captionqa_preview_srt_to_vtt'                 => array(
				'description' => 'Convert supported plain SRT cues into WebVTT without writing a file.',
				'fields'      => array( 'text' => 's' ),
			),
			'captionqa_preview_vtt_to_srt'                 => array(
				'description' => 'Convert supported plain WebVTT cues into SRT; reject unsupported metadata.',
				'fields'      => array( 'text' => 's' ),
			),
			'captionqa_preview_transcript_html'            => array(
				'description' => 'Render escaped plain cue text as timestamped paragraphs, no active markup.',
				'fields'      => array( 'cues' => 'a' ),
			),
			'structured_inspect_jsonld_nodes'              => array(
				'description' => 'Enumerate supplied JSON-LD graph nodes, types and IDs without dereferencing context or URLs.',
				'fields'      => array( 'document' => 'o' ),
			),
			'structured_validate_jsonld_context'           => array(
				'description' => 'Check top-level JSON-LD context for recognized Schema.org URLs; custom contexts are not resolved.',
				'fields'      => array( 'document' => 'o' ),
			),
			'structured_validate_jsonld_type_names'        => array(
				'description' => 'Check node type identifiers for valid lexical form; not a full Schema.org vocabulary validator.',
				'fields'      => array( 'document' => 'o' ),
			),
			'structured_detect_duplicate_entity_ids'       => array(
				'description' => 'Find repeated explicit @id values in a supplied graph; repeats can be legal JSON-LD merges.',
				'fields'      => array( 'document' => 'o' ),
			),
			'structured_validate_breadcrumb_schema'        => array(
				'description' => 'Check BreadcrumbList item positions and required names; no search engine eligibility claim.',
				'fields'      => array( 'node' => 'o' ),
			),
			'structured_validate_organization_schema'      => array(
				'description' => 'Check basic Organization node type, name and optional HTTP(S) URL shape; does not validate rich-result eligibility.',
				'fields'      => array( 'node' => 'o' ),
			),
			'structured_validate_local_business_schema'    => array(
				'description' => 'Check a LocalBusiness node name and structured address presence, without address lookup.',
				'fields'      => array( 'node' => 'o' ),
			),
			'structured_validate_article_schema'           => array(
				'description' => 'Check Article headline and ISO calendar dates, without verifying publication facts.',
				'fields'      => array( 'node' => 'o' ),
			),
			'structured_validate_product_schema'           => array(
				'description' => 'Check a basic Product name and presence of an Offer or aggregateRating; no merchant eligibility guarantee.',
				'fields'      => array( 'node' => 'o' ),
			),
			'structured_validate_offer_schema'             => array(
				'description' => 'Check Offer price and three-letter currency syntax; no currency registry or tax verification.',
				'fields'      => array( 'node' => 'o' ),
			),
			'structured_validate_event_schema'             => array(
				'description' => 'Check Event name, start date and presence of location, without checking real event availability.',
				'fields'      => array( 'node' => 'o' ),
			),
			'structured_validate_faq_schema'               => array(
				'description' => 'Check FAQPage question and accepted-answer structures; does not imply Google display eligibility.',
				'fields'      => array( 'node' => 'o' ),
			),
			'structured_validate_recipe_schema'            => array(
				'description' => 'Check Recipe name, ingredient list and instructions presence; no nutrition inference.',
				'fields'      => array( 'node' => 'o' ),
			),
			'structured_preview_schema_graph_merge'        => array(
				'description' => 'Merge supplied graph nodes only when repeated IDs have compatible nonconflicting properties; no external contexts.',
				'fields'      => array(
					'first'  => 'o',
					'second' => 'o',
				),
			),
			'structured_export_structured_data_findings'   => array(
				'description' => 'Export basic node count, explicit type and ID coverage for a supplied JSON-LD graph.',
				'fields'      => array( 'document' => 'o' ),
			),
			'themejson_validate_schema'                    => array(
				'description' => 'Validate theme.json version and top-level section shapes, not the complete WordPress JSON schema.',
				'fields'      => array( 'theme' => 'o' ),
			),
			'themejson_diff_theme_layers'                  => array(
				'description' => 'Report changed JSON leaf paths between two supplied theme.json layers; does not emulate WordPress merge precedence.',
				'fields'      => array(
					'before' => 'o',
					'after'  => 'o',
				),
			),
			'themejson_inspect_spacing_scale'              => array(
				'description' => 'Inspect declared spacing size presets and spacingScale settings from supplied theme.json.',
				'fields'      => array( 'theme' => 'o' ),
			),
			'themejson_inspect_typography_scale'           => array(
				'description' => 'Inspect declared font size presets and their size values; no rendered typography measurement.',
				'fields'      => array( 'theme' => 'o' ),
			),
			'themejson_inspect_palette_collisions'         => array(
				'description' => 'Find duplicate palette slugs and exact repeated opaque hex colors in supplied presets.',
				'fields'      => array( 'theme' => 'o' ),
			),
			'themejson_audit_font_fallbacks'               => array(
				'description' => 'Identify fontFamily preset strings lacking a recognized generic CSS fallback; static heuristic only.',
				'fields'      => array( 'theme' => 'o' ),
			),
			'themejson_export_style_token_map'             => array(
				'description' => 'Extract declared color, spacing, font size and font family preset values into an origin-neutral token map.',
				'fields'      => array( 'theme' => 'o' ),
			),
			'themejson_audit_unused_presets'               => array(
				'description' => 'Compare declared preset slugs with supplied explicit used token keys; does not crawl site content.',
				'fields'      => array(
					'theme' => 'o',
					'used'  => 'a',
				),
			),
			'releaseqa_inspect_package_manifest'           => array(
				'description' => 'Inspect caller-supplied file manifest counts, paths, and declared byte sizes; no disk access.',
				'fields'      => array( 'files' => 'a' ),
			),
			'releaseqa_audit_archive_paths'                => array(
				'description' => 'Check supplied archive member names for traversal, absolute paths and ambiguous separators; does not open archives or inspect symlinks.',
				'fields'      => array( 'paths' => 'a' ),
			),
			'releaseqa_audit_archive_duplicate_files'      => array(
				'description' => 'Find duplicate and case-insensitive colliding supplied archive member names.',
				'fields'      => array( 'paths' => 'a' ),
			),
			'releaseqa_audit_build_artifact_hashes'        => array(
				'description' => 'Compare supplied SHA-256 digest strings against expected digests; does not hash remote files.',
				'fields'      => array(
					'expected' => 'o',
					'actual'   => 'o',
				),
			),
			'releaseqa_audit_version_consistency'          => array(
				'description' => 'Compare explicit version declarations in supplied manifest fields.',
				'fields'      => array( 'versions' => 'o' ),
			),
			'releaseqa_audit_asset_manifest'               => array(
				'description' => 'Compare declared asset path references against supplied package file inventory.',
				'fields'      => array(
					'assets' => 'a',
					'files'  => 'a',
				),
			),
			'releaseqa_audit_source_map_exposure'          => array(
				'description' => 'Find source map filenames in supplied public asset manifest; no HTTP exposure test.',
				'fields'      => array( 'paths' => 'a' ),
			),
			'releaseqa_audit_debug_artifacts'              => array(
				'description' => 'Flag common debug/log/test artifact names in supplied file inventory; not a secrets scanner.',
				'fields'      => array( 'paths' => 'a' ),
			),
			'releaseqa_preview_release_diff'               => array(
				'description' => 'Compare two supplied file manifests using paths and SHA-256 digests, no binary or Git access.',
				'fields'      => array(
					'before' => 'a',
					'after'  => 'a',
				),
			),
			'releaseqa_audit_build_reproducibility'        => array(
				'description' => 'Compare supplied build file manifests by path, size and digest; no independent rebuild is performed.',
				'fields'      => array(
					'first'  => 'a',
					'second' => 'a',
				),
			),
			'dataviz_infer_numeric_series'                 => array(
				'description' => 'Inspect supplied row objects and identify columns with finite numeric values; do not coerce numeric strings.',
				'fields'      => array( 'rows' => 'a' ),
			),
			'dataviz_validate_chart_data'                  => array(
				'description' => 'Validate bounded chart label count, unique series names and equal-length finite numeric series.',
				'fields'      => array(
					'labels' => 'a',
					'series' => 'a',
				),
			),
			'dataviz_preview_line_chart'                   => array(
				'description' => 'Render a local escaped SVG line chart from supplied labels and numeric series.',
				'fields'      => array(
					'labels' => 'a',
					'series' => 'a',
				),
			),
			'dataviz_preview_bar_chart'                    => array(
				'description' => 'Render a grouped SVG bar chart, preserving negative values relative to zero.',
				'fields'      => array(
					'labels' => 'a',
					'series' => 'a',
				),
			),
			'dataviz_preview_scatter_chart'                => array(
				'description' => 'Render a local SVG scatterplot of supplied numeric x/y point pairs.',
				'fields'      => array( 'points' => 'a' ),
			),
			'dataviz_preview_stacked_chart'                => array(
				'description' => 'Render a local stacked SVG bar chart for nonnegative series; reject negative values.',
				'fields'      => array(
					'labels' => 'a',
					'series' => 'a',
				),
			),
			'dataviz_preview_doughnut_chart'               => array(
				'description' => 'Render a local SVG doughnut chart for nonnegative labeled values with a positive total.',
				'fields'      => array(
					'labels' => 'a',
					'values' => 'a',
				),
			),
			'dataviz_preview_data_table'                   => array(
				'description' => 'Render escaped HTML table markup from bounded column labels and scalar row cells.',
				'fields'      => array(
					'headers' => 'a',
					'rows'    => 'a',
				),
			),
			'dataviz_preview_accessible_chart_summary'     => array(
				'description' => 'Summarize supplied chart series with minimum, maximum, first/last and labeled extrema; no causal claims.',
				'fields'      => array(
					'labels' => 'a',
					'series' => 'a',
				),
			),
			'dataviz_validate_chart_label_units'           => array(
				'description' => 'Check explicitly declared series units for missing or mixed units; mixed units require separate axes or conversion.',
				'fields'      => array(
					'labels' => 'a',
					'series' => 'a',
				),
			),
			'assetbuild_detect_circular_module_imports'    => array(
				'description' => 'Detect cycles in a supplied module adjacency graph; does not parse source files.',
				'fields'      => array( 'graph' => 'o' ),
			),
			'assetbuild_detect_unresolved_imports'         => array(
				'description' => 'Find dependency targets absent from a supplied module graph; external modules must be explicitly listed.',
				'fields'      => array(
					'graph'    => 'o',
					'external' => 'a',
				),
			),
			'assetbuild_preview_content_hash_filenames'    => array(
				'description' => 'Preview digest-derived asset filenames using supplied content bytes; no files renamed.',
				'fields'      => array( 'assets' => 'o' ),
			),
			'assetbuild_preview_asset_dependency_manifest' => array(
				'description' => 'Build deterministic dependency-first load order from supplied acyclic graph; reject missing dependencies.',
				'fields'      => array( 'graph' => 'o' ),
			),
			'assetbuild_validate_asset_public_paths'       => array(
				'description' => 'Validate supplied public asset URLs against a local absolute-path policy; no URL fetched.',
				'fields'      => array( 'paths' => 'a' ),
			),
			'assetbuild_export_bundle_analysis'            => array(
				'description' => 'Aggregate caller-supplied bundle size metadata and dependency edges, reporting missing nodes and cycles; no bundler executed.',
				'fields'      => array(
					'graph' => 'o',
					'sizes' => 'o',
				),
			),
			'semanticlocal_validate_embedding_input_limits' => array(
				'description' => 'Check text against a supplied Unicode character limit; model tokenization is not performed.',
				'fields'      => array(
					'text'      => 's',
					'max_chars' => 'i',
				),
			),
			'semanticlocal_preview_content_chunking'       => array(
				'description' => 'Split supplied UTF-8 text into bounded overlapping codepoint chunks; no model or index accessed.',
				'fields'      => array(
					'text'          => 's',
					'chunk_chars'   => 'i',
					'overlap_chars' => 'i',
				),
			),
			'semanticlocal_preview_heading_aware_chunking' => array(
				'description' => 'Split Markdown ATX-heading sections into bounded chunks retaining heading labels; ignores headings in fenced code blocks.',
				'fields'      => array(
					'text'          => 's',
					'chunk_chars'   => 'i',
					'overlap_chars' => 'i',
				),
			),
			'semanticlocal_compare_chunk_overlap_settings' => array(
				'description' => 'Compare chunk counts and duplicated codepoint budgets for two supplied overlap settings.',
				'fields'      => array(
					'text'           => 's',
					'chunk_chars'    => 'i',
					'first_overlap'  => 'i',
					'second_overlap' => 'i',
				),
			),
			'design_generate_fluid_typography'             => array(
				'description' => 'Calculate a CSS clamp() interpolating two pixel sizes between supplied viewport widths; converts bounds to rem at 16px reference.',
				'fields'      => array(
					'min_px'       => 'n',
					'max_px'       => 'n',
					'min_viewport' => 'n',
					'max_viewport' => 'n',
				),
			),
			'design_create_css_grid_system'                => array(
				'description' => 'Generate scoped CSS grid rules with configurable columns, gap, breakpoint and mobile fallback; no styles installed.',
				'fields'      => array(
					'class_name'    => 's',
					'columns'       => 'i',
					'gap_px'        => 'i',
					'breakpoint_px' => 'i',
				),
			),
			'staticweb_preview_static_url_rewrite'         => array(
				'description' => 'Preview root-relative URL mapping into static index.html or flat .html paths; preserve query/fragment separately, no content writes.',
				'fields'      => array(
					'routes' => 'a',
					'mode'   => 's',
				),
			),
			'staticweb_validate_static_relative_links'     => array(
				'description' => 'Resolve relative and root-relative links against a supplied static file inventory; only supplied paths checked.',
				'fields'      => array(
					'source' => 's',
					'links'  => 'a',
					'files'  => 'a',
				),
			),
			'staticweb_validate_static_external_links'     => array(
				'description' => 'Validate supplied external HTTP(S) URL syntax and reject userinfo; no reachability or redirect check.',
				'fields'      => array( 'urls' => 'a' ),
			),
			'staticweb_validate_static_canonical_urls'     => array(
				'description' => 'Check supplied page-to-canonical mapping for valid HTTP(S) canonical URLs, same host, and repeated targets; no crawl.',
				'fields'      => array(
					'canonicals' => 'o',
					'host'       => 's',
				),
			),
			'csvdata_export_rejected_rows'                 => array(
				'description' => 'Export explicitly selected CSV data record numbers as CSV, neutralizing formula-like cells; no file saved.',
				'fields'      => array(
					'csv'  => 's',
					'rows' => 'a',
				),
			),
		);
	}
	/**
	 * Validate bounded arguments, run one named analysis, and bound its JSON result.
	 *
	 * @param mixed $name Stable operation name.
	 * @param array $a Validated operation arguments.
	 * @return mixed Result of the local operation.
	 * @throws \InvalidArgumentException If the supplied input is invalid or exceeds an operation limit.
	 * @throws \RuntimeException If the supplied input is invalid or exceeds an operation limit.
	 */
	public static function run( $name, array $a ) {
		$spec = self::catalogue()[ $name ] ?? null;
		if ( ! $spec || array_diff_key( $a, $spec['fields'] ) || array_diff_key( $spec['fields'], $a ) ) {
			throw new \InvalidArgumentException( 'Unknown operation or missing/unknown input.' );
		}
		$json = self::encode_json( $a );
		if ( ! is_string( $json ) || strlen( $json ) > 262144 ) {
			throw new \InvalidArgumentException( 'Input must be JSON-compatible and at most 256 KiB.' );
		}
		foreach ( $spec['fields'] as $key => $type ) {
			$v     = $a[ $key ];
			$valid = ( 's' === $type && is_string( $v ) ) || ( 'n' === $type && self::number( $v ) ) || ( 'i' === $type && is_int( $v ) ) || ( 'b' === $type && is_bool( $v ) ) || ( 'a' === $type && is_array( $v ) && array_values( $v ) === $v && count( $v ) <= 1000 ) || ( 'o' === $type && is_array( $v ) && ( ! $v || array_values( $v ) !== $v ) && count( $v ) <= 1000 );
			if ( ! $valid ) {
				throw new \InvalidArgumentException( 'Invalid argument type or size.' );
			}
		}
		$out     = self::dispatch( $name, $a );
		$encoded = self::encode_json( $out );
		if ( ! is_string( $encoded ) || strlen( $encoded ) > 524288 ) {
			throw new \RuntimeException( 'Output exceeds safe size or cannot be encoded.' );
		}
		return $out;
	}
	/**
	 * Dispatch a validated operation to its local algorithm.
	 *
	 * @param mixed $name Stable operation name.
	 * @param array $a Validated operation arguments.
	 * @return mixed Result of the local operation.
	 * @throws \InvalidArgumentException If the supplied input is invalid or exceeds an operation limit.
	 */
	private static function dispatch( $name, array $a ) {
		switch ( $name ) {
			case 'csvdata_inspect_delimiter':
				$scores = array();
				foreach ( array( ',', ';', "\t", '|' ) as $delimiter ) {
					try {
						$rows = self::csv( $a['csv'], $delimiter );
					} catch ( \InvalidArgumentException $e ) {
						$scores[ $delimiter ] = 0;
						continue;
					} $widths             = array_map( 'count', $rows );
					$scores[ $delimiter ] = count( $widths ) > 1 && 1 === count( array_unique( $widths ) ) ? $widths[0] : 0;
				} arsort( $scores );
				$best    = max( $scores );
				$matches = array_keys( $scores, $best, true );
				return array(
					'delimiter' => $best > 1 && 1 === count( $matches ) ? $matches[0] : null,
					'scores'    => $scores,
				);
			case 'csvdata_inspect_encoding':
				$bytes = self::decode_base64( $a['base64'] );
				if ( false === $bytes ) {
					throw new \InvalidArgumentException( 'Invalid base64.' );
				} $bom = "\xef\xbb\xbf" === substr( $bytes, 0, 3 ) ? 'UTF-8' : ( "\xff\xfe" === substr( $bytes, 0, 2 ) ? 'UTF-16LE' : ( "\xfe\xff" === substr( $bytes, 0, 2 ) ? 'UTF-16BE' : null ) );
				return array(
					'bom'        => $bom,
					'valid_utf8' => 1 === preg_match( '//u', $bytes ),
					'bytes'      => strlen( $bytes ),
				);
			case 'csvdata_profile_columns':
				list($headers, $rows) = self::table( $a['csv'] );
				$out                  = array();
				foreach ( $headers as $i => $h ) {
					$values    = array_column( $rows, $i );
					$nonempty  = array_values(
						array_filter(
							$values,
							static function ( $v ) {
								return '' !== $v;
							}
						)
					);
					$out[ $h ] = array(
						'empty'    => count( $values ) - count( $nonempty ),
						'nonempty' => count( $nonempty ),
						'distinct' => count( array_unique( $nonempty, SORT_STRING ) ),
					);
				} return array(
					'rows'    => count( $rows ),
					'columns' => $out,
				);
				case 'csvdata_infer_column_types':
					list($headers, $rows) = self::table( $a['csv'] );
					$out                  = array();
					foreach ( $headers as $i => $h ) {
						$types = array();
						foreach ( array_column( $rows, $i ) as $v ) {
							if ( '' === $v ) {
								continue;
							}$types[] = preg_match( '/^(?:0|-?[1-9][0-9]*)$/D', $v ) ? 'integer' : ( preg_match( '/^-?(?:0|[1-9][0-9]*)\.[0-9]+$/D', $v ) ? 'number' : ( in_array( strtolower( $v ), array( 'true', 'false' ), true ) ? 'boolean' : 'text' ) );
						}$types    = array_values( array_unique( $types ) );
						$out[ $h ] = ! $types ? 'empty' : ( 1 === count( $types ) ? $types[0] : ( array_diff( $types, array( 'integer', 'number' ) ) ? 'mixed' : 'number' ) );
					}return array( 'types' => $out );
				case 'csvdata_detect_duplicate_keys':
					list($h, $rows) = self::table( $a['csv'] );
					$i              = self::column( $h, $a['key'] );
					$seen           = array();
					$dupes          = array();
					foreach ( $rows as $j => $row ) {
						$v = $row[ $i ];
						if ( '' === $v ) {
							continue;
						}$k = 'k:' . $v;
						if ( isset( $seen[ $k ] ) ) {
							$dupes[] = array(
								'first_row'     => $seen[ $k ],
								'duplicate_row' => $j + 2,
							);
						} else {
							$seen[ $k ] = $j + 2;
						}
					}return array( 'duplicates' => $dupes );
				case 'csvdata_detect_missing_required_columns':
					list($h, $rows) = self::table( $a['csv'] );
					self::strings( $a['required'] );
					return array( 'missing' => array_values( array_diff( $a['required'], $h ) ) );
				case 'csvdata_validate_column_mapping':
					list($h, $rows) = self::table( $a['csv'] );
					self::strings( array_values( $a['mapping'] ) );
					$missing    = array_values( array_diff( array_keys( $a['mapping'] ), $h ) );
					$duplicates = array_keys(
						array_filter(
							array_count_values( array_values( $a['mapping'] ) ),
							static function ( $n ) {
								return $n > 1;
							}
						)
					);
					return array(
						'valid'             => ! $missing && ! $duplicates,
						'missing_sources'   => $missing,
						'duplicate_targets' => $duplicates,
					);
				case 'csvdata_preview_row_transform':
					list($h, $rows) = self::table( $a['csv'] );
					self::strings( array_values( $a['mapping'] ) );
					if ( count( array_unique( $a['mapping'] ) ) !== count( $a['mapping'] ) ) {
						throw new \InvalidArgumentException( 'Duplicate targets.' );
					}$out = array();
					foreach ( array_slice( $rows, 0, 100 ) as $row ) {
						$v = array();
						foreach ( $a['mapping'] as $source => $target ) {
							$v[ $target ] = $row[ self::column( $h, $source ) ];
						}$out[] = $v;
					}return array(
						'preview'   => $out,
						'truncated' => count( $rows ) > 100,
					);
					case 'csvdata_quarantine_invalid_rows':
						list($h, $rows) = self::table( $a['csv'] );
						self::strings( $a['required'] );
						$indices = array();
						foreach ( $a['required'] as $key ) {
							$indices[ $key ] = self::column( $h, $key );
						}$bad = array();
						foreach ( $rows as $i => $row ) {
							$missing = array();
							foreach ( $indices as $key => $j ) {
								if ( '' === trim( $row[ $j ] ) ) {
									$missing[] = $key;
								}
							}if ( $missing ) {
								$bad[] = array(
									'row'     => $i + 2,
									'missing' => $missing,
								);
							}
						}return array(
							'rejected'       => $bad,
							'accepted_count' => count( $rows ) - count( $bad ),
						);
						case 'csvdata_generate_import_checkpoint':
							list($h, $rows) = self::table( $a['csv'] );
							if ( $a['next_row'] < 2 || $a['next_row'] > count( $rows ) + 2 ) {
								throw new \InvalidArgumentException( 'Checkpoint outside CSV.' );
							}return array(
								'sha256'    => hash( 'sha256', $a['csv'] ),
								'next_row'  => $a['next_row'],
								'row_count' => count( $rows ),
							);
							case 'colorqa_calculate_relative_luminance':
								return array( 'luminance' => self::lum( self::rgb( $a['color'] ) ) );
							case 'colorqa_calculate_palette_contrast_matrix':
								self::strings( $a['colors'], 32 );
								$matrix = array();
								foreach ( $a['colors'] as $x ) {
									$row = array();
									foreach ( $a['colors'] as $y ) {
										$row[] = self::contrast( self::rgb( $x ), self::rgb( $y ) );
									}$matrix[] = $row;
								}return array(
									'colors' => $a['colors'],
									'ratios' => $matrix,
								);
								case 'colorqa_convert_color_spaces':
									$rgb = self::rgb( $a['color'] );
									return array(
										'srgb'       => $rgb,
										'linear_rgb' => self::linear( $rgb ),
										'oklab'      => self::oklab( $rgb ),
									);
								case 'colorqa_detect_out_of_gamut_colors':
									$out = array();
									foreach ( $a['colors'] as $i => $c ) {
										self::numbers( $c, 3 );
										if ( 3 !== count( $c ) ) {
											throw new \InvalidArgumentException( 'OKLab triple required.' );
										}$rgb = self::inverse_oklab( $c );
										if ( min( $rgb ) < -1e-8 || max( $rgb ) > 1 + 1e-8 ) {
											$out[] = $i;
										}
									}return array( 'outside_indices' => $out );
								case 'colorqa_preview_oklch_palette_steps':
									self::numbers( $a['lightness'], 32 );
									if ( $a['chroma'] < 0 || $a['chroma'] > 0.5 ) {
										throw new \InvalidArgumentException( 'Chroma outside supported range.' );
									}$out = array();
									foreach ( $a['lightness'] as $l ) {
										if ( $l < 0 || $l > 1 ) {
											throw new \InvalidArgumentException( 'Lightness must be 0..1.' );
										}$c    = $a['chroma'];
										$h     = deg2rad( $a['hue'] );
										$rgb   = self::inverse_oklab( array( $l, $c * cos( $h ), $c * sin( $h ) ) );
										$out[] = array(
											'lightness' => $l,
											'hex'       => min( $rgb ) < -1e-8 || max( $rgb ) > 1 + 1e-8 ? null : self::hex_linear( $rgb ),
										);
									}return array( 'steps' => $out );
								case 'colorqa_inspect_gradient_stop_contrast':
									self::strings( $a['stops'], 32 );
									if ( ! $a['stops'] ) {
										throw new \InvalidArgumentException( 'Provide stops.' );
									}$ratios = array();
									foreach ( $a['stops'] as $stop ) {
										$ratios[] = self::contrast( self::rgb( $a['foreground'] ), self::rgb( $stop ) );
									}return array(
										'ratios'          => $ratios,
										'minimum_sampled' => min( $ratios ),
									);
									case 'colorqa_validate_color_token_references':
										return self::tokens( $a['tokens'] );
									case 'colorqa_compare_palette_perceptual_distance':
										$x = self::oklab( self::rgb( $a['first'] ) );
										$y = self::oklab( self::rgb( $a['second'] ) );
										return array( 'delta_e_ok' => sqrt( pow( $x[0] - $y[0], 2 ) + pow( $x[1] - $y[1], 2 ) + pow( $x[2] - $y[2], 2 ) ) );
									case 'colorqa_preview_color_token_aliases':
										$tokens = $a['tokens'];
										foreach ( $a['aliases'] as $key => $target ) {
											if ( isset( $tokens[ $key ] ) || ! is_string( $target ) ) {
												throw new \InvalidArgumentException( 'Conflicting or invalid alias.' );
											}$tokens[ $key ] = '{' . $target . '}';
										}return self::tokens( $tokens );
									case 'geodata_validate_geojson_geometry':
										$g = self::geo( $a['geojson'] );
										return array(
											'valid' => true,
											'position_count' => count( $g['positions'] ),
											'geometry_count' => count( $g['geometries'] ),
										);
									case 'geodata_inspect_geojson_properties':
										$g   = self::geo( $a['geojson'] );
										$out = array();
										foreach ( $g['features'] as $f ) {
											foreach ( $f['properties'] ?? array() as $key => $value ) {
												$out[ $key ][] = gettype( $value );
											}
										}foreach ( $out as &$types ) {
											$types = array_values( array_unique( $types ) );
										}unset( $types );
										return array( 'properties' => $out );
									case 'geodata_preview_marker_dataset':
										return array( 'markers' => self::markers( $a['geojson'] ) );
									case 'geodata_preview_polyline_dataset':
										$g   = self::geo( $a['geojson'] );
										$out = array();
										foreach ( $g['geometries'] as $v ) {
											if ( 'LineString' === $v['type'] ) {
												$out[] = $v['coordinates'];
											}if ( 'MultiLineString' === $v['type'] ) {
												$out = array_merge( $out, $v['coordinates'] );
											}
										}return array( 'lines' => $out );
									case 'geodata_preview_polygon_dataset':
										$g   = self::geo( $a['geojson'] );
										$out = array();
										foreach ( $g['geometries'] as $v ) {
											if ( 'Polygon' === $v['type'] ) {
												$out[] = $v['coordinates'];
											}if ( 'MultiPolygon' === $v['type'] ) {
												$out = array_merge( $out, $v['coordinates'] );
											}
										}return array( 'polygons' => $out );
									case 'geodata_calculate_dataset_bounds':
										$p = self::geo( $a['geojson'] )['positions'];
										if ( ! $p ) {
											return array( 'bounds' => null );
										}return array( 'bounds' => array( min( array_column( $p, 0 ) ), min( array_column( $p, 1 ) ), max( array_column( $p, 0 ) ), max( array_column( $p, 1 ) ) ) );
									case 'geodata_validate_coordinate_ranges':
										$bad = array();
										foreach ( $a['positions'] as $i => $p ) {
											try {
												self::position( $p );
											} catch ( \InvalidArgumentException $e ) {
												$bad[] = $i;
											}
										}return array(
											'valid' => ! $bad,
											'invalid_indices' => $bad,
										);
										case 'geodata_detect_duplicate_locations':
											if ( $a['decimals'] < 0 || $a['decimals'] > 7 ) {
												throw new \InvalidArgumentException( 'decimals must be 0..7.' );
											}$seen = array();
											$out   = array();
											foreach ( self::markers( $a['geojson'] ) as $m ) {
												$k = number_format( $m['longitude'], $a['decimals'], '.', '' ) . ',' . number_format( $m['latitude'], $a['decimals'], '.', '' );
												if ( isset( $seen[ $k ] ) ) {
													$out[] = array(
														'first'     => $seen[ $k ],
														'duplicate' => $m['index'],
													);
												} else {
													$seen[ $k ] = $m['index'];
												}
											}return array( 'duplicates' => $out );
										case 'geodata_preview_map_accessible_list':
											$list = array();
											foreach ( self::markers( $a['geojson'] ) as $m ) {
												$list[] = array(
													'label' => $m['label'],
													'coordinates' => array( $m['latitude'], $m['longitude'] ),
												);
											}return array( 'items' => $list );
										case 'geodata_export_geojson_collection':
											$g = self::geo( $a['geojson'] );
											return array(
												'collection' => array(
													'type' => 'FeatureCollection',
													'features' => $g['features'],
												),
											);
										case 'captionqa_parse_srt_cues':
											return array( 'cues' => self::cues( $a['text'], 'srt' ) );
										case 'captionqa_parse_vtt_cues':
											return array( 'cues' => self::cues( $a['text'], 'vtt' ) );
										case 'captionqa_validate_cue_sequence':
											$c      = self::cue_records( $a['cues'] );
											$issues = array();
											$prev   = -1;
											foreach ( $c as $i => $v ) {
												if ( $v['end_ms'] <= $v['start_ms'] ) {
													$issues[] = array(
														'index' => $i,
														'issue' => 'nonpositive_duration',
													);
												}if ( $v['start_ms'] < $prev ) {
													$issues[] = array(
														'index' => $i,
														'issue' => 'decreasing_start',
													);
												}$prev = $v['start_ms'];
											}return array(
												'valid'  => ! $issues,
												'issues' => $issues,
											);
											case 'captionqa_detect_overlapping_cues':
												$c   = self::cue_records( $a['cues'] );
												$out = array();
												foreach ( $c as $i => $x ) {
													foreach ( array_slice( $c, $i + 1, null, true ) as $j => $y ) {
														$overlap = min( $x['end_ms'], $y['end_ms'] ) - max( $x['start_ms'], $y['start_ms'] );
														if ( $overlap > 0 ) {
															$out[] = array(
																'first'      => $i,
																'second'     => $j,
																'overlap_ms' => $overlap,
															);
														}if ( count( $out ) >= 5000 ) {
															return array(
																'overlaps'  => $out,
																'truncated' => true,
															);
														}
													}
												}return array(
													'overlaps'  => $out,
													'truncated' => false,
												);
												case 'captionqa_detect_caption_reading_speed':
													if ( $a['max_cps'] <= 0 ) {
														throw new \InvalidArgumentException( 'Positive threshold required.' );
													}$out = array();
													foreach ( self::cue_records( $a['cues'] ) as $i => $v ) {
														$d   = $v['end_ms'] - $v['start_ms'];
														$cps = $d > 0 ? self::chars( trim( self::caption_text( $v['text'] ) ) ) * 1000 / $d : null;
														if ( null === $cps || $cps > $a['max_cps'] ) {
															$out[] = array(
																'index' => $i,
																'cps'   => $cps,
															);
														}
													}return array( 'flagged' => $out );
												case 'captionqa_detect_caption_line_length':
													if ( $a['max_chars'] < 1 || $a['max_chars'] > 1000 ) {
														throw new \InvalidArgumentException( 'Invalid threshold.' );
													}$out = array();
													foreach ( self::cue_records( $a['cues'] ) as $i => $v ) {
														foreach ( explode( "\n", self::caption_text( $v['text'] ) ) as $j => $line ) {
															$n = self::chars( $line );
															if ( $n > $a['max_chars'] ) {
																$out[] = array(
																	'index'      => $i,
																	'line'       => $j + 1,
																	'characters' => $n,
																);
															}
														}
													}return array( 'flagged' => $out );
												case 'captionqa_detect_missing_speaker_labels':
													$out = array();
													foreach ( self::cue_records( $a['cues'] ) as $i => $v ) {
														if ( ! preg_match( '/^(?:<v[ \t]+[^>]+>|[\p{L}\p{N} _-]{1,40}:)/u', trim( $v['text'] ) ) ) {
															$out[] = $i;
														}
													}return array(
														'unlabelled_indices' => $out,
														'heuristic'          => true,
													);
													case 'captionqa_preview_caption_time_shift':
														$out = self::cue_records( $a['cues'] );
														if ( abs( $a['offset_ms'] ) > 86400000 ) {
															throw new \InvalidArgumentException( 'Offset out of range.' );
														}foreach ( $out as &$v ) {
															$v['start_ms'] += $a['offset_ms'];
															$v['end_ms']   += $a['offset_ms'];
															if ( $v['start_ms'] < 0 || $v['end_ms'] <= $v['start_ms'] ) {
																throw new \InvalidArgumentException( 'Invalid shifted interval.' );
															}
														}unset( $v );
														return array( 'cues' => $out );
													case 'captionqa_preview_srt_to_vtt':
														return array( 'vtt' => self::format_cues( self::cues( $a['text'], 'srt' ), 'vtt' ) );
													case 'captionqa_preview_vtt_to_srt':
														return array( 'srt' => self::format_cues( self::cues( $a['text'], 'vtt' ), 'srt' ) );
													case 'captionqa_preview_transcript_html':
														$html = '';
														foreach ( self::cue_records( $a['cues'] ) as $v ) {
															$html .= '<p><time>' . self::timecode( $v['start_ms'], '.' ) . '</time> ' . htmlspecialchars( $v['text'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8' ) . '</p>';
														}return array( 'html' => $html );
													case 'structured_inspect_jsonld_nodes':
														$out = array();
														foreach ( self::ld_nodes( $a['document'] ) as $n ) {
															$out[] = array(
																'type' => $n['@type'] ?? null,
																'id'   => $n['@id'] ?? null,
															);
														}return array( 'nodes' => $out );
													case 'structured_validate_jsonld_context':
														$v     = $a['document']['@context'] ?? null;
														$known = array( 'https://schema.org', 'https://schema.org/', 'http://schema.org', 'http://schema.org/' );
														return array(
															'recognized' => is_string( $v ) && in_array( $v, $known, true ),
															'context'    => $v,
														);
													case 'structured_validate_jsonld_type_names':
														$issues = array();
														foreach ( self::ld_nodes( $a['document'] ) as $i => $n ) {
															$types = $n['@type'] ?? null;
															if ( is_string( $types ) ) {
																$types = array( $types );
															}if ( ! is_array( $types ) || ! $types ) {
																$issues[] = $i;
																continue;
															}foreach ( $types as $t ) {
																if ( ! is_string( $t ) || ! preg_match( '/^[A-Za-z][A-Za-z0-9]*(?:[:._-][A-Za-z0-9]+)*$/D', $t ) ) {
																	$issues[] = $i;
																	break;
																}
															}
														}return array( 'invalid_node_indices' => $issues );
													case 'structured_detect_duplicate_entity_ids':
														$seen = array();
														$out  = array();
														foreach ( self::ld_nodes( $a['document'] ) as $i => $n ) {
															$id = $n['@id'] ?? null;
															if ( ! is_string( $id ) || '' === $id ) {
																continue;
															}if ( isset( $seen[ $id ] ) ) {
																$out[] = array(
																	'id'     => $id,
																	'first'  => $seen[ $id ],
																	'repeat' => $i,
																);
															} else {
																$seen[ $id ] = $i;
															}
														}return array( 'repeated_ids' => $out );
													case 'structured_validate_breadcrumb_schema':
														$n      = $a['node'];
														$errors = self::ld_required( $n, 'BreadcrumbList', array( 'itemListElement' ) );
														$items  = $n['itemListElement'] ?? null;
														if ( ! is_array( $items ) || ! $items || array_values( $items ) !== $items ) {
															$errors[] = 'itemListElement must be a nonempty list';
														} else {
															foreach ( $items as $i => $item ) {
																if ( ! is_array( $item ) || ( $item['@type'] ?? null ) !== 'ListItem' || ( $item['position'] ?? null ) !== $i + 1 || ! is_string( $item['name'] ?? null ) || '' === trim( $item['name'] ) ) {
																	$errors[] = 'Invalid ListItem at index ' . $i;
																}
															}
														}return array(
															'valid'  => ! $errors,
															'errors' => $errors,
														);
														case 'structured_validate_organization_schema':
															$n      = $a['node'];
															$errors = self::ld_required( $n, 'Organization', array( 'name' ) );
															self::ld_string( $n, 'name', $errors );
															self::ld_url( $n, 'url', $errors );
															return array(
																'valid'  => ! $errors,
																'errors' => $errors,
															);
														case 'structured_validate_local_business_schema':
															$n      = $a['node'];
															$errors = self::ld_required( $n, 'LocalBusiness', array( 'name', 'address' ) );
															self::ld_string( $n, 'name', $errors );
															$address = $n['address'] ?? null;
															if ( ! is_array( $address ) || ( $address['@type'] ?? null ) !== 'PostalAddress' ) {
																$errors[] = 'Expected PostalAddress object';
															} else {
																foreach ( array( 'streetAddress', 'addressLocality' ) as $key ) {
																	self::ld_string( $address, $key, $errors );
																}
															}return array(
																'valid'  => ! $errors,
																'errors' => $errors,
															);
															case 'structured_validate_article_schema':
																$n      = $a['node'];
																$errors = self::ld_required( $n, 'Article', array( 'headline', 'datePublished' ) );
																self::ld_string( $n, 'headline', $errors );
																foreach ( array( 'datePublished', 'dateModified' ) as $k ) {
																	if ( isset( $n[ $k ] ) && ! self::iso_date( $n[ $k ] ) ) {
																		$errors[] = 'Invalid ' . $k;
																	}
																}return array(
																	'valid'  => ! $errors,
																	'errors' => $errors,
																);
																case 'structured_validate_product_schema':
																	$n      = $a['node'];
																	$errors = self::ld_required( $n, 'Product', array( 'name' ) );
																	self::ld_string( $n, 'name', $errors );
																	if ( ! isset( $n['offers'] ) && ! isset( $n['aggregateRating'] ) && ! isset( $n['review'] ) ) {
																		$errors[] = 'No offers, review or aggregateRating supplied';
																	}return array(
																		'valid'  => ! $errors,
																		'errors' => $errors,
																	);
																	case 'structured_validate_offer_schema':
																		$n      = $a['node'];
																		$errors = self::ld_required( $n, 'Offer', array( 'price', 'priceCurrency' ) );
																		$p      = $n['price'] ?? null;
																		if ( ! ( self::number( $p ) && $p >= 0 ) && ! ( is_string( $p ) && preg_match( '/^\d+(?:\.\d+)?$/D', $p ) ) ) {
																			$errors[] = 'Invalid nonnegative price';
																		}if ( ! is_string( $n['priceCurrency'] ?? null ) || ! preg_match( '/^[A-Z]{3}$/D', $n['priceCurrency'] ) ) {
																			$errors[] = 'Invalid currency syntax';
																		}return array(
																			'valid'  => ! $errors,
																			'errors' => $errors,
																		);
																		case 'structured_validate_event_schema':
																			$n      = $a['node'];
																			$errors = self::ld_required( $n, 'Event', array( 'name', 'startDate', 'location' ) );
																			self::ld_string( $n, 'name', $errors );
																			if ( ! self::iso_date( $n['startDate'] ?? null ) ) {
																				$errors[] = 'Invalid startDate';
																			}if ( isset( $n['endDate'] ) && ! self::iso_date( $n['endDate'] ) ) {
																				$errors[] = 'Invalid endDate';
																			}return array(
																				'valid'  => ! $errors,
																				'errors' => $errors,
																			);
																			case 'structured_validate_faq_schema':
																				$n      = $a['node'];
																				$errors = self::ld_required( $n, 'FAQPage', array( 'mainEntity' ) );
																				$items  = $n['mainEntity'] ?? null;
																				if ( ! is_array( $items ) || ! $items || array_values( $items ) !== $items ) {
																					$errors[] = 'Expected question list';
																				} else {
																					foreach ( $items as $i => $q ) {
																						if ( ! is_array( $q ) || ( $q['@type'] ?? null ) !== 'Question' || ! is_string( $q['name'] ?? null ) || '' === trim( $q['name'] ) || ( $q['acceptedAnswer']['@type'] ?? null ) !== 'Answer' || ! is_string( $q['acceptedAnswer']['text'] ?? null ) || '' === trim( $q['acceptedAnswer']['text'] ) ) {
																							$errors[] = 'Invalid question/answer at ' . $i;
																						}
																					}
																				}return array(
																					'valid'  => ! $errors,
																					'errors' => $errors,
																				);
																				case 'structured_validate_recipe_schema':
																					$n      = $a['node'];
																					$errors = self::ld_required( $n, 'Recipe', array( 'name', 'recipeIngredient', 'recipeInstructions' ) );
																					self::ld_string( $n, 'name', $errors );
																					try {
																						self::strings( $n['recipeIngredient'] ?? null );
																						if ( ! $n['recipeIngredient'] ) {
																							$errors[] = 'No ingredients';
																						}
																					} catch ( \InvalidArgumentException $e ) {
																						$errors[] = 'Invalid ingredients';
																					}$instructions = $n['recipeInstructions'] ?? null;
																					if ( ! ( is_string( $instructions ) && '' !== trim( $instructions ) ) && ! ( is_array( $instructions ) && $instructions ) ) {
																						$errors[] = 'Missing instructions';
																					}return array(
																						'valid'  => ! $errors,
																						'errors' => $errors,
																					);
																					case 'structured_preview_schema_graph_merge':
																						$nodes     = array();
																						$idx       = array();
																						$conflicts = array();
																						foreach ( array( $a['first'], $a['second'] ) as $doc ) {
																							if ( isset( $doc['@context'] ) && ! in_array( $doc['@context'], array( 'https://schema.org', 'https://schema.org/' ), true ) ) {
																								throw new \InvalidArgumentException( 'Unsupported graph context.' );
																							}
																						}foreach ( array_merge( self::ld_nodes( $a['first'] ), self::ld_nodes( $a['second'] ) ) as $n ) {
																							$id = $n['@id'] ?? null;
																							if ( ! is_string( $id ) || ! isset( $idx[ $id ] ) ) {
																								if ( is_string( $id ) ) {
																									$idx[ $id ] = count( $nodes );
																								}$nodes[] = $n;
																								continue;
																							}$i = $idx[ $id ];
																							foreach ( $n as $k => $v ) {
																								if ( array_key_exists( $k, $nodes[ $i ] ) && $nodes[ $i ][ $k ] !== $v ) {
																									$conflicts[] = array(
																										'id'       => $id,
																										'property' => $k,
																									);
																								} else {
																									$nodes[ $i ][ $k ] = $v;
																								}
																							}
																						}return array(
																							'ready'     => ! $conflicts,
																							'conflicts' => $conflicts,
																							'graph'     => $conflicts ? null : array(
																								'@context' => 'https://schema.org',
																								'@graph'   => $nodes,
																							),
																						);
																						case 'structured_export_structured_data_findings':
																							$nodes        = self::ld_nodes( $a['document'] );
																							$missing_type = array();
																							$missing_id   = array();
																							foreach ( $nodes as $i => $n ) {
																								if ( empty( $n['@type'] ) ) {
																									$missing_type[] = $i;
																								}if ( empty( $n['@id'] ) ) {
																									$missing_id[] = $i;
																								}
																							}return array(
																								'node_count'   => count( $nodes ),
																								'without_type' => $missing_type,
																								'without_id'   => $missing_id,
																								'scope'        => 'Structural inventory only',
																							);
																							case 'themejson_validate_schema':
																								$t      = $a['theme'];
																								$errors = array();
																								if ( ! in_array( $t['version'] ?? null, array( 1, 2, 3 ), true ) ) {
																									$errors[] = 'Unsupported or missing version';
																								}foreach ( array( 'settings', 'styles', 'customTemplates', 'templateParts', 'patterns' ) as $k ) {
																									if ( isset( $t[ $k ] ) && ! is_array( $t[ $k ] ) ) {
																										$errors[] = 'Invalid section ' . $k;
																									}
																								}return array(
																									'valid'  => ! $errors,
																									'errors' => $errors,
																									'scope'  => 'Basic shape only',
																								);
																								case 'themejson_diff_theme_layers':
																									$x   = self::flatten( $a['before'] );
																									$y   = self::flatten( $a['after'] );
																									$out = array();
																									foreach ( array_unique( array_merge( array_keys( $x ), array_keys( $y ) ) ) as $k ) {
																										if ( ! array_key_exists( $k, $x ) || ! array_key_exists( $k, $y ) || $x[ $k ] !== $y[ $k ] ) {
																											$out[] = array(
																												'path'   => $k,
																												'change' => ! array_key_exists( $k, $x ) ? 'added' : ( ! array_key_exists( $k, $y ) ? 'removed' : 'changed' ),
																											);
																										}
																									}return array( 'changes' => $out );
																								case 'themejson_inspect_spacing_scale':
																									$s = $a['theme']['settings']['spacing'] ?? array();
																									if ( ! is_array( $s ) ) {
																										throw new \InvalidArgumentException( 'Invalid spacing settings.' );
																									}return array(
																										'presets'       => self::presets( $s['spacingSizes'] ?? array(), 'size' ),
																										'spacing_scale' => $s['spacingScale'] ?? null,
																									);
																									case 'themejson_inspect_typography_scale':
																										return array( 'presets' => self::presets( $a['theme']['settings']['typography']['fontSizes'] ?? array(), 'size' ) );
																									case 'themejson_inspect_palette_collisions':
																										$p      = self::presets( $a['theme']['settings']['color']['palette'] ?? array(), 'color' );
																										$slugs  = array_column( $p, 'slug' );
																										$values = array();
																										foreach ( $p as $row ) {
																											if ( preg_match( '/^#[0-9a-f]{6}$/iD', $row['value'] ) ) {
																												$values[] = strtolower( $row['value'] );
																											}
																										}return array(
																											'duplicate_slugs'      => self::duplicates( $slugs ),
																											'duplicate_hex_colors' => self::duplicates( $values ),
																										);
																										case 'themejson_audit_font_fallbacks':
																											$out = array();
																											foreach ( self::presets( $a['theme']['settings']['typography']['fontFamilies'] ?? array(), 'fontFamily' ) as $p ) {
																												if ( ! preg_match( '/(?:^|,)\s*(?:serif|sans-serif|monospace|cursive|fantasy|system-ui|ui-serif|ui-sans-serif|ui-monospace|ui-rounded|emoji|math|fangsong)\s*$/iD', $p['value'] ) ) {
																													$out[] = $p['slug'];
																												}
																											}return array( 'missing_generic_fallback' => $out );
																										case 'themejson_export_style_token_map':
																											$t   = $a['theme']['settings'] ?? array();
																											$out = array();
																											foreach ( array(
																												'color'       => array( $t['color']['palette'] ?? array(), 'color' ),
																												'spacing'     => array( $t['spacing']['spacingSizes'] ?? array(), 'size' ),
																												'font-size'   => array( $t['typography']['fontSizes'] ?? array(), 'size' ),
																												'font-family' => array( $t['typography']['fontFamilies'] ?? array(), 'fontFamily' ),
																											) as $k => $v ) {
																												foreach ( self::presets( $v[0], $v[1] ) as $p ) {
																													$key = $k . '.' . $p['slug'];
																													if ( isset( $out[ $key ] ) ) {
																														throw new \InvalidArgumentException( 'Duplicate token slug.' );
																													}$out[ $key ] = $p['value'];
																												}
																											}return array( 'tokens' => $out );
																										case 'themejson_audit_unused_presets':
																											self::strings( $a['used'] );
																											$tokens = self::run( 'themejson_export_style_token_map', array( 'theme' => $a['theme'] ) )['tokens'];
																											return array( 'not_in_supplied_usage' => array_values( array_diff( array_keys( $tokens ), $a['used'] ) ) );
																										case 'releaseqa_inspect_package_manifest':
																											$f     = self::files( $a['files'] );
																											$bytes = 0;
																											foreach ( $f as $v ) {
																												$bytes += $v['bytes'] ?? 0;
																											}return array(
																												'files'          => count( $f ),
																												'declared_bytes' => $bytes,
																												'missing_sizes'  => count( $f ) - count( array_column( $f, 'bytes' ) ),
																											);
																											case 'releaseqa_audit_archive_paths':
																												self::strings( $a['paths'] );
																												$bad = array();
																												foreach ( $a['paths'] as $i => $p ) {
																													if ( ! self::safe_path( $p ) ) {
																														$bad[] = $i;
																													}
																												}return array(
																													'unsafe_indices' => $bad,
																													'valid'          => ! $bad,
																												);
																												case 'releaseqa_audit_archive_duplicate_files':
																													self::strings( $a['paths'] );
																													$fold = array_map( 'strtolower', $a['paths'] );
																													return array(
																														'exact_duplicates'    => self::duplicates( $a['paths'] ),
																														'casefold_duplicates' => self::duplicates( $fold ),
																													);
																												case 'releaseqa_audit_build_artifact_hashes':
																													$bad     = array();
																													$missing = array();
																													foreach ( $a['expected'] as $k => $v ) {
																														if ( ! is_string( $v ) || ! preg_match( '/^[0-9a-f]{64}$/iD', $v ) ) {
																															throw new \InvalidArgumentException( 'Invalid expected SHA-256.' );
																														}if ( ! array_key_exists( $k, $a['actual'] ) ) {
																															$missing[] = $k;
																															continue;
																														}$actual = $a['actual'][ $k ];
																														if ( ! is_string( $actual ) || ! preg_match( '/^[0-9a-f]{64}$/iD', $actual ) || ! hash_equals( strtolower( $v ), strtolower( $actual ) ) ) {
																															$bad[] = $k;
																														}
																													}return array(
																														'match'      => ! $bad && ! $missing,
																														'mismatch'   => $bad,
																														'missing'    => $missing,
																														'unexpected' => array_values( array_diff( array_keys( $a['actual'] ), array_keys( $a['expected'] ) ) ),
																													);
																													case 'releaseqa_audit_version_consistency':
																														self::strings( array_values( $a['versions'] ) );
																														if ( count( $a['versions'] ) < 2 ) {
																															throw new \InvalidArgumentException( 'At least two versions required.' );
																														}return array(
																															'consistent' => 1 === count( array_unique( $a['versions'] ) ),
																															'versions'   => $a['versions'],
																														);
																														case 'releaseqa_audit_asset_manifest':
																															self::strings( $a['assets'] );
																															self::strings( $a['files'] );
																															return array( 'missing' => array_values( array_diff( $a['assets'], $a['files'] ) ) );
																														case 'releaseqa_audit_source_map_exposure':
																															self::strings( $a['paths'] );
																															return array(
																																'source_maps' => array_values(
																																	array_filter(
																																		$a['paths'],
																																		static function ( $p ) {
																																			return 1 === preg_match( '/\.map$/iD', $p );
																																		}
																																	)
																																),
																															);
																														case 'releaseqa_audit_debug_artifacts':
																															self::strings( $a['paths'] );
																															$out = array();
																															foreach ( $a['paths'] as $p ) {
																																if ( preg_match( '~(?:^|/)(?:debug\.log|\.env(?:\.[^/]+)?|tests?|coverage|phpunit\.xml(?:\.dist)?)(?:/|$)|\.(?:log|bak)$~i', $p ) ) {
																																	$out[] = $p;
																																}
																															}return array( 'candidates' => $out );
																														case 'releaseqa_preview_release_diff':
																															$x       = self::file_map( $a['before'] );
																															$y       = self::file_map( $a['after'] );
																															$changed = array();
																															foreach ( array_intersect_key( $x, $y ) as $p => $v ) {
																																if ( ! isset( $v['sha256'], $y[ $p ]['sha256'] ) ) {
																																	continue;
																																}if ( $v['sha256'] !== $y[ $p ]['sha256'] ) {
																																	$changed[] = $p;
																																}
																															}return array(
																																'added'          => array_values( array_diff( array_keys( $y ), array_keys( $x ) ) ),
																																'removed'        => array_values( array_diff( array_keys( $x ), array_keys( $y ) ) ),
																																'changed_hashes' => $changed,
																															);
																															case 'releaseqa_audit_build_reproducibility':
																																$x       = self::file_map( $a['first'] );
																																$y       = self::file_map( $a['second'] );
																																$missing = array();
																																foreach ( array_merge( array_values( $x ), array_values( $y ) ) as $v ) {
																																	if ( ! isset( $v['sha256'], $v['bytes'] ) ) {
																																		$missing[] = $v['path'];
																																	}
																																}ksort( $x );
																																ksort( $y );
																																$norm = static function ( $map ) {
																																	return array_map(
																																		static function ( $v ) {
																																					return array( $v['sha256'] ?? null, $v['bytes'] ?? null );
																																		},
																																		$map
																																	);
																																};
																																return array(
																																	'declared_files_match' => ! $missing && $norm( $x ) === $norm( $y ),
																																	'missing_metadata'     => array_values( array_unique( $missing ) ),
																																	'rebuild_performed'    => false,
																																);
																															case 'dataviz_infer_numeric_series':
																																$keys = array();
																																foreach ( $a['rows'] as $row ) {
																																	if ( ! is_array( $row ) || ( $row && array_values( $row ) === $row ) ) {
																																		throw new \InvalidArgumentException( 'Row object required.' );
																																	}foreach ( $row as $k => $v ) {
																																		$keys[ $k ] = true;
																																	}
																																}$out = array();
																																foreach ( array_keys( $keys ) as $k ) {
																																	$numeric = 0;
																																	$missing = 0;
																																	$other   = 0;
																																	foreach ( $a['rows'] as $row ) {
																																		if ( ! array_key_exists( $k, $row ) || null === $row[ $k ] ) {
																																			++$missing;
																																		} elseif ( self::number( $row[ $k ] ) ) {
																																			++$numeric;
																																		} else {
																																			++$other;
																																		}
																																	}$out[ $k ] = array(
																																		'numeric'           => $numeric,
																																		'missing'           => $missing,
																																		'other'             => $other,
																																		'is_numeric_series' => $numeric > 0 && 0 === $other,
																																	);
																																}return array( 'columns' => $out );
																															case 'dataviz_validate_chart_data':
																																$c = self::chart_data( $a['labels'], $a['series'] );
																																return array(
																																	'valid'  => true,
																																	'labels' => count( $c['labels'] ),
																																	'series' => count( $c['series'] ),
																																);
																															case 'dataviz_preview_line_chart':
																																return array( 'svg' => self::chart_svg( 'line', self::chart_data( $a['labels'], $a['series'] ) ) );
																															case 'dataviz_preview_bar_chart':
																																return array( 'svg' => self::chart_svg( 'bar', self::chart_data( $a['labels'], $a['series'] ) ) );
																															case 'dataviz_preview_scatter_chart':
																																return array( 'svg' => self::scatter_svg( $a['points'] ) );
																															case 'dataviz_preview_stacked_chart':
																																return array( 'svg' => self::chart_svg( 'stacked', self::chart_data( $a['labels'], $a['series'] ) ) );
																															case 'dataviz_preview_doughnut_chart':
																																return array( 'svg' => self::doughnut_svg( $a['labels'], $a['values'] ) );
																															case 'dataviz_preview_data_table':
																																self::strings( $a['headers'], 20 );
																																if ( ! $a['headers'] || count( $a['rows'] ) > 100 ) {
																																	throw new \InvalidArgumentException( 'Invalid table size.' );
																																}$html = '<table><thead><tr>';
																																foreach ( $a['headers'] as $h ) {
																																	$html .= '<th scope="col">' . self::html( $h ) . '</th>';
																																}$html .= '</tr></thead><tbody>';
																																foreach ( $a['rows'] as $row ) {
																																	if ( ! is_array( $row ) || array_values( $row ) !== $row || count( $row ) !== count( $a['headers'] ) ) {
																																		throw new \InvalidArgumentException( 'Row width mismatch.' );
																																	}$html .= '<tr>';
																																	foreach ( $row as $v ) {
																																		if ( ! is_scalar( $v ) && null !== $v ) {
																																			throw new \InvalidArgumentException( 'Scalar table cells required.' );
																																		}$html .= '<td>' . self::html( null === $v ? '' : (string) $v ) . '</td>';
																																	}$html .= '</tr>';
																																}return array( 'html' => $html . '</tbody></table>' );
																															case 'dataviz_preview_accessible_chart_summary':
																																$c   = self::chart_data( $a['labels'], $a['series'] );
																																$out = array();
																																foreach ( $c['series'] as $s ) {
																																	$v     = $s['values'];
																																	$min   = min( $v );
																																	$max   = max( $v );
																																	$out[] = array(
																																		'name'      => $s['name'],
																																		'min'       => $min,
																																		'max'       => $max,
																																		'min_label' => $c['labels'][ array_search( $min, $v, true ) ],
																																		'max_label' => $c['labels'][ array_search( $max, $v, true ) ],
																																		'first'     => $v[0],
																																		'last'      => $v[ count( $v ) - 1 ],
																																		'unit'      => $s['unit'] ?? null,
																																	);
																																}return array( 'series' => $out );
																															case 'dataviz_validate_chart_label_units':
																																$c       = self::chart_data( $a['labels'], $a['series'] );
																																$units   = array();
																																$missing = array();
																																foreach ( $c['series'] as $s ) {
																																	if ( ! isset( $s['unit'] ) || '' === trim( $s['unit'] ) ) {
																																		$missing[] = $s['name'];
																																	} else {
																																		$units[] = $s['unit'];
																																	}
																																}$units = array_values( array_unique( $units ) );
																																return array(
																																	'single_unit' => ! $missing && 1 === count( $units ),
																																	'units'       => $units,
																																	'missing'     => $missing,
																																);
																															case 'assetbuild_detect_circular_module_imports':
																																return array( 'cycles' => self::graph_cycles( self::graph( $a['graph'] ) ) );
																															case 'assetbuild_detect_unresolved_imports':
																																$g = self::graph( $a['graph'] );
																																self::strings( $a['external'] );
																																$out = array();
																																foreach ( $g as $module => $deps ) {
																																	foreach ( $deps as $dep ) {
																																		if ( ! array_key_exists( $dep, $g ) && ! in_array( $dep, $a['external'], true ) ) {
																																			$out[] = array(
																																				'module'  => $module,
																																				'missing' => $dep,
																																			);
																																		}
																																	}
																																}return array( 'unresolved' => $out );
																															case 'assetbuild_preview_content_hash_filenames':
																																$out = array();
																																foreach ( $a['assets'] as $p => $v ) {
																																	if ( ! self::safe_path( $p ) || ! is_string( $v ) ) {
																																		throw new \InvalidArgumentException( 'Invalid path or content.' );
																																	}$digest = hash( 'sha256', $v );
																																	$pos     = strrpos( $p, '.' );
																																	$slash   = strrpos( $p, '/' );
																																	if ( false === $pos || ( false !== $slash && $pos < $slash ) ) {
																																		$name = $p . '.' . substr( $digest, 0, 12 );
																																	} else {
																																		$name = substr( $p, 0, $pos ) . '.' . substr( $digest, 0, 12 ) . substr( $p, $pos );
																																	}$out[ $p ] = array(
																																		'filename' => $name,
																																		'sha256'   => $digest,
																																	);
																																}return array( 'mapping' => $out );
																															case 'assetbuild_preview_asset_dependency_manifest':
																																$g = self::graph( $a['graph'] );
																																if ( self::graph_cycles( $g ) ) {
																																	throw new \InvalidArgumentException( 'Circular dependency.' );
																																}$seen = array();
																																$out   = array();
																																$visit = static function ( $key ) use ( &$visit, &$seen, &$out, $g ) {
																																	if ( isset( $seen[ $key ] ) ) {
																																		return;
																																	}if ( ! array_key_exists( $key, $g ) ) {
																																		throw new \InvalidArgumentException( 'Missing dependency.' );
																																	}$seen[ $key ] = true;
																																	foreach ( $g[ $key ] as $dep ) {
																																		$visit( $dep );
																																	}$out[] = $key;
																																};
																																foreach ( array_keys( $g ) as $key ) {
																																	$visit( $key );
																																}return array( 'load_order' => $out );
																															case 'assetbuild_validate_asset_public_paths':
																																self::strings( $a['paths'] );
																																$bad = array();
																																foreach ( $a['paths'] as $i => $p ) {
																																	if ( ! self::public_path( $p ) ) {
																																		$bad[] = $i;
																																	}
																																}return array(
																																	'valid'           => ! $bad,
																																	'invalid_indices' => $bad,
																																);
																																case 'assetbuild_export_bundle_analysis':
																																	$g       = self::graph( $a['graph'] );
																																	$bytes   = 0;
																																	$missing = array();
																																	$edges   = 0;
																																	foreach ( $g as $k => $deps ) {
																																		$edges += count( $deps );
																																		if ( ! isset( $a['sizes'][ $k ] ) ) {
																																			$missing[] = $k;
																																		} elseif ( ! is_int( $a['sizes'][ $k ] ) || $a['sizes'][ $k ] < 0 || $a['sizes'][ $k ] > 1000000000 ) {
																																			throw new \InvalidArgumentException( 'Invalid size.' );
																																		} else {
																																			$bytes += $a['sizes'][ $k ];
																																		}
																																	}return array(
																																		'modules'          => count( $g ),
																																		'edges'            => $edges,
																																		'known_bytes'      => $bytes,
																																		'missing_sizes'    => $missing,
																																		'cycles'           => self::graph_cycles( $g ),
																																		'bundler_executed' => false,
																																	);
																																	case 'semanticlocal_validate_embedding_input_limits':
																																		if ( $a['max_chars'] < 1 || $a['max_chars'] > 100000 ) {
																																			throw new \InvalidArgumentException( 'Invalid character limit.' );
																																		}$n = self::chars( $a['text'] );
																																		return array(
																																			'characters'   => $n,
																																			'within_limit' => $n <= $a['max_chars'],
																																			'token_count'  => null,
																																		);
																																	case 'semanticlocal_preview_content_chunking':
																																		return array( 'chunks' => self::chunks( $a['text'], $a['chunk_chars'], $a['overlap_chars'] ) );
																																	case 'semanticlocal_preview_heading_aware_chunking':
																																		return array( 'chunks' => self::heading_chunks( $a['text'], $a['chunk_chars'], $a['overlap_chars'] ) );
																																	case 'semanticlocal_compare_chunk_overlap_settings':
																																		$out = array();
																																		foreach ( array( $a['first_overlap'], $a['second_overlap'] ) as $o ) {
																																			$chunks = self::chunks( $a['text'], $a['chunk_chars'], $o );
																																			$total  = 0;
																																			foreach ( $chunks as $c ) {
																																				$total += self::chars( $c['text'] );
																																			}$out[] = array(
																																				'overlap'               => $o,
																																				'chunk_count'           => count( $chunks ),
																																				'duplicated_characters' => max( 0, $total - self::chars( $a['text'] ) ),
																																			);
																																		}return array( 'settings' => $out );
																																	case 'design_generate_fluid_typography':
																																		$min = $a['min_px'];
																																		$max = $a['max_px'];
																																		$v1  = $a['min_viewport'];
																																		$v2  = $a['max_viewport'];
																																		if ( $min < 8 || $max < $min || $max > 200 || $v1 < 200 || $v2 <= $v1 || $v2 > 5000 ) {
																																			throw new \InvalidArgumentException( 'Invalid fluid type endpoints.' );
																																		}$slope    = ( $max - $min ) / ( $v2 - $v1 );
																																		$intercept = $min - $slope * $v1;
																																		$fmt       = static function ( $v ) {
																																			return rtrim( rtrim( number_format( $v, 6, '.', '' ), '0' ), '.' );
																																		};
																																		$preferred = $fmt( $intercept / 16 ) . 'rem + ' . $fmt( $slope * 100 ) . 'vw';
																																		return array(
																																			'css'               => 'clamp(' . $fmt( $min / 16 ) . 'rem, calc(' . $preferred . '), ' . $fmt( $max / 16 ) . 'rem)',
																																			'slope_vw'          => $slope * 100,
																																			'intercept_px'      => $intercept,
																																			'reference_root_px' => 16,
																																		);
																																	case 'design_create_css_grid_system':
																																		$c = $a['class_name'];
																																		$n = $a['columns'];
																																		$g = $a['gap_px'];
																																		$b = $a['breakpoint_px'];
																																		if ( ! preg_match( '/^[a-z][a-z0-9_-]{0,63}$/D', $c ) || $n < 1 || $n > 12 || $g < 0 || $g > 100 || $b < 320 || $b > 2400 ) {
																																			throw new \InvalidArgumentException( 'Invalid grid parameters.' );
																																		}$css = '.' . $c . ' { display: grid; grid-template-columns: minmax(0, 1fr); gap: ' . $g . 'px; } @media (min-width: ' . $b . 'px) { .' . $c . ' { grid-template-columns: repeat(' . $n . ', minmax(0, 1fr)); } }';
																																		return array(
																																			'css'        => $css,
																																			'class_name' => $c,
																																		);
																																	case 'staticweb_preview_static_url_rewrite':
																																		self::strings( $a['routes'] );
																																		if ( ! in_array( $a['mode'], array( 'directory', 'flat' ), true ) ) {
																																			throw new \InvalidArgumentException( 'Invalid rewrite mode.' );
																																		}$out = array();
																																		foreach ( $a['routes'] as $p ) {
																																			if ( ! self::public_path( $p ) || false !== strpos( $p, '?' ) || false !== strpos( $p, '#' ) ) {
																																				throw new \InvalidArgumentException( 'Route must be a local path without query or fragment.' );
																																			}$q     = trim( $p, '/' );
																																			$target = '' === $q ? 'index.html' : ( 'directory' === $a['mode'] ? $q . '/index.html' : $q . '.html' );
																																			if ( in_array( $target, $out, true ) ) {
																																				throw new \InvalidArgumentException( 'Output path collision.' );
																																			}$out[ $p ] = $target;
																																		}return array( 'mapping' => $out );
																																	case 'staticweb_validate_static_relative_links':
																																		if ( ! self::safe_path( $a['source'] ) ) {
																																			throw new \InvalidArgumentException( 'Invalid source.' );
																																		}self::strings( $a['links'] );
																																		self::strings( $a['files'] );
																																		$out = array();
																																		foreach ( $a['links'] as $i => $link ) {
																																			$resolved = self::resolve_link( $a['source'], $link );
																																			if ( null === $resolved ) {
																																				$out[] = array(
																																					'index'  => $i,
																																					'status' => 'not_local',
																																				);
																																				continue;
																																			}$found = in_array( $resolved, $a['files'], true ) || in_array( rtrim( $resolved, '/' ) . '/index.html', $a['files'], true );
																																			$out[]  = array(
																																				'index'    => $i,
																																				'resolved' => $resolved,
																																				'status'   => $found ? 'present' : 'missing',
																																			);
																																		}return array( 'links' => $out );
																																	case 'staticweb_validate_static_external_links':
																																		self::strings( $a['urls'] );
																																		$bad = array();
																																		foreach ( $a['urls'] as $i => $v ) {
																																			if ( ! self::http_url( $v ) ) {
																																				$bad[] = $i;
																																			}
																																		}return array(
																																			'invalid_indices'      => $bad,
																																			'reachability_checked' => false,
																																		);
																																		case 'staticweb_validate_static_canonical_urls':
																																			$bad     = array();
																																			$targets = array();
																																			foreach ( $a['canonicals'] as $path => $url ) {
																																				if ( ! self::public_path( $path ) || ! is_string( $url ) || ! self::http_url( $url ) || strtolower( (string) self::url_parts( $url, PHP_URL_HOST ) ) !== strtolower( $a['host'] ) || null !== self::url_parts( $url, PHP_URL_FRAGMENT ) ) {
																																					$bad[] = $path;
																																				} else {
																																					$targets[] = $url;
																																				}
																																			}return array(
																																				'invalid_pages'    => $bad,
																																				'repeated_targets' => self::duplicates( $targets ),
																																				'network_checked'  => false,
																																			);
																																			case 'csvdata_export_rejected_rows':
																																				list($headers, $rows) = self::table( $a['csv'] );
																																				$selected             = array();
																																				foreach ( $a['rows'] as $i ) {
																																					if ( ! is_int( $i ) || $i < 2 || $i > count( $rows ) + 1 ) {
																																						throw new \InvalidArgumentException( 'Invalid record number.' );
																																					}$selected[ $i ] = $rows[ $i - 2 ];
																																				}ksort( $selected );
																																				$stream      = self::open_memory();
																																				$neutralized = 0;
																																				try {
																																					foreach ( array_merge( array( $headers ), array_values( $selected ) ) as $row ) {
																																						foreach ( $row as &$v ) {
																																							if ( preg_match( '/^[\s]*[=+@-]/', $v ) || preg_match( '/^[\t\r]/', $v ) ) {
																																								$v = "'" . $v;
																																								++$neutralized;
																																							}
																																						}unset( $v );
																																						fputcsv( $stream, $row, ',', '"', '' );
																																					}rewind( $stream );
																																					$text = stream_get_contents( $stream );
																																				} finally {
																																					self::close_memory( $stream );
																																				}return array(
																																					'csv'               => $text,
																																					'records'           => count( $selected ),
																																					'neutralized_cells' => $neutralized,
																																				);
																																				default:
																																					throw new \InvalidArgumentException( 'Unknown analysis.' );
		}
	}
	/**
	 * Parse a bounded UTF-8 CSV using explicit quote checks.
	 *
	 * @param mixed $text Caller-supplied text.
	 * @param mixed $delimiter Single CSV delimiter.
	 * @return mixed Result of the local operation.
	 * @throws \InvalidArgumentException If the supplied input is invalid or exceeds an operation limit.
	 */
	private static function csv( $text, $delimiter = ',' ) {
		if ( "\xef\xbb\xbf" === substr( $text, 0, 3 ) ) {
			$text = substr( $text, 3 );
		}
		if ( 1 !== preg_match( '//u', $text ) || false !== strpos( $text, "\0" ) ) {
			throw new \InvalidArgumentException( 'CSV must contain UTF-8 text without NUL.' );
		}
		self::csv_quotes( $text, $delimiter );
		$stream = self::open_memory();
		try {
			self::write_memory( $stream, $text );
			rewind( $stream );
			$rows = array();
			while ( true ) {
				$row = fgetcsv( $stream, 0, $delimiter, '"', '' );
				if ( false === $row ) {
					break;
				}
				if ( array( null ) === $row ) {
					continue;
				}
				if ( count( $row ) > 100 || count( $rows ) >= 1001 ) {
					throw new \InvalidArgumentException( 'CSV exceeds 100 columns or 1000 data records.' );
				}
				$rows[] = $row;
			}
			return $rows;
		} finally {
			self::close_memory( $stream );
		}
	}
	/**
	 * Return unique CSV headers and consistently sized records.
	 *
	 * @param mixed $text Caller-supplied text.
	 * @return mixed Result of the local operation.
	 * @throws \InvalidArgumentException If the supplied input is invalid or exceeds an operation limit.
	 */
	private static function table( $text ) {
		$rows    = self::csv( $text );
		$headers = array_shift( $rows );
		if ( ! $headers || in_array( '', $headers, true ) || count( array_unique( $headers, SORT_STRING ) ) !== count( $headers ) ) {
			throw new \InvalidArgumentException( 'CSV requires nonempty, unique headers.' );
		}
		foreach ( $rows as $row ) {
			if ( count( $row ) !== count( $headers ) ) {
				throw new \InvalidArgumentException( 'Inconsistent CSV record widths.' );
			}
		}
		return array( $headers, $rows );
	}
	/**
	 * Resolve a column name to its exact position.
	 *
	 * @param mixed $headers CSV header labels.
	 * @param mixed $key Property or column key.
	 * @return mixed Result of the local operation.
	 * @throws \InvalidArgumentException If the supplied input is invalid or exceeds an operation limit.
	 */
	private static function column( $headers, $key ) {
		$i = array_search( $key, $headers, true );
		if ( false === $i ) {
			throw new \InvalidArgumentException( 'Unknown column.' );
		} return $i;
	}
	/**
	 * Validate a bounded list of nonempty strings.
	 *
	 * @param mixed $values Supplied values.
	 * @param mixed $max Maximum accepted items.
	 * @return mixed Result of the local operation.
	 * @throws \InvalidArgumentException If the supplied input is invalid or exceeds an operation limit.
	 */
	private static function strings( $values, $max = 1000 ) {
		if ( ! is_array( $values ) || array_values( $values ) !== $values || count( $values ) > $max ) {
			throw new \InvalidArgumentException( 'Invalid string list.' );
		} foreach ( $values as $v ) {
			if ( ! is_string( $v ) || '' === $v ) {
				throw new \InvalidArgumentException( 'Nonempty string required.' );
			}
		}
	}
	/**
	 * Validate a bounded list of finite numbers.
	 *
	 * @param mixed $values Supplied values.
	 * @param mixed $max Maximum accepted items.
	 * @return mixed Result of the local operation.
	 * @throws \InvalidArgumentException If the supplied input is invalid or exceeds an operation limit.
	 */
	private static function numbers( $values, $max = 1000 ) {
		if ( ! is_array( $values ) || count( $values ) > $max || array_values( $values ) !== $values ) {
			throw new \InvalidArgumentException( 'Invalid numeric list.' );
		} foreach ( $values as $v ) {
			if ( ! self::number( $v ) ) {
				throw new \InvalidArgumentException( 'Finite number required.' );
			}
		}
	}
	/**
	 * Determine whether a value is a finite numeric primitive.
	 *
	 * @param mixed $v Value to inspect.
	 * @return mixed Result of the local operation.
	 */
	private static function number( $v ) {
		return ( is_int( $v ) || is_float( $v ) ) && is_finite( (float) $v );
	}
	/**
	 * Count UTF-8 code points without changing the input.
	 *
	 * @param mixed $text Caller-supplied text.
	 * @return mixed Result of the local operation.
	 * @throws \InvalidArgumentException If the supplied input is invalid or exceeds an operation limit.
	 */
	private static function chars( $text ) {
		$n = preg_match_all( '/./us', $text );
		if ( false === $n ) {
			throw new \InvalidArgumentException( 'Invalid UTF-8.' );
		} return $n;
	}
	/**
	 * Convert an opaque hexadecimal color to normalized RGB.
	 *
	 * @param mixed $s Supplied string or color.
	 * @return mixed Result of the local operation.
	 * @throws \InvalidArgumentException If the supplied input is invalid or exceeds an operation limit.
	 */
	private static function rgb( $s ) {
		if ( ! preg_match( '/^#[0-9a-f]{6}$/iD', $s ) ) {
			throw new \InvalidArgumentException( 'Expected opaque #RRGGBB.' );
		} return array( hexdec( substr( $s, 1, 2 ) ) / 255, hexdec( substr( $s, 3, 2 ) ) / 255, hexdec( substr( $s, 5, 2 ) ) / 255 );
	}
	/**
	 * Convert normalized sRGB components to linear RGB.
	 *
	 * @param mixed $rgb RGB color components.
	 * @return mixed Result of the local operation.
	 */
	private static function linear( $rgb ) {
		return array_map(
			static function ( $v ) {
				return $v <= 0.04045 ? $v / 12.92 : pow( ( $v + 0.055 ) / 1.055, 2.4 );
			},
			$rgb
		);
	}
	/**
	 * Calculate WCAG relative luminance from RGB.
	 *
	 * @param mixed $rgb RGB color components.
	 * @return mixed Result of the local operation.
	 */
	private static function lum( $rgb ) {
		list($r, $g, $b) = self::linear( $rgb );
		return 0.2126 * $r + 0.7152 * $g + 0.0722 * $b;
	}
	/**
	 * Calculate the luminance contrast ratio between two colors.
	 *
	 * @param mixed $x First color or value.
	 * @param mixed $y Second color or value.
	 * @return mixed Result of the local operation.
	 */
	private static function contrast( $x, $y ) {
		$a = self::lum( $x );
		$b = self::lum( $y );
		return ( max( $a, $b ) + 0.05 ) / ( min( $a, $b ) + 0.05 );
	}
	/**
	 * Convert an RGB color into OKLab coordinates.
	 *
	 * @param mixed $rgb RGB color components.
	 * @return mixed Result of the local operation.
	 */
	private static function oklab( $rgb ) {
		list($r, $g, $b) = self::linear( $rgb );
		$l               = pow( 0.4122214708 * $r + 0.5363325363 * $g + 0.0514459929 * $b, 1 / 3 );
		$m               = pow( 0.2119034982 * $r + 0.6806995451 * $g + 0.1073969566 * $b, 1 / 3 );
		$s               = pow( 0.0883024619 * $r + 0.2817188376 * $g + 0.6299787005 * $b, 1 / 3 );
		return array( 0.2104542553 * $l + 0.7936177850 * $m - 0.0040720468 * $s, 1.9779984951 * $l - 2.4285922050 * $m + 0.4505937099 * $s, 0.0259040371 * $l + 0.7827717662 * $m - 0.8086757660 * $s );
	}
	/**
	 * Convert OKLab coordinates to linear RGB.
	 *
	 * @param mixed $v Value to inspect.
	 * @return mixed Result of the local operation.
	 * @throws \InvalidArgumentException If the supplied input is invalid or exceeds an operation limit.
	 */
	private static function inverse_oklab( $v ) {
		list($l, $a, $b) = $v;
		if ( max( abs( $l ), abs( $a ), abs( $b ) ) > 10 ) {
			throw new \InvalidArgumentException( 'OKLab coordinates outside supported range.' );
		} $x = pow( $l + 0.3963377774 * $a + 0.2158037573 * $b, 3 );
		$y   = pow( $l - 0.1055613458 * $a - 0.0638541728 * $b, 3 );
		$z   = pow( $l - 0.0894841775 * $a - 1.2914855480 * $b, 3 );
		return array( 4.0767416621 * $x - 3.3077115913 * $y + 0.2309699292 * $z, -1.2684380046 * $x + 2.6097574011 * $y - 0.3413193965 * $z, -0.0041960863 * $x - 0.7034186147 * $y + 1.7076147010 * $z );
	}
	/**
	 * Encode a linear RGB color as a hexadecimal color.
	 *
	 * @param mixed $rgb RGB color components.
	 * @return mixed Result of the local operation.
	 */
	private static function hex_linear( $rgb ) {
		$out = '#';
		foreach ( $rgb as $v ) {
			$v    = max( 0, min( 1, $v ) );
			$s    = $v <= 0.0031308 ? 12.92 * $v : 1.055 * pow( $v, 1 / 2.4 ) - 0.055;
			$out .= sprintf( '%02x', (int) round( 255 * $s ) );
		}return $out;
	}
	/**
	 * Validate and resolve supplied color token definitions.
	 *
	 * @param mixed $tokens Supplied token definitions.
	 * @return mixed Result of the local operation.
	 * @throws \InvalidArgumentException If the supplied input is invalid or exceeds an operation limit.
	 */
	private static function tokens( $tokens ) {
		if ( count( $tokens ) > 128 ) {
			throw new \InvalidArgumentException( 'Too many tokens.' );
		}
		$resolved = array();
		$errors   = array();
		foreach ( $tokens as $name => $value ) {
			$key  = $name;
			$seen = array();
			while ( true ) {
				if ( isset( $seen[ $key ] ) ) {
					$errors[ $name ] = 'cycle';
					break;
				}$seen[ $key ] = true;
				if ( ! array_key_exists( $key, $tokens ) ) {
					$errors[ $name ] = 'missing_reference';
					break;
				}$v = $tokens[ $key ];
				if ( ! is_string( $v ) ) {
					$errors[ $name ] = 'invalid_value';
					break;
				}if ( preg_match( '/^\{([A-Za-z0-9_.-]+)\}$/D', $v, $m ) ) {
					$key = $m[1];
					continue;
				}try {
					self::rgb( $v );
					$resolved[ $name ] = strtolower( $v );
				} catch ( \InvalidArgumentException $e ) {
					$errors[ $name ] = 'invalid_color';
				}break;
			}
		}
		return array(
			'valid'    => ! $errors,
			'resolved' => $resolved,
			'errors'   => $errors,
		);
	}
	/**
	 * Validate a geographic coordinate position.
	 *
	 * @param mixed $p Supplied position or path.
	 * @return mixed Result of the local operation.
	 * @throws \InvalidArgumentException If the supplied input is invalid or exceeds an operation limit.
	 */
	private static function position( $p ) {
		self::numbers( $p, 3 );
		if ( count( $p ) < 2 || $p[0] < -180 || $p[0] > 180 || $p[1] < -90 || $p[1] > 90 ) {
			throw new \InvalidArgumentException( 'Invalid longitude/latitude position.' );
		}return $p;
	}
	/**
	 * Validate nested coordinate arrays and collect positions.
	 *
	 * @param mixed $v Value to inspect.
	 * @param mixed $depth Current nesting depth.
	 * @param mixed $positions Collected coordinate positions.
	 * @param mixed $minimum Minimum positions per list.
	 * @param mixed $ring Whether the coordinates describe a closed ring.
	 * @return mixed Result of the local operation.
	 * @throws \InvalidArgumentException If the supplied input is invalid or exceeds an operation limit.
	 */
	private static function coordinate_tree( $v, $depth, &$positions, $minimum = 1, $ring = false ) {
		if ( 0 === $depth ) {
			$positions[] = self::position( $v );
			if ( count( $positions ) > 3000 ) {
				throw new \InvalidArgumentException( 'Too many positions.' );
			}return;
		}
		if ( ! is_array( $v ) || array_values( $v ) !== $v || count( $v ) < ( 1 === $depth ? $minimum : 1 ) ) {
			throw new \InvalidArgumentException( 'Invalid coordinate nesting or minimum length.' );
		}
		if ( 1 === $depth && $ring && array_map( 'floatval', $v[0] ) !== array_map( 'floatval', $v[ count( $v ) - 1 ] ) ) {
			throw new \InvalidArgumentException( 'Polygon ring must be closed.' );
		}
		foreach ( $v as $item ) {
			self::coordinate_tree( $item, $depth - 1, $positions, $minimum, $ring );
		}
	}
	/**
	 * Validate a supplied GeoJSON geometry and collect its coordinates.
	 *
	 * @param mixed $g Supplied geometry or graph.
	 * @param mixed $positions Collected coordinate positions.
	 * @param mixed $geometries Collected geometry metadata.
	 * @param mixed $depth Current nesting depth.
	 * @return mixed Result of the local operation.
	 * @throws \InvalidArgumentException If the supplied input is invalid or exceeds an operation limit.
	 */
	private static function geo_geometry( $g, &$positions, &$geometries, $depth = 0 ) {
		if ( ! is_array( $g ) || $depth > 8 ) {
			throw new \InvalidArgumentException( 'Invalid geometry or nesting.' );
		}$type = $g['type'] ?? '';
		if ( 'GeometryCollection' === $type ) {
			if ( ! isset( $g['geometries'] ) || ! is_array( $g['geometries'] ) || array_values( $g['geometries'] ) !== $g['geometries'] ) {
				throw new \InvalidArgumentException( 'Invalid geometry collection.' );
			}foreach ( $g['geometries'] as $x ) {
				self::geo_geometry( $x, $positions, $geometries, $depth + 1 );
			}return;
		}
		$depths = array(
			'Point'           => 0,
			'MultiPoint'      => 1,
			'LineString'      => 1,
			'MultiLineString' => 2,
			'Polygon'         => 2,
			'MultiPolygon'    => 3,
		);
		if ( ! is_string( $type ) || ! isset( $depths[ $type ] ) || ! isset( $g['coordinates'] ) ) {
			throw new \InvalidArgumentException( 'Unsupported geometry.' );
		}$ring = in_array( $type, array( 'Polygon', 'MultiPolygon' ), true );
		$min   = $ring ? 4 : ( in_array( $type, array( 'LineString', 'MultiLineString' ), true ) ? 2 : 1 );
		self::coordinate_tree( $g['coordinates'], $depths[ $type ], $positions, $min, $ring );
		$geometries[] = $g;
		if ( count( $geometries ) > 1000 ) {
			throw new \InvalidArgumentException( 'Too many geometries.' );
		}
	}
	/**
	 * Inspect bounded GeoJSON input and return its geometry inventory.
	 *
	 * @param mixed $v Value to inspect.
	 * @return mixed Result of the local operation.
	 * @throws \InvalidArgumentException If the supplied input is invalid or exceeds an operation limit.
	 */
	private static function geo( $v ) {
		$type     = $v['type'] ?? '';
		$features = 'FeatureCollection' === $type ? ( $v['features'] ?? null ) : ( 'Feature' === $type ? array( $v ) : array(
			array(
				'type'       => 'Feature',
				'geometry'   => $v,
				'properties' => null,
			),
		) );
		if ( ! is_array( $features ) || array_values( $features ) !== $features || count( $features ) > 1000 ) {
			throw new \InvalidArgumentException( 'Invalid feature collection.' );
		}$positions = array();
		$geometries = array();
		foreach ( $features as $f ) {
			if ( ! is_array( $f ) || ( $f['type'] ?? '' ) !== 'Feature' || ! array_key_exists( 'geometry', $f ) || ! array_key_exists( 'properties', $f ) || ( null !== $f['properties'] && ! is_array( $f['properties'] ) ) ) {
				throw new \InvalidArgumentException( 'Invalid feature.' );
			}if ( null !== $f['geometry'] ) {
				self::geo_geometry( $f['geometry'], $positions, $geometries );
			}
		}return array(
			'features'   => $features,
			'geometries' => $geometries,
			'positions'  => $positions,
		);
	}
	/**
	 * Validate a bounded marker dataset.
	 *
	 * @param mixed $v Value to inspect.
	 * @return mixed Result of the local operation.
	 */
	private static function markers( $v ) {
		$out = array();
		foreach ( self::geo( $v )['features'] as $i => $f ) {
			$g = $f['geometry'];
			if ( ( $g['type'] ?? '' ) !== 'Point' ) {
				continue;
			}$label = $f['properties']['name'] ?? ( 'Point ' . ( $i + 1 ) );
			$out[]  = array(
				'index'     => $i,
				'longitude' => $g['coordinates'][0],
				'latitude'  => $g['coordinates'][1],
				'label'     => is_string( $label ) ? $label : 'Point ' . ( $i + 1 ),
			);
		}return $out;
	}
	/**
	 * Validate normalized timed caption records.
	 *
	 * @param mixed $c Normalized caption records.
	 * @return mixed Result of the local operation.
	 * @throws \InvalidArgumentException If the supplied input is invalid or exceeds an operation limit.
	 */
	private static function cue_records( $c ) {
		if ( ! is_array( $c ) || array_values( $c ) !== $c || count( $c ) > 500 ) {
			throw new \InvalidArgumentException( 'At most 500 cues required.' );
		}foreach ( $c as $v ) {
			if ( ! is_array( $v ) || ! isset( $v['start_ms'], $v['end_ms'], $v['text'] ) || ! is_int( $v['start_ms'] ) || ! is_int( $v['end_ms'] ) || $v['start_ms'] < 0 || $v['end_ms'] < 0 || $v['start_ms'] > 359999999 || $v['end_ms'] > 359999999 || ! is_string( $v['text'] ) || 1 !== preg_match( '//u', $v['text'] ) ) {
				throw new \InvalidArgumentException( 'Invalid cue record.' );
			}
		}return $c;
	}
	/**
	 * Convert a caption time string to milliseconds.
	 *
	 * @param mixed $s Supplied string or color.
	 * @param mixed $sep Timecode separator.
	 * @return mixed Result of the local operation.
	 * @throws \InvalidArgumentException If the supplied input is invalid or exceeds an operation limit.
	 */
	private static function ms( $s, $sep ) {
		$escaped = preg_quote( $sep, '/' );
		if ( ! preg_match( '/^(\d{2}):([0-5]\d):([0-5]\d)' . $escaped . '(\d{3})$/D', $s, $m ) ) {
			throw new \InvalidArgumentException( 'Expected HH:MM:SS timestamp.' );
		}return ( (int) $m[1] * 3600 + (int) $m[2] * 60 + (int) $m[3] ) * 1000 + (int) $m[4];
	}
	/**
	 * Parse supplied SRT or WebVTT caption text.
	 *
	 * @param mixed $text Caller-supplied text.
	 * @param mixed $format Caption format.
	 * @return mixed Result of the local operation.
	 * @throws \InvalidArgumentException If the supplied input is invalid or exceeds an operation limit.
	 */
	private static function cues( $text, $format ) {
		$text = str_replace( array( "\r\n", "\r" ), "\n", $text );
		if ( "\xef\xbb\xbf" === substr( $text, 0, 3 ) ) {
			$text = substr( $text, 3 );
		}$text = trim( $text );
		if ( 'vtt' === $format ) {
			if ( ! preg_match( '/^WEBVTT(?:[ \t][^\n]*)?\n\n/', $text, $m ) ) {
				throw new \InvalidArgumentException( 'Expected WEBVTT header and text cues.' );
			}$text = substr( $text, strlen( $m[0] ) );
		}$out = array();
		$sep  = 'srt' === $format ? ',' : '.';
		foreach ( preg_split( '/\n[ \t]*\n/', $text ) as $block ) {
			$lines = explode( "\n", $block );
			if ( 'srt' === $format ) {
				if ( ! preg_match( '/^\d+$/D', array_shift( $lines ) ) ) {
					throw new \InvalidArgumentException( 'Expected SRT cue number.' );
				}
			} elseif ( false === strpos( $lines[0], ' --> ' ) ) {
				if ( preg_match( '/^(NOTE|STYLE|REGION)(?:\s|$)/', $lines[0] ) ) {
					throw new \InvalidArgumentException( 'Metadata blocks not supported.' );
				}array_shift( $lines );
			}$time = array_shift( $lines );
			if ( ! is_string( $time ) || ! preg_match( '/^(\S+) --> (\S+)$/D', $time, $m ) ) {
				throw new \InvalidArgumentException( 'Unsupported cue timing or settings.' );
			}$start = self::ms( $m[1], $sep );
			$end    = self::ms( $m[2], $sep );
			if ( $end <= $start || ! $lines ) {
				throw new \InvalidArgumentException( 'Invalid cue duration or text.' );
			}$out[] = array(
				'start_ms' => $start,
				'end_ms'   => $end,
				'text'     => implode( "\n", $lines ),
			);
		}return self::cue_records( $out );
	}
	/**
	 * Format a millisecond caption timecode.
	 *
	 * @param mixed $ms Time in milliseconds.
	 * @param mixed $sep Timecode separator.
	 * @return mixed Result of the local operation.
	 */
	private static function timecode( $ms, $sep ) {
		return sprintf( '%02d:%02d:%02d%s%03d', intdiv( $ms, 3600000 ), intdiv( $ms, 60000 ) % 60, intdiv( $ms, 1000 ) % 60, $sep, $ms % 1000 );
	}
	/**
	 * Serialize caption records in the requested text format.
	 *
	 * @param mixed $c Normalized caption records.
	 * @param mixed $format Caption format.
	 * @return mixed Result of the local operation.
	 * @throws \InvalidArgumentException If the supplied input is invalid or exceeds an operation limit.
	 */
	private static function format_cues( $c, $format ) {
		$out = 'vtt' === $format ? "WEBVTT\n\n" : '';
		$sep = 'srt' === $format ? ',' : '.';
		foreach ( self::cue_records( $c ) as $i => $v ) {
			if ( $v['end_ms'] <= $v['start_ms'] ) {
				throw new \InvalidArgumentException( 'Invalid cue duration.' );
			}if ( 'srt' === $format ) {
				$out .= ( $i + 1 ) . "\n";
			}$out .= self::timecode( $v['start_ms'], $sep ) . ' --> ' . self::timecode( $v['end_ms'], $sep ) . "\n" . $v['text'] . "\n\n";
		}return $out;
	}
	/**
	 * Extract JSON-LD nodes from supplied structured data.
	 *
	 * @param mixed $d Supplied structured data.
	 * @return mixed Result of the local operation.
	 * @throws \InvalidArgumentException If the supplied input is invalid or exceeds an operation limit.
	 */
	private static function ld_nodes( $d ) {
		$nodes = isset( $d['@graph'] ) ? $d['@graph'] : array( $d );
		if ( ! is_array( $nodes ) || array_values( $nodes ) !== $nodes || count( $nodes ) > 500 ) {
			throw new \InvalidArgumentException( 'Expected bounded JSON-LD graph list.' );
		}foreach ( $nodes as $n ) {
			if ( ! is_array( $n ) || ( $n && array_values( $n ) === $n ) ) {
				throw new \InvalidArgumentException( 'Expected JSON-LD node object.' );
			}
		}return $nodes;
	}
	/**
	 * Check required properties on a structured data node.
	 *
	 * @param mixed $n Node or numeric value.
	 * @param mixed $type Expected node type.
	 * @param mixed $keys Required property names.
	 * @return mixed Result of the local operation.
	 */
	private static function ld_required( $n, $type, $keys ) {
		$errors = array();
		$types  = $n['@type'] ?? null;
		if ( $types !== $type && ! ( is_array( $types ) && in_array( $type, $types, true ) ) ) {
			$errors[] = 'Expected ' . $type;
		}foreach ( $keys as $k ) {
			if ( ! array_key_exists( $k, $n ) || null === $n[ $k ] || '' === $n[ $k ] || array() === $n[ $k ] ) {
				$errors[] = 'Missing ' . $k;
			}
		}return $errors;
	}
	/**
	 * Validate a supplied structured data string property.
	 *
	 * @param mixed $n Node or numeric value.
	 * @param mixed $key Property or column key.
	 * @param mixed $errors Collected validation findings.
	 * @return mixed Result of the local operation.
	 */
	private static function ld_string( $n, $key, &$errors ) {
		if ( ! isset( $n[ $key ] ) || ! is_string( $n[ $key ] ) || '' === trim( $n[ $key ] ) ) {
			$errors[] = 'Expected nonempty ' . $key;
		}
	}
	/**
	 * Validate the syntax of a supplied HTTP(S) structured data URL.
	 *
	 * @param mixed $n Node or numeric value.
	 * @param mixed $key Property or column key.
	 * @param mixed $errors Collected validation findings.
	 * @return mixed Result of the local operation.
	 */
	private static function ld_url( $n, $key, &$errors ) {
		if ( isset( $n[ $key ] ) && ( ! is_string( $n[ $key ] ) || ! filter_var( $n[ $key ], FILTER_VALIDATE_URL ) || ! in_array( strtolower( (string) self::url_parts( $n[ $key ], PHP_URL_SCHEME ) ), array( 'http', 'https' ), true ) ) ) {
			$errors[] = 'Invalid HTTP(S) URL ' . $key;
		}
	}
	/**
	 * Validate a supplied ISO date string.
	 *
	 * @param mixed $v Value to inspect.
	 * @return mixed Result of the local operation.
	 */
	private static function iso_date( $v ) {
		if ( ! is_string( $v ) || ! preg_match( '/^(\d{4})-(\d{2})-(\d{2})(?:T(?:[01]\d|2[0-3]):[0-5]\d(?::[0-5]\d(?:\.\d+)?)?(?:Z|[+-](?:0\d|1[0-4]):[0-5]\d)?)?$/D', $v, $m ) ) {
			return false;
		}return checkdate( (int) $m[2], (int) $m[3], (int) $m[1] );
	}
	/**
	 * Flatten nested supplied token values into dotted keys.
	 *
	 * @param mixed $v Value to inspect.
	 * @param mixed $prefix Prefix for flattened keys.
	 * @return mixed Result of the local operation.
	 * @throws \InvalidArgumentException If the supplied input is invalid or exceeds an operation limit.
	 */
	private static function flatten( $v, $prefix = '' ) {
		if ( ! is_array( $v ) || ! $v ) {
			return array( $prefix => $v );
		}$out = array();
		foreach ( $v as $k => $value ) {
			$key  = $prefix . '/' . str_replace( array( '~', '/' ), array( '~0', '~1' ), (string) $k );
			$out += self::flatten( $value, $key );
			if ( count( $out ) > 2000 ) {
				throw new \InvalidArgumentException( 'Too many JSON leaves.' );
			}
		}return $out;
	}
	/**
	 * Collect named preset definitions from supplied rows.
	 *
	 * @param mixed $rows Supplied rows.
	 * @param mixed $key Property or column key.
	 * @return mixed Result of the local operation.
	 * @throws \InvalidArgumentException If the supplied input is invalid or exceeds an operation limit.
	 */
	private static function presets( $rows, $key ) {
		if ( ! is_array( $rows ) || array_values( $rows ) !== $rows || count( $rows ) > 200 ) {
			throw new \InvalidArgumentException( 'Invalid preset list.' );
		}$out = array();
		foreach ( $rows as $v ) {
			if ( ! is_array( $v ) || ! is_string( $v['slug'] ?? null ) || ! preg_match( '/^[a-zA-Z0-9_-]+$/D', $v['slug'] ) || ! is_string( $v[ $key ] ?? null ) ) {
				throw new \InvalidArgumentException( 'Invalid preset slug or value.' );
			}$out[] = array(
				'slug'  => $v['slug'],
				'value' => $v[ $key ],
			);
		}return $out;
	}
	/**
	 * Identify repeated supplied values.
	 *
	 * @param mixed $v Value to inspect.
	 * @return mixed Result of the local operation.
	 */
	private static function duplicates( $v ) {
		return array_keys(
			array_filter(
				array_count_values( $v ),
				static function ( $n ) {
					return $n > 1;
				}
			)
		);
	}
	/**
	 * Validate a relative path without accessing a filesystem.
	 *
	 * @param mixed $p Supplied position or path.
	 * @return mixed Result of the local operation.
	 */
	private static function safe_path( $p ) {
		if ( ! is_string( $p ) || '' === $p || strlen( $p ) > 512 || preg_match( '~[\x00-\x1f\\\\:]~', $p ) || '/' === $p[0] || preg_match( '~(?:^|/)\.{1,2}(?:/|$)~', $p ) || false !== strpos( $p, '//' ) ) {
			return false;
		}return true;
	}
	/**
	 * Validate a bounded supplied file inventory.
	 *
	 * @param mixed $f File inventory.
	 * @return mixed Result of the local operation.
	 * @throws \InvalidArgumentException If the supplied input is invalid or exceeds an operation limit.
	 */
	private static function files( $f ) {
		if ( ! is_array( $f ) || array_values( $f ) !== $f || count( $f ) > 1000 ) {
			throw new \InvalidArgumentException( 'Bounded file manifest list required.' );
		}foreach ( $f as $v ) {
			if ( ! is_array( $v ) || ! self::safe_path( $v['path'] ?? null ) || ( isset( $v['bytes'] ) && ( ! is_int( $v['bytes'] ) || $v['bytes'] < 0 || $v['bytes'] > 100000000000 ) ) || ( isset( $v['sha256'] ) && ( ! is_string( $v['sha256'] ) || ! preg_match( '/^[0-9a-f]{64}$/iD', $v['sha256'] ) ) ) ) {
				throw new \InvalidArgumentException( 'Invalid manifest entry.' );
			}
		}return $f;
	}
	/**
	 * Index the supplied file inventory by path.
	 *
	 * @param mixed $f File inventory.
	 * @return mixed Result of the local operation.
	 * @throws \InvalidArgumentException If the supplied input is invalid or exceeds an operation limit.
	 */
	private static function file_map( $f ) {
		$out = array();
		foreach ( self::files( $f ) as $v ) {
			if ( isset( $out[ $v['path'] ] ) ) {
				throw new \InvalidArgumentException( 'Duplicate manifest path.' );
			}if ( isset( $v['sha256'] ) ) {
				$v['sha256'] = strtolower( $v['sha256'] );
			}$out[ $v['path'] ] = $v;
		}return $out;
	}
	/**
	 * Escape caller text for a generated markup preview.
	 *
	 * @param mixed $s Supplied string or color.
	 * @return mixed Result of the local operation.
	 */
	private static function html( $s ) {
		return htmlspecialchars( $s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8' );
	}
	/**
	 * Validate supplied labels and numeric chart series.
	 *
	 * @param mixed $labels Chart labels.
	 * @param mixed $series Numeric chart series.
	 * @return mixed Result of the local operation.
	 * @throws \InvalidArgumentException If the supplied input is invalid or exceeds an operation limit.
	 */
	private static function chart_data( $labels, $series ) {
		self::strings( $labels, 40 );
		if ( ! $labels || ! is_array( $series ) || array_values( $series ) !== $series || ! $series || count( $series ) > 8 ) {
			throw new \InvalidArgumentException( 'Expected 1..40 labels and 1..8 series.' );
		}$seen = array();
		foreach ( $series as $v ) {
			if ( ! is_array( $v ) || ! is_string( $v['name'] ?? null ) || '' === trim( $v['name'] ) || isset( $seen[ $v['name'] ] ) || ! isset( $v['values'] ) || ( isset( $v['unit'] ) && ! is_string( $v['unit'] ) ) ) {
				throw new \InvalidArgumentException( 'Invalid or duplicate series name.' );
			}$seen[ $v['name'] ] = true;
			self::numbers( $v['values'], 40 );
			if ( count( $v['values'] ) !== count( $labels ) ) {
				throw new \InvalidArgumentException( 'Label/value count mismatch.' );
			}foreach ( $v['values'] as $n ) {
				if ( abs( $n ) > 1e12 ) {
					throw new \InvalidArgumentException( 'Value exceeds chart range.' );
				}
			}
		}return array(
			'labels' => $labels,
			'series' => $series,
		);
	}
	/**
	 * Format a finite chart coordinate.
	 *
	 * @param mixed $n Node or numeric value.
	 * @return mixed Result of the local operation.
	 */
	private static function chart_num( $n ) {
		return number_format( $n, 3, '.', '' );
	}
	/**
	 * Create an SVG chart wrapper for local preview.
	 *
	 * @param mixed $title Chart title.
	 * @return mixed Result of the local operation.
	 */
	private static function chart_start( $title ) {
		return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 900 440" role="img"><title>' . self::html( $title ) . '</title><g font-family="sans-serif" font-size="12" fill="#222">';
	}
	/**
	 * Generate a local line, bar or stacked chart SVG.
	 *
	 * @param mixed $kind Chart type.
	 * @param mixed $data Validated chart data.
	 * @return mixed Result of the local operation.
	 * @throws \InvalidArgumentException If the supplied input is invalid or exceeds an operation limit.
	 */
	private static function chart_svg( $kind, $data ) {
		$labels = $data['labels'];
		$series = $data['series'];
		$colors = array( '#2166ac', '#b2182b', '#1b7837', '#762a83', '#a65a00', '#008c95', '#8b5a2b', '#444' );
		$n      = count( $labels );
		$m      = count( $series );
		$values = array( 0 );
		foreach ( $series as $s ) {
			$values = array_merge( $values, $s['values'] );
		}$lo = min( $values );
		$hi  = max( $values );
		if ( 'stacked' === $kind ) {
			if ( $lo < 0 ) {
				throw new \InvalidArgumentException( 'Stacked preview requires nonnegative values.' );
			}$hi = 0;
			for ( $i = 0;$i < $n;$i++ ) {
				$total = 0;
				foreach ( $series as $s ) {
					$total += $s['values'][ $i ];
				}$hi = max( $hi, $total );
			}
		}if ( (float) $hi === (float) $lo ) {
			$hi = $lo + 1;
		}$left  = 90;
		$top    = 24;
		$width  = 760;
		$height = 300;
		$step   = $width / $n;
		$y      = static function ( $v ) use ( $lo, $hi, $top, $height ) {
			return $top + $height * ( $hi - $v ) / ( $hi - $lo );
		};
		$fmt    = array( __CLASS__, 'chart_num' );
		$svg    = self::chart_start( ucfirst( $kind ) . ' chart' );
		for ( $t = 0;$t <= 4;$t++ ) {
			$value = $lo + ( $hi - $lo ) * $t / 4;
			$yy    = $y( $value );
			$svg  .= '<line x1="90" y1="' . $fmt( $yy ) . '" x2="850" y2="' . $fmt( $yy ) . '" stroke="#ddd"/><text x="82" y="' . $fmt( $yy + 4 ) . '" text-anchor="end">' . self::html( sprintf( '%.4g', $value ) ) . '</text>';
		}$svg .= '<line x1="90" y1="' . $fmt( $y( 0 ) ) . '" x2="850" y2="' . $fmt( $y( 0 ) ) . '" stroke="#555"/>';
		$stack = array_fill( 0, $n, 0 );
		foreach ( $series as $j => $s ) {
			$points = array();
			foreach ( $s['values'] as $i => $v ) {
				$cx = $left + ( $i + 0.5 ) * $step;
				if ( 'line' === $kind ) {
					$points[] = $fmt( $cx ) . ',' . $fmt( $y( $v ) );
					continue;
				}$barw = 'stacked' === $kind ? $step * .65 : ( $step * .8 ) / $m;
				$base  = 'stacked' === $kind ? $stack[ $i ] : 0;
				$end   = $base + $v;
				$x     = 'stacked' === $kind ? $cx - $barw / 2 : $cx - $step * .4 + $j * $barw;
				$svg  .= '<rect x="' . $fmt( $x ) . '" y="' . $fmt( min( $y( $base ), $y( $end ) ) ) . '" width="' . $fmt( $barw ) . '" height="' . $fmt( abs( $y( $base ) - $y( $end ) ) ) . '" fill="' . $colors[ $j ] . '"><title>' . self::html( $labels[ $i ] . ' / ' . $s['name'] . ': ' . $v ) . '</title></rect>';
				if ( 'stacked' === $kind ) {
					$stack[ $i ] = $end;
				}
			}if ( 'line' === $kind ) {
				$svg .= '<polyline fill="none" stroke="' . $colors[ $j ] . '" stroke-width="2" points="' . implode( ' ', $points ) . '"/>';
				foreach ( $s['values'] as $i => $v ) {
					$svg .= '<circle cx="' . $fmt( $left + ( $i + .5 ) * $step ) . '" cy="' . $fmt( $y( $v ) ) . '" r="3" fill="' . $colors[ $j ] . '"><title>' . self::html( $labels[ $i ] . ' / ' . $s['name'] . ': ' . $v ) . '</title></circle>';
				}
			}$lx  = 90 + ( $j % 4 ) * 190;
			$ly   = 391 + intdiv( $j, 4 ) * 20;
			$svg .= '<circle cx="' . $lx . '" cy="' . $ly . '" r="5" fill="' . $colors[ $j ] . '"/><text x="' . ( $lx + 10 ) . '" y="' . ( $ly + 4 ) . '">' . self::html( self::short_label( $s['name'], 24 ) ) . '</text>';
		}
		foreach ( $labels as $i => $label ) {
			if ( 0 !== $i % max( 1, (int) ceil( $n / 12 ) ) ) {
				continue;
			}$svg .= '<text x="' . $fmt( $left + ( $i + .5 ) * $step ) . '" y="343" text-anchor="middle">' . self::html( self::short_label( $label, 16 ) ) . '</text>';
		}return $svg . '</g></svg>';
	}
	/**
	 * Truncate a UTF-8 chart label by code points.
	 *
	 * @param mixed $s Supplied string or color.
	 * @param mixed $n Node or numeric value.
	 * @return mixed Result of the local operation.
	 */
	private static function short_label( $s, $n ) {
		$chars = preg_split( '//u', $s, -1, PREG_SPLIT_NO_EMPTY );
		return count( $chars ) > $n ? implode( '', array_slice( $chars, 0, $n - 1 ) ) . '…' : $s;
	}
	/**
	 * Generate a scatter chart SVG from validated points.
	 *
	 * @param mixed $points Coordinate pairs.
	 * @return mixed Result of the local operation.
	 * @throws \InvalidArgumentException If the supplied input is invalid or exceeds an operation limit.
	 */
	private static function scatter_svg( $points ) {
		if ( ! $points || count( $points ) > 500 ) {
			throw new \InvalidArgumentException( 'Expected 1..500 point pairs.' );
		}foreach ( $points as $p ) {
			self::numbers( $p, 2 );
			if ( 2 !== count( $p ) || max( abs( $p[0] ), abs( $p[1] ) ) > 1e12 ) {
				throw new \InvalidArgumentException( 'Invalid point.' );
			}
		}$xs  = array_column( $points, 0 );
		$ys   = array_column( $points, 1 );
		$xmin = min( $xs );
		$xmax = max( $xs );
		$ymin = min( $ys );
		$ymax = max( $ys );
		$dx   = ( $xmax - $xmin ) ? ( $xmax - $xmin ) : 1;
		$dy   = ( $ymax - $ymin ) ? ( $ymax - $ymin ) : 1;
		$svg  = self::chart_start( 'Scatter plot' ) . '<path d="M90 24 V324 H850" fill="none" stroke="#555"/>';
		foreach ( $points as $p ) {
			$svg .= '<circle cx="' . self::chart_num( 90 + 760 * ( $p[0] - $xmin ) / $dx ) . '" cy="' . self::chart_num( 324 - 300 * ( $p[1] - $ymin ) / $dy ) . '" r="4" fill="#2166ac"><title>' . self::html( $p[0] . ', ' . $p[1] ) . '</title></circle>';
		}$svg .= '<text x="90" y="345">' . self::html( (string) $xmin ) . '</text><text x="850" y="345" text-anchor="end">' . self::html( (string) $xmax ) . '</text><text x="82" y="28" text-anchor="end">' . self::html( (string) $ymax ) . '</text><text x="82" y="324" text-anchor="end">' . self::html( (string) $ymin ) . '</text>';
		return $svg . '</g></svg>';
	}
	/**
	 * Generate a doughnut chart SVG from nonnegative values.
	 *
	 * @param mixed $labels Chart labels.
	 * @param mixed $values Supplied values.
	 * @return mixed Result of the local operation.
	 * @throws \InvalidArgumentException If the supplied input is invalid or exceeds an operation limit.
	 */
	private static function doughnut_svg( $labels, $values ) {
		self::strings( $labels, 8 );
		self::numbers( $values, 8 );
		if ( ! $values || count( $labels ) !== count( $values ) || min( $values ) < 0 || max( $values ) > 1e12 || array_sum( $values ) <= 0 ) {
			throw new \InvalidArgumentException( 'Invalid doughnut data.' );
		}$colors = array( '#2166ac', '#b2182b', '#1b7837', '#762a83', '#a65a00', '#008c95', '#8b5a2b', '#444' );
		$sum     = array_sum( $values );
		$circ    = 2 * M_PI * 110;
		$offset  = 0;
		$svg     = self::chart_start( 'Doughnut chart' );
		foreach ( $values as $i => $v ) {
			$len = $circ * $v / $sum;
			if ( $v > 0 ) {
				$svg .= '<circle cx="280" cy="220" r="110" fill="none" stroke="' . $colors[ $i ] . '" stroke-width="48" stroke-dasharray="' . self::chart_num( $len ) . ' ' . self::chart_num( max( 0, $circ - $len ) ) . '" stroke-dashoffset="' . self::chart_num( -$offset ) . '" transform="rotate(-90 280 220)"><title>' . self::html( $labels[ $i ] . ': ' . $v ) . '</title></circle>';
			}$offset += $len;
			$y        = 65 + 40 * $i;
			$svg     .= '<circle cx="490" cy="' . $y . '" r="5" fill="' . $colors[ $i ] . '"/><text x="505" y="' . ( $y + 4 ) . '">' . self::html( self::short_label( $labels[ $i ], 28 ) . ' (' . number_format( 100 * $v / $sum, 1, '.', '' ) . '%)' ) . '</text>';
		}return $svg . '</g></svg>';
	}
	/**
	 * Validate a bounded module dependency graph.
	 *
	 * @param mixed $g Supplied geometry or graph.
	 * @return mixed Result of the local operation.
	 * @throws \InvalidArgumentException If the supplied input is invalid or exceeds an operation limit.
	 */
	private static function graph( $g ) {
		if ( count( $g ) > 200 ) {
			throw new \InvalidArgumentException( 'Graph exceeds 200 modules.' );
		}$count = 0;
		foreach ( $g as $key => $deps ) {
			if ( ! is_string( $key ) || '' === $key ) {
				throw new \InvalidArgumentException( 'Module key required.' );
			}self::strings( $deps, 200 );
			$count += count( $deps );
			if ( $count > 2000 ) {
				throw new \InvalidArgumentException( 'Graph exceeds 2000 edges.' );
			}
		}return $g;
	}
	/**
	 * Detect cycles in a supplied dependency graph.
	 *
	 * @param mixed $g Supplied geometry or graph.
	 * @return mixed Result of the local operation.
	 */
	private static function graph_cycles( $g ) {
		$state = array();
		$path  = array();
		$out   = array();
		$visit = static function ( $k ) use ( &$visit, &$state, &$path, &$out, $g ) {
			if ( ( $state[ $k ] ?? 0 ) === 1 ) {
				$i     = array_search( $k, $path, true );
				$out[] = array_merge( array_slice( $path, $i ), array( $k ) );
				return;
			}if ( ( $state[ $k ] ?? 0 ) === 2 || ! isset( $g[ $k ] ) ) {
				return;
			}$state[ $k ] = 1;
			$path[]       = $k;
			foreach ( $g[ $k ] as $dep ) {
				$visit( $dep );
			}array_pop( $path );
			$state[ $k ] = 2;
		};
		foreach ( array_keys( $g ) as $k ) {
			$visit( $k );
		}return $out;
	}
	/**
	 * Validate a public route path without requesting it.
	 *
	 * @param mixed $p Supplied position or path.
	 * @return mixed Result of the local operation.
	 */
	private static function public_path( $p ) {
		if ( ! is_string( $p ) || '' === $p || '/' !== $p[0] || false !== strpos( $p, '//' ) || preg_match( '~[\x00-\x20\\\\:]~', $p ) || preg_match( '/%(?:2f|5c|2e|00|25)/i', $p ) ) {
			return false;
		}$path = preg_split( '/[?#]/', $p, 2 )[0];
		return '/' === $path || self::safe_path( substr( $path, 1 ) );
	}
	/**
	 * Validate public HTTP(S) URL syntax without network access.
	 *
	 * @param mixed $v Value to inspect.
	 * @return mixed Result of the local operation.
	 */
	private static function http_url( $v ) {
		if ( ! is_string( $v ) || strlen( $v ) > 2000 || ! filter_var( $v, FILTER_VALIDATE_URL ) ) {
			return false;
		}$p = self::url_parts( $v );
		return is_array( $p ) && in_array( strtolower( $p['scheme'] ?? '' ), array( 'http', 'https' ), true ) && ! empty( $p['host'] ) && ! isset( $p['user'] ) && ! isset( $p['pass'] );
	}
	/**
	 * Resolve a relative link within a supplied static path inventory.
	 *
	 * @param mixed $source Source path.
	 * @param mixed $link Relative link.
	 * @return mixed Result of the local operation.
	 * @throws \InvalidArgumentException If the supplied input is invalid or exceeds an operation limit.
	 */
	private static function resolve_link( $source, $link ) {
		if ( preg_match( '~^(?:[a-z][a-z0-9+.-]*:|//)~i', $link ) ) {
			return null;
		}$p = preg_split( '/[?#]/', $link, 2 )[0];
		if ( '' === $p ) {
			return $source;
		}if ( preg_match( '~[\x00-\x20\\\\:]~', $p ) || preg_match( '/%(?:2f|5c|2e|00|25)/i', $p ) ) {
			throw new \InvalidArgumentException( 'Ambiguous link path.' );
		}$base = '/' === $p[0] ? ltrim( $p, '/' ) : ( '.' === dirname( $source ) ? '' : dirname( $source ) . '/' ) . $p;
		$parts = array();
		foreach ( explode( '/', $base ) as $part ) {
			if ( '' === $part || '.' === $part ) {
				continue;
			}if ( '..' === $part ) {
				if ( ! $parts ) {
					throw new \InvalidArgumentException( 'Link escapes root.' );
				}array_pop( $parts );
			} else {
				$parts[] = $part;
			}
		}return $parts ? implode( '/', $parts ) . ( '/' === substr( $p, -1 ) ? '/' : '' ) : 'index.html';
	}
	/**
	 * Split bounded UTF-8 content into overlapping chunks.
	 *
	 * @param mixed $text Caller-supplied text.
	 * @param mixed $size Maximum chunk size.
	 * @param mixed $overlap Number of overlapping code points.
	 * @return mixed Result of the local operation.
	 * @throws \InvalidArgumentException If the supplied input is invalid or exceeds an operation limit.
	 */
	private static function chunks( $text, $size, $overlap ) {
		if ( $size < 1 || $size > 10000 || $overlap < 0 || $overlap >= $size ) {
			throw new \InvalidArgumentException( 'Invalid chunk and overlap sizes.' );
		}$chars = preg_split( '//u', $text, -1, PREG_SPLIT_NO_EMPTY );
		if ( false === $chars ) {
			throw new \InvalidArgumentException( 'Invalid UTF-8 text.' );
		}$len = count( $chars );
		$out  = array();
		for ( $i = 0;$i < $len;$i += $size - $overlap ) {
			if ( count( $out ) >= 500 ) {
				throw new \InvalidArgumentException( 'Chunk count exceeds 500.' );
			}$n    = min( $size, $len - $i );
			$out[] = array(
				'start' => $i,
				'end'   => $i + $n,
				'text'  => implode( '', array_slice( $chars, $i, $n ) ),
			);
			if ( $i + $n === $len ) {
				break;
			}
		}return $out;
	}
	/**
	 * Split Markdown text into heading-aware overlapping chunks.
	 *
	 * @param mixed $text Caller-supplied text.
	 * @param mixed $size Maximum chunk size.
	 * @param mixed $overlap Number of overlapping code points.
	 * @return mixed Result of the local operation.
	 * @throws \InvalidArgumentException If the supplied input is invalid or exceeds an operation limit.
	 */
	private static function heading_chunks( $text, $size, $overlap ) {
		$sections = array();
		$title    = '';
		$body     = array();
		$fence    = null;
		foreach ( preg_split( '/\r\n|\r|\n/', $text ) as $line ) {
			if ( preg_match( '/^\s*(`{3,}|~{3,})/', $line, $m ) ) {
				$mark = $m[1][0];
				if ( null === $fence ) {
					$fence = $mark;
				} elseif ( $fence === $mark ) {
					$fence = null;
				}
			}if ( null === $fence && preg_match( '/^ {0,3}#{1,6}\s+(.+?)\s*#*\s*$/u', $line, $m ) ) {
				if ( $body ) {
					$sections[] = array( $title, implode( "\n", $body ) );
				}$title = $m[1];
				$body   = array();
			} else {
				$body[] = $line;
			}
		}if ( $body ) {
			$sections[] = array( $title, implode( "\n", $body ) );
		}$out = array();
		foreach ( $sections as $section ) {
			foreach ( self::chunks( $section[1], $size, $overlap ) as $c ) {
				$c['heading'] = $section[0];
				$out[]        = $c;
				if ( count( $out ) > 500 ) {
					throw new \InvalidArgumentException( 'Too many chunks.' );
				}
			}
		}return $out;
	}

	/**
	 * Reject malformed CSV quoting before parsing.
	 *
	 * @param mixed $text Caller-supplied text.
	 * @param mixed $delimiter Single CSV delimiter.
	 * @return mixed Result of the local operation.
	 * @throws \InvalidArgumentException If the supplied input is invalid or exceeds an operation limit.
	 */
	private static function csv_quotes( $text, $delimiter ) {
		$state  = 'start';
		$length = strlen( $text );
		for ( $i = 0; $i < $length; $i++ ) {
			$c = $text[ $i ];
			if ( 'quoted' === $state ) {
				if ( '"' === $c ) {
					if ( $i + 1 < $length && '"' === $text[ $i + 1 ] ) {
						++$i;
					} else {
						$state = 'closed';
					}
				}
				continue;
			}
			if ( $c === $delimiter || "\n" === $c || "\r" === $c ) {
				$state = 'start';
				continue;
			}
			if ( 'closed' === $state ) {
				throw new \InvalidArgumentException( 'Unexpected characters after closing CSV quote.' );
			}
			if ( '"' === $c ) {
				if ( 'start' !== $state ) {
					throw new \InvalidArgumentException( 'Unexpected quote inside CSV field.' );
				} $state = 'quoted';
			} else {
				$state = 'unquoted';
			}
		}
		if ( 'quoted' === $state ) {
			throw new \InvalidArgumentException( 'Unclosed CSV quote.' );
		}
	}

	/**
	 * Encode strictly without WordPress's invalid UTF-8 repair fallback.
	 *
	 * @param mixed $value JSON-compatible caller data.
	 * @return string|false Encoded bytes or failure.
	 */
	private static function encode_json( $value ) {
        // phpcs:ignore WordPress.WP.AlternativeFunctions.json_encode_json_encode -- Strict native encoder preserves the input rejection and standalone test contract.
		return json_encode( $value, JSON_UNESCAPED_UNICODE, 32 );
	}

	/**
	 * Decode supplied CSV bytes for encoding inspection only.
	 *
	 * @param string $value Base64-encoded data, never executed.
	 * @return string|false Decoded bytes or failure.
	 */
	private static function decode_base64( $value ) {
        // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode -- Strict decoding of caller-supplied data for BOM and UTF-8 detection; no code execution.
		return base64_decode( $value, true );
	}

	/**
	 * Remove caption styling tags for text-length metrics.
	 *
	 * @param string $value Caption text.
	 * @return string Text used for character counting.
	 */
	private static function caption_text( $value ) {
        // phpcs:ignore WordPress.WP.AlternativeFunctions.strip_tags_strip_tags -- Pure caption parser strips tag delimiters without WordPress HTML-content sanitization semantics.
		return strip_tags( $value );
	}

	/**
	 * Parse supplied URL syntax without sending a request.
	 *
	 * @param string $value URL string.
	 * @param int    $component Requested URL component.
	 * @return mixed URL parts or failure.
	 */
	private static function url_parts( $value, $component = -1 ) {
		if ( function_exists( 'wp_parse_url' ) ) {
			return wp_parse_url( $value, $component );
		}
        // phpcs:ignore WordPress.WP.AlternativeFunctions.parse_url_parse_url -- Standalone tests of a pure syntax parser do not load WordPress.
		return parse_url( $value, $component );
	}

	/**
	 * Open an isolated in-memory stream for PHP CSV parsing.
	 *
	 * @return resource Memory stream.
	 * @throws \RuntimeException If the stream cannot be opened.
	 */
	private static function open_memory() {
        // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- Fixed php://memory stream; never a caller-controlled path or a disk file.
		$stream = fopen( 'php://memory', 'r+' );
		if ( false === $stream ) {
			throw new \RuntimeException( 'Cannot open CSV memory stream.' );
		}
		return $stream;
	}

	/**
	 * Write bounded caller data into the in-memory CSV stream.
	 *
	 * @param resource $stream Internal memory stream.
	 * @param string   $text   Bounded CSV data.
	 * @return void
	 * @throws \RuntimeException If the complete input cannot be written.
	 */
	private static function write_memory( $stream, $text ) {
        // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite -- Internal memory stream created by open_memory().
		$written = fwrite( $stream, $text );
		if ( strlen( $text ) !== $written ) {
			throw new \RuntimeException( 'Incomplete CSV memory write.' );
		}
	}

	/**
	 * Release the internal CSV memory stream.
	 *
	 * @param resource $stream Internal memory stream.
	 * @return void
	 */
	private static function close_memory( $stream ) {
        // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- Internal memory stream created by open_memory().
		fclose( $stream );
	}
}
