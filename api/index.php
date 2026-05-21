<?php

declare(strict_types=1);

function request_path(): string
{
    $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
    return $path ?: '/';
}

function get_header_map(): array
{
    if (function_exists('getallheaders')) {
        $headers = getallheaders();
        if (is_array($headers)) {
            ksort($headers);
            return $headers;
        }
    }

    $headers = [];
    foreach ($_SERVER as $key => $value) {
        if (!str_starts_with($key, 'HTTP_')) {
            continue;
        }

        $name = str_replace(' ', '-', ucwords(strtolower(str_replace('_', ' ', substr($key, 5)))));
        $headers[$name] = $value;
    }

    ksort($headers);
    return $headers;
}

function send_json(array $payload, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . PHP_EOL;
}

function vercel_context(): array
{
    $keys = [
        'VERCEL',
        'VERCEL_ENV',
        'VERCEL_REGION',
        'VERCEL_URL',
        'AWS_REGION',
        'NODE_ENV',
    ];

    $context = [];
    foreach ($keys as $key) {
        $value = $_ENV[$key] ?? getenv($key);
        $context[$key] = $value === false ? null : $value;
    }

    return $context;
}

function runtime_payload(): array
{
    return [
        'ok' => true,
        'message' => 'PHP is running on Vercel.',
        'timestamp' => gmdate(DATE_ATOM),
        'php' => [
            'version' => PHP_VERSION,
            'sapi' => PHP_SAPI,
            'extensions' => [
                'json' => extension_loaded('json'),
                'pdo' => extension_loaded('pdo'),
                'sqlite3' => extension_loaded('sqlite3'),
                'curl' => extension_loaded('curl'),
                'mbstring' => extension_loaded('mbstring'),
            ],
        ],
        'request' => [
            'method' => $_SERVER['REQUEST_METHOD'] ?? 'GET',
            'path' => request_path(),
            'query' => $_GET,
            'host' => $_SERVER['HTTP_HOST'] ?? null,
        ],
        'vercel' => vercel_context(),
    ];
}

function h(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function render_row(string $label, ?string $value): string
{
    $display = $value === null || $value === '' ? 'not set locally' : $value;

    return '<div class="row"><dt>' . h($label) . '</dt><dd>' . h($display) . '</dd></div>';
}

function render_home(): void
{
    $payload = runtime_payload();
    $vercel = $payload['vercel'];
    $extensions = $payload['php']['extensions'];

    header('Content-Type: text/html; charset=utf-8');
    header('Cache-Control: no-store');
    ?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>PHP on Vercel Demo</title>
    <style>
        :root {
            color-scheme: light;
            --bg: #f7f7f2;
            --panel: #ffffff;
            --ink: #171717;
            --muted: #5d656f;
            --line: #dcded6;
            --accent: #0b6f68;
            --accent-strong: #064f4a;
            --code: #102a43;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            min-height: 100vh;
            font-family: Inter, ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
            color: var(--ink);
            background:
                linear-gradient(180deg, rgba(255, 255, 255, 0.86), rgba(247, 247, 242, 0.92)),
                radial-gradient(circle at 12% 8%, rgba(11, 111, 104, 0.14), transparent 26%),
                var(--bg);
        }

        main {
            width: min(1120px, calc(100% - 32px));
            margin: 0 auto;
            padding: 40px 0;
        }

        header {
            display: grid;
            grid-template-columns: 1.1fr 0.9fr;
            gap: 24px;
            align-items: stretch;
            margin-bottom: 24px;
        }

        h1 {
            margin: 0;
            font-size: clamp(2.4rem, 6vw, 5.7rem);
            line-height: 0.95;
            letter-spacing: 0;
            max-width: 780px;
        }

        h2 {
            margin: 0 0 14px;
            font-size: 1rem;
            letter-spacing: 0;
        }

        p {
            margin: 18px 0 0;
            color: var(--muted);
            font-size: 1.08rem;
            line-height: 1.6;
            max-width: 700px;
        }

        a {
            color: var(--accent-strong);
            font-weight: 700;
            text-decoration: none;
        }

        a:hover {
            text-decoration: underline;
        }

        .hero {
            padding: 36px;
            border: 1px solid var(--line);
            border-radius: 8px;
            background: rgba(255, 255, 255, 0.82);
        }

        .status {
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            gap: 24px;
            padding: 28px;
            border: 1px solid var(--line);
            border-radius: 8px;
            background: var(--panel);
        }

        .badge {
            width: fit-content;
            padding: 6px 10px;
            border-radius: 999px;
            background: #e2f4ef;
            color: var(--accent-strong);
            font-size: 0.78rem;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.08em;
        }

        .code {
            margin: 0;
            padding: 18px;
            overflow: auto;
            color: var(--code);
            background: #f3f5f0;
            border: 1px solid var(--line);
            border-radius: 8px;
            font-family: "SFMono-Regular", Consolas, "Liberation Mono", monospace;
            font-size: 0.9rem;
            line-height: 1.55;
        }

        .grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 16px;
            margin-bottom: 24px;
        }

        .panel {
            min-width: 0;
            padding: 24px;
            border: 1px solid var(--line);
            border-radius: 8px;
            background: var(--panel);
        }

        .panel.large {
            grid-column: span 2;
        }

        dl {
            display: grid;
            gap: 10px;
            margin: 0;
        }

        .row {
            display: grid;
            grid-template-columns: 145px minmax(0, 1fr);
            gap: 12px;
            padding-bottom: 10px;
            border-bottom: 1px solid var(--line);
        }

        .row:last-child {
            padding-bottom: 0;
            border-bottom: 0;
        }

        dt {
            color: var(--muted);
            font-size: 0.8rem;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.06em;
        }

        dd {
            min-width: 0;
            margin: 0;
            overflow-wrap: anywhere;
            font-family: "SFMono-Regular", Consolas, "Liberation Mono", monospace;
            font-size: 0.92rem;
        }

        .checks {
            display: grid;
            gap: 10px;
            margin: 0;
            padding: 0;
            list-style: none;
        }

        .checks li {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding: 11px 0;
            border-bottom: 1px solid var(--line);
        }

        .checks li:last-child {
            border-bottom: 0;
        }

        .pill {
            flex: 0 0 auto;
            padding: 4px 9px;
            border-radius: 999px;
            background: #e2f4ef;
            color: var(--accent-strong);
            font-size: 0.78rem;
            font-weight: 800;
        }

        .actions {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin-top: 20px;
        }

        .button {
            display: inline-flex;
            min-height: 40px;
            align-items: center;
            justify-content: center;
            padding: 9px 13px;
            border: 1px solid var(--accent);
            border-radius: 8px;
            background: var(--accent);
            color: #fff;
            font-size: 0.94rem;
            font-weight: 800;
        }

        .button.secondary {
            background: transparent;
            color: var(--accent-strong);
        }

        footer {
            color: var(--muted);
            font-size: 0.9rem;
        }

        @media (max-width: 860px) {
            header,
            .grid {
                grid-template-columns: 1fr;
            }

            .panel.large {
                grid-column: auto;
            }

            .hero,
            .status,
            .panel {
                padding: 20px;
            }
        }

        @media (max-width: 560px) {
            main {
                width: min(100% - 24px, 1120px);
                padding: 24px 0;
            }

            .row {
                grid-template-columns: 1fr;
                gap: 4px;
            }
        }
    </style>
</head>
<body>
<main>
    <header>
        <section class="hero">
            <div class="badge">Vercel PHP runtime</div>
            <h1>PHP on Vercel</h1>
            <p>This proof of concept serves HTML and JSON from a PHP front controller running as a Vercel Function.</p>
            <div class="actions">
                <a class="button" href="/api/status">Open JSON status</a>
                <a class="button secondary" href="/headers">Inspect headers</a>
            </div>
        </section>

        <aside class="status">
            <h2>Runtime snapshot</h2>
            <pre class="code"><?= h(json_encode([
                'php' => $payload['php']['version'],
                'sapi' => $payload['php']['sapi'],
                'path' => $payload['request']['path'],
                'time' => $payload['timestamp'],
            ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)) ?></pre>
        </aside>
    </header>

    <section class="grid" aria-label="Runtime details">
        <article class="panel large">
            <h2>Vercel environment</h2>
            <dl>
                <?= render_row('VERCEL', $vercel['VERCEL']) ?>
                <?= render_row('VERCEL_ENV', $vercel['VERCEL_ENV']) ?>
                <?= render_row('VERCEL_REGION', $vercel['VERCEL_REGION']) ?>
                <?= render_row('VERCEL_URL', $vercel['VERCEL_URL']) ?>
                <?= render_row('AWS_REGION', $vercel['AWS_REGION']) ?>
            </dl>
        </article>

        <article class="panel">
            <h2>Extensions</h2>
            <ul class="checks">
                <?php foreach ($extensions as $extension => $loaded): ?>
                    <li><span><?= h($extension) ?></span><span class="pill"><?= $loaded ? 'loaded' : 'missing' ?></span></li>
                <?php endforeach; ?>
            </ul>
        </article>

        <article class="panel">
            <h2>Request</h2>
            <dl>
                <?= render_row('method', $payload['request']['method']) ?>
                <?= render_row('path', $payload['request']['path']) ?>
                <?= render_row('host', $payload['request']['host']) ?>
            </dl>
        </article>

        <article class="panel large">
            <h2>Try these routes</h2>
            <p><a href="/">/</a>, <a href="/api/status">/api/status</a>, <a href="/health">/health</a>, and <a href="/headers">/headers</a> are all handled by the same PHP entrypoint.</p>
        </article>
    </section>

    <footer>
        Generated by <code>api/index.php</code>. Static framework build step is not required for this demo.
    </footer>
</main>
</body>
</html>
    <?php
}

$path = rtrim(request_path(), '/') ?: '/';

if (in_array($path, ['/api/status', '/health'], true)) {
    send_json(runtime_payload());
    return;
}

if ($path === '/headers') {
    send_json([
        'ok' => true,
        'headers' => get_header_map(),
        'server' => [
            'request_uri' => $_SERVER['REQUEST_URI'] ?? null,
            'remote_addr' => $_SERVER['REMOTE_ADDR'] ?? null,
            'server_software' => $_SERVER['SERVER_SOFTWARE'] ?? null,
        ],
    ]);
    return;
}

if ($path === '/' || $path === '/api/index.php') {
    render_home();
    return;
}

send_json([
    'ok' => false,
    'error' => 'Not found',
    'path' => $path,
], 404);
