const input = document.getElementById('photos');
const preview = document.getElementById('preview');
const photoCount = document.getElementById('photoCount');
const saveButton = document.getElementById('saveButton');

input.addEventListener('change', () => {
  preview.innerHTML = '';
  const files = input.files;

  for (const file of files) {
    const img = document.createElement('img');
    img.src = URL.createObjectURL(file);
    img.style.width = '100px';
    img.style.margin = '4px';
    preview.appendChild(img);
  }

  photoCount.textContent = files.length + ' 枚';
  saveButton.disabled = files.length === 0;
});
