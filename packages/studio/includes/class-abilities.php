<?php
/**
 * AI / MCP compatibility layer built on the WordPress Abilities API.
 *
 * @package TFV\Studio
 */

namespace TFV\Studio;

defined( 'ABSPATH' ) || exit;

/**
 * Registers a small set of well-described, validated abilities. MCP servers
 * that adapt the Abilities API (Easy MCP AI: Tools → Abilities, or the
 * WordPress MCP Adapter) expose them as tools; no second MCP server is run.
 *
 * Every ability checks WordPress capabilities for the acting user, validates
 * input against a JSON schema, and every change is written to the audit log.
 * The same abilities are reachable over REST (tfv-studio/v1/run/<name>) for
 * WordPress versions without the Abilities API.
 */
final class Abilities {

	const CATEGORY = 'tfv-studio';

	/**
	 * Return the creative protocol or advisory fingerprint comparison.
	 *
	 * @param array $input Ability input.
	 * @return array|\WP_Error
	 */
	public static function atelier( $input ) {
		return Atelier::run( $input );
	}

	/**
	 * Discover component adapters for the current site.
	 *
	 * @return array|\WP_Error
	 */
	private static function atelier_components() {
		return Atelier_Components::discover();
	}

	/**
	 * Compile creative presentation without writing a site.
	 *
	 * @param array $input Ability input.
	 * @return array|\WP_Error
	 */
	private static function atelier_preview_creative( $input ) {
		return Creative_Compiler::preview( $input );
	}

	/**
	 * Retrieve bounded past creative lessons.
	 *
	 * @return array|\WP_Error
	 */
	private static function atelier_memory() {
		return Atelier_Runs::memory();
	}

	/**
	 * Read a project journal.
	 *
	 * @param array $input Ability input.
	 * @return array|\WP_Error
	 */
	private static function atelier_status( $input ) {
		return Atelier_Runs::status( $input );
	}

	/**
	 * Record a revisioned planning step.
	 *
	 * @param array $input Ability input.
	 * @return array|\WP_Error
	 */
	private static function atelier_transition( $input ) {
		return Atelier_Runs::transition( $input );
	}

	/**
	 * Registers hooks.
	 */
	public static function init() {
		add_action( 'wp_abilities_api_categories_init', array( __CLASS__, 'register_category' ) );
		add_action( 'wp_abilities_api_init', array( __CLASS__, 'register' ) );
		add_action( 'rest_api_init', array( __CLASS__, 'register_rest' ) );
	}

	/**
	 * Registers the ability category.
	 */
	public static function register_category() {
		if ( function_exists( 'wp_register_ability_category' ) ) {
			wp_register_ability_category(
				self::CATEGORY,
				array(
					'label'       => __( 'TFV Dynamic Studio', 'tfv-dynamic-studio' ),
					'description' => __( 'Build and edit premium pages, design presets and content collections. AI agents: call tfv-studio/get-ai-guide first.', 'tfv-dynamic-studio' ),
				)
			);
		}
	}

	/**
	 * Shorthand for a JSON schema string property.
	 *
	 * @param string $description Description.
	 * @param array  $extra       Extra schema keys.
	 * @return array
	 */
	private static function str( $description, $extra = array() ) {
		return array_merge(
			array(
				'type'        => 'string',
				'description' => $description,
			),
			$extra
		);
	}

	/**
	 * Shorthand for a JSON schema integer property.
	 *
	 * @param string $description Description.
	 * @return array
	 */
	private static function int( $description ) {
		return array(
			'type'        => 'integer',
			'description' => $description,
		);
	}

	/**
	 * Shorthand for a free-form object property.
	 *
	 * @param string $description Description.
	 * @return array
	 */
	private static function obj( $description ) {
		return array(
			'type'                 => 'object',
			'description'          => $description,
			'additionalProperties' => true,
		);
	}

	/**
	 * Ability definitions.
	 *
	 * @return array
	 */
	public static function definitions() {
		return array_merge( self::core_definitions(), Platform::definitions() );
	}

	/**
	 * Platform abilities (see Platform) use callbacks named platform_<ability>.
	 *
	 * @param string $method    Callback name.
	 * @param array  $arguments Callback arguments: the ability input.
	 * @return array|\WP_Error
	 * @throws \BadMethodCallException For any other unknown method.
	 */
	public static function __callStatic( $method, $arguments ) {
		if ( 0 === strpos( $method, 'platform_' ) ) {
			return Platform::run( str_replace( '_', '-', substr( $method, 9 ) ), isset( $arguments[0] ) && is_array( $arguments[0] ) ? $arguments[0] : array() );
		}
		throw new \BadMethodCallException( 'Unknown ability callback: ' . esc_html( $method ) );
	}

	/**
	 * Definitions of the design, content and skill abilities.
	 *
	 * @return array
	 */
	private static function core_definitions() {
		$post_id  = self::int( 'ID of the page or post to edit.' );
		$block    = self::str( 'Block reference: a path from get-page-outline (e.g. "0" or "2.1") or a block name such as "tfv/hero" (first match).' );
		$position = self::str( 'Where to insert: "start", "end" (default) or a 0-based top-level index as a string.' );

		return array(
			'atelier-components'            => array(
				'label'       => 'Discover reviewed interactive component adapters',
				'description' => 'Read-only catalogue of explicit Atelier adapters and actual registered block schema. No runtime registration or source execution. Editor and interaction tests remain required.',
				'capability'  => 'edit_pages',
				'readonly'    => true,
				'input'       => array(),
				'callback'    => 'atelier_components',
			),
			'atelier-preview-creative'      => array(
				'label'       => 'Preview a creative layout with editable content',
				'description' => 'Read-only design-first compiler for tfv.creative-layout.v1. Requires completed owner choices. Returns separate native Gutenberg markup, scoped responsive CSS, content map and capability blockers. No source code execution, site changes or publish authority.',
				'capability'  => 'edit_pages',
				'readonly'    => true,
				'input'       => array(
					'run_id'   => self::str( 'Existing owner-selected design-first run.' ),
					'document' => self::obj( 'schema, layout tree, native content regions, unresolved_features. See Creative Compiler documentation.' ),
				),
				'required'    => array( 'run_id', 'document' ),
				'callback'    => 'atelier_preview_creative',
			),
			'atelier-memory'                => array(
				'label'       => 'Read past Atelier lessons',
				'description' => 'Read bounded actor-reported lessons from recent Atelier journals on this site. No cross-site data, model training or design-template reuse.',
				'capability'  => 'edit_posts',
				'readonly'    => true,
				'input'       => array(),
				'callback'    => 'atelier_memory',
			),
			'atelier-status'                => array(
				'label'       => 'Read the Atelier project journal',
				'description' => 'Read the originating actor’s site-local creative journal or a limited mirror packet without concept intent. The packet does not prove reviewer independence.',
				'capability'  => 'edit_posts',
				'readonly'    => true,
				'input'       => array(
					'run_id' => self::str( 'Existing select-skills run ID.' ),
					'view'   => self::str( 'full or mirror.', array( 'enum' => array( 'full', 'mirror' ) ) ),
				),
				'required'    => array( 'run_id' ),
				'callback'    => 'atelier_status',
			),
			'atelier-transition'            => array(
				'label'       => 'Record an Atelier creative decision',
				'description' => 'Advance the site-local planning journal with current revision and exact ATELIER ACTION revision confirmation. Actions: start, intuition, prototype, critique, decide, handoff, build-review, repair-plan, finish-review, feedback. No page writes, code execution, model calls or publishing.',
				'capability'  => 'edit_posts',
				'input'       => array(
					'run_id'       => self::str( 'Existing select-skills run ID.' ),
					'action'       => self::str( 'Planning step.', array( 'enum' => array( 'start', 'intuition', 'prototype', 'critique', 'decide', 'handoff', 'build-review', 'repair-plan', 'finish-review', 'feedback' ) ) ),
					'revision'     => self::int( 'Current revision from atelier-status.' ),
					'confirmation' => self::str( 'ATELIER ACTION revision, e.g. ATELIER START 0.' ),
					'data'         => self::obj( 'intuition: vision; prototype: attachment_id; critique: observation; decide: decision (KEEP/REFINE/REIMAGINE), reason; handoff: implementation, content_map, capability_gaps, route (native-compiler/creative-compiler/reviewed-component-needed/unresolved), design_ir when native, creative_layout when creative; build-review: page_id, attachment_id, observation; repair-plan: reason, fixes (1-12 strings); finish-review: reason; feedback: lesson.' ),
				),
				'required'    => array( 'run_id', 'action', 'revision', 'confirmation' ),
				'callback'    => 'atelier_transition',
			),
			'atelier'                       => array(
				'label'       => 'Nexus Atelier creative exploration',
				'description' => 'Read-only creative freedom protocol or advisory comparison of supplied design DNA. No model invocation, visual inspection, execution or site mutation. Existing project selection gates still apply.',
				'capability'  => 'edit_posts',
				'readonly'    => true,
				'input'       => array(
					'action'     => self::str( 'protocol or compare.', array( 'enum' => array( 'protocol', 'compare' ) ) ),
					'candidate'  => self::obj( 'Fingerprint with id, composition, reading_path, first_decision, proof, typography, imagery, interaction, rhythm.' ),
					'references' => array(
						'type'     => 'array',
						'maxItems' => 20,
						'items'    => self::obj( 'Reference fingerprint with the same fields.' ),
					),
				),
				'callback'    => 'atelier',
			),
			'discover-capabilities'         => array(
				'label'       => 'Discover capabilities for project intent',
				'description' => 'Read-only ranked discovery of registered native blocks, FuresArt design elements, reviewed Atelier adapters and source-only gaps. Search by visitor task, interaction or composition; registration is not QA. No requirement to use any candidate.',
				'capability'  => 'edit_pages',
				'readonly'    => true,
				'input'       => array(
					'query' => self::str( 'Specific capability and visitor-task terms, preferably English; 1-40 distinct terms.' ),
					'limit' => self::int( 'Optional maximum per candidate group, 1-12; default 8.' ),
				),
				'required'    => array( 'query' ),
				'callback'    => 'discover_capabilities',
			),
			'get-design-elements'           => array(
				'label'       => 'Discover FuresArt design elements',
				'description' => 'Discover named native Gutenberg design blocks with source CSS selectors, JS behaviors and editor control mappings. Use these reusable elements in NEW designs; never paste the original page code into WordPress.',
				'capability'  => 'edit_posts',
				'readonly'    => true,
				'input'       => array(
					'id'          => self::str( 'Optional stable element ID, e.g. tfv.feeling-explorer.v1.' ),
					'kind'        => self::str( 'Optional element type: block, mapping or pattern.' ),
					'source_site' => self::str( 'Optional source folder slug, e.g. cct-erinnerung.' ),
				),
				'callback'    => 'design_elements',
			),
			'get-ai-guide'                  => array(
				'label'       => 'Get the AI guide',
				'description' => 'START HERE. How to work with this plugin: all tools, how network writes work, the rules that keep the site editable by the customer, step-by-step workflows, MCP limits and error handling. Optional topic: goal, tools, rules, workflows, network, limits, errors.',
				'capability'  => 'edit_posts',
				'readonly'    => true,
				'input'       => array( 'topic' => self::str( 'Optional section: goal, tools, rules, workflows, network, limits or errors.' ) ),
				'callback'    => 'ai_guide',
			),
			'list-skills'                   => array(
				'label'       => 'List agent skills',
				'description' => 'The seven agent skills of this plugin (art direction, theme system, experience, sections, interactions, editability audit, operations): role, stage, whether they are always on, the abilities each uses and its handoff.',
				'capability'  => 'edit_posts',
				'readonly'    => true,
				'input'       => array(),
				'callback'    => 'list_skills',
			),
			'select-skills'                 => array(
				'label'       => 'Select the skills for a task',
				'description' => 'CALL FIRST. For a new website or complete redesign pass project_phase initial-design or redesign; ask the owner to choose 1 editability-first, 2 design-first or 0 automatic, before creating anything. Both require editable content. After priority, use project-design-choice for the required palette and design selections. Pass design_priority only after explicit choice. For every design, build, conversion, content or operations task. Pass the task as the user wrote it. Returns the skills to use in working order (always-on skills, skills the user named, skills that match the task), each with a brief of its rules, the abilities it may call and the handoff fields it must return, plus a run_id for submit-skill-handoff. skills: names the user asked for ("use the creative-art-director skill"). mode: brief (default, short) or full.',
				'capability'  => 'edit_posts',
				'input'       => array(
					'task'                 => self::str( 'The task as the user wrote it.' ),
					'project_phase'        => self::str( 'Classify initial site design, complete redesign or routine work. Initial design and redesign require an explicit owner choice.', array( 'enum' => array( 'initial-design', 'redesign', 'routine' ) ) ),
					'design_priority'      => self::str( 'Explicit owner choice: editability-first, design-first, or auto only when the owner chose 0.', array( 'enum' => array( 'editability-first', 'design-first', 'auto' ) ) ),
					'recommended_priority' => self::str( 'Recommendation only if the owner delegated the priority decision.', array( 'enum' => Design_Priority::MODES ) ),
					'priority_reason'      => self::str( 'Explain the recommended mode when auto was chosen.' ),
					'skills'               => array(
						'type'        => 'array',
						'description' => 'Skills the user asked for by name, e.g. ["creative-art-director"].',
						'items'       => array( 'type' => 'string' ),
					),
					'mode'                 => array(
						'type' => 'string',
						'enum' => array( 'brief', 'full' ),
					),
				),
				'required'    => array( 'task' ),
				'callback'    => 'select_skills',
			),
			'project-design-choice'         => array(
				'label'       => 'Research and select the project design',
				'description' => 'Initial design flow after select-skills: propose four palettes, wait for a numbered choice, run project-scoped discover-capabilities after palette selection, propose four structurally different designs using the chosen palette and capability decisions, wait for a numbered choice, then build. 0 delegates a choice to the recommendation. Status is read-only; transitions save planning state only. Outside design-first Atelier mode use actual Design Knowledge source paths. In Atelier creative freedom, label candidates creative_basis: intuition or research. Get architecture signature/visual_dna schema with get-skill.',
				'capability'  => 'edit_posts',
				'input'       => array(
					'run_id'                => self::str( 'Project skill run on the target site.' ),
					'action'                => self::str( 'Stage action.', array( 'enum' => array( 'status', 'propose-palettes', 'choose-palette', 'discover-capabilities', 'propose-directions', 'choose-direction' ) ) ),
					'revision'              => self::int( 'Current project revision from status; required for transitions.' ),
					'capability_queries'    => array(
						'type'     => 'array',
						'minItems' => 1,
						'maxItems' => 4,
						'items'    => self::str( 'Project-specific visitor task, interaction or composition query.' ),
					),
					'options'               => array(
						'type'     => 'array',
						'minItems' => 4,
						'maxItems' => 4,
						'items'    => self::obj( 'number (1-4), name, rationale, creative_basis (research or intuition); source_path and source_application required for research. Palettes: colors object {surface,surface_alt,ink,primary,on_primary,accent}. Directions: palette_number (selected number), palette_application, composition, typography, imagery, interaction, tradeoff, wireframe, signature and visual_dna from architecture schema; capability_decisions list of {action,ids,reason} using project discovery results. Action adopt/adapt/combine/create/decline. No component is mandatory.' ),
					),
					'recommended'           => self::int( 'Recommended candidate number 1-4.' ),
					'recommendation_reason' => self::str( 'Evidence-based reason for recommendation.' ),
					'choice'                => self::int( 'Actual owner choice 1-4, or 0 for explicitly delegated automatic choice.' ),
					'confirmation'          => self::str( 'After owner response only: CHOOSE PALETTE n or CHOOSE DIRECTION n.' ),
				),
				'required'    => array( 'run_id', 'action' ),
				'callback'    => 'project_design_choice',
			),
			'set-design-priority'           => array(
				'label'       => 'Save the owner-selected design priority',
				'description' => 'Save the explicit owner choice on this target site only. Both modes keep customer content editable. Does not grant permissions or change existing pages. Ask first; confirmation must be SET DESIGN PRIORITY followed by the chosen mode.',
				'capability'  => 'manage_options',
				'input'       => array(
					'design_priority' => self::str( 'Explicit choice.', array( 'enum' => Design_Priority::MODES ) ),
					'confirmation'    => self::str( 'Exact SET DESIGN PRIORITY editability-first or SET DESIGN PRIORITY design-first.' ),
				),
				'required'    => array( 'design_priority', 'confirmation' ),
				'callback'    => 'save_design_priority',
			),
			'get-skill'                     => array(
				'label'       => 'Read an agent skill',
				'description' => 'Full instructions of one skill, or part: instructions (default), schema (its handoff JSON Schema), example, evals, quality (shared quality standard), sources (the 27-record Design Architecture Director research atlas), all, or a section title.',
				'capability'  => 'edit_posts',
				'readonly'    => true,
				'input'       => array(
					'skill' => self::str( 'Skill id, e.g. block-theme-architect.' ),
					'part'  => self::str( 'instructions, schema, example, evals, quality, sources, rules, evidence, house-style, protocols, all or a section title.' ),
				),
				'required'    => array( 'skill' ),
				'callback'    => 'get_skill',
			),
			'submit-skill-handoff'          => array(
				'label'       => 'Return a skill handoff',
				'description' => 'Submit the structured result of one skill of a run. It is checked against the skill\'s JSON Schema and against the site: registered blocks, the run\'s site only, routes and components that point to each other, fonts and contrast, the real audit-editability score, evidence for customer edit tests and no hidden instructions. Rejected handoffs list the failing fields; after 3 rejections the skill is blocked for the owner. handoff_json takes the same as a JSON string.',
				'capability'  => 'edit_posts',
				'input'       => array(
					'run_id'       => self::str( 'run_id from select-skills.' ),
					'skill'        => self::str( 'Skill id.' ),
					'handoff'      => self::obj( 'The handoff object (see get-skill part schema / example).' ),
					'handoff_json' => self::str( 'The handoff as a JSON string, instead of handoff.' ),
				),
				'required'    => array( 'run_id', 'skill' ),
				'callback'    => 'submit_skill_handoff',
			),
			'get-skill-run'                 => array(
				'label'       => 'Status of a skill run',
				'description' => 'What each skill of a run returned, what is missing or blocked, the next skill and the release gates (all handoffs accepted, audit-editability 100 measured by the server, customer-role edit test, human design review).',
				'capability'  => 'edit_posts',
				'readonly'    => true,
				'input'       => array( 'run_id' => self::str( 'run_id from select-skills.' ) ),
				'required'    => array( 'run_id' ),
				'callback'    => 'get_skill_run',
			),
			'audit-editability'             => array(
				'label'       => 'Audit customer editability',
				'description' => 'Read-only check before delivery: finds what keeps the customer from editing the site by hand (CSS !important overriding block settings, hard-coded colors, Custom HTML or classic content, blocks of inactive plugins, images without media ID or alt text) and gives a fix for each finding with a 0-100 score. Omit post_id to scan the latest 50 published pages, posts and templates.',
				'capability'  => 'edit_pages',
				'readonly'    => true,
				'input'       => array(
					'post_id' => self::int( 'Optional: audit only this page.' ),
					'limit'   => self::int( 'Optional: number of recent items to scan (1-200, default 50).' ),
				),
				'callback'    => 'audit_editability',
			),
			'get-blueprint-schema'          => array(
				'label'       => 'Get the Site Blueprint format',
				'description' => 'The JSON Schema of a Site Blueprint (one JSON document describing design, header, footer, menu and pages), an example (a site kit as blueprint) and pattern_slots: for every library pattern the block paths and the keys you may set (content overrides). Read this before writing a blueprint.',
				'capability'  => 'edit_pages',
				'readonly'    => true,
				'input'       => array( 'example' => self::str( 'Optional kit slug for the example (default tour-operator).' ) ),
				'callback'    => 'blueprint_schema',
			),
			'validate-blueprint'            => array(
				'label'       => 'Validate a Site Blueprint',
				'description' => 'Check a blueprint without changing anything: errors (with JSON paths) block apply-blueprint, warnings are advice (e.g. Custom HTML the customer cannot edit).',
				'capability'  => 'edit_pages',
				'readonly'    => true,
				'input'       => array( 'blueprint' => self::obj( 'The blueprint object.' ) ),
				'required'    => array( 'blueprint' ),
				'callback'    => 'validate_blueprint',
			),
			'apply-blueprint'               => array(
				'label'       => 'Build a site from a Site Blueprint',
				'description' => 'Create the pages, menu, header, footer and design described by a blueprint as normal WordPress content. Existing page slugs are kept. Pages are drafts unless status "publish". Options design, parts, front (default true). Returns install_id; remove-site-kit undoes it.',
				'capability'  => 'edit_theme_options',
				'input'       => array(
					'blueprint' => self::obj( 'The blueprint object.' ),
					'status'    => self::str( 'Optional: "draft" or "publish" for all pages.' ),
					'design'    => array( 'type' => 'boolean' ),
					'parts'     => array( 'type' => 'boolean' ),
					'front'     => array( 'type' => 'boolean' ),
				),
				'required'    => array( 'blueprint' ),
				'callback'    => 'apply_blueprint',
			),
			'export-blueprint'              => array(
				'label'       => 'Export the site as a Site Blueprint',
				'description' => 'Describe the current site as a blueprint: design preset and tokens, header and footer markup, published pages (as block markup). Use it to copy a site, to version it, or as a starting point to edit.',
				'capability'  => 'edit_theme_options',
				'readonly'    => true,
				'input'       => array(
					'limit'           => self::int( 'Pages to include (default 30).' ),
					'include_content' => array( 'type' => 'boolean' ),
				),
				'callback'    => 'export_blueprint',
			),
			'export-theme'                  => array(
				'label'       => 'Export the design as a block theme',
				'description' => 'Create a standalone WordPress block theme from the current design (theme.json with palette, fonts, fluid sizes and spacing; header, footer and page templates; bundled fonts). The customer edits it in Appearance → Editor and it works without TFV Dynamic Studio. Returns a zip URL; install:true also installs it (not activated).',
				'capability'  => 'edit_theme_options',
				'input'       => array(
					'name'        => self::str( 'Theme name.' ),
					'slug'        => self::str( 'Optional folder name.' ),
					'author'      => self::str( 'Optional author.' ),
					'description' => self::str( 'Optional description.' ),
					'install'     => array( 'type' => 'boolean' ),
				),
				'callback'    => 'export_theme',
			),
			'convert-to-core'               => array(
				'label'       => 'Convert a page to core blocks',
				'description' => 'Make a page independent of the plugin: hero → cover, cards → columns, gallery → gallery, accordion → details, button → buttons. Blocks without a faithful core equivalent are kept and listed. mode: copy (default, new draft), replace (keeps a revision) or dry_run.',
				'capability'  => 'edit_pages',
				'input'       => array(
					'post_id' => $post_id,
					'mode'    => self::str( 'copy (default), replace or dry_run.' ),
				),
				'required'    => array( 'post_id' ),
				'callback'    => 'convert_to_core',
			),
			'preview-design'                => array(
				'label'       => 'Preview design-to-Gutenberg conversion (read only)',
				'description' => 'TFV Nexus native MCP: read-only, quality-gated analysis of a versioned external design IR. Returns editable Gutenberg markup and explicit fidelity blockers; never creates a post. Review before using compile-design.',
				'capability'  => 'edit_posts',
				'readonly'    => true,
				'input'       => array(
					'document' => self::obj( 'tfv.design-ir.v1, from the separate browser capture adapter.' ),
				),
				'required'    => array( 'document' ),
				'callback'    => 'preview_design',
			),
			'compile-design'                => array(
				'label'       => 'Compile source IR into editable Gutenberg (draft only)',
				'description' => 'TFV Nexus native MCP: compile reviewed tfv.design-ir.v1 to core/TFV blocks. draft creates a NEW page draft only after zero known fidelity blockers. dry_run makes no WordPress changes. No publishing, existing-page overwrite or foreign JS execution.',
				'capability'  => 'edit_pages',
				'input'       => array(
					'document' => self::obj( 'Versioned normalized source design IR.' ),
					'mode'     => self::str( 'dry_run (default) or draft only.' ),
					'title'    => self::str( 'Required title for new draft.' ),
				),
				'required'    => array( 'document' ),
				'callback'    => 'compile_design',
			),
			'design-page'                   => array(
				'label'       => 'Design a page from a brief',
				'description' => 'AI Designer: describe the page in words (German, English or Turkish) and get an editable block page. Picks the industry, design preset and library sections from the brief (e.g. "Boutique hotel at the Adriatic coast, rooms, gallery, prices and booking request"), sets the TFV landing template and returns the outline with text slots to fill via update-block. Options: title, headline, tagline, industry (boutique-hotel, tour-operator, classic-car-tours, destination, wellness-spa, agency), preset, sections (pattern slugs, overrides the planner), apply_design (also switch the site preset), brand {primary, accent, heading_font, body_font}, status, dry_run (plan only).',
				'capability'  => 'edit_pages',
				'input'       => array(
					'brief'        => self::str( 'What the page is about, who it is for and what it must contain.' ),
					'title'        => self::str( 'Page title.' ),
					'headline'     => self::str( 'Optional hero heading.' ),
					'tagline'      => self::str( 'Optional hero text.' ),
					'industry'     => self::str( 'Optional: boutique-hotel, tour-operator, classic-car-tours, destination, wellness-spa or agency.' ),
					'preset'       => self::str( 'Optional design preset slug.' ),
					'sections'     => array(
						'type'        => 'array',
						'items'       => array( 'type' => 'string' ),
						'description' => 'Optional pattern slugs; overrides the planner.',
					),
					'apply_design' => array(
						'type'        => 'boolean',
						'description' => 'Also apply the chosen preset to the whole site.',
					),
					'brand'        => self::obj( 'Optional brand tokens, e.g. {"primary":"#0b2a3c","accent":"#c8a45a"}.' ),
					'status'       => self::str( '"draft" (default) or "publish".' ),
					'dry_run'      => array(
						'type'        => 'boolean',
						'description' => 'Only return the plan.',
					),
				),
				'callback'    => 'design_page',
			),
			'set-responsive'                => array(
				'label'       => 'Set per-device design of a block',
				'description' => 'Responsive Studio: set desktop, tablet or mobile settings on any block (TFV, core or third-party) without touching its HTML: hide, paddingTop, paddingBottom, paddingLeft, paddingRight, marginTop, marginBottom, minHeight, maxWidth (CSS lengths), textAlign (left/center/right), fontScale (50-200 %), order (-20..20). The customer sees and edits the same values in the block sidebar.',
				'capability'  => 'edit_posts',
				'input'       => array(
					'post_id'  => $post_id,
					'block'    => $block,
					'device'   => self::str( 'desktop, tablet or mobile.' ),
					'settings' => self::obj( 'e.g. {"hide":true} or {"paddingTop":"24px","textAlign":"center","fontScale":85}.' ),
				),
				'required'    => array( 'post_id', 'block', 'device', 'settings' ),
				'callback'    => 'set_responsive',
			),
			'list-block-styles'             => array(
				'label'       => 'List block styles',
				'description' => 'The site block styles: named looks for block types (e.g. a "section" style for core/group that also styles the headings, links and buttons inside). Blocks use them through the class is-style-<name>; the customer edits them in Appearance → Editor → Styles → Blocks.',
				'capability'  => 'edit_theme_options',
				'readonly'    => true,
				'input'       => array(),
				'callback'    => 'list_block_styles',
			),
			'save-block-style'              => array(
				'label'       => 'Create or update a block style',
				'description' => 'Define a reusable look in theme.json style data instead of custom CSS, so the customer can edit it visually. Pass styles: [{…}] to save several at once. name (slug), label, blocks (e.g. ["core/group"]) and style: color, typography, spacing, border, shadow, dimensions, background, outline, plus elements {link, heading, h1-h6, button, caption, cite} (links/buttons may have ":hover", ":focus-visible") and blocks {"core/heading": {...}} for blocks inside. Use palette variables (var(--wp--preset--color--<slug>)) and preset sizes. Every change is kept for rollback-block-styles.',
				'capability'  => 'edit_theme_options',
				'input'       => array(
					'name'   => self::str( 'Style slug, e.g. "section" (class is-style-section).' ),
					'label'  => self::str( 'Name shown in the editor.' ),
					'blocks' => array(
						'type'        => 'array',
						'description' => 'Block types, e.g. ["core/group"].',
						'items'       => array( 'type' => 'string' ),
					),
					'style'  => self::obj( 'theme.json style data.' ),
					'styles' => array(
						'type'        => 'array',
						'description' => 'Several styles at once: [{name, label, blocks, style}, …] instead of name/blocks/style.',
						'items'       => array( 'type' => 'object' ),
					),
				),
				'callback'    => 'save_block_style',
			),
			'delete-block-style'            => array(
				'label'       => 'Delete a block style',
				'description' => 'Remove a block style. Blocks keep their is-style-<name> class but lose the look; convert them first if needed.',
				'capability'  => 'edit_theme_options',
				'input'       => array( 'name' => self::str( 'Style slug.' ) ),
				'required'    => array( 'name' ),
				'callback'    => 'delete_block_style',
			),
			'rollback-block-styles'         => array(
				'label'       => 'Undo the last block style change',
				'description' => 'Restore the block styles as they were before the last save or delete.',
				'capability'  => 'edit_theme_options',
				'input'       => array(),
				'callback'    => 'rollback_block_styles',
			),
			'list-component-styles'         => array(
				'label'       => 'List component styles',
				'description' => 'Site-wide design settings for the parts of TFV blocks that Global Styles cannot reach (card, accordion, tabs, timeline, iconbox, map, hero) and for the navigation and language switcher. Returns the stored settings and the schema (setting, type, CSS variable). Use these instead of custom CSS; the customer edits them in TFV Studio → Design → Components.',
				'capability'  => 'edit_theme_options',
				'readonly'    => true,
				'input'       => array(),
				'callback'    => 'list_component_styles',
			),
			'save-component-styles'         => array(
				'label'       => 'Save component styles',
				'description' => 'Merge component settings, e.g. {"components": {"card": {"radius": "11px", "titleSize": "19px", "linkBackground": "palette:gold", "mobile": {"padding": "8px 5px"}}}, "breakpoints": {"tablet": 1100, "mobile": 780}}. Values are CSS values; "palette:<slug>" and "font:<slug>" use the palette and font presets; null removes a setting; replace: true starts from empty. Every change is kept for rollback-component-styles.',
				'capability'  => 'edit_theme_options',
				'input'       => array(
					'components'  => self::obj( 'Component => settings, with optional tablet/mobile objects.' ),
					'breakpoints' => self::obj( '{"tablet": px, "mobile": px} max-width breakpoints.' ),
					'replace'     => array(
						'type'        => 'boolean',
						'description' => 'Replace all stored settings instead of merging.',
					),
				),
				'callback'    => 'save_component_styles',
			),
			'rollback-component-styles'     => array(
				'label'       => 'Undo the last component style change',
				'description' => 'Restore the component styles as they were before the last save.',
				'capability'  => 'edit_theme_options',
				'input'       => array(),
				'callback'    => 'rollback_component_styles',
			),
			'list-theme-parts'              => array(
				'label'       => 'List header, footer and page template designs',
				'description' => 'Theme Builder: header and footer designs, whether the site has customized header/footer parts, and the TFV page templates (tfv-landing, tfv-page, tfv-detail, tfv-canvas).',
				'capability'  => 'edit_theme_options',
				'readonly'    => true,
				'input'       => array(),
				'callback'    => 'list_theme_parts',
			),
			'apply-theme-part'              => array(
				'label'       => 'Apply a header or footer design',
				'description' => 'Theme Builder: replace the site header or footer with a design from list-theme-parts. Built from core blocks (logo, title, navigation, buttons, social icons) with palette colors, so the customer edits it in Appearance → Editor. The previous version is kept for restore-theme-part. Optional menu_id points the navigation blocks to a wp_navigation menu.',
				'capability'  => 'edit_theme_options',
				'input'       => array(
					'area'    => self::str( 'header or footer.' ),
					'design'  => self::str( 'Design slug, e.g. header-classic.' ),
					'menu_id' => self::int( 'Optional wp_navigation post ID.' ),
				),
				'required'    => array( 'area', 'design' ),
				'callback'    => 'apply_theme_part',
			),
			'restore-theme-part'            => array(
				'label'       => 'Restore the previous header or footer',
				'description' => 'Undo apply-theme-part for header or footer.',
				'capability'  => 'edit_theme_options',
				'input'       => array( 'area' => self::str( 'header or footer.' ) ),
				'required'    => array( 'area' ),
				'callback'    => 'restore_theme_part',
			),
			'set-page-template'             => array(
				'label'       => 'Set the template of a page',
				'description' => 'Assign a page template, e.g. tfv-landing (full width, no title), tfv-page, tfv-detail, tfv-canvas or a theme template; "default" resets it.',
				'capability'  => 'edit_pages',
				'input'       => array(
					'post_id'  => $post_id,
					'template' => self::str( 'Template slug or "default".' ),
				),
				'required'    => array( 'post_id', 'template' ),
				'callback'    => 'set_page_template',
			),
			'list-site-kits'                => array(
				'label'       => 'List ready-made site kits',
				'description' => 'Premium Library: complete starter sites (design preset, header, footer, pages, menu): boutique-hotel, tour-operator, classic-car-tours, destination, wellness-spa, agency. Also lists previous installs.',
				'capability'  => 'edit_theme_options',
				'readonly'    => true,
				'input'       => array(),
				'callback'    => 'list_site_kits',
			),
			'install-site-kit'              => array(
				'label'       => 'Install a site kit',
				'description' => 'Create a complete starter site: pages from library sections (existing slugs are kept), a main menu, header and footer, the design preset and the front page. Pages are drafts unless status "publish". Options design, parts, front (default true). Returns install_id for remove-site-kit.',
				'capability'  => 'edit_theme_options',
				'input'       => array(
					'kit'    => self::str( 'Kit slug from list-site-kits.' ),
					'status' => self::str( '"draft" (default) or "publish".' ),
					'design' => array( 'type' => 'boolean' ),
					'parts'  => array( 'type' => 'boolean' ),
					'front'  => array( 'type' => 'boolean' ),
				),
				'required'    => array( 'kit' ),
				'callback'    => 'install_site_kit',
			),
			'remove-site-kit'               => array(
				'label'       => 'Remove an installed site kit',
				'description' => 'Undo install-site-kit: created pages to the trash, menu deleted, header/footer, design and front page restored.',
				'capability'  => 'edit_theme_options',
				'input'       => array( 'install_id' => self::str( 'From install-site-kit or list-site-kits.' ) ),
				'required'    => array( 'install_id' ),
				'callback'    => 'remove_site_kit',
			),
			'get-site-context'              => array(
				'label'       => 'Get TFV site context',
				'description' => 'Returns everything needed before building or editing pages: active design preset and tokens, enabled content collections with their fields, available TFV blocks, pattern slugs and page templates. Call this before building (after get-ai-guide).',
				'capability'  => 'edit_posts',
				'readonly'    => true,
				'input'       => array(),
				'callback'    => 'site_context',
			),
			'get-component-contract-schema' => array(
				'label'       => 'Read editable component contract format',
				'description' => 'Returns the safe, versioned schema and example for AI-proposed Gutenberg components. Only fields and controls, not executable code; no site writes.',
				'capability'  => 'edit_posts',
				'readonly'    => true,
				'input'       => array(),
				'callback'    => 'component_contract_schema',
			),
			'plan-capability-expansion'     => array(
				'label'       => 'Plan a capability selected for creation',
				'description' => 'Read-only: validate a typed Design Forge component contract for a CREATE decision in the owner-selected project direction. Reports actual registered alternatives, editor fields, implementation gaps and test requirements. Never creates or installs code. Get the component contract schema first.',
				'capability'  => 'edit_pages',
				'readonly'    => true,
				'input'       => array(
					'run_id'         => self::str( 'Current project skill run on the target site.' ),
					'decision_index' => self::int( 'Zero-based CREATE decision index in the selected direction.' ),
					'contract'       => self::obj( 'Bounded typed component contract from get-component-contract-schema.' ),
				),
				'required'    => array( 'run_id', 'decision_index', 'contract' ),
				'callback'    => 'plan_capability_expansion',
			),
			'plan-adaptive-component'       => array(
				'label'       => 'Validate and plan an editable design component',
				'description' => 'Read-only Design Forge stage 3. Validate an AI-proposed editable component contract against a whitelist; compare its feature with actually registered blocks; report a safe implementation plan and missing approvals. Never creates blocks, writes PHP/CSS/JS, or claims visual or editability validation.',
				'capability'  => 'edit_posts',
				'readonly'    => true,
				'input'       => array(
					'contract' => self::obj( 'Structured component contract; call get-component-contract-schema first. Unknown keys, executable source and raw HTML/CSS are rejected.' ),
				),
				'required'    => array( 'contract' ),
				'callback'    => 'plan_adaptive_component',
			),
			'analyze-design-needs'          => array(
				'label'       => 'Analyze design requirements against installed blocks',
				'description' => 'Read-only Design Forge gap report. Submit a structured feature list interpreted from a reference image or design brief. Returns native/adaptive_candidate/requires_custom_component with registered metadata evidence and editable-design test requirements. It does NOT inspect pixels, write CSS, generate code or change site content.',
				'capability'  => 'edit_posts',
				'readonly'    => true,
				'input'       => array(
					'scope'        => array(
						'type'        => 'string',
						'enum'        => array( 'all', 'tfv', 'core' ),
						'description' => 'Registered block providers to consider (default all).',
					),
					'requirements' => array(
						'type'        => 'array',
						'description' => 'From a visual reference or design brief: feature requirements (1 to 24). Use get-design-capabilities to see installed blocks; supported feature names appear in the report.',
						'minItems'    => 1,
						'maxItems'    => Design_Interpreter::MAX_REQUIREMENTS,
						'items'       => array(
							'type'                 => 'object',
							'properties'           => array(
								'id'      => array(
									'type'        => 'string',
									'maxLength'   => 64,
									'description' => 'Optional unique slug, e.g. hero.',
								),
								'feature' => array(
									'type' => 'string',
									'enum' => array_keys( Design_Interpreter::catalog() ),
								),
								'value'   => array(
									'type'        => 'string',
									'maxLength'   => 64,
									'description' => 'Optional preset name for motion.* features only.',
								),
							),
							'required'             => array( 'feature' ),
							'additionalProperties' => false,
						),
					),
				),
				'required'    => array( 'requirements' ),
				'callback'    => 'analyze_design_needs',
			),
			'get-design-capabilities'       => array(
				'label'       => 'Inspect design capabilities',
				'description' => 'Read-only versioned inventory of registered core/TFV blocks, declared visual supports, editable attribute schemas and TFV design features. Metadata only: not proof of visual editor or frontend behaviour. Use before planning an adaptive component.',
				'capability'  => 'edit_posts',
				'readonly'    => true,
				'input'       => array(
					'scope' => array(
						'type'        => 'string',
						'enum'        => array( 'tfv', 'core', 'all' ),
						'description' => 'Which registered blocks to inspect (default tfv).',
					),
					'block' => self::str( 'Optional exact registered block name, e.g. tfv/hero or core/group.' ),
				),
				'callback'    => 'design_capabilities',
			),
			'list-blocks'                   => array(
				'label'       => 'List TFV blocks and attributes',
				'description' => 'Returns the attribute schema of all TFV blocks (or one block). All TFV blocks are server-rendered: they are stored as a block comment with JSON attributes only, so they can never become invalid in the editor.',
				'capability'  => 'edit_posts',
				'readonly'    => true,
				'input'       => array( 'block' => self::str( 'Optional block name, e.g. "tfv/hero".' ) ),
				'callback'    => 'list_blocks',
			),
			'list-patterns'                 => array(
				'label'       => 'List TFV design patterns',
				'description' => 'Returns the reusable design sections (hero, about, services, tours, rooms, gallery, testimonials, statistics, pricing, FAQ, contact, call to action, footer) and full page templates with their slugs.',
				'capability'  => 'edit_posts',
				'readonly'    => true,
				'input'       => array( 'category' => self::str( 'Optional category slug such as "tfv-hero".' ) ),
				'callback'    => 'list_patterns',
			),
			'get-delivery-report'           => array(
				'label'       => 'Delivery report for a finished site',
				'description' => 'Last step before handing a site to the customer: every published page with its editability score and findings, the site-wide audit, a verdict (ready or what is missing) and a short guide for the customer in the site language (German, Turkish or English) on changing texts, images, sections, design and motion. Read-only. It cannot see the design: also check every page on desktop and mobile.',
				'capability'  => 'edit_posts',
				'readonly'    => true,
				'input'       => array(
					'limit' => array(
						'type'        => 'integer',
						'description' => 'How many pages to include (default 100, max 300).',
					),
				),
				'callback'    => 'delivery_report',
			),
			'get-pattern-usage'             => array(
				'label'       => 'Where TFV sections are used',
				'description' => 'Counts which library patterns (sections) are used on the published pages, posts, templates and template parts of this site, with the pages that use each, and lists the patterns never used. Sections carry their pattern name in metadata.tfvPattern from Studio 0.12.11 on; older ones are not counted.',
				'capability'  => 'edit_posts',
				'readonly'    => true,
				'input'       => array(
					'limit' => array(
						'type'        => 'integer',
						'description' => 'How many items to scan, most recently changed first (default 200, max 1000).',
					),
				),
				'callback'    => 'pattern_usage',
			),
			'list-design-presets'           => array(
				'label'       => 'List design presets',
				'description' => 'Returns all design presets with their tokens and the active one: Alpine Luxury, Mediterranean Travel, Classic Heritage, Modern Minimal, Boutique Hotel, Nordic Calm, Desert Oasis, City Night (dark), Wellness Spa, Riviera Deco, plus presets saved on this site.',
				'capability'  => 'edit_posts',
				'readonly'    => true,
				'input'       => array(),
				'callback'    => 'list_presets',
			),
			'apply-design-preset'           => array(
				'label'       => 'Apply a design preset',
				'description' => 'Switches the site-wide design preset (colors, fonts, radius, buttons). Content is never changed and the previous design can be restored with rollback-design.',
				'capability'  => 'edit_theme_options',
				'idempotent'  => true,
				'input'       => array(
					'preset'         => self::str( 'Preset slug from list-design-presets, e.g. alpine-luxury, mediterranean-travel, classic-heritage, modern-minimal, boutique-hotel, nordic-calm, desert-oasis, city-night, wellness-spa or riviera-deco.' ),
					'keep_overrides' => array(
						'type'        => 'boolean',
						'description' => 'Keep custom token overrides (default false).',
					),
				),
				'required'    => array( 'preset' ),
				'callback'    => 'apply_preset',
			),
			'update-design-tokens'          => array(
				'label'       => 'Update design tokens',
				'description' => 'Overrides individual design tokens on top of the active preset, e.g. the brand color. Colors are 6-digit hex values. Valid tokens: primary, on_primary, accent, surface, surface_alt, ink, muted, line, heading_font, body_font, heading_weight, heading_scale, radius, button_radius, button_transform, shadow, content_width, wide_width, section_spacing.',
				'capability'  => 'edit_theme_options',
				'idempotent'  => true,
				'input'       => array( 'tokens' => self::obj( 'Token map, e.g. {"primary":"#123456"}.' ) ),
				'required'    => array( 'tokens' ),
				'callback'    => 'update_tokens',
			),
			'rollback-design'               => array(
				'label'       => 'Roll back the last design change',
				'description' => 'Restores the design state from before the most recent preset or token change.',
				'capability'  => 'edit_theme_options',
				'input'       => array(),
				'callback'    => 'rollback_design',
			),
			'set-design-scope'              => array(
				'label'       => 'Set what the design styles',
				'description' => 'apply_to_theme true (default): the design preset also styles the theme\'s own elements – page background, text, headings, links and core buttons. false: only TFV blocks follow the design and the theme keeps its own look everywhere else. Same switch as TFV Studio → Design → Scope; rollback-design undoes it.',
				'capability'  => 'edit_theme_options',
				'input'       => array(
					'apply_to_theme' => array(
						'type'        => 'boolean',
						'description' => 'Style the theme\'s own elements too.',
					),
				),
				'required'    => array( 'apply_to_theme' ),
				'callback'    => 'set_design_scope',
			),
			'create-page'                   => array(
				'label'       => 'Create a page from TFV sections',
				'description' => 'Creates a new page from a full page template (hotel-home, tour-operator-home, destination-landing) or from a list of pattern slugs. Pattern media, copy and links inherited unchanged are reported with paths; pages with unreviewed samples remain drafts even when publishing was requested. Returns the page ID, edit URL, preview URL and review warnings.',
				'capability'  => 'edit_pages',
				'input'       => array(
					'title'    => self::str( 'Page title.' ),
					'template' => self::str( 'Optional page template: hotel-home, tour-operator-home or destination-landing.' ),
					'sections' => array(
						'type'        => 'array',
						'description' => 'Optional pattern slugs to compose instead of a template, e.g. ["hero-cinematic","tours-collection","contact-inquiry"].',
						'items'       => array( 'type' => 'string' ),
					),
					'hero'     => self::obj( 'Optional attributes merged into the first tfv/hero block, e.g. {"heading":"…","text":"…","imageId":123}.' ),
					'status'   => self::str( '"draft" (default) or "publish".' ),
				),
				'required'    => array( 'title' ),
				'callback'    => 'create_page',
			),
			'get-page-outline'              => array(
				'label'       => 'Get the block outline of a page',
				'description' => 'Returns all blocks of a page with their paths. TFV blocks include their attributes. Use the paths with update-block, add-cards, connect-collection and remove-block.',
				'capability'  => 'edit_posts',
				'readonly'    => true,
				'input'       => array( 'post_id' => $post_id ),
				'required'    => array( 'post_id' ),
				'callback'    => 'page_outline',
			),
			'insert-section'                => array(
				'label'       => 'Insert a section into a page',
				'description' => 'Inserts a design pattern (by slug) or a single TFV block (by name with attributes and optional inner_blocks) into a page. Example for animated testimonials: block "tfv/testimonials", attributes {"tfvAnimation":{"entrance":"slide-up","stagger":120}}, inner_blocks [{"attributes":{"quote":"…","name":"…"}}]. Only use real customer quotes.',
				'capability'  => 'edit_posts',
				'input'       => array(
					'post_id'      => $post_id,
					'pattern'      => self::str( 'Pattern slug from list-patterns, e.g. "gallery-masonry".' ),
					'block'        => self::str( 'TFV block name, e.g. "tfv/gallery". Use instead of pattern.' ),
					'attributes'   => self::obj( 'Attributes for the block (see list-blocks).' ),
					'inner_blocks' => array(
						'type'        => 'array',
						'description' => 'Children for container blocks (tfv/cards, tfv/timeline, tfv/testimonials): [{"attributes":{…}}].',
						'items'       => array(
							'type'                 => 'object',
							'additionalProperties' => true,
						),
					),
					'position'     => $position,
				),
				'required'    => array( 'post_id' ),
				'callback'    => 'insert_section',
			),
			'update-block'                  => array(
				'label'       => 'Update a TFV block',
				'description' => 'Merges attributes into an existing TFV block, e.g. change the hero heading, hero background image ({"imageId":123}), button texts and links, layout or animation ({"tfvAnimation":{"entrance":"fade","duration":900}}). Unknown attributes are rejected with the list of valid ones.',
				'capability'  => 'edit_posts',
				'idempotent'  => true,
				'input'       => array(
					'post_id'    => $post_id,
					'block'      => $block,
					'occurrence' => self::int( 'When block is a name: which occurrence (1 = first).' ),
					'attributes' => self::obj( 'Attributes to merge (see list-blocks).' ),
				),
				'required'    => array( 'post_id', 'block', 'attributes' ),
				'callback'    => 'update_block',
			),
			'remove-block'                  => array(
				'label'       => 'Remove a block from a page',
				'description' => 'Removes the block at the given path (top-level block, or a child of a TFV container such as one card). A revision is stored, so the change can be undone in the editor.',
				'capability'  => 'edit_posts',
				'destructive' => true,
				'input'       => array(
					'post_id' => $post_id,
					'block'   => self::str( 'Path from get-page-outline, e.g. "3" or "3.1".' ),
				),
				'required'    => array( 'post_id', 'block' ),
				'callback'    => 'remove_block',
			),
			'add-cards'                     => array(
				'label'       => 'Add content cards',
				'description' => 'Adds cards (tours, rooms, offers, services…) to a Smart Content Cards block. If the page has no manual cards block yet (or none is referenced), a new cards section is appended. Card fields: title, text, badge, features (array), price, pricePrefix, priceSuffix, buttonText, buttonUrl, imageId. Do not invent prices.',
				'capability'  => 'edit_posts',
				'input'       => array(
					'post_id'  => $post_id,
					'block'    => self::str( 'Optional path of an existing tfv/cards block.' ),
					'cards'    => array(
						'type'        => 'array',
						'description' => 'Cards to add.',
						'minItems'    => 1,
						'maxItems'    => 24,
						'items'       => array(
							'type'                 => 'object',
							'additionalProperties' => true,
						),
					),
					'settings' => self::obj( 'Optional tfv/cards attributes when a new block is created (layout, columns, cardStyle…).' ),
				),
				'required'    => array( 'post_id', 'cards' ),
				'callback'    => 'add_cards',
			),
			'connect-collection'            => array(
				'label'       => 'Connect a listing to a content collection',
				'description' => 'Connects a Smart Content Cards block to a collection (e.g. tfv_tour, tfv_room) so it always shows the live entries. Without a block reference a new connected listing is appended to the page.',
				'capability'  => 'edit_posts',
				'idempotent'  => true,
				'input'       => array(
					'post_id'    => $post_id,
					'block'      => self::str( 'Optional path of an existing tfv/cards block.' ),
					'collection' => self::str( 'Collection post type, e.g. "tfv_tour".' ),
					'count'      => self::int( 'Number of entries to show (default 6).' ),
					'layout'     => self::str( '"grid" or "carousel".' ),
				),
				'required'    => array( 'post_id', 'collection' ),
				'callback'    => 'connect_collection',
			),
			'create-gallery'                => array(
				'label'       => 'Create a responsive image gallery',
				'description' => 'Appends an Interactive Gallery built from Media Library image IDs. Layouts: grid, masonry, slider, carousel. The lightbox is enabled by default.',
				'capability'  => 'edit_posts',
				'input'       => array(
					'post_id'   => $post_id,
					'image_ids' => array(
						'type'        => 'array',
						'description' => 'Media Library attachment IDs.',
						'minItems'    => 1,
						'maxItems'    => 60,
						'items'       => array( 'type' => 'integer' ),
					),
					'layout'    => self::str( 'grid (default), masonry, slider or carousel.' ),
					'columns'   => self::int( 'Desktop columns (1–6, default 3).' ),
					'position'  => $position,
				),
				'required'    => array( 'post_id', 'image_ids' ),
				'callback'    => 'create_gallery',
			),
			'list-collection-items'         => array(
				'label'       => 'List collection entries',
				'description' => 'Returns the entries of a content collection (rooms, tours, …) including price and facts.',
				'capability'  => 'edit_posts',
				'readonly'    => true,
				'input'       => array(
					'collection' => self::str( 'Collection post type, e.g. "tfv_room".' ),
					'count'      => self::int( 'Maximum number of entries (default 20).' ),
				),
				'required'    => array( 'collection' ),
				'callback'    => 'list_items',
			),
			'save-collection-item'          => array(
				'label'       => 'Create or update a collection entry',
				'description' => 'Creates a new entry in a content collection or updates an existing one (pass id). Connected listings update automatically. Fields are the collection fields without the tfv_ prefix (see get-site-context), e.g. {"price":"180","price_prefix":"ab","price_suffix":"pro Nacht","size":"32 m²"}. New entries are drafts unless status "publish" is requested. Never invent prices or availability.',
				'capability'  => 'edit_posts',
				'input'       => array(
					'collection' => self::str( 'Collection post type, e.g. "tfv_room".' ),
					'id'         => self::int( 'Existing entry ID to update.' ),
					'title'      => self::str( 'Entry title.' ),
					'content'    => self::str( 'Description (plain text or block markup).' ),
					'excerpt'    => self::str( 'Short teaser shown on cards.' ),
					'fields'     => self::obj( 'Field values keyed by field name without the tfv_ prefix.' ),
					'image_id'   => self::int( 'Media Library ID for the featured image.' ),
					'status'     => self::str( '"draft" or "publish".' ),
				),
				'required'    => array( 'collection' ),
				'callback'    => 'save_item',
			),
		);
	}

	/**
	 * Input schema of a definition.
	 *
	 * @param array $def Definition.
	 * @return array
	 */
	private static function input_schema( $def ) {
		$properties = $def['input'] ? $def['input'] : array();
		if ( is_multisite() ) {
			$properties['site_id'] = array(
				'type'        => 'integer',
				'minimum'     => 1,
				'description' => 'Multisite: run on this network site (see tfv-network/list-sites). Defaults to the current site.',
			);
		}
		$schema = array(
			'type'                 => 'object',
			'properties'           => $properties ? $properties : new \stdClass(),
			'additionalProperties' => false,
		);
		if ( ! empty( $def['required'] ) ) {
			$schema['required'] = $def['required'];
		} else {
			// Lets clients call abilities whose parameters are all optional without any input.
			$schema['default'] = array();
		}
		return $schema;
	}

	/**
	 * Registers all abilities with the Abilities API.
	 */
	public static function register() {
		if ( ! function_exists( 'wp_register_ability' ) ) {
			return;
		}
		foreach ( self::definitions() as $name => $def ) {
			$args = array();
			if ( $def['input'] || is_multisite() ) {
				// Abilities without parameters must not declare an input schema, otherwise a call without input fails validation.
				$args['input_schema'] = self::input_schema( $def );
			}
			wp_register_ability(
				'tfv-studio/' . $name,
				$args + array(
					'label'               => $def['label'],
					'description'         => $def['description'],
					'category'            => self::CATEGORY,
					'output_schema'       => array(
						'type'                 => 'object',
						'additionalProperties' => true,
					),
					'execute_callback'    => static function ( $input = array() ) use ( $name ) {
						return Abilities::run( $name, $input, false );
					},
					'permission_callback' => static function ( $input = array() ) use ( $name ) {
						return Abilities::can( $name, $input );
					},
					'meta'                => array(
						'show_in_rest' => true,
						'annotations'  => array(
							'readonly'    => ! empty( $def['readonly'] ),
							'destructive' => ! empty( $def['destructive'] ),
							'idempotent'  => ! empty( $def['readonly'] ) || ! empty( $def['idempotent'] ),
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
	 * REST mirror: POST tfv-studio/v1/run/<ability>.
	 */
	public static function register_rest() {
		register_rest_route(
			'tfv-studio/v1',
			'/run/(?P<name>[a-z0-9-]+)',
			array(
				'methods'             => 'POST',
				'callback'            => static function ( $request ) {
					$input = $request->get_json_params();
					return rest_ensure_response( Abilities::run( $request['name'], is_array( $input ) ? $input : array(), true ) );
				},
				'permission_callback' => static function ( $request ) {
					$input = $request->get_json_params();
					return Abilities::can( $request['name'], is_array( $input ) ? $input : array() );
				},
			)
		);
	}

	/**
	 * Permission check for an ability.
	 *
	 * @param string $name  Ability name without namespace.
	 * @param mixed  $input Input.
	 * @return bool|\WP_Error
	 */
	public static function can( $name, $input = array() ) {
		$defs = self::definitions();
		if ( ! isset( $defs[ $name ] ) ) {
			return new \WP_Error( 'tfv_unknown_ability', __( 'Unknown ability.', 'tfv-dynamic-studio' ), array( 'status' => 404 ) );
		}
		$input = is_array( $input ) ? $input : array();
		return self::on_site(
			$input,
			static function () use ( $defs, $name, $input ) {
				if ( ! is_user_logged_in() || ! current_user_can( $defs[ $name ]['capability'] ) ) {
					return false;
				}
				if ( ! empty( $input['post_id'] ) && ! current_user_can( 'edit_post', (int) $input['post_id'] ) ) {
					return false;
				}
				return true;
			}
		);
	}

	/**
	 * Run a callback on the site named by input site_id (Multisite), restoring
	 * the original site afterwards. Without site_id it runs on the current site.
	 *
	 * @param array    $input Ability input.
	 * @param callable $callback Work.
	 * @return mixed
	 */
	private static function on_site( $input, $callback ) {
		$site_id = is_multisite() && ! empty( $input['site_id'] ) ? (int) $input['site_id'] : 0;
		if ( ! $site_id || get_current_blog_id() === $site_id ) {
			return $callback();
		}
		$site = get_site( $site_id );
		if ( ! $site || $site->deleted ) {
			return new \WP_Error( 'tfv_unknown_site', __( 'Unknown network site.', 'tfv-dynamic-studio' ), array( 'status' => 404 ) );
		}
		switch_to_blog( $site_id );
		try {
			return $callback();
		} finally {
			restore_current_blog();
		}
	}

	/**
	 * Validates input and executes an ability.
	 *
	 * @param string $name     Ability name without namespace.
	 * @param mixed  $input    Input.
	 * @param bool   $validate Validate against the schema (the Abilities API already does this itself).
	 * @return array|\WP_Error
	 */
	public static function run( $name, $input, $validate = true ) {
		$defs = self::definitions();
		if ( ! isset( $defs[ $name ] ) ) {
			return new \WP_Error( 'tfv_unknown_ability', __( 'Unknown ability.', 'tfv-dynamic-studio' ), array( 'status' => 404 ) );
		}
		$input = is_array( $input ) ? $input : array();
		if ( $validate ) {
			$schema = self::input_schema( $defs[ $name ] );
			$valid  = rest_validate_value_from_schema( $input, $schema, 'input' );
			if ( is_wp_error( $valid ) ) {
				return new \WP_Error( 'tfv_invalid_input', $valid->get_error_message(), array( 'status' => 400 ) );
			}
		}
		$callback = $defs[ $name ]['callback'];
		return self::on_site(
			$input,
			static function () use ( $name, $input, $defs, $callback ) {
				$args = $input;
				unset( $args['site_id'] );
				$result = call_user_func( array( __CLASS__, $callback ), $args );
				if ( ! is_wp_error( $result ) && empty( $defs[ $name ]['readonly'] ) ) {
					Audit_Log::add( 'tfv-studio/' . $name, isset( $result['summary'] ) ? $result['summary'] : $defs[ $name ]['label'], array_filter( $input, 'is_scalar' ) );
				}
				if ( is_array( $result ) && ! empty( $input['site_id'] ) ) {
					$result['site_id'] = (int) get_current_blog_id();
				}
				if ( is_array( $result ) && empty( $defs[ $name ]['readonly'] ) && false === strpos( $name, 'skill' ) ) {
					$active = Skill_Runs::active();
					if ( $active ) {
						$result['skill_run'] = $active;
					}
				}
				return $result;
			}
		);
	}

	/**
	 * Discover native design elements with stable references to source CSS/JS.
	 *
	 * @param array $input Optional design element catalog filters.
	 * @return array|\WP_Error
	 */
	private static function design_elements( $input ) {
		return Design_Elements::discover( $input );
	}

	/**
	 * Discover ranked project capability candidates without writing the site.
	 *
	 * @param array $input Search terms and optional limit.
	 * @return array|\WP_Error
	 */
	private static function discover_capabilities( $input ) {
		return Capability_Intelligence::discover( $input );
	}

	/* ------------------------------------------------------------------ Read */

	/**
	 * Blueprint schema, example and pattern slots.
	 *
	 * @param array $input example.
	 * @return array
	 */
	private static function blueprint_schema( $input ) {
		$example = isset( $input['example'] ) ? sanitize_key( $input['example'] ) : 'tour-operator';
		$bp      = Site_Kits::blueprint( $example );
		return array(
			'schema'        => Blueprint::schema(),
			'example'       => $bp ? $bp : Site_Kits::blueprint( 'tour-operator' ),
			'pattern_slots' => Blueprint::pattern_slots(),
			'templates'     => array_keys( wp_get_theme()->get_page_templates( null, 'page' ) ),
		);
	}

	/**
	 * Validate a blueprint.
	 *
	 * @param array $input blueprint.
	 * @return array
	 */
	private static function validate_blueprint( $input ) {
		$check = Blueprint::validate( $input['blueprint'] );
		unset( $check['blueprint'] );
		return $check;
	}

	/**
	 * Apply a blueprint.
	 *
	 * @param array $input blueprint and options.
	 * @return array|\WP_Error
	 */
	private static function apply_blueprint( $input ) {
		$args = array();
		foreach ( array( 'status', 'design', 'parts', 'front' ) as $key ) {
			if ( isset( $input[ $key ] ) ) {
				$args[ $key ] = $input[ $key ];
			}
		}
		return Blueprint::apply( $input['blueprint'], $args );
	}

	/**
	 * Export a blueprint.
	 *
	 * @param array $input limit, include_content.
	 * @return array
	 */
	private static function export_blueprint( $input ) {
		return array( 'blueprint' => Blueprint::export( $input ) );
	}

	/**
	 * Export the block theme.
	 *
	 * @param array $input Theme options.
	 * @return array|\WP_Error
	 */
	private static function export_theme( $input ) {
		return Theme_Export::export( $input );
	}

	/**
	 * Convert a page to core blocks.
	 *
	 * @param array $input post_id, mode.
	 * @return array|\WP_Error
	 */
	private static function convert_to_core( $input ) {
		$mode = isset( $input['mode'] ) && in_array( $input['mode'], array( 'copy', 'replace', 'dry_run' ), true ) ? $input['mode'] : 'copy';
		return Core_Converter::convert_page( (int) $input['post_id'], $mode );
	}

	/**
	 * Nexus-native read-only conversion preview.
	 *
	 * @param array $input Source IR.
	 * @return array|\WP_Error Analysis, native markup and fidelity blockers.
	 */
	private static function preview_design( $input ) {
		return Design_Compiler::compile( $input['document'] );
	}

	/**
	 * Compile source IR and optionally create a NEW WordPress draft.
	 *
	 * @param array $input Design document and draft mode.
	 * @return array|\WP_Error
	 */
	private static function compile_design( $input ) {
		$mode = isset( $input['mode'] ) ? $input['mode'] : 'dry_run';
		if ( ! in_array( $mode, array( 'dry_run', 'draft' ), true ) ) {
			return new \WP_Error( 'tfv_design_bad_mode', 'mode must be dry_run or draft.', array( 'status' => 400 ) );
		}
		$result = Design_Compiler::compile( $input['document'] );
		if ( is_wp_error( $result ) || 'dry_run' === $mode ) {
			return $result;
		}
		if ( ! $result['ready_for_draft'] ) {
			return new \WP_Error(
				'tfv_design_fidelity_blocked',
				'This design has unmapped CSS, behavior, assets or components. Review the blockers before importing.',
				array(
					'status' => 409,
					'report' => $result['report'],
				)
			);
		}
		$title = isset( $input['title'] ) ? sanitize_text_field( $input['title'] ) : '';
		if ( '' === trim( $title ) ) {
			return new \WP_Error( 'tfv_design_title', 'A title is required for a new draft.', array( 'status' => 400 ) );
		}
		if ( ! current_user_can( 'edit_pages' ) ) {
			return new \WP_Error( 'tfv_design_forbidden', 'No permission to create a page.', array( 'status' => 403 ) );
		}
		$post_id = wp_insert_post(
			wp_slash(
				array(
					'post_type'    => 'page',
					'post_status'  => 'draft',
					'post_title'   => $title,
					'post_content' => $result['markup'],
				)
			),
			true
		);
		if ( is_wp_error( $post_id ) ) {
			return $post_id;
		}
		unset( $result['markup'] );
		$result['post_id']  = $post_id;
		$result['status']   = 'draft';
		$result['edit_url'] = get_edit_post_link( $post_id, 'raw' );
		$result['summary']  = 'Design compiled into new draft ' . $post_id . '. Visual and editability QA still required.';
		return $result;
	}

	/**
	 * AI Designer.
	 *
	 * @param array $input Brief and options.
	 * @return array|\WP_Error
	 */
	private static function design_page( $input ) {
		return Ai_Designer::design( $input );
	}

	/**
	 * Responsive settings of one block.
	 *
	 * @param array $input post_id, block, device, settings.
	 * @return array|\WP_Error
	 */
	private static function set_responsive( $input ) {
		return self::change_page(
			$input['post_id'],
			static function ( $blocks ) use ( $input ) {
				$path = Page_Builder::resolve( $blocks, $input['block'], isset( $input['occurrence'] ) ? $input['occurrence'] : 1 );
				return is_wp_error( $path ) ? $path : Page_Builder::set_responsive( $blocks, $path, sanitize_key( $input['device'] ), (array) $input['settings'] );
			},
			'Responsive ' . sanitize_key( $input['device'] ) . ' settings: ' . sanitize_text_field( $input['block'] )
		);
	}

	/**
	 * Theme Builder inventory.
	 *
	 * @return array
	 */
	private static function list_theme_parts() {
		return Theme_Builder::inventory();
	}

	/**
	 * Apply a header/footer design.
	 *
	 * @param array $input area, design, menu_id.
	 * @return array|\WP_Error
	 */
	private static function apply_theme_part( $input ) {
		return Theme_Builder::apply_part( sanitize_key( $input['area'] ), sanitize_key( $input['design'] ), isset( $input['menu_id'] ) ? (int) $input['menu_id'] : 0 );
	}

	/**
	 * Restore header/footer.
	 *
	 * @param array $input area.
	 * @return array|\WP_Error
	 */
	private static function restore_theme_part( $input ) {
		return Theme_Builder::restore_part( sanitize_key( $input['area'] ) );
	}

	/**
	 * Page template.
	 *
	 * @param array $input post_id, template.
	 * @return array|\WP_Error
	 */
	private static function set_page_template( $input ) {
		return Theme_Builder::set_template( (int) $input['post_id'], (string) $input['template'] );
	}

	/**
	 * Kits and installs.
	 *
	 * @return array
	 */
	private static function list_site_kits() {
		$installs = array();
		foreach ( Site_Kits::installs() as $id => $record ) {
			$installs[] = array(
				'install_id' => $id,
				'kit'        => $record['kit'],
				'pages'      => count( $record['created'] ),
				'installed'  => gmdate( 'c', $record['time'] ),
			);
		}
		return array(
			'kits'     => Site_Kits::catalog(),
			'installs' => $installs,
		);
	}

	/**
	 * Install a kit.
	 *
	 * @param array $input kit, status, design, parts, front.
	 * @return array|\WP_Error
	 */
	private static function install_site_kit( $input ) {
		$args = array();
		foreach ( array( 'status', 'design', 'parts', 'front' ) as $key ) {
			if ( isset( $input[ $key ] ) ) {
				$args[ $key ] = $input[ $key ];
			}
		}
		return Site_Kits::install( sanitize_key( $input['kit'] ), $args );
	}

	/**
	 * Remove a kit install.
	 *
	 * @param array $input install_id.
	 * @return array|\WP_Error
	 */
	private static function remove_site_kit( $input ) {
		return Site_Kits::remove( sanitize_key( $input['install_id'] ) );
	}

	/**
	 * The AI guide, whole or one section.
	 *
	 * @param array $input Optional topic.
	 * @return array
	 */
	private static function ai_guide( $input ) {
		$file  = TFV_STUDIO_DIR . 'includes/ai-guide.md';
		$guide = is_readable( $file ) ? (string) file_get_contents( $file ) : ''; // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Local plugin file.
		$map   = array(
			'goal'      => '1.',
			'tools'     => '2.',
			'network'   => '2.2',
			'rules'     => '3.',
			'workflows' => '4.',
			'limits'    => '5.',
			'errors'    => '6.',
		);
		$topic = isset( $input['topic'] ) ? sanitize_key( $input['topic'] ) : '';
		if ( $topic && isset( $map[ $topic ] ) ) {
			$level = 'network' === $topic ? '### ' : '## ';
			$start = strpos( $guide, "\n" . $level . $map[ $topic ] );
			if ( false !== $start ) {
				$end   = strpos( $guide, "\n" . $level, $start + 4 );
				$guide = trim( false === $end ? substr( $guide, $start ) : substr( $guide, $start, $end - $start ) );
			}
		}
		$skills = array();
		foreach ( Skills::describe()['skills'] as $skill ) {
			$skills[] = $skill['id'] . ( $skill['always_on'] ? ' (always on)' : '' ) . ( $skill['disabled'] ? ' (off)' : '' ) . ': ' . $skill['role'];
		}
		return array(
			'version'   => TFV_STUDIO_VERSION,
			'multisite' => is_multisite(),
			'topics'    => array_keys( $map ),
			'start'     => 'Before initial design or complete redesign, ask 1 editability-first, 2 design-first or 0 automatic (all content editable). Call select-skills; stop on OWNER_CHOICE_REQUIRED. Use project-design-choice for four palettes, then project capability discovery and four distinct design directions; wait for both numbered choices before building. Routine edits use the saved site policy.',
			'skills'    => $skills,
			'guide'     => $guide,
		);
	}

	/**
	 * List agent skills.
	 *
	 * @return array
	 */
	private static function list_skills() {
		return Skills::describe();
	}

	/**
	 * Select skills for a task.
	 *
	 * @param array $input task, skills, mode.
	 * @return array|\WP_Error
	 */
	private static function select_skills( $input ) {
		$phase    = $input['project_phase'] ?? '';
		$priority = $input['design_priority'] ?? '';
		// Backwards-compatible fallback for old agents sending obvious new-site requests.
		if ( '' === $phase && preg_match( '~\b(?:build|create|design|make|launch)\b.{0,80}\b(?:new\b.{0,40})?(?:website|test site|site from scratch)\b|\b(?:new website|complete redesign|full redesign|neue website|neue webseite|yeni web sitesi|yeni site)\b~iu', (string) ( $input['task'] ?? '' ) ) ) {
			$phase = 'initial-design';
		}
		$method = 'manual';
		if ( 'auto' === $priority ) {
			$priority = $input['recommended_priority'] ?? '';
			if ( ! in_array( $priority, Design_Priority::MODES, true ) || empty( $input['priority_reason'] ) ) {
				return new \WP_Error( 'tfv_priority_auto', 'Auto requires the owner’s explicit 0 choice, a valid recommended_priority and priority_reason.', array( 'status' => 400 ) );
			}
			$method = 'automatic';
		}
		if ( in_array( $phase, array( 'initial-design', 'redesign' ), true ) && ! in_array( $priority, Design_Priority::MODES, true ) ) {
			return Design_Priority::question();
		}
		$result = Skills::select( $input['task'] ?? '', (array) ( $input['skills'] ?? array() ), $input['mode'] ?? 'brief', $priority, $phase, $method );
		if ( ! is_wp_error( $result ) && 'automatic' === $method ) {
			$result['priority_reason'] = sanitize_text_field( $input['priority_reason'] );
		}
		return $result;
	}

	/**
	 * Progress the source-based project choice on the authorized site.
	 *
	 * @param array $input Run and stage arguments.
	 * @return array|\WP_Error
	 */
	private static function project_design_choice( $input ) {
		return Skill_Runs::project_design( $input );
	}

	/**
	 * Persist the explicitly selected project priority.
	 *
	 * @param array $input Owner choice and confirmation.
	 * @return array|\WP_Error
	 */
	private static function save_design_priority( $input ) {
		return Design_Priority::save( $input );
	}

	/**
	 * Read a skill.
	 *
	 * @param array $input skill, part.
	 * @return array|\WP_Error
	 */
	private static function get_skill( $input ) {
		return Skills::get( isset( $input['skill'] ) ? $input['skill'] : '', isset( $input['part'] ) ? $input['part'] : 'instructions' );
	}

	/**
	 * Submit a skill handoff.
	 *
	 * @param array $input run_id, skill, handoff or handoff_json.
	 * @return array|\WP_Error
	 */
	private static function submit_skill_handoff( $input ) {
		$handoff = isset( $input['handoff'] ) ? $input['handoff'] : null;
		if ( null === $handoff && isset( $input['handoff_json'] ) ) {
			$handoff = json_decode( (string) $input['handoff_json'] );
			if ( null === $handoff ) {
				return new \WP_Error( 'tfv_skill_handoff_json', 'handoff_json is not valid JSON.', array( 'status' => 400 ) );
			}
		}
		if ( null === $handoff ) {
			return new \WP_Error( 'tfv_skill_handoff_missing', 'Pass handoff (object) or handoff_json (string).', array( 'status' => 400 ) );
		}
		return Skill_Runs::submit( $input['run_id'], $input['skill'], $handoff );
	}

	/**
	 * Status of a skill run.
	 *
	 * @param array $input run_id.
	 * @return array|\WP_Error
	 */
	private static function get_skill_run( $input ) {
		return Skill_Runs::status( $input['run_id'] );
	}

	/**
	 * Editability audit of the current site.
	 *
	 * @param array $input post_id, limit.
	 * @return array|\WP_Error
	 */
	private static function audit_editability( $input ) {
		return Editability::audit( $input );
	}

	/**
	 * Site context for AI agents.
	 *
	 * @return array
	 */
	private static function site_context() {
		$state       = Design_System::state();
		$collections = array();
		foreach ( Collections::enabled() as $type => $def ) {
			$fields = array();
			foreach ( $def['fields'] as $key => $field ) {
				$fields[ substr( $key, 4 ) ] = $field['type'] . ' – ' . $field['label'];
			}
			// A collection enabled on this site is not always registered in the current request (site switched on Multisite).
			$counts               = wp_count_posts( $type );
			$collections[ $type ] = array(
				'label'  => $def['plural'],
				'fields' => $fields,
				'count'  => isset( $counts->publish ) ? (int) $counts->publish : 0,
			);
		}
		$patterns  = array();
		$templates = array();
		foreach ( Patterns::library() as $slug => $pattern ) {
			if ( ! empty( $pattern['page'] ) ) {
				$templates[] = substr( $slug, 5 );
			} else {
				$patterns[] = $slug;
			}
		}
		$site_language = get_option( 'WPLANG', '' );
		$site_language = is_string( $site_language ) && $site_language ? $site_language : get_locale();
		return array(
			'plugin_version'   => TFV_STUDIO_VERSION,
			'site'             => get_bloginfo( 'name' ),
			'language'         => $site_language,
			'design'           => array(
				'active_preset' => $state['preset'],
				'overrides'     => $state['overrides'],
				'tokens'        => Design_System::tokens(),
				'presets'       => array_keys( Design_System::presets() ),
			),
			'design_priority'  => Design_Priority::policy(),
			'design_knowledge' => array(
				'available' => Modules::active( 'design-knowledge' ),
				'ability'   => Modules::active( 'design-knowledge' ) ? 'tfv-studio/get-design-knowledge' : null,
				'usage'     => 'Optional research and design candidates; no extra skill or mandatory design workflow.',
			),
			'collections'      => $collections,
			'blocks'           => array_keys( Blocks::schema() ),
			'patterns'         => $patterns,
			'page_templates'   => $templates,
			'guidelines'       => array(
				'TFV blocks are stored as block comments with JSON attributes only, e.g. <!-- wp:tfv/hero {"heading":"…"} /-->. Never write HTML for them.',
				'Prefer Media Library IDs (imageId) over external image URLs.',
				'Do not invent testimonials, prices or availability. Leave such fields empty for the site owner.',
				'New pages are drafts by default so a person can review them.',
			),
		);
	}

	/**
	 * Return the versioned editable component format and a worked example.
	 *
	 * @param array $input Unused.
	 * @return array
	 */
	private static function component_contract_schema( $input ) {
		unset( $input );
		return array(
			'schema_version'      => Design_Contract::VERSION,
			'schema'              => Design_Contract::schema(),
			'field_types'         => Design_Contract::field_types(),
			'color_tokens'        => Design_Contract::color_tokens(),
			'example'             => Design_Contract::example(),
			'depth_scene_example' => Design_Contract::depth_scene_example(),
			'writes_performed'    => false,
		);
	}

	/**
	 * Validate proposed controls and produce a read-only implementation plan.
	 *
	 * @param array $input Contract wrapper.
	 * @return array
	 */
	private static function plan_adaptive_component( $input ) {
		return Design_Contract::validate_and_plan( $input['contract'] );
	}

	/**
	 * Plan one selected project capability gap without implementation.
	 *
	 * @param array $input Scoped run and typed contract.
	 * @return array|\WP_Error
	 */
	private static function plan_capability_expansion( $input ) {
		return Capability_Choices::plan_expansion( $input );
	}

	/**
	 * Read-only deterministic design gap report.
	 *
	 * @param array $input Structured design requirements and optional scope.
	 * @return array|\WP_Error
	 */
	private static function analyze_design_needs( $input ) {
		return Design_Interpreter::analyze( $input );
	}

	/**
	 * Metadata-only design capability snapshot.
	 *
	 * @param array $input Scope and optional block.
	 * @return array|\WP_Error
	 */
	private static function design_capabilities( $input ) {
		return Design_Capabilities::inspect( $input );
	}

	/**
	 * Block schemas.
	 *
	 * @param array $input Input.
	 * @return array|\WP_Error
	 */
	private static function list_blocks( $input ) {
		$schema = Blocks::schema();
		if ( ! empty( $input['block'] ) ) {
			if ( ! isset( $schema[ $input['block'] ] ) ) {
				return new \WP_Error( 'tfv_unknown_block', __( 'Unknown TFV block.', 'tfv-dynamic-studio' ), array( 'status' => 404 ) );
			}
			$schema = array( $input['block'] => $schema[ $input['block'] ] );
		}
		return array( 'blocks' => $schema );
	}

	/**
	 * Patterns.
	 *
	 * @param array $input Input.
	 * @return array
	 */
	private static function delivery_report( $input ) {
		return Delivery::report( is_array( $input ) ? $input : array() );
	}

	/**
	 * Pattern usage.
	 *
	 * @param array $input Input.
	 * @return array
	 */
	private static function pattern_usage( $input ) {
		return Patterns::usage( is_array( $input ) ? $input : array() );
	}

	/**
	 * Lists patterns.
	 *
	 * @param array $input Input.
	 * @return array
	 */
	private static function list_patterns( $input ) {
		$out = array();
		foreach ( Patterns::library() as $slug => $pattern ) {
			if ( ! empty( $input['category'] ) && ! in_array( $input['category'], $pattern['categories'], true ) ) {
				continue;
			}
			$out[] = array(
				'slug'        => $slug,
				'title'       => $pattern['title'],
				'description' => isset( $pattern['description'] ) ? $pattern['description'] : '',
				'categories'  => $pattern['categories'],
				'full_page'   => ! empty( $pattern['page'] ),
			);
		}
		return array(
			'patterns'   => $out,
			'categories' => Patterns::categories(),
		);
	}

	/**
	 * Presets.
	 *
	 * @return array
	 */
	private static function list_presets() {
		$state = Design_System::state();
		$out   = array();
		foreach ( Design_System::presets() as $slug => $preset ) {
			$out[] = array(
				'slug'        => $slug,
				'label'       => $preset['label'],
				'description' => $preset['description'],
				'tokens'      => $preset['tokens'],
				'active'      => $slug === $state['preset'],
			);
		}
		return array(
			'presets'   => $out,
			'overrides' => $state['overrides'],
			'fonts'     => array_keys( Design_System::fonts() ),
		);
	}

	/* ---------------------------------------------------------------- Design */

	/**
	 * Applies a preset.
	 *
	 * @param array $input Input.
	 * @return array|\WP_Error
	 */
	private static function apply_preset( $input ) {
		$state = Design_System::apply_preset( sanitize_key( $input['preset'] ), ! empty( $input['keep_overrides'] ) );
		if ( is_wp_error( $state ) ) {
			return $state;
		}
		return array(
			'summary' => 'Design preset applied: ' . $state['preset'],
			'design'  => $state,
			'tokens'  => Design_System::tokens(),
		);
	}

	/**
	 * List block styles.
	 *
	 * @return array
	 */
	private static function list_block_styles() {
		return Block_Styles::describe();
	}

	/**
	 * Create or update a block style.
	 *
	 * @param array $input Input.
	 * @return array|\WP_Error
	 */
	private static function save_block_style( $input ) {
		if ( empty( $input['styles'] ) || ! is_array( $input['styles'] ) ) {
			return Block_Styles::save( $input );
		}
		$saved = array();
		foreach ( array_values( $input['styles'] ) as $i => $style ) {
			$checked = Block_Styles::validate( is_array( $style ) ? $style : array() );
			if ( is_wp_error( $checked ) ) {
				return new \WP_Error( $checked->get_error_code(), 'styles[' . $i . ']: ' . $checked->get_error_message(), array( 'status' => 400 ) );
			}
		}
		foreach ( $input['styles'] as $style ) {
			$result  = Block_Styles::save( $style );
			$saved[] = $result['saved']['name'];
		}
		return array(
			'saved'   => $saved,
			'summary' => 'Saved ' . count( $saved ) . ' block styles: ' . implode( ', ', $saved ) . '.',
		);
	}

	/**
	 * Delete a block style.
	 *
	 * @param array $input Input.
	 * @return array|\WP_Error
	 */
	private static function delete_block_style( $input ) {
		return Block_Styles::delete( isset( $input['name'] ) ? $input['name'] : '' );
	}

	/**
	 * List component styles.
	 *
	 * @return array
	 */
	private static function list_component_styles() {
		return Component_Styles::describe();
	}

	/**
	 * Save component styles.
	 *
	 * @param array $input Input.
	 * @return array|\WP_Error
	 */
	private static function save_component_styles( $input ) {
		return Component_Styles::save( $input );
	}

	/**
	 * Undo the last component style change.
	 *
	 * @return array|\WP_Error
	 */
	private static function rollback_component_styles() {
		return Component_Styles::rollback();
	}

	/**
	 * Undo the last block style change.
	 *
	 * @return array|\WP_Error
	 */
	private static function rollback_block_styles() {
		return Block_Styles::rollback();
	}

	/**
	 * Updates tokens.
	 *
	 * @param array $input Input.
	 * @return array|\WP_Error
	 */
	private static function update_tokens( $input ) {
		$tokens  = is_array( $input['tokens'] ) ? $input['tokens'] : array();
		$clean   = Design_System::sanitize_tokens( $tokens );
		$ignored = array_values( array_diff( array_keys( $tokens ), array_keys( $clean ) ) );
		$state   = Design_System::update_tokens( $tokens );
		if ( is_wp_error( $state ) ) {
			return $state;
		}
		return array(
			'summary' => 'Design tokens updated: ' . implode( ', ', array_keys( $clean ) ),
			'applied' => $clean,
			'ignored' => $ignored,
			'tokens'  => Design_System::tokens(),
		);
	}

	/**
	 * Switch whether the design also styles the theme's own elements.
	 *
	 * @param array $input apply_to_theme.
	 * @return array|\WP_Error
	 */
	private static function set_design_scope( $input ) {
		$state = Design_System::set_apply_to_theme( ! empty( $input['apply_to_theme'] ) );
		if ( is_wp_error( $state ) ) {
			return $state;
		}
		return array(
			'summary'        => $state['apply_to_theme'] ? 'The design now also styles the theme\'s own elements.' : 'The design now styles TFV blocks only.',
			'apply_to_theme' => (bool) $state['apply_to_theme'],
			'design'         => $state,
		);
	}

	/**
	 * Rolls the design back.
	 *
	 * @return array|\WP_Error
	 */
	private static function rollback_design() {
		$state = Design_System::rollback();
		if ( is_wp_error( $state ) ) {
			return $state;
		}
		return array(
			'summary' => 'Design rolled back to: ' . $state['preset'],
			'design'  => $state,
		);
	}

	/* ----------------------------------------------------------------- Pages */

	/**
	 * Standard result for page changes.
	 *
	 * @param \WP_Post $post    Post.
	 * @param string   $summary Summary.
	 * @param array    $extra   Extra data.
	 * @return array
	 */
	private static function page_result( $post, $summary, $extra = array() ) {
		$post = get_post( $post->ID );
		return array_merge(
			array(
				'summary'  => $summary,
				'post_id'  => $post->ID,
				'status'   => $post->post_status,
				'edit_url' => admin_url( 'post.php?post=' . $post->ID . '&action=edit' ),
				'view_url' => 'publish' === $post->post_status ? get_permalink( $post ) : get_preview_post_link( $post ),
				'outline'  => Page_Builder::outline( Page_Builder::parse( $post->post_content ) ),
			),
			$extra
		);
	}

	/**
	 * Creates a page.
	 *
	 * @param array $input Input.
	 * @return array|\WP_Error
	 */
	private static function create_page( $input ) {
		$library = Patterns::library();
		$content = '';
		if ( ! empty( $input['sections'] ) ) {
			$parts = array();
			foreach ( (array) $input['sections'] as $slug ) {
				$slug = sanitize_title( $slug );
				if ( ! isset( $library[ $slug ] ) ) {
					/* translators: %s: pattern slug. */
					return new \WP_Error( 'tfv_unknown_pattern', sprintf( __( 'Unknown pattern "%s". Call list-patterns for valid slugs.', 'tfv-dynamic-studio' ), $slug ), array( 'status' => 400 ) );
				}
				$parts[] = $library[ $slug ]['content'];
			}
			$content = implode( "\n\n", $parts );
		} elseif ( ! empty( $input['template'] ) ) {
			$slug = 'page-' . sanitize_title( $input['template'] );
			if ( ! isset( $library[ $slug ] ) || empty( $library[ $slug ]['page'] ) ) {
				return new \WP_Error( 'tfv_unknown_template', __( 'Unknown page template. Valid templates: hotel-home, tour-operator-home, destination-landing.', 'tfv-dynamic-studio' ), array( 'status' => 400 ) );
			}
			$content = $library[ $slug ]['content'];
		}

		$blocks          = Page_Builder::parse( $content );
		$template_blocks = $blocks;
		if ( ! empty( $input['hero'] ) && is_array( $input['hero'] ) ) {
			$path = Page_Builder::resolve( $blocks, 'tfv/hero' );
			if ( is_wp_error( $path ) ) {
				$hero = Page_Builder::build_block( 'tfv/hero', $input['hero'] );
				if ( is_wp_error( $hero ) ) {
					return $hero;
				}
				$blocks = Page_Builder::insert( $blocks, array( $hero ), 'start' );
				// Preserve comparison paths: this hero was created from user input, not the template.
				array_unshift(
					$template_blocks,
					array(
						'blockName'   => 'tfv/hero',
						'attrs'       => array(),
						'innerBlocks' => array(),
						'innerHTML'   => '',
					)
				);
			} else {
				$blocks = Page_Builder::update( $blocks, $path, $input['hero'] );
				if ( is_wp_error( $blocks ) ) {
					return $blocks;
				}
			}
		}

		$warnings          = Template_Review::warnings( $template_blocks, $blocks );
		$review_required   = ! empty( $warnings );
		$publish_requested = isset( $input['status'] ) && 'publish' === $input['status'];
		// Only the verified owner/editor can publish inherited samples manually.
		$status = $publish_requested && ! $review_required && current_user_can( 'publish_pages' ) ? 'publish' : 'draft';
		$id     = wp_insert_post(
			wp_slash(
				array(
					'post_type'    => 'page',
					'post_title'   => sanitize_text_field( $input['title'] ),
					'post_status'  => $status,
					'post_content' => Page_Builder::serialize( $blocks ),
				)
			),
			true
		);
		if ( is_wp_error( $id ) ) {
			return $id;
		}
		$result = self::page_result( get_post( $id ), 'Page created: ' . sanitize_text_field( $input['title'] ) . ' (' . $status . ')' );

		$result['review_required']         = $review_required;
		$result['sample_content_warnings'] = $warnings;
		$result['publish_blocked']         = $publish_requested && $review_required;
		$result['review_note']             = $review_required ? 'This pattern still contains sample media, links or copy. Review each listed block in WordPress before publishing. New pages with samples stay drafts.' : '';
		return $result;
	}

	/**
	 * Page outline.
	 *
	 * @param array $input Input.
	 * @return array|\WP_Error
	 */
	private static function page_outline( $input ) {
		$post = Page_Builder::editable_post( $input['post_id'] );
		if ( is_wp_error( $post ) ) {
			return $post;
		}
		return array(
			'post_id' => $post->ID,
			'title'   => $post->post_title,
			'status'  => $post->post_status,
			'outline' => Page_Builder::outline( Page_Builder::parse( $post->post_content ) ),
		);
	}

	/**
	 * Loads post + blocks, applies a change and saves.
	 *
	 * @param int      $post_id Post ID.
	 * @param callable $change  Receives blocks, returns blocks|WP_Error.
	 * @param string   $summary Summary.
	 * @return array|\WP_Error
	 */
	private static function change_page( $post_id, $change, $summary ) {
		$post = Page_Builder::editable_post( $post_id );
		if ( is_wp_error( $post ) ) {
			return $post;
		}
		$blocks = call_user_func( $change, Page_Builder::parse( $post->post_content ) );
		if ( is_wp_error( $blocks ) ) {
			return $blocks;
		}
		$saved = Page_Builder::save( $post, $blocks );
		if ( is_wp_error( $saved ) ) {
			return $saved;
		}
		return self::page_result( $post, $summary );
	}

	/**
	 * Inserts a pattern or block.
	 *
	 * @param array $input Input.
	 * @return array|\WP_Error
	 */
	private static function insert_section( $input ) {
		$position = isset( $input['position'] ) ? $input['position'] : 'end';
		if ( ! empty( $input['pattern'] ) ) {
			$library = Patterns::library();
			$slug    = sanitize_title( $input['pattern'] );
			if ( ! isset( $library[ $slug ] ) ) {
				return new \WP_Error( 'tfv_unknown_pattern', __( 'Unknown pattern. Call list-patterns for valid slugs.', 'tfv-dynamic-studio' ), array( 'status' => 400 ) );
			}
			$new     = Page_Builder::parse( $library[ $slug ]['content'] );
			$summary = 'Section inserted: ' . $slug;
		} elseif ( ! empty( $input['block'] ) ) {
			$built = Page_Builder::build_block( $input['block'], isset( $input['attributes'] ) ? $input['attributes'] : array(), isset( $input['inner_blocks'] ) ? $input['inner_blocks'] : array() );
			if ( is_wp_error( $built ) ) {
				return $built;
			}
			$new     = array( $built );
			$summary = 'Block inserted: ' . $input['block'];
		} else {
			return new \WP_Error( 'tfv_missing_input', __( 'Provide either "pattern" or "block".', 'tfv-dynamic-studio' ), array( 'status' => 400 ) );
		}
		return self::change_page(
			$input['post_id'],
			static function ( $blocks ) use ( $new, $position ) {
				return Page_Builder::insert( $blocks, $new, $position );
			},
			$summary
		);
	}

	/**
	 * Updates a block.
	 *
	 * @param array $input Input.
	 * @return array|\WP_Error
	 */
	private static function update_block( $input ) {
		return self::change_page(
			$input['post_id'],
			static function ( $blocks ) use ( $input ) {
				$path = Page_Builder::resolve( $blocks, $input['block'], isset( $input['occurrence'] ) ? $input['occurrence'] : 1 );
				return is_wp_error( $path ) ? $path : Page_Builder::update( $blocks, $path, $input['attributes'] );
			},
			'Block updated: ' . sanitize_text_field( $input['block'] ) . ' (' . implode( ', ', array_keys( (array) $input['attributes'] ) ) . ')'
		);
	}

	/**
	 * Removes a block.
	 *
	 * @param array $input Input.
	 * @return array|\WP_Error
	 */
	private static function remove_block( $input ) {
		return self::change_page(
			$input['post_id'],
			static function ( $blocks ) use ( $input ) {
				$path = Page_Builder::resolve( $blocks, $input['block'] );
				return is_wp_error( $path ) ? $path : Page_Builder::remove( $blocks, $path );
			},
			'Block removed: ' . sanitize_text_field( $input['block'] )
		);
	}

	/**
	 * Adds cards.
	 *
	 * @param array $input Input.
	 * @return array|\WP_Error
	 */
	private static function add_cards( $input ) {
		$children = array();
		foreach ( (array) $input['cards'] as $card ) {
			$children[] = array(
				'block'      => 'tfv/card',
				'attributes' => is_array( $card ) ? $card : array(),
			);
		}
		return self::change_page(
			$input['post_id'],
			static function ( $blocks ) use ( $input, $children ) {
				$path = null;
				if ( ! empty( $input['block'] ) ) {
					$path = Page_Builder::resolve( $blocks, $input['block'] );
					if ( is_wp_error( $path ) ) {
						return $path;
					}
				} else {
					// First manual cards block, if any.
					foreach ( Page_Builder::outline( $blocks ) as $entry ) {
						if ( 'tfv/cards' === $entry['block'] && ( ! isset( $entry['attributes']['source'] ) || 'manual' === $entry['attributes']['source'] ) ) {
							$path = $entry['path'];
							break;
						}
					}
				}
				if ( null !== $path ) {
					return Page_Builder::append_children( $blocks, $path, $children );
				}
				$settings = isset( $input['settings'] ) && is_array( $input['settings'] ) ? $input['settings'] : array();
				$built    = Page_Builder::build_block( 'tfv/cards', array_merge( array( 'align' => 'wide' ), $settings ), $children );
				return is_wp_error( $built ) ? $built : Page_Builder::insert( $blocks, array( $built ), 'end' );
			},
			count( $children ) . ' card(s) added'
		);
	}

	/**
	 * Connects a cards block to a collection.
	 *
	 * @param array $input Input.
	 * @return array|\WP_Error
	 */
	private static function connect_collection( $input ) {
		$attributes = array(
			'source'     => 'collection',
			'collection' => sanitize_key( $input['collection'] ),
		);
		if ( isset( $input['count'] ) ) {
			$attributes['count'] = max( 1, min( 24, (int) $input['count'] ) );
		}
		if ( isset( $input['layout'] ) ) {
			$attributes['layout'] = $input['layout'];
		}
		return self::change_page(
			$input['post_id'],
			static function ( $blocks ) use ( $input, $attributes ) {
				if ( ! empty( $input['block'] ) ) {
					$path = Page_Builder::resolve( $blocks, $input['block'] );
					if ( is_wp_error( $path ) ) {
						return $path;
					}
					return Page_Builder::update( $blocks, $path, $attributes );
				}
				$built = Page_Builder::build_block( 'tfv/cards', array_merge( array( 'align' => 'wide' ), $attributes ) );
				return is_wp_error( $built ) ? $built : Page_Builder::insert( $blocks, array( $built ), 'end' );
			},
			'Listing connected to collection: ' . $attributes['collection']
		);
	}

	/**
	 * Creates a gallery.
	 *
	 * @param array $input Input.
	 * @return array|\WP_Error
	 */
	private static function create_gallery( $input ) {
		$images = array();
		foreach ( (array) $input['image_ids'] as $id ) {
			$images[] = array( 'id' => (int) $id );
		}
		$attributes = array(
			'align'  => 'wide',
			'images' => $images,
			'layout' => isset( $input['layout'] ) ? $input['layout'] : 'grid',
		);
		if ( isset( $input['columns'] ) ) {
			$attributes['columns'] = max( 1, min( 6, (int) $input['columns'] ) );
		}
		$built = Page_Builder::build_block( 'tfv/gallery', $attributes );
		if ( is_wp_error( $built ) ) {
			return $built;
		}
		$position = isset( $input['position'] ) ? $input['position'] : 'end';
		return self::change_page(
			$input['post_id'],
			static function ( $blocks ) use ( $built, $position ) {
				return Page_Builder::insert( $blocks, array( $built ), $position );
			},
			'Gallery created with ' . count( $images ) . ' image(s)'
		);
	}

	/* ----------------------------------------------------------- Collections */

	/**
	 * Lists collection entries.
	 *
	 * @param array $input Input.
	 * @return array|\WP_Error
	 */
	private static function list_items( $input ) {
		$type = sanitize_key( $input['collection'] );
		if ( ! Collections::is_collection( $type ) ) {
			/* translators: %s: list of collection slugs. */
			return new \WP_Error( 'tfv_unknown_collection', sprintf( __( 'Unknown or disabled collection. Enabled collections: %s', 'tfv-dynamic-studio' ), implode( ', ', array_keys( Collections::enabled() ) ) ), array( 'status' => 400 ) );
		}
		$items = array();
		foreach ( Collections::query( $type, array( 'count' => isset( $input['count'] ) ? $input['count'] : 20 ) ) as $item ) {
			unset( $item['content'] );
			$items[] = $item;
		}
		return array(
			'collection' => $type,
			'items'      => $items,
		);
	}

	/**
	 * Creates or updates a collection entry.
	 *
	 * @param array $input Input.
	 * @return array|\WP_Error
	 */
	private static function save_item( $input ) {
		$type = sanitize_key( $input['collection'] );
		if ( ! Collections::is_collection( $type ) ) {
			/* translators: %s: list of collection slugs. */
			return new \WP_Error( 'tfv_unknown_collection', sprintf( __( 'Unknown or disabled collection. Enabled collections: %s', 'tfv-dynamic-studio' ), implode( ', ', array_keys( Collections::enabled() ) ) ), array( 'status' => 400 ) );
		}
		$object = get_post_type_object( $type );
		$defs   = Collections::definitions();
		$fields = isset( $input['fields'] ) && is_array( $input['fields'] ) ? $input['fields'] : array();

		foreach ( array_keys( $fields ) as $key ) {
			if ( ! isset( $defs[ $type ]['fields'][ 'tfv_' . sanitize_key( $key ) ] ) ) {
				return new \WP_Error(
					'tfv_unknown_field',
					sprintf(
						/* translators: 1: field name, 2: valid field names. */
						__( 'Unknown field "%1$s". Valid fields: %2$s', 'tfv-dynamic-studio' ),
						$key,
						implode(
							', ',
							array_map(
								static function ( $k ) {
									return substr( $k, 4 ); },
								array_keys( $defs[ $type ]['fields'] )
							)
						)
					),
					array( 'status' => 400 )
				);
			}
		}

		$data = array( 'post_type' => $type );
		if ( ! empty( $input['id'] ) ) {
			$existing = get_post( (int) $input['id'] );
			if ( ! $existing || $existing->post_type !== $type ) {
				return new \WP_Error( 'tfv_not_found', __( 'Entry not found in this collection.', 'tfv-dynamic-studio' ), array( 'status' => 404 ) );
			}
			if ( ! current_user_can( 'edit_post', $existing->ID ) ) {
				return new \WP_Error( 'tfv_forbidden', __( 'You are not allowed to edit this entry.', 'tfv-dynamic-studio' ), array( 'status' => 403 ) );
			}
			$data['ID'] = $existing->ID;
		} elseif ( empty( $input['title'] ) ) {
			return new \WP_Error( 'tfv_missing_input', __( 'A title is required for new entries.', 'tfv-dynamic-studio' ), array( 'status' => 400 ) );
		} elseif ( ! current_user_can( $object->cap->create_posts ) ) {
			return new \WP_Error( 'tfv_forbidden', __( 'You are not allowed to create entries.', 'tfv-dynamic-studio' ), array( 'status' => 403 ) );
		}

		if ( isset( $input['title'] ) ) {
			$data['post_title'] = sanitize_text_field( $input['title'] );
		}
		if ( isset( $input['content'] ) ) {
			$data['post_content'] = wp_kses_post( $input['content'] );
		}
		if ( isset( $input['excerpt'] ) ) {
			$data['post_excerpt'] = sanitize_textarea_field( $input['excerpt'] );
		}
		if ( isset( $input['status'] ) && in_array( $input['status'], array( 'draft', 'publish' ), true ) ) {
			$data['post_status'] = 'publish' === $input['status'] && current_user_can( $object->cap->publish_posts ) ? 'publish' : 'draft';
		} elseif ( empty( $data['ID'] ) ) {
			$data['post_status'] = 'draft';
		}

		$id = empty( $data['ID'] ) ? wp_insert_post( wp_slash( $data ), true ) : wp_update_post( wp_slash( $data ), true );
		if ( is_wp_error( $id ) ) {
			return $id;
		}
		foreach ( $fields as $key => $value ) {
			// Registered sanitize callbacks validate every value.
			update_post_meta( $id, 'tfv_' . sanitize_key( $key ), is_string( $value ) ? wp_slash( $value ) : $value );
		}
		if ( ! empty( $input['image_id'] ) ) {
			if ( ! wp_attachment_is_image( (int) $input['image_id'] ) ) {
				return new \WP_Error( 'tfv_invalid_media', __( 'image_id is not an image in this site\'s Media Library.', 'tfv-dynamic-studio' ), array( 'status' => 400 ) );
			}
			set_post_thumbnail( $id, (int) $input['image_id'] );
		}

		$item = Collections::item_data( $id );
		if ( $item ) {
			unset( $item['content'] );
		}
		return array(
			'summary'  => ( empty( $data['ID'] ) ? 'Entry created: ' : 'Entry updated: ' ) . get_the_title( $id ),
			'id'       => (int) $id,
			'status'   => get_post_status( $id ),
			'edit_url' => admin_url( 'post.php?post=' . (int) $id . '&action=edit' ),
			'item'     => $item,
		);
	}
}
