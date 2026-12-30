# Rocket-Lab
Take-Home Test: Space Ground Software Industry

## Setup Installation
Do the following steps from inside the Rocket-Lab Repo.

1. Copy `.env.example` to `.env`
```
cp .env.example .env
```

2. Install backend dependencies using a temp Docker Container
```
docker run --rm \
  -u "$(id -u):$(id -g)" \
  -v "$(pwd):/var/www/html" \
  -w /var/www/html \
  laravelsail/php84-composer:latest \
  composer install --ignore-platform-reqs
```

3. Add the `sail` command as an alias, it is what we will use to manage out Docker stack
```
echo "alias sail='sh \$([ -f sail ] && echo sail || echo vendor/bin/sail)'" >> ~/.bash_aliases
source ~/.bashrc
```

4. Run the following commands to initilize the project:

Bring up the containers in detached state
```
sail up -d
```
Generate a new application key
```
sail php artisan key:generate
```

Migrate the application Database
```
sail php artisan migrate
```

Install frontend dependencies
```
sail npm install
```

Optionally clear out the cache (I shouldn't have placed any cache in the repo but if you get issues, try running this)
```
sail php artisan optimize:clear
```

5. To bring everything down, run one of the following:

To STOP the containers but keep everying "cached"
```
sail stop
```

To bring down the containers but keep the volumes (persist DB and cache)
```
sail down
```

To bring down the containers and the volumes
```
sail down -v
```

## My Approuch
## Assumptions Made
## Application Testing