(function () {
    const root = document.getElementById('pos-app');
    if (!root) return;

    const cart = [];
    const rupiah = (n) => 'Rp' + new Intl.NumberFormat('id-ID', { maximumFractionDigits: 0 }).format(Math.round(n || 0));
    const angka = (n) => new Intl.NumberFormat('id-ID', { maximumFractionDigits: 0 }).format(Math.round(n || 0));

    const diskonAktif = root.dataset.diskonAktif === '1';
    const diskonPersen = parseFloat(root.dataset.diskonPersen || '0');
    const diskonMin = parseFloat(root.dataset.diskonMin || '0');

    const elCart = document.getElementById('cart-items');
    const elSubtotal = document.getElementById('sum-subtotal');
    const elDiskon = document.getElementById('sum-diskon');
    const elTotal = document.getElementById('sum-total');
    const elTotalHidden = document.getElementById('total-hidden');
    const elNominal = document.getElementById('nominal_bayar');
    const elNominalLabel = document.getElementById('nominal-bayar-label');
    const elQrisPanel = document.getElementById('qris-panel');
    const elQrisTotal = document.getElementById('qris-total');
    const elKembalian = document.getElementById('kembalian');
    const elBayar = document.getElementById('btn-bayar');
    const elForm = document.getElementById('form-transaksi');
    const elSearch = document.getElementById('pos-search');
    const elGrid = document.getElementById('product-grid');
    const elCount = document.getElementById('cart-count');

    function hitung() {
        const subtotal = cart.reduce((total, item) => total + item.harga * item.jumlah, 0);
        let diskon = 0;

        if (diskonAktif && subtotal > diskonMin) {
            diskon = subtotal * (diskonPersen / 100);
        }

        const total = Math.max(0, subtotal - diskon);

        elSubtotal.textContent = rupiah(subtotal);
        elDiskon.textContent = '-' + rupiah(diskon);
        elTotal.textContent = rupiah(total);
        elTotalHidden.value = total;

        const metodeBayar = document.querySelector('input[name="metode_bayar"]:checked').value;
        const nonTunai = metodeBayar !== 'tunai';
        elNominal.readOnly = nonTunai;
        if (nonTunai) {
            elNominal.value = total;
        }
        elNominalLabel.textContent = metodeBayar === 'qris'
            ? 'Nominal QRIS (Rp) *'
            : (metodeBayar === 'transfer' ? 'Nominal Transfer (Rp) *' : 'Uang Diterima (Rp) *');
        elQrisPanel.hidden = metodeBayar !== 'qris';
        elQrisTotal.textContent = rupiah(total);

        const nominal = parseFloat(elNominal.value || 0);
        const kembali = nominal - total;
        elKembalian.textContent = nominal > 0 && kembali >= 0 ? rupiah(kembali) : rupiah(0);

        elBayar.disabled = cart.length === 0;

        return { subtotal, diskon, total };
    }

    function render() {
        elCart.innerHTML = '';
        elCount.textContent = cart.reduce((n, i) => n + i.jumlah, 0);

        if (cart.length === 0) {
            elCart.innerHTML = '<div class="cart-empty"><p class="mb-0">Keranjang masih kosong.<br><small>Klik barang di sebelah kiri.</small></p></div>';
            hitung();
            return;
        }

        cart.forEach((item, index) => {
            const row = document.createElement('div');
            row.className = 'cart-row';
            row.innerHTML = `
                <div class="flex-grow-1 min-w-0">
                    <div class="c-name">${item.nama}</div>
                    <div class="c-meta">${rupiah(item.harga)} / ${item.satuan} · stok ${item.stok}</div>
                </div>
                <div class="text-end">
                    <div class="qty-control">
                        <button type="button" data-minus="${index}" aria-label="Kurangi">−</button>
                        <input type="number" min="1" max="${item.stok}" value="${item.jumlah}" data-qty="${index}" aria-label="Jumlah">
                        <button type="button" data-plus="${index}" aria-label="Tambah">+</button>
                    </div>
                    <div class="mt-1 fw-bold" style="font-size:.8rem">${rupiah(item.harga * item.jumlah)}</div>
                    <button type="button" class="btn btn-sm btn-link text-danger p-0" style="font-size:.68rem" data-remove="${index}">Hapus</button>
                </div>
            `;
            elCart.appendChild(row);
        });

        hitung();
    }

    function tambah(kode, nama, harga, stok, satuan) {
        const ada = cart.find((item) => item.kode === kode);

        if (ada) {
            if (ada.jumlah >= ada.stok) {
                return;
            }
            ada.jumlah++;
        } else {
            cart.push({ kode, nama, harga, stok, satuan, jumlah: 1 });
        }

        render();
    }

    elGrid.addEventListener('click', (event) => {
        const card = event.target.closest('[data-add]');
        if (!card) return;

        tambah(card.dataset.kode, card.dataset.nama, parseFloat(card.dataset.harga), parseInt(card.dataset.stok, 10), card.dataset.satuan);
    });

    elCart.addEventListener('click', (event) => {
        const plus = event.target.closest('[data-plus]');
        const minus = event.target.closest('[data-minus]');
        const remove = event.target.closest('[data-remove]');

        if (plus) {
            const i = parseInt(plus.dataset.plus, 10);
            if (cart[i].jumlah < cart[i].stok) cart[i].jumlah++;
            render();
        }

        if (minus) {
            const i = parseInt(minus.dataset.minus, 10);
            cart[i].jumlah--;
            if (cart[i].jumlah <= 0) cart.splice(i, 1);
            render();
        }

        if (remove) {
            cart.splice(parseInt(remove.dataset.remove, 10), 1);
            render();
        }
    });

    elCart.addEventListener('change', (event) => {
        const input = event.target.closest('[data-qty]');
        if (!input) return;

        const i = parseInt(input.dataset.qty, 10);
        let qty = parseInt(input.value, 10) || 1;
        qty = Math.min(Math.max(qty, 1), cart[i].stok);
        cart[i].jumlah = qty;
        render();
    });

    elSearch.addEventListener('input', () => {
        const q = elSearch.value.toLowerCase().trim();
        let visible = 0;

        elGrid.querySelectorAll('[data-add]').forEach((card) => {
            const cocok = card.dataset.nama.toLowerCase().includes(q) || card.dataset.kode.toLowerCase().includes(q);
            card.style.display = cocok ? '' : 'none';
            if (cocok) visible++;
        });

        const info = document.getElementById('search-empty');
        if (info) info.style.display = visible === 0 ? '' : 'none';
    });

    elSearch.addEventListener('keydown', (event) => {
        if (event.key !== 'Enter') return;
        event.preventDefault();

        const visible = [...elGrid.querySelectorAll('[data-add]')].filter((el) => el.style.display !== 'none');
        if (visible.length >= 1) {
            const card = visible[0];
            tambah(card.dataset.kode, card.dataset.nama, parseFloat(card.dataset.harga), parseInt(card.dataset.stok, 10), card.dataset.satuan);
        }
    });

    document.querySelectorAll('[data-quick-cash]').forEach((btn) => {
        btn.addEventListener('click', () => {
            elNominal.value = btn.dataset.quickCash;
            hitung();
        });
    });

    document.querySelectorAll('input[name="metode_bayar"]').forEach((radio) => {
        radio.addEventListener('change', () => {
            if (radio.value === 'tunai' && parseFloat(elNominal.value || 0) === parseFloat(elTotalHidden.value || 0)) {
                elNominal.value = '';
            }

            hitung();
        });
    });

    elNominal.addEventListener('input', hitung);

    elForm.addEventListener('submit', (event) => {
        const { total } = hitung();

        if (cart.length === 0) {
            event.preventDefault();
            alert('Keranjang masih kosong.');
            return;
        }

        if (parseFloat(elNominal.value || 0) < total) {
            event.preventDefault();
            alert('Uang diterima kurang dari total pembayaran. Pembayaran tunai yang kurang harus ditolak.');
            elNominal.focus();
            return;
        }

        if (!document.querySelector('input[name="kunci_idempoten"]').value) {
            document.querySelector('input[name="kunci_idempoten"]').value = (crypto.randomUUID ? crypto.randomUUID() : Date.now() + '-' + Math.random());
        }

        elForm.querySelectorAll('.cart-hidden').forEach((el) => el.remove());
        cart.forEach((item, index) => {
            const kode = document.createElement('input');
            kode.type = 'hidden';
            kode.name = `items[${index}][kode]`;
            kode.value = item.kode;
            kode.className = 'cart-hidden';

            const jumlah = document.createElement('input');
            jumlah.type = 'hidden';
            jumlah.name = `items[${index}][jumlah]`;
            jumlah.value = item.jumlah;
            jumlah.className = 'cart-hidden';

            elForm.appendChild(kode);
            elForm.appendChild(jumlah);
        });

        elBayar.disabled = true;
        elBayar.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Memproses...';
    });

    // Kunci idempoten dibuat sekali per halaman agar klik ganda tidak menciptakan transaksi ganda.
    document.querySelector('input[name="kunci_idempoten"]').value = (crypto.randomUUID ? crypto.randomUUID() : Date.now() + '-' + Math.random());

    render();
})();
