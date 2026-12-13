{{--
    Google Tag Manager, printed once in the <head> of every public page (app.blade.php).
    Consent Mode v2: every storage type starts as "denied" and only the visitor's answer in
    the cookie notice (fs_consent cookie, CONSENT_VERSION in resources/js/lib/consent.ts)
    grants it. Later choices are sent by TrackingLoader. Tags inside the container must
    require consent: Google tags do this on their own, Custom HTML tags (e.g. Meta Pixel)
    need "Require additional consent" set to ad_storage.
--}}
<script>
    window.dataLayer = window.dataLayer || [];
    function gtag() { dataLayer.push(arguments); }
    (function () {
        var choice = null;
        try {
            var match = document.cookie.match(/(?:^|;\s*)fs_consent=([^;]*)/);
            var parsed = match ? JSON.parse(decodeURIComponent(match[1])) : null;
            if (parsed && parsed.v === 1) choice = parsed;
        } catch (e) {}
        var analytics = choice && choice.analytics === true ? 'granted' : 'denied';
        var marketing = choice && choice.marketing === true ? 'granted' : 'denied';
        gtag('consent', 'default', {
            analytics_storage: analytics,
            ad_storage: marketing,
            ad_user_data: marketing,
            ad_personalization: marketing,
            wait_for_update: 500
        });
    })();
    (function (w, d, s, l, i) {
        w[l] = w[l] || [];
        w[l].push({ 'gtm.start': new Date().getTime(), event: 'gtm.js' });
        var f = d.getElementsByTagName(s)[0], j = d.createElement(s);
        j.async = true;
        j.src = 'https://www.googletagmanager.com/gtm.js?id=' + encodeURIComponent(i);
        f.parentNode.insertBefore(j, f);
    })(window, document, 'script', 'dataLayer', @json($gtmId));
</script>
