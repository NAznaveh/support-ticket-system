<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class VX_SPL_FAQ_Matcher {

    /**
     * پیدا کردن نزدیک‌ترین FAQ به پیام کاربر.
     *
     * منطق: برای هر FAQ فعال، تعداد کلیدواژه‌هایی که در پیام کاربر
     * پیدا میشه رو می‌شماریم (امتیاز). FAQ با بیشترین امتیاز برنده‌ست.
     * اگه هیچ FAQ ای حتی یک کلیدواژه مشترک نداشت، null برمی‌گردونیم
     * (یعنی باید به پشتیبان انسانی ارجاع بشه).
     *
     * @param string $user_message پیام خام کاربر
     * @return array|null آرایه شامل ['id' => .., 'answer' => .., 'score' => ..] یا null
     */
    public static function find_best_match( $user_message ) {
        global $wpdb;

        $normalized_message = self::normalize_text( $user_message );

        $table_faqs = $wpdb->prefix . 'vx_spl_faqs';
        $faqs = $wpdb->get_results(
            "SELECT id, keywords, answer FROM $table_faqs WHERE is_active = 1"
        );

        if ( empty( $faqs ) ) {
            return null;
        }

        $best_match = null;
        $best_score = 0;

        foreach ( $faqs as $faq ) {
            $keywords = array_map( 'trim', explode( ',', $faq->keywords ) );
            $score = 0;

            foreach ( $keywords as $keyword ) {
                if ( $keyword === '' ) {
                    continue;
                }
                $normalized_keyword = self::normalize_text( $keyword );

                // اگه کلیدواژه در متن پیام کاربر پیدا شد، امتیاز بگیر
                if ( mb_strpos( $normalized_message, $normalized_keyword ) !== false ) {
                    $score++;
                }
            }

            // اگه این FAQ امتیاز بالاتری از بهترین فعلی داشت، جایگزینش کن
            // (در تساوی امتیاز، اولین FAQ که پیدا شده می‌مونه)
            if ( $score > $best_score ) {
                $best_score = $score;
                $best_match = [
                    'id'     => $faq->id,
                    'answer' => $faq->answer,
                    'score'  => $score,
                ];
            }
        }

        return $best_match;
    }

    /**
     * نرمال‌سازی متن فارسی برای مقایسه بهتر:
     * - یکسان‌سازی ی/ک عربی و فارسی
     * - حذف نیم‌فاصله و فاصله‌های اضافه
     * - تبدیل به حروف کوچک (برای بخش‌های انگلیسی احتمالی)
     */
    private static function normalize_text( $text ) {
        $text = trim( $text );
        $text = mb_strtolower( $text, 'UTF-8' );

        // یکسان‌سازی کاراکترهای عربی به فارسی
        $arabic  = [ 'ي', 'ك', 'ة' ];
        $persian = [ 'ی', 'ک', 'ه' ];
        $text = str_replace( $arabic, $persian, $text );

        // حذف نیم‌فاصله (U+200C) و تبدیل به فاصله عادی
        $text = str_replace( "\xE2\x80\x8C", ' ', $text );

        // یکسان‌سازی فاصله‌های چندگانه
        $text = preg_replace( '/\s+/u', ' ', $text );

        return $text;
    }
}
