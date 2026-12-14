@extends('mail.newsletter-layout')

@section('title', $title)
@section('preheader', $excerpt ?? $title)

@section('content')
    @if ($coverUrl)
        <tr>
            <td>
                <a href="{{ $postUrl }}"><img src="{{ $coverUrl }}" width="600" alt="" style="display: block; width: 100%; height: auto; border: 0;"></a>
            </td>
        </tr>
    @endif
    <tr>
        <td style="padding: 32px 32px 8px;">
            <p style="margin: 0 0 10px; font-size: 13px; font-weight: bold; letter-spacing: 0.04em; color: #b5520c;">
                {{ __('newsletter.post.kicker') }}@if ($dateLabel) · {{ $dateLabel }}@endif
            </p>
            <h1 style="margin: 0 0 16px; font-size: 24px; line-height: 1.25; color: #183642;">
                <a href="{{ $postUrl }}" style="color: #183642; text-decoration: none;">{{ $title }}</a>
            </h1>
            @if ($excerpt)
                <p style="margin: 0 0 28px; font-size: 16px;">{{ $excerpt }}</p>
            @endif
            <table role="presentation" cellpadding="0" cellspacing="0" style="margin-bottom: 32px;">
                <tr>
                    <td style="border-radius: 10px; background: #f47920;">
                        <a href="{{ $postUrl }}" style="display: inline-block; padding: 14px 26px; font-size: 16px; font-weight: bold; color: #10232b; text-decoration: none;">{{ __('newsletter.post.button') }}</a>
                    </td>
                </tr>
            </table>
        </td>
    </tr>
@endsection

@section('footer')
    <p style="margin: 0;">{{ __('newsletter.footer.why') }} <a href="{{ $unsubscribeUrl }}" style="color: #56666e;">{{ __('newsletter.footer.unsubscribe') }}</a></p>
@endsection
