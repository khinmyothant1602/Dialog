<!DOCTYPE html>
<html lang="ja">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Dialog - @yield('title')</title>
  <link rel="stylesheet" href="{{ asset('css/style.css') }}">
</head>
<body class="guest">
  <main class="auth-box">
    <h1 class="auth-logo">Dialog</h1>
    <p class="auth-catch">毎日の日記が、リール動画になる</p>
    @yield('content')
  </main>
</body>
</html>
