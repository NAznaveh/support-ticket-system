<?php
/**
 * Plugin Name: Support Ticket System (mdn.academy)
 * Description: سیستم تیکت پشتیبانی با ربات پاسخ‌گوی کلیدواژه‌ای برای سوالات متداول
 * Version: 1.2.1
 * Author: Nima
 * Text Domain: vx-spl-tickets
 * Update URI: false
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit; // جلوگیری از دسترسی مستقیم
}

define( 'VX_SPL_TICKETS_VERSION', '1.2.1' );
define( 'VX_SPL_TICKETS_PATH', plugin_dir_path( __FILE__ ) );
define( 'VX_SPL_TICKETS_URL', plugin_dir_url( __FILE__ ) );

// بارگذاری کلاس‌های اصلی
require_once VX_SPL_TICKETS_PATH . 'includes/class-db-setup.php';
require_once VX_SPL_TICKETS_PATH . 'includes/class-faq-matcher.php';
require_once VX_SPL_TICKETS_PATH . 'includes/class-ticket-handler.php';
require_once VX_SPL_TICKETS_PATH . 'includes/class-admin-panel.php';

/**
 * هنگام فعال‌سازی پلاگین: ساخت جدول‌های دیتابیس
 */
register_activation_hook( __FILE__, [ 'VX_SPL_DB_Setup', 'create_tables' ] );

/**
 * راه‌اندازی پنل ادمین
 */
add_action( 'plugins_loaded', function() {
    if ( is_admin() ) {
        new VX_SPL_Admin_Panel();
    }
    new VX_SPL_Ticket_Handler();
} );

/**
 * بارگذاری فایل‌های CSS/JS در فرانت‌اند
 */
add_action( 'wp_enqueue_scripts', function() {
    wp_enqueue_style(
        'vx-spl-chat-widget',
        VX_SPL_TICKETS_URL . 'assets/chat-widget.css',
        [],
        VX_SPL_TICKETS_VERSION
    );

    wp_enqueue_style(
        'vx-spl-float-widget',
        VX_SPL_TICKETS_URL . 'assets/float-widget.css',
        [ 'vx-spl-chat-widget' ],
        VX_SPL_TICKETS_VERSION
    );

    wp_enqueue_script(
        'vx-spl-chat-widget',
        VX_SPL_TICKETS_URL . 'assets/chat-widget.js',
        [ 'jquery' ],
        VX_SPL_TICKETS_VERSION,
        true
    );

    wp_enqueue_script(
        'vx-spl-float-widget',
        VX_SPL_TICKETS_URL . 'assets/float-widget.js',
        [ 'jquery', 'vx-spl-chat-widget' ],
        VX_SPL_TICKETS_VERSION,
        true
    );

    wp_localize_script( 'vx-spl-chat-widget', 'vxSplAjax', [
        'ajax_url' => admin_url( 'admin-ajax.php' ),
        'nonce'    => wp_create_nonce( 'vx_spl_ticket_nonce' ),
    ] );
} );

/**
 * تزریق دکمه‌ی شناور + پنل چت در فوتر تمام سایت.
 * برای همه (لاگین‌شده یا نه) نمایش داده میشه؛ داخل خودِ قالب
 * تشخیص میدیم که چت واقعی نشون بدیم یا پیام دعوت به ورود/ثبت‌نام.
 */
add_action( 'wp_footer', function() {
    include VX_SPL_TICKETS_PATH . 'templates/float-widget.php';
} );

/**
 * شورت‌کد برای نمایش ویجت چت به‌صورت ثابت در یک صفحه: [support_chat]
 */
add_shortcode( 'support_chat', function() {
    if ( ! is_user_logged_in() ) {
        return '<p>برای ارسال تیکت پشتیبانی، ابتدا وارد حساب کاربری خود شوید.</p>';
    }
    ob_start();
    include VX_SPL_TICKETS_PATH . 'templates/chat-widget.php';
    return ob_get_clean();
} );
