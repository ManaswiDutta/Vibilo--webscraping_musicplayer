<?php
// Database connection
$servername = "localhost";
$username = "root"; // change if needed
$password = "";     // change if needed
$dbname = "vibilo";

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
  die("Connection failed: " . $conn->connect_error);
}

$songs = [];
$message = "";
$autoplayPath = null;
$title = "";
$artist = "";

if (isset($_GET['q'])) {
    $q = $conn->real_escape_string($_GET['q']);
    $sql = "SELECT * FROM songs WHERE title LIKE '%$q%' OR artist LIKE '%$q%' OR album LIKE '%$q%'";
    $result = $conn->query($sql);

    if ($result->num_rows > 0) {
        while($row = $result->fetch_assoc()) {
            $songs[] = $row;
        }
    } else {
        // Song not found, call Python to fetch with spotDL
        $query = escapeshellarg($_GET['q']);
        $output = shell_exec("python fetch_songs2.py $query 2>&1");

        // Scan songs folder for newest file
        $files = glob("songs/*/*/*.mp3"); // now nested by artist/album
        if ($files) {
            usort($files, function($a, $b) { return filemtime($a) <=> filemtime($b); });
            $latest = end($files);

            // Extract metadata from path
            $basename = basename($latest, ".mp3"); // Title
            $parts = explode(DIRECTORY_SEPARATOR, $latest);
            $count = count($parts);
            $title = $basename;
            $album = ($count >= 3) ? $parts[$count - 2] : "";
            $artist = ($count >= 4) ? $parts[$count - 3] : "Unknown";

            // Insert into DB
            $stmt = $conn->prepare("INSERT INTO songs (title, artist, album, file_path, source) VALUES (?, ?, ?, ?, 'spotify')");
            $stmt->bind_param("ssss", $title, $artist, $album, $latest);
            $stmt->execute();

            // Add to songs array so it displays immediately
            $songs[] = [
                "title" => $title,
                "artist" => $artist,
                "album" => $album,
                "file_path" => $latest
            ];

            $message = "Song not found locally. Downloaded and added from Spotify.";
            $autoplayPath = $latest;
        } else {
            $message = "Could not fetch the song from Spotify.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Vibilo</title>
    <link rel=stylesheet href="style.css">
</head>
<body>

<header>
  <h1>Vibilo</h1>
  <p>Your vibes, your music.</p>
</header>

<div class="search-box">
  <form method="GET">
    <input type="text" name="q" placeholder="Search for songs, artists, or albums..." required>
    <button type="submit">Search</button>
  </form>
</div>

<?php if ($message): ?>
  <div class="message"><?= htmlspecialchars($message) ?></div>
<?php endif; ?>

<?php if ($autoplayPath): ?>
  <div class="player">
    <p>Now playing: <?= htmlspecialchars($title) ?> by <?= htmlspecialchars($artist) ?></p>
    <audio controls autoplay>
      <source src="<?= htmlspecialchars($autoplayPath) ?>" type="audio/mpeg">
      Your browser does not support the audio element.
    </audio>
  </div>
<?php endif; ?>

<div class="songs">
  <?php if (!empty($songs)): ?>
    <?php foreach ($songs as $song): ?>
      <div class="song">
        <div class="song-info">
          <div class="song-title"><?= htmlspecialchars($song['title']) ?></div>
          <div class="song-artist"><?= htmlspecialchars($song['artist']) ?> - <?= htmlspecialchars($song['album']) ?></div>
        </div>
        <a href="<?= htmlspecialchars($song['file_path']) ?>" target="_blank">
          <button class="play-btn">▶</button>
        </a>
      </div>
    <?php endforeach; ?>
  <?php elseif (isset($_GET['q'])): ?>
    <p style="text-align:center;">No results found for "<?= htmlspecialchars($_GET['q']) ?>"</p>
  <?php endif; ?>
</div>

</body>
</html>
