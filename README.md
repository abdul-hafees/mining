MINER MANAGER

Laravel app to manage mining machines.

PART 2 code review question answer is in CODE_REVIEW.md

PART 3 deployment question answer is in DEPLOYMENT.md

SETUP:
- composer install
- copy .env.example to .env and run php artisan key:generate
- create empty file database/database.sqlite (or use mysql in .env)
- php artisan migrate --seed
- php artisan serve

Login with alice@example.com / password or bob@example.com / password

FEATURES:
- register and login with 2FA (google authenticator)
- add miners and change pool url, only your own miners
- other users miners give 404
- pool url only allows stratum+tcp:// or stratum+ssl://
- pool change is rate limited
- every pool change is saved in audit log with user, time, old value, new value and ip
- profile picture upload, php file renamed to jpg gets rejected
- image is redrawn as new jpg so hidden code inside is removed
- images stored outside public folder so they cant run

TESTS:
- php artisan test
- test for user cant change another users miner
- test for fake image upload
