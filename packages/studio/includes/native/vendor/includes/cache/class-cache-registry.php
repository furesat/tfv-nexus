<?php

namespace TFV_Native_MCP\Cache;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Cache_Registry {

    const ADAPTERS = array(
        'rank-math-sitemap'    => 'TFV_Native_MCP\\Cache\\Adapters\\Rank_Math_Sitemap',
        'seo-sitemaps'         => 'TFV_Native_MCP\\Cache\\Adapters\\Seo_Sitemaps',
        'woocommerce'          => 'TFV_Native_MCP\\Cache\\Adapters\\Woocommerce',
        'the-events-calendar'  => 'TFV_Native_MCP\\Cache\\Adapters\\Events_Calendar',
        'smart-slider-3'       => 'TFV_Native_MCP\\Cache\\Adapters\\Smart_Slider',
        'tablepress'           => 'TFV_Native_MCP\\Cache\\Adapters\\Tablepress',
        'popup-maker'          => 'TFV_Native_MCP\\Cache\\Adapters\\Popup_Maker',
        'smash-balloon'        => 'TFV_Native_MCP\\Cache\\Adapters\\Smash_Balloon',
        'facetwp'              => 'TFV_Native_MCP\\Cache\\Adapters\\Facetwp',
        'optimole'             => 'TFV_Native_MCP\\Cache\\Adapters\\Optimole',
        'elementor'            => 'TFV_Native_MCP\\Cache\\Adapters\\Elementor',
        'autoptimize'          => 'TFV_Native_MCP\\Cache\\Adapters\\Autoptimize',
        'litespeed-cache'      => 'TFV_Native_MCP\\Cache\\Adapters\\Litespeed_Cache',
        'wp-rocket'            => 'TFV_Native_MCP\\Cache\\Adapters\\Wp_Rocket',
        'wp-super-cache'       => 'TFV_Native_MCP\\Cache\\Adapters\\Wp_Super_Cache',
        'wp-fastest-cache'     => 'TFV_Native_MCP\\Cache\\Adapters\\Wp_Fastest_Cache',
        'wp-optimize'          => 'TFV_Native_MCP\\Cache\\Adapters\\Wp_Optimize',
        'w3-total-cache'       => 'TFV_Native_MCP\\Cache\\Adapters\\W3_Total_Cache',
        'jetpack-boost'        => 'TFV_Native_MCP\\Cache\\Adapters\\Jetpack_Boost',
        'breeze'               => 'TFV_Native_MCP\\Cache\\Adapters\\Breeze',
        'sg-cachepress'        => 'TFV_Native_MCP\\Cache\\Adapters\\Sg_Cachepress',
        'cache-enabler'        => 'TFV_Native_MCP\\Cache\\Adapters\\Cache_Enabler',
        'speedycache'          => 'TFV_Native_MCP\\Cache\\Adapters\\Speedycache',
        'hummingbird'          => 'TFV_Native_MCP\\Cache\\Adapters\\Hummingbird',
        'nitropack'            => 'TFV_Native_MCP\\Cache\\Adapters\\Nitropack',
        'clearfy'              => 'TFV_Native_MCP\\Cache\\Adapters\\Clearfy',
        'xspeed'               => 'TFV_Native_MCP\\Cache\\Adapters\\Xspeed',
        'spinupwp'             => 'TFV_Native_MCP\\Cache\\Adapters\\Spinupwp',
        'nginx-helper'         => 'TFV_Native_MCP\\Cache\\Adapters\\Nginx_Helper',
        'proxy-cache-purge'    => 'TFV_Native_MCP\\Cache\\Adapters\\Proxy_Cache_Purge',
        'kinsta'               => 'TFV_Native_MCP\\Cache\\Adapters\\Kinsta',
        'wp-engine'            => 'TFV_Native_MCP\\Cache\\Adapters\\Wp_Engine',
        'godaddy'              => 'TFV_Native_MCP\\Cache\\Adapters\\Godaddy',
        'pressable'            => 'TFV_Native_MCP\\Cache\\Adapters\\Pressable',
        'pressidium'           => 'TFV_Native_MCP\\Cache\\Adapters\\Pressidium',
        'flywp'                => 'TFV_Native_MCP\\Cache\\Adapters\\Flywp',
        'pantheon'             => 'TFV_Native_MCP\\Cache\\Adapters\\Pantheon',
        'wordpress-vip'        => 'TFV_Native_MCP\\Cache\\Adapters\\Wordpress_Vip',
        'bigscoots'            => 'TFV_Native_MCP\\Cache\\Adapters\\Bigscoots',
        'super-page-cache'     => 'TFV_Native_MCP\\Cache\\Adapters\\Super_Page_Cache',
        'cloudflare'           => 'TFV_Native_MCP\\Cache\\Adapters\\Cloudflare',
        'object-cache'         => 'TFV_Native_MCP\\Cache\\Adapters\\Object_Cache',
    );

    const FILTER = 'tfv_native_mcp_cache_adapter_enabled';

    private static $adapters = null;

    public static function all(): array {
        if ( null === self::$adapters ) {
            $loaded = \TFV_Native_MCP\Class_Map_Loader::load( self::ADAPTERS, Cache_Adapter::class );
            uasort(
                $loaded,
                static function ( Cache_Adapter $a, Cache_Adapter $b ): int {
                    return $a->tier() <=> $b->tier();
                }
            );
            self::$adapters = $loaded;
        }
        return self::$adapters;
    }

    public static function ids(): array {
        return array_keys( self::ADAPTERS );
    }

    public static function is_switched_on( Cache_Adapter $adapter ): bool {
        $default = $adapter->enabled_by_default();
        $value   = \apply_filters( self::FILTER, $default, $adapter->id() );
        return $default ? false !== $value : true === $value;
    }

    public static function noise_options(): array {
        return Cache_Noise::OPTIONS;
    }

    public static function reset(): void {
        self::$adapters = null;
    }
}
