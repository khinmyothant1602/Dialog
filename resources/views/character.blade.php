@extends('layouts.app')

@section('title', 'キャラクター')

@section('content')
  @if (session('message'))
    <p class="saved">{{ session('message') }}</p>
  @endif

  @if ($errors->any())
    <p class="message">{{ $errors->first() }}</p>
  @endif


<!-- キャラクターを選ぶ -->
<section class="card">
    <h3>動画に出るキャラクターを選んでね</h3>

    <div class="character-grid">
        @foreach ($characters as $character)

            <div class="character-item">

                <!-- キャラクター選択 -->
                <form method="POST"
                      action="/character/{{ $character->id }}/select">
                    @csrf

                    <button type="submit"
                        class="character-card {{ $character->id == $selectedId ? 'selected' : '' }}">

                        <img src="{{ asset($character->path) }}"
                             alt="{{ $character->name }}">

                        <span>{{ $character->name }}</span>

                        @if ($character->id == $selectedId)
                            <small>✅ 選択中</small>
                        @endif
                    </button>
                </form>

<!-- キャラクター削除（自分で追加したキャラだけ） -->
                @if ($character->user_id === auth()->id())
                    <form method="POST"
                          action="{{ route('character.destroy', $character->id) }}"
                          onsubmit="return confirm('このキャラクターを削除しますか？');">

                        @csrf
                        @method('DELETE')

                        <button type="submit" class="delete-character">
                            🗑 削除
                        </button>
                    </form>
                @endif

            </div>

        @endforeach
    </div>
</section>

  <!-- 新しいキャラクターを追加 -->
  <form method="POST" action="/character" enctype="multipart/form-data" class="card new-character">
    @csrf
    <h3>＋ 新しいキャラクター</h3>
    <p class="hint">自分で描いたキャラ（背景が透明な PNG）を追加できます</p>

    <input type="text" name="name" class="input" placeholder="キャラの名前（例：ミミ）">

    <label class="upload">
      ＋ 画像を選ぶ
      <input type="file" name="image" id="characterImage" accept="image/png" hidden>
    </label>
    <div id="characterPreview" class="preview"></div>

    <button type="submit" id="addButton" class="save-button" disabled>💾 キャラを追加</button>
  </form>
@endsection

@section('scripts')
  <script src="{{ asset('js/character.js') }}"></script>
@endsection
