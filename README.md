# PDFThread

Turn PDFs into clean data. Three boring, high-intent B2B micro-tools on one micro-kernel:

1. **Bank statement → CSV** — upload a PDF, get Date/Description/Amount/Balance rows.
2. **Invoice → row** — extract total, tax, vendor, date; push to a sheet.
3. **Contract → PDF** — fill a form, get a branded un-editable PDF.

## Stack

- **PHP 8** micro-kernel — front controller, no framework, ~200 LOC app core.
- **Alpine.js + jQuery** — dynamic drag-drop UI, live progress, tabbed product switch.
- **Python (FastAPI + pdfplumber)** — extraction microservice.
- **Render** free deploy — PHP + Docker side-by-side, custom domain + HTTPS.

## Run it

```bash
# App
php -S localhost:8000 -t public

# Extraction service (separate terminal)
cd extract && pip install -r requirements.txt && uvicorn service:app --port 8000
```

Set `EXTRACT_URL` to point the bridge at the Python service.

## Deploy

Push to a private GitHub repo → connect on [Render](https://render.com) → auto-deploy on push.
Free tier. Add `pdfthread.com` as a custom domain when claimed.

## Repo → live

Private repo. Deploy link lives here once first push lands.
