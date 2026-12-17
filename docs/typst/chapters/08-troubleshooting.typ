#import "../src/lib.typ": *

= Rozwiązywanie problemów <sec:troubleshooting>

Poniżej zebrano najczęstsze trudności podczas pracy z aplikacją oraz sposoby ich szybkiego rozwiązania.

== Problemy z logowaniem, sesją i bezpieczeństwem

#data-table(
  table.header[Objaw / Komunikat][Przyczyna i rozwiązanie],
  [Błąd: `Nieprawidłowy login, adres e-mail lub hasło.`], [Sprawdź poprawność loginu lub adresu e-mail (użyj ikony oka w polu hasła) oraz upewnij się u administratora, czy konto jest aktywne.],
  [Komunikat 429: `Zbyt wiele prób logowania...`], [Przekroczono limit 5 nieudanych prób dla konta lub 15 prób z jednego adresu sieciowego w oknie 5 minut. Odczekaj 5 minut i zaloguj się ponownie.],
  [Przekierowanie na `/login` z komunikatem `Sesja wygasła`], [Upłynęło 30 minut bezczynności lub administrator zmodyfikował dane albo zresetował hasło Twojego konta. Zaloguj się ponownie.],
  [Błąd 403: `Nieprawidłowy lub wygasły token bezpieczeństwa CSRF`], [Formularz był otwarty po wygaśnięciu sesji albo w innej karcie przeglądarki nastąpiło przelogowanie. Odśwież stronę (`F5`) i wyślij formularz ponownie.],
  [Odrzucenie nowego hasła przy zmianie], [Hasło jest krótsze niż 12 znaków, zawiera Twój login, e-mail, imię lub nazwisko albo znajduje się na liście popularnych fraz. Użyj dłuższej, unikalnej frazy z kilku słów.],
  [Przekierowanie na `/account/password` przy każdej próbie wejścia], [Na koncie jest aktywna flaga wymuszenia zmiany hasła tymczasowego. Ustaw nowe, własne hasło, aby odblokować resztę aplikacji.],
)

== Problemy podczas pracy w aplikacji

- **Brak ambulansu lub produktu na liście rozwijanej:** Lista w formularzach wydań, przyjęć i kart sprzątania pokazuje tylko pozycje oznaczone jako aktywne. Skontaktuj się z osobą zarządzającą słownikami lub magazynem, aby przywrócić aktywność pozycji.
- **Nie mogę edytować wydania w rejestrze:** System pozwala edytować i anulować wyłącznie wydania o statusie #mark[Aktywne]. Anulowanego wydania nie da się edytować. #for-cleaner[Pracownik sprzątający może edytować tylko własne wydania.]#for-storekeeper[Magazynier może edytować tylko własne wydania; edycję cudzego wpisu wykonuje administrator.]
- **Błąd: `Niewystarczający stan w magazynie głównym`:** Ilość wpisywana przy wydaniu przekracza bieżący stan produktu. Sprawdź dostępny stan w nawiasie obok nazwy produktu lub poproś o zarejestrowanie dostawy w magazynie.

#only-for(("admin", "cleaner"))[
  - **Błąd godziny przy zapisie karty sprzątania:** Jeśli sprzątanie zakończyło się po północy (np. `23:40` do `00:30`), zaznacz pole #arg("Praca zakończyła się następnego dnia (przejście przez północ)"). Ponadto czas pojedynczej karty musi mieścić się w przedziale od 1 minuty do 12 godzin (domyślnie 720 minut).
  - **Błąd: `Zaznacz przynajmniej jedną wykonaną czynność sprzątania`:** Nie można zapisać pustej karty sprzątania. Zaznacz co najmniej jedno pole na liście kontrolnej.
]

#only-for(("admin", "storekeeper"))[
  - **Błąd przy próbie zapisu ujemnej korekty:** Korekta zmniejszająca stan wymaga zaznaczenia pola #arg("Wpis korygujący"), podania powodu w polu #arg("Uwagi / Nr dokumentu") (minimum 3 znaki) oraz nie może obniżyć stanu produktu poniżej zera.
  - **Błąd 422 przy eksporcie raportu:** Zbyt szeroki zakres filtrów przekroczył limit wierszy (domyślnie `1000` dla PDF oraz `10 000` dla CSV). Zawęź zakres dat lub wybierz pojedynczy produkt albo ambulans.
]

#for-admin[
  == Problemy serwerowe i wdrożeniowe

  W pierwszej kolejności sprawdź plik dziennika błędów #filepath("storage/logs/app.log"). W trybie produkcyjnym (`APP_DEBUG=false`) aplikacja nie wyświetla szczegółów technicznych w przeglądarce, lecz zapisuje je w tym pliku.

  #data-table(
    table.header[Problem][Przyczyna i rozwiązanie],
    [Błąd 500 zaraz po wgraniu aplikacji], [Sprawdź w #filepath("storage/logs/app.log"): najczęściej brakuje pliku #filepath(".env"), `DB_PASSWORD` jest puste przy `APP_ENV=prod uction`, #key("APP_URL") ma niepoprawny format albo brakuje katalogu #filepath("vendor/").],
    [Pętla przekierowań HTTPS lub błąd `Wymagane jest szyfrowane połączenie HTTPS`], [Jeśli serwer stoi za reverse proxy lub Cloudflare, ustaw `TRUST_PROXY_ HEADERS=true` oraz podaj IP lub CIDR proxy w #key("TRUSTED_PROX IES"). Bez wpisania zaufanego adresu IP nagłówki `X-Forwarded-Proto` są ignorowane.],
    [Wszystkie podstrony poza `/` zwracają 404], [W Apache nie działa `mod_rewrite` lub brakuje `AllowOverride All` dla katalogu `public`. W Nginx brakuje reguły `try_files $uri $uri/ /index.php?$query_string;`.],
    [Błędy zapisu sesji lub limitera (brak logowania)], [Sprawdź uprawnienia zapisu dla użytkownika serwera WWW do katalogów #filepath("storage/sessions"), #filepath("storage/ratelimit") oraz #filepath("storage/logs").],
    [Błąd generowania raportu PDF], [Sprawdź, czy w PHP włączone są rozszerzenia `mbstring`, `dom` oraz `gd`.],
    [Skrypt `bin/create-admin.php` odrzuca hasło], [Hasło podane w argumencie nie spełnia wymogów długości (min. 12 znaków) lub zawiera login, e-mail albo imię i nazwisko.],
    [Niezgodność wersji PHP na DirectAdmin], [Upewnij się, że w konsoli SSH wywołujesz PHP 8.3+ (np. `php83 bin/create-admin.php`), a nie domyślną starszą wersję CLI.],
  )
]