<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\AppVersion;
use App\Models\BlockedPhone;
use App\Models\InAppBanner;
use App\Models\PlatformBroadcast;
use App\Models\PlatformPaymentGateway;
use App\Models\PlatformSetting;
use App\Models\PushNotificationTemplate;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;

class PlatformSettingSeeder extends Seeder
{
    /**
     * Run the platform-level seeders.
     */
    public function run(): void
    {
        $admin = User::first();

        // 1. Platform Settings
        $settings = [
            'platform_name'              => 'منصة دلينيك الطبية - Dlinic',
            'support_phone'              => '01015949894',
            'support_email'              => 'support@dlinic.com',
            'mobile_maintenance_mode'    => '0',
            'mobile_maintenance_message' => 'نعمل حالياً على إجراء تحديثات دورية لتحسين أداء واستقرار النظام. يرجى المحاولة بعد قليل.',
            'default_currency'           => 'EGP',
            'terms_url'                  => 'https://dlinic.com/terms',
            'privacy_url'                => 'https://dlinic.com/privacy',
        ];

        foreach ($settings as $key => $value) {
            PlatformSetting::updateOrCreate(
                ['key' => $key],
                ['value' => $value]
            );
        }

        // 2. Platform Payment Gateways (Paymob SaaS owner configuration)
        PlatformPaymentGateway::updateOrCreate(
            ['gateway_name' => 'paymob'],
            [
                'is_active'              => true,
                'mode'                   => 'test',
                'api_key'                => 'ZXlKaGJHY2lPaUpTVXpVeE5pSXNJblI1Y0NJNklrcFhWQ0o5LmV5SjBlWEFpT2lKbGJtNWxkQ0lzSW1saGRDSTZNVGN5TmpFMU9UYzJOU3dpYVhOeklqb2laWGh3YVhKbGN5SXNJbTVoYldVaU9pSmthV3hwYm1salgyTnZZbXh2Ym1Wa0lpd2lhWE4wSWpvaU1EUXdOelE1TURVaWZRLkFEZXhSZGFL',
                'integration_id_card'    => '4289100',
                'integration_id_wallet'  => '4289101',
                'iframe_id'              => '841200',
                'hmac_secret'            => 'B4839210984ABFC82910FE98321094AA',
                'currency'               => 'EGP',
                'extra_settings'         => [
                    'allow_installments' => false,
                    'cash_on_delivery'   => true,
                    'instapay_enabled'   => true,
                ],
            ]
        );

        // 3. App Versions (Client App Lifecycle Management)
        $versions = [
            [
                'platform'              => 'android',
                'app_type'              => 'unified',
                'min_supported_version' => '1.0.0',
                'latest_version'        => '1.2.0',
                'is_force_update'       => false,
                'google_play_url'       => 'https://play.google.com/store/apps/details?id=com.dlinic.patient',
                'update_title'          => 'تحديث جديد لتطبيق دلينيك (نسخة 1.2.0)',
                'update_message'        => 'أضفنا ميزة حجز استشارات الفيديو عن بُعد، ومتابعة الروشتات والتحاليل الطبية لحظياً مع تحسينات في استقرار الحجز.',
                'is_active'             => true,
            ],
            [
                'platform'              => 'ios',
                'app_type'              => 'unified',
                'min_supported_version' => '1.0.0',
                'latest_version'        => '1.2.0',
                'is_force_update'       => false,
                'app_store_url'         => 'https://apps.apple.com/app/id1658492000',
                'update_title'          => 'تحديث دلينيك الجديد على App Store',
                'update_message'        => 'تحسينات في الأداء وتصميم شاشة تفاصيل الموعد والدفع الإلكتروني السلس.',
                'is_active'             => true,
            ],
        ];

        foreach ($versions as $ver) {
            AppVersion::updateOrCreate(
                ['platform' => $ver['platform'], 'app_type' => $ver['app_type']],
                $ver
            );
        }

        // 4. In-App Mobile Promotional & Educational Banners
        $banners = [
            [
                'title'            => 'استشارات الفيديو الطبية عن بُعد',
                'subtitle'         => 'تواصل مباشرة مع نخبة من الاستشاريين المعتمدين من منزلك بأعلى معايير الخصوصية.',
                'badge_text'       => 'خدمة جديدة',
                'image_path'       => '/images/banners/telemedicine_banner.svg',
                'link_type'        => 'route',
                'link_action'      => 'teleconsultation',
                'background_color' => '#0284C7',
                'display_order'    => 1,
                'is_active'        => true,
                'start_date'       => Carbon::now()->subMonths(1),
                'end_date'         => Carbon::now()->addMonths(6),
            ],
            [
                'title'            => 'فحص دوري وتقييم نمو الأطفال',
                'subtitle'         => 'متابعة منحنيات النمو وجدول التطعيمات الإضافية لحديثي الولادة.',
                'badge_text'       => 'خصم 20%',
                'image_path'       => '/images/banners/pediatric_banner.svg',
                'link_type'        => 'route',
                'link_action'      => 'clinic.booking',
                'background_color' => '#0D9488',
                'display_order'    => 2,
                'is_active'        => true,
                'start_date'       => Carbon::now()->subMonths(1),
                'end_date'         => Carbon::now()->addMonths(6),
            ],
            [
                'title'            => 'متجر المستلزمات والأجهزة الطبية',
                'subtitle'         => 'أجهزة قياس الضغط، موازين الحرارة، وأجهزة النيبولايزر بتوصيل فوري.',
                'badge_text'       => 'توصيل منزلي',
                'image_path'       => '/images/banners/store_banner.svg',
                'link_type'        => 'route',
                'link_action'      => 'clinic.store',
                'background_color' => '#7C3AED',
                'display_order'    => 3,
                'is_active'        => true,
                'start_date'       => Carbon::now()->subMonths(1),
                'end_date'         => Carbon::now()->addMonths(6),
            ],
        ];

        foreach ($banners as $bData) {
            InAppBanner::updateOrCreate(
                ['title' => $bData['title']],
                $bData
            );
        }

        // 5. Push Notification Templates
        PushNotificationTemplate::seedDefaultTemplates();

        $extraTemplates = [
            [
                'trigger_key'     => 'appointment_confirmed',
                'name'            => 'تأكيد حجز الموعد للمريض',
                'title_template'  => 'تم تأكيد موعدك لدى {clinic_name}',
                'body_template'   => 'أهلاً {patient_name}، تم تأكيد حجز كشفك بنجاح مع {doctor_name} يوم {date} الساعة {time}.',
                'target_audience' => 'patient',
                'variables_hint'  => '{patient_name}, {doctor_name}, {clinic_name}, {time}, {date}',
                'is_active'       => true,
            ],
            [
                'trigger_key'     => 'lab_report_ready',
                'name'            => 'اعتماد نتيجة التحليل المعملي',
                'title_template'  => 'نتيجة التحاليل الطبية جاهزة للاطلاع',
                'body_template'   => 'عزيزي {patient_name}، تم اعتماد نتيجة تحليل {test_name} من قِبل {clinic_name}. يمكنك الاطلاع عليها الآن.',
                'target_audience' => 'patient',
                'variables_hint'  => '{patient_name}, {clinic_name}, {test_name}',
                'is_active'       => true,
            ],
            [
                'trigger_key'     => 'prescription_issued',
                'name'            => 'إصدار الروشتة الطبية الإلكترونية',
                'title_template'  => 'تم إصدار الروشتة الطبية المعتمدة',
                'body_template'   => 'قام {doctor_name} بإصدار روشتتك الطبية. يمكنك استعراض الجرعات والأدوية عبر التطبيق.',
                'target_audience' => 'patient',
                'variables_hint'  => '{patient_name}, {doctor_name}, {clinic_name}',
                'is_active'       => true,
            ],
        ];

        foreach ($extraTemplates as $tpl) {
            PushNotificationTemplate::updateOrCreate(
                ['trigger_key' => $tpl['trigger_key']],
                $tpl
            );
        }

        // 6. Platform Broadcasts
        PlatformBroadcast::updateOrCreate(
            ['title' => 'إطلاق خدمة الملف الطبي الشامل والروشتات الإلكترونية'],
            [
                'user_id'         => $admin?->id,
                'message'         => 'يسعدنا إعلامكم بتوفر ميزة استعراض نتائج التحاليل والروشتات الطبية المعتمدة ومشاركتها مع طبيبك بسهولة عبر تطبيق دلينيك.',
                'target_audience' => 'all',
                'clinic_id'       => null,
                'platform'        => 'all',
                'tokens_count'    => 280,
                'status'          => 'completed',
                'metadata'        => [
                    'campaign' => 'feature_launch_medical_records',
                    'priority' => 'normal',
                ],
            ]
        );

        // 7. Blocked Phones (Security Audit Seed)
        BlockedPhone::updateOrCreate(
            ['phone' => '01000000000'],
            [
                'reason'     => 'تجاوز الحد الأقصى لمحاولات طلب OTP ورسائل مشبوهة',
                'blocked_by' => $admin?->id,
                'expires_at' => Carbon::now()->addMonths(6),
            ]
        );
    }
}

