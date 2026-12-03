// カレンダーを作る
let current = new Date(); // 今表示している月

function drawCalendar() {
  const year = current.getFullYear();
  const month = current.getMonth(); // 0 = 1月

  document.getElementById("monthTitle").textContent = year + "年" + (month + 1) + "月";

  const days = document.getElementById("calendarDays");
  days.innerHTML = "";

  const firstDay = new Date(year, month, 1).getDay();      // 1日が何曜日か
  const lastDate = new Date(year, month + 1, 0).getDate(); // その月が何日まであるか
  const today = new Date();

  // 1日の前の空白
  for (let i = 0; i < firstDay; i++) {
    days.appendChild(document.createElement("span"));
  }

  // 1日〜最後の日
  for (let d = 1; d <= lastDate; d++) {
    const cell = document.createElement("span");
    cell.className = "day";

    const dateText = year + "-" + String(month + 1).padStart(2, "0") + "-" + String(d).padStart(2, "0");

    if (diaryDates.includes(dateText)) {
      cell.classList.add("has-diary");
      cell.innerHTML = d + "<small>🌸</small>";
    } else {
      cell.textContent = d;
    }

    if (year === today.getFullYear() && month === today.getMonth() && d === today.getDate()) {
      cell.classList.add("today-cell");
    }

    days.appendChild(cell);
  }
}

document.getElementById("prevMonth").addEventListener("click", function () {
  current.setMonth(current.getMonth() - 1);
  drawCalendar();
});

document.getElementById("nextMonth").addEventListener("click", function () {
  current.setMonth(current.getMonth() + 1);
  drawCalendar();
});

current.setDate(1);
drawCalendar();
