#import "../src/lib.typ": *

= Wprowadzenie i role <sec:introduction>

Aplikacja (Internetowy System Ewidencji, ISE) służy do kontroli stanów magazynowych środków czystości, dezynfekcyjnych itd. itp., rejestrowania wydań tych produktów do konkretnych ambulansów oraz prowadzenia kart sprzątania pojazdów wraz z zapisem czasu pracy

== Podstawowe pojęcia

#definition(term: [Magazyn główny])[
  Centralna baza produktów dostępnych w placowce. Stan bieżący każdego produktu zwiększa się wyłącznie przez przyjęcia magazynowe oraz zwroty z anulowanych wydań, a zmniejsza się przez wydania do ambulansów lub ujemne poprawki stanu
]

#definition(term: [Wydanie do ambulansu])[
  Operacja przekazania określonej ilości produktu z magazynu głównego do wybranego pojazdu. Wydanie automatycznie pomniejsza stan magazynu głównego. Ilość widoczna na raporcie wydań oznacza ilość przekazaną do ambulansu i nie jest równoznaczna z faktycznym zużyciem w pojeździe.
]

#only-for(("admin", "storekeeper"))[
  #definition(term: [Korekta stanu])[
    Wpis w rejestrze przyjęć umożliwiający zarówno dodanie, jak i odjęcie ilości produktu w razie pomyłki lub inwentaryzacji. Korekta ujemna zawsze wymaga podania uzasadnienia i nie może doprowadzić do ujemnego stanu magazynu
  ]
]

#only-for(("admin", "cleaner"))[
  #definition(term: [Karta sprzątania])[
    Elektroniczny formularz wykonania czynności porządkowych i dezynfekcyjnych w ambulansie wraz z datą, godziną rozpoczęcia, godziną zakończenia oraz wyliczonym czasem trwania pracy
  ]
]

== Zakres uprawnień w systemie

Dostęp do poszczególnych modułów zależy od roli przypisanej do konta użytkownika. Menu oraz kafelki na pulpicie dostosowują się automatycznie po zalogowaniu.

#for-cleaner[
  Jako #mark[Pracownik sprzątający] masz dostęp do:
  - przeglądania stanów produktów w magazynie głównym (bez możliwości ich dodawania i edycji),
  - rejestrowania wydań produktów do ambulansów oraz edycji, anulowania i podglądu historii zmian własnych wydań,
  - wypełniania kart sprzątania ambulansów oraz edycji i podglądu historii zmian własnych kart,
  - zmiany własnego hasła.
]

#for-storekeeper[
  Jako #mark[Magazynier] masz dostęp do:
  - przeglądania, dodawania i edycji produktów w magazynie głównym,
  - rejestrowania przyjęć magazynowych i korekt stanu,
  - rejestrowania wydań do ambulansów, przeglądania pełnego rejestru wydań wszystkich pracowników oraz edycji i anulowania własnych wydań,
  - przeglądania pełnej historii operacji magazynowych,
  - generowania raportów magazynowych (miesięcznego, porównania ambulansów, szczegółowego wykazu wydań) i eksportu do CSV oraz PDF,
  - zmiany własnego hasła.
]

#for-admin[
  Jako #mark[Administrator] masz pełny dostęp do wszystkich funkcji operacyjnych oraz administracyjnych:
  - wszystkich operacji magazynowych, przyjęć, korekt i historii operacji,
  - przeglądania, edycji i anulowania wydań wszystkich użytkowników,
  - wypełniania i edycji kart sprzątania wszystkich pracowników,
  - wszystkich raportów wraz z raportem kart sprzątania i czasu pracy,
  - zarządzania kontami użytkowników, listą ambulansów oraz słownikami systemowymi,
  - instalacji, konfiguracji i utrzymania środowiska serwerowego aplikacji.
]

#only-for("all")[
  #data-table(
    table.header[Moduł][Sprzątacz][Magazynier][Administrator],
    [Magazyn główny (podgląd)], [Tak], [Tak], [Tak],
    [Produkty (dodawanie i edycja)], [Nie], [Tak], [Tak],
    [Przyjęcia i korekty], [Nie], [Tak], [Tak],
    [Wydania (dodawanie i własne)], [Tak], [Tak], [Tak],
    [Wydania (podgląd wszystkich)], [Nie], [Tak], [Tak],
    [Wydania (edycja cudzych)], [Nie], [Nie], [Tak],
    [Historia operacji magazynu], [Nie], [Tak], [Tak],
    [Karty sprzątania (własne)], [Tak], [Nie], [Tak],
    [Karty sprzątania (wszystkie)], [Nie], [Nie], [Tak],
    [Raporty wydań i eksport], [Nie], [Tak], [Tak],
    [Raport kart sprzątania], [Nie], [Nie], [Tak],
    [Użytkownicy, pojazdy, słowniki], [Nie], [Nie], [Tak],
  )
]

== Wymagania po stronie użytkownika

Aplikacja działa w dowolnej przeglądarce internetowej na komputerze, tablecie lub telefonie (Chrome, Firefox, Edge, Safari, Vivaldi, Opera, Brave i wiele wiele innych). 