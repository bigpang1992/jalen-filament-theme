"""仅重建简化 favicon（几何剪影，专为标签页可读）。不改详情 Logo。"""
from __future__ import annotations

import math
import struct
from pathlib import Path

from PIL import Image, ImageDraw

PKG = Path(r"c:\code\2026\jalen-filament-theme\packages\jalen-filament-theme\resources\images")
PUB = Path(r"c:\code\2026\jalen-filament-theme\public")

PRIMARY = (154, 100, 56, 255)
DEEP = (110, 67, 36, 255)
PAPER = (246, 240, 230, 255)
GOLD = (198, 163, 90, 255)


def star(cx: float, cy: float, r_out: float, r_in: float) -> list[tuple[float, float]]:
    pts: list[tuple[float, float]] = []
    for i in range(10):
        ang = -math.pi / 2 + i * math.pi / 5
        r = r_out if i % 2 == 0 else r_in
        pts.append((cx + r * math.cos(ang), cy + r * math.sin(ang)))
    return pts


def draw_favicon(size: int) -> Image.Image:
    """viewBox 逻辑坐标 0..32，缩放到 size。"""
    s = size / 32.0
    im = Image.new("RGBA", (size, size), (0, 0, 0, 0))
    d = ImageDraw.Draw(im)

    def P(x: float, y: float) -> tuple[float, float]:
        return x * s, y * s

    def RR(x: float, y: float, w: float, h: float, r: float, fill):
        d.rounded_rectangle([P(x, y), P(x + w, y + h)], radius=max(1, int(r * s)), fill=fill)

    RR(1, 1, 30, 30, 6, PRIMARY)
    RR(3.5, 3.5, 25, 25, 4, DEEP)

    # 头+发大块（奶油）
    d.ellipse([P(7.5, 11), P(24.5, 27)], fill=PAPER)
    # 左右发丝块
    d.ellipse([P(5.8, 14), P(11.5, 24)], fill=PAPER)
    d.ellipse([P(20.5, 14), P(26.2, 24)], fill=PAPER)

    # 贝雷（扁椭圆盖顶）
    d.ellipse([P(8, 8.2), P(24, 15.5)], fill=PAPER)
    d.pieslice([P(8, 7.5), P(24, 18)], start=200, end=340, fill=PAPER)

    # 金星（偏大）
    d.polygon(star(16 * s, 9.2 * s, 2.6 * s, 1.05 * s), fill=GOLD)

    # 眼（粗短横）
    eye_h = max(1, int(1.3 * s))
    d.rounded_rectangle([P(11.6, 15.4), P(14.4, 15.4 + 1.3)], radius=max(0, int(0.4 * s)), fill=DEEP)
    d.rounded_rectangle([P(17.6, 15.4), P(20.4, 15.4 + 1.3)], radius=max(0, int(0.4 * s)), fill=DEEP)

    # 胡须块
    d.ellipse([P(12.2, 17.8), P(19.8, 21.2)], fill=DEEP)
    # 腮须
    d.pieslice([P(10.5, 18.5), P(21.5, 27)], start=20, end=160, fill=DEEP)
    # 下巴回填一点脸，避免须全糊
    d.ellipse([P(13.2, 16.8), P(18.8, 20.2)], fill=PAPER)

    return im


def write_ico(path: Path, images: list[Image.Image]) -> None:
    import io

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
    sizes = [16, 32, 48, 64]
    frames = [draw_favicon(s) for s in sizes]

    for path in (PKG / "favicon.ico", PUB / "favicon.ico"):
        write_ico(path, frames)

    for s, frame in zip(sizes, frames):
        frame.save(PUB / f"favicon-{s}x{s}.png", format="PNG", optimize=True)
        frame.save(PKG / f"favicon-{s}x{s}.png", format="PNG", optimize=True)

    # 同步矢量 favicon.svg
    src_svg = PKG / "favicon.svg"
    if src_svg.is_file():
        (PUB / "favicon.svg").write_text(src_svg.read_text(encoding="utf-8"), encoding="utf-8")

    print("ico", (PUB / "favicon.ico").stat().st_size)
    print("f16", (PUB / "favicon-16x16.png").stat().st_size)
    print("f32", (PUB / "favicon-32x32.png").stat().st_size)
    print("done")


if __name__ == "__main__":
    main()
