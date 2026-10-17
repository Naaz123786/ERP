@php
    $swShowShare      = $swShowShare      ?? true;
    $swShareOnclick   = $swShareOnclick   ?? "alert('Share is not configured for this page.')";
    $swPrintMode      = $swPrintMode      ?? 'js';
    $swPrintOnclick   = $swPrintOnclick   ?? "window.print()";
    $swPrintFormId    = $swPrintFormId    ?? '';
    $swSaveButtonType = $swSaveButtonType ?? 'submit';
    $swSaveOnclick    = $swSaveOnclick    ?? '';
    $swSaveLabel      = $swSaveLabel      ?? 'Save';
    $swExtraButton    = $swExtraButton    ?? null;

    if ($swPrintMode === 'submit' && $swPrintFormId !== '') {
        $swPrintOnclickFinal = "(function(){var f=document.getElementById(" . json_encode($swPrintFormId) . ");if(!f)return;var i=document.createElement('input');i.type='hidden';i.name='action';i.value='print';f.appendChild(i);f.submit();})()";
    } else {
        $swPrintOnclickFinal = $swPrintOnclick;
    }
@endphp

<style>
    .sw-bottom-bar { display: flex !important; justify-content: flex-end !important; align-items: center !important; gap: 10px !important; padding: 16px 24px !important; background: transparent !important; }
    @media screen and (max-width: 768px) {
        .sw-bottom-bar { justify-content: center !important; flex-wrap: wrap !important; }
    }
</style>

<div class="sw-bottom-bar">
    @if ($swShowShare)
        <button type="button" id="swActionShareBtn" onclick="{{ $swShareOnclick }}"></button>
    @endif
    <a href="javascript:void(0);" id="swActionPrintBtn" onclick="{{ $swPrintOnclickFinal }}; return false;" role="button" tabindex="0"></a>
    @if ($swSaveButtonType === 'button')
        <button type="button" id="swActionSaveBtn" onclick="{{ $swSaveOnclick }}"></button>
    @else
        <button type="submit" name="action" value="save" id="swActionSaveBtn"></button>
    @endif
    @if ($swExtraButton)
        <button type="submit" name="{{ $swExtraButton['name'] }}" value="{{ $swExtraButton['value'] }}" id="swActionExtraBtn"></button>
    @endif
</div>

<script>
(function () {
    var BTN_HTML = {
        swActionShareBtn: '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#334155" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" style="flex-shrink:0;display:block;"><circle cx="18" cy="5" r="3"></circle><circle cx="6" cy="12" r="3"></circle><circle cx="18" cy="19" r="3"></circle><line x1="8.59" y1="13.51" x2="15.42" y2="17.49"></line><line x1="15.41" y1="6.51" x2="8.59" y2="10.49"></line></svg><span style="color:#334155;">Share</span>',
        swActionPrintBtn: '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#ffffff" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="flex-shrink:0;display:block;"><polyline points="6 9 6 2 18 2 18 9"></polyline><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path><rect x="6" y="14" width="12" height="8"></rect></svg><span style="color:#ffffff;">Print</span>',
        swActionSaveBtn: '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#ffffff" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="flex-shrink:0;display:block;"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"></path><polyline points="17 21 17 13 7 13 7 21"></polyline><polyline points="7 3 7 8 15 8"></polyline></svg><span style="color:#ffffff;">{{ $swSaveLabel }}</span>'@if ($swExtraButton),
        swActionExtraBtn: '<span style="color:#ffffff;">{{ $swExtraButton['label'] }}</span>'@endif

    };
    var BTN_STYLE_BASE = 'display:inline-flex;align-items:center;justify-content:center;gap:8px;cursor:pointer;font-family:inherit;font-size:13.5px;font-weight:600;height:40px;width:auto;min-width:0;max-width:none;flex-shrink:0;white-space:nowrap;overflow:visible;box-sizing:border-box;border-radius:4px;box-shadow:none;text-decoration:none;';
    var BTN_VARIANTS = {
        swActionShareBtn: { base: 'border:1px solid #cbd5e1;padding:0 20px;background-color:#eef2f7;color:#334155;', hover: 'border:1px solid #cbd5e1;padding:0 20px;background-color:#e2e8f0;color:#334155;' },
        swActionPrintBtn: { base: 'border:1px solid #1e40af;padding:0 20px;background-color:#1e40af;color:#ffffff;', hover: 'border:1px solid #1c3a9e;padding:0 20px;background-color:#1c3a9e;color:#ffffff;' },
        swActionSaveBtn: { base: 'border:1px solid #0f172a;padding:0 24px;background-color:#0f172a;color:#ffffff;', hover: 'border:1px solid #1e293b;padding:0 24px;background-color:#1e293b;color:#ffffff;' }@if ($swExtraButton),
        swActionExtraBtn: { base: 'border:1px solid #2f66c2;padding:0 20px;background-color:#2f66c2;color:#ffffff;', hover: 'border:1px solid #2856a8;padding:0 20px;background-color:#2856a8;color:#ffffff;' }@endif

    };
    var hoverState = {};

    function heal() {
        Object.keys(BTN_HTML).forEach(function (id) {
            var btn = document.getElementById(id);
            if (!btn) return;
            btn.className = 'sw-action-btn';
            btn.innerHTML = BTN_HTML[id];
            var variant = BTN_VARIANTS[id];
            btn.setAttribute('style', BTN_STYLE_BASE + (hoverState[id] ? variant.hover : variant.base));
        });
    }

    Object.keys(BTN_HTML).forEach(function (id) {
        var btn = document.getElementById(id);
        if (!btn) return;
        btn.addEventListener('mouseenter', function () { hoverState[id] = true; heal(); });
        btn.addEventListener('mouseleave', function () { hoverState[id] = false; heal(); });
    });

    heal();
    setInterval(heal, 500);
})();
</script>
