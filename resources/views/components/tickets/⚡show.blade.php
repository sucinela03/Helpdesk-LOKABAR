<?php

use App\Models\Ticket;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

new class extends Component
{
    public Ticket $ticket;

    public string $status = '';
    public string $priority = '';
    public $assigned_to = '';
    public string $comment = '';

    private function ensureCanManageTicket(): void
    {
        $role = Auth::user()?->role?->slug;

        abort_unless(
            in_array($role, ['admin', 'petugas'], true),
            403
        );
    }

    public function mount(Ticket $ticket): void
    {
        $user = Auth::user();
        $role = $user->role?->slug;

        $allowed = match ($role) {
            'admin' => true,
            'pegawai' => $ticket->user_id === $user->id,
            'petugas' => $ticket->assigned_to === $user->id,
            default => false,
        };

        abort_unless($allowed, 403);

        $this->ticket = $ticket->load([
            'user',
            'category',
            'assignedTo',
            'histories.user',
            'attachments.user',
            'comments.user',
        ]);

        $this->status = $this->ticket->status ?? 'baru';
        $this->priority = $this->ticket->priority ?? 'sedang';
        $this->assigned_to = $this->ticket->assigned_to ?? '';
    }

    public function updateStatus(): void
    {
        $this->ensureCanManageTicket();

        $this->validate([
            'status' => ['required', 'in:baru,diverifikasi,diproses,menunggu,selesai,ditutup'],
        ]);

        if ($this->status === $this->ticket->status) {
            return;
        }

        $oldStatus = $this->ticket->status;

        $this->ticket->update(['status' => $this->status]);

        $this->ticket->histories()->create([
            'user_id' => Auth::id(),
            'old_status' => $oldStatus,
            'new_status' => $this->status,
            'note' => 'Status tiket diperbarui.',
        ]);

        $this->ticket->refresh();
        $this->ticket->load(['user', 'category', 'assignedTo', 'histories.user', 'attachments.user']);

        session()->flash('success', 'Status tiket berhasil diperbarui.');
    }

    public function updatePriority(): void
    {
        $this->ensureCanManageTicket();

        $this->validate([
            'priority' => ['required', 'in:rendah,sedang,tinggi,kritis'],
        ]);

        if ($this->priority === $this->ticket->priority) {
            return;
        }

        $oldPriority = $this->ticket->priority;

        $this->ticket->update(['priority' => $this->priority]);

        $this->ticket->histories()->create([
            'user_id' => Auth::id(),
            'old_status' => $this->ticket->status,
            'new_status' => $this->ticket->status,
            'note' => 'Prioritas tiket diubah dari ' . ucfirst($oldPriority ?? '-') . ' menjadi ' . ucfirst($this->priority) . '.',
        ]);

        $this->ticket->refresh();
        $this->ticket->load(['user', 'category', 'assignedTo', 'histories.user', 'attachments.user']);

        session()->flash('success', 'Prioritas tiket berhasil diperbarui.');
    }

    public function updateAssignment(): void
    {
        abort_unless(Auth::user()?->role?->slug === 'admin', 403);

        $this->validate([
            'assigned_to' => ['nullable', 'exists:users,id'],
        ]);

        $oldAssignedTo = $this->ticket->assigned_to;
        $newAssignedTo = $this->assigned_to ?: null;

        if ($oldAssignedTo === $newAssignedTo) {
            return;
        }

        $this->ticket->update(['assigned_to' => $newAssignedTo]);

        if ($newAssignedTo) {
            $petugas = User::find($newAssignedTo);

            $this->ticket->histories()->create([
                'user_id' => Auth::id(),
                'old_status' => $this->ticket->status,
                'new_status' => $this->ticket->status,
                'note' => 'Tiket ditugaskan kepada ' . $petugas->name . '.',
            ]);
        } else {
            $this->ticket->histories()->create([
                'user_id' => Auth::id(),
                'old_status' => $this->ticket->status,
                'new_status' => $this->ticket->status,
                'note' => 'Penugasan petugas dibatalkan.',
            ]);
        }

        $this->ticket->refresh();
        $this->ticket->load(['user', 'category', 'assignedTo', 'histories.user', 'attachments.user']);

        session()->flash('success', 'Penugasan berhasil diperbarui.');
    }

    public function addComment(): void
    {
        $this->validate([
            'comment' => ['required', 'string', 'max:5000'],
        ]);

        $this->ticket->comments()->create([
            'user_id' => Auth::id(),
            'comment' => $this->comment,
        ]);

        $this->ticket->histories()->create([
            'user_id' => Auth::id(),
            'old_status' => $this->ticket->status,
            'new_status' => $this->ticket->status,
            'note' => 'Menambahkan komentar.',
        ]);

        $this->comment = '';

        $this->ticket->load([
            'user',
            'category',
            'assignedTo',
            'histories.user',
            'attachments.user',
            'comments.user',
        ]);

        $this->dispatch('chat-scroll');
    }

    public function with(): array
    {
        return [
            'petugas' => User::whereHas('role', function ($query) {
                $query->where('slug', 'petugas');
            })
                ->orderBy('name')
                ->get(),
        ];
    }
};
?>

<div class="si-detail">

    <style>
        .si-detail {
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
            max-width: 1000px;
            margin: 0 auto;
        }

        .si-detail * { box-sizing: border-box; }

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
            flex-direction: column;
            justify-content: space-between;
            gap: 20px;
        }

        @media (min-width: 768px) {
            .si-hero-inner {
                flex-direction: row;
                align-items: flex-start;
            }
        }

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
            letter-spacing: 0.4px;
        }

        .si-hero-label-dot {
            width: 7px;
            height: 7px;
            border-radius: 50%;
            background: #a7f3c0;
        }

        .si-hero-title {
            margin: 14px 0 0;
            font-size: clamp(20px, 3vw, 26px);
            font-weight: 800;
            letter-spacing: -0.6px;
            line-height: 1.25;
            color: white;
        }

        .si-hero-ticket-number {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            margin-top: 10px;
            padding: 5px 12px;
            border-radius: 999px;
            background: rgba(0,0,0,0.2);
            font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
            font-size: 12.5px;
            font-weight: 700;
            color: white;
        }

        .si-hero-ticket-number svg {
            width: 13px;
            height: 13px;
            color: #a7f3c0;
        }

        .si-hero-badges {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            margin-top: 16px;
        }

        .si-chip {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 6px 12px;
            border-radius: 999px;
            background: rgba(255,255,255,0.15);
            border: 1px solid rgba(255,255,255,0.18);
            font-size: 12px;
            font-weight: 700;
            color: white;
        }

        .si-chip svg {
            width: 13px;
            height: 13px;
            color: #a7f3c0;
        }

        .si-chip[data-priority="kritis"] { background: rgba(220,38,38,0.35); border-color: rgba(255,255,255,0.3); }
        .si-chip[data-priority="tinggi"] { background: rgba(234,88,12,0.35); border-color: rgba(255,255,255,0.3); }
        .si-chip[data-priority="sedang"] { background: rgba(59,130,246,0.3); border-color: rgba(255,255,255,0.3); }
        .si-chip[data-priority="rendah"] { background: rgba(255,255,255,0.15); }

        .si-chip[data-status="baru"] { background: rgba(59,130,246,0.35); }
        .si-chip[data-status="diverifikasi"] { background: rgba(124,58,237,0.35); }
        .si-chip[data-status="diproses"] { background: rgba(217,119,6,0.35); }
        .si-chip[data-status="menunggu"] { background: rgba(180,83,9,0.35); }
        .si-chip[data-status="selesai"] { background: rgba(16,185,129,0.35); }
        .si-chip[data-status="ditutup"] { background: rgba(107,114,128,0.35); }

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
            padding: 18px 22px;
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
            letter-spacing: -0.2px;
        }

        .si-card-sub {
            margin: 3px 0 0;
            font-size: 12.5px;
            color: var(--ink-400);
            font-weight: 500;
        }

        .si-card-body { padding: 22px; }

        /* ============================================
           INFO GRID
        ============================================ */

        .si-info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
        }

        .si-info-item {
            display: flex;
            flex-direction: column;
            gap: 6px;
        }

        .si-info-label {
            display: flex;
            align-items: center;
            gap: 6px;
            font-size: 11px;
            font-weight: 800;
            letter-spacing: 0.6px;
            text-transform: uppercase;
            color: var(--ink-400);
        }

        .si-info-label svg {
            width: 13px;
            height: 13px;
        }

        .si-info-value {
            font-size: 14px;
            font-weight: 700;
            color: var(--ink-900);
            line-height: 1.4;
            word-break: break-word;
        }

        .si-info-value.is-muted {
            color: var(--ink-400);
            font-weight: 500;
        }

        .si-badge {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 5px 12px;
            border-radius: 999px;
            font-size: 12px;
            font-weight: 700;
            white-space: nowrap;
            width: fit-content;
        }

        .si-badge::before {
            content: "";
            width: 6px;
            height: 6px;
            border-radius: 50%;
            background: currentColor;
            opacity: 0.7;
        }

        .si-badge[data-status="baru"] { background: #eff6ff; color: #2563eb; }
        .si-badge[data-status="diverifikasi"] { background: #f5f3ff; color: #7c3aed; }
        .si-badge[data-status="diproses"] { background: #fffbeb; color: #d97706; }
        .si-badge[data-status="menunggu"] { background: #fef3c7; color: #b45309; }
        .si-badge[data-status="selesai"] { background: #ecfdf5; color: #059669; }
        .si-badge[data-status="ditutup"] { background: var(--ink-100); color: var(--ink-500); }

        .si-badge[data-priority="rendah"] { background: var(--ink-100); color: var(--ink-500); }
        .si-badge[data-priority="sedang"] { background: #eff6ff; color: #2563eb; }
        .si-badge[data-priority="tinggi"] { background: #fff7ed; color: #ea580c; }
        .si-badge[data-priority="kritis"] { background: #fef2f2; color: #dc2626; }

        /* ============================================
           FORM FIELDS
        ============================================ */

        .si-field {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .si-field-label {
            display: flex;
            align-items: center;
            gap: 6px;
            font-size: 12.5px;
            font-weight: 700;
            color: var(--ink-700);
        }

        .si-field-label svg {
            width: 14px;
            height: 14px;
            color: var(--ink-400);
        }

        .si-input,
        .si-select {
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

        .si-input:focus,
        .si-select:focus {
            outline: none;
            border-color: var(--green);
            box-shadow: 0 0 0 3px rgba(41,140,55,0.15);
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

        .si-input-row {
            display: flex;
            gap: 8px;
            align-items: center;
            flex-wrap: wrap;
        }

        .si-input-row .si-select {
            flex: 1;
            min-width: 200px;
        }

        .si-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 7px;
            padding: 11px 20px;
            border: none;
            border-radius: 10px;
            font-family: inherit;
            font-size: 13.5px;
            font-weight: 700;
            text-decoration: none;
            cursor: pointer;
            white-space: nowrap;
            transition: all 0.25s var(--ease);
        }

        .si-btn svg { width: 15px; height: 15px; }

        .si-btn.is-primary {
            background: var(--green);
            color: white;
            box-shadow: 0 6px 16px rgba(41,140,55,0.18);
        }

        .si-btn.is-primary:hover {
            background: var(--green-dark);
            transform: translateY(-1px);
            box-shadow: 0 10px 22px rgba(41,140,55,0.25);
        }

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

        /* Info khusus pegawai */
        .si-priority-note {
            display: flex;
            align-items: flex-start;
            gap: 8px;
            padding: 10px 12px;
            border-radius: 10px;
            background: var(--ink-50);
            border: 1px dashed var(--ink-200);
            font-size: 12.5px;
            line-height: 1.5;
            color: var(--ink-500);
            margin-top: 8px;
        }

        .si-priority-note svg {
            flex-shrink: 0;
            width: 14px;
            height: 14px;
            color: var(--ink-400);
            margin-top: 2px;
        }

        /* ============================================
           DESCRIPTION
        ============================================ */

        .si-description {
            font-size: 14px;
            line-height: 1.75;
            color: var(--ink-700);
            white-space: pre-line;
        }

        /* ============================================
           ATTACHMENTS
        ============================================ */

        .si-attachments-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(240px, 1fr));
            gap: 14px;
        }

        .si-attachment {
            display: flex;
            flex-direction: column;
            border: 1px solid var(--ink-200);
            border-radius: var(--radius-md);
            overflow: hidden;
            background: white;
            transition: all 0.25s var(--ease);
        }

        .si-attachment:hover {
            transform: translateY(-3px);
            border-color: rgba(41,140,55,0.3);
            box-shadow: 0 10px 24px rgba(11,18,32,0.08);
        }

        .si-attachment-preview {
            position: relative;
            height: 180px;
            background: var(--ink-50);
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
        }

        .si-attachment-preview img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.4s var(--ease);
        }

        .si-attachment:hover .si-attachment-preview img {
            transform: scale(1.05);
        }

        .si-attachment-pdf {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 8px;
            color: var(--ink-400);
        }

        .si-attachment-pdf svg { width: 40px; height: 40px; }

        .si-attachment-pdf-text {
            font-size: 12px;
            font-weight: 700;
            color: var(--ink-600);
        }

        .si-attachment-info {
            padding: 14px;
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .si-attachment-name {
            font-size: 13px;
            font-weight: 700;
            color: var(--ink-900);
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .si-attachment-meta {
            font-size: 11.5px;
            color: var(--ink-400);
            font-weight: 500;
        }

        .si-attachment-action {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            font-size: 12.5px;
            font-weight: 700;
            color: var(--green);
            text-decoration: none;
            margin-top: 4px;
        }

        .si-attachment-action svg {
            width: 13px;
            height: 13px;
            transition: transform 0.25s var(--ease);
        }

        .si-attachment:hover .si-attachment-action svg {
            transform: translateX(3px);
        }

        /* ============================================
           CHAT STYLE COMMENT
        ============================================ */

        .si-chat-wrap {
            display: flex;
            flex-direction: column;
            background: linear-gradient(180deg, #fafbfa 0%, #f5f8f5 100%);
            min-height: 400px;
        }

        .si-chat-messages {
            flex: 1;
            display: flex;
            flex-direction: column;
            gap: 4px;
            padding: 24px 20px;
            max-height: 520px;
            overflow-y: auto;
            scroll-behavior: smooth;
        }

        .si-chat-messages::-webkit-scrollbar {
            width: 6px;
        }

        .si-chat-messages::-webkit-scrollbar-track {
            background: transparent;
        }

        .si-chat-messages::-webkit-scrollbar-thumb {
            background: rgba(41, 140, 55, 0.2);
            border-radius: 3px;
        }

        .si-chat-messages::-webkit-scrollbar-thumb:hover {
            background: rgba(41, 140, 55, 0.4);
        }

        .si-chat-row {
            display: flex;
            align-items: flex-end;
            gap: 8px;
            margin-bottom: 12px;
            animation: si-chat-fade 0.3s cubic-bezier(0.22, 1, 0.36, 1) both;
        }

        @keyframes si-chat-fade {
            from {
                opacity: 0;
                transform: translateY(8px) scale(0.98);
            }
            to {
                opacity: 1;
                transform: translateY(0) scale(1);
            }
        }

        .si-chat-row.is-me {
            flex-direction: row-reverse;
        }

        .si-chat-row.is-me .si-chat-name {
            display: none;
        }

        .si-chat-row.is-other {
            flex-direction: row;
        }

        .si-chat-avatar {
            flex-shrink: 0;
            width: 34px;
            height: 34px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 10px;
            background: linear-gradient(135deg, #6b7280, #4b5563);
            color: white;
            font-size: 12.5px;
            font-weight: 800;
            letter-spacing: -0.3px;
            overflow: hidden;
            box-shadow: 0 2px 6px rgba(11, 18, 32, 0.1);
            align-self: flex-end;
            transition: transform 0.3s cubic-bezier(0.22, 1, 0.36, 1);
        }

        .si-chat-avatar img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .si-chat-row.is-me .si-chat-avatar {
            background: linear-gradient(135deg, #298c37, #1f6f2b);
            box-shadow: 0 2px 6px rgba(41, 140, 55, 0.25);
        }

        .si-chat-row:hover .si-chat-avatar {
            transform: scale(1.08);
        }

        .si-chat-bubble-wrap {
            max-width: min(70%, 520px);
            display: flex;
            flex-direction: column;
        }

        .si-chat-row.is-me .si-chat-bubble-wrap {
            align-items: flex-end;
        }

        .si-chat-row.is-other .si-chat-bubble-wrap {
            align-items: flex-start;
        }

        .si-chat-bubble {
            position: relative;
            padding: 10px 14px;
            border-radius: 16px;
            font-size: 13.5px;
            line-height: 1.55;
            word-wrap: break-word;
            word-break: break-word;
            transition: all 0.2s cubic-bezier(0.22, 1, 0.36, 1);
        }

        .si-chat-bubble:hover {
            box-shadow: 0 4px 12px rgba(11, 18, 32, 0.08);
        }

        .si-chat-row.is-me .si-chat-bubble {
            background: linear-gradient(135deg, #298c37 0%, #247a30 100%);
            color: white;
            border-bottom-right-radius: 4px;
            box-shadow: 0 2px 8px rgba(41, 140, 55, 0.2);
        }

        .si-chat-row.is-me .si-chat-bubble::after {
            content: "";
            position: absolute;
            right: -6px;
            bottom: 0;
            width: 12px;
            height: 12px;
            background: #247a30;
            clip-path: polygon(0 0, 0 100%, 100% 100%);
            border-bottom-right-radius: 4px;
        }

        .si-chat-row.is-other .si-chat-bubble {
            background: white;
            color: var(--ink-800);
            border: 1px solid var(--ink-200);
            border-bottom-left-radius: 4px;
            box-shadow: 0 2px 6px rgba(11, 18, 32, 0.04);
        }

        .si-chat-row.is-other .si-chat-bubble::after {
            content: "";
            position: absolute;
            left: -6px;
            bottom: 0;
            width: 12px;
            height: 12px;
            background: white;
            border-left: 1px solid var(--ink-200);
            border-bottom: 1px solid var(--ink-200);
            clip-path: polygon(100% 0, 0 100%, 100% 100%);
            border-bottom-left-radius: 4px;
        }

        .si-chat-name {
            font-size: 11.5px;
            font-weight: 800;
            color: var(--green);
            margin-bottom: 4px;
            letter-spacing: -0.1px;
        }

        .si-chat-text {
            white-space: pre-line;
            font-weight: 500;
        }

        .si-chat-row.is-me .si-chat-text {
            color: white;
        }

        .si-chat-time {
            font-size: 10.5px;
            margin-top: 6px;
            opacity: 0.75;
            font-weight: 500;
            letter-spacing: 0.1px;
        }

        .si-chat-row.is-me .si-chat-time {
            color: rgba(255, 255, 255, 0.85);
            text-align: right;
        }

        .si-chat-row.is-other .si-chat-time {
            color: var(--ink-400);
        }

        .si-chat-empty {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 60px 20px;
            text-align: center;
            margin: auto;
        }

        .si-chat-empty-icon {
            display: inline-flex;
            width: 56px;
            height: 56px;
            align-items: center;
            justify-content: center;
            border-radius: 16px;
            background: white;
            color: var(--green);
            margin-bottom: 14px;
            box-shadow: 0 4px 12px rgba(41, 140, 55, 0.1);
        }

        .si-chat-empty-icon svg {
            width: 26px;
            height: 26px;
        }

        .si-chat-empty-title {
            margin: 0;
            font-size: 14px;
            font-weight: 700;
            color: var(--ink-800);
        }

        .si-chat-empty-desc {
            margin: 6px 0 0;
            font-size: 12.5px;
            color: var(--ink-400);
            line-height: 1.6;
        }

        .si-chat-form {
            display: flex;
            align-items: flex-end;
            gap: 10px;
            padding: 14px 16px;
            background: white;
            border-top: 1px solid var(--ink-100);
            box-shadow: 0 -4px 12px rgba(11, 18, 32, 0.03);
        }

        .si-chat-form-avatar {
            flex-shrink: 0;
            width: 38px;
            height: 38px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 10px;
            background: linear-gradient(135deg, #298c37, #1f6f2b);
            color: white;
            font-size: 13px;
            font-weight: 800;
            letter-spacing: -0.3px;
            overflow: hidden;
            box-shadow: 0 3px 8px rgba(41, 140, 55, 0.25);
            margin-bottom: 2px;
        }

        .si-chat-form-avatar img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .si-chat-form-input {
            flex: 1;
            min-width: 0;
            display: flex;
            flex-direction: column;
            gap: 4px;
        }

        .si-chat-textarea {
            width: 100%;
            padding: 10px 14px;
            border: 1px solid var(--ink-200);
            border-radius: 20px;
            background: var(--ink-50);
            font-family: inherit;
            font-size: 13.5px;
            color: var(--ink-800);
            line-height: 1.5;
            resize: none;
            outline: none;
            overflow-y: auto;
            min-height: 40px;
            max-height: 120px;
            transition: all 0.2s cubic-bezier(0.22, 1, 0.36, 1);
        }

        .si-chat-textarea::placeholder {
            color: var(--ink-400);
        }

        .si-chat-textarea:focus {
            background: white;
            border-color: var(--green);
            box-shadow: 0 0 0 3px rgba(41, 140, 55, 0.12);
        }

        .si-chat-form-error {
            margin: 0;
            padding-left: 14px;
            font-size: 12px;
            font-weight: 600;
            color: var(--danger);
        }

        .si-chat-send {
            flex-shrink: 0;
            width: 42px;
            height: 42px;
            display: flex;
            align-items: center;
            justify-content: center;
            border: none;
            border-radius: 50%;
            background: linear-gradient(135deg, #298c37, #1f6f2b);
            color: white;
            cursor: pointer;
            box-shadow: 0 4px 12px rgba(41, 140, 55, 0.3);
            transition: all 0.25s cubic-bezier(0.22, 1, 0.36, 1);
            margin-bottom: 0;
        }

        .si-chat-send svg {
            width: 17px;
            height: 17px;
            margin-right: 2px;
            margin-top: 2px;
        }

        .si-chat-send:hover {
            transform: scale(1.08) rotate(-5deg);
            box-shadow: 0 6px 18px rgba(41, 140, 55, 0.4);
        }

        .si-chat-send:active {
            transform: scale(0.98);
        }

        .si-chat-send:disabled {
            opacity: 0.6;
            cursor: not-allowed;
            transform: none;
        }

        /* ============================================
           TIMELINE
        ============================================ */

        .si-timeline {
            display: flex;
            flex-direction: column;
            position: relative;
        }

        .si-history {
            position: relative;
            display: flex;
            gap: 16px;
            padding-bottom: 22px;
        }

        .si-history:last-child { padding-bottom: 0; }

        .si-history-dot {
            position: relative;
            flex-shrink: 0;
            width: 32px;
            height: 32px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            background: var(--green-light);
            color: var(--green);
            z-index: 1;
        }

        .si-history-dot svg { width: 14px; height: 14px; }

        .si-history:not(:last-child) .si-history-dot::after {
            content: "";
            position: absolute;
            top: 100%;
            left: 50%;
            transform: translateX(-50%);
            width: 2px;
            height: 22px;
            background: var(--ink-200);
        }

        .si-history-body {
            flex: 1;
            min-width: 0;
            padding-top: 3px;
        }

        .si-history-head {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 8px;
            margin-bottom: 6px;
        }

        .si-history-note {
            font-size: 13.5px;
            line-height: 1.6;
            color: var(--ink-700);
        }

        .si-history-user {
            margin-top: 4px;
            font-size: 12px;
            color: var(--ink-400);
            font-weight: 500;
        }

        /* ============================================
           EMPTY STATE (generic)
        ============================================ */

        .si-empty {
            padding: 40px 22px;
            text-align: center;
            border-radius: var(--radius-md);
            background: var(--ink-50);
            border: 1px dashed var(--ink-200);
        }

        .si-empty-icon {
            display: inline-flex;
            width: 56px;
            height: 56px;
            align-items: center;
            justify-content: center;
            border-radius: 16px;
            background: white;
            color: var(--green);
            margin-bottom: 12px;
            box-shadow: 0 4px 12px rgba(41,140,55,0.1);
        }

        .si-empty-icon svg { width: 24px; height: 24px; }

        .si-empty-title {
            margin: 0;
            font-size: 14px;
            font-weight: 700;
            color: var(--ink-800);
        }

        .si-empty-desc {
            margin: 6px 0 0;
            font-size: 12.5px;
            color: var(--ink-400);
            line-height: 1.6;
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
            background: var(--green-light);
            border: 1px solid rgba(41,140,55,0.25);
            font-size: 13.5px;
            font-weight: 600;
            color: #175623;
            animation: si-slide-down 0.4s var(--ease);
        }

        .si-alert svg {
            flex-shrink: 0;
            width: 18px;
            height: 18px;
            color: var(--green);
        }

        @keyframes si-slide-down {
            from { opacity: 0; transform: translateY(-8px); }
            to   { opacity: 1; transform: translateY(0); }
        }

        /* ============================================
           BACK BUTTON
        ============================================ */

        .si-back-wrap {
            display: flex;
            justify-content: flex-start;
        }

        .si-back-btn {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            padding: 10px 18px;
            border-radius: 10px;
            background: white;
            color: var(--ink-600);
            border: 1px solid var(--ink-200);
            font-size: 13.5px;
            font-weight: 700;
            text-decoration: none;
            transition: all 0.25s var(--ease);
        }

        .si-back-btn:hover {
            color: var(--green);
            border-color: rgba(41,140,55,0.35);
            background: #fbfdfb;
            transform: translateX(-2px);
        }

        .si-back-btn svg { width: 15px; height: 15px; }

        /* ============================================
           ANIMATIONS
        ============================================ */

        .si-fade-up {
            animation: si-fade-up 0.5s var(--ease) both;
        }

        .si-fade-up[data-delay="1"] { animation-delay: 0.06s; }
        .si-fade-up[data-delay="2"] { animation-delay: 0.12s; }
        .si-fade-up[data-delay="3"] { animation-delay: 0.18s; }
        .si-fade-up[data-delay="4"] { animation-delay: 0.24s; }

        @keyframes si-fade-up {
            from { opacity: 0; transform: translateY(14px); }
            to   { opacity: 1; transform: translateY(0); }
        }

        @media (prefers-reduced-motion: reduce) {
            .si-detail * {
                animation-duration: 0.01ms !important;
                transition-duration: 0.01ms !important;
            }
        }

        /* ============================================
           MOBILE
        ============================================ */

        @media (max-width: 640px) {
            .si-hero { padding: 22px 20px; }
            .si-card-body { padding: 18px; }
            .si-card-head { padding: 16px 18px; }
            .si-input-row { flex-direction: column; align-items: stretch; }
            .si-input-row .si-select { min-width: 0; }
            .si-input-row .si-btn { width: 100%; }

            .si-chat-messages {
                padding: 16px 14px;
                max-height: 400px;
            }

            .si-chat-bubble-wrap {
                max-width: 80%;
            }

            .si-chat-avatar {
                width: 30px;
                height: 30px;
                font-size: 11px;
            }

            .si-chat-form {
                padding: 10px 12px;
                gap: 8px;
            }

            .si-chat-form-avatar {
                width: 34px;
                height: 34px;
                font-size: 12px;
            }

            .si-chat-send {
                width: 38px;
                height: 38px;
            }

            .si-chat-textarea {
                font-size: 13px;
                padding: 9px 12px;
            }
        }
    </style>


    {{-- =====================================================
         HERO
    ====================================================== --}}
    <div class="si-hero si-fade-up">
        <div class="si-hero-inner">

            <div style="flex:1;min-width:0;">
                <span class="si-hero-label">
                    <span class="si-hero-label-dot"></span>
                    Detail Tiket
                </span>

                <h1 class="si-hero-title">
                    {{ $ticket->title }}
                </h1>

                <div class="si-hero-ticket-number">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <rect x="3" y="4" width="18" height="16" rx="2"/>
                        <path d="M8 2v4"/><path d="M16 2v4"/><path d="M3 10h18"/>
                    </svg>
                    {{ $ticket->ticket_number }}
                </div>

                <div class="si-hero-badges">

                    <span class="si-chip" data-status="{{ $ticket->status }}">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="12" cy="12" r="10"/>
                            <polyline points="12 6 12 12 16 14"/>
                        </svg>
                        {{ ucfirst($ticket->status) }}
                    </span>

                    <span class="si-chip" data-priority="{{ $ticket->priority }}">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <polyline points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"/>
                        </svg>
                        {{ ucfirst($ticket->priority) }}
                    </span>

                    @if ($ticket->category)
                        <span class="si-chip">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"/>
                                <line x1="7" y1="7" x2="7.01" y2="7"/>
                            </svg>
                            {{ $ticket->category->name }}
                        </span>
                    @endif

                    <span class="si-chip">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/>
                            <circle cx="12" cy="7" r="4"/>
                        </svg>
                        {{ $ticket->created_at?->diffForHumans() }}
                    </span>

                </div>
            </div>

        </div>
    </div>


    {{-- =====================================================
         ALERT
    ====================================================== --}}
    @if (session('success'))
        <div class="si-alert si-fade-up">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/>
                <polyline points="22 4 12 14.01 9 11.01"/>
            </svg>
            {{ session('success') }}
        </div>
    @endif


    {{-- =====================================================
         INFORMASI TIKET
    ====================================================== --}}
    <div class="si-card si-fade-up" data-delay="1">

        <div class="si-card-head">
            <span class="si-card-head-icon">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <circle cx="12" cy="12" r="10"/>
                    <line x1="12" y1="16" x2="12" y2="12"/>
                    <line x1="12" y1="8" x2="12.01" y2="8"/>
                </svg>
            </span>
            <div>
                <h2 class="si-card-title">Informasi Tiket</h2>
                <p class="si-card-sub">Detail tiket dan pengaturan status</p>
            </div>
        </div>

        <div class="si-card-body">

            <div class="si-info-grid">

                <div class="si-info-item">
                    <span class="si-info-label">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M4 7V4h16v3"/>
                            <path d="M9 20h6"/>
                            <path d="M12 4v16"/>
                        </svg>
                        Judul
                    </span>
                    <div class="si-info-value">{{ $ticket->title }}</div>
                </div>

                <div class="si-info-item">
                    <span class="si-info-label">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"/>
                            <line x1="7" y1="7" x2="7.01" y2="7"/>
                        </svg>
                        Kategori
                    </span>
                    <div class="si-info-value {{ $ticket->category ? '' : 'is-muted' }}">
                        {{ $ticket->category->name ?? '—' }}
                    </div>
                </div>

                <div class="si-info-item">
                    <span class="si-info-label">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <polyline points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"/>
                        </svg>
                        Prioritas
                    </span>
                    <div>
                        <span class="si-badge" data-priority="{{ $ticket->priority }}">
                            {{ ucfirst($ticket->priority) }}
                        </span>
                    </div>
                </div>

                <div class="si-info-item">
                    <span class="si-info-label">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/>
                            <circle cx="12" cy="7" r="4"/>
                        </svg>
                        Pelapor
                    </span>
                    <div class="si-info-value">{{ $ticket->user->name ?? '—' }}</div>
                </div>

                <div class="si-info-item">
                    <span class="si-info-label">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/>
                            <circle cx="12" cy="10" r="3"/>
                        </svg>
                        Lokasi
                    </span>
                    <div class="si-info-value {{ $ticket->location ? '' : 'is-muted' }}">
                        {{ $ticket->location ?? '—' }}
                    </div>
                </div>

                <div class="si-info-item">
                    <span class="si-info-label">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <rect x="3" y="4" width="18" height="16" rx="2"/>
                            <path d="M8 2v4"/><path d="M16 2v4"/><path d="M3 10h18"/>
                        </svg>
                        Dibuat
                    </span>
                    <div class="si-info-value">
                        {{ $ticket->created_at->format('d/m/Y H:i') }}
                    </div>
                </div>

                <div class="si-info-item">
                    <span class="si-info-label">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/>
                            <circle cx="8.5" cy="7" r="4"/>
                            <line x1="20" y1="8" x2="20" y2="14"/>
                            <line x1="23" y1="11" x2="17" y2="11"/>
                        </svg>
                        Petugas
                    </span>
                    <div class="si-info-value {{ $ticket->assignedTo ? '' : 'is-muted' }}">
                        {{ $ticket->assignedTo->name ?? 'Belum ditugaskan' }}
                    </div>
                </div>

                <div class="si-info-item">
                    <span class="si-info-label">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="12" cy="12" r="10"/>
                            <polyline points="12 6 12 12 16 14"/>
                        </svg>
                        Status
                    </span>
                    <div>
                        <span class="si-badge" data-status="{{ $ticket->status }}">
                            {{ ucfirst($ticket->status) }}
                        </span>
                    </div>
                </div>

            </div>


            {{-- =====================================================
                 KONTROL ADMIN & PETUGAS (Status, Prioritas, Penugasan)
            ====================================================== --}}
            @if (in_array(auth()->user()?->role?->slug, ['admin', 'petugas']))
                <div style="margin-top: 24px; padding-top: 24px; border-top: 1px solid var(--ink-100); display: flex; flex-direction: column; gap: 20px;">

                    {{-- Ubah Status --}}
                    <div class="si-field">
                        <label for="status" class="si-field-label">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <circle cx="12" cy="12" r="10"/>
                                <polyline points="12 6 12 12 16 14"/>
                            </svg>
                            Ubah Status
                        </label>
                        <div class="si-input-row">
                            <select id="status" wire:model="status" class="si-select">
                                <option value="baru">Baru</option>
                                <option value="diverifikasi">Diverifikasi</option>
                                <option value="diproses">Diproses</option>
                                <option value="menunggu">Menunggu</option>
                                <option value="selesai">Selesai</option>
                                <option value="ditutup">Ditutup</option>
                            </select>
                            <button type="button" wire:click="updateStatus" class="si-btn is-primary">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <polyline points="20 6 9 17 4 12"/>
                                </svg>
                                Simpan
                            </button>
                        </div>
                        @error('status')
                            <p style="color:var(--danger);font-size:12.5px;font-weight:500;">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Ubah Prioritas (BARU - admin & petugas) --}}
                    <div class="si-field">
                        <label for="priority" class="si-field-label">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <polyline points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"/>
                            </svg>
                            Ubah Prioritas
                        </label>
                        <div class="si-input-row">
                            <select id="priority" wire:model="priority" class="si-select">
                                <option value="rendah">Rendah</option>
                                <option value="sedang">Sedang</option>
                                <option value="tinggi">Tinggi</option>
                                <option value="kritis">Kritis</option>
                            </select>
                            <button type="button" wire:click="updatePriority" class="si-btn is-primary">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <polyline points="20 6 9 17 4 12"/>
                                </svg>
                                Simpan
                            </button>
                        </div>
                        @error('priority')
                            <p style="color:var(--danger);font-size:12.5px;font-weight:500;">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Tugaskan Petugas (khusus admin) --}}
                    @if (auth()->user()?->role?->slug === 'admin')
                        <div class="si-field">
                            <label for="assigned_to" class="si-field-label">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/>
                                    <circle cx="8.5" cy="7" r="4"/>
                                    <line x1="20" y1="8" x2="20" y2="14"/>
                                    <line x1="23" y1="11" x2="17" y2="11"/>
                                </svg>
                                Tugaskan Petugas
                            </label>
                            <div class="si-input-row">
                                <select id="assigned_to" wire:model="assigned_to" class="si-select">
                                    <option value="">-- Belum ditugaskan --</option>
                                    @foreach ($petugas as $user)
                                        <option value="{{ $user->id }}">{{ $user->name }}</option>
                                    @endforeach
                                </select>
                                <button type="button" wire:click="updateAssignment" class="si-btn is-primary">
                                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <polyline points="20 6 9 17 4 12"/>
                                    </svg>
                                    Simpan
                                </button>
                            </div>
                            @error('assigned_to')
                                <p style="color:var(--danger);font-size:12.5px;font-weight:500;">{{ $message }}</p>
                            @enderror
                        </div>
                    @endif

                </div>
            @endif

        </div>

    </div>


    {{-- =====================================================
         DESKRIPSI
    ====================================================== --}}
    <div class="si-card si-fade-up" data-delay="2">

        <div class="si-card-head">
            <span class="si-card-head-icon">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                    <polyline points="14 2 14 8 20 8"/>
                    <line x1="16" y1="13" x2="8" y2="13"/>
                    <line x1="16" y1="17" x2="8" y2="17"/>
                </svg>
            </span>
            <div>
                <h2 class="si-card-title">Deskripsi / Keluhan</h2>
                <p class="si-card-sub">Detail masalah yang dilaporkan</p>
            </div>
        </div>

        <div class="si-card-body">
            <div class="si-description">{{ $ticket->description }}</div>
        </div>

    </div>


    {{-- =====================================================
         LAMPIRAN
    ====================================================== --}}
    <div class="si-card si-fade-up" data-delay="2">

        <div class="si-card-head">
            <span class="si-card-head-icon">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M21.44 11.05l-9.19 9.19a6 6 0 0 1-8.49-8.49l9.19-9.19a4 4 0 0 1 5.66 5.66l-9.2 9.19a2 2 0 0 1-2.83-2.83l8.49-8.48"/>
                </svg>
            </span>
            <div>
                <h2 class="si-card-title">Foto / Dokumentasi</h2>
                <p class="si-card-sub">{{ $ticket->attachments->count() }} file terlampir</p>
            </div>
        </div>

        <div class="si-card-body">

            @if ($ticket->attachments->count())

                <div class="si-attachments-grid">

                    @foreach ($ticket->attachments as $attachment)

                        <div class="si-attachment">

                            <div class="si-attachment-preview">
                                @if (str_starts_with($attachment->mime_type ?? '', 'image/'))
                                    <a href="/storage/{{ $attachment->file_path }}" target="_blank" rel="noopener noreferrer" style="display:block;width:100%;height:100%;">
                                        <img src="/storage/{{ $attachment->file_path }}" alt="{{ $attachment->original_name }}">
                                    </a>
                                @else
                                    <div class="si-attachment-pdf">
                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                                            <polyline points="14 2 14 8 20 8"/>
                                        </svg>
                                        <span class="si-attachment-pdf-text">Dokumen PDF</span>
                                    </div>
                                @endif
                            </div>

                            <div class="si-attachment-info">
                                <div class="si-attachment-name" title="{{ $attachment->original_name }}">
                                    {{ $attachment->original_name }}
                                </div>

                                <div class="si-attachment-meta">
                                    @if ($attachment->file_size)
                                        {{ number_format($attachment->file_size / 1024, 1) }} KB
                                    @endif
                                    @if ($attachment->user)
                                        · {{ $attachment->user->name }}
                                    @endif
                                </div>

                                <a href="/storage/{{ $attachment->file_path }}" target="_blank" rel="noopener noreferrer" class="si-attachment-action">
                                    Buka File
                                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <line x1="5" y1="12" x2="19" y2="12"/>
                                        <polyline points="12 5 19 12 12 19"/>
                                    </svg>
                                </a>
                            </div>

                        </div>

                    @endforeach

                </div>

            @else

                <div class="si-empty">
                    <div class="si-empty-icon">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M21.44 11.05l-9.19 9.19a6 6 0 0 1-8.49-8.49l9.19-9.19a4 4 0 0 1 5.66 5.66l-9.2 9.19a2 2 0 0 1-2.83-2.83l8.49-8.48"/>
                        </svg>
                    </div>
                    <p class="si-empty-title">Tidak ada lampiran</p>
                    <p class="si-empty-desc">Belum ada file atau foto yang dilampirkan pada tiket ini.</p>
                </div>

            @endif

        </div>

    </div>


    {{-- =====================================================
         KOMENTAR (Chat Style)
    ====================================================== --}}
    <div class="si-card si-fade-up" data-delay="3">

        <div class="si-card-head">
            <span class="si-card-head-icon">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>
                </svg>
            </span>
            <div>
                <h2 class="si-card-title">Diskusi Tiket</h2>
                <p class="si-card-sub">{{ $ticket->comments->count() }} pesan dalam percakapan ini</p>
            </div>
        </div>

        <div class="si-chat-wrap">

            <div class="si-chat-messages" id="chatMessages" wire:poll.5s>

                @forelse ($ticket->comments->sortBy('created_at') as $comment)

                    @php
                        $isMe = $comment->user_id === auth()->id();
                        $senderName = $comment->user?->name ?? 'Pengguna';
                        $initial = strtoupper(substr($senderName, 0, 1));
                    @endphp

                    <div class="si-chat-row {{ $isMe ? 'is-me' : 'is-other' }}" wire:key="comment-{{ $comment->id }}">

                        <div class="si-chat-avatar">
                            @if ($comment->user?->photo)
                                <img src="/storage/{{ $comment->user->photo }}" alt="{{ $senderName }}">
                            @else
                                {{ $initial }}
                            @endif
                        </div>

                        <div class="si-chat-bubble-wrap">
                            <div class="si-chat-bubble">
                                @if (!$isMe)
                                    <div class="si-chat-name">{{ $senderName }}</div>
                                @endif

                                <div class="si-chat-text">{{ $comment->comment }}</div>

                                <div class="si-chat-time">
                                    {{ $comment->created_at?->format('H:i') }}
                                    @if ($comment->created_at?->isToday())
                                        · Hari ini
                                    @elseif ($comment->created_at?->isYesterday())
                                        · Kemarin
                                    @else
                                        · {{ $comment->created_at?->format('d M') }}
                                    @endif
                                </div>
                            </div>
                        </div>

                    </div>

                @empty

                    <div class="si-chat-empty">
                        <div class="si-chat-empty-icon">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>
                            </svg>
                        </div>
                        <p class="si-chat-empty-title">Belum ada pesan</p>
                        <p class="si-chat-empty-desc">Mulai percakapan dengan mengirim pesan pertama.</p>
                    </div>

                @endforelse

            </div>

            <div class="si-chat-form">

                <div class="si-chat-form-avatar">
                    @if (auth()->user()->photo)
                        <img src="/storage/{{ auth()->user()->photo }}" alt="{{ auth()->user()->name }}">
                    @else
                        {{ auth()->user()->initials() }}
                    @endif
                </div>

                <div class="si-chat-form-input">
                    <textarea
                        wire:model="comment"
                        wire:keydown.enter.prevent="addComment"
                        rows="1"
                        placeholder="Tulis pesan..."
                        class="si-chat-textarea"
                        oninput="this.style.height='auto';this.style.height=Math.min(this.scrollHeight,120)+'px';"
                    ></textarea>

                    @error('comment')
                        <p class="si-chat-form-error">{{ $message }}</p>
                    @enderror
                </div>

                <button
                    type="button"
                    wire:click="addComment"
                    wire:loading.attr="disabled"
                    wire:target="addComment"
                    class="si-chat-send"
                    title="Kirim pesan (Enter)"
                >
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <line x1="22" y1="2" x2="11" y2="13"/>
                        <polygon points="22 2 15 22 11 13 2 9 22 2"/>
                    </svg>
                </button>

            </div>

        </div>

    </div>


    {{-- =====================================================
         RIWAYAT
    ====================================================== --}}
    <div class="si-card si-fade-up" data-delay="3">

        <div class="si-card-head">
            <span class="si-card-head-icon">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <circle cx="12" cy="12" r="10"/>
                    <polyline points="12 6 12 12 16 14"/>
                </svg>
            </span>
            <div>
                <h2 class="si-card-title">Notifikasi Tiket</h2>
                <p class="si-card-sub">{{ $ticket->histories->count() }} aktivitas</p>
            </div>
        </div>

        <div class="si-card-body">

            <div class="si-timeline">

                @forelse ($ticket->histories->sortByDesc('created_at') as $history)

                    @php
                        $iconPath = match ($history->new_status) {
                            'baru' => '<path d="M12 2v20"/><path d="M17 7l-5-5-5 5"/>',
                            'diverifikasi' => '<polyline points="20 6 9 17 4 12"/>',
                            'diproses' => '<circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/>',
                            'menunggu' => '<circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/>',
                            'selesai' => '<polyline points="20 6 9 17 4 12"/>',
                            'ditutup' => '<line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>',
                            default => '<circle cx="12" cy="12" r="10"/>',
                        };
                    @endphp

                    <div class="si-history" wire:key="history-{{ $history->id }}">

                        <div class="si-history-dot">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                {!! $iconPath !!}
                            </svg>
                        </div>

                        <div class="si-history-body">

                            <div class="si-history-head">
                                <span class="si-badge" data-status="{{ $history->new_status }}">
                                    {{ ucfirst($history->new_status) }}
                                </span>
                                <span class="si-chat-time">
                                    {{ $history->created_at->format('d/m/Y H:i') }}
                                </span>
                            </div>

                            <div class="si-history-note">
                                {{ $history->note ?? 'Tidak ada catatan.' }}
                            </div>

                            <div class="si-history-user">
                                Oleh {{ $history->user->name ?? '-' }}
                            </div>

                        </div>

                    </div>

                @empty

                    <div class="si-empty">
                        <div class="si-empty-icon">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <circle cx="12" cy="12" r="10"/>
                                <polyline points="12 6 12 12 16 14"/>
                            </svg>
                        </div>
                        <p class="si-empty-title">Belum ada riwayat</p>
                        <p class="si-empty-desc">Riwayat aktivitas tiket akan muncul di sini.</p>
                    </div>

                @endforelse

            </div>

        </div>

    </div>


    {{-- =====================================================
         BACK BUTTON
    ====================================================== --}}
    <div class="si-back-wrap si-fade-up" data-delay="4">
        <a href="{{ route('tickets.index') }}" class="si-back-btn">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <line x1="19" y1="12" x2="5" y2="12"/>
                <polyline points="12 19 5 12 12 5"/>
            </svg>
            Kembali ke Daftar Tiket
        </a>
    </div>

</div>


{{-- =====================================================
     AUTO SCROLL CHAT
===================================================== --}}
<script>
    document.addEventListener('DOMContentLoaded', function () {
        scrollChatToBottom();
    });

    document.addEventListener('livewire:navigated', function () {
        scrollChatToBottom();
    });

    document.addEventListener('livewire:init', function () {
        Livewire.on('chat-scroll', () => {
            setTimeout(scrollChatToBottom, 100);
        });
    });

    function scrollChatToBottom() {
        const chatBox = document.getElementById('chatMessages');
        if (chatBox) {
            chatBox.scrollTop = chatBox.scrollHeight;
        }
    }
</script>