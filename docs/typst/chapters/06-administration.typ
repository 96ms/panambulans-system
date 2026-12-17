#import "../src/lib.typ": *

= Panel administracyjny <sec:administration>

Sekcje administracyjne są dostępne wyłącznie dla użytkowników z rolą #mark[Administrator]. Obejmują zarządzanie kontami pracowników, flotą ambulansów oraz słownikami aplikacji.

== Zarządzanie użytkownikami

Zakładka #mark[Użytkownicy] (adres #filepath("/admin/users")) umożliwia tworzenie kont, aktualizację danych, dezaktywację dostępu oraz resetowanie haseł. Panel zarządzania kontami pokazuje @fig:admin-users.

#figure-box(
  "assets/screenshots/12-admin-uzytkownicy.png",
  placeholder: "assets/screenshots/12-admin-uzytkownicy.png",
  height: 5.5cm,
  caption: [Panel zarządzania kontami pracowników oraz formularz tworzenia użytkownika (/admin/users).],
) <fig:admin-users>

=== Jak dodać nowe konto

W ramce #mark[Nowe konto użytkownika] wypełnij pola:
+ #arg("Login *"): od 3 do 64 znaków (dozwolone litery bez polskich znaków, cyfry oraz znaki `.`, `_`, `-`). Login musi być unikalny.
+ #arg("Adres e-mail *"): poprawny, unikalny adres e-mail (maks. 190 znaków).
+ #arg("Imię i nazwisko *"): od 3 do 150 znaków.
+ #arg("Rola *"): wybierz jedną z trzech ról: `Administrator`, `Magazynier` lub `Pracownik sprzątający`.
+ #arg("Hasło początkowe (min. 12 znaków) *"): hasło tymczasowe spełniające politykę haseł systemu.
+ #arg("Wymuś zmianę hasła przy pierwszym logowaniu"): pozostaw zaznaczone, aby pracownik musiał ustawić własne, znane tylko sobie hasło po pierwszym zalogowaniu.
+ Kliknij #cmd("Utwórz konto").

=== Edycja konta i blokada dostępu

Aby zmienić dane, rolę lub zablokować konto:
+ Na liście kont kliknij #cmd("Edytuj / Reset hasła") przy wybranym użytkowniku (#filepath("/admin/users?edit={id}")).
+ Zmień dowolne dane i w razie potrzeby odznacz pole #arg("Konto aktywne"), aby zablokować logowanie bez usuwania historii operacji tego pracownika.
+ Kliknij #cmd("Zapisz zmiany").

#note[
  Zapisanie zmian w koncie automatycznie konczy sesje użytkownika. Jeśli pracownik był zalogowany, zostanie natychmiast wylogowany przy kolejnym żądaniu. Ze względów bezpieczeństwa administrator nie może dezaktywować własnego konta ani odebrać sobie uprawnień administratora (na adminie jeżeli będziesz zmieniać dane pokroju imienia, naziwska, loginu także zostaniesz wylogowany!)
]

=== Reset hasła pracownika

Jeśli pracownik zapomniał hasła:
+ Otwórz edycję jego konta (#cmd("Edytuj / Reset hasła")).
+ Przejdź do dolnej sekcji #mark[Reset hasła (ustawienie hasła tymczasowego)].
+ Wpisz nowe hasło tymczasowe w polu #arg("Hasło tymczasowe (min. 12 znaków) *").
+ Kliknij #cmd("Zresetuj hasło i wymuś zmianę"). Pracownik zostanie wylogowany z dotychczasowej sesji i przy kolejnym logowaniu będzie musiał zmienić hasło na własne.

#note[
  Administrator nie może zresetować tym narzędziem własnego hasła. Do zmiany własnego hasła służy zakładka #filepath("/account/password").
]

== Zarządzanie ambulansami

Zakładka #mark[Ambulanse] (adres #filepath("/admin/ambulances")) służy do prowadzenia wykazu pojazdów wykorzystywanych przy wydaniach magazynowych i kartach sprzątania. Wykaz pojazdów prezentuje @fig:admin-ambulances.

#figure-box(
  "assets/screenshots/13-admin-ambulanse.png",
  placeholder: "assets/screenshots/13-admin-ambulanse.png",
  height: 5.2cm,
  caption: [Lista ambulansów z podglądem tablic rejestracyjnych (/admin/ambulances).],
) <fig:admin-ambulances>

=== Dodawanie i edycja pojazdu

+ Wpisz #arg("Nazwa / Kryptonim *") (od 2 do 80 znaków, unikalna nazwa w systemie, np. `Ambulans S-01`).
+ Opcjonalnie wpisz #arg("Numer rejestracyjny") (maks. 32 znaki, np. `WX 1234A`). Numer będzie prezentowany w liście wyboru w formie polskiej tablicy rejestracyjnej.
+ Kliknij #cmd("Dodaj ambulans").

Aby zmodyfikować nazwę, tablicę lub wycofać pojazd z użycia, kliknij #cmd("Edytuj") w tabeli, odznacz #arg("Aktywny") przy wycofaniu pojazdu i kliknij #cmd("Zapisz").

== Słowniki systemowe

Zakładka #mark[Słowniki] (adres #filepath("/admin/dictionaries")) pozwala edytować wszystkie listy wyboru używane w formularzach w tabeli bezpośrednio na stronie (każdy wiersz ma własny przycisk #cmd("Zapisz")). Formularze edycji słowników przedstawia @fig:admin-dictionaries.

#figure-box(
  "assets/screenshots/14-admin-slowniki.png",
  placeholder: "assets/screenshots/14-admin-slowniki.png",
  height: 5.5cm,
  caption: [Edycja kategorii, jednostek, sekcji i czynności sprzątania w słownikach (/admin/dictionaries).],
) <fig:admin-dictionaries>

- #mark[Kategorie produktów]: dodawanie nowych kategorii (`2-100` znaków), zmiana nazwy oraz włączanie/wyłączanie widoczności (`Aktywna`).
- #mark[Jednostki miary]: dodawanie i edycja nazwy (`2-50` znaków, np. `Opakowanie`) oraz krótkiego symbolu (`1-20` znaków, np. `op.`).
- #mark[Sekcje listy kontrolnej sprzątania]: nazwy grup na karcie sprzątania (`2-120` znaków), opcjonalny opis (do `500` znaków), kolejność wyświetlania (`1-999999`), oznaczenie #arg("Sekcja wymagana") oraz aktywność.
- #mark[Czynności listy kontrolnej sprzątania]: przypisanie do sekcji, nazwa czynności (`2-255` znaków), kolejność, znacznik #arg("Okresowa (<<)") oznaczający czynności wykonywane raz w miesiącu lub w razie konieczności, oraz aktywność.