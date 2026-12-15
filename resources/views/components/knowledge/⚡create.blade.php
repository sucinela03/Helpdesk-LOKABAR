<?php

use App\Models\KnowledgeArticle;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Livewire\Component;
use Livewire\WithFileUploads;

new class extends Component
{
    use WithFileUploads;

    public string $title = '';
    public string $category = '';
    public string $content = '';

    public $imageUpload = null;
    public $attachment = null;

    public function mount(): void
    {
        abort_unless(
            in_array(Auth::user()?->role?->slug, ['petugas', 'admin']),
            403
        );
    }

    public function updatedImageUpload(): void
    {
        if (!$this->imageUpload) {
            return;
        }

        $this->validate([
            'imageUpload' => 'required|image|mimes:jpg,jpeg,png,webp|max:5120',
        ], [
            'imageUpload.required' => 'Silakan pilih gambar.',
            'imageUpload.image' => 'File harus berupa gambar.',
            'imageUpload.mimes' => 'Gambar harus JPG, JPEG, PNG, atau WEBP.',
            'imageUpload.max' => 'Ukuran gambar maksimal 5 MB.',
        ]);

        $path = $this->imageUpload->store('knowledge-images', 'public');

        if (!is_string($path) || $path === '') {
            $this->addError('imageUpload', 'Gagal menyimpan gambar.');
            $this->reset('imageUpload');
            return;
        }

        $url = '/storage/' . $path;

        $this->dispatch('knowledge-image-uploaded', url: $url);

        $this->reset('imageUpload');
    }

    public function save(): void
    {
        $this->validate([
            'title' => 'required|string|max:255',
            'category' => 'nullable|string|max:100',
            'content' => 'required|string|max:50000',
            'attachment' => 'nullable|file|mimes:pdf|max:5120',
        ], [
            'title.required' => 'Judul artikel wajib diisi.',
            'content.required' => 'Isi artikel wajib diisi.',
            'attachment.mimes' => 'Lampiran harus berupa file PDF.',
            'attachment.max' => 'Ukuran PDF maksimal 5 MB.',
        ]);

        $content = $this->content;

        if ($this->attachment) {
            $path = $this->attachment->store(
                'knowledge-attachments',
                'public'
            );

            if (!is_string($path) || $path === '') {
                $this->addError(
                    'attachment',
                    'Gagal menyimpan file PDF.'
                );

                return;
            }

            $url = '/storage/' . $path;
            $name = e($this->attachment->getClientOriginalName());

            $content .=
                '<div class="knowledge-attachment">'
                . '<strong>📎 Lampiran:</strong> '
                . '<a href="' . e($url) . '" target="_blank" rel="noopener noreferrer">'
                . $name
                . '</a>'
                . '</div>';
        }

        $article = KnowledgeArticle::create([
            'user_id' => Auth::id(),
            'title' => $this->title,
            'category' => $this->category ?: null,
            'content' => $content,
            'is_active' => true,
        ]);

        $this->redirectRoute('knowledge.show', $article);
    }
};
?>

<div class="si-create">

    <style>
        /* ============================================
           GLOBAL OVERFLOW PROTECTION
        ============================================ */

        html, body {
            overflow-x: hidden;
            max-width: 100%;
        }

        /* Force semua element di dalam .si-create ga overflow */
        .si-create {
            min-width: 0;
            max-width: 100%;
            overflow-x: clip;
        }

        .si-create *,
        .si-create *::before,
        .si-create *::after {
            max-width: 100%;
        }

        /* Biar flex item bisa shrink */
        .si-create .si-field,
        .si-create .si-field-label,
        .si-create .si-editor-wrap {
            min-width: 0;
        }

        /* ============================================
           VARIABLES
        ============================================ */

        .si-create {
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

            --shadow-xs: 0 1px 2px rgba(11, 18, 32, 0.04);
            --shadow-sm: 0 4px 12px rgba(11, 18, 32, 0.05);
            --ease: cubic-bezier(0.22, 1, 0.36, 1);

            display: flex;
            flex-direction: column;
            gap: 20px;
            width: 100%;
            max-width: 900px;
            margin: 0 auto;
        }

        .si-create *,
        .si-create *::before,
        .si-create *::after {
            box-sizing: border-box;
        }

        [x-cloak] {
            display: none !important;
        }

        /* ============================================
           HERO
        ============================================ */
        .si-hero {
            position: relative;
            overflow: hidden;
            border-radius: var(--radius-xl);
            padding: 28px 30px;

            background:
                radial-gradient(
                    circle at 90% 20%,
                    rgba(255, 255, 255, 0.15),
                    transparent 45%
                ),
                radial-gradient(
                    circle at 10% 90%,
                    rgba(0, 0, 0, 0.18),
                    transparent 45%
                ),
                linear-gradient(
                    135deg,
                    #1f6f2b 0%,
                    #298c37 55%,
                    #3da34a 100%
                );

            color: white;
            box-shadow: 0 16px 40px rgba(41, 140, 55, 0.22);
        }

        .si-hero::before {
            content: "";
            position: absolute;
            inset: 0;

            background-image:
                linear-gradient(
                    rgba(255, 255, 255, 0.05) 1px,
                    transparent 1px
                ),
                linear-gradient(
                    90deg,
                    rgba(255, 255, 255, 0.05) 1px,
                    transparent 1px
                );

            background-size: 36px 36px;

            mask-image: radial-gradient(
                ellipse at center,
                black 30%,
                transparent 80%
            );

            -webkit-mask-image: radial-gradient(
                ellipse at center,
                black 30%,
                transparent 80%
            );

            pointer-events: none;
        }

        .si-hero-inner {
            position: relative;
            z-index: 2;

            display: flex;
            align-items: center;
            gap: 18px;

            min-width: 0;
        }

        .si-hero-icon {
            flex-shrink: 0;

            width: 56px;
            height: 56px;

            display: flex;
            align-items: center;
            justify-content: center;

            border-radius: 14px;

            background: rgba(255, 255, 255, 0.15);
            border: 1px solid rgba(255, 255, 255, 0.2);

            color: white;
        }

        .si-hero-icon svg {
            width: 26px;
            height: 26px;
        }

        .si-hero-label {
            display: inline-flex;
            align-items: center;
            gap: 7px;

            padding: 5px 12px;

            border-radius: 999px;

            background: rgba(255, 255, 255, 0.15);
            border: 1px solid rgba(255, 255, 255, 0.2);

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

            color: rgba(255, 255, 255, 0.88);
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

            min-width: 0;
        }

        .si-card-head {
            display: flex;
            align-items: center;
            gap: 12px;

            padding: 20px 24px;

            border-bottom: 1px solid var(--ink-100);

            min-width: 0;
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

        .si-card-head-icon svg {
            width: 17px;
            height: 17px;
        }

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

        .si-card-body {
            padding: 24px;
            min-width: 0;
        }

        /* ============================================
           FORM
        ============================================ */
        .si-grid {
            display: grid;
            grid-template-columns: 1fr;
            gap: 18px;
            min-width: 0;
        }

        @media (min-width: 640px) {
            .si-grid {
                grid-template-columns: 1fr 1fr;
            }

            .si-grid .si-col-span-2 {
                grid-column: 1 / -1;
            }
        }

        .si-field {
            display: flex;
            flex-direction: column;
            min-width: 0;
        }

        .si-field-label {
            display: flex;
            align-items: center;
            gap: 6px;

            margin-bottom: 8px;

            font-size: 13px;
            font-weight: 700;

            color: var(--ink-800);

            min-width: 0;
            flex-wrap: wrap;
        }

        .si-field-label svg {
            width: 14px;
            height: 14px;

            color: var(--ink-400);

            flex-shrink: 0;
        }

        .si-field-label .req {
            color: var(--danger);
            margin-left: 2px;
        }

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

            min-width: 0;
        }

        .si-input::placeholder {
            color: var(--ink-300);
        }

        .si-input:focus {
            outline: none;

            border-color: var(--green);

            box-shadow: 0 0 0 3px rgba(41, 140, 55, 0.15);
        }

        .si-input.has-error {
            border-color: var(--danger);
            background: #fffafa;
        }

        .si-input[type="file"] {
            padding: 9px 12px;
            font-size: 13px;
            cursor: pointer;
            max-width: 100%;
        }

        .si-input[type="file"]::file-selector-button {
            margin-right: 12px;

            padding: 7px 14px;

            border: none;
            border-radius: 8px;

            background: var(--green-light);
            color: var(--green-dark);

            font-family: inherit;
            font-size: 12.5px;
            font-weight: 700;

            cursor: pointer;

            transition: background 0.2s var(--ease);
        }

        .si-input[type="file"]::file-selector-button:hover {
            background: #dcefdf;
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

            min-width: 0;
        }

        .si-error svg {
            flex-shrink: 0;

            width: 14px;
            height: 14px;

            margin-top: 1px;
        }

        .si-field-hint {
            margin: 7px 0 0;

            font-size: 12px;
            line-height: 1.5;

            color: var(--ink-400);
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

            min-width: 0;
            max-width: 100%;
        }

        .si-editor-wrap:focus-within {
            border-color: var(--green);

            box-shadow: 0 0 0 3px rgba(41, 140, 55, 0.15);
        }

        .si-editor-toolbar {
            display: flex;
            flex-wrap: wrap;
            align-items: center;

            gap: 2px;

            padding: 8px;

            background: var(--ink-50);

            border-bottom: 1px solid var(--ink-200);

            min-width: 0;
            max-width: 100%;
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

            flex-shrink: 0;
        }

        .si-tool-btn:hover {
            background: var(--ink-100);
            color: var(--green);
        }

        .si-tool-btn:active {
            transform: scale(0.95);
        }

        .si-tool-btn svg {
            width: 15px;
            height: 15px;
        }

        .si-tool-btn.is-wide {
            width: auto;
            padding: 0 12px;
        }

        .si-toolbar-divider {
            width: 1px;
            height: 22px;

            margin: 0 6px;

            background: var(--ink-200);

            flex-shrink: 0;
        }

        .si-editor {
            min-height: 320px;

            padding: 20px;

            font-size: 14px;
            line-height: 1.75;

            color: var(--ink-800);

            outline: none;

            word-break: break-word;
            overflow-wrap: anywhere;
            max-width: 100%;
        }

        .si-editor:empty::before,
        .si-editor[data-empty="true"]::before {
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

        .si-editor p {
            margin: 8px 0;
        }

        .si-editor ul,
        .si-editor ol {
            padding-left: 22px;
            margin: 8px 0;
        }

        .si-editor li {
            margin: 4px 0;
        }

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

        .si-editor img {
            display: block;

            max-width: 100%;
            height: auto;

            margin: 14px auto;

            border-radius: 10px;

            box-shadow: 0 4px 16px rgba(11, 18, 32, 0.08);
        }

        /* ============================================
           UPLOAD
        ============================================ */
        .si-upload-status {
            display: inline-flex;
            align-items: center;
            gap: 6px;

            margin-top: 8px;

            font-size: 12px;
            color: var(--green);
            font-weight: 600;
        }

        .si-spinner {
            width: 12px;
            height: 12px;

            border: 2px solid rgba(41, 140, 55, 0.25);
            border-top-color: var(--green);

            border-radius: 50%;

            animation: si-spin 0.7s linear infinite;

            flex-shrink: 0;
        }

        .si-spinner.is-light {
            border-color: rgba(255, 255, 255, 0.35);
            border-top-color: #ffffff;
        }

        @keyframes si-spin {
            to {
                transform: rotate(360deg);
            }
        }

        .si-file-preview {
            display: flex;
            align-items: center;
            justify-content: space-between;

            gap: 10px;

            margin-top: 10px;
            padding: 10px 12px;

            border: 1px solid var(--ink-200);
            border-radius: 10px;

            background: var(--ink-50);

            font-size: 12.5px;
            color: var(--ink-700);

            min-width: 0;
        }

        .si-file-remove {
            border: 0;

            background: transparent;

            color: var(--danger);

            font: inherit;
            font-weight: 700;

            cursor: pointer;

            flex-shrink: 0;
        }

        .knowledge-attachment {
            margin: 18px 0;

            padding: 12px 14px;

            border: 1px solid var(--ink-200);
            border-radius: 10px;

            background: var(--ink-50);
        }

        .knowledge-attachment a {
            color: var(--green);
            font-weight: 700;
            text-decoration: underline;
        }

        .knowledge-image {
            margin: 18px 0;
            text-align: center;
        }

        .knowledge-image img {
            max-width: 100%;
            height: auto;

            border-radius: 12px;

            box-shadow: 0 4px 18px rgba(11, 18, 32, 0.10);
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

            border: 1px solid rgba(41, 140, 55, 0.2);

            font-size: 12.5px;
            line-height: 1.5;

            color: #175623;

            min-width: 0;
        }

        .si-info svg {
            flex-shrink: 0;

            width: 16px;
            height: 16px;

            color: var(--green);

            margin-top: 1px;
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

            min-width: 0;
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

            min-width: 0;
        }

        .si-btn svg {
            width: 15px;
            height: 15px;
            flex-shrink: 0;
        }

        .si-btn:disabled {
            opacity: 0.6;
            cursor: not-allowed;
            transform: none !important;
        }

        .si-btn.is-ghost {
            background: white;

            color: var(--ink-600);

            border: 1px solid var(--ink-200);
        }

        .si-btn.is-ghost:hover {
            color: var(--green);

            border-color: rgba(41, 140, 55, 0.35);

            background: #fbfdfb;
        }

        .si-btn.is-primary {
            background: var(--green);
            color: white;

            box-shadow: 0 8px 20px rgba(41, 140, 55, 0.22);
        }

        .si-btn.is-primary:hover {
            background: var(--green-dark);

            transform: translateY(-2px);

            box-shadow: 0 14px 30px rgba(41, 140, 55, 0.3);
        }

        .si-btn.is-primary:active {
            transform: translateY(0);
        }

        /* ============================================
           ANIMATION
        ============================================ */
        .si-fade-up {
            animation: si-fade-up 0.5s var(--ease) both;
        }

        .si-fade-up[data-delay="1"] {
            animation-delay: 0.06s;
        }

        @keyframes si-fade-up {
            from {
                opacity: 0;
                transform: translateY(14px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @media (prefers-reduced-motion: reduce) {
            .si-create * {
                animation-duration: 0.01ms !important;
                transition-duration: 0.01ms !important;
            }
        }

        /* ============================================
           MOBILE
        ============================================ */
        @media (max-width: 640px) {
            .si-create {
                gap: 16px;
                max-width: 100%;
                padding: 0;
            }

            .si-hero {
                padding: 22px 20px;
                border-radius: 18px;
            }

            .si-hero-title {
                font-size: 22px;
            }

            .si-hero-desc {
                font-size: 13px;
            }

            .si-hero-icon {
                width: 48px;
                height: 48px;
                border-radius: 12px;
            }

            .si-hero-icon svg {
                width: 22px;
                height: 22px;
            }

            .si-card-head {
                padding: 16px 18px;
            }

            .si-card-body {
                padding: 18px;
            }

            .si-actions {
                padding: 16px 18px;
                flex-direction: column-reverse;
                gap: 10px;
            }

            .si-actions .si-btn {
                width: 100%;
            }

            /* ============================================
               TOOLBAR — overflow hanya di dalam toolbar
               (bukan di seluruh halaman)
            ============================================ */
            .si-editor-wrap {
                overflow: hidden;
                max-width: 100%;
            }

            .si-editor-toolbar {
                flex-wrap: nowrap;
                overflow-x: auto;
                overflow-y: hidden;
                -webkit-overflow-scrolling: touch;
                scrollbar-width: thin;
                max-width: 100%;
                width: 100%;

                /* Fade indicator di kanan */
                mask-image: linear-gradient(90deg, black 0%, black calc(100% - 30px), transparent 100%);
                -webkit-mask-image: linear-gradient(90deg, black 0%, black calc(100% - 30px), transparent 100%);
            }

            .si-editor-toolbar::-webkit-scrollbar {
                height: 3px;
            }

            .si-editor-toolbar::-webkit-scrollbar-thumb {
                background: var(--ink-300);
                border-radius: 4px;
            }

            .si-tool-btn {
                flex-shrink: 0;
            }

            .si-toolbar-divider {
                flex-shrink: 0;
            }

            .si-editor {
                min-height: 260px;
                padding: 16px;
                font-size: 13.5px;
                word-break: break-word;
                overflow-wrap: anywhere;
            }
        }
    </style>

    {{-- =====================================================
         HERO
    ====================================================== --}}
    <div class="si-hero si-fade-up">
        <div class="si-hero-inner">

            <div class="si-hero-icon">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                    <polyline points="14 2 14 8 20 8"/>
                    <line x1="12" y1="18" x2="12" y2="12"/>
                    <line x1="9" y1="15" x2="15" y2="15"/>
                </svg>
            </div>

            <div>
                <span class="si-hero-label">
                    <span class="si-hero-dot"></span>
                    Knowledge Base
                </span>

                <h1 class="si-hero-title">
                    Tambah Artikel Baru
                </h1>

                <p class="si-hero-desc">
                    Buat panduan atau informasi untuk membantu pengguna LOKABAR.
                </p>
            </div>

        </div>
    </div>

    {{-- =====================================================
         FORM
    ====================================================== --}}
    <form
        wire:submit="save"
        class="si-card si-fade-up"
        data-delay="1"
    >

        <div class="si-card-head">

            <span class="si-card-head-icon">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/>
                    <path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/>
                </svg>
            </span>

            <div>
                <h2 class="si-card-title">
                    Detail Artikel
                </h2>

                <p class="si-card-sub">
                    Isi informasi artikel di bawah ini
                </p>
            </div>

        </div>

        <div class="si-card-body">

            <div class="si-grid">

                {{-- =====================================================
                     JUDUL
                ====================================================== --}}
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
                        maxlength="255"
                        placeholder="Contoh: Cara Mengatasi Komputer Tidak Terhubung Internet"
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

                {{-- =====================================================
                     KATEGORI
                ====================================================== --}}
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
                        maxlength="100"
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

                {{-- =====================================================
                     EDITOR
                ====================================================== --}}
                <div class="si-field si-col-span-2">

                    <label class="si-field-label">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                            <polyline points="14 2 14 8 20 8"/>
                        </svg>

                        Isi Artikel
                        <span class="req">*</span>
                    </label>

                    <div
                        wire:ignore
                        x-data="{
                            editor: null,
                            uploading: false,

                            init() {
                                this.editor = this.$refs.editor;

                                const initial = @js($content);

                                if (initial) {
                                    this.editor.innerHTML = initial;
                                    this.updatePlaceholder();
                                }

                                // Sync ke Livewire (deferred)
                                this.editor.addEventListener('input', () => {
                                    this.$wire.set('content', this.editor.innerHTML, false);
                                    this.updatePlaceholder();
                                });

                                // Listener event upload gambar
                                Livewire.on('knowledge-image-uploaded', (payload) => {
                                    const data = Array.isArray(payload) ? payload[0] : payload;
                                    const url = data?.url;

                                    if (url) {
                                        this.insertImage(url);
                                    }

                                    this.uploading = false;
                                });
                            },

                            updatePlaceholder() {
                                // Set data-empty untuk placeholder robust
                                const isEmpty =
                                    !this.editor.textContent.trim() &&
                                    !this.editor.querySelector('img, hr');

                                this.editor.setAttribute(
                                    'data-empty',
                                    isEmpty ? 'true' : 'false'
                                );
                            },

                            command(cmd, value = null) {
                                this.editor.focus();
                                document.execCommand(cmd, false, value);

                                this.$wire.set('content', this.editor.innerHTML, false);
                                this.updatePlaceholder();
                            },

                            formatBlock(value) {
                                this.editor.focus();
                                document.execCommand('formatBlock', false, value);

                                this.$wire.set('content', this.editor.innerHTML, false);
                                this.updatePlaceholder();
                            },

                            createLink() {
                                const url = prompt('Masukkan URL:');

                                if (!url) return;

                                this.editor.focus();
                                document.execCommand('createLink', false, url);

                                this.$wire.set('content', this.editor.innerHTML, false);
                                this.updatePlaceholder();
                            },

                            insertImage(url) {
                                this.editor.focus();

                                document.execCommand(
                                    'insertHTML',
                                    false,
                                    '<div class=&quot;knowledge-image&quot;><img src=&quot;' + url + '&quot; alt=&quot;Gambar artikel&quot;></div><p><br></p>'.replaceAll('&quot;', '\"')
                                );

                                this.$wire.set('content', this.editor.innerHTML, false);
                                this.updatePlaceholder();
                            },

                            triggerImageUpload() {
                                this.uploading = true;
                                this.$refs.imageInput.click();
                            }
                        }"
                        class="si-editor-wrap"
                    >

                        <div class="si-editor-toolbar">

                            <button
                                type="button"
                                @click="command('bold')"
                                class="si-tool-btn"
                                title="Bold (Ctrl+B)"
                            >
                                <strong>B</strong>
                            </button>

                            <button
                                type="button"
                                @click="command('italic')"
                                class="si-tool-btn"
                                title="Italic (Ctrl+I)"
                            >
                                <em>I</em>
                            </button>

                            <button
                                type="button"
                                @click="command('underline')"
                                class="si-tool-btn"
                                title="Underline (Ctrl+U)"
                            >
                                <span style="text-decoration: underline;">U</span>
                            </button>

                            <span class="si-toolbar-divider"></span>

                            <button
                                type="button"
                                @click="formatBlock('h2')"
                                class="si-tool-btn is-wide"
                                title="Heading 2"
                            >
                                H2
                            </button>

                            <button
                                type="button"
                                @click="formatBlock('h3')"
                                class="si-tool-btn is-wide"
                                title="Heading 3"
                            >
                                H3
                            </button>

                            <button
                                type="button"
                                @click="formatBlock('p')"
                                class="si-tool-btn is-wide"
                                title="Paragraf"
                            >
                                P
                            </button>

                            <span class="si-toolbar-divider"></span>

                            <button
                                type="button"
                                @click="command('insertUnorderedList')"
                                class="si-tool-btn"
                                title="Bullet List"
                            >
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <line x1="8" y1="6" x2="21" y2="6"/>
                                    <line x1="8" y1="12" x2="21" y2="12"/>
                                    <line x1="8" y1="18" x2="21" y2="18"/>
                                    <line x1="3" y1="6" x2="3.01" y2="6"/>
                                    <line x1="3" y1="12" x2="3.01" y2="12"/>
                                    <line x1="3" y1="18" x2="3.01" y2="18"/>
                                </svg>
                            </button>

                            <button
                                type="button"
                                @click="command('insertOrderedList')"
                                class="si-tool-btn"
                                title="Numbered List"
                            >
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

                            <button
                                type="button"
                                @click="formatBlock('blockquote')"
                                class="si-tool-btn"
                                title="Quote"
                            >
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M3 21c3 0 7-1 7-8V5c0-1.25-.756-2.017-2-2H4c-1.25 0-2 .75-2 1.972V11c0 1.25.75 2 2 2 1 0 1 0 1 1v1c0 1-1 2-2 2s-1 .008-1 1.031V20c0 1 0 1 1 1z"/>
                                    <path d="M15 21c3 0 7-1 7-8V5c0-1.25-.757-2.017-2-2h-4c-1.25 0-2 .75-2 1.972V11c0 1.25.75 2 2 2h.75c0 2.25.25 4-2.75 4v3c0 1 0 1 1 1z"/>
                                </svg>
                            </button>

                            <button
                                type="button"
                                @click="createLink()"
                                class="si-tool-btn"
                                title="Insert Link"
                            >
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/>
                                    <path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/>
                                </svg>
                            </button>

                            <span class="si-toolbar-divider"></span>

                            {{-- Tombol Gambar --}}
                            <button
                                type="button"
                                @click="triggerImageUpload()"
                                class="si-tool-btn is-wide"
                                title="Tambah Gambar"
                            >
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <rect x="3" y="3" width="18" height="18" rx="2"/>
                                    <circle cx="8.5" cy="8.5" r="1.5"/>
                                    <polyline points="21 15 16 10 5 21"/>
                                </svg>
                                Gambar
                            </button>

                            <span
                                x-show="uploading"
                                x-cloak
                                class="si-upload-status"
                                style="margin-left: 8px; padding: 4px 10px; background: var(--green-light); border-radius: 6px;"
                            >
                                <span class="si-spinner"></span>
                                Mengunggah...
                            </span>

                            <input
                                x-ref="imageInput"
                                type="file"
                                wire:model.live="imageUpload"
                                accept="image/jpeg,image/png,image/webp"
                                style="display: none;"
                                x-on:livewire-upload-start="uploading = true"
                                x-on:livewire-upload-finish="uploading = false"
                                x-on:livewire-upload-error="uploading = false"
                                x-on:livewire-upload-cancel="uploading = false"
                            >

                            <button
                                type="button"
                                @click="command('removeFormat')"
                                class="si-tool-btn is-wide"
                                title="Clear Formatting"
                            >
                                Clear
                            </button>

                        </div>

                        <div
                            x-ref="editor"
                            contenteditable="true"
                            class="si-editor"
                            data-empty="true"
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

                    @error('imageUpload')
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

                {{-- =====================================================
                     LAMPIRAN PDF
                ====================================================== --}}
                <div class="si-field si-col-span-2">

                    <label
                        for="attachment"
                        class="si-field-label"
                    >
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M21.44 11.05l-9.19 9.19a6 6 0 0 1-8.49-8.49l9.19-9.19a4 4 0 0 1 5.66 5.66l-9.2 9.19a2 2 0 0 1-2.83-2.83l8.49-8.48"/>
                        </svg>

                        Lampiran PDF

                        <span class="opt">(opsional)</span>
                    </label>

                    <input
                        id="attachment"
                        type="file"
                        wire:model="attachment"
                        accept=".pdf,application/pdf"
                        class="si-input @error('attachment') has-error @enderror"
                    >

                    <p class="si-field-hint">
                        Gunakan untuk SOP, manual, atau dokumen pendukung.
                        Maksimal 1 PDF, ukuran 5 MB.
                    </p>

                    <div
                        wire:loading
                        wire:target="attachment"
                        class="si-upload-status"
                    >
                        <span class="si-spinner"></span>
                        Mengunggah PDF...
                    </div>

                    @if ($attachment)
                        <div class="si-file-preview">

                            <span style="display:inline-flex;align-items:center;gap:6px;min-width:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width:14px;height:14px;color:var(--green);flex-shrink:0;" aria-hidden="true">
                                    <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                                    <polyline points="14 2 14 8 20 8"/>
                                </svg>
                                {{ $attachment->getClientOriginalName() }}
                            </span>

                            <button
                                type="button"
                                wire:click="$set('attachment', null)"
                                class="si-file-remove"
                            >
                                Hapus
                            </button>

                        </div>
                    @endif

                    @error('attachment')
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

                {{-- =====================================================
                     INFO
                ====================================================== --}}
                <div class="si-field si-col-span-2">

                    <div class="si-info">

                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="12" cy="12" r="10"/>
                            <line x1="12" y1="16" x2="12" y2="12"/>
                            <line x1="12" y1="8" x2="12.01" y2="8"/>
                        </svg>

                        <span>
                            Artikel akan dibuat oleh akun yang sedang login
                            dan langsung aktif di Knowledge Base.
                        </span>

                    </div>

                </div>

            </div>

        </div>

        {{-- =====================================================
             ACTIONS
        ====================================================== --}}
        <div class="si-actions">

            <a
                href="{{ route('knowledge.index') }}"
                wire:navigate
                class="si-btn is-ghost"
            >
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <line x1="19" y1="12" x2="5" y2="12"/>
                    <polyline points="12 19 5 12 12 5"/>
                </svg>
                Batal
            </a>

            <button
                type="submit"
                wire:loading.attr="disabled"
                wire:target="save"
                class="si-btn is-primary"
            >
                <span
                    wire:loading.remove
                    wire:target="save"
                    style="display:inline-flex;align-items:center;gap:8px;"
                >
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/>
                        <polyline points="17 21 17 13 7 13 7 21"/>
                        <polyline points="7 3 7 8 15 8"/>
                    </svg>
                    Simpan Artikel
                </span>

                <span
                    wire:loading
                    wire:target="save"
                    style="display:inline-flex;align-items:center;gap:8px;"
                >
                    <span class="si-spinner is-light"></span>
                    Menyimpan...
                </span>
            </button>

        </div>

    </form>

</div>