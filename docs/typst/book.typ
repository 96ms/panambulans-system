#import "src/lib.typ": *

#let build-docs(profile: auto) = {
  let active-profile = if profile == auto {
    sys.inputs.at("profile", default: "all")
  } else {
    profile
  }

  show: manual(
    title: [Internetowy System Ewidencji],
    subtitle: [Podręcznik użytkownika],
    project-logo: image("assets/logo-projektu.svg", width: 10.5cm, height: 8.5cm, fit: "contain"),
    publisher-left: image("assets/panambulans.svg", width: 4.2cm, height: 1.3cm, fit: "contain"),
    publisher-right: image("assets/mncpoland.svg", width: 4.2cm, height: 1.3cm, fit: "contain"),
    authors: ("Fabian Okrój",),
    date: datetime.today(),
    version: "2026.4.1",
    php-version: "8.3+",
    profile: active-profile,
    show-seal: true,
    image-sources: (
      ("Logo projektu", "Zasób własny"),
      ("Logo Pan Ambulans", "Zasób MNC Poland"),
      ("Logo MNC Poland", "Zasób MNC Poland"),
      ("Obrazy i zrzuty ekranu", "Zasoby własne projektu"),
    ),
  )

  chapter(include "chapters/legend.typ")
  chapter(include "chapters/01-introduction.typ")
  chapter(include "chapters/02-login-and-navigation.typ")
  chapter(include "chapters/03-warehouse-and-issues.typ")
  if active-profile in ("all", "admin", "cleaner") {
    chapter(include "chapters/04-cleaning.typ")
  }
  if active-profile in ("all", "admin", "storekeeper") {
    chapter(include "chapters/05-reports.typ")
  }
  if active-profile in ("all", "admin") {
    chapter(include "chapters/06-administration.typ")
    chapter(include "chapters/07-deployment.typ")
  }
  chapter(include "chapters/08-troubleshooting.typ")
}