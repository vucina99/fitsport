@extends('mail.newsletter-layout')

@section('title', __('newsletter.confirm.subject'))
@section('preheader', __('newsletter.confirm.preheader'))

@section('content')
    <tr>
        <td style="padding: 36px 32px 8px;">
            <h1 style="margin: 0 0 16px; font-size: 24px; line-height: 1.25; color: #183642;">{{ __('newsletter.confirm.title') }}</h1>
            <p style="margin: 0 0 28px; font-size: 16px;">{{ __('newsletter.confirm.body') }}</p>
            <table role="presentation" cellpadding="0" cellspacing="0">
                <tr>
                    <td style="border-radius: 10px; background: #f47920;">
                        <a href="{{ $confirmUrl }}" style="display: inline-block; padding: 14px 26px; font-size: 16px; font-weight: bold; color: #10232b; text-decoration: none;">{{ __('newsletter.confirm.button') }}</a>
                    </td>
                </tr>
            </table>
            <p style="margin: 24px 0 0; font-size: 13px; color: #56666e;">{{ __('newsletter.confirm.expires', ['days' => $days]) }}</p>
            <p style="margin: 8px 0 28px; font-size: 13px; color: #56666e; word-break: break-all;"><a href="{{ $confirmUrl }}" style="color: #b5520c;">{{ $confirmUrl }}</a></p>
        </td>
    </tr>
@endsection

@section('footer')
    <p style="margin: 0;">{{ __('newsletter.confirm.ignore') }}</p>
@endsection
