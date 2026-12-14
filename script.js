document.querySelectorAll(".product-card[data-product]").forEach((card) => {
    card.addEventListener("click", () => {
        const product = JSON.parse(card.dataset.product);
        const dialog = document.querySelector(".product-dialog");
        const image = dialog.querySelector("[data-detail-image]");
        const sizes = dialog.querySelector("[data-detail-sizes]");

        image.src = `images/${product.gambar}`;
        image.alt = product.nama;
        dialog.querySelector("[data-detail-category]").textContent = `${product.kategori} · ${product.warna}`;
        dialog.querySelector("[data-detail-title]").textContent = product.nama;
        dialog.querySelector("[data-detail-price]").textContent = new Intl.NumberFormat("id-ID", {
            style: "currency",
            currency: "IDR",
            maximumFractionDigits: 0,
        }).format(product.harga);
        dialog.querySelector("[data-detail-description]").textContent = product.deskripsi;
        sizes.replaceChildren(...product.ukuran.map((size) => {
            const option = document.createElement("span");
            option.className = "size-option";
            option.textContent = size;
            return option;
        }));

        dialog.showModal();
    });
});

const productDialog = document.querySelector(".product-dialog");
productDialog.querySelector(".dialog-close").addEventListener("click", () => productDialog.close());
productDialog.addEventListener("click", (event) => {
    if (event.target === productDialog) productDialog.close();
});