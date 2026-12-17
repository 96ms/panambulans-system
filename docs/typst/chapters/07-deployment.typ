#import "../src/lib.typ": *

= Instalacja, konfiguracja i wdrożenie <sec:deployment>

Aplikacja jest napisana w języku PHP 8.3+ w oparciu o bazę MySQL lub MariaDB i nie wymaga budowania zasobów front-endowych po stronie serwera (przez użycie Vanilla JS i raw CSS a nie frameworków pokroju Tailwind, Bootstrap, Bulma itp.)

== Wymagania środowiskowe

- **PHP:** wersja `8.3` lub nowsza.
- **Wymagane rozszerzenia PHP:** `pdo`, `pdo_mysql`, `mbstring`, `json` oraz standardowo włączone `dom`, `gd` (wymagane przez generator PDF Dompdf), `openssl`, `ctype`, `filter`, `session`.
- **Baza danych:** MariaDB `10.6+` lub MySQL `8.0+` z obsługą silnika `InnoDB` oraz kodowania `utf8mb4`.
- **Serwer WWW:** Apache `2.4` (z włączonym `mod_rewrite`) lub Nginx + `php-fpm`.
- **Composer:** w wersji `2.x` do instalacji zależności produkcyjnych (`vendor/`).
- **Certyfikat SSL (HTTPS):** wymagany w środowisku produkcyjnym.

== Plik konfiguracyjny .env

Aplikacja wczytuje ustawienia z pliku #filepath(".env") w katalogu głównym projektu (wzorzec znajduje się w #filepath(".env.example")). Skopiuj wzorzec i dostosuj wartości do docelowego środowiska.

#config-block(file: ".env")[```ini
APP_NAME="panambulans"
APP_ENV=production
APP_DEBUG=false
APP_URL=https://ise.panambulans.pl
APP_BASE_PATH=
APP_TIMEZONE=Europe/Warsaw

REQUIRE_HTTPS=true
TRUST_PROXY_HEADERS=false
TRUSTED_PROXIES=

DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=db_name
DB_USERNAME=root
DB_PASSWORD=password121212
DB_CHARSET=utf8mb4 # tej opcji raczej się nie zmienia

SESSION_NAME=PANAMBULANS_SESSID # tej też nie
SESSION_IDLE_TIMEOUT_SECONDS=1800 # tej też nie

PASSWORD_ALGO=argon2id # lub bcrypt
PASSWORD_ARGON2_MEMORY_COST=65536
PASSWORD_ARGON2_TIME_COST=4
PASSWORD_ARGON2_THREADS=1
PASSWORD_BCRYPT_COST=12
PASSWORD_MIN_LENGTH=12
PASSWORD_PWNED_MODE=local # lub hibp
PASSWORD_HIBP_TIMEOUT_SECONDS=2

RATE_LIMIT_GLOBAL_MAX_REQUESTS=120
RATE_LIMIT_GLOBAL_WINDOW_SECONDS=60
RATE_LIMIT_LOGIN_MAX_ATTEMPTS=5
RATE_LIMIT_LOGIN_WINDOW_SECONDS=300
RATE_LIMIT_LOGIN_IP_MAX_ATTEMPTS=15

PAGINATION_PER_PAGE=25
CLEANING_MAX_DURATION_MINUTES=720
EXPORT_MAX_CSV_ROWS=10000
EXPORT_MAX_PDF_ROWS=1000
```]

#data-table(
  table.header[Zmienna][Typ][Znaczenie i uwagi],
  [#key("APP_ENV")], [#dtype("string")], [Wartość `production` wymusza niepuste hasło bazy danych.],
  [#key("APP_DEBUG")], [#dtype("bool")], [Na produkcji zawsze `false`, aby nie ujawniać szczegółów wyjątków.],
  [#key("APP_URL")], [#dtype("string")], [Pełny adres URL aplikacji z protokołem, walidowany przy starcie.],
  [#key("APP_BASE_PATH")], [#dtype("string")], [Pusty dla domeny głównej; przy instalacji w podkatalogu wpisz np. `/ise`.],
  [#key("REQUIRE_HTTPS")], [#dtype("bool")], [Przy `true` żądania HTTP przekierowywane są na HTTPS (308), a POST bez HTTPS jest blokowany (403).],
  [#key("TRUST_PROXY_HEADERS")], [#dtype("bool")], [Włącz `true` tylko wtedy, gdy ruch przechodzi przez reverse proxy np CloudFlare, Nginx proxy, Haproxy itd. itp.],
  [#key("TRUSTED_PROXIES")], [#dtype("string")], [Lista adresów lub podsieci CIDR zaufanych serwerów proxy oddzielona przecinkami.],
  [#key("PASSWORD_PWNED_MODE")], [#dtype("string")], [`local` (lista lokalna haseł których nie można użyć) albo `hibp` (dodatkowe zapytaniedo API Have I Been Pwned).],
)

== Przygotowanie bazy danych i konta administratora

Niezależnie od wybranego serwera wykonaj poniższe kroki inicjalizujące bazę oraz pierwsze konto:

+ Utwórz pustą bazę danych z kodowaniem `utf8mb4_unicode_ci` oraz dedykowanego użytkownika z uprawnieniami do tej bazy.
+ Zaimportuj strukturę tabel z pliku #filepath("database/schema.sql"), a następnie dane startowe (kategorie, jednostki miary, sekcje i czynności sprzątania) z pliku #filepath("database/seed.sql").
+ Upewnij się, że katalogi #filepath("storage/logs"), #filepath("storage/sessions"), #filepath("storage/ratelimit") oraz #filepath("storage/cache") istnieją i mają prawa zapisu dla procesu PHP.
+ Utwórz pierwsze konto administratora z linii poleceń (skrypt działa wyłącznie w trybie CLI i wymaga hasła o długości co najmniej 12 znaków zgodnego z polityką haseł):

#command-block(label: "Inicjalizacja zależności, bazy i pierwszego administratora")[```bash
composer install --no-dev --optimize-autoloader
mysql -u panambulans_user -p panambulans < database/schema.sql
mysql -u panambulans_user -p panambulans < database/seed.sql
php bin/create-admin.php admin admin@mncpoland.pl "Super Admin" "HasloMaslo123"
```]

== Instalacja na serwerze VPS (Ubuntu / Debian)

Na serwerze VPS najlepszą i najbezpieczniejszą praktyką jest wskazanie katalogu #filepath("public") bezpośrednio jako katalogu głównego (`root` lub `DocumentRoot`) serwera WWW. W ten sposób pliki #filepath(".env"), #filepath("src/"), #filepath("config/") i #filepath("storage/") znajdują się całkowicie poza obszarem dostępnym z sieci.

=== Instalacja pakietów i pobranie projektu

#command-block(label: "Instalacja PHP 8.3, bazy MariaDB, serwera WWW i Composera")[```bash
sudo apt update
sudo apt install -y nginx mariadb-server php8.3-fpm php8.3-mysql php8.3-mbstring php8.3-xml php8.3-gd php8.3-curl unzip git certbot python3-certbot-nginx
```]

Skopiuj kod aplikacji np. do katalogu #filepath("/var/www/panambulans"), nadaj właściciela odpowiedniego dla PHP-FPM (`www-data`), skonfiguruj #filepath(".env"), zainstaluj zależności oraz zaimportuj bazę.

#command-block(label: "Uprawnienia katalogów zapisu na VPS")[```bash
sudo chown -R www-data:www-data /var/www/panambulans/storage
sudo chmod -R 750 /var/www/panambulans/storage
```]

=== Wariant A: Konfiguracja Nginx

Utwórz plik witryny w #filepath("/etc/nginx/sites-available/panambulans"):

#config-block(file: "/etc/nginx/sites-available/panambulans")[```nginx
server {
    listen 80;
    server_name ise.panambulans.pl;
    root /var/www/panambulans/public;
    index index.php;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        include snippets/fastcgi-php.conf;
        fastcgi_pass unix:/run/php/php8.3-fpm.sock;
    }

    location ~ /\. {
        deny all;
    }
}
```]

Aktywuj konfigurację i wystaw darmowy certyfikat SSL Lets Encrypt:

#command-block(label: "Włączenie witryny Nginx i certyfikat SSL")[```bash
sudo ln -s /etc/nginx/sites-available/panambulans /etc/nginx/sites-enabled/
sudo nginx -t
sudo systemctl reload nginx
sudo certbot --nginx -d ise.panambulans.pl
```]

=== Wariant B: Konfiguracja Apache 2.4

Jeśli korzystasz z Apacha zamiast Nginxa, włącz moduł `rewrite` i wskaż #filepath("/var/www/panambulans/public") jako `DocumentRoot`:

#config-block(file: "/etc/apache2/sites-available/panambulans.conf")[```apache
<VirtualHost *:80>
    ServerName ise.panambulans.pl
    DocumentRoot /var/www/panambulans/public

    <Directory /var/www/panambulans/public>
        AllowOverride All
        Require all granted
    </Directory>

    ErrorLog ${APACHE_LOG_DIR}/panambulans_error.log
    CustomLog ${APACHE_LOG_DIR}/panambulans_access.log combined
</VirtualHost>
```]

#command-block(label: "Włączenie mod_rewrite i konfiguracji Apache")[```bash
sudo a2enmod rewrite
sudo a2ensite panambulans.conf
sudo systemctl reload apache2
```]

== Instalacja na hostingu DirectAdmin (np. CyberFolks)

Na serwerach współdzielonych z panelem DirectAdmin domena domyślnie serwuje pliki z katalogu #filepath("domains/<twoja-domena>/public_html").

=== Krok 1: Wersja PHP i rozszerzenia w panelu

+ Zaloguj się do panelu DirectAdmin (np. w CyberFolks).
+ Wejdź w ustawienia domeny lub sekcję **Wybór wersji PHP** (**Select PHP version**).
+ Ustaw wersję **PHP 8.3** (lub nowszą).
+ Sprawdź, czy aktywne są rozszerzenia: `pdo_mysql`, `mbstring`, `dom`, `xml`, `gd`, `json`.

=== Krok 2: Utworzenie bazy danych i import schematu

+ W DirectAdmin przejdź do sekcji **Zarządzanie bazami MySQL** (**MySQL Management**).
+ Kliknij **Utwórz nową bazę danych**, wpisz nazwę bazy, użytkownika oraz silne hasło i zapisz dane.
+ Otwórz **phpMyAdmin** (link dostępny w panelu bazy lub menu DirectAdmin), wybierz utworzoną bazę i w zakładce **Import** wgraj kolejno:
  - najpierw plik #filepath("database/schema.sql"),
  - następnie plik #filepath("database/seed.sql").

=== Krok 3: Wgranie plików i ustawienie katalogu publicznego

Zalecany układ na DirectAdmin (utrzymujący pliki wrażliwe poza #filepath("public_html")):

+ Połącz się przez SFTP lub SSH i wgraj projekt do katalogu #filepath("domains/<twoja-domena>/panambulans") (obok #filepath("public_html"), a nie do jego środka).
+ Jeśli na serwerze dostępny jest Composer przez SSH, zainstaluj zależności w katalogu aplikacji. Jeśli nie masz Composera na serwerze, wykonaj `composer install --no-dev --optimize-autoloader` lokalnie na komputerze z PHP 8.3 i wgraj gotowy katalog #filepath("vendor/") przez SFTP.
+ Usuń pusty katalog #filepath("public_html") (jeśli nie ma tam innych plików) i utwórz dowiązanie symboliczne wskazujące na #filepath("panambulans/public"):

#command-block(label: "Konfiguracja katalogu na DirectAdmin przez SSH")[```bash
cd ~/domains/twoja-domena.pl
rm -rf public_html
ln -s panambulans/public public_html
```]

#note[
  Jeśli nie możesz zastąpić #filepath("public_html") dowiązaniem symbolicznym ani zmienić katalogu głównego domeny w DirectAdminie to możesz wgrać caly projekt bezpośrednio do #filepath("public_html"). Główny plik #filepath(".htaccess") w repozytorium zawiera reguły przekierowujące ruch do #filepath("public/") oraz blokujące dostęp HTTP do #filepath(".env"), #filepath("src/"), #filepath("config/"), #filepath("storage/"), #filepath("database/") i #filepath("vendor/"). Po wgraniu zawsze sprawdź w przeglądarce, czy wejście na `https://panambulans.pl/.env` zwraca błąd `403 Forbidden`.
]

Jeśli instalujesz aplikację w podkatalogu (np. `https://twoja-domena.pl/ise`), wpisz w pliku #filepath(".env") wartość #key("APP_BASE_PATH")=`/ise`.

=== Krok 4: Konfiguracja .env, SSL i pierwsze konto administratora

+ Wgraj lub utwórz plik #filepath(".env") w katalogu głównym aplikacji. Jako #key("DB_HOST") podaj zwykle `localhost` (zgodnie z ustawieniem hostingu w DirectAdmin), a #key("DB_DATABASE") i #key("DB_USERNAME") podaj wraz z prefiksem konta (np. `user123_ise`).
+ W DirectAdmin w sekcji **Certyfikaty SSL** wygeneruj darmowy certyfikat **Lets Encrypt** dla swojej domeny i ustaw `REQUIRE_HTTPS=true` oraz `APP_URL=https://panambulans.pl` w #filepath(".env").
+ Nadaj uprawnienia zapisu dla podkatalogów #filepath("storage/"):

#command-block(label: "Uprawnienia i utworzenie administratora przez SSH na DirectAdmin")[```bash
cd ~/domains/panambulans.pl/panambulans
chmod -R 750 storage
php bin/create-admin.php admin admin@panambulans.pl "Super admin" "Adminek1@3"
```]