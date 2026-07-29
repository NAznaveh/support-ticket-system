<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class VX_SPL_DB_Setup {

    /**
     * ساخت جدول‌های موردنیاز پلاگین.
     * از dbDelta استفاده می‌کنیم چون هم برای نصب اول و هم آپدیت‌های بعدی امنه.
     */
    public static function create_tables() {
        global $wpdb;

        $charset_collate = $wpdb->get_charset_collate();

        $table_tickets  = $wpdb->prefix . 'vx_spl_tickets';
        $table_messages = $wpdb->prefix . 'vx_spl_ticket_messages';
        $table_faqs     = $wpdb->prefix . 'vx_spl_faqs';

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';

        // جدول تیکت‌ها
        $sql_tickets = "CREATE TABLE $table_tickets (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            user_id BIGINT UNSIGNED NOT NULL,
            subject VARCHAR(255) NOT NULL,
            status VARCHAR(20) NOT NULL DEFAULT 'bot_handling',
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY user_id (user_id),
            KEY status (status)
        ) $charset_collate;";
        dbDelta( $sql_tickets );

        // جدول پیام‌های هر تیکت
        $sql_messages = "CREATE TABLE $table_messages (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            ticket_id BIGINT UNSIGNED NOT NULL,
            sender_type VARCHAR(10) NOT NULL,
            message TEXT NOT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY ticket_id (ticket_id)
        ) $charset_collate;";
        dbDelta( $sql_messages );

        // جدول سوالات متداول (کلیدواژه → جواب)
        $sql_faqs = "CREATE TABLE $table_faqs (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            keywords TEXT NOT NULL,
            answer TEXT NOT NULL,
            is_active TINYINT(1) NOT NULL DEFAULT 1,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id)
        ) $charset_collate;";
        dbDelta( $sql_faqs );
    }
}
