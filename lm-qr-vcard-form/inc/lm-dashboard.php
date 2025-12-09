<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * شورت‌کد داشبورد کاربر:
 * [lm_customer_dashboard]
 */
add_shortcode( 'lm_customer_dashboard', 'lm_render_customer_dashboard_shortcode' );

function lm_render_customer_dashboard_shortcode() {

    // دسترسی: فقط customer و admin
    if ( ! is_user_logged_in() ) {
        wp_redirect( home_url( '/customer-login2/' ) );
        exit;
    }

    $is_admin    = current_user_can( 'manage_options' );
    $is_customer = current_user_can( 'customer' );

    if ( ! $is_admin && ! $is_customer ) {
        return '<p style="text-align:center; padding:20px;">این بخش فقط برای مشتریان لینک‌منو در دسترس است.</p>';
    }

    $current_user = wp_get_current_user();
    $display_name = $current_user->display_name ?: $current_user->user_login;

    // حروف اول اسم
    $parts    = preg_split( '/\s+/', trim( $display_name ) );
    $initials = '';
    if ( is_array( $parts ) ) {
        foreach ( $parts as $p ) {
            if ( function_exists( 'mb_substr' ) ) {
                $initials .= mb_substr( $p, 0, 1 );
            } else {
                $initials .= substr( $p, 0, 1 );
            }
        }
    }
    if ( function_exists( 'mb_substr' ) ) {
        $initials = mb_substr( $initials, 0, 2 );
    } else {
        $initials = substr( $initials, 0, 2 );
    }

    /**
     * اطلاعات پلن‌های QR و NFC
     */
    $user_id = $current_user->ID;
    $now_ts  = current_time( 'timestamp' );

    // پلن QR
    $qr_name     = get_user_meta( $user_id, 'lm_qr_plan_name', true );
    $qr_expiry   = (int) get_user_meta( $user_id, 'lm_qr_plan_expiry', true );
    $qr_status   = get_user_meta( $user_id, 'lm_qr_plan_status', true );
    $qr_duration = (int) get_user_meta( $user_id, 'lm_qr_plan_duration_days', true );
    $qr_start    = (int) get_user_meta( $user_id, 'lm_qr_plan_start', true );

    $qr_start_f   = $qr_start ? date_i18n( 'Y-m-d', $qr_start ) : '-';
    $qr_expiry_f  = $qr_expiry ? date_i18n( 'Y-m-d', $qr_expiry ) : '-';
    $qr_days_left = 0;
    $qr_status_label = 'بدون پلن QR';
    $qr_status_color = '#999999';

    if ( $qr_expiry && $qr_status === 'active' && $qr_expiry > $now_ts ) {
        $qr_days_left    = ceil( ( $qr_expiry - $now_ts ) / DAY_IN_SECONDS );
        $qr_status_label = 'فعال';
        $qr_status_color = '#16a34a';
    } elseif ( $qr_expiry ) {
        $qr_status_label = 'منقضی';
        $qr_status_color = '#dc2626';
    }

    // پلن NFC
    $nfc_name     = get_user_meta( $user_id, 'lm_nfc_plan_name', true );
    $nfc_expiry   = (int) get_user_meta( $user_id, 'lm_nfc_plan_expiry', true );
    $nfc_status   = get_user_meta( $user_id, 'lm_nfc_plan_status', true );
    $nfc_duration = (int) get_user_meta( $user_id, 'lm_nfc_plan_duration_days', true );
    $nfc_start    = (int) get_user_meta( $user_id, 'lm_nfc_plan_start', true );

    $nfc_start_f   = $nfc_start ? date_i18n( 'Y-m-d', $nfc_start ) : '-';
    $nfc_expiry_f  = $nfc_expiry ? date_i18n( 'Y-m-d', $nfc_expiry ) : '-';
    $nfc_days_left = 0;
    $nfc_status_label = 'بدون پلن NFC';
    $nfc_status_color = '#999999';

    if ( $nfc_expiry && $nfc_status === 'active' && $nfc_expiry > $now_ts ) {
        $nfc_days_left    = ceil( ( $nfc_expiry - $now_ts ) / DAY_IN_SECONDS );
        $nfc_status_label = 'فعال';
        $nfc_status_color = '#16a34a';
    } elseif ( $nfc_expiry ) {
        $nfc_status_label = 'منقضی';
        $nfc_status_color = '#dc2626';
    }

    $has_active_qr   = ( $qr_status === 'active' && $qr_expiry > $now_ts );
    $has_active_nfc  = ( $nfc_status === 'active' && $nfc_expiry > $now_ts );
    $any_active_plan = $has_active_qr || $has_active_nfc;

    ob_start();
    ?>

    <style>
        html {
            scroll-behavior: smooth;
        }
        .lm-dashboard-wrapper {
            background: #f1f5f9;
            font-family: 'Vazirmatn', sans-serif;
            margin: 0 auto;
            padding: 0;
        }
        .lm-dashboard-inner {
            display: grid;
            grid-template-columns: 240px 1fr;
            max-width: 1400px;
            margin: 20px auto;
            background: #ffffff;
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 8px 20px rgba(0,0,0,0.06);
            border: 1px solid #e2e8f0;
        }
        .lm-sidebar {
            background: #ffffff;
            border-left: 1px solid #e5e7eb;
            padding: 24px 18px;
            display: flex;
            flex-direction: column;
            gap: 22px;
        }
        .lm-sidebar-brand {
            font-weight: 800;
            font-size: 18px;
            color: #334155;
        }
        .lm-sidebar ul { list-style: none; padding: 0; margin: 0;}
        .lm-sidebar ul li a {
            display: block;
            padding: 10px 12px;
            border-radius: 10px;
            margin: 4px 0;
            color: #334155;
            font-size: 15px;
            transition: 0.2s;
            text-decoration: none;
        }
        .lm-sidebar ul li a.active {
            background: #3b82f6;
            color: #fff;
            font-weight: 600;
        }
        .lm-sidebar ul li a:hover { background: #e2e8f0; }
        .lm-logout {
            margin-top: auto;
            font-size: 14px;
            padding: 10px;
            border-radius: 10px;
            color: #dc2626;
            background: #fee2e2;
            text-align: center;
            text-decoration: none;
            display: block;
        }
        .lm-main { padding: 28px; }
        .lm-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 16px;
        }
        .lm-header-user {
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .lm-avatar {
            width: 48px;
            height: 48px;
            border-radius: 50%;
            background: #3b82f6;
            color: #fff;
            font-size: 18px;
            font-weight: 700;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .lm-header-actions a,
        .lm-header-actions button {
            border: 1px solid #93c5fd;
            background: #fff;
            color: #2563eb;
            padding: 8px 14px;
            border-radius: 8px;
            cursor: pointer;
            font-size: 14px;
            transition: .2s;
            text-decoration: none;
            display: inline-block;
            margin-inline-start: 4px;
        }
        .lm-header-actions a:hover,
        .lm-header-actions button:hover {
            background: #eff6ff;
        }
        .lm-grid-2 {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 20px;
            margin-top: 24px;
        }
        .lm-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 16px 20px;
        }
        .lm-card-title {
            font-size: 16px;
            font-weight: 700;
            margin-bottom: 8px;
        }
        .lm-stats-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 14px;
            margin-top: 16px;
        }
        .lm-stat {
            background: #f8fafc;
            padding: 14px;
            border-radius: 10px;
            text-align: center;
            border: 1px solid #e2e8f0;
        }
        .lm-stat-value {
            font-size: 18px;
            font-weight: 700;
            margin-top: 4px;
        }
        .lm-activities {
            list-style: none;
            padding: 0;
            margin-top: 12px;
        }
        .lm-activity {
            background: #f8fafc;
            padding: 12px;
            border-radius: 10px;
            border: 1px solid #e2e8f0;
            margin-bottom: 8px;
            display: flex;
            justify-content: space-between;
            font-size: 14px;
        }
        .lm-cards-list {
            margin-top: 16px;
            list-style: none;
            padding: 0;
        }
        .lm-card-item {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            padding: 14px;
            margin-bottom: 10px;
            border-radius: 10px;
        }
        .lm-card-item a {
            color: #2563eb;
            font-size: 14px;
            margin-right: 10px;
            text-decoration: none;
        }
        .lm-badge-plan {
            display: inline-block;
            padding: 2px 8px;
            border-radius: 999px;
            font-size: 11px;
            margin-top: 4px;
        }
        @media (max-width: 900px) {
            .lm-dashboard-inner {
                grid-template-columns: 1fr;
            }
            .lm-grid-2 {
                grid-template-columns: 1fr;
            }
            .lm-stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }
    </style>

    <div class="lm-dashboard-wrapper">
        <div class="lm-dashboard-inner">

            <!-- سایدبار -->
            <aside class="lm-sidebar">
                <div class="lm-sidebar-brand">لینک‌منو</div>

                <ul>
                    <li><a class="active" href="#lm-dashboard-top">داشبورد</a></li>
                    <li><a href="#lm-cards-section">کارت‌های من</a></li>
                    <li><a href="#lm-activities-section">فعالیت‌ها</a></li>
                    <li><a href="#lm-stats-section">آمار کلی</a></li>
                    <li><a href="<?php echo esc_url( home_url( '/customer-qr-settings' ) ); ?>">تنظیمات QR و NFC</a></li>
                </ul>

                <a class="lm-logout" href="<?php echo esc_url( wp_logout_url( home_url( '/customer-login2/' ) ) ); ?>">
                    خروج از حساب
                </a>
            </aside>

            <!-- بخش اصلی -->
            <main class="lm-main" id="lm-dashboard-top">

                <!-- هدر -->
                <div class="lm-header">
                    <div class="lm-header-user">
                        <div class="lm-avatar"><?php echo esc_html( $initials ); ?></div>
                        <div>
                            <h3 style="margin:0;"><?php echo esc_html( $display_name ); ?>، خوش آمدید 👋</h3>
                            <?php if ( $any_active_plan ) : ?>
                                <small style="color:#16a34a;">حداقل یک پلن فعال دارید.</small>
                            <?php else : ?>
                                <small style="color:#dc2626;">در حال حاضر هیچ پلن فعالی ندارید.</small>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="lm-header-actions">
                        <a href="<?php echo esc_url( get_edit_profile_url( $user_id ) ); ?>">ویرایش پروفایل</a>
                        <a href="<?php echo esc_url( home_url( '/customer-qr-settings' ) ); ?>">QR و NFC</a>
                        <a href="#">نمایش پروفایل</a>
                    </div>
                </div>

                <!-- آمار -->
                <div class="lm-grid-2" id="lm-stats-section">

                    <div class="lm-card">
                        <div class="lm-card-title">آمار کلی</div>

                        <div class="lm-stats-grid">
                            <div class="lm-stat">
                                مخاطبان جدید
                                <div class="lm-stat-value">۱۲۳</div>
                            </div>

                            <div class="lm-stat">
                                اشتراک‌گذاری
                                <div class="lm-stat-value">۴۵۶</div>
                            </div>

                            <div class="lm-stat">
                                لینک کلیک‌ها
                                <div class="lm-stat-value">۱۲۸۹</div>
                            </div>

                            <div class="lm-stat">
                                بازدید کل
                                <div class="lm-stat-value">۲۳۴۵</div>
                            </div>
                        </div>
                    </div>

                    <!-- پروفایل + پلن‌ها -->
                    <div class="lm-card">
                        <div class="lm-card-title">مشخصات حساب</div>

                        <p><strong><?php echo esc_html( $display_name ); ?></strong></p>

                        <!-- پلن QR -->
                        <div style="margin-top:8px;">
                            <strong>پلن QR:</strong>
                            <?php if ( $qr_name ) : ?>
                                <div><?php echo esc_html( $qr_name ); ?></div>
                                <div style="margin-top:4px;">
                                    مدت:
                                    <?php echo $qr_duration ? esc_html( $qr_duration ) . ' روز' : 'نامشخص'; ?>
                                    <br>
                                    شروع: <?php echo esc_html( $qr_start_f ); ?><br>
                                    پایان: <?php echo esc_html( $qr_expiry_f ); ?><br>
                                    وضعیت:
                                    <span class="lm-badge-plan" style="background:rgba(22,163,74,0.08);color:<?php echo esc_attr( $qr_status_color ); ?>;">
                                        <?php echo esc_html( $qr_status_label ); ?>
                                    </span>
                                    <?php if ( $qr_days_left > 0 ) : ?>
                                        <br>روز باقی‌مانده: <?php echo esc_html( $qr_days_left ); ?>
                                    <?php endif; ?>
                                </div>
                            <?php else : ?>
                                <div style="margin-top:4px; color:#64748b;">
                                    شما هنوز هیچ پلن QR فعالی ندارید.
                                    <br>
                                    <a href="https://linkmenu.ir/product/qr-contact-panel/" target="_blank" rel="noopener" style="color:#2563eb; font-size:13px;">
                                        خرید پلن QR (QR Contact Panel)
                                    </a>
                                </div>
                            <?php endif; ?>
                        </div>

                        <hr style="margin:12px 0; border:none; border-top:1px solid #e5e7eb;">

                        <!-- پلن NFC -->
                        <div>
                            <strong>پلن NFC:</strong>
                            <?php if ( $nfc_name ) : ?>
                                <div><?php echo esc_html( $nfc_name ); ?></div>
                                <div style="margin-top:4px;">
                                    مدت:
                                    <?php echo $nfc_duration ? esc_html( $nfc_duration ) . ' روز' : 'نامشخص'; ?>
                                    <br>
                                    شروع: <?php echo esc_html( $nfc_start_f ); ?><br>
                                    پایان: <?php echo esc_html( $nfc_expiry_f ); ?><br>
                                    وضعیت:
                                    <span class="lm-badge-plan" style="background:rgba(22,163,74,0.08);color:<?php echo esc_attr( $nfc_status_color ); ?>;">
                                        <?php echo esc_html( $nfc_status_label ); ?>
                                    </span>
                                    <?php if ( $nfc_days_left > 0 ) : ?>
                                        <br>روز باقی‌مانده: <?php echo esc_html( $nfc_days_left ); ?>
                                    <?php endif; ?>
                                </div>
                            <?php else : ?>
                                <div style="margin-top:4px; color:#64748b;">
                                    شما هنوز هیچ پلن NFC فعالی ندارید.
                                    <br>
                                    <a href="https://linkmenu.ir/product/nfc-card/" target="_blank" rel="noopener" style="color:#2563eb; font-size:13px;">
                                        خرید کارت NFC (NFC Card)
                                    </a>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- فعالیت‌ها + کارت ها -->
                <div class="lm-grid-2" style="margin-top:22px;">

                    <!-- فعالیت‌ها -->
                    <div class="lm-card" id="lm-activities-section">
                        <div class="lm-card-title">فعالیت‌های اخیر</div>

                        <?php
                        global $wpdb;
                        $activities_table = $wpdb->prefix . 'linkmenu_activity';

                        $activities = array();
                        if ( $wpdb->get_var( $wpdb->prepare( "SHOW TABLES LIKE %s", $activities_table ) ) === $activities_table ) {
                            $activities = $wpdb->get_results(
                                $wpdb->prepare(
                                    "SELECT * FROM {$activities_table} WHERE user_id = %d ORDER BY created_at DESC LIMIT 10",
                                    $user_id
                                )
                            );
                        }

                        if ( $activities ) :
                        ?>
                        <ul class="lm-activities">
                            <?php foreach ( $activities as $act ) : ?>
                                <li class="lm-activity">
                                    <span>
                                        <?php
                                        switch ( $act->type ) {
                                            case 'profile_view':
                                                echo 'بازدید پروفایل';
                                                break;
                                            case 'qr_view':
                                                echo 'نمایش QR';
                                                break;
                                            case 'link_click':
                                                echo 'کلیک لینک';
                                                break;
                                            case 'contact_save':
                                                echo 'ذخیره مخاطب';
                                                break;
                                            default:
                                                echo 'فعالیت';
                                                break;
                                        }
                                        ?>
                                    </span>

                                    <span>
                                        <?php
                                        $created_ts = strtotime( $act->created_at );
                                        if ( $created_ts ) {
                                            echo esc_html( human_time_diff( $created_ts, current_time( 'timestamp' ) ) ) . ' پیش';
                                        }
                                        ?>
                                    </span>
                                </li>
                            <?php endforeach; ?>
                        </ul>

                        <?php else : ?>

                        <p>هنوز فعالیتی ثبت نشده است.</p>

                        <?php endif; ?>

                    </div>

                    <!-- کارت‌های من از CPT -->
                    <div class="lm-card" id="lm-cards-section">
                        <div class="lm-card-title">کارت‌های من</div>

                        <ul class="lm-cards-list">
                            <?php
                            $args = array(
                                'post_type'      => 'customer',
                                'author'         => $user_id,
                                'posts_per_page' => -1,
                            );

                            $customer_posts = new WP_Query( $args );

                            if ( $customer_posts->have_posts() ) :
                                while ( $customer_posts->have_posts() ) :
                                    $customer_posts->the_post();
                            ?>
                                <li class="lm-card-item">
                                    <strong><?php the_title(); ?></strong><br>
                                    <a href="<?php the_permalink(); ?>">مشاهده</a>
                                    <a href="<?php echo esc_url( get_edit_post_link() ); ?>">ویرایش</a>
                                </li>

                            <?php
                                endwhile;
                                wp_reset_postdata();
                            else :
                            ?>
                                <li class="lm-card-item">
                                    هیچ کارتی ثبت نشده است.
                                </li>
                            <?php endif; ?>
                        </ul>
                    </div>
                </div>

            </main>
        </div>
    </div>

    <?php
    return ob_get_clean();
}
