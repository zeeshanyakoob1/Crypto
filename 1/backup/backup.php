<?php
include 'header.php';
include 'sidebar.php';
include 'topbar.php';

/* ================= DB ================= */
$host = 'localhost';
$user = 'root';
$password = '';
$database = 'crypt';

$conn = new mysqli($host, $user, $password, $database);
if ($conn->connect_error) {
    die("DB Connection Failed");
}

date_default_timezone_set('Asia/Kolkata');

/* ================= PATHS ================= */
$rootPath  = realpath(__DIR__);              // 🔥 FIXED
$backupDir = $rootPath . DIRECTORY_SEPARATOR . 'backup';

$message = '';
$error   = '';

/* ================= FUNCTIONS ================= */

if (!function_exists('backupDatabase')) {
    function backupDatabase($conn, $file) {
        $tables = [];
        $res = $conn->query("SHOW TABLES");
        while ($row = $res->fetch_row()) {
            $tables[] = $row[0];
        }

        $sql = "SET FOREIGN_KEY_CHECKS=0;\n\n";

        foreach ($tables as $table) {
            $res = $conn->query("SHOW CREATE TABLE `$table`");
            $row = $res->fetch_row();
            $sql .= "DROP TABLE IF EXISTS `$table`;\n";
            $sql .= $row[1] . ";\n\n";

            $res = $conn->query("SELECT * FROM `$table`");
            while ($r = $res->fetch_assoc()) {
                $cols = array_map(fn($v) => "`$v`", array_keys($r));
                $vals = array_map(fn($v) => "'" . $conn->real_escape_string($v) . "'", array_values($r));
                $sql .= "INSERT INTO `$table` (" . implode(',', $cols) . ") VALUES (" . implode(',', $vals) . ");\n";
            }
            $sql .= "\n";
        }

        $sql .= "SET FOREIGN_KEY_CHECKS=1;";
        file_put_contents($file, $sql);
    }
}

if (!function_exists('zipProject')) {
    function zipProject($source, $zipFile) {
        $zip = new ZipArchive();
        $zip->open($zipFile, ZipArchive::CREATE | ZipArchive::OVERWRITE);

        $files = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($source, RecursiveDirectoryIterator::SKIP_DOTS),
            RecursiveIteratorIterator::SELF_FIRST
        );

        foreach ($files as $file) {
            $path = $file->getRealPath();

            // Skip backup folder itself
            if (strpos($path, realpath($source . '/backup')) === 0) continue;

            $local = str_replace($source . DIRECTORY_SEPARATOR, '', $path);

            if ($file->isDir()) {
                $zip->addEmptyDir($local);
            } else {
                $zip->addFile($path, $local);
            }
        }
        $zip->close();
    }
}

/* ================= TAKE BACKUP ================= */

if (isset($_POST['take_backup'])) {

    if (!is_dir($backupDir)) {
        mkdir($backupDir, 0755, true);
    }

    $time = date('Y-m-d_H-i-s');

    $sqlTemp = $rootPath . DIRECTORY_SEPARATOR . "__db_backup_$time.sql";
    $zipFile = $backupDir . DIRECTORY_SEPARATOR . "full_backup_$time.zip";

    backupDatabase($conn, $sqlTemp);
    zipProject($rootPath, $zipFile);
    unlink($sqlTemp);

    if (file_exists($zipFile) && filesize($zipFile) > 1000) {
        $message = "Backup completed successfully.";
    } else {
        $error = "Backup failed (ZIP empty).";
    }
}

/* ================= IMPORT DB ================= */

if (isset($_POST['import_db'])) {
    if (!empty($_FILES['sql_file']['name'])) {
        $sql = file_get_contents($_FILES['sql_file']['tmp_name']);

        if ($conn->multi_query($sql)) {
            do {} while ($conn->more_results() && $conn->next_result());
            $message = "Database imported successfully.";
        } else {
            $error = "Database import failed.";
        }
    } else {
        $error = "Please select a SQL file.";
    }
}
?>

<main class="main-content">
    <h4 class="mb-3">Backup & Restore</h4>

    <?php if ($message): ?>
        <div class="alert alert-success"><?= $message ?></div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="alert alert-danger"><?= $error ?></div>
    <?php endif; ?>

    <div class="card">
        <div class="card-body">

            <form method="post" class="mb-3">
                <button type="submit" name="take_backup" class="btn btn-primary btn-sm">
                    Take Full Backup
                </button>
            </form>

            <hr>

            <form method="post" enctype="multipart/form-data">
                <div class="row g-2">
                    <div class="col-md-6">
                        <input type="file" name="sql_file" class="form-control form-control-sm" accept=".sql">
                    </div>
                    <div class="col-md-3">
                        <button type="submit" name="import_db" class="btn btn-primary btn-sm">
                            Import Database
                        </button>
                    </div>
                </div>
            </form>

        </div>
    </div>
</main>

<?php include 'footer.php'; ?>
