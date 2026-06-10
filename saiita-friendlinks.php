<?php
/**
 * Plugin Name: Saiita FriendLinks
 * Plugin URI: https://www.saiita.com.cn
 * Description: 简洁友情链接插件 —— 支持友链申请、RSS 自动获取最新文章、网站 Logo 缓存、定时更新。从 AI Content Toolkit 提取的独立版本。
 * Version: 1.0.1
 * Author: chenghoufeng
 * Author URI: https://www.saiita.com.cn
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: saiita-friendlinks
 * Domain Path: /languages
 * Requires at least: 5.0
 * Requires PHP: 7.4
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// ──────────────────────────────────────────────
// 常量定义
// ──────────────────────────────────────────────
define( 'SAIITA_FRIENDLINKS_VERSION', '1.0.1' );
define( 'SAIITA_FRIENDLINKS_PLUGIN_PATH', plugin_dir_path( __FILE__ ) );
define( 'SAIITA_FRIENDLINKS_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

require_once SAIITA_FRIENDLINKS_PLUGIN_PATH . 'includes/class-license-manager.php';

// ──────────────────────────────────────────────
// 加载模块
// ──────────────────────────────────────────────
require_once SAIITA_FRIENDLINKS_PLUGIN_PATH . 'modules/simple-friendlink/simple-friendlink-module.php';
require_once SAIITA_FRIENDLINKS_PLUGIN_PATH . 'modules/simple-friendlink/admin.php';

/**
 * 主插件类
 */
final class Saiita_FriendLinks {

    /**
     * 单例实例
     */
    private static $instance = null;

    /**
     * 模块实例
     */
    private $friendlink_module = null;
    private $friendlink_admin  = null;

    /**
     * 获取单例
     */
    public static function get_instance() {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * 构造函数
     */
    private function __construct() {
        $this->load_module();
        $this->init_hooks();
    }

    /**
     * 加载模块
     */
    private function load_module() {
        $this->friendlink_module = Simple_FriendLink_Module::get_instance();
        $this->friendlink_admin  = Simple_FriendLink_Admin::get_instance();
    }

    /**
     * 初始化钩子
     */
    private function init_hooks() {
        // 激活 / 停用
        register_activation_hook( SAIITA_FRIENDLINKS_PLUGIN_PATH . 'saiita-friendlinks.php', array( $this, 'activate' ) );
        register_deactivation_hook( SAIITA_FRIENDLINKS_PLUGIN_PATH . 'saiita-friendlinks.php', array( $this, 'deactivate' ) );

        // 初始化
        add_action( 'plugins_loaded', array( $this, 'init' ) );

        // 管理菜单
        add_action( 'admin_menu', array( $this, 'register_admin_menu' ) );
    }

    /**
     * 激活插件
     */
    public function activate() {
        if ( $this->friendlink_module ) {
            $this->friendlink_module->activate();
        }
    }

    /**
     * 停用插件
     */
    public function deactivate() {
        if ( $this->friendlink_module ) {
            $this->friendlink_module->deactivate();
        }
    }

    /**
     * 初始化
     */
    public function init() {
        if ( $this->friendlink_module ) {
            $this->friendlink_module->init();
        }
    }

    /**
     * 注册管理菜单
     */
    public function register_admin_menu() {
        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }

        // 主菜单
        add_menu_page(
            __( '友情链接', 'saiita-friendlinks' ),
            __( '友情链接', 'saiita-friendlinks' ),
            'manage_options',
            'saiita-friendlinks',
            array( $this, 'admin_page' ),
            'dashicons-admin-links',
            80
        );

        // 友情链接管理子菜单
        add_submenu_page(
            'saiita-friendlinks',
            __( '链接管理', 'saiita-friendlinks' ),
            __( '链接管理', 'saiita-friendlinks' ),
            'manage_options',
            'saiita-friendlinks',
            array( $this, 'admin_page' )
        );

        // 设置子菜单
        add_submenu_page(
            'saiita-friendlinks',
            __( '友情链接设置', 'saiita-friendlinks' ),
            __( '设置', 'saiita-friendlinks' ),
            'manage_options',
            'saiita-friendlinks-settings',
            array( $this, 'settings_page' )
        );
    }

    /**
     * 管理页面
     */
    public function admin_page() {
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( __( '权限不足', 'saiita-friendlinks' ) );
        }

        if ( $this->friendlink_module ) {
            $this->friendlink_module->admin_page();
        }
    }

    /**
     * 设置页面
     */
    public function settings_page() {
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( __( '权限不足', 'saiita-friendlinks' ) );
        }

        // 保存设置
        if ( isset( $_POST['save_settings'] ) ) {
            check_admin_referer( 'saiita_friendlinks_settings' );

            $settings = array(
                'allow_user_submit' => isset( $_POST['allow_user_submit'] ),
                'require_login'     => isset( $_POST['require_login'] ),
                'admin_approval'    => isset( $_POST['admin_approval'] ),
                'max_links_per_page' => intval( $_POST['max_links_per_page'] ),
            );

            if ( $this->friendlink_module ) {
                $this->friendlink_module->save_settings( $settings );
                echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( '设置保存成功！', 'saiita-friendlinks' ) . '</p></div>';
            }
        }

        // 获取当前设置
        $settings = $this->friendlink_module
            ? $this->friendlink_module->get_settings()
            : array(
                'allow_user_submit' => true,
                'require_login'     => true,
                'admin_approval'    => false,
                'max_links_per_page' => 30,
            );
        ?>
        <div class="wrap">
            <h1><?php esc_html_e( '简洁友情链接设置', 'saiita-friendlinks' ); ?></h1>

            <div class="act-settings-section">
                <h2>🔗 <?php esc_html_e( '基本设置', 'saiita-friendlinks' ); ?></h2>
                <form method="post" action="">
                    <?php wp_nonce_field( 'saiita_friendlinks_settings' ); ?>

                    <table class="form-table">
                        <tr>
                            <th scope="row"><?php esc_html_e( '用户提交', 'saiita-friendlinks' ); ?></th>
                            <td>
                                <label>
                                    <input type="checkbox" name="allow_user_submit" value="1" <?php checked( $settings['allow_user_submit'] ); ?>>
                                    <?php esc_html_e( '允许用户提交友情链接', 'saiita-friendlinks' ); ?>
                                </label>
                            </td>
                        </tr>

                        <tr>
                            <th scope="row"><?php esc_html_e( '需要登录', 'saiita-friendlinks' ); ?></th>
                            <td>
                                <label>
                                    <input type="checkbox" name="require_login" value="1" <?php checked( $settings['require_login'] ); ?>>
                                    <?php esc_html_e( '用户必须登录才能提交', 'saiita-friendlinks' ); ?>
                                </label>
                            </td>
                        </tr>

                        <tr>
                            <th scope="row"><?php esc_html_e( '管理员审核', 'saiita-friendlinks' ); ?></th>
                            <td>
                                <label>
                                    <input type="checkbox" name="admin_approval" value="1" <?php checked( $settings['admin_approval'] ); ?>>
                                    <?php esc_html_e( '用户提交的链接需要管理员审核', 'saiita-friendlinks' ); ?>
                                </label>
                            </td>
                        </tr>

                        <tr>
                            <th scope="row"><?php esc_html_e( '每页显示数量', 'saiita-friendlinks' ); ?></th>
                            <td>
                                <input type="number" name="max_links_per_page" value="<?php echo esc_attr( $settings['max_links_per_page'] ); ?>" min="1" max="100" class="small-text">
                            </td>
                        </tr>
                    </table>

                    <?php submit_button( __( '保存设置', 'saiita-friendlinks' ), 'primary', 'save_settings' ); ?>
                </form>
            </div>
        </div>
        <?php
    }
}

// ──────────────────────────────────────────────
// 启动插件
// ──────────────────────────────────────────────
Saiita_FriendLinks::get_instance();
