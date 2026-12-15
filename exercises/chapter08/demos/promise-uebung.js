/**
 * Übung: definiere einen weiteren then-Handler, der die Zufallszahl 
 * vom 1. Handler übergeben bekommt und Sie auf Teilbarkeit durch 3 
 * prüft (mit entspr. Ausgabe)
 */

/**
 * Liefert nach 2 Sekunden eine ganze Zahl oder den String "Error"
 */
const zufallszahlenGenerator = (resolve, reject) => {
  setTimeout(() => {
    const zahl = Math.trunc(Math.random()*1000);
    console.log(`zahl = ${zahl}`);
    if (zahl % 2 == 0) {
      resolve(zahl);
    } else {
      reject('Error!');
    }
  }, 2000); // nach 2 Sekunden kommt Ergebnis / Fehler
};

/**
 * - Promise erzeugen, welches den Zufallszahlen-Generator aufruft
 * - then: Registrierung eines Handlers für das Ergebnis
 * - catch: Registrierung eines Handlers für den Fehlerfall
 */
new Promise(zufallszahlenGenerator)
.then(value => {
  console.log(`Zufallszahl: ${value}`);

  // Promise für den Nachfolgeschritt erzeugen mit Funktion, die "value" liefert
  return new Promise((resolve, reject) => resolve(value));
})
.then((zahl) => {
  if (zahl % 3 == 0) {
    console.log(`Zahl: ${zahl}`);
  }
})
.catch(err => console.error(err));