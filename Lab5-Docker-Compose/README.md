# Лабораторна робота №5 — Docker Compose та LEMP-стек

**Тема:** Використання Docker Compose для розгортання мультиконтейнерних додатків  
**Середовище:** Windows (PowerShell) → Vagrant + VirtualBox → Ubuntu 24.04 → Docker Engine + Docker Compose V2

## Мета роботи

Ознайомитися з Docker Compose, навчитися описувати сервіси у YAML-файлі, створити двоконтейнерний застосунок Nginx + PHP-FPM, розгорнути повний LEMP-стек із MySQL, налаштувати phpMyAdmin та перевірити взаємодію й збереження даних між перезапусками контейнерів.

## Технології та компоненти

| Компонент | Призначення |
|---|---|
| Linux / Ubuntu 24.04 | Середовище виконання Docker у віртуальній машині |
| Docker Engine | Створення й запуск контейнерів |
| Docker Compose V2 (перевірено: 2.40.3) | Керування багатоконтейнерним застосунком із YAML-конфігурації |
| Nginx (`web`) | HTTP-сервер, проксі до PHP-FPM через FastCGI |
| PHP-FPM (`php`, PHP 8.2) | Виконання PHP-застосунку |
| MySQL (`db`, перевірено: 8.4.13) | Зберігання повідомлень |
| phpMyAdmin (`phpmyadmin`) | Вебінтерфейс адміністрування MySQL |
| Docker Volume (`db_data`) | Постійне збереження даних MySQL |

**LEMP**: Linux, Nginx (Engine-X), MySQL і PHP.

### Архітектура

```text
Браузер Windows
  ├── localhost:8080 ──(Vagrant forwarded port)──> Ubuntu:8080
  │                                               │
  │                                               ▼
  │                                         Nginx (web:80)
  │                                               │ FastCGI
  │                                               ▼
  │                                         PHP-FPM (php:9000)
  │                                               │ MySQL protocol
  │                                               ▼
  │                                          MySQL (db:3306)
  │                                               │
  │                                               ▼
  │                                        Docker volume db_data
  │
  └── localhost:8081 ──(Vagrant forwarded port)──> phpMyAdmin (:80)
                                                  │
                                                  └──> MySQL (db:3306)
```

У межах мережі Compose контейнери звертаються один до одного **за іменами сервісів** (`php`, `db`). Порт бази даних не публікується на Windows-хост.

## Структура проєкту

```text
Lab5-Docker-Compose/
├── .env.example
├── Dockerfile.php
├── docker-compose.yml
├── app/
│   ├── config.php
│   └── index.php
├── nginx/
│   └── default.conf
└── screenshots/
    ├── 01-compose-installation.png
    ├── 02-compose-project-structure.png
    ├── 03-nginx-php-running.png
    ├── 04-phpinfo-browser.png
    ├── 05-lemp-project-structure.png
    ├── 06-lemp-containers-running.png
    ├── 07-lemp-web-app.png
    ├── 08-mysql-messages.png
    ├── 09-phpmyadmin-running.png
    ├── 10-phpmyadmin-database.png
    ├── 11-lemp-restart.png
    └── 12-docker-volume-persistence.png
```

> Файл `.env` створюється локально з `.env.example`, містить навчальні облікові дані та **не додається до Git**. Наявні у прикладі паролі слід змінити перед запуском.

## 1. Підготовка середовища

Для роботи використано віртуальну машину `LabDocker` (Vagrant + VirtualBox, Ubuntu 24.04). Перевірено активний Docker Engine і встановлено Docker Compose V2:

```bash
sudo systemctl is-active docker
sudo docker compose version
```

Одержано `active` та `Docker Compose version 2.40.3`.

![Перевірка Docker Compose](screenshots/01-compose-installation.png)

*Рисунок 1 — Перевірка Docker Engine і встановленої версії Docker Compose.*

### Налаштування доступу із Windows

Для відкриття сайтів із браузера Windows у `Vagrantfile` налаштовано перенаправлення портів віртуальної машини:

```ruby
config.vm.network "forwarded_port", guest: 8080, host: 8080
config.vm.network "forwarded_port", guest: 8081, host: 8081
```

Після зміни `Vagrantfile` було виконано `vagrant reload`, а результат перевірено через `vagrant port`.

## 2. Попередній проєкт: Nginx + PHP-FPM

Спочатку створено окремий навчальний каталог `~/docker_compose_lab` з файлами `app/index.php`, `nginx.conf` і `docker-compose.yml`. PHP-сторінка виконувала функцію `phpinfo()`, Nginx передавав PHP-запити контейнеру `php` через `fastcgi_pass php:9000`.

Основні команди:

```bash
sudo docker compose config -q
sudo docker compose up -d
sudo docker compose ps
curl -I http://localhost:8080
curl -s http://localhost:8080 | head -n 10
```

Перевірка показала `HTTP/1.1 200 OK` та HTML-вміст сторінки `phpinfo()`. Після налаштування Vagrant сторінка відкривалася в Chrome у Windows.

![Структура попереднього проєкту](screenshots/02-compose-project-structure.png)

*Рисунок 2 — Файли проєкту Nginx + PHP і перевірка конфігурації.*

![Запуск Nginx і PHP](screenshots/03-nginx-php-running.png)

*Рисунок 3 — Запущені контейнери й успішна HTTP-перевірка.*

![Сторінка phpinfo](screenshots/04-phpinfo-browser.png)

*Рисунок 4 — Сторінка `phpinfo()` у браузері Windows.*

## 3. Повний LEMP-стек

Для основного застосунку створено файли `docker-compose.yml`, `Dockerfile.php`, `nginx/default.conf`, `app/config.php`, `app/index.php`.

Файл **`docker-compose.yml`** описує чотири сервіси:

- `web`: Nginx, порт `8080:80`;
- `php`: власний PHP-образ, змінні середовища для підключення до MySQL;
- `db`: MySQL, перевірка готовності `healthcheck`, том `db_data`;
- `phpmyadmin`: вебінтерфейс MySQL, порт `8081:80`.

Файл **`Dockerfile.php`** створює образ на базі `php:8.2-fpm` та встановлює розширення `mysqli` і `pdo_mysql`.

У конфігурації Nginx `fastcgi_pass php:9000` передає PHP-запити до сервісу `php`. У `app/config.php` функція `getenv()` отримує `DB_HOST`, `DB_USER`, `DB_PASSWORD`, `DB_NAME` зі змінних середовища.

PHP-застосунок:

1. Підключається до MySQL і створює таблицю `messages`, якщо її немає.
2. Приймає текст повідомлення через HTML-форму.
3. Зберігає його параметризованим SQL-запитом.
4. Виводить повідомлення в браузері з HTML-екрануванням.

![Структура LEMP](screenshots/05-lemp-project-structure.png)

*Рисунок 5 — Структура повного LEMP-проєкту.*

### Підготовка до запуску

У каталозі проєкту створити власний `.env` з прикладу та задати **локальні навчальні** значення замість `change-me`:

```bash
cp .env.example .env
nano .env
```

Потім перевірити конфігурацію і зібрати образ PHP:

```bash
sudo docker compose config -q
sudo docker compose build php
sudo docker compose run --rm --no-deps php php -l /var/www/html/index.php
sudo docker compose run --rm --no-deps php php -l /var/www/html/config.php
```

Запуск:

```bash
sudo docker compose up -d
sudo docker compose ps
```

> Не запускайте паралельно другий проєкт із тими самими опублікованими портами `8080` і `8081`. Зупиніть попередній Compose-проєкт командою `sudo docker compose down` **у його власній директорії**. Не використовуйте `down -v`, якщо потрібно зберегти MySQL.

![Запуск LEMP](screenshots/06-lemp-containers-running.png)

*Рисунок 6 — Запуск Nginx, PHP-FPM і MySQL; база даних має стан `healthy`.*

## 4. Перевірка вебзастосунку та MySQL

У Windows відкрито **http://localhost:8080**. Через форму додано тестове українське повідомлення; після надсилання воно з'явилося у списку.

![Повідомлення у браузері](screenshots/07-lemp-web-app.png)

*Рисунок 7 — Робоча HTML-форма та збережене повідомлення.*

Запис перевірено безпосередньо в MySQL:

```bash
sudo docker compose exec db mysql --default-character-set=utf8mb4 -uwebuser -p webdb
```

У консолі MySQL:

```sql
SHOW TABLES;
SELECT id, text FROM messages;
```

Таблиця `messages` існувала й містила тестовий запис. В окремій перевірці виявлено, що консольний MySQL-клієнт використовував `character_set_results = latin1`, через що українські символи відображалися як `?`. Команда `SET NAMES utf8mb4;` виправила відображення в поточному сеансі; дані в таблиці не були втрачені.

![Перевірка MySQL](screenshots/08-mysql-messages.png)

*Рисунок 8 — SQL-перевірка таблиці `messages` і коректного відображення українського тексту.*

## 5. Додаткове завдання: phpMyAdmin

У Compose додано сервіс `phpmyadmin`, який підключається до сервісу `db` за `PMA_HOST: db` і публікує порт `8081:80`.

Після запуску перевірено:

```bash
sudo docker compose config --services
sudo docker compose ps
curl -I http://localhost:8081
```

Одержано HTTP-відповідь `200 OK`. Через **http://localhost:8081** здійснено вхід до phpMyAdmin, відкрито `webdb` → `messages` та переглянуто раніше створений запис.

![Запуск phpMyAdmin](screenshots/09-phpmyadmin-running.png)

*Рисунок 9 — Чотири сервіси запущено; phpMyAdmin відповідає на порту 8081.*

![Дані в phpMyAdmin](screenshots/10-phpmyadmin-database.png)

*Рисунок 10 — Повідомлення в таблиці `messages` через phpMyAdmin.*

## 6. Збереження даних у Docker Volume

Щоб перевірити збереження даних, контейнери було видалено й повторно створено **без видалення томів**:

```bash
sudo docker compose down
sudo docker compose up -d
sudo docker compose ps
```

Після повторного запуску MySQL отримав статус `healthy`. Повторний SQL-запит показав, що повідомлення залишилося в таблиці `messages`. Отже, дані збереглися завдяки іменованому тому `db_data`.

![Повторний запуск](screenshots/11-lemp-restart.png)

*Рисунок 11 — Усі сервіси працюють після повторного створення контейнерів.*

![Перевірка тома](screenshots/12-docker-volume-persistence.png)

*Рисунок 12 — SQL-запит підтверджує збереження повідомлення після перезапуску.*

## 7. Додаткова перевірка конфігурації для GitHub

Перед публікацією навчальні облікові дані винесено з `docker-compose.yml` і `app/config.php` у локальний `.env`. Опублікований `.env.example` показує необхідні параметри без реального пароля. У репозиторії `.env` ігнорується через `.gitignore`.

Окремо перевірено підготовлену версію:

```bash
sudo docker compose config -q
sudo docker compose config --services
sudo docker compose build php
sudo docker compose run --rm --no-deps php php -l /var/www/html/config.php
```

Синтаксис PHP правильний. Перевірка показала, що змінні `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASSWORD` доступні всередині контейнера PHP. За допомогою одноразового PHP-контейнера й уже працюючого MySQL проведено реальну перевірку підключення: `MySQL connection: OK`.

**Межа перевірки:** опубліковану копію з `.env` не запускали окремо як другий повний набір із чотирьох контейнерів, оскільки основний LEMP-проєкт уже використовував порти 8080 та 8081. Натомість перевірено конфігурацію, PHP та підключення до наявної MySQL.

## Основні команди Docker Compose

| Команда | Призначення |
|---|---|
| `sudo docker compose config -q` | Перевірити конфігурацію Compose |
| `sudo docker compose config --services` | Перелічити сервіси |
| `sudo docker compose build php` | Зібрати образ PHP із Dockerfile |
| `sudo docker compose up -d` | Запустити сервіси у фоновому режимі |
| `sudo docker compose ps` | Подивитися стан контейнерів |
| `sudo docker compose logs --tail=50 phpmyadmin` | Переглянути журнали окремого сервісу |
| `sudo docker compose exec db ...` | Виконати команду всередині MySQL-контейнера |
| `sudo docker compose down` | Видалити контейнери та мережу, **зберігаючи іменований том** |
| `sudo docker compose down -v` | Видалити також томи — **не використовувати, якщо потрібні дані** |

## Висновок

У лабораторній роботі розгорнуто багатоконтейнерний LEMP-застосунок за допомогою Docker Compose. Спочатку перевірено Nginx і PHP-FPM, потім налаштовано MySQL та форму збереження повідомлень, а також додано phpMyAdmin. Перевірено взаємодію сервісів за іменами в мережі Compose, HTTP-доступ із Windows через порти Vagrant і збереження даних у Docker Volume після повторного створення контейнерів. Для публікації на GitHub конфігурацію адаптовано до використання локального `.env`.

> **Примітка з безпеки:** проєкт призначений для локальної навчальної роботи. Не публікуйте його в інтернеті без окремого налаштування секретів, доступу до MySQL/phpMyAdmin, HTTPS та інших засобів захисту.
