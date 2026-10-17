<style>
    :root {
        --c-primary: #3f7fe0;
        --c-primary-soft: #eef4ff;
        --c-success: #16a34a;
        --c-success-soft: #eafbf1;
        --c-text: #0f172a;
        --c-muted: #64748b;
        --c-border: #e2e8f0;
        --c-surface: #ffffff;
        --c-shadow: 0 8px 24px rgba(15, 23, 42, 0.08);
    }

    html body .app .main {
        height: 100vh;
        display: flex;
        flex-direction: column;
        overflow: hidden !important;
    }

    .contact-scroll-wrapper {
        flex: 1 1 auto;
        overflow-y: auto !important;
        overflow-x: hidden;
        padding: 24px 28px 80px !important;
        width: 100%;
        height: calc(100vh - 60px);
        -webkit-overflow-scrolling: touch;
        box-sizing: border-box;
    }

    .contact-wrap {
        max-width: 980px;
        margin: 0 auto;
        padding: 0 4px;
    }

    .contact-hero {
        background: linear-gradient(135deg, #141b2d 0%, #1f2942 100%);
        border-radius: 20px;
        padding: 42px 34px;
        color: #fff;
        margin-bottom: 24px;
        position: relative;
        overflow: hidden;
        box-shadow: var(--c-shadow);
    }
    .contact-hero::before,
    .contact-hero::after {
        content: '';
        position: absolute;
        border-radius: 50%;
        background: rgba(63, 127, 224, 0.12);
    }
    .contact-hero::before { top: -50px; right: -40px; width: 200px; height: 200px; }
    .contact-hero::after { bottom: -60px; left: -40px; width: 160px; height: 160px; }
    .contact-hero h1 {
        font-size: 1.8rem;
        font-weight: 800;
        margin-bottom: 8px;
        position: relative;
        display: flex;
        align-items: center;
        gap: 14px;
    }
    .contact-hero p { font-size: 14px; color: #a8b0c0; position: relative; margin: 0; }

    .c-section-hd { display: flex; align-items: center; gap: 12px; margin: 32px 0 18px; }
    .c-section-hd .line { flex: 1; height: 1px; background: var(--c-border); }
    .c-section-hd h2 { font-size: 13px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.7px; color: var(--c-muted); white-space: nowrap; margin: 0; }
    .c-section-hd .c-section-icon { color: var(--c-primary); display: flex; align-items: center; font-size: 18px; }

    .contact-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin-bottom: 18px; }
    .c-card {
        background: var(--c-surface);
        border: 1px solid var(--c-border);
        border-radius: 16px;
        padding: 24px;
        display: flex;
        align-items: flex-start;
        gap: 16px;
        box-shadow: 0 2px 10px rgba(20, 40, 80, 0.04);
        transition: transform 0.15s ease, box-shadow 0.15s ease;
    }
    .c-card:hover { transform: translateY(-2px); box-shadow: var(--c-shadow); }
    .c-icon {
        width: 48px;
        height: 48px;
        border-radius: 14px;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        font-size: 22px;
        transition: transform 0.2s ease;
    }
    .c-card:hover .c-icon { transform: scale(1.08); }

    .c-icon.user       { background: #eef4ff; color: #3f7fe0; }
    .c-icon.phone      { background: #e0f2fe; color: #0284c7; }
    .c-icon.email      { background: #fef2f2; color: #dc2626; }
    .c-icon.whatsapp   { background: #e9f9ec; color: #25D366; }
    .c-icon.map        { background: #fef3e2; color: #d97706; }
    .c-icon.headset    { background: rgba(255,255,255,0.12); color: #fff; }

    .c-label { font-size: 11px; color: var(--c-muted); text-transform: uppercase; letter-spacing: 0.6px; margin-bottom: 5px; font-weight: 700; }
    .c-value { font-size: 15px; font-weight: 700; color: var(--c-text); line-height: 1.35; }
    .c-value a { color: var(--c-text); text-decoration: none; transition: color 0.15s; }
    .c-value a:hover { color: var(--c-primary); }

    .c-full {
        background: var(--c-surface);
        border: 1px solid var(--c-border);
        border-radius: 16px;
        padding: 24px;
        margin-bottom: 18px;
        display: flex;
        align-items: flex-start;
        gap: 16px;
        box-shadow: 0 2px 10px rgba(20, 40, 80, 0.04);
    }
    .c-full .c-icon { background: #fef3e2; color: #d97706; }

    .map-card {
        background: var(--c-surface);
        border: 1px solid var(--c-border);
        border-radius: 16px;
        overflow: hidden;
        box-shadow: 0 2px 10px rgba(20, 40, 80, 0.04);
    }
    .map-card iframe { width: 100%; height: 360px; border: 0; display: block; }

    .c-quick-actions { display: flex; gap: 10px; flex-wrap: wrap; margin-top: 8px; }
    .c-btn {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 8px 14px;
        border-radius: 10px;
        font-size: 12px;
        font-weight: 700;
        text-decoration: none;
        transition: background 0.15s, color 0.15s;
    }
    .c-btn-success { background: #25D366; color: #fff; }
    .c-btn-success:hover { background: #128C7E; }

    @media screen and (max-width: 720px) {
        .contact-grid { grid-template-columns: 1fr; }
        .contact-hero { padding: 30px 22px; border-radius: 16px; }
        .contact-hero h1 { font-size: 1.35rem; }
        .c-card, .c-full { padding: 18px; }
        .c-icon { width: 42px; height: 42px; font-size: 20px; }
        .map-card iframe { height: 280px; }
    }
</style>
