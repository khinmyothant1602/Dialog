const $ = (id) => document.getElementById(id);
const pad = (n) => String(n).padStart(2, "0");
const keyOf = (d) => `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`;
const COLORS = { Khin: "#ffc000", Win: "#c5cbd3", KhineZar: "#f0825a" };

const todayKey = keyOf(new Date());
let selected = todayKey;                       // 2列目に出している日付
let view = new Date(); view.setDate(1);        // カレンダーの表示月
let slideTimer = null;

// 日記のデータ。ここではブラウザの中だけに持つ（リロードで消える）。
// 実際はPHP→MySQLから読み込み、{ "2026-10-14": {title, body, character, media:[{type,url}]} } の形にする。
const entries = {};

$("date").value = todayKey;

/* ---------- 1列目：選んだ写真・動画のサムネイル ---------- */
$("media").addEventListener("change", (e) => {
  $("thumbs").innerHTML = "";
  [...e.target.files].forEach((f) => {
    const url = URL.createObjectURL(f);
    const el = document.createElement(f.type.startsWith("video") ? "video" : "img");
    el.src = url; if (el.tagName === "VIDEO") el.muted = true;
    if (el.tagName === "IMG") el.alt = f.name;
    $("thumbs").appendChild(el);
  });
});

/* ---------- 「動画を作る」 ---------- */
$("diary-form").addEventListener("submit", (e) => {
  // 実際にPHPへ送るときは、この preventDefault と下の処理を
  // fetch("save_diary.php", { method:"POST", body:new FormData(e.target) }) に置き換える。
  e.preventDefault();
  const form = e.target;
  const key = $("date").value;
  const media = [...$("media").files].map((f) => ({
    type: f.type.startsWith("video") ? "video" : "image",
    url: URL.createObjectURL(f),
  }));
  const old = entries[key];
  entries[key] = {
    title: $("title").value.trim() || "無題の一日",
    body: $("body").value.trim(),
    character: form.character.value,
    media: media.length ? media : (old ? old.media : []),
  };
  selected = key;
  const d = new Date(key); view = new Date(d.getFullYear(), d.getMonth(), 1);

  location.hash = "#movie";   // 動画画面へ移動
  show("making");
  const btn = form.querySelector(".btn"); btn.disabled = true;
  setTimeout(() => { btn.disabled = false; showEntry(key); renderCalendar(); }, 1500);
});

/* ---------- 2列目：動画の表示 ---------- */
function show(state) {
  $("stage-empty").hidden = state !== "empty";
  $("stage-making").hidden = state !== "making";
  $("stage-movie").hidden = state !== "movie";
  if (state !== "movie") { clearInterval(slideTimer); $("movie-info").hidden = true; }
}

function showEntry(key) {
  selected = key;
  const d = new Date(key);
  $("movie-date").textContent = `${d.getFullYear()}年${d.getMonth() + 1}月${d.getDate()}日`;
  const en = entries[key];
  if (!en) { show("empty"); renderCalendar(); return; }

  show("movie");
  $("movie-info").hidden = false;
  $("movie-title").textContent = en.title;
  $("movie-body").textContent = en.body;
  $("caption").textContent = en.title;
  $("mascot").style.background = COLORS[en.character] || COLORS.Khin;

  const slides = $("slides");
  slides.innerHTML = "";
  if (!en.media.length) {
    const s = document.createElement("div");
    s.className = "noimg on"; s.textContent = "🐰"; slides.appendChild(s);
  } else {
    en.media.forEach((m, i) => {
      const el = document.createElement(m.type === "video" ? "video" : "img");
      el.src = m.url;
      if (m.type === "video") { el.muted = true; el.loop = true; el.autoplay = true; el.playsInline = true; }
      else el.alt = "";
      if (i === 0) el.classList.add("on");
      slides.appendChild(el);
    });
  }
  clearInterval(slideTimer);
  let i = 0;
  if (en.media.length > 1 && !matchMedia("(prefers-reduced-motion: reduce)").matches) {
    slideTimer = setInterval(() => {
      const items = slides.children;
      items[i].classList.remove("on");
      i = (i + 1) % items.length;
      items[i].classList.add("on");
      if (items[i].tagName === "VIDEO") items[i].play();
    }, 2500);
  }
  renderCalendar();
}

$("edit-btn").addEventListener("click", () => {
  const en = entries[selected]; if (!en) return;
  $("date").value = selected;
  $("title").value = en.title;
  $("body").value = en.body;
  document.querySelector(`input[name=character][value="${en.character}"]`).checked = true;
  location.hash = "#write";
  $("body").focus();
});

/* ---------- 3列目：カレンダー ---------- */
function renderCalendar() {
  const y = view.getFullYear(), m = view.getMonth();
  $("cal-title").textContent = `${y}年${m + 1}月`;
  const grid = $("cal-grid"); grid.innerHTML = "";
  ["日", "月", "火", "水", "木", "金", "土"].forEach((t) => {
    const c = document.createElement("div"); c.className = "cal-dow"; c.textContent = t; grid.appendChild(c);
  });
  for (let i = 0; i < new Date(y, m, 1).getDay(); i++) {
    const b = document.createElement("div"); b.className = "cal-blank"; grid.appendChild(b);
  }
  for (let d = 1; d <= new Date(y, m + 1, 0).getDate(); d++) {
    const key = `${y}-${pad(m + 1)}-${pad(d)}`;
    const btn = document.createElement("button");
    btn.type = "button"; btn.className = "cal-day"; btn.textContent = d;
    if (entries[key]) { btn.classList.add("has-log"); btn.setAttribute("aria-label", `${m + 1}月${d}日 日記あり`); }
    if (key === todayKey) btn.classList.add("today");
    if (key === selected) btn.classList.add("sel");
    btn.addEventListener("click", () => { $("date").value = key; showEntry(key); location.hash = "#movie"; });
    grid.appendChild(btn);
  }
  renderRecent();
}

function renderRecent() {
  const list = $("recent"); list.innerHTML = "";
  Object.keys(entries).sort().reverse().slice(0, 5).forEach((key) => {
    const li = document.createElement("li");
    const b = document.createElement("button");
    b.type = "button";
    b.innerHTML = `<small>${key.slice(5).replace("-", "/")}</small>`;
    b.append(entries[key].title);
    b.addEventListener("click", () => { showEntry(key); location.hash = "#movie"; });
    li.appendChild(b); list.appendChild(li);
  });
}

$("prev").addEventListener("click", () => { view = new Date(view.getFullYear(), view.getMonth() - 1, 1); renderCalendar(); });
$("next").addEventListener("click", () => { view = new Date(view.getFullYear(), view.getMonth() + 1, 1); renderCalendar(); });

showEntry(todayKey);
renderCalendar();

/* ---------- ナビゲーション：画面の切り替え ---------- */
const VIEWS = ["write", "movie", "calendar"];
function route() {
  const name = VIEWS.includes(location.hash.slice(1)) ? location.hash.slice(1) : "write";
  VIEWS.forEach((v) => { $("view-" + v).hidden = v !== name; });
  document.querySelectorAll(".nav a").forEach((a) => {
    if (a.dataset.view === name) a.setAttribute("aria-current", "page");
    else a.removeAttribute("aria-current");
  });
  window.scrollTo(0, 0);
}
window.addEventListener("hashchange", route);
route();

document.querySelectorAll('.nav a').forEach(link => {
  link.classList.toggle(
    'active',
    link.dataset.view === viewName
  );
});