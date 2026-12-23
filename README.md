<div id="top"></div>

<div align="center">
  <a href="https://github.com/dombodev/gender-names">
    <img src="public/images/logo.svg" alt="Logo" width="80" height="80">
  </a>

  <h1 align="center">Gender Names</h1>

  <p align="center">
    Look up the gender of a first name, store the clear results and export them as CSV.
    <br />
    Plain PHP and MySQL, no framework.
  </p>
</div>

<!-- TABLE OF CONTENTS -->
<details open>
  <summary>Table of Contents</summary>
  <ol>
    <li>
      <a href="#about-the-project">About The Project</a>
      <ul>
        <li><a href="#built-with">Built With</a></li>
      </ul>
    </li>
    <li>
      <a href="#getting-started">Getting Started</a>
      <ul>
        <li><a href="#installation">Installation</a></li>
      </ul>
    </li>
    <li><a href="#contact">Contact</a></li>
    <li><a href="#acknowledgments">Acknowledgments</a></li>
  </ol>
</details>

<!-- ABOUT THE PROJECT -->
## About The Project
<p align="center">
  <img src="public/images/screenshot.png" alt="Desktop view: the search result for Lisa, the source table panel and the stored names" width="74%" valign="top">
  <img src="public/images/screenshot-phone.png" alt="Phone view: the search result for Lisa" width="22%" valign="top">
</p>

- **Search:** checks a first name against the public [genderize.io](https://genderize.io/) API and shows gender, probability and sample size
- **Store:** saves only valid names with a clear result, each name once
- **Process a source table:** splits full names into parts and keeps the ones that are first names
- **Browse:** loads the names over AJAX, page by page, filtered by gender
- **Export:** downloads the selected names as CSV

<p align="center">
  <img src="public/images/screenshot-filter.png" alt="The stored names filtered to female names, with the CSV export next to the filter" width="97%">
</p>

Originally written by hand between 2021 and 2024. Modernized in 2026 with AI assistance: interface, error handling, tests and CI.

<p align="right">(<a href="#top">back to top</a>)</p>

<!-- BUILT WITH -->
### Built With
* [![PHP][PHP.net]][PHP-url]
* [![MySQL][MySQL.com]][MySQL-url]
* [![Bootstrap][Bootstrap.com]][Bootstrap-url]
* [![Javascript][JavaScript.org]][JavaScript-url]
* [![JQuery][JQuery.com]][JQuery-url]
* [![Apache][Apache.org]][Apache-url]
* [![CSS][CSS.org]][CSS-url]
* [![HTML][HTML.org]][HTML-url]

<p align="right">(<a href="#top">back to top</a>)</p>

<!-- GETTING STARTED -->
## Getting Started

Run it with Docker, or on a local PHP and MySQL setup.

<p align="right">(<a href="#top">back to top</a>)</p>

<!-- INSTALLATION -->
### Installation
1. Clone the repository from [GitHub](https://github.com/dombodev/gender-names) and enter it:
   ```bash
   git clone https://github.com/dombodev/gender-names.git
   cd gender-names
   ```
2. Create the environment file and adjust the values if needed:
   ```bash
   cp .env.example .env
   ```

### Docker
Requires Docker Engine or Docker Desktop.

```bash
docker compose up --build
```

Open http://localhost:8008/. The database is imported from `_mysql/` on the first run.

### Local server or VM
Requires PHP 8.5 (with `curl` and `pdo_mysql`), Composer, MySQL and Apache with `mod_rewrite`.

1. Import the dump from `_mysql/` into your database and set `DB_HOST` and the other `DB_*` values in `.env`.
2. Install the dependencies:
   ```bash
   composer install
   ```
3. Serve the project root with Apache.

### Checks

| Command | What it does |
|---|---|
| `composer phpcs` | Check the PHP code against PSR-12 |
| `composer phpcbf` | Fix what can be fixed automatically |
| `composer phpstan` | Static analysis |
| `composer test` | All tests; the integration tests call the live Genderize API, the database tests are skipped |
| `composer test -- tests/Unit` | Unit tests only |
| `ops/gate.sh` | Code style, static analysis, unit tests and database tests on the current code, in Docker with a throwaway MySQL |

With Docker, prefix a `composer` command with `docker compose exec gender_names_php_apache`. The image holds a copy of the code, so rebuild after changing files.

### Database backup (Docker)

| Command | What it does |
|---|---|
| `ops/backup.sh` | Save the database to `backups/` |
| `ops/restore.sh` | Load the newest backup into a separate database, `restore_check`, to check it |
| `ops/restore.sh <file> <database>` | Load a backup into the named database and replace its tables |

<p align="right">(<a href="#top">back to top</a>)</p>

<!-- ACKNOWLEDGMENTS -->
## Acknowledgments
* <strong>Genderize IO</strong>: https://api.genderize.io

<p align="right">(<a href="#top">back to top</a>)</p>

<!-- CONTACT -->
## Contact
LinkedIn - [https://www.linkedin.com/in/doychin-borisov/](https://www.linkedin.com/in/doychin-borisov/)

<p align="right">(<a href="#top">back to top</a>)</p>


<!-- MARKDOWN LINKS & IMAGES -->
[PHP.net]: https://img.shields.io/badge/php-%23777BB4.svg?style=for-the-badge&logo=php&logoColor=white
[PHP-url]: https://www.php.net/
[MySQL.com]: https://img.shields.io/badge/mysql-%2300f.svg?style=for-the-badge&logo=mysql&logoColor=white
[MySQL-url]: https://www.mysql.com/
[Bootstrap.com]: https://img.shields.io/badge/Bootstrap-563D7C?style=for-the-badge&logo=bootstrap&logoColor=white
[Bootstrap-url]: https://getbootstrap.com
[JQuery.com]: https://img.shields.io/badge/jQuery-0769AD?style=for-the-badge&logo=jquery&logoColor=white
[JQuery-url]: https://jquery.com
[JavaScript.org]: https://img.shields.io/badge/-JavaScript-F7DF1E?style=flat-square&logo=javascript&logoColor=black
[JavaScript-url]: https://developer.mozilla.org/en-US/docs/Web/JavaScript
[Apache.org]: https://img.shields.io/badge/apache-%23D42029.svg?style=for-the-badge&logo=apache&logoColor=white
[Apache-url]: https://httpd.apache.org
[CSS.org]: https://img.shields.io/badge/css3-%231572B6.svg?style=for-the-badge&logo=css3&logoColor=white
[CSS-url]: https://developer.mozilla.org/en-US/docs/Web/CSS

[HTML.org]: https://img.shields.io/badge/html5-%23E34F26.svg?style=for-the-badge&logo=html5&logoColor=white
[HTML-url]: https://developer.mozilla.org/en-US/docs/Web/HTML

[linkedin-url]: https://www.linkedin.com/in/doychin-borisov/
