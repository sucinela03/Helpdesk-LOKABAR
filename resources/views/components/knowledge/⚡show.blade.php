<?php

use App\Models\KnowledgeArticle;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

new class extends Component
{
    public KnowledgeArticle $article;

    public function mount(KnowledgeArticle $article): void
    {
        if (
            ! $article->is_active &&
            ! in_array(Auth::user()?->role?->slug, ['admin', 'petugas'])
        ) {
            abort(404);
        }

        $this->article = $article->load('user');
    }

    public function delete()
    {
        abort_unless(
            in_array(Auth::user()?->role?->slug, ['admin', 'petugas']),
            403
        );

        $this->article->delete();

        return $this->redirectRoute('knowledge.index', navigate: true);
    }
};
?>

<div class="si-public-show">
    <style>
        .si-public-show {
            --green: #298c37;
            --green-dark: #1f6f2b;
            --green-light: #eef8f0;
            --green-soft: #f4faf5;
            --ink-950: #07110a;
            --ink-900: #111827;
            --ink-800: #1f2937;
            --ink-700: #374151;
            --ink-600: #4b5563;
            --ink-500: #6b7280;
            --ink-400: #9ca3af;
            --ink-200: #e5e7eb;
            --ink-100: #f3f4f6;
            --ease: cubic-bezier(.22, 1, .36, 1);

            width: 100%;
            min-height: 100vh;
            background:
                radial-gradient(circle at 10% 10%, rgba(41,140,55,.06), transparent 28%),
                radial-gradient(circle at 90% 20%, rgba(41,140,55,.05), transparent 25%),
                #f8faf9;
            color: var(--ink-800);
            font-family: inherit;
        }

        .si-public-show *,
        .si-public-show *::before,
        .si-public-show *::after {
            box-sizing: border-box;
        }

        .si-show-container {
            width: min(1000px, calc(100% - 36px));
            margin: 0 auto;
            padding: 20px 0 60px;
        }

        .si-show-back {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            margin-bottom: 18px;
            color: var(--ink-500);
            text-decoration: none;
            font-size: 12.5px;
            font-weight: 750;
            transition: color .2s ease, transform .25s var(--ease);
        }

        .si-show-back svg {
            width: 15px;
            height: 15px;
            transition: transform .25s var(--ease);
        }

        .si-show-back:hover {
            color: var(--green);
            transform: translateX(-2px);
        }

        .si-show-back:hover svg {
            transform: translateX(-3px);
        }

        .si-show-hero {
            position: relative;
            overflow: hidden;
            padding: 38px;
            border-radius: 24px;
            background:
                radial-gradient(circle at 90% 15%, rgba(255,255,255,.18), transparent 25%),
                radial-gradient(circle at 5% 95%, rgba(0,0,0,.17), transparent 30%),
                linear-gradient(135deg, #1f6f2b 0%, #298c37 55%, #3da34a 100%);
            color: white;
            box-shadow: 0 22px 50px rgba(41,140,55,.20);
            animation: si-fade-up .55s var(--ease) both;
        }

        .si-show-hero::before {
            content: "";
            position: absolute;
            inset: 0;
            background-image:
                linear-gradient(rgba(255,255,255,.05) 1px, transparent 1px),
                linear-gradient(90deg, rgba(255,255,255,.05) 1px, transparent 1px);
            background-size: 38px 38px;
            mask-image: radial-gradient(ellipse at center, black 20%, transparent 80%);
            -webkit-mask-image: radial-gradient(ellipse at center, black 20%, transparent 80%);
            pointer-events: none;
        }

        .si-show-hero-content {
            position: relative;
            z-index: 2;
        }

        .si-show-eyebrow {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 6px 12px;
            border-radius: 999px;
            background: rgba(255,255,255,.14);
            border: 1px solid rgba(255,255,255,.20);
            font-size: 11px;
            font-weight: 800;
        }

        .si-show-dot {
            width: 7px;
            height: 7px;
            border-radius: 50%;
            background: #b9f5c9;
        }

        .si-show-title {
            max-width: 800px;
            margin: 16px 0 0;
            color: white;
            font-size: clamp(26px, 4vw, 38px);
            line-height: 1.15;
            font-weight: 900;
            letter-spacing: -1px;
        }

        .si-show-meta {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            margin-top: 20px;
        }

        .si-show-chip {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 6px 11px;
            border-radius: 999px;
            background: rgba(255,255,255,.13);
            border: 1px solid rgba(255,255,255,.18);
            color: white;
            font-size: 11px;
            font-weight: 700;
        }

        .si-show-chip svg {
            width: 13px;
            height: 13px;
            color: #b9f5c9;
        }

        .si-show-chip.active {
            background: rgba(185,245,201,.17);
            border-color: rgba(185,245,201,.28);
        }

        .si-show-actions-admin {
            position: relative;
            z-index: 2;
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            margin-top: 24px;
        }

        .si-show-admin-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 7px;
            min-height: 39px;
            padding: 0 14px;
            border-radius: 10px;
            font-size: 12px;
            font-weight: 800;
            text-decoration: none;
            cursor: pointer;
            transition: transform .25s var(--ease), background .25s var(--ease), border-color .25s ease;
        }

        .si-show-admin-btn svg {
            width: 14px;
            height: 14px;
        }

        .si-show-admin-btn.edit {
            color: var(--green);
            background: white;
            border: 1px solid white;
            box-shadow: 0 7px 18px rgba(0,0,0,.12);
        }

        .si-show-admin-btn.edit:hover {
            transform: translateY(-2px);
            background: #f4fff6;
        }

        .si-show-admin-btn.delete {
            color: white;
            background: rgba(255,255,255,.12);
            border: 1px solid rgba(255,255,255,.25);
        }

        .si-show-admin-btn.delete:hover {
            transform: translateY(-2px);
            background: rgba(220,38,38,.9);
            border-color: rgba(220,38,38,.9);
        }

        .si-show-card {
            margin-top: 18px;
            background: white;
            border: 1px solid var(--ink-200);
            border-radius: 18px;
            box-shadow: 0 12px 30px rgba(15,23,42,.08);
            overflow: hidden;
            animation: si-fade-up .55s .08s var(--ease) both;
        }

        .si-show-card-head {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 18px 25px;
            border-bottom: 1px solid var(--ink-100);
        }

        .si-show-card-icon,
        .si-show-info-icon {
            display: flex;
            align-items: center;
            justify-content: center;
            background: var(--green-light);
            color: var(--green);
        }

        .si-show-card-icon {
            width: 38px;
            height: 38px;
            flex: 0 0 38px;
            border-radius: 11px;
        }

        .si-show-card-icon svg {
            width: 18px;
            height: 18px;
        }

        .si-show-card-title {
            margin: 0;
            color: var(--ink-900);
            font-size: 14px;
            font-weight: 850;
        }

        .si-show-card-subtitle {
            margin: 3px 0 0;
            color: var(--ink-400);
            font-size: 11.5px;
        }

        .si-show-content {
            padding: 32px 36px;
            color: var(--ink-700);
            font-size: 15px;
            line-height: 1.85;
            overflow-wrap: anywhere;
        }

        .si-show-content > *:first-child { margin-top: 0; }
        .si-show-content > *:last-child { margin-bottom: 0; }

        .si-show-content h1,
        .si-show-content h2,
        .si-show-content h3,
        .si-show-content h4 {
            color: var(--ink-900);
            font-weight: 850;
            line-height: 1.3;
            letter-spacing: -.35px;
        }

        .si-show-content h1 { margin: 30px 0 13px; font-size: 27px; }
        .si-show-content h2 { margin: 28px 0 12px; font-size: 22px; }
        .si-show-content h3 { margin: 24px 0 10px; font-size: 18px; }
        .si-show-content h4 { margin: 20px 0 9px; font-size: 15px; }
        .si-show-content p { margin: 0 0 15px; }

        .si-show-content ul,
        .si-show-content ol {
            margin: 0 0 16px;
            padding-left: 25px;
        }

        .si-show-content li { margin: 6px 0; }

        .si-show-content a {
            color: var(--green);
            font-weight: 700;
            text-decoration: underline;
            text-underline-offset: 3px;
            overflow-wrap: anywhere;
        }

        .si-show-content a:hover { color: var(--green-dark); }

        .si-show-content blockquote {
            margin: 18px 0;
            padding: 8px 0 8px 17px;
            border-left: 3px solid var(--green);
            color: var(--ink-500);
            font-style: italic;
        }

        .si-show-content code {
            padding: 3px 6px;
            border-radius: 5px;
            background: var(--ink-100);
            color: var(--ink-800);
            font-size: 13px;
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
        }

        .si-show-content pre {
            margin: 18px 0;
            padding: 17px;
            overflow-x: auto;
            border-radius: 12px;
            background: #111827;
            color: #f3f4f6;
            font-size: 13px;
            line-height: 1.65;
        }

        .si-show-content pre code {
            padding: 0;
            background: transparent;
            color: inherit;
        }

        .si-show-content img {
            display: block;
            max-width: 100%;
            height: auto;
            margin: 18px auto;
            border-radius: 12px;
            box-shadow: 0 4px 14px rgba(15,23,42,.05);
        }

        .si-show-content table {
            width: 100%;
            display: block;
            overflow-x: auto;
            border-collapse: collapse;
        }

        .si-show-content hr {
            margin: 27px 0;
            border: none;
            border-top: 1px solid var(--ink-200);
        }

        .si-show-content strong {
            color: var(--ink-900);
            font-weight: 800;
        }

        .knowledge-attachment {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
            margin: 18px 0;
            padding: 14px 16px;
            border: 1px solid #dcefe0;
            border-radius: 12px;
            background: var(--green-soft);
            overflow-wrap: anywhere;
        }

        .knowledge-attachment a { word-break: break-word; }

        .si-show-info {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 14px;
            margin-top: 18px;
        }

        .si-show-info-item {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 18px;
            background: white;
            border: 1px solid var(--ink-200);
            border-radius: 15px;
            box-shadow: 0 4px 14px rgba(15,23,42,.05);
        }

        .si-show-info-icon {
            width: 40px;
            height: 40px;
            flex: 0 0 40px;
            border-radius: 11px;
        }

        .si-show-info-icon svg { width: 17px; height: 17px; }
        .si-show-info-label { font-size: 10px; font-weight: 850; letter-spacing: .55px; text-transform: uppercase; color: var(--ink-400); }
        .si-show-info-value { margin-top: 3px; color: var(--ink-800); font-size: 13px; font-weight: 800; }
        .si-show-info-sub { margin-top: 2px; color: var(--ink-400); font-size: 11px; }

        .si-show-bottom {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            margin-top: 20px;
        }

        .si-show-bottom-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 7px;
            min-height: 42px;
            padding: 0 16px;
            border-radius: 11px;
            color: var(--ink-600);
            background: white;
            border: 1px solid var(--ink-200);
            font-size: 12.5px;
            font-weight: 800;
            text-decoration: none;
            box-shadow: 0 4px 14px rgba(15,23,42,.05);
            transition: transform .25s var(--ease), color .2s ease, border-color .2s ease, background .2s ease;
        }

        .si-show-bottom-btn:hover {
            transform: translateY(-2px);
            color: var(--green);
            border-color: rgba(41,140,55,.28);
            background: var(--green-soft);
        }

        .si-show-bottom-btn svg { width: 15px; height: 15px; }

        @keyframes si-fade-up {
            from { opacity: 0; transform: translateY(15px); }
            to { opacity: 1; transform: translateY(0); }
        }

        @media (prefers-reduced-motion: reduce) {
            .si-public-show *,
            .si-public-show *::before,
            .si-public-show *::after {
                animation-duration: .01ms !important;
                animation-iteration-count: 1 !important;
                transition-duration: .01ms !important;
            }
        }

        @media (max-width: 700px) {
            .si-show-container {
                width: calc(100% - 24px);
                padding-top: 14px;
                padding-bottom: 40px;
            }

            .si-show-hero {
                padding: 28px 23px;
                border-radius: 20px;
            }

            .si-show-title { font-size: 28px; }
            .si-show-card-head { padding: 16px 19px; }
            .si-show-content { padding: 24px 20px; font-size: 14px; }
            .si-show-info { grid-template-columns: 1fr; }
        }

        @media (max-width: 500px) {
            .si-show-actions-admin {
                flex-direction: column;
            }

            .si-show-admin-btn,
            .si-show-bottom-btn {
                width: 100%;
            }

            .si-show-bottom {
                flex-direction: column;
                align-items: stretch;
            }

            .si-show-content {
                padding: 22px 17px;
            }

            .si-show-content h1 { font-size: 23px; }
            .si-show-content h2 { font-size: 20px; }
        }
    </style>

    <main class="si-show-container">

        {{-- KEMBALI --}}
        <a
            href="{{ route('knowledge.index') }}"
            wire:navigate
            class="si-show-back"
        >
            <svg
                xmlns="http://www.w3.org/2000/svg"
                viewBox="0 0 24 24"
                fill="none"
                stroke="currentColor"
                stroke-width="2.4"
                stroke-linecap="round"
                stroke-linejoin="round"
            >
                <line x1="19" y1="12" x2="5" y2="12"/>
                <polyline points="12 19 5 12 12 5"/>
            </svg>
            Kembali ke Knowledge Base
        </a>

        {{-- HERO ARTIKEL --}}
        <section class="si-show-hero">
            <div class="si-show-hero-content">
                <span class="si-show-eyebrow">
                    <span class="si-show-dot"></span>
                    Knowledge Base LOKABAR
                </span>

                <h1 class="si-show-title">
                    {{ $article->title }}
                </h1>

                <div class="si-show-meta">
                    @if ($article->category)
                        <span class="si-show-chip">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"/>
                                <line x1="7" y1="7" x2="7.01" y2="7"/>
                            </svg>
                            {{ $article->category }}
                        </span>
                    @endif

                    <span class="si-show-chip">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="12" r="10"/>
                            <polyline points="12 6 12 12 16 14"/>
                        </svg>
                        {{ $article->updated_at?->diffForHumans() }}
                    </span>

                    @if ($article->is_active)
                        <span class="si-show-chip active">
                            <span style="width:6px;height:6px;border-radius:50%;background:#b9f5c9;"></span>
                            Aktif
                        </span>
                    @endif
                </div>

                @if (in_array(Auth::user()?->role?->slug, ['admin', 'petugas']))
                    <div class="si-show-actions-admin">
                        <a
                            href="{{ route('knowledge.edit', $article) }}"
                            wire:navigate
                            class="si-show-admin-btn edit"
                        >
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M12 20h9"/>
                                <path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L8 18l-4 1 1-4 11.5-11.5z"/>
                            </svg>
                            Edit Artikel
                        </a>

                        <button
                            type="button"
                            wire:click="delete"
                            wire:confirm="Yakin ingin menghapus artikel ini?"
                            class="si-show-admin-btn delete"
                        >
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                <polyline points="3 6 5 6 21 6"/>
                                <path d="M19 6l-2 14a2 2 0 0 1-2 2H9a2 2 0 0 1-2-2L5 6"/>
                                <path d="M10 11v6"/>
                                <path d="M14 11v6"/>
                                <path d="M9 6V4a2 2 0 0 1 2-2h2a2 2 0 0 1 2 2v2"/>
                            </svg>
                            Hapus Artikel
                        </button>
                    </div>
                @endif
            </div>
        </section>

        {{-- ISI ARTIKEL --}}
        <article class="si-show-card">
            <div class="si-show-card-head">
                <div class="si-show-card-icon">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/>
                        <path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/>
                    </svg>
                </div>

                <div>
                    <h2 class="si-show-card-title">Isi Artikel</h2>
                    <p class="si-show-card-subtitle">Panduan lengkap dan informasi terkait</p>
                </div>
            </div>

            <div class="si-show-content">
                {!! $article->content !!}
            </div>
        </article>

        {{-- INFO --}}
        <section class="si-show-info">
            <div class="si-show-info-item">
                <div class="si-show-info-icon">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/>
                        <circle cx="12" cy="7" r="4"/>
                    </svg>
                </div>

                <div style="min-width:0;">
                    <div class="si-show-info-label">Dibuat Oleh</div>
                    <div class="si-show-info-value">{{ $article->user?->name ?? 'Tidak diketahui' }}</div>
                    <div class="si-show-info-sub">{{ $article->created_at?->format('d F Y, H:i') }}</div>
                </div>
            </div>

            <div class="si-show-info-item">
                <div class="si-show-info-icon">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="12" r="10"/>
                        <polyline points="12 6 12 12 16 14"/>
                    </svg>
                </div>

                <div style="min-width:0;">
                    <div class="si-show-info-label">Terakhir Diperbarui</div>
                    <div class="si-show-info-value">{{ $article->updated_at?->diffForHumans() }}</div>
                    <div class="si-show-info-sub">{{ $article->updated_at?->format('d F Y, H:i') }}</div>
                </div>
            </div>
        </section>

        {{-- BOTTOM NAV --}}
        <div class="si-show-bottom">
            <a
                href="{{ route('knowledge.index') }}"
                wire:navigate
                class="si-show-bottom-btn"
            >
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round">
                    <line x1="19" y1="12" x2="5" y2="12"/>
                    <polyline points="12 19 5 12 12 5"/>
                </svg>
                Kembali ke Knowledge Base
            </a>

            <a
                href="{{ route('home') }}"
                wire:navigate
                class="si-show-bottom-btn"
            >
                Halaman Awal
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round">
                    <path d="m5 12 7-7 7 7"/>
                    <path d="M12 19V5"/>
                </svg>
            </a>
        </div>

    </main>
</div>
