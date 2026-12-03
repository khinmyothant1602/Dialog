@extends('layouts.guest')

@section('title', 'ログイン')

@section('content')
  <form method="POST" action="/login" class="card">
    @csrf
    <h2 class="auth-title">ログイン</h2>

    @if ($errors->any())
      <p class="message">{{ $errors->first() }}</p>
    @endif

    <input type="email" name="email" class="input" placeholder="メールアドレス" value="{{ old('email') }}" required>
    <input type="password" name="password" class="input" placeholder="パスワード" required>

    <label class="remember">
      <input type="checkbox" name="remember"> ログインしたままにする
    </label>

    <button type="submit" class="main-button">ログイン</button>
    <p class="auth-link">はじめての人は <a href="/register">新規登録</a></p>
  </form>
@endsection
