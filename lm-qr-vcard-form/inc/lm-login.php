<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * شورت‌کد صفحه ورود مشتری:
 * [lm_customer_login]
 *
 * - اگر لاگین نیست → فرم ورود را نشان می‌دهد
 * - اگر لاگین است و customer یا admin است → ریدایرکت به داشبورد
 */
add_shortcode( 'lm_customer_login', 'lm_render_customer_login_shortcode' );

function lm_render_customer_login_shortcode() {

    $dashboard_url = home_url( '/customer-dashboard/' ); // اگر اسلاگ دیگری داری اینجا عوضش کن

    // اگر لاگین است
    if ( is_user_logged_in() ) {

        $is_admin    = current_user_can( 'manage_options' );
        $is_customer = current_user_can( 'customer' );

        // اگر ادمین یا customer است → مستقیم بفرست به داشبورد
        if ( $is_admin || $is_customer ) {
            wp_redirect( $dashboard_url );
            exit;
        }

        // اگر لاگین است ولی نه ادمین، نه customer
        return '<p style="text-align:center; padding:20px;">شما به این بخش دسترسی ندارید.</p>';
    }

    // اگر لاگین نیست → فرم ورود را نشان بده
    ob_start();
    ?>

    <style>
        @font-face {
            font-family: lmLoginFont;
            src: url(https://linkmenu.ir/wp-content/uploads/2024/01/IRANYekanX-Regular.woff);
        }

        .lm-login-wrapper *,
        .lm-login-wrapper input,
        .lm-login-wrapper button {
            font-family: lmLoginFont, sans-serif;
        }

        .lm-login-wrapper a {
            text-decoration: none;
        }

        .lm-login-body {
            background: linear-gradient(90deg,#00B8DB,#155DFC);
            padding: 20px 0;
        }

        .lm-login-main {
            width: 80%;
            margin: 10px auto;
            background: #ffffff;
            padding: 20px;
            border-radius: 20px;
            max-width: 400px;
            display: flex;
            flex-direction: column;
            align-content: center;
            justify-content: center;
            align-items: center;
            flex-wrap: wrap;
            text-align: center;
            min-height: 60vh;
        }

        .lm-login-main #loginform {
            width: 100%;
        }

        .lm-login-main #loginform input {
            display: block;
            margin: 10px auto;
            padding: 10px;
            border-radius: 10px;
            border: solid 1px #dbdbdb;
            width: 100%;
            background: #F8FAFC;
            line-height: 30px;
        }

        .lm-login-main input#wp-submit {
            background: #248fde;
            border: none;
            padding: 10px 40px;
            font-size: 18px;
            color: white;
            width: 100%;
            cursor: pointer;
        }

        .lm-login-main input#rememberme {
            display: inline;
            width: auto;
        }

        .lm-login-title {
            margin-top: 0;
            margin-bottom: 10px;
        }

        .lm-login-subtitle {
            margin-top: 0;
            margin-bottom: 20px;
        }
    </style>

    <div class="lm-login-wrapper">
        <div class="lm-login-body">
            <div id="primary" class="content-area">
                <div id="main" class="site-main lm-login-main" role="main">

                    <p class="lm-login-subtitle">به پیشخوان مدیریت کارت‌های خود خوش آمدید</p>
                    <h2 class="lm-login-title">ورود کاربری</h2>

                    <?php
                    // فرم ورود با ریدایرکت به داشبورد
                    wp_login_form( array(
                        'redirect'       => $dashboard_url,
                        'label_username' => 'نام کاربری یا ایمیل',
                        'label_password' => 'رمز عبور',
                        'label_log_in'   => 'ورود',
                    ) );
                    ?>

                </div>
            </div>
        </div>
    </div>

    <?php
    return ob_get_clean();
}
