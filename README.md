# Alumni Portal

A small, local web portal for keeping an alumni directory, sharing updates,
posting community messages, and sharing job opportunities. Data is stored in
SQLite and remains available after the server is restarted.

## Run

Python 3.9 or later is required; there are no external packages to install.

```sh
python3 server.py
```

Open <http://127.0.0.1:8000>. To use a different port, run
`python3 server.py --port 8080`. Stop the server with Ctrl+C. The database is
created as `alumni.db` alongside `server.py`; back up that file to keep your
data, or delete it while the server is stopped to start over.

## Privacy and deployment

This is a local, shared board, not a private messaging system. Anyone who can
access the server can view and post all entries, including directory details.
There are no accounts, authentication, moderation, editing, or deletion. The
server listens only on localhost and is not intended for public deployment.
Do not post sensitive personal information.