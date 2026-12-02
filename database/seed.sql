INSERT INTO product_categories (name, is_active) VALUES
('Rękawiczki', 1),
('Chemia', 1),
('Dezynfekcja', 1),
('Inne', 1);

INSERT INTO measurement_units (name, symbol, is_active) VALUES
('Sztuka', 'szt.', 1),
('Opakowanie', 'op.', 1),
('Litr', 'litr', 1),
('Mililitr', 'ml', 1),
('Para', 'para', 1);

INSERT INTO cleaning_sections (id, name, description, is_required, sort_order, is_active) VALUES
(1, 'Przedział Medyczny', 'Czynności wykonane w przedziale medycznym. Odpowiedzi << wykonywane raz w miesiącu lub w razie konieczności.', 1, 10, 1),
(2, 'Szoferka', 'Czynności wykonane w przedziale kierowcy. Odpowiedzi << wykonywane raz w miesiącu lub w razie konieczności.', 1, 20, 1),
(3, 'Dezynfekcja', 'Czynności dezynfekcji pojazdu.', 1, 30, 1);

INSERT INTO cleaning_tasks (section_id, name, is_periodic, sort_order, is_active) VALUES
(1, 'Zamiatanie podłogi', 0, 10, 1),
(1, 'Mycie drzwi tylnych po stronie wewnętrznej', 0, 20, 1),
(1, 'Mycie drzwi przesuwnych Prawych', 0, 30, 1),
(1, 'Czyszczenie foteli', 0, 40, 1),
(1, 'Mycie półek i szafek po stronie zewnętrznej', 0, 50, 1),
(1, 'Wyrzucenie odpadów komunalnych', 0, 60, 1),
(1, 'Wyrzucenie odpadów medycznych', 0, 70, 1),
(1, 'Mycie podłogi', 0, 80, 1),
(1, 'Mycie platformy i noszy', 0, 90, 1),
(1, 'Mycie szyb od wewnątrz', 0, 100, 1),
(1, 'Czyszczenie schowka - lewe drzwi przesuwne', 1, 110, 1),
(1, 'Mycie sufitu', 1, 120, 1),
(1, 'Mycie półek i szafek wewnątrz', 1, 130, 1),
(1, 'Mycie drzwi przesuwnych Lewych', 1, 140, 1),
(1, 'Mycie ścian bocznych', 1, 150, 1),

(2, 'Zamiatanie podłogi', 0, 10, 1),
(2, 'Czyszczenie foteli', 0, 20, 1),
(2, 'Czyszczenie deski rozdzielczej / kokpitu', 0, 30, 1),
(2, 'Mycie szyb od wewnątrz', 0, 40, 1),
(2, 'Czyszczenie kierownicy, gałki zmiany biegów, dźwigni hamulca ręcznego', 0, 50, 1),
(2, 'Mycie podłogi', 0, 60, 1),
(2, 'Czyszczenie ścian', 1, 70, 1),
(2, 'Czyszczenie boczków drzwi', 1, 80, 1),

(3, 'Dezynfekcja przedziału medycznego (mgiełką)', 0, 10, 1),
(3, 'Dezynfekcja szoferki (mgiełką)', 0, 20, 1),
(3, 'Dezynfekcja powierzchni kontaktowych (klamki, uchwyty, kierownica, podłokietniki itp)', 0, 30, 1),
(3, 'Ozonowanie', 0, 40, 1);