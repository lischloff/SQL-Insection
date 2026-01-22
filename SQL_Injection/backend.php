<?php
// Startet die Session
session_start();

define('SESSION_TIMEOUT', 1 * 60); //1 Minute time-Out

// Prüft, ob die Session zu lange inaktiv war
if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity'] > SESSION_TIMEOUT)) {

    // Session-Daten löschen
    session_unset();
    session_destroy();

    // Hinweis anzeigen und zum Login weiterleiten
    echo "<script>
            alert('Session abgelaufen. Bitte erneut einloggen.');
            window.location.href='frontend.php';
          </script>";
    exit;
}

// Aktualisiert den Zeitstempel der letzten Aktivität
$_SESSION['last_activity'] = time();

// Prüft, ob der Benutzer eingeloggt ist
if (!isset($_SESSION['logged_in'])) {

    // Zugriff verweigern und zum Login leiten
    echo "<script>
            alert('Zugriff verweigert! Bitte zuerst einloggen.');
            window.location.href='frontend.php';
          </script>";
    exit;
}

// Datenbank-Klasse einbinden
include "database.php";

// Verbindung zur Datenbank herstellen
$conn = database::dbConnection();

// Alle Benutzer auslesen
$result = $conn->query("SELECT * FROM user");

// ===============================
// AUSGABE AUFBEREITEN
// ===============================
$out = "";

// Falls die Abfrage erfolgreich war
if ($result) {
    while ($row = $result->fetch_assoc()) {

        // Schutz vor XSS durch HTML-Escaping
        $id = htmlspecialchars($row['id']);
        $name = htmlspecialchars($row['name']);
        $pass_hash = htmlspecialchars($row['password']);

        // Ausgabe zusammensetzen
        $out .= "ID: $id || Name: $name || Hash: $pass_hash<br>";
    }
}

// Datenbankverbindung schließen
$conn->close();
?>


<!DOCTYPE html>
<html lang="de">
<head>
    <title>SQL-Injections BACKEND</title>
</head>
<body>
    <h1>Backend Bereich</h1>
    <p>Datenübersicht:</p>
    <?= $out ?>
</body>
</html>