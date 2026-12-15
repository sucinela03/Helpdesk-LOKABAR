<!DOCTYPE html>

<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    @include('partials.head')
</head>

<body class="min-h-screen bg-[#f3f6f3]">

{{-- =========================================================
     SIDEBAR UNTUK USER YANG SUDAH LOGIN
========================================================= --}}
@auth

<flux:sidebar
    sticky
    collapsible="mobile"
    class="si-sidebar border-e border-[#d5ddd6] bg-[#f8faf8]"
>

    {{-- =====================================================
         HEADER: LOGO KEJATI & BRAND LOKABAR
    ====================================================== --}}
    <flux:sidebar.header>

        <a
            href="{{ route('dashboard') }}"
            wire:navigate
            class="si-sidebar-brand"
        >

            <div class="si-sidebar-brand-logo">
                <img
                    src="{{ asset('images/logo-kejati.png') }}"
                    alt="Logo Kejaksaan Tinggi"
                >
            </div>

            <div class="si-sidebar-brand-text">

                <div class="si-sidebar-brand-title">
                    LOKABAR
                </div>

                <div class="si-sidebar-brand-subtitle">
                    Layanan Operasional Kejati Jabar
                </div>

            </div>

        </a>

        <flux:sidebar.collapse class="lg:hidden" />

    </flux:sidebar.header>


    {{-- =====================================================
         NAVIGATION
    ====================================================== --}}
    <flux:sidebar.nav>

        {{-- =================================================
             UTAMA
        ================================================== --}}
        <flux:sidebar.group
            :heading="__('Utama')"
            class="grid"
        >

            {{-- Dashboard --}}
            <flux:sidebar.item
                icon="home"
                :href="route('dashboard')"
                :current="request()->routeIs('dashboard')"
                wire:navigate
            >
                Dashboard
            </flux:sidebar.item>


            {{-- Tiket --}}
            <flux:sidebar.item
                icon="ticket"
                :href="route('tickets.index')"
                :current="
                    request()->routeIs('tickets.index')
                    || request()->routeIs('tickets.show')
                    || request()->routeIs('tickets.create')
                    || request()->routeIs('tickets.history')
                "
                wire:navigate
            >
                Tiket
            </flux:sidebar.item>


            {{-- Knowledge Base --}}
            <flux:sidebar.item
                icon="book-open"
                :href="route('knowledge.index')"
                :current="request()->routeIs('knowledge.*')"
                wire:navigate
            >
                Knowledge Base
            </flux:sidebar.item>

        </flux:sidebar.group>


        {{-- =================================================
             PEGAWAI
        ================================================== --}}
        @if (auth()->user()?->role?->slug === 'pegawai')

            <flux:sidebar.group
                :heading="__('Pegawai')"
                class="grid"
            >

                {{-- Buat Tiket --}}
                <flux:sidebar.item
                    icon="plus-circle"
                    :href="route('tickets.create')"
                    :current="request()->routeIs('tickets.create')"
                    wire:navigate
                >
                    Buat Tiket
                </flux:sidebar.item>


                {{-- Riwayat Tiket --}}
                <flux:sidebar.item
                    icon="clock"
                    :href="route('tickets.history')"
                    :current="request()->routeIs('tickets.history')"
                    wire:navigate
                >
                    Riwayat Tiket
                </flux:sidebar.item>

            </flux:sidebar.group>

        @endif


        {{-- =================================================
             ADMINISTRASI
        ================================================== --}}
        @if (auth()->user()?->role?->slug === 'admin')

            <flux:sidebar.group
                :heading="__('Administrasi')"
                class="grid"
            >

                {{-- Pengguna --}}
                <flux:sidebar.item
                    icon="users"
                    :href="route('admin.users.index')"
                    :current="request()->routeIs('admin.users.*')"
                    wire:navigate
                >
                    Pengguna
                </flux:sidebar.item>


                {{-- Unit --}}
                <flux:sidebar.item
                    icon="home-modern"
                    :href="route('admin.units.index')"
                    :current="request()->routeIs('admin.units.*')"
                    wire:navigate
                >
                    Unit
                </flux:sidebar.item>


                {{-- Kategori --}}
                <flux:sidebar.item
                    icon="tag"
                    :href="route('admin.categories.index')"
                    :current="request()->routeIs('admin.categories.*')"
                    wire:navigate
                >
                    Kategori
                </flux:sidebar.item>


                {{-- Laporan --}}
                <flux:sidebar.item
                    icon="chart-bar"
                    :href="route('admin.reports.index')"
                    :current="request()->routeIs('admin.reports.*')"
                    wire:navigate
                >
                    Laporan
                </flux:sidebar.item>

            </flux:sidebar.group>

        @endif

    </flux:sidebar.nav>


    <flux:spacer />


    {{-- =====================================================
         PROFILE USER - DESKTOP
    ====================================================== --}}
    <flux:sidebar.nav class="si-sidebar-user-wrap">

        <flux:dropdown
            position="top"
            align="start"
            class="si-sidebar-user-dropdown"
        >

            <button
                type="button"
                class="si-sidebar-user"
            >

                {{-- Avatar --}}
                <div class="si-sidebar-user-avatar">

                    @if (auth()->user()->profile_photo_path)

                        <img
                            src="{{ '/storage/' . ltrim(auth()->user()->profile_photo_path, '/') }}"
                            alt="{{ auth()->user()->name }}"
                        >

                    @else

                        {{ auth()->user()->initials() }}

                    @endif

                    <span class="si-sidebar-user-status"></span>

                </div>


                {{-- User info --}}
                <div class="si-sidebar-user-info">

                    <div class="si-sidebar-user-name">
                        {{ auth()->user()->name }}
                    </div>

                    <div class="si-sidebar-user-role">
                        {{ auth()->user()->role?->name ?? 'Pengguna' }}
                    </div>

                </div>


                {{-- Chevron --}}
                <svg
                    class="si-sidebar-user-chevron"
                    xmlns="http://www.w3.org/2000/svg"
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="2.5"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    aria-hidden="true"
                >
                    <polyline points="6 9 12 15 18 9"/>
                </svg>

            </button>


            {{-- =================================================
                 USER DROPDOWN
            ================================================== --}}
            <flux:menu class="si-user-menu">

                {{-- User info --}}
                <div class="si-user-menu-head">

                    <div class="si-user-menu-avatar">

                        @if (auth()->user()->profile_photo_path)

                            <img
                                src="{{ '/storage/' . ltrim(auth()->user()->profile_photo_path, '/') }}"
                                alt="{{ auth()->user()->name }}"
                            >

                        @else

                            {{ auth()->user()->initials() }}

                        @endif

                        <span class="si-user-menu-status"></span>

                    </div>


                    <div class="si-user-menu-info">

                        <div class="si-user-menu-name">
                            {{ auth()->user()->name }}
                        </div>

                        <div class="si-user-menu-email">
                            {{ auth()->user()->email }}
                        </div>

                    </div>

                </div>


                <flux:menu.separator />


                {{-- Profile --}}
                <flux:menu.item
                    icon="user"
                    :href="route('profile.edit')"
                    wire:navigate
                >
                    Profil Saya
                </flux:menu.item>


                <flux:menu.separator />


                {{-- Logout --}}
                <form
                    method="POST"
                    action="{{ route('logout') }}"
                    class="w-full"
                >

                    @csrf

                    <flux:menu.item
                        as="button"
                        type="submit"
                        icon="arrow-right-start-on-rectangle"
                        class="w-full cursor-pointer"
                        data-test="logout-button"
                    >
                        Keluar
                    </flux:menu.item>

                </form>

            </flux:menu>

        </flux:dropdown>

    </flux:sidebar.nav>

</flux:sidebar>


{{-- =========================================================
     MOBILE HEADER - LOGIN USER
========================================================= --}}
<flux:header class="lg:hidden border-b border-zinc-200 bg-white">

    <flux:sidebar.toggle
        class="lg:hidden"
        icon="bars-2"
        inset="left"
    />

    <flux:spacer />


    <flux:dropdown
        position="top"
        align="end"
    >

      <div class="si-mobile-profile-avatar">
    @if (auth()->user()->profile_photo_path)
        <img
            src="{{ '/storage/' . ltrim(auth()->user()->profile_photo_path, '/') }}"
            alt="{{ auth()->user()->name }}"
        >
    @else
        {{ auth()->user()->initials() }}
    @endif
</div>


        <flux:menu class="si-user-menu">

            <div class="si-user-menu-head">

                <div class="si-user-menu-avatar">

                    @if (auth()->user()->profile_photo_path)

                        <img
                            src="{{ '/storage/' . ltrim(auth()->user()->profile_photo_path, '/') }}"
                            alt="{{ auth()->user()->name }}"
                        >

                    @else

                        {{ auth()->user()->initials() }}

                    @endif

                    <span class="si-user-menu-status"></span>

                </div>


                <div class="si-user-menu-info">

                    <div class="si-user-menu-name">
                        {{ auth()->user()->name }}
                    </div>

                    <div class="si-user-menu-email">
                        {{ auth()->user()->email }}
                    </div>

                </div>

            </div>


            <flux:menu.separator />


            <flux:menu.item
                icon="user"
                :href="route('profile.edit')"
                wire:navigate
            >
                Profil Saya
            </flux:menu.item>


            <flux:menu.separator />


            <form
                method="POST"
                action="{{ route('logout') }}"
                class="w-full"
            >

                @csrf

                <flux:menu.item
                    as="button"
                    type="submit"
                    icon="arrow-right-start-on-rectangle"
                    class="w-full cursor-pointer"
                    data-test="logout-button"
                >
                    Keluar
                </flux:menu.item>

            </form>

        </flux:menu>

    </flux:dropdown>

</flux:header>

@endauth



{{-- =========================================================
     PUBLIC HEADER UNTUK GUEST
     
     TIDAK ADA SIDEBAR
     
     Digunakan untuk:
     /knowledge
     /knowledge/{article}
========================================================= --}}



{{-- =========================================================
     CUSTOM CSS
========================================================= --}}
<style>

    /* =====================================================
       SIDEBAR BRAND
    ====================================================== */

    .si-sidebar-brand {
        display: flex;
        align-items: center;
        gap: 12px;
        text-decoration: none;
        padding: 4px 0;
        transition:
            all .3s cubic-bezier(.22,1,.36,1);
    }

    .si-sidebar-brand:hover {
        transform: translateX(2px);
    }

    .si-sidebar-brand-logo {
        width: 42px;
        height: 42px;
        flex-shrink: 0;

        display: flex;
        align-items: center;
        justify-content: center;

        padding: 4px;

        background: white;
        border: 1px solid #e5e7eb;
        border-radius: 11px;

        box-shadow:
            0 2px 8px rgba(41,140,55,.12);

        transition:
            all .4s cubic-bezier(.22,1,.36,1);
    }

    .si-sidebar-brand:hover
    .si-sidebar-brand-logo {
        transform:
            rotate(-4deg)
            scale(1.05);

        box-shadow:
            0 6px 16px rgba(41,140,55,.2);

        border-color:
            rgba(41,140,55,.25);
    }

    .si-sidebar-brand-logo img {
        width: 100%;
        height: 100%;
        object-fit: contain;
        display: block;
    }

    .si-sidebar-brand-text {
        display: flex;
        flex-direction: column;
        line-height: 1.15;
        min-width: 0;
    }

    .si-sidebar-brand-title {
        font-size: 16px;
        font-weight: 800;
        color: #298c37;
        letter-spacing: -.4px;
    }

   .si-sidebar-brand-subtitle {
    margin-top: 2px;
    font-size: 10.5px;
    font-weight: 600;
    color: #4b5563;
}

.si-mobile-profile-avatar {
    width: 36px;
    height: 36px;
    border-radius: 10px;
    overflow: hidden;
    background: #4b4b4b;
    color: white;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 14px;
    font-weight: 600;
}

.si-mobile-profile-avatar img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
}
    /* =====================================================
       SIDEBAR NAV ANIMATION
    ====================================================== */

    .si-sidebar a[data-flux-sidebar-item],
    .si-sidebar [data-flux-sidebar-item] {
        transition:
            all .25s cubic-bezier(.22,1,.36,1);
    }

    .si-sidebar a[data-flux-sidebar-item]:hover,
    .si-sidebar [data-flux-sidebar-item]:hover {
        transform: translateX(2px);
    }


    /* =====================================================
       USER PROFILE
    ====================================================== */

    .si-sidebar-user-wrap {
        padding: 0 8px 8px;
    }

    .si-sidebar-user-dropdown {
        width: 100%;
    }

    .si-sidebar-user {
        position: relative;

        display: flex;
        align-items: center;
        gap: 10px;

        width: 100%;
        padding: 10px 12px;

        border-radius: 12px;

        background:
            linear-gradient(
                135deg,
                #f0faf2 0%,
                #eef8f0 100%
            );

        border:
            1px solid rgba(41,140,55,.15);

        cursor: pointer;
        text-align: left;
        font-family: inherit;

        transition:
            all .3s cubic-bezier(.22,1,.36,1);

        overflow: hidden;
    }

    .si-sidebar-user::before {
        content: "";
        position: absolute;
        inset: 0;

        background:
            linear-gradient(
                135deg,
                rgba(41,140,55,.05),
                transparent
            );

        opacity: 0;

        transition:
            opacity .3s ease;

        pointer-events: none;
    }

    .si-sidebar-user:hover {
        background:
            linear-gradient(
                135deg,
                #e6f5ea 0%,
                #e2f3e6 100%
            );

        border-color:
            rgba(41,140,55,.3);

        transform:
            translateY(-2px);

        box-shadow:
            0 8px 20px rgba(41,140,55,.15);
    }

    .si-sidebar-user:hover::before {
        opacity: 1;
    }

    .si-sidebar-user:active {
        transform: translateY(0);
    }


    /* =====================================================
       USER AVATAR
    ====================================================== */

    .si-sidebar-user-avatar {
        position: relative;

        width: 40px;
        height: 40px;
        flex-shrink: 0;

        display: flex;
        align-items: center;
        justify-content: center;

        border-radius: 11px;

        background:
            linear-gradient(
                135deg,
                #298c37,
                #1f6f2b
            );

        color: white;

        font-size: 14px;
        font-weight: 800;

        overflow: hidden;

        box-shadow:
            0 4px 10px rgba(41,140,55,.25);

        transition:
            transform .4s cubic-bezier(.22,1,.36,1);
    }

    .si-sidebar-user:hover
    .si-sidebar-user-avatar {
        transform:
            scale(1.06)
            rotate(-3deg);
    }

    .si-sidebar-user-avatar img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        display: block;
    }


    /* =====================================================
       ONLINE STATUS
    ====================================================== */

    .si-sidebar-user-status,
    .si-user-menu-status {
        position: absolute;

        right: -2px;
        bottom: -2px;

        width: 12px;
        height: 12px;

        border-radius: 50%;

        background: #10b981;

        border:
            2.5px solid #f0faf2;

        animation:
            si-online-pulse 2s ease-out infinite;
    }

    @keyframes si-online-pulse {

        0% {
            box-shadow:
                0 0 0 0
                rgba(16,185,129,.6);
        }

        100% {
            box-shadow:
                0 0 0 8px
                rgba(16,185,129,0);
        }

    }


    /* =====================================================
       USER INFO
    ====================================================== */

    .si-sidebar-user-info {
        flex: 1;
        min-width: 0;
    }

    .si-sidebar-user-name {
        font-size: 13px;
        font-weight: 700;
        color: #0b1220;

        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;

        line-height: 1.2;
    }

    .si-sidebar-user-role {
        margin-top: 2px;

        font-size: 11px;
        font-weight: 600;

        color: #298c37;

        text-transform: capitalize;

        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }


    /* =====================================================
       CHEVRON
    ====================================================== */

    .si-sidebar-user-chevron {
        width: 14px;
        height: 14px;
        flex-shrink: 0;

        color: #6b7280;

        transition:
            all .3s cubic-bezier(.22,1,.36,1);
    }

    .si-sidebar-user:hover
    .si-sidebar-user-chevron {
        color: #298c37;
        transform: translateY(2px);
    }


    /* =====================================================
       USER DROPDOWN
    ====================================================== */

    .si-user-menu-head {
        display: flex;
        align-items: center;
        gap: 12px;

        padding: 12px 14px;

        margin: -4px -4px 8px;

        border-radius: 12px;

        background:
            linear-gradient(
                135deg,
                #f0faf2 0%,
                #eef8f0 100%
            );

        border:
            1px solid rgba(41,140,55,.12);
    }

    .si-user-menu-avatar {
        position: relative;

        width: 42px;
        height: 42px;
        flex-shrink: 0;

        display: flex;
        align-items: center;
        justify-content: center;

        border-radius: 11px;

        background:
            linear-gradient(
                135deg,
                #298c37,
                #1f6f2b
            );

        color: white;

        font-size: 15px;
        font-weight: 800;

        overflow: hidden;

        box-shadow:
            0 4px 10px rgba(41,140,55,.25);

        transition:
            transform .3s cubic-bezier(.22,1,.36,1);
    }

    .si-user-menu-avatar:hover {
        transform:
            scale(1.06)
            rotate(-3deg);
    }

    .si-user-menu-avatar img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        display: block;
    }

    .si-user-menu-info {
        flex: 1;
        min-width: 0;
    }

    .si-user-menu-name {
        font-size: 13.5px;
        font-weight: 800;
        color: #0b1220;

        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    .si-user-menu-email {
        margin-top: 3px;

        font-size: 11.5px;
        font-weight: 500;

        color: #6b7280;

        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }


    /* =====================================================
       DROPDOWN ANIMATION
    ====================================================== */

    [data-flux-menu] {
        animation:
            si-menu-fade-in
            .2s
            cubic-bezier(.22,1,.36,1);
    }

    @keyframes si-menu-fade-in {

        from {
            opacity: 0;
            transform:
                translateY(-6px)
                scale(.98);
        }

        to {
            opacity: 1;
            transform:
                translateY(0)
                scale(1);
        }

    }


    /* =====================================================
       PUBLIC HEADER
       KHUSUS GUEST
    ====================================================== */

    .si-public-header {
        position: sticky;
        top: 0;
        z-index: 100;

        width: 100%;
        min-height: 72px;

        display: flex;
        align-items: center;
        justify-content: space-between;

        gap: 20px;

        padding:
            0 32px;

        background: rgba(255,255,255,.96);

        border-bottom:
            1px solid #e5e7eb;

        box-shadow:
            0 2px 12px rgba(11,18,32,.05);

        backdrop-filter:
            blur(12px);

        -webkit-backdrop-filter:
            blur(12px);
    }


    .si-public-brand {
        display: flex;
        align-items: center;
        gap: 11px;

        text-decoration: none;

        transition:
            transform .3s cubic-bezier(.22,1,.36,1);
    }

    .si-public-brand:hover {
        transform: translateX(2px);
    }


    .si-public-logo {
        width: 42px;
        height: 42px;
        flex-shrink: 0;

        display: flex;
        align-items: center;
        justify-content: center;

        padding: 4px;

        background: white;

        border:
            1px solid #e5e7eb;

        border-radius: 11px;

        box-shadow:
            0 3px 10px rgba(41,140,55,.10);

        transition:
            all .35s cubic-bezier(.22,1,.36,1);
    }

    .si-public-brand:hover
    .si-public-logo {
        transform:
            rotate(-3deg)
            scale(1.04);

        border-color:
            rgba(41,140,55,.25);

        box-shadow:
            0 7px 16px rgba(41,140,55,.16);
    }

    .si-public-logo img {
        width: 100%;
        height: 100%;
        object-fit: contain;
        display: block;
    }


    .si-public-brand-text {
        display: flex;
        flex-direction: column;
        line-height: 1.1;
    }

    .si-public-title {
        color: #298c37;
        font-size: 17px;
        font-weight: 800;
        letter-spacing: -.4px;
    }

    .si-public-subtitle {
        margin-top: 4px;
        color: #6b7280;
        font-size: 10px;
        font-weight: 500;
    }


    /* =====================================================
       PUBLIC LOGIN BUTTON
    ====================================================== */

    .si-public-login {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;

        padding:
            10px 16px;

        border-radius: 10px;

        background:
            linear-gradient(
                135deg,
                #298c37,
                #1f6f2b
            );

        color: white;

        text-decoration: none;

        font-size: 12px;
        font-weight: 700;

        box-shadow:
            0 5px 14px rgba(41,140,55,.18);

        transition:
            all .3s cubic-bezier(.22,1,.36,1);
    }

    .si-public-login svg {
        width: 16px;
        height: 16px;
    }

    .si-public-login:hover {
        transform: translateY(-2px);

        background:
            linear-gradient(
                135deg,
                #1f6f2b,
                #185a23
            );

        box-shadow:
            0 9px 20px rgba(41,140,55,.25);
    }

    .si-public-login:active {
        transform: translateY(0);
    }


    /* =====================================================
       MOBILE PUBLIC HEADER
    ====================================================== */

    @media (max-width: 640px) {

        .si-public-header {
            min-height: 64px;
            padding: 0 16px;
        }

        .si-public-logo {
            width: 36px;
            height: 36px;
        }

        .si-public-title {
            font-size: 15px;
        }

        .si-public-subtitle {
            font-size: 9px;
        }

        .si-public-login {
            padding: 8px 12px;
            font-size: 11px;
        }

        .si-public-login svg {
            width: 14px;
            height: 14px;
        }

    }


    /* =====================================================
       REDUCED MOTION
    ====================================================== */

    @media (prefers-reduced-motion: reduce) {

        .si-sidebar-brand,
        .si-sidebar-brand-logo,
        .si-sidebar-user,
        .si-sidebar-user-avatar,
        .si-sidebar-user-chevron,
        .si-user-menu-avatar,
        .si-public-brand,
        .si-public-logo,
        .si-public-login,
        [data-flux-menu],
        .si-sidebar-user-status,
        .si-user-menu-status {
            animation: none !important;
            transition-duration: .01ms !important;
        }

    }
    /* =====================================================
   SIDEBAR - KONTRAS & WARNA UTAMA
====================================================== */

.si-sidebar {
    background: #f8faf8 !important;
    border-color: #d5ddd6 !important;
}

/* Area navigasi */
.si-sidebar [data-flux-sidebar-item] {
    color: #374151 !important;
    font-weight: 600;
    border-radius: 10px;
    transition:
        background-color .2s ease,
        color .2s ease,
        transform .2s ease;
}

/* Icon menu */
.si-sidebar [data-flux-sidebar-item] svg {
    color: #64748b !important;
    transition:
        color .2s ease,
        transform .2s ease;
}

/* Hover menu */
.si-sidebar [data-flux-sidebar-item]:hover {
    color: #166534 !important;
    background: #e8f4ea !important;
}

.si-sidebar [data-flux-sidebar-item]:hover svg {
    color: #298c37 !important;
}

/* =====================================================
   MENU AKTIF
====================================================== */

.si-sidebar [data-flux-sidebar-item][data-current],
.si-sidebar [data-flux-sidebar-item][aria-current="page"] {
    color: #166534 !important;
    background: #dff1e2 !important;
    font-weight: 700;
    box-shadow:
        inset 3px 0 0 #298c37;
}

.si-sidebar [data-flux-sidebar-item][data-current] svg,
.si-sidebar [data-flux-sidebar-item][aria-current="page"] svg {
    color: #298c37 !important;
}

/* Hover menu aktif */
.si-sidebar [data-flux-sidebar-item][data-current]:hover,
.si-sidebar [data-flux-sidebar-item][aria-current="page"]:hover {
    background: #d7edd9 !important;
}

/* =====================================================
   JUDUL GROUP SIDEBAR
====================================================== */

.si-sidebar [data-flux-sidebar-group] {
    color: #4b5563;
}

/* Heading group jika Flux menggunakan heading element */
.si-sidebar [data-flux-sidebar-group] [data-flux-sidebar-group-heading] {
    color: #4b5563 !important;
    font-weight: 800;
}

/* =====================================================
   PEMBATAS SIDEBAR
====================================================== */

.si-sidebar {
    box-shadow:
        4px 0 18px rgba(15, 23, 42, .04);
}

</style>


{{-- =========================================================
     PAGE CONTENT
========================================================= --}}
{{ $slot }}


{{-- =========================================================
     TOAST
========================================================= --}}
@persist('toast')

    <flux:toast.group>
        <flux:toast />
    </flux:toast.group>

@endpersist


@fluxScripts

</body>

</html>