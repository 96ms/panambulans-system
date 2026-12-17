#import "../src/lib.typ": *

= Raporty i eksport danych <sec:reports>

Zakładka #mark[Raporty] (adres #filepath("/reports")) gromadzi zestawienia z magazynu głównego#for-admin[ oraz ewidencji kart sprzątania]. Wszystkie raporty można wyświetlić bezpośrednio w przeglądarce lub pobrać w formacie CSV albo PDF.

#note[
  Dane w raportach wydań prezentują ilości przekazane z magazynu głównego do ambulansów. Anulowane wydania są automatycznie wykluczane z sumowań.
]

== Dostępne raporty

=== Raport miesięczny wydań do ambulansów

Adres: #filepath("/reports/monthly"). Zestawienie sumaryczne wszystkich produktów wydanych do ambulansów w wybranym miesiącu kalendarzowym.

Jak wygenerować:
+ Wpisz numer miesiąca w polu #arg("Miesiąc") (od 1 do 12) oraz rok w polu #arg("Rok") (od 2020 do 2100).
+ Kliknij #cmd("Generuj").

=== Raport dla ambulansów i porównanie pojazdów

Adres: #filepath("/reports/ambulances"). Pozwala porównać wydania z magazynu pomiędzy wybranymi ambulansami w formie tabeli krzyżowej (produkty w wierszach, ambulanse w kolumnach, plus kolumna sumy). Widok tabeli porównawczej i przycisków eksportu pokazuje @fig:reports-ambulances.

Jak wygenerować:
+ Ustaw zakres dat #arg("Od") i #arg("Do") (domyślnie od pierwszego dnia bieżącego miesiąca do dzisiaj).
+ W sekcji #arg("Wybierz ambulanse do porównania") zaznacz pojazdy, które chcesz zestawić. Jeśli nie zaznaczysz żadnego pola, raport uwzględni wszystkie ambulanse, które miały wydania w tym okresie.
+ Kliknij #cmd("Porównaj").

#figure-box(
  "assets/screenshots/10-raport-ambulanse.png",
  placeholder: "assets/screenshots/10-raport-ambulanse.png",
  height: 5.5cm,
  caption: [Raport porównawczy pojazdów wraz z wyborem ambulansów i przyciskami eksportu CSV/PDF (/reports/ambulances).],
) <fig:reports-ambulances>

=== Szczegółowy wykaz wydań do ambulansów

Adres: #filepath("/reports/issues"). Pełna lista pojedynczych operacji wydań z możliwością zawężenia danych.

Dostępne filtry:
- #arg("Od") i #arg("Do"): zakres dat wydania,
- #arg("Produkt"): konkretny produkt lub `Wszystkie`,
- #arg("Ambulans"): konkretny pojazd z listy pojazdów lub `Wszystkie`,
- #arg("Pracownik"): osoba rejestrująca wydanie lub `Wszyscy`.

Po ustawieniu filtrów kliknij #cmd("Filtruj").

#for-admin[
  === Raport kart sprzątania i łącznego czasu pracy

  Adres: #filepath("/reports/cleaning") (raport dostępny wyłącznie dla roli Administrator). Układ raportu czasu pracy przedstawia @fig:reports-cleaning.

  Dostępne filtry: zakres dat #arg("Od") i #arg("Do"), #arg("Ambulans") oraz #arg("Pracownik").

  Raport składa się z dwóch tabel:
  - #mark[Podsumowanie według pracownika i ambulansu]: liczba wykonanych sprzątań oraz łączny czas pracy (w formacie godzinowym oraz w minutach przy eksporcie).
  - #mark[Szczegółowe karty w okresie]: paginowana lista pojedynczych kart sprzątania z wybranego zakresu.

  #figure-box(
    "assets/screenshots/11-raport-sprzatanie.png",
    placeholder: "assets/screenshots/11-raport-sprzatanie.png",
    height: 5.5cm,
    caption: [Raport kart sprzątania z podsumowaniem godzinowym pracowników (/reports/cleaning).],
  ) <fig:reports-cleaning>
]

== Eksport do CSV i PDF

Nad tabelą każdego raportu znajduje się pasek z dwoma przyciskami: #cmd("Pobierz .csv") oraz #cmd("Pobierz .pdf"). Eksport zawsze uwzględnia aktualnie wybrane filtry.

#warning[
  Jeśli wyfiltrowany raport przekroczy limit wierszy dla PDF (domyślnie 1000) lub CSV (10 000), aplikacja wyświetli komunikat o przekroczeniu limitu (błąd 422). W takiej sytuacji zawęź zakres dat albo pobierz plik w formacie CSV.
]