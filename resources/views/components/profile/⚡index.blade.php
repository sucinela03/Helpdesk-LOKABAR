<?php

use App\Models\Unit;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

new class extends Component
{
    use WithFileUploads;

    public string $name = '';
    public string $nip = '';
    public string $email = '';
    public string $jabatan = '';
    public string $unit_id = '';
    public string $no_hp = '';

    /** @var TemporaryUploadedFile|null */
    public $photo = null;

    public function mount(): void
    {
        /** @var User $user */
        $user = Auth::user();

        $this->name = $user->name ?? '';
        $this->nip = $user->nip ?? '';
        $this->email = $user->email ?? '';
        $this->jabatan = $user->jabatan ?? '';
        $this->unit_id = $user->unit_id ?? '';
        $this->no_hp = $user->no_hp ?? '';
    }

    public function updatedPhoto(): void
    {
        $this->validate([
            'photo' => [
                'required',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:2048',
            ],
        ], [
            'photo.image' => 'File harus berupa gambar.',
            'photo.mimes' => 'Format foto harus JPG, JPEG, PNG, atau WEBP.',
            'photo.max' => 'Ukuran foto maksimal 2 MB.',
        ]);
    }

    public function uploadPhoto(): void
    {
        /** @var User $user */
        $user = Auth::user();

        $this->validate([
            'photo' => [
                'required',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:2048',
            ],
        ], [
            'photo.image' => 'File harus berupa gambar.',
            'photo.mimes' => 'Format foto harus JPG, JPEG, PNG, atau WEBP.',
            'photo.max' => 'Ukuran foto maksimal 2 MB.',
        ]);

        if ($user->profile_photo_path) {
            Storage::disk('public')->delete($user->profile_photo_path);
        }

        $path = $this->photo->store('profile-photos', 'public');

        $user->update([
            'profile_photo_path' => $path,
        ]);

        $this->reset('photo');

        session()->flash(
            'photo_success',
            'Foto profil berhasil diperbarui.'
        );
    }

    public function cancelPhotoSelection(): void
    {
        $this->reset('photo');
        $this->resetValidation('photo');
    }

    public function removePhoto(): void
    {
        /** @var User $user */
        $user = Auth::user();

        if ($user->profile_photo_path) {
            Storage::disk('public')->delete($user->profile_photo_path);

            $user->update([
                'profile_photo_path' => null,
            ]);
        }

        $this->reset('photo');

        session()->flash(
            'photo_success',
            'Foto profil berhasil dihapus.'
        );
    }

    public function save(): void
    {
        /** @var User $user */
        $user = Auth::user();

        $this->validate([
            'name' => [
                'required',
                'string',
                'max:255',
            ],

            'nip' => [
                'nullable',
                'string',
                'max:50',
                Rule::unique('users', 'nip')->ignore($user->id),
            ],

            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($user->id),
            ],

            'jabatan' => [
                'nullable',
                'string',
                'max:255',
            ],

            'unit_id' => [
                'nullable',
                'exists:units,id',
            ],

            'no_hp' => [
                'nullable',
                'string',
                'max:30',
            ],
        ]);

        $user->update([
            'name' => $this->name,
            'nip' => $this->nip ?: null,
            'email' => $this->email,
            'jabatan' => $this->jabatan ?: null,
            'unit_id' => $this->unit_id ?: null,
            'no_hp' => $this->no_hp ?: null,
        ]);

        session()->flash(
            'success',
            'Profil berhasil diperbarui.'
        );
    }

    public function with(): array
    {
        return [
            'units' => Unit::where('is_active', true)
                ->orderBy('name')
                ->get(),
        ];
    }
}
?>

<div class="si-profile">

    <style>
        .si-profile {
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
            max-width: 1000px;
            margin: 0 auto;
        }

        .si-profile *,
        .si-profile *::before,
        .si-profile *::after {
            box-sizing: border-box;
        }

        /* ============================================
           HERO HEADER
        ============================================ */

        .si-hero {
            position: relative;
            overflow: hidden;
            border-radius: var(--radius-xl);
            background:
                radial-gradient(circle at 85% 15%, rgba(255, 255, 255, 0.15), transparent 45%),
                radial-gradient(circle at 10% 90%, rgba(0, 0, 0, 0.18), transparent 45%),
                linear-gradient(135deg, #1f6f2b 0%, #298c37 55%, #3da34a 100%);
            color: white;
            box-shadow: 0 16px 40px rgba(41, 140, 55, 0.22);
        }

        .si-hero::before {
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

        .si-hero-bg-pattern {
            position: absolute;
            right: -60px;
            top: -60px;
            width: 260px;
            height: 260px;
            border-radius: 50%;
            background: radial-gradient(circle, rgba(255, 255, 255, 0.12), transparent 70%);
            pointer-events: none;
            animation: si-float 12s ease-in-out infinite;
        }

        @keyframes si-float {
            0%, 100% { transform: translate(0, 0); }
            50%      { transform: translate(-16px, 20px); }
        }

        .si-hero-inner {
            position: relative;
            z-index: 2;
            padding: 32px 32px 24px;
        }

        @media (max-width: 640px) {
            .si-hero-inner {
                padding: 24px 20px 20px;
            }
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
            letter-spacing: 0.4px;
            backdrop-filter: blur(8px);
            -webkit-backdrop-filter: blur(8px);
        }

        .si-hero-label-dot {
            position: relative;
            width: 7px;
            height: 7px;
            border-radius: 50%;
            background: #a7f3c0;
        }

        .si-hero-label-dot::after {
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

        .si-hero-title {
            margin: 14px 0 0;
            font-size: clamp(22px, 3vw, 28px);
            font-weight: 800;
            letter-spacing: -0.6px;
            line-height: 1.2;
            color: white;
        }

        .si-hero-desc {
            margin: 8px 0 0;
            font-size: 14px;
            line-height: 1.6;
            color: rgba(255, 255, 255, 0.88);
            max-width: 560px;
        }

        /* ============================================
           PROFILE IDENTITY CARD (overlap hero)
        ============================================ */

        .si-identity {
            position: relative;
            margin: -40px 24px 0;
            padding: 24px 26px;
            background: white;
            border: 1px solid var(--ink-200);
            border-radius: var(--radius-lg);
            box-shadow: var(--shadow-md);
        }

        @media (max-width: 640px) {
            .si-identity {
                margin: -30px 16px 0;
                padding: 20px 18px;
            }
        }

        .si-identity-inner {
            display: flex;
            flex-direction: column;
            gap: 22px;
            align-items: center;
            text-align: center;
        }

        @media (min-width: 640px) {
            .si-identity-inner {
                flex-direction: row;
                align-items: center;
                text-align: left;
                gap: 20px;
            }
        }

        /* Photo */
        .si-photo-wrap {
            position: relative;
            flex-shrink: 0;
        }

        .si-photo {
            width: 108px;
            height: 108px;
            border-radius: 24px;
            overflow: hidden;
            background: linear-gradient(135deg, #298c37, #1f6f2b);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 40px;
            font-weight: 800;
            letter-spacing: -1.5px;
            box-shadow: 0 12px 26px rgba(41, 140, 55, 0.28);
            position: relative;
        }

        .si-photo img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .si-photo-badge {
            position: absolute;
            bottom: -4px;
            right: -4px;
            width: 30px;
            height: 30px;
            border-radius: 50%;
            background: #10b981;
            border: 3px solid white;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            box-shadow: 0 4px 10px rgba(16, 185, 129, 0.4);
        }

        .si-photo-badge svg {
            width: 13px;
            height: 13px;
        }

        /* Info */
        .si-identity-info {
            flex: 1;
            min-width: 0;
        }

        .si-identity-name {
            margin: 0;
            font-size: 20px;
            font-weight: 800;
            color: var(--ink-900);
            letter-spacing: -0.4px;
        }

        .si-identity-email {
            margin: 5px 0 0;
            font-size: 13.5px;
            color: var(--ink-400);
            font-weight: 500;
        }

        .si-identity-meta {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            margin-top: 12px;
            justify-content: center;
        }

        @media (min-width: 640px) {
            .si-identity-meta {
                justify-content: flex-start;
            }
        }

        .si-meta-chip {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 4px 10px;
            border-radius: 999px;
            background: var(--sihelp-green-light);
            color: var(--sihelp-green);
            font-size: 11.5px;
            font-weight: 700;
            letter-spacing: 0.2px;
        }

        .si-meta-chip svg {
            width: 12px;
            height: 12px;
        }

        .si-meta-chip.is-neutral {
            background: var(--ink-100);
            color: var(--ink-500);
        }

        /* Photo buttons */
        .si-photo-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            justify-content: center;
        }

        @media (min-width: 640px) {
            .si-photo-actions {
                justify-content: flex-end;
            }
        }

        .si-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 7px;
            padding: 10px 16px;
            border: none;
            border-radius: 10px;
            font-family: inherit;
            font-size: 13.5px;
            font-weight: 700;
            cursor: pointer;
            white-space: nowrap;
            text-decoration: none;
            transition: all 0.25s var(--ease);
        }

        .si-btn svg {
            width: 15px;
            height: 15px;
        }

        .si-btn.is-primary {
            background: var(--sihelp-green);
            color: white;
            box-shadow: 0 6px 16px var(--sihelp-green-glow);
        }

        .si-btn.is-primary:hover {
            background: var(--sihelp-green-dark);
            transform: translateY(-1px);
            box-shadow: 0 10px 22px var(--sihelp-green-glow);
        }

        .si-btn.is-outline {
            background: white;
            color: var(--ink-600);
            border: 1px solid var(--ink-200);
        }

        .si-btn.is-outline:hover {
            border-color: rgba(41, 140, 55, 0.4);
            color: var(--sihelp-green);
            background: #fbfdfb;
        }

        .si-btn.is-danger {
            background: white;
            color: var(--danger);
            border: 1px solid rgba(220, 38, 38, 0.25);
        }

        .si-btn.is-danger:hover {
            background: var(--danger-bg);
            border-color: rgba(220, 38, 38, 0.5);
        }

        .si-file-hidden {
            position: absolute;
            width: 1px;
            height: 1px;
            padding: 0;
            margin: -1px;
            overflow: hidden;
            clip: rect(0, 0, 0, 0);
            white-space: nowrap;
            border: 0;
        }

        /* ============================================
           PHOTO PENDING BANNER
        ============================================ */

        .si-photo-pending {
            margin: 20px 24px 0;
            padding: 16px 20px;
            border-radius: var(--radius-md);
            background: linear-gradient(135deg, #f0faf2 0%, #eaf7ed 100%);
            border: 1px solid rgba(41, 140, 55, 0.25);
            display: flex;
            flex-direction: column;
            gap: 14px;
        }

        @media (min-width: 640px) {
            .si-photo-pending {
                flex-direction: row;
                align-items: center;
                justify-content: space-between;
            }
        }

        .si-photo-pending-info {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .si-photo-pending-icon {
            flex-shrink: 0;
            width: 38px;
            height: 38px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 11px;
            background: white;
            color: var(--sihelp-green);
            box-shadow: 0 4px 10px rgba(41, 140, 55, 0.12);
        }

        .si-photo-pending-icon svg {
            width: 18px;
            height: 18px;
        }

        .si-photo-pending-title {
            margin: 0;
            font-size: 13.5px;
            font-weight: 750;
            color: #175623;
        }

        .si-photo-pending-desc {
            margin: 3px 0 0;
            font-size: 12px;
            color: #2a6b35;
            line-height: 1.5;
        }

        .si-photo-pending-actions {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
        }

        /* ============================================
           GRID LAYOUT
        ============================================ */

        .si-grid {
            display: grid;
            grid-template-columns: 1fr;
            gap: 22px;
        }

        @media (min-width: 1024px) {
            .si-grid {
                grid-template-columns: minmax(0, 1fr) 300px;
            }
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
            background: var(--sihelp-green-light);
            color: var(--sihelp-green);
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
            letter-spacing: -0.2px;
        }

        .si-card-sub {
            margin: 3px 0 0;
            font-size: 12.5px;
            color: var(--ink-400);
            font-weight: 500;
        }

        .si-card-body {
            padding: 24px;
        }

        /* ============================================
           FORM FIELDS
        ============================================ */

        .si-field {
            margin-bottom: 18px;
        }

        .si-field:last-child {
            margin-bottom: 0;
        }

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

        .si-input,
        .si-select {
            width: 100%;
            padding: 12px 14px;
            border: 1px solid var(--ink-200);
            border-radius: 11px;
            background: white;
            font-family: inherit;
            font-size: 14px;
            color: var(--ink-800);
            transition: all 0.2s var(--ease);
        }

        .si-input::placeholder {
            color: var(--ink-300);
        }

        .si-input:focus,
        .si-select:focus {
            outline: none;
            border-color: var(--sihelp-green);
            box-shadow: 0 0 0 3px rgba(41, 140, 55, 0.15);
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

        .si-input.has-error,
        .si-select.has-error {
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
           SIDE CARD - ACCOUNT SUMMARY
        ============================================ */

        .si-side-item {
            display: flex;
            align-items: flex-start;
            gap: 12px;
            padding: 12px 0;
            border-bottom: 1px solid var(--ink-100);
        }

        .si-side-item:last-child {
            border-bottom: none;
            padding-bottom: 0;
        }

        .si-side-item:first-child {
            padding-top: 0;
        }

        .si-side-icon {
            flex-shrink: 0;
            width: 34px;
            height: 34px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 10px;
            background: var(--ink-100);
            color: var(--ink-500);
        }

        .si-side-icon svg {
            width: 15px;
            height: 15px;
        }

        .si-side-label {
            margin: 0;
            font-size: 11px;
            font-weight: 800;
            letter-spacing: 0.6px;
            text-transform: uppercase;
            color: var(--ink-400);
        }

        .si-side-value {
            margin: 3px 0 0;
            font-size: 13.5px;
            font-weight: 700;
            color: var(--ink-800);
            word-break: break-word;
        }

        .si-side-note {
            margin: 4px 0 0;
            font-size: 11.5px;
            color: var(--ink-400);
            line-height: 1.5;
        }

        /* Role highlight */
        .si-role-highlight {
            padding: 16px;
            border-radius: var(--radius-md);
            background: linear-gradient(135deg, #f0faf2 0%, #eaf7ed 100%);
            border: 1px solid rgba(41, 140, 55, 0.2);
            display: flex;
            gap: 12px;
            align-items: flex-start;
        }

        .si-role-highlight-icon {
            flex-shrink: 0;
            width: 38px;
            height: 38px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 11px;
            background: white;
            color: var(--sihelp-green);
            box-shadow: 0 4px 10px rgba(41, 140, 55, 0.12);
        }

        .si-role-highlight-icon svg {
            width: 18px;
            height: 18px;
        }

        .si-role-highlight-label {
            margin: 0;
            font-size: 10.5px;
            font-weight: 800;
            letter-spacing: 0.8px;
            text-transform: uppercase;
            color: #175623;
            opacity: 0.8;
        }

        .si-role-highlight-value {
            margin: 4px 0 0;
            font-size: 15px;
            font-weight: 800;
            color: #175623;
        }

        .si-role-highlight-note {
            margin: 4px 0 0;
            font-size: 11.5px;
            color: #2a6b35;
            line-height: 1.5;
        }

        /* ============================================
           ACTIONS
        ============================================ */

        .si-actions {
            display: flex;
            align-items: center;
            justify-content: flex-end;
            gap: 10px;
            padding: 18px 24px;
            background: var(--ink-50);
            border-top: 1px solid var(--ink-100);
        }

        .si-btn-submit {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 12px 24px;
            border: none;
            border-radius: 11px;
            background: var(--sihelp-green);
            color: white;
            font-family: inherit;
            font-size: 14px;
            font-weight: 700;
            cursor: pointer;
            box-shadow: 0 8px 20px var(--sihelp-green-glow);
            transition: all 0.25s var(--ease);
        }

        .si-btn-submit:hover {
            background: var(--sihelp-green-dark);
            transform: translateY(-2px);
            box-shadow: 0 14px 30px var(--sihelp-green-glow);
        }

        .si-btn-submit:disabled {
            opacity: 0.6;
            cursor: not-allowed;
            transform: none;
            box-shadow: none;
        }

        .si-btn-submit svg {
            width: 16px;
            height: 16px;
        }

        .si-spinner {
            width: 14px;
            height: 14px;
            border: 2px solid rgba(255, 255, 255, 0.35);
            border-top-color: white;
            border-radius: 50%;
            animation: si-spin 0.7s linear infinite;
        }

        @keyframes si-spin {
            to { transform: rotate(360deg); }
        }

        /* ============================================
           ALERT
        ============================================ */

        .si-alert {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 13px 16px;
            border-radius: var(--radius-md);
            font-size: 13.5px;
            font-weight: 600;
            animation: si-slide-down 0.4s var(--ease);
        }

        .si-alert.is-success {
            background: var(--sihelp-green-light);
            border: 1px solid rgba(41, 140, 55, 0.25);
            color: #175623;
        }

        .si-alert svg {
            flex-shrink: 0;
            width: 18px;
            height: 18px;
        }

        @keyframes si-slide-down {
            from { opacity: 0; transform: translateY(-8px); }
            to   { opacity: 1; transform: translateY(0); }
        }

        /* ============================================
           ANIMATIONS
        ============================================ */

        .si-fade-up {
            animation: si-fade-up 0.5s var(--ease) both;
        }

        .si-fade-up[data-delay="1"] { animation-delay: 0.06s; }
        .si-fade-up[data-delay="2"] { animation-delay: 0.12s; }

        @keyframes si-fade-up {
            from { opacity: 0; transform: translateY(14px); }
            to   { opacity: 1; transform: translateY(0); }
        }

        @media (prefers-reduced-motion: reduce) {
            .si-profile * {
                animation-duration: 0.01ms !important;
                animation-iteration-count: 1 !important;
                transition-duration: 0.01ms !important;
            }
            .si-hero-bg-pattern {
                animation: none !important;
            }
        }

        @media (max-width: 640px) {
            .si-card-body {
                padding: 20px 18px;
            }
            .si-actions {
                padding: 16px 18px;
            }
            .si-btn-submit {
                width: 100%;
            }
        }
    </style>


    {{-- =====================================================
         HERO
    ====================================================== --}}
    <div class="si-hero si-fade-up">
        <div class="si-hero-bg-pattern"></div>

        <div class="si-hero-inner">
            <span class="si-hero-label">
                <span class="si-hero-label-dot"></span>
                Pengaturan Akun
            </span>

            <h1 class="si-hero-title">
                Profil Saya
            </h1>

            <p class="si-hero-desc">
                Kelola informasi pribadi dan foto profil akun LOKABAR Anda.
            </p>
        </div>
    </div>


    {{-- =====================================================
         SUCCESS ALERTS
    ====================================================== --}}
    @if (session('success'))
        <div class="si-alert is-success">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/>
                <polyline points="22 4 12 14.01 9 11.01"/>
            </svg>
            {{ session('success') }}
        </div>
    @endif

    @if (session('photo_success'))
        <div class="si-alert is-success">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/>
                <polyline points="22 4 12 14.01 9 11.01"/>
            </svg>
            {{ session('photo_success') }}
        </div>
    @endif


    {{-- =====================================================
         IDENTITY CARD
    ====================================================== --}}
    <div class="si-identity si-fade-up" data-delay="1">
        <div class="si-identity-inner">

            {{-- Photo --}}
            <div class="si-photo-wrap">
                <div class="si-photo">
                    @if ($photo)
                        <img src="{{ $photo->temporaryUrl() }}" alt="Preview Foto">
                    @elseif (Auth::user()->profile_photo_path)
                    <img
                        src="{{ asset('storage/' . Auth::user()->profile_photo_path) }}"
                        alt="Foto Profil"
                        loading="eager"
                    >
                    @else
                        {{ Auth::user()->initials() }}
                    @endif
                </div>

                @if ($photo || Auth::user()->profile_photo_path)
                    <span class="si-photo-badge" aria-hidden="true">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round">
                            <polyline points="20 6 9 17 4 12"/>
                        </svg>
                    </span>
                @endif
            </div>

            {{-- Info --}}
            <div class="si-identity-info">
                <h2 class="si-identity-name">
                    {{ Auth::user()->name }}
                </h2>

                <p class="si-identity-email">
                    {{ Auth::user()->email }}
                </p>

                <div class="si-identity-meta">
                    <span class="si-meta-chip">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/>
                        </svg>
                        {{ Auth::user()->role?->name ?? 'Pengguna' }}
                    </span>

                    @if (Auth::user()->nip)
                        <span class="si-meta-chip is-neutral">
                            NIP: {{ Auth::user()->nip }}
                        </span>
                    @endif

                    @if (Auth::user()->unit?->name)
                        <span class="si-meta-chip is-neutral">
                            {{ Auth::user()->unit->name }}
                        </span>
                    @endif
                </div>
            </div>

            {{-- Actions --}}
            <div class="si-photo-actions">

                <label for="profile-photo" class="si-btn is-primary">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"/>
                        <circle cx="12" cy="13" r="4"/>
                    </svg>
                    {{ Auth::user()->profile_photo_path ? 'Ganti Foto' : 'Upload Foto' }}
                </label>

                <input
                    id="profile-photo"
                    type="file"
                    wire:model="photo"
                    accept="image/jpeg,image/png,image/webp"
                    class="si-file-hidden"
                >

                @if (Auth::user()->profile_photo_path || $photo)
                    <button
                        type="button"
                        wire:click="removePhoto"
                        wire:confirm="Yakin ingin menghapus foto profil?"
                        wire:loading.attr="disabled"
                        wire:target="removePhoto"
                        class="si-btn is-danger"
                    >
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <polyline points="3 6 5 6 21 6"/>
                            <path d="M19 6l-2 14a2 2 0 0 1-2 2H9a2 2 0 0 1-2-2L5 6"/>
                        </svg>
                        Hapus
                    </button>
                @endif

            </div>

        </div>

        {{-- Error --}}
        @error('photo')
            <p class="si-error" style="margin-top:16px;">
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
         PHOTO PENDING BANNER
    ====================================================== --}}
    @if ($photo)
        <div class="si-photo-pending si-fade-up">
            <div class="si-photo-pending-info">
                <div class="si-photo-pending-icon">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="12" cy="12" r="10"/>
                        <polyline points="12 6 12 12 16 14"/>
                    </svg>
                </div>
                <div>
                    <p class="si-photo-pending-title">
                        Foto baru siap digunakan
                    </p>
                    <p class="si-photo-pending-desc">
                        Klik "Gunakan Foto" untuk menyimpan, atau "Batal" untuk membatalkan.
                    </p>
                </div>
            </div>

            <div class="si-photo-pending-actions">
                <button
                    type="button"
                    wire:click="cancelPhotoSelection"
                    class="si-btn is-outline"
                >
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <line x1="18" y1="6" x2="6" y2="18"/>
                        <line x1="6" y1="6" x2="18" y2="18"/>
                    </svg>
                    Batal
                </button>

                <button
                    type="button"
                    wire:click="uploadPhoto"
                    wire:loading.attr="disabled"
                    wire:target="uploadPhoto"
                    class="si-btn is-primary"
                >
                    <span wire:loading.remove wire:target="uploadPhoto" style="display:inline-flex;align-items:center;gap:7px;">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <polyline points="20 6 9 17 4 12"/>
                        </svg>
                        Gunakan Foto
                    </span>

                    <span wire:loading wire:target="uploadPhoto" style="display:inline-flex;align-items:center;gap:7px;">
                        <span class="si-spinner"></span>
                        Menyimpan...
                    </span>
                </button>
            </div>
        </div>
    @endif


    {{-- =====================================================
         MAIN GRID
    ====================================================== --}}
    <div class="si-grid si-fade-up" data-delay="2">

        {{-- FORM --}}
        <div class="si-card">

            <div class="si-card-head">
                <span class="si-card-head-icon">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/>
                        <circle cx="12" cy="7" r="4"/>
                    </svg>
                </span>
                <div>
                    <h2 class="si-card-title">Informasi Pribadi</h2>
                    <p class="si-card-sub">Perbarui data profil Anda</p>
                </div>
            </div>

            <form wire:submit="save">

                <div class="si-card-body">

                    {{-- Nama --}}
                    <div class="si-field">
                        <label for="name" class="si-field-label">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/>
                                <circle cx="12" cy="7" r="4"/>
                            </svg>
                            Nama Lengkap
                            <span class="req">*</span>
                        </label>

                        <input
                            id="name"
                            type="text"
                            wire:model="name"
                            placeholder="Masukkan nama lengkap"
                            class="si-input @error('name') has-error @enderror"
                        >

                        @error('name')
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

                    {{-- Email --}}
                    <div class="si-field">
                        <label for="email" class="si-field-label">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/>
                                <polyline points="22,6 12,13 2,6"/>
                            </svg>
                            Email
                            <span class="req">*</span>
                        </label>

                        <input
                            id="email"
                            type="email"
                            wire:model="email"
                            placeholder="nama@email.com"
                            class="si-input @error('email') has-error @enderror"
                        >

                        @error('email')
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

                    {{-- NIP --}}

                    <div class="si-field">
                        <label for="nip" class="si-field-label">
                            <svg xmlns="http://www.w3.org/2000/svg"
                                viewBox="0 0 24 24"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="2"
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                aria-hidden="true">
                                <rect x="2" y="5" width="20" height="14" rx="2"/>
                                <line x1="6" y1="10" x2="6" y2="10"/>
                                <line x1="6" y1="14" x2="14" y2="14"/>
                            </svg>
                        NIP
                        <span class="required">*</span>
                    </label>

                    <input
                        id="nip"
                        type="text"
                        wire:model="nip"
                        maxlength="18"
                        minlength="18"
                        inputmode="numeric"
                        pattern="[0-9]{18}"
                        placeholder="Masukkan 18 digit NIP"
                        class="si-input @error('nip') has-error @enderror"
                    >

                    <p class="mt-1 text-xs text-gray-500">
                        NIP harus terdiri dari 18 digit angka.
                    </p>

                    @error('nip')
                        <p class="si-error">
                            <svg xmlns="http://www.w3.org/2000/svg"
                                viewBox="0 0 24 24"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="2.5"
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                aria-hidden="true">
                                <circle cx="12" cy="12" r="10"/>
                                <line x1="12" y1="8" x2="12" y2="12"/>
                                <line x1="12" y1="16" x2="12.01" y2="16"/>
                            </svg>

                            {{ $message }}
                        </p>
                    @enderror
                    </div>


                    {{-- Jabatan --}}
                    <div class="si-field">
                        <label for="jabatan" class="si-field-label">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <rect x="2" y="7" width="20" height="14" rx="2"/>
                                <path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"/>
                            </svg>
                            Jabatan
                            <span class="opt">(opsional)</span>
                        </label>

                        <input
                            id="jabatan"
                            type="text"
                            wire:model="jabatan"
                            placeholder="Contoh: Staf"
                            class="si-input @error('jabatan') has-error @enderror"
                        >

                        @error('jabatan')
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

                    {{-- Unit --}}
                    <div class="si-field">
                        <label for="unit_id" class="si-field-label">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/>
                                <polyline points="9 22 9 12 15 12 15 22"/>
                            </svg>
                            Unit Kerja
                            <span class="opt">(opsional)</span>
                        </label>

                        <select
                            id="unit_id"
                            wire:model="unit_id"
                            class="si-select @error('unit_id') has-error @enderror"
                        >
                            <option value="">-- Pilih Unit --</option>

                            @foreach ($units as $unit)
                                <option value="{{ $unit->id }}">
                                    {{ $unit->name }}
                                </option>
                            @endforeach
                        </select>

                        @error('unit_id')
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

                    {{-- No HP --}}
                    <div class="si-field">
                        <label for="no_hp" class="si-field-label">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/>
                            </svg>
                            Nomor HP
                            <span class="opt">(opsional)</span>
                        </label>

                        <input
                            id="no_hp"
                            type="text"
                            wire:model="no_hp"
                            placeholder="Contoh: 081234567890"
                            class="si-input @error('no_hp') has-error @enderror"
                        >

                        @error('no_hp')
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

                <div class="si-actions">
                    <button
                        type="submit"
                        wire:loading.attr="disabled"
                        wire:target="save"
                        class="si-btn-submit"
                    >
                        <span wire:loading.remove wire:target="save" style="display:inline-flex;align-items:center;gap:8px;">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/>
                                <polyline points="17 21 17 13 7 13 7 21"/>
                                <polyline points="7 3 7 8 15 8"/>
                            </svg>
                            Simpan Perubahan
                        </span>

                        <span wire:loading wire:target="save" style="display:inline-flex;align-items:center;gap:8px;">
                            <span class="si-spinner"></span>
                            Menyimpan...
                        </span>
                    </button>
                </div>

            </form>

        </div>


        {{-- SIDEBAR INFO --}}
        <div style="display:flex;flex-direction:column;gap:20px;">

            {{-- Role Card --}}
            <div class="si-card">
                <div class="si-card-head">
                    <span class="si-card-head-icon">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>
                        </svg>
                    </span>
                    <div>
                        <h2 class="si-card-title">Hak Akses</h2>
                        <p class="si-card-sub">Role akun Anda</p>
                    </div>
                </div>

                <div class="si-card-body">
                    <div class="si-role-highlight">
                        <div class="si-role-highlight-icon">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/>
                            </svg>
                        </div>
                        <div>
                            <p class="si-role-highlight-label">Role</p>
                            <p class="si-role-highlight-value">
                                {{ Auth::user()->role?->name ?? '-' }}
                            </p>
                            <p class="si-role-highlight-note">
                                Role dikelola oleh Admin dan tidak dapat diubah dari halaman ini.
                            </p>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Ringkasan Akun --}}
            <div class="si-card">
                <div class="si-card-head">
                    <span class="si-card-head-icon">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="12" cy="12" r="10"/>
                            <line x1="12" y1="16" x2="12" y2="12"/>
                            <line x1="12" y1="8" x2="12.01" y2="8"/>
                        </svg>
                    </span>
                    <div>
                        <h2 class="si-card-title">Ringkasan Akun</h2>
                        <p class="si-card-sub">Detail informasi Anda</p>
                    </div>
                </div>

                <div class="si-card-body">

                    <div class="si-side-item">
                        <span class="si-side-icon">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/>
                                <circle cx="12" cy="7" r="4"/>
                            </svg>
                        </span>
                        <div>
                            <p class="si-side-label">Nama</p>
                            <p class="si-side-value">{{ Auth::user()->name }}</p>
                        </div>
                    </div>

                    <div class="si-side-item">
                        <span class="si-side-icon">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/>
                                <polyline points="22,6 12,13 2,6"/>
                            </svg>
                        </span>
                        <div>
                            <p class="si-side-label">Email</p>
                            <p class="si-side-value">{{ Auth::user()->email }}</p>
                        </div>
                    </div>

                    @if (Auth::user()->unit?->name)
                        <div class="si-side-item">
                            <span class="si-side-icon">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/>
                                    <polyline points="9 22 9 12 15 12 15 22"/>
                                </svg>
                            </span>
                            <div>
                                <p class="si-side-label">Unit</p>
                                <p class="si-side-value">{{ Auth::user()->unit->name }}</p>
                            </div>
                        </div>
                    @endif

                    <div class="si-side-item">
                        <span class="si-side-icon">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <rect x="3" y="4" width="18" height="16" rx="2"/>
                                <path d="M8 2v4"/><path d="M16 2v4"/><path d="M3 10h18"/>
                            </svg>
                        </span>
                        <div>
                            <p class="si-side-label">Bergabung</p>
                            <p class="si-side-value">
                                {{ Auth::user()->created_at?->translatedFormat('d F Y') ?? '-' }}
                            </p>
                        </div>
                    </div>

                </div>
            </div>

        </div>

    </div>

</div>