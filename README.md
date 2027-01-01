# Rocket-Lab
Take-Home Test: Space Ground Software Industry

Run Setup first then visit:

Laravel frontend and backend. I used the Laravel frontend for testing, see approuch section.
```
http://localhost/telemetry
```

Vue frontend and Laravel API backend
```
http://localhost/telemetry-vue
```

### Caveat

Since I wanted to keep the Laravel frontend as part of my delivery to show case it, the api routes are prexised with `api` as shown below, this is standard practice for Laravel.
```
http://localhost/api/telemetry
```

## Setup & Installation

This project was built on a Windows machine using Docker and WSL. You will need Docker installed to run this application. All of the following commands are geared to be run inside a Linux-based shell (macOS should also work).

Perform the following steps from inside the Rocket-Lab repository:

1. Copy `.env.example` to `.env`:
```bash
cp .env.example .env
```

2. Install backend dependencies using a temporary Docker container:
```bash
docker run --rm \
  -u "$(id -u):$(id -g)" \
  -v "$(pwd):/var/www/html" \
  -w /var/www/html \
  laravelsail/php84-composer:latest \
  composer install --ignore-platform-reqs
```

3. Add the `sail` command as an alias, which will be used to manage our Docker stack:
```bash
echo "alias sail='sh \$([ -f sail ] && echo sail || echo vendor/bin/sail)'" >> ~/.bash_aliases
source ~/.bashrc
```

4. Run the following commands to initialize the project:

Bring up the containers in detached mode:
```bash
sail up -d
```

Generate a new application key:
```bash
sail php artisan key:generate
```

Migrate the application database. This might take a few minutes (around 90 seconds on my machine); it will seed the database with 10 satellites, each with 100,000 telemetry records over 4 days (1 million total records):
```bash
sail php artisan migrate --seed
```

Install frontend dependencies:
```bash
sail npm install
```

Optionally clear out the cache (no cache should be present in the repo, but if you run into issues, try running this):
```bash
sail php artisan optimize:clear
```

5. Build the frontend:
```bash
sail npm run build
```

6. To bring everything down:
```bash
sail down
```

## My Approach

I am most familiar with Laravel, so I chose it for my backend framework since the choice was up to me. Laravel is very full-featured—it has all the modern tooling one could possibly want already integrated, so setup and configuration are minimal. It is a great choice for a project like this with a tight time constraint, since all I needed to do was adjust the default configuration slightly, which is a lot easier and faster than integrating all of the tooling by hand. Out of the box, Laravel alone with a Blade and Livewire frontend can accomplish everything required in the project specifications, except for the hard requirement of needing to use a modern frontend framework.

The downside of Laravel is twofold: first, it is not the best choice for apps that require high-throughput data streaming (like a live telemetry dashboard). The ORM will not be able to keep up; a workaround would be to write to the database in chunks of thousands of records, which would introduce a delay for users viewing the live data. The second downside is that although Laravel includes all the bells and whistles without tedious configuration, it is very opinionated in how applications are built—there is usually only one way: the Laravel way.

For the frontend, I went with Vue. Although I have used it before, I am not deeply familiar with it. After a quick analysis of React, Vue, and Angular, Vue had the fastest learning curve, so I chose it. I am not a Vue expert, I refreshed and learned what I needed for this assignment.

I built the entire project with Laravel first, hitting all of the objectives and bonus features (except for the modern frontend framework and the loading spinner since it has a "spinner" in the browser tab), and left it in as a bonus. The final commit has both frontends and a Laravel backend and hits all the requierments and bonus objectives with one caveat detailed above in that section. I am hoping these two deveations from the original assignment are negligible and do not auto eliminate me from consideration. 

## Assumptions Made

The specification was a bit open-ended in its wording, so I made the following assumptions:

### Frontend and Backend Can Live in the Same Repo

The spec did not explicitly state they had to be in separate repositories, so I placed them in the same repo and Docker container. This was very helpful for avoiding CORS issues during setup and deployment.

### This Is a Telemetry Analysis Application vs. a Real-Time Dashboard

I assumed this application will be used for telemetry analysis rather than as a real-time telemetry dashboard. With that in mind, I did not have to worry about streaming high-frequency data directly into the database, making Laravel's ORM viable. I included a seeder that populates the database with 1 million records to validate performance at scale. It can easily be modified to seed 10 million or more, though the seed time becomes quite long (1 million records takes about 90 seconds on my machine with MySQL, fast with SQLite).

### This Application Will Never Go to Production

Because this is a take-home demo application and will not go into production, I modified `.env.example` to contain the exact configuration needed to run it in development mode. It contains plaintext, insecure passwords stored directly in the repo—not something you should ever do in real projects, but I did not want reviewers to spend extra time getting the app running through tedious configuration steps. The `APP_KEY` was omitted since it needs to be generated per environment for encryption, so a new key is created during setup.

### The Terminal This App Will Be Run From Is Not PowerShell

I built this app on a Windows machine using WSL as my interface into Docker, so all host commands are written for a Linux shell. I did not provide PowerShell equivalents, though you could still deploy it via PowerShell since the entire stack runs inside Docker containers.

## Application Testing

### Backend

Tests are located in the `tests` directory.

Run the entire test suite:
```bash
sail artisan test
```

Run only unit tests:
```bash
sail artisan test --testsuite=Unit
```

Run only feature (functional) tests:
```bash
sail artisan test --testsuite=Feature
```

### Frontend

Tests are located in the `resources\js\components\__tests__` directory.

```bash
sail npm test
```

