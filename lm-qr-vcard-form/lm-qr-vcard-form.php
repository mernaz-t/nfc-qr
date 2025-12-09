<?php
/**
 * Plugin Name: LM QR vCard Form
 * Description: فرم ساخت QR vCard برای کاربرانی که پلن QR فعال دارند + مدیریت پلن‌های QR/NFC و پنل ادمین. ادمین همیشه دسترسی دارد.
 * Author: Liqutech
 * Version: 2.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * ثابت‌های مسیر پلاگین
 */
if ( ! defined( 'LM_QR_PLUGIN_PATH' ) ) {
    define( 'LM_QR_PLUGIN_PATH', plugin_dir_path( __FILE__ ) );
}

/**
 * اگر خواستی از LM_QR_LIB_PATH هم استفاده بشه، اینجا تعریف می‌کنیم
 * مسیر پیش‌فرض کتابخانه phpqrcode داخل همین پلاگین.
 */
if ( ! defined( 'LM_QR_LIB_PATH' ) ) {
    define( 'LM_QR_LIB_PATH', LM_QR_PLUGIN_PATH . 'lib/phpqrcode/qrlib.php' );
}

/**
 * لود ماژول‌های داخلی
 * - مدیریت پلن‌ها (QR / NFC) و اتصال به ووکامرس
 * - پنل ادمین و شورت‌کد دیباگ
 */
require_once LM_QR_PLUGIN_PATH . 'inc/lm-plans.php';
require_once LM_QR_PLUGIN_PATH . 'inc/lm-admin.php';
require_once LM_QR_PLUGIN_PATH . 'inc/lm-dashboard.php';
require_once LM_QR_PLUGIN_PATH . 'inc/lm-login.php';

/**
 * لود کتابخانه QRCode
 * اگر در پلاگین ثابت LM_QR_LIB_PATH تعریف شده باشد، از آن استفاده می‌کنیم.
 * اگر قبلاً این تابع در جای دیگری تعریف شده باشد، دوباره تعریف نمی‌شود.
 */
if ( ! function_exists( 'lm_qr_load_qr_library' ) ) {
    function lm_qr_load_qr_library() {
        // اگر کلاس قبلاً لود شده، اوکیه
        if ( class_exists( 'QRcode' ) ) {
            return true;
        }

        // اگر ثابت مسیر تعریف شده
        if ( defined( 'LM_QR_LIB_PATH' ) ) {
            $file = LM_QR_LIB_PATH;
        } else {
            // fallback: از داخل همین پلاگین فرم
            $file = plugin_dir_path( __FILE__ ) . 'lib/phpqrcode/qrlib.php';
        }

        if ( file_exists( $file ) ) {
            require_once $file;
            return class_exists( 'QRcode' );
        }

        return false;
    }
}

/**
 * شورت‌کد:
 * [lm_qr_vcard_form]
 */
add_shortcode( 'lm_qr_vcard_form', 'lm_qr_vcard_form_shortcode' );

function lm_qr_vcard_form_shortcode() {

    ob_start();

    // باید لاگین باشد
    if ( ! is_user_logged_in() ) {
        echo '<div style="padding:15px; border:1px solid #f0ad4e; border-radius:6px; margin-bottom:15px;">';
        echo '<p style="margin:0;">برای استفاده از QR کارت ویزیت، ابتدا وارد حساب کاربری شوید و یک پلن QR خریداری کنید.</p>';
        echo '</div>';
        return ob_get_clean();
    }

    $user_id  = get_current_user_id();
    $user     = get_userdata( $user_id );
    $is_admin = current_user_can( 'manage_options' );

    // اگر ادمین نیست، نقش customer چک شود
    if ( ! $is_admin && ( ! $user || ! in_array( 'customer', (array) $user->roles, true ) ) ) {
        echo '<div style="padding:15px; border:1px solid #d9534f; border-radius:6px; margin-bottom:15px;">';
        echo '<p style="margin:0;">این بخش فقط برای کاربران با نقش <code>customer</code> فعال است.</p>';
        echo '</div>';
        return ob_get_clean();
    }

    // اگر ادمین نیست، باید حتما پلن QR فعال داشته باشد
    if ( ! $is_admin ) {

        $has_qr = false;

        if ( function_exists( 'lm_user_has_active_qr_plan' ) ) {
            $has_qr = lm_user_has_active_qr_plan( $user_id );
        }

        if ( ! $has_qr ) {
            echo '<div style="padding:15px; border:1px solid #f0ad4e; border-radius:6px; margin-bottom:15px;">';
            echo '<p style="margin-top:0;">برای استفاده از فرم ساخت QR کارت ویزیت، باید یک <strong>پلن QR فعال</strong> داشته باشید.</p>';
            echo '<p style="margin-bottom:0;">لطفاً محصول پلن QR را از لینک زیر خریداری کنید:<br><a href="https://linkmenu.ir/product/qr-contact-panel/" target="_blank" rel="noopener">پلن QR (QR Contact Panel)</a></p>';
            echo '</div>';
            return ob_get_clean();
        }
    }

    $qr_img_base64 = '';

    // اگر فرم ارسال شده
    if (
        $_SERVER['REQUEST_METHOD'] === 'POST'
        && isset( $_POST['lm_qr_vcard_nonce'] )
        && wp_verify_nonce( $_POST['lm_qr_vcard_nonce'], 'lm_qr_vcard_form' )
    ) {
        $full_name = isset( $_POST['full_name'] ) ? sanitize_text_field( $_POST['full_name'] ) : '';
        $phone     = isset( $_POST['phone'] )     ? sanitize_text_field( $_POST['phone'] )     : '';
        $email     = isset( $_POST['email'] )     ? sanitize_email(      $_POST['email'] )     : '';
        $website   = isset( $_POST['website'] )   ? esc_url_raw(        $_POST['website'] )    : '';
        $instagram = isset( $_POST['instagram'] ) ? esc_url_raw(        $_POST['instagram'] )  : '';
        $telegram  = isset( $_POST['telegram'] )  ? esc_url_raw(        $_POST['telegram'] )   : '';
        $birthday  = isset( $_POST['birthday'] )  ? sanitize_text_field( $_POST['birthday'] )  : '';
        $company   = isset( $_POST['company'] )   ? sanitize_text_field( $_POST['company'] )   : '';

        // اسم → name/family
        $name_parts = explode( ' ', trim( $full_name ) );
        $last_name  = '';
        $first_name = '';

        if ( count( $name_parts ) > 1 ) {
            $last_name  = array_pop( $name_parts );
            $first_name = implode( ' ', $name_parts );
        } else {
            $first_name = $full_name;
        }

        $vcard  = "BEGIN:VCARD\r\n";
        $vcard .= "VERSION:3.0\r\n";
        $vcard .= "N:" . $last_name . ";" . $first_name . ";;;\r\n";
        $vcard .= "FN:" . $full_name . "\r\n";

        if ( ! empty( $phone ) ) {
            $vcard .= "TEL;TYPE=CELL:" . $phone . "\r\n";
        }
        if ( ! empty( $email ) ) {
            $vcard .= "EMAIL;TYPE=INTERNET:" . $email . "\r\n";
        }
        if ( ! empty( $company ) ) {
            $vcard .= "ORG:" . $company . "\r\n";
        }
        if ( ! empty( $website ) ) {
            $vcard .= "URL:" . $website . "\r\n";
        }

        // BDAY → YYYYMMDD
        if ( ! empty( $birthday ) ) {
            $birthday           = trim( $birthday );
            $birthday_formatted = '';

            if ( preg_match( '/^\d{4}-\d{2}-\d{2}$/', $birthday ) ) {
                $birthday_formatted = str_replace( '-', '', $birthday );
            } elseif ( preg_match( '/^\d{8}$/', $birthday ) ) {
                $birthday_formatted = $birthday;
            } else {
                $timestamp = strtotime( $birthday );
                if ( $timestamp ) {
                    $birthday_formatted = date( 'Ymd', $timestamp );
                }
            }

            if ( $birthday_formatted ) {
                $vcard .= "BDAY:" . $birthday_formatted . "\r\n";
            }
        }

        if ( ! empty( $instagram ) ) {
            $vcard .= "URL;TYPE=Instagram:" . $instagram . "\r\n";
        }
        if ( ! empty( $telegram ) ) {
            $vcard .= "URL;TYPE=Telegram:" . $telegram . "\r\n";
        }

        $vcard .= "END:VCARD";

        echo '<div style="margin: 20px 0; padding: 15px; border: 1px solid #ddd; border-radius: 8px;">';

        if ( lm_qr_load_qr_library() ) {
            ob_start();
            QRcode::png( $vcard, null, QR_ECLEVEL_M, 4 );
            $image_data = ob_get_clean();

            if ( $image_data ) {
                $qr_img_base64 = 'data:image/png;base64,' . base64_encode( $image_data );

                echo '<p style="margin-top:0;">QR کارت ویزیت شما آماده است. با دوربین گوشی اسکن کنید تا به‌صورت مخاطب ذخیره شود.</p>';
                echo '<div style="text-align:center; margin-top:10px;">';
                echo '<img src="' . esc_attr( $qr_img_base64 ) . '" alt="vCard QR Code" style="max-width:260px; height:auto;" />';
                echo '</div>';
            } else {
                echo '<p style="color:red;">خطا در تولید QR Code. لطفاً دوباره تلاش کنید.</p>';
            }
        } else {
            echo '<p style="color:red; margin-top:0;">کتابخانه QR یافت نشد. لطفاً مطمئن شوید فایل <code>lib/phpqrcode/qrlib.php</code> در این پلاگین وجود دارد.</p>';
        }

        echo '</div>';
    }

    ?>
    <div style="max-width:460px;">
        <h3 style="margin-top:0; margin-bottom:10px;">ساخت QR کارت ویزیت</h3>
        <p style="margin-top:0; margin-bottom:15px; line-height:1.7;">
            فرم زیر را پر کن؛ بعد از ارسال، QR کارت ویزیتت همین‌جا نمایش داده می‌شود و با اسکن، در موبایل به‌صورت مخاطب قابل ذخیره است.
        </p>

        <?php if ( $is_admin ) : ?>
            <div style="margin-bottom:10px; padding:8px 10px; border-radius:4px; background:#f5f5f5; font-size:12px;">
                <strong>مدیر سایت:</strong> شما بدون نیاز به داشتن پلن می‌توانید این فرم را تست کنید.
            </div>
        <?php endif; ?>

        <form method="post" style="padding:15px; border:1px solid #eee; border-radius:8px;">
            <?php wp_nonce_field( 'lm_qr_vcard_form', 'lm_qr_vcard_nonce' ); ?>

            <p>
                <label for="lm_full_name">نام و نام خانوادگی *</label><br>
                <input type="text" id="lm_full_name" name="full_name" required style="width:100%;" />
            </p>

            <p>
                <label for="lm_phone">شماره تماس</label><br>
                <input type="text" id="lm_phone" name="phone" style="width:100%;" />
            </p>

            <p>
                <label for="lm_email">ایمیل</label><br>
                <input type="email" id="lm_email" name="email" style="width:100%;" />
            </p>

            <p>
                <label for="lm_website">وب‌سایت</label><br>
                <input type="url" id="lm_website" name="website" placeholder="https://example.com" style="width:100%;" />
            </p>

            <p>
                <label for="lm_instagram">اینستاگرام</label><br>
                <input type="url" id="lm_instagram" name="instagram" placeholder="https://instagram.com/..." style="width:100%;" />
            </p>

            <p>
                <label for="lm_telegram">تلگرام</label><br>
                <input type="url" id="lm_telegram" name="telegram" placeholder="https://t.me/..." style="width:100%;" />
            </p>

            <p>
                <label for="lm_birthday">تاریخ تولد</label><br>
                <input type="date" id="lm_birthday" name="birthday" style="width:100%;" placeholder="YYYY-MM-DD" />
            </p>

            <p>
                <label for="lm_company">سازمان / شرکت</label><br>
                <input type="text" id="lm_company" name="company" style="width:100%;" />
            </p>

            <p style="margin-top:15px;">
                <button type="submit" style="background:#2271b1; color:#fff; border:none; padding:8px 16px; border-radius:4px; cursor:pointer;">
                    ساخت QR کارت ویزیت
                </button>
            </p>
        </form>
    </div>
    <?php

    return ob_get_clean();
}
