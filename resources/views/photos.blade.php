@extends('layouts.app')

@section('title', '今日の写真')

@section('content')
  <!-- 写真を選んで保存する -->
  <form method="POST" action="/photos" enctype="multipart/form-data" class="card">
    @csrf
    <h3>今日撮った写真を選んでね</h3>
    <label class="upload">
      ＋ 写真を選ぶ
      <input type="file" name="photos[]" id="photos" accept="image/*" multiple hidden>
    </label>
    <div id="preview" class="preview"></div>
    <p id="photoCount" class="count">0 枚</p>
    <button type="submit" id="saveButton" class="save-button" disabled>💾 写真を保存</button>
  </form>

  @if (session('message'))
    <p class="saved">{{ session('message') }}</p>
  @endif

  @if ($errors->any())
    <p class="message">{{ $errors->first() }}</p>
  @endif

  <!-- 今日保存した写真 -->
  <section class="card">
    <h3>今日保存した写真（{{ $photos->count() }} 枚）</h3>
    <div class="preview">
      @forelse ($photos as $photo)
        <div class="saved-photo">
          <img src="{{ asset('storage/' . $photo->path) }}" alt="今日の写真">
          <form method="POST" action="/photos/{{ $photo->id }}/delete">
            @csrf
            <button type="submit" class="delete-button" aria-label="削除">✕</button>
          </form>
        </div>
      @empty
        <p>まだ写真がありません。</p>
      @endforelse
    </div>
  </section>
@endsection

@section('scripts')
  <script src="{{ asset('js/photos.js') }}"></script>
@endsection
