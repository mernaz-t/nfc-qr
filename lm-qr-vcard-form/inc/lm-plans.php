<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * اسلاگ محصولات پلن
 * حتماً با نامک واقعی محصولات:
 * https://linkmenu.ir/product/qr-contact-panel/
 * https://linkmenu.ir/product/nfc-card/
 * چک کن.
 */
const LM_QR_PRODUCT_SLUGS  = [ 'qr-contact-panel' ]; // پلن QR
const LM_NFC_PRODUCT_SLUGS = [ 'nfc-card' ];         // پلن NFC

/**
 * Helper: lowercase امن (بدون Fatal اگر mbstring نصب نباشد)
 */
if ( ! function_exists( 'lm_qr_safe_strtolower' ) ) {
    function lm_qr_safe_strtolower( $str ) {
        if ( function_exists( 'mb_strtolower' ) ) {
            return mb_strtolower( $str, 'UTF-8' );
        }
        return strtolower( $str );
    }
}

/**
 * تشخیص نوع پلن از روی slug محصول
 *
 * خروجی:
 *  - 'qr'  → پلن QR
 *  - 'nfc' → پلن NFC
 *  - ''    → هیچ‌کدام
 */
function lm_detect_plan_type_from_product( $check_id ) {

    if ( ! $check_id ) {
        return '';
    }

    $slug = get_post_field( 'post_name', $check_id );
    if ( ! $slug ) {
        error_log( "LM-QR: detect_plan_type → product {$check_id} has no slug" );
        return '';
    }

    $slug_lc = lm_qr_safe_strtolower( $slug );
    error_log( "LM-QR: detect_plan_type → product {$check_id}, slug={$slug_lc}" );

    // ۱) از روی لیست ثابت
    foreach ( LM_QR_PRODUCT_SLUGS as $s ) {
        if ( $s && strpos( $slug_lc, lm_qr_safe_strtolower( $s ) ) !== false ) {
            error_log( "LM-QR: detect_plan_type → matched QR by config: {$s}" );
            return 'qr';
        }
    }

    foreach ( LM_NFC_PRODUCT_SLUGS as $s ) {
        if ( $s && strpos( $slug_lc, lm_qr_safe_strtolower( $s ) ) !== false ) {
            error_log( "LM-QR: detect_plan_type → matched NFC by config: {$s}" );
            return 'nfc';
        }
    }

    // ۲) fallback ساده اگر یه جایی اسلاگ رو عوض کردی ولی qr/nfc توش موند
    if ( strpos( $slug_lc, 'qr' ) !== false ) {
        error_log( "LM-QR: detect_plan_type → fallback to QR by slug" );
        return 'qr';
    }

    if ( strpos( $slug_lc, 'nfc' ) !== false ) {
        error_log( "LM-QR: detect_plan_type → fallback to NFC by slug" );
        return 'nfc';
    }

    error_log( "LM-QR: detect_plan_type → no match for product {$check_id}, slug={$slug_lc}" );
    return '';
}

/**
 * حدس زدن مدت پلن (روز)
 */
function lm_guess_plan_duration_days( $product_id, $parent_id, $item, $product_name = '' ) {

    $check_id = $parent_id ? $parent_id : $product_id;
    $duration_days = 0;

    // 1) متای صریح
    $duration_days = (int) get_post_meta( $product_id, 'lm_plan_duration_days', true );
    if ( $duration_days <= 0 ) {
        $duration_days = (int) get_post_meta( $check_id, 'lm_plan_duration_days', true );
    }

    // 2) از روی اتریبیوت ورییشن
    if ( $duration_days <= 0 && is_object( $item ) && method_exists( $item, 'get_variation_attributes' ) ) {

        $attrs    = $item->get_variation_attributes();
        $attr_val = '';

        if ( ! empty( $attrs ) ) {
            $first_val = reset( $attrs );
            $attr_val  = (string) $first_val;
        }

        if ( $attr_val !== '' ) {
            $txt = lm_qr_safe_strtolower( $attr_val );

            if ( strpos( $txt, '12' ) !== false || strpos( $txt, '۱۲' ) !== false ) {
                $duration_days = 365;
            } elseif ( strpos( $txt, '3' ) !== false || strpos( $txt, '۳' ) !== false ) {
                $duration_days = 90;
            } elseif ( strpos( $txt, '1' ) !== false || strpos( $txt, '۱' ) !== false ) {
                $duration_days = 30;
            }
        }
    }

    // 3) از روی نام محصول
    if ( $duration_days <= 0 && ! empty( $product_name ) ) {
        $txt = lm_qr_safe_strtolower( $product_name );

        if ( strpos( $txt, '12' ) !== false || strpos( $txt, '۱۲' ) !== false ) {
            $duration_days = 365;
        } elseif ( strpos( $txt, '3' ) !== false || strpos( $txt, '۳' ) !== false ) {
            $duration_days = 90;
        } elseif ( strpos( $txt, '1' ) !== false || strpos( $txt, '۱' ) !== false ) {
            $duration_days = 30;
        }
    }

    // 4) fallback
    if ( $duration_days <= 0 ) {
        $duration_days = 30;
    }

    error_log( "LM-QR: guess_duration → product_id={$product_id}, parent_id={$parent_id}, days={$duration_days}" );

    return (int) $duration_days;
}

/**
 * ثبت/تمدید پلن برای یک نوع مشخص (qr یا nfc)
 */
function lm_update_user_plan_by_type( $user_id, $plan_type, $plan_name, $duration_days ) {
    if ( ! $user_id || $duration_days <= 0 ) {
        return;
    }

    $now    = current_time( 'timestamp' );
    $prefix = 'lm_' . $plan_type . '_plan_';

    $old_start   = (int) get_user_meta( $user_id, $prefix . 'start', true );
    $old_expiry  = (int) get_user_meta( $user_id, $prefix . 'expiry', true );
    $old_status  = get_user_meta( $user_id, $prefix . 'status', true );
    $renew_count = (int) get_user_meta( $user_id, $prefix . 'renewals_count', true );

    if ( $old_expiry > $now && $old_status === 'active' ) {
        $start_timestamp  = $old_start ?: $now;
        $expiry_timestamp = $old_expiry + ( $duration_days * DAY_IN_SECONDS );
    } else {
        $start_timestamp  = $now;
        $expiry_timestamp = $now + ( $duration_days * DAY_IN_SECONDS );
        $renew_count      = 0;
    }

    $renew_count++;

    update_user_meta( $user_id, $prefix . 'name',           $plan_name );
    update_user_meta( $user_id, $prefix . 'duration_days',  $duration_days );
    update_user_meta( $user_id, $prefix . 'start',          $start_timestamp );
    update_user_meta( $user_id, $prefix . 'expiry',         $expiry_timestamp );
    update_user_meta( $user_id, $prefix . 'status',         'active' );
    update_user_meta( $user_id, $prefix . 'renewals_count', $renew_count );

    error_log( "LM-QR: update_plan → user={$user_id}, type={$plan_type}, name={$plan_name}, days={$duration_days}" );

    // اگر پلن NFC فعال شد → کارت customer بساز
    if ( $plan_type === 'nfc' ) {

        $existing = get_posts( array(
            'post_type'      => 'customer',
            'author'         => $user_id,
            'posts_per_page' => 1,
            'post_status'    => array( 'publish', 'draft', 'private', 'pending' ),
            'fields'         => 'ids',
        ) );

        if ( empty( $existing ) ) {

            $user = get_userdata( $user_id );
            if ( $user ) {
                $first_name = get_user_meta( $user_id, 'first_name', true );
                $last_name  = get_user_meta( $user_id, 'last_name', true );

                if ( $first_name || $last_name ) {
                    $title = trim( $first_name . ' ' . $last_name );
                } elseif ( ! empty( $user->display_name ) ) {
                    $title = $user->display_name;
                } else {
                    $title = $user->user_login;
                }

                $post_data = array(
                    'post_title'  => sanitize_text_field( $title ),
                    'post_type'   => 'customer',
                    'post_status' => 'publish',
                    'post_author' => $user_id,
                );

                $post_id = wp_insert_post( $post_data );
                error_log( "LM-QR: customer_card_created → user={$user_id}, post_id={$post_id}" );
            }
        }
    }
}

/**
 * چک فعال بودن پلن
 */
function lm_user_has_active_plan_by_type( $plan_type, $user_id = 0 ) {
    if ( ! $user_id ) {
        $user_id = get_current_user_id();
    }
    if ( ! $user_id ) {
        return false;
    }

    $prefix = 'lm_' . $plan_type . '_plan_';

    $status = get_user_meta( $user_id, $prefix . 'status', true );
    $expiry = (int) get_user_meta( $user_id, $prefix . 'expiry', true );

    if ( $status !== 'active' ) {
        return false;
    }

    $now = current_time( 'timestamp' );
    if ( $expiry > $now ) {
        return true;
    }

    update_user_meta( $user_id, $prefix . 'status', 'expired' );
    return false;
}

function lm_user_has_active_qr_plan( $user_id = 0 ) {
    return lm_user_has_active_plan_by_type( 'qr', $user_id );
}

function lm_user_has_active_nfc_plan( $user_id = 0 ) {
    return lm_user_has_active_plan_by_type( 'nfc', $user_id );
}

/**
 * هوک روی وضعیت سفارش
 */
add_action( 'woocommerce_order_status_completed',  'lm_apply_plan_on_success_payment', 10, 1 );
add_action( 'woocommerce_order_status_processing', 'lm_apply_plan_on_success_payment', 10, 1 );

function lm_apply_plan_on_success_payment( $order_id ) {

    if ( ! $order_id ) {
        return;
    }

    $order = wc_get_order( $order_id );
    if ( ! $order ) {
        error_log( "LM-QR: apply_plan → no order for ID {$order_id}" );
        return;
    }

    $user_id = $order->get_user_id();
    if ( ! $user_id ) {
        error_log( "LM-QR: apply_plan → order {$order_id} has no user (guest checkout)" );
        return;
    }

    error_log( "LM-QR: apply_plan → start for order {$order_id}, user={$user_id}, status={$order->get_status()}" );

    foreach ( $order->get_items() as $item_id => $item ) {

        if ( ! is_object( $item ) || ! method_exists( $item, 'get_product' ) ) {
            continue;
        }

        $product = $item->get_product();
        if ( ! $product ) {
            continue;
        }

        $product_id = $product->get_id();
        $parent_id  = $product->get_parent_id();
        $check_id   = $parent_id ? $parent_id : $product_id;

        $plan_type = lm_detect_plan_type_from_product( $check_id );

        error_log( "LM-QR: apply_plan → order {$order_id}, item {$item_id}, product_id={$product_id}, parent_id={$parent_id}, plan_type={$plan_type}" );

        if ( ! $plan_type ) {
            continue;
        }

        $plan_name     = $product->get_name();
        $duration_days = lm_guess_plan_duration_days( $product_id, $parent_id, $item, $plan_name );

        if ( $duration_days <= 0 ) {
            error_log( "LM-QR: apply_plan → skip item {$item_id} (duration <= 0)" );
            continue;
        }

        lm_update_user_plan_by_type( $user_id, $plan_type, $plan_name, $duration_days );
    }

    error_log( "LM-QR: apply_plan → done for order {$order_id}" );
}
