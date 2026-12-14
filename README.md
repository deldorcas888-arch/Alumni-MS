# UNREConnect Alumni Management System

The repository includes two separate versions:

- `docs/` is a static HTML/CSS/JavaScript demo that can run on GitHub Pages. It uses fictional sample data and stores demo edits in the visitor's browser.
- `alumni/` is the original PHP/MySQL application for a server that supports PHP and MySQL.

## GitHub Pages preview

In **Settings → Pages**, choose **Deploy from a branch**, select `main`, and choose `/docs`. GitHub Pages will publish only the static demo folder; it does not execute PHP.

To preview locally on Windows, run `.\docs\serve.ps1` in PowerShell and open `http://127.0.0.1:8765/`.

The static demo does not authenticate users, send email, create real applications, or update the PHP/MySQL database. The original PHP app remains separate for later server deployment.
