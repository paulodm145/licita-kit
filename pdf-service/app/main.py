"""pdf-service: processamento de PDF que o PHP não faz bem.

O serviço não tem banco nem estado. Recebe o caminho de um arquivo relativo ao
volume compartilhado com o Laravel (PDF_ROOT) e devolve JSON.
"""

import os
from pathlib import Path

import pdfplumber
from fastapi import FastAPI, HTTPException
from pydantic import BaseModel, Field

# Abaixo disso a página é tratada como sem texto útil. Cabeçalhos e números de
# página sozinhos costumam ficar bem abaixo desse valor.
MIN_TEXT_CHARS = 50

# Fração da área da página coberta por imagens para considerá-la escaneada.
MIN_IMAGE_AREA_RATIO = 0.3

app = FastAPI(title="pdf-service", version="0.1.0")


class FileRequest(BaseModel):
    path: str = Field(..., description="Caminho relativo a PDF_ROOT")


class PageInfo(BaseModel):
    number: int
    char_count: int
    image_count: int
    image_area_ratio: float
    needs_ocr: bool
    is_blank: bool


class PagesResponse(BaseModel):
    page_count: int
    pages: list[PageInfo]
    ocr_pages: list[int]


def pdf_root() -> Path:
    return Path(os.environ.get("PDF_ROOT", "/data")).resolve()


def resolve_path(relative: str) -> Path:
    """Impede que o caminho escape do volume compartilhado."""
    root = pdf_root()
    candidate = (root / relative).resolve()

    if not candidate.is_relative_to(root):
        raise HTTPException(status_code=400, detail="Caminho fora da área permitida.")

    if candidate.suffix.lower() != ".pdf" or not candidate.is_file():
        raise HTTPException(status_code=404, detail="PDF não encontrado.")

    return candidate


def classify_page(number: int, page) -> PageInfo:
    text = page.extract_text() or ""
    char_count = len("".join(text.split()))

    page_area = float(page.width * page.height) or 1.0
    image_area = 0.0
    for image in page.images:
        width = max(0.0, float(image["x1"]) - float(image["x0"]))
        height = max(0.0, float(image["bottom"]) - float(image["top"]))
        image_area += width * height

    ratio = min(1.0, image_area / page_area)
    has_text = char_count >= MIN_TEXT_CHARS
    is_scanned = ratio >= MIN_IMAGE_AREA_RATIO

    return PageInfo(
        number=number,
        char_count=char_count,
        image_count=len(page.images),
        image_area_ratio=round(ratio, 3),
        needs_ocr=not has_text and is_scanned,
        is_blank=char_count == 0 and not page.images,
    )


@app.get("/health")
def health() -> dict:
    return {"status": "ok"}


@app.post("/pages", response_model=PagesResponse)
def pages(request: FileRequest) -> PagesResponse:
    path = resolve_path(request.path)

    try:
        with pdfplumber.open(path) as pdf:
            infos = [classify_page(index + 1, page) for index, page in enumerate(pdf.pages)]
    except HTTPException:
        raise
    except Exception as error:  # PDF corrompido ou protegido
        raise HTTPException(status_code=422, detail="Não foi possível ler o PDF.") from error

    return PagesResponse(
        page_count=len(infos),
        pages=infos,
        ocr_pages=[info.number for info in infos if info.needs_ocr],
    )
