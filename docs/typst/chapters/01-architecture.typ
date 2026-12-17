#import "../src/lib.typ": *

= Architektura i obsługa systemu <sec:architecture>

== Podstawy działania

#lorem(50)

#definition(term: [Lorem ipsum])[
  #lorem(30)
]

#figure-box(
  none,
  placeholder: "assets/rys-1-1.png",
  caption: [#lorem(10)],
) <fig:1-1>

#lorem(35) Zależności pomiędzy elementami ilustruje @fig:1-1.

#for-storekeeper[
  == Moduł obsługi magazynu

  #lorem(45)

  #note[
    #lorem(25)
  ]
]

#for-cleaner[
  == Harmonogram zadań i zgłoszeń

  #lorem(45)

  #note[
    #lorem(25)
  ]
]

#only-for(("admin", "storekeeper"))[
  == Warstwa logiki PHP i uprawnienia

  #lorem(40) Wykorzystuje się katalog #filepath("src/Lorem") oraz parametr #key("LOREM_MODE") w połączeniu z komponentem #mark[LoremIpsum].

  #code-block(file: "src/Lorem/IpsumController.php")[```php
  <?php

  declare(strict_types=1);

  namespace Lorem\Ipsum;

  final class IpsumController
  {
      public function __construct(
          private readonly DolorService $dolor,
      ) {}

      public function sitAmet(string $consectetur): array
      {
          $adipiscing = $this->dolor->elit($consectetur);

          return ['lorem' => $adipiscing];
      }
  }
  ```]

  #for-admin[
    #api-doc("DolorService::elit", "$consectetur", "$tempor", returns: "array")[
      #param("$consectetur", kind: "string", required: true)[
        #lorem(16)
      ]
      #param("$tempor", kind: "bool", default: "false")[
        #lorem(14)
      ]
    ]
  ]

  #figure-box(
    none,
    placeholder: "assets/rys-1-2.png",
    caption: [#lorem(9)],
  ) <fig:1-2>

  #lorem(28) Szczegóły sekwencji pokazano na @fig:1-2.
]