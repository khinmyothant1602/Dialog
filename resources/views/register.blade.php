@extends('layouts.guest')

@section('title', '新規登録')

@section('content')
  <form method="POST" action="/register" class="card">
    @csrf
    <h2 class="auth-title">新規登録</h2>

    @if ($errors->any())
      <p class="message">{{ $errors->first() }}</p>
    @endif

    <input type="text" name="name" class="input" placeholder="名前" value="{{ old('name') }}" required>
    <input type="email" name="email" class="input" placeholder="メールアドレス" value="{{ old('email') }}" required>
    <input type="password" name="password" class="input" placeholder="パスワード（8文字以上）" required>
    <input type="password" name="password_confirmation" class="input" placeholder="パスワード（もう一度）" required>

    <button type="submit" class="main-button">登録する</button>
    <p class="auth-link">もう登録した人は <a href="/login">ログイン</a></p>
  </form>
@endsection
