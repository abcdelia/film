<?php
include 'koneksi.php';

// Tampilkan pesan sukses atau error
if(isset($_GET['tambah']) && $_GET['tambah'] == 'sukses') {
    $message = 'Film berhasil ditambahkan!';
    $messageClass = 'success';
}
if(isset($_GET['ubah_status']) && $_GET['ubah_status'] == 'sukses') {
    $message = 'Status film berhasil diubah!';
    $messageClass = 'success';
}
if(isset($_GET['hapus']) && $_GET['hapus'] == 'sukses') {
    $message = 'Film berhasil dihapus!';
    $messageClass = 'success';
}
if(isset($_GET['error'])) {
    $message = $_GET['error'];
    $messageClass = 'error';
}

if(isset($_POST['simpan'])){
    $nama_film = $_POST['nama_film'];
    $genre = $_POST['genre'];
    $sutradara = $_POST['sutradara'];
    $durasi = $_POST['durasi'];
    $sinopsis = $_POST['sinopsis'];
    $status = $_POST['status'];
    
    // Upload poster
    $poster = '';
    if(isset($_FILES['poster']) && $_FILES['poster']['error'] == 0) {
        $target_dir = "uploads/";
        if(!is_dir($target_dir)) {
            mkdir($target_dir, 0777, true);
        }
        
        $file_extension = pathinfo($_FILES['poster']['name'], PATHINFO_EXTENSION);
        $file_name = uniqid() . '.' . $file_extension;
        $target_file = $target_dir . $file_name;
        
        // Check if image file is a actual image
        $check = getimagesize($_FILES['poster']['tmp_name']);
        if($check !== false) {
            if(move_uploaded_file($_FILES['poster']['tmp_name'], $target_file)) {
                $poster = $target_file;
            } else {
                header("location:index.php?error=Gagal mengupload poster");
                exit();
            }
        } else {
            header("location:index.php?error=File bukan gambar");
            exit();
        }
    }
    
    // Gunakan prepared statement untuk menghindari SQL injection
    $stmt = mysqli_prepare($koneksi, "INSERT INTO film (nama_film, genre, sutradara, durasi, poster, sinopsis, status) VALUES (?, ?, ?, ?, ?, ?, ?)");
    mysqli_stmt_bind_param($stmt, 'sssssss', $nama_film, $genre, $sutradara, $durasi, $poster, $sinopsis, $status);
    
    if(mysqli_stmt_execute($stmt)){
        header("location:index.php?tambah=sukses");
        exit();
    } else {
        header("location:index.php?error=" . urlencode(mysqli_error($koneksi)));
        exit();
    }
}

if(isset($_POST['update'])){
    $id_film = $_POST['id_film'];
    $new_status = ($_POST['current_status'] == 'Upcoming') ? 'Now_Playing' : 'Upcoming';
    
    // Gunakan prepared statement
    $stmt = mysqli_prepare($koneksi, "UPDATE film SET status = ? WHERE id_film = ?");
    mysqli_stmt_bind_param($stmt, 'si', $new_status, $id_film);
    
    if(mysqli_stmt_execute($stmt)){
        header("location:index.php?ubah_status=sukses");
        exit();
    } else {
        header("location:index.php?error=" . urlencode(mysqli_error($koneksi)));
        exit();
    }
}

if(isset($_POST['delete'])){
    $id_film = $_POST['id_film'];
    
    // Hapus file poster jika ada
    $result = mysqli_query($koneksi, "SELECT poster FROM film WHERE id_film = $id_film");
    if($result && $film = mysqli_fetch_assoc($result)) {
        if(!empty($film['poster']) && file_exists($film['poster'])) {
            unlink($film['poster']);
        }
    }
    
    // Gunakan prepared statement
    $stmt = mysqli_prepare($koneksi, "DELETE FROM film WHERE id_film = ?");
    mysqli_stmt_bind_param($stmt, 'i', $id_film);
    
    if(mysqli_stmt_execute($stmt)){
        header("location:index.php?hapus=sukses");
        exit();
    } else {
        header("location:index.php?error=" . urlencode(mysqli_error($koneksi)));
        exit();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="style.css">
    <title>Film App</title>
</head>
<body>
    <h1>FILM APP</h1>

    <?php if(isset($message)): ?>
        <div class="message <?= $messageClass ?>"><?= $message ?></div>
    <?php endif; ?>

    <div class="tambah">
        <form action="" method="post" enctype="multipart/form-data">
            <label for="nama_film">Nama Film</label>
            <label for="genre">Genre</label>
            <input type="text" name="nama_film" placeholder="Nama Film" required>
            <input type="text" name="genre" placeholder="Genre" required>
            
            <label for="sutradara">Sutradara</label>
            <label for="durasi">Durasi</label>
            <input type="text" name="sutradara" placeholder="Sutradara" required>
            <input type="text" name="durasi" placeholder="HH:MM:SS" required>
            
            <label for="poster">Poster Film</label>
            <label for="status">Status</label>
            <input type="file" name="poster" accept="image/*" required>
            <select name="status" required>
                <option value="">Pilih Status</option>
                <option value="Upcoming">Upcoming</option>
                <option value="Now_Playing">Now_Playing</option>
            </select>
            
            <label for="sinopsis">Sinopsis</label>
            <textarea name="sinopsis" placeholder="Sinopsis" required></textarea>
            
            <button type="submit" name="simpan">Simpan</button>
        </form>
    </div>

    <div class="search">
        <form action="" method="get">
            <input type="search" class="searchbar" name="search" id="search" placeholder="Cari film...">
        </form>
    </div>

    <?php
        if(isset($_GET['search'])){
            $key = $_GET['search'];
            // Gunakan prepared statement untuk pencarian
            $stmt = mysqli_prepare($koneksi, "SELECT * FROM film WHERE nama_film LIKE ? OR genre LIKE ? OR sutradara LIKE ?");
            $search_param = "%$key%";
            mysqli_stmt_bind_param($stmt, 'sss', $search_param, $search_param, $search_param);
            mysqli_stmt_execute($stmt);
            $search = mysqli_stmt_get_result($stmt);

            if(mysqli_num_rows($search) > 0){
                echo '<div class="main"><div class="blm"><h2>HASIL PENCARIAN</h2><div class="set">';
                while($film = mysqli_fetch_assoc($search)) {
                    echo "<div class='film'>
                            <img src='{$film['poster']}' alt='{$film['nama_film']}'>
                            <p><strong>Nama Film:</strong> {$film['nama_film']}</p>
                            <p><strong>Genre:</strong> {$film['genre']}</p>
                            <p><strong>Sutradara:</strong> {$film['sutradara']}</p>
                            <p><strong>Durasi:</strong> {$film['durasi']}</p>
                            <p><strong>Sinopsis:</strong> {$film['sinopsis']}</p>
                            <p><strong>Status:</strong> {$film['status']}</p>
                          </div>";
                }
                echo '</div></div></div>';
            } else {
                echo '<div class="message error">Tidak ada hasil ditemukan untuk: "' . htmlspecialchars($key) . '"</div>';
            }
        }
    ?>

    <div class="main">
        <div class="blm">
            <h2>UPCOMING FILMS</h2>
            <div class="set">
                <?php
                    $result = mysqli_query($koneksi, "SELECT * FROM film WHERE status = 'Upcoming'");
                    while($film = mysqli_fetch_assoc($result)) {
                ?>
                <div class="film">
                    <img src="<?= $film['poster']; ?>" alt="<?= $film['nama_film']; ?>">
                    <p><strong>Nama Film:</strong> <?= $film['nama_film']; ?></p>
                    <p><strong>Genre:</strong> <?= $film['genre']; ?></p>
                    <p><strong>Sutradara:</strong> <?= $film['sutradara']; ?></p>
                    <p><strong>Durasi:</strong> <?= $film['durasi']; ?></p>
                    <p><strong>Sinopsis:</strong> <?= $film['sinopsis']; ?></p>
                    <p><strong>Status:</strong> <?= $film['status']; ?></p>
                    <div class="btn">
                        <form action="" method="post">
                            <input type="hidden" name="id_film" value="<?= $film['id_film']; ?>">
                            <input type="hidden" name="current_status" value="<?= $film['status']; ?>">
                            <button type="submit" name="update" class="s">Ubah ke Now_Playing</button>
                            <button type="submit" name="delete" class="h">Hapus</button>
                        </form>
                    </div>
                </div>
                <?php } ?>
            </div>
        </div>
        <div class="sdh">
            <h2>NOW PLAYING FILMS</h2>
            <div class="set">
                <?php
                    $result = mysqli_query($koneksi, "SELECT * FROM film WHERE status = 'Now_Playing'");
                    while($film = mysqli_fetch_assoc($result)) {
                ?>
                <div class="film">
                    <img src="<?= $film['poster']; ?>" alt="<?= $film['nama_film']; ?>">
                    <p><strong>Nama Film:</strong> <?= $film['nama_film']; ?></p>
                    <p><strong>Genre:</strong> <?= $film['genre']; ?></p>
                    <p><strong>Sutradara:</strong> <?= $film['sutradara']; ?></p>
                    <p><strong>Durasi:</strong> <?= $film['durasi']; ?></p>
                    <p><strong>Sinopsis:</strong> <?= $film['sinopsis']; ?></p>
                    <p><strong>Status:</strong> <?= $film['status']; ?></p>
                    <div class="btn">
                        <form action="" method="post">
                            <input type="hidden" name="id_film" value="<?= $film['id_film']; ?>">
                            <input type="hidden" name="current_status" value="<?= $film['status']; ?>">
                            <button type="submit" name="update" class="s">Ubah ke Upcoming</button>
                            <button type="submit" name="delete" class="h">Hapus</button>
                        </form>
                    </div>
                </div>
                <?php } ?>
            </div>
        </div>
    </div>
</body>
</html>