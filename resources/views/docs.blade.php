<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Laravel Polyglot Documentation</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg: #020617;
            --bg-elevated: #020617;
            --card-bg: #020617;
            --accent: #38bdf8;
            --accent-soft: rgba(56, 189, 248, 0.12);
            --accent-strong: rgba(56, 189, 248, 0.25);
            --text: #e5e7eb;
            --muted: #9ca3af;
            --border: #1f2937;
            --sidebar-bg: #020617;
        }
        * { box-sizing: border-box; }
        html {
            scroll-behavior: smooth;
        }

        body {
            margin: 0;
            font-family: 'Poppins', system-ui, -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            background:
                radial-gradient(circle at top left, rgba(56,189,248,0.12), transparent 55%),
                radial-gradient(circle at top right, rgba(129,140,248,0.2), transparent 55%),
                #020617;
            color: var(--text);
        }
        a { color: inherit; text-decoration: none; }
        a:hover { color: var(--accent); }

        .app-shell {
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        .top-nav {
            position: sticky;
            top: 0;
            z-index: 40;
            backdrop-filter: blur(16px);
            background: linear-gradient(to right, rgba(15,23,42,0.96), rgba(15,23,42,0.96));
            border-bottom: 1px solid rgba(15,23,42,1);
        }

        .top-nav-inner {
            max-width: 1240px;
            margin: 0 auto;
            padding: 0.8rem 1.75rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1.5rem;
        }

        .brand {
            display: flex;
            align-items: center;
            gap: 0.6rem;
        }

        .brand-logo {
            width: 1.9rem;
            height: 1.9rem;
            border-radius: 0.8rem;
            background: radial-gradient(circle at 30% 0%, #38bdf8, transparent 55%),
                        radial-gradient(circle at 70% 120%, #22c55e, transparent 55%),
                        #020617;
            display: flex;
            align-items: center;
            justify-content: center;
            border: 1px solid rgba(148,163,184,0.4);
            box-shadow: 0 12px 30px rgba(15,23,42,0.9);
            font-size: 0.9rem;
            font-weight: 600;
        }

        .brand-text {
            display: flex;
            flex-direction: column;
        }

        .brand-title {
            font-size: 0.95rem;
            font-weight: 600;
            letter-spacing: 0.04em;
            text-transform: uppercase;
        }

        .brand-subtitle {
            font-size: 0.7rem;
            color: var(--muted);
        }

        .nav-links {
            display: flex;
            align-items: center;
            gap: 1rem;
            font-size: 0.8rem;
        }

        .nav-links a {
            color: var(--muted);
        }

        .nav-links a:hover {
            color: var(--accent);
        }

        .nav-icons {
            display: flex;
            align-items: center;
            gap: 0.6rem;
        }

        .icon-button {
            width: 2rem;
            height: 2rem;
            border-radius: 999px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border: 1px solid rgba(148,163,184,0.35);
            background: radial-gradient(circle at top, rgba(56,189,248,0.25), transparent 55%);
            color: var(--muted);
            transition: all 0.15s ease-out;
        }

        .icon-button:hover {
            border-color: var(--accent);
            color: var(--accent);
            box-shadow: 0 0 0 1px rgba(56,189,248,0.35);
        }

        .page-main {
            flex: 1;
            display: flex;
            justify-content: flex-start;
            padding: 1.75rem 0 3rem;
        }

        .page-inner {
            width: 100%;
            display: grid;
            grid-template-columns: 230px minmax(0, 1fr);
            gap: 2.25rem;
            padding-inline: 1.25rem 2rem;
        }

        @media (max-width: 960px) {
            .top-nav-inner { padding-inline: 1rem; }
            .page-inner {
                grid-template-columns: minmax(0, 1fr);
                padding-inline: 1rem;
            }
        }

        .sidebar {
            position: relative;
        }

        .sidebar-inner {
            position: sticky;
            top: 4.2rem;
            padding: 1rem 1.1rem 1.1rem;
            border-radius: 1rem;
            border: 1px solid rgba(31,41,55,1);
            background: radial-gradient(circle at top left, rgba(56,189,248,0.12), transparent 55%),
                        rgba(15,23,42,0.96);
            box-shadow: 0 22px 40px rgba(15,23,42,0.85);
        }

        .sidebar-title {
            font-size: 0.8rem;
            text-transform: uppercase;
            letter-spacing: 0.15em;
            color: var(--muted);
            margin-bottom: 0.75rem;
        }

        .sidebar-nav {
            list-style: none;
            padding: 0;
            margin: 0;
            display: flex;
            flex-direction: column;
            gap: 0.25rem;
            font-size: 0.85rem;
        }

        .sidebar-nav a {
            display: flex;
            align-items: center;
            gap: 0.4rem;
            padding: 0.35rem 0.45rem;
            border-radius: 0.55rem;
            color: var(--muted);
        }

        .sidebar-nav a span.bullet {
            width: 0.3rem;
            height: 0.3rem;
            border-radius: 999px;
            background: rgba(148,163,184,0.7);
        }

        .sidebar-nav a:hover {
            background: rgba(15,23,42,0.9);
            color: var(--accent);
        }

        .sidebar-section-label {
            font-size: 0.7rem;
            text-transform: uppercase;
            letter-spacing: 0.15em;
            color: var(--muted);
            margin-top: 0.9rem;
            margin-bottom: 0.3rem;
        }

        .hero {
            padding: 1.85rem 2.1rem 1.9rem;
            border-radius: 1.3rem;
            background: radial-gradient(circle at top left, rgba(56,189,248,0.23), transparent 55%),
                        radial-gradient(circle at bottom right, rgba(129,140,248,0.4), transparent 65%),
                        linear-gradient(135deg, rgba(15,23,42,0.98), rgba(15,23,42,0.98));
            border: 1px solid rgba(148,163,184,0.35);
            box-shadow: 0 28px 55px rgba(15,23,42,0.95);
        }

        .hero-title {
            font-size: 2rem;
            font-weight: 600;
            letter-spacing: -0.04em;
            margin: 0 0 .6rem;
        }

        .hero-pill {
            display: inline-flex;
            align-items: center;
            gap: .4rem;
            padding: .25rem .7rem;
            border-radius: 999px;
            background: rgba(15,23,42,0.7);
            border: 1px solid rgba(148,163,184,0.4);
            font-size: .7rem;
            text-transform: uppercase;
            letter-spacing: .08em;
            color: var(--muted);
            margin-bottom: .8rem;
        }

        .hero-pill-dot {
            width: .45rem;
            height: .45rem;
            border-radius: 999px;
            background: #22c55e;
            box-shadow: 0 0 0 4px rgba(34,197,94,0.35);
        }

        .hero-lead {
            margin: 0;
            color: var(--muted);
            max-width: 42rem;
            font-size: .95rem;
        }

        .hero-meta {
            display: flex;
            flex-wrap: wrap;
            gap: 1rem;
            margin-top: 1.5rem;
            font-size: .8rem;
            color: var(--muted);
        }

        .hero-meta span { display: inline-flex; align-items: center; gap: .4rem; }

        .dot {
            width: .35rem;
            height: .35rem;
            border-radius: 999px;
            background: rgba(148,163,184,0.8);
        }

        .layout {
            display: grid;
            grid-template-columns: minmax(0, 1.9fr) minmax(0, 1.1fr);
            gap: 1.5rem;
            margin-top: 2.1rem;
        }

        @media (max-width: 900px) {
            .layout { grid-template-columns: minmax(0, 1fr); }
        }

        .card {
            background: rgba(15,23,42,0.96);
            border-radius: 1.1rem;
            border: 1px solid rgba(31,41,55,1);
            padding: 1.4rem 1.5rem 1.6rem;
        }

        .card + .card { margin-top: 1rem; }

        .card-title {
            font-size: .9rem;
            text-transform: uppercase;
            letter-spacing: .09em;
            color: var(--muted);
            margin-bottom: .9rem;
        }

        .code-block {
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, 'Liberation Mono', 'Courier New', monospace;
            font-size: .8rem;
            background: #020617;
            border-radius: .75rem;
            border: 1px solid #1f2937;
            padding: 0.9rem 1rem;
            overflow-x: auto;
            color: #e5e7eb;
            position: relative;
        }

        .code-block + .code-block { margin-top: .6rem; }

        .copy-button {
            position: absolute;
            top: 0.5rem;
            right: 0.55rem;
            padding: 0.15rem 0.55rem;
            border-radius: 999px;
            font-size: 0.7rem;
            letter-spacing: 0.06em;
            text-transform: uppercase;
            border: 1px solid rgba(148,163,184,0.5);
            background: rgba(15,23,42,0.9);
            color: var(--muted);
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 0.25rem;
            transition: all 0.15s ease-out;
        }

        .copy-button:hover {
            border-color: var(--accent);
            color: var(--accent);
        }

        .copy-button.copied {
            background: var(--accent-soft);
            border-color: var(--accent);
            color: var(--accent);
            transform: translateY(-1px) scale(1.02);
            box-shadow: 0 0 0 1px rgba(56,189,248,0.35);
        }

        .bullet-list {
            margin: .2rem 0 0;
            padding-left: 1.1rem;
            font-size: .86rem;
            color: var(--muted);
        }

        .bullet-list li { margin-bottom: .35rem; }

        .badge {
            display: inline-flex;
            align-items: center;
            padding: .18rem .6rem;
            border-radius: 999px;
            background: var(--accent-soft);
            color: var(--accent);
            font-size: .7rem;
            text-transform: uppercase;
            letter-spacing: .08em;
        }

        .pill-row { display:flex; flex-wrap:wrap; gap:.4rem; margin-top:.6rem; }

        .section-anchor { scroll-margin-top: 5rem; }
        .sidebar-footer {
            margin-top: 1.1rem;
            padding-top: 0.75rem;
            border-top: 1px solid rgba(31,41,55,0.9);
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.4rem;
            font-size: 0.78rem;
            color: var(--muted);
        }

        .sidebar-footer a {
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
            padding: 0.15rem 0.45rem;
            border-radius: 999px;
            border: 1px solid rgba(148,163,184,0.4);
            background: rgba(15,23,42,0.9);
        }

        .sidebar-footer a:hover {
            border-color: var(--accent);
            color: var(--accent);
        }
    </style>
</head>
<body>
<div class="app-shell">
    <header class="top-nav">
        <div class="top-nav-inner">
            <div class="brand">
                <div class="brand-logo">Pg</div>
                <div class="brand-text">
                    <div class="brand-title">Laravel Polyglot</div>
                    <div class="brand-subtitle">AI-powered translations for Laravel</div>
                </div>
            </div>
            <div class="nav-links">
                <a href="#getting-started">Getting started</a>
                <a href="#workflow">Workflow</a>
                <a href="#safety">Safety</a>
                <a href="#team-tips">For teams</a>
                <div class="nav-icons">
                    <a class="icon-button" href="https://github.com/AbrarAli14" target="_blank" rel="noreferrer">
                        <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                            <path d="M12 0C5.37 0 0 5.37 0 12c0 5.3 3.438 9.8 8.207 11.387.6.113.793-.26.793-.577 0-.285-.011-1.04-.017-2.04-3.338.726-4.042-1.61-4.042-1.61-.546-1.387-1.333-1.756-1.333-1.756-1.09-.745.083-.73.083-.73 1.205.084 1.84 1.237 1.84 1.237 1.07 1.834 2.809 1.304 3.493.997.108-.776.418-1.305.762-1.605-2.665-.304-5.467-1.332-5.467-5.93 0-1.31.469-2.38 1.236-3.22-.124-.303-.535-1.524.117-3.176 0 0 1.008-.322 3.301 1.23a11.5 11.5 0 0 1 3.004-.404c1.02.005 2.047.138 3.004.404 2.291-1.552 3.297-1.23 3.297-1.23.654 1.652.243 2.873.12 3.176.77.84 1.235 1.91 1.235 3.22 0 4.61-2.807 5.624-5.48 5.921.43.372.823 1.103.823 2.222 0 1.606-.015 2.898-.015 3.293 0 .32.192.694.8.576C20.565 21.796 24 17.297 24 12c0-6.63-5.373-12-12-12Z" />
                        </svg>
                    </a>
                    <a class="icon-button" href="https://www.linkedin.com/in/abrar-ali-846637231/" target="_blank" rel="noreferrer">
                        <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                            <path d="M4.98 3.5C4.98 4.88 3.88 6 2.5 6S0 4.88 0 3.5 1.12 1 2.5 1 4.98 2.12 4.98 3.5zM.22 8.25H4.78V24H.22V8.25zM8.34 8.25h4.38v2.14h.06c.61-1.16 2.11-2.38 4.34-2.38 4.64 0 5.5 3.05 5.5 7.01V24h-4.56v-7.35c0-1.75-.03-4-2.44-4-2.44 0-2.82 1.9-2.82 3.87V24H8.34V8.25z" />
                        </svg>
                    </a>
                    <a class="icon-button" href="http://portfolio.elzinabrar.com/" target="_blank" rel="noreferrer">
                        <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                            <path d="M12 2C6.486 2 2 6.486 2 12s4.486 10 10 10 10-4.486 10-10S17.514 2 12 2zm6.93 9h-3.143a15.96 15.96 0 0 0-1.23-5.072A8.027 8.027 0 0 1 18.93 11zM12 4a13.97 13.97 0 0 1 2.204 5H9.796A13.97 13.97 0 0 1 12 4zM8.443 5.928A15.96 15.96 0 0 0 7.213 11H4.07a8.027 8.027 0 0 1 4.373-5.072zM4.07 13h3.143a15.96 15.96 0 0 0 1.23 5.072A8.027 8.027 0 0 1 4.07 13zM12 20a13.97 13.97 0 0 1-2.204-5h4.408A13.97 13.97 0 0 1 12 20zm3.557-1.928A15.96 15.96 0 0 0 16.787 13h3.143a8.027 8.027 0 0 1-4.373 5.072z" />
                        </svg>
                    </a>
                    <a class="icon-button" href="mailto:alfati4560@gmail.com">
                        <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                            <path d="M20 4H4C2.897 4 2 4.897 2 6v12c0 1.103.897 2 2 2h16c1.103 0 2-.897 2-2V6c0-1.103-.897-2-2-2zm0 2v.511l-8 5.333-8-5.333V6h16zM4 18V9.044l7.386 4.924a1 1 0 0 0 1.228 0L20 9.044V18H4z" />
                        </svg>
                    </a>
                </div>
            </div>
        </div>
    </header>

    <main class="page-main">
        <div class="page-inner">
            <aside class="sidebar">
                <div class="sidebar-inner">
                    <div class="sidebar-title">Polyglot playbook</div>
                    <ul class="sidebar-nav">
                        <li><a href="#getting-started"><span class="bullet"></span> Getting started</a></li>
                        <li><a href="#scan"><span class="bullet"></span> Scan for keys</a></li>
                        <li><a href="#translate"><span class="bullet"></span> Generate translations</a></li>
                        <li><a href="#review"><span class="bullet"></span> Review &amp; approve</a></li>
                        <li><a href="#cleanup"><span class="bullet"></span> Keep things tidy</a></li>
                    </ul>
                    <div class="sidebar-section-label">Extras</div>
                    <ul class="sidebar-nav">
                        <li><a href="#safety"><span class="bullet"></span> Safety / dry-run</a></li>
                        <li><a href="#team-tips"><span class="bullet"></span> Tips for teams</a></li>
                    </ul>
                    <div class="sidebar-footer">
                        <span>Need help?</span>
                        <a href="https://freelancerprofilenuxt.mesh.prod.platform.usw2.upwork/freelancers/~0157ede96e90988b61?mp_source=share" target="_blank" rel="noreferrer">
                            <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                <path d="M18.9 5C16.7 5 15 6.3 14.3 8.2l-.3-.2-.3-.2-.3 1.2C12.9 10.8 12.3 12 11.5 13c-.4-.7-.7-1.6-.9-2.7l-.5-3.3H7.6l.5 3.4c.2 1.4.7 2.7 1.3 3.7-.6.8-1.3 1.3-2.1 1.3-1.5 0-2.6-1.4-2.9-3.5L4 7H2l-.3 5c.3 3.2 2.2 5.4 4.7 5.4 1.5 0 2.8-.8 3.8-2.1.9 1.2 2.1 2 3.6 2h.2c2.8 0 5-2.4 5-5.5C21.9 6.8 20.7 5 18.9 5zm-2.1 9.6c-1.1 0-2-.8-2.6-1.8.4-.7.7-1.5.9-2.4l.2.2c.1.1.3.2.4.3.3 1.9 1.4 3.1 3 3.1.2 0 .4 0 .6-.1-.4.5-1.1.7-1.8.7z" />
                            </svg>
                            <span>Hire me on Upwork</span>
                        </a>
                    </div>
                </div>
            </aside>

            <section>
                <div id="getting-started" class="hero section-anchor">
        <div class="hero-pill">
            <span class="hero-pill-dot"></span>
            <span>Laravel Polyglot &middot; Getting Started</span>
        </div>
        <h1 class="hero-title">Ship your Laravel app in any language</h1>
        <p class="hero-lead">
            Polyglot turns your existing English UI into a truly multilingual product, generating AI-powered, context-aware translations for any locale supported by Laravel.
            This page lives inside your app so every developer on the team can follow the same playbook.
        </p>

                    <div id="workflow" class="layout" style="margin-top:2.25rem;">
                        <div>
                            <div id="configure-driver" class="card section-anchor">
                                <div class="card-title">1. Configure the driver</div>
                <div class="code-block">
                    <button class="copy-button" type="button" data-copy-target="#code-env">Copy</button>
<pre id="code-env"># .env
POLYGLOT_DRIVER=openai
POLYGLOT_OPENAI_API_KEY=your-key
POLYGLOT_OPENAI_MODEL=gpt-4.1-mini
                    # POLYGLOT_OPENAI_BASE_URL=https://api.openai.com/v1</pre>
                </div>
                <ul class="bullet-list">
                    <li><strong>driver</strong> <code>openai</code> uses the real API, <code>dummy</code> is for local testing.</li>
                    <li><strong>Never</strong> commit your API key. Use <code>.env</code> and your secrets manager.</li>
                </ul>
            </div>

            <div id="source-of-truth" class="card section-anchor">
                <div class="card-title">2. Make sure English is your source of truth</div>
                <div class="code-block">
                    <button class="copy-button" type="button">Copy</button>
<pre>// config/app.php
'fallback_locale' =&gt; 'en',</pre>
                </div>
                <div class="code-block" style="margin-top:.5rem;">
                    <button class="copy-button" type="button">Copy</button>
<pre>// lang/en/messages.php
return [
    'save' =&gt; 'Save',
    'login_now' =&gt; 'Login now',
    // ...
];</pre>
                </div>
                <ul class="bullet-list">
                    <li>Reference strings in Blade / PHP using <code>__('messages.save')</code>.</li>
                    <li>Polyglot always translates <em>from</em> the fallback locale into your target locales.</li>
                </ul>
            </div>

            <div id="scan" class="card section-anchor">
                <div class="card-title">3. Discover missing keys</div>
                <div class="code-block">
                    <button class="copy-button" type="button">Copy</button>
<pre>php artisan polyglot:scan --dry-run</pre>
                </div>
                <ul class="bullet-list">
                    <li>Scans <code>resources/views/**/*.blade.php</code> for <code>__('group.key')</code>.</li>
                    <li>Shows which keys are missing in <code>lang/en/{group}.php</code>.</li>
                </ul>
                <div class="code-block" style="margin-top:.6rem;">
                    <button class="copy-button" type="button">Copy</button>
<pre>php artisan polyglot:scan</pre>
                </div>
                <ul class="bullet-list">
                    <li>Creates any missing keys in the fallback locale as <code>'key' =&gt; 'key'</code> placeholders.</li>
                </ul>
            </div>

            <div id="translate" class="card section-anchor">
                <div class="card-title">4. Generate translations</div>
                <div class="code-block">
                    <button class="copy-button" type="button">Copy</button>
<pre># Translate everything from en to es
php artisan polyglot:translate es

# Only the messages group
php artisan polyglot:translate de --group=messages</pre>
                </div>
                <div class="code-block" style="margin-top:.6rem;">
                    <button class="copy-button" type="button">Copy</button>
<pre># Only keys used on a specific view
php artisan polyglot:translate it \
  --group=messages \
  --path=resources/views/polyglot-demo-second.blade.php</pre>
                </div>
                <ul class="bullet-list">
                    <li>Translations are written to <code>lang/{locale}/{group}.php</code>.</li>
                    <li>Polyglot stores per-key status (pending / approved) under <code>storage/polyglot/meta</code>.</li>
                </ul>
            </div>
        </div>

        <div>
            <div id="safety" class="card section-anchor">
                <div class="card-title">5. Safe previews with --dry-run</div>
                <div class="badge">Recommended</div>
                <div class="code-block" style="margin-top:.7rem;">
                    <button class="copy-button" type="button">Copy</button>
<pre>php artisan polyglot:translate es \
  --group=messages \
  --path=resources/views/polyglot-demo-second.blade.php \
  --dry-run</pre>
                </div>
                <ul class="bullet-list">
                    <li>Same arguments as <code>polyglot:translate</code> but without calling the API or writing files.</li>
                    <li>Use this before large or risky translation runs.</li>
                </ul>
            </div>

            <div id="review" class="card section-anchor">
                <div class="card-title">6. Review &amp; approve translations</div>
                <p class="bullet-list" style="margin-top:0; list-style:none; padding-left:0;">
                    <li>Visit <code>/polyglot/dashboard</code> or the Filament <strong>Polyglot Review</strong> page.</li>
                    <li>Filter by locale, tweak text, and approve single keys or bulk-approve all pending items.</li>
                    <li>Approved translations are reused as a high-quality translation memory for future keys.</li>
                </p>
            </div>

            <div id="cleanup" class="card section-anchor">
                <div class="card-title">7. Check coverage &amp; keep things tidy</div>
                <div class="code-block">
                    <button class="copy-button" type="button">Copy</button>
<pre># See how far a locale is
php artisan polyglot:status es

# Preview unused keys
php artisan polyglot:clean --dry-run</pre>
                </div>
                <div class="code-block" style="margin-top:.6rem;">
                    <button class="copy-button" type="button">Copy</button>
<pre># After reviewing the output
php artisan polyglot:clean</pre>
                </div>
                <ul class="bullet-list">
                    <li>Unused keys are moved to <code>lang/archive/{locale}/{group}.php</code>, not deleted.</li>
                    <li>Always run with <code>--dry-run</code> first on a clean Git working tree.</li>
                </ul>
            </div>

            <div id="team-tips" class="card section-anchor">
                <div class="card-title">8. Tips for teams</div>
                <ul class="bullet-list" style="margin-top:.2rem;">
                    <li>Add <code>polyglot:scan --dry-run</code> and <code>polyglot:status</code> to your CI to catch missing keys early.</li>
                    <li>Keep all user-facing copy in <code>lang/en</code> and reference it with <code>__()</code> in your views.</li>
                    <li>Use the glossary to lock in product vocabulary (plan names, product terms, etc.).</li>
                </ul>
            </div>
        </div>
    </div>
</section>
        </div>
    </main>
</div>
</body>
</html>

<script>
    (function () {
        const buttons = document.querySelectorAll('.copy-button');

        buttons.forEach((button) => {
            button.addEventListener('click', () => {
                const codeBlock = button.parentElement;
                if (!codeBlock) return;

                const pre = codeBlock.querySelector('pre');
                if (!pre) return;

                const text = pre.innerText.trim();

                if (!navigator.clipboard) {
                    const textarea = document.createElement('textarea');
                    textarea.value = text;
                    textarea.style.position = 'fixed';
                    textarea.style.opacity = '0';
                    document.body.appendChild(textarea);
                    textarea.select();
                    try { document.execCommand('copy'); } catch (e) {}
                    document.body.removeChild(textarea);
                } else {
                    navigator.clipboard.writeText(text).catch(() => {});
                }

                button.classList.add('copied');
                const original = button.textContent;
                button.textContent = 'Copied';

                setTimeout(() => {
                    button.classList.remove('copied');
                    button.textContent = original;
                }, 1300);
            });
        });
    })();
</script>
