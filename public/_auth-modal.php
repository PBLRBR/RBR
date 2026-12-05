    <link rel="stylesheet" href="/css/password-visibility.css?v=<?= filemtime(__DIR__ . '/css/password-visibility.css') ?>">
    <script defer src="/js/password-visibility.js?v=<?= filemtime(__DIR__ . '/js/password-visibility.js') ?>"></script>
    <!-- popup masuk / daftar (dibuka lewat ?auth=login atau ?auth=register) -->
    <div class="modal-overlay" id="modal-auth">
        <div class="modal-box">
            <button type="button" class="modal-close" id="close-modal">&times;</button>
            <div class="modal-tabs">
                <button type="button" class="tab-btn active" id="tab-login-btn">Masuk</button>
                <button type="button" class="tab-btn" id="tab-register-btn">Daftar</button>
            </div>

            <!-- form masuk -->
            <form method="post" id="form-login" class="auth-form active">
                <p class="auth-warning" id="login-warning" role="alert" hidden></p>
                <div class="form-group">
                    <label for="login-identifier">Email atau Nomor Telepon</label>
                    <input id="login-identifier" name="identifier" type="text" autocomplete="username" placeholder="contoh: budi@ratna.org" required>
                </div>
                <div class="form-group">
                    <label for="login-password">Password</label>
                    <input id="login-password" name="password" type="password" autocomplete="current-password" data-password-field placeholder="Masukkan password Anda" required>
                </div>
                <button type="submit" class="btn-primary full-width">Masuk</button>
                <p><a href="/lupa-password.php">Lupa password?</a></p>
            </form>

            <!-- form daftar -->
            <form method="post" id="form-register" class="auth-form">
                <p class="auth-warning" id="register-warning" role="alert" aria-live="polite" hidden></p>
                <div class="form-group"><label for="register-name">Nama Lengkap</label><input id="register-name" name="nama" type="text" autocomplete="name" placeholder="Nama lengkap" required></div>
                <div class="form-group"><label for="register-email">Email</label><input id="register-email" name="email" type="email" autocomplete="email" placeholder="budi@ratna.org" required></div>
                <div class="form-group"><label for="register-phone">Nomor WhatsApp</label><input id="register-phone" name="no_hp" type="tel" autocomplete="tel" data-simart-phone inputmode="tel" placeholder="0812XXXXXXXX" maxlength="16" required></div>
                <div class="form-group"><label for="register-password">Password</label><input id="register-password" name="password" type="password" autocomplete="new-password" data-password-field placeholder="Minimal 8 karakter" required></div>
                <button type="submit" class="btn-primary full-width">Daftar Akun</button>
            </form>
        </div>
    </div>
