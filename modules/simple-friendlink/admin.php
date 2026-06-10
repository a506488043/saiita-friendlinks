<?php
/**
 * Simple FriendLink Admin Page - WordPress Built-in Links Version
 * 简洁友情链接管理页面 - WordPress内置链接版本
 */

// 防止直接访问
if (!defined('ABSPATH')) {
    exit;
}

class Simple_FriendLink_Admin {

    /**
     * 单例实例
     */
    private static $instance = null;

    /**
     * 获取单例实例
     */
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * 构造函数
     */
    private function __construct() {
        add_action('admin_init', array($this, 'handle_admin_actions'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_scripts'));
    }

    /**
     * 加载管理页面脚本和样式
     */
    public function enqueue_scripts($hook) {
        // 只在友情链接管理页面加载
        if (strpos($hook, 'saiita-friendlinks') === false) {
            return;
        }

        // 加载管理页面样式
        wp_enqueue_style(
            'simple-friendlink-admin',
            SAIITA_FRIENDLINKS_PLUGIN_URL . 'modules/simple-friendlink/assets/admin.css',
            array(),
            SAIITA_FRIENDLINKS_VERSION
        );

        // 加载管理页面脚本
        wp_enqueue_script(
            'simple-friendlink-admin',
            SAIITA_FRIENDLINKS_PLUGIN_URL . 'modules/simple-friendlink/assets/admin.js',
            array('jquery'),
            SAIITA_FRIENDLINKS_VERSION,
            true
        );
    }

    /**
     * 友情链接管理页面 - 仅显示待审核申请
     */
    public function unified_admin_page() {
        // 显示消息
        if (isset($_GET['message'])) {
            $this->show_admin_message();
        }
        ?>
        <div class="wrap">
            <h1><?php esc_html_e('简洁友情链接', 'saiita-friendlinks'); ?></h1>

            <div class="act-card">
                <p class="description">
                    <?php esc_html_e('已发布的友情链接请使用WordPress内置的"链接"管理功能。此页面仅显示用户提交的待审核申请。', 'saiita-friendlinks'); ?>
                    <a href="<?php echo esc_url( admin_url('link-manager.php') ); ?>" class="act-btn" style="margin-left: 10px;">
                        <?php esc_html_e('管理已发布链接', 'saiita-friendlinks'); ?>
                    </a>
                </p>
            </div>

            <div class="act-card">
                <?php $this->render_pending_links_tab(); ?>
            </div>
        </div>
        <?php
    }

    /**
     * 渲染待审核链接标签页
     */
    private function render_pending_links_tab() {
        global $wpdb;

        $pending_links = $wpdb->get_results(
            "SELECT * FROM {$wpdb->links} WHERE link_visible = 'N' ORDER BY link_updated DESC"
        );

        $total_pending = count( $pending_links );
        ?>
        <div class="tab-content">
            <h2><?php esc_html_e('待审核申请', 'saiita-friendlinks'); ?>
                <span style="font-size: 12px; color: #666; margin-left: 10px;">
                    (<?php echo sprintf(
                        /* translators: %d: count */
                        esc_html__('共 %d 条记录', 'saiita-friendlinks'),
                        $total_pending
                    ); ?>)
                </span>
            </h2>

            <!-- 统计信息 -->
            <div class="act-card" style="margin-top: 15px; display: inline-block;">
                <h3><?php esc_html_e('待审核申请', 'saiita-friendlinks'); ?></h3>
                <span style="font-size: 24px; font-weight: bold; color: #d63638;"><?php echo esc_html($total_pending); ?></span>
                <span style="color: #666; margin-left: 5px;"><?php esc_html_e('个友情链接申请等待审核', 'saiita-friendlinks'); ?></span>
            </div>

            <?php if (!empty($pending_links)): ?>
                <form method="post" id="bulk-actions-form">
                    <?php wp_nonce_field('saiita_ai_content_toolkit_friendlinks'); ?>
                    <input type="hidden" name="page" value="saiita-friendlinks">
                    <input type="hidden" name="action" value="bulk_approve">

                    <div class="tablenav top">
                        <div class="alignleft actions bulkactions">
                            <label for="cb-select-all-1" class="select-all-label">
                                <input type="checkbox" id="cb-select-all-1">
                                <?php esc_html_e('全选', 'saiita-friendlinks'); ?>
                            </label>
                            <button type="submit" class="act-btn">
                                <?php esc_html_e('批准选中', 'saiita-friendlinks'); ?>
                            </button>
                            <button type="button" class="act-btn act-btn-delete" onclick="document.getElementById('bulk-actions-form').action.value='delete_link'; document.getElementById('bulk-actions-form').submit();">
                                <?php esc_html_e('删除选中', 'saiita-friendlinks'); ?>
                            </button>
                        </div>
                    </div>

                    <table class="act-table wp-list-table widefat fixed striped">
                        <thead>
                            <tr>
                                <th class="manage-column column-cb check-column"></th>
                                <th width="20%"><?php esc_html_e('网站名称', 'saiita-friendlinks'); ?></th>
                                <th width="30%"><?php esc_html_e('网站地址', 'saiita-friendlinks'); ?></th>
                                <th width="20%"><?php esc_html_e('描述', 'saiita-friendlinks'); ?></th>
                                <th width="15%"><?php esc_html_e('申请时间', 'saiita-friendlinks'); ?></th>
                                <th width="15%"><?php esc_html_e('操作', 'saiita-friendlinks'); ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($pending_links as $link): ?>
                                <tr>
                                    <th class="check-column">
                                        <input type="checkbox" name="link_ids[]" value="<?php echo esc_attr($link->link_id); ?>">
                                    </th>
                                    <td>
                                        <strong>
                                            <a href="<?php echo esc_url($link->link_url); ?>" target="_blank" rel="noopener noreferrer">
                                                <?php echo esc_html($link->link_name); ?>
                                            </a>
                                        </strong>
                                        <?php if (!empty($link->link_description)): ?>
                                            <br><small><?php echo esc_html($link->link_description); ?></small>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo esc_html(wp_parse_url($link->link_url, PHP_URL_HOST)); ?></td>
                                    <td><?php echo esc_html($link->link_description ?: '-'); ?></td>
                                    <td><?php echo gmdate('Y-m-d H:i', strtotime($link->link_updated)); ?></td>
                                    <td>
                                        <form method="post" style="display: inline;">
                                            <?php wp_nonce_field('saiita_ai_content_toolkit_friendlinks'); ?>
                                            <input type="hidden" name="page" value="saiita-friendlinks">
                                            <input type="hidden" name="action" value="approve_link">
                                            <input type="hidden" name="link_id" value="<?php echo esc_attr($link->link_id); ?>">
                                            <button type="submit" class="act-btn act-btn-sm act-btn-primary">
                                                <?php esc_html_e('批准', 'saiita-friendlinks'); ?>
                                            </button>
                                        </form>
                                        <form method="post" style="display: inline;">
                                            <?php wp_nonce_field('saiita_ai_content_toolkit_friendlinks'); ?>
                                            <input type="hidden" name="page" value="saiita-friendlinks">
                                            <input type="hidden" name="action" value="delete_link">
                                            <input type="hidden" name="link_id" value="<?php echo esc_attr($link->link_id); ?>">
                                            <button type="submit" class="act-btn act-btn-sm act-btn-delete" onclick="return confirm('<?php esc_html_e('确定要删除这个申请吗？', 'saiita-friendlinks'); ?>');">
                                                <?php esc_html_e('删除', 'saiita-friendlinks'); ?>
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </form>
            <?php else: ?>
                <div class="notice notice-warning">
                    <p><?php esc_html_e('暂无待审核的友情链接申请', 'saiita-friendlinks'); ?></p>
                </div>
            <?php endif; ?>
        </div>
        <?php
    }

    
    /**
     * 处理管理操作 - 仅处理待审核链接操作
     */
    public function handle_admin_actions() {
        if (isset($_POST['action']) && !empty($_POST['action']) &&
            in_array(sanitize_text_field(wp_unslash($_POST['action'])), array('approve_link', 'bulk_approve', 'delete_link')) &&
            isset($_POST['page']) && $_POST['page'] === 'saiita-friendlinks') {

            if (!current_user_can('manage_options')) {
                wp_die(esc_html__('权限不足', 'saiita-friendlinks'));
            }

            $action = sanitize_text_field($_POST['action']);

            switch ($action) {
                case 'approve_link':
                    $this->approve_single_link();
                    break;
                case 'bulk_approve':
                    $this->bulk_approve_links();
                    break;
                case 'delete_link':
                    // 如果有link_ids数组，说明是批量删除
                    if (isset($_POST['link_ids']) && is_array($_POST['link_ids'])) {
                        $this->delete_selected_links();
                    } else {
                        $this->delete_single_link();
                    }
                    break;
            }
        }
    }

    /**
     * 批准单个链接
     */
    private function approve_single_link() {
        $link_id = isset( $_POST['link_id'] ) ? intval( $_POST['link_id'] ) : 0;

        if ( $link_id > 0 ) {
            global $wpdb;
            $wpdb->update(
                $wpdb->links,
                array( 'link_visible' => 'Y' ),
                array( 'link_id' => $link_id ),
                array( '%s' ),
                array( '%d' )
            );
        }

        wp_safe_redirect( admin_url( 'admin.php?page=saiita-friendlinks&message=approved' ) );
        exit;
    }

    /**
     * 删除单个链接
     */
    private function delete_single_link() {
        $link_id = isset( $_POST['link_id'] ) ? intval( $_POST['link_id'] ) : 0;

        if ( $link_id > 0 ) {
            global $wpdb;
            $wpdb->delete( $wpdb->links, array( 'link_id' => $link_id ), array( '%d' ) );
        }

        wp_safe_redirect( admin_url( 'admin.php?page=saiita-friendlinks&message=deleted' ) );
        exit;
    }

    /**
     * 批量批准链接
     */
    private function bulk_approve_links() {
        if ( isset( $_POST['link_ids'] ) && is_array( $_POST['link_ids'] ) ) {
            global $wpdb;
            $ids = array_map( 'absint', $_POST['link_ids'] );

            foreach ( $ids as $link_id ) {
                if ( $link_id > 0 ) {
                    $wpdb->update(
                        $wpdb->links,
                        array( 'link_visible' => 'Y' ),
                        array( 'link_id' => $link_id ),
                        array( '%s' ),
                        array( '%d' )
                    );
                }
            }
        }

        wp_safe_redirect( admin_url( 'admin.php?page=saiita-friendlinks&message=approved' ) );
        exit;
    }

    /**
     * 批量删除选中链接
     */
    private function delete_selected_links() {
        if ( isset( $_POST['link_ids'] ) && is_array( $_POST['link_ids'] ) ) {
            global $wpdb;
            $ids = array_map( 'absint', $_POST['link_ids'] );

            foreach ( $ids as $link_id ) {
                if ( $link_id > 0 ) {
                    $wpdb->delete( $wpdb->links, array( 'link_id' => $link_id ), array( '%d' ) );
                }
            }
        }

        wp_safe_redirect( admin_url( 'admin.php?page=saiita-friendlinks&message=deleted' ) );
        exit;
    }

    /**
     * 显示管理消息
     */
    private function show_admin_message() {
        $message = sanitize_text_field($_GET['message']);

        switch ($message) {
            case 'approved':
                echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__('链接已批准', 'saiita-friendlinks') . '</p></div>';
                break;
            case 'deleted':
                echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__('链接已删除', 'saiita-friendlinks') . '</p></div>';
                break;
            case 'error':
                echo '<div class="notice notice-error is-dismissible"><p>' . esc_html__('操作失败', 'saiita-friendlinks') . '</p></div>';
                break;
        }
    }
}