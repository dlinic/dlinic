@extends('layouts.admin.app')

@php $isAr = app()->getLocale() === 'ar'; @endphp
@section('title', $isAr ? 'إدارة صفحة الهبوط' : 'Landing Page CMS')

@section('content')
    <div class="app-title">
        <div>
            <h1><i class="fa fa-globe"></i> {{ $isAr ? 'إدارة صفحة الهبوط (Landing Page CMS)' : 'Landing Page CMS' }}</h1>
            <p>{{ $isAr ? 'تحكم كامل في كل النصوص، الألوان، الصور، روابط المتاجر، وترتيب الأقسام بالعربية والإنجليزية.' : 'Full control over all texts, Light/Dark colors, screenshots, store links, and section ordering.' }}</p>
        </div>
        <div class="d-flex gap-2 align-items-center">
            <a href="{{ route('landing.preview') }}" target="_blank" class="btn btn-info btn-sm">
                <i class="fa fa-external-link"></i> {{ $isAr ? 'معاينة صفحة الهبوط' : 'Preview Landing Page' }}
            </a>
            @adminRoute('admin.landing-messages.index')
                <a href="{{ route('admin.landing-messages.index') }}" class="btn btn-outline-primary btn-sm">
                    <i class="fa fa-envelope"></i> {{ $isAr ? 'رسائل الزوار' : 'Contact Messages' }}
                </a>
            @endadminRoute
        </div>
    </div>

    {{-- Navigation Tabs --}}
    <ul class="nav nav-tabs mb-4" role="tablist">
        @php
            $tabs = [
                'general'        => $isAr ? 'الهوية والألوان والـ SEO' : 'Branding, Colors & SEO',
                'stores'         => $isAr ? 'روابط التحميل والتواصل' : 'App Stores & Contact',
                'hero'           => $isAr ? 'قسم البداية (Hero)' : 'Hero Section',
                'sections'       => $isAr ? 'ترتيب وإظهار الأقسام' : 'Sections Order & Visibility',
                'about_features' => $isAr ? 'فكرة المشروع والمميزات' : 'About, Stats & Features',
                'screenshots'    => $isAr ? 'صور من التطبيق (Light/Dark)' : 'App Screenshots',
                'workflow_faq'   => $isAr ? 'خطوات العمل والأسئلة الشائعة' : 'Steps, FAQ & Socials',
            ];
        @endphp
        @foreach($tabs as $key => $label)
            <li class="nav-item">
                <a class="nav-link {{ $activeTab === $key ? 'active font-weight-bold' : '' }}"
                   href="{{ route('admin.landing-page.index', ['tab' => $key]) }}">
                    {{ $label }}
                </a>
            </li>
        @endforeach
    </ul>

    {{-- TAB 1: GENERAL, BRANDING, COLORS & SEO --}}
    @if($activeTab === 'general')
        <form method="POST" action="{{ route('admin.landing-page.update-settings') }}" enctype="multipart/form-data">
            @csrf
            <input type="hidden" name="_tab" value="general">

            <div class="row">
                <div class="col-lg-8">
                    <div class="tile">
                        <h4 class="tile-title">{{ $isAr ? 'الإعدادات العامة والهوية (عربي / إنجليزي)' : 'General & Branding (AR / EN)' }}</h4>
                        <div class="row">
                            <div class="col-md-6 form-group">
                                <label>{{ $isAr ? 'اسم المشروع (عربي)' : 'Brand Name (AR)' }}</label>
                                <input type="text" name="landing_brand_name_ar" class="form-control" value="{{ $settings['landing_brand_name_ar'] }}">
                            </div>
                            <div class="col-md-6 form-group">
                                <label>{{ $isAr ? 'اسم المشروع (إنجليزي)' : 'Brand Name (EN)' }}</label>
                                <input type="text" name="landing_brand_name_en" class="form-control" dir="ltr" value="{{ $settings['landing_brand_name_en'] }}">
                            </div>
                            <div class="col-md-6 form-group">
                                <label>{{ $isAr ? 'الشعار اللفظي (عربي)' : 'Tagline (AR)' }}</label>
                                <input type="text" name="landing_tagline_ar" class="form-control" value="{{ $settings['landing_tagline_ar'] }}">
                            </div>
                            <div class="col-md-6 form-group">
                                <label>{{ $isAr ? 'الشعار اللفظي (إنجليزي)' : 'Tagline (EN)' }}</label>
                                <input type="text" name="landing_tagline_en" class="form-control" dir="ltr" value="{{ $settings['landing_tagline_en'] }}">
                            </div>
                            <div class="col-md-6 form-group">
                                <label>{{ $isAr ? 'عنوان الصفحة SEO (عربي)' : 'SEO Title (AR)' }}</label>
                                <input type="text" name="landing_meta_title_ar" class="form-control" value="{{ $settings['landing_meta_title_ar'] }}">
                            </div>
                            <div class="col-md-6 form-group">
                                <label>{{ $isAr ? 'عنوان الصفحة SEO (إنجليزي)' : 'SEO Title (EN)' }}</label>
                                <input type="text" name="landing_meta_title_en" class="form-control" dir="ltr" value="{{ $settings['landing_meta_title_en'] }}">
                            </div>
                            <div class="col-md-6 form-group">
                                <label>{{ $isAr ? 'وصف SEO (عربي)' : 'SEO Description (AR)' }}</label>
                                <textarea name="landing_meta_description_ar" rows="2" class="form-control">{{ $settings['landing_meta_description_ar'] }}</textarea>
                            </div>
                            <div class="col-md-6 form-group">
                                <label>{{ $isAr ? 'وصف SEO (إنجليزي)' : 'SEO Description (EN)' }}</label>
                                <textarea name="landing_meta_description_en" rows="2" class="form-control" dir="ltr">{{ $settings['landing_meta_description_en'] }}</textarea>
                            </div>
                            <div class="col-md-6 form-group">
                                <label>{{ $isAr ? 'وصف الفوتر (عربي)' : 'Footer About (AR)' }}</label>
                                <textarea name="landing_footer_about_ar" rows="2" class="form-control">{{ $settings['landing_footer_about_ar'] }}</textarea>
                            </div>
                            <div class="col-md-6 form-group">
                                <label>{{ $isAr ? 'وصف الفوتر (إنجليزي)' : 'Footer About (EN)' }}</label>
                                <textarea name="landing_footer_about_en" rows="2" class="form-control" dir="ltr">{{ $settings['landing_footer_about_en'] }}</textarea>
                            </div>
                            <div class="col-md-6 form-group">
                                <label>{{ $isAr ? 'حقوق الملكية (عربي)' : 'Copyright (AR)' }}</label>
                                <input type="text" name="landing_footer_copyright_ar" class="form-control" value="{{ $settings['landing_footer_copyright_ar'] }}">
                            </div>
                            <div class="col-md-6 form-group">
                                <label>{{ $isAr ? 'حقوق الملكية (إنجليزي)' : 'Copyright (EN)' }}</label>
                                <input type="text" name="landing_footer_copyright_en" class="form-control" dir="ltr" value="{{ $settings['landing_footer_copyright_en'] }}">
                            </div>
                            <div class="col-md-6 form-group">
                                <label>{{ $isAr ? 'رابط سياسة الخصوصية' : 'Privacy Policy URL' }}</label>
                                <input type="text" name="landing_privacy_url" class="form-control" dir="ltr" value="{{ $settings['landing_privacy_url'] }}">
                            </div>
                            <div class="col-md-6 form-group">
                                <label>{{ $isAr ? 'رابط الشروط والأحكام' : 'Terms URL' }}</label>
                                <input type="text" name="landing_terms_url" class="form-control" dir="ltr" value="{{ $settings['landing_terms_url'] }}">
                            </div>
                            <div class="col-md-6 form-group">
                                <label>{{ $isAr ? 'رابط سياسة الاسترداد' : 'Refund Policy URL' }}</label>
                                <input type="text" name="landing_refund_url" class="form-control" dir="ltr" value="{{ $settings['landing_refund_url'] }}">
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-lg-4">
                    <div class="tile">
                        <h4 class="tile-title">{{ $isAr ? 'الحالة والوضع الافتراضي' : 'Status & Default Theme' }}</h4>
                        <div class="form-group">
                            <div class="custom-control custom-switch">
                                <input type="hidden" name="landing_enabled" value="0">
                                <input type="checkbox" class="custom-control-input" id="landingEnabledSwitch" name="landing_enabled" value="1" @checked($settings['landing_enabled'] == '1')>
                                <label class="custom-control-label font-weight-bold" for="landingEnabledSwitch">{{ $isAr ? 'تفعيل صفحة الهبوط على /' : 'Enable Landing Page on /' }}</label>
                            </div>
                            <small class="text-muted d-block mt-1">{{ $isAr ? 'عند التعطيل، يرى زوار المتصفح صفحة app-only.' : 'When disabled, web visitors see the app-only page.' }}</small>
                        </div>

                        <div class="form-group">
                            <label>{{ $isAr ? 'الوضع الافتراضي للصفحة' : 'Default Theme Mode' }}</label>
                            <select name="landing_default_theme" class="form-control">
                                <option value="light" @selected($settings['landing_default_theme'] === 'light')>{{ $isAr ? 'الوضع النهاري (Light)' : 'Light Mode' }}</option>
                                <option value="dark" @selected($settings['landing_default_theme'] === 'dark')>{{ $isAr ? 'الوضع الليلي (Dark)' : 'Dark Mode' }}</option>
                            </select>
                        </div>

                        <hr>
                        <h5 class="mb-3">{{ $isAr ? 'ألوان التطبيق (Light & Dark)' : 'App Palette (Light & Dark)' }}</h5>
                        <div class="row">
                            <div class="col-6 form-group">
                                <label class="small">Primary</label>
                                <input type="color" name="landing_color_primary" class="form-control p-1" value="{{ $settings['landing_color_primary'] }}">
                            </div>
                            <div class="col-6 form-group">
                                <label class="small">Primary Hover</label>
                                <input type="color" name="landing_color_primary_hover" class="form-control p-1" value="{{ $settings['landing_color_primary_hover'] }}">
                            </div>
                            <div class="col-6 form-group">
                                <label class="small">Accent (Teal)</label>
                                <input type="color" name="landing_color_accent" class="form-control p-1" value="{{ $settings['landing_color_accent'] }}">
                            </div>
                            <div class="col-6 form-group">
                                <label class="small">Light BG</label>
                                <input type="color" name="landing_color_bg_light" class="form-control p-1" value="{{ $settings['landing_color_bg_light'] }}">
                            </div>
                            <div class="col-6 form-group">
                                <label class="small">Light Card</label>
                                <input type="color" name="landing_color_card_light" class="form-control p-1" value="{{ $settings['landing_color_card_light'] }}">
                            </div>
                            <div class="col-6 form-group">
                                <label class="small">Light Text</label>
                                <input type="color" name="landing_color_text_light" class="form-control p-1" value="{{ $settings['landing_color_text_light'] }}">
                            </div>
                            <div class="col-6 form-group">
                                <label class="small">Dark BG</label>
                                <input type="color" name="landing_color_bg_dark" class="form-control p-1" value="{{ $settings['landing_color_bg_dark'] }}">
                            </div>
                            <div class="col-6 form-group">
                                <label class="small">Dark Card</label>
                                <input type="color" name="landing_color_card_dark" class="form-control p-1" value="{{ $settings['landing_color_card_dark'] }}">
                            </div>
                            <div class="col-6 form-group">
                                <label class="small">Dark Text</label>
                                <input type="color" name="landing_color_text_dark" class="form-control p-1" value="{{ $settings['landing_color_text_dark'] }}">
                            </div>
                        </div>

                        <hr>
                        <div class="form-group">
                            <label>{{ $isAr ? 'شعار الموقع (Light)' : 'Logo (Light)' }}</label>
                            <input type="file" name="landing_logo_path" class="form-control-file" accept="image/*">
                            @if(!empty($settings['landing_logo_path']))
                                <img src="{{ asset($settings['landing_logo_path']) }}" alt="Logo" class="mt-2" style="max-height: 44px;">
                            @endif
                        </div>
                        <div class="form-group">
                            <label>{{ $isAr ? 'شعار الموقع (Dark)' : 'Logo (Dark)' }}</label>
                            <input type="file" name="landing_logo_dark_path" class="form-control-file" accept="image/*">
                        </div>
                    </div>
                </div>
            </div>

            <div class="d-flex justify-content-between align-items-center mb-4">
                <button type="submit" class="btn btn-primary btn-lg">
                    <i class="fa fa-save"></i> {{ $isAr ? 'حفظ الإعدادات' : 'Save Settings' }}
                </button>
            </div>
        </form>

        <form method="POST" action="{{ route('admin.landing-page.reset-defaults') }}" data-on-submit="return confirm({{ Js::from((string) ($isAr ? 'استعادة الألوان والنصوص الافتراضية؟' : 'Restore default settings?')) }})">
            @csrf
            <input type="hidden" name="_tab" value="general">
            <button type="submit" class="btn btn-outline-secondary btn-sm">
                <i class="fa fa-undo"></i> {{ $isAr ? 'استعادة الألوان والإعدادات الافتراضية' : 'Restore Default Settings' }}
            </button>
        </form>
    @endif

    {{-- TAB 2: STORES & CONTACT --}}
    @if($activeTab === 'stores')
        <form method="POST" action="{{ route('admin.landing-page.update-settings') }}">
            @csrf
            <input type="hidden" name="_tab" value="stores">
            <div class="row">
                <div class="col-md-6">
                    <div class="tile">
                        <h4 class="tile-title">{{ $isAr ? 'روابط تحميل التطبيق (المتاجر)' : 'App Download Links' }}</h4>
                        <div class="form-group">
                            <div class="custom-control custom-switch mb-2">
                                <input type="hidden" name="landing_google_play_enabled" value="0">
                                <input type="checkbox" class="custom-control-input" id="gpSwitch" name="landing_google_play_enabled" value="1" @checked($settings['landing_google_play_enabled'] == '1')>
                                <label class="custom-control-label font-weight-bold" for="gpSwitch">Google Play</label>
                            </div>
                            <input type="url" name="landing_google_play_url" class="form-control" dir="ltr" value="{{ $settings['landing_google_play_url'] }}" placeholder="https://play.google.com/store/apps/details?id=...">
                        </div>

                        <div class="form-group">
                            <div class="custom-control custom-switch mb-2">
                                <input type="hidden" name="landing_app_store_enabled" value="0">
                                <input type="checkbox" class="custom-control-input" id="asSwitch" name="landing_app_store_enabled" value="1" @checked($settings['landing_app_store_enabled'] == '1')>
                                <label class="custom-control-label font-weight-bold" for="asSwitch">App Store</label>
                            </div>
                            <input type="url" name="landing_app_store_url" class="form-control" dir="ltr" value="{{ $settings['landing_app_store_url'] }}" placeholder="https://apps.apple.com/app/...">
                        </div>

                        <div class="form-group">
                            <div class="custom-control custom-switch mb-2">
                                <input type="hidden" name="landing_direct_apk_enabled" value="0">
                                <input type="checkbox" class="custom-control-input" id="apkSwitch" name="landing_direct_apk_enabled" value="1" @checked($settings['landing_direct_apk_enabled'] == '1')>
                                <label class="custom-control-label font-weight-bold" for="apkSwitch">{{ $isAr ? 'رابط تحميل مباشر APK (اختياري)' : 'Direct APK Link (Optional)' }}</label>
                            </div>
                            <input type="url" name="landing_direct_apk_url" class="form-control" dir="ltr" value="{{ $settings['landing_direct_apk_url'] }}" placeholder="https://...">
                        </div>
                    </div>
                </div>

                <div class="col-md-6">
                    <div class="tile">
                        <h4 class="tile-title">{{ $isAr ? 'بيانات التواصل والبريد الإلكتروني' : 'Contact & Email Settings' }}</h4>
                        <div class="form-group">
                            <label>{{ $isAr ? 'البريد الإلكتروني الرسمي للتطبيق' : 'Official App Email' }}</label>
                            <input type="email" name="landing_contact_email" class="form-control" dir="ltr" value="{{ $settings['landing_contact_email'] }}">
                        </div>
                        <div class="form-group">
                            <label>{{ $isAr ? 'رقم الهاتف' : 'Phone Number' }}</label>
                            <input type="text" name="landing_contact_phone" class="form-control" dir="ltr" value="{{ $settings['landing_contact_phone'] }}">
                        </div>
                        <div class="form-group">
                            <label>{{ $isAr ? 'رقم الواتساب (اختياري)' : 'WhatsApp Number (Optional)' }}</label>
                            <input type="text" name="landing_contact_whatsapp" class="form-control" dir="ltr" value="{{ $settings['landing_contact_whatsapp'] }}">
                        </div>
                        <div class="row">
                            <div class="col-md-6 form-group">
                                <label>{{ $isAr ? 'العنوان (عربي)' : 'Address (AR)' }}</label>
                                <input type="text" name="landing_contact_address_ar" class="form-control" value="{{ $settings['landing_contact_address_ar'] }}">
                            </div>
                            <div class="col-md-6 form-group">
                                <label>{{ $isAr ? 'العنوان (إنجليزي)' : 'Address (EN)' }}</label>
                                <input type="text" name="landing_contact_address_en" class="form-control" dir="ltr" value="{{ $settings['landing_contact_address_en'] }}">
                            </div>
                        </div>
                        <div class="form-group">
                            <div class="custom-control custom-switch">
                                <input type="hidden" name="landing_contact_form_enabled" value="0">
                                <input type="checkbox" class="custom-control-input" id="contactFormSwitch" name="landing_contact_form_enabled" value="1" @checked($settings['landing_contact_form_enabled'] == '1')>
                                <label class="custom-control-label font-weight-bold" for="contactFormSwitch">{{ $isAr ? 'تفعيل نموذج التواصل (حفظ الرسائل في لوحة السوبر أدمن)' : 'Enable Contact Form' }}</label>
                            </div>
                        </div>

                        <hr>
                        <h5 class="mb-3">{{ $isAr ? 'الشات بوت التفاعلي (للأطباء والعيادات)' : 'Interactive Chatbot (Doctors & Clinics)' }}</h5>
                        <div class="form-group">
                            <div class="custom-control custom-switch">
                                <input type="hidden" name="landing_chatbot_enabled" value="0">
                                <input type="checkbox" class="custom-control-input" id="chatbotSwitch" name="landing_chatbot_enabled" value="1" @checked(($settings['landing_chatbot_enabled'] ?? '1') == '1')>
                                <label class="custom-control-label font-weight-bold" for="chatbotSwitch">{{ $isAr ? 'تفعيل الشات بوت في صفحة الهبوط' : 'Enable Landing Page Chatbot' }}</label>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 form-group">
                                <label>{{ $isAr ? 'رسالة الترحيب (عربي)' : 'Welcome Message (AR)' }}</label>
                                <textarea name="landing_chatbot_welcome_ar" rows="2" class="form-control">{{ $settings['landing_chatbot_welcome_ar'] ?? '' }}</textarea>
                            </div>
                            <div class="col-md-6 form-group">
                                <label>{{ $isAr ? 'رسالة الترحيب (إنجليزي)' : 'Welcome Message (EN)' }}</label>
                                <textarea name="landing_chatbot_welcome_en" rows="2" class="form-control" dir="ltr">{{ $settings['landing_chatbot_welcome_en'] ?? '' }}</textarea>
                            </div>
                            <div class="col-md-6 form-group">
                                <label>{{ $isAr ? 'رد خطوات إضافة عيادة (عربي)' : 'Add Clinic Reply (AR)' }}</label>
                                <textarea name="landing_chatbot_add_clinic_ar" rows="3" class="form-control">{{ $settings['landing_chatbot_add_clinic_ar'] ?? '' }}</textarea>
                            </div>
                            <div class="col-md-6 form-group">
                                <label>{{ $isAr ? 'رد خطوات إضافة عيادة (إنجليزي)' : 'Add Clinic Reply (EN)' }}</label>
                                <textarea name="landing_chatbot_add_clinic_en" rows="3" class="form-control" dir="ltr">{{ $settings['landing_chatbot_add_clinic_en'] ?? '' }}</textarea>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <button type="submit" class="btn btn-primary btn-lg"><i class="fa fa-save"></i> {{ $isAr ? 'حفظ الروابط وبيانات التواصل' : 'Save Links & Contact' }}</button>
        </form>
    @endif

    {{-- TAB 3: HERO SECTION --}}
    @if($activeTab === 'hero')
        <form method="POST" action="{{ route('admin.landing-page.update-settings') }}" enctype="multipart/form-data">
            @csrf
            <input type="hidden" name="_tab" value="hero">
            <div class="tile">
                <h4 class="tile-title">{{ $isAr ? 'محتوى قسم البداية (Hero Section)' : 'Hero Section Content' }}</h4>
                <div class="row">
                    <div class="col-md-6 form-group">
                        <label>{{ $isAr ? 'الشارة العلوية (عربي)' : 'Top Badge (AR)' }}</label>
                        <input type="text" name="landing_hero_badge_ar" class="form-control" value="{{ $settings['landing_hero_badge_ar'] }}">
                    </div>
                    <div class="col-md-6 form-group">
                        <label>{{ $isAr ? 'الشارة العلوية (إنجليزي)' : 'Top Badge (EN)' }}</label>
                        <input type="text" name="landing_hero_badge_en" class="form-control" dir="ltr" value="{{ $settings['landing_hero_badge_en'] }}">
                    </div>
                    <div class="col-md-6 form-group">
                        <label>{{ $isAr ? 'العنوان الرئيسي (عربي)' : 'Main Headline (AR)' }}</label>
                        <input type="text" name="landing_hero_title_ar" class="form-control" value="{{ $settings['landing_hero_title_ar'] }}">
                    </div>
                    <div class="col-md-6 form-group">
                        <label>{{ $isAr ? 'العنوان الرئيسي (إنجليزي)' : 'Main Headline (EN)' }}</label>
                        <input type="text" name="landing_hero_title_en" class="form-control" dir="ltr" value="{{ $settings['landing_hero_title_en'] }}">
                    </div>
                    <div class="col-md-6 form-group">
                        <label>{{ $isAr ? 'الوصف الفرعي (عربي)' : 'Subtitle (AR)' }}</label>
                        <textarea name="landing_hero_subtitle_ar" rows="3" class="form-control">{{ $settings['landing_hero_subtitle_ar'] }}</textarea>
                    </div>
                    <div class="col-md-6 form-group">
                        <label>{{ $isAr ? 'الوصف الفرعي (إنجليزي)' : 'Subtitle (EN)' }}</label>
                        <textarea name="landing_hero_subtitle_en" rows="3" class="form-control" dir="ltr">{{ $settings['landing_hero_subtitle_en'] }}</textarea>
                    </div>
                    <div class="col-md-3 form-group">
                        <label>{{ $isAr ? 'زر أساسي (عربي)' : 'Primary CTA (AR)' }}</label>
                        <input type="text" name="landing_hero_primary_cta_ar" class="form-control" value="{{ $settings['landing_hero_primary_cta_ar'] }}">
                    </div>
                    <div class="col-md-3 form-group">
                        <label>{{ $isAr ? 'زر أساسي (إنجليزي)' : 'Primary CTA (EN)' }}</label>
                        <input type="text" name="landing_hero_primary_cta_en" class="form-control" dir="ltr" value="{{ $settings['landing_hero_primary_cta_en'] }}">
                    </div>
                    <div class="col-md-3 form-group">
                        <label>{{ $isAr ? 'زر ثانوي (عربي)' : 'Secondary CTA (AR)' }}</label>
                        <input type="text" name="landing_hero_secondary_cta_ar" class="form-control" value="{{ $settings['landing_hero_secondary_cta_ar'] }}">
                    </div>
                    <div class="col-md-3 form-group">
                        <label>{{ $isAr ? 'زر ثانوي (إنجليزي)' : 'Secondary CTA (EN)' }}</label>
                        <input type="text" name="landing_hero_secondary_cta_en" class="form-control" dir="ltr" value="{{ $settings['landing_hero_secondary_cta_en'] }}">
                    </div>
                    <div class="col-md-6 form-group">
                        <label>{{ $isAr ? 'صورة شاشة Hero (الوضع النهاري Light)' : 'Hero Mockup Image (Light)' }}</label>
                        <input type="file" name="landing_hero_image_light" class="form-control-file" accept="image/*">
                        @if(!empty($settings['landing_hero_image_light']))
                            <img src="{{ asset($settings['landing_hero_image_light']) }}" alt="Hero Light" class="mt-2 rounded border" style="max-height: 180px;">
                        @endif
                    </div>
                    <div class="col-md-6 form-group">
                        <label>{{ $isAr ? 'صورة شاشة Hero (الوضع الليلي Dark)' : 'Hero Mockup Image (Dark)' }}</label>
                        <input type="file" name="landing_hero_image_dark" class="form-control-file" accept="image/*">
                        @if(!empty($settings['landing_hero_image_dark']))
                            <img src="{{ asset($settings['landing_hero_image_dark']) }}" alt="Hero Dark" class="mt-2 rounded border" style="max-height: 180px;">
                        @endif
                    </div>
                </div>
            </div>
            <button type="submit" class="btn btn-primary btn-lg"><i class="fa fa-save"></i> {{ $isAr ? 'حفظ قسم البداية' : 'Save Hero Section' }}</button>
        </form>
    @endif

    {{-- TAB 4: SECTIONS VISIBILITY & ORDER + HEADINGS --}}
    @if($activeTab === 'sections')
        @php
            $sectionLabels = [
                'hero' => $isAr ? 'قسم البداية (Hero)' : 'Hero Section',
                'stats' => $isAr ? 'شريط الإحصائيات (Stats)' : 'Statistics Bar',
                'about' => $isAr ? 'فكرة المشروع (About)' : 'About Project',
                'comparison' => $isAr ? 'مقارنة قبل وبعد دلينيك (Before & After)' : 'Before & After Comparison',
                'features' => $isAr ? 'المميزات (للمريض والطبيب)' : 'Features (Patient & Doctor)',
                'roi' => $isAr ? 'حاسبة العائد للعيادة (ROI Calculator)' : 'Clinic ROI Calculator',
                'screenshots' => $isAr ? 'معرض صور التطبيق (Screenshots)' : 'App Screenshots',
                'steps' => $isAr ? 'كيف يعمل التطبيق (Steps)' : 'How It Works',
                'packages' => $isAr ? 'الباقات والخطط (Packages)' : 'Packages Preview',
                'faq' => $isAr ? 'الأسئلة الشائعة (FAQ)' : 'FAQ',
                'contact' => $isAr ? 'نموذج التواصل والإيميل (Contact)' : 'Contact & Email',
                'cta' => $isAr ? 'دعوة التحميل الختامية (Bottom CTA)' : 'Bottom Download CTA',
            ];
        @endphp
        <form method="POST" action="{{ route('admin.landing-page.update-settings') }}">
            @csrf
            <input type="hidden" name="_tab" value="sections">

            <div class="tile mb-4">
                <h4 class="tile-title">{{ $isAr ? 'إظهار وإخفاء وترتيب أقسام صفحة الهبوط' : 'Sections Visibility & Ordering' }}</h4>
                <div class="table-responsive">
                    <table class="table table-bordered">
                        <thead class="thead-light">
                            <tr>
                                <th>{{ $isAr ? 'القسم' : 'Section' }}</th>
                                <th style="width: 150px;">{{ $isAr ? 'الترتيب' : 'Order' }}</th>
                                <th style="width: 150px;">{{ $isAr ? 'إظهار في الصفحة' : 'Visible' }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($sections as $key => $cfg)
                                <tr>
                                    <td class="font-weight-bold">{{ $sectionLabels[$key] ?? $key }}</td>
                                    <td>
                                        <input type="number" name="sections[{{ $key }}][order]" class="form-control form-control-sm" value="{{ $cfg['order'] }}" min="1" max="20">
                                    </td>
                                    <td>
                                        <div class="custom-control custom-switch">
                                            <input type="hidden" name="sections[{{ $key }}][visible]" value="0">
                                            <input type="checkbox" class="custom-control-input" id="secVis_{{ $key }}" name="sections[{{ $key }}][visible]" value="1" @checked($cfg['visible'])>
                                            <label class="custom-control-label" for="secVis_{{ $key }}">{{ $cfg['visible'] ? ($isAr ? 'ظاهر' : 'Visible') : ($isAr ? 'مخفي' : 'Hidden') }}</label>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="tile">
                <h4 class="tile-title">{{ $isAr ? 'عناوين الأقسام (عربي / إنجليزي)' : 'Section Headings (AR / EN)' }}</h4>
                <div class="row">
                    @foreach(['features', 'screenshots', 'steps', 'packages', 'faq', 'contact', 'cta'] as $sec)
                        <div class="col-md-6 form-group">
                            <label>{{ strtoupper($sec) }} — {{ $isAr ? 'العنوان (عربي)' : 'Title (AR)' }}</label>
                            <input type="text" name="landing_{{ $sec }}_title_ar" class="form-control" value="{{ $settings['landing_' . $sec . '_title_ar'] }}">
                        </div>
                        <div class="col-md-6 form-group">
                            <label>{{ strtoupper($sec) }} — {{ $isAr ? 'العنوان (إنجليزي)' : 'Title (EN)' }}</label>
                            <input type="text" name="landing_{{ $sec }}_title_en" class="form-control" dir="ltr" value="{{ $settings['landing_' . $sec . '_title_en'] }}">
                        </div>
                        <div class="col-md-6 form-group">
                            <label>{{ strtoupper($sec) }} — {{ $isAr ? 'الوصف الفرعي (عربي)' : 'Subtitle (AR)' }}</label>
                            <input type="text" name="landing_{{ $sec }}_subtitle_ar" class="form-control" value="{{ $settings['landing_' . $sec . '_subtitle_ar'] }}">
                        </div>
                        <div class="col-md-6 form-group">
                            <label>{{ strtoupper($sec) }} — {{ $isAr ? 'الوصف الفرعي (إنجليزي)' : 'Subtitle (EN)' }}</label>
                            <input type="text" name="landing_{{ $sec }}_subtitle_en" class="form-control" dir="ltr" value="{{ $settings['landing_' . $sec . '_subtitle_en'] }}">
                        </div>
                    @endforeach
                </div>
            </div>

            <button type="submit" class="btn btn-primary btn-lg"><i class="fa fa-save"></i> {{ $isAr ? 'حفظ ترتيب وعناوين الأقسام' : 'Save Sections Config' }}</button>
        </form>
    @endif

    {{-- TAB 5: ABOUT, STATS & FEATURES --}}
    @if($activeTab === 'about_features')
        <form method="POST" action="{{ route('admin.landing-page.update-settings') }}" class="mb-4">
            @csrf
            <input type="hidden" name="_tab" value="about_features">
            <div class="tile">
                <h4 class="tile-title">{{ $isAr ? 'قسم فكرة المشروع (About Dlinic)' : 'About Project Section' }}</h4>
                <div class="row">
                    <div class="col-md-6 form-group">
                        <label>{{ $isAr ? 'الشارة (عربي)' : 'Badge (AR)' }}</label>
                        <input type="text" name="landing_about_badge_ar" class="form-control" value="{{ $settings['landing_about_badge_ar'] }}">
                    </div>
                    <div class="col-md-6 form-group">
                        <label>{{ $isAr ? 'الشارة (إنجليزي)' : 'Badge (EN)' }}</label>
                        <input type="text" name="landing_about_badge_en" class="form-control" dir="ltr" value="{{ $settings['landing_about_badge_en'] }}">
                    </div>
                    <div class="col-md-6 form-group">
                        <label>{{ $isAr ? 'العنوان (عربي)' : 'Title (AR)' }}</label>
                        <input type="text" name="landing_about_title_ar" class="form-control" value="{{ $settings['landing_about_title_ar'] }}">
                    </div>
                    <div class="col-md-6 form-group">
                        <label>{{ $isAr ? 'العنوان (إنجليزي)' : 'Title (EN)' }}</label>
                        <input type="text" name="landing_about_title_en" class="form-control" dir="ltr" value="{{ $settings['landing_about_title_en'] }}">
                    </div>
                    <div class="col-md-6 form-group">
                        <label>{{ $isAr ? 'شرح فكرة المشروع (عربي)' : 'Description (AR)' }}</label>
                        <textarea name="landing_about_description_ar" rows="3" class="form-control">{{ $settings['landing_about_description_ar'] }}</textarea>
                    </div>
                    <div class="col-md-6 form-group">
                        <label>{{ $isAr ? 'شرح فكرة المشروع (إنجليزي)' : 'Description (EN)' }}</label>
                        <textarea name="landing_about_description_en" rows="3" class="form-control" dir="ltr">{{ $settings['landing_about_description_en'] }}</textarea>
                    </div>
                    <div class="col-md-6 form-group">
                        <label>{{ $isAr ? 'نقطة تميز (عربي)' : 'Highlight (AR)' }}</label>
                        <input type="text" name="landing_about_highlight_ar" class="form-control" value="{{ $settings['landing_about_highlight_ar'] }}">
                    </div>
                    <div class="col-md-6 form-group">
                        <label>{{ $isAr ? 'نقطة تميز (إنجليزي)' : 'Highlight (EN)' }}</label>
                        <input type="text" name="landing_about_highlight_en" class="form-control" dir="ltr" value="{{ $settings['landing_about_highlight_en'] }}">
                    </div>
                </div>
                <button type="submit" class="btn btn-primary"><i class="fa fa-save"></i> {{ $isAr ? 'حفظ فكرة المشروع' : 'Save About Section' }}</button>
            </div>
        </form>

        @include('admin.landing_page._items_manager', [
            'sectionKey' => 'stat',
            'tabKey' => 'about_features',
            'sectionTitle' => $isAr ? 'بطاقات الإحصائيات (Stats)' : 'Statistics Cards',
            'sectionHint' => $isAr ? 'العنوان = الرقم (مثل +500)، العنوان الفرعي = الوصف.' : 'Title = Number (e.g. 500+), Subtitle = Label.',
            'sectionItems' => $items['stat'],
            'hasIcon' => true,
            'hasSubtitle' => true,
            'hasDescription' => false,
        ])

        @include('admin.landing_page._items_manager', [
            'sectionKey' => 'feature_patient',
            'tabKey' => 'about_features',
            'sectionTitle' => $isAr ? 'مميزات المريض (Patient Features)' : 'Patient Features',
            'sectionItems' => $items['feature_patient'],
            'hasIcon' => true,
        ])

        @include('admin.landing_page._items_manager', [
            'sectionKey' => 'feature_doctor',
            'tabKey' => 'about_features',
            'sectionTitle' => $isAr ? 'مميزات الطبيب والعيادة (Doctor & Clinic Features)' : 'Doctor & Clinic Features',
            'sectionItems' => $items['feature_doctor'],
            'hasIcon' => true,
        ])
    @endif

    {{-- TAB 6: SCREENSHOTS --}}
    @if($activeTab === 'screenshots')
        @include('admin.landing_page._items_manager', [
            'sectionKey' => 'screenshot',
            'tabKey' => 'screenshots',
            'sectionTitle' => $isAr ? 'معرض صور التطبيق (Light & Dark)' : 'App Screenshots Gallery (Light & Dark)',
            'sectionHint' => $isAr ? 'ارفع صورة للوضع النهاري وأخرى للوضع الليلي، لتتبدل تلقائياً عند تغيير الثيم في صفحة الهبوط.' : 'Upload Light & Dark images for each screen; they switch automatically with the theme toggle.',
            'sectionItems' => $items['screenshot'],
            'hasImage' => true,
        ])
    @endif

    {{-- TAB 7: WORKFLOW, FAQ & SOCIALS --}}
    @if($activeTab === 'workflow_faq')
        @include('admin.landing_page._items_manager', [
            'sectionKey' => 'step',
            'tabKey' => 'workflow_faq',
            'sectionTitle' => $isAr ? 'خطوات العمل (How It Works)' : 'How It Works Steps',
            'sectionItems' => $items['step'],
            'hasIcon' => true,
        ])

        @include('admin.landing_page._items_manager', [
            'sectionKey' => 'faq',
            'tabKey' => 'workflow_faq',
            'sectionTitle' => $isAr ? 'الأسئلة الشائعة (FAQ)' : 'Frequently Asked Questions',
            'sectionItems' => $items['faq'],
        ])

        @include('admin.landing_page._items_manager', [
            'sectionKey' => 'social_link',
            'tabKey' => 'workflow_faq',
            'sectionTitle' => $isAr ? 'روابط التواصل الاجتماعي (Social Links)' : 'Social Media Links',
            'sectionItems' => $items['social_link'],
            'hasIcon' => true,
            'hasLink' => true,
            'hasDescription' => false,
        ])
    @endif
@endsection
