# Backend — Laravel 12 API

This is the Laravel 12 REST API powering the Sentimental ChatBot.
For full project setup instructions, see the [root README](../README.md).

## Responsibilities

- User authentication via **Laravel Sanctum**
- Chat session management
- Proxying messages to the **Groq LLM API**
- Communicating with the **Emotion Flask microservice** (`http://emotion:5000`)
- MySQL persistence (messages, sessions, users)

## Key Routes (`routes/api.php`)

| Method | Endpoint | Description |
|--------|----------|-------------|
| `POST` | `/api/register` | Register a new user |
| `POST` | `/api/login` | Login, receive Sanctum token |
| `POST` | `/api/logout` | Invalidate token |
| `POST` | `/api/chat` | Send message, get AI + emotion response |
| `GET` | `/api/chat/history` | Fetch chat history |

## Environment Variables (backend-specific)

Set these in `.env.docker.local` at the project root, or in `backend_bot/.env` for local dev:

```env
GROQ_API_KEY=gsk_your_groq_api_key_here
HUGGINGFACE_API_KEY=hf_your_huggingface_token_here
EMOTION_API_URL=http://emotion:5000   # Docker internal URL
```

## Running Locally

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate
php artisan serve
```

See the [root README](../README.md) for full Docker and local dev instructions.
