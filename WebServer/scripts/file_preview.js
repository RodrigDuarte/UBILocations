$(document).ready(function() {
    const inputs = document.querySelector('input[type="file"]');
    const preview = document.querySelector('image_preview');

    inputs.addEventListener("change", () => {
        const files = inputs.files
        let images = ""

        for (let i = 0; i < files.length; i++) {
            images +=
                `<div class="image">
                    <img src="${URL.createObjectURL(files[i])}" alt="image">
                </div>`
        }

        preview.innerHTML = images
    })
});
