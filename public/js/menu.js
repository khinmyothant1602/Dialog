// ハンバーガーメニューを開く・閉じる
const menuButton = document.getElementById("menuButton");
const sideMenu = document.getElementById("sideMenu");
const overlay = document.getElementById("overlay");

function toggleMenu() {
  sideMenu.classList.toggle("open");
  overlay.classList.toggle("show");
  menuButton.classList.toggle("open");
}

menuButton.addEventListener("click", toggleMenu);
overlay.addEventListener("click", toggleMenu); // 黒い背景を押しても閉じる

