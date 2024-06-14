<div id="top"></div>

<!-- PROJECT LOGO -->
<br />
<div align="center">
  <a href="https://github.com/DoychinBorisov84/gender-names/README.md">
    <img src="images/logo.png" alt="Logo" width="80" height="80">
  </a>

  <h3 align="center">Gender name</h3>


<!-- ABOUT THE PROJECT -->
## About The Project
Get person's gender based on their names. Loading Database records and filtering them via external API provider. Or using a search field into our page. Exporting the loaded results into CSV. Saving the filtered data into a database and listing the data in our homepage.

[![Product Name Screen Shot][product-screenshot]](https://github.com/DoychinBorisov84/gender-names/images/screenshot.png)

<p align="right">(<a href="#top">back to top</a>)</p>

### Installation
1. **Clone the repository**: into your local machine server directory /gender-names
- [git clone https://gitlab.com/dobodev/gender-names/](https://gitlab.com/dobodev/gender-names)
2. **Navigate to the project directory**:
- cd gender-names
3. Rename the file [.env.example] => [.env]
4. Set the correct environment variables into the [.env] file

### localhost || VM
**Database Setup**:
- import database dump from *_mysql/* folder

**Install Prerequisites**
- cd project root/ =>  composer dump-autolad, so we can use the composer's autoloader for our classes
- cd project root/ => composer update to install required dependencies

**Serve the app**
-- Run your local server in the app root directory

### Dockerize (assuming the host machine has installed Docker Engine && || Docker Desktop)
- **docker compose up --build**
- *(default run setup): go to  http://localhost:8008/*

### Built With
* [PHP](https://www.php.net/)
* [Apache](https://httpd.apache.org/)
* [HTML](https://developer.mozilla.org/en-US/docs/Web/HTML/)
* [CSS](https://developer.mozilla.org/en-US/docs/Web/CSS/)
* [MySql](https://www.mysql.com/)
* [JQuery](https://jquery.com)

<p align="right">(<a href="#top">back to top</a>)</p>

<!-- GETTING STARTED -->
## Getting Started

The project needs installed on your machine :
- PHP: ^8.0
- MySQL: ^8.0
- Apache: ^2.4


<p align="right">(<a href="#top">back to top</a>)</p>

<!-- USAGE EXAMPLES -->
## Usage
Please refer to the about section for now.

<p align="right">(<a href="#top">back to top</a>)</p>

<!-- CONTACT -->
## Contact
LinkedIn - [https://www.linkedin.com/in/doychin-borisov/](https://www.linkedin.com/in/doychin-borisov/)

Project Link: [https://github.com/DoychinBorisov84/gender-names](https://github.com/DoychinBorisov84/gender-names)

<p align="right">(<a href="#top">back to top</a>)</p>

<!-- ACKNOWLEDGMENTS -->
## Acknowledgments

* [Genderize IO](https://genderize.io/)

<p align="right">(<a href="#top">back to top</a>)</p>


<!-- MARKDOWN LINKS & IMAGES -->
[contributors-url]: https://github.com/othneildrew/Best-README-Template/graphs/contributors
[linkedin-url]: https://www.linkedin.com/in/doychin-borisov/
[product-screenshot]: images/screenshot.png
