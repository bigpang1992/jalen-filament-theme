"""切·格瓦拉可辨剪影 + Jalen 原创官印/字标角记；高清 PNG 内嵌 SVG。"""
from __future__ import annotations

import base64
import io
import struct
from pathlib import Path

from PIL import Image, ImageDraw, ImageEnhance, ImageFilter

SRC = Path(r"C:\Users\29160\.cursor\projects\c-code-2026-jalen-filament-theme\assets\jalen-che-hybrid-mark.jpg")
FAV_SRC = Path(r"C:\Users\29160\.cursor\projects\c-code-2026-jalen-filament-theme\assets\jalen-che-favicon-bold.jpg")
PKG = Path(r"c:\code\2026\jalen-filament-theme\packages\jalen-filament-theme\resources\images")
PUB_IMG = Path(r"c:\code\2026\jalen-filament-theme\public\images")
PUB = Path(r"c:\code\2026\jalen-filament-theme\public")

PRIMARY = (154, 100, 56)
DEEP = (110, 67, 36)
PAPER = (246, 240, 230)
GOLD = (198, 163, 90)


def prepare_square(path: Path) -> Image.Image:
    raw = Image.open(path).convert("RGBA")
    w, h = raw.size
    side = min(w, h)
    return raw.crop(((w - side) // 2, (h - side) // 2, (w - side) // 2 + side, (h - side) // 2 + side))


def grade(im: Image.Image) -> Image.Image:
    im = im.convert("RGBA")
    px = im.load()
    assert px is not None
    for y in range(im.height):
        for x in range(im.width):
            r, g, b, a = px[x, y]
            if a < 8:
                continue
            lum = 0.299 * r + 0.587 * g + 0.114 * b
            if lum > 205:
                t = min(1.0, (lum - 205) / 35)
                r = int(r * (1 - t) + PAPER[0] * t)
                g = int(g * (1 - t) + PAPER[1] * t)
                b = int(b * (1 - t) + PAPER[2] * t)
            elif lum < 85:
                t = min(1.0, (85 - lum) / 65)
                r = int(r * (1 - t) + DEEP[0] * t)
                g = int(g * (1 - t) + DEEP[1] * t)
                b = int(b * (1 - t) + DEEP[2] * t)
            else:
                t = 0.28
                r = int(r * (1 - t) + PRIMARY[0] * t)
                g = int(g * (1 - t) + PRIMARY[1] * t)
                b = int(b * (1 - t) + PRIMARY[2] * t)
            if r > 155 and g > 115 and b < 125 and (r - b) > 40 and 105 < lum < 195:
                t = 0.5
                r = int(r * (1 - t) + GOLD[0] * t)
                g = int(g * (1 - t) + GOLD[1] * t)
                b = int(b * (1 - t) + GOLD[2] * t)
            px[x, y] = (r, g, b, a)
    return im


def apply_round(im: Image.Image, radius_ratio: float = 0.12) -> Image.Image:
    im = im.convert("RGBA")
    n = im.size[0]
    rad = max(1, int(n * radius_ratio))
    mask = Image.new("L", (n, n), 0)
    ImageDraw.Draw(mask).rounded_rectangle([0, 0, n - 1, n - 1], radius=rad, fill=255)
    mask = mask.filter(ImageFilter.GaussianBlur(radius=max(0.35, n / 700)))
    out = Image.new("RGBA", (n, n), (0, 0, 0, 0))
    out.paste(im, (0, 0))
    out.putalpha(mask)
    return out


def write_ico(path: Path, images: list[Image.Image]) -> None:
    entries: list[tuple[int, int, bytes]] = []
    for im in images:
        w, h = im.size
        buf = io.BytesIO()
        im.save(buf, format="PNG", optimize=True)
        data = buf.getvalue()
        entries.append((w if w < 256 else 0, h if h < 256 else 0, data))

    offset = 6 + 16 * len(entries)
    parts = [struct.pack("<HHH", 0, 1, len(entries))]
    payloads = b""
    for w, h, data in entries:
        parts.append(struct.pack("<BBBBHHII", w, h, 0, 0, 1, 32, len(data), offset))
        payloads += data
        offset += len(data)
    path.write_bytes(b"".join(parts) + payloads)


def main() -> None:
    PKG.mkdir(parents=True, exist_ok=True)
    PUB_IMG.mkdir(parents=True, exist_ok=True)

    raw = prepare_square(SRC)
    master = raw.resize((1024, 1024), Image.Resampling.LANCZOS)
    master = grade(master)
    master = ImageEnhance.Sharpness(master).enhance(1.3)
    master = ImageEnhance.Contrast(master).enhance(1.1)
    master = apply_round(master, 0.125)

    logo512 = master.resize((512, 512), Image.Resampling.LANCZOS)
    logo512 = ImageEnhance.Sharpness(logo512).enhance(1.12)

    for path in (PKG / "jalen-logo.png", PUB_IMG / "jalen-logo.png"):
        logo512.save(path, format="PNG", optimize=True)
    for path in (PKG / "jalen-logo-1024.png", PUB_IMG / "jalen-logo-1024.png"):
        master.save(path, format="PNG", optimize=True)

    # SVG 内嵌 512：可辨肖像细节无法用几条 path 还原
    buf512 = io.BytesIO()
    logo512.save(buf512, format="PNG", optimize=True)
    b64 = base64.b64encode(buf512.getvalue()).decode("ascii")
    svg = f"""<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512" role="img" aria-label="Jalen">
  <title>Jalen</title>
  <!-- 可辨切·格瓦拉剪影 + 右下 J 角记（原创转译，非照片拷贝） -->
  <image width="512" height="512" href="data:image/png;base64,{b64}" preserveAspectRatio="xMidYMid meet"/>
</svg>
"""
    for path in (PKG / "jalen-logo.svg", PUB_IMG / "jalen-logo.svg"):
        path.write_text(svg, encoding="utf-8")

    # favicon：独立简化稿（大块面），与详情 Logo 解耦
    fav_path = FAV_SRC if FAV_SRC.is_file() else SRC
    fav_raw = prepare_square(fav_path)
    fav_master = fav_raw.resize((512, 512), Image.Resampling.LANCZOS)
    fav_master = grade(fav_master)
    fav_master = ImageEnhance.Contrast(fav_master).enhance(1.25)
    fav_master = ImageEnhance.Sharpness(fav_master).enhance(1.45)
    fav_master = apply_round(fav_master, 0.14)

    sizes = [16, 32, 48, 64]
    frames = []
    for s in sizes:
        # 先放到 4x 再缩回，小尺寸更稳
        hi = fav_master.resize((s * 4, s * 4), Image.Resampling.LANCZOS)
        hi = ImageEnhance.Contrast(hi).enhance(1.15)
        frame = hi.resize((s, s), Image.Resampling.BOX)
        frame = ImageEnhance.Sharpness(frame).enhance(1.5 if s <= 32 else 1.2)
        frames.append(frame)

    for path in (PKG / "favicon.ico", PUB / "favicon.ico"):
        write_ico(path, frames)

    # favicon.svg 用几何简化矢量（浏览器优先时常更清晰）
    fav_svg = (PKG / "favicon.svg")
    if fav_svg.is_file():
        text = fav_svg.read_text(encoding="utf-8")
        (PUB / "favicon.svg").write_text(text, encoding="utf-8")

    for s, frame in zip(sizes, frames):
        frame.save(PUB / f"favicon-{s}x{s}.png", format="PNG", optimize=True)
        frame.save(PKG / f"favicon-{s}x{s}.png", format="PNG", optimize=True)

    print("png", (PUB_IMG / "jalen-logo.png").stat().st_size)
    print("svg", (PUB_IMG / "jalen-logo.svg").stat().st_size)
    print("ico", (PUB / "favicon.ico").stat().st_size)
    print("fav32", (PUB / "favicon-32x32.png").stat().st_size)
    print("done")


if __name__ == "__main__":
    main()
