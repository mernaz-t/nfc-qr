<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * منوی ادمین
 */
add_action( 'admin_menu', 'lm_add_user_plans_admin_page' );
function lm_add_user_plans_admin_page() {
    add_menu_page(
        'پلن کاربران',
        'پلن کاربران',
        'manage_options',
        'lm-user-plans',
        'lm_render_user_plans_page',
        'dashicons-id-alt',
        58
    );
}

function lm_render_user_plans_page() {
    if ( ! current_user_can( 'manage_options' ) ) {
        wp_die( 'دسترسی مجاز نیست.' );
    }

    $customers = get_users( array(
        'role__in' => array( 'customer', 'subscriber' ),
        'number'   => 9999,
    ) );

    echo '<div class="wrap"><h1>پلن کاربران</h1><br>';
    echo '<p>در این جدول وضعیت پلن‌های QR و NFC برای هر کاربر را می‌بینید. کارت (post_type=customer) فقط هنگام فعال شدن پلن NFC ساخته می‌شود.</p>';

    if ( empty( $customers ) ) {
        echo '<p>هیچ کاربری یافت نشد.</p>';
        echo '</div>';
        return;
    }

    $now = current_time( 'timestamp' );

    echo '<table class="widefat striped" style="max-width:1200px;">';
    echo '<thead>
            <tr>
                <th>کاربر</th>
                <th>ایمیل</th>
                <th>پلن QR</th>
                <th>پلن NFC</th>
                <th>کارت (customer)</th>
            </tr>
          </thead><tbody>';

    foreach ( $customers as $user ) {

        $uid     = $user->ID;
        $display = $user->display_name ?: $user->user_login;
        $email   = $user->user_email;

        // QR
        $qr_name     = get_user_meta( $uid, 'lm_qr_plan_name', true );
        $qr_expiry   = (int) get_user_meta( $uid, 'lm_qr_plan_expiry', true );
        $qr_status   = get_user_meta( $uid, 'lm_qr_plan_status', true );
        $qr_duration = (int) get_user_meta( $uid, 'lm_qr_plan_duration_days', true );
        $qr_start    = (int) get_user_meta( $uid, 'lm_qr_plan_start', true );

        $qr_start_f  = $qr_start ? date_i18n( 'Y-m-d', $qr_start ) : '-';
        $qr_expiry_f = $qr_expiry ? date_i18n( 'Y-m-d', $qr_expiry ) : '-';

        if ( $qr_expiry && $qr_expiry > $now && $qr_status === 'active' ) {
            $qr_days_left   = ceil( ( $qr_expiry - $now ) / DAY_IN_SECONDS );
            $qr_status_html = '<span style="color:green;">فعال</span>';
        } elseif ( $qr_expiry ) {
            $qr_days_left   = 0;
            $qr_status_html = '<span style="color:red;">منقضی</span>';
        } else {
            $qr_days_left   = 0;
            $qr_status_html = '<span style="color:#999;">بدون پلن</span>';
        }

        // NFC
        $nfc_name     = get_user_meta( $uid, 'lm_nfc_plan_name', true );
        $nfc_expiry   = (int) get_user_meta( $uid, 'lm_nfc_plan_expiry', true );
        $nfc_status   = get_user_meta( $uid, 'lm_nfc_plan_status', true );
        $nfc_duration = (int) get_user_meta( $uid, 'lm_nfc_plan_duration_days', true );
        $nfc_start    = (int) get_user_meta( $uid, 'lm_nfc_plan_start', true );

        $nfc_start_f  = $nfc_start ? date_i18n( 'Y-m-d', $nfc_start ) : '-';
        $nfc_expiry_f = $nfc_expiry ? date_i18n( 'Y-m-d', $nfc_expiry ) : '-';

        if ( $nfc_expiry && $nfc_expiry > $now && $nfc_status === 'active' ) {
            $nfc_days_left   = ceil( ( $nfc_expiry - $now ) / DAY_IN_SECONDS );
            $nfc_status_html = '<span style="color:green;">فعال</span>';
        } elseif ( $nfc_expiry ) {
            $nfc_days_left   = 0;
            $nfc_status_html = '<span style="color:red;">منقضی</span>';
        } else {
            $nfc_days_left   = 0;
            $nfc_status_html = '<span style="color:#999;">بدون پلن</span>';
        }

        // کارت
        $card_link = '';
        $card_post = get_posts( array(
            'post_type'      => 'customer',
            'author'         => $uid,
            'posts_per_page' => 1,
        ) );
        if ( ! empty( $card_post ) ) {
            $card_link = get_permalink( $card_post[0]->ID );
        }

        echo '<tr>';

        echo '<td>' . esc_html( $display ) . ' (ID: ' . esc_html( $uid ) . ')</td>';
        echo '<td>' . esc_html( $email ) . '</td>';

        echo '<td>';
        if ( $qr_name ) {
            echo '<strong>' . esc_html( $qr_name ) . '</strong><br>';
            echo 'مدت: ' . ( $qr_duration ? esc_html( $qr_duration ) . ' روز' : '-' ) . '<br>';
            echo 'شروع: ' . esc_html( $qr_start_f ) . '<br>';
            echo 'پایان: ' . esc_html( $qr_expiry_f ) . '<br>';
            echo 'وضعیت: ' . $qr_status_html;
            if ( $qr_days_left > 0 ) {
                echo '<br>روز باقی‌مانده: ' . esc_html( $qr_days_left );
            }
        } else {
            echo '<span style="color:#999;">بدون پلن QR</span>';
        }
        echo '</td>';

        echo '<td>';
        if ( $nfc_name ) {
            echo '<strong>' . esc_html( $nfc_name ) . '</strong><br>';
            echo 'مدت: ' . ( $nfc_duration ? esc_html( $nfc_duration ) . ' روز' : '-' ) . '<br>';
            echo 'شروع: ' . esc_html( $nfc_start_f ) . '<br>';
            echo 'پایان: ' . esc_html( $nfc_expiry_f ) . '<br>';
            echo 'وضعیت: ' . $nfc_status_html;
            if ( $nfc_days_left > 0 ) {
                echo '<br>روز باقی‌مانده: ' . esc_html( $nfc_days_left );
            }
        } else {
            echo '<span style="color:#999;">بدون پلن NFC</span>';
        }
        echo '</td>';

        echo '<td>';
        if ( $card_link ) {
            echo '<a href="' . esc_url( $card_link ) . '" class="button button-small" target="_blank">مشاهده کارت</a>';
        } else {
            echo '<span style="color:#999;">کارت ثبت نشده</span>';
        }
        echo '</td>';

        echo '</tr>';
    }

    echo '</tbody></table></div>';
}

/**
 * شورت‌کد دیباگ: [lm_plan_debug]
 */
add_shortcode( 'lm_plan_debug', function () {
    if ( ! is_user_logged_in() ) {
        return '<p>برای دیباگ پلن، ابتدا لاگین کنید.</p>';
    }

    $user_id = get_current_user_id();
    $out  = '<div style="padding:10px;border:1px solid #ddd;border-radius:6px;margin:10px 0;font-size:13px;">';
    $out .= '<strong>Debug Plan for user ID: ' . esc_html( $user_id ) . '</strong><br><br>';

    $keys = array(
        'lm_qr_plan_name',
        'lm_qr_plan_duration_days',
        'lm_qr_plan_start',
        'lm_qr_plan_expiry',
        'lm_qr_plan_status',
        'lm_qr_plan_renewals_count',
        'lm_nfc_plan_name',
        'lm_nfc_plan_duration_days',
        'lm_nfc_plan_start',
        'lm_nfc_plan_expiry',
        'lm_nfc_plan_status',
        'lm_nfc_plan_renewals_count',
    );

    foreach ( $keys as $k ) {
        $val = get_user_meta( $user_id, $k, true );
        $out .= esc_html( $k ) . ' = ' . esc_html( is_array( $val ) ? json_encode( $val ) : $val ) . '<br>';
    }

    $out .= '</div>';
    return $out;
} );
