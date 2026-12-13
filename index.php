<?php
try {
    require_once __DIR__ . '/app/bootstrap.php';
    $page = inputText($_GET, 'page');
    if ($page === '') { $page = 'login-warga'; }
    $publicPages = ['login-warga', 'login-pengurus', 'regist-warga', 'regist-pengurus'];
    $privatePages = ['home-warga', 'home-pengurus', 'lap-buat-warga', 'lap-saya-warga', 'lap-daftar-pengurus', 'lap-detail-pengurus', 'profil-warga', 'profil-pengurus', 'tentang-warga', 'tentang-pengurus', 'logout', 'foto'];
    if (!in_array($page, array_merge($publicPages, $privatePages), true)) { throw new RuntimeException('Halaman tidak ditemukan.', 404); }
    $errorMessage = '';
    $successMessage = $_SESSION['flash'] ?? '';
    unset($_SESSION['flash']);
    $old = [];
    if (in_array($page, $publicPages, true)) {
        requireMethod(['GET', 'POST']);
        if ($page === 'regist-pengurus' && $_SERVER['REQUEST_METHOD'] === 'POST') { throw new RuntimeException('Pendaftaran pengurus tidak tersedia untuk umum.', 403); }
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $old = $_POST;
            unset($old['password']);
            try {
                checkCsrf();
                $auth = new AuthController(new UserModel(Database::connect()));
                if ($page === 'regist-warga') {
                    $auth->register($_POST);
                    $_SESSION['flash'] = 'Pendaftaran berhasil. Silakan login.';
                    redirectTo('index.php?page=login-warga');
                }
                $data = $_POST;
                $data['role'] = $page === 'login-pengurus' ? 'pengurus' : 'warga';
                $user = $auth->login($data);
                redirectTo('index.php?page=home-' . $user['role']);
            } catch (RuntimeException $error) {
                if ($error instanceof PDOException || $error->getCode() >= 500) { throw $error; }
                http_response_code($error->getCode() ?: 422);
                $errorMessage = $error->getMessage();
            }
        }
        require __DIR__ . '/app/Views/' . $page . '.php';
        exit;
    }
    if (empty($_SESSION['id_user'])) { redirectTo('index.php?page=login-warga'); }
    $db = Database::connect();
    $auth = new AuthController(new UserModel($db));
    $user = $auth->user();
    $controller = new LaporanController(new LaporanModel($db));
    if ($page === 'logout') {
        requireMethod(['POST']); checkCsrf(); $auth->logout(); redirectTo('index.php?page=login-warga');
    }
    if ($page === 'foto') {
        requireMethod(['GET']); $controller->foto($_GET['id'] ?? '', $_GET['foto'] ?? '', $user);
    }
    if (substr($page, -5) === 'warga') { requireRole($user, 'warga'); }
    if (substr($page, -8) === 'pengurus') { requireRole($user, 'pengurus'); }
    $canPost = $page === 'lap-buat-warga' || $page === 'lap-detail-pengurus' || strpos($page, 'profil-') === 0;
    requireMethod($canPost ? ['GET', 'POST'] : ['GET']);
    if ($page === 'lap-buat-warga') { $kategori = $controller->kategori(); }
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $old = $_POST;
        try {
            checkCsrf();
            if ($page === 'lap-buat-warga') {
                if (inputText($_POST, 'konfirmasi') !== '1') { throw new RuntimeException('Centang konfirmasi pemeriksaan laporan.', 422); }
                $id = $controller->create($user, $_POST, $_FILES);
                $_SESSION['flash'] = 'Laporan berhasil dikirim.';
                redirectTo('index.php?page=lap-saya-warga&id=' . $id);
            }
            if ($page === 'lap-detail-pengurus') {
                $controller->updateStatus($_GET['id'] ?? '', $user, $_POST);
                $_SESSION['flash'] = 'Status berhasil diperbarui.';
                redirectTo('index.php?page=lap-detail-pengurus&id=' . positiveId($_GET['id']));
            }
            $auth->profile($user, $_POST);
            $_SESSION['flash'] = 'Profil berhasil diperbarui.';
            redirectTo('index.php?page=' . $page);
        } catch (RuntimeException $error) {
            if ($error instanceof PDOException || $error->getCode() >= 500) { throw $error; }
            http_response_code($error->getCode() ?: 422);
            $errorMessage = $error->getMessage();
        }
    }
    if ($page === 'lap-saya-warga' || $page === 'lap-daftar-pengurus') {
        $daftar = $controller->daftar($user);
        if ($page === 'lap-saya-warga') {
            $laporan = null;
            if (isset($_GET['id'])) { $laporan = $controller->detail($_GET['id'], $user); }
            elseif ($daftar) { $laporan = $controller->detail($daftar[0]['id_laporan'], $user); }
        }
    }
    if ($page === 'lap-detail-pengurus') { $laporan = $controller->detail($_GET['id'] ?? '', $user); }
    if (strpos($page, 'profil-') === 0 && !$old) { $old = $user; }
    require __DIR__ . '/app/Views/' . $page . '.php';
} catch (Throwable $error) {
    $status = $error instanceof RuntimeException && !($error instanceof PDOException) ? (int) $error->getCode() : 500;
    if ($status < 400 || $status > 599) { $status = 500; }
    if ($status === 500) { error_log((string) $error); }
    http_response_code($status);
    $message = $status === 500 ? 'Terjadi kesalahan server. Periksa konfigurasi database dan log PHP.' : $error->getMessage();
    require __DIR__ . '/app/Views/error.php';
}
