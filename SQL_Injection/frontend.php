<?php
include 'database.php';

// Startet eine PHP-Session
session_start();

// Aufbau der Datenbankverbindung
$conn = database::dbConnection();


// Erstellt ein CSRF-Token, falls noch keines existiert
function generate_csrf_token() {
    if (empty($_SESSION['csrf_token'])) {
        // Erzeugt ein kryptografisch sicheres Zufalls-Token
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

// Prüft, ob das übergebene Token mit dem Session-Token übereinstimmt
function verify_csrf_token($token) {
    return isset($_SESSION['csrf_token']) 
        && hash_equals($_SESSION['csrf_token'], (string)$token);
}

// Token für das Formular generieren
$csrf_token = generate_csrf_token();


if (isset($_POST['submit_insert'])) {

    // CSRF-Token überprüfen
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        die('Ungültiges CSRF-Token.');
    }

    // Benutzereingaben aus dem Formular holen
    $name = $_POST['Name'] ?? '';

    // Passwort sicher hashen
    $passwordHash = password_hash($_POST['Passwort'] ?? '', PASSWORD_DEFAULT);

    // Prepared Statement gegen SQL-Injection
    $stmt = $conn->prepare("INSERT INTO user (name, password) VALUES (?, ?)");
    $stmt->bind_param("ss", $name, $passwordHash);
    $stmt->execute();
    $stmt->close();

    // Erfolgsmeldung
    echo "Daten wurden gespeichert!";
}

if (isset($_POST['submit_login'])) {

    // CSRF-Token prüfen
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        die('Ungültiges CSRF-Token.');
    }

    // Formulardaten auslesen
    $name = $_POST['Name'] ?? '';
    $pass = $_POST['Passwort'] ?? '';

    // Passwort-Hash des Benutzers aus der DB holen
    $stmt = $conn->prepare("SELECT password FROM user WHERE name = ? LIMIT 1");
    $stmt->bind_param("s", $name);
    $stmt->execute();
    $stmt->bind_result($hash);

    // Prüfen, ob Benutzer existiert und Passwort korrekt ist
    if ($stmt->fetch() && password_verify($pass, $hash)) {

        // Session-ID erneuern (Schutz vor Session-Fixation)
        session_regenerate_id(true);

        // Login-Status setzen
        $_SESSION['logged_in'] = true; // Wird in backend.php geprüft
        // Weiterleitung ins Backend
        header("Location: backend.php");
        exit;
    } else {
        echo "Passwort oder User-Name falsch";
    }

    $stmt->close();
}

// Alle Benutzer aus der Datenbank abfragen
$result = $conn->query("SELECT * FROM user");

// Ausgabe-String vorbereiten
$out = "";

// Datensätze durchlaufen
while ($row = $result->fetch_assoc()) {

    // HTML-Escaping zum Schutz vor XSS
    $id = htmlspecialchars($row["id"]);
    $name = htmlspecialchars($row["name"]);
    $pass_hash = htmlspecialchars($row["password"]);

    // Ausgabe zusammenbauen
    $out .= "ID: $id || Name: $name || Hash: $pass_hash<br>";
}

// Datenbankverbindung schließen
$conn->close();
?>

<!DOCTYPE html>
<html lang="de">
<head>
    <title>SQL-Injections</title>
</head>
<body>

<h1>Test-Seite SQL Injections</h1>

<h2>Insert</h2>
<form action="frontend.php" method="post">
    <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
    <input type="text" name="Name" placeholder="Name" required><br>
    <input type="password" name="Passwort" placeholder="Passwort" required><br>
    <input type="submit" name="submit_insert" value="Insert">
</form>

<hr>

<h2>Login</h2>
<form action="frontend.php" method="post">
    <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
    <input type="text" name="Name" placeholder="Name" required><br>
    <input type="password" name="Passwort" placeholder="Passwort" required><br>
    <input type="submit" name="submit_login" value="Login">
</form>

<hr>

<h2>Output</h2>
<?= $out ?>

</body>
</html>