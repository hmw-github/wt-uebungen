<?php
    // Zeitzone für Datumsfunktionen setzen
    date_default_timezone_set('Europe/Berlin');

    /**
     * Infos zur Datumsverarbeitung:
     * Format  von <input type="date“>: yyyy-mm-dd, z.B. "2026-12-03"
     * Tagesdatum: $today = strtotime('today'); => UNIX-Zeitstempel
     * Umwandlung Abreise-datum in Timestamp für Vergleich: $abreiseTS = strtotime($abreise);
     */

    /**
     * Hilfsfunktionen
     */
    
    /**
     * Liefert true, wenn $d im Format "YYYY-MM-DD" ist und ein gültiges Datum darstellt.
     */
    function is_valid_date(string $d): bool {
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $d)) {
            return false;
        }
        [$y, $m, $day] = array_map('intval', explode('-', $d));
        return checkdate($m, $day, $y);
    }

    /**
     * Liefert true, wenn $email eine gültige E-Mail-Adresse darstellt.
     */
    function is_valid_email(string $email) {
        return filter_var($email, FILTER_VALIDATE_EMAIL);
    }

    /**
     * Liefert true, wenn $s in eine ganze Zahl konvertierbar ist.
     */
    function is_valid_int(string $s) {
        return ctype_digit($s);
    }

    /**
     * Liefert $s zurück, wobei Zeilenvorschübe durch <br> ersetzt werden
     */
    function remove_newlines(string $s): string {
        return nl2br($s);
    }

    /**
     * Initialwerte
     */
    $name = $email = $ankunft = $abreise = $zimmerart = $nachricht = $personen = $datenschutz = '';
    // enthält Fehlermeldungen aus der Validierung zu den einzelnen Feldern (key!)
    $errors      = [];
    // Modus: Abfrage (false) oder Anzeige der Eingaben (true)
    $success     = false;
    $zimmerOptions = [
        ''        => '— bitte wählen —',
        'einzel'  => 'Einzelzimmer',
        'doppel'  => 'Doppelzimmer',
        'familie' => 'Familienzimmer',
    ];

    /**
     * Verarbeitung
     */
    if (isset($_POST['absenden'])) {
        // Eingaben einlesen & trimmen
        $name        = trim($_POST['name'] ?? '');
        $email       = trim($_POST['email'] ?? ''); 
        $ankunft     = trim($_POST['ankunft'] ?? '');
        $abreise     = trim($_POST['abreise'] ?? '');
        $zimmerart   = trim($_POST['zimmerart'] ?? '');
        $nachricht   = trim($_POST['nachricht'] ?? '');
        $personen    = trim($_POST['personen'] ?? '');
        $datenschutz = trim($_POST['datenschutz'] ?? '');

        // Validierung: Name 
        if ($name === '') {
            $errors['name'] = 'Bitte geben Sie Ihren Namen ein.';
        } elseif (strlen($name) > 100) {
            $errors['name'] = 'Der Name ist zu lang (max. 100 Zeichen).';
        }

        // Validierung: E-Mail
        if ($email === '') {
            $errors['email'] = 'Bitte geben Sie Ihre E-Mail-Adresse ein.';
        } elseif (!is_valid_email($email)) {
            $errors['email'] = 'Die E-Mail-Adresse hat kein gültiges Format.';
        }

        // Validierung: Ankunft/Abreise (Datum)
        $today = strtotime('today');
        if ($ankunft === '' || !is_valid_date($ankunft)) {
            $errors['ankunft'] = 'Bitte geben Sie ein gültiges Ankunftsdatum (YYYY-MM-DD) ein.';
        } else {
            $tsAnkunft = strtotime($ankunft);
            if ($tsAnkunft < $today) {
                $errors['ankunft'] = 'Das Ankunftsdatum darf nicht in der Vergangenheit liegen.';
            }
        }
        if ($abreise === '' || !is_valid_date($abreise)) {
            $errors['abreise'] = 'Bitte geben Sie ein gültiges Abreisedatum (YYYY-MM-DD) ein.';
        }

        // Abreisedatum validieren
        if (!isset($errors['ankunft']) && !isset($errors['abreise'])) {
            $tsAbreise = strtotime($abreise);
            $tsAnkunft = strtotime($ankunft);
            if ($tsAnkunft > $tsAbreise) {
                $errors['abreise'] = 'Das Abreisedatum liegt vor dem Ankunftsdatum.';
            }
        }

        // Validierung: Personen (1–6)
        if ($personen === '') {
            $errors['personen'] = 'Bitte geben Sie die Personenanzahl an.';
        } elseif (!is_valid_int($personen)) {
            $errors['personen'] = 'Bitte geben Sie eine ganze Zahl an.';
        } else {
            $anz = (int) $personen;
            if ($anz < 1 || $anz > 6) {
                $errors['personen'] = 'Die Anzahl muss zwischen 1 und 6 liegen.';
            }
        }

        // Validierung: Zimmerart
        if ($zimmerart == '') {
            $errors['zimmerart'] = 'Bitte wählen Sie eine Zimmerart aus.';
        }

        // Validierung: Nachricht (optional, max. 300)
        if (strlen($nachricht) > 300) {
            $errors['nachricht'] = 'Die Nachricht ist zu lang (max. 300 Zeichen).';
        }

        // Validierung: Datenschutz
        if ($datenschutz != '1') {
            $errors['datenschutz'] = 'Bitte stimmen Sie der Datenschutzerklärung zu.';
        }

        // Alles ok?
        if (empty($errors)) {
            $success = true;
        }
    }
?>
<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <title>Hotelzimmer-Anfrage</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="stylesheet" href="styles.css">
</head>
<body>
    <h1>Hotelzimmer-Anfrage</h1>
    <p class="hint">Bitte füllen Sie das Formular aus. Pflichtfelder sind gekennzeichnet.</p>

    <?php if ($success) { ?>
        <div class="success">
            <strong>✅ Ihre Anfrage wurde erfolgreich übermittelt!</strong>
            <p>Wir melden uns zeitnah per E-Mail.</p>
        </div>

        <div class="summary">
            <h2>Zusammenfassung</h2>
            <p><strong>Name:</strong> <?=htmlspecialchars($name)?></p>
            <p><strong>E-Mail:</strong> <?=htmlspecialchars($email)?></p>
            <p><strong>Zeitraum:</strong> <?php echo date('d.m.Y', strtotime($ankunft))?> – <?php echo date('d.m.Y', strtotime($abreise))?></p>
            <p><strong>Personen:</strong> <?=htmlspecialchars($personen)?></p>
            <p><strong>Zimmerart:</strong> <?=htmlspecialchars($zimmerOptions[$zimmerart])?></p>
            <?php if ($nachricht !== '') { ?>
                <p><strong>Nachricht:</strong> <?=htmlspecialchars(remove_newlines($name))?></p>
            <?php } ?>
        </div>

        <div class="actions">
            <form method="post">
                <button>Neue Anfrage senden</button>
            </form>
        </div>
    <?php } else { ?>
        <form method="post" novalidate>
            <!-- Name -->
            <div class="field">
                <label for="name">Name *</label>
                <input type="text" id="name" name="name" value="<?=$name?>" maxlength="100" required>
                <?php if (isset($errors['name'])) {
                    echo '<p class="error">'.$errors['name'].'</p>';
                }?>
            </div>

            <!-- E-Mail -->
            <div class="field">
                <label for="email">E-Mail *</label>
                <input type="email" id="email" name="email" value="<?php echo $email?>" required>
                <?php if (isset($errors['email'])) {
                    echo '<p class="error">'.$errors['email'].'</p>';
                }?>
            </div>

            <!-- Ankunft -->
            <div class="field">
                <label for="ankunft">Ankunft *</label>
                <input type="date" id="ankunft" name="ankunft" value="<?php echo $ankunft?>" required>
                <?php if (isset($errors['ankunft'])) {
                    echo '<p class="error">'.$errors['ankunft'].'</p>';
                }?>
            </div>

            <!-- Abreise -->
            <div class="field">
                <label for="abreise">Abreise *</label>
                <input type="date" id="abreise" name="abreise" value="<?php echo $abreise?>" required>
                <?php if (isset($errors['abreise'])) {
                    echo '<p class="error">'.$errors['abreise'].'</p>';
                }?>
            </div>

            <!-- Personen -->
            <div class="field">
                <label for="personen">Personen (1–6) *</label>
                <input type="number" id="personen" name="personen" min="1" max="6" value="<?php echo $personen?>" required>
                <?php if (isset($errors['personen'])) {
                    echo '<p class="error">'.$errors['personen'].'</p>';
                }?>
            </div>

            <!-- Zimmerart -->
            <div class="field">
                <label for="zimmerart">Zimmerart *</label>
                <select id="zimmerart" name="zimmerart" required>
                <?php
                    foreach ($zimmerOptions as $key => $value) {
                        $selected = $zimmerart == $key ? "selected" : "";
                        echo "<option value='$key' ".$selected.">".$value."</option>";
                    }
                ?>
                </select>
                <?php if (isset($errors['zimmerart'])) {
                    echo '<p class="error">'.$errors['zimmerart'].'</p>';
                }?>
            </div>

            <!-- Nachricht -->
            <div class="field">
                <label for="nachricht">Nachricht (optional, max. 300 Zeichen)</label>
                <textarea id="nachricht" name="nachricht" rows="4" maxlength="300"><?php echo $nachricht?></textarea>
                <?php if (! empty($errors['nachricht'])) { ?>
                    <p class="error"><?php echo $errors['nachricht']?></p>
                <?php } ?>
            </div>

            <!-- Datenschutz -->
            <div class="field checkbox">
                <input type="checkbox" id="datenschutz" name="datenschutz" value="1" <?php echo $datenschutz === '1' ? 'checked' : ''?>>
                <label for="datenschutz">Ich stimme der Datenschutzerklärung zu. *</label>
                <?php if (! empty($errors['datenschutz'])) { ?>
                    <p class="error"><?php echo $errors['datenschutz']?></p>
                <?php } ?>
            </div>
 
            <div class="actions">
                <input type="submit" name="absenden" value="Anfrage absenden">
            </div>
        </form>
    <?php } ?>
</body>
</html>