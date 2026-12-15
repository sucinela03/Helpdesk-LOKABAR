<?php

use App\Models\KnowledgeArticle;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

new class extends Component
{
    public KnowledgeArticle $article;

    public string $title = '';
    public string $category = '';
    public string $content = '';
    public bool $is_active = true;

    public function mount(KnowledgeArticle $article): void
    {
        abort_unless(
            in_array(Auth::user()?->role?->slug, ['petugas', 'admin']),
            403
        );

        $this->article = $article;

        $this->title = $article->title;
        $this->category = $article->category ?? '';
        $this->content = $article->content;
        $this->is_active = $article->is_active;
    }

    public function update(): void
    {
        $this->validate([
            'title' => 'required|string|max:255',
            'category' => 'nullable|string|max:100',
            'content' => 'required|string',
            'is_active' => 'boolean',
        ], [
            'title.required' => 'Judul artikel wajib diisi.',
            'content.required' => 'Isi artikel wajib diisi.',
        ]);

        $this->article->update([
            'title' => $this->title,
            'category' => $this->category ?: null,
            'content' => $this->content,
            'is_active' => $this->is_active,
        ]);

        $this->redirectRoute('knowledge.show', $this->article);
    }
};
?>

<div class="si-edit">

    <style>
        .si-edit {
            --green: #298c37;
            --green-dark: #1f6f2b;
            --green-light: #eef8f0;
            --ink-900: #0b1220;
            --ink-800: #111827;
            --ink-700: #1f2937;
            --ink-600: #374151;
            --ink-500: #4b5563;
            --ink-400: #6b7280;
            --ink-300: #9ca3af;
            --ink-200: #e5e7eb;
            --ink-100: #f3f4f6;
            --ink-50: #f9fafb;
            --danger: #dc2626;
            --radius-md: 12px;
            --radius-lg: 16px;
            --radius-xl: 20px;
            --shadow-xs: 0 1px 2px rgba(11,18,32,0.04);
            --shadow-md: 0 10px 30px rgba(11,18,32,0.08);
            --ease: cubic-bezier(0.22, 1, 0.36, 1);

            display: flex;
            flex-direction: column;
            gap: 20px;
            width: 100%;
            max-width: 900px;
            margin: 0 auto;
        }

        .si-edit * { box-sizing: border-box; }

        /* ============================================
           HERO
        ============================================ */

        .si-hero {
            position: relative;
            overflow: hidden;
            border-radius: var(--radius-xl);
            padding: 28px 30px;
            background:
                radial-gradient(circle at 90% 20%, rgba(255,255,255,0.15), transparent 45%),
                radial-gradient(circle at 10% 90%, rgba(0,0,0,0.18), transparent 45%),
                linear-gradient(135deg, #1f6f2b 0%, #298c37 55%, #3da34a 100%);
            color: white;
            box-shadow: 0 16px 40px rgba(41,140,55,0.22);
        }

        .si-hero::before {
            content: "";
            position: absolute;
            inset: 0;
            background-image:
                linear-gradient(rgba(255,255,255,0.05) 1px, transparent 1px),
                linear-gradient(90deg, rgba(255,255,255,0.05) 1px, transparent 1px);
            background-size: 36px 36px;
            mask-image: radial-gradient(ellipse at center, black 30%, transparent 80%);
            -webkit-mask-image: radial-gradient(ellipse at center, black 30%, transparent 80%);
            pointer-events: none;
        }

        .si-hero-inner {
            position: relative;
            z-index: 2;
            display: flex;
            align-items: center;
            gap: 18px;
        }

        .si-hero-icon {
            flex-shrink: 0;
            width: 56px;
            height: 56px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 14px;
            background: rgba(255,255,255,0.15);
            border: 1px solid rgba(255,255,255,0.2);
            color: white;
        }

        .si-hero-icon svg { width: 26px; height: 26px; }

        .si-hero-label {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            padding: 5px 12px;
            border-radius: 999px;
            background: rgba(255,255,255,0.15);
            border: 1px solid rgba(255,255,255,0.2);
            font-size: 11.5px;
            font-weight: 700;
        }

        .si-hero-dot {
            width: 7px;
            height: 7px;
            border-radius: 50%;
            background: #a7f3c0;
        }

        .si-hero-title {
            margin: 10px 0 0;
            font-size: clamp(20px, 3vw, 26px);
            font-weight: 800;
            letter-spacing: -0.5px;
            line-height: 1.2;
        }

        .si-hero-desc {
            margin: 6px 0 0;
            font-size: 13.5px;
            line-height: 1.6;
            color: rgba(255,255,255,0.88);
        }

        /* ============================================
           ARTICLE META
        ============================================ */

        .si-meta-bar {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 12px;
            padding: 14px 20px;
            background: white;
            border: 1px solid var(--ink-200);
            border-radius: var(--radius-lg);
            box-shadow: var(--shadow-xs);
            font-size: 12.5px;
            color: var(--ink-500);
        }

        .si-meta-item {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-weight: 600;
        }

        .si-meta-item svg {
            width: 14px;
            height: 14px;
            color: var(--ink-400);
        }

        .si-meta-divider {
            width: 1px;
            height: 16px;
            background: var(--ink-200);
        }

        .si-meta-status {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 4px 11px;
            border-radius: 999px;
            font-size: 11.5px;
            font-weight: 700;
        }

        .si-meta-status::before {
            content: "";
            width: 6px;
            height: 6px;
            border-radius: 50%;
            background: currentColor;
            opacity: 0.7;
        }

        .si-meta-status.is-active {
            background: #ecfdf5;
            color: #059669;
        }

        .si-meta-status.is-inactive {
            background: var(--ink-100);
            color: var(--ink-500);
        }

        /* ============================================
           CARD
        ============================================ */

        .si-card {
            background: white;
            border: 1px solid var(--ink-200);
            border-radius: var(--radius-lg);
            box-shadow: var(--shadow-xs);
            overflow: hidden;
        }

        .si-card-head {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 20px 24px;
            border-bottom: 1px solid var(--ink-100);
        }

        .si-card-head-icon {
            flex-shrink: 0;
            width: 36px;
            height: 36px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 10px;
            background: var(--green-light);
            color: var(--green);
        }

        .si-card-head-icon svg { width: 17px; height: 17px; }

        .si-card-title {
            margin: 0;
            font-size: 15px;
            font-weight: 750;
            color: var(--ink-900);
        }

        .si-card-sub {
            margin: 3px 0 0;
            font-size: 12.5px;
            color: var(--ink-400);
            font-weight: 500;
        }

        .si-card-body { padding: 24px; }

        /* ============================================
           FORM FIELDS
        ============================================ */

        .si-grid {
            display: grid;
            grid-template-columns: 1fr;
            gap: 18px;
        }

        @media (min-width: 640px) {
            .si-grid { grid-template-columns: 1fr 1fr; }
            .si-grid .si-col-span-2 { grid-column: 1 / -1; }
        }

        .si-field { display: flex; flex-direction: column; }

        .si-field-label {
            display: flex;
            align-items: center;
            gap: 6px;
            margin-bottom: 8px;
            font-size: 13px;
            font-weight: 700;
            color: var(--ink-800);
        }

        .si-field-label svg {
            width: 14px;
            height: 14px;
            color: var(--ink-400);
        }

        .si-field-label .req { color: var(--danger); margin-left: 2px; }
        .si-field-label .opt {
            font-weight: 500;
            color: var(--ink-400);
            font-size: 11.5px;
            margin-left: 4px;
        }

        .si-input {
            width: 100%;
            padding: 11px 14px;
            border: 1px solid var(--ink-200);
            border-radius: 10px;
            background: white;
            font-family: inherit;
            font-size: 13.5px;
            color: var(--ink-800);
            transition: all 0.2s var(--ease);
        }

        .si-input::placeholder { color: var(--ink-300); }

        .si-input:focus {
            outline: none;
            border-color: var(--green);
            box-shadow: 0 0 0 3px rgba(41,140,55,0.15);
        }

        .si-input.has-error {
            border-color: var(--danger);
            background: #fffafa;
        }

        .si-error {
            display: flex;
            align-items: flex-start;
            gap: 6px;
            margin-top: 7px;
            font-size: 12.5px;
            font-weight: 500;
            color: var(--danger);
            line-height: 1.5;
        }

        .si-error svg {
            flex-shrink: 0;
            width: 14px;
            height: 14px;
            margin-top: 1px;
        }

        /* ============================================
           EDITOR
        ============================================ */

        .si-editor-wrap {
            border: 1px solid var(--ink-200);
            border-radius: var(--radius-md);
            overflow: hidden;
            background: white;
            transition: all 0.2s var(--ease);
        }

        .si-editor-wrap:focus-within {
            border-color: var(--green);
            box-shadow: 0 0 0 3px rgba(41,140,55,0.15);
        }

        .si-editor-toolbar {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 2px;
            padding: 8px;
            background: var(--ink-50);
            border-bottom: 1px solid var(--ink-200);
        }

        .si-tool-btn {
            width: 34px;
            height: 34px;
            display: flex;
            align-items: center;
            justify-content: center;
            border: none;
            border-radius: 8px;
            background: transparent;
            color: var(--ink-600);
            font-family: inherit;
            font-size: 13px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.2s var(--ease);
        }

        .si-tool-btn:hover {
            background: var(--ink-100);
            color: var(--green);
        }

        .si-tool-btn:active { transform: scale(0.95); }
        .si-tool-btn svg { width: 15px; height: 15px; }
        .si-tool-btn.is-wide { width: auto; padding: 0 12px; }

        .si-toolbar-divider {
            width: 1px;
            height: 22px;
            margin: 0 6px;
            background: var(--ink-200);
        }

        .si-editor {
            min-height: 320px;
            padding: 20px;
            font-size: 14px;
            line-height: 1.75;
            color: var(--ink-800);
            outline: none;
        }

        .si-editor:empty::before {
            content: attr(data-placeholder);
            color: var(--ink-300);
            pointer-events: none;
        }

        .si-editor h2 {
            font-size: 18px;
            font-weight: 800;
            color: var(--ink-900);
            margin: 16px 0 8px;
            letter-spacing: -0.3px;
        }

        .si-editor h3 {
            font-size: 15.5px;
            font-weight: 750;
            color: var(--ink-800);
            margin: 14px 0 6px;
        }

        .si-editor p { margin: 8px 0; }
        .si-editor ul, .si-editor ol { padding-left: 22px; margin: 8px 0; }
        .si-editor li { margin: 4px 0; }

        .si-editor blockquote {
            border-left: 3px solid var(--green);
            padding-left: 12px;
            margin: 10px 0;
            color: var(--ink-500);
            font-style: italic;
        }

        .si-editor a {
            color: var(--green);
            text-decoration: underline;
        }

        /* ============================================
           INFO BOX
        ============================================ */

        .si-info {
            display: flex;
            gap: 10px;
            padding: 12px 14px;
            border-radius: 10px;
            background: var(--green-light);
            border: 1px solid rgba(41,140,55,0.2);
            font-size: 12.5px;
            line-height: 1.5;
            color: #175623;
        }

        .si-info svg {
            flex-shrink: 0;
            width: 16px;
            height: 16px;
            color: var(--green);
            margin-top: 1px;
        }

        /* ============================================
           STATUS TOGGLE
        ============================================ */

        .si-toggle {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 16px;
            border-radius: var(--radius-md);
            background: var(--ink-50);
            border: 1px solid var(--ink-200);
        }

        .si-toggle input {
            width: 18px;
            height: 18px;
            accent-color: var(--green);
            cursor: pointer;
            flex-shrink: 0;
        }

        .si-toggle-label {
            display: flex;
            flex-direction: column;
            gap: 2px;
        }

        .si-toggle-title {
            font-size: 13.5px;
            font-weight: 700;
            color: var(--ink-800);
        }

        .si-toggle-desc {
            font-size: 12px;
            color: var(--ink-400);
            font-weight: 500;
        }

        /* ============================================
           AUTHOR
        ============================================ */

        .si-author {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 14px 16px;
            border-radius: var(--radius-md);
            background: var(--green-light);
            border: 1px solid rgba(41,140,55,0.15);
        }

        .si-author-avatar {
            flex-shrink: 0;
            width: 38px;
            height: 38px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 11px;
            background: linear-gradient(135deg, #298c37, #1f6f2b);
            color: white;
            font-size: 15px;
            font-weight: 800;
        }

        .si-author-info { min-width: 0; flex: 1; }

        .si-author-label {
            font-size: 10.5px;
            font-weight: 800;
            letter-spacing: 0.6px;
            text-transform: uppercase;
            color: var(--green);
        }

        .si-author-name {
            margin-top: 2px;
            font-size: 13.5px;
            font-weight: 700;
            color: #175623;
        }

        .si-author-date {
            margin-top: 2px;
            font-size: 11.5px;
            color: var(--ink-500);
            font-weight: 500;
        }

        /* ============================================
           ACTIONS
        ============================================ */

        .si-actions {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            padding: 18px 24px;
            background: var(--ink-50);
            border-top: 1px solid var(--ink-100);
        }

        .si-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 11px 20px;
            border: none;
            border-radius: 11px;
            font-family: inherit;
            font-size: 13.5px;
            font-weight: 700;
            text-decoration: none;
            cursor: pointer;
            white-space: nowrap;
            transition: all 0.25s var(--ease);
        }

        .si-btn svg { width: 15px; height: 15px; }

        .si-btn.is-ghost {
            background: white;
            color: var(--ink-600);
            border: 1px solid var(--ink-200);
        }

        .si-btn.is-ghost:hover {
            color: var(--green);
            border-color: rgba(41,140,55,0.35);
            background: #fbfdfb;
        }

        .si-btn.is-primary {
            background: var(--green);
            color: white;
            box-shadow: 0 8px 20px rgba(41,140,55,0.22);
        }

        .si-btn.is-primary:hover {
            background: var(--green-dark);
            transform: translateY(-2px);
            box-shadow: 0 14px 30px rgba(41,140,55,0.3);
        }

        .si-btn.is-primary:active { transform: translateY(0); }

        /* ============================================
           ANIMATIONS
        ============================================ */

        .si-fade-up {
            animation: si-fade-up 0.5s var(--ease) both;
        }

        .si-fade-up[data-delay="1"] { animation-delay: 0.06s; }
        .si-fade-up[data-delay="2"] { animation-delay: 0.12s; }
        .si-fade-up[data-delay="3"] { animation-delay: 0.18s; }

        @keyframes si-fade-up {
            from { opacity: 0; transform: translateY(14px); }
            to   { opacity: 1; transform: translateY(0); }
        }

        @media (prefers-reduced-motion: reduce) {
            .si-edit * {
                animation-duration: 0.01ms !important;
                transition-duration: 0.01ms !important;
            }
        }

        @media (max-width: 640px) {
            .si-hero { padding: 22px 20px; }
            .si-hero-inner { flex-direction: column; align-items: flex-start; }
            .si-card-body { padding: 20px 18px; }
            .si-actions { flex-direction: column; }
            .si-btn { width: 100%; }
        }
    </style>


    {{-- =====================================================
         HERO
    ====================================================== --}}
    <div class="si-hero si-fade-up">
        <div class="si-hero-inner">

            <div class="si-hero-icon">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/>
                    <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/>
                </svg>
            </div>

            <div>
                <span class="si-hero-label">
                    <span class="si-hero-dot"></span>
                    Knowledge Base
                </span>

                <h1 class="si-hero-title">
                    Edit Artikel
                </h1>

                <p class="si-hero-desc">
                    Perbarui informasi dan konten artikel Knowledge Base.
                </p>
            </div>

        </div>
    </div>


    {{-- =====================================================
         META BAR
    ====================================================== --}}
    <div class="si-meta-bar si-fade-up" data-delay="1">

        <span class="si-meta-item">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <circle cx="12" cy="12" r="10"/>
                <polyline points="12 6 12 12 16 14"/>
            </svg>
            Diperbarui {{ $article->updated_at?->diffForHumans() }}
        </span>

        <span class="si-meta-divider"></span>

        <span class="si-meta-item">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <rect x="3" y="4" width="18" height="16" rx="2"/>
                <path d="M8 2v4"/><path d="M16 2v4"/><path d="M3 10h18"/>
            </svg>
            Dibuat {{ $article->created_at?->format('d M Y') }}
        </span>

        <span class="si-meta-divider"></span>

        <span class="si-meta-status {{ $article->is_active ? 'is-active' : 'is-inactive' }}">
            {{ $article->is_active ? 'Aktif' : 'Nonaktif' }}
        </span>

    </div>


    {{-- =====================================================
         FORM
    ====================================================== --}}
    <form
        wire:submit="update"
        class="si-card si-fade-up"
        data-delay="2"
    >

        <div class="si-card-head">
            <span class="si-card-head-icon">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/>
                    <path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/>
                </svg>
            </span>
            <div>
                <h2 class="si-card-title">Detail Artikel</h2>
                <p class="si-card-sub">Perbarui informasi artikel di bawah ini</p>
            </div>
        </div>

        <div class="si-card-body">

            <div class="si-grid">

                {{-- Judul --}}
                <div class="si-field si-col-span-2">
                    <label for="title" class="si-field-label">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M4 7V4h16v3"/>
                            <path d="M9 20h6"/>
                            <path d="M12 4v16"/>
                        </svg>
                        Judul Artikel
                        <span class="req">*</span>
                    </label>
                    <input
                        id="title"
                        type="text"
                        wire:model="title"
                        class="si-input @error('title') has-error @enderror"
                    >
                    @error('title')
                        <p class="si-error">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <circle cx="12" cy="12" r="10"/>
                                <line x1="12" y1="8" x2="12" y2="12"/>
                                <line x1="12" y1="16" x2="12.01" y2="16"/>
                            </svg>
                            {{ $message }}
                        </p>
                    @enderror
                </div>

                {{-- Kategori --}}
                <div class="si-field si-col-span-2">
                    <label for="category" class="si-field-label">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"/>
                            <line x1="7" y1="7" x2="7.01" y2="7"/>
                        </svg>
                        Kategori
                        <span class="opt">(opsional)</span>
                    </label>
                    <input
                        id="category"
                        type="text"
                        wire:model="category"
                        placeholder="Contoh: Hardware, Software, Jaringan"
                        class="si-input @error('category') has-error @enderror"
                    >
                    @error('category')
                        <p class="si-error">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <circle cx="12" cy="12" r="10"/>
                                <line x1="12" y1="8" x2="12" y2="12"/>
                                <line x1="12" y1="16" x2="12.01" y2="16"/>
                            </svg>
                            {{ $message }}
                        </p>
                    @enderror
                </div>

                {{-- Editor --}}
                <div class="si-field si-col-span-2">
                    <label class="si-field-label">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                            <polyline points="14 2 14 8 20 8"/>
                            <line x1="16" y1="13" x2="8" y2="13"/>
                            <line x1="16" y1="17" x2="8" y2="17"/>
                        </svg>
                        Isi Artikel
                        <span class="req">*</span>
                    </label>

                    <div
                        wire:ignore
                        x-data="{
                            editor: null,

                            init() {
                                this.editor = this.$refs.editor;
                                this.editor.innerHTML = @js($content);

                                this.editor.addEventListener('input', () => {
                                    this.$wire.set('content', this.editor.innerHTML);
                                });
                            },

                            command(cmd, value = null) {
                                this.editor.focus();
                                document.execCommand(cmd, false, value);
                                this.$wire.set('content', this.editor.innerHTML);
                            },

                            formatBlock(value) {
                                this.editor.focus();
                                document.execCommand('formatBlock', false, value);
                                this.$wire.set('content', this.editor.innerHTML);
                            },

                            createLink() {
                                const url = prompt('Masukkan URL:');
                                if (url) {
                                    this.editor.focus();
                                    document.execCommand('createLink', false, url);
                                    this.$wire.set('content', this.editor.innerHTML);
                                }
                            }
                        }"
                        class="si-editor-wrap"
                    >
                        <div class="si-editor-toolbar">

                            <button type="button" @click="command('bold')" class="si-tool-btn" title="Bold (Ctrl+B)">
                                <strong>B</strong>
                            </button>

                            <button type="button" @click="command('italic')" class="si-tool-btn" title="Italic (Ctrl+I)">
                                <em>I</em>
                            </button>

                            <button type="button" @click="command('underline')" class="si-tool-btn" title="Underline (Ctrl+U)">
                                <span style="text-decoration:underline;">U</span>
                            </button>

                            <span class="si-toolbar-divider"></span>

                            <button type="button" @click="formatBlock('h2')" class="si-tool-btn is-wide" title="Heading 2">
                                H2
                            </button>

                            <button type="button" @click="formatBlock('h3')" class="si-tool-btn is-wide" title="Heading 3">
                                H3
                            </button>

                            <button type="button" @click="formatBlock('p')" class="si-tool-btn is-wide" title="Paragraf">
                                P
                            </button>

                            <span class="si-toolbar-divider"></span>

                            <button type="button" @click="command('insertUnorderedList')" class="si-tool-btn" title="Bullet List">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <line x1="8" y1="6" x2="21" y2="6"/>
                                    <line x1="8" y1="12" x2="21" y2="12"/>
                                    <line x1="8" y1="18" x2="21" y2="18"/>
                                    <line x1="3" y1="6" x2="3.01" y2="6"/>
                                    <line x1="3" y1="12" x2="3.01" y2="12"/>
                                    <line x1="3" y1="18" x2="3.01" y2="18"/>
                                </svg>
                            </button>

                            <button type="button" @click="command('insertOrderedList')" class="si-tool-btn" title="Numbered List">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <line x1="10" y1="6" x2="21" y2="6"/>
                                    <line x1="10" y1="12" x2="21" y2="12"/>
                                    <line x1="10" y1="18" x2="21" y2="18"/>
                                    <path d="M4 6h1v4"/>
                                    <path d="M4 10h2"/>
                                    <path d="M6 18H4c0-1 2-2 2-3s-1-1.5-2-1"/>
                                </svg>
                            </button>

                            <span class="si-toolbar-divider"></span>

                            <button type="button" @click="formatBlock('blockquote')" class="si-tool-btn" title="Quote">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M3 21c3 0 7-1 7-8V5c0-1.25-.756-2.017-2-2H4c-1.25 0-2 .75-2 1.972V11c0 1.25.75 2 2 2 1 0 1 0 1 1v1c0 1-1 2-2 2s-1 .008-1 1.031V20c0 1 0 1 1 1z"/>
                                    <path d="M15 21c3 0 7-1 7-8V5c0-1.25-.757-2.017-2-2h-4c-1.25 0-2 .75-2 1.972V11c0 1.25.75 2 2 2h.75c0 2.25.25 4-2.75 4v3c0 1 0 1 1 1z"/>
                                </svg>
                            </button>

                            <button type="button" @click="createLink()" class="si-tool-btn" title="Insert Link">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/>
                                    <path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/>
                                </svg>
                            </button>

                            <button type="button" @click="command('removeFormat')" class="si-tool-btn is-wide" title="Clear Formatting">
                                Clear
                            </button>

                        </div>

                        <div
                            x-ref="editor"
                            contenteditable="true"
                            class="si-editor"
                            data-placeholder="Tulis isi artikel di sini. Gunakan toolbar di atas untuk memformat teks..."
                        ></div>
                    </div>

                    @error('content')
                        <p class="si-error">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <circle cx="12" cy="12" r="10"/>
                                <line x1="12" y1="8" x2="12" y2="12"/>
                                <line x1="12" y1="16" x2="12.01" y2="16"/>
                            </svg>
                            {{ $message }}
                        </p>
                    @enderror
                </div>

                {{-- Status Toggle --}}
                <div class="si-field si-col-span-2">
                    <label class="si-toggle">
                        <input type="checkbox" wire:model="is_active">

                        <div class="si-toggle-label">
                            <span class="si-toggle-title">
                                Artikel aktif
                            </span>
                            <span class="si-toggle-desc">
                                Artikel akan terlihat dan bisa diakses oleh pengguna
                            </span>
                        </div>
                    </label>
                </div>

                {{-- Author --}}
                <div class="si-field si-col-span-2">
                    <div class="si-author">
                        <div class="si-author-avatar">
                            {{ strtoupper(substr($article->user?->name ?? '?', 0, 1)) }}
                        </div>
                        <div class="si-author-info">
                            <div class="si-author-label">Dibuat oleh</div>
                            <div class="si-author-name">
                                {{ $article->user?->name ?? 'Tidak diketahui' }}
                            </div>
                            <div class="si-author-date">
                                {{ $article->created_at?->format('d F Y, H:i') }}
                            </div>
                        </div>
                    </div>
                </div>

            </div>

        </div>

        <div class="si-actions">

            <a href="{{ route('knowledge.show', $article) }}" wire:navigate class="si-btn is-ghost">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <line x1="19" y1="12" x2="5" y2="12"/>
                    <polyline points="12 19 5 12 12 5"/>
                </svg>
                Batal
            </a>

            <button
                type="submit"
                wire:loading.attr="disabled"
                wire:target="update"
                class="si-btn is-primary"
            >
                <span wire:loading.remove wire:target="update" style="display:inline-flex;align-items:center;gap:8px;">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/>
                        <polyline points="17 21 17 13 7 13 7 21"/>
                        <polyline points="7 3 7 8 15 8"/>
                    </svg>
                    Simpan Perubahan
                </span>

                <span wire:loading wire:target="update" style="display:inline-flex;align-items:center;gap:8px;">
                    Menyimpan...
                </span>
            </button>

        </div>

    </form>

</div>