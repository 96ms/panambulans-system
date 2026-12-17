#import "../src/lib.typ": *

#heading(level: 1, numbering: none, outlined: true)[Oznaczenia używane w dokumentacji]

W niniejszym rozdziale zebrano konwencje typograficzne, wyróżnienia śródtekstowe oraz bloki tematyczne stosowane we wszystkich trzech wariantach dokumentacji (Storekeeper, Admin oraz Cleaner).

#heading(level: 2, numbering: none, outlined: false)[Wyróżnienia śródtekstowe]

#data-table(
  table.header[Element][Znaczenie i zastosowanie],
  [#mark[Lorem ipsum]], [Istotne pojęcia architektoniczne oraz kluczowe terminy w treści akapitu.],
  [#cmd("lorem --ipsum")], [Polecenia konsolowe oraz wywołania metod i funkcji w tekście ciągłym.],
  [#arg("$lorem")], [Nazwy parametrów metod, argumentów CLI oraz pól zapytań HTTP.],
  [#key("LOREM_IPSUM")], [Klucze konfiguracyjne oraz zmienne środowiskowe aplikacji.],
  [#filepath("lorem/ipsum.php")], [Ścieżki do plików, katalogów źródłowych i tras routingu.],
  [#dtype("string") #h(0.3em) #dtype("int") #h(0.3em) #dtype("array")], [Typy danych PHP w sygnaturach metod i opisach parametrów.],
)

#heading(level: 2, numbering: none, outlined: false)[Ramki definicji i komunikatów]

#definition(term: [Lorem ipsum])[
  Ramka definicji służy do precyzyjnego wyjaśniania pojęć technicznych, wzorców projektowych oraz struktur danych.
]

#note[
  Ramka uwagi wskazuje istotne zależności konfiguracyjne lub niuanse działania komponentów systemu.
]

#warning[
  Ramka ostrzeżenia informuje o operacjach mogących powodować utratę danych lub błędy bezpieczeństwa.
]

#heading(level: 2, numbering: none, outlined: false)[Bloki konfiguracji, komend i kodu]

#config-block(file: "lorem.ini")[```ini
LOREM_IPSUM=dolor_sit_amet
CONSECTETUR_ADIPISCING=true
```]

#command-block(label: "lorem ipsum")[```bash
lorem --ipsum dolor
sit --amet consectetur
```]

#code-block(file: "src/Lorem.php")[```php
<?php

declare(strict_types=1);
```]

#heading(level: 2, numbering: none, outlined: false)[Opis sygnatur i parametrów API]

#api-doc("loremIpsum", "$dolor", "$sit", returns: "array")[
  #param("$dolor", kind: "string", required: true)[
    Wymagany parametr wejściowy opisujący główny obiekt przetwarzania.
  ]
  #param("$sit", kind: "bool", default: "false")[
    Opcjonalna flaga sterująca trybem wykonania operacji.
  ]
]