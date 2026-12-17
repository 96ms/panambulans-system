#import "../src/lib.typ": *

= Konfiguracja środowiska i bazy danych <sec:configuration>

== Zmienne środowiskowe

#lorem(48) Klucze konfiguracyjne takie jak #key("LOREM_IPSUM") oraz #key("DOLOR_SIT") umieszcza się w pliku #filepath(".env").

#config-block(file: ".env")[```ini
LOREM_IPSUM=dolor_sit_amet
CONSECTETUR_ADIPISCING=false
ELIT_SED_DO=lorem.example.internal

EIUSMOD_DRIVER=lorem
EIUSMOD_HOST=127.0.0.1
EIUSMOD_PORT=5432
EIUSMOD_NAME=lorem_ipsum
EIUSMOD_USER=dolor_sit
EIUSMOD_PASS=amet_consectetur

TEMPOR_STORE=incididunt
TEMPOR_HOST=127.0.0.1
TEMPOR_PORT=6379
```]

#data-table(
  table.header[Klucz][Typ][Opis],
  [#key("LOREM_IPSUM")], [#dtype("string")], [#lorem(14)],
  [#key("CONSECTETUR_ADIPISCING")], [#dtype("bool")], [#lorem(12)],
  [#key("EIUSMOD_PORT")], [#dtype("int")], [#lorem(13)],
  [#key("TEMPOR_HOST")], [#dtype("string")], [#lorem(11)],
)

#figure-box(
  none,
  placeholder: "assets/rys-2-1.png",
  caption: [#lorem(11)],
) <fig:2-1>

#lorem(34) Schemat priorytetów przedstawia @fig:2-1, nawiązując do @fig:1-1.

== Konfiguracja bazy danych

#lorem(42)

#config-block(file: "config/lorem.php")[```php
<?php

declare(strict_types=1);

return [
    'lorem' => $_ENV['LOREM_IPSUM'] ?? 'dolor',
    'ipsum' => [
        'dolor' => [
            'sit' => 'amet',
            'host' => $_ENV['EIUSMOD_HOST'] ?? '127.0.0.1',
            'port' => (int) ($_ENV['EIUSMOD_PORT'] ?? 5432),
            'name' => $_ENV['EIUSMOD_NAME'] ?? 'lorem_ipsum',
            'user' => $_ENV['EIUSMOD_USER'] ?? 'dolor_sit',
            'charset' => 'utf8',
        ],
    ],
];
```]

#warning[
  #lorem(24)
]

#figure-box(
  none,
  placeholder: "assets/rys-2-2.png",
  caption: [#lorem(10)],
) <fig:2-2>

#lorem(28) Model połączeń ilustruje @fig:2-2.