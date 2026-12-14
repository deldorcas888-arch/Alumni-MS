# UNREConnect static demo

This folder is a standalone, GitHub Pages-compatible preview. It uses plain HTML, CSS, and JavaScript with fictional sample data. The PHP/MySQL application remains in `alumni/`.

## Run locally

Open `index.html` in a browser, or use the included PowerShell preview server:

```powershell
.\serve.ps1
```

Then visit `http://127.0.0.1:8766/`.

## Publish with GitHub Pages

In the repository settings, open **Pages** and select **Deploy from a branch**. Choose the `main` branch and `/docs` folder, then save. GitHub Pages will publish this static demo only; PHP is not executed and the PHP application folder is not included in the published site.

## Demo behavior

RSVPs, saved opportunities, forum posts, and profile edits are stored in the current browser when local storage is available. They are not sent to a server and are not shared with other visitors. Authentication, email, real job applications, admin operations, and database changes are not active in this demo.

Use **About this demo → Reset demo data** to restore the starting sample data.
