<?php

use App\Models\KnowledgeArticle;
use Illuminate\Support\Str;
use Livewire\Component;

new class extends Component
{
    /*
    |--------------------------------------------------------------------------
    | Knowledge Base
    |--------------------------------------------------------------------------
    */

    public string $search = '';
    public string $category = '';

    /*
    |--------------------------------------------------------------------------
    | Data Knowledge Base
    |--------------------------------------------------------------------------
    */

    public function with(): array
    {
        $articles = KnowledgeArticle::query()
            ->where('is_active', true)

            ->when(
                $this->search !== '',
                function ($query) {

                    $query->where(function ($query) {

                        $query
                            ->where(
                                'title',
                                'like',
                                '%' . $this->search . '%'
                            )
                            ->orWhere(
                                'content',
                                'like',
                                '%' . $this->search . '%'
                            );

                    });

                }
            )

            ->when(
                $this->category !== '',
                function ($query) {

                    $query->where(
                        'category',
                        $this->category
                    );

                }
            )

            ->latest()
            ->get();

        $categories = KnowledgeArticle::query()
            ->where('is_active', true)
            ->whereNotNull('category')
            ->where('category', '!=', '')
            ->distinct()
            ->orderBy('category')
            ->pluck('category');

        return [
            'articles' => $articles,

            'categories' => $categories,

            'totalArticles' =>
                KnowledgeArticle::where(
                    'is_active',
                    true
                )->count(),
        ];
    }
};
?>

<div class="si-kb-page">

    <style>
        .si-kb-page {
            --green: #298c37;
            --green-dark: #1f6f2b;
            --green-light: #eef8f0;

            --ink-900: #0b1220;
            --ink-800: #111827;
            --ink-700: #1f2937;
            --ink-600: #374151;
            --ink-500: #4b5563;
            --ink-400: #6b7280;
            --ink-200: #e5e7eb;
            --ink-100: #f3f4f6;

            width: 100%;

            display: flex;
            flex-direction: column;

            gap: 22px;
        }

        .si-kb-page * {
            box-sizing: border-box;
        }

        /*
        |--------------------------------------------------------------------------
        | HERO
        |--------------------------------------------------------------------------
        */

        .si-kb-hero {
            position: relative;
            overflow: hidden;

            padding: 32px;

            border-radius: 20px;

            color: white;

            background:
                radial-gradient(
                    circle at 90% 15%,
                    rgba(255,255,255,.16),
                    transparent 38%
                ),
                radial-gradient(
                    circle at 10% 90%,
                    rgba(0,0,0,.15),
                    transparent 42%
                ),
                linear-gradient(
                    135deg,
                    #1f6f2b,
                    #298c37 55%,
                    #3da34a
                );

            box-shadow:
                0 16px 40px rgba(41,140,55,.18);
        }

        .si-kb-hero::before {
            content: "";

            position: absolute;
            inset: 0;

            opacity: .5;

            pointer-events: none;

            background-image:
                linear-gradient(
                    rgba(255,255,255,.05) 1px,
                    transparent 1px
                ),
                linear-gradient(
                    90deg,
                    rgba(255,255,255,.05) 1px,
                    transparent 1px
                );

            background-size: 36px 36px;
        }

        .si-kb-hero-content {
            position: relative;
            z-index: 2;

            max-width: 760px;
        }

        .si-kb-eyebrow {
            display: inline-flex;

            align-items: center;

            gap: 8px;

            margin-bottom: 12px;

            font-size: 13px;
            font-weight: 700;

            letter-spacing: .04em;

            text-transform: uppercase;

            color: rgba(255,255,255,.85);
        }

        .si-kb-dot {
            width: 8px;
            height: 8px;

            border-radius: 50%;

            background: #b9f5c9;

            box-shadow:
                0 0 0 5px rgba(185,245,201,.12);
        }

        .si-kb-title {
            margin: 0;

            font-size: clamp(
                28px,
                4vw,
                42px
            );

            line-height: 1.1;

            font-weight: 800;

            letter-spacing: -.025em;
        }

        .si-kb-subtitle {
            margin: 12px 0 0;

            max-width: 650px;

            color: rgba(255,255,255,.84);

            line-height: 1.65;

            font-size: 15px;
        }

        /*
        |--------------------------------------------------------------------------
        | SEARCH
        |--------------------------------------------------------------------------
        */

        .si-kb-toolbar {
            display: flex;

            align-items: center;

            justify-content: space-between;

            gap: 14px;

            flex-wrap: wrap;
        }

        .si-kb-search {
            flex: 1 1 360px;

            position: relative;
        }

        .si-kb-search svg {
            position: absolute;

            left: 14px;
            top: 50%;

            width: 18px;
            height: 18px;

            transform:
                translateY(-50%);

            color: #9ca3af;
        }

        .si-kb-search input {
            width: 100%;

            height: 46px;

            padding: 0 15px 0 42px;

            border: 1px solid #dfe3e8;

            border-radius: 12px;

            outline: none;

            color: var(--ink-800);

            background: white;

            font-size: 13px;
        }

        .si-kb-search input:focus {
            border-color: var(--green);

            box-shadow:
                0 0 0 4px rgba(41,140,55,.08);
        }

        .si-kb-filter {
            min-width: 190px;

            height: 46px;

            padding: 0 13px;

            border: 1px solid #dfe3e8;

            border-radius: 12px;

            outline: none;

            color: var(--ink-700);

            background: white;

            font-size: 13px;
        }

        /*
        |--------------------------------------------------------------------------
        | SECTION
        |--------------------------------------------------------------------------
        */

        .si-kb-section-head {
            display: flex;

            align-items: center;

            justify-content: space-between;

            gap: 12px;
        }

        .si-kb-section-head h2 {
            margin: 0;

            color: var(--ink-900);

            font-size: 18px;

            font-weight: 800;
        }

        .si-kb-count {
            color: var(--ink-400);

            font-size: 12px;
        }

        /*
        |--------------------------------------------------------------------------
        | ARTICLES
        |--------------------------------------------------------------------------
        */

        .si-kb-grid {
            display: grid;

            grid-template-columns:
                repeat(3, minmax(0, 1fr));

            gap: 16px;
        }

        .si-kb-card {
            display: flex;

            flex-direction: column;

            min-width: 0;

            padding: 19px;

            border: 1px solid #e5e7eb;

            border-radius: 15px;

            background: white;

            box-shadow:
                0 3px 12px rgba(11,18,32,.035);

            transition: .2s ease;
        }

        .si-kb-card:hover {
            border-color: #b9d9be;

            transform: translateY(-2px);

            box-shadow:
                0 10px 25px rgba(11,18,32,.07);
        }

        .si-kb-card-category {
            display: inline-flex;

            align-self: flex-start;

            margin-bottom: 10px;

            padding: 5px 9px;

            border-radius: 999px;

            color: #247a30;

            background: #eef8f0;

            font-size: 10px;

            font-weight: 800;

            text-transform: uppercase;

            letter-spacing: .04em;
        }

        .si-kb-card h3 {
            margin: 0;

            color: var(--ink-900);

            font-size: 16px;

            line-height: 1.4;

            font-weight: 800;
        }

        .si-kb-card-excerpt {
            display: -webkit-box;

            overflow: hidden;

            margin: 9px 0 0;

            color: var(--ink-500);

            font-size: 13px;

            line-height: 1.65;

            -webkit-box-orient: vertical;

            -webkit-line-clamp: 4;
        }

        .si-kb-card-bottom {
            display: flex;

            align-items: center;

            justify-content: space-between;

            gap: 10px;

            margin-top: auto;

            padding-top: 16px;
        }

        .si-kb-date {
            color: var(--ink-400);

            font-size: 11px;
        }

        .si-kb-read {
            display: inline-flex;

            align-items: center;

            gap: 6px;

            color: var(--green);

            font-size: 12px;

            font-weight: 800;

            text-decoration: none;
        }

        .si-kb-read:hover {
            color: var(--green-dark);
        }

        /*
        |--------------------------------------------------------------------------
        | EMPTY
        |--------------------------------------------------------------------------
        */

        .si-kb-empty {
            padding: 50px 20px;

            text-align: center;

            border: 1px dashed #d8dde3;

            border-radius: 16px;

            background: white;
        }

        .si-kb-empty-icon {
            width: 48px;
            height: 48px;

            display: grid;

            place-items: center;

            margin: 0 auto 12px;

            border-radius: 14px;

            color: #6b7280;

            background: #f3f4f6;
        }

        .si-kb-empty h3 {
            margin: 0;

            color: var(--ink-800);

            font-size: 15px;

            font-weight: 800;
        }

        .si-kb-empty p {
            margin: 6px auto 0;

            max-width: 450px;

            color: var(--ink-400);

            font-size: 12px;

            line-height: 1.6;
        }

        /*
        |--------------------------------------------------------------------------
        | RESPONSIVE
        |--------------------------------------------------------------------------
        */

        @media (max-width: 1000px) {

            .si-kb-grid {
                grid-template-columns:
                    repeat(2, minmax(0, 1fr));
            }

        }

        @media (max-width: 680px) {

            .si-kb-hero {
                padding: 24px 20px;
            }
            .si-kb-grid {
                grid-template-columns: 1fr;
            }

            .si-kb-toolbar {
                flex-direction: column;

                align-items: stretch;
            }

            .si-kb-search {
                flex-basis: auto;
            }

            .si-kb-filter {
                width: 100%;
            }

        }
    </style>


    {{-- =========================================================
         HERO
    ========================================================== --}}

    <section class="si-kb-hero">

        <div class="si-kb-hero-content">

            <div class="si-kb-eyebrow">

                <span class="si-kb-dot"></span>

                Knowledge Base LOKABAR

            </div>

            <h1 class="si-kb-title">
                Pusat Bantuan & Solusi IT
            </h1>

            <p class="si-kb-subtitle">
    @if (($role ?? auth()->user()?->role?->slug) === 'petugas')
        Temukan panduan teknis dan solusi permasalahan IT untuk membantu menyelesaikan tiket yang ditugaskan kepada Anda.
    @elseif (($role ?? auth()->user()?->role?->slug) === 'admin')
        Kelola dan tinjau panduan serta artikel Knowledge Base LOKABAR untuk mendukung operasional Helpdesk.
    @else
        Temukan panduan dan solusi permasalahan IT dengan mudah melalui Knowledge Base LOKABAR.
    @endif
</p>

        </div>

    </section>
    @auth
    @if (in_array(auth()->user()?->role?->slug, ['admin', 'petugas']))

        <div style="display:flex;justify-content:flex-end;margin-top:-10px;">

            <a
    href="{{ route('knowledge.create') }}"
                style="
                    display:inline-flex;
                    align-items:center;
                    gap:8px;
                    padding:11px 17px;
                    border-radius:10px;
                    background:#298c37;
                    color:white;
                    text-decoration:none;
                    font-size:13px;
                    font-weight:700;
                    box-shadow:0 5px 15px rgba(41,140,55,.18);
                "
            >

                <svg
                    xmlns="http://www.w3.org/2000/svg"
                    viewBox="0 0 24 24"
                    width="17"
                    height="17"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="2.5"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                >
                    <line x1="12" y1="5" x2="12" y2="19"/>
                    <line x1="5" y1="12" x2="19" y2="12"/>
                </svg>

                Tambah Artikel

            </a>

        </div>

    @endif
@endauth



    {{-- =========================================================
         SEARCH
    ========================================================== --}}

    <div class="si-kb-toolbar">

        <div class="si-kb-search">

            <svg
                xmlns="http://www.w3.org/2000/svg"
                viewBox="0 0 24 24"
                fill="none"
                stroke="currentColor"
                stroke-width="2"
                stroke-linecap="round"
                stroke-linejoin="round"
            >

                <circle
                    cx="11"
                    cy="11"
                    r="8"
                />

                <line
                    x1="21"
                    y1="21"
                    x2="16.65"
                    y2="16.65"
                />

            </svg>


            <input
                type="text"
                wire:model.live.debounce.400ms="search"
                placeholder="Cari artikel, masalah, atau solusi..."
            >

        </div>


        <select
            wire:model.live="category"
            class="si-kb-filter"
        >

            <option value="">
                Semua Kategori
            </option>

            @foreach ($categories as $item)

                <option value="{{ $item }}">
                    {{ $item }}
                </option>

            @endforeach

        </select>

    </div>


    {{-- =========================================================
         ARTICLE HEADER
    ========================================================== --}}

    <div class="si-kb-section-head">

        <h2>
            Artikel Knowledge Base
        </h2>

        <span class="si-kb-count">
            {{ $totalArticles }} artikel tersedia
        </span>

    </div>


    {{-- =========================================================
         ARTICLE LIST
    ========================================================== --}}

    @if ($articles->count() > 0)

        <div class="si-kb-grid">

            @foreach ($articles as $article)

                <article
                    class="si-kb-card"
                    wire:key="knowledge-article-{{ $article->id }}"
                >

                    @if ($article->category)

                        <span class="si-kb-card-category">
                            {{ $article->category }}
                        </span>

                    @endif


                    <h3>
                        {{ $article->title }}
                    </h3>


                    <p class="si-kb-card-excerpt">

                        {{ Str::limit(
                            strip_tags($article->content),
                            180
                        ) }}

                    </p>


                    <div class="si-kb-card-bottom">

                        <span class="si-kb-date">
                            {{ $article->updated_at?->diffForHumans() }}
                        </span>


                        <a
                            href="{{ route(
                                'knowledge.show',
                                $article
                            ) }}"
                            wire:navigate
                            class="si-kb-read"
                        >

                            Baca Artikel

                            <svg
                                xmlns="http://www.w3.org/2000/svg"
                                viewBox="0 0 24 24"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="2"
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                width="15"
                                height="15"
                            >

                                <line
                                    x1="5"
                                    y1="12"
                                    x2="19"
                                    y2="12"
                                />

                                <polyline
                                    points="12 5 19 12 12 19"
                                />

                            </svg>

                        </a>

                    </div>

                </article>

            @endforeach

        </div>

    @else

        <div class="si-kb-empty">

            <div class="si-kb-empty-icon">

                <svg
                    xmlns="http://www.w3.org/2000/svg"
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="2"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    width="23"
                    height="23"
                >

                    <circle
                        cx="11"
                        cy="11"
                        r="8"
                    />

                    <line
                        x1="21"
                        y1="21"
                        x2="16.65"
                        y2="16.65"
                    />

                </svg>

            </div>


            <h3>
                Artikel tidak ditemukan
            </h3>


            <p>
                Coba gunakan kata kunci lain atau pilih kategori yang sesuai.
            </p>

        </div>

    @endif

</div>