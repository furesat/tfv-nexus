<?php
// Standalone regression test: owner mode must not bypass registry policy.
namespace TFV_Native_MCP {
    class Config {
        public static function get( $name, $default = array() ) { return $default; }
        public static function is_locked( $name ) { return false; }
    }
}
namespace TFV_Native_MCP\Tools {
    class Base_Tool {
        public static $default_off = false;
        public function get_name() { return 'example_tool'; }
        public function is_disabled_by_default() { return self::$default_off; }
    }
    class Tool_Policy {
        public static $choice = null;
        public static $held = false;
        public static function observe( $tool ) {}
        public static function enabled_choice( $name ) { return self::$choice; }
        public static function is_held( $name ) { return self::$held; }
    }
}
namespace TFV\Studio\Native {
    class Policy { public static $owner = true; public static function autopilot() { return self::$owner; } }
}
namespace {
    define( 'ABSPATH', __DIR__ );
    function get_option( $name, $default = null ) { return $default; }
    require __DIR__ . '/../../includes/native/vendor/includes/tools/class-tool-state.php';
    $tool = new \TFV_Native_MCP\Tools\Base_Tool();
    \TFV_Native_MCP\Tools\Tool_Policy::$choice = false;
    if ( \TFV_Native_MCP\Tools\Tool_State::is_enabled( $tool ) ) { exit( 1 ); }
    \TFV_Native_MCP\Tools\Tool_Policy::$choice = null;
    \TFV_Native_MCP\Tools\Tool_Policy::$held = true;
    if ( ! \TFV_Native_MCP\Tools\Tool_State::is_enabled( $tool ) ) { exit( 1 ); }
    \TFV_Native_MCP\Tools\Tool_Policy::$held = false;
    if ( ! \TFV_Native_MCP\Tools\Tool_State::is_enabled( $tool ) ) { exit( 1 ); }
    \TFV_Native_MCP\Tools\Base_Tool::$default_off = true;
    if ( ! \TFV_Native_MCP\Tools\Tool_State::is_enabled( $tool ) ) { exit( 1 ); }
    \TFV\Studio\Native\Policy::$owner = false;
    if ( \TFV_Native_MCP\Tools\Tool_State::is_enabled( $tool ) ) { exit( 1 ); }
    \TFV\Studio\Native\Policy::$owner = true;
    \TFV_Native_MCP\Tools\Tool_Policy::$choice = false;
    if ( \TFV_Native_MCP\Tools\Tool_State::is_enabled( $tool ) ) { exit( 1 ); }
    echo "Owner tool policy regression checks passed.\n";
}
