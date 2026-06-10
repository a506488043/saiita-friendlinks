<?php
/**
 * License Manager Stub for standalone plugin
 * 独立插件的 License Manager 占位类 —— 始终返回 PRO 权限
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

if ( ! class_exists( 'AI_Content_Toolkit_License_Manager' ) ) {

    class AI_Content_Toolkit_License_Manager {

        private static $instance = null;

        public static function get_instance() {
            if ( null === self::$instance ) {
                self::$instance = new self();
            }
            return self::$instance;
        }

        private function __construct() {}

        /**
         * 独立插件始终拥有完整功能
         */
        public function is_pro() {
            return true;
        }
    }
}
