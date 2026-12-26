@php($autre = app()->getLocale() === 'ar' ? ['fr', 'Français'] : ['ar', 'العربية'])
<a {{ $attributes->class('langue') }} href="{{ route('langue', $autre[0]) }}" lang="{{ $autre[0] }}" hreflang="{{ $autre[0] }}">{{ $autre[1] }}</a>
@if ($attributes->get('class') === 'flottant')
    <style>
        .langue.flottant { position: fixed; bottom: 16px; inset-inline-end: 16px; z-index: 2000; padding: 8px 16px; background: #fff; color: #005f5f; border: 2px solid #ffc312; border-radius: 20px; font-weight: 600; text-decoration: none; }
    </style>
@endif
