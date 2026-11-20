"""Deterministic test images with visible detail (STAR 1.0.1 test helper).

Since 1.0.1 the visual gates reject blank or single-colour images, so tests use
synthetic pages with blocks, rules and text. Different seeds give clearly different
images. Synthetic fixtures only: they are not real artboards or browser captures.
"""
import random

from PIL import Image, ImageDraw


def detailed_image(path, seed=1, size=(1440, 900)):
    rnd = random.Random(seed)
    bg = tuple(rnd.randint(200, 250) for _ in range(3))
    im = Image.new("RGB", size, bg)
    d = ImageDraw.Draw(im)
    for _ in range(8 + seed % 5):
        x, y = rnd.randint(0, size[0] - 200), rnd.randint(0, size[1] - 120)
        w, h = rnd.randint(80, 520), rnd.randint(30, 260)
        d.rectangle((x, y, x + w, y + h), fill=tuple(rnd.randint(20, 200) for _ in range(3)))
    for i in range(14):
        y = 60 + i * 55 + seed * 3
        d.text((80 + seed * 7, y), f"Fixture {seed} line {i}: nine rooms, one wall", fill=(20, 20, 20))
        d.line((80, y + 18, 80 + rnd.randint(200, 900), y + 18), fill=(60, 60, 60), width=1)
    im.save(path)
    return path
