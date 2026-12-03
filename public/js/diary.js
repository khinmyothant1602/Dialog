// ===== 今日の日付 =====
const now = new Date();
document.getElementById("today").textContent =
  now.getFullYear() + "年" + (now.getMonth() + 1) + "月" + now.getDate() + "日";

// ===== 文字数を数える =====
const title = document.getElementById("title");
const content = document.getElementById("content");
const count = document.getElementById("count");

function updateCount() {
  count.textContent = content.value.length;
}
content.addEventListener("input", updateCount);

// ===== モードの切り替え =====
const tabs = document.querySelectorAll(".mode-tab");
const writePanel = document.getElementById("writePanel");
const easyPanel = document.getElementById("easyPanel");

function showMode(mode) {
  tabs.forEach(function (tab) {
    tab.classList.toggle("active", tab.dataset.mode === mode);
  });
  writePanel.classList.toggle("hidden", mode !== "write");
  easyPanel.classList.toggle("hidden", mode !== "easy");
}

tabs.forEach(function (tab) {
  tab.addEventListener("click", function () {
    showMode(tab.dataset.mode);
  });
});

// ===== 🪄 AI で日記を作る =====
const aiButton = document.getElementById("aiButton");
const aiMessage = document.getElementById("aiMessage");

// PRO じゃない人はボタンがないので、ここで終わり
if (aiButton) aiButton.addEventListener("click", async function () {
  aiButton.disabled = true;
  aiButton.textContent = "✍️ 作成中…";
  aiMessage.textContent = "";

  // 選んだものを集める
  const data = {
    mood: document.getElementById("mood").value,
    weather: document.getElementById("weather").value,
    who: document.getElementById("who").value,
    place: document.getElementById("place").value,
    activity: document.getElementById("activity").value,
    memo: document.getElementById("memo").value,
  };

  try {
    // Laravel に送る
    const response = await fetch("/diary/ai", {
      method: "POST",
      headers: {
        "Content-Type": "application/json",
        "Accept": "application/json",
        "X-CSRF-TOKEN": document.querySelector('meta[name="csrf-token"]').content,
      },
      body: JSON.stringify(data),
    });
    const result = await response.json();

    if (response.status === 403) {
      aiMessage.textContent = "⭐ PRO プランに登録すると使えます";
      return;
    }

    // できた日記を「書く人モード」の入力欄に入れる（直してから保存できる）
    title.value = result.title;
    content.value = result.content;
    updateCount();
    showMode("write");

    aiMessage.textContent = result.source === "ai"
      ? "🪄 AI が日記を書きました！直したいところを直して保存してね"
      : "📝 テンプレートで日記を作りました（AI は未設定）。直して保存してね";
  } catch (error) {
    aiMessage.textContent = "うまくいきませんでした。もう一度試してください";
  }

  aiButton.disabled = false;
  aiButton.textContent = "🪄 AI で日記を作る";
});
