// 「動画を作る」を押したら、終わるまでボタンを押せないようにする
const videoForm = document.getElementById("videoForm");
const makeVideo = document.getElementById("makeVideo");

videoForm.addEventListener("submit", function () {
  makeVideo.disabled = true;
  makeVideo.textContent = "🎬 作成中…（少し待ってね）";
});
