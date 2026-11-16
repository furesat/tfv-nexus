<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

function tfv_native_mcp_is_mcp_request(): bool {
    $is_mcp_request = defined( 'TFV_NATIVE_MCP_MCP_REQUEST' ) && TFV_NATIVE_MCP_MCP_REQUEST;

    return (bool) apply_filters( 'tfv_native_mcp_is_mcp_request', $is_mcp_request );
}

function tfv_native_mcp_is_tool_call(): bool {
    $tool_name = class_exists( '\\TFV_Native_MCP\\MCP\\Tool_Call_Stack', false ) ? \TFV_Native_MCP\MCP\Tool_Call_Stack::current() : null;

    return (bool) apply_filters( 'tfv_native_mcp_is_tool_call', null !== $tool_name, $tool_name );
}
