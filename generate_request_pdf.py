#!/usr/bin/env python3
"""
generate_request_pdf.py
DPWH Request PDF Generator — called by archive_api.php
Usage: python3 generate_request_pdf.py <json_file> <sec_output_path> <user_output_path> <assets_path>
"""
import sys
import json
import os
from datetime import datetime

try:
    from reportlab.lib.pagesizes import A4
    from reportlab.lib import colors
    from reportlab.lib.units import mm
    from reportlab.lib.styles import getSampleStyleSheet, ParagraphStyle
    from reportlab.lib.enums import TA_CENTER, TA_LEFT, TA_RIGHT
    from reportlab.platypus import (
        SimpleDocTemplate, Paragraph, Spacer, Table, TableStyle,
        HRFlowable, Image
    )
    from reportlab.platypus.flowables import KeepTogether
except ImportError as e:
    print(f"ERROR: {e}")
    sys.exit(1)

# ── Colours (matching DPWH brand) ────────────────────────────────────────────
NAVY   = colors.HexColor('#071A33')
NAVY2  = colors.HexColor('#0A2342')
ORANGE = colors.HexColor('#F5A623')
GRAY   = colors.HexColor('#8593AB')
LGRAY  = colors.HexColor('#E3E9F2')
WHITE  = colors.white
BLACK  = colors.black

# ── Page geometry ─────────────────────────────────────────────────────────────
PAGE_W, PAGE_H = A4  # 595.27 x 841.89 pt
MARGIN = 20 * mm


def safe_str(v):
    return str(v) if v else '—'


def fmt_date(d):
    try:
        return datetime.strptime(str(d), '%Y-%m-%d').strftime('%B %d, %Y')
    except Exception:
        return safe_str(d)


def load_image(path: str, w_mm: float, h_mm: float):
    """Load image if it exists, else return None."""
    if path and os.path.isfile(path):
        try:
            img = Image(path, width=w_mm*mm, height=h_mm*mm)
            return img
        except Exception:
            pass
    return None


def build_pdf(data: dict, output_path: str, assets_path: str):
    req   = data.get('request', {})
    items = data.get('items', [])

    os.makedirs(os.path.dirname(output_path), exist_ok=True)

    doc = SimpleDocTemplate(
        output_path,
        pagesize=A4,
        leftMargin=MARGIN, rightMargin=MARGIN,
        topMargin=15*mm, bottomMargin=15*mm
    )

    styles = getSampleStyleSheet()

    # Custom styles
    def style(name, **kw):
        base = kw.pop('base', 'Normal')
        s = ParagraphStyle(name, parent=styles[base], **kw)
        return s

    s_gov   = style('gov',   fontSize=7.5, textColor=NAVY, alignment=TA_CENTER, leading=11)
    s_title = style('title', fontSize=13,  textColor=NAVY, alignment=TA_CENTER, fontName='Helvetica-Bold', leading=17, spaceAfter=2)
    s_sub   = style('sub',   fontSize=9,   textColor=NAVY, alignment=TA_CENTER, fontName='Helvetica-Bold', leading=13)
    s_body  = style('body',  fontSize=9,   textColor=BLACK, leading=13)
    s_label = style('lbl',   fontSize=8,   textColor=GRAY,  fontName='Helvetica-Bold', leading=12)
    s_val   = style('val',   fontSize=9,   textColor=NAVY,  fontName='Helvetica-Bold', leading=12)
    s_th    = style('th',    fontSize=8,   textColor=WHITE, fontName='Helvetica-Bold', alignment=TA_CENTER, leading=11)
    s_td    = style('td',    fontSize=8,   textColor=BLACK, alignment=TA_CENTER, leading=11)
    s_tdl   = style('tdl',   fontSize=8,   textColor=BLACK, alignment=TA_LEFT,   leading=11)
    s_sig   = style('sig',   fontSize=8,   textColor=BLACK, alignment=TA_CENTER, leading=12)
    s_sigb  = style('sigb',  fontSize=9,   textColor=NAVY,  fontName='Helvetica-Bold', alignment=TA_CENTER, leading=12)

    story = []

    # ── HEADER ────────────────────────────────────────────────────────────────
    dpwh_logo = load_image(os.path.join(assets_path, 'DPWH.png'), 22, 22)
    bagong_logo = load_image(os.path.join(assets_path, 'BAGONGPILIPINAS.png'), 22, 22)

    header_center = [
        Paragraph("Republic of the Philippines", s_gov),
        Paragraph("Department of Public Works and Highways", style('hd1', fontSize=9, textColor=NAVY, alignment=TA_CENTER, fontName='Helvetica-Bold', leading=13)),
        Paragraph("Nueva Vizcaya 2nd District Engineering Office", s_gov),
        Paragraph("Sitio Model, Dupax del Norte, Nueva Vizcaya", style('hd2', fontSize=7, textColor=GRAY, alignment=TA_CENTER, leading=11)),
    ]

    left_cell  = [dpwh_logo]  if dpwh_logo  else [Spacer(22*mm, 22*mm)]
    right_cell = [bagong_logo] if bagong_logo else [Spacer(22*mm, 22*mm)]

    hdr_table = Table(
        [[left_cell, header_center, right_cell]],
        colWidths=[28*mm, None, 28*mm],
        hAlign='CENTER'
    )
    hdr_table.setStyle(TableStyle([
        ('VALIGN',     (0,0), (-1,-1), 'MIDDLE'),
        ('ALIGN',      (0,0), (0,0),   'LEFT'),
        ('ALIGN',      (2,0), (2,0),   'RIGHT'),
        ('TOPPADDING', (0,0), (-1,-1), 2),
        ('BOTTOMPADDING',(0,0),(-1,-1),2),
        ('LINEBELOW',  (0,0), (-1,0),  1, NAVY),
    ]))
    story.append(hdr_table)
    story.append(Spacer(1, 4*mm))

    # Title
    story.append(Paragraph("REQUESTED ITEMS", s_title))
    story.append(HRFlowable(width='100%', thickness=2, color=ORANGE, spaceAfter=6))

    # ── META INFO ─────────────────────────────────────────────────────────────
    req_no   = safe_str(req.get('req_number'))
    req_date = fmt_date(req.get('req_date',''))
    section  = safe_str(req.get('section'))
    req_by   = safe_str(req.get('requested_by'))
    design   = safe_str(req.get('designation') or req.get('requester_position'))
    purpose  = safe_str(req.get('purpose'))
    status   = safe_str(req.get('status',''))

    def meta_row(label, value):
        return [Paragraph(label + ':', s_label), Paragraph(value, s_val)]

    meta = Table(
        [
            meta_row('Request Number', req_no),
            meta_row('Date Requested', req_date),
            meta_row('Section / Office / Unit', section),
            meta_row('Requested By', req_by),
            meta_row('Position / Designation', design),
            meta_row('Purpose', purpose),
        ],
        colWidths=[55*mm, None],
        hAlign='LEFT'
    )
    meta.setStyle(TableStyle([
        ('TOPPADDING',    (0,0), (-1,-1), 3),
        ('BOTTOMPADDING', (0,0), (-1,-1), 3),
        ('LEFTPADDING',   (0,0), (-1,-1), 4),
        ('RIGHTPADDING',  (0,0), (-1,-1), 4),
        ('ROWBACKGROUNDS',(0,0), (-1,-1), [colors.HexColor('#F4F7FB'), WHITE]),
        ('LINEBELOW',     (0,-1),(1,-1),  0.5, LGRAY),
    ]))
    story.append(meta)
    story.append(Spacer(1, 5*mm))

    # ── ITEMS TABLE ───────────────────────────────────────────────────────────
    col_headers = [
        Paragraph('No.',             s_th),
        Paragraph('Stock No.',       s_th),
        Paragraph('Item Description',s_th),
        Paragraph('Unit',            s_th),
        Paragraph('Balance',         s_th),
        Paragraph('Quantity',        s_th),
        Paragraph('Available',       s_th),
        Paragraph('Remarks',         s_th),
    ]
    col_widths = [10*mm, 22*mm, None, 18*mm, 18*mm, 18*mm, 18*mm, 22*mm]

    rows = [col_headers]
    for i, itm in enumerate(items, 1):
        qty_req = int(itm.get('quantity', 0))
        balance = int(itm.get('balance', 0))
        avail   = max(0, balance - qty_req)
        rows.append([
            Paragraph(str(i),                              s_td),
            Paragraph(safe_str(itm.get('stock_no','')),    s_td),
            Paragraph(safe_str(itm.get('item_name','')),   s_tdl),
            Paragraph(safe_str(itm.get('unit','')),        s_td),
            Paragraph(str(balance),                        s_td),
            Paragraph(str(qty_req),                        s_td),
            Paragraph(str(avail),                          s_td),
            Paragraph(safe_str(itm.get('remarks','')),     s_td),
        ])

    # Add empty rows to fill at least 10 lines
    while len(rows) < 11:
        rows.append([Paragraph('', s_td)] * 8)

    items_table = Table(rows, colWidths=col_widths, hAlign='CENTER', repeatRows=1)
    items_table.setStyle(TableStyle([
        # Header row
        ('BACKGROUND',    (0,0), (-1,0),  NAVY),
        ('TEXTCOLOR',     (0,0), (-1,0),  WHITE),
        ('FONTNAME',      (0,0), (-1,0),  'Helvetica-Bold'),
        ('FONTSIZE',      (0,0), (-1,0),  8),
        ('ALIGN',         (0,0), (-1,0),  'CENTER'),
        ('VALIGN',        (0,0), (-1,-1), 'MIDDLE'),
        ('TOPPADDING',    (0,0), (-1,-1), 4),
        ('BOTTOMPADDING', (0,0), (-1,-1), 4),
        ('LEFTPADDING',   (0,0), (-1,-1), 3),
        ('RIGHTPADDING',  (0,0), (-1,-1), 3),
        # Data rows
        ('ROWBACKGROUNDS',(0,1), (-1,-1), [WHITE, colors.HexColor('#F4F7FB')]),
        ('FONTSIZE',      (0,1), (-1,-1), 8),
        # Grid
        ('GRID',          (0,0), (-1,-1), 0.5, LGRAY),
        ('LINEABOVE',     (0,0), (-1,0),  1.5, NAVY),
        ('LINEBELOW',     (0,-1),(-1,-1), 1,   NAVY),
    ]))
    story.append(items_table)
    story.append(Spacer(1, 8*mm))

    # ── SIGNATURE BLOCKS ──────────────────────────────────────────────────────
    req_name   = safe_str(req.get('requested_by'))
    req_desig  = design
    appr_name  = safe_str(req.get('approver_name',''))
    appr_desig = safe_str(req.get('approver_desig',''))

    def sig_block(label, name, desig):
        return [
            Paragraph(label, style('sl', fontSize=8, textColor=GRAY, fontName='Helvetica-Bold', alignment=TA_CENTER, leading=11)),
            Spacer(1, 12*mm),
            HRFlowable(width='80%', thickness=0.5, color=NAVY, hAlign='CENTER'),
            Paragraph(name if name and name != '—' else '_______________________', s_sigb),
            Paragraph(desig if desig and desig != '—' else '_______________________', s_sig),
        ]

    sig_table = Table(
        [[sig_block('Requested By:', req_name, req_desig),
          sig_block('Approved By:', appr_name, appr_desig)]],
        colWidths=[None, None],
        hAlign='CENTER'
    )
    sig_table.setStyle(TableStyle([
        ('VALIGN',     (0,0), (-1,-1), 'TOP'),
        ('TOPPADDING', (0,0), (-1,-1), 4),
        ('BOTTOMPADDING',(0,0),(-1,-1),4),
        ('LEFTPADDING',(0,0), (-1,-1), 8),
        ('RIGHTPADDING',(0,0),(-1,-1), 8),
    ]))
    story.append(sig_table)

    # ── FOOTER ────────────────────────────────────────────────────────────────
    story.append(Spacer(1, 6*mm))
    story.append(HRFlowable(width='100%', thickness=0.5, color=LGRAY))
    footer_text = (
        f"Generated: {datetime.now().strftime('%B %d, %Y %I:%M %p')}  |  "
        f"Status: {status}  |  "
        f"DPWH Nueva Vizcaya 2nd DEO — Inventory Management System"
    )
    story.append(Paragraph(footer_text,
        style('ft', fontSize=6.5, textColor=GRAY, alignment=TA_CENTER, leading=10)))

    # ── BUILD ─────────────────────────────────────────────────────────────────
    doc.build(story)
    print(f"OK: {output_path}")


def main():
    if len(sys.argv) < 5:
        print("Usage: generate_request_pdf.py <json> <sec_out> <user_out> <assets>")
        sys.exit(1)

    json_file   = sys.argv[1]
    sec_path    = sys.argv[2]
    user_path   = sys.argv[3]
    assets_path = sys.argv[4]

    with open(json_file, 'r', encoding='utf-8') as f:
        data = json.load(f)

    # Build section copy
    build_pdf(data, sec_path, assets_path)

    # Copy to user folder (same PDF, different path)
    import shutil
    os.makedirs(os.path.dirname(user_path), exist_ok=True)
    shutil.copy2(sec_path, user_path)
    print(f"OK (copy): {user_path}")


if __name__ == '__main__':
    main()