jQuery( function( $ ) {

    const $messages        = $( '#vx-spl-messages' );
    const $form             = $( '#vx-spl-form' );
    const $input             = $( '#vx-spl-input' );
    const $ticketId          = $( '#vx-spl-ticket-id' );
    const $actions           = $( '#vx-spl-actions' );
    const $resolveBtn        = $( '#vx-spl-resolve-btn' );
    const $escalateBtn       = $( '#vx-spl-escalate-btn' );
    const $closeActions      = $( '#vx-spl-close-actions' );
    const $closeBtn          = $( '#vx-spl-close-btn' );
    const $newChatActions    = $( '#vx-spl-new-chat-actions' );
    const $newChatBtn        = $( '#vx-spl-new-chat-btn' );

    const TAGS = {
        user:   '',
        bot:    '🤖 ربات',
        admin:  '👤 پشتیبان',
        system: '',
    };

    function appendMessage( text, type ) {
        const $row = $( '<div>' ).addClass( 'vx-spl-row vx-spl-row-' + type );

        if ( TAGS[ type ] ) {
            $row.append( $( '<span>' ).addClass( 'vx-spl-tag' ).text( TAGS[ type ] ) );
        }

        $row.append(
            $( '<div>' ).addClass( 'vx-spl-msg vx-spl-msg-' + type ).text( text )
        );

        $messages.append( $row );
        $messages.scrollTop( $messages[0].scrollHeight );
    }

    function appendDivider( text ) {
        const $div = $( '<div>' ).addClass( 'vx-spl-divider' ).text( text );
        $messages.append( $div );
    }

    function showTyping() {
        const $row = $( '<div>' )
            .addClass( 'vx-spl-row vx-spl-row-bot' )
            .attr( 'id', 'vx-spl-typing-row' );
        $row.append(
            $( '<div>' ).addClass( 'vx-spl-typing' ).html( '<span></span><span></span><span></span>' )
        );
        $messages.append( $row );
        $messages.scrollTop( $messages[0].scrollHeight );
    }

    function hideTyping() {
        $( '#vx-spl-typing-row' ).remove();
    }

    function setFormDisabled( disabled ) {
        $input.prop( 'disabled', disabled );
        $form.find( 'button' ).prop( 'disabled', disabled );
    }

    function hideAllActionRows() {
        $actions.hide();
        $closeActions.hide();
        $newChatActions.hide();
    }

    /**
     * موقع باز شدن صفحه: چک می‌کنیم کاربر تیکت باز یا تاریخچه‌ی اخیر (زیر ۷۲ ساعت) داره.
     */
    function loadActiveTicket() {
        $.post( vxSplAjax.ajax_url, {
            action: 'vx_spl_get_active_ticket',
            nonce: vxSplAjax.nonce,
        } ).done( function( response ) {
            if ( ! response.success || ! response.data.has_active_ticket ) {
                return; // نه تیکت بازی، نه تاریخچه‌ای - همون پیام خوش‌آمد پیش‌فرض می‌مونه
            }

            $messages.empty();

            response.data.messages.forEach( function( msg ) {
                appendMessage( msg.message, msg.sender_type );
            } );

            if ( response.data.is_history_only ) {
                // تیکت قبلی بسته شده ولی زیر ۷۲ ساعته - فقط نمایش تاریخچه
                appendDivider( 'گفتگوی قبلی بسته شده است' );
                $ticketId.val( 0 ); // پیام بعدی، تیکت جدید می‌سازه
                $form.hide();
                $newChatActions.show();
                return;
            }

            $ticketId.val( response.data.ticket_id );

            const lastMsg = response.data.messages[ response.data.messages.length - 1 ];

            if ( response.data.status === 'bot_handling' && lastMsg && lastMsg.sender_type === 'bot' ) {
                $actions.show();
            } else if ( response.data.status === 'answered' ) {
                // پشتیبان جواب داده - کاربر می‌تونه یا ادامه بده یا گفتگو رو ببنده
                $closeActions.show();
            }
        } );
    }

    loadActiveTicket();

    $form.on( 'submit', function( e ) {
        e.preventDefault();

        const message = $input.val().trim();
        if ( ! message ) {
            return;
        }

        appendMessage( message, 'user' );
        $input.val( '' );
        setFormDisabled( true );
        hideAllActionRows();
        showTyping();

        $.post( vxSplAjax.ajax_url, {
            action: 'vx_spl_send_message',
            nonce: vxSplAjax.nonce,
            message: message,
            ticket_id: $ticketId.val(),
        } ).done( function( response ) {
            hideTyping();

            if ( ! response.success ) {
                appendMessage( response.data.message || 'خطایی رخ داد.', 'system' );
                return;
            }

            $ticketId.val( response.data.ticket_id );

            if ( response.data.bot_answer ) {
                appendMessage( response.data.bot_answer, 'bot' );
                $actions.show();
            } else {
                appendMessage( 'سوال شما برای پشتیبان انسانی ارسال شد. به‌محض دردسترس بودن پاسخ داده می‌شود.', 'system' );
            }
        } ).fail( function() {
            hideTyping();
            appendMessage( 'خطا در ارتباط با سرور. دوباره تلاش کنید.', 'system' );
        } ).always( function() {
            setFormDisabled( false );
            $input.focus();
        } );
    } );

    $resolveBtn.on( 'click', function() {
        $.post( vxSplAjax.ajax_url, {
            action: 'vx_spl_resolve_ticket',
            nonce: vxSplAjax.nonce,
            ticket_id: $ticketId.val(),
        } ).done( function( response ) {
            if ( response.success ) {
                appendMessage( 'خوشحالیم که کمک کرد! تیکت بسته شد.', 'system' );
                hideAllActionRows();
            }
        } );
    } );

    $escalateBtn.on( 'click', function() {
        $.post( vxSplAjax.ajax_url, {
            action: 'vx_spl_escalate_ticket',
            nonce: vxSplAjax.nonce,
            ticket_id: $ticketId.val(),
        } ).done( function( response ) {
            if ( response.success ) {
                appendMessage( 'باشه، سوال شما برای پشتیبان انسانی ارسال شد.', 'system' );
                hideAllActionRows();
            }
        } );
    } );

    // کاربر بعد از دیدن جواب پشتیبان، گفتگو رو می‌بنده
    $closeBtn.on( 'click', function() {
        $.post( vxSplAjax.ajax_url, {
            action: 'vx_spl_resolve_ticket',
            nonce: vxSplAjax.nonce,
            ticket_id: $ticketId.val(),
        } ).done( function( response ) {
            if ( response.success ) {
                appendMessage( 'گفتگو بسته شد. ممنون از صبوریتون 🌿', 'system' );
                hideAllActionRows();
            }
        } );
    } );

    // بعد از دیدن تاریخچه‌ی قبلی، کاربر گفتگوی تازه شروع می‌کنه
    $newChatBtn.on( 'click', function() {
        hideAllActionRows();
        $form.show();
        $input.focus();
    } );

} );
