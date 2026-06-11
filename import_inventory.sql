-- ============================================================
-- DPWH Inventory System — Office Supplies Import
-- Source: Stock Card P.R. No. 2025-10-099
-- Delivered: October 29, 2025
-- Supplier: O & E Office and School Supplies Trading
-- ============================================================
-- Run this AFTER importing inven.sql.
-- Clears existing sample data, then inserts all 99 items.
-- ============================================================

-- Optional: remove the sample seed rows first
DELETE FROM `inventory` WHERE id IN (1,2,3,4,5,6);

-- Reset auto-increment
ALTER TABLE `inventory` AUTO_INCREMENT = 1;

INSERT INTO `inventory`
  (`item_code`, `item_name`, `description`, `category`, `unit`, `quantity`, `reorder_level`, `unit_cost`)
VALUES
-- ── BATTERIES ───────────────────────────────────────────────
(NULL, 'Battery AA',               'BATTERY AA, 2PCS/PACK',                           'Office Supplies', 'PACK',  84,  5, 0.00),
(NULL, 'Battery AAA',              'BATTERY AAA, 2PCS/PACK',                          'Office Supplies', 'PACK',  58,  5, 0.00),
-- ── BINDER CLIPS ────────────────────────────────────────────
(NULL, 'Binder Clip 1"',           'BINDER CLIP 1"',                                  'Office Supplies', 'BOX',   64,  5, 0.00),
(NULL, 'Binder Clip 1-1/4"',       'BINDER CLIP 1-1/4"',                              'Office Supplies', 'BOX',   53,  5, 0.00),
(NULL, 'Binder Clip 2"',           'BINDER CLIP 2"',                                  'Office Supplies', 'BOX',   30,  5, 0.00),
-- ── BOARDS / ERASERS ────────────────────────────────────────
(NULL, 'Board Eraser',             'BOARD ERASER',                                    'Office Supplies', 'PC',     4,  2, 0.00),
(NULL, 'Illustration Board',       'ILLUSTRATION BOARD, STANDARD',                    'Office Supplies', 'PC',    20,  3, 0.00),
(NULL, 'White Board 2ft x 3ft',    'WHITE BOARD, 2FT x 3FT WITH ERASER',              'Office Supplies', 'PC',     1,  1, 0.00),
(NULL, 'White Board 1ft x 2ft',    'WHITE BOARD, 1FT x 2FT WITH ERASER',              'Office Supplies', 'PC',     1,  1, 0.00),
-- ── ENVELOPES ───────────────────────────────────────────────
(NULL, 'Brown Envelope A4',        'BROWN ENVELOP A4',                                'Office Supplies', 'PC',   105, 20, 0.00),
(NULL, 'Brown Envelope Long',      'BROWN ENVELOP, LONG',                             'Office Supplies', 'PC',   175, 20, 0.00),
(NULL, 'Business Envelope',        'BUSINESS ENVELOP',                                'Office Supplies', 'BOX',    3,  1, 0.00),
(NULL, 'Expanding Envelope Green', 'EXPANDING ENVELOP, GREEN',                        'Office Supplies', 'PC',    50, 10, 0.00),
(NULL, 'Expanding Envelope Yellow','EXPANDING ENVELOP, YELLOW',                       'Office Supplies', 'PC',    50, 10, 0.00),
(NULL, 'Expanding Envelope Blue',  'EXPANDING ENVELOP, BLUE',                         'Office Supplies', 'PC',    50, 10, 0.00),
(NULL, 'Expanding Envelope Pink',  'EXPANDING ENVELOP, PINK',                         'Office Supplies', 'PC',    50, 10, 0.00),
(NULL, 'Expanding Envelope Brown', 'EXPANDING ENVELOP, BROWN',                        'Office Supplies', 'PC',   215, 20, 0.00),
-- ── FOLDERS ─────────────────────────────────────────────────
(NULL, 'Brown Folder A4',          'BROWN FOLDER, A4',                                'Office Supplies', 'PC',   180, 20, 0.00),
(NULL, 'Brown Folder Long',        'BROWN FOLDER, LONG',                              'Office Supplies', 'PC',   205, 20, 0.00),
(NULL, 'Expanding Folder',         'EXPANDING FOLDER',                                'Office Supplies', 'PC',    25,  5, 0.00),
-- ── EQUIPMENT ───────────────────────────────────────────────
(NULL, 'Calculator, Desk',         'CALCULATOR DESK',                                 'Office Supplies', 'UNIT',   3,  1, 0.00),
(NULL, 'Glue Gun',                 'GLUE GUN',                                        'Office Supplies', 'PC',     3,  1, 0.00),
(NULL, 'Heavy Duty Stapler',       'HEAVY DUTY STAPLER',                              'Office Supplies', 'PC',    17,  3, 0.00),
(NULL, 'Measuring Tape Fiberglass','MEASURING TAPE, FIBERGLASS, 50M',                 'Office Supplies', 'PC',     3,  1, 0.00),
(NULL, 'Paper Cutter',             'PAPER CUTTER',                                    'Office Supplies', 'PC',     5,  1, 0.00),
(NULL, 'Paper Puncher, Heavy Duty','PAPER PUNCHER, HEAVY DUTY',                       'Office Supplies', 'UNIT',  15,  3, 0.00),
(NULL, 'Paper Tray, 3 Layer',      'PAPER TRAY, 3 LAYER',                             'Office Supplies', 'PC',    16,  3, 0.00),
(NULL, 'Paper Weight',             'PAPER WEIGHT',                                    'Office Supplies', 'PC',     5,  1, 0.00),
(NULL, 'Scissors',                 'SCISSORS',                                        'Office Supplies', 'PAIR',  21,  5, 0.00),
(NULL, 'Pinking Scissor',          'PINKING SCISSOR',                                 'Office Supplies', 'PC',     3,  1, 0.00),
(NULL, 'Sharpener',                'SHARPENER',                                       'Office Supplies', 'PCS',    5,  2, 0.00),
(NULL, 'Tape Dispenser',           'TAPE DISPENSER',                                  'Office Supplies', 'PC',     6,  2, 0.00),
-- ── PENS & PENCILS ──────────────────────────────────────────
(NULL, 'Flex Stick Ballpen Black', 'FLEX STICK BALLPEN, BLACK',                       'Office Supplies', 'BOX',    2,  1, 0.00),
(NULL, 'Flex Stick Ballpen Blue',  'FLEX STICK BALLPEN, BLUE',                        'Office Supplies', 'BOX',    2,  1, 0.00),
(NULL, 'Gel Pen Blue',             'GEL PEN, BLUE',                                   'Office Supplies', 'BOX',   22,  3, 0.00),
(NULL, 'Gel Pen Black',            'GEL PEN, BLACK',                                  'Office Supplies', 'BOX',   22,  3, 0.00),
(NULL, 'Gel Pen Violet',           'GEL PEN, VIOLET',                                 'Office Supplies', 'BOX',    2,  1, 0.00),
(NULL, 'G-Tech Black 0.5',         'G-TECH, BLACK, 0.5',                              'Office Supplies', 'BOX',    5,  2, 0.00),
(NULL, 'G-Tech Black 0.4',         'G-TECH, BLACK, 0.4',                              'Office Supplies', 'BOX',    8,  2, 0.00),
(NULL, 'G-Tech Black 0.3',         'G-TECH, BLACK, 0.3',                              'Office Supplies', 'BOX',    3,  1, 0.00),
(NULL, 'G-Tech Blue 0.5',          'G-TECH, BLUE, 0.5',                               'Office Supplies', 'BOX',    5,  2, 0.00),
(NULL, 'G-Tech Blue 0.4',          'G-TECH, BLUE, 0.4',                               'Office Supplies', 'BOX',    8,  2, 0.00),
(NULL, 'G-Tech Blue 0.3',          'G-TECH, BLUE, 0.3',                               'Office Supplies', 'BOX',    5,  2, 0.00),
(NULL, 'Pencil #2',                'PENCIL #2',                                       'Office Supplies', 'BOX',   33,  5, 0.00),
(NULL, 'Colored Pencil',           'COLORED PENCIL',                                  'Office Supplies', 'SET',   12,  3, 0.00),
(NULL, 'Pilot Hi-Tech V5 RT Black','PILOT HI-TECHPOINT V5 RT, BLACK',                 'Office Supplies', 'BOX',    7,  2, 0.00),
(NULL, 'Pilot Hi-Tech V5 RT Blue', 'PILOT HI-TECHPOINT V5 RT, BLUE',                  'Office Supplies', 'BOX',    9,  2, 0.00),
(NULL, 'Retractable Ballpen Black','RETRACTABLE BALLPEN, BLACK, PILOT',               'Office Supplies', 'BOX',   11,  3, 0.00),
(NULL, 'Retractable Ballpen Blue', 'RETRACTABLE BALLPEN, BLUE, PILOT',                'Office Supplies', 'BOX',   13,  3, 0.00),
(NULL, 'Sign Pen Energel 0.5 Black','SIGN PEN, 0.5, LIQUID INK ENERGEL, BLACK',       'Office Supplies', 'BOXES', 14,  3, 0.00),
(NULL, 'Sign Pen Energel 0.7 Black','SIGN PEN, 0.7, LIQUID INK ENERGEL, BLACK',       'Office Supplies', 'BOXES',  5,  2, 0.00),
(NULL, 'Sign Pen Energel 0.5 Blue', 'SIGN PEN, 0.5, LIQUID INK ENERGEL, BLUE',        'Office Supplies', 'BOXES', 17,  3, 0.00),
(NULL, 'Sign Pen Energel 0.7 Blue', 'SIGN PEN, 0.7, LIQUID INK ENERGEL, BLUE',        'Office Supplies', 'BOXES',  7,  2, 0.00),
-- ── MARKERS & HIGHLIGHTERS ───────────────────────────────────
(NULL, 'Permanent Marker Broad Black','PERMANENT MARKER, BROAD, BLACK',               'Office Supplies', 'BOX',   10,  2, 0.00),
(NULL, 'Permanent Marker Broad Blue', 'PERMANENT MARKER, BROAD, BLUE',                'Office Supplies', 'BOX',   11,  2, 0.00),
(NULL, 'Permanent Marker Fine Black', 'PERMANENT MARKER, FINE, BLACK',                'Office Supplies', 'BOX',   10,  2, 0.00),
(NULL, 'Permanent Marker Fine Blue',  'PERMANENT MARKER, FINE, BLUE',                 'Office Supplies', 'BOX',   10,  2, 0.00),
(NULL, 'Whiteboard Marker Black',  'WHITE BOARD MARKER, BLACK',                       'Office Supplies', 'BOX',   15,  3, 0.00),
(NULL, 'Whiteboard Marker Blue',   'WHITE BOARD MARKER, BLUE',                        'Office Supplies', 'BOX',   15,  3, 0.00),
(NULL, 'Highlighter Neon Green',   'HIGHLIGHTER, NEON GREEN',                         'Office Supplies', 'BOXES',  3,  1, 0.00),
(NULL, 'Highlighter Assorted',     'HIGHLIGHTER, ASSORTED',                           'Office Supplies', 'BOXES',  1,  1, 0.00),
-- ── PAPER ────────────────────────────────────────────────────
(NULL, 'Paper A3',                 'PAPER, MULTI-COPY, S-20, A3 SIZE',                'Office Supplies', 'REAM',  45,  5, 0.00),
(NULL, 'Colored Paper A4',         'COLORED PAPER, A4',                               'Office Supplies', 'PACKS', 22,  5, 0.00),
(NULL, 'Linen Paper',              'LINEN PAPER',                                     'Office Supplies', 'PACKS', 40,  5, 0.00),
(NULL, 'Photo Paper',              'PHOTO PAPER',                                     'Office Supplies', 'PACKS', 74, 10, 0.00),
(NULL, 'Sticker Paper Glossy A4',  'STICKER PAPER, GLOSSY, A4',                       'Office Supplies', 'PACKS', 80, 10, 0.00),
(NULL, 'Sticker Paper Matte Long', 'STICKER PAPER, MATTE, LONG',                      'Office Supplies', 'PACKS', 15,  5, 0.00),
(NULL, 'Worx Board A4',            'WORX BOARD A4',                                   'Office Supplies', 'PACKS', 30,  5, 0.00),
-- ── NOTEBOOKS / RECORD BOOKS ─────────────────────────────────
(NULL, 'Clearbook Long',           'CLEARBOOK, LONG',                                 'Office Supplies', 'PC',     2,  1, 0.00),
(NULL, 'Record Book 500 Pages',    'RECORD BOOK 500 PAGES',                           'Office Supplies', 'PC',    10,  2, 0.00),
(NULL, 'Record Book 100 Pages',    'RECORD BOOK 100 PAGES',                           'Office Supplies', 'PC',    36,  5, 0.00),
(NULL, 'Steno Notebook',           'STENO NOTEBOOK',                                  'Office Supplies', 'BOXES',  5,  2, 0.00),
-- ── CORRECTION & ADHESIVES ───────────────────────────────────
(NULL, 'Correction Tape',          'CORRECTION TAPE',                                 'Office Supplies', 'PC',    59, 10, 0.00),
(NULL, 'Stick Glue',               'STICK GLUE',                                      'Office Supplies', 'PC',     5,  2, 0.00),
(NULL, 'Double Sided Tape',        'DOUBLE SIDED TAPE',                               'Office Supplies', 'ROLL',  41,  5, 0.00),
(NULL, 'Masking Tape 1"',          'MASKING TAPE 1"',                                 'Office Supplies', 'ROLL',  44,  5, 0.00),
(NULL, 'Masking Tape 2"',          'MASKING TAPE 2"',                                 'Office Supplies', 'ROLL',  50,  5, 0.00),
(NULL, 'Packing Tape',             'PACKING TAPE',                                    'Office Supplies', 'UNIT',  39,  5, 0.00),
(NULL, 'Scotch Tape 1"',           'SCOTCH TAPE 1"',                                  'Office Supplies', 'ROLL',  67, 10, 0.00),
(NULL, 'Scotch Tape 2"',           'SCOTCH TAPE 2"',                                  'Office Supplies', 'ROLL',  27,  5, 0.00),
-- ── PAPER FASTENERS / CLIPS / DIVIDERS ───────────────────────
(NULL, 'File Divider A4',          'FILE DIVIDER, A4',                                'Office Supplies', 'PACK',  94, 10, 0.00),
(NULL, 'Paper Clip Jumbo',         'PAPER CLIP, JUMBO',                               'Office Supplies', 'BOX',   24,  5, 0.00),
(NULL, 'Paper Clip Small',         'PAPER CLIP, SMALL',                               'Office Supplies', 'BOX',   33,  5, 0.00),
(NULL, 'Paper Fastener',           'PAPER FASTENER',                                  'Office Supplies', 'BOX',   46,  5, 0.00),
(NULL, 'Push Pins',                'PUSH PINS',                                       'Office Supplies', 'BOX',    8,  2, 0.00),
(NULL, 'Staple Wire',              'STAPLE WIRE, MAX No. 35-5M',                      'Office Supplies', 'BOXES', 69, 10, 0.00),
(NULL, 'Ruler Plastic 12"',        'RULER, PLASTIC, 12"',                             'Office Supplies', 'BOX',    5,  1, 0.00),
-- ── CUTTERS ──────────────────────────────────────────────────
(NULL, 'Cutter, Heavy Duty',       'CUTTER, HEAVY DUTY',                              'Office Supplies', 'PC',    11,  3, 0.00),
(NULL, 'Cutter Blade',             'CUTTER BLADE',                                    'Office Supplies', 'BOX',    9,  2, 0.00),
(NULL, 'Cutting Mat Board',        'CUTTING MAT BOARD',                               'Office Supplies', 'PC',     1,  1, 0.00),
-- ── STAMP / INK ──────────────────────────────────────────────
(NULL, 'Ink Stamp Black',          'INK STAMP, BLACK',                                'Office Supplies', 'PC',     5,  2, 0.00),
(NULL, 'Ink Stamp Blue',           'INK STAMP, BLUE',                                 'Office Supplies', 'PC',     9,  2, 0.00),
(NULL, 'Stamp Pad Medium Blue',    'STAMP PAD MEDIUM, BLUE',                          'Office Supplies', 'PC',     5,  2, 0.00),
(NULL, 'Stamp Pad Medium Black',   'STAMP PAD MEDIUM, BLACK',                         'Office Supplies', 'PC',     3,  1, 0.00),
-- ── STICKY NOTES ─────────────────────────────────────────────
(NULL, 'Notepad Sticky 3"x3"',     'NOTEPAD, STICKY, 3"X 3"',                         'Office Supplies', 'PC',    50,  5, 0.00),
(NULL, 'Notepad Sticky 2"x3"',     'NOTEPAD, STICKY, 2"X 3"',                         'Office Supplies', 'PC',    47,  5, 0.00),
(NULL, 'Sign Here Sticky Note',    'SIGN HERE STICKY NOTE',                           'Office Supplies', 'PACKS',125, 10, 0.00),
-- ── ERASER ───────────────────────────────────────────────────
(NULL, 'Eraser, Rubber Big',       'ERASER RUBBER BIG',                               'Office Supplies', 'PC',    21,  5, 0.00),
-- ── PINCHER REMOVER ──────────────────────────────────────────
(NULL, 'Pincher Remover',          'PINCHER REMOVER',                                 'Office Supplies', 'PC',     6,  2, 0.00);

-- ============================================================
-- Summary: 99 items inserted | Category: Office Supplies
-- Source P.R.: 2025-10-099 | P.O.: 2025-09-099
-- Delivery Date: October 29, 2025
-- All balance quantities reflect stock AFTER all issuances.
-- ============================================================
