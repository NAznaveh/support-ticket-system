<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
?>
<button id="vx-spl-launcher" class="vx-spl-launcher" aria-label="پشتیبانی">
    <svg width="26" height="26" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
        <path d="M21 11.5C21.0034 12.8199 20.6951 14.1219 20.1 15.3C19.3944 16.7118 18.3098 17.8992 16.9674 18.7293C15.6251 19.5594 14.0782 19.9994 12.5 20C11.1801 20.0035 9.87812 19.6951 8.7 19.1L3 21L4.9 15.3C4.30493 14.1219 3.99656 12.8199 4 11.5C4.00061 9.92179 4.44061 8.37488 5.27072 7.03258C6.10083 5.69028 7.28825 4.6056 8.7 3.90003C9.87812 3.30496 11.1801 2.99659 12.5 3.00003H13C15.0843 3.11502 17.053 3.99479 18.5291 5.47089C20.0052 6.94699 20.885 8.91568 21 11V11.5Z"
              stroke="white" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
    </svg>
</button>

<div id="vx-spl-panel" class="vx-spl-panel">
    <div id="vx-spl-panel-header" class="vx-spl-panel-header">
        <span class="vx-spl-drag-dots" aria-hidden="true">⠿</span>
        <span class="vx-spl-panel-title">پشتیبانی MDN Academy</span>
        <button id="vx-spl-panel-close" class="vx-spl-panel-close" aria-label="بستن">✕</button>
    </div>
    <div class="vx-spl-panel-body">
        <?php if ( is_user_logged_in() ) : ?>
            <?php
            $vx_spl_hide_inner_header = true;
            include VX_SPL_TICKETS_PATH . 'templates/chat-widget.php';
            ?>
        <?php else : ?>
            <div class="vx-spl-guest-prompt">
                <p class="vx-spl-guest-text">
                    برای گفتگو با پشتیبانی و پیگیری سوالاتتون، لطفاً ابتدا وارد حساب کاربری خود شوید یا ثبت‌نام کنید.
                </p>
                <a href="<?php echo esc_url( home_url( '/my-account/' ) ); ?>" class="vx-spl-btn vx-spl-btn-primary vx-spl-guest-btn">
                    ورود / ثبت‌نام
                </a>
            </div>
        <?php endif; ?>
    </div>
</div>
