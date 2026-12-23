document.addEventListener('DOMContentLoaded', () => {
    const navToggle = document.getElementById('navToggle');
    const navLinks = document.getElementById('navLinks');
    if (navToggle && navLinks) {
        navToggle.addEventListener('click', () => navLinks.classList.toggle('open'));
    }
});

async function bukaDetailTrayek(jenis, id) {
    const baseUrl = window.APP_CONFIG?.baseUrl || '';
    const modal = document.getElementById('detailModal');
    const title = document.getElementById('modalTitle');
    const body = document.getElementById('modalBody');
    modal.classList.add('show');
    body.innerHTML = 'Memuat data...';
    try {
        const res = await fetch(`${baseUrl}/api/detail-trayek.php?jenis=${jenis}&id=${id}`);
        const json = await res.json();
        if (json.status !== 'success') { body.innerHTML = json.message; return; }
        const d = json.data;
        title.textContent = `${d.kode_trayek || d.kode_koridor} — ${d.nama_trayek || d.nama_koridor}`;
        const stopsHtml = (d.urutan_halte || []).map(h => `<li><strong>${h.nama_halte}</strong> (${h.wilayah})</li>`).join('');
        const fotoHtml = d.foto
            ? `<div style="margin-top:12px;"><img src="${baseUrl}/${d.foto.file_path}" style="width:100%;height:180px;object-fit:cover;border-radius:10px;cursor:zoom-in;" title="Klik untuk memperbesar" onclick="bukaLightbox(this.src, `${d.foto.nama_objek} — ${d.foto.sumber_foto}`)"><small style="color:#64748B;">${d.foto.nama_objek} — ${d.foto.sumber_foto}</small></div>`
            : '';
        body.innerHTML = `
            <p><strong>Wilayah:</strong> ${d.lintas_wilayah}</p>
            <p><strong>Tarif:</strong> ${d.tarif_keterangan}</p>
            <p><strong>Operasional:</strong> ${d.jam_operasional || d.jadwal_operasional}</p>
            <p style="margin-top:8px;"><strong>Urutan Pemberhentian:</strong></p>
            <ol style="padding-left:20px;margin-top:4px;">${stopsHtml}</ol>
            ${fotoHtml}
        `;
    } catch (e) {
        body.innerHTML = 'Gagal memuat detail trayek.';
    }
}

function tutupModal() {
    const m = document.getElementById('detailModal');
    if (m) m.classList.remove('show');
}

function bukaLightbox(src, caption = '') {
    const lb = document.getElementById('imageLightbox');
    const img = document.getElementById('lightboxImg');
    const cap = document.getElementById('lightboxCaption');
    if (!lb || !img) return;
    img.src = src;
    img.alt = caption || 'Pratinjau Gambar';
    if (cap) cap.textContent = caption || '';
    lb.classList.add('show');
    document.body.style.overflow = 'hidden';
}

function tutupLightbox() {
    const lb = document.getElementById('imageLightbox');
    if (!lb) return;
    lb.classList.remove('show');
    document.body.style.overflow = '';
}

document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') {
        tutupLightbox();
        tutupModal();
    }
});
