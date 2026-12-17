<?php

// 1. Daftar bucket

$defaultBucketNames = [
    "bucket-akademik",
    "bucket-dosen",
    "bucket-materi",
    "bucket-administrasi",
    "bucket-arsip"
];

$storageRoot = __DIR__ . "/storage";

if (!is_dir($storageRoot)) {
    mkdir($storageRoot, 0755, true);
}

// Inisialisasi bucket hanya satu kali
$initFile = $storageRoot . "/.initialized";

if (!file_exists($initFile)) {
    foreach ($defaultBucketNames as $bucket) {
        $path = $storageRoot . "/" . $bucket;

        if (!is_dir($path)) {
            mkdir($path, 0755, true);
        }
    }

    file_put_contents($initFile, "initialized");
}

// Membaca bucket yang tersedia
$bucketNames = [];

foreach (scandir($storageRoot) as $item) {
    if (
        $item !== "." &&
        $item !== ".." &&
        is_dir($storageRoot . "/" . $item) &&
        str_starts_with($item, "bucket-")
    ) {
        $bucketNames[] = $item;
    }
}


// 2. Lokasi penyimpanan
$storageRoot = __DIR__ . "/storage";

if (!is_dir($storageRoot)) {
    mkdir($storageRoot, 0755, true);
}

// 3. Membuat 5 bucket otomatis
foreach ($bucketNames as $bucket) {
    $bucketPath = $storageRoot . "/" . $bucket;

    if (!is_dir($bucketPath)) {
        mkdir($bucketPath, 0755, true);
    }
}

// Struktur folder untuk setiap bucket
$folderStructures = [
    "bucket-akademik" => [
        "Data_Mahasiswa",
        "Data_Nilai",
        "Kartu_Rencana_Studi",
        "Transkrip_Nilai"
    ],

    "bucket-dosen" => [
        "Data_Dosen",
        "RPS",
        "Materi_Pengajaran"
    ],

    "bucket-materi" => [
        "Materi_Kuliah",
        "Modul_Perkuliahan",
        "Video_Pembelajaran"
    ],

    "bucket-administrasi" => [
        "Surat_Masuk",
        "Surat_Keluar",
        "Formulir"
    ],

    "bucket-arsip" => [
        "Arsip_Mahasiswa",
        "Arsip_Dosen",
        "Arsip_Akademik"
    ]
];

// Membuat folder secara otomatis
foreach ($folderStructures as $bucket => $foldersList) {
    if (!in_array($bucket, $bucketNames, true)) {
    continue;
}
    foreach ($foldersList as $folder) {
        $path = $storageRoot . "/" . $bucket . "/" . $folder;

        if (!is_dir($path)) {
            mkdir($path, 0755, true);
        }
    }
}

$message = "";

// Fungsi menghapus folder beserta seluruh isinya
function deleteDirectory($directory) {
    if (!is_dir($directory)) {
        return false;
    }

    $items = scandir($directory);

    foreach ($items as $item) {
        if ($item === "." || $item === "..") {
            continue;
        }

        $path = $directory . "/" . $item;

        if (is_dir($path)) {
            deleteDirectory($path);
        } else {
            unlink($path);
        }
    }

    return rmdir($directory);
}

// Proses hapus bucket
if (
    $_SERVER["REQUEST_METHOD"] === "POST" &&
    ($_POST["action"] ?? "") === "delete_bucket"
) {
    $bucketToDelete = $_POST["bucket_to_delete"] ?? "";

    if (
        in_array($bucketToDelete, $bucketNames, true) &&
        preg_match('/^bucket-[a-zA-Z0-9_-]+$/', $bucketToDelete)
    ) {
        $deletePath = $storageRoot . "/" . $bucketToDelete;

        if (deleteDirectory($deletePath)) {
            $message = "Bucket berhasil dihapus!";
        } else {
            $message = "Bucket gagal dihapus.";
        }
    } else {
        $message = "Bucket tidak valid.";
    }

    // Perbarui daftar bucket
    $bucketNames = [];

    foreach (scandir($storageRoot) as $item) {
        if (
            $item !== "." &&
            $item !== ".." &&
            is_dir($storageRoot . "/" . $item) &&
            str_starts_with($item, "bucket-")
        ) {
            $bucketNames[] = $item;
        }
    }
}

// Proses membuat bucket baru
if (
    $_SERVER["REQUEST_METHOD"] === "POST" &&
    ($_POST["action"] ?? "") === "create_bucket"
) {
    $newBucket = trim($_POST["bucket_name"] ?? "");

    if (!preg_match('/^bucket-[a-zA-Z0-9_-]+$/', $newBucket)) {
        $message = "Nama bucket harus diawali bucket- dan hanya boleh berisi huruf, angka, - atau _.";
    } else {
        $newBucketPath = $storageRoot . "/" . $newBucket;

        if (is_dir($newBucketPath)) {
            $message = "Bucket sudah tersedia.";
        } elseif (mkdir($newBucketPath, 0755, true)) {
            $bucketNames[] = $newBucket;
            $_POST["bucket"] = $newBucket;
            $message = "Bucket berhasil dibuat!";
        } else {
            $message = "Bucket gagal dibuat.";
        }
    }
}


// 4. Menentukan bucket yang dipilih
$selectedBucket = $_POST['bucket']
    ?? $_GET['bucket']
    ?? ($bucketNames[0] ?? "");

if (
    $selectedBucket !== "" &&
    !in_array($selectedBucket, $bucketNames, true)
) {
    $selectedBucket = $bucketNames[0] ?? "";
}


// 5. Proses membuat folder baru

if ($_SERVER["REQUEST_METHOD"] === "POST" &&
    ($_POST["action"] ?? "") === "create_folder") {

    $folderName = trim($_POST["folder_name"] ?? "");

    if ($folderName === "" ||
        !preg_match('/^[a-zA-Z0-9_-]+$/', $folderName)) {

        $message = "Nama folder tidak valid.";

    } else {

        $folderPath = $storageRoot . "/" .
                      $selectedBucket . "/" . $folderName;

        if (is_dir($folderPath)) {
            $message = "Folder sudah tersedia.";
        } else {
            mkdir($folderPath, 0755, true);
            $message = "Folder berhasil dibuat!";
        }
    }
}

// 6. Mengambil daftar folder
$bucketPath = $storageRoot . "/" . $selectedBucket;
$folders = [];

foreach (scandir($bucketPath) as $item) {
    if ($item !== "." && $item !== ".." &&
        is_dir($bucketPath . "/" . $item)) {

        $folders[] = $item;
    }
}


// 7. Proses upload file
if ($_SERVER["REQUEST_METHOD"] === "POST" &&
    ($_POST["action"] ?? "") === "upload_file") {

    $targetFolder = $_POST["target_folder"] ?? "";

    // Pastikan folder tujuan tersedia
    if (!in_array($targetFolder, $folders, true)) {

        $message = "Folder tujuan tidak valid.";

    } elseif (
        isset($_FILES["file"]) &&
        $_FILES["file"]["error"] === UPLOAD_ERR_OK
    ) {

        $originalName = basename($_FILES["file"]["name"]);
        $extension = strtolower(
            pathinfo($originalName, PATHINFO_EXTENSION)
        );

        // Format yang diperbolehkan
        $allowedExtensions = [
            "pdf", "docx", "xlsx", "jpg", "jpeg"
        ];

        if (!in_array($extension, $allowedExtensions, true)) {

            $message = "Format file tidak diperbolehkan.";

        } elseif ($_FILES["file"]["size"] > 10 * 1024 * 1024) {

            $message = "Ukuran file maksimal 10 MB.";

        } else {

            // Membuat nama file unik
            $newName = date("YmdHis") . "_" .
                       preg_replace(
                           '/[^a-zA-Z0-9._-]/',
                           '_',
                           $originalName
                       );

            $destination = $bucketPath . "/" .
                           $targetFolder . "/" . $newName;

            if (move_uploaded_file(
                $_FILES["file"]["tmp_name"],
                $destination
            )) {

                $message = "File berhasil diunggah!";

            } else {

                $message = "Upload gagal. Periksa folder penyimpanan.";
            }
        }

    } else {

        $message = "Silakan pilih file yang ingin diunggah.";
    }
}

 // Proses menghapus file
if (
    $_SERVER["REQUEST_METHOD"] === "POST" &&
    ($_POST["action"] ?? "") === "delete_file"
) {
    $fileToDelete = basename($_POST["file_name"] ?? "");
    $folderToDelete = $_POST["target_folder"] ?? "";

    if (
        in_array($folderToDelete, $folders, true) &&
        $fileToDelete !== ""
    ) {
        $filePath = $storageRoot . "/" . $selectedBucket
            . "/" . $folderToDelete . "/" . $fileToDelete;

        if (is_file($filePath) && unlink($filePath)) {
            $message = "File berhasil dihapus!";
        } else {
            $message = "File gagal dihapus.";
        }
    } else {
        $message = "Data file tidak valid.";
    }
}

// 8. Mengambil daftar file dalam folder
$viewFolder = $_POST["target_folder"]
    ?? $_GET["folder"]
    ?? ($folders[0] ?? "");

$uploadedFiles = [];

if ($viewFolder !== "" &&
    in_array($viewFolder, $folders, true)) {

    $viewPath = $bucketPath . "/" . $viewFolder;

    foreach (scandir($viewPath) as $file) {

        if ($file !== "." && $file !== ".." &&
            is_file($viewPath . "/" . $file)) {

            $uploadedFiles[] = $file;
        }
    }
}

// 9. Fitur pencarian file berdasarkan nama
$searchQuery = trim($_GET["q"] ?? "");
$searchResults = [];

if ($searchQuery !== "") {
    foreach ($bucketNames as $bucket) {
        $searchBucketPath = $storageRoot . "/" . $bucket;

        foreach (scandir($searchBucketPath) as $folder) {
            if ($folder === "." || $folder === "..") {
                continue;
            }

            $searchFolderPath = $searchBucketPath . "/" . $folder;

            if (!is_dir($searchFolderPath)) {
                continue;
            }

            foreach (scandir($searchFolderPath) as $file) {
                if ($file === "." || $file === "..") {
                    continue;
                }

                if (
                    is_file($searchFolderPath . "/" . $file) &&
                    stripos($file, $searchQuery) !== false
                ) {
                    $searchResults[] = [
                        "bucket" => $bucket,
                        "folder" => $folder,
                        "file" => $file
                    ];
                }
            }
        }
    }
}

?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bucket Storage</title>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: Arial, sans-serif;
        }

        body {
            background: #f1f5f4;
            color: #263b36;
        }

        .container {
            display: flex;
            min-height: 100vh;
        }

        /* SIDEBAR */
        .sidebar {
            width: 250px;
            background: white;
            padding: 25px 18px;
            border-right: 1px solid #e5eae8;
        }

        .logo {
            font-size: 21px;
            font-weight: bold;
            margin-bottom: 30px;
            color: #087f68;
        }

        .create-btn {
            width: 100%;
            padding: 12px;
            border: none;
            background: #087f68;
            color: white;
            border-radius: 7px;
            cursor: pointer;
            margin-bottom: 25px;
        }

        .sidebar h4 {
            font-size: 12px;
            color: #8b9994;
            margin-bottom: 12px;
        }

        .bucket {
            padding: 12px;
            margin-bottom: 7px;
            border-radius: 7px;
            cursor: pointer;
            font-size: 14px;
            display: block;
            text-decoration: none;
            color: inherit;
        }

        .bucket:hover,
        .bucket.active {
            background: #e4f3ef;
            color: #087f68;
        }

        /* CONTENT */
        .main {
            flex: 1;
            padding: 30px;
        }

        .topbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
        }

        .topbar h2 {
            font-size: 23px;
        }

        .search {
            padding: 11px 15px;
            border: 1px solid #dce5e1;
            border-radius: 7px;
            width: 230px;
        }

        .welcome {
            background: white;
            padding: 25px;
            border-radius: 10px;
            margin-bottom: 20px;
        }

        .welcome h3 {
            margin-bottom: 8px;
        }

        .welcome p {
            color: #7d8b86;
            font-size: 14px;
        }

        .file-area {
            background: white;
            min-height: 300px;
            border-radius: 10px;
            padding: 25px;
        }

        .file-area h3 {
            margin-bottom: 15px;
        }

        .empty {
            border: 2px dashed #dce5e1;
            border-radius: 9px;
            padding: 55px 20px;
            text-align: center;
            color: #94a19c;
        }

        @media (max-width: 700px) {
            .sidebar {
                width: 165px;
                padding: 15px 10px;
            }

            .main {
                padding: 15px;
                min-width: 0;
            }

            .topbar {
                align-items: flex-start;
                flex-direction: column;
                gap: 15px;
            }

            .search {
                width: 100%;
            }
        }
    </style>
</head>

<body>

<div class="container">

    <aside class="sidebar">

        <div class="logo">☁ Bucket Storage</div>

        <h4>DAFTAR BUCKET</h4>
    
<form method="POST" style="margin-bottom: 20px;">
    <input type="hidden" name="action" value="create_bucket">

    <input
        type="text"
        name="bucket_name"
        placeholder="Contoh: bucket-keuangan"
        required
        style="width: 100%; padding: 10px; margin-bottom: 8px; box-sizing: border-box;"
    >

    <button
        type="submit"
        style="width: 100%; padding: 10px; background: #198754; color: white; border: none; border-radius: 5px; cursor: pointer;"
    >
        + Tambah Bucket
    </button>
</form>


<?php foreach ($bucketNames as $bucket): ?>
    <div style="margin-bottom: 10px;">
        <a
            href="?bucket=<?= urlencode($bucket) ?>"
            class="bucket <?= $selectedBucket === $bucket ? 'active' : '' ?>"
        >
            <?= htmlspecialchars($bucket) ?>
        </a>

        <form method="POST"
              onsubmit="return confirm('Yakin ingin menghapus bucket ini beserta seluruh isinya?');"
              style="margin: 4px 0 8px 10px;">

            <input type="hidden" name="action" value="delete_bucket">
            <input type="hidden" name="bucket_to_delete"
                   value="<?= htmlspecialchars($bucket) ?>">

            <button type="submit"
                    style="background:#dc3545;color:white;border:none;padding:5px 10px;border-radius:5px;cursor:pointer;">
                Hapus
            </button>
        </form>
    </div>
<?php endforeach; ?>


    </aside>

    <main class="main">

        <div class="topbar">

            <h2>Dashboard</h2>

        </div>

        <div class="welcome">

            <h3>Selamat Datang di Bucket Storage</h3>

            <p>
                Kelola penyimpanan dokumen akademik
                dengan mudah dan terorganisir.
            </p>

        </div>

        
<div class="file-area">

<form method="GET" style="margin-bottom: 25px; display: flex; gap: 10px;">
    <input
        type="text"
        name="q"
        placeholder="Cari nama file..."
        value="<?= htmlspecialchars($searchQuery) ?>"
        style="padding: 12px; width: 300px; border: 1px solid #ddd; border-radius: 7px;"
    >
    <button type="submit">Cari File</button>
    <a href="index.php?bucket=<?= urlencode($selectedBucket) ?>"
       style="padding: 12px; text-decoration: none; background: #eee; border-radius: 7px; color: #333;">
        Reset
    </a>
</form>

<?php if ($searchQuery !== ""): ?>

    <h3>Hasil Pencarian: <?= htmlspecialchars($searchQuery) ?></h3>

    <?php if (count($searchResults) > 0): ?>

        <?php foreach ($searchResults as $result): ?>
            <div style="padding: 12px; margin: 8px 0; background: #f5f5f5; border-radius: 7px;">
                📄 <?= htmlspecialchars($result["file"]) ?>
                <br>
                <small>
                    Bucket: <?= htmlspecialchars($result["bucket"]) ?>
                    | Folder: <?= htmlspecialchars($result["folder"]) ?>
                </small>
            </div>
        <?php endforeach; ?>

    <?php else: ?>
        <p>File tidak ditemukan.</p>
    <?php endif; ?>

<?php endif; ?>


    <h3><?= htmlspecialchars($selectedBucket) ?></h3>

    <?php if ($message !== ""): ?>
        <p style="margin:15px 0; color:#087f68;">
            <?= htmlspecialchars($message) ?>
        </p>
    <?php endif; ?>

    <form method="POST" style="margin:20px 0;">
        <input type="hidden" name="action"
               value="create_folder">
        <input type="hidden" name="bucket" value="<?= htmlspecialchars($selectedBucket) ?>">

        <input type="text"
               name="folder_name"
               placeholder="Contoh: Data_Mahasiswa"
               required
               pattern="[a-zA-Z0-9_-]+"
               style="padding:11px; border:1px solid #ddd;
                      border-radius:7px;">

        <button type="submit"
                style="padding:11px 18px;
                       background:#087f68;
                       color:white; border:none;
                       border-radius:7px; cursor:pointer;">
            + Folder Baru
        </button>
    </form>

    
<h3>Daftar Folder</h3>

<div style="display:flex; gap:12px; flex-wrap:wrap;">

    <?php if (count($folders) > 0): ?>

        <?php foreach ($folders as $folder): ?>

            <a href="?bucket=<?= urlencode($selectedBucket) ?>&folder=<?= urlencode($folder) ?>"
               style="padding:18px; border-radius:8px; min-width:160px;
                      text-decoration:none; color:inherit;
                      background:<?= $viewFolder === $folder ? '#cfe9e1' : '#f1f7f5' ?>;">

                <div style="font-size:25px;">📁</div>

                <p style="margin-top:8px;">
                    <?= htmlspecialchars($folder) ?>
                </p>

            </a>

        <?php endforeach; ?>

    <?php else: ?>

        <p style="color:#999;">
            Belum ada folder.
        </p>

    <?php endif; ?>

</div>

<hr style="margin:25px 0; border:0; border-top:1px solid #eee;">

<h3>Upload File</h3>

<form method="POST"
      enctype="multipart/form-data"
      style="margin:20px 0;">

    <input type="hidden" name="action"
           value="upload_file">

    <input type="hidden" name="bucket"
           value="<?= htmlspecialchars($selectedBucket) ?>">

    <label>Pilih Folder Tujuan:</label>

    <select name="target_folder" required
            style="padding:10px; margin:10px;">

        <?php foreach ($folders as $folder): ?>

            <option value="<?= htmlspecialchars($folder) ?>" <?= $viewFolder === $folder ? 'selected' : '' ?>>
                <?= htmlspecialchars($folder) ?>
            </option>

        <?php endforeach; ?>

    </select>

    <br><br>

    <input type="file" name="file"
           accept=".pdf,.docx,.xlsx,.jpg,.jpeg"
           required>

    <br><br>

    <button type="submit"
            style="padding:11px 18px;
                   background:#087f68;
                   color:white; border:none;
                   border-radius:7px; cursor:pointer;">

        Unggah File
    </button>

</form>

<h3>File dalam Folder</h3>

<p style="color:#777; margin:10px 0;">
    Folder: <?= htmlspecialchars($viewFolder) ?>
</p>

<?php if (count($uploadedFiles) > 0): ?>

    <?php foreach ($uploadedFiles as $file): ?>

        
<div style="padding:12px;
            background:#f1f7f5;
            margin-bottom:8px;
            border-radius:7px;
            display:flex;
            justify-content:space-between;
            align-items:center;">

    <span>📄 <?= htmlspecialchars($file) ?></span>

    <form method="POST"
          onsubmit="return confirm('Yakin ingin menghapus file ini?');"
          style="margin:0;">

        <input type="hidden" name="action" value="delete_file">
        <input type="hidden" name="bucket" value="<?= htmlspecialchars($selectedBucket) ?>">

        <input type="hidden" name="file_name"
               value="<?= htmlspecialchars($file) ?>">

        <input type="hidden" name="target_folder"
               value="<?= htmlspecialchars($viewFolder) ?>">

        <button type="submit"
                style="background:#dc3545;
                       color:white;
                       border:none;
                       padding:6px 12px;
                       border-radius:5px;
                       cursor:pointer;">
            Hapus
        </button>
    </form>
</div>


    <?php endforeach; ?>

<?php else: ?>

    <p style="color:#999;">
        Belum ada file di folder ini.
    </p>

<?php endif; ?>

    </div>

</div>  
    </main>

</div>

</body>
</html>
