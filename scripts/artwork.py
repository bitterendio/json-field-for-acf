#!/usr/bin/env python3
"""Composes the wordpress.org icon and banner from mascot.png and scales them by whole numbers. Needs Pillow."""
import pathlib

from PIL import Image, ImageDraw

HERE = pathlib.Path(__file__).resolve().parent
OUT = HERE.parent / ".wordpress-org"
BG, DOT, FLOOR, KEY = (34, 30, 66), (46, 42, 86), (24, 21, 48), (110, 108, 168)
TEAL, CORAL, CREAM, GOLD = (69, 205, 178), (255, 107, 107), (247, 232, 196), (255, 190, 60)

mascot = Image.open(HERE / "mascot.png").convert("RGBA")


def save(image, name, scale):
    size = (image.width * scale, image.height * scale)
    image.resize(size, Image.Resampling.NEAREST).save(OUT / name, optimize=True)


icon = Image.new("RGB", (128, 128), BG)
icon.paste(mascot, ((128 - mascot.width) // 2, (128 - mascot.height) // 2), mascot)
save(icon, "icon-128x128.png", 1)
save(icon, "icon-256x256.png", 2)

banner = Image.new("RGB", (386, 125), BG)
draw = ImageDraw.Draw(banner)
for y in range(5, 125, 12):
    for x in range(5, 386, 12):
        banner.putpixel((x, y), DOT)
draw.rectangle((0, 109, 385, 124), fill=FLOOR)
banner.paste(mascot, (24, 112 - mascot.height), mascot)
rows = [(0, 30, CREAM, 60), (1, 22, TEAL, 92), (1, 34, CORAL, 48), (2, 18, TEAL, 36), (2, 26, GOLD, 70), (0, 24, CREAM, 78)]
for i, (depth, key, color, value) in enumerate(rows):
    x, y = 164 + depth * 16, 24 + i * 13
    draw.rectangle((x, y, x + key - 1, y + 5), fill=KEY)
    banner.putpixel((x + key + 4, y + 1), CREAM)
    banner.putpixel((x + key + 4, y + 4), CREAM)
    draw.rectangle((x + key + 9, y, x + key + 8 + value, y + 5), fill=color)
save(banner, "banner-772x250.png", 2)
save(banner, "banner-1544x500.png", 4)
