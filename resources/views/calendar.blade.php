@extends('layouts.app')

@section('title', 'カレンダー')

@section('content')
  <section class="card">
    <div class="calendar-header">
      <button type="button" id="prevMonth" class="month-button">◀</button>
      <h3 id="monthTitle"></h3>
      <button type="button" id="nextMonth" class="month-button">▶</button>
    </div>
    <div class="calendar-week">
      <span>日</span><span>月</span><span>火</span><span>水</span><span>木</span><span>金</span><span>土</span>
    </div>
    <div id="calendarDays" class="calendar-days"></div>
    <p class="count"> 日記を書いた日（押すと読めるよ）</p>
  </section>

  <!-- 選んだ日の日記 -->
  <section class="card" id="diaryView" hidden>
    <h3 id="diaryViewDate"></h3>
    <div id="diaryViewList"></div>
  </section>
@endsection

@section('scripts')
  <script>
    // Laravel から「日記を書いた日」のリストを受け取る
    const diaryDates = @json($diaryDates);
    // 日付ごとの日記の中身
    const diaryByDate = @json($diaryByDate);
  </script>
  <script src="{{ asset('js/calendar.js') }}"></script>
  <script>
    // 日記がある日を押したら、その日の日記を表示する
    const calendarDays = document.getElementById('calendarDays');
    const diaryView = document.getElementById('diaryView');
    const diaryViewDate = document.getElementById('diaryViewDate');
    const diaryViewList = document.getElementById('diaryViewList');

    calendarDays.addEventListener('click', (event) => {
      // 押した場所から、いちばん近い「日」の要素を探す
      const cell = event.target.closest('div, span, button');
      if (!cell || cell === calendarDays) return;

      // セルの中の数字（1〜31）を取り出す
      const day = parseInt(cell.textContent.trim(), 10);
      if (!day) return;

      // 画面に出ている「2026年11月」から年と月を取る
      const match = document.getElementById('monthTitle').textContent.match(/(\d+)年(\d+)月/);
      if (!match) return;

      const key = match[1] + '-' + String(match[2]).padStart(2, '0') + '-' + String(day).padStart(2, '0');
      const list = diaryByDate[key];
      if (!list) return;

      diaryViewDate.textContent = match[1] + '年' + match[2] + '月' + day + '日の日記';
      diaryViewList.innerHTML = '';

      list.forEach((item) => {
        const box = document.createElement('div');
        box.style.marginBottom = '16px';

        const title = document.createElement('h4');
        title.textContent = item.title + '（' + item.time + '）';

        const body = document.createElement('p');
        body.textContent = item.content; // textContent なので安全
        body.style.whiteSpace = 'pre-wrap';

        box.appendChild(title);
        box.appendChild(body);
        diaryViewList.appendChild(box);
      });

      diaryView.hidden = false;
      diaryView.scrollIntoView({ behavior: 'smooth' });
    });
  </script>
@endsection
