"""Generate the showcase images (posters, logos, documentation, certificate
template) used by scripts/seed-showcase.php. Run once; output is committed.

    python3 scripts/showcase/make_assets.py /path/to/Inter.ttf
"""
import math, random, sys, os
from PIL import Image, ImageDraw, ImageFont, ImageFilter

FONT = sys.argv[1]
OUT = os.path.join(os.path.dirname(__file__), 'assets')
os.makedirs(OUT, exist_ok=True)
rnd = random.Random(7)

def font(size, weight=800):
    f = ImageFont.truetype(FONT, size)
    try:
        f.set_variation_by_axes([min(32, max(14, size)), weight])
    except Exception:
        pass
    return f

def wrap(draw, text, f, width):
    words, lines, cur = text.split(), [], ''
    for w in words:
        t = (cur + ' ' + w).strip()
        if draw.textlength(t, font=f) > width and cur:
            lines.append(cur); cur = w
        else:
            cur = t
    lines.append(cur)
    return lines

def grad(w, h, a, b, vertical=True):
    im = Image.new('RGB', (w, h), a)
    d = ImageDraw.Draw(im)
    n = h if vertical else w
    for i in range(n):
        t = i / max(1, n - 1)
        c = tuple(int(a[k] + (b[k] - a[k]) * t) for k in range(3))
        if vertical: d.line([(0, i), (w, i)], fill=c)
        else: d.line([(i, 0), (i, h)], fill=c)
    return im

POSTERS = [
    # slug, style, title, org, date, place, tag, colours
    ('seminar-siber', 'seminar', 'Seminar Nasional Keamanan Siber 2026', 'HMJ Teknologi Informasi', '12 DES', 'Auditorium PNB', 'NASIONAL', ((0, 35, 111), (38, 65, 145), (134, 242, 228))),
    ('workshop-flutter', 'workshop', 'Workshop Flutter: Dari Nol ke Play Store', 'PNBIT', '15 DES', 'Lab Komputer TI 2', 'WORKSHOP', ((0, 106, 97), (0, 80, 74), (255, 221, 184))),
    ('hackathon', 'kompetisi', 'PNB Hackathon 2026: Smart Tourism Bali', 'HMJ Teknologi Informasi', '20 DES', 'Gedung Serba Guna', 'KOMPETISI', ((20, 20, 40), (92, 56, 0), (255, 185, 95))),
    ('pingpong-cup', 'pingpong', 'Turnamen Tenis Meja Antar Jurusan', 'UKM Pingpong', '18 DES', 'GOR Kampus PNB', 'KOMPETISI', ((196, 68, 43), (158, 51, 34), (255, 244, 230))),
    ('latihan-pingpong', 'pingpong', 'Kelas Teknik Dasar Tenis Meja', 'Pingpong Training Center', '9 DES', 'GOR Kampus PNB', 'PELATIHAN', ((14, 124, 123), (0, 80, 74), (255, 244, 230))),
    ('webinar-karier', 'webinar', 'Webinar Karier: Kerja di Jerman Lulusan Vokasi', 'BEM PNB', '10 DES', 'Online, Zoom', 'WEBINAR', ((38, 65, 145), (0, 35, 111), (255, 185, 95))),
    ('bakti-sosial', 'sosial', 'Bakti Sosial Desa Kampial', 'BEM PNB', '21 DES', 'Desa Kampial, Nusa Dua', 'SOSIAL', ((64, 132, 76), (36, 92, 52), (255, 246, 234))),
    ('makrab', 'organisasi', 'Malam Keakraban HMJ TI 2026', 'HMJ Teknologi Informasi', '27 DES', 'Pantai Mengiat', 'ORGANISASI', ((92, 56, 0), (196, 68, 43), (255, 221, 184))),
    ('uiux-bootcamp', 'workshop', 'UI/UX Bootcamp: Figma untuk Pemula', 'PNBIT', '6 DES', 'Lab Multimedia', 'WORKSHOP', ((0, 35, 111), (0, 106, 97), (134, 242, 228))),
    ('seminar-ai', 'seminar', 'Seminar AI untuk Pariwisata Bali', 'HMJ Teknologi Informasi', '28 NOV', 'Auditorium PNB', 'KAMPUS', ((38, 65, 145), (92, 56, 0), (255, 185, 95))),
    ('pelatihan-git', 'workshop', 'Pelatihan Git dan GitHub untuk Tim', 'PNBIT', '22 NOV', 'Lab Komputer TI 1', 'PELATIHAN', ((0, 80, 74), (0, 35, 111), (134, 242, 228))),
    ('lomba-desain', 'kompetisi', 'Lomba Desain Poster Pariwisata', 'BEM PNB', '3 JAN', 'Online', 'KOMPETISI', ((196, 68, 43), (0, 35, 111), (255, 244, 230))),
]

def poster(slug, style, title, org, date, place, tag, cols):
    W, H = 720, 960
    a, b, acc = cols
    im = grad(W, H, a, b)
    d = ImageDraw.Draw(im, 'RGBA')
    if style == 'seminar':
        for r in range(6):
            d.ellipse([W - 420 + r * 30, 120 + r * 30, W + 180 - r * 30, 720 - r * 30], outline=acc + (60,), width=3)
        d.ellipse([W - 330, 260, W - 70, 520], fill=acc + (230,))
        d.ellipse([W - 260, 300, W - 140, 420], fill=a + (255,))
        d.rectangle([W - 300, 430, W - 100, 560], fill=a + (255,))
    elif style == 'workshop':
        for x in range(0, W, 48):
            d.line([(x, 0), (x, H)], fill=(255, 255, 255, 22))
        for y in range(0, H, 48):
            d.line([(0, y), (W, y)], fill=(255, 255, 255, 22))
        f = font(300, 800)
        d.text((W - 380, 150), '</>', font=f, fill=acc + (220,))
    elif style == 'kompetisi':
        for i in range(-6, 14):
            x = i * 80
            d.polygon([(x, H), (x + 40, H), (x + 440, 0), (x + 400, 0)], fill=acc + (40,))
        d.polygon([(W - 260, 190), (W - 90, 190), (W - 120, 380), (W - 230, 380)], fill=acc + (240,))
        d.rectangle([W - 190, 380, W - 160, 450], fill=acc + (240,))
        d.rectangle([W - 240, 450, W - 110, 480], fill=acc + (240,))
    elif style == 'pingpong':
        d.ellipse([W - 330, 160, W - 80, 410], fill=(200, 40, 40, 255))
        d.rounded_rectangle([W - 230, 380, W - 180, 560], radius=20, fill=(120, 72, 40, 255))
        d.ellipse([W - 400, 470, W - 330, 540], fill=acc + (255,))
        for i in range(5):
            d.arc([W - 560 + i * 18, 300, W - 240 - i * 18, 700], 200, 300, fill=acc + (90,), width=3)
    elif style == 'webinar':
        d.rounded_rectangle([W - 400, 200, W - 60, 420], radius=14, fill=(255, 255, 255, 235))
        d.rounded_rectangle([W - 380, 220, W - 80, 400], radius=8, fill=a + (255,))
        d.rectangle([W - 440, 420, W - 20, 440], fill=(255, 255, 255, 235))
        d.ellipse([W - 270, 260, W - 190, 340], fill=acc + (255,))
    elif style == 'sosial':
        for i in range(9):
            x, y = rnd.randint(320, 700), rnd.randint(120, 520)
            r = rnd.randint(30, 70)
            d.ellipse([x - r, y - r, x + r, y + r], fill=acc + (rnd.randint(40, 110),))
        d.polygon([(W - 210, 470), (W - 320, 330), (W - 270, 270), (W - 210, 320), (W - 150, 270), (W - 100, 330)], fill=acc + (240,))
    else:
        for i in range(14):
            x, y = 360 + (i % 5) * 70, 160 + (i // 5) * 90
            d.ellipse([x, y, x + 56, y + 56], fill=acc + (200 - i * 8,))
    # dark wash at bottom for text
    wash = grad(W, 520, (0, 0, 0), (0, 0, 0))
    mask = grad(W, 520, (0, 0, 0), (210, 210, 210)).convert('L')
    im.paste(wash, (0, H - 520), mask)
    d = ImageDraw.Draw(im, 'RGBA')
    ft = font(64, 800)
    lines = wrap(d, title, ft, W - 96)
    y = H - 110 - len(lines) * 72
    d.rounded_rectangle([48, y - 70, 48 + d.textlength(tag, font=font(22, 700)) + 32, y - 30], radius=18, fill=acc + (255,))
    d.text((64, y - 66), tag, font=font(22, 700), fill=a)
    for ln in lines:
        d.text((48, y), ln, font=ft, fill=(255, 255, 255))
        y += 72
    d.text((48, H - 92), date + '  ·  ' + place, font=font(26, 600), fill=acc)
    d.text((48, H - 54), org, font=font(22, 500), fill=(230, 235, 245))
    d.text((48, 48), 'CampusHub · Politeknik Negeri Bali', font=font(20, 600), fill=(255, 255, 255, 200))
    im.save(os.path.join(OUT, f'poster-{slug}.jpg'), quality=82, optimize=True)

# Posters are no longer generated: real posters go in scripts/showcase/posters/.

LOGOS = [('hmjti', 'TI', (0, 35, 111), (134, 242, 228)), ('pnbit', 'IT', (0, 106, 97), (255, 255, 255)),
         ('ukm-pingpong', 'PP', (196, 68, 43), (255, 244, 230)), ('ptc', 'PTC', (92, 56, 0), (255, 221, 184)),
         ('bem', 'BEM', (38, 65, 145), (255, 185, 95)), ('fotografi', 'FT', (20, 20, 40), (255, 255, 255))]
for slug, text, bg, fg in LOGOS:
    S = 512
    im = Image.new('RGBA', (S, S), (0, 0, 0, 0))
    d = ImageDraw.Draw(im)
    d.ellipse([8, 8, S - 8, S - 8], fill=bg)
    d.ellipse([40, 40, S - 40, S - 40], outline=fg, width=10)
    f = font(200 if len(text) < 3 else 150, 800)
    w = d.textlength(text, font=f)
    d.text(((S - w) / 2, S / 2 - 120 if len(text) < 3 else S / 2 - 95), text, font=f, fill=fg)
    im.resize((256, 256), Image.LANCZOS).save(os.path.join(OUT, f'logo-{slug}.png'), optimize=True)

def documentation(i, palette):
    W, H = 960, 640
    a, b = palette
    im = grad(W, H, a, b)
    d = ImageDraw.Draw(im, 'RGBA')
    d.rectangle([180, 70, 780, 330], fill=(250, 250, 255, 230))  # projector screen
    d.rectangle([210, 100, 750, 300], fill=(0, 35, 111, 255))
    d.text((240, 170), ['Selamat Datang', 'Sesi Praktik', 'Tanya Jawab', 'Penyerahan Hadiah'][i % 4], font=font(48, 800), fill=(255, 255, 255))
    d.rectangle([0, 360, W, H], fill=(30, 30, 40, 120))
    for row in range(5):
        for col in range(14):
            x = 20 + col * 68 + (row % 2) * 30 + rnd.randint(-6, 6)
            y = 380 + row * 52
            shade = rnd.randint(20, 70)
            d.ellipse([x, y, x + 40, y + 40], fill=(shade, shade, shade + 10, 255))
            d.rounded_rectangle([x - 10, y + 34, x + 50, y + 90], radius=16, fill=(shade + 30, shade + 40, shade + 70, 255))
    im = im.filter(ImageFilter.GaussianBlur(0.6))
    im.save(os.path.join(OUT, f'doc-{i + 1}.jpg'), quality=78, optimize=True)

pal = [((60, 70, 110), (20, 20, 35)), ((90, 60, 40), (25, 20, 20)), ((30, 80, 80), (15, 25, 30)), ((80, 40, 60), (20, 15, 25))]
for i in range(8):
    documentation(i, pal[i % 4])

# Certificate template for HMJ TI: ivory paper, navy frame, gold Balinese-style corners.
W, H = 2000, 1414
im = Image.new('RGB', (W, H), (250, 247, 238))
d = ImageDraw.Draw(im)
d.rectangle([40, 40, W - 40, H - 40], outline=(0, 35, 111), width=18)
d.rectangle([80, 80, W - 80, H - 80], outline=(196, 150, 60), width=5)
for cx, cy, sx, sy in [(80, 80, 1, 1), (W - 80, 80, -1, 1), (80, H - 80, 1, -1), (W - 80, H - 80, -1, -1)]:
    for k in range(5):
        r = 60 + k * 28
        d.arc([cx - r, cy - r, cx + r, cy + r], 0 if sx > 0 and sy > 0 else (90 if sx < 0 and sy > 0 else (270 if sx > 0 else 180)), (90 if sx > 0 and sy > 0 else (180 if sx < 0 and sy > 0 else (360 if sx > 0 else 270))), fill=(196, 150, 60), width=4)
d.rectangle([80, 80, W - 80, 190], fill=(0, 35, 111))
d.text((W / 2 - d.textlength('HMJ TEKNOLOGI INFORMASI · POLITEKNIK NEGERI BALI', font=font(40, 700)) / 2, 112), 'HMJ TEKNOLOGI INFORMASI · POLITEKNIK NEGERI BALI', font=font(40, 700), fill=(255, 255, 255))
im.save(os.path.join(OUT, 'template-hmjti.jpg'), quality=80, optimize=True)
print('ok', len(os.listdir(OUT)), 'files')
