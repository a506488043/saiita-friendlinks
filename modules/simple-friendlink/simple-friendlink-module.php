<?php
/**
 * Simple FriendLink Module for WordPress Toolkit
 * 简洁友情链接模块
 *
 * @since 1.0.5
 */

// 防止直接访问
if (!defined('ABSPATH')) {
    exit;
}

class Simple_FriendLink_Module {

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
        // 模块将在主类中初始化
    }

    /**
     * 初始化模块
     */
    public function init() {
        // 注册页面模板
        add_filter('theme_page_templates', array($this, 'add_page_template'));
        add_filter('template_include', array($this, 'load_page_template'));

        // 前端资源加载 - 仅在友情链接页面加载
        add_action('wp_enqueue_scripts', array($this, 'enqueue_scripts'));

        // AJAX处理
        add_action('wp_ajax_simple_friendlink_add', array($this, 'ajax_add_link'));
        add_action('wp_ajax_simple_friendlink_get_rss', array($this, 'ajax_get_rss'));

        // 定时任务
        add_action('wp', array($this, 'setup_cron_jobs'));
        add_action('saiita_friendlink_update_cache', array($this, 'update_all_links_cache'));

        // 管理员手动刷新缓存
        add_action('wp_ajax_friendlink_refresh_cache', array($this, 'ajax_refresh_cache'));

        // 添加自定义定时间隔
        add_filter('cron_schedules', array($this, 'add_custom_cron_intervals'));
    }

    /**
     * 添加页面模板
     */
    public function add_page_template($templates) {
        $templates['simple-friendlink.php'] = __('友情链接页面', 'saiita-friendlinks');
        return $templates;
    }

    /**
     * 加载页面模板
     */
    public function load_page_template($template) {
        global $post;
        if ( $post && get_post_meta( $post->ID, '_wp_page_template', true ) === 'simple-friendlink.php' ) {
            $custom_template = SAIITA_FRIENDLINKS_PLUGIN_PATH . 'modules/simple-friendlink/templates/page-simple-friendlink.php';
            if ( file_exists( $custom_template ) ) {
                return $custom_template;
            }
            error_log( 'Saiita FriendLinks: template file not found at ' . $custom_template );
        }
        return $template;
    }

    /**
     * 检测是否为友情链接页面
     */
    private function is_friendlink_page() {
        global $post;
        if (!$post) {
            return false;
        }
        return get_post_meta($post->ID, '_wp_page_template', true) === 'simple-friendlink.php';
    }

    /**
     * 前端资源加载 - 仅在友情链接页面加载
     */
    public function enqueue_scripts() {
        // 只在友情链接页面加载资源
        if (!$this->is_friendlink_page()) {
            return;
        }

        wp_enqueue_style(
            'simple-friendlink-style',
            SAIITA_FRIENDLINKS_PLUGIN_URL . 'modules/simple-friendlink/assets/css/simple-friendlink.css',
            array(),
            SAIITA_FRIENDLINKS_VERSION
        );

        wp_enqueue_style(
            'simple-friendlink-page',
            SAIITA_FRIENDLINKS_PLUGIN_URL . 'modules/simple-friendlink/assets/page-styles.css',
            array(),
            SAIITA_FRIENDLINKS_VERSION
        );

        wp_enqueue_script(
            'simple-friendlink-script',
            SAIITA_FRIENDLINKS_PLUGIN_URL . 'modules/simple-friendlink/assets/js/simple-friendlink.js',
            array('jquery'),
            SAIITA_FRIENDLINKS_VERSION,
            true
        );
    }

    /**
     * 处理表单提交 - 用于页面表单提交
     */
    public function handle_form_submission() {
        if ( ! isset( $_POST['saiita_friendlink_nonce'] )
            || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['saiita_friendlink_nonce'] ) ), 'saiita_simple_friendlink_submit' ) ) {
            wp_die( esc_html__( '安全验证失败', 'saiita-friendlinks' ) );
        }

        $settings      = $this->get_settings();
        $require_login = $settings['require_login'] ?? true;

        if ( $require_login && ! is_user_logged_in() ) {
            wp_die( esc_html__( '请登录后提交友情链接', 'saiita-friendlinks' ) );
        }

        $name        = isset( $_POST['friendlink_name'] ) ? sanitize_text_field( wp_unslash( $_POST['friendlink_name'] ) ) : '';
        $url         = isset( $_POST['friendlink_url'] ) ? esc_url_raw( wp_unslash( $_POST['friendlink_url'] ) ) : '';
        $description = isset( $_POST['friendlink_description'] ) ? sanitize_textarea_field( wp_unslash( $_POST['friendlink_description'] ) ) : '';
        $email       = isset( $_POST['friendlink_email'] ) ? sanitize_email( wp_unslash( $_POST['friendlink_email'] ) ) : '';

        if ( empty( $name ) || empty( $url ) ) {
            wp_die( esc_html__( '网站名称和地址为必填项', 'saiita-friendlinks' ) );
        }

        if ( ! filter_var( $url, FILTER_VALIDATE_URL ) ) {
            wp_die( esc_html__( '请输入有效的网站地址', 'saiita-friendlinks' ) );
        }

        global $wpdb;
        $wp_links_table = $wpdb->links;

        $existing_link = $wpdb->get_var( $wpdb->prepare(
            "SELECT link_id FROM $wp_links_table WHERE link_url = %s LIMIT 1",
            $url
        ) );

        if ( $existing_link ) {
            wp_die( esc_html__( '该网站已存在于友情链接中', 'saiita-friendlinks' ) );
        }

        $admin_approval = isset( $settings['admin_approval'] ) ? $settings['admin_approval'] : false;

        $result = $wpdb->insert( $wp_links_table, array(
            'link_name'        => $name,
            'link_url'         => $url,
            'link_description' => $description,
            'link_notes'       => $email,
            'link_rating'      => 0,
            'link_visible'     => $admin_approval ? 'N' : 'Y',
            'link_owner'       => get_current_user_id(),
            'link_target'      => '_blank',
            'link_image'       => '',
            'link_rss'         => '',
            'link_updated'     => current_time( 'mysql' ),
            'link_rel'         => '',
        ) );

        $link_id = false !== $result ? $wpdb->insert_id : false;

        if ( $link_id ) {
            $notice = $admin_approval
                ? __( '友情链接提交成功！等待管理员审核。', 'saiita-friendlinks' )
                : __( '友情链接添加成功！', 'saiita-friendlinks' );

            add_action( 'wp_footer', function() use ( $notice ) {
                wp_enqueue_script( 'saiita-fl-notice', '', array(), false, true );
                wp_add_inline_script( 'saiita-fl-notice', 'alert(' . wp_json_encode( $notice ) . ');' );
            } );
        } else {
            wp_die( esc_html__( '提交失败，请重试。', 'saiita-friendlinks' ) );
        }
    }

    /**
     * AJAX添加链接 - 直接保存到WordPress内置链接表
     */
    public function ajax_add_link() {
        if ( ! isset( $_POST['nonce'] )
            || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ) ), 'saiita_simple_friendlink_nonce' ) ) {
            wp_send_json_error( array( 'message' => esc_html__( '安全验证失败', 'saiita-friendlinks' ) ) );
        }

        $settings      = $this->get_settings();
        $require_login = $settings['require_login'] ?? true;

        if ( $require_login && ! is_user_logged_in() ) {
            wp_send_json_error( array( 'message' => esc_html__( '请登录后提交友情链接', 'saiita-friendlinks' ) ) );
        }

        $name        = isset( $_POST['link_name'] ) ? sanitize_text_field( wp_unslash( $_POST['link_name'] ) ) : '';
        $url         = isset( $_POST['link_url'] ) ? esc_url_raw( wp_unslash( $_POST['link_url'] ) ) : '';
        $description = isset( $_POST['link_description'] ) ? sanitize_textarea_field( wp_unslash( $_POST['link_description'] ) ) : '';
        $email       = isset( $_POST['link_email'] ) ? sanitize_email( wp_unslash( $_POST['link_email'] ) ) : '';

        if ( empty( $name ) || empty( $url ) ) {
            wp_send_json_error( array( 'message' => esc_html__( '网站名称和地址为必填项', 'saiita-friendlinks' ) ) );
        }

        if ( ! filter_var( $url, FILTER_VALIDATE_URL ) ) {
            wp_send_json_error( array( 'message' => esc_html__( '请输入有效的网站地址', 'saiita-friendlinks' ) ) );
        }

        global $wpdb;
        $wp_links_table = $wpdb->links;

        $existing_link = $wpdb->get_var( $wpdb->prepare(
            "SELECT link_id FROM $wp_links_table WHERE link_url = %s LIMIT 1",
            $url
        ) );

        if ( $existing_link ) {
            wp_send_json_error( array( 'message' => esc_html__( '该网站已存在于友情链接中', 'saiita-friendlinks' ) ) );
        }

        $admin_approval = isset( $settings['admin_approval'] ) ? $settings['admin_approval'] : false;

        $result = $wpdb->insert( $wp_links_table, array(
            'link_name'        => $name,
            'link_url'         => $url,
            'link_description' => $description,
            'link_notes'       => $email,
            'link_rating'      => 0,
            'link_visible'     => $admin_approval ? 'N' : 'Y',
            'link_owner'       => get_current_user_id(),
            'link_target'      => '_blank',
            'link_image'       => '',
            'link_rss'         => '',
            'link_updated'     => current_time( 'mysql' ),
            'link_rel'         => '',
        ) );

        $link_id = false !== $result ? $wpdb->insert_id : false;

        if ( $link_id ) {
            $message = $admin_approval
                ? __( '友情链接提交成功！等待管理员审核。', 'saiita-friendlinks' )
                : __( '友情链接添加成功！', 'saiita-friendlinks' );
            wp_send_json_success( array( 'message' => $message ) );
        } else {
            wp_send_json_error( array( 'message' => esc_html__( '提交失败，请重试。', 'saiita-friendlinks' ) ) );
        }
    }

    /**
     * AJAX获取RSS最新文章和网站信息
     */
    public function ajax_get_rss() {
        if ( ! isset( $_POST['nonce'] )
            || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ) ), 'saiita_simple_friendlink_nonce' ) ) {
            wp_send_json_error( array( 'message' => esc_html__( '安全验证失败', 'saiita-friendlinks' ) ) );
        }

        $url = isset( $_POST['url'] ) ? esc_url_raw( wp_unslash( $_POST['url'] ) ) : '';
        if ( empty( $url ) ) {
            wp_send_json_error( array( 'message' => esc_html__( 'URL不能为空', 'saiita-friendlinks' ) ) );
        }

        $result = array(
            'latest_post' => $this->get_latest_post_from_rss( $url ),
            'site_info'   => $this->get_site_info( $url ),
        );

        if ( $result['latest_post'] || $result['site_info'] ) {
            wp_send_json_success( $result );
        } else {
            wp_send_json_error( array( 'message' => esc_html__( '无法获取信息', 'saiita-friendlinks' ) ) );
        }
    }

    /**
     * AJAX手动刷新缓存
     */
    public function ajax_refresh_cache() {
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => esc_html__( '权限不足', 'saiita-friendlinks' ) ) );
        }

        if ( ! isset( $_POST['nonce'] )
            || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ) ), 'saiita_friendlink_refresh_cache' ) ) {
            wp_send_json_error( array( 'message' => esc_html__( '安全验证失败', 'saiita-friendlinks' ) ) );
        }

        $this->clear_all_cache();

        $links         = $this->get_friendlinks();
        $updated_count = 0;
        $success_count = 0;

        foreach ( $links as $link ) {
            $updated_count++;

            $rss_result = $this->get_latest_post_from_rss( $link->url );
            if ( $rss_result ) $success_count++;

            $site_result = $this->get_site_info( $link->url );
            if ( $site_result ) $success_count++;

            $logo_result = $this->get_site_logo( $link->url );
            if ( $logo_result ) $success_count++;

            usleep( 200000 );
        }

        wp_send_json_success( array(
            'message'             => esc_html__( '缓存刷新完成', 'saiita-friendlinks' ),
            'total_links'         => $updated_count,
            'success_operations'  => $success_count,
        ) );
    }

    
    /**
     * 设置缓存（使用WordPress Transients API）
     */
    private function set_cache($key, $value, $expiration) {
        return set_transient($key, $value, $expiration);
    }

    
    public function get_latest_post_from_rss($url) {
        $cache_key = 'friendlink_rss_' . md5($url);

        // 使用WordPress Transients缓存
        $cached_result = get_transient($cache_key);
        if ($cached_result !== false) {
            return $cached_result;
        }

        // 构建RSS URL - 尝试常见的RSS路径
        $rss_urls = $this->guess_rss_urls($url);

        foreach ($rss_urls as $rss_url) {
            $latest_post = $this->fetch_rss_feed($rss_url);
            if ($latest_post) {
                // 缓存结果3小时
                $this->set_cache($cache_key, $latest_post, 3 * HOUR_IN_SECONDS);
                return $latest_post;
            }
        }

        return null;
    }

    /**
     * 获取网站信息 - 优化缓存版本
     */
    public function get_site_info($url) {
        $cache_key = 'friendlink_site_info_' . md5($url);

        // 使用WordPress Transients缓存
        $cached_result = get_transient($cache_key);
        if ($cached_result !== false) {
            return $cached_result;
        }

        $parsed_url = wp_parse_url($url);
        $base_url = $parsed_url['scheme'] . '://' . $parsed_url['host'];

        // 使用WordPress的WP_Http类进行请求
        $response = wp_remote_get($base_url, array(
            'timeout' => 8,
            'user-agent' => 'Mozilla/5.0 (compatible; FriendLink-Bot/1.0)',
            'sslverify' => false,
            'headers' => array(
                'Accept' => 'text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8',
            )
        ));

        if (is_wp_error($response) || wp_remote_retrieve_response_code($response) !== 200) {
            return null;
        }

        $html = wp_remote_retrieve_body($response);
        if (empty($html)) {
            return null;
        }

        $site_info = array(
            'title' => $this->extract_page_title($html, $base_url),
            'description' => $this->extract_meta_description($html, $base_url)
        );

        // 缓存结果3天
        $this->set_cache($cache_key, $site_info, 3 * DAY_IN_SECONDS);

        return $site_info;
    }

    /**
     * 获取友情链接列表 - 从 WordPress 内置 wp_links 表读取
     */
    public function get_friendlinks() {
        global $wpdb;
        $links  = array();
        $merged = $wpdb->get_results(
            "SELECT * FROM {$wpdb->links} WHERE link_visible = 'Y' ORDER BY link_updated DESC, link_id DESC"
        );

        if ( $merged ) {
            foreach ( $merged as $link ) {
                $links[] = (object) array(
                    'id'                => (int) $link->link_id,
                    'name'              => $link->link_name,
                    'url'               => $link->link_url,
                    'description'       => $link->link_description,
                    'icon_url'          => $link->link_image ?? '',
                    'favicon_url'       => '',
                    'email'             => $link->link_notes ?? '',
                    'latest_post_title' => '',
                    'latest_post_url'   => '',
                    'latest_post_date'  => null,
                    'sort_order'        => (int) ( $link->link_rating ?? 0 ),
                    'status'            => 'active',
                    'created_at'        => $link->link_updated,
                    'updated_at'        => $link->link_updated,
                    'source'            => 'wp_links',
                );
            }
        }

        return $links;
    }

    /**
     * 添加自定义定时间隔
     */
    public function add_custom_cron_intervals($schedules) {
        $schedules['friendlink_three_hourly'] = array(
            'interval' => 3 * HOUR_IN_SECONDS,
            'display'  => __( '每3小时一次', 'saiita-friendlinks' ),
        );
        return $schedules;
    }

    /**
     * 设置定时任务
     */
    public function setup_cron_jobs() {
        wp_clear_scheduled_hook( 'saiita_friendlink_update_cache' );

        if ( ! wp_next_scheduled( 'saiita_friendlink_update_cache' ) ) {
            wp_schedule_event( time(), 'friendlink_three_hourly', 'saiita_friendlink_update_cache' );
        }
    }

    /**
     * 更新所有友情链接的缓存
     */
    public function update_all_links_cache() {
        $links = $this->get_friendlinks();

        foreach ($links as $link) {
            // 更新RSS缓存
            $this->get_latest_post_from_rss($link->url);

            // 更新网站信息缓存
            $this->get_site_info($link->url);

            // 更新Logo缓存
            $this->get_site_logo($link->url);

            usleep(500000);
        }
    }

    /**
     * 插件激活时初始化
     */
    public function activate() {
        if ( ! term_exists( '默认分类', 'link_category' ) ) {
            wp_insert_term( '默认分类', 'link_category' );
        }

        // 激活时立即设置定时任务
        $this->setup_cron_jobs();

        // 立即执行一次缓存更新
        wp_schedule_single_event(time() + 60, 'saiita_friendlink_update_cache');
    }

    /**
     * 插件停用时清理
     */
    public function deactivate() {
        // 清理定时任务
        wp_clear_scheduled_hook('saiita_friendlink_update_cache');

        // 清理所有友情链接相关的缓存
        $this->clear_all_cache();
    }

    /**
     * 清理所有缓存
     */
    private function clear_all_cache() {
        global $wpdb;

        // 获取所有友情链接
        $links = $this->get_friendlinks();

        foreach ($links as $link) {
            // 清理RSS缓存
            $rss_cache_key = 'friendlink_rss_' . md5($link->url);
            delete_transient($rss_cache_key);

            // 清理网站信息缓存
            $site_cache_key = 'friendlink_site_info_' . md5($link->url);
            delete_transient($site_cache_key);

            // 清理Logo缓存
            $logo_cache_key = 'friendlink_logo_' . md5($link->url);
            delete_transient($logo_cache_key);
        }
    }

    /**
     * 获取模块设置
     */
    public function get_settings() {
        return get_option('saiita_simple_friendlink_settings', array(
            'allow_user_submit' => true,
            'require_login' => true,
            'admin_approval' => false,
            'max_links_per_page' => 30
        ));
    }

    /**
     * 保存模块设置
     */
    public function save_settings($settings) {
        return update_option('saiita_simple_friendlink_settings', $settings);
    }

    /**
     * 猜测RSS URL路径
     */
    private function guess_rss_urls($url) {
        $parsed_url = wp_parse_url($url);
        $base_url = $parsed_url['scheme'] . '://' . $parsed_url['host'];

        return array(
            $base_url . '/feed/',
            $base_url . '/feed/rss/',
            $base_url . '/feed/xml/',
            $base_url . '/rss/',
            $base_url . '/rss.xml',
            $base_url . '/atom.xml',
            $base_url . '/feed/atom/',
            $base_url . '/wp-rss.php',
            $base_url . '/wp-atom.php',
            $base_url . '/index.php/feed/',
            $base_url . '/index.php/rss/'
        );
    }

    /**
     * 获取RSS最新文章
     */
    private function fetch_rss_feed($rss_url) {
        $response = wp_remote_get($rss_url, array(
            'timeout' => 8,
            'sslverify' => false,
            'user-agent' => 'Mozilla/5.0 (compatible; FriendLink-Bot/1.0)',
            'headers' => array(
                'Accept' => 'application/rss+xml, application/xml, text/xml'
            )
        ));

        if (is_wp_error($response) || wp_remote_retrieve_response_code($response) !== 200) {
            return null;
        }

        $xml_string = wp_remote_retrieve_body($response);
        if (empty($xml_string)) {
            return null;
        }

        // 禁用libxml错误显示
        libxml_use_internal_errors(true);
        $xml = simplexml_load_string($xml_string);
        libxml_clear_errors();

        if (!$xml) {
            return null;
        }

        $latest_post = null;

        // 尝试解析RSS 2.0
        if (isset($xml->channel->item)) {
            $item = $xml->channel->item[0];
            $latest_post = array(
                'title' => (string) $item->title,
                'url' => (string) $item->link,
                'date' => isset($item->pubDate) ? strtotime((string) $item->pubDate) : time()
            );
        }
        // 尝试解析Atom
        elseif (isset($xml->entry)) {
            $entry = $xml->entry[0];
            $latest_post = array(
                'title' => (string) $entry->title,
                'url' => (string) $entry->link['href'],
                'date' => isset($entry->published) ? strtotime((string) $entry->published) : time()
            );
        }

        return $latest_post;
    }

    /**
     * 提取页面标题
     */
    private function extract_page_title($html, $base_url) {
        // 使用正则表达式提取title标签
        if (preg_match('/<title[^>]*>(.*?)<\/title>/is', $html, $matches)) {
            return trim(html_entity_decode(wp_strip_all_tags($matches[1]), ENT_QUOTES, 'UTF-8'));
        }

        // 如果没有找到title标签，尝试提取h1标签
        if (preg_match('/<h1[^>]*>(.*?)<\/h1>/is', $html, $matches)) {
            return trim(html_entity_decode(wp_strip_all_tags($matches[1]), ENT_QUOTES, 'UTF-8'));
        }

        // 如果都没找到，返回域名
        $parsed_url = wp_parse_url($base_url);
        return $parsed_url['host'];
    }

    /**
     * 提取meta描述
     */
    private function extract_meta_description($html, $base_url) {
        // 尝试提取meta description
        if (preg_match('/<meta[^>]*name=["\']description["\'][^>]*content=["\']([^"\']+)["\'][^>]*>/is', $html, $matches)) {
            return trim(html_entity_decode(wp_strip_all_tags($matches[1]), ENT_QUOTES, 'UTF-8'));
        }

        // 尝试提取property="og:description"
        if (preg_match('/<meta[^>]*property=["\']og:description["\'][^>]*content=["\']([^"\']+)["\'][^>]*>/is', $html, $matches)) {
            return trim(html_entity_decode(wp_strip_all_tags($matches[1]), ENT_QUOTES, 'UTF-8'));
        }

        // 如果都没有找到，尝试从第一段文字提取
        if (preg_match('/<p[^>]*>(.*?)<\/p>/is', $html, $matches)) {
            $text = trim(html_entity_decode(wp_strip_all_tags($matches[1]), ENT_QUOTES, 'UTF-8'));
            if (strlen($text) > 20) {
                return mb_substr($text, 0, 150, 'UTF-8') . (strlen($text) > 150 ? '...' : '');
            }
        }

        return '个人博客网站';
    }

    /**
     * 获取网站Logo
     */
    public function get_site_logo($url) {
        $cache_key = 'friendlink_logo_' . md5($url);

        // 使用WordPress Transients缓存
        $cached_logo = get_transient($cache_key);
        if ($cached_logo !== false) {
            return $cached_logo;
        }

        $parsed_url = wp_parse_url($url);
        $base_url = $parsed_url['scheme'] . '://' . $parsed_url['host'];

        // 尝试获取网站Logo的常见路径
        $logo_paths = array(
            '/favicon.ico',
            '/favicon.png',
            '/apple-touch-icon.png',
            '/apple-touch-icon-precomposed.png',
            '/logo.png',
            '/wp-content/uploads/logo.png',
            '/assets/logo.png',
            '/images/logo.png'
        );

        foreach ($logo_paths as $logo_path) {
            $logo_url = $base_url . $logo_path;

            // 检查Logo是否存在
            $response = wp_remote_head($logo_url, array(
                'timeout' => 3,
                'sslverify' => false
            ));

            if (!is_wp_error($response) && wp_remote_retrieve_response_code($response) === 200) {
                // 缓存Logo URL 7天
                $this->set_cache($cache_key, $logo_url, 7 * DAY_IN_SECONDS);
                return $logo_url;
            }
        }

        // 如果没有找到Logo，返回false
        $this->set_cache($cache_key, false, 7 * DAY_IN_SECONDS);
        return false;
    }

    /**
     * 管理页面
     */
    public function admin_page() {
        $license_manager = AI_Content_Toolkit_License_Manager::get_instance();
        if ( ! $license_manager->is_pro() ) {
            echo '<div class="wrap">';
            echo '<h1>' . esc_html__( '简洁友情链接', 'saiita-friendlinks' ) . ' <span class="ai-pro-badge">PRO</span></h1>';
            echo '<div class="notice notice-error" style="margin-top: 20px; padding: 20px;">';
            echo '<p><strong>' . esc_html__( '此功能为 PRO 版本专属功能', 'saiita-friendlinks' ) . '</strong></p>';
            echo '<p>' . esc_html__( '请升级到 PRO 版本解锁简洁友情链接功能。', 'saiita-friendlinks' ) . '</p>';
            echo '<p><a href="' . esc_url( admin_url( 'admin.php?page=saiita-ai-content-toolkit-license' ) ) . '" class="button button-primary">' . esc_html__( '升级 PRO 版本', 'saiita-friendlinks' ) . '</a></p>';
            echo '</div></div>';
            return;
        }

        $admin = Simple_FriendLink_Admin::get_instance();
        $admin->unified_admin_page();
    }

}
