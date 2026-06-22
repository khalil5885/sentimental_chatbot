# Docker Setup

This project runs as three containers:

- `frontend`: React/Vite app served by Nginx on `http://localhost:8501`
- `backend`: Laravel API on `http://localhost:8001`
- `emotion`: Flask emotion-detection API exposed on `http://localhost:5001`

## Run

From the project root:

```bash
docker compose up --build
```

If you want AI chat responses from Groq, set the key before starting Docker:

```bash
GROQ_API_KEY=your_key_here docker compose up --build
```

On PowerShell:

```powershell
$env:GROQ_API_KEY="your_key_here"
docker compose up --build
```

## Notes

- The Laravel container uses MySQL through the `db` service.
- Laravel migrations run automatically when the backend container starts.
- The emotion model is downloaded on the first run and cached in the `emotion-cache` Docker volume.
- The frontend image is built with `VITE_API_URL=http://localhost:8001` by default.
