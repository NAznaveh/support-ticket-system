<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class VX_SPL_Ticket_Handler {

    public function __construct() {
        // فقط برای کاربر لاگین‌شده - همون AJAX action برای هر دو حالت (لاگین/غیرلاگین) رجیستر میشه
        // ولی داخل تابع چک می‌کنیم که کاربر لاگین باشه
        add_action( 'wp_ajax_vx_spl_send_message', [ $this, 'handle_send_message' ] );
        add_action( 'wp_ajax_vx_spl_get_ticket', [ $this, 'handle_get_ticket' ] );
        add_action( 'wp_ajax_vx_spl_resolve_ticket', [ $this, 'handle_resolve_ticket' ] );
        add_action( 'wp_ajax_vx_spl_escalate_ticket', [ $this, 'handle_escalate_ticket' ] );
        add_action( 'wp_ajax_vx_spl_get_active_ticket', [ $this, 'handle_get_active_ticket' ] );
    }

    /**
     * موقع باز شدن صفحه چت صدا زده میشه.
     * اولویت ۱: تیکت "باز" (bot_handling / pending_admin / answered) کاربر - اگه بود همونو ادامه بده.
     * اولویت ۲: اگه تیکت بازی نبود ولی آخرین تیکتِ بسته‌شده کمتر از ۷۲ ساعت پیش
     *           بسته شده، تاریخچه‌ش رو فقط برای نمایش (read-only) برمی‌گردونیم
     *           و کاربر می‌تونه زیرش گفتگوی جدید شروع کنه.
     */
    public function handle_get_active_ticket() {
        check_ajax_referer( 'vx_spl_ticket_nonce', 'nonce' );

        if ( ! is_user_logged_in() ) {
            wp_send_json_error( [ 'message' => 'دسترسی غیرمجاز.' ], 401 );
        }

        $user_id = get_current_user_id();

        global $wpdb;
        $table_tickets  = $wpdb->prefix . 'vx_spl_tickets';
        $table_messages = $wpdb->prefix . 'vx_spl_ticket_messages';

        // آخرین تیکتی که بسته نشده (باز فعلی کاربر)
        $ticket = $wpdb->get_row( $wpdb->prepare(
            "SELECT id, status FROM $table_tickets
             WHERE user_id = %d AND status != 'closed'
             ORDER BY updated_at DESC LIMIT 1",
            $user_id
        ) );

        $is_history_only = false;

        // اگه تیکت باز نبود، دنبال آخرین تیکتِ بسته‌شده‌ی اخیر (زیر ۷۲ ساعت) بگرد
        if ( ! $ticket ) {
            $ticket = $wpdb->get_row( $wpdb->prepare(
                "SELECT id, status FROM $table_tickets
                 WHERE user_id = %d AND status = 'closed'
                   AND updated_at >= (NOW() - INTERVAL 72 HOUR)
                 ORDER BY updated_at DESC LIMIT 1",
                $user_id
            ) );
            $is_history_only = (bool) $ticket;
        }

        if ( ! $ticket ) {
            wp_send_json_success( [ 'has_active_ticket' => false ] );
        }

        $messages = $wpdb->get_results( $wpdb->prepare(
            "SELECT sender_type, message, created_at FROM $table_messages
             WHERE ticket_id = %d ORDER BY created_at ASC",
            $ticket->id
        ) );

        wp_send_json_success( [
            'has_active_ticket' => true,
            'is_history_only'   => $is_history_only,
            'ticket_id'         => $ticket->id,
            'status'            => $ticket->status,
            'messages'          => $messages,
        ] );
    }

    /**
     * دریافت اولین پیام کاربر → ساخت تیکت جدید یا افزودن به تیکت باز موجود
     * → بررسی ربات → ذخیره جواب
     */
    public function handle_send_message() {
        check_ajax_referer( 'vx_spl_ticket_nonce', 'nonce' );

        if ( ! is_user_logged_in() ) {
            wp_send_json_error( [ 'message' => 'ابتدا وارد حساب کاربری خود شوید.' ], 401 );
        }

        $user_id = get_current_user_id();
        $message = isset( $_POST['message'] ) ? sanitize_textarea_field( wp_unslash( $_POST['message'] ) ) : '';
        $ticket_id = isset( $_POST['ticket_id'] ) ? absint( $_POST['ticket_id'] ) : 0;

        if ( empty( $message ) ) {
            wp_send_json_error( [ 'message' => 'پیام نمی‌تواند خالی باشد.' ] );
        }

        global $wpdb;
        $table_tickets  = $wpdb->prefix . 'vx_spl_tickets';
        $table_messages = $wpdb->prefix . 'vx_spl_ticket_messages';

        // اگه تیکت جدیده، بسازش
        if ( ! $ticket_id ) {
            $subject = mb_substr( $message, 0, 100 );
            $wpdb->insert( $table_tickets, [
                'user_id' => $user_id,
                'subject' => $subject,
                'status'  => 'bot_handling',
            ] );
            $ticket_id = $wpdb->insert_id;
        } else {
            // مطمئن شو این تیکت واقعاً مال همین کاربره (جلوگیری از دسترسی به تیکت دیگران)
            $owner = $wpdb->get_var( $wpdb->prepare(
                "SELECT user_id FROM $table_tickets WHERE id = %d", $ticket_id
            ) );
            if ( (int) $owner !== $user_id ) {
                wp_send_json_error( [ 'message' => 'دسترسی غیرمجاز.' ], 403 );
            }
        }

        // ذخیره پیام کاربر
        $wpdb->insert( $table_messages, [
            'ticket_id'   => $ticket_id,
            'sender_type' => 'user',
            'message'     => $message,
        ] );

        // بررسی ربات - فقط وقتی هنوز در حالت bot_handling هست
        $current_status = $wpdb->get_var( $wpdb->prepare(
            "SELECT status FROM $table_tickets WHERE id = %d", $ticket_id
        ) );

        $bot_answer = null;
        if ( $current_status === 'bot_handling' ) {
            $match = VX_SPL_FAQ_Matcher::find_best_match( $message );

            if ( $match ) {
                $bot_answer = $match['answer'];
                $wpdb->insert( $table_messages, [
                    'ticket_id'   => $ticket_id,
                    'sender_type' => 'bot',
                    'message'     => $bot_answer,
                ] );
            } else {
                // ربات جواب نداشت → مستقیم بفرست صف پشتیبان انسانی
                $wpdb->update( $table_tickets,
                    [ 'status' => 'pending_admin' ],
                    [ 'id' => $ticket_id ]
                );
                $bot_answer = null;
            }
        }

        wp_send_json_success( [
            'ticket_id'  => $ticket_id,
            'bot_answer' => $bot_answer,
            'status'     => $bot_answer ? 'bot_handling' : 'pending_admin',
        ] );
    }

    /**
     * کاربر می‌گه جواب ربات کافی بود → تیکت بسته میشه
     */
    public function handle_resolve_ticket() {
        check_ajax_referer( 'vx_spl_ticket_nonce', 'nonce' );
        $this->update_own_ticket_status( 'closed' );
    }

    /**
     * کاربر می‌گه جواب ربات کافی نبود → ارجاع به پشتیبان انسانی
     */
    public function handle_escalate_ticket() {
        check_ajax_referer( 'vx_spl_ticket_nonce', 'nonce' );
        $this->update_own_ticket_status( 'pending_admin' );
    }

    private function update_own_ticket_status( $new_status ) {
        if ( ! is_user_logged_in() ) {
            wp_send_json_error( [ 'message' => 'دسترسی غیرمجاز.' ], 401 );
        }

        $ticket_id = isset( $_POST['ticket_id'] ) ? absint( $_POST['ticket_id'] ) : 0;
        $user_id   = get_current_user_id();

        global $wpdb;
        $table_tickets = $wpdb->prefix . 'vx_spl_tickets';

        $owner = $wpdb->get_var( $wpdb->prepare(
            "SELECT user_id FROM $table_tickets WHERE id = %d", $ticket_id
        ) );

        if ( (int) $owner !== $user_id ) {
            wp_send_json_error( [ 'message' => 'دسترسی غیرمجاز.' ], 403 );
        }

        $wpdb->update( $table_tickets,
            [ 'status' => $new_status ],
            [ 'id' => $ticket_id ]
        );

        wp_send_json_success( [ 'status' => $new_status ] );
    }

    /**
     * گرفتن تاریخچه پیام‌های یک تیکت (برای نمایش تو ویجت چت یا صفحه "تیکت‌های من")
     */
    public function handle_get_ticket() {
        check_ajax_referer( 'vx_spl_ticket_nonce', 'nonce' );

        if ( ! is_user_logged_in() ) {
            wp_send_json_error( [ 'message' => 'دسترسی غیرمجاز.' ], 401 );
        }

        $ticket_id = isset( $_POST['ticket_id'] ) ? absint( $_POST['ticket_id'] ) : 0;
        $user_id   = get_current_user_id();

        global $wpdb;
        $table_tickets  = $wpdb->prefix . 'vx_spl_tickets';
        $table_messages = $wpdb->prefix . 'vx_spl_ticket_messages';

        $owner = $wpdb->get_var( $wpdb->prepare(
            "SELECT user_id FROM $table_tickets WHERE id = %d", $ticket_id
        ) );

        if ( (int) $owner !== $user_id ) {
            wp_send_json_error( [ 'message' => 'دسترسی غیرمجاز.' ], 403 );
        }

        $messages = $wpdb->get_results( $wpdb->prepare(
            "SELECT sender_type, message, created_at FROM $table_messages
             WHERE ticket_id = %d ORDER BY created_at ASC", $ticket_id
        ) );

        wp_send_json_success( [ 'messages' => $messages ] );
    }
}
