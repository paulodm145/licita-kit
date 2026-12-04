"""Gera PDFs mínimos para os testes, sem depender de biblioteca de escrita."""

TEXT = "Documentos de habilitacao exigidos: certidao negativa de debitos federais e FGTS."


def _text_page_stream() -> bytes:
    return f"BT /F1 12 Tf 72 720 Td ({TEXT}) Tj ET".encode()


def _image_page_stream() -> bytes:
    # Imagem de 2x2 pixels esticada sobre a página inteira, como um escaneado.
    return b"q 612 0 0 792 0 0 cm /Im1 Do Q"


def build_pdf(kinds: list[str]) -> bytes:
    """kinds: lista com "text", "image" ou "blank", uma entrada por página."""
    objects: list[bytes] = []

    def add(body: bytes) -> int:
        objects.append(body)
        return len(objects)

    catalog = add(b"")  # preenchido depois
    pages = add(b"")
    font = add(b"<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>")
    pixels = b"\x80" * 12
    image = add(
        b"<< /Type /XObject /Subtype /Image /Width 2 /Height 2 /ColorSpace /DeviceRGB "
        b"/BitsPerComponent 8 /Length 12 >>\nstream\n" + pixels + b"\nendstream"
    )

    page_ids = []
    for kind in kinds:
        stream = {"text": _text_page_stream, "image": _image_page_stream}.get(kind, lambda: b"")()
        content = add(b"<< /Length %d >>\nstream\n" % len(stream) + stream + b"\nendstream")
        page_ids.append(
            add(
                b"<< /Type /Page /Parent %d 0 R /MediaBox [0 0 612 792] "
                b"/Resources << /Font << /F1 %d 0 R >> /XObject << /Im1 %d 0 R >> >> "
                b"/Contents %d 0 R >>" % (pages, font, image, content)
            )
        )

    kids = b" ".join(b"%d 0 R" % page_id for page_id in page_ids)
    objects[catalog - 1] = b"<< /Type /Catalog /Pages %d 0 R >>" % pages
    objects[pages - 1] = b"<< /Type /Pages /Kids [%s] /Count %d >>" % (kids, len(page_ids))

    output = bytearray(b"%PDF-1.4\n")
    offsets = []
    for number, body in enumerate(objects, start=1):
        offsets.append(len(output))
        output += b"%d 0 obj\n" % number + body + b"\nendobj\n"

    xref = len(output)
    output += b"xref\n0 %d\n0000000000 65535 f \n" % (len(objects) + 1)
    for offset in offsets:
        output += b"%010d 00000 n \n" % offset
    output += b"trailer\n<< /Size %d /Root %d 0 R >>\nstartxref\n%d\n%%%%EOF\n" % (
        len(objects) + 1,
        catalog,
        xref,
    )
    return bytes(output)
