#import "../src/lib.typ": *

= Karty sprzątania i ewidencja czasu pracy <sec:cleaning>

Moduł #mark[Karty sprzątania] (adres #filepath("/cleaning")) służy do dokumentowania wykonanego sprzątania oraz dezynfekcji ambulansów, a także automatycznego wyliczania czasu trwania prac.

== Lista kart sprzątania

#for-cleaner[
  - **Zakres dla pracownika sprzątającego:** na ekranie #filepath("/cleaning") widzisz wszystkie wypełnione przez siebie karty sprzątania, posortowane od najnowszych.
]

#for-admin[
  - **Zakres dla administratora:** na ekranie #filepath("/cleaning") widzisz karty sprzątania wszystkich pracowników w systemie oraz możesz przeglądać historię zmian i poprawiać dowolną kartę.
]

W tabeli prezentowane są: numer karty (#mark[ID]), data pracy, ambulans, godziny pracy (z dopiskiem `(+1 dzień)` przy przejściu przez północ), wyliczony czas trwania w formacie godzin i minut, pracownik, uwagi oraz przyciski #cmd("Edytuj") i #cmd("Historia zmian").

== Jak wypełnić nową kartę sprzątania

Wyglą formularza przedstawia @fig:cleaning-form.

+ Kliknij #cmd("Wypełnij nową kartę sprzątania") w zakładce #mark[Karty sprzątania] (lub kafelek #mark[Wypełnij kartę sprzątania ambulansu] na pulpicie), co otworzy formularz #filepath("/cleaning/create").
+ Wypełnij dane podstawowe:
  - #arg("Wybierz pojazd *"): wskaż ambulans z listy pojazdów.
  - #arg("Data *"): data rozpoczęcia pracy (domyślnie dzisiejsza).
  - #arg("Godzina rozpoczęcia *"): wpisz lub wybierz godzinę w formacie `GG:MM`.
  - #arg("Godzina zakończenia *"): wpisz lub wybierz godzinę w formacie `GG:MM`.
+ **Przejście przez północ:** Jeśli sprzątanie zaczęło się późnym wieczorem i skończyło po północy (np. start `23:30`, koniec `00:45`), zaznacz pole wyboru #arg("Praca zakończyła się następnego dnia (przejście przez północ)"). Bez zaznaczenia tego pola system uzna, że godzina zakończenia jest wcześniejsza niż rozpoczęcia i zgłosi błąd.
+ **Lista kontrolna czynności:** Zaznacz wszystkie wykonane czynności w sekcjach (domyślnie: #mark[Przedział Medyczny], #mark[Szoferka], #mark[Dezynfekcja]).
  - Pozycje poprzedzone znakiem `<<` to czynności okresowe, wykonywane raz w miesiącu lub w razie konieczności.
  - Aby zapisać kartę, musisz zaznaczyć **przynajmniej jedną czynność**.
+ #arg("Uwagi"): wpisz opcjonalne spostrzeżenia (np. usterki w pojeździe, brak wyposażenia, maksymalnie 2000 znaków).
+ Kliknij #cmd("Zapisz kartę sprzątania").

#figure-box(
  "assets/screenshots/08-karta-sprzatania-formularz.png",
  placeholder: "assets/screenshots/08-karta-sprzatania-formularz.png",
  height: 5.8cm,
  caption: [Formularz karty sprzątania pojazdu z sekcjami kontrolnymi i zadaniami okresowymi (/cleaning/create).],
) <fig:cleaning-form>

#note[
  System automatycznie wylicza czas trwania prac na podstawie podanych godzin. Domyślny limit pojedynczej karty wynosi maksymalnie 12 godzin (720 minut). Godzina zakończenia nie może być identyczna z godziną rozpoczęcia.
]

== Edycja karty i historia zmian

Aby poprawić zapisaną kartę sprzątania:
+ W tabeli kart kliknij #cmd("Edytuj") przy wybranym wpisie (#filepath("/cleaning/{id}/edit")).
+ Wprowadź poprawki i kliknij #cmd("Zapisz kartę sprzątania").

Każda edycja zapisuje pełną kopię stanu sprzed zmiany oraz po zmianie w dzienniku audytu (#cmd("Historia zmian"), adres #filepath("/cleaning/{id}/audit")), co prezentuje @fig:cleaning-audit. Jeśli w późniejszym czasie czynność lub sekcja ze słownika zostanie wyłączona przez administratora, na historycznej karcie pozostanie oznaczona jako `(archiwalna)`.

#figure-box(
  "assets/screenshots/09-karta-sprzatania-audyt.png",
  placeholder: "assets/screenshots/09-karta-sprzatania-audyt.png",
  height: 4.8cm,
  caption: [Porównanie poprzedniej i nowej wersji karty w historii zmian (/cleaning/{id}/audit).],
) <fig:cleaning-audit>