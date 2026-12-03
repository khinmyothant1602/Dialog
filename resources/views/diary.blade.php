@extends('layouts.app')

@section('title', '日記を書く')

@section('content')
  <p id="today" class="today"></p>

  <!-- モードの切り替えタブ -->
  <div class="mode-tabs">
    <button type="button" class="mode-tab active" data-mode="write">✍️ 日記を書く人モード</button>
    <button type="button" class="mode-tab" data-mode="easy">🪄 楽するモード <span class="badge">⭐ PRO</span></button>
  </div>

  <!-- ✍️ 日記を書く人モード（自分で書く） -->
  <form method="POST" action="/diary" id="writePanel" class="card mode-panel">
    @csrf
    <input type="text" name="title" id="title" class="input" placeholder="タイトル（例：カフェと公園の一日）">
    <textarea name="content" id="content" class="textarea" placeholder="今日はどんな一日だった？"></textarea>
    <p class="count"><span id="count">0</span> 文字</p>
    <button type="submit" class="save-button">💾 日記を保存</button>
  </form>

  <!-- 🪄 楽するモード（選ぶだけで AI が書く） -->
  <section id="easyPanel" class="card mode-panel hidden">
    <p class="hint">選ぶだけで AI が日記を書いてくれます</p>

    <div class="select-grid">
      <label>😊 気分
        <select id="mood" class="select">
          <option>楽しい</option>
          <option>嬉しい</option>
          <option>普通</option>
          <option>疲れた</option>
          <option>悲しい</option>
        </select>
      </label>

      <label>☀️ 天気
        <select id="weather" class="select">
          <option>晴れ</option>
          <option>くもり</option>
          <option>雨</option>
          <option>雪</option>
        </select>
      </label>

      <label>👥 誰と
        <select id="who" class="select">
          <option>一人で</option>
          <option>友達と</option>
          <option>家族と</option>
          <option>恋人と</option>
        </select>
      </label>

      <label>📍 どこで
        <select id="place" class="select">
          <option>家</option>
          <option>学校</option>
          <option>カフェ</option>
          <option>公園</option>
          <option>お店</option>
        </select>
      </label>

      <label class="wide">🎯 何をした
        <select id="activity" class="select">
          <option>勉強した</option>
          <option>ご飯を食べた</option>
          <option>買い物した</option>
          <option>散歩した</option>
          <option>ゆっくり休んだ</option>
        </select>
      </label>
    </div>

    <input type="text" id="memo" class="input" placeholder="ひとことメモ（なくてもOK）例：新しいケーキがおいしかった">

    @if (auth()->user()->is_pro)
      <button type="button" id="aiButton" class="ai-button">🪄 AI で日記を作る</button>
    @else
      <a href="/subscription" class="ai-button pro-link">⭐ PRO に登録すると使えます</a>
    @endif
  </section>

  <p id="aiMessage" class="saved"></p>

  @if (session('message'))
    <p class="saved">{{ session('message') }}</p>
  @endif

  @error('content')
    <p class="message">{{ $message }}</p>
  @enderror

  <!-- これまでの日記 -->
  <section class="card">
    <h3>これまでの日記</h3>
    @forelse ($diaries as $diary)
      <div class="diary-item">
        <p class="diary-date">{{ $diary->created_at->format('Y年m月d日 H:i') }}</p>
        <strong>{{ $diary->title }}</strong>
        <p>{{ $diary->content }}</p>
      </div>
    @empty
      <p>まだ日記がありません。</p>
    @endforelse
  </section>
@endsection

@section('scripts')
  <script src="{{ asset('js/diary.js') }}"></script>
@endsection
