"""Climb Logger -- builds docs/erd.svg, the final E-R diagram. Owner: Chenyue.

Same layout and crow's-foot notation as the Milestone 1 diagram, redrawn so
it can change with the schema (Milestone 4 adds USER.PasswordHash).

    python3 docs/erd_build.py          # writes docs/erd.svg

docs/erd.png is a 2x screenshot of the SVG (any browser: open erd.svg,
screenshot, or `npx playwright screenshot`). Keep the tables and the
relationships below in step with docs/schema.md.
"""
from pathlib import Path
from xml.sax.saxutils import escape

W, ROW, KEYW = 270, 31, 58          # box width, row height, key-column width

# name: (x, y, [(key, field), ...]) -- key is '', 'PK', 'FK1', 'PK,FK1', ...
TABLES = {
    'USER_GEAR': (30, 30, [('PK', 'UserGearID'), ('FK1', '@GearID'), ('FK2', '@UserID'),
                           ('', 'PurchaseDate'), ('', 'RetiredDate')]),
    'GEAR': (484, 30, [('PK', 'GearID'), ('', 'GearType'), ('', 'Brand'), ('', 'Model'), ('', 'Cost')]),
    'USER': (30, 340, [('PK', 'UserID'), ('', 'Username'), ('', 'FirstName'), ('', 'LastName'),
                       ('', 'Phone'), ('', 'Email'), ('', 'PasswordHash'), ('', 'DOB'),
                       ('', 'Weight'), ('', 'Height'), ('', 'Wingspan')]),
    'SESSION': (484, 340, [('PK', 'SessionID'), ('FK1', '@UserID'), ('FK2', '@LocationID'),
                           ('', 'SessionDate'), ('', 'Feeling'), ('', 'SessionNotes')]),
    'ATTEMPT': (934, 340, [('PK', 'AttemptID'), ('FK1', '@SessionID'), ('FK2', '@ProblemID'),
                           ('', 'AttemptNumber'), ('', 'Outcome'), ('', 'AttemptNotes')]),
    'LOCATION': (484, 800, [('PK', 'LocationID'), ('', 'Name'), ('', 'LocationType'), ('', 'Street'),
                            ('', 'City'), ('', 'State'), ('', 'Country'), ('', 'Phone'), ('', 'Email')]),
    'PROBLEM': (934, 800, [('PK', 'ProblemID'), ('FK1', '@LocationID'), ('FK2', '@GradeID'),
                           ('', 'Name'), ('', 'Style'), ('', 'Colour'), ('', 'SetDate'), ('', 'RemovedDate')]),
    'PROBLEM_TAG': (1386, 800, [('PK,FK1', '@ProblemID'), ('PK,FK2', '@TagID')]),
    'GOAL': (30, 1230, [('PK', 'GoalID'), ('FK1', '@UserID'), ('FK2', '@GradeID'), ('', 'TargetStyle'),
                        ('', 'TargetDate'), ('', 'Status'), ('', 'AchievedDate'), ('', 'CreatedAt')]),
    'GRADE': (934, 1230, [('PK', 'GradeID'), ('', 'VScale'), ('', 'YDS'), ('', 'FrenchGrade')]),
    'TAG': (1386, 1230, [('PK', 'TagID'), ('', 'TagName')]),
}

# (from, from_end, to, to_end, label, side): ends are 'one', 'zmany' (zero or
# many), 'omany' (one or many). side 'h' joins right edge of `from` to left
# edge of `to`; 'v' joins bottom of `from` to top of `to`.
RELS = [
    ('USER_GEAR', 'zmany', 'GEAR', 'one', 'owned as', 'h'),
    ('USER_GEAR', 'zmany', 'USER', 'one', 'owns', 'v'),
    ('USER', 'one', 'SESSION', 'zmany', 'logs', 'h'),
    ('SESSION', 'one', 'ATTEMPT', 'omany', 'contains', 'h'),
    ('SESSION', 'zmany', 'LOCATION', 'one', 'hosts', 'v'),
    ('ATTEMPT', 'zmany', 'PROBLEM', 'one', 'attempted in', 'v'),
    ('LOCATION', 'one', 'PROBLEM', 'zmany', 'has', 'h'),
    ('PROBLEM', 'one', 'PROBLEM_TAG', 'zmany', 'labeled by', 'h'),
    ('PROBLEM_TAG', 'zmany', 'TAG', 'one', 'applied to', 'v'),
    ('PROBLEM', 'zmany', 'GRADE', 'one', 'rates', 'v'),
    ('USER', 'one', 'GOAL', 'zmany', 'sets', 'v'),
    ('GOAL', 'zmany', 'GRADE', 'one', 'targeted by', 'h'),
]

FONT = 'font-family="Helvetica, Arial, sans-serif"'


def box(name):
    x, y, rows = TABLES[name]
    return x, y, W, ROW * (len(rows) + 1)


def draw_table(name):
    x, y, rows = TABLES[name]
    h = ROW * (len(rows) + 1)
    out = [f'<rect x="{x}" y="{y}" width="{W}" height="{h}" fill="#fff" stroke="#000" stroke-width="1.5"/>',
           f'<text x="{x + W / 2}" y="{y + 20}" text-anchor="middle" font-size="13" font-weight="bold" {FONT}>{name}</text>',
           f'<line x1="{x}" y1="{y + ROW}" x2="{x + W}" y2="{y + ROW}" stroke="#000" stroke-width="1.5"/>',
           f'<line x1="{x + KEYW}" y1="{y + ROW}" x2="{x + KEYW}" y2="{y + h}" stroke="#000" stroke-width="1"/>']
    n_pk = sum(1 for k, _ in rows if k.startswith('PK'))
    for i, (key, field) in enumerate(rows):
        ty = y + ROW * (i + 1) + 20
        is_pk = key.startswith('PK')
        deco = ' text-decoration="underline"' if is_pk else ''
        weight = ' font-weight="bold"' if is_pk else ''
        if key:
            out.append(f'<text x="{x + KEYW / 2}" y="{ty}" text-anchor="middle" font-size="11" font-weight="bold" {FONT}>{key}</text>')
        out.append(f'<text x="{x + KEYW + 12}" y="{ty}" font-size="12"{weight}{deco} {FONT}>{escape(field)}</text>')
    # line under the primary-key rows
    sep = y + ROW * (n_pk + 1)
    if n_pk < len(rows):
        out.append(f'<line x1="{x}" y1="{sep}" x2="{x + W}" y2="{sep}" stroke="#000" stroke-width="1"/>')
    return '\n'.join(out)


def end_marks(px, py, dx, dy, kind):
    """Crow's-foot symbol at point (px, py) on a box edge; (dx, dy) points out of the box."""
    nx, ny = -dy, dx  # perpendicular
    at = lambda d, s: (px + dx * d + nx * s, py + dy * d + ny * s)
    line = lambda a, b: f'<line x1="{a[0]}" y1="{a[1]}" x2="{b[0]}" y2="{b[1]}" stroke="#000" stroke-width="1.5"/>'
    parts = []
    if kind == 'one':
        for d in (8, 14):
            parts.append(line(at(d, -7), at(d, 7)))
    else:
        root = at(16, 0)
        for s in (-8, 0, 8):
            parts.append(line(root, at(0, s)))
        if kind == 'zmany':
            cx, cy = at(23, 0)
            parts.append(f'<circle cx="{cx}" cy="{cy}" r="5" fill="#fff" stroke="#000" stroke-width="1.5"/>')
        else:  # one or many
            parts.append(line(at(21, -7), at(21, 7)))
    return '\n'.join(parts)


def draw_rel(a, a_end, b, b_end, label, side):
    ax, ay, aw, ah = box(a)
    bx, by, bw, bh = box(b)
    if side == 'h':
        y = max(ay, by) + ROW * 2.5   # boxes joined sideways share a top edge
        p1, p2, d1, d2 = (ax + aw, y), (bx, y), (1, 0), (-1, 0)
    else:
        x = (max(ax, bx) + min(ax + aw, bx + bw)) / 2
        p1, p2, d1, d2 = (x, ay + ah), (x, by), (0, 1), (0, -1)
    mx, my = (p1[0] + p2[0]) / 2, (p1[1] + p2[1]) / 2
    tw = 7 * len(label) + 10
    return '\n'.join([
        f'<line x1="{p1[0]}" y1="{p1[1]}" x2="{p2[0]}" y2="{p2[1]}" stroke="#000" stroke-width="1.5"/>',
        end_marks(*p1, *d1, a_end), end_marks(*p2, *d2, b_end),
        f'<rect x="{mx - tw / 2}" y="{my - 9}" width="{tw}" height="18" fill="#fff"/>',
        f'<text x="{mx}" y="{my + 4}" text-anchor="middle" font-size="12" {FONT}>{escape(label)}</text>',
    ])


def build():
    width, height = 1700, 1560
    body = [draw_rel(*r) for r in RELS] + [draw_table(t) for t in TABLES]
    legend = (f'<text x="1386" y="1500" font-size="11" fill="#444" {FONT}>'
              'PK primary key · FK foreign key · @ foreign-key attribute</text>')
    svg = (f'<svg xmlns="http://www.w3.org/2000/svg" width="{width}" height="{height}" '
           f'viewBox="0 0 {width} {height}">\n<rect width="100%" height="100%" fill="#fff"/>\n'
           + '\n'.join(body) + '\n' + legend + '\n</svg>\n')
    Path(__file__).with_name('erd.svg').write_text(svg)


if __name__ == '__main__':
    build()
