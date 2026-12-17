#import "../src/lib.typ": *

= Magazyn główny i wydania do ambulansów <sec:warehouse>

== Przeglądanie stanu magazynu głównego

Aby sprawdzić aktualne stany produktów, wybierz z menu zakładkę #mark[Magazyn główny] (adres #filepath("/products")). Widok listy produktów wraz z filtrami pokazuje @fig:products.

W tabeli zobaczysz nazwę produktu, kategorię, stan bieżący, jednostkę miary, opis oraz status (#mark[Aktywny] lub #mark[Nieaktywny]).

#figure-box(
  "assets/screenshots/04-magazyn-produkty.png",
  placeholder: "assets/screenshots/04-magazyn-produkty.png",
  height: 5.5cm,
  caption: [Kartoteka produktów w magazynie głównym (/products) z paskiem wyszukiwania i filtrami.],
) <fig:products>

=== Jak przefiltrować listę produktów

Nad tabelą znajduje się pasek filtrów:
+ #arg("Szukaj"): wpisz dowolny fragment nazwy produktu lub jego opisu.
+ #arg("Kategoria"): wybierz konkretną kategorię albo pozostaw opcję `Wszystkie`.
+ #arg("Status"): domyślnie ustawione jest `Aktywne`. Wybierz `Nieaktywne` lub `Wszystkie`, jeśli szukasz wycofanego asortymentu.
+ Kliknij #cmd("Filtruj").

#only-for(("admin", "storekeeper"))[
  == Dodawanie i edycja produktów

  Nowe pozycje w kartotece oraz ich modyfikacje wykonuje się z poziomu zakładki #mark[Magazyn główny].

  === Jak dodać nowy produkt

  + Na stronie #filepath("/products") kliknij przycisk #cmd("Dodaj nowy produkt") (przejście do #filepath("/products/create")).
  + Wypełnij pola formularza:
    - #arg("Nazwa produktu *"): od 2 do 180 znaków (np. `Rękawice nitrylowe rozm. L`).
    - #arg("Kategoria *"): wybierz jedną z aktywnych kategorii (np. `Rękawiczki`, `Chemia`, `Dezynfekcja`, `Inne`).
    - #arg("Jednostka miary *"): wybierz aktywną jednostkę (np. `Sztuka (szt.)`, `Opakowanie (op.)`, `Litr (litr)`).
    - #arg("Opis (opcjonalny)"): dodatkowe informacje o produkcie, maksymalnie 2000 znaków.
    - #arg("Produkt aktywny"): pozostaw zaznaczone, aby produkt był dostępny przy przyjęciach i wydaniach.
  + Kliknij #cmd("Zapisz produkt").

  #note[
    Nowo utworzony produkt zawsze ma stan początkowy równy `0`. Aby zwiększyć jego stan, zarejestruj przyjęcie w zakładce #mark[Przyjęcia magazynowe].
  ]

  === Jak edytować lub dezaktywować produkt

  + Odszukaj produkt na liście w #mark[Magazyn główny] i w kolumnie #mark[Akcje] kliknij #cmd("Edytuj").
  + Zmień nazwę, kategorię, jednostkę lub opis. Jeśli produkt nie jest już używany, odznacz pole #arg("Produkt aktywny") zamiast go usuwać. Dzięki temu zachowasz pełną historię wcześniejszych wydań i przyjęć.
  + Zatwierdź przyciskiem #cmd("Zapisz produkt").

  == Rejestrowanie przyjęć magazynowych i korekt

  Zakładka #mark[Przyjęcia magazynowe] (adres #filepath("/receipts")) służy do wprowadzania dostaw na stan magazynu głównego oraz wykonywania korekt. Formularz przyjęcia oraz listę ostatnich operacji przedstawia @fig:receipts.

  #figure-box(
    "assets/screenshots/05-przyjecia.png",
    placeholder: "assets/screenshots/05-przyjecia.png",
    height: 5.5cm,
    caption: [Formularz rejestracji przyjęcia lub korekty stanu wraz z tabelą ostatnich operacji (/receipts).],
  ) <fig:receipts>

  === Standardowe przyjęcie dostawy

  + W polu #arg("Produkt *") wybierz produkt z listy (obok nazwy wyświetlany jest aktualny stan magazynowy).
  + W polu #arg("Ilość *") wpisz liczbę dodatnią. Dopuszczalne są liczby całkowite oraz ułamki do trzech miejsc po przecinku, z kropką lub przecinkiem (np. `10`, `2.5` albo `0,750`).
  + W polu #arg("Data i godzina *") sprawdź lub skoryguj termin przyjęcia (domyślnie podstawia się bieżący czas).
  + W polu #arg("Uwagi / Nr dokumentu") wpisz opcjonalnie numer faktury, dokumentu WZ lub notatkę (maks. 500 znaków).
  + Pole #arg("Wpis korygujący") pozostaw odznaczone.
  + Kliknij #cmd("Zapisz przyjęcie"). Stan produktu wzrośnie natychmiast.

  === Wpis korygujący (w tym korekta ujemna)

  Jeśli stan w systemie jest wyższy niż w rzeczywistości (np. po pomyłce w przyjęciu lub stłuczeniu opakowania):
  + Wybierz #arg("Produkt *") z listy.
  + Zaznacz pole #arg("Wpis korygujący").
  + W polu #arg("Ilość *") wpisz wartość ujemną ze znakiem minus (np. `-2`) lub dodatnią przy korekcie w górę. Wartość nie może być równa zero.
  + W polu #arg("Uwagi / Nr dokumentu") obowiązkowo wpisz przyczynę korekty (minimum 3 znaki).
  + Kliknij #cmd("Zapisz przyjęcie").

  #warning[
    System nie dopuszcza do ujemnego stanu magazynu. Jeśli spróbujesz odjąć więcej jednostek niż wynosi aktualny stan produktu, operacja zostanie zablokowana.
  ]
]

== Wydania do ambulansów

Zakładka #mark[Wydania do ambulansów] (adres #filepath("/issues")) służy do rejestrowania pobrania produktów z magazynu głównego do wybranego pojazdu @fig:issues.

#note[
  Każde wydanie zmniejsza stan magazynu głównego w momencie zapisu. System pilnuje, aby nie wydać więcej produktu, niż znajduje się aktualnie na stanie.
]

#figure-box(
  "assets/screenshots/06-wydania.png",
  placeholder: "assets/screenshots/06-wydania.png",
  height: 5.5cm,
  caption: [Ekran rejestracji wydania do ambulansu oraz rejestr wydań (/issues).],
) <fig:issues>

=== Jak zarejestrować nowe wydanie

+ Przejdź do #mark[Wydania do ambulansów].
+ W polu #arg("Ambulans *") wybierz docelowy pojazd z rozwijanej listy pojazdów.
+ W polu #arg("Produkt *") wybierz pobierany produkt. Obok nazwy produktu widoczna jest dostępna ilość na stanie magazynu głównego.
+ W polu #arg("Ilość *") wpisz pobieraną ilość większą od zera (maksymalnie 3 miejsca po przecinku).
+ W polu #arg("Data i godzina wydania *") pozostaw bieżącą datę i godzinę albo wybierz właściwy moment pobrania.
+ Kliknij #cmd("Zarejestruj wydanie").

=== Przegląd rejestru wydań i uprawnienia do zmian

#for-cleaner[
  - **Zakres dla pracownika sprzątającego:** w tabeli #mark[Rejestr wydań] widzisz swoje wydania do ambulansów. Dla każdego aktywnego wpisu możesz kliknąć #cmd("Edytuj") lub sprawdzić jego #cmd("Historia zmian").
]

#for-storekeeper[
  - **Zakres dla magazyniera:** w tabeli #mark[Rejestr wydań] widzisz wszystkie wydania zarejestrowane przez pracowników. Możesz podglądać #cmd("Historia zmian") każdego wpisu, ale przyciski #cmd("Edytuj") są widoczne tylko przy Twoich własnych, nieanulowanych wydaniach.
]

#for-admin[
  - **Zakres dla administratora:** w tabeli #mark[Rejestr wydań] widzisz wszystkie wydania w systemie i możesz kliknąć #cmd("Historia zmian") oraz #cmd("Edytuj") przy dowolnym aktywnym wydaniu, niezależnie od tego, kto je utworzył.
]

=== Edycja i anulowanie wydania

Jeśli pomyliłeś ambulans, produkt, ilość lub datę przy rejestracji wydania:

+ W tabeli wydań kliknij #cmd("Edytuj") przy wybranym wpisie (adres #filepath("/issues/{id}/edit")).
+ Aby **poprawić wydanie**:
  - zmień #arg("Ambulans *"), #arg("Produkt *"), #arg("Ilość *") lub #arg("Data i godzina *"),
  - w polu #arg("Powód korekty (opcjonalnie)") wpisz krótkie wyjaśnienie,
  - kliknij #cmd("Zapisz korektę wydania"). System automatycznie przeliczy różnicę i skoryguje stany magazynowe obu produktów (jeśli produkt został zmieniony).
+ Aby **całkowicie anulować wydanie** (gdy produkt w ogóle nie opuścił magazynu):
  - przejdź do dolnej ramki #mark[Anulowanie wydania (pełny zwrot do magazynu)],
  - w polu #arg("Powód anulowania") podaj przyczynę,
  - kliknij #cmd("Anuluj wydanie i zwróć stan"). Cała wydana ilość wróci na stan magazynu głównego, a wpis otrzyma status #mark[Anulowane].

#warning[
  Anulowanego wydania nie można ponownie przywrócić ani edytować. Wszystkie zmiany oraz anulowania zapisują się trwale w widoku #cmd("Historia zmian") (adres #filepath("/issues/{id}/audit")).
]

#only-for(("admin", "storekeeper"))[
  == Historia operacji magazynowych

  Zakładka #mark[Historia magazynu] (adres #filepath("/inventory/history")) to niezmienny dziennik każdej operacji, która zmieniła stan magazynu głównego. Układ tabeli historii operacji pokazano na @fig:history.

  Możesz filtrować dziennik według:
  - #arg("Produkt"): wybrany produkt lub wszystkie,
  - #arg("Typ operacji"): `Przyjęcie`, `Korekta przyjęcia`, `Wydanie do ambulansu`, `Korekta edycji wydania`, `Anulowanie wydania`,
  - #arg("Od") i #arg("Do"): zakres dat.

  Każdy wiersz pokazuje dokładny czas zdarzenia, produkt, typ operacji, zmianę stanu (`+` lub `-`), stan produktu bezpośrednio po operacji, wykonawcę oraz opis.

  #figure-box(
    "assets/screenshots/07-historia-magazynu.png",
    placeholder: "assets/screenshots/07-historia-magazynu.png",
    height: 5.2cm,
    caption: [Dziennik wszystkich operacji zmieniających stan magazynu głównego (/inventory/history).],
  ) <fig:history>
]