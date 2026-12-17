#import "../src/lib.typ": *

#heading(level: 1, numbering: none, outlined: true)[Oznaczenia używane w dokumentacji]

W tym dokumencie przyjęto jednakowym oznaczenia graficzne dla poleceń, nazw pól formularzy, adresów ekranów oraz plików konfiguracyjnych.

#heading(level: 2, numbering: none, outlined: false)[Wyróżnienia w treści]

#data-table(
  table.header[Element][Znaczenie i zastosowanie],
  [#mark[Magazyn główny]], [Nazwy przycisków, zakładek menu, modułów oraz kluczowe pojęcia],
  [#cmd("Zapisz wydanie")], [Nazwy akcji w formularzach, przyciskow zatwierdzających oraz poleceń do wykonania w konsoli (CLI)],
  [#arg("Ambulans *")], [Nazwy pól formularzy oraz parametrów zapytań i skryptów],
  [#key("APP_ENV")], [Klucze zmiennych środowiskowych w pliku konfiguracyjnym aplikacji],
  [#filepath("config/app.php")], [Ścieżki do plików, katalogów oraz adresów URL w aplikacji],
  [#dtype("string") #h(0.3em) #dtype("int") #h(0.3em) #dtype("bool")], [Typy wartości wymaganych w konfiguracji oraz formularzach],
)

#heading(level: 2, numbering: none, outlined: false)[Ramki informacyjne]

#definition(term: [Przykładowa definicja])[
  Ramka definicji wyjaśnia dokładne znaczenie pojęcia używanego w aplikacji
]

#note[
  Ramka uwagi wskazuje na rzeczy, na które warto zwrócić uwagę
]

#warning[
  Ramka ostrzeżenia zwraca uwagę na operacje nieodwracalne lub błędy, które mogą zablokować dostęp, spowodować szkody itd. itp.
]

#for-admin[
  #heading(level: 2, numbering: none, outlined: false)[Bloki techniczne]

  #config-block(file: "rozszerzenie pliku")[```ini
  ABC=true
  DEF=false
  ```]

  #command-block(label: "Przykład polecenia serwera")[```bash
  php bin/create-admin.php admin superadmin@ "Michał Naczk" "BlaBlaBlaBla123"
  ```]
]