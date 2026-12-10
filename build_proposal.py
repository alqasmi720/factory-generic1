from docx import Document
from docx.shared import Inches, Pt, RGBColor
from docx.enum.text import WD_ALIGN_PARAGRAPH
from docx.enum.table import WD_TABLE_ALIGNMENT, WD_CELL_VERTICAL_ALIGNMENT
from docx.oxml import OxmlElement
from docx.oxml.ns import qn
from docx.enum.section import WD_SECTION

OUT = 'Project_Scope_Feature_Inventory_Pricing_Proposal.docx'
NAVY = '17365D'
BLUE = '2E74B5'
PALE = 'EAF0F6'
LIGHT = 'F4F6F9'
GRAY = '5B6573'
INK = '202833'
GREEN = '23734D'
AMBER = '8A5A00'
WHITE = 'FFFFFF'

doc = Document()
sec = doc.sections[0]
sec.page_width, sec.page_height = Inches(8.5), Inches(11)
sec.top_margin = sec.bottom_margin = sec.left_margin = sec.right_margin = Inches(1)
sec.header_distance = sec.footer_distance = Inches(.492)

styles = doc.styles
normal = styles['Normal']
normal.font.name = 'Calibri'; normal.font.size = Pt(10.5); normal.font.color.rgb = RGBColor.from_string(INK)
normal._element.rPr.rFonts.set(qn('w:ascii'), 'Calibri'); normal._element.rPr.rFonts.set(qn('w:hAnsi'), 'Calibri')
normal.paragraph_format.space_before = Pt(0); normal.paragraph_format.space_after = Pt(6); normal.paragraph_format.line_spacing = 1.10
for name, size, color, before, after in [
    ('Heading 1',16,BLUE,16,8), ('Heading 2',13,BLUE,12,6), ('Heading 3',12,NAVY,8,4)]:
    s=styles[name]; s.font.name='Calibri'; s.font.size=Pt(size); s.font.bold=True; s.font.color.rgb=RGBColor.from_string(color)
    s._element.rPr.rFonts.set(qn('w:ascii'),'Calibri'); s._element.rPr.rFonts.set(qn('w:hAnsi'),'Calibri')
    s.paragraph_format.space_before=Pt(before); s.paragraph_format.space_after=Pt(after); s.paragraph_format.keep_with_next=True

def shade(cell, fill):
    tcPr=cell._tc.get_or_add_tcPr(); shd=tcPr.find(qn('w:shd'))
    if shd is None: shd=OxmlElement('w:shd'); tcPr.append(shd)
    shd.set(qn('w:fill'),fill)

def margins(cell, top=80, start=120, bottom=80, end=120):
    tc=cell._tc; tcPr=tc.get_or_add_tcPr(); m=tcPr.first_child_found_in('w:tcMar')
    if m is None: m=OxmlElement('w:tcMar'); tcPr.append(m)
    for tag,val in [('top',top),('start',start),('bottom',bottom),('end',end)]:
        x=m.find(qn('w:'+tag))
        if x is None: x=OxmlElement('w:'+tag); m.append(x)
        x.set(qn('w:w'),str(val)); x.set(qn('w:type'),'dxa')

def set_table_geometry(table, widths):
    table.autofit=False; table.alignment=WD_TABLE_ALIGNMENT.LEFT
    tblPr=table._tbl.tblPr
    tblW=tblPr.find(qn('w:tblW')); tblW.set(qn('w:w'),str(sum(widths))); tblW.set(qn('w:type'),'dxa')
    ind=tblPr.find(qn('w:tblInd'))
    if ind is None: ind=OxmlElement('w:tblInd'); tblPr.append(ind)
    ind.set(qn('w:w'),'120'); ind.set(qn('w:type'),'dxa')
    layout=tblPr.find(qn('w:tblLayout'))
    if layout is None: layout=OxmlElement('w:tblLayout'); tblPr.append(layout)
    layout.set(qn('w:type'),'fixed')
    grid=table._tbl.tblGrid
    for child in list(grid): grid.remove(child)
    for w in widths:
        col=OxmlElement('w:gridCol'); col.set(qn('w:w'),str(w)); grid.append(col)
    for row in table.rows:
        for i,cell in enumerate(row.cells):
            w=widths[i]; cell.width=Inches(w/1440); cell.vertical_alignment=WD_CELL_VERTICAL_ALIGNMENT.CENTER
            tcW=cell._tc.get_or_add_tcPr().find(qn('w:tcW')); tcW.set(qn('w:w'),str(w)); tcW.set(qn('w:type'),'dxa')
            margins(cell)
    borders=OxmlElement('w:tblBorders')
    for edge in ('top','left','bottom','right','insideH','insideV'):
        e=OxmlElement('w:'+edge); e.set(qn('w:val'),'single'); e.set(qn('w:sz'),'4'); e.set(qn('w:space'),'0'); e.set(qn('w:color'),'D7DEE7'); borders.append(e)
    tblPr.append(borders)

def table(headers, rows, widths, font_size=9):
    t=doc.add_table(rows=1, cols=len(headers))
    for i,h in enumerate(headers):
        c=t.rows[0].cells[i]; c.text=h; shade(c,NAVY)
        for r in c.paragraphs[0].runs: r.bold=True; r.font.color.rgb=RGBColor(255,255,255); r.font.size=Pt(font_size)
    repeat=OxmlElement('w:tblHeader'); repeat.set(qn('w:val'),'true'); t.rows[0]._tr.get_or_add_trPr().append(repeat)
    for row in rows:
        cells=t.add_row().cells
        for i,val in enumerate(row):
            cells[i].text=str(val)
            for p in cells[i].paragraphs:
                p.paragraph_format.space_after=Pt(1); p.paragraph_format.line_spacing=1.0
                for r in p.runs: r.font.size=Pt(font_size)
    set_table_geometry(t,widths)
    doc.add_paragraph().paragraph_format.space_after=Pt(0)
    return t

def para(text='', bold_prefix=None, style=None, color=None, size=None, align=None):
    p=doc.add_paragraph(style=style)
    if align is not None: p.alignment=align
    if bold_prefix and text.startswith(bold_prefix):
        a=p.add_run(bold_prefix); a.bold=True; p.add_run(text[len(bold_prefix):])
    else: p.add_run(text)
    if color or size:
        for r in p.runs:
            if color: r.font.color.rgb=RGBColor.from_string(color)
            if size: r.font.size=Pt(size)
    return p

def bullet(text):
    p=doc.add_paragraph(style='List Bullet')
    p.paragraph_format.left_indent=Inches(.375); p.paragraph_format.first_line_indent=Inches(-.194)
    p.paragraph_format.space_after=Pt(4); p.paragraph_format.line_spacing=1.10
    p.add_run(text); return p

def heading(text, level=1): doc.add_heading(text, level=level)

# List paragraph style and its numbering indentation.
lb=styles['List Bullet']; lb.font.name='Calibri'; lb.font.size=Pt(10.5)
lb.paragraph_format.space_after=Pt(4); lb.paragraph_format.line_spacing=1.10

# Running furniture.
hp=sec.header.paragraphs[0]; hp.alignment=WD_ALIGN_PARAGRAPH.LEFT
rr=hp.add_run('FOLDLINE FACTORY MANAGEMENT  |  PROJECT PROPOSAL'); rr.font.name='Calibri'; rr.font.size=Pt(8); rr.font.color.rgb=RGBColor.from_string(GRAY)
fp=sec.footer.paragraphs[0]; fp.alignment=WD_ALIGN_PARAGRAPH.RIGHT
fr=fp.add_run('Commercial discussion draft  •  20 November 2026  |  Page '); fr.font.size=Pt(8); fr.font.color.rgb=RGBColor.from_string(GRAY)
fld=OxmlElement('w:fldSimple'); fld.set(qn('w:instr'),'PAGE'); fp._p.append(fld)

# First-page proposal centerpiece.
p=doc.add_paragraph(); p.alignment=WD_ALIGN_PARAGRAPH.CENTER; p.paragraph_format.space_before=Pt(24); p.paragraph_format.space_after=Pt(7)
r=p.add_run('FOLDLINE FACTORY MANAGEMENT'); r.bold=True; r.font.size=Pt(11); r.font.color.rgb=RGBColor.from_string(GRAY)
p=doc.add_paragraph(); p.alignment=WD_ALIGN_PARAGRAPH.CENTER; p.paragraph_format.space_after=Pt(5); p.paragraph_format.keep_with_next=True
r=p.add_run('Project Scope, Feature Inventory\n& Pricing Proposal'); r.bold=True; r.font.size=Pt(25); r.font.color.rgb=RGBColor.from_string(NAVY)
p=doc.add_paragraph(); p.alignment=WD_ALIGN_PARAGRAPH.CENTER; p.paragraph_format.space_after=Pt(19)
r=p.add_run('Current system assessment and proposed completion plan'); r.font.size=Pt(12); r.font.color.rgb=RGBColor.from_string(GRAY)
table(['Proposal detail','Value'],[
    ('Prepared for','Factory management / project sponsor'),
    ('Prepared by','Foldline Factory Management project team'),
    ('Date','20 November 2026'),
    ('Status','Discussion draft; commercial amounts require agreement'),
], [2450,6910], 9)

heading('Executive summary')
para('This proposal records the current scope of the Foldline Factory Management application and provides a structured commercial schedule for review. The inspected code already implements core customer, order, production status, supplier purchase, payment, allocation, reporting, document, import, role, and audit workflows. The proposal separates these existing capabilities from additional work that would be needed for a more complete operational and financial system.')
para('Pricing is shown in PKR as editable fields. No fixed fee is asserted because the repository contains no approved rates, delivery estimate, vendor rate card, or customer agreement. Confirm the work package, amounts, tax treatment, and payment milestones before treating the schedule as a quotation.',bold_prefix='Pricing is shown in PKR as editable fields. ')

heading('1. Project scope')
heading('Purpose',2)
para('Provide a web-based factory desk for maintaining party records, capturing customer orders and supplier purchases, tracking order progress, recording and allocating receipts/payments, and producing operational summaries and printable documents.')
heading('Included current product scope',2)
for x in [
    'Staff sign-in, role-based access, owner-managed staff accounts, business settings, and audit history.',
    'Customer and supplier records, profiles, contact details, searchable lists, archive/reactivation, and opening balances by import.',
    'Customer orders with product-line descriptions, dimensions and paper-grade fields, quantities, manually approved prices, totals, expected dates, and notes.',
    'Production queue and order status/delivery updates, including dispatch details and status history.',
    'Supplier purchases recorded as a description and one total, with optional initial payment.',
    'Customer receipts and supplier payments, optional or later split allocation, balance validation, and reasoned voids.',
    'Dashboard metrics, operational reports, date-filtered transactions, party statements, invoices, and payment receipts in HTML/PDF.',
    'Owner-only CSV preview and commit for contacts and non-negative opening balances, including duplicate marking and row validation.',
    'PKR-oriented two-decimal storage/calculation and yearly document reference sequences.'
]: bullet(x)
heading('Out of scope in the inspected application',2)
for x in [
    'Inventory and stock control, material usage, warehouse movements, and purchase itemization.',
    'Expense screens/workflows (a database table exists, but no user-facing route or screen was found).',
    'Verified product pricing formulas, unit conversion rules, paper rates, wastage, discounts, or tax calculations.',
    'Double-entry accounting, profit and loss, cash-flow reporting, bank reconciliation, or accounting period close.',
    'Payment refunds, compensating cash entries, cheque clearance, and a finalized advance treatment policy for cancelled orders.',
    'Password reset, multi-factor authentication, and configurable fine-grained permission administration.'
]: bullet(x)

heading('2. Feature inventory and implementation status')
para('Status reflects source inspection. “Implemented” means a route, controller behavior, and/or screen is present; it does not certify business acceptance, production readiness, or correctness against undocumented factory policies.')
table(['Area','Current capability','Status / notes'],[
    ('Dashboard','Party counts; open/ready order counts; receivable/payable; daily receipts and payments; recent activity.','Implemented; balances are operational summaries.'),
    ('Customers & suppliers','Create/edit contacts, search lists, profiles, history, archive/reactivate.','Implemented; opening balance entered through owner import.'),
    ('Orders','Create/edit pending orders; item descriptions; manual unit prices; calculated totals; search and filters.','Implemented; edit is restricted once production begins.'),
    ('Production','Queue for pending/in-production/ready orders; progress and delivery details.','Implemented; no inventory or machine scheduling.'),
    ('Customer payments','Record receipt, attach or split-allocate to orders, leave advances unallocated, void with reason.','Implemented; no refund workflow.'),
    ('Purchases & supplier payments','Single-total purchase record; supplier payment; optional/later allocation.','Implemented; no purchase lines or inventory posting.'),
    ('Reports & documents','Order status summary, balances/activity, date-bounded statements, invoices, receipts.','Implemented; print-friendly HTML and A4 PDF routes.'),
    ('Imports','Owner CSV preview and commit for contacts/opening balances; row validation and duplicate skip.','Implemented; no historical transaction reconstruction.'),
    ('Users, settings, audit','Roles, account provisioning, factory settings, audit log.','Implemented; owner/manager/accounts/operational roles.'),
    ('Expenses','Expense-related database schema only.','Not available as a user workflow.'),
], [1650,4640,3070], 8.5)

heading('3. Proposed delivery work packages')
para('The work packages below are a planning structure, not a commitment to rewrite features already in the code. The recommended first step is a short validation and acceptance pass against the factory’s actual policies; follow-on work can then be authorized with fixed scope.')
table(['Package','Proposed work','Commercial entry'],[
    ('A. Validation & acceptance','Confirm roles, order lifecycle, cancellation/advance handling, statement expectations, document wording, import mapping, and acceptance scenarios.','PKR __________'),
    ('B. Stabilization & release readiness','Resolve agreed defects; review access, configuration, backups/restore, logging, deployment settings, and supported database setup.','PKR __________'),
    ('C. Operational workflow completion','Implement only approved changes to production/delivery, customer/supplier records, payments, allocations, and reports. Scope to be baselined after Package A.','PKR __________'),
    ('D. Financial policy additions','Separately scope expense workflow, refunds/reversals, cheque clearance, accounting exports, or other policy-dependent features.','PKR __________'),
    ('E. Deployment & handover','Deploy to agreed hosting, configure environment, train named users, provide handover notes, and confirm backup/restore procedure.','PKR __________'),
    ('F. Support (optional)','Post-release support window or monthly maintenance plan; specify hours, response targets, and exclusions.','PKR __________'),
], [1820,5540,2000], 8.5)

heading('4. Pricing schedule (PKR)')
para('Enter the negotiated amount for each selected line. Leave excluded items marked “Not selected.” Amounts are placeholders until completed and approved by both parties.')
table(['Line item','Basis','Fee (PKR)'],[
    ('A. Validation & acceptance','Fixed fee','__________'),
    ('B. Stabilization & release readiness','Fixed fee / capped effort','__________'),
    ('C. Operational workflow completion','Fixed scope after discovery','__________'),
    ('D. Financial policy additions','Separate estimate per approved change','__________'),
    ('E. Deployment & handover','Fixed fee','__________'),
    ('F. Support','Monthly / fixed support period','__________'),
    ('Subtotal','Selected one-time work','__________'),
    ('Applicable taxes / withholding','As legally applicable; confirm basis','__________'),
    ('Total due','Subtotal plus applicable taxes','__________'),
], [4300,3100,1960], 9)
heading('Suggested payment milestones',2)
table(['Milestone','Share of approved one-time fees','Amount (PKR)'],[
    ('Project start and scope sign-off','____ %','__________'),
    ('Accepted staging delivery','____ %','__________'),
    ('Production handover and agreed closeout','____ %','__________'),
], [4200,2900,2260], 9)
para('Payment terms: ________________________________    Quote validity: ________________________________')
para('Target schedule: to be confirmed after scope validation, access to the deployment environment, and approval of factory policies.')

heading('5. Assumptions and dependencies')
for x in [
    'The current repository is the baseline for assessment. Any production database, custom branch, or undocumented integration must be disclosed and reviewed before a fixed quote.',
    'The factory will nominate a decision-maker and provide timely answers on roles, status definitions, cancellation policy, advance handling, statement conventions, and pricing rules.',
    'Manual prices remain authoritative unless a pricing formula is documented and approved. Product fields do not imply an implemented costing engine.',
    'Hosting, domain, email/SMS gateways, backups, third-party services, payment-provider fees, and external licenses are excluded unless expressly added to the pricing schedule.',
    'The client is responsible for confirming tax/legal treatment, financial opening balances, data accuracy, and authorized user access.',
    'Deployment and acceptance require a designated environment, credentials, database configuration, HTTPS, and a tested backup/restore plan.',
    'A defect is an implementation that fails an agreed acceptance criterion. New policy, workflow, report, integration, or data migration requests are changes to scope.'
]: bullet(x)

heading('6. Acceptance and change control')
para('Before paid completion work begins, the parties should agree acceptance examples for each selected package. At minimum, acceptance should cover permitted role actions, order and payment lifecycle, split allocation limits, void visibility, opening-balance import outcomes, statement date ranges, and required document fields.')
para('Requests outside the signed scope should be written up with the requested behavior, impact, fee, and schedule effect. Work begins after written approval. Client review period: ____ business days after delivery. Warranty/support period, if any: ________________________________.')

heading('7. Commercial summary and approval')
para('This document is a project scope and pricing proposal template based on inspection of the current software repository. It is not a binding fixed-price offer until the selected packages, fees, schedule, taxes, payment terms, and acceptance criteria are completed and approved.')
table(['For the client','For the delivery team'],[
    ('Name: ______________________________','Name: ______________________________'),
    ('Title: _______________________________','Title: _______________________________'),
    ('Signature: __________________________','Signature: __________________________'),
    ('Date: _______________________________','Date: _______________________________'),
], [4680,4680], 9)

heading('Appendix: repository areas reviewed')
para('Review basis: application routes; Factory, Import, Auth, and Document controllers; role middleware; factory and printable-document Blade views; database migrations; ledger, pricing, numbering, and audit services; README; and existing workflow feature tests. This proposal summarizes observed source behavior and is not a security audit, financial audit, or factory policy validation.')

doc.core_properties.title='Project Scope, Feature Inventory & Pricing Proposal'
doc.core_properties.subject='Foldline Factory Management current scope and commercial proposal'
doc.core_properties.author='Foldline Factory Management project team'
doc.save(OUT)
print(OUT)
