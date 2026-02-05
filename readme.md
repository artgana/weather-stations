# WebNorth Weather Stations WordPress site
#### Test task by Igor Gana

## Init project with composer:

1. Download composer.phar

`php -r "copy('https://getcomposer.org/installer', 'composer-setup.php');"
php -r "if (hash_file('sha384', 'composer-setup.php') === 'dac665fdc30fdd8ec78b38b9800061b4150413ff2e3b6f88543c636f7cd84f6db9189d43a81e5503cda447da73c7e5b6') { echo 'Installer verified'.PHP_EOL; } else { echo 'Installer corrupt'.PHP_EOL; unlink('composer-setup.php'); exit(1); }"
php composer-setup.php
php -r "unlink('composer-setup.php');"`

2. Run `composer install` to install dependencies or `composer update` to update them

In case if you need this:
`composer clear-cache`

## Init project manually
1. Copy a custom plugin to your WordPress installation
2. Activate custom plugin


### Thanks for reading!
#### This readme file, and the whole test project as well was made by Igor Gana, especially for WebNorth company, as a test task
#### (c) Feb 2025