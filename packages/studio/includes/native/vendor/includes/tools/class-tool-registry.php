<?php
namespace TFV_Native_MCP\Tools;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Tool_Registry {

    private $tools = array();

    private $lazy_classes = array();

    private $lazy_loader = null;
    private $lazy_loader_ran = false;

    public function set_lazy_loader( callable $loader ) {
        $this->lazy_loader = $loader;
    }

    private function ensure_loaded() {
        if ( $this->lazy_loader_ran || null === $this->lazy_loader ) {
            return;
        }
        if ( ! empty( $this->tools ) || ! empty( $this->lazy_classes ) ) {
            return;
        }
        $this->lazy_loader_ran = true;
        ( $this->lazy_loader )();
    }

    public function register( Base_Tool $tool ) {
        $name = $tool->get_name();
        if ( isset( $this->tools[ $name ] ) && $this->tools[ $name ] !== $tool ) {
            // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
            error_log( sprintf(
                'Easy MCP AI: tool name collision on "%s" — a tool is already registered under this name; keeping the first and refusing to overwrite it.',
                $name
            ) );
            return;
        }
        if ( $tool instanceof Privileged_Tool && ! self::admit_privileged( $tool ) ) {
            return;
        }
        $this->tools[ $name ] = $tool;
    }

    private static function admit_privileged( Privileged_Tool $tool ) {
        return \TFV_Native_MCP\Privileged\Privileged_Groups::admit_tool( $tool->get_name(), $tool->get_privileged_group() );
    }

    public function get_tool( $name ) {
        $this->ensure_loaded();
        if ( isset( $this->tools[ $name ] ) ) {
            return $this->tools[ $name ];
        }
        foreach ( $this->lazy_classes as $key => $class ) {
            $instance  = new $class();
            $tool_name = $instance->get_name();
            $this->tools[ $tool_name ] = $instance;
            unset( $this->lazy_classes[ $key ] );
            if ( $tool_name === $name ) {
                return $instance;
            }
        }
        return null;
    }

    public function get_all_definitions() {
        $this->materialize_all();
        $definitions = array();
        foreach ( $this->tools as $tool ) {
            $definitions[] = $tool->get_definition();
        }
        return $definitions;
    }

    public function get_all_tool_names() {
        $this->materialize_all();
        return array_keys( $this->tools );
    }

    public function get_tools_by_category() {
        $this->materialize_all();
        $categorized = array();
        foreach ( $this->tools as $tool ) {
            $category = $tool->get_category();
            if ( ! isset( $categorized[ $category ] ) ) {
                $categorized[ $category ] = array();
            }
            $categorized[ $category ][] = $tool->get_definition();
        }
        return $categorized;
    }

    private function materialize_all() {
        $this->ensure_loaded();
        foreach ( $this->lazy_classes as $key => $class ) {
            $instance = new $class();
            $this->tools[ $instance->get_name() ] = $instance;
            unset( $this->lazy_classes[ $key ] );
        }
    }

    public function auto_discover( bool $quiet = false, ?array $dirs = null ): void {
        $tool_classes = array(
            'TFV_Native_MCP\\Tools\\Posts\\List_Posts',
            'TFV_Native_MCP\\Tools\\Posts\\Get_Post',
            'TFV_Native_MCP\\Tools\\Posts\\Create_Post',
            'TFV_Native_MCP\\Tools\\Posts\\Update_Post',
            'TFV_Native_MCP\\Tools\\Posts\\Delete_Post',
            'TFV_Native_MCP\\Tools\\Posts\\Search_Posts',
            'TFV_Native_MCP\\Tools\\Pages\\List_Pages',
            'TFV_Native_MCP\\Tools\\Pages\\Get_Page',
            'TFV_Native_MCP\\Tools\\Pages\\Create_Page',
            'TFV_Native_MCP\\Tools\\Pages\\Update_Page',
            'TFV_Native_MCP\\Tools\\Pages\\Delete_Page',
            'TFV_Native_MCP\\Tools\\Media\\List_Media',
            'TFV_Native_MCP\\Tools\\Media\\Get_Media',
            'TFV_Native_MCP\\Tools\\Media\\Upload_Media',
            'TFV_Native_MCP\\Tools\\Media\\Update_Media',
            'TFV_Native_MCP\\Tools\\Media\\Delete_Media',
            'TFV_Native_MCP\\Tools\\Media\\Edit_Media_Image',
            'TFV_Native_MCP\\Tools\\Media\\Regenerate_Media_Sizes',
            'TFV_Native_MCP\\Tools\\Taxonomy\\List_Categories',
            'TFV_Native_MCP\\Tools\\Taxonomy\\Get_Category',
            'TFV_Native_MCP\\Tools\\Taxonomy\\Create_Category',
            'TFV_Native_MCP\\Tools\\Taxonomy\\Update_Category',
            'TFV_Native_MCP\\Tools\\Taxonomy\\Delete_Category',
            'TFV_Native_MCP\\Tools\\Taxonomy\\List_Tags',
            'TFV_Native_MCP\\Tools\\Taxonomy\\Get_Tag',
            'TFV_Native_MCP\\Tools\\Taxonomy\\Create_Tag',
            'TFV_Native_MCP\\Tools\\Taxonomy\\Update_Tag',
            'TFV_Native_MCP\\Tools\\Taxonomy\\Delete_Tag',
            'TFV_Native_MCP\\Tools\\Comments\\List_Comments',
            'TFV_Native_MCP\\Tools\\Comments\\Get_Comment',
            'TFV_Native_MCP\\Tools\\Comments\\Create_Comment',
            'TFV_Native_MCP\\Tools\\Comments\\Update_Comment',
            'TFV_Native_MCP\\Tools\\Comments\\Delete_Comment',
            'TFV_Native_MCP\\Tools\\Comments\\Approve_Comment',
            'TFV_Native_MCP\\Tools\\Comments\\Unapprove_Comment',
            'TFV_Native_MCP\\Tools\\Comments\\Spam_Comment',
            'TFV_Native_MCP\\Tools\\Comments\\Unspam_Comment',
            'TFV_Native_MCP\\Tools\\Comments\\Trash_Comment',
            'TFV_Native_MCP\\Tools\\Comments\\Untrash_Comment',
            'TFV_Native_MCP\\Tools\\Comments\\Reply_To_Comment',
            'TFV_Native_MCP\\Tools\\Comments\\Bulk_Moderate_Comments',
            'TFV_Native_MCP\\Tools\\Users\\List_Users',
            'TFV_Native_MCP\\Tools\\Users\\Get_User',
            'TFV_Native_MCP\\Tools\\Users\\Create_User',
            'TFV_Native_MCP\\Tools\\Users\\Update_User',
            'TFV_Native_MCP\\Tools\\Users\\Delete_User',
            'TFV_Native_MCP\\Tools\\Site\\Get_Site_Settings',
            'TFV_Native_MCP\\Tools\\Site\\Update_Site_Settings',
            'TFV_Native_MCP\\Tools\\Site\\Get_Post_Types',
            'TFV_Native_MCP\\Tools\\Site\\Get_Taxonomies',
            'TFV_Native_MCP\\Tools\\Menus\\List_Menus',
            'TFV_Native_MCP\\Tools\\Menus\\Get_Menu',
            'TFV_Native_MCP\\Tools\\Menus\\List_Menu_Items',
            'TFV_Native_MCP\\Tools\\Menus\\Create_Menu_Item',
            'TFV_Native_MCP\\Tools\\Plugins\\List_Plugins',
            'TFV_Native_MCP\\Tools\\Plugins\\Activate_Plugin',
            'TFV_Native_MCP\\Tools\\Plugins\\Deactivate_Plugin',
            'TFV_Native_MCP\\Tools\\Plugins\\List_Plugin_Updates',
            'TFV_Native_MCP\\Tools\\Plugins\\Update_Plugin',
            'TFV_Native_MCP\\Tools\\Plugins\\Install_Plugin',
            'TFV_Native_MCP\\Tools\\Plugins\\Delete_Plugin',
            'TFV_Native_MCP\\Tools\\Plugins\\Uninstall_Plugin',
            'TFV_Native_MCP\\Tools\\Themes\\List_Themes',
            'TFV_Native_MCP\\Tools\\Themes\\Get_Active_Theme',
            'TFV_Native_MCP\\Tools\\Themes\\Switch_Theme',
            'TFV_Native_MCP\\Tools\\Themes\\Update_Theme',
            'TFV_Native_MCP\\Tools\\Themes\\Install_Theme',
            'TFV_Native_MCP\\Tools\\Themes\\Delete_Theme',
            'TFV_Native_MCP\\Tools\\Revisions\\List_Revisions',
            'TFV_Native_MCP\\Tools\\Revisions\\Get_Revision',
            'TFV_Native_MCP\\Tools\\Revisions\\Delete_Revision',
            'TFV_Native_MCP\\Tools\\Meta\\Get_Post_Meta',
            'TFV_Native_MCP\\Tools\\Meta\\Update_Post_Meta',
            'TFV_Native_MCP\\Tools\\Search\\Search',
            'TFV_Native_MCP\\Tools\\Blocks\\List_Blocks',
            'TFV_Native_MCP\\Tools\\Blocks\\Get_Block',
            'TFV_Native_MCP\\Tools\\Blocks\\Create_Block',
            'TFV_Native_MCP\\Tools\\Blocks\\Update_Block',
            'TFV_Native_MCP\\Tools\\Blocks\\Delete_Block',
            'TFV_Native_MCP\\Tools\\Blocks\\List_Patterns',
            'TFV_Native_MCP\\Tools\\Blocks\\Get_Post_Blocks',
            'TFV_Native_MCP\\Tools\\Blocks\\Update_Post_Blocks',
            'TFV_Native_MCP\\Tools\\Blocks\\List_Block_Types',
            'TFV_Native_MCP\\Tools\\Site\\Get_Post_Statuses',
            'TFV_Native_MCP\\Tools\\CPT\\List_CPT_Items',
            'TFV_Native_MCP\\Tools\\CPT\\Get_CPT_Item',
            'TFV_Native_MCP\\Tools\\CPT\\Create_CPT_Item',
            'TFV_Native_MCP\\Tools\\CPT\\Update_CPT_Item',
            'TFV_Native_MCP\\Tools\\CPT\\Delete_CPT_Item',
            'TFV_Native_MCP\\Tools\\Menus\\Create_Menu',
            'TFV_Native_MCP\\Tools\\Menus\\Update_Menu',
            'TFV_Native_MCP\\Tools\\Menus\\Delete_Menu',
            'TFV_Native_MCP\\Tools\\Menus\\Update_Menu_Item',
            'TFV_Native_MCP\\Tools\\Menus\\Delete_Menu_Item',
            'TFV_Native_MCP\\Tools\\Menus\\Reorder_Menu_Items',
            'TFV_Native_MCP\\Tools\\Templates\\List_Templates',
            'TFV_Native_MCP\\Tools\\Templates\\Get_Template',
            'TFV_Native_MCP\\Tools\\Templates\\Update_Template',
            'TFV_Native_MCP\\Tools\\Styles\\Get_Global_Styles',
            'TFV_Native_MCP\\Tools\\Styles\\Update_Global_Styles',
            'TFV_Native_MCP\\Tools\\Appearance\\Get_Theme_Mods',
            'TFV_Native_MCP\\Tools\\Appearance\\Update_Theme_Mod',
            'TFV_Native_MCP\\Tools\\Appearance\\Delete_Theme_Mod',
            'TFV_Native_MCP\\Tools\\Appearance\\Get_Custom_Css',
            'TFV_Native_MCP\\Tools\\Appearance\\Update_Custom_Css',
            'TFV_Native_MCP\\Tools\\Widgets\\List_Sidebars',
            'TFV_Native_MCP\\Tools\\Widgets\\List_Widgets',
            'TFV_Native_MCP\\Tools\\Widgets\\Get_Widget',
            'TFV_Native_MCP\\Tools\\Widgets\\List_Widget_Types',
            'TFV_Native_MCP\\Tools\\Widgets\\Create_Widget',
            'TFV_Native_MCP\\Tools\\Widgets\\Update_Widget',
            'TFV_Native_MCP\\Tools\\Widgets\\Delete_Widget',
            'TFV_Native_MCP\\Tools\\WooCommerce\\List_Products',
            'TFV_Native_MCP\\Tools\\WooCommerce\\Get_Product',
            'TFV_Native_MCP\\Tools\\WooCommerce\\Create_Product',
            'TFV_Native_MCP\\Tools\\WooCommerce\\Update_Product',
            'TFV_Native_MCP\\Tools\\WooCommerce\\Delete_Product',
            'TFV_Native_MCP\\Tools\\WooCommerce\\List_Product_Variations',
            'TFV_Native_MCP\\Tools\\WooCommerce\\Get_Product_Variation',
            'TFV_Native_MCP\\Tools\\WooCommerce\\Create_Product_Variation',
            'TFV_Native_MCP\\Tools\\WooCommerce\\Update_Product_Variation',
            'TFV_Native_MCP\\Tools\\WooCommerce\\Delete_Product_Variation',
            'TFV_Native_MCP\\Tools\\WooCommerce\\List_Product_Categories',
            'TFV_Native_MCP\\Tools\\WooCommerce\\List_Orders',
            'TFV_Native_MCP\\Tools\\WooCommerce\\Get_Order',
            'TFV_Native_MCP\\Tools\\WooCommerce\\Create_Order',
            'TFV_Native_MCP\\Tools\\WooCommerce\\Update_Order',
            'TFV_Native_MCP\\Tools\\WooCommerce\\List_Order_Notes',
            'TFV_Native_MCP\\Tools\\WooCommerce\\Create_Order_Note',
            'TFV_Native_MCP\\Tools\\WooCommerce\\List_Order_Refunds',
            'TFV_Native_MCP\\Tools\\WooCommerce\\List_Customers',
            'TFV_Native_MCP\\Tools\\WooCommerce\\Get_Customer',
            'TFV_Native_MCP\\Tools\\WooCommerce\\Create_Customer',
            'TFV_Native_MCP\\Tools\\WooCommerce\\Update_Customer',
            'TFV_Native_MCP\\Tools\\WooCommerce\\Delete_Customer',
            'TFV_Native_MCP\\Tools\\WooCommerce\\List_Coupons',
            'TFV_Native_MCP\\Tools\\WooCommerce\\Get_Coupon',
            'TFV_Native_MCP\\Tools\\WooCommerce\\Create_Coupon',
            'TFV_Native_MCP\\Tools\\WooCommerce\\Update_Coupon',
            'TFV_Native_MCP\\Tools\\WooCommerce\\Delete_Coupon',
            'TFV_Native_MCP\\Tools\\WooCommerce\\Report_Sales',
            'TFV_Native_MCP\\Tools\\WooCommerce\\Report_Top_Sellers',
            'TFV_Native_MCP\\Tools\\WooCommerce\\Report_Orders',
            'TFV_Native_MCP\\Tools\\WooCommerce\\Report_Products',
            'TFV_Native_MCP\\Tools\\WooCommerce\\Report_Customers',
            'TFV_Native_MCP\\Tools\\WooCommerce\\List_Webhooks',
            'TFV_Native_MCP\\Tools\\WooCommerce\\Create_Webhook',
            'TFV_Native_MCP\\Tools\\WooCommerce\\Update_Webhook',
            'TFV_Native_MCP\\Tools\\WooCommerce\\Delete_Webhook',
            'TFV_Native_MCP\\Tools\\WooCommerce\\List_Shipping_Zones',
            'TFV_Native_MCP\\Tools\\WooCommerce\\List_Shipping_Methods',
            'TFV_Native_MCP\\Tools\\WooCommerce\\List_Tax_Rates',
            'TFV_Native_MCP\\Tools\\WooCommerce\\List_Payment_Gateways',
            'TFV_Native_MCP\\Tools\\WooCommerce\\List_Logs',
            'TFV_Native_MCP\\Tools\\WooCommerce\\Get_Log',
            'TFV_Native_MCP\\Tools\\WooCommerce\\Get_Store_Settings',
            'TFV_Native_MCP\\Tools\\WooCommerce\\Update_Store_Settings',
            'TFV_Native_MCP\\Tools\\WooCommerce\\List_Countries',
            'TFV_Native_MCP\\Tools\\WooCommerce\\Create_Shipping_Zone',
            'TFV_Native_MCP\\Tools\\WooCommerce\\Update_Shipping_Zone',
            'TFV_Native_MCP\\Tools\\WooCommerce\\Delete_Shipping_Zone',
            'TFV_Native_MCP\\Tools\\WooCommerce\\Add_Shipping_Method',
            'TFV_Native_MCP\\Tools\\WooCommerce\\Update_Shipping_Method',
            'TFV_Native_MCP\\Tools\\WooCommerce\\Delete_Shipping_Method',
            'TFV_Native_MCP\\Tools\\WooCommerce\\List_Shipping_Classes',
            'TFV_Native_MCP\\Tools\\WooCommerce\\Create_Shipping_Class',
            'TFV_Native_MCP\\Tools\\WooCommerce\\Update_Shipping_Class',
            'TFV_Native_MCP\\Tools\\WooCommerce\\Delete_Shipping_Class',
            'TFV_Native_MCP\\Tools\\WooCommerce\\Update_Payment_Gateway',
            'TFV_Native_MCP\\Tools\\WooCommerce\\Create_Tax_Rate',
            'TFV_Native_MCP\\Tools\\WooCommerce\\Update_Tax_Rate',
            'TFV_Native_MCP\\Tools\\WooCommerce\\Delete_Tax_Rate',
            'TFV_Native_MCP\\Tools\\WooCommerce\\List_Tax_Classes',
            'TFV_Native_MCP\\Tools\\WooCommerce\\Create_Tax_Class',
            'TFV_Native_MCP\\Tools\\WooCommerce\\Delete_Tax_Class',
            'TFV_Native_MCP\\Tools\\ACF\\Get_Fields',
            'TFV_Native_MCP\\Tools\\ACF\\Update_Fields',
            'TFV_Native_MCP\\Tools\\ACF\\Get_User_Fields',
            'TFV_Native_MCP\\Tools\\ACF\\Update_User_Fields',
            'TFV_Native_MCP\\Tools\\ACF\\Get_Term_Fields',
            'TFV_Native_MCP\\Tools\\ACF\\List_Field_Groups',
            'TFV_Native_MCP\\Tools\\Events_Calendar\\List_Events',
            'TFV_Native_MCP\\Tools\\Events_Calendar\\Get_Event',
            'TFV_Native_MCP\\Tools\\Events_Calendar\\Create_Event',
            'TFV_Native_MCP\\Tools\\Events_Calendar\\Update_Event',
            'TFV_Native_MCP\\Tools\\Events_Calendar\\Delete_Event',
            'TFV_Native_MCP\\Tools\\Events_Calendar\\List_Venues',
            'TFV_Native_MCP\\Tools\\Events_Calendar\\Get_Venue',
            'TFV_Native_MCP\\Tools\\Events_Calendar\\List_Organizers',
            'TFV_Native_MCP\\Tools\\Events_Calendar\\Create_Venue',
            'TFV_Native_MCP\\Tools\\Events_Calendar\\Create_Organizer',
            'TFV_Native_MCP\\Tools\\Redirection\\List_Redirects',
            'TFV_Native_MCP\\Tools\\Redirection\\Get_Redirect',
            'TFV_Native_MCP\\Tools\\Redirection\\Create_Redirect',
            'TFV_Native_MCP\\Tools\\Redirection\\Update_Redirect',
            'TFV_Native_MCP\\Tools\\Redirection\\Delete_Redirects',
            'TFV_Native_MCP\\Tools\\Redirection\\List_Groups',
            'TFV_Native_MCP\\Tools\\Redirection\\List_404s',
            'TFV_Native_MCP\\Tools\\Site_Kit\\Get_Status',
            'TFV_Native_MCP\\Tools\\Site_Kit\\GA_Run_Report',
            'TFV_Native_MCP\\Tools\\Site_Kit\\GA_List_Key_Events',
            'TFV_Native_MCP\\Tools\\Site_Kit\\GSC_Query_Performance',
            'TFV_Native_MCP\\Tools\\Divi\\Get_Theme_Options',
            'TFV_Native_MCP\\Tools\\Divi\\Update_Theme_Options',
            'TFV_Native_MCP\\Tools\\Divi\\List_Theme_Builder',
            'TFV_Native_MCP\\Tools\\Contact_Form_7\\List_Forms',
            'TFV_Native_MCP\\Tools\\Contact_Form_7\\Get_Form',
            'TFV_Native_MCP\\Tools\\Contact_Form_7\\Create_Form',
            'TFV_Native_MCP\\Tools\\Contact_Form_7\\Update_Form',
            'TFV_Native_MCP\\Tools\\Contact_Form_7\\Delete_Form',
            'TFV_Native_MCP\\Tools\\BuddyPress\\List_Members',
            'TFV_Native_MCP\\Tools\\BuddyPress\\Get_Member',
            'TFV_Native_MCP\\Tools\\BuddyPress\\List_Activity',
            'TFV_Native_MCP\\Tools\\BuddyPress\\Create_Activity',
            'TFV_Native_MCP\\Tools\\BuddyPress\\Delete_Activity',
            'TFV_Native_MCP\\Tools\\BuddyPress\\List_Groups',
            'TFV_Native_MCP\\Tools\\BuddyPress\\Get_Group',
            'TFV_Native_MCP\\Tools\\BuddyPress\\List_Group_Members',
            'TFV_Native_MCP\\Tools\\BuddyPress\\List_Message_Threads',
            'TFV_Native_MCP\\Tools\\BuddyPress\\Get_Message_Thread',
            'TFV_Native_MCP\\Tools\\SEO\\Yoast_Get_Head',
            'TFV_Native_MCP\\Tools\\SEO\\Yoast_Get_Post_Seo',
            'TFV_Native_MCP\\Tools\\SEO\\Yoast_Update_Post_Seo',
            'TFV_Native_MCP\\Tools\\SEO\\Yoast_Get_Term_Seo',
            'TFV_Native_MCP\\Tools\\SEO\\Yoast_Update_Term_Seo',
            'TFV_Native_MCP\\Tools\\SEO\\Yoast_Get_Settings',
            'TFV_Native_MCP\\Tools\\SEO\\Yoast_Update_Settings',
            'TFV_Native_MCP\\Tools\\SEO\\Rankmath_Get_Head',
            'TFV_Native_MCP\\Tools\\SEO\\Rankmath_Get_Post_Seo',
            'TFV_Native_MCP\\Tools\\SEO\\Rankmath_Update_Post_Seo',
            'TFV_Native_MCP\\Tools\\SEO\\Rankmath_List_Redirects',
            'TFV_Native_MCP\\Tools\\SEO\\Rankmath_Get_Redirect',
            'TFV_Native_MCP\\Tools\\SEO\\Rankmath_Create_Redirect',
            'TFV_Native_MCP\\Tools\\SEO\\Rankmath_Update_Redirect',
            'TFV_Native_MCP\\Tools\\SEO\\Rankmath_Delete_Redirects',
            'TFV_Native_MCP\\Tools\\SEO\\Rankmath_Get_Settings',
            'TFV_Native_MCP\\Tools\\SEO\\Rankmath_Update_Settings',
            'TFV_Native_MCP\\Tools\\SEO\\Aioseo_Get_Post_Seo',
            'TFV_Native_MCP\\Tools\\SEO\\Aioseo_Update_Post_Seo',
            'TFV_Native_MCP\\Tools\\SEO\\Aioseo_Get_Breadcrumb',
            'TFV_Native_MCP\\Tools\\SEO\\Seopress_Get_Post_Seo',
            'TFV_Native_MCP\\Tools\\SEO\\Seopress_Update_Title_Desc',
            'TFV_Native_MCP\\Tools\\SEO\\Seopress_Update_Robots',
            'TFV_Native_MCP\\Tools\\SEO\\Seopress_Update_Social',
            'TFV_Native_MCP\\Tools\\SEO\\Seopress_Update_Keywords',
            'TFV_Native_MCP\\Tools\\SEO\\Seopress_Get_Content_Analysis',
            'TFV_Native_MCP\\Tools\\SEO\\Seopress_Get_Term_Seo',
            'TFV_Native_MCP\\Tools\\SEO\\Slimseo_Get_Post_Seo',
            'TFV_Native_MCP\\Tools\\SEO\\Slimseo_Update_Post_Seo',
            'TFV_Native_MCP\\Tools\\SEO\\Tsf_Get_Post_Seo',
            'TFV_Native_MCP\\Tools\\SEO\\Tsf_Update_Post_Seo',
            'TFV_Native_MCP\\Tools\\GSC\\List_Sites',
            'TFV_Native_MCP\\Tools\\GSC\\Get_Site',
            'TFV_Native_MCP\\Tools\\GSC\\Query_Performance',
            'TFV_Native_MCP\\Tools\\GSC\\List_Sitemaps',
            'TFV_Native_MCP\\Tools\\GSC\\Get_Sitemap',
            'TFV_Native_MCP\\Tools\\GSC\\Inspect_Url',

            'TFV_Native_MCP\\Tools\\GA\\List_Account_Summaries',
            'TFV_Native_MCP\\Tools\\GA\\Get_Property',
            'TFV_Native_MCP\\Tools\\GA\\List_Data_Streams',
            'TFV_Native_MCP\\Tools\\GA\\List_Custom_Dimensions',
            'TFV_Native_MCP\\Tools\\GA\\List_Custom_Metrics',
            'TFV_Native_MCP\\Tools\\GA\\List_Conversion_Events',
            'TFV_Native_MCP\\Tools\\GA\\Get_Metadata',
            'TFV_Native_MCP\\Tools\\GA\\Run_Report',
            'TFV_Native_MCP\\Tools\\GA\\Run_Pivot_Report',
            'TFV_Native_MCP\\Tools\\GA\\Run_Realtime_Report',
            'TFV_Native_MCP\\Tools\\GA\\Check_Compatibility',
            'TFV_Native_MCP\\Tools\\GA\\Create_Key_Event',
            'TFV_Native_MCP\\Tools\\GA\\Delete_Key_Event',

            'TFV_Native_MCP\\Tools\\DFS\\Serp_Google_Organic_Live',
            'TFV_Native_MCP\\Tools\\DFS\\Keywords_Search_Volume_Live',
            'TFV_Native_MCP\\Tools\\DFS\\Backlinks_Referring_Domains_Live',
            'TFV_Native_MCP\\Tools\\DFS\\On_Page_Instant_Pages',
            'TFV_Native_MCP\\Tools\\DFS\\Account_Balance',
            'TFV_Native_MCP\\Tools\\DFS\\Labs_Keywords_For_Site_Live',
            'TFV_Native_MCP\\Tools\\DFS\\Labs_Ranked_Keywords_Live',
            'TFV_Native_MCP\\Tools\\DFS\\Backlinks_Summary_Live',

            'TFV_Native_MCP\\Tools\\Posts\\Count_Posts',
            'TFV_Native_MCP\\Tools\\Taxonomy\\Count_Terms',
            'TFV_Native_MCP\\Tools\\Media\\Count_Media',
            'TFV_Native_MCP\\Tools\\Revisions\\Restore_Revision',
            'TFV_Native_MCP\\Tools\\Meta\\Delete_Post_Meta',
            'TFV_Native_MCP\\Tools\\Taxonomy\\Get_Term_Meta',
            'TFV_Native_MCP\\Tools\\Taxonomy\\Update_Term_Meta',
            'TFV_Native_MCP\\Tools\\Taxonomy\\Delete_Term_Meta',
            'TFV_Native_MCP\\Tools\\Posts\\Add_Post_Terms',
            'TFV_Native_MCP\\Tools\\Users\\Get_User_Meta',
            'TFV_Native_MCP\\Tools\\Users\\Update_User_Meta',
            'TFV_Native_MCP\\Tools\\Users\\Delete_User_Meta',
            'TFV_Native_MCP\\Tools\\WooCommerce\\Batch_Update_Products',
            'TFV_Native_MCP\\Tools\\WooCommerce\\Batch_Update_Orders',
            'TFV_Native_MCP\\Tools\\WooCommerce\\Batch_Update_Variations',
            'TFV_Native_MCP\\Tools\\WooCommerce\\List_Product_Attributes',
            'TFV_Native_MCP\\Tools\\WooCommerce\\Create_Product_Attribute',
            'TFV_Native_MCP\\Tools\\WooCommerce\\Set_Product_Attributes',

            'TFV_Native_MCP\\Tools\\Posts\\Get_Post_Full',
            'TFV_Native_MCP\\Tools\\Media\\Upload_Media_From_Url',
            'TFV_Native_MCP\\Tools\\Taxonomy\\Get_Term',
            'TFV_Native_MCP\\Tools\\Taxonomy\\Create_Term',
            'TFV_Native_MCP\\Tools\\Taxonomy\\Update_Term',
            'TFV_Native_MCP\\Tools\\Taxonomy\\Delete_Term',
            'TFV_Native_MCP\\Tools\\Posts\\Replace_In_Post',
            'TFV_Native_MCP\\Tools\\Posts\\Create_Preview_Link',
            'TFV_Native_MCP\\Tools\\Posts\\Duplicate_Post',
            'TFV_Native_MCP\\Tools\\Posts\\Republish_Post',
            'TFV_Native_MCP\\Tools\\Cache\\Clear_Cache',
            'TFV_Native_MCP\\Tools\\Mail\\Send_Email',
            'TFV_Native_MCP\\Tools\\Builders\\Get_Page_Layout',
            'TFV_Native_MCP\\Tools\\Builders\\List_Layout_Elements',
            'TFV_Native_MCP\\Tools\\Builders\\Update_Page_Layout',

            'TFV_Native_MCP\\Tools\\Taxonomy\\List_Terms',

            'TFV_Native_MCP\\Tools\\History\\History_List',
            'TFV_Native_MCP\\Tools\\History\\History_Get',
            'TFV_Native_MCP\\Tools\\History\\History_Diff',
            'TFV_Native_MCP\\Tools\\History\\History_Apply',

            'TFV_Native_MCP\\Tools\\Audit\\Audit_List',
            'TFV_Native_MCP\\Tools\\Approvals\\Approve_Operation',
            'TFV_Native_MCP\\Tools\\Approvals\\Deny_Operation',
            'TFV_Native_MCP\\Tools\\Feedback\\Send_Feedback',
            'TFV_Native_MCP\\Tools\\Skills\\Get_Skill',
            'TFV_Native_MCP\\Tools\\Site\\List_Disabled_Tools',

            'TFV_Native_MCP\\Tools\\Cli\\Cli_Run',

            'TFV_Native_MCP\\Tools\\Site_Health\\Get_Site_Health',
            'TFV_Native_MCP\\Tools\\Site_Health\\List_Cron_Events',
            'TFV_Native_MCP\\Tools\\Site_Health\\Run_Cron_Event',
            'TFV_Native_MCP\\Tools\\Site_Health\\Get_Error_Log',
            'TFV_Native_MCP\\Tools\\Site_Health\\Get_Easy_Mcp_Diagnostics',
            'TFV_Native_MCP\\Tools\\Site_Health\\Update_Core',

            'TFV_Native_MCP\\Tools\\Rest\\Rest_Routes',
            'TFV_Native_MCP\\Tools\\Rest\\Rest_Read',
            'TFV_Native_MCP\\Tools\\Rest\\Rest_Write',
            'TFV_Native_MCP\\Tools\\Rest\\Rest_Delete',

            'TFV_Native_MCP\\Tools\\Semrush\\Domain_Overview',
            'TFV_Native_MCP\\Tools\\Semrush\\Domain_Organic_Keywords',
            'TFV_Native_MCP\\Tools\\Semrush\\Competitors_Organic',
            'TFV_Native_MCP\\Tools\\Semrush\\Keyword_Overview',
            'TFV_Native_MCP\\Tools\\Semrush\\Related_Keywords',
            'TFV_Native_MCP\\Tools\\Semrush\\Keyword_Difficulty',
            'TFV_Native_MCP\\Tools\\Semrush\\Phrase_Questions',
            'TFV_Native_MCP\\Tools\\Semrush\\Backlinks_Overview',
            'TFV_Native_MCP\\Tools\\Semrush\\Backlinks',
            'TFV_Native_MCP\\Tools\\Semrush\\Referring_Domains',
            'TFV_Native_MCP\\Tools\\Semrush\\Anchors',
            'TFV_Native_MCP\\Tools\\Semrush\\Url_Organic_Keywords',
            'TFV_Native_MCP\\Tools\\Semrush\\Api_Units_Balance',

            'TFV_Native_MCP\\Tools\\Ahrefs\\Domain_Rating_Free',

            'TFV_Native_MCP\\Tools\\SeRanking\\Account_Balance',
            'TFV_Native_MCP\\Tools\\SeRanking\\Domain_Overview',
            'TFV_Native_MCP\\Tools\\SeRanking\\Domain_Overview_Worldwide',
            'TFV_Native_MCP\\Tools\\SeRanking\\Domain_Keywords',
            'TFV_Native_MCP\\Tools\\SeRanking\\Domain_Competitors',
            'TFV_Native_MCP\\Tools\\SeRanking\\Domain_Keyword_Comparison',
            'TFV_Native_MCP\\Tools\\SeRanking\\Domain_Pages',
            'TFV_Native_MCP\\Tools\\SeRanking\\Keyword_Research',
            'TFV_Native_MCP\\Tools\\SeRanking\\Keywords_Overview',
            'TFV_Native_MCP\\Tools\\SeRanking\\Backlinks_Summary',
            'TFV_Native_MCP\\Tools\\SeRanking\\Backlinks_List',
            'TFV_Native_MCP\\Tools\\SeRanking\\Backlinks_Domain_Authority',
            'TFV_Native_MCP\\Tools\\SeRanking\\Ai_Overview',
            'TFV_Native_MCP\\Tools\\SeRanking\\Ai_Discover_Brand',
            'TFV_Native_MCP\\Tools\\SeRanking\\Ai_Prompts',

        );

        $dirs = null === $dirs ? Tool_Directories::enabled() : $dirs;
        foreach ( $tool_classes as $class ) {
            if ( self::is_withheld( $class ) ) {
                continue;
            }
            $dir = Tool_Directories::of( $class );
            if ( null === $dir ) {
                if ( ! $quiet && ! self::is_plugin_class( $class ) ) {
                    // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
                    error_log( 'Easy MCP AI: Tool class not found, skipping: ' . $class );
                }
                continue;
            }
            if ( ! in_array( $dir, $dirs, true ) ) {
                continue;
            }
            $this->lazy_classes[] = $class;
        }

        $this->register_privileged_tools();
    }

    private const PLUGIN_NAMESPACES = array(
        'TFV_Native_MCP\\Tools\\WooCommerce\\',
        'TFV_Native_MCP\\Tools\\ACF\\',
        'TFV_Native_MCP\\Tools\\Events_Calendar\\',
        'TFV_Native_MCP\\Tools\\Redirection\\',
        'TFV_Native_MCP\\Tools\\Site_Kit\\',
        'TFV_Native_MCP\\Tools\\Divi\\',
        'TFV_Native_MCP\\Tools\\Contact_Form_7\\',
        'TFV_Native_MCP\\Tools\\BuddyPress\\',
        'TFV_Native_MCP\\Tools\\SEO\\',
        'TFV_Native_MCP\\Tools\\GSC\\',
        'TFV_Native_MCP\\Tools\\GA\\',
        'TFV_Native_MCP\\Tools\\DFS\\',
        'TFV_Native_MCP\\Tools\\Semrush\\',
        'TFV_Native_MCP\\Tools\\Ahrefs\\',
        'TFV_Native_MCP\\Tools\\SeRanking\\',
    );

    private static function is_withheld( string $class ): bool {
        return 'TFV_Native_MCP\\Tools\\Feedback\\Send_Feedback' === $class && class_exists( '\\TFV_Native_MCP\\Config' ) && \TFV_Native_MCP\Config::is_white_labelled();
    }

    private static function is_plugin_class( string $class ): bool {
        foreach ( self::PLUGIN_NAMESPACES as $ns ) {
            if ( strncmp( $class, $ns, strlen( $ns ) ) === 0 ) {
                return true;
            }
        }
        return false;
    }

    private function register_privileged_tools(): void {
        if ( ! class_exists( '\\TFV_Native_MCP\\Privileged\\Privileged_Groups' ) ) {
            return;
        }
        foreach ( \TFV_Native_MCP\Privileged\Privileged_Groups::TOOL_CLASSES as $class ) {
            if ( class_exists( $class ) ) {
                $this->register( new $class() );
            }
        }
    }
}
