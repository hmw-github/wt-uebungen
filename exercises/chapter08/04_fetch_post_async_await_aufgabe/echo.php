<?php
/*
    ÜBUNG 4: FETCH MIT POST UND ASYNC/AWAIT - SERVERTEIL
    (Kapitel 8.4/8.6 - Fetch API / async/await)

    Aufgabenstellung:
    Dieses Skript soll einen JSON-Request-Body der Form
    {"titel": "...", "jahr": ...} entgegennehmen und eine JSON-Bestätigung
    zurücksenden.

    TODO 1: Die als JSON gesendeten Daten (titel, jahr) stehen im Skript als
            PHP-Array zur Verfügung.
    TODO 2: Die Antwort ist als JSON gekennzeichnet (Content-Type
            application/json) und hat die Form
            {"status":"ok","titel":"...","jahr":...}, mit den empfangenen
            Werten.
*/

// TODO 1: gesendete JSON-Daten als PHP-Array bereitstellen  
// JSON string => stdClass Objekt oder PHP-Array umwandeln
// hier: PHP-Array 
// {"status":"ok","titel":"...","jahr":...} => [ "status" => "ok", "titel" => "...", "jahr" => "..." ]
$body = file_get_contents("php://input");
$projektIdeeArray = json_decode($body, true);

// TODO 2: als JSON gekennzeichnete Bestätigung zurückgeben
header('Content-Type: application/json');
echo json_encode($projektIdeeArray);