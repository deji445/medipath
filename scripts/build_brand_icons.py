"""Render the code-native MediPath mark for browser and home-screen icons."""

from pathlib import Path
from PIL import Image, ImageDraw


ROOT = Path(__file__).resolve().parents[1] / "public"
SCALE = 4
BLUE = "#058ff3"
CYAN = "#00a9fb"
GREEN = "#05dfae"
NAVY = "#00122d"


def bezier(start, control1, control2, end, steps=30):
    points = []
    for step in range(steps + 1):
        t = step / steps
        u = 1 - t
        points.append((
            u**3 * start[0] + 3 * u**2 * t * control1[0] + 3 * u * t**2 * control2[0] + t**3 * end[0],
            u**3 * start[1] + 3 * u**2 * t * control1[1] + 3 * u * t**2 * control2[1] + t**3 * end[1],
        ))
    return points


def path(*segments):
    points = []
    for segment in segments:
        points.extend(bezier(*segment)[1:] if points else bezier(*segment))
    return [(round(x * SCALE), round(y * SCALE)) for x, y in points]


def round_line(draw, points, color, width):
    pixels = [(round(x * SCALE), round(y * SCALE)) for x, y in points]
    thickness = width * SCALE
    draw.line(pixels, fill=color, width=thickness, joint="curve")
    radius = thickness // 2
    for x, y in pixels:
        draw.ellipse((x-radius, y-radius, x+radius, y+radius), fill=color)


canvas = Image.new("RGBA", (360 * SCALE, 340 * SCALE))
draw = ImageDraw.Draw(canvas)
left = path(
    ((180, 76), (156, 48), (126, 23), (86, 26)),
    ((86, 26), (47, 29), (18, 65), (20, 107)),
    ((20, 107), (22, 155), (65, 194), (116, 235)),
)
right = path(
    ((180, 76), (204, 48), (234, 23), (274, 26)),
    ((274, 26), (313, 29), (342, 65), (340, 107)),
    ((340, 107), (338, 155), (295, 194), (244, 235)),
)
for points in (left, right):
    draw.line(points, fill=BLUE, width=24 * SCALE, joint="curve")
    for x, y in (points[0], points[-1]):
        radius = 12 * SCALE
        draw.ellipse((x-radius, y-radius, x+radius, y+radius), fill=BLUE)

round_line(draw, [(89, 145), (130, 145), (149, 110), (171, 177), (196, 100), (212, 145), (273, 145)], CYAN, 15)
pin = path(
    ((180, 196), (149, 196), (128, 219), (128, 248)),
    ((128, 248), (128, 276), (180, 331), (180, 331)),
    ((180, 331), (180, 331), (232, 276), (232, 248)),
    ((232, 248), (232, 219), (211, 196), (180, 196)),
)
draw.polygon(pin, fill=GREEN)
draw.ellipse((160*SCALE, 228*SCALE, 200*SCALE, 268*SCALE), fill=NAVY)

mark = canvas.resize((360, 340), Image.Resampling.LANCZOS)
icon = Image.new("RGBA", (512, 512))
icon.alpha_composite(mark.resize((430, 406), Image.Resampling.LANCZOS), (41, 53))
icon.save(ROOT / "favicon.ico", format="ICO", sizes=[(16, 16), (32, 32), (48, 48), (64, 64)])

touch = Image.new("RGBA", (512, 512), NAVY)
touch.alpha_composite(icon)
touch.resize((180, 180), Image.Resampling.LANCZOS).convert("RGB").save(ROOT / "apple-touch-icon.png", optimize=True)
