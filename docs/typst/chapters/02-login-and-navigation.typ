#import "../src/lib.typ": *

= Logowanie, bezpieczeństwo konta i nawigacja <sec:navigation>

== Jak się zalogować

Aby rozpocząć pracę, otwórz adres aplikacji w przeglądarce. Jeśli nie jesteś zalogowany, system automatycznie przeniesie Cię na ekran logowania pod adresem #filepath("/login"). Układ formularza pokazano na @fig:login.

+ W polu #arg("Login lub adres e-mail *") wpisz swój login (np. `m.naczk`) albo przypisany do konta adres e-mail. Wielkość liter w adresie e-mail nie ma znaczenia.
+ W polu #arg("Hasło *") wpisz swoje hasło. Jeśli chcesz upewnić się, że nie ma literówki, kliknij ikonę oka po prawej stronie pola, aby odsłonić znaki.
+ Kliknij przycisk #cmd("Zaloguj się").

#figure-box(
  "assets/screenshots/01-logowanie.png",
  placeholder: "assets/screenshots/01-logowanie.png",
  height: 5.5cm,
  caption: [Ekran logowania (/login) z polami identyfikatora, hasła oraz przyciskiem podglądu znaków.],
) <fig:login>

#note[
  Ze względów bezpieczeństwa po pięciu nieudanych próbach logowania na to samo konto lub piętnastu nieudanych próbach z jednego adresu ip w ciągu 5 minut, czasowo blokuje się logowanie (komunikat HTTP 429). Odczekaj kilka minut przed kolejną probą.
]

== Pierwsze logowanie i zmiana hasła

Jeśli administrator utworzył dla Ciebie konto z hasłem tymczasowym lub zresetował Twoje hasło, zaraz po zalogowaniu system przekieruje Cię na ekran #mark[Zmiana hasła] pod adresem #filepath("/account/password"). Dopóki nie ustawisz własnego hasła, przejście do innych zakładek będzie zablokowane.

Możesz też zmienić hasło w dowolnym momencie, wybierając z menu użytkownika w prawym górnym rogu opcję #cmd("Zmień hasło") lub kafelek #mark[Zmień swoje hasło] na pulpicie.

=== Co wypełnić w formularzu zmiany hasła

+ #arg("Aktualne hasło *"): wpisz obecne (lub tymczasowe) hasło.
+ #arg("Nowe hasło *"): wpisz nowe hasło spełniające poniższe zasady bezpieczeństwa.
+ #arg("Powtórz nowe hasło *"): wpisz nowe hasło drugi raz identycznie.
+ Kliknij #cmd("Zapisz nowe hasło").

=== Zasady tworzenia hasła

System automatycznie odrzuci hasło, jeśli:
- ma mniej niż 12 znaków,
- składa się wyłącznie ze spacji lub powtarzania tego samego znaku (np. `aaaaaaaaaaaa`),
- zawiera Twój login, adres e-mail, imię lub nazwisko (w tym ich fragmenty o długości od 4 znaków),
- znajduje się na liście popularnych, łatwych do odgadnięcia haseł lub prostych ciągów znaków (np. `123456789012`, `qwertyuiop12`),
- przekracza limit długości algorytmu szyfrowania (256 bajtów dla Argon2id lub 72 bajty dla Bcrypt).

== Wygaśnięcie sesji i wylogowanie

Dla ochrony danych przed osobami trzecimi (hackerami, crackerami, pentesterami, botami itd.) nieaktywna sesja wygasa automatycznie po 30 minutach (domyślne ustawienie serwera). Po upływie tego czasu kolejna akcja przeniesie Cię na ekran logowania z komunikatem o wygaśnięciu sesji.

Aby wylogować się ręcznie po zakończeniu pracy:
+ Kliknij swoje imię i nazwisko w prawym górnym rogu ekranu.
+ W otwartym menu kliknij #cmd("Wyloguj").

== Poruszanie się po aplikacji

=== Górny pasek i menu nawigacji

- **Logo w lewym górnym rogu** zawsze przenosi z powrotem na ekran główny (#mark[Pulpit]).
- **Menu użytkownika** w prawym górnym rogu wyświetla Twoje imię i nazwisko, login oraz przypisaną rolę, a także daje szybki dostęp do zmiany hasła i wylogowania.
- **Pasek zakładek** pod górnym nagłówkiem na ekranach komputerowych wyświetla wszystkie dostępne dla Ciebie moduły. Aktuanie odwiedzona przez Ciebie zakładka jest podkreślona

=== Pulpit

Ekran startowy (#filepath("/")) zawiera kafelki prowadzące bezpośrednio do najważniejszych zadań. Widzisz wyłącznie kafelki, do których Twoja rola ma uprawnienia. Widok pulpitu oraz górnego paska nawigacji przedstawia @fig:dashboard.

#figure-box(
  "assets/screenshots/02-pulpit.png",
  placeholder: "assets/screenshots/02-pulpit.png",
  height: 5.5cm,
  caption: [Ekran główny Pulpit (/) wraz z górną belką, menu użytkownika i kafelkami modułów.],
) <fig:dashboard>

=== Wyszukiwanie i wybieranie pojazdu (ambulansu)

Jak wybrać pojazd:
+ Kliknij pole wyboru ambulansu (lub przejdź do niego klawiszem `Tab` i naciśnij `Enter` lub `Spację`).
+ Zobaczysz listę pojazdów wraz z nazwą lub kryptonimem oraz tablicą rejestracyjną
+ Możesz przewijać listę myszą, strzałkami `Góra`/`Dół` lub od razu zacząć pisać na klawiaturze fragment kryptonimu albo numeru rejestracyjnego, aby szybko przeskoczyć do szukanego ambulansu.
+ Zatwierdź wybór kliknięciem lub klawiszem `Enter`.

#figure-box(
  "assets/screenshots/03-wybor-pojazdu.png",
  placeholder: "assets/screenshots/03-wybor-pojazdu.png",
  height: 4.8cm,
  caption: [Rozwinięta lista wyboru ambulansu],
) <fig:vehicle-select>

=== Tabele, filtry i podział na strony

Tabele z rejestrami domyślnie wyświetlają po 25 wpisów na stronę. Jeśli lista jest dłuższa, pod tabelą znajdują się przyciski #cmd("Poprzednia") i #cmd("Następna") oraz informacja o bieżącej stronie.