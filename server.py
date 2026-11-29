import argparse
import json
import os
import sqlite3
from http.server import BaseHTTPRequestHandler, ThreadingHTTPServer
from pathlib import Path
from urllib.parse import urlsplit


ROOT = Path(__file__).resolve().parent
DATABASE = os.environ.get("ALUMNI_DB_PATH", str(ROOT / "alumni.db"))
FIELDS = {
    "alumni": {"name": 100, "year": 4, "field": 100, "location": 100},
    "updates": {"author": 100, "content": 1000},
    "messages": {"author": 100, "content": 1000},
    "jobs": {"title": 100, "company": 100, "location": 100, "url": 500},
}
SCHEMA = """
CREATE TABLE IF NOT EXISTS alumni (
    id INTEGER PRIMARY KEY, name TEXT NOT NULL, year TEXT NOT NULL,
    field TEXT NOT NULL, location TEXT NOT NULL, created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);
CREATE TABLE IF NOT EXISTS updates (
    id INTEGER PRIMARY KEY, author TEXT NOT NULL, content TEXT NOT NULL,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);
CREATE TABLE IF NOT EXISTS messages (
    id INTEGER PRIMARY KEY, author TEXT NOT NULL, content TEXT NOT NULL,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);
CREATE TABLE IF NOT EXISTS jobs (
    id INTEGER PRIMARY KEY, title TEXT NOT NULL, company TEXT NOT NULL,
    location TEXT NOT NULL, url TEXT NOT NULL, created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);
"""
STATIC = {
    "/": ("index.html", "text/html; charset=utf-8"),
    "/app.js": ("app.js", "text/javascript; charset=utf-8"),
    "/style.css": ("style.css", "text/css; charset=utf-8"),
}


def initialize_database(path):
    with sqlite3.connect(path) as connection:
        connection.executescript(SCHEMA)


class Handler(BaseHTTPRequestHandler):
    def respond(self, status, body, content_type="application/json; charset=utf-8"):
        if isinstance(body, (dict, list)):
            body = json.dumps(body).encode("utf-8")
        self.send_response(status)
        self.send_header("Content-Type", content_type)
        self.send_header("Content-Length", str(len(body)))
        self.send_header("X-Content-Type-Options", "nosniff")
        self.end_headers()
        self.wfile.write(body)

    def do_GET(self):
        path = urlsplit(self.path).path
        if path in STATIC:
            filename, content_type = STATIC[path]
            self.respond(200, (ROOT / filename).read_bytes(), content_type)
            return
        resource = path.removeprefix("/api/")
        if path != f"/api/{resource}" or resource not in FIELDS:
            self.respond(404, {"error": "Not found."})
            return
        with sqlite3.connect(self.server.database) as connection:
            connection.row_factory = sqlite3.Row
            rows = connection.execute(
                f"SELECT * FROM {resource} ORDER BY id DESC"
            ).fetchall()
        self.respond(200, [dict(row) for row in rows])

    def do_POST(self):
        path = urlsplit(self.path).path
        resource = path.removeprefix("/api/")
        if path != f"/api/{resource}" or resource not in FIELDS:
            self.respond(404, {"error": "Not found."})
            return
        if self.headers.get_content_type() != "application/json":
            self.respond(415, {"error": "Expected JSON."})
            return
        try:
            length = int(self.headers.get("Content-Length", "0"))
            if length <= 0 or length > 16384:
                raise ValueError
            data = json.loads(self.rfile.read(length))
            if not isinstance(data, dict):
                raise ValueError
        except (ValueError, UnicodeDecodeError):
            self.respond(400, {"error": "Invalid request."})
            return
        values = []
        for field, limit in FIELDS[resource].items():
            value = data.get(field)
            if not isinstance(value, str) or not value.strip() or len(value.strip()) > limit:
                self.respond(400, {"error": f"Please provide a valid {field}."})
                return
            values.append(value.strip())
        if resource == "alumni" and (len(values[1]) != 4 or not values[1].isascii() or not values[1].isdigit()):
            self.respond(400, {"error": "Please provide a four-digit graduation year."})
            return
        if resource == "jobs":
            try:
                url = urlsplit(values[3])
                if url.scheme not in ("http", "https") or not url.netloc or not url.hostname:
                    raise ValueError
            except ValueError:
                self.respond(400, {"error": "Please provide a valid http or https job URL."})
                return
        columns = ", ".join(FIELDS[resource])
        placeholders = ", ".join("?" for _ in values)
        with sqlite3.connect(self.server.database) as connection:
            connection.execute(
                f"INSERT INTO {resource} ({columns}) VALUES ({placeholders})", values
            )
        self.respond(201, {"ok": True})


def create_server(port, database=DATABASE):
    initialize_database(database)
    server = ThreadingHTTPServer(("127.0.0.1", port), Handler)
    server.database = database
    return server


if __name__ == "__main__":
    parser = argparse.ArgumentParser(description="Run the local alumni portal.")
    parser.add_argument("--port", type=int, default=8000)
    args = parser.parse_args()
    server = create_server(args.port)
    print(f"Alumni portal running at http://127.0.0.1:{server.server_port}", flush=True)
    try:
        server.serve_forever()
    except KeyboardInterrupt:
        pass
    finally:
        server.server_close()
