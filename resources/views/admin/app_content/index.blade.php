@extends('layouts.admin.app')

@section('title', __('admin.app_content.title'))

@section('content')
    <style>
        .ac-wrap { max-width: 1100px; }
        .ac-tabs { display: inline-flex; gap: 4px; padding: 4px; background: #eef2f7; border-radius: 12px; margin-bottom: 18px; }
        .ac-tabs a { padding: 8px 18px; border-radius: 9px; font-weight: 700; font-size: 14px; color: #52637a; text-decoration: none; }
        .ac-tabs a.active { background: #fff; color: #0875d1; box-shadow: 0 1px 3px rgba(15, 23, 42, .12); }
        .ac-note { display: flex; gap: 10px; align-items: flex-start; padding: 12px 14px; border-radius: 12px; background: #f0f7ff; color: #24476b; font-size: 13px; margin-bottom: 16px; }
        .ac-note .material-symbols-outlined { font-size: 20px; color: #0875d1; }
        .ac-field { background: #fff; border: 1px solid #e3e9f1; border-radius: 14px; padding: 16px 18px; margin-bottom: 14px; }
        .ac-field__head { display: flex; align-items: center; justify-content: space-between; gap: 10px; margin-bottom: 12px; }
        .ac-field__title { font-weight: 800; font-size: 15px; color: #0b172a; margin: 0; }
        .ac-badge { font-size: 11px; font-weight: 700; padding: 3px 10px; border-radius: 999px; background: #eef2f7; color: #52637a; }
        .ac-badge--custom { background: #e6f6ee; color: #137a48; }
        .ac-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; }
        @media (max-width: 860px) { .ac-grid { grid-template-columns: 1fr; } }
        .ac-lang { font-size: 12px; font-weight: 700; color: #52637a; margin-bottom: 6px; display: block; }
        .ac-field .form-control { border-radius: 10px; font-size: 14px; border-color: #d6dfea; }
        .ac-field textarea.form-control { resize: vertical; min-height: 0; line-height: 1.6; }
        .ac-field .form-control::placeholder { color: #9aa8ba; }
        .ac-actions { position: sticky; bottom: 0; background: linear-gradient(to top, #f5f7fb 70%, rgba(245, 247, 251, 0)); padding: 14px 0 6px; display: flex; justify-content: flex-end; }
        .ac-actions .btn { border-radius: 10px; padding: 9px 22px; font-weight: 700; }
    </style>

    <div class="app-title">
        <div>
            <h1><span class="material-symbols-outlined align-middle">edit_note</span> {{ __('admin.app_content.title') }}</h1>
            <p>{{ __('admin.app_content.subtitle') }}</p>
        </div>
    </div>

    <div class="ac-wrap">
        <nav class="ac-tabs">
            <a href="{{ route('admin.app-content.index', ['group' => 'welcome']) }}" class="{{ $group === 'welcome' ? 'active' : '' }}">{{ __('admin.app_content.tab_welcome') }}</a>
            <a href="{{ route('admin.app-content.index', ['group' => 'clinic']) }}" class="{{ $group === 'clinic' ? 'active' : '' }}">{{ __('admin.app_content.tab_clinic') }}</a>
            <a href="{{ route('admin.app-content.index', ['group' => 'platform']) }}" class="{{ $group === 'platform' ? 'active' : '' }}">{{ __('admin.app_content.tab_platform') }}</a>
        </nav>

        <div class="ac-note">
            <span class="material-symbols-outlined">info</span>
            <div>
                {{ __('admin.app_content.hint_empty') }}
                @if ($group === 'clinic')
                    <br>{{ __('admin.app_content.hint_new_clinics') }}
                    <br>{{ __('admin.app_content.hint_placeholders') }}
                @elseif ($group === 'platform')
                    <br>{{ __('admin.app_content.hint_platform') }}
                @endif
            </div>
        </div>

        @if ($errors->any())
            <div class="alert alert-danger">{{ $errors->first() }}</div>
        @endif

        <form method="POST" action="{{ route('admin.app-content.update') }}">
            @csrf
            <input type="hidden" name="group" value="{{ $group }}">

            @foreach ($fields as $key => [$fieldGroup, $type, $labelAr, $labelEn])
                @php
                    $isCustom = trim($values[$key]['ar'] ?? '') !== '' || trim($values[$key]['en'] ?? '') !== '';
                    $rows = match ($type) { 'line' => 1, 'lines' => 6, default => match ($fieldGroup) { 'platform' => 16, 'clinic' => 5, default => 2 } };
                @endphp
                <div class="ac-field">
                    <div class="ac-field__head">
                        <h3 class="ac-field__title">{{ app()->getLocale() === 'ar' ? $labelAr : $labelEn }}</h3>
                        <span class="ac-badge {{ $isCustom ? 'ac-badge--custom' : '' }}">{{ $isCustom ? __('admin.app_content.custom') : __('admin.app_content.built_in') }}</span>
                    </div>
                    <div class="ac-grid">
                        @foreach (['ar' => __('admin.app_content.arabic'), 'en' => __('admin.app_content.english')] as $locale => $localeLabel)
                            @php
                                $name = "content[{$key}][{$locale}]";
                                $value = old("content.{$key}.{$locale}", $values[$key][$locale] ?? '');
                                $placeholder = \Illuminate\Support\Str::limit($builtIn[$key][$locale] ?? '', 400);
                            @endphp
                            <div>
                                <label class="ac-lang" for="f-{{ $key }}-{{ $locale }}">{{ $localeLabel }}</label>
                                @if ($type === 'line')
                                    <input type="text" id="f-{{ $key }}-{{ $locale }}" name="{{ $name }}" value="{{ $value }}" maxlength="{{ \App\Services\AppContentService::maxLength($key) }}"
                                           class="form-control" dir="{{ $locale === 'ar' ? 'rtl' : 'ltr' }}" placeholder="{{ $placeholder }}">
                                @else
                                    <textarea id="f-{{ $key }}-{{ $locale }}" name="{{ $name }}" rows="{{ $rows }}" maxlength="{{ \App\Services\AppContentService::maxLength($key) }}"
                                              class="form-control" dir="{{ $locale === 'ar' ? 'rtl' : 'ltr' }}" placeholder="{{ $placeholder }}">{{ $value }}</textarea>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>
            @endforeach

            @adminRoute('admin.app-content.update')
                <div class="ac-actions">
                    <button type="submit" class="btn btn-primary">{{ __('admin.app_content.save') }}</button>
                </div>
            @endadminRoute
        </form>
    </div>
@endsection
