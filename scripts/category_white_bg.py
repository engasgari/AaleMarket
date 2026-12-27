"""Cut the product out and place it on a white background."""

import io
import sys

from PIL import Image, ImageOps
from rembg import new_session, remove

_SESSION = None


def session():
    global _SESSION
    if _SESSION is None:
        _SESSION = new_session("bria-rmbg")
    return _SESSION


def whiten(binary: bytes) -> bytes:
    source = ImageOps.exif_transpose(Image.open(io.BytesIO(binary))).convert("RGBA")
    alpha_min = source.getchannel("A").getextrema()[0]

    if alpha_min < 250:
        cut = source
    else:
        cut = remove(source.convert("RGB"), session=session()).convert("RGBA")

    background = Image.new("RGBA", cut.size, (255, 255, 255, 255))
    background.alpha_composite(cut)
    output = io.BytesIO()
    background.convert("RGB").save(output, "PNG")
    return output.getvalue()


def main() -> int:
    if len(sys.argv) != 3:
        print("usage: category_white_bg.py INPUT OUTPUT", file=sys.stderr)
        return 2

    with open(sys.argv[1], "rb") as source:
        whitened = whiten(source.read())

    with open(sys.argv[2], "wb") as destination:
        destination.write(whitened)

    return 0


if __name__ == "__main__":
    raise SystemExit(main())
