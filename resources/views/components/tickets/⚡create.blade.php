<?php

use App\Models\Category;
use App\Models\Ticket;
use App\Models\TicketAttachment;
use App\Models\TicketHistory;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Livewire\WithFileUploads;

new class extends Component
{
    use WithFileUploads;

    public array $attachments = [];

    public string $title = '';
    public string $description = '';
    public $category_id = '';
    public string $priority = 'sedang';
    public string $location = '';

    public function mount(): void
    {
        $role = Auth::user()?->role?->slug;

        // Hanya pegawai yang boleh membuat tiket
        if ($role !== 'pegawai') {
            abort(403, 'Hanya pegawai yang dapat membuat tiket.');
        }
    }

    public function save(): void
    {
        $this->validate([
            'title' => ['required', 'string', 'max:255'],

            'description' => ['required', 'string'],

            'category_id' => [
                'required',
                'exists:categories,id',
                function ($attribute, $value, $fail) {
                    $category = Category::where('id', $value)
                        ->where('is_active', true)
                        ->whereNull('department_id')
                        ->first();

                    if (!$category) {
                        $fail('Kategori tiket tidak valid.');
                    }
                },
            ],

            'priority' => [
                'required',
                'in:rendah,sedang,tinggi,kritis',
            ],

            'location' => [
                'nullable',
                'string',
                'max:255',
            ],

            'attachments' => [
                'nullable',
                'array',
                'max:5',
            ],

            'attachments.*' => [
                'file',
                'max:5120',
                'mimes:jpg,jpeg,png,webp,pdf',
            ],
        ]);

        /*
        |--------------------------------------------------------------------------
        | Buat nomor tiket
        |--------------------------------------------------------------------------
        */

        $ticketNumber = 'HD-' . now()->format('Y') . '-' .
            str_pad(
                (Ticket::max('id') ?? 0) + 1,
                6,
                '0',
                STR_PAD_LEFT
            );

        /*
        |--------------------------------------------------------------------------
        | Buat tiket
        |--------------------------------------------------------------------------
        */

        $ticket = Ticket::create([
            'ticket_number' => $ticketNumber,
            'user_id' => Auth::id(),
            'title' => $this->title,
            'description' => $this->description,
            'category_id' => $this->category_id,
            'priority' => $this->priority,
            'status' => 'baru',
            'location' => $this->location ?: null,
        ]);

        /*
        |--------------------------------------------------------------------------
        | Simpan history tiket
        |--------------------------------------------------------------------------
        */

        TicketHistory::create([
            'ticket_id' => $ticket->id,
            'user_id' => Auth::id(),
            'old_status' => null,
            'new_status' => 'baru',
            'note' => 'Tiket dibuat.',
        ]);

        /*
        |--------------------------------------------------------------------------
        | Simpan attachment / dokumentasi
        |--------------------------------------------------------------------------
        */

        foreach ($this->attachments as $attachment) {
            $path = $attachment->store(
                'ticket-attachments',
                'public'
            );

            TicketAttachment::create([
                'ticket_id' => $ticket->id,
                'user_id' => Auth::id(),
                'original_name' => $attachment->getClientOriginalName(),
                'file_path' => $path,
                'mime_type' => $attachment->getMimeType(),
                'file_size' => $attachment->getSize(),
            ]);
        }

        /*
        |--------------------------------------------------------------------------
        | Kembali ke daftar tiket
        |--------------------------------------------------------------------------
        */

        $this->redirectRoute('tickets.index');
    }

    public function with(): array
    {
        return [
            'categories' => Category::where('is_active', true)
                ->whereNull('department_id')
                ->orderBy('name')
                ->get(),
        ];
    }
}
?>

<div class="si-create">

    <style>
        .si-create {
            --sihelp-green: #298c37;
            --sihelp-green-dark: #1f6f2b;
            --sihelp-green-light: #eef8f0;
            --sihelp-green-glow: rgba(41, 140, 55, 0.18);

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
            --danger-bg: #fef2f2;

            --radius-md: 12px;
            --radius-lg: 16px;
            --radius-xl: 20px;

            --shadow-xs: 0 1px 2px rgba(11, 18, 32, 0.04);
            --shadow-sm: 0 4px 12px rgba(11, 18, 32, 0.05);
            --shadow-md: 0 10px 30px rgba(11, 18, 32, 0.08);

            --ease: cubic-bezier(0.22, 1, 0.36, 1);

            display: flex;
            flex-direction: column;
            gap: 22px;
            width: 100%;
            max-width: 880px;
            margin: 0 auto;
        }

        .si-create *,
        .si-create *::before,
        .si-create *::after {
            box-sizing: border-box;
        }

        /* ============================================
           HEADER
        ============================================ */

        .si-create-header {
            position: relative;
            overflow: hidden;
            border-radius: var(--radius-xl);
            padding: 28px 30px;
            background:
                radial-gradient(circle at 90% 20%, rgba(255, 255, 255, 0.15), transparent 45%),
                radial-gradient(circle at 10% 90%, rgba(0, 0, 0, 0.18), transparent 45%),
                linear-gradient(135deg, #1f6f2b 0%, #298c37 55%, #3da34a 100%);
            color: white;
            box-shadow: 0 16px 40px rgba(41, 140, 55, 0.22);
        }

        .si-create-header::before {
            content: "";
            position: absolute;
            inset: 0;
            background-image:
                linear-gradient(rgba(255, 255, 255, 0.05) 1px, transparent 1px),
                linear-gradient(90deg, rgba(255, 255, 255, 0.05) 1px, transparent 1px);
            background-size: 36px 36px;
            mask-image: radial-gradient(ellipse at center, black 30%, transparent 80%);
            -webkit-mask-image: radial-gradient(ellipse at center, black 30%, transparent 80%);
            pointer-events: none;
        }

        .si-create-header-inner {
            position: relative;
            z-index: 2;
            display: flex;
            flex-direction: column;
            gap: 16px;
        }

        @media (min-width: 640px) {
            .si-create-header-inner {
                flex-direction: row;
                align-items: center;
                justify-content: space-between;
            }
        }

        .si-create-label {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            padding: 5px 12px;
            border-radius: 999px;
            background: rgba(255, 255, 255, 0.15);
            border: 1px solid rgba(255, 255, 255, 0.2);
            font-size: 11.5px;
            font-weight: 700;
            letter-spacing: 0.4px;
            backdrop-filter: blur(8px);
            -webkit-backdrop-filter: blur(8px);
        }

        .si-create-label-dot {
            position: relative;
            width: 7px;
            height: 7px;
            border-radius: 50%;
            background: #a7f3c0;
        }

        .si-create-label-dot::after {
            content: "";
            position: absolute;
            inset: -3px;
            border-radius: 50%;
            background: #a7f3c0;
            opacity: 0.4;
            animation: si-pulse 2s ease-out infinite;
        }

        @keyframes si-pulse {
            0%   { transform: scale(0.6); opacity: 0.5; }
            100% { transform: scale(2.2); opacity: 0; }
        }

        .si-create-title {
            margin: 12px 0 0;
            font-size: clamp(22px, 3vw, 28px);
            font-weight: 800;
            letter-spacing: -0.6px;
            line-height: 1.2;
            color: white;
        }

        .si-create-desc {
            margin: 8px 0 0;
            font-size: 14px;
            line-height: 1.6;
            color: rgba(255, 255, 255, 0.88);
            max-width: 540px;
        }

        .si-create-header-icon {
            flex-shrink: 0;
            width: 60px;
            height: 60px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 16px;
            background: rgba(255, 255, 255, 0.15);
            border: 1px solid rgba(255, 255, 255, 0.2);
            color: white;
            backdrop-filter: blur(8px);
            -webkit-backdrop-filter: blur(8px);
        }

        .si-create-header-icon svg {
            width: 28px;
            height: 28px;
        }

        /* ============================================
           INFO BANNER
        ============================================ */

        .si-info {
            display: flex;
            gap: 12px;
            padding: 14px 16px;
            border-radius: var(--radius-md);
            background: var(--sihelp-green-light);
            border: 1px solid rgba(41, 140, 55, 0.2);
        }

        .si-info-icon {
            flex-shrink: 0;
            width: 34px;
            height: 34px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 10px;
            background: white;
            color: var(--sihelp-green);
            box-shadow: 0 2px 6px rgba(41, 140, 55, 0.12);
        }

        .si-info-icon svg {
            width: 17px;
            height: 17px;
        }

        .si-info-body {
            flex: 1;
            min-width: 0;
        }

        .si-info-title {
            margin: 0;
            font-size: 13.5px;
            font-weight: 750;
            color: #175623;
        }

        .si-info-text {
            margin: 4px 0 0;
            font-size: 12.5px;
            line-height: 1.6;
            color: #2a6b35;
        }

        /* ============================================
           FORM CARD
        ============================================ */

        .si-form {
            background: white;
            border: 1px solid var(--ink-200);
            border-radius: var(--radius-lg);
            box-shadow: var(--shadow-xs);
            overflow: hidden;
        }

        .si-form-section {
            padding: 22px 24px;
            border-bottom: 1px solid var(--ink-100);
        }

        .si-form-section:last-of-type {
            border-bottom: none;
        }

        .si-form-section-head {
            display: flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 18px;
        }

        .si-form-section-num {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 22px;
            height: 22px;
            border-radius: 7px;
            background: var(--sihelp-green-light);
            color: var(--sihelp-green);
            font-size: 11px;
            font-weight: 800;
        }

        .si-form-section-title {
            margin: 0;
            font-size: 13px;
            font-weight: 800;
            letter-spacing: 0.8px;
            text-transform: uppercase;
            color: var(--ink-500);
        }

        /* ============================================
           FIELDS
        ============================================ */

        .si-field {
            margin-bottom: 18px;
        }

        .si-field:last-child {
            margin-bottom: 0;
        }

        .si-field-label {
            display: block;
            margin-bottom: 8px;
            font-size: 13.5px;
            font-weight: 700;
            color: var(--ink-800);
            letter-spacing: -0.1px;
        }

        .si-field-label .req {
            color: var(--danger);
            margin-left: 2px;
        }

        .si-field-label .opt {
            font-weight: 500;
            color: var(--ink-400);
            font-size: 12px;
            margin-left: 4px;
        }

        .si-field-hint {
            margin-top: 6px;
            font-size: 12px;
            line-height: 1.55;
            color: var(--ink-400);
        }

        .si-input,
        .si-select,
        .si-textarea {
            width: 100%;
            padding: 12px 14px;
            border: 1px solid var(--ink-200);
            border-radius: 11px;
            background: white;
            font-family: inherit;
            font-size: 14px;
            color: var(--ink-800);
            line-height: 1.5;
            transition: all 0.2s var(--ease);
        }

        .si-input::placeholder,
        .si-textarea::placeholder {
            color: var(--ink-300);
        }

        .si-input:focus,
        .si-select:focus,
        .si-textarea:focus {
            outline: none;
            border-color: var(--sihelp-green);
            box-shadow: 0 0 0 3px rgba(41, 140, 55, 0.15);
        }

        .si-textarea {
            resize: vertical;
            min-height: 140px;
        }

        .si-select {
            appearance: none;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%236b7280' stroke-width='2.5' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpolyline points='6 9 12 15 18 9'/%3E%3C/svg%3E");
            background-repeat: no-repeat;
            background-position: right 14px center;
            background-size: 15px;
            padding-right: 42px;
            cursor: pointer;
        }

        /* Error state */
        .si-input.has-error,
        .si-select.has-error,
        .si-textarea.has-error {
            border-color: var(--danger);
            background: #fffafa;
        }

        .si-input.has-error:focus,
        .si-select.has-error:focus,
        .si-textarea.has-error:focus {
            box-shadow: 0 0 0 3px rgba(220, 38, 38, 0.15);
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
           PRIORITY OPTIONS
        ============================================ */

        .si-priority-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(120px, 1fr));
            gap: 10px;
        }

        .si-priority {
            position: relative;
            display: flex;
            flex-direction: column;
            align-items: flex-start;
            gap: 4px;
            padding: 12px 14px;
            border: 1.5px solid var(--ink-200);
            border-radius: 11px;
            background: white;
            cursor: pointer;
            transition: all 0.2s var(--ease);
            user-select: none;
        }

        .si-priority input {
            position: absolute;
            opacity: 0;
            pointer-events: none;
        }

        .si-priority:hover {
            border-color: rgba(41, 140, 55, 0.4);
            background: #fbfdfb;
        }

        .si-priority.is-active {
            border-color: var(--sihelp-green);
            background: var(--sihelp-green-light);
            box-shadow: 0 0 0 3px rgba(41, 140, 55, 0.12);
        }

        .si-priority-head {
            display: flex;
            align-items: center;
            gap: 7px;
        }

        .si-priority-dot {
            width: 9px;
            height: 9px;
            border-radius: 50%;
            background: var(--priority-color, var(--ink-400));
        }

        .si-priority[data-priority="rendah"] { --priority-color: #94a3b8; }
        .si-priority[data-priority="sedang"] { --priority-color: #3b82f6; }
        .si-priority[data-priority="tinggi"] { --priority-color: #f59e0b; }
        .si-priority[data-priority="kritis"] { --priority-color: #dc2626; }

        .si-priority-name {
            font-size: 13.5px;
            font-weight: 750;
            color: var(--ink-800);
        }

        .si-priority.is-active .si-priority-name {
            color: var(--sihelp-green-dark);
        }

        .si-priority-desc {
            font-size: 11.5px;
            color: var(--ink-400);
            font-weight: 500;
            line-height: 1.4;
        }

        .si-priority.is-active .si-priority-desc {
            color: #2a6b35;
        }

        /* ============================================
           FILE UPLOAD
        ============================================ */

        .si-upload {
            position: relative;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 28px 20px;
            border: 2px dashed var(--ink-200);
            border-radius: var(--radius-md);
            background: var(--ink-50);
            text-align: center;
            cursor: pointer;
            transition: all 0.25s var(--ease);
        }

        .si-upload:hover {
            border-color: rgba(41, 140, 55, 0.5);
            background: var(--sihelp-green-light);
        }

        .si-upload input[type="file"] {
            position: absolute;
            inset: 0;
            width: 100%;
            height: 100%;
            opacity: 0;
            cursor: pointer;
        }

        .si-upload-icon {
            width: 44px;
            height: 44px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 12px;
            background: white;
            color: var(--sihelp-green);
            box-shadow: 0 2px 8px rgba(41, 140, 55, 0.12);
            transition: transform 0.3s var(--ease);
        }

        .si-upload:hover .si-upload-icon {
            transform: scale(1.08) rotate(-4deg);
        }

        .si-upload-icon svg {
            width: 22px;
            height: 22px;
        }

        .si-upload-title {
            margin: 0;
            font-size: 13.5px;
            font-weight: 700;
            color: var(--ink-800);
        }

        .si-upload-text {
            margin: 0;
            font-size: 12px;
            color: var(--ink-400);
            line-height: 1.5;
        }

        /* Uploaded files list */
        .si-files {
            margin-top: 12px;
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .si-file {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 10px 12px;
            border: 1px solid var(--ink-200);
            border-radius: 10px;
            background: white;
            transition: all 0.2s var(--ease);
        }

        .si-file:hover {
            border-color: rgba(41, 140, 55, 0.3);
            background: #fbfdfb;
        }

        .si-file-icon {
            flex-shrink: 0;
            width: 32px;
            height: 32px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 9px;
            background: var(--sihelp-green-light);
            color: var(--sihelp-green);
        }

        .si-file-icon svg {
            width: 16px;
            height: 16px;
        }

        .si-file-name {
            flex: 1;
            min-width: 0;
            font-size: 12.5px;
            font-weight: 600;
            color: var(--ink-700);
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        /* Loading upload */
        .si-upload-loading {
            display: flex;
            align-items: center;
            gap: 8px;
            margin-top: 10px;
            padding: 10px 14px;
            border-radius: 10px;
            background: var(--sihelp-green-light);
            font-size: 12.5px;
            font-weight: 600;
            color: var(--sihelp-green);
        }

        .si-spinner {
            width: 14px;
            height: 14px;
            border: 2px solid rgba(41, 140, 55, 0.25);
            border-top-color: var(--sihelp-green);
            border-radius: 50%;
            animation: si-spin 0.7s linear infinite;
        }

        @keyframes si-spin {
            to { transform: rotate(360deg); }
        }

        /* ============================================
           FORM ACTIONS
        ============================================ */

        .si-actions {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding: 20px 24px;
            background: var(--ink-50);
            border-top: 1px solid var(--ink-100);
        }

        .si-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 12px 22px;
            border: none;
            border-radius: 11px;
            font-family: inherit;
            font-size: 14px;
            font-weight: 700;
            cursor: pointer;
            text-decoration: none;
            white-space: nowrap;
            transition: all 0.25s var(--ease);
        }

        .si-btn svg {
            width: 16px;
            height: 16px;
        }

        .si-btn.is-primary {
            background: var(--sihelp-green);
            color: white;
            box-shadow: 0 8px 20px var(--sihelp-green-glow);
        }

        .si-btn.is-primary:hover {
            background: var(--sihelp-green-dark);
            transform: translateY(-2px);
            box-shadow: 0 14px 30px var(--sihelp-green-glow);
        }

        .si-btn.is-primary:active {
            transform: translateY(0);
        }

        .si-btn.is-primary:disabled {
            opacity: 0.6;
            cursor: not-allowed;
            transform: none;
            box-shadow: none;
        }

        .si-btn.is-primary svg {
            transition: transform 0.25s var(--ease);
        }

        .si-btn.is-primary:hover svg {
            transform: translateX(3px);
        }

        .si-btn.is-ghost {
            background: white;
            color: var(--ink-600);
            border: 1px solid var(--ink-200);
        }

        .si-btn.is-ghost:hover {
            color: var(--ink-800);
            border-color: var(--ink-300);
            background: var(--ink-50);
        }

        @media (max-width: 640px) {
            .si-form-section {
                padding: 20px 18px;
            }

            .si-actions {
                padding: 16px 18px;
                flex-direction: column-reverse;
                gap: 10px;
            }

            .si-btn {
                width: 100%;
            }
        }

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
            .si-fade-up {
                animation: none !important;
                opacity: 1 !important;
                transform: none !important;
            }
            .si-create * {
                transition-duration: 0.01ms !important;
                animation-duration: 0.01ms !important;
            }
        }
    </style>


    {{-- =====================================================
         HEADER
    ====================================================== --}}
    <div class="si-create-header si-fade-up">
        <div class="si-create-header-inner">

            <div>
                <span class="si-create-label">
                    <span class="si-create-label-dot"></span>
                    Tiket Baru
                </span>

                <h1 class="si-create-title">
                    Buat Tiket Bantuan
                </h1>

                <p class="si-create-desc">
                    Sampaikan kebutuhan atau kendala IT Anda. Tim Helpdesk
                    akan segera menindaklanjuti tiket yang Anda buat.
                </p>
            </div>

            <div class="si-create-header-icon" aria-hidden="true">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                    <polyline points="14 2 14 8 20 8"/>
                    <line x1="12" y1="18" x2="12" y2="12"/>
                    <line x1="9" y1="15" x2="15" y2="15"/>
                </svg>
            </div>

        </div>
    </div>


    {{-- =====================================================
         INFO BANNER
    ====================================================== --}}
    <div class="si-info si-fade-up" data-delay="1">
        <div class="si-info-icon" aria-hidden="true">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="12" cy="12" r="10"/>
                <line x1="12" y1="16" x2="12" y2="12"/>
                <line x1="12" y1="8" x2="12.01" y2="8"/>
            </svg>
        </div>

        <div class="si-info-body">
            <p class="si-info-title">
                Nomor tiket dibuat otomatis
            </p>
            <p class="si-info-text">
                Setelah tiket disimpan, sistem akan membuat nomor tiket
                unik secara otomatis. Anda dapat memantau status tiket
                melalui halaman <strong>Daftar Tiket</strong>.
            </p>
        </div>
    </div>


    {{-- =====================================================
         FORM
    ====================================================== --}}
    <form
        wire:submit="save"
        class="si-form si-fade-up"
        data-delay="2"
        novalidate
    >

        {{-- ============================================
             SECTION 1: INFORMASI UTAMA
        ============================================ --}}
        <div class="si-form-section">

            <div class="si-form-section-head">
                <span class="si-form-section-num">1</span>
                <h2 class="si-form-section-title">Informasi Tiket</h2>
            </div>

            {{-- Judul --}}
            <div class="si-field">
                <label for="title" class="si-field-label">
                    Judul Masalah
                    <span class="req">*</span>
                </label>

                <input
                    id="title"
                    type="text"
                    wire:model="title"
                    placeholder="Contoh: Komputer tidak bisa menyala"
                    class="si-input @error('title') has-error @enderror"
                    autocomplete="off"
                >

                <p class="si-field-hint">
                    Tuliskan judul singkat yang menggambarkan masalah Anda.
                </p>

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
            <div class="si-field">
                <label for="category_id" class="si-field-label">
                    Kategori Layanan IT
                    <span class="req">*</span>
                </label>

                <select
                    id="category_id"
                    wire:model="category_id"
                    class="si-select @error('category_id') has-error @enderror"
                >
                    <option value="">-- Pilih Kategori --</option>

                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}">
                            {{ $category->name }}
                        </option>
                    @endforeach
                </select>

                <p class="si-field-hint">
                    Pilih kategori yang paling sesuai dengan kendala Anda.
                </p>

                @error('category_id')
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

            {{-- Lokasi --}}
            <div class="si-field">
                <label for="location" class="si-field-label">
                    Lokasi
                    <span class="opt">(opsional)</span>
                </label>

                <input
                    id="location"
                    type="text"
                    wire:model="location"
                    placeholder="Contoh: Ruang Keuangan Lt. 2"
                    class="si-input @error('location') has-error @enderror"
                    autocomplete="off"
                >

                @error('location')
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

        </div>


        {{-- ============================================
             SECTION 2: PRIORITAS
        ============================================ --}}
        <div class="si-form-section">

            <div class="si-form-section-head">
                <span class="si-form-section-num">2</span>
                <h2 class="si-form-section-title">Tingkat Prioritas</h2>
            </div>

            <div class="si-field">
                <label class="si-field-label">
                    Prioritas
                    <span class="req">*</span>
                </label>

                <div class="si-priority-grid">
                    @php
                        $priorityOptions = [
                            'rendah' => ['Rendah', 'Bisa ditangani nanti'],
                            'sedang' => ['Sedang', 'Perlu segera ditangani'],
                            'tinggi' => ['Tinggi', 'Mengganggu pekerjaan'],
                            'kritis' => ['Kritis', 'Pekerjaan terhenti'],
                        ];
                    @endphp

                    @foreach ($priorityOptions as $value => [$label, $desc])
                        <label
                            class="si-priority @if($priority === $value) is-active @endif"
                            data-priority="{{ $value }}"
                            wire:key="priority-{{ $value }}"
                        >
                            <input
                                type="radio"
                                name="priority"
                                value="{{ $value }}"
                                wire:model.live="priority"
                            >

                            <div class="si-priority-head">
                                <span class="si-priority-dot"></span>
                                <span class="si-priority-name">{{ $label }}</span>
                            </div>

                            <span class="si-priority-desc">{{ $desc }}</span>
                        </label>
                    @endforeach
                </div>

                @error('priority')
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

        </div>


        {{-- ============================================
             SECTION 3: DESKRIPSI
        ============================================ --}}
        <div class="si-form-section">

            <div class="si-form-section-head">
                <span class="si-form-section-num">3</span>
                <h2 class="si-form-section-title">Detail Kendala</h2>
            </div>

            <div class="si-field">
                <label for="description" class="si-field-label">
                    Deskripsi Masalah
                    <span class="req">*</span>
                </label>

                <textarea
                    id="description"
                    wire:model="description"
                    rows="6"
                    placeholder="Jelaskan kebutuhan atau kendala secara detail. Sertakan langkah yang sudah dicoba jika ada..."
                    class="si-textarea @error('description') has-error @enderror"
                ></textarea>

                <p class="si-field-hint">
                    Semakin detail deskripsi Anda, semakin cepat petugas dapat membantu.
                </p>

                @error('description')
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

        </div>


        {{-- ============================================
             SECTION 4: LAMPIRAN
        ============================================ --}}
        <div class="si-form-section">

            <div class="si-form-section-head">
                <span class="si-form-section-num">4</span>
                <h2 class="si-form-section-title">Lampiran</h2>
            </div>

            <div class="si-field">
                <label class="si-field-label">
                    Foto / Dokumentasi
                    <span class="opt">(opsional)</span>
                </label>

                <label class="si-upload">
                    <input
                        id="attachments"
                        type="file"
                        wire:model="attachments"
                        multiple
                        accept=".jpg,.jpeg,.png,.webp,.pdf"
                    >

                    <span class="si-upload-icon" aria-hidden="true">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
                            <polyline points="17 8 12 3 7 8"/>
                            <line x1="12" y1="3" x2="12" y2="15"/>
                        </svg>
                    </span>

                    <span class="si-upload-title">
                        Klik atau seret file ke sini
                    </span>

                    <span class="si-upload-text">
                        Maks. 5 file &middot; JPG, PNG, WEBP, PDF &middot; Maks. 5 MB per file
                    </span>
                </label>

                {{-- Loading upload --}}
                <div wire:loading wire:target="attachments" class="si-upload-loading">
                    <span class="si-spinner"></span>
                    Mengunggah file...
                </div>

                {{-- Daftar file --}}
                @if ($attachments)
                    <div class="si-files">
                        @foreach ($attachments as $attachment)
                            <div class="si-file" wire:key="attachment-{{ $loop->index }}">
                                <span class="si-file-icon" aria-hidden="true">
                                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M21.44 11.05l-9.19 9.19a6 6 0 0 1-8.49-8.49l9.19-9.19a4 4 0 0 1 5.66 5.66l-9.2 9.19a2 2 0 0 1-2.83-2.83l8.49-8.48"/>
                                    </svg>
                                </span>

                                <span class="si-file-name" title="{{ $attachment->getClientOriginalName() }}">
                                    {{ $attachment->getClientOriginalName() }}
                                </span>
                            </div>
                        @endforeach
                    </div>
                @endif

                @error('attachments')
                    <p class="si-error">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="12" cy="12" r="10"/>
                            <line x1="12" y1="8" x2="12" y2="12"/>
                            <line x1="12" y1="16" x2="12.01" y2="16"/>
                        </svg>
                        {{ $message }}
                    </p>
                @enderror

                @error('attachments.*')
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

        </div>


        {{-- ============================================
             ACTIONS
        ============================================ --}}
        <div class="si-actions">

            <a
                href="{{ route('tickets.index') }}"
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
                <span wire:loading.remove wire:target="save" style="display:inline-flex;align-items:center;gap:8px;">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <line x1="22" y1="2" x2="11" y2="13"/>
                        <polygon points="22 2 15 22 11 13 2 9 22 2"/>
                    </svg>
                    Kirim Tiket
                </span>

                <span wire:loading wire:target="save" style="display:inline-flex;align-items:center;gap:8px;">
                    <span class="si-spinner" style="border-top-color:#fff;border-color:rgba(255,255,255,0.3);border-top-color:#fff;"></span>
                    Mengirim...
                </span>
            </button>

        </div>

    </form>

</div>