# PDFThread

PHP micro-kernel serving three PDF-to-data tools: statements to CSV, invoices to rows, contracts to finished PDFs.

**Reviewed 2026-11-27** · 2026-08-19 → 2026-08-19 · 3 commits

- **What it is** — Vanilla PHP front controller with Alpine and jQuery UI, plus a Python FastAPI and pdfplumber extraction bridge.
- **Focus** — Three high-intent B2B jobs on one roughly 200-line core, with no framework overhead.
- **Learning outcome** — Upload a PDF and get Date, Description, Amount and Balance rows or an invoice row pushed to a sheet.
- **Innovation** — The bank parser anchors on dates and splits positioned PDF text, surviving layouts that break naive extraction.
- **Build** — one-day build, 3 commits

## Screenshots / evidence

No captured visual surface — no screenshots committed.

## Run

```bash
php -S localhost:8000 -t public
cd extract && pip install -r requirements.txt && uvicorn service:app --port 8000
```

## Details

Point `EXTRACT_URL` at the Python service. Render's free tier hosts PHP and Docker side by side; the custom domain is claimed after the first push.
