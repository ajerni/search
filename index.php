<?php

require_once __DIR__ . '/auth.php';

startSession();

if (isset($_GET['logout'])) {
    logout();
    header('Location: index.php');
    exit;
}

$loginError = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['password'])) {
    if (attemptLogin(trim((string) $_POST['password']))) {
        header('Location: index.php');
        exit;
    }

    $loginError = 'Incorrect password. Please try again.';
}

if (!isAuthenticated()) {
    $errorHtml = $loginError !== ''
        ? '<p class="login-error">' . htmlspecialchars($loginError, ENT_QUOTES, 'UTF-8') . '</p>'
        : '';

    echo <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Search Save – Login</title>
  <style>
    :root {
      --bg: #f4f6fb;
      --surface: #ffffff;
      --text: #1a1f36;
      --muted: #5c6378;
      --border: #e2e8f0;
      --accent: #4f46e5;
      --accent-hover: #4338ca;
      --accent-soft: #eef2ff;
      --shadow: 0 10px 40px rgba(15, 23, 42, 0.08);
      --radius: 14px;
    }

    * { box-sizing: border-box; }

    body {
      margin: 0;
      min-height: 100vh;
      padding: 2.5rem 1.25rem 3.5rem;
      font-family: "Segoe UI", system-ui, -apple-system, sans-serif;
      background:
        radial-gradient(circle at 12% 8%, #e0e7ff 0%, transparent 42%),
        radial-gradient(circle at 88% 92%, #fce7f3 0%, transparent 38%),
        radial-gradient(circle at 50% 50%, #f8fafc 0%, var(--bg) 70%);
      color: var(--text);
      line-height: 1.5;
    }

    .login-shell {
      max-width: 920px;
      margin: 0 auto;
      display: grid;
      gap: 2rem;
    }

    .login-card {
      width: min(100%, 420px);
      margin: 0 auto;
      background: var(--surface);
      border: 1px solid var(--border);
      border-radius: var(--radius);
      box-shadow: var(--shadow);
      padding: 2rem 1.5rem;
    }

    .login-card h1 {
      margin: 0 0 0.5rem;
      font-size: 1.75rem;
      text-align: center;
      letter-spacing: -0.02em;
    }

    .login-card > p {
      margin: 0 0 1.25rem;
      color: var(--muted);
      text-align: center;
    }

    label {
      display: block;
      margin-bottom: 0.4rem;
      font-size: 0.9rem;
      font-weight: 600;
      color: var(--muted);
    }

    input[type="password"] {
      width: 100%;
      padding: 0.9rem 1rem;
      border: 1px solid var(--border);
      border-radius: 10px;
      font-size: 1rem;
      outline: none;
    }

    input[type="password"]:focus {
      border-color: var(--accent);
      box-shadow: 0 0 0 3px var(--accent-soft);
    }

    button {
      width: 100%;
      margin-top: 1rem;
      padding: 0.9rem 1rem;
      border: none;
      border-radius: 10px;
      background: var(--accent);
      color: #fff;
      font-size: 1rem;
      font-weight: 600;
      cursor: pointer;
      transition: background 0.15s, transform 0.1s;
    }

    button:hover {
      background: var(--accent-hover);
    }

    button:active {
      transform: scale(0.99);
    }

    .login-error {
      margin: 0 0 1rem;
      padding: 0.75rem 0.9rem;
      border-radius: 10px;
      background: #fef2f2;
      color: #b91c1c;
      font-size: 0.92rem;
      text-align: center;
    }

    .glory {
      background: linear-gradient(180deg, rgba(255,255,255,0.92) 0%, rgba(255,255,255,0.78) 100%);
      border: 1px solid rgba(226, 232, 240, 0.9);
      border-radius: calc(var(--radius) + 4px);
      box-shadow: var(--shadow);
      padding: 2rem 1.5rem 2.25rem;
      backdrop-filter: blur(8px);
      position: relative;
      overflow: hidden;
    }

    .glory::before {
      content: "";
      position: absolute;
      inset: 0;
      background: linear-gradient(120deg, rgba(79,70,229,0.04) 0%, transparent 45%, rgba(236,72,153,0.04) 100%);
      pointer-events: none;
    }

    .glory-inner {
      position: relative;
      z-index: 1;
    }

    .glory-eyebrow {
      display: inline-flex;
      align-items: center;
      gap: 0.45rem;
      margin: 0 auto 0.85rem;
      padding: 0.35rem 0.75rem;
      border-radius: 999px;
      background: var(--accent-soft);
      color: var(--accent);
      font-size: 0.78rem;
      font-weight: 700;
      letter-spacing: 0.06em;
      text-transform: uppercase;
    }

    .glory-header {
      text-align: center;
      margin-bottom: 1.75rem;
    }

    .glory-header h2 {
      margin: 0 0 0.6rem;
      font-size: clamp(1.35rem, 3vw, 1.85rem);
      letter-spacing: -0.02em;
      line-height: 1.25;
    }

    .glory-header p {
      margin: 0 auto;
      max-width: 38rem;
      color: var(--muted);
      font-size: 1.02rem;
    }

    .pipeline {
      display: flex;
      align-items: stretch;
      justify-content: center;
      gap: 0;
      margin-bottom: 1.5rem;
      overflow-x: auto;
      padding-bottom: 0.25rem;
      scrollbar-width: thin;
    }

    .pipeline-step {
      flex: 1 1 0;
      min-width: 148px;
      text-align: center;
      position: relative;
    }

    .step-card {
      height: 100%;
      padding: 1.15rem 0.9rem 1rem;
      border-radius: 14px;
      border: 1px solid var(--border);
      background: var(--surface);
      box-shadow: 0 4px 18px rgba(15, 23, 42, 0.04);
      transition: transform 0.2s ease, box-shadow 0.2s ease, border-color 0.2s ease;
    }

    .pipeline-step:hover .step-card {
      transform: translateY(-3px);
      border-color: #c7d2fe;
      box-shadow: 0 12px 28px rgba(79, 70, 229, 0.12);
    }

    .step-icon {
      width: 42px;
      height: 42px;
      margin: 0 auto 0.75rem;
      display: grid;
      place-items: center;
      border-radius: 12px;
      background: linear-gradient(135deg, var(--accent-soft), #f8fafc);
      color: var(--accent);
      font-size: 1.15rem;
      font-weight: 700;
    }

    .step-name {
      display: block;
      margin-bottom: 0.3rem;
      font-size: 1rem;
      font-weight: 700;
      color: var(--accent);
      letter-spacing: -0.01em;
    }

    .step-tagline {
      display: block;
      font-size: 0.84rem;
      color: var(--muted);
      line-height: 1.35;
    }

    .pipeline-arrow {
      flex: 0 0 auto;
      align-self: center;
      width: 2rem;
      color: var(--accent-hover);
      font-size: 1.45rem;
      line-height: 1;
      opacity: 0.85;
      padding: 0 0.15rem;
      animation: pulse-arrow 2.4s ease-in-out infinite;
    }

    .pipeline-arrow:nth-of-type(4) { animation-delay: 0.4s; }
    .pipeline-arrow:nth-of-type(6) { animation-delay: 0.8s; }
    .pipeline-arrow:nth-of-type(8) { animation-delay: 1.2s; }

    @keyframes pulse-arrow {
      0%, 100% { opacity: 0.55; transform: translateX(0); }
      50% { opacity: 1; transform: translateX(2px); }
    }

    .workflow-summary {
      margin: 0 0 1.5rem;
      padding: 0.95rem 1.1rem;
      border-radius: 12px;
      background: linear-gradient(90deg, #f8fafc 0%, var(--accent-soft) 100%);
      border: 1px solid #e0e7ff;
      text-align: center;
      font-size: 0.95rem;
      color: #334155;
    }

    .workflow-summary strong {
      color: var(--text);
    }

    .glory-grid {
      display: grid;
      grid-template-columns: repeat(2, minmax(0, 1fr));
      gap: 0.85rem;
    }

    .glory-detail {
      padding: 1rem 1.05rem;
      border-radius: 12px;
      background: rgba(248, 250, 252, 0.9);
      border: 1px solid #edf2f7;
    }

    .glory-detail h3 {
      margin: 0 0 0.35rem;
      font-size: 0.92rem;
      font-weight: 700;
      color: var(--text);
    }

    .glory-detail p {
      margin: 0;
      font-size: 0.88rem;
      color: var(--muted);
      line-height: 1.45;
    }

    @media (max-width: 760px) {
      .pipeline {
        flex-direction: column;
        align-items: stretch;
        gap: 0.5rem;
      }

      .pipeline-arrow {
        transform: rotate(90deg);
        align-self: center;
        padding: 0.15rem 0;
        animation: none;
        opacity: 0.7;
      }

      .glory-grid {
        grid-template-columns: 1fr;
      }
    }
  </style>
</head>
<body>
  <div class="login-shell">
    <main class="login-card">
      <h1>Search Save</h1>
      <p>Enter the site password to continue.</p>
      {$errorHtml}
      <form method="post" action="index.php">
        <label for="password">Password</label>
        <input id="password" name="password" type="password" autocomplete="current-password" required autofocus>
        <button type="submit">Continue</button>
      </form>
    </main>

    <section class="glory" aria-labelledby="glory-title">
      <div class="glory-inner">
        <div class="glory-header">
          <div style="text-align:center">
            <span class="glory-eyebrow">Under the hood</span>
          </div>
          <h2 id="glory-title">A simple search box. A serious pipeline behind it.</h2>
          <p>
            Type a query and get results back in seconds — but every search quietly runs through
            a fully automated, production-grade workflow before it ever reaches your screen.
          </p>
        </div>

        <div class="pipeline" aria-label="Workflow pipeline">
          <div class="pipeline-step">
            <div class="step-card">
              <div class="step-icon" aria-hidden="true">⚡</div>
              <span class="step-name">Webhook</span>
              <span class="step-tagline">Trigger event</span>
            </div>
          </div>
          <span class="pipeline-arrow" aria-hidden="true">→</span>
          <div class="pipeline-step">
            <div class="step-card">
              <div class="step-icon" aria-hidden="true">⚙</div>
              <span class="step-name">trigger.dev</span>
              <span class="step-tagline">Automate workflow</span>
            </div>
          </div>
          <span class="pipeline-arrow" aria-hidden="true">→</span>
          <div class="pipeline-step">
            <div class="step-card">
              <div class="step-icon" aria-hidden="true">🔍</div>
              <span class="step-name">exa.ai</span>
              <span class="step-tagline">Semantic search</span>
            </div>
          </div>
          <span class="pipeline-arrow" aria-hidden="true">→</span>
          <div class="pipeline-step">
            <div class="step-card">
              <div class="step-icon" aria-hidden="true">🗄</div>
              <span class="step-name">Supabase</span>
              <span class="step-tagline">Save results</span>
            </div>
          </div>
        </div>

        <p class="workflow-summary">
          <strong>Workflow:</strong> Webhook → Trigger.dev → Exa.ai Search → Supabase (auto-save)
        </p>

        <div class="glory-grid">
          <article class="glory-detail">
            <h3>Sync-mode webhook</h3>
            <p>Your search hits a secure webhook endpoint and waits for the full pipeline to finish — no polling, no guesswork.</p>
          </article>
          <article class="glory-detail">
            <h3>Orchestrated by Trigger.dev</h3>
            <p>Reliable background jobs coordinate each step: validate input, call Exa, persist the payload, return structured output.</p>
          </article>
          <article class="glory-detail">
            <h3>Neural search via Exa.ai</h3>
            <p>Semantic search pulls rich results with titles, URLs, highlights, and images — far beyond plain keyword matching.</p>
          </article>
          <article class="glory-detail">
            <h3>Auto-saved to Supabase</h3>
            <p>Every query and its full result set lands in Postgres automatically, ready to browse by date range in the History tab.</p>
          </article>
        </div>
      </div>
    </section>
  </div>
</body>
</html>
HTML;
    exit;
}

readfile(__DIR__ . '/app.html');
