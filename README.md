# FutDraft
Local: `docker build -t futdraft . && docker run -p 8080:10000 futdraft` → http://localhost:8080
Render: sube la carpeta a GitHub y crea un Blueprint (usa render.yaml).
Jugadores: crea `data/players.json` con [{"n":"Nombre","pos":"DC","ovr":85,"nat":"ES","liga":"LaLiga","club":"Valencia CF","s":[80,82,70,81,40,75]}] (mínimo ~100, todas las posiciones) para sustituir la base generada.
Ojo: en el plan gratuito de Render el disco es efímero; el ranking se borra al reiniciar. Para conservarlo, añade un disco de pago montado en /var/www/app/data.
