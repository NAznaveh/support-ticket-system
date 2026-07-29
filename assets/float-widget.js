jQuery( function( $ ) {

    const $launcher = $( '#vx-spl-launcher' );
    const $panel    = $( '#vx-spl-panel' );
    const $header   = $( '#vx-spl-panel-header' );
    const $closeBtn = $( '#vx-spl-panel-close' );

    if ( ! $launcher.length || ! $panel.length ) return;

    // نمایش دکمه‌ی شناور بعد از ۳ ثانیه، با انیمیشن
    setTimeout( function() {
        $launcher.addClass( 'vx-spl-visible' );
    }, 3000 );

    function openPanel() {
        $panel.addClass( 'vx-spl-open' );
    }

    function closePanel() {
        $panel.removeClass( 'vx-spl-open' );
    }

    $launcher.on( 'click', function() {
        if ( $panel.hasClass( 'vx-spl-open' ) ) {
            closePanel();
        } else {
            openPanel();
        }
    } );

    $closeBtn.on( 'click', closePanel );

    /**
     * قابلیت جابه‌جایی (Drag) پنل با گرفتن نوار هدر.
     * از bottom/right به top/left سوییچ می‌کنیم تا موقع درگ روون باشه.
     */
    let isDragging = false;
    let startX = 0, startY = 0, startTop = 0, startLeft = 0;

    function pointerDown( e ) {
        isDragging = true;

        const rect = $panel[0].getBoundingClientRect();

        // اولین بار که درگ میشه، از حالت bottom/right به top/left تبدیل کن
        $panel.css( {
            top: rect.top + 'px',
            left: rect.left + 'px',
            bottom: 'auto',
            right: 'auto',
        } );

        const point = e.touches ? e.touches[0] : e;
        startX = point.clientX;
        startY = point.clientY;
        startTop = rect.top;
        startLeft = rect.left;

        $( document ).on( 'mousemove.vxSplDrag touchmove.vxSplDrag', pointerMove );
        $( document ).on( 'mouseup.vxSplDrag touchend.vxSplDrag', pointerUp );

        e.preventDefault();
    }

    function pointerMove( e ) {
        if ( ! isDragging ) return;

        const point = e.touches ? e.touches[0] : e;
        const deltaX = point.clientX - startX;
        const deltaY = point.clientY - startY;

        let newTop  = startTop + deltaY;
        let newLeft = startLeft + deltaX;

        // محدود کردن به داخل صفحه
        const maxTop  = window.innerHeight - 60;
        const maxLeft = window.innerWidth - 60;
        newTop  = Math.max( 0, Math.min( newTop, maxTop ) );
        newLeft = Math.max( 0, Math.min( newLeft, maxLeft ) );

        $panel.css( { top: newTop + 'px', left: newLeft + 'px' } );
    }

    function pointerUp() {
        isDragging = false;
        $( document ).off( '.vxSplDrag' );
    }

    $header.on( 'mousedown touchstart', pointerDown );

} );
