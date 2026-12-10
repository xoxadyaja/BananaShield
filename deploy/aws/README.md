# AWS EC2 deployment

This stack runs the public Laravel application, an internal-only FastAPI/EfficientNet service, Nginx, and Caddy on one EC2 instance. PostgreSQL remains in Supabase.

## Prerequisites

- An Ubuntu 24.04 EC2 instance with at least 2 GB RAM; use 4 GB if TensorFlow has memory pressure.
- An Elastic IP and a domain whose A record points to that IP.
- A security group that permits TCP 80 and 443 from the internet, and permits SSH (TCP 22) only from your own IP address.
- Docker Engine and Docker Compose plugin installed on the instance.
- The EfficientNet model file available locally at `ai-service/model_files/bananashield_v2_efficientnet_b0_20261129.keras`. Model files are intentionally not committed to Git.

Do not expose port 8001. The FastAPI service is reachable only from Laravel through Docker's internal network.

## Server setup

On the EC2 instance:

```bash
sudo apt-get update
sudo apt-get install -y ca-certificates curl git
curl -fsSL https://get.docker.com | sudo sh
sudo usermod -aG docker "$USER"
newgrp docker

git clone YOUR_REPOSITORY_URL bananashield
cd bananashield
mkdir -p ai-service/model_files
```

Copy the validated model artifacts from your development computer to the server. Replace the placeholders with your EC2 username and Elastic IP:

```powershell
scp .\ai-service\model_files\bananashield_v2_efficientnet_b0_20261129.keras ubuntu@EC2_ELASTIC_IP:~/bananashield/ai-service/model_files/
scp .\ai-service\model_files\bananashield_v2_class_names.json ubuntu@EC2_ELASTIC_IP:~/bananashield/ai-service/model_files/
```

## Configure secrets

```bash
cd ~/bananashield/deploy/aws
cp .env.production.example .env.production
chmod 600 .env.production
```

Edit `.env.production` using a terminal editor. Set all placeholders, especially:

- `APP_DOMAIN` and `APP_URL` to the real domain.
- `APP_KEY` to an application key generated with `docker compose run --rm web php artisan key:generate --show`.
- `DB_URL` to the Supabase Session Pooler URL, with a URL-encoded password.
- `AI_SERVICE_TOKEN` to a long random token, for example `openssl rand -hex 32`.
- `GEMINI_API_KEY` to your Gemini API key.

Never add `.env.production`, the database password, Gemini key, or model artifact to Git.

## Deploy

Confirm the domain's DNS A record already resolves to the Elastic IP, then run:

```bash
docker compose --env-file .env.production up -d --build
docker compose ps
docker compose logs --tail=100
```

Caddy obtains and renews the TLS certificate automatically after the domain is reachable on ports 80 and 443.

Verify the existing Supabase schema without modifying it:

```bash
docker compose exec web php artisan migrate:status --no-interaction
```

Verify that TensorFlow can load the mounted model:

```bash
docker compose exec ai python -c "from app.main import load_configured_model; load_configured_model(); print('model loaded')"
```

Visit `https://YOUR_DOMAIN/up` for Laravel's health endpoint, then visit your home page.

## Updates and operations

```bash
cd ~/bananashield
git pull
cd deploy/aws
docker compose --env-file .env.production up -d --build
docker image prune -f
```

The `laravel_storage` volume retains uploaded private case images on this one EC2 host. Back up the EC2 EBS volume regularly. Before using multiple servers or auto-scaling, move uploaded images to S3 or another object-storage service; do not share the Docker volume between servers.

If a migration is added in a later application release, review it first, then run:

```bash
docker compose exec web php artisan migrate --force --no-interaction
```
