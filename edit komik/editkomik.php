<?php
include("config.php");

function formatTanggalIndonesia($date) {
    if (empty($date) || $date == '0000-00-00') {
        return 'Tidak tersedia';
    }
    
    $bulan = array(
        1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
    );
    
    $timestamp = strtotime($date);
    $hari = date('d', $timestamp);
    $bulan_num = date('n', $timestamp);
    $tahun = date('Y', $timestamp);
    
    return $hari . ' ' . $bulan[$bulan_num] . ' ' . $tahun;
}

if (!isset($_GET['id']) || empty($_GET['id'])) {
    echo "<script>alert('ID tidak diberikan'); window.location.href='index.php';</script>";
    exit();
}

$komik_id = $_GET['id'];

if (!is_numeric($komik_id)) {
    echo "<script>alert('ID tidak valid'); window.location.href='index.php';</script>";
    exit();
}

$stmt = $conn->prepare("SELECT judul, pengarang, sinopsis, tipe_gambar, gambar, status FROM komik WHERE id = ?");
$stmt->bind_param("i", $komik_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    echo "<script>alert('Komik tidak ditemukan'); window.location.href='index.php';</script>";
    exit();
}

$komik = $result->fetch_assoc();
$stmt->close();

$sql = "SELECT g.nama FROM genre g JOIN komik_genre kg ON g.id = kg.genre_id WHERE kg.komik_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $komik_id);
$stmt->execute();
$result = $stmt->get_result();

$genre = [];
if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $genre[] = $row['nama'];
    }
}

$stmt->close();

$stmt = $conn->prepare("SELECT DATE(MIN(tanggal_rilis)) AS tanggal_rilis, DATE(MAX(pembaruan_terakhir)) AS pembaruan_terakhir FROM chapter WHERE komik_id = ?");
$stmt->bind_param("i", $komik_id);
$stmt->execute();
$resultDates = $stmt->get_result();
$chapterDates = $resultDates->fetch_assoc();
$stmt->close();

$stmt = $conn->prepare("SELECT id, judul, DATE(tanggal_rilis) AS tanggal_rilis FROM chapter WHERE komik_id = ? ORDER BY id ASC");
$stmt->bind_param("i", $komik_id);
$stmt->execute();
$result = $stmt->get_result();

$chapters = [];
$nomor_urut = 1;
while ($row = $result->fetch_assoc()) {
    $row['nomor'] = $nomor_urut++;
    $chapters[] = $row;
}

$stmt->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0">
    <meta name="theme-color" content="#667eea">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="editkomik.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="editkomik_new.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="../dark-mode.css?v=<?php echo time(); ?>">
    <script src="editkomik.js?v=<?php echo time(); ?>" defer></script>
    <script src="editkomik_status.js?v=<?php echo time(); ?>" defer></script>
    <script src="editkomik_genres.js?v=<?php echo time(); ?>" defer></script>
    <script src="../theme.js?v=<?php echo time(); ?>" defer></script>
    <script>
        document.documentElement.classList.add('page-loading');
    </script>
    <title>Edit Komik - Komik Lokal</title>
    <style>
        #loadingOverlay {
            position: fixed;
            inset: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            background: rgba(0, 0, 0, 0.45);
            backdrop-filter: blur(6px);
            z-index: 9999;
            opacity: 0;
            visibility: hidden;
            transition: opacity 0.2s ease, visibility 0.2s ease;
        }
        .page-loading #loadingOverlay {
            opacity: 1;
            visibility: visible;
        }
        .page-loading #editKomikContent {
            visibility: hidden;
        }
        .loading-card {
            width: 90%;
            max-width: 420px;
            background: var(--bg-secondary, #ffffff);
            color: var(--text-primary, #2d3748);
            border-radius: 18px;
            padding: 2rem;
            text-align: center;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.25);
        }
        .loading-spinner {
            width: 56px;
            height: 56px;
            border-radius: 999px;
            border: 6px solid rgba(148, 163, 184, 0.35);
            border-top-color: var(--accent-color, #667eea);
            margin: 0 auto 1rem;
            animation: pageSpin 0.9s linear infinite;
        }
        .loading-title {
            font-weight: 800;
            font-size: 1.25rem;
            margin-bottom: 0.35rem;
        }
        .loading-sub {
            color: var(--text-secondary, #4a5568);
            font-weight: 600;
        }
        @keyframes pageSpin {
            from { transform: rotate(0deg); }
            to { transform: rotate(360deg); }
        }

        .custom-modal-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.5);
            backdrop-filter: blur(5px);
            display: flex;
            justify-content: center;
            align-items: center;
            z-index: 10000;
            opacity: 0;
            visibility: hidden;
            transition: all 0.3s ease;
        }
        .custom-modal-overlay.active {
            opacity: 1;
            visibility: visible;
        }
        .custom-modal {
            background: white;
            padding: 2.25rem;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.2);
            width: 90%;
            max-width: 450px;
            transform: translateY(30px) scale(0.95);
            opacity: 0;
            transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            text-align: center;
            border: 1px solid rgba(255, 255, 255, 0.8);
        }
        .custom-modal-overlay.active .custom-modal {
            transform: translateY(0) scale(1);
            opacity: 1;
        }
        .modal-icon {
            font-size: 4rem;
            margin-bottom: 1.5rem;
        }
        .modal-icon.warning {
            color: #ed8936;
            animation: pulse-warning 2s infinite;
        }
        .modal-icon.success { color: #48bb78; }
        .modal-icon.error { color: #e53e3e; }
        .modal-title {
            font-size: 1.45rem;
            font-weight: 700;
            color: #2d3748;
            margin-bottom: 0.85rem;
        }
        .modal-message {
            color: #4a5568;
            font-size: 1.05rem;
            margin-bottom: 1.75rem;
            line-height: 1.6;
            white-space: pre-line;
        }
        .modal-message ul {
            text-align: left;
            margin: 1rem auto;
            max-width: 80%;
            padding-left: 2rem;
            color: #e53e3e;
            font-weight: 500;
        }
        .modal-actions {
            display: flex;
            gap: 1rem;
            justify-content: center;
        }
        .modal-btn {
            padding: 0.75rem 1.25rem;
            border-radius: 12px;
            font-weight: 600;
            font-size: 1rem;
            cursor: pointer;
            transition: all 0.2s ease;
            border: none;
            flex: 1;
        }
        .modal-btn-cancel {
            background: #edf2f7;
            color: #4a5568;
        }
        .modal-btn-cancel:hover {
            background: #e2e8f0;
            transform: translateY(-2px);
        }
        .modal-btn-confirm {
            background: linear-gradient(45deg, #e53e3e, #c53030);
            color: white;
            box-shadow: 0 4px 15px rgba(229, 62, 62, 0.3);
        }
        .modal-btn-confirm:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(229, 62, 62, 0.4);
        }
        .modal-btn-ok {
            background: linear-gradient(45deg, #667eea, #764ba2);
            color: white;
            box-shadow: 0 4px 15px rgba(102, 126, 234, 0.3);
            max-width: 200px;
        }
        .modal-btn-ok:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(102, 126, 234, 0.4);
        }
        @keyframes pulse-warning {
            0% { transform: scale(1); }
            50% { transform: scale(1.1); }
            100% { transform: scale(1); }
        }
    </style>
</head>
<body>

    <div id="loadingOverlay" aria-hidden="true">
        <div class="loading-card" role="status" aria-live="polite">
            <div class="loading-spinner"></div>
            <div class="loading-title" id="pageLoadingTitle">Memuat Edit Komik...</div>
            <div class="loading-sub" id="pageLoadingSub">Tunggu sesuai koneksi internet Anda</div>
        </div>
    </div>

    <div id="editKomikContent">

    <div class="navbar">
        <div class="navbar-container">
            <div class="navbar-brand">
                <i class="fas fa-book-open"></i>
                <h1>Edit Komik</h1>
            </div>
        </div>
    </div>

    <div class="container">
        <form action="editkomik_action.php" method="POST" enctype="multipart/form-data">
            <div class="komik-header">
                <div class="cover-komik">
                    <div class="image-preview">
                        <?php if (!empty($komik['gambar'])): ?>
                            <img src="data:<?= htmlspecialchars($komik['tipe_gambar']); ?>;base64,<?= htmlspecialchars($komik['gambar']); ?>" 
                                 alt="<?= htmlspecialchars($komik['judul']); ?>" 
                                 class="cover-preview">
                        <?php else: ?>
                            <div class="no-image">
                                <i class="fas fa-image"></i>
                                <p>No cover image</p>
                            </div>
                        <?php endif; ?>
                    </div>
                    <div class="file-upload">
                        <label for="gambar" class="file-upload-label">
                            <i class="fas fa-upload"></i>
                            <span>Pilih Cover Baru</span>
                        </label>
                        <input type="file" id="gambar" name="gambar" accept="image/*">
                    </div>
                </div>
                <div class="info-komik">
                    <div class="form-group">
                        <label for="judul">
                            <i class="fas fa-heading"></i>
                            Judul Komik
                        </label>
                        <input type="text" id="judul" name="judul" value="<?= htmlspecialchars($komik['judul']); ?>" placeholder="Masukkan judul komik">
                    </div>
                    
                    <div class="form-group">
                        <label for="sinopsis">
                            <i class="fas fa-align-left"></i>
                            Sinopsis
                        </label>
                        <div id="sinopsisEditor" class="sinopsis-editor" contenteditable="true" data-placeholder="Tulis sinopsis komik di sini..."><?= htmlspecialchars($komik['sinopsis']); ?></div>
                        <input type="hidden" id="sinopsis" name="sinopsis" value="<?= htmlspecialchars($komik['sinopsis']); ?>">
                    </div>
                    
                    <table class="table-info">
                        <tr>
                            <td>
                                <label for="tanggal_rilis">
                                    <i class="fas fa-calendar"></i>
                                    Tanggal Rilis
                                </label>
                            </td>
                            <td>
                                <span class="date-display"><?= formatTanggalIndonesia($chapterDates['tanggal_rilis'] ?? null); ?></span>
                            </td>
                        </tr>
                        <tr>
                            <td>
                                <label for="status">
                                    <i class="fas fa-circle-info"></i>
                                    Status
                                </label>
                            </td>
                            <td>
                                <div class="status-input-container">
                                    <select id="status" name="status" class="status-select" onchange="this.nextElementSibling.className = 'status-badge ' + this.value.toLowerCase()">
                                        <option value="Ongoing" <?= ($komik['status'] == 'Ongoing') ? 'selected' : ''; ?>>Ongoing</option>
                                        <option value="Hiatus" <?= ($komik['status'] == 'Hiatus') ? 'selected' : ''; ?>>Hiatus</option>
                                        <option value="Completed" <?= ($komik['status'] == 'Completed') ? 'selected' : ''; ?>>Completed</option>
                                    </select>
                                    <span class="status-badge <?= strtolower($komik['status']); ?>">
                                        <?= htmlspecialchars($komik['status']); ?>
                                    </span>
                                </div>
                            </td>
                        </tr>
                        <tr>
                            <td>
                                <label>
                                    <i class="fas fa-user"></i>
                                    Pengarang
                                </label>
                            </td>
                            <td>
                                <span class="author-name"><?= htmlspecialchars($komik['pengarang']); ?></span>
                            </td>
                        </tr>
                        <tr>
                            <td>
                                <label>
                                    <i class="fas fa-clock"></i>
                                    Pembaruan Terakhir
                                </label>
                            </td>
                            <td>
                                <span class="last-update"><?= formatTanggalIndonesia($chapterDates['pembaruan_terakhir'] ?? null); ?></span>
                            </td>
                        </tr>
                        <tr>
                            <td>
                                <label for="genre">
                                    <i class="fas fa-tags"></i>
                                    Genre
                                </label>
                            </td>
                            <td>
                                <div class="genre-input-container">
                                    <div class="current-genres">
                                        <?php if (!empty($genre)): ?>
                                            <?php foreach (array_unique(array_map('htmlspecialchars', $genre)) as $g): ?>
                                                <span class="genre-tag" onclick="removeGenre(this, '<?= $g ?>')">
                                                    <?= $g ?>
                                                </span>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </div>
                                    <div class="genre-input-wrapper">
                                        <input type="text" 
                                               id="genre" 
                                               name="genre" 
                                               value="<?= !empty($genre) ? implode(', ', array_unique(array_map('htmlspecialchars', $genre))) : ''; ?>" 
                                               placeholder="Ketik untuk mencari genre"
                                               autocomplete="off">
                                        <div class="autocomplete-dropdown" id="genreDropdown"></div>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    </table>
                    
                    <div class="form-actions">
                        <button type="submit" class="save-button">
                            <i class="fas fa-save"></i>
                            Simpan Perubahan
                        </button>
                    </div>
                    
                    <input type="hidden" name="id" value="<?= htmlspecialchars($komik_id); ?>">
                </div>
            </div>
        </form>
    </div>

    <div class="chapter">
        <div class="chapter-list">
            <div class="chapter-header">
                <h2>
                    <i class="fas fa-list-ol"></i>
                    Chapter Terbaru
                </h2>
                <a href="../upload chapter/uploadchapter.php?comic_id=<?= urlencode((string)$komik_id); ?>" class="add-chapter-btn">
                    <i class="fas fa-plus"></i>
                    Tambah Chapter
                </a>
            </div>
            <div class="chapter-container">
                <?php if (!empty($chapters)) : ?>
                    <?php foreach ($chapters as $chapter) : ?>
                        <div class="chapter-item">
                            <div class="chapter-content">
                                <a href="../chapter/chapter.php?id=<?= $chapter['id']; ?>" class="chapter-link">
                                    <h3>
                                        <i class="fas fa-book-open"></i>
                                        Chapter <?= htmlspecialchars($chapter['nomor']); ?>: <?= htmlspecialchars($chapter['judul']); ?>
                                    </h3>
                                    <span class="chapter-date">
                                        <i class="fas fa-calendar-alt"></i>
                                        <?= formatTanggalIndonesia($chapter['tanggal_rilis']); ?>
                                    </span>
                                </a>
                                <div class="chapter-actions">
                                    <button class="edit-btn" 
                                            onclick="window.location.href='../edit chapter/editchapter.php?id=<?= $chapter['id']; ?>'">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <button class="delete-btn" 
                                            onclick="deleteChapter(<?= $chapter['id']; ?>, '<?= htmlspecialchars($chapter['judul']); ?>')" 
                                            title="Hapus Chapter">
                                        <i class="fas fa-trash-alt"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else : ?>
                    <div class="no-chapters">
                        <i class="fas fa-folder-open"></i>
                        <p>Belum ada chapter tersedia</p>
                        <a href="../upload chapter/uploadchapter.php?comic_id=<?= urlencode((string)$komik_id); ?>" class="add-first-chapter">
                            <i class="fas fa-plus"></i>
                            Tambah Chapter Pertama
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    </div>

    <div class="custom-modal-overlay" id="confirmModal" aria-hidden="true">
        <div class="custom-modal">
            <div class="modal-icon warning" id="confirmIcon"><i class="fas fa-exclamation-triangle"></i></div>
            <div class="modal-title" id="confirmTitle">Konfirmasi</div>
            <div class="modal-message" id="confirmMessage">Apakah Anda yakin?</div>
            <div class="modal-actions">
                <button type="button" class="modal-btn modal-btn-cancel" id="confirmCancelBtn">Batal</button>
                <button type="button" class="modal-btn modal-btn-confirm" id="confirmOkBtn">Ya</button>
            </div>
        </div>
    </div>
    <div class="custom-modal-overlay" id="alertModal" aria-hidden="true">
        <div class="custom-modal">
            <div class="modal-icon" id="alertIcon"><i class="fas fa-check-circle"></i></div>
            <div class="modal-title" id="alertTitle">Informasi</div>
            <div class="modal-message" id="alertMessage">Pesan informasi disini.</div>
            <div class="modal-actions">
                <button type="button" class="modal-btn modal-btn-ok" id="alertOkBtn">Mengerti</button>
            </div>
        </div>
    </div>

    <script>
        function revealEditKomik() {
            document.documentElement.classList.remove('page-loading');
        }
        window.addEventListener('load', revealEditKomik);
        window.addEventListener('pageshow', revealEditKomik);

        const confirmModal = document.getElementById('confirmModal');
        const confirmCancelBtn = document.getElementById('confirmCancelBtn');
        const confirmOkBtn = document.getElementById('confirmOkBtn');
        const confirmTitle = document.getElementById('confirmTitle');
        const confirmMessage = document.getElementById('confirmMessage');
        const alertModal = document.getElementById('alertModal');
        const alertIcon = document.getElementById('alertIcon');
        const alertTitle = document.getElementById('alertTitle');
        const alertMessage = document.getElementById('alertMessage');
        const alertOkBtn = document.getElementById('alertOkBtn');
        let confirmCallback = null;
        let alertCallback = null;
        let alertRedirectUrl = null;

        function showConfirm(optionsOrCallback) {
            if (!confirmModal) {
                const ok = window.confirm('Apakah Anda yakin?');
                if (ok) {
                    if (typeof optionsOrCallback === 'function') optionsOrCallback();
                    if (optionsOrCallback && typeof optionsOrCallback.onConfirm === 'function') optionsOrCallback.onConfirm();
                }
                return;
            }
            let options = {};
            if (typeof optionsOrCallback === 'function') {
                options.onConfirm = optionsOrCallback;
            } else {
                options = optionsOrCallback || {};
            }
            confirmTitle.textContent = options.title || 'Konfirmasi';
            confirmMessage.textContent = options.message || 'Apakah Anda yakin?';
            confirmCancelBtn.textContent = options.cancelText || 'Batal';
            confirmOkBtn.textContent = options.okText || 'Ya';
            confirmCallback = options.onConfirm || null;
            confirmModal.classList.add('active');
        }
        if (confirmCancelBtn) {
            confirmCancelBtn.addEventListener('click', () => {
                confirmModal.classList.remove('active');
                confirmCallback = null;
            });
        }
        if (confirmOkBtn) {
            confirmOkBtn.addEventListener('click', () => {
                confirmModal.classList.remove('active');
                if (confirmCallback) confirmCallback();
            });
        }

        function showAlert(type, title, message, reload = false, redirectUrl = null) {
            if (!alertModal) {
                window.alert(String(message || ''));
                if (redirectUrl) window.location.href = redirectUrl;
                else if (reload) window.location.reload();
                return;
            }
            alertTitle.textContent = title || 'Informasi';
            alertMessage.textContent = message || '';
            alertRedirectUrl = redirectUrl;
            if (type === 'success') {
                alertIcon.className = 'modal-icon success';
                alertIcon.innerHTML = '<i class="fas fa-check-circle"></i>';
            } else if (type === 'error') {
                alertIcon.className = 'modal-icon error';
                alertIcon.innerHTML = '<i class="fas fa-times-circle"></i>';
            } else {
                alertIcon.className = 'modal-icon warning';
                alertIcon.innerHTML = '<i class="fas fa-info-circle"></i>';
            }
            alertCallback = reload ? () => window.location.reload() : null;
            alertModal.classList.add('active');
        }
        if (alertOkBtn) {
            alertOkBtn.addEventListener('click', () => {
                alertModal.classList.remove('active');
                if (alertRedirectUrl) {
                    window.location.href = alertRedirectUrl;
                    return;
                }
                if (alertCallback) alertCallback();
            });
        }

        function setPageLoading(isLoading, titleText, subText) {
            const titleEl = document.getElementById('pageLoadingTitle');
            const subEl = document.getElementById('pageLoadingSub');
            if (titleEl && titleText) titleEl.textContent = titleText;
            if (subEl && subText) subEl.textContent = subText;
            if (isLoading) document.documentElement.classList.add('page-loading');
            else document.documentElement.classList.remove('page-loading');
        }

        (function captureEditKomikMessage() {
            try {
                const params = new URLSearchParams(window.location.search);
                const status = params.get('status');
                const message = params.get('message');
                const title = params.get('title');
                if (!status || !message) return;
                const modalType = (status === 'success' || status === 'error' || status === 'warning') ? status : 'warning';
                const modalTitle = title || (modalType === 'success' ? 'Berhasil' : (modalType === 'error' ? 'Gagal' : 'Informasi'));
                window.addEventListener('load', () => {
                    showAlert(modalType, modalTitle, message, false);
                    params.delete('status');
                    params.delete('message');
                    params.delete('title');
                    const qs = params.toString();
                    const newUrl = window.location.pathname + (qs ? ('?' + qs) : '');
                    window.history.replaceState({}, document.title, newUrl);
                });
            } catch (e) {
            }
        })();
    </script>

    <script>
        document.getElementById('gambar').addEventListener('change', function(e) {
            const file = e.target.files[0];
            const coverImg = document.querySelector('.cover-komik img');
            
            if (file) {
                if (file.size > 500 * 1024) {
                    showAlert('warning', 'Tidak Valid', 'Ukuran cover terlalu besar! Maksimal 500KB.');
                    e.target.value = '';
                    return;
                }
                if (file.type.startsWith('image/')) {
                    const reader = new FileReader();
                    
                    reader.onload = function(e) {
                        if (coverImg) {
                            coverImg.src = e.target.result;
                            coverImg.style.display = 'block';
                        } else {
                            const newImg = document.createElement('img');
                            newImg.src = e.target.result;
                            newImg.alt = 'Preview Gambar';
                            newImg.style.maxWidth = '200px';
                            newImg.style.marginBottom = '10px';
                            newImg.style.borderRadius = '12px';
                            newImg.style.boxShadow = '0 4px 15px rgba(0, 0, 0, 0.1)';
                            
                            const fileInput = document.getElementById('gambar');
                            fileInput.parentNode.insertBefore(newImg, fileInput);
                        }
                    };
                    
                    reader.readAsDataURL(file);
                } else {
                    showAlert('warning', 'File Tidak Valid', 'File yang dipilih bukan gambar. Silakan pilih file gambar (JPG, PNG, GIF, dll.)');
                    e.target.value = '';
                }
            }
        });

        let lastValue = '';
        
        document.getElementById('genre').addEventListener('input', function(e) {
            let currentValue = e.target.value;
            let cursorPos = e.target.selectionStart;
            
            if (currentValue.length > lastValue.length) {
                let addedChar = currentValue[currentValue.length - 1];
                
                if (addedChar === ' ') {
                    let beforeSpace = currentValue.slice(0, -1);
                    
                    if (beforeSpace.trim() && !beforeSpace.endsWith(',')) {
                        e.target.value = beforeSpace + ', ';
                        e.target.setSelectionRange(beforeSpace.length + 2, beforeSpace.length + 2);
                    }
                }
            }
            
            lastValue = e.target.value;
            
            let cleanValue = e.target.value;
            cleanValue = cleanValue.replace(/,\s*,+/g, ', ');
            cleanValue = cleanValue.replace(/\s{2,}/g, ' ');
            
            if (cleanValue !== e.target.value) {
                e.target.value = cleanValue;
                e.target.setSelectionRange(cursorPos, cursorPos);
            }
        });

        document.getElementById('genre').addEventListener('keyup', function(e) {
            if (e.key === ' ') {
                let value = e.target.value;
                let cursorPos = e.target.selectionStart;
                
                if (value.endsWith(' ') && value.trim().length > 0) {
                    let beforeSpace = value.slice(0, -1);
                    
                    if (!beforeSpace.endsWith(',') && beforeSpace.trim().length > 0) {
                        e.target.value = beforeSpace + ', ';
                        e.target.setSelectionRange(beforeSpace.length + 2, beforeSpace.length + 2);
                    }
                }
            }
        });

        document.getElementById('genre').addEventListener('keydown', function(e) {
            if (e.key === 'Backspace') {
                let value = e.target.value;
                let cursorPos = e.target.selectionStart;
                
                if (cursorPos >= 2 && value.substring(cursorPos - 2, cursorPos) === ', ') {
                    e.preventDefault();
                    e.target.value = value.substring(0, cursorPos - 2) + ' ' + value.substring(cursorPos);
                    e.target.setSelectionRange(cursorPos - 1, cursorPos - 1);
                }
            }
        });

        document.getElementById('genre').addEventListener('blur', function(e) {
            let value = e.target.value.trim();
            
            if (value) {
                let genres = value.split(',')
                    .map(genre => genre.trim())
                    .filter(genre => genre.length > 0);
                
                genres = [...new Set(genres)];
                
                e.target.value = genres.join(', ');
            }
        });

        document.querySelector('form').addEventListener('submit', function(e) {
            const genreInput = document.getElementById('genre');
            let value = genreInput.value.trim();
            
            if (value) {
                let genres = value.split(',')
                    .map(genre => genre.trim())
                    .filter(genre => genre.length > 0);
                
                genres = [...new Set(genres)];
                
                genreInput.value = genres.join(', ');
            }
        });

        function deleteChapter(chapterId, chapterTitle) {
            showConfirm({
                title: 'Hapus Chapter?',
                message: `Apakah Anda yakin ingin menghapus chapter "${chapterTitle}"?\n\nPeringatan: Semua gambar dalam chapter ini juga akan dihapus secara permanen!`,
                okText: 'Ya, Hapus',
                cancelText: 'Batal',
                onConfirm: () => {
                    setPageLoading(true, 'Menghapus Chapter...', 'Tunggu sesuai koneksi internet Anda');
                    var xhr = new XMLHttpRequest();
                    xhr.open("POST", "editkomik_action.php", true);
                    xhr.setRequestHeader("Content-Type", "application/x-www-form-urlencoded");
                    xhr.onreadystatechange = function () {
                        if (xhr.readyState === 4) {
                            setPageLoading(false);
                            if (xhr.status !== 200) {
                                showAlert('error', 'Gagal', 'Terjadi kesalahan saat menghapus chapter.');
                                return;
                            }
                            console.log("Respon dari server:", xhr.responseText);
                            try {
                                var response = JSON.parse(xhr.responseText);
                                if (response.success) {
                                    showAlert('success', 'Berhasil', response.message, true);
                                } else {
                                    showAlert('error', 'Gagal', response.message);
                                }
                            } catch (e) {
                                if (xhr.responseText.includes("berhasil")) {
                                    showAlert('success', 'Berhasil', xhr.responseText, true);
                                } else {
                                    showAlert('error', 'Gagal', xhr.responseText);
                                }
                            }
                        }
                    };
                    xhr.send("action=delete_chapter&chapter_id=" + chapterId);
                }
            });
        }

        const sinopsisEditor = document.getElementById('sinopsisEditor');
        const sinopsisInput = document.getElementById('sinopsis');

        if (sinopsisEditor) {
            sinopsisEditor.addEventListener('input', function() {
                sinopsisInput.value = this.textContent;
            });

            document.querySelector('form').addEventListener('submit', function() {
                sinopsisInput.value = sinopsisEditor.textContent;
            });
        }

        (function attachSaveConfirmAndLoading() {
            const form = document.querySelector('.container form');
            if (!form) return;

            function normalizeGenreKey(value) {
                const raw = String(value || '').trim();
                if (!raw) return '';
                const parts = raw
                    .split(',')
                    .map(s => s.trim())
                    .filter(Boolean)
                    .map(s => s.toLowerCase());
                const unique = Array.from(new Set(parts));
                unique.sort();
                return unique.join('|');
            }

            function getCurrentEditState() {
                const judulEl = document.getElementById('judul');
                const statusEl = document.getElementById('status');
                const genreEl = document.getElementById('genre');
                const sinopsisText = sinopsisEditor ? String(sinopsisEditor.textContent || '').trim() : '';
                return {
                    judul: judulEl ? String(judulEl.value || '').trim() : '',
                    sinopsis: sinopsisText,
                    status: statusEl ? String(statusEl.value || '').trim() : '',
                    genreKey: normalizeGenreKey(genreEl ? genreEl.value : '')
                };
            }

            const initialState = getCurrentEditState();

            form.addEventListener('submit', function(e) {
                e.preventDefault();
                showConfirm({
                    title: 'Simpan Perubahan?',
                    message: 'Pastikan data yang diubah sudah benar.',
                    okText: 'Ya, Simpan',
                    cancelText: 'Batal',
                    onConfirm: async () => {
                        try {
                            const changedFields = [];
                            const currentState = getCurrentEditState();
                            if (currentState.judul !== initialState.judul) changedFields.push('Judul');
                            if (currentState.sinopsis !== initialState.sinopsis) changedFields.push('Sinopsis');
                            if (currentState.status !== initialState.status) changedFields.push('Status');
                            if (currentState.genreKey !== initialState.genreKey) changedFields.push('Genre');
                            const coverInput = document.getElementById('gambar');
                            if (coverInput && coverInput.files && coverInput.files.length > 0) changedFields.push('Cover');

                            if (changedFields.length === 0) {
                                showAlert('warning', 'Tidak Ada Perubahan', 'Tidak ada perubahan yang perlu disimpan.');
                                return;
                            }

                            const saveBtn = form.querySelector('.save-button');
                            if (saveBtn) {
                                saveBtn.disabled = true;
                                saveBtn.style.opacity = '0.75';
                                saveBtn.style.cursor = 'not-allowed';
                            }

                            const genreInput = document.getElementById('genre');
                            if (genreInput) {
                                let value = genreInput.value.trim();
                                if (value) {
                                    let genres = value.split(',').map(g => g.trim()).filter(g => g.length > 0);
                                    genres = [...new Set(genres)];
                                    genreInput.value = genres.join(', ');
                                }
                            }
                            if (sinopsisEditor && sinopsisInput) {
                                sinopsisInput.value = sinopsisEditor.textContent;
                            }

                            setPageLoading(true, 'Menyimpan Perubahan...', 'Tunggu sesuai koneksi internet Anda');
                            const formData = new FormData(form);
                            formData.append('ajax', '1');

                            const res = await fetch(form.action, {
                                method: 'POST',
                                body: formData,
                                headers: {
                                    'X-Requested-With': 'XMLHttpRequest',
                                    'Accept': 'application/json'
                                }
                            });

                            let payload = null;
                            try {
                                payload = await res.json();
                            } catch (_) {
                                const text = await res.text();
                                throw new Error(text || 'Terjadi kesalahan saat menyimpan perubahan.');
                            }

                            setPageLoading(false);
                            if (!res.ok || !payload || payload.success !== true) {
                                const msg = (payload && payload.message) ? payload.message : 'Gagal menyimpan perubahan.';
                                showAlert('error', 'Gagal', msg);
                                return;
                            }

                            const changesText = 'Data berhasil diperbarui:\n- ' + changedFields.join('\n- ');
                            showAlert('success', 'Berhasil', changesText, true);
                        } catch (err) {
                            console.error(err);
                            setPageLoading(false);
                            showAlert('error', 'Gagal', (err && err.message) ? err.message : 'Terjadi kesalahan saat menyimpan perubahan.');
                        } finally {
                            const saveBtn = form.querySelector('.save-button');
                            if (saveBtn) {
                                saveBtn.disabled = false;
                                saveBtn.style.opacity = '';
                                saveBtn.style.cursor = '';
                            }
                        }
                    }
                });
            });
        })();
    </script>

</body>
</html>
