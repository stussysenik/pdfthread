"""PDFThread extraction microservice — thin loop engine.
Bank → rows. Invoice → fields. Runs standalone or behind the PHP bridge."""
import os, io, json, re
from fastapi import FastAPI, File, UploadFile, Form
from fastapi.responses import JSONResponse

app = FastAPI(title="PDFThread extract")
ENGINE = "pdfplumber+heuristic"

def pdfplumber_ok():
    try:
        import pdfplumber; return True
    except ImportError:
        return False

@app.post("/extract")
async def extract(file: UploadFile = File(...), type: str = Form("bank")):
    data = await file.read()
    if pdfplumber_ok():
        rows = extract_bank(data)
    else:
        rows = extract_fallback(data)
    return JSONResponse({
        "rows": rows,
        "meta": {"pages": len(rows), "engine": ENGINE, "mode": type}
    })

def extract_bank(data: bytes) -> list:
    import pdfplumber
    rows = []
    with pdfplumber.open(io.BytesIO(data)) as pdf:
        for page in pdf.pages:
            for tbl in page.extract_tables() or []:
                for row in tbl:
                    if row and any(row):
                        parsed = parse_bank_row(row)
                        if parsed: rows.append(parsed)
    return rows

def parse_bank_row(row) -> dict | None:
    joined = " ".join(str(c or "") for c in row)
    amt = re.findall(r"-?[\d,]+\.\d{2}", joined)
    date = re.search(r"\d{2}[/\-]\d{2}[/\-]\d{2,4}", joined)
    if not amt: return None
    desc = re.sub(r"\s+", " ", joined).strip()
    for a in amt: desc = desc.replace(a, "")
    if date: desc = desc.replace(date.group(), "")
    desc = desc.strip()
    return {
        "date": date.group() if date else "",
        "desc": desc[:120],
        "amount": float(amt[-1].replace(",", "")) if amt else 0,
        "balance": float(amt[0].replace(",", "")) if len(amt) > 1 else 0,
    }

def extract_fallback(data: bytes) -> list:
    text = data.decode("latin-1", errors="ignore")
    rows = []
    for line in text.splitlines():
        amt = re.findall(r"-?[\d,]+\.\d{2}", line)
        date = re.search(r"\d{2}[/\-]\d{2}[/\-]\d{2,4}", line)
        if amt and date:
            rows.append({"date": date.group(), "desc": line[:120], "amount": float(amt[-1].replace(",","")), "balance": 0})
    return rows
