#import "src/lib.typ": *

#let build-docs(profile: auto) = {
  show: manual(
    title: [Internetowy System Ewidencji],
    subtitle: [Dokumentacja techniczna],
    project-logo: none,
    publisher-left: none,
    publisher-right: none,
    authors: ("Fabian Okrój",),
    date: datetime.today(),
    version: "1.0.0",
    php-version: "8.3+",
    profile: profile,
    show-seal: true,
    image-sources: (
      ("Logo projektu", "Zasób projektu (assets/logo-projektu.svg)"),
      ("Logo wydawcy 1", "Zasób pierwszego wydawcy (assets/wydawca-1.svg)"),
      ("Logo wydawcy 2", "Zasób drugiego wydawcy (assets/wydawca-2.svg)"),
      ("Rysunek 1.1", "Opracowanie własne"),
      ("Rysunek 1.2", "Opracowanie własne"),
      ("Rysunek 2.1", "Opracowanie własne"),
      ("Rysunek 2.2", "Opracowanie własne"),
      ("Rysunek 3.1", "Opracowanie własne"),
      ("Rysunek 3.2", "Zrzut ekranu konsoli diagnostycznej"),
    ),
  )

  chapter(include "chapters/legend.typ")
  chapter(include "chapters/01-architecture.typ")
  chapter-for(("admin", "storekeeper"), include "chapters/02-configuration.typ")
  chapter-for(("admin", "cleaner"), include "chapters/03-deployment.typ")
}