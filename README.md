# 🤖 Sentimental ChatBot

> A full-stack AI chatbot with **real-time emotion detection** and **Groq-powered LLM responses** — built with Laravel 12, React + Vite, and a Python Flask emotion service, all orchestrated via Docker.

---

## 📋 Table of Contents

- [Project Overview](#project-overview)
- [Architecture](#architecture)
- [Prerequisites](#prerequisites)
- [API Keys — What You Need & Where to Get Them](#api-keys--what-you-need--where-to-get-them)
- [Quick Start (Docker)](#quick-start-docker)
- [Local Development (Without Docker)](#local-development-without-docker)
- [Environment Variables Reference](#environment-variables-reference)
- [Project Structure](#project-structure)
- [Troubleshooting](#troubleshooting)

---

## Project Overview

This chatbot analyses the **sentiment/emotion** of user messages (via a HuggingFace model running locally in a Flask microservice) and generates **context-aware AI responses** using the **Groq API** (fast LLaMA inference). The frontend is a React SPA; the backend is a Laravel 12 REST API; everything runs in Docker.

| Service | Tech | URL |
|---------|------|-----|
| Frontend | React + Vite + Nginx | `http://localhost:8501` |
| Backend API | Laravel 12 (PHP) | `http://localhost:8001` |
| Emotion AI | Python Flask + HuggingFace | `http://localhost:5001` |
| Database | MySQL 8.0 | `localhost:3306` |

---

## Architecture

```
sentimental_chatBot/
├── frontend_bot/          # React + Vite SPA
├── backend_bot/           # Laravel 12 API
│   ├── Dockerfile         # PHP/Laravel container
│   └── Dockerfile.emotion # Python/Flask emotion container
├── docker-compose.yml     # Orchestrates all 4 services
├── .env.docker            # ✅ Committed — non-secret defaults
└── .env.docker.local      # 🔒 Git-ignored — YOUR REAL SECRETS GO HERE
```

---

## Prerequisites

Make sure you have the following installed:

- **Docker Desktop** ≥ 4.x → [Download](https://www.docker.com/products/docker-desktop)
- **Git** → [Download](https://git-scm.com/downloads)
- *(Optional — for local dev without Docker)*
  - PHP 8.2+ with Composer
  - Node.js 20+ with npm
  - MySQL 8.0
  - Python 3.10+

---

## API Keys — What You Need & Where to Get Them

This project requires **2 API keys**. Without them the app will start but AI features will not work.

---

### 1. 🟠 Groq API Key *(required for AI chat responses)*

Groq provides extremely fast, free-tier LLM inference (LLaMA 3, Mixtral, etc.).

**How to get it:**
1. Go to **[console.groq.com](https://console.groq.com)**
2. Sign up / Log in (free)
3. Navigate to **API Keys** → click **"Create API Key"**
4. Copy the key — it looks like `gsk_xxxxxxxxxxxxxxxxxxxxxxxxxxxx`

**Where to place it:**

In `.env.docker.local` (create this file if it doesn't exist — it's git-ignored):

```env
GROQ_API_KEY=gsk_xxxxxxxxxxxxxxxxxxxxxxxxxxxx
```

---

### 2. 🟡 HuggingFace API Token *(required for emotion model download)*

Used to download the emotion-detection model on first run. Free account is sufficient.

**How to get it:**
1. Go to **[huggingface.co/settings/tokens](https://huggingface.co/settings/tokens)**
2. Sign up / Log in (free)
3. Click **"New token"** → select **"Read"** role → copy the token
4. It looks like `hf_xxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx`

**Where to place it:**

In `.env.docker.local`:

```env
HUGGINGFACE_API_KEY=hf_xxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx
```

---

### Where `.env.docker.local` Lives

Create the file at the **project root** (same level as `docker-compose.yml`):

```
sentimental_chatBot/
├── docker-compose.yml
├── .env.docker            ← committed, no secrets
└── .env.docker.local      ← 🔒 YOU CREATE THIS — never committed
```

**Full `.env.docker.local` template:**

```env
# ============================================================
# .env.docker.local — SECRETS FILE (never commit this)
# Copy this template, fill in your real keys, save the file.
# ============================================================

GROQ_API_KEY=gsk_your_groq_api_key_here
HUGGINGFACE_API_KEY=hf_your_huggingface_token_here
```

> ⚠️ **Never paste real keys into `.env.docker`** — that file IS committed to git and GitHub will block your push (and potentially expose your keys).

---

## Quick Start (Docker)

```bash
# 1. Clone the repository
git clone https://github.com/khalil5885/sentimental_chatbot.git
cd sentimental_chatbot

# 2. Create your secrets file
cp .env.docker .env.docker.local
# Now edit .env.docker.local and fill in GROQ_API_KEY and HUGGINGFACE_API_KEY

# 3. Build and start all services
docker compose up --build

# 4. Open the app
#    Frontend  → http://localhost:8501
#    Backend   → http://localhost:8001
#    Emotion   → http://localhost:5001/health
```

> 💡 **First run** will take a few minutes — Docker pulls images, Composer installs packages, and the HuggingFace emotion model (~500 MB) is downloaded and cached in a Docker volume.

### Subsequent runs (no rebuild needed):

```bash
docker compose up
```

### Stop all services:

```bash
docker compose down
```

### Stop and wipe database + volumes:

```bash
docker compose down -v
```

---

## Local Development (Without Docker)

### Backend (Laravel)

```bash
cd backend_bot

# Install PHP dependencies
composer install

# Copy env and generate app key
cp .env.example .env
php artisan key:generate

# Edit .env — set DB_* values and your API keys:
# GROQ_API_KEY=gsk_...
# HUGGINGFACE_API_KEY=hf_...

# Run migrations
php artisan migrate

# Start the dev server
php artisan serve
# → http://localhost:8000
```

### Frontend (React + Vite)

```bash
cd frontend_bot

# Install Node dependencies
npm install

# Create local env file
echo "VITE_API_URL=http://localhost:8000" > .env.local

# Start dev server
npm run dev
# → http://localhost:5173
```

### Emotion Service (Python Flask)

```bash
cd backend_bot

# Create and activate virtual environment
python -m venv emotion_env
emotion_env\Scripts\activate          # Windows
# source emotion_env/bin/activate     # macOS/Linux

# Install dependencies
pip install -r requirements.emotion.txt

# Run the Flask service
python emotion_server.py
# → http://localhost:5000
```

---

## Environment Variables Reference

### `.env.docker` (committed — safe defaults, no secrets)

| Variable | Default | Description |
|----------|---------|-------------|
| `APP_NAME` | `Laravel` | Laravel app name |
| `APP_ENV` | `local` | Environment mode |
| `APP_URL` | `http://localhost:8001` | Backend public URL |
| `FRONTEND_URL` | `http://localhost:8501` | Frontend public URL |
| `DB_HOST` | `db` | MySQL Docker service name |
| `DB_DATABASE` | `khalil_pro` | Database name |
| `DB_USERNAME` | `root` | Database user |
| `DB_PASSWORD` | `root` | Database password |
| `GROQ_API_KEY` | `your_groq_api_key_here` | **Override in `.env.docker.local`** |
| `HUGGINGFACE_API_KEY` | `your_hugging_face_token_here` | **Override in `.env.docker.local`** |

### `.env.docker.local` (git-ignored — your real secrets)

| Variable | Where to Get | Required |
|----------|-------------|----------|
| `GROQ_API_KEY` | [console.groq.com](https://console.groq.com) | ✅ Yes |
| `HUGGINGFACE_API_KEY` | [huggingface.co/settings/tokens](https://huggingface.co/settings/tokens) | ✅ Yes |

---

## Project Structure

```
sentimental_chatBot/
│
├── 📁 backend_bot/                  # Laravel 12 API
│   ├── app/
│   │   ├── Http/Controllers/        # API controllers
│   │   └── Providers/
│   │       └── EmotionServerServiceProvider.php
│   ├── config/
│   │   ├── auth.php
│   │   ├── cors.php
│   │   └── sanctum.php
│   ├── routes/
│   │   └── api.php                  # All API routes
│   ├── storage/                     # Laravel runtime (logs, cache, etc.)
│   ├── docker/
│   │   └── entrypoint.sh            # Container startup script
│   ├── Dockerfile                   # PHP-FPM + Laravel
│   └── Dockerfile.emotion           # Python Flask emotion service
│
├── 📁 frontend_bot/                 # React + Vite SPA
│   ├── src/
│   ├── public/
│   └── Dockerfile                   # Nginx-served production build
│
├── docker-compose.yml               # 4-service Docker orchestration
├── .env.docker                      # ✅ Committed env defaults
├── .env.docker.local                # 🔒 Git-ignored secrets (you create this)
├── .gitignore                       # Root gitignore (covers everything)
└── DOCKER.md                        # Additional Docker notes
```

---

## Troubleshooting

### ❌ `GROQ_API_KEY` not working / chat returns errors
- Make sure you created `.env.docker.local` at the project **root**
- Check the key starts with `gsk_`
- Restart containers after editing: `docker compose down && docker compose up`

### ❌ Emotion service keeps restarting
- The HuggingFace model download failed — check your `HUGGINGFACE_API_KEY`
- Check logs: `docker compose logs emotion`
- The model is cached in a Docker volume; if corrupted, wipe it: `docker compose down -v`

### ❌ Database connection error
- Make sure MySQL container is healthy: `docker compose ps`
- Laravel waits for MySQL to be ready, but if migrations failed: `docker compose exec backend php artisan migrate`

### ❌ Frontend shows blank page / can't reach API
- Ensure backend is running: `curl http://localhost:8001/api`
- CORS is configured for `localhost:8501` — don't change the port without updating `SANCTUM_STATEFUL_DOMAINS`

### ❌ Port already in use
```bash
# Check what's using the ports
netstat -ano | findstr :8001
netstat -ano | findstr :8501
```

---

## License

MIT — see [LICENSE](LICENSE) for details.
