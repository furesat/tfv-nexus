<?php

namespace TFV_Native_MCP;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Autoloader {

    const PREFIX = 'TFV_Native_MCP\\';

    const IDENTIFIER_CHARS = 'abcdefghijklmnopqrstuvwxyz0123456789_';

    const FILE_PREFIXES = array( 'class-', 'trait-', 'interface-' );

    const EXCEPTIONS = array(
        'tfv_native_mcp\\tools\\lifecycle_guard'                => 'tools/plugins/trait-lifecycle-guard.php',
        'tfv_native_mcp\\tools\\package_guard'                  => 'tools/plugins/trait-package-guard.php',
        'tfv_native_mcp\\tools\\package_source'                 => 'tools/plugins/trait-package-source.php',
        'tfv_native_mcp\\tools\\seo\\aioseo_get_breadcrumb'     => 'tools/seo/aioseo/class-aioseo-get-breadcrumb.php',
        'tfv_native_mcp\\tools\\seo\\aioseo_get_post_seo'       => 'tools/seo/aioseo/class-aioseo-get-post-seo.php',
        'tfv_native_mcp\\tools\\seo\\aioseo_update_post_seo'    => 'tools/seo/aioseo/class-aioseo-update-post-seo.php',
        'tfv_native_mcp\\tools\\seo\\rankmath_get_head'         => 'tools/seo/rank-math/class-rankmath-get-head.php',
        'tfv_native_mcp\\tools\\seo\\rankmath_get_post_seo'     => 'tools/seo/rank-math/class-rankmath-get-post-seo.php',
        'tfv_native_mcp\\tools\\seo\\rankmath_update_post_seo'  => 'tools/seo/rank-math/class-rankmath-update-post-seo.php',
        'tfv_native_mcp\\tools\\seo\\rank_math_redirects'       => 'tools/seo/rank-math/trait-rank-math-redirects.php',
        'tfv_native_mcp\\tools\\seo\\rankmath_list_redirects'   => 'tools/seo/rank-math/class-rankmath-list-redirects.php',
        'tfv_native_mcp\\tools\\seo\\rankmath_get_redirect'     => 'tools/seo/rank-math/class-rankmath-get-redirect.php',
        'tfv_native_mcp\\tools\\seo\\rankmath_create_redirect'  => 'tools/seo/rank-math/class-rankmath-create-redirect.php',
        'tfv_native_mcp\\tools\\seo\\rankmath_update_redirect'  => 'tools/seo/rank-math/class-rankmath-update-redirect.php',
        'tfv_native_mcp\\tools\\seo\\rankmath_delete_redirects' => 'tools/seo/rank-math/class-rankmath-delete-redirects.php',
        'tfv_native_mcp\\tools\\seo\\rank_math_setup'          => 'tools/seo/rank-math/trait-rank-math-setup.php',
        'tfv_native_mcp\\tools\\seo\\rankmath_site_settings'   => 'tools/seo/rank-math/class-rankmath-site-settings.php',
        'tfv_native_mcp\\tools\\seo\\rankmath_get_settings'    => 'tools/seo/rank-math/class-rankmath-get-settings.php',
        'tfv_native_mcp\\tools\\seo\\rankmath_update_settings' => 'tools/seo/rank-math/class-rankmath-update-settings.php',
        'tfv_native_mcp\\tools\\seo\\seopress_get_content_analysis' => 'tools/seo/seopress/class-seopress-get-content-analysis.php',
        'tfv_native_mcp\\tools\\seo\\seopress_get_post_seo'     => 'tools/seo/seopress/class-seopress-get-post-seo.php',
        'tfv_native_mcp\\tools\\seo\\seopress_get_term_seo'     => 'tools/seo/seopress/class-seopress-get-term-seo.php',
        'tfv_native_mcp\\tools\\seo\\seopress_update_keywords'  => 'tools/seo/seopress/class-seopress-update-keywords.php',
        'tfv_native_mcp\\tools\\seo\\seopress_update_robots'    => 'tools/seo/seopress/class-seopress-update-robots.php',
        'tfv_native_mcp\\tools\\seo\\seopress_update_social'    => 'tools/seo/seopress/class-seopress-update-social.php',
        'tfv_native_mcp\\tools\\seo\\seopress_update_title_desc' => 'tools/seo/seopress/class-seopress-update-title-desc.php',
        'tfv_native_mcp\\tools\\seo\\slimseo_get_post_seo'      => 'tools/seo/slim-seo/class-slimseo-get-post-seo.php',
        'tfv_native_mcp\\tools\\seo\\slimseo_update_post_seo'   => 'tools/seo/slim-seo/class-slimseo-update-post-seo.php',
        'tfv_native_mcp\\tools\\seo\\tsf_get_post_seo'          => 'tools/seo/the-seo-framework/class-tsf-get-post-seo.php',
        'tfv_native_mcp\\tools\\seo\\tsf_update_post_seo'       => 'tools/seo/the-seo-framework/class-tsf-update-post-seo.php',
        'tfv_native_mcp\\tools\\seo\\yoast_get_head'            => 'tools/seo/yoast/class-yoast-get-head.php',
        'tfv_native_mcp\\tools\\seo\\yoast_get_post_seo'        => 'tools/seo/yoast/class-yoast-get-post-seo.php',
        'tfv_native_mcp\\tools\\seo\\yoast_get_settings'        => 'tools/seo/yoast/class-yoast-get-settings.php',
        'tfv_native_mcp\\tools\\seo\\yoast_site_settings'       => 'tools/seo/yoast/class-yoast-site-settings.php',
        'tfv_native_mcp\\tools\\seo\\yoast_get_term_seo'        => 'tools/seo/yoast/class-yoast-get-term-seo.php',
        'tfv_native_mcp\\tools\\seo\\yoast_image_id'            => 'tools/seo/yoast/class-yoast-image-id.php',
        'tfv_native_mcp\\tools\\seo\\yoast_update_post_seo'     => 'tools/seo/yoast/class-yoast-update-post-seo.php',
        'tfv_native_mcp\\tools\\seo\\yoast_update_settings'     => 'tools/seo/yoast/class-yoast-update-settings.php',
        'tfv_native_mcp\\tools\\seo\\yoast_update_term_seo'     => 'tools/seo/yoast/class-yoast-update-term-seo.php',
    );

    private static bool $registered = false;

    public static function register(): void {
        if ( self::$registered ) {
            return;
        }
        self::$registered = true;
        spl_autoload_register( array( __CLASS__, 'load' ) );
    }

    public static function load( string $class ): void {
        $file = self::file_for( $class );
        if ( null !== $file ) {
            require_once $file;
        }
    }

    public static function file_for( string $class ): ?string {
        foreach ( self::candidates( $class ) as $file ) {
            if ( is_readable( $file ) ) {
                return $file;
            }
        }
        return null;
    }

    private static function candidates( string $class ): array {
        $lower = strtolower( ltrim( $class, '\\' ) );
        if ( 0 !== strpos( $lower, strtolower( self::PREFIX ) ) ) {
            return array();
        }
        $includes = __DIR__ . '/';
        if ( isset( self::EXCEPTIONS[ $lower ] ) ) {
            return array( $includes . self::EXCEPTIONS[ $lower ] );
        }
        $parts = explode( '\\', substr( $lower, strlen( self::PREFIX ) ) );
        foreach ( $parts as $part ) {
            if ( '' === $part || strspn( $part, self::IDENTIFIER_CHARS ) !== strlen( $part ) ) {
                return array();
            }
        }
        $short = str_replace( '_', '-', (string) array_pop( $parts ) );
        $dir   = $includes;
        foreach ( $parts as $part ) {
            $dir .= str_replace( '_', '-', $part ) . '/';
        }
        $paths = array();
        foreach ( self::FILE_PREFIXES as $prefix ) {
            $paths[] = $dir . $prefix . $short . '.php';
        }
        return $paths;
    }
}
