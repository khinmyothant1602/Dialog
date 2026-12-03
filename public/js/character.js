// 新しいキャラ画像のプレビュー
const characterImage = document.getElementById("characterImage");
const characterPreview = document.getElementById("characterPreview");
const addButton = document.getElementById("addButton");

characterImage.addEventListener("change", function () {
  characterPreview.innerHTML = "";

  const file = characterImage.files[0];
  if (file) {
    const img = document.createElement("img");
    img.src = URL.createObjectURL(file);
    img.className = "character-preview";
    characterPreview.appendChild(img);
  }

  // 画像を選んだときだけ「追加」ボタンを押せるようにする
  addButton.disabled = !file;
});
