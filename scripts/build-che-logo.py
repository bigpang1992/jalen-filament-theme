"""重建高清 Logo / favicon：保留抗锯齿，避免硬色阶锯齿与低分内嵌。"""
from __future__ import annotations

import base64
import io
import struct
from pathlib import Path

from PIL import Image, ImageDraw, ImageEnhance, ImageFilter

SRC = Path(r"C:\Users\29160\.cursor\projects\c-code-2026-jalen-filament-theme\assets\jalen-che-logo-hires.jpg")
if not SRC.is_file():
    SRC = Path(r"C:\Users\29160\.cursor\projects\c-code-2026-jalen-filament-theme\assets\jalen-che-logo-ref.jpg")
FAV_SRC = Path(r"C:\Users\29160\.cursor\projects\c-code-2026-jalen-filament-theme\assets\jalen-che-favicon-simple.jpg")
PKG = Path(r"c:\code\2026\jalen-filament-theme\packages\jalen-filament-theme\resources\images")
PUB_IMG = Path(r"c:\code\2026\jalen-filament-theme\public\images")
PUB = Path(r"c:\code\2026\jalen-filament-theme\public")

PRIMARY = (154, 100, 56)
DEEP = (110, 67, 36)
PAPER = (246, 240, 230)
GOLD = (198, 163, 90)


def grade_toward_brand(im: Image.Image) -> Image.Image:
    """轻推色相到 CNY_20，保留抗锯齿中间色。"""
    im = im.convert("RGBA")
    px = im.load()
    assert px is not None
    for y in range(im.height):
        for x in range(im.width):
            r, g, b, a = px[x, y]
            if a < 8:
                continue
            lum = 0.299 * r + 0.587 * g + 0.114 * b
            # 亮部 → paper
            if lum > 200:
                t = min(1.0, (lum - 200) / 40)
                r = int(r * (1 - t) + PAPER[0] * t)
                g = int(g * (1 - t) + PAPER[1] * t)
                b = int(b * (1 - t) + PAPER[2] * t)
            # 暗部 → deep
            elif lum < 90:
                t = min(1.0, (90 - lum) / 70)
                r = int(r * (1 - t) + DEEP[0] * t)
                g = int(g * (1 - t) + DEEP[1] * t)
                b = int(b * (1 - t) + DEEP[2] * t)
            # 中棕 → primary
            else:
                t = 0.35
                r = int(r * (1 - t) + PRIMARY[0] * t)
                g = int(g * (1 - t) + PRIMARY[1] * t)
                b = int(b * (1 - t) + PRIMARY[2] * t)
            # 金星：偏黄高饱和小区域
            if r > 150 and g > 110 and b < 120 and (r - b) > 40 and 100 < lum < 190:
                t = 0.55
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
    # 轻微羽化圆角，避免硬切
    mask = mask.filter(ImageFilter.GaussianBlur(radius=max(0.4, n / 512)))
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


def prepare_square(path: Path) -> Image.Image:
    raw = Image.open(path).convert("RGBA")
    w, h = raw.size
    side = min(w, h)
    return raw.crop(((w - side) // 2, (h - side) // 2, (w - side) // 2 + side, (h - side) // 2 + side))


def main() -> None:
    PKG.mkdir(parents=True, exist_ok=True)
    PUB_IMG.mkdir(parents=True, exist_ok=True)

    raw = prepare_square(SRC)

    # 1024 主图：高质量缩放 + 轻调色 + 锐化
    master = raw.resize((1024, 1024), Image.Resampling.LANCZOS)
    master = grade_toward_brand(master)
    master = ImageEnhance.Sharpness(master).enhance(1.35)
    master = ImageEnhance.Contrast(master).enhance(1.08)
    master = apply_round(master, 0.125)

    logo512 = master.resize((512, 512), Image.Resampling.LANCZOS)
    logo512 = ImageEnhance.Sharpness(logo512).enhance(1.15)

    for path in (PKG / "jalen-logo.png", PUB_IMG / "jalen-logo.png"):
        logo512.save(path, format="PNG", optimize=True)
    for path in (PKG / "jalen-logo-1024.png", PUB_IMG / "jalen-logo-1024.png"):
        master.save(path, format="PNG", optimize=True)

    # SVG 内嵌 512（img 引用 SVG 时不能加载外链）
    buf512 = io.BytesIO()
    logo512.save(buf512, format="PNG", optimize=True)
    b64_logo = base64.b64encode(buf512.getvalue()).decode("ascii")
    svg = f"""<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512" role="img" aria-label="Jalen">
  <title>Jalen</title>
  <image width="512" height="512" href="data:image/png;base64,{b64_logo}" preserveAspectRatio="xMidYMid meet"/>
</svg>
"""
    for path in (PKG / "jalen-logo.svg", PUB_IMG / "jalen-logo.svg"):
        path.write_text(svg, encoding="utf-8")

    # favicon：小尺寸用简化稿（大块面可读），大尺寸可用简化或主图
    fav_raw = prepare_square(FAV_SRC if FAV_SRC.is_file() else SRC)
    fav_master = fav_raw.resize((512, 512), Image.Resampling.LANCZOS)
    fav_master = grade_toward_brand(fav_master)
    fav_master = ImageEnhance.Sharpness(fav_master).enhance(1.4)
    fav_master = ImageEnhance.Contrast(fav_master).enhance(1.12)
    fav_master = apply_round(fav_master, 0.14)

    sizes = [16, 32, 48, 64]
    frames = []
    for s in sizes:
        frame = fav_master.resize((s, s), Image.Resampling.LANCZOS)
        frame = ImageEnhance.Sharpness(frame).enhance(1.35 if s <= 32 else 1.15)
        frames.append(frame)

    for path in (PKG / "favicon.ico", PUB / "favicon.ico"):
        write_ico(path, frames)

    fav64 = frames[-1]
    buf = io.BytesIO()
    fav64.save(buf, format="PNG", optimize=True)
    b64 = base64.b64encode(buf.getvalue()).decode("ascii")
    fav_svg = f"""<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64" role="img" aria-label="Jalen">
  <title>Jalen</title>
  <image width="64" height="64" href="data:image/png;base64,{b64}" preserveAspectRatio="xMidYMid meet"/>
</svg>
"""
    for path in (PKG / "favicon.svg", PUB / "favicon.svg"):
        path.write_text(fav_svg, encoding="utf-8")

    for s, frame in zip(sizes, frames):
        frame.save(PUB / f"favicon-{s}x{s}.png", format="PNG", optimize=True)
        frame.save(PKG / f"favicon-{s}x{s}.png", format="PNG", optimize=True)

    print("logo512", (PUB_IMG / "jalen-logo.png").stat().st_size)
    print("svg", (PUB_IMG / "jalen-logo.svg").stat().st_size)
    print("ico", (PUB / "favicon.ico").stat().st_size)
    print("done")


if __name__ == "__main__":
    main()
