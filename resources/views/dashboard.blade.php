@extends('layouts.app')

@section('title')

@section('content')
<h2 class="page-title">ダッシュボード</h2>
<p class="today">{{ now()->format('Y年n月j日') }}</p>

<div class="card">
    <h3>📊 日記の数</h3>
    <p>{{ $total }} 件</p>
</div>

<div class="card">
    <h3>✏️ 今日の日記</h3>
    @if ($today)
        <p><strong>{{ $today->title }}</strong></p>
        <p>{{ $today->content }}</p>
    @else
        <p>まだ今日の日記がありません。</p>
        <a href="{{ url('/diary') }}" class="main-button"
           style="display:block;text-align:center;text-decoration:none;">日記を書く</a>
    @endif
</div>

<div class="card">
    <h3>これまでの日記</h3>
    @forelse ($latest as $d)
        <div class="diary-item">
            <p class="diary-date">{{ $d->created_at->format('Y年n月j日 H:i') }}</p>
            <p>{{ $d->title }}</p>
        </div>
    @empty
        <p>まだ日記がありません。</p>
    @endforelse
</div>
@endsection
