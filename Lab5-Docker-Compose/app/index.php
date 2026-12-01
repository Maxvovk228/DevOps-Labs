<?php
require 'config.php';

$conn->query("CREATE TABLE IF NOT EXISTS messages (
    id INT AUTO_INCREMENT PRIMARY KEY,
    text VARCHAR(255) NOT NULL
)");

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $message = trim($_POST["message"] ?? "");

    if ($message !== "") {
        $stmt = $conn->prepare("INSERT INTO messages (text) VALUES (?)");
        $stmt->bind_param("s", $message);
        $stmt->execute();
        $stmt->close();

        header("Location: /");
        exit;
    }
}

$result = $conn->query("SELECT * FROM messages ORDER BY id DESC");
?>

<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <title>LEMP Docker App</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            max-width: 700px;
            margin: 50px auto;
            padding: 20px;
            background: #f5f5f5;
        }
        h1 { color: #333; }
        form { display: flex; gap: 10px; }
        input[type="text"] {
            flex: 1;
            padding: 12px;
        }
        button {
            padding: 12px 20px;
            background: #2563eb;
            color: white;
            border: none;
            cursor: pointer;
        }
        .msg {
            background: white;
            padding: 15px;
            margin-top: 10px;
            border-radius: 6px;
        }
    </style>
</head>
<body>

<h1>LEMP Stack Web App</h1>
<p>Docker Compose + Nginx + PHP + MySQL</p>

<form method="POST">
    <input type="text" name="message"
           placeholder="Введіть повідомлення"
           maxlength="255" required>
    <button type="submit">Надіслати</button>
</form>

<h2>Збережені повідомлення:</h2>

<?php while ($row = $result->fetch_assoc()): ?>
    <div class="msg">
        <?= htmlspecialchars($row["text"], ENT_QUOTES, "UTF-8") ?>
    </div>
<?php endwhile; ?>

</body>
</html>
