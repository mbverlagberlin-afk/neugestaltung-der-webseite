# Bereichs-Plugins

Jeder Bereich hat ein eigenes Plugin. Im WordPress-Menü erscheint „… Abos“: Dort legt man Abos an wie Produkte
(Name, Preis, Angebot mit Enddatum, Beschreibung, Laufzeit, Farbe, Bild, an oder aus). Die Plugins geben keine neuen Preise vor.

- Gemeinsamer Teil: `gemeinsam/bereich-abos.php`. Nach einer Änderung in jeden Plugin-Ordner kopieren.
- Preistafel eines Bereichs: `[bereich_abos bereich="immo"]`, alle Bereiche: `[alle_abos]`
- `holdir-plus` verkauft das Sammelpaket nicht mehr, gekaufte Zeiträume laufen weiter.
