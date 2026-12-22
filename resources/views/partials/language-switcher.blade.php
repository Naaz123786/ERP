{{--
    Site-wide language switcher.
    The chosen language is stored in the "googtrans" cookie (path=/), so every page opens in it.
    Google's translate script is only loaded once a non-English language is chosen, so English
    users never send page content to Google.
--}}
@php
    $swLanguages = [
        'Indian languages' => [
            'hi' => ['हिन्दी', 'Hindi'], 'bn' => ['বাংলা', 'Bengali'], 'te' => ['తెలుగు', 'Telugu'], 'mr' => ['मराठी', 'Marathi'],
            'ta' => ['தமிழ்', 'Tamil'], 'ur' => ['اردو', 'Urdu'], 'gu' => ['ગુજરાતી', 'Gujarati'], 'kn' => ['ಕನ್ನಡ', 'Kannada'],
            'ml' => ['മലയാളം', 'Malayalam'], 'or' => ['ଓଡ଼ିଆ', 'Odia'], 'pa' => ['ਪੰਜਾਬੀ', 'Punjabi'], 'as' => ['অসমীয়া', 'Assamese'],
            'mai' => ['मैथिली', 'Maithili'], 'sa' => ['संस्कृतम्', 'Sanskrit'], 'ne' => ['नेपाली', 'Nepali'], 'sd' => ['سنڌي', 'Sindhi'],
            'kok' => ['कोंकणी', 'Konkani'], 'doi' => ['डोगरी', 'Dogri'], 'bho' => ['भोजपुरी', 'Bhojpuri'], 'mni-Mtei' => ['ꯃꯤꯇꯩꯂꯣꯟ', 'Manipuri'],
            'gom' => ['कोंकणी (गोवा)', 'Goan Konkani'], 'sat' => ['ᱥᱟᱱᱛᱟᱲᱤ', 'Santali'], 'lus' => ['Mizo ṭawng', 'Mizo'],
        ],
        'All languages' => [
            'af' => ['Afrikaans', 'Afrikaans'], 'sq' => ['Shqip', 'Albanian'], 'am' => ['አማርኛ', 'Amharic'], 'ar' => ['العربية', 'Arabic'],
            'hy' => ['Հայերեն', 'Armenian'], 'ay' => ['Aymar aru', 'Aymara'], 'az' => ['Azərbaycan', 'Azerbaijani'], 'bm' => ['Bamanankan', 'Bambara'],
            'eu' => ['Euskara', 'Basque'], 'be' => ['Беларуская', 'Belarusian'], 'bs' => ['Bosanski', 'Bosnian'], 'bg' => ['Български', 'Bulgarian'],
            'my' => ['မြန်မာ', 'Burmese'], 'ca' => ['Català', 'Catalan'], 'ceb' => ['Cebuano', 'Cebuano'], 'ny' => ['Chichewa', 'Chichewa'],
            'zh-CN' => ['简体中文', 'Chinese (Simplified)'], 'zh-TW' => ['繁體中文', 'Chinese (Traditional)'], 'co' => ['Corsu', 'Corsican'],
            'hr' => ['Hrvatski', 'Croatian'], 'cs' => ['Čeština', 'Czech'], 'da' => ['Dansk', 'Danish'], 'dv' => ['ދިވެހި', 'Dhivehi'],
            'nl' => ['Nederlands', 'Dutch'], 'eo' => ['Esperanto', 'Esperanto'], 'et' => ['Eesti', 'Estonian'], 'ee' => ['Eʋegbe', 'Ewe'],
            'tl' => ['Filipino', 'Filipino'], 'fi' => ['Suomi', 'Finnish'], 'fr' => ['Français', 'French'], 'fy' => ['Frysk', 'Frisian'],
            'gl' => ['Galego', 'Galician'], 'ka' => ['ქართული', 'Georgian'], 'de' => ['Deutsch', 'German'], 'el' => ['Ελληνικά', 'Greek'],
            'gn' => ['Avañeʼẽ', 'Guarani'], 'ht' => ['Kreyòl ayisyen', 'Haitian Creole'], 'ha' => ['Hausa', 'Hausa'], 'haw' => ['ʻŌlelo Hawaiʻi', 'Hawaiian'],
            'iw' => ['עברית', 'Hebrew'], 'hmn' => ['Hmoob', 'Hmong'], 'hu' => ['Magyar', 'Hungarian'], 'is' => ['Íslenska', 'Icelandic'],
            'ig' => ['Igbo', 'Igbo'], 'ilo' => ['Ilokano', 'Ilocano'], 'id' => ['Bahasa Indonesia', 'Indonesian'], 'ga' => ['Gaeilge', 'Irish'],
            'it' => ['Italiano', 'Italian'], 'ja' => ['日本語', 'Japanese'], 'jw' => ['Basa Jawa', 'Javanese'], 'kk' => ['Қазақ', 'Kazakh'],
            'km' => ['ខ្មែរ', 'Khmer'], 'rw' => ['Kinyarwanda', 'Kinyarwanda'], 'ko' => ['한국어', 'Korean'], 'kri' => ['Krio', 'Krio'],
            'ku' => ['Kurdî', 'Kurdish (Kurmanji)'], 'ckb' => ['کوردی', 'Kurdish (Sorani)'], 'ky' => ['Кыргызча', 'Kyrgyz'], 'lo' => ['ລາວ', 'Lao'],
            'la' => ['Latina', 'Latin'], 'lv' => ['Latviešu', 'Latvian'], 'ln' => ['Lingála', 'Lingala'], 'lt' => ['Lietuvių', 'Lithuanian'],
            'lg' => ['Luganda', 'Luganda'], 'lb' => ['Lëtzebuergesch', 'Luxembourgish'], 'mk' => ['Македонски', 'Macedonian'], 'mg' => ['Malagasy', 'Malagasy'],
            'ms' => ['Bahasa Melayu', 'Malay'], 'mt' => ['Malti', 'Maltese'], 'mi' => ['Māori', 'Maori'], 'mn' => ['Монгол', 'Mongolian'],
            'no' => ['Norsk', 'Norwegian'], 'om' => ['Afaan Oromoo', 'Oromo'], 'ps' => ['پښتو', 'Pashto'], 'fa' => ['فارسی', 'Persian'],
            'pl' => ['Polski', 'Polish'], 'pt' => ['Português', 'Portuguese'], 'qu' => ['Runasimi', 'Quechua'], 'ro' => ['Română', 'Romanian'],
            'ru' => ['Русский', 'Russian'], 'sm' => ['Gagana Samoa', 'Samoan'], 'gd' => ['Gàidhlig', 'Scots Gaelic'], 'nso' => ['Sepedi', 'Sepedi'],
            'sr' => ['Српски', 'Serbian'], 'st' => ['Sesotho', 'Sesotho'], 'sn' => ['chiShona', 'Shona'], 'si' => ['සිංහල', 'Sinhala'],
            'sk' => ['Slovenčina', 'Slovak'], 'sl' => ['Slovenščina', 'Slovenian'], 'so' => ['Soomaali', 'Somali'], 'es' => ['Español', 'Spanish'],
            'su' => ['Basa Sunda', 'Sundanese'], 'sw' => ['Kiswahili', 'Swahili'], 'sv' => ['Svenska', 'Swedish'], 'tg' => ['Тоҷикӣ', 'Tajik'],
            'tt' => ['Татар', 'Tatar'], 'th' => ['ไทย', 'Thai'], 'ti' => ['ትግርኛ', 'Tigrinya'], 'ts' => ['Xitsonga', 'Tsonga'],
            'tr' => ['Türkçe', 'Turkish'], 'tk' => ['Türkmen', 'Turkmen'], 'ak' => ['Twi', 'Twi'], 'uk' => ['Українська', 'Ukrainian'],
            'ug' => ['ئۇيغۇرچە', 'Uyghur'], 'uz' => ['Oʻzbek', 'Uzbek'], 'vi' => ['Tiếng Việt', 'Vietnamese'], 'cy' => ['Cymraeg', 'Welsh'],
            'xh' => ['isiXhosa', 'Xhosa'], 'yi' => ['ייִדיש', 'Yiddish'], 'yo' => ['Yorùbá', 'Yoruba'], 'zu' => ['isiZulu', 'Zulu'],
        ],
    ];
@endphp

<style>
    /* Hide every piece of Google's own translate UI; our picker replaces it */
    .goog-te-banner-frame, iframe.skiptranslate, .skiptranslate > iframe, #goog-gt-tt, .goog-te-balloon-frame,
    .VIpgJd-ZVi9od-ORHb-OEVmcd, .VIpgJd-ZVi9od-aZ2wEe-wOHMyf, .VIpgJd-yAWNEb-L7lbkb { display: none !important; }
    /* Kept rendered (but off-screen): Google only fills its language list when the widget is laid out */
    #google_translate_element { position: absolute !important; left: -9999px !important; top: 0 !important; width: 1px; height: 1px; overflow: hidden; }
    body { top: 0 !important; }
    .goog-text-highlight, font[style] { background: none !important; box-shadow: none !important; }

    .sw-lang-btn {
        display: inline-flex; align-items: center; gap: 6px; height: 34px; padding: 0 10px;
        border-radius: 8px; border: 1px solid rgba(255,255,255,.14); background: rgba(255,255,255,.06);
        color: #F7F7F1; font: 600 12.5px/1 inherit; cursor: pointer; white-space: nowrap;
    }
    .sw-lang-btn:hover { background: rgba(255,255,255,.12); color: #fff; }
    .sw-lang-btn i { font-size: 16px; }
    .sw-lang-btn.light { border-color: #F7F7F1; background: #fff; color: #5B626B; }
    .sw-lang-btn.light:hover { background: #F7F7F1; color: #0A0A0A; }
    .sw-lang-btn.icon-only { width: 40px; height: 40px; padding: 0; justify-content: center; border-radius: 10px; }
    .sw-lang-btn.icon-only i { font-size: 19px; }

    .sw-lang-overlay {
        position: fixed; inset: 0; z-index: 1000000; display: none; align-items: center; justify-content: center;
        background: rgba(10,10,10,.45); backdrop-filter: blur(3px); padding: 20px;
    }
    .sw-lang-overlay.open { display: flex; }
    .sw-lang-box {
        width: 100%; max-width: 640px; max-height: 82vh; display: flex; flex-direction: column;
        background: #fff; border-radius: 16px; box-shadow: 0 24px 48px -12px rgba(10,10,10,0.18); overflow: hidden;
        font-family: 'Plus Jakarta Sans', -apple-system, 'Segoe UI', sans-serif; color: #0A0A0A;
    }
    .sw-lang-head { padding: 18px 20px 12px; border-bottom: 1px solid #F7F7F1; }
    .sw-lang-title { display: flex; align-items: center; justify-content: space-between; gap: 12px; font-size: 17px; font-weight: 700; }
    .sw-lang-close { border: 0; background: #F7F7F1; width: 34px; height: 34px; border-radius: 50%; cursor: pointer; font-size: 18px; color: #5B626B; }
    .sw-lang-search {
        margin-top: 12px; width: 100%; height: 42px; padding: 0 14px; border: 1px solid #C9D0D6; border-radius: 10px;
        font: 500 14.5px inherit; outline: none;
    }
    .sw-lang-search:focus { border-color: #8DBA12; box-shadow: 0 0 0 3px rgba(10,10,10,0.11); }
    .sw-lang-body { overflow-y: auto; padding: 8px 12px 14px; }
    .sw-lang-group { font-size: 11.5px; font-weight: 700; letter-spacing: .5px; text-transform: uppercase; color: #5B626B; padding: 12px 8px 6px; }
    .sw-lang-grid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 4px; }
    .sw-lang-opt {
        display: flex; flex-direction: column; align-items: flex-start; gap: 1px; text-align: left; cursor: pointer;
        border: 1px solid transparent; background: none; border-radius: 10px; padding: 8px 10px; color: inherit; font: inherit;
    }
    .sw-lang-opt:hover { background: #F7F7F1; border-color: #F7F7F1; }
    .sw-lang-opt.active { background: #F7F7F1; border-color: #8DBA12; }
    .sw-lang-native { font-size: 14px; font-weight: 600; }
    .sw-lang-en { font-size: 11.5px; color: #5B626B; }
    .sw-lang-note { padding: 10px 20px; border-top: 1px solid #F7F7F1; background: #F7F7F1; font-size: 12px; color: #5B626B; display: flex; gap: 6px; align-items: flex-start; }
    .sw-lang-empty { padding: 30px; text-align: center; color: #5B626B; display: none; }
    @media (max-width: 640px) {
        .sw-lang-overlay { padding: 0; align-items: flex-end; }
        .sw-lang-box { max-height: 88vh; border-radius: 18px 18px 0 0; }
        .sw-lang-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    }
</style>

<div id="google_translate_element"></div>

<div class="sw-lang-overlay notranslate" id="swLangOverlay" translate="no" role="dialog" aria-modal="true" aria-labelledby="swLangTitle" onclick="if (event.target === this) SWLang.close()">
    <div class="sw-lang-box">
        <div class="sw-lang-head">
            <div class="sw-lang-title">
                <span id="swLangTitle">Choose language</span>
                <button type="button" class="sw-lang-close" onclick="SWLang.close()" aria-label="Close">&times;</button>
            </div>
            <input type="search" class="sw-lang-search" id="swLangSearch" placeholder="Search language…" oninput="SWLang.filter(this.value)" autocomplete="off">
        </div>
        <div class="sw-lang-body" id="swLangBody">
            <div class="sw-lang-group">Default</div>
            <div class="sw-lang-grid">
                <button type="button" class="sw-lang-opt" data-code="en" data-search="english" onclick="SWLang.set('en')">
                    <span class="sw-lang-native">English</span><span class="sw-lang-en">Original</span>
                </button>
            </div>
            @foreach($swLanguages as $group => $langs)
                <div class="sw-lang-group">{{ $group }}</div>
                <div class="sw-lang-grid">
                    @foreach($langs as $code => [$native, $english])
                        <button type="button" class="sw-lang-opt" data-code="{{ $code }}" data-search="{{ mb_strtolower($native . ' ' . $english . ' ' . $code) }}" onclick="SWLang.set('{{ $code }}')">
                            <span class="sw-lang-native">{{ $native }}</span><span class="sw-lang-en">{{ $english }}</span>
                        </button>
                    @endforeach
                </div>
            @endforeach
            <div class="sw-lang-empty" id="swLangEmpty">No language matches your search.</div>
        </div>
        <div class="sw-lang-note"><i class="ph ph-info"></i> Other languages are translated automatically by Google; page text is sent to Google only while a non-English language is selected.</div>
    </div>
</div>

<script>
window.SWLang = (function () {
    function current() {
        var m = document.cookie.match(/(?:^|;\s*)googtrans=\/[^\/]+\/([^;]+)/);
        return m ? decodeURIComponent(m[1]) : 'en';
    }
    function clearCookie() {
        var host = location.hostname, parts = host.split('.');
        var domains = ['', host, '.' + host];
        if (parts.length > 2) domains.push('.' + parts.slice(-2).join('.'));
        domains.forEach(function (d) {
            document.cookie = 'googtrans=; expires=Thu, 01 Jan 1970 00:00:00 GMT; path=/' + (d ? '; domain=' + d : '');
        });
    }
    function set(code) {
        if (code === current()) { close(); return; }
        clearCookie();
        if (code !== 'en') {
            document.cookie = 'googtrans=/en/' + code + '; path=/; max-age=31536000; SameSite=Lax';
        }
        location.reload();
    }
    function open() {
        var o = document.getElementById('swLangOverlay');
        o.classList.add('open');
        var cur = current();
        o.querySelectorAll('.sw-lang-opt').forEach(function (b) { b.classList.toggle('active', b.dataset.code === cur); });
        var s = document.getElementById('swLangSearch');
        s.value = ''; filter('');
        if (window.matchMedia('(min-width: 641px)').matches) s.focus();
        var active = o.querySelector('.sw-lang-opt.active');
        if (active) active.scrollIntoView({ block: 'center' });
    }
    function close() { document.getElementById('swLangOverlay').classList.remove('open'); }
    function filter(q) {
        q = (q || '').trim().toLowerCase();
        var any = false;
        document.querySelectorAll('#swLangBody .sw-lang-grid').forEach(function (grid) {
            var shown = 0;
            grid.querySelectorAll('.sw-lang-opt').forEach(function (b) {
                var hit = !q || b.dataset.search.indexOf(q) !== -1;
                b.style.display = hit ? '' : 'none';
                if (hit) shown++;
            });
            grid.style.display = shown ? '' : 'none';
            grid.previousElementSibling.style.display = shown ? '' : 'none';
            if (shown) any = true;
        });
        document.getElementById('swLangEmpty').style.display = any ? 'none' : 'block';
    }
    function label() {
        var cur = current();
        if (cur === 'en') return 'English';
        var b = document.querySelector('.sw-lang-opt[data-code="' + cur + '"] .sw-lang-native');
        return b ? b.textContent : cur;
    }
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') close(); });
    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('[data-sw-lang-label]').forEach(function (el) { el.textContent = label(); });
        var cur = current();
        if (cur !== 'en') document.documentElement.setAttribute('lang', cur);
    });
    return { current: current, set: set, open: open, close: close, filter: filter };
})();

// Load Google's translator only when a non-English language is active.
if (SWLang.current() !== 'en') {
    window.googleTranslateElementInit = function () {
        new google.translate.TranslateElement({ pageLanguage: 'en', autoDisplay: false }, 'google_translate_element');

        // The saved cookie alone isn't always applied, so choose the language in Google's hidden dropdown.
        var target = SWLang.current(), tries = 0, nudges = 0;
        var isTranslated = function () { return /translated-(ltr|rtl)/.test(document.documentElement.className); };
        (function pick() {
            if (isTranslated()) return;
            var combo = document.querySelector('select.goog-te-combo');
            if (combo && combo.querySelector('option[value="' + target + '"]')) {
                combo.value = target;
                combo.dispatchEvent(new Event('change', { bubbles: true }));
                // Google sometimes ignores the first change; nudge again until the page is translated.
                if (++nudges < 4) setTimeout(pick, 1200);
                return;
            }
            if (++tries < 60) setTimeout(pick, 250);
        })();
    };
    var gt = document.createElement('script');
    gt.src = 'https://translate.google.com/translate_a/element.js?cb=googleTranslateElementInit';
    gt.async = true;
    document.head.appendChild(gt);
}
</script>
