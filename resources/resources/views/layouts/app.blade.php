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
    <a href="/diary" class="{{ request()->is('diary') ? 'active' : '' }}">📝 日記を書く</a>
    <a href="/character" class="{{ request()->is('character') ? 'active' : '' }}">🐰 キャラクター</a>
    <a href="/photos" class="{{ request()->is('photos') ? 'active' : '' }}">📷 今日の写真</a>
    <a href="/video" class="{{ request()->is('video') ? 'active' : '' }}">🎬 動画を作る</a>
    <a href="/calendar" class="{{ request()->is('calendar') ? 'active' : '' }}">📅 カレンダー</a>
    <a href="/subscription" class="last {{ request()->is('subscription') ? 'active' : '' }}">⭐ サブスクリプション</a>
  </nav>

  <!-- メニューを開いたときの黒い背景（押すと閉じる） -->
  <div id="overlay" class="overlay"></div>

  <!-- ここに各ページの中身が入る -->
  <main class="container">
    <h2 class="page-title">@yield('title')</h2>
    @yield('content')
  </main>

  <script src="{{ asset('js/menu.js') }}"></script>
  @yield('scripts')
</body>
</html>
