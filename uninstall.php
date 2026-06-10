<?php
/**
 * Saiita FriendLinks - Uninstall
 * 卸载时清理插件数据
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
    exit;
}

global $wpdb;

// 删除选项
delete_option( 'saiita_simple_friendlink_settings' );

$wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE '_transient_friendlink_%'" );
$wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE '_transient_timeout_friendlink_%'" );

wp_clear_scheduled_hook( 'saiita_friendlink_update_cache' );
