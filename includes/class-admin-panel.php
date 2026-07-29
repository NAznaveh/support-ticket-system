<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class VX_SPL_Admin_Panel {

    public function __construct() {
        add_action( 'admin_menu', [ $this, 'register_menu' ] );
        add_action( 'admin_post_vx_spl_reply_ticket', [ $this, 'handle_admin_reply' ] );
        add_action( 'admin_post_vx_spl_save_faq', [ $this, 'handle_save_faq' ] );
        add_action( 'admin_post_vx_spl_delete_faq', [ $this, 'handle_delete_faq' ] );
        add_action( 'admin_post_vx_spl_bulk_delete_tickets', [ $this, 'handle_bulk_delete_tickets' ] );
    }

    /**
     * حذف چند تیکت انتخاب‌شده به‌همراه تمام پیام‌های همون تیکت‌ها.
     */
    public function handle_bulk_delete_tickets() {
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( 'دسترسی غیرمجاز' );
        }
        check_admin_referer( 'vx_spl_bulk_delete_tickets' );

        $ticket_ids = isset( $_POST['ticket_ids'] ) ? array_map( 'absint', (array) $_POST['ticket_ids'] ) : [];
        $ticket_ids = array_filter( $ticket_ids );

        if ( ! empty( $ticket_ids ) ) {
            global $wpdb;
            $table_tickets  = $wpdb->prefix . 'vx_spl_tickets';
            $table_messages = $wpdb->prefix . 'vx_spl_ticket_messages';

            $placeholders = implode( ',', array_fill( 0, count( $ticket_ids ), '%d' ) );

            // اول پیام‌های همون تیکت‌ها حذف میشه، بعد خود تیکت‌ها
            $wpdb->query( $wpdb->prepare(
                "DELETE FROM $table_messages WHERE ticket_id IN ($placeholders)",
                $ticket_ids
            ) );

            $wpdb->query( $wpdb->prepare(
                "DELETE FROM $table_tickets WHERE id IN ($placeholders)",
                $ticket_ids
            ) );
        }

        wp_safe_redirect( admin_url( 'admin.php?page=vx-spl-tickets&deleted=1' ) );
        exit;
    }

    public function register_menu() {
        add_menu_page(
            'تیکت‌های پشتیبانی',
            'تیکت‌های پشتیبانی',
            'manage_options',
            'vx-spl-tickets',
            [ $this, 'render_tickets_page' ],
            'dashicons-tickets-alt',
            26
        );

        add_submenu_page(
            'vx-spl-tickets',
            'مدیریت سوالات متداول',
            'سوالات متداول (ربات)',
            'manage_options',
            'vx-spl-faqs',
            [ $this, 'render_faqs_page' ]
        );
    }

    /* ---------------------- صفحه لیست تیکت‌ها ---------------------- */

    public function render_tickets_page() {
        global $wpdb;
        $table_tickets = $wpdb->prefix . 'vx_spl_tickets';

        // اگه روی یه تیکت خاص کلیک شده، جزئیاتش رو نشون بده
        $viewing_id = isset( $_GET['ticket_id'] ) ? absint( $_GET['ticket_id'] ) : 0;
        if ( $viewing_id ) {
            $this->render_single_ticket( $viewing_id );
            return;
        }

        // اول تیکت‌های در انتظار پشتیبان، بعد بقیه
        $tickets = $wpdb->get_results(
            "SELECT t.*, u.display_name FROM $table_tickets t
             LEFT JOIN {$wpdb->users} u ON u.ID = t.user_id
             ORDER BY FIELD(t.status, 'pending_admin', 'bot_handling', 'answered', 'closed'), t.updated_at DESC"
        );

        echo '<div class="wrap"><h1>تیکت‌های پشتیبانی</h1>';

        if ( isset( $_GET['deleted'] ) ) {
            echo '<div class="notice notice-success is-dismissible"><p>موارد انتخاب‌شده حذف شدند.</p></div>';
        }

        echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
        echo '<input type="hidden" name="action" value="vx_spl_bulk_delete_tickets">';
        wp_nonce_field( 'vx_spl_bulk_delete_tickets' );

        echo '<div style="margin:10px 0;">';
        echo '<button type="submit" class="button" onclick="return confirm(\'موارد انتخاب‌شده برای همیشه حذف بشن؟\')">حذف موارد انتخاب‌شده</button>';
        echo '</div>';

        echo '<table class="widefat striped">';
        echo '<thead><tr><th style="width:32px;"><input type="checkbox" id="vx-spl-check-all"></th><th>موضوع</th><th>کاربر</th><th>وضعیت</th><th>تاریخ</th><th></th></tr></thead><tbody>';

        $status_labels = [
            'bot_handling'  => '🤖 در حال بررسی ربات',
            'pending_admin' => '⏳ منتظر پاسخ پشتیبان',
            'answered'      => '✅ پاسخ داده‌شده',
            'closed'        => '🔒 بسته‌شده',
        ];

        foreach ( $tickets as $ticket ) {
            $label = $status_labels[ $ticket->status ] ?? $ticket->status;
            $url = admin_url( 'admin.php?page=vx-spl-tickets&ticket_id=' . $ticket->id );
            echo '<tr>';
            echo '<td><input type="checkbox" name="ticket_ids[]" value="' . esc_attr( $ticket->id ) . '"></td>';
            echo '<td><a href="' . esc_url( $url ) . '">' . esc_html( $ticket->subject ) . '</a></td>';
            echo '<td>' . esc_html( $ticket->display_name ) . '</td>';
            echo '<td>' . esc_html( $label ) . '</td>';
            echo '<td>' . esc_html( $ticket->created_at ) . '</td>';
            echo '<td><a href="' . esc_url( $url ) . '" class="button">مشاهده</a></td>';
            echo '</tr>';
        }

        echo '</tbody></table>';
        echo '</form>';

        // فعال‌سازی چک‌باکس "انتخاب همه"
        echo '<script>
        document.getElementById("vx-spl-check-all").addEventListener("change", function() {
            document.querySelectorAll("input[name=\'ticket_ids[]\']").forEach(function(cb) {
                cb.checked = document.getElementById("vx-spl-check-all").checked;
            });
        });
        </script>';

        echo '</div>';
    }

    private function render_single_ticket( $ticket_id ) {
        global $wpdb;
        $table_tickets  = $wpdb->prefix . 'vx_spl_tickets';
        $table_messages = $wpdb->prefix . 'vx_spl_ticket_messages';

        $ticket = $wpdb->get_row( $wpdb->prepare(
            "SELECT t.*, u.display_name FROM $table_tickets t
             LEFT JOIN {$wpdb->users} u ON u.ID = t.user_id
             WHERE t.id = %d", $ticket_id
        ) );

        if ( ! $ticket ) {
            echo '<div class="wrap"><p>تیکت پیدا نشد.</p></div>';
            return;
        }

        $messages = $wpdb->get_results( $wpdb->prepare(
            "SELECT * FROM $table_messages WHERE ticket_id = %d ORDER BY created_at ASC", $ticket_id
        ) );

        $back_url = admin_url( 'admin.php?page=vx-spl-tickets' );

        echo '<div class="wrap">';
        echo '<a href="' . esc_url( $back_url ) . '">&larr; بازگشت به لیست</a>';
        echo '<h1>' . esc_html( $ticket->subject ) . '</h1>';
        echo '<p><strong>کاربر:</strong> ' . esc_html( $ticket->display_name ) . '</p>';

        echo '<div style="max-width:700px;">';
        foreach ( $messages as $msg ) {
            $sender_labels = [ 'user' => 'کاربر', 'bot' => 'ربات', 'admin' => 'پشتیبان (شما)' ];
            $label = $sender_labels[ $msg->sender_type ] ?? $msg->sender_type;
            $bg = $msg->sender_type === 'admin' ? '#e7f5e9' : ( $msg->sender_type === 'bot' ? '#f0f0f0' : '#e8f0fe' );
            echo '<div style="background:' . esc_attr( $bg ) . ';padding:10px;margin-bottom:8px;border-radius:6px;">';
            echo '<strong>' . esc_html( $label ) . ':</strong><br>' . nl2br( esc_html( $msg->message ) );
            echo '<div style="font-size:11px;color:#777;">' . esc_html( $msg->created_at ) . '</div>';
            echo '</div>';
        }
        echo '</div>';

        // فرم پاسخ پشتیبان
        echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
        echo '<input type="hidden" name="action" value="vx_spl_reply_ticket">';
        echo '<input type="hidden" name="ticket_id" value="' . esc_attr( $ticket_id ) . '">';
        wp_nonce_field( 'vx_spl_reply_ticket_' . $ticket_id );
        echo '<textarea name="reply" rows="4" style="width:100%;max-width:700px;" placeholder="پاسخ خود را بنویسید..."></textarea><br><br>';
        echo '<button type="submit" class="button button-primary">ارسال پاسخ</button>';
        echo '</form>';
        echo '</div>';
    }

    public function handle_admin_reply() {
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( 'دسترسی غیرمجاز' );
        }

        $ticket_id = absint( $_POST['ticket_id'] ?? 0 );
        check_admin_referer( 'vx_spl_reply_ticket_' . $ticket_id );

        $reply = sanitize_textarea_field( wp_unslash( $_POST['reply'] ?? '' ) );

        if ( $ticket_id && ! empty( $reply ) ) {
            global $wpdb;
            $table_tickets  = $wpdb->prefix . 'vx_spl_tickets';
            $table_messages = $wpdb->prefix . 'vx_spl_ticket_messages';

            $wpdb->insert( $table_messages, [
                'ticket_id'   => $ticket_id,
                'sender_type' => 'admin',
                'message'     => $reply,
            ] );

            $wpdb->update( $table_tickets,
                [ 'status' => 'answered' ],
                [ 'id' => $ticket_id ]
            );
        }

        wp_safe_redirect( admin_url( 'admin.php?page=vx-spl-tickets&ticket_id=' . $ticket_id ) );
        exit;
    }

    /* ---------------------- صفحه مدیریت FAQ ---------------------- */

    public function render_faqs_page() {
        global $wpdb;
        $table_faqs = $wpdb->prefix . 'vx_spl_faqs';
        $faqs = $wpdb->get_results( "SELECT * FROM $table_faqs ORDER BY id DESC" );

        echo '<div class="wrap"><h1>سوالات متداول (ربات)</h1>';
        echo '<p>هر سوال متداول یک لیست کلیدواژه (با کاما جدا شده) و یک جواب داره. اگه پیام کاربر شامل یکی از کلیدواژه‌ها باشه، این جواب نمایش داده میشه.</p>';

        // فرم افزودن FAQ جدید
        echo '<h2>افزودن سوال جدید</h2>';
        echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
        echo '<input type="hidden" name="action" value="vx_spl_save_faq">';
        wp_nonce_field( 'vx_spl_save_faq' );
        echo '<table class="form-table">';
        echo '<tr><th><label>کلیدواژه‌ها (با کاما جدا کنید)</label></th><td><input type="text" name="keywords" style="width:400px;" placeholder="مثال: لایسنس, کد فعالسازی, اکتیو کردن"></td></tr>';
        echo '<tr><th><label>جواب</label></th><td><textarea name="answer" rows="4" style="width:400px;"></textarea></td></tr>';
        echo '</table>';
        echo '<button type="submit" class="button button-primary">افزودن</button>';
        echo '</form><hr>';

        // لیست FAQهای موجود
        echo '<h2>سوالات موجود</h2><table class="widefat striped">';
        echo '<thead><tr><th>کلیدواژه‌ها</th><th>جواب</th><th>فعال</th><th></th></tr></thead><tbody>';

        foreach ( $faqs as $faq ) {
            echo '<tr>';
            echo '<td>' . esc_html( $faq->keywords ) . '</td>';
            echo '<td>' . esc_html( wp_trim_words( $faq->answer, 15 ) ) . '</td>';
            echo '<td>' . ( $faq->is_active ? '✅' : '❌' ) . '</td>';
            echo '<td><a href="' . esc_url( wp_nonce_url(
                admin_url( 'admin-post.php?action=vx_spl_delete_faq&faq_id=' . $faq->id ),
                'vx_spl_delete_faq_' . $faq->id
            ) ) . '" onclick="return confirm(\'حذف بشه؟\')">حذف</a></td>';
            echo '</tr>';
        }

        echo '</tbody></table></div>';
    }

    public function handle_save_faq() {
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( 'دسترسی غیرمجاز' );
        }
        check_admin_referer( 'vx_spl_save_faq' );

        $keywords = sanitize_text_field( wp_unslash( $_POST['keywords'] ?? '' ) );
        $answer   = sanitize_textarea_field( wp_unslash( $_POST['answer'] ?? '' ) );

        if ( ! empty( $keywords ) && ! empty( $answer ) ) {
            global $wpdb;
            $wpdb->insert( $wpdb->prefix . 'vx_spl_faqs', [
                'keywords'  => $keywords,
                'answer'    => $answer,
                'is_active' => 1,
            ] );
        }

        wp_safe_redirect( admin_url( 'admin.php?page=vx-spl-faqs' ) );
        exit;
    }

    public function handle_delete_faq() {
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( 'دسترسی غیرمجاز' );
        }

        $faq_id = absint( $_GET['faq_id'] ?? 0 );
        check_admin_referer( 'vx_spl_delete_faq_' . $faq_id );

        if ( $faq_id ) {
            global $wpdb;
            $wpdb->delete( $wpdb->prefix . 'vx_spl_faqs', [ 'id' => $faq_id ] );
        }

        wp_safe_redirect( admin_url( 'admin.php?page=vx-spl-faqs' ) );
        exit;
    }
}
