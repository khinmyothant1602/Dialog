<!DOCTYPE html>
<html lang="ja">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <title>Dialog - @yield('title')</title>
  <link rel="stylesheet" href="{{ asset('css/style.css') }}">
</head>
<body>

  <!-- ヘッダー（左にハンバーガーボタン） -->
  <header class="header">
    <button type="button" id="menuButton" class="menu-button" aria-label="メニュー">
      <span></span><span></span><span></span>
    </button>
    <h1 class="logo">Dialog</h1>
  </header>

  <!-- サイドメニュー -->
  <nav id="sideMenu" class="side-menu">
    <p class="side-title">メニュー</p>
     <a href="/dashboard" class="{{ request()->is('dashboard') ? 'active' : '' }}">📊 ダッシュボード</a>
    <a href="/diary" class="{{ request()->is('diary') ? 'active' : '' }}">📝 日記を書く</a>
    <a href="/character" class="{{ request()->is('character') ? 'active' : '' }}">🐰 キャラクター</a>
    <a href="/photos" class="{{ request()->is('photos') ? 'active' : '' }}">
        <img src="{{ asset('images/characters/camera.jpg') }}"
        class="menu-icon"
        alt="今日の写真">今日の写真
    </a>
    <a href="/video" class="{{ request()->is('video') ? 'active' : '' }}">
        <img src="{{ asset('images/characters/video.avif') }}"
        class="menu-icon"
        alt="動画を作る">動画を作る
    </a>
    <a href="/calendar" class="{{ request()->is('calendar') ? 'active' : '' }}">📅 カレンダー</a>
    <div class="user-box">
      <p>👤 {{ auth()->user()->name }}</p>
      <form method="POST" action="/logout">
        @csrf
        <button type="submit" class="logout-button">ログアウト</button>
      </form>
    </div>
    <a href="/subscription" class="last {{ request()->is('subscription') ? 'active' : '' }}">⭐ サブスクリプション</a>
  </nav>

  <!-- メニューを開いたときの黒い背景（押すと閉じる） -->
  <div id="overlay" class="overlay"></div>

  <!-- ここに各ページの中身が入る -->
  <main class="container">
    <h2 class="page-title">@yield('title')</h2>
    @yield('content')
@php
    // メニューの順番（この順番でページがつながる）
    $flow = [
        ['url' => '/dashboard', 'label' => 'ダッシュボード'],
        ['url' => '/diary',     'label' => '日記を書く'],
        ['url' => '/character', 'label' => 'キャラクター'],
        ['url' => '/photos',    'label' => '今日の写真'],
        ['url' => '/video',     'label' => '動画を作る'],
        ['url' => '/calendar',  'label' => 'カレンダー'],
    ];

    // 今のページが何番目か探す
    $index = null;
    foreach ($flow as $i => $item) {
        if (request()->is(ltrim($item['url'], '/'))) {
            $index = $i;
            break;
        }
    }
    $prev = ($index !== null && $index > 0) ? $flow[$index - 1] : null;
    $next = ($index !== null && $index < count($flow) - 1) ? $flow[$index + 1] : null;
@endphp

@if ($index !== null)
  <a href="{{ $prev['url'] ?? '#' }}" class="page-corner page-corner-prev {{ $prev ? '' : 'is-hidden' }}">
    ◀ <span>{{ $prev['label'] ?? '' }}</span>
  </a>
  <a href="{{ $next['url'] ?? '#' }}" class="page-corner page-corner-next {{ $next ? '' : 'is-hidden' }}">
    <span>{{ $next['label'] ?? '' }}</span> ▶
  </a>
@endif

<div class="floating-decorations">

    <!-- Left Side Icons -->
    <a href="/diary" class="decor d1" data-open-menu title="日記を書く">
        <i data-lucide="book-heart"></i>
    </a>

    <a href="/photos" class="decor d2" data-open-menu title="写真">
        <i data-lucide="camera"></i>
    </a>

    <a href="/calendar" class="decor d3" data-open-menu title="カレンダー">
        <i data-lucide="calendar-days"></i>
    </a>

    <a href="/character" class="decor d4" data-open-menu title="キャラクター">
        <i data-lucide="rabbit"></i>
    </a>

    <a href="/diary" class="decor d5" data-open-menu>
        <i data-lucide="heart"></i>
    </a>

    <a href="/dashboard" class="decor d6" data-open-menu>
        <i data-lucide="star"></i>
    </a>

    <!-- Right Side Icons -->
    <a href="/dashboard" class="decor d7" data-open-menu title="ダッシュボード">
        <i data-lucide="layout-dashboard"></i>
    </a>

    <a href="/video" class="decor d8" data-open-menu title="動画">
        <i data-lucide="clapperboard"></i>
    </a>

    <a href="/photos" class="decor d9" data-open-menu>
        <i data-lucide="image"></i>
    </a>

    <a href="/character" class="decor d10" data-open-menu>
        <i data-lucide="smile"></i>
    </a>

    <a href="/diary" class="decor d11" data-open-menu>
        <i data-lucide="sparkles"></i>
    </a>

    <a href="/calendar" class="decor d12" data-open-menu>
        <i data-lucide="flower-2"></i>
    </a>

</div>

  </main>

  <script src="{{ asset('js/menu.js') }}"></script>
 <script src="https://unpkg.com/lucide@latest"></script>
 <script>
    lucide.createIcons();
</script>

<script src="{{ asset('js/menu.js') }}"></script>

<script>
    document.querySelectorAll('[data-open-menu]').forEach(function (link) {
        link.addEventListener('click', function () {
            sessionStorage.setItem('openMenu', '1');
        });
    });

    document.addEventListener('DOMContentLoaded', function () {
        if (sessionStorage.getItem('openMenu') === '1') {
            sessionStorage.removeItem('openMenu');

            setTimeout(function () {
                document.getElementById('menuButton').click();
            }, 250);
        }
    });
</script>

  @yield('scripts')
</body>
</html>
