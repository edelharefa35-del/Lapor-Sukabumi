<<<<<<< HEAD
// app.js
let currentUser = null;
let sukabumiMaster = null;
let modalCallback = null;

document.addEventListener('DOMContentLoaded', async () => {
    await loadMasterData();
    await checkSession();
    await loadPublicStats();
});

async function apiFetch(url, options = {}) {
    try {
        const res = await fetch(url, {
            credentials: 'same-origin',
            ...options
        });
        const text = await res.text();
        try {
            return JSON.parse(text);
        } catch (err) {
            throw new Error('Layanan belum tersedia atau konfigurasi server belum sesuai.');
        }
    } catch (err) {
        throw new Error(err.message || 'Layanan belum tersedia atau konfigurasi server belum sesuai.');
    }
}

async function loadMasterData() {
    try {
        const res = await fetch('data/sukabumiData.json');
        if (!res.ok) return;
        sukabumiMaster = await res.json();

        const selKat = document.getElementById('selectKategori');
        const selIns = document.getElementById('selectInstansi');
        const selKec = document.getElementById('selectKecamatan');

        if (selKat && Array.isArray(sukabumiMaster.kategori)) {
            sukabumiMaster.kategori.forEach(k => {
                selKat.innerHTML += `<option value="${k}">${k}</option>`;
            });
        }
        if (selIns && Array.isArray(sukabumiMaster.instansi)) {
            sukabumiMaster.instansi.slice(1).forEach(ins => {
                selIns.innerHTML += `<option value="${ins}">${ins}</option>`;
            });
        }
        if (selKec && sukabumiMaster.wilayah) {
            Object.keys(sukabumiMaster.wilayah).forEach(kec => {
                selKec.innerHTML += `<option value="${kec}">${kec}</option>`;
            });
        }
    } catch (err) {
        console.error('Gagal memuat sukabumiData.json:', err);
    }
}

function populateKelurahan() {
    const kec = document.getElementById('selectKecamatan').value;
    const selKel = document.getElementById('selectKelurahan');
    selKel.innerHTML = '';

    if (!kec || !sukabumiMaster || !sukabumiMaster.wilayah[kec]) {
        selKel.disabled = true;
        selKel.innerHTML = '<option value="">Pilih kecamatan dahulu</option>';
        return;
    }

    selKel.disabled = false;
    selKel.innerHTML = '<option value="">Pilih kelurahan</option>';
    sukabumiMaster.wilayah[kec].forEach(kel => {
        selKel.innerHTML += `<option value="${kel}">${kel}</option>`;
    });
}

async function checkSession() {
    try {
        const json = await apiFetch('api/auth.php?action=session');
        if (json.status === 'success' && json.data) {
            currentUser = json.data;
        } else {
            currentUser = null;
        }
    } catch (e) {
        currentUser = null;
        console.error(e.message);
    }
    updateAuthUI();
}

function updateAuthUI() {
    const guestBox = document.getElementById('guestActions');
    const userBox = document.getElementById('userActions');
    const heroSub = document.getElementById('heroSubtitle');

    if (currentUser) {
        guestBox.classList.add('hidden');
        userBox.classList.remove('hidden');

        const initials = (currentUser.nama_lengkap || 'U').split(' ').filter(Boolean).map(n => n[0]).join('').substring(0, 2).toUpperCase();
        const navInit = document.getElementById('navAvatarInitial');
        const accAv = document.getElementById('accAvatar');
        if (navInit) navInit.textContent = initials;
        if (accAv) accAv.textContent = initials;

        document.getElementById('dropUserName').textContent = currentUser.nama_lengkap;
        document.getElementById('dropUserEmail').textContent = currentUser.email;
        document.getElementById('accSideName').textContent = currentUser.nama_lengkap;
        document.getElementById('accSideEmail').textContent = currentUser.email;

        document.getElementById('profNama').value = currentUser.nama_lengkap;
        document.getElementById('profTelepon').value = currentUser.nomor_telepon || '';
        document.getElementById('profEmail').value = currentUser.email;
        document.getElementById('profAlamat').value = currentUser.alamat || '';

        if (heroSub) {
            heroSub.textContent = 'Ceritakan kendala yang Anda alami. Laporan yang jelas membantu kami menindaklanjutinya dengan tepat.';
        }

        const admLink = document.getElementById('adminMenuLink');
        if (admLink) {
            admLink.classList.toggle('hidden', currentUser.role !== 'admin');
        }
    } else {
        guestBox.classList.remove('hidden');
        userBox.classList.add('hidden');
    }
}

function navigateTo(view, anchorId = null) {
    const views = ['view-landing', 'view-login', 'view-register', 'view-form', 'view-account', 'view-admin'];
    views.forEach(v => document.getElementById(v)?.classList.add('hidden'));
    document.getElementById('userDropdown')?.classList.add('hidden');

    const mainFooter = document.getElementById('mainFooter');
    if (mainFooter) {
        mainFooter.classList.toggle('hidden', view === 'login' || view === 'register');
    }

    if (view === 'landing') {
        document.getElementById('view-landing')?.classList.remove('hidden');
        if (anchorId) {
            setTimeout(() => document.getElementById(anchorId)?.scrollIntoView({ behavior: 'smooth' }), 50);
        }
    } else if (view === 'login') {
        document.getElementById('view-login')?.classList.remove('hidden');
    } else if (view === 'register') {
        document.getElementById('view-register')?.classList.remove('hidden');
    } else if (view === 'form') {
        if (!currentUser) return navigateTo('login');
        document.getElementById('view-form')?.classList.remove('hidden');
        window.scrollTo(0, 0);
    } else if (view === 'profile') {
        if (!currentUser) return navigateTo('login');
        document.getElementById('view-account')?.classList.remove('hidden');
        switchAccountTab('profile');
    } else if (view === 'my-reports') {
        if (!currentUser) return navigateTo('login');
        document.getElementById('view-account')?.classList.remove('hidden');
        switchAccountTab('reports');
    } else if (view === 'admin') {
        if (!currentUser || currentUser.role !== 'admin') return navigateTo('landing');
        document.getElementById('view-admin')?.classList.remove('hidden');
        loadAdminReports();
    }
}

function openFormOrAuth() {
    if (currentUser) {
        navigateTo('form');
    } else {
        navigateTo('login');
    }
}

function toggleUserDropdown() {
    document.getElementById('userDropdown')?.classList.toggle('hidden');
}

function togglePass(inputId, btn) {
    const inp = document.getElementById(inputId);
    if (!inp) return;
    if (inp.type === 'password') {
        inp.type = 'text';
        btn.textContent = 'Sembunyikan';
    } else {
        inp.type = 'password';
        btn.textContent = 'Lihat';
    }
}

async function handleLogin(e) {
    e.preventDefault();
    const payload = {
        email: document.getElementById('loginEmail').value,
        password: document.getElementById('loginPassword').value
    };

    try {
        const json = await apiFetch('api/auth.php?action=login', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(payload)
        });

        if (json.status === 'success') {
            currentUser = json.data;
            updateAuthUI();
            showModal('Login Berhasil!', json.message, () => {
                if (currentUser.role === 'admin') navigateTo('admin');
                else navigateTo('landing');
            });
        } else {
            alert(json.message);
        }
    } catch (err) {
        alert(err.message);
    }
}

async function handleRegister(e) {
    e.preventDefault();
    const payload = {
        nama_lengkap: document.getElementById('regNama').value,
        nomor_telepon: document.getElementById('regTelepon').value,
        email: document.getElementById('regEmail').value,
        password: document.getElementById('regPassword').value,
        konfirmasi_password: document.getElementById('regKonfirmasi').value
    };

    try {
        const json = await apiFetch('api/auth.php?action=register', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(payload)
        });

        if (json.status === 'success') {
            document.getElementById('registerForm').reset();
            showModal('Registrasi Berhasil!', json.message, () => navigateTo('login'));
        } else {
            alert(json.message);
        }
    } catch (err) {
        alert(err.message);
    }
}

async function logoutUser() {
    try {
        await apiFetch('api/auth.php?action=logout');
    } catch (e) {}
    currentUser = null;
    updateAuthUI();
    navigateTo('landing');
}

function highlightRadio(radio) {
    document.querySelectorAll('.radio-card').forEach(c => c.classList.remove('active'));
    radio.closest('.radio-card')?.classList.add('active');
}

function updateCharCount(textarea) {
    const counter = document.getElementById('charCounter');
    if (counter) counter.textContent = `${textarea.value.length}/3.000`;
}

function previewSelectedFiles(input) {
    const list = document.getElementById('filePreviewList');
    if (!list) return;
    list.innerHTML = '';
    Array.from(input.files).slice(0, 5).forEach(f => {
        list.innerHTML += `<div class="file-item">📎 ${f.name} (${(f.size / 1024 / 1024).toFixed(2)} MB)</div>`;
    });
}

async function submitComplaint(mode) {
    if (mode === 'submit' && !document.getElementById('agreeTerms')?.checked) {
        alert('Silakan centang pernyataan persetujuan sebelum mengirim pengaduan.');
        return;
    }

    const form = document.getElementById('complaintForm');
    const formData = new FormData(form);
    formData.append('mode', mode);

    try {
        const json = await apiFetch('api/complaints.php?action=submit', {
            method: 'POST',
            body: formData
        });

        if (json.status === 'success') {
            form.reset();
            const preview = document.getElementById('filePreviewList');
            if (preview) preview.innerHTML = '';
            await loadPublicStats();
            showModal(mode === 'draft' ? 'Draf Tersimpan!' : 'Pengaduan Terkirim!', json.message, () => {
                navigateTo('my-reports');
            });
        } else {
            alert(json.message);
        }
    } catch (err) {
        alert(err.message);
    }
}

function switchAccountTab(tab) {
    document.getElementById('tab-profile')?.classList.add('hidden');
    document.getElementById('tab-reports')?.classList.add('hidden');
    document.getElementById('tabBtnProfile')?.classList.remove('active');
    document.getElementById('tabBtnReports')?.classList.remove('active');

    if (tab === 'profile') {
        document.getElementById('tab-profile')?.classList.remove('hidden');
        document.getElementById('tabBtnProfile')?.classList.add('active');
        document.getElementById('accBreadcrumb').textContent = 'Profil Saya';
    } else {
        document.getElementById('tab-reports')?.classList.remove('hidden');
        document.getElementById('tabBtnReports')?.classList.add('active');
        document.getElementById('accBreadcrumb').textContent = 'Akun / Laporan Saya';
        loadMyReports();
    }
}

async function saveProfile(e) {
    e.preventDefault();
    const payload = {
        nama_lengkap: document.getElementById('profNama').value,
        nomor_telepon: document.getElementById('profTelepon').value,
        alamat: document.getElementById('profAlamat').value
    };

    try {
        const json = await apiFetch('api/auth.php?action=update_profile', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(payload)
        });
        if (json.status === 'success') {
            currentUser = json.data;
            updateAuthUI();
            showModal('Profil Diperbarui', json.message);
        } else {
            alert(json.message);
        }
    } catch (err) {
        alert(err.message);
    }
}

async function loadMyReports() {
    try {
        const json = await apiFetch('api/complaints.php?action=my_reports');
        if (json.status !== 'success') return;

        const list = json.data || [];
        document.getElementById('myTotal').textContent = list.length;
        document.getElementById('myDiproses').textContent = list.filter(x => x.status === 'Diproses').length;
        document.getElementById('mySelesai').textContent = list.filter(x => x.status === 'Selesai').length;
        document.getElementById('myVerifikasi').textContent = list.filter(x => x.status === 'Verifikasi').length;
        document.getElementById('myDraf').textContent = list.filter(x => x.status === 'Draf').length;
        document.getElementById('reportCountLabel').textContent = `Menampilkan ${list.length} laporan`;

        const tbody = document.getElementById('myReportsTbody');
        tbody.innerHTML = list.map(r => `
            <tr>
                <td>
                    <strong>${r.judul_laporan}</strong><br>
                    <span class="code-pill">${r.kode_laporan}</span>
                    ${r.catatan_admin ? `<div style="margin-top:6px;font-size:0.8rem;color:#1B4B8A;">💬 Tanggapan: ${r.catatan_admin}</div>` : ''}
                </td>
                <td>${r.kategori}</td>
                <td>${new Date(r.created_at).toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' })}</td>
                <td><span class="badge-status status-${r.status}">• ${r.status}</span></td>
            </tr>
        `).join('');
    } catch (err) {
        console.error(err.message);
    }
}

async function trackComplaint() {
    const kode = document.getElementById('quickTrackInput').value.trim();
    const box = document.getElementById('trackResultCard');
    if (!kode || !box) return;

    try {
        const json = await apiFetch(`api/complaints.php?action=track&kode=${encodeURIComponent(kode)}`);
        box.classList.remove('hidden');

        if (json.status === 'success') {
            const d = json.data;
            box.innerHTML = `
                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:6px;">
                    <strong>${d.kode_laporan} — ${d.judul_laporan}</strong>
                    <span class="badge-status status-${d.status}">• ${d.status}</span>
                </div>
                <p style="font-size:0.86rem;color:#475569;margin-bottom:4px;">Pelapor: <b>${d.nama_lengkap}</b> • Lokasi: Kec. ${d.kecamatan}, Kel. ${d.kelurahan}</p>
                <p style="font-size:0.88rem;">${d.isi_laporan}</p>
            `;
        } else {
            box.innerHTML = `<span class="text-danger">⚠️ ${json.message}</span>`;
        }
    } catch (err) {
        box.classList.remove('hidden');
        box.innerHTML = `<span class="text-danger">⚠️ ${err.message}</span>`;
    }
}

async function loadPublicStats() {
    try {
        const json = await apiFetch('api/stats.php');
        if (json.status === 'success' && json.data) {
            document.getElementById('statTotalTop').textContent = json.data.total;
            document.getElementById('statSelesai').textContent = json.data.selesai;
            document.getElementById('statDiproses').textContent = json.data.diproses;
            document.getElementById('statVerifikasi').textContent = json.data.verifikasi;
            document.getElementById('statPersen').textContent = json.data.persen_selesai + '%';
        }
    } catch (e) {
        console.error(e.message);
    }
}

async function loadAdminReports() {
    try {
        const json = await apiFetch('api/admin.php?action=list');
        if (json.status !== 'success') return;

        const tbody = document.getElementById('adminReportsTbody');
        tbody.innerHTML = (json.data || []).map(r => `
            <tr>
                <td>
                    <strong>${r.judul_laporan}</strong><br>
                    <span class="code-pill">${r.kode_laporan}</span>
                    <p style="font-size:0.82rem;color:#475569;margin-top:6px;">${r.isi_laporan}</p>
                </td>
                <td>
                    <strong>${r.nama_lengkap}</strong><br>
                    <small>${r.kecamatan}, ${r.kelurahan}</small>
                </td>
                <td>${r.kategori}<br><small>${r.instansi_tujuan}</small></td>
                <td><span class="badge-status status-${r.status}">• ${r.status}</span></td>
                <td>
                    <select id="admStatus_${r.id}" style="padding:6px;border-radius:6px;border:1px solid #CBD5E1;">
                        <option value="Verifikasi" ${r.status==='Verifikasi'?'selected':''}>Verifikasi</option>
                        <option value="Diproses" ${r.status==='Diproses'?'selected':''}>Diproses</option>
                        <option value="Selesai" ${r.status==='Selesai'?'selected':''}>Selesai</option>
                        <option value="Ditolak" ${r.status==='Ditolak'?'selected':''}>Ditolak</option>
                    </select>
                    <input type="text" id="admNote_${r.id}" placeholder="Catatan tindak lanjut..." value="${r.catatan_admin || ''}" style="display:block;margin:6px 0;padding:6px;border:1px solid #CBD5E1;border-radius:6px;width:180px;">
                    <button class="btn btn-primary btn-sm" onclick="updateAdminStatus(${r.id})">Simpan</button>
                </td>
            </tr>
        `).join('');
    } catch (err) {
        alert(err.message);
    }
}

async function updateAdminStatus(id) {
    const status = document.getElementById(`admStatus_${id}`).value;
    const catatan = document.getElementById(`admNote_${id}`).value;

    try {
        const json = await apiFetch('api/admin.php?action=update_status', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ id, status, catatan_admin: catatan })
        });
        if (json.status === 'success') {
            alert(json.message);
            loadAdminReports();
            loadPublicStats();
        } else {
            alert(json.message);
        }
    } catch (err) {
        alert(err.message);
    }
}

function showModal(title, message, callback = null) {
    document.getElementById('modalTitle').textContent = title;
    document.getElementById('modalMessage').textContent = message;
    modalCallback = callback;
    document.getElementById('statusModal').classList.remove('hidden');
}

function closeModal() {
    document.getElementById('statusModal').classList.add('hidden');
    if (modalCallback) {
        modalCallback();
        modalCallback = null;
    }
}
```[cite: 86]

---

### 3. Cara Push Perubahan ke GitHub

1. Simpan kode SQL di atas ke `lpm_sukabumi.sql` dan kode JS ke `app.js` di folder lokal proyek kamu[cite: 85, 86].
2. Jika memakai **VS Code**: buka tab **Source Control** (`Ctrl + Shift + G`), ketik pesan commit (misalnya `Update SQL schema and app.js error handling`), lalu klik **Commit & Push** (atau **Sync Changes**).
3. Jika memakai **Git di terminal**:
   ```bash
   git add lpm_sukabumi.sql app.js
   git commit -m "Update SQL schema and app.js error handling"
   git push
=======
// app.js
let currentUser = null;
let sukabumiMaster = null;
let modalCallback = null;

document.addEventListener('DOMContentLoaded', async () => {
    await loadMasterData();
    await checkSession();
    await loadPublicStats();
});

async function apiFetch(url, options = {}) {
    const res = await fetch(url, {
        credentials: 'same-origin',
        ...options
    });
    const text = await res.text();
    try {
        return JSON.parse(text);
    } catch (err) {
        const cleanSnippet = text.replace(/<[^>]*>/g, ' ').replace(/\s+/g, ' ').trim().slice(0, 160);
        throw new Error(
            cleanSnippet
                ? `Respons server tidak valid (HTTP ${res.status}): ${cleanSnippet}`
                : `Respons server tidak valid (HTTP ${res.status}). Periksa konfigurasi database atau path file API.`
        );
    }
}

async function loadMasterData() {
    try {
        const res = await fetch('data/sukabumiData.json');
        sukabumiMaster = await res.json();

        const selKat = document.getElementById('selectKategori');
        const selIns = document.getElementById('selectInstansi');
        const selKec = document.getElementById('selectKecamatan');

        if (selKat && Array.isArray(sukabumiMaster.kategori)) {
            sukabumiMaster.kategori.forEach(k => {
                selKat.innerHTML += `<option value="${k}">${k}</option>`;
            });
        }
        if (selIns && Array.isArray(sukabumiMaster.instansi)) {
            sukabumiMaster.instansi.slice(1).forEach(ins => {
                selIns.innerHTML += `<option value="${ins}">${ins}</option>`;
            });
        }
        if (selKec && sukabumiMaster.wilayah) {
            Object.keys(sukabumiMaster.wilayah).forEach(kec => {
                selKec.innerHTML += `<option value="${kec}">${kec}</option>`;
            });
        }
    } catch (err) {
        console.error('Gagal memuat sukabumiData.json:', err);
    }
}

function populateKelurahan() {
    const kec = document.getElementById('selectKecamatan').value;
    const selKel = document.getElementById('selectKelurahan');
    selKel.innerHTML = '';

    if (!kec || !sukabumiMaster || !sukabumiMaster.wilayah[kec]) {
        selKel.disabled = true;
        selKel.innerHTML = '<option value="">Pilih kecamatan dahulu</option>';
        return;
    }

    selKel.disabled = false;
    selKel.innerHTML = '<option value="">Pilih kelurahan</option>';
    sukabumiMaster.wilayah[kec].forEach(kel => {
        selKel.innerHTML += `<option value="${kel}">${kel}</option>`;
    });
}

async function checkSession() {
    try {
        const json = await apiFetch('api/auth.php?action=session');
        if (json.status === 'success' && json.data) {
            currentUser = json.data;
        } else {
            currentUser = null;
        }
    } catch (e) {
        currentUser = null;
        console.error(e.message);
    }
    updateAuthUI();
}

function updateAuthUI() {
    const guestBox = document.getElementById('guestActions');
    const userBox = document.getElementById('userActions');
    const heroSub = document.getElementById('heroSubtitle');

    if (currentUser) {
        guestBox.classList.add('hidden');
        userBox.classList.remove('hidden');

        const initials = (currentUser.nama_lengkap || 'U').split(' ').filter(Boolean).map(n => n[0]).join('').substring(0, 2).toUpperCase();
        const navInit = document.getElementById('navAvatarInitial');
        const accAv = document.getElementById('accAvatar');
        if (navInit) navInit.textContent = initials;
        if (accAv) accAv.textContent = initials;

        document.getElementById('dropUserName').textContent = currentUser.nama_lengkap;
        document.getElementById('dropUserEmail').textContent = currentUser.email;
        document.getElementById('accSideName').textContent = currentUser.nama_lengkap;
        document.getElementById('accSideEmail').textContent = currentUser.email;

        document.getElementById('profNama').value = currentUser.nama_lengkap;
        document.getElementById('profTelepon').value = currentUser.nomor_telepon || '';
        document.getElementById('profEmail').value = currentUser.email;
        document.getElementById('profAlamat').value = currentUser.alamat || '';

        if (heroSub) {
            heroSub.textContent = 'Ceritakan kendala yang Anda alami. Laporan yang jelas membantu kami menindaklanjutinya dengan tepat.';
        }

        const admLink = document.getElementById('adminMenuLink');
        if (admLink) {
            admLink.classList.toggle('hidden', currentUser.role !== 'admin');
        }
    } else {
        guestBox.classList.remove('hidden');
        userBox.classList.add('hidden');
    }
}

function navigateTo(view, anchorId = null) {
    const views = ['view-landing', 'view-login', 'view-register', 'view-form', 'view-account', 'view-admin'];
    views.forEach(v => document.getElementById(v)?.classList.add('hidden'));
    document.getElementById('userDropdown')?.classList.add('hidden');

    const mainFooter = document.getElementById('mainFooter');
    if (mainFooter) {
        mainFooter.classList.toggle('hidden', view === 'login' || view === 'register');
    }

    if (view === 'landing') {
        document.getElementById('view-landing')?.classList.remove('hidden');
        if (anchorId) {
            setTimeout(() => document.getElementById(anchorId)?.scrollIntoView({ behavior: 'smooth' }), 50);
        }
    } else if (view === 'login') {
        document.getElementById('view-login')?.classList.remove('hidden');
    } else if (view === 'register') {
        document.getElementById('view-register')?.classList.remove('hidden');
    } else if (view === 'form') {
        if (!currentUser) return navigateTo('login');
        document.getElementById('view-form')?.classList.remove('hidden');
        window.scrollTo(0, 0);
    } else if (view === 'profile') {
        if (!currentUser) return navigateTo('login');
        document.getElementById('view-account')?.classList.remove('hidden');
        switchAccountTab('profile');
    } else if (view === 'my-reports') {
        if (!currentUser) return navigateTo('login');
        document.getElementById('view-account')?.classList.remove('hidden');
        switchAccountTab('reports');
    } else if (view === 'admin') {
        if (!currentUser || currentUser.role !== 'admin') return navigateTo('landing');
        document.getElementById('view-admin')?.classList.remove('hidden');
        loadAdminReports();
    }
}

function openFormOrAuth() {
    if (currentUser) {
        navigateTo('form');
    } else {
        navigateTo('login');
    }
}

function toggleUserDropdown() {
    document.getElementById('userDropdown')?.classList.toggle('hidden');
}

function togglePass(inputId, btn) {
    const inp = document.getElementById(inputId);
    if (!inp) return;
    if (inp.type === 'password') {
        inp.type = 'text';
        btn.textContent = 'Sembunyikan';
    } else {
        inp.type = 'password';
        btn.textContent = 'Lihat';
    }
}

async function handleLogin(e) {
    e.preventDefault();
    const payload = {
        email: document.getElementById('loginEmail').value,
        password: document.getElementById('loginPassword').value
    };

    try {
        const json = await apiFetch('api/auth.php?action=login', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(payload)
        });

        if (json.status === 'success') {
            currentUser = json.data;
            updateAuthUI();
            showModal('Login Berhasil!', json.message, () => {
                if (currentUser.role === 'admin') navigateTo('admin');
                else navigateTo('landing');
            });
        } else {
            alert(json.message);
        }
    } catch (err) {
        alert(err.message);
    }
}

async function handleRegister(e) {
    e.preventDefault();
    const payload = {
        nama_lengkap: document.getElementById('regNama').value,
        nomor_telepon: document.getElementById('regTelepon').value,
        email: document.getElementById('regEmail').value,
        password: document.getElementById('regPassword').value,
        konfirmasi_password: document.getElementById('regKonfirmasi').value
    };

    try {
        const json = await apiFetch('api/auth.php?action=register', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(payload)
        });

        if (json.status === 'success') {
            document.getElementById('registerForm').reset();
            showModal('Registrasi Berhasil!', json.message, () => navigateTo('login'));
        } else {
            alert(json.message);
        }
    } catch (err) {
        alert(err.message);
    }
}

async function logoutUser() {
    try {
        await apiFetch('api/auth.php?action=logout');
    } catch (e) {}
    currentUser = null;
    updateAuthUI();
    navigateTo('landing');
}

function highlightRadio(radio) {
    document.querySelectorAll('.radio-card').forEach(c => c.classList.remove('active'));
    radio.closest('.radio-card')?.classList.add('active');
}

function updateCharCount(textarea) {
    const counter = document.getElementById('charCounter');
    if (counter) counter.textContent = `${textarea.value.length}/3.000`;
}

function previewSelectedFiles(input) {
    const list = document.getElementById('filePreviewList');
    if (!list) return;
    list.innerHTML = '';
    Array.from(input.files).slice(0, 5).forEach(f => {
        list.innerHTML += `<div class="file-item">📎 ${f.name} (${(f.size / 1024 / 1024).toFixed(2)} MB)</div>`;
    });
}

async function submitComplaint(mode) {
    if (mode === 'submit' && !document.getElementById('agreeTerms')?.checked) {
        alert('Silakan centang pernyataan persetujuan sebelum mengirim pengaduan.');
        return;
    }

    const form = document.getElementById('complaintForm');
    const formData = new FormData(form);
    formData.append('mode', mode);

    try {
        const json = await apiFetch('api/complaints.php?action=submit', {
            method: 'POST',
            body: formData
        });

        if (json.status === 'success') {
            form.reset();
            const preview = document.getElementById('filePreviewList');
            if (preview) preview.innerHTML = '';
            await loadPublicStats();
            showModal(mode === 'draft' ? 'Draf Tersimpan!' : 'Pengaduan Terkirim!', json.message, () => {
                navigateTo('my-reports');
            });
        } else {
            alert(json.message);
        }
    } catch (err) {
        alert(err.message);
    }
}

function switchAccountTab(tab) {
    document.getElementById('tab-profile')?.classList.add('hidden');
    document.getElementById('tab-reports')?.classList.add('hidden');
    document.getElementById('tabBtnProfile')?.classList.remove('active');
    document.getElementById('tabBtnReports')?.classList.remove('active');

    if (tab === 'profile') {
        document.getElementById('tab-profile')?.classList.remove('hidden');
        document.getElementById('tabBtnProfile')?.classList.add('active');
        document.getElementById('accBreadcrumb').textContent = 'Profil Saya';
    } else {
        document.getElementById('tab-reports')?.classList.remove('hidden');
        document.getElementById('tabBtnReports')?.classList.add('active');
        document.getElementById('accBreadcrumb').textContent = 'Akun / Laporan Saya';
        loadMyReports();
    }
}

async function saveProfile(e) {
    e.preventDefault();
    const payload = {
        nama_lengkap: document.getElementById('profNama').value,
        nomor_telepon: document.getElementById('profTelepon').value,
        alamat: document.getElementById('profAlamat').value
    };

    try {
        const json = await apiFetch('api/auth.php?action=update_profile', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(payload)
        });
        if (json.status === 'success') {
            currentUser = json.data;
            updateAuthUI();
            showModal('Profil Diperbarui', json.message);
        } else {
            alert(json.message);
        }
    } catch (err) {
        alert(err.message);
    }
}

async function loadMyReports() {
    try {
        const json = await apiFetch('api/complaints.php?action=my_reports');
        if (json.status !== 'success') return;

        const list = json.data || [];
        document.getElementById('myTotal').textContent = list.length;
        document.getElementById('myDiproses').textContent = list.filter(x => x.status === 'Diproses').length;
        document.getElementById('mySelesai').textContent = list.filter(x => x.status === 'Selesai').length;
        document.getElementById('myVerifikasi').textContent = list.filter(x => x.status === 'Verifikasi').length;
        document.getElementById('myDraf').textContent = list.filter(x => x.status === 'Draf').length;
        document.getElementById('reportCountLabel').textContent = `Menampilkan ${list.length} laporan`;

        const tbody = document.getElementById('myReportsTbody');
        tbody.innerHTML = list.map(r => `
            <tr>
                <td>
                    <strong>${r.judul_laporan}</strong><br>
                    <span class="code-pill">${r.kode_laporan}</span>
                    ${r.catatan_admin ? `<div style="margin-top:6px;font-size:0.8rem;color:#1B4B8A;">💬 Tanggapan: ${r.catatan_admin}</div>` : ''}
                </td>
                <td>${r.kategori}</td>
                <td>${new Date(r.created_at).toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' })}</td>
                <td><span class="badge-status status-${r.status}">• ${r.status}</span></td>
            </tr>
        `).join('');
    } catch (err) {
        console.error(err.message);
    }
}

async function trackComplaint() {
    const kode = document.getElementById('quickTrackInput').value.trim();
    const box = document.getElementById('trackResultCard');
    if (!kode || !box) return;

    try {
        const json = await apiFetch(`api/complaints.php?action=track&kode=${encodeURIComponent(kode)}`);
        box.classList.remove('hidden');

        if (json.status === 'success') {
            const d = json.data;
            box.innerHTML = `
                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:6px;">
                    <strong>${d.kode_laporan} — ${d.judul_laporan}</strong>
                    <span class="badge-status status-${d.status}">• ${d.status}</span>
                </div>
                <p style="font-size:0.86rem;color:#475569;margin-bottom:4px;">Pelapor: <b>${d.nama_lengkap}</b> • Lokasi: Kec. ${d.kecamatan}, Kel. ${d.kelurahan}</p>
                <p style="font-size:0.88rem;">${d.isi_laporan}</p>
            `;
        } else {
            box.innerHTML = `<span class="text-danger">⚠️ ${json.message}</span>`;
        }
    } catch (err) {
        box.classList.remove('hidden');
        box.innerHTML = `<span class="text-danger">⚠️ ${err.message}</span>`;
    }
}

async function loadPublicStats() {
    try {
        const json = await apiFetch('api/stats.php');
        if (json.status === 'success' && json.data) {
            document.getElementById('statTotalTop').textContent = json.data.total;
            document.getElementById('statSelesai').textContent = json.data.selesai;
            document.getElementById('statDiproses').textContent = json.data.diproses;
            document.getElementById('statVerifikasi').textContent = json.data.verifikasi;
            document.getElementById('statPersen').textContent = json.data.persen_selesai + '%';
        }
    } catch (e) {
        console.error(e.message);
    }
}

async function loadAdminReports() {
    try {
        const json = await apiFetch('api/admin.php?action=list');
        if (json.status !== 'success') return;

        const tbody = document.getElementById('adminReportsTbody');
        tbody.innerHTML = (json.data || []).map(r => `
            <tr>
                <td>
                    <strong>${r.judul_laporan}</strong><br>
                    <span class="code-pill">${r.kode_laporan}</span>
                    <p style="font-size:0.82rem;color:#475569;margin-top:6px;">${r.isi_laporan}</p>
                </td>
                <td>
                    <strong>${r.nama_lengkap}</strong><br>
                    <small>${r.kecamatan}, ${r.kelurahan}</small>
                </td>
                <td>${r.kategori}<br><small>${r.instansi_tujuan}</small></td>
                <td><span class="badge-status status-${r.status}">• ${r.status}</span></td>
                <td>
                    <select id="admStatus_${r.id}" style="padding:6px;border-radius:6px;border:1px solid #CBD5E1;">
                        <option value="Verifikasi" ${r.status==='Verifikasi'?'selected':''}>Verifikasi</option>
                        <option value="Diproses" ${r.status==='Diproses'?'selected':''}>Diproses</option>
                        <option value="Selesai" ${r.status==='Selesai'?'selected':''}>Selesai</option>
                        <option value="Ditolak" ${r.status==='Ditolak'?'selected':''}>Ditolak</option>
                    </select>
                    <input type="text" id="admNote_${r.id}" placeholder="Catatan tindak lanjut..." value="${r.catatan_admin || ''}" style="display:block;margin:6px 0;padding:6px;border:1px solid #CBD5E1;border-radius:6px;width:180px;">
                    <button class="btn btn-primary btn-sm" onclick="updateAdminStatus(${r.id})">Simpan</button>
                </td>
            </tr>
        `).join('');
    } catch (err) {
        alert(err.message);
    }
}

async function updateAdminStatus(id) {
    const status = document.getElementById(`admStatus_${id}`).value;
    const catatan = document.getElementById(`admNote_${id}`).value;

    try {
        const json = await apiFetch('api/admin.php?action=update_status', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ id, status, catatan_admin: catatan })
        });
        if (json.status === 'success') {
            alert(json.message);
            loadAdminReports();
            loadPublicStats();
        } else {
            alert(json.message);
        }
    } catch (err) {
        alert(err.message);
    }
}

function showModal(title, message, callback = null) {
    document.getElementById('modalTitle').textContent = title;
    document.getElementById('modalMessage').textContent = message;
    modalCallback = callback;
    document.getElementById('statusModal').classList.remove('hidden');
}

function closeModal() {
    document.getElementById('statusModal').classList.add('hidden');
    if (modalCallback) {
        modalCallback();
        modalCallback = null;
    }
}
>>>>>>> 5f2c646f262362f1564497a026174028fbae260c
