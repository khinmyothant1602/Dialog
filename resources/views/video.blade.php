@extends('layouts.app')

@section('title', '動画を作る')

@section('content')
  <section class="card">
    <h3>今日の材料</h3>
    <ul class="checklist">
      <li>📝 日記 … {{ $todayDiary ? '✅ ' . ($todayDiary->title ?: 'タイトルなし') : '⚠️ まだ書いていません（字幕なしで作ります）' }}</li>
      <li>📷 写真 … {{ $photoCount > 0 ? '✅ ' . $photoCount . ' 枚' : '❌ まだ保存していません' }}</li>
      <li>🐰 キャラクター … {{ $character ? '✅ ' . $character->name : '⚠️ まだ選んでいません（キャラなしで作ります）' }}</li>
    </ul>
  </section>

  <form method="POST" action="/video" id="videoForm">
    @csrf
    <button type="submit" id="makeVideo" class="main-button" {{ $photoCount === 0 ? 'disabled' : '' }}>
      🎬 動画を作る
    </button>
  </form>

  @if ($photoCount === 0)
    <p class="message">まず 📷 今日の写真 を保存してください</p>
  @endif

  @if (session('message'))
    <p class="saved">{{ session('message') }}</p>
  @endif

  @if ($errors->any())
    <p class="message">{{ $errors->first() }}</p>
  @endif

  <section class="card">
    <h3>できた動画</h3>
    @if ($video)
      <video class="reel" src="{{ asset('storage/' . $video->path) }}" controls playsinline></video>

      <a class="download" href="{{ asset('storage/' . $video->path) }}" download>⬇️ ダウンロード</a>

      <form method="POST"
            action="{{ route('video.destroy', $video->id) }}"
            onsubmit="return confirm('この動画を削除しますか？');">
        @csrf
        @method('DELETE')
        <button type="submit" class="delete-video">🗑 動画を削除</button>
      </form>
    @else
      <div class="video-box">ここに動画が表示されます</div>
    @endif
  </section>
@endsection

@section('scripts')
