@extends('layouts.app')

@section('title', 'サブスクリプション')

@section('content')
  @if (session('message'))
    <p class="saved">{{ session('message') }}</p>
  @endif

  @if ($errors->any())
    <p class="message">{{ $errors->first() }}</p>
  @endif

  <p class="today">今のプラン：<strong>{{ auth()->user()->is_pro ? '⭐ プレミアム' : 'フリー' }}</strong></p>

  <div class="plans">
    <section class="card plan">
      <h3>フリー</h3>
      <p class="price">¥0<span> / 月</span></p>
      <ul>
        <li>✍️ 日記を書く</li>
        <li>📷 写真・🐰 キャラクター</li>
        <li>🎬 リール動画を作る</li>
      </ul>
      @if (auth()->user()->is_pro)
        <form method="POST" action="/subscription/cancel">
          @csrf
          <button type="submit" class="plan-button sub">フリーに戻す</button>
        </form>
      @else
        <button type="button" class="plan-button" disabled>今のプラン</button>
      @endif
    </section>

    <section class="card plan premium">
      <h3>⭐ プレミアム</h3>
      <p class="price">¥300<span> / 月</span></p>
      <ul>
        <li>フリーの機能 ぜんぶ</li>
        <li>🪄 楽するモード（AI が日記を書く）</li>
        <li>これからの AI 機能</li>
      </ul>
      @if (auth()->user()->is_pro)
        <button type="button" class="plan-button" disabled>今のプラン</button>
      @else
        <form method="POST" action="/subscription/checkout">
          @csrf
          <button type="submit" class="plan-button">申し込む</button>
        </form>
      @endif
    </section>
  </div>

  <p class="hint">※ 卒業制作のデモです。Stripe のテストモードを使うので、本当のお金はかかりません。</p>
@endsection
