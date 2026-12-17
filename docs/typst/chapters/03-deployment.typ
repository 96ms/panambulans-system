#import "../src/lib.typ": *

= Wdrożenie i procedury operacyjne <sec:deployment>

#for-admin[
  == Instalacja zależności i migracje

  #lorem(44) Operacje wykonuje się w terminalu za pomocą poleceń #cmd("lorem-install") oraz #cmd("ipsum-migrate").

  #command-block(label: "lorem ipsum dolor")[```bash
  lorem install --ipsum --dolor-sit --amet-consectetur
  ipsum migrate --adipiscing --elit-sed-do
  eiusmod cache:clear --tempor=incididunt
  eiusmod cache:warmup --tempor=incididunt
  ```]

  #note[
    #lorem(26)
  ]
]

#for-cleaner[
  == Obsługa procedur serwisowych

  #lorem(42)

  #note[
    #lorem(22)
  ]
]

#figure-box(
  none,
  placeholder: "assets/rys-3-1.png",
  caption: [#lorem(10)],
) <fig:3-1>

#lorem(30) Przebieg procesu obrazuje @fig:3-1 w powiązaniu z @fig:1-1.

== Diagnostyka i raportowanie

#lorem(38)

#only-for("admin")[
  #command-block(label: "consectetur adipiscing")[```bash
  lorem stats --dolor=sit
  lorem check --amet --verbose
  elit status lorem-ipsum.service
  ```]
]

#figure-box(
  none,
  placeholder: "assets/rys-3-2.png",
  caption: [#lorem(9)],
) <fig:3-2>

#lorem(30) Zestawienie metryk pokazano na @fig:3-2.