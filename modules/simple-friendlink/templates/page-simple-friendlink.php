<?php
/**
 * Template Name: 简单友情链接页面
 *
 * @package Saiita FriendLinks
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

?>
<style>
.friendlink-apply-row{display:flex;gap:24px;align-items:stretch}
.friendlink-apply-row>.friendlink-form-wrap{flex:1;min-width:0;padding:28px 24px;background:rgba(255,255,255,0.65);backdrop-filter:blur(12px);-webkit-backdrop-filter:blur(12px);border-radius:12px;border:1px solid rgba(255,255,255,0.8);box-shadow:0 4px 24px rgba(0,0,0,0.06)}
.friendlink-apply-row>.my-site-info{flex:1;min-width:0;padding:28px 24px;background:rgba(255,255,255,0.65);backdrop-filter:blur(12px);-webkit-backdrop-filter:blur(12px);border-radius:12px;border:1px solid rgba(255,255,255,0.8);box-shadow:0 4px 24px rgba(0,0,0,0.06)}
.friendlink-apply-row h4,.friendlink-apply-row h3{margin:0 0 18px 0;color:#1a1a2e;font-size:18px;font-weight:700;text-align:center;letter-spacing:0.5px}
.friendlink-apply-row .site-details p{margin:0 0 14px 0;line-height:1.7;color:#444;font-size:15px}
.friendlink-apply-row .site-details p:last-child{margin-bottom:0}
.friendlink-apply-row .site-details strong{color:#1a1a2e;font-weight:700}
.friendlink-apply-row .site-details a{color:#0073aa;text-decoration:none;font-weight:500;word-break:break-all}
.friendlink-apply-row .site-details a:hover{text-decoration:underline}
@media(max-width:768px){.friendlink-apply-row{flex-direction:column;gap:20px}.friendlink-apply-row>.friendlink-form-wrap,.friendlink-apply-row>.my-site-info{padding:20px}}
</style>
<?php

echo '<!-- Saiita FriendLinks Template Loaded v' . esc_attr( SAIITA_FRIENDLINKS_VERSION ) . ' -->' . "\n";

$friendlink_module = null;
$links             = array();
$settings          = array(
    'allow_user_submit' => false,
    'require_login'     => true,
    'admin_approval'    => false,
    'max_links_per_page' => 30,
);

if ( class_exists( 'Simple_FriendLink_Module' ) ) {
    $friendlink_module = Simple_FriendLink_Module::get_instance();

    if ( isset( $_POST['submit_friendlink'] ) ) {
        $friendlink_module->handle_form_submission();
    }

    $links    = $friendlink_module->get_friendlinks();
    $settings = $friendlink_module->get_settings();
}

get_header();
?>

<div class="friends-plugin-container">

<?php while ( have_posts() ) : the_post(); ?>

    <?php if ( $friendlink_module ) : ?>

        <?php if ( ! empty( $links ) ) : ?>
            <div class="friends-grid">
                <?php foreach ( $links as $link ) : ?>
                    <div class="friend-card">
                        <div class="friend-card-header">
                            <a href="<?php echo esc_url( $link->url ); ?>" target="_blank" rel="noopener noreferrer" class="friend-icon-link">
                                <?php
                                $site_logo = null;
                                if ( ! empty( $link->icon_url ) ) {
                                    $site_logo = esc_url( $link->icon_url );
                                } else {
                                    $cache_key   = 'friendlink_logo_' . md5( $link->url );
                                    $cached_logo = get_transient( $cache_key );
                                    if ( false !== $cached_logo ) {
                                        $site_logo = esc_url( $cached_logo );
                                    }
                                }

                                $first_char = mb_substr( $link->name, 0, 1 );

                                $colors = array(
                                    'linear-gradient(45deg, #3b82f6, #2563eb)',
                                    'linear-gradient(45deg, #10b981, #059669)',
                                    'linear-gradient(45deg, #f59e0b, #d97706)',
                                    'linear-gradient(45deg, #ef4444, #dc2626)',
                                    'linear-gradient(45deg, #8b5cf6, #7c3aed)',
                                    'linear-gradient(45deg, #ec4899, #db2777)',
                                    'linear-gradient(45deg, #06b6d4, #0891b2)',
                                    'linear-gradient(45deg, #84cc16, #65a30d)',
                                );

                                $color_index    = ord( $first_char ) % count( $colors );
                                $gradient_color = $colors[ $color_index ];
                                $fallback_style = 'background: ' . $gradient_color . '; display: flex; align-items: center; justify-content: center; color: white; font-weight: bold; font-size: 20px; width: 60px; height: 60px; border-radius: 50%;';

                                if ( $site_logo ) :
                                    ?>
                                    <img src="<?php echo esc_url( $site_logo ); ?>" alt="<?php echo esc_attr( $link->name ); ?> Logo" class="friend-icon" onerror="this.style.display='none';this.nextElementSibling.style.display='flex';" />
                                    <div class="friend-icon" style="<?php echo esc_attr( $fallback_style ); ?> display: none;">
                                        <?php echo esc_html( $first_char ); ?>
                                    </div>
                                    <?php
                                else :
                                    ?>
                                    <div class="friend-icon" style="<?php echo esc_attr( $fallback_style ); ?>">
                                        <?php echo esc_html( $first_char ); ?>
                                    </div>
                                    <?php
                                endif;
                                ?>
                            </a>
                            <div class="friend-info">
                                <h3 class="friend-name">
                                    <a href="<?php echo esc_url( $link->url ); ?>" target="_blank" rel="noopener noreferrer">
                                        <?php echo esc_html( $link->name ); ?>
                                    </a>
                                </h3>
                                <p class="friend-description">
                                    <?php
                                    $description = ! empty( $link->description ) ? $link->description : '';
                                    if ( empty( $description ) ) {
                                        $cache_key   = 'friendlink_site_info_' . md5( $link->url );
                                        $cached_info = get_transient( $cache_key );
                                        if ( false !== $cached_info && ! empty( $cached_info['description'] ) ) {
                                            $description = $cached_info['description'];
                                        } else {
                                            $description = '个人博客网站';
                                        }
                                    }
                                    echo esc_html( $description );
                                    ?>
                                </p>
                            </div>
                        </div>
                        <div class="friend-latest-post">
                            <?php
                            $cache_key   = 'friendlink_rss_' . md5( $link->url );
                            $latest_post = get_transient( $cache_key );
                            if ( false !== $latest_post && ! empty( $latest_post['title'] ) ) :
                                $date_output = function_exists( 'wp_date' )
                                    ? wp_date( 'Y-m-d', $latest_post['date'] )
                                    : date_i18n( 'Y-m-d', $latest_post['date'] );
                                ?>
                                <a href="<?php echo esc_url( $latest_post['url'] ); ?>" target="_blank" rel="noopener noreferrer" class="latest-post-title">
                                    <?php echo esc_html( $latest_post['title'] ); ?>
                                </a>
                                <span class="latest-post-date">
                                    <?php echo esc_html( $date_output ); ?>
                                </span>
                            <?php else : ?>
                                <span class="no-latest-post">暂无文章</span>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else : ?>
            <p><?php esc_html_e( '暂无友情链接', 'saiita-friendlinks' ); ?></p>
        <?php endif; ?>

        <?php if ( ! empty( $settings['allow_user_submit'] ) ) : ?>
            <div class="friendlink-application">
                <h3><?php esc_html_e( '申请友情链接', 'saiita-friendlinks' ); ?></h3>
                <?php if ( ! empty( $settings['require_login'] ) && ! is_user_logged_in() ) : ?>
                    <p class="login-required">
                        <?php
                        printf(
                            /* translators: %s: login URL */
                            esc_html__( '请先%s登录%s后再申请友情链接。', 'saiita-friendlinks' ),
                            '<a href="' . esc_url( wp_login_url( get_permalink() ) ) . '">',
                            '</a>'
                        );
                        ?>
                    </p>
                <?php else : ?>
                    <div class="friendlink-apply-row">
                    <div class="friendlink-form-wrap">
                    <form class="friendlink-form" method="post" action="">
                        <?php wp_nonce_field( 'saiita_simple_friendlink_submit', 'saiita_friendlink_nonce' ); ?>
                        <div class="form-row">
                            <div class="form-group">
                                <label for="friendlink_name"><?php esc_html_e( '网站名称', 'saiita-friendlinks' ); ?> *</label>
                                <input type="text" id="friendlink_name" name="friendlink_name" required maxlength="100" />
                            </div>
                        </div>
                        <div class="form-row">
                            <div class="form-group">
                                <label for="friendlink_url"><?php esc_html_e( '网站地址', 'saiita-friendlinks' ); ?> *</label>
                                <input type="url" id="friendlink_url" name="friendlink_url" required maxlength="200" placeholder="https://example.com" />
                            </div>
                        </div>
                        <div class="form-row">
                            <div class="form-group">
                                <label for="friendlink_email"><?php esc_html_e( '联系邮箱', 'saiita-friendlinks' ); ?></label>
                                <input type="email" id="friendlink_email" name="friendlink_email" maxlength="100" />
                            </div>
                        </div>
                        <div class="form-row">
                            <div class="form-group">
                                <label for="friendlink_description"><?php esc_html_e( '网站描述', 'saiita-friendlinks' ); ?></label>
                                <textarea id="friendlink_description" name="friendlink_description" rows="3" maxlength="500" placeholder="<?php esc_attr_e( '请简要描述您的网站内容...', 'saiita-friendlinks' ); ?>"></textarea>
                            </div>
                        </div>
                        <div class="form-row">
                            <button type="submit" name="submit_friendlink" class="submit-btn">
                                <?php esc_html_e( '提交申请', 'saiita-friendlinks' ); ?>
                            </button>
                        </div>
                    </form>
                    </div><!-- .friendlink-form-wrap -->

                    <div class="my-site-info">
                        <h4><?php esc_html_e( '我的站点', 'saiita-friendlinks' ); ?></h4>
                        <div class="site-details">
                            <?php
                            $my_site = wp_parse_url( home_url() );
                            ?>
                            <p><strong><?php esc_html_e( '站名', 'saiita-friendlinks' ); ?>：</strong><?php echo esc_html( get_bloginfo( 'name' ) ); ?></p>
                            <p><strong><?php esc_html_e( '网址', 'saiita-friendlinks' ); ?>：</strong><a href="<?php echo esc_url( home_url() ); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html( home_url() ); ?></a></p>
                            <p><strong><?php esc_html_e( '描述', 'saiita-friendlinks' ); ?>：</strong><?php echo esc_html( get_bloginfo( 'description' ) ); ?></p>
                        </div>
                    </div>

                    </div><!-- .friendlink-apply-row -->

                    <div class="form-note">
                        <p><?php esc_html_e( '* 为必填项。提交后将在24小时内审核。', 'saiita-friendlinks' ); ?></p>
                    </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>

    <?php else : ?>
        <p><?php esc_html_e( '友情链接模块未正确加载，请联系管理员。', 'saiita-friendlinks' ); ?></p>
    <?php endif; ?>

<?php endwhile; ?>

</div>

<?php
get_footer();
