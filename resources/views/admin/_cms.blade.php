{{-- Variabel: $jenis, $tambah, $labelIsi, $rows --}}

@if (session('ok'))
    <div class="note-box note-box-success" role="status">{{ session('ok') }}</div>
@endif

<p class="panel-toolbar">
    <button type="button" class="btn" onclick="toggleForm('form-tambah')">+ {{ $tambah }}</button>
</p>

<form id="form-tambah" class="panel" hidden method="POST"
      action="{{ route(\App\Support\AdminAkses::awalanRouteSesi().'.'.$jenis.'.store') }}" enctype="multipart/form-data">
    @csrf
    <div class="panel-head">
        <h2 class="panel-title">{{ $tambah }}</h2>
    </div>
    <div class="panel-body">
        <div class="row">
            <label for="fi-tambah">Gambar (opsional)</label>
            <div class="drop" id="dz-tambah" onclick="document.getElementById('fi-tambah').click()">
                <span>Seret gambar ke sini atau klik untuk memilih berkas</span>
                <b id="nm-tambah"></b>
            </div>
            <input type="file" name="gambar" id="fi-tambah" accept="image/*" class="sr-only"
                   onchange="previewFile(this,'nm-tambah','prev-tambah')">
            <img id="prev-tambah" src="" alt="" class="drop-preview" hidden>
        </div>
        <div class="row">
            <label for="tambah-judul">Judul <span class="req">*</span></label>
            <input type="text" id="tambah-judul" name="judul" required placeholder="Masukkan judul">
        </div>
        <div class="row">
            <label for="tambah-konten">{{ $labelIsi }}</label>
            <textarea id="tambah-konten" name="konten" rows="4" placeholder="Masukkan isi atau keterangan"></textarea>
        </div>
        <div class="row">
            <label for="tambah-keyword">Keyword</label>
            <input type="text" id="tambah-keyword" name="keyword" placeholder="Pisahkan dengan koma, contoh: kerjasama komdigi, pelatihan digital" maxlength="450">
            <small class="field-hint">Maksimal 10 keyword, masing-masing hingga 40 karakter. Disimpan dalam huruf kecil tanpa duplikat.</small>
        </div>
        <div class="row">
            <label for="tambah-tag">Hashtag / Tag</label>
            {{-- Chip dibangun skrip; tanpa JS input teks ini tetap terkirim
                 sebagai tags[] berisi "Komdigi, Pelatihan". --}}
            <div class="chip-input" data-chip-input>
                <ul class="chip-list" data-chip-list role="list" aria-label="Tag terpilih"></ul>
                <input type="text" class="chip-field" data-chip-field name="tags[]" maxlength="60"
                       aria-describedby="hint-tambah-tag"
                       placeholder="Ketik tag lalu Enter atau koma">
                <ul class="sr-only" data-chip-hidden></ul>
            </div>
            <small class="field-hint" id="hint-tambah-tag">Maksimal 10 tag, masing-masing hingga 30 karakter. Hanya huruf, angka, dan garis bawah.</small>
        </div>
        <div class="form-actions">
            <button class="btn">Simpan dan publikasikan</button>
            <button type="button" class="btn btn2" onclick="toggleForm('form-tambah')">Batal</button>
        </div>
    </div>
</form>

<div class="panel">
    <div class="table-scroll">
        <table class="data-table" id="table-cms">
            <thead>
                <tr>
                    <th>Judul</th>
                    <th>Tanggal</th>
                    <th class="col-aksi">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($rows as $r)
                    <tr id="row-cms-{{ $r['id'] }}">
                        <td>
                            <span class="cell-strong">{{ $r['judul'] }}</span>
                            @if (! empty($r['konten']))
                                <span class="cell-muted cell-block">{{ Str::limit($r['konten'], 80) }}</span>
                            @endif
                        </td>
                        <td class="cell-muted">{{ $r['tanggal'] }}</td>
                        <td>
                            <div class="table-actions">
                                <button type="button" class="btn btn-s"
                                        data-cms-id="{{ $r['id'] }}"
                                        data-cms-judul="{{ $r['judul'] ?? '' }}"
                                        data-cms-konten="{{ $r['konten'] ?? '' }}"
                                        data-cms-keyword="{{ implode(', ', \App\Support\ArtikelTaxonomy::keywordTersimpan($r['keyword'] ?? [])) }}"
                                        data-cms-tag="{{ implode(',', \App\Support\ArtikelTaxonomy::tagTersimpan($r['tags'] ?? [])) }}"
                                        onclick="bukaEditFromData(this)">Edit</button>
                                <form method="POST" action="{{ route(\App\Support\AdminAkses::awalanRouteSesi().'.'.$jenis.'.delete', $r['id']) }}"
                                      onsubmit="return confirm('Hapus item ini?')">
                                    @csrf
                                    <button type="submit" class="btn btn-s btn-hapus">Hapus</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="3" class="cell-empty">Belum ada data. Klik "{{ $tambah }}" untuk menambahkan.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

{{-- Dialog edit --}}
<div id="modal-edit" class="lightbox" onclick="if(event.target===this) tutupEdit()">
    <div class="lightbox-content modal-review">
        <div class="modal-head">
            <h2 class="modal-head-title">Edit Item</h2>
            <button type="button" class="modal-close" onclick="tutupEdit()" aria-label="Tutup dialog">&times;</button>
        </div>
        <form id="form-edit" method="POST" action="" enctype="multipart/form-data" class="modal-body">
            @csrf
            <div class="row">
                <label for="edit-judul">Judul <span class="req">*</span></label>
                <input type="text" id="edit-judul" name="judul" required>
            </div>
            <div class="row">
                <label for="edit-konten">{{ $labelIsi }}</label>
                <textarea id="edit-konten" name="konten" rows="4"></textarea>
            </div>
            <div class="row">
                <label for="edit-keyword">Keyword</label>
                <input type="text" id="edit-keyword" name="keyword" placeholder="Pisahkan dengan koma, contoh: kerjasama komdigi, pelatihan digital" maxlength="450">
            </div>
            <div class="row">
                <label for="edit-tag">Hashtag / Tag</label>
                <div class="chip-input" data-chip-input>
                    <ul class="chip-list" data-chip-list role="list" aria-label="Tag terpilih"></ul>
                    <input type="text" class="chip-field" data-chip-field name="tags[]" maxlength="60"
                           aria-describedby="hint-edit-tag"
                           placeholder="Ketik tag lalu Enter atau koma">
                    <ul class="sr-only" data-chip-hidden></ul>
                </div>
                <small class="field-hint" id="hint-edit-tag">Maksimal 10 tag, masing-masing hingga 30 karakter. Hanya huruf, angka, dan garis bawah.</small>
            </div>
            <div class="row">
                <label for="fi-edit">Ganti gambar (opsional)</label>
                <div class="drop" onclick="document.getElementById('fi-edit').click()">
                    <span>Klik untuk memilih gambar baru</span>
                    <b id="nm-edit"></b>
                </div>
                <input type="file" id="fi-edit" name="gambar" accept="image/*" class="sr-only"
                       onchange="previewFile(this,'nm-edit','prev-edit')">
                <img id="prev-edit" src="" alt="" class="drop-preview" hidden>
            </div>
            <div class="modal-actions">
                <button type="button" class="btn btn2" onclick="tutupEdit()">Batal</button>
                <button type="submit" class="btn">Simpan perubahan</button>
            </div>
        </form>
    </div>
</div>

<script>
var jenis = '{{ $jenis }}';

function toggleForm(id) {
    var el = document.getElementById(id);
    el.hidden = !el.hidden;
}

function previewFile(input, nmId, prevId) {
    var nm = document.getElementById(nmId);
    var prev = document.getElementById(prevId);
    if (input.files && input.files[0]) {
        nm.textContent = input.files[0].name;
        var reader = new FileReader();
        reader.onload = function (e) {
            prev.src = e.target.result;
            prev.hidden = false;
        };
        reader.readAsDataURL(input.files[0]);
    }
}

function bukaEditFromData(btn) {
    var wadah = btn.closest('[data-chip-input]') || document.getElementById('form-edit');
    if (!wadah) wadah = document.getElementById('form-edit');
    document.getElementById('edit-judul').value = btn.dataset.cmsJudul || '';
    document.getElementById('edit-konten').value = btn.dataset.cmsKonten || '';
    document.getElementById('edit-keyword').value = btn.dataset.cmsKeyword || '';
    document.getElementById('nm-edit').textContent = '';
    document.getElementById('prev-edit').hidden = true;
    document.getElementById('fi-edit').value = '';

    // Isi chip dari tag tersimpan (string dipisah koma dari server).
    var inputWadah = wadah.querySelector('[data-chip-input]');
    if (inputWadah) {
        var sesudah = (btn.dataset.cmsTag || '').split(',');
        setChips(inputWadah, sesudah, 'edit');
    }

    // Prefix panel diambil dari peran yang login, bukan ditulis di klien.
    var adminBase = "{{ url(\App\Support\AdminAkses::path(\App\Support\AdminAkses::peranSesi() ?? 'superadmin')) }}";
    document.getElementById('form-edit').action = adminBase + '/' + jenis + '/' + btn.dataset.cmsId + '/edit';

    document.getElementById('modal-edit').classList.add('active');
}

// ---------------------------------------------------------------- chip tag
// Nilai tag dikirim sebagai hidden input tags[]. Tanpa JS, input teks
// (name="tags[]") tetap terkirim dan server memecahnya di koma.
var MAKS_TAG = 10;
var PANJANG_TAG = 30;

function bersihkanTag(nilai) {
    // Spasi & simbol dibuang; hanya huruf, angka, garis bawah.
    return nilai.replace(/[^\p{L}\p{N}_]+/gu, '');
}

function setChips(wadah, daftar, awalan) {
    if (!wadah) return;
    var list = wadah.querySelector('[data-chip-list]');
    var simpan = wadah.querySelector('[data-chip-hidden]');
    var field = wadah.querySelector('[data-chip-field]');
    list.textContent = '';
    simpan.textContent = '';

    var terpakai = {};
    var jumlah = 0;

    daftar.forEach(function (mentah) {
        var tag = bersihkanTag(String(mentah).trim());
        if (tag === '' || tag.length > PANJANG_TAG || jumlah >= MAKS_TAG) return;
        var kunci = tag.toLowerCase();
        if (terpakai[kunci]) return;
        terpakai[kunci] = true;
        jumlah++;
        tambahChip(wadah, tag, awalan);
    });

    if (field) field.value = '';
}

function tambahChip(wadah, tag, awalan) {
    var list = wadah.querySelector('[data-chip-list]');
    var simpan = wadah.querySelector('[data-chip-hidden]');

    var li = document.createElement('li');
    li.className = 'chip';

    var teks = document.createElement('span');
    teks.className = 'chip-teks';
    teks.textContent = '#' + tag; // textContent: tidak ada HTML dari input.

    var hapus = document.createElement('button');
    hapus.type = 'button';
    hapus.className = 'chip-hapus';
    hapus.setAttribute('aria-label', 'Hapus tag ' + tag);
    hapus.textContent = '\u00d7';
    hapus.addEventListener('click', function () {
        var tujuan = list.contains(li) ? list : simpan;
        tujuan.removeChild(li);
        if (list.children.length > 0) {
            var terakhir = list.querySelector('.chip-hapus');
            if (terakhir) terakhir.focus();
        } else {
            var f = wadah.querySelector('[data-chip-field]');
            if (f) f.focus();
        }
    });

    li.appendChild(teks);
    li.appendChild(hapus);

    var hidden = document.createElement('input');
    hidden.type = 'hidden';
    hidden.name = 'tags[]';
    hidden.value = tag;
    li.appendChild(hidden);

    list.appendChild(li);
}

function komitChip(wadah, awalan) {
    var field = wadah.querySelector('[data-chip-field]');
    var list = wadah.querySelector('[data-chip-list]');
    if (!field) return;

    // Satu ketikan bisa berisi beberapa tag dipisah koma.
    field.value.split(',').forEach(function (mentah) {
        var tag = bersihkanTag(mentah.trim());
        if (tag === '' || tag.length > PANJANG_TAG) return;
        if (list.children.length >= MAKS_TAG) return;
        var kunci = tag.toLowerCase();
        var ada = false;
        list.querySelectorAll('input[name="tags[]"]').forEach(function (h) {
            if (h.value.toLowerCase() === kunci) ada = true;
        });
        if (ada) return;
        tambahChip(wadah, tag, awalan);
    });

    field.value = '';
}

(function () {
    document.querySelectorAll('[data-chip-input]').forEach(function (wadah) {
        var field = wadah.querySelector('[data-chip-field]');
        var awalan = wadah.closest('form') && wadah.closest('form').id === 'form-edit' ? 'edit' : 'tambah';
        if (!field) return;

        // Input teks sudah bernama tags[] dari markup server, jadi tanpa JS
        // teks berkoma tetap terkirim dan dipecah di server. Skrip hanya
        // menambah chip; teks yang belum di-Enter pun tetap ikut terkirim.

        field.addEventListener('keydown', function (e) {
            if (e.key === 'Enter' || e.key === ',') {
                e.preventDefault();
                komitChip(wadah, awalan);
            } else if (e.key === 'Backspace' && field.value === '') {
                var chips = wadah.querySelector('[data-chip-list]').children;
                if (chips.length > 0) {
                    chips[chips.length - 1].remove();
                }
            }
        });

        field.addEventListener('blur', function () {
            komitChip(wadah, awalan);
        });

        // Tempel teks berkoma langsung jadi chip.
        field.addEventListener('paste', function (e) {
            var teks = (e.clipboardData || window.clipboardData).getData('text');
            if (teks && teks.indexOf(',') !== -1) {
                e.preventDefault();
                field.value = teks;
                komitChip(wadah, awalan);
            }
        });
    });
})();

function tutupEdit() {
    document.getElementById('modal-edit').classList.remove('active');
}

// Seret dan lepas untuk formulir tambah.
(function () {
    var dz = document.getElementById('dz-tambah');
    if (!dz) return;
    var fi = document.getElementById('fi-tambah');
    dz.ondragover = function (e) { e.preventDefault(); dz.classList.add('is-over'); };
    dz.ondragleave = function () { dz.classList.remove('is-over'); };
    dz.ondrop = function (e) {
        e.preventDefault();
        dz.classList.remove('is-over');
        if (e.dataTransfer.files[0]) {
            fi.files = e.dataTransfer.files;
            fi.dispatchEvent(new Event('change'));
        }
    };
})();
</script>
