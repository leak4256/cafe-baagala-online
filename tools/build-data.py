"""Builds data/dishes.json from the scrape of the old site (one-off; kept for reference).
Run: python3 tools/build-data.py <scrape-dir> <images-dir>"""
import json, re, html, sys, os, shutil
from PIL import Image, ImageDraw, ImageFont

SCR, IMG = sys.argv[1], sys.argv[2]
ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
items = json.load(open(f'{SCR}/site/items.json'))
ai = {o['i'] for o in json.load(open(f'{SCR}/data.json')) if o.get('ai')}
s = open(f'{SCR}/site/q_online-ordering_.html', encoding='utf8').read()
roots = [m.start() for m in re.finditer(r'data-hook="dish-item__root"', s)] + [len(s)]

def full(i):
    seg = s[roots[i]:roots[i + 1]]
    m = re.search(r'data-hook="dish-item__description"[^>]*>(.*?)</p>', seg, re.S)
    return re.sub(r'\s+', ' ', html.unescape(re.sub('<[^>]+>', ' ', m.group(1)))).strip() if m else ''

def parse(d, sec):
    m = re.search(r'מתאים ל\s*-?\s*(\d+)(?:\s*-\s*(\d+))?', d)
    if m:
        a = int(m.group(1)); b = int(m.group(2) or a); lo, hi = min(a, b), max(a, b)
        return 'serves', lo, (f'ל-{lo}–{hi} איש' if hi != lo else f'ל-{lo} איש')
    m = re.search(r'כ-?(\d+) מנות', d)
    if m: return 'serves', int(m.group(1)), f'כ-{m.group(1)} מנות'
    m = re.search(r'(?:פרוס|פרוסה)\s*ל-?(\d+)', d) or re.search(r'ל(\d+) משולשים', d) or re.search(r'פרוס (\d+)', d)
    if m: return 'serves', int(m.group(1)), f'{m.group(1)} פרוסות'
    if 'מחיר ליחידה' in d or 'מחיר לכיכר' in d or sec == 'מרקים': return 'single', 1, 'מחיר ליחידה'
    m = re.search(r'(\d+)\s*(?:יחידות|יח|במגש|חצאים|כריכים)', d)
    if m: return 'units', int(m.group(1)), f'{m.group(1)} יח׳ במגש'
    if sec == 'ירקות וסלטים': return 'serves', 10, 'קערה'
    return 'serves', 10, ''

SKIP = {"גלידות BEN & JERRY'S", 'חנוכה 2025'}
out, seen = [], {}
for i, it in enumerate(items):
    if it['sec'] in SKIP: continue
    key = (it['n'], it['p'])
    if key in seen:
        seen[key]['categories'].append(it['sec']); seen[key]['aliases'].append(i); continue
    d = full(i); k, c, u = parse(d, it['sec'])
    price = float(re.sub(r'[^\d.]', '', it['p'].split('–')[0]) or 0)
    has = os.path.exists(f'{IMG}/d{i}.jpg')
    if has: shutil.copy(f'{IMG}/d{i}.jpg', f'{ROOT}/data/images/d{i}.jpg')
    o = dict(id=i, name=it['n'].replace('\\', '/'), categories=[it['sec']], description=d, price=price, unit_kind=k,
             capacity=c, unit_label=u, image=f'd{i}.jpg' if has else 'placeholder.jpg',
             image_source='ai' if i in ai else ('studio' if has else 'missing'),
             available='לא זמין' not in it['p'], aliases=[])
    seen[key] = o; out.append(o)
# Extra item that appears in a quote but not on the old site (price from quote PQ26CB000564)
out.append(dict(id=900, name='צ׳יפס אפוי בתנור', categories=['פסטות, מוקפצים ותפוחי אדמה'],
                description='צ׳יפס אפוי בתנור, הטעים והמוכר. חביב על ילדים ואהוב גם על המבוגרים. בתוספת קטשופ. גסטרונום גדול.',
                price=250.0, unit_kind='serves', capacity=40, unit_label='גסטרונום גדול', image='placeholder.jpg',
                image_source='missing', available=True))
json.dump(out, open(f'{ROOT}/data/dishes.json', 'w'), ensure_ascii=False, indent=1)

print(len(out), 'dishes;', sum(o['image_source'] == 'missing' for o in out), 'without photo')
