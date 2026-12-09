<?php

session_start();
if (isset($_SESSION['namen'])) {
    $namen = $_SESSION['namen'];
} else {
    // Namen aus csv-Datei einlesen
    if (($handle = fopen("namen.csv", "r")) !== FALSE) {
        while (($data = fgetcsv($handle, 1000, ";")) !== FALSE) {
            if (count($data) == 4) {
                $namen[] = $data[1];
            }
        }
        fclose($handle);
    }
    $namen = array_unique($namen);
    sort($namen);
    $_SESSION['namen'] = $namen;
}

// Präfix aus der URL lesen
$praefix = $_REQUEST["praefix"];
$hinweis = "";

if ($praefix !== "") {
    // Hinweise aus dem Namensarray finden
    $praefix = strtolower($praefix);
    foreach($namen as $name) {
        $n = strtolower($name);
        if (strpos($n, $praefix) === 0) {
            if ($hinweis === "") {
                $hinweis = $name;
            } else {
                $hinweis .= ", $name";
            }
        }
    }
}

echo $hinweis === "" ? "kein Treffer!" : $hinweis;