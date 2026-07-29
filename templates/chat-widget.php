<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
$vx_spl_hide_inner_header = ! empty( $vx_spl_hide_inner_header );
?>
<div id="vx-spl-chat-widget" class="vx-spl-widget<?php echo $vx_spl_hide_inner_header ? ' vx-spl-widget-embedded' : ''; ?>">
    <?php if ( ! $vx_spl_hide_inner_header ) : ?>
    <div class="vx-spl-header">
        <span class="vx-spl-header-dot"></span>
        <div>
            <div class="vx-spl-header-text">پشتیبانی MDN Academy</div>
            <div class="vx-spl-header-sub">پاسخ سریع ربات، در صورت نیاز پشتیبان انسانی</div>
        </div>
    </div>
    <?php endif; ?>

    <div id="vx-spl-messages" class="vx-spl-messages">
        <div class="vx-spl-row vx-spl-row-bot">
            <span class="vx-spl-tag">🤖 ربات</span>
            <div class="vx-spl-msg vx-spl-msg-bot">
                سلام! سوالت رو بپرس، اول ربات جواب میده. اگه کافی نبود، پشتیبان به‌محض دردسترس بودن پاسخ می‌ده.
            </div>
        </div>
    </div>

    <div id="vx-spl-actions" class="vx-spl-actions" style="display:none;">
        <button id="vx-spl-resolve-btn" class="vx-spl-btn vx-spl-btn-secondary">حل شد ✓</button>
        <button id="vx-spl-escalate-btn" class="vx-spl-btn vx-spl-btn-secondary">پشتیبان می‌خوام</button>
    </div>

    <div id="vx-spl-close-actions" class="vx-spl-actions" style="display:none;">
        <button id="vx-spl-close-btn" class="vx-spl-btn vx-spl-btn-secondary">بستن گفتگو ✓</button>
    </div>

    <div id="vx-spl-new-chat-actions" class="vx-spl-actions" style="display:none;">
        <button id="vx-spl-new-chat-btn" class="vx-spl-btn vx-spl-btn-secondary">شروع گفتگوی جدید</button>
    </div>

    <form id="vx-spl-form" class="vx-spl-form">
        <input type="hidden" id="vx-spl-ticket-id" value="0">
        <textarea id="vx-spl-input" placeholder="پیام خود را بنویسید..." rows="2" required></textarea>
        <button type="submit" class="vx-spl-btn vx-spl-btn-primary">ارسال</button>
    </form>
</div>
