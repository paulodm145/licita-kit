import pytest
from fastapi.testclient import TestClient

from app.main import app
from tests.pdf_factory import build_pdf


@pytest.fixture
def client(tmp_path, monkeypatch):
    monkeypatch.setenv("PDF_ROOT", str(tmp_path))
    return TestClient(app)


def write_pdf(root, name, kinds):
    path = root / name
    path.parent.mkdir(parents=True, exist_ok=True)
    path.write_bytes(build_pdf(kinds))
    return name


def test_health(client):
    assert client.get("/health").json() == {"status": "ok"}


def test_classifies_text_scanned_and_blank_pages(client, tmp_path):
    name = write_pdf(tmp_path, "tenants/1/editais/mixed.pdf", ["text", "image", "blank"])

    response = client.post("/pages", json={"path": name})

    assert response.status_code == 200
    body = response.json()
    assert body["page_count"] == 3
    assert body["ocr_pages"] == [2]

    text, scanned, blank = body["pages"]
    assert text["needs_ocr"] is False and text["char_count"] >= 50
    assert scanned["needs_ocr"] is True and scanned["image_area_ratio"] == 1.0
    assert blank["is_blank"] is True and blank["needs_ocr"] is False


def test_rejects_paths_outside_the_shared_volume(client):
    response = client.post("/pages", json={"path": "../../etc/passwd"})

    assert response.status_code == 400


def test_returns_404_for_missing_files(client):
    response = client.post("/pages", json={"path": "tenants/1/nope.pdf"})

    assert response.status_code == 404


def test_returns_422_for_corrupted_pdf(client, tmp_path):
    (tmp_path / "broken.pdf").write_bytes(b"not a pdf")

    response = client.post("/pages", json={"path": "broken.pdf"})

    assert response.status_code == 422
