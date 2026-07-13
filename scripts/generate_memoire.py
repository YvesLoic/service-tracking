"""
Generateur du document Word du memoire professionnel M1
Format IAE : Arial 12, interligne 1.5, structure complete
"""

from docx import Document
from docx.shared import Pt, Cm, Inches, RGBColor
from docx.enum.text import WD_ALIGN_PARAGRAPH
from docx.enum.section import WD_ORIENT
from docx.oxml.ns import qn
from docx.oxml import OxmlElement
import os

doc = Document()

# ============================================================
# STYLES GLOBAUX
# ============================================================
style = doc.styles['Normal']
font = style.font
font.name = 'Arial'
font.size = Pt(12)
style.paragraph_format.line_spacing = 1.5
style.paragraph_format.space_after = Pt(6)

# Style Heading 1 (majuscule + centre)
h1 = doc.styles['Heading 1']
h1.font.name = 'Arial'
h1.font.size = Pt(16)
h1.font.bold = True
h1.font.color.rgb = RGBColor(0, 51, 102)
h1.font.all_caps = True
h1.paragraph_format.alignment = WD_ALIGN_PARAGRAPH.CENTER
h1.paragraph_format.space_before = Pt(24)
h1.paragraph_format.space_after = Pt(12)

# Style Heading 2
h2 = doc.styles['Heading 2']
h2.font.name = 'Arial'
h2.font.size = Pt(14)
h2.font.bold = True
h2.font.color.rgb = RGBColor(0, 51, 102)
h2.paragraph_format.space_before = Pt(18)
h2.paragraph_format.space_after = Pt(8)

# Style Heading 3
h3 = doc.styles['Heading 3']
h3.font.name = 'Arial'
h3.font.size = Pt(12)
h3.font.bold = True
h3.font.color.rgb = RGBColor(0, 51, 102)
h3.paragraph_format.space_before = Pt(12)
h3.paragraph_format.space_after = Pt(6)

# Marges
for section in doc.sections:
    section.top_margin = Cm(2.5)
    section.bottom_margin = Cm(2.5)
    section.left_margin = Cm(2.5)
    section.right_margin = Cm(2.5)

# ============================================================
# FONCTIONS EN-TETE / PIED DE PAGE
# ============================================================
from docx.enum.section import WD_SECTION_START

def setup_header(sect):
    """Ajoute un en-tete avec le theme du memoire centre, plus present."""
    header = sect.header
    header.is_linked_to_previous = False
    # Vider les paragraphes existants
    for p in header.paragraphs:
        p_element = p._element
        p_element.getparent().remove(p_element)

    h_p = header.add_paragraph()
    h_p.alignment = WD_ALIGN_PARAGRAPH.LEFT
    h_p.paragraph_format.space_before = Pt(0)
    h_p.paragraph_format.space_after = Pt(4)
    run = h_p.add_run("Digitalisation du suivi de service apres-vente — MDA SERVICES")
    run.font.name = 'Arial'
    run.font.size = Pt(9)
    run.font.bold = True
    run.font.color.rgb = RGBColor(0, 51, 102)

    # Bordure basse
    pPr = h_p._element.get_or_add_pPr()
    pBdr = OxmlElement('w:pBdr')
    bb = OxmlElement('w:bottom')
    bb.set(qn('w:val'), 'single')
    bb.set(qn('w:sz'), '6')
    bb.set(qn('w:space'), '1')
    bb.set(qn('w:color'), '003366')
    pBdr.append(bb)
    pPr.append(pBdr)


def _add_page_field(paragraph, fmt='arabic'):
    """Ajoute un champ PAGE dans un paragraphe existant."""
    run_p = paragraph.add_run()
    run_p.font.name = 'Arial'
    run_p.font.size = Pt(9)
    run_p.font.color.rgb = RGBColor(0, 51, 102)

    fldChar_b = OxmlElement('w:fldChar')
    fldChar_b.set(qn('w:fldCharType'), 'begin')
    run_p._element.append(fldChar_b)

    run_i = paragraph.add_run()
    instrText = OxmlElement('w:instrText')
    instrText.set(qn('xml:space'), 'preserve')
    if fmt == 'roman':
        instrText.text = ' PAGE \\* roman '
    else:
        instrText.text = ' PAGE '
    run_i._element.append(instrText)

    run_e = paragraph.add_run()
    fldChar_e = OxmlElement('w:fldChar')
    fldChar_e.set(qn('w:fldCharType'), 'end')
    run_e._element.append(fldChar_e)


def setup_footer_visual(sect, fmt='arabic'):
    """Ajoute un pied de page : nom a gauche, numero a droite, via tableau invisible."""
    footer = sect.footer
    footer.is_linked_to_previous = False
    for p in footer.paragraphs:
        p_element = p._element
        p_element.getparent().remove(p_element)

    # Tableau invisible 1 ligne x 2 colonnes
    f_table = footer.add_table(rows=1, cols=2, width=Cm(16))
    f_table.autofit = True

    # Supprimer bordures sauf la bordure haute
    tbl = f_table._tbl
    tblPr = tbl.tblPr if tbl.tblPr is not None else OxmlElement('w:tblPr')
    tblBorders = OxmlElement('w:tblBorders')
    for border_name in ['bottom', 'left', 'right', 'insideH', 'insideV']:
        b = OxmlElement(f'w:{border_name}')
        b.set(qn('w:val'), 'none')
        b.set(qn('w:sz'), '0')
        b.set(qn('w:space'), '0')
        b.set(qn('w:color'), 'auto')
        tblBorders.append(b)
    tb = OxmlElement('w:top')
    tb.set(qn('w:val'), 'single')
    tb.set(qn('w:sz'), '6')
    tb.set(qn('w:space'), '1')
    tb.set(qn('w:color'), '003366')
    tblBorders.append(tb)
    tblPr.append(tblBorders)

    # Cellule gauche : nom
    cell_l = f_table.cell(0, 0)
    cell_l.paragraphs[0].clear()
    p_l = cell_l.paragraphs[0]
    p_l.alignment = WD_ALIGN_PARAGRAPH.LEFT
    p_l.paragraph_format.space_before = Pt(2)
    p_l.paragraph_format.space_after = Pt(0)
    run_l = p_l.add_run("Redige et presente par : Annie-Christele NDONG")
    run_l.font.name = 'Arial'
    run_l.font.size = Pt(9)
    run_l.font.italic = True
    run_l.font.color.rgb = RGBColor(0, 51, 102)

    # Cellule droite : numero de page
    cell_r = f_table.cell(0, 1)
    cell_r.paragraphs[0].clear()
    p_r = cell_r.paragraphs[0]
    p_r.alignment = WD_ALIGN_PARAGRAPH.RIGHT
    p_r.paragraph_format.space_before = Pt(2)
    p_r.paragraph_format.space_after = Pt(0)
    _add_page_field(p_r, fmt)


def setup_page_numbering(sect, fmt='arabic', start=None):
    """Configure la numerotation de la section (format + start optionnel)."""
    sectPr = sect._sectPr
    pgNumType = OxmlElement('w:pgNumType')
    if fmt == 'roman':
        pgNumType.set(qn('w:fmt'), 'lowerRoman')
    else:
        pgNumType.set(qn('w:fmt'), 'decimal')
    if start is not None:
        pgNumType.set(qn('w:start'), str(start))
    sectPr.append(pgNumType)


def setup_footer(sect, fmt='arabic', start=None):
    """Ajoute pied de page avec numero + configure la numerotation."""
    setup_footer_visual(sect, fmt)
    setup_page_numbering(sect, fmt, start)


def add_section_break():
    """Ajoute un saut de section (page suivante) et retourne la nouvelle section."""
    new_section = doc.add_section(WD_SECTION_START.NEW_PAGE)
    new_section.top_margin = Cm(2.5)
    new_section.bottom_margin = Cm(2.5)
    new_section.left_margin = Cm(2.5)
    new_section.right_margin = Cm(2.5)
    return new_section


# Section 0 (couverture) : pas d'en-tete ni de pied de page
section0 = doc.sections[0]
section0.different_first_page_header_footer = False
# Vider l'en-tete et le pied de page de la couverture
section0.header.is_linked_to_previous = False
section0.footer.is_linked_to_previous = False


def add_page_break():
    doc.add_page_break()


def add_centered_text(text, size=12, bold=False, color=None, space_before=0, space_after=0):
    p = doc.add_paragraph()
    p.alignment = WD_ALIGN_PARAGRAPH.CENTER
    p.paragraph_format.space_before = Pt(space_before)
    p.paragraph_format.space_after = Pt(space_after)
    run = p.add_run(text)
    run.font.name = 'Arial'
    run.font.size = Pt(size)
    run.font.bold = bold
    if color:
        run.font.color.rgb = color
    return p


def add_empty_lines(count=1):
    for _ in range(count):
        p = doc.add_paragraph()
        p.paragraph_format.space_before = Pt(0)
        p.paragraph_format.space_after = Pt(0)


def add_normal_text(text, bold=False, italic=False):
    p = doc.add_paragraph()
    run = p.add_run(text)
    run.font.name = 'Arial'
    run.font.size = Pt(12)
    run.font.bold = bold
    run.font.italic = italic
    return p


def add_placeholder(text):
    """Ajoute un texte placeholder en gris italique"""
    p = doc.add_paragraph()
    run = p.add_run(text)
    run.font.name = 'Arial'
    run.font.size = Pt(12)
    run.font.italic = True
    run.font.color.rgb = RGBColor(150, 150, 150)
    return p


def add_bibliography_entry(text):
    p = doc.add_paragraph()
    p.paragraph_format.left_indent = Cm(1)
    p.paragraph_format.first_line_indent = Cm(-1)
    run = p.add_run(text)
    run.font.name = 'Arial'
    run.font.size = Pt(12)
    return p


# ============================================================
# PAGE DE COUVERTURE (doit tenir sur 1 seule page)
# Reproduit fidelement le modele IAE
# ============================================================
COVER_IMAGES = os.path.join(os.path.dirname(os.path.abspath(__file__)), 'cover_images')

# Ligne logos : SGS (gauche) + UM (centre) sur un meme paragraphe via tableau invisible
logo_table = doc.add_table(rows=1, cols=3)
logo_table.autofit = True
# Pas de bordures
for row in logo_table.rows:
    for cell in row.cells:
        for p in cell.paragraphs:
            p.paragraph_format.space_before = Pt(0)
            p.paragraph_format.space_after = Pt(0)

# SGS a gauche
cell_left = logo_table.cell(0, 0)
cell_left.paragraphs[0].alignment = WD_ALIGN_PARAGRAPH.LEFT
run = cell_left.paragraphs[0].add_run()
run.add_picture(os.path.join(COVER_IMAGES, 'image2.png'), width=Cm(2.2))

# UM au centre
cell_center = logo_table.cell(0, 1)
cell_center.paragraphs[0].alignment = WD_ALIGN_PARAGRAPH.CENTER
run = cell_center.paragraphs[0].add_run()
run.add_picture(os.path.join(COVER_IMAGES, 'image1.png'), width=Cm(1.8))

# Cell droite vide (pour equilibrer)
cell_right = logo_table.cell(0, 2)
cell_right.text = ""

# Supprimer les bordures du tableau
tbl = logo_table._tbl
tbl_pr = tbl.tblPr if tbl.tblPr is not None else OxmlElement('w:tblPr')
borders = OxmlElement('w:tblBorders')
for border_name in ['top', 'left', 'bottom', 'right', 'insideH', 'insideV']:
    border = OxmlElement(f'w:{border_name}')
    border.set(qn('w:val'), 'none')
    border.set(qn('w:sz'), '0')
    border.set(qn('w:space'), '0')
    border.set(qn('w:color'), 'auto')
    borders.append(border)
tbl_pr.append(borders)

# Universite Montpellier + IAE
add_centered_text("Universite Montpellier", size=11, bold=True, color=RGBColor(0, 51, 102), space_before=6, space_after=2)
add_centered_text("Institut d'Administration des Entreprises", size=10, color=RGBColor(0, 51, 102), space_after=6)

# Logo IAE
p = doc.add_paragraph()
p.alignment = WD_ALIGN_PARAGRAPH.CENTER
p.paragraph_format.space_before = Pt(0)
p.paragraph_format.space_after = Pt(12)
run = p.add_run()
run.add_picture(os.path.join(COVER_IMAGES, 'image3.png'), width=Cm(5))

# Master I + parcours
add_centered_text("Master I", size=14, bold=True, color=RGBColor(0, 51, 102), space_after=2)
add_centered_text("Management des Entreprises", size=12, color=RGBColor(0, 51, 102), space_after=14)

# Titre du rapport
add_centered_text(
    "Comment la digitalisation des processus de suivi\n"
    "de service apres-vente permet-elle d'optimiser la performance\n"
    "operationnelle d'une entreprise de services ?",
    size=13, bold=True, color=RGBColor(0, 51, 102), space_after=14
)

# Presente par
add_centered_text("Rapport de stage presente par", size=10, space_after=2)
add_centered_text("Annie-Christele NDONG", size=12, bold=True, space_after=10)

# Sous la direction de
add_centered_text("Sous la direction de", size=10, space_after=2)
add_centered_text("Jerome POUGET", size=11, bold=True, space_after=10)

# Pour l'obtention du Master
add_centered_text("Pour l'obtention du Master", size=10, space_after=2)
add_centered_text("Management des Entreprises", size=11, bold=True, space_after=14)

# Entreprise + tuteur
p = doc.add_paragraph()
p.alignment = WD_ALIGN_PARAGRAPH.CENTER
p.paragraph_format.space_before = Pt(0)
p.paragraph_format.space_after = Pt(4)
run = p.add_run("Entreprise d'accueil : ")
run.font.name = 'Arial'
run.font.size = Pt(10)
run = p.add_run("MDA SERVICES")
run.font.name = 'Arial'
run.font.size = Pt(10)
run.font.bold = True

p = doc.add_paragraph()
p.alignment = WD_ALIGN_PARAGRAPH.CENTER
p.paragraph_format.space_before = Pt(0)
p.paragraph_format.space_after = Pt(10)
run = p.add_run("Tuteur en entreprise : ")
run.font.name = 'Arial'
run.font.size = Pt(10)
run = p.add_run("Moustapha NFOUDOU NDAM")
run.font.name = 'Arial'
run.font.size = Pt(10)
run.font.bold = True

# Annee universitaire
add_centered_text("Annee universitaire 2025 - 2026", size=11, bold=True, color=RGBColor(0, 51, 102))

# ============================================================
# SECTION 1 : PAGES LIMINAIRES (numerotation romaine i, ii, iii...)
# ============================================================
sect_liminaire = add_section_break()
# Pas d'en-tete pour les pages liminaires
sect_liminaire.header.is_linked_to_previous = False
for p_h in sect_liminaire.header.paragraphs:
    p_h.clear()
# Pied de page : uniquement numero romain a droite (sans nom)
sect_liminaire.footer.is_linked_to_previous = False
for p_f in sect_liminaire.footer.paragraphs:
    p_f_el = p_f._element
    p_f_el.getparent().remove(p_f_el)
f_p = sect_liminaire.footer.add_paragraph()
f_p.alignment = WD_ALIGN_PARAGRAPH.RIGHT
f_p.paragraph_format.space_before = Pt(2)
f_p.paragraph_format.space_after = Pt(0)
# Bordure haute
fPr = f_p._element.get_or_add_pPr()
fBdr = OxmlElement('w:pBdr')
tb = OxmlElement('w:top')
tb.set(qn('w:val'), 'single')
tb.set(qn('w:sz'), '4')
tb.set(qn('w:space'), '1')
tb.set(qn('w:color'), 'C0C0C0')
fBdr.append(tb)
fPr.append(fBdr)
_add_page_field(f_p, fmt='roman')
setup_page_numbering(sect_liminaire, fmt='roman', start=1)

# ============================================================
# SOMMAIRE (titres de niveau 1 uniquement, sur une page) — AVANT les remerciements
# ============================================================
doc.add_heading('Sommaire', level=1)
add_empty_lines(1)

sommaire_entries = [
    ("Sommaire", "i"),
    ("Remerciements", "ii"),
    ("Liste des abreviations", "iii"),
    ("Resume", "iv"),
    ("Abstract", "v"),
    ("Introduction", "1"),
    ("Chapitre 1 : Revue de litterature", "4"),
    ("Chapitre 2 : Methodologie", "5"),
    ("Chapitre 3 : Conception et architecture", "8"),
    ("Chapitre 4 : Fonctionnalites developpees", "9"),
    ("Chapitre 5 : Difficultes rencontrees et solutions", "11"),
    ("Conclusion", "13"),
    ("Bibliographie", "vi"),
    ("Webographie", "vii"),
    ("Annexes", "viii"),
]

# Tableau invisible pour le sommaire
toc_table = doc.add_table(rows=len(sommaire_entries), cols=2)
toc_table.autofit = True
# Supprimer bordures
tbl = toc_table._tbl
tblPr = tbl.tblPr if tbl.tblPr is not None else OxmlElement('w:tblPr')
tblBorders = OxmlElement('w:tblBorders')
for border_name in ['top', 'left', 'bottom', 'right', 'insideH', 'insideV']:
    b = OxmlElement(f'w:{border_name}')
    b.set(qn('w:val'), 'none')
    b.set(qn('w:sz'), '0')
    b.set(qn('w:space'), '0')
    b.set(qn('w:color'), 'auto')
    tblBorders.append(b)
tblPr.append(tblBorders)

# Largeur colonnes : titre large, page etroite
for row_idx, (title, page) in enumerate(sommaire_entries):
    cell_t = toc_table.cell(row_idx, 0)
    cell_t.paragraphs[0].clear()
    p_t = cell_t.paragraphs[0]
    p_t.paragraph_format.space_before = Pt(4)
    p_t.paragraph_format.space_after = Pt(4)
    run_t = p_t.add_run(title.upper())
    run_t.font.name = 'Arial'
    run_t.font.size = Pt(11)
    run_t.font.bold = True
    run_t.font.color.rgb = RGBColor(0, 51, 102)

    cell_p = toc_table.cell(row_idx, 1)
    cell_p.paragraphs[0].clear()
    p_p = cell_p.paragraphs[0]
    p_p.alignment = WD_ALIGN_PARAGRAPH.RIGHT
    p_p.paragraph_format.space_before = Pt(4)
    p_p.paragraph_format.space_after = Pt(4)
    run_p = p_p.add_run(page)
    run_p.font.name = 'Arial'
    run_p.font.size = Pt(11)
    run_p.font.bold = True
    run_p.font.color.rgb = RGBColor(0, 51, 102)

# ============================================================
# REMERCIEMENTS
# ============================================================
add_page_break()
doc.add_heading('Remerciements', level=1)
add_empty_lines(1)
add_normal_text(
    "Je remercie Monsieur Jerome POUGET, mon tuteur universitaire, pour ses conseils "
    "avises et sa disponibilite tout au long de ce travail."
)
add_normal_text(
    "Je remercie Monsieur Moustapha NFOUDOU NDAM, mon maitre de stage au sein de "
    "MDA SERVICES, pour la confiance qu'il m'a accordee et son expertise metier qui "
    "ont ete determinants dans la reussite de cette mission."
)
add_normal_text(
    "Mes remerciements s'adressent egalement a l'ensemble de l'equipe de MDA SERVICES "
    "pour leur accueil et leur collaboration, ainsi qu'au corps enseignant de l'IAE de "
    "Montpellier pour la qualite des enseignements dispenses."
)

# ============================================================
# LISTE DES ABREVIATIONS
# ============================================================
add_page_break()
doc.add_heading('Liste des abreviations', level=1)
add_empty_lines(1)

abreviations = [
    ("API", "Application Programming Interface"),
    ("BC", "Bon de Commande"),
    ("BDD", "Base de Donnees"),
    ("CRUD", "Create, Read, Update, Delete"),
    ("CSS", "Cascading Style Sheets"),
    ("ERP", "Enterprise Resource Planning"),
    ("HT", "Hors Taxes"),
    ("IR", "Impot sur le Revenu (retenue a la source)"),
    ("JS", "JavaScript"),
    ("KPI", "Key Performance Indicator"),
    ("MVC", "Model-View-Controller"),
    ("PDF", "Portable Document Format"),
    ("PME", "Petite et Moyenne Entreprise"),
    ("SAV", "Service Apres-Vente"),
    ("SI", "Systeme d'Information"),
    ("SLA", "Service Level Agreement"),
    ("SPA", "Single Page Application"),
    ("SQL", "Structured Query Language"),
    ("TTC", "Toutes Taxes Comprises"),
    ("TVA", "Taxe sur la Valeur Ajoutee"),
    ("UML", "Unified Modeling Language"),
]

table = doc.add_table(rows=1, cols=2)
table.style = 'Light List'
hdr = table.rows[0].cells
hdr[0].text = 'Abreviation'
hdr[1].text = 'Signification'
for cell in hdr:
    for p in cell.paragraphs:
        for run in p.runs:
            run.font.name = 'Arial'
            run.font.size = Pt(11)
            run.font.bold = True

for abr, signification in abreviations:
    row = table.add_row().cells
    row[0].text = abr
    row[1].text = signification
    for cell in row:
        for p in cell.paragraphs:
            for run in p.runs:
                run.font.name = 'Arial'
                run.font.size = Pt(11)

# ============================================================
# RESUME / ABSTRACT
# ============================================================
add_page_break()
doc.add_heading('Resume', level=1)
add_empty_lines(1)
add_normal_text(
    "Ce memoire rend compte d'un stage realise au sein de MDA SERVICES, PME camerounaise "
    "specialisee dans les services informatiques et la vente de materiel. Face a des processus "
    "de gestion entierement manuels (documents papier, absence de tracabilite), la mission "
    "consistait a concevoir une application web integree couvrant le cycle de vente complet "
    "(clients, bons de commande, facturation, paiements), le suivi des garanties et du SAV "
    "avec SLA configurables, ainsi que des tableaux de bord decisionnels. Developpee avec "
    "Laravel, Vue.js et Inertia.js selon une approche agile, cette solution ameliore "
    "significativement la tracabilite des operations, la maitrise des delais d'interventions "
    "et la capacite de pilotage de la direction."
)
p = add_normal_text("")
run = p.add_run(
    "Mots-cles : digitalisation, service apres-vente, performance operationnelle, "
    "systeme d'information, tableau de bord, gestion de la qualite"
)
run.font.name = 'Arial'
run.font.size = Pt(12)
run.font.bold = True

add_page_break()
doc.add_heading('Abstract', level=1)
add_empty_lines(1)
add_normal_text(
    "This dissertation reports on an internship at MDA SERVICES, a Cameroonian SME "
    "specializing in IT services and hardware sales. Faced with entirely manual management "
    "processes (paper documents, lack of traceability), the mission was to design an integrated "
    "web application covering the full sales cycle (clients, purchase orders, invoicing, "
    "payments), warranty and after-sales tracking with configurable SLAs, and decision-making "
    "dashboards. Built with Laravel, Vue.js and Inertia.js using an agile approach, the "
    "solution significantly improves operational traceability, intervention time management, "
    "and the management team's decision-making capabilities."
)
p = add_normal_text("")
run = p.add_run(
    "Keywords: digitalization, after-sales service, operational performance, "
    "information system, dashboard, quality management"
)
run.font.name = 'Arial'
run.font.size = Pt(12)
run.font.bold = True

# ============================================================
# SECTION 2 : CORPS DU MEMOIRE (numerotation arabe 1, 2, 3...)
# ============================================================
sect_corps = add_section_break()
setup_header(sect_corps)
setup_footer(sect_corps, fmt='arabic', start=1)

doc.add_heading('Introduction', level=1)
add_empty_lines(1)

# Contexte professionnel
doc.add_heading('Contexte professionnel', level=2)
add_normal_text(
    "MDA SERVICES est une PME camerounaise implantee dans la ville de Yaounde, "
    "specialisee dans la vente de materiel informatique (Dell, HP), les prestations de "
    "services informatiques, la gestion des garanties et du SAV, ainsi que le commerce "
    "general. Acteur de proximite aupres d'une clientele variee (particuliers, "
    "professionnels, petites structures), l'entreprise evolue sur un marche local en "
    "pleine croissance numerique ou la fiabilite du materiel et la qualite du SAV sont "
    "des criteres determinants. Cependant, avant mon arrivee, la gestion administrative "
    "reposait entierement sur des documents papier, engendrant des pertes d'information, "
    "un manque de tracabilite et une difficulte croissante a piloter l'activite. C'est "
    "dans ce contexte que la direction a exprime le besoin de mettre en place un systeme "
    "de suivi et de reporting des prestations de services."
)

# Missions confiees
doc.add_heading('Missions confiees', level=2)
add_normal_text(
    "Accueillie en qualite de stagiaire chargee de la mise en place d'un systeme de "
    "suivi et de reporting (du 4 mai au 20 juillet 2026), ma mission "
    "principale consistait a concevoir une application web integree couvrant le cycle "
    "de gestion complet : clients, catalogue produits avec calcul des marges, bons de "
    "commande, facturation (IR a 5,5 %), paiements, garanties, tickets SAV avec SLA, "
    "et tableaux de bord decisionnels. Le stage a ete realise en teletravail sous la "
    "supervision de Monsieur Moustapha NFOUDOU NDAM, avec des echanges hebdomadaires en "
    "visioconference. Les activites ont egalement inclus l'analyse du marche local, le "
    "calcul des marges commerciales et la verification de la conformite des documents "
    "commerciaux (NIU, Registre du Commerce)."
)

# Constat et problematique
doc.add_heading('Constat et problematique', level=2)
add_normal_text(
    "La gestion du cycle de vente et du SAV reposait sur des documents papier et la "
    "memoire des collaborateurs, engendrant une absence de tracabilite, un suivi "
    "approximatif des garanties et des SLA non mesures. La direction ne disposait "
    "d'aucun indicateur fiable (taux de recouvrement, delais d'intervention, "
    "rentabilite par produit). Face a ces constats, une question s'est imposee :"
)
p = add_normal_text("")
run = p.add_run(
    "En quoi la mise en place d'un outil integre de gestion du cycle de vente et "
    "du SAV contribue-t-elle a ameliorer le pilotage de la performance "
    "operationnelle et la satisfaction client ?"
)
run.font.name = 'Arial'
run.font.size = Pt(12)
run.font.bold = True
run.font.italic = True

# Justification
doc.add_heading('Justification de la problematique', level=2)
add_normal_text("Cette problematique se justifie sur trois plans :")

justifications = [
    ("Operationnel", "la tracabilite et le respect des SLA conditionnent la satisfaction et la fidelisation client."),
    ("Financier", "la maitrise des couts SAV et l'amelioration du recouvrement sont des leviers de rentabilite essentiels."),
    ("Strategique", "la direction a besoin d'indicateurs actualises pour piloter l'activite dans un environnement concurrentiel."),
]
for label, text in justifications:
    p = doc.add_paragraph(style='List Bullet')
    run_label = p.add_run(label + " : ")
    run_label.font.name = 'Arial'
    run_label.font.size = Pt(12)
    run_label.font.bold = True
    run_text = p.add_run(text)
    run_text.font.name = 'Arial'
    run_text.font.size = Pt(12)

# Annonce du plan
doc.add_heading('Annonce du plan', level=2)
add_normal_text(
    "Pour repondre a cette problematique, nous articulerons notre reflexion en deux parties :"
)

parties = [
    ("Partie 1 — Cadre theorique et methodologique",
     "revue de litterature sur la digitalisation des processus metier, le management "
     "du SAV et les indicateurs de performance, suivie de la methodologie adoptee "
     "(approche agile, choix technologiques, recueil des besoins)."),
    ("Partie 2 — Realisation et resultats",
     "conception et architecture de l'application, fonctionnalites developpees "
     "couvrant le cycle de vente et le SAV, ainsi que les difficultes rencontrees "
     "et les solutions apportees."),
]
for label, text in parties:
    p = doc.add_paragraph(style='List Bullet')
    run_label = p.add_run(label + " : ")
    run_label.font.name = 'Arial'
    run_label.font.size = Pt(12)
    run_label.font.bold = True
    run_text = p.add_run(text)
    run_text.font.name = 'Arial'
    run_text.font.size = Pt(12)

# ============================================================
# PARTIE 1 (section dediee sans en-tete/pied de page)
# ============================================================
sect_p1 = add_section_break()
sect_p1.header.is_linked_to_previous = False
sect_p1.footer.is_linked_to_previous = False
for p_h in sect_p1.header.paragraphs:
    p_h.clear()
for p_f in sect_p1.footer.paragraphs:
    p_f.clear()

p = doc.add_paragraph()
p.alignment = WD_ALIGN_PARAGRAPH.CENTER
p.paragraph_format.space_before = Pt(250)
p.paragraph_format.space_after = Pt(24)
run = p.add_run('PARTIE 1')
run.font.name = 'Arial'
run.font.size = Pt(22)
run.font.bold = True
run.font.color.rgb = RGBColor(0, 51, 102)

add_centered_text('Cadre theorique et methodologique', size=16, color=RGBColor(0, 51, 102))

# Chapitre 1 (nouvelle section, numerotation forcee a 3)
sect_ch1 = add_section_break()
setup_header(sect_ch1)
setup_footer(sect_ch1, fmt='arabic', start=3)
doc.add_heading('Chapitre 1 : Revue de litterature', level=1)

doc.add_heading('1.1 La digitalisation des processus metier dans les PME', level=2)
add_normal_text(
    "La transformation numerique designe l'integration des technologies digitales "
    "dans l'ensemble des activites d'une entreprise (Laudon et Laudon, 2020). Au "
    "Cameroun, les PME — qui constituent l'essentiel du tissu economique — restent "
    "largement en marge de cette dynamique, gerant leurs operations via des documents "
    "papier ou des tableurs non connectes. Les freins sont connus : cout des solutions, "
    "manque de personnel qualifie, faible culture numerique."
)
add_normal_text(
    "Reix et al. (2016) definissent le systeme d'information comme un ensemble "
    "organise de ressources permettant d'acquerir, traiter et diffuser l'information. "
    "Si les ERP traditionnels (SAP, Oracle) restent inadaptes aux PME par leur cout "
    "et leur complexite, les frameworks web modernes offrent une alternative agile "
    "et sur mesure. Les benefices attendus sont la tracabilite des operations, la "
    "reduction des erreurs manuelles et la production d'indicateurs fiables en temps "
    "reel (Laudon et Laudon, 2020)."
)

doc.add_heading('1.2 Le management du SAV comme levier de performance', level=2)
add_normal_text(
    "Le SAV englobe la gestion des garanties, le traitement des reclamations et les "
    "interventions de maintenance. Parasuraman, Zeithaml et Berry (1988) identifient "
    "via le modele SERVQUAL cinq dimensions de la qualite de service : fiabilite, "
    "reactivite, assurance, empathie et elements tangibles. Dans le SAV informatique, "
    "fiabilite et reactivite sont particulierement critiques."
)
add_normal_text(
    "Les entreprises formalisent ces engagements via des SLA (Service Level Agreements) "
    "definissant les delais maximaux de prise en charge et de resolution. Leur respect "
    "conditionne directement la confiance et la fidelisation client. Un outil de suivi "
    "mesurant les delais, les garanties et les indicateurs de qualite apparait donc "
    "comme un levier essentiel de performance (Parasuraman et al., 1988)."
)

doc.add_heading('1.3 Les indicateurs de pilotage de la performance operationnelle', level=2)
add_normal_text(
    "Kaplan et Norton (1996) proposent le Balanced Scorecard, structure autour de "
    "quatre perspectives : financiere (rentabilite, tresorerie), client (satisfaction, "
    "fidelisation), processus internes (efficacite, qualite) et apprentissage "
    "(competences, innovation). Notre application couvre ces quatre dimensions : "
    "suivi du CA et des marges, respect des SLA, optimisation de la facturation et "
    "du SAV, et tableaux de bord decisionnels."
)
add_normal_text(
    "DeLone et McLean (2003) completent cette grille avec un modele de succes des SI "
    "articule autour de six dimensions : qualite du systeme, qualite de l'information, "
    "qualite du service, utilisation effective, satisfaction utilisateurs et benefices "
    "nets. La combinaison de ces deux cadres theoriques fournit une grille solide "
    "pour evaluer l'apport de notre application."
)

# Chapitre 2
add_page_break()
doc.add_heading('Chapitre 2 : Methodologie', level=1)

doc.add_heading('2.1 Approche adoptee', level=2)
add_normal_text(
    "Le projet suit une approche iterative inspiree des methodes agiles, decoupee "
    "en quatre phases livrant chacune un ensemble fonctionnel coherent :"
)
phases_methodo = [
    ("Phase 1", "Architecture technique, base de donnees, authentification, interface de base."),
    ("Phase 2", "Cycle de vente complet (clients, produits, BC, facturation, paiements, analyse des couts)."),
    ("Phase 3", "Tableaux de bord et reporting (KPIs filtrables, rentabilite, suivi financier et encaissements)."),
    ("Phase 4", "SAV et garanties (tickets, SLA, reporting SAV, rapport de direction)."),
]
for label, text in phases_methodo:
    p = doc.add_paragraph(style='List Bullet')
    run_label = p.add_run(label + " : ")
    run_label.font.name = 'Arial'
    run_label.font.size = Pt(12)
    run_label.font.bold = True
    run_text = p.add_run(text)
    run_text.font.name = 'Arial'
    run_text.font.size = Pt(12)
add_normal_text(
    "Chaque phase comprend analyse des besoins, conception, developpement, tests et "
    "validation par le maitre de stage. Le versionnement Git garantit la tracabilite "
    "des evolutions. Cette approche, adaptee au teletravail, a permis un feedback "
    "continu via les echanges hebdomadaires en visioconference."
)

doc.add_heading('2.2 Outils et technologies choisis', level=2)
add_normal_text(
    "Le choix des technologies repose sur la maturite, la coherence de la pile "
    "technique et la facilite de deploiement :"
)

# Tableau des technologies
tech_table = doc.add_table(rows=9, cols=3)
tech_table.style = 'Table Grid'
tech_table.autofit = True
headers = ['Technologie', 'Role', 'Justification']
for i, h in enumerate(headers):
    cell = tech_table.rows[0].cells[i]
    cell.text = h
    for p in cell.paragraphs:
        p.runs[0].font.bold = True
        p.runs[0].font.name = 'Arial'
        p.runs[0].font.size = Pt(10)
tech_data = [
    ('Laravel 11', 'Framework backend PHP', 'Architecture MVC, Eloquent ORM, ecosysteme riche'),
    ('Vue.js 3', 'Framework frontend', 'Reactivite, composants reutilisables, SPA'),
    ('Inertia.js', 'Pont backend-frontend', 'SPA moderne sans API REST separee'),
    ('Tailwind CSS 3', 'Framework CSS utilitaire', 'Rapidite de prototypage, personnalisation'),
    ('SQLite / MySQL', 'Base de donnees', 'SQLite en dev, MySQL en production'),
    ('DomPDF', 'Generation de PDF', 'Factures et bons de commande exportables'),
    ('ApexCharts', 'Graphiques interactifs', 'Dashboard et reporting visuels'),
    ('Laravel Breeze', 'Authentification', 'Scaffolding auth integre avec Inertia'),
]
for row_idx, (tech, role, justif) in enumerate(tech_data, start=1):
    for col_idx, val in enumerate([tech, role, justif]):
        cell = tech_table.rows[row_idx].cells[col_idx]
        cell.text = val
        for p in cell.paragraphs:
            for r in p.runs:
                r.font.name = 'Arial'
                r.font.size = Pt(10)
add_empty_lines(1)
add_normal_text(
    "L'association Laravel + Vue.js via Inertia.js offre une experience SPA tout en "
    "conservant le routage serveur, evitant la complexite d'une API REST separee."
)

doc.add_heading('2.3 Recueil des besoins et modelisation', level=2)
add_normal_text(
    "Le recueil des besoins s'est fait via des entretiens en visioconference avec la "
    "direction, aboutissant a un cahier des charges fonctionnel. Trois profils "
    "utilisateurs ont ete identifies :"
)
profils = [
    ("Administrateur", "tous les droits (utilisateurs, SLA, acces a tous les modules)."),
    ("Gestionnaire", "cycle de vente (clients, BC, factures, paiements) et reportings."),
    ("Technicien", "tickets SAV et suivi des garanties."),
]
for label, text in profils:
    p = doc.add_paragraph(style='List Bullet')
    run_label = p.add_run(label + " : ")
    run_label.font.name = 'Arial'
    run_label.font.size = Pt(12)
    run_label.font.bold = True
    run_text = p.add_run(text)
    run_text.font.name = 'Arial'
    run_text.font.size = Pt(12)
add_normal_text(
    "La base de donnees comprend douze tables principales (clients, produits, BC, "
    "factures, paiements, garanties, tickets SAV, SLA, commentaires, journaux "
    "d'activite). Le schema complet est presente en annexe A7."
)

# ============================================================
# PARTIE 2 (section dediee sans en-tete/pied de page)
# ============================================================
sect_p2 = add_section_break()
sect_p2.header.is_linked_to_previous = False
sect_p2.footer.is_linked_to_previous = False
for p_h in sect_p2.header.paragraphs:
    p_h.clear()
for p_f in sect_p2.footer.paragraphs:
    p_f.clear()

p = doc.add_paragraph()
p.alignment = WD_ALIGN_PARAGRAPH.CENTER
p.paragraph_format.space_before = Pt(250)
p.paragraph_format.space_after = Pt(24)
run = p.add_run('PARTIE 2')
run.font.name = 'Arial'
run.font.size = Pt(22)
run.font.bold = True
run.font.color.rgb = RGBColor(0, 51, 102)

add_centered_text('Realisation et resultats', size=16, color=RGBColor(0, 51, 102))

# Chapitre 3 (numerotation continue depuis chapitre 2)
sect_ch3 = add_section_break()
setup_header(sect_ch3)
setup_footer(sect_ch3, fmt='arabic', start=7)
doc.add_heading('Chapitre 3 : Conception et architecture', level=1)

doc.add_heading('3.1 Architecture technique', level=2)
add_normal_text(
    "L'application repose sur une architecture MVC (Model-View-Controller) implementee "
    "avec Laravel 11 cote serveur et Vue.js 3 cote client, relies par Inertia.js. "
    "Cette pile technique offre une experience SPA (Single Page Application) — navigation "
    "fluide sans rechargement de page — tout en conservant le routage et les controleurs "
    "cote serveur, evitant la complexite d'une API REST separee (cf. annexe A7)."
)
add_normal_text(
    "La base de donnees relationnelle comprend **12 tables principales** gerees via "
    "l'ORM Eloquent de Laravel, avec des relations clairement definies (belongsTo, "
    "hasMany, morphMany). Les migrations versionnes garantissent la reproductibilite "
    "du schema. Le stylage est assure par Tailwind CSS 3 et les graphiques interactifs "
    "par ApexCharts."
)

doc.add_heading('3.2 Modelisation des processus metier', level=2)
add_normal_text(
    "Le cycle de vente suit un flux lineaire structure :"
)
flux_vente = [
    ("Client", "creation de la fiche, historique, indicateur de solvabilite."),
    ("Bon de commande", "lignes dynamiques, workflow a 5 statuts (brouillon > en attente > "
     "valide > facture > annule), validation par admin/gestionnaire."),
    ("Facture", "generation depuis un BC ou creation libre, numerotation automatique "
     "(FAC-YYYY-NNNN), calcul IR 5,5 % et net a percevoir, export PDF et envoi email."),
    ("Paiement", "enregistrement partiel ou complet, mise a jour automatique du statut facture."),
]
for label, text in flux_vente:
    p = doc.add_paragraph(style='List Bullet')
    run_label = p.add_run(label + " : ")
    run_label.font.name = 'Arial'
    run_label.font.size = Pt(12)
    run_label.font.bold = True
    run_text = p.add_run(text)
    run_text.font.name = 'Arial'
    run_text.font.size = Pt(12)
add_normal_text(
    "Le processus SAV suit un workflow similaire : ouverture du ticket > diagnostic > "
    "intervention > resolution > fermeture, avec suivi des SLA et escalade automatique "
    "en cas de depassement de delai (cf. annexes A13.3 et A13.4)."
)

doc.add_heading('3.3 Gestion des roles et securite', level=2)
add_normal_text(
    "Trois profils utilisateurs structurent les acces a l'application :"
)
roles = [
    ("Administrateur", "acces complet (utilisateurs, SLA, tous les modules et rapports)."),
    ("Gestionnaire", "cycle de vente (clients, BC, factures, paiements), reporting."),
    ("Technicien", "tickets SAV et suivi des garanties uniquement."),
]
for label, text in roles:
    p = doc.add_paragraph(style='List Bullet')
    run_label = p.add_run(label + " : ")
    run_label.font.name = 'Arial'
    run_label.font.size = Pt(12)
    run_label.font.bold = True
    run_text = p.add_run(text)
    run_text.font.name = 'Arial'
    run_text.font.size = Pt(12)
add_normal_text(
    "La securite repose sur deux middlewares dedies : **RoleMiddleware** (controle d'acces "
    "par role) et **EnsureUserIsActive** (blocage des comptes desactives). La validation "
    "des saisies, la protection CSRF et les pages d'erreur personnalisees (403, 404) "
    "completent le dispositif."
)

# Chapitre 4
add_page_break()
doc.add_heading('Chapitre 4 : Fonctionnalites developpees', level=1)

doc.add_heading('4.1 Gestion du cycle de vente', level=2)
add_normal_text(
    "Cinq modules couvrent l'integralite du cycle de vente :"
)
modules_vente = [
    ("Gestion des clients", "CRUD complet avec recherche, filtres par type, "
     "historique des BC/factures/paiements et indicateur de solvabilite automatique "
     "(cf. annexe A2)."),
    ("Catalogue produits", "CRUD avec calcul automatique des marges (prix achat / "
     "prix vente), alertes de stock bas et filtres par categorie (cf. annexe A3)."),
    ("Bons de commande", "formulaire avec lignes dynamiques (ajout/suppression de "
     "produits), workflow de validation a 5 statuts et export PDF (cf. annexe A4)."),
    ("Facturation", "generation depuis un BC ou creation libre, numerotation automatique "
     "(FAC-YYYY-NNNN), calcul de l'IR a 5,5 % et du net a percevoir, export PDF et "
     "envoi par email au client via une file d'attente non bloquante (cf. annexe A5)."),
    ("Paiements", "enregistrement partiel ou complet avec mise a jour automatique du "
     "statut de la facture (partiellement payee / payee) (cf. annexe A6)."),
]
for label, text in modules_vente:
    p = doc.add_paragraph(style='List Bullet')
    run_label = p.add_run(label + " : ")
    run_label.font.name = 'Arial'
    run_label.font.size = Pt(12)
    run_label.font.bold = True
    run_text = p.add_run(text)
    run_text.font.name = 'Arial'
    run_text.font.size = Pt(12)

doc.add_heading('4.2 Gestion SAV et garanties', level=2)
add_normal_text(
    "Le module SAV s'articule autour de trois composantes :"
)
modules_sav = [
    ("Garanties", "activation automatique a la facturation, suivi des statuts "
     "(active, expiree, annulee) et alertes d'expiration (cf. annexe A3)."),
    ("Tickets SAV", "creation avec type de panne et priorite, workflow complet "
     "(ouvert > en cours > resolu > ferme), couts d'intervention, fil de commentaires "
     "et respect des SLA avec escalade automatique en cas de depassement (cf. annexe A3)."),
    ("Configuration SLA", "interface d'administration permettant de definir les "
     "delais maximaux de prise en charge et de resolution par niveau de priorite "
     "(cf. annexe A6)."),
]
for label, text in modules_sav:
    p = doc.add_paragraph(style='List Bullet')
    run_label = p.add_run(label + " : ")
    run_label.font.name = 'Arial'
    run_label.font.size = Pt(12)
    run_label.font.bold = True
    run_text = p.add_run(text)
    run_text.font.name = 'Arial'
    run_text.font.size = Pt(12)

doc.add_heading('4.3 Tableaux de bord et reporting', level=2)
add_normal_text(
    "Le pilotage de l'activite repose sur des dashboards differencies par role "
    "et quatre rapports specialises. L'administrateur accede a une vue globale "
    "(CA, marges, factures impayees, alertes), le gestionnaire voit les indicateurs "
    "commerciaux et financiers, tandis que le technicien dispose d'un tableau de bord "
    "SAV dedie (ses tickets en cours, tickets traites, temps moyen de resolution, "
    "taux de respect des SLA) avec des graphiques de repartition par statut et priorite :"
)
modules_reporting = [
    ("Dashboard", "7 KPIs filtrables par periode (annee, semestre, trimestre, mois, "
     "personnalisee), graphiques d'evolution du CA et de repartition par categorie, "
     "top 5 clients, et 4 panneaux d'alertes (factures > 30 j, BC en attente, "
     "garanties expirantes, tickets SAV > 48 h) (cf. annexe A4)."),
    ("Rentabilite par produit", "tableau detaille (quantite vendue, CA, cout, marge "
     "brute/nette, IR) avec graphique comparatif en barres horizontales (cf. annexe A5)."),
    ("Rapport financier", "synthese mensuelle avec KPIs et variation N/N-1, graphique "
     "comparatif annuel et rentabilite par client (cf. annexe A5)."),
    ("Suivi des encaissements", "taux de recouvrement, montant impaye, tableau des "
     "factures en retard avec jours de retard et delai moyen par client (cf. annexe A5)."),
    ("Reporting SAV", "KPIs (tickets ouverts, delai moyen, taux de resolution), "
     "taux de pannes par type et couts d'intervention par produit/client (cf. annexe A5)."),
]
for label, text in modules_reporting:
    p = doc.add_paragraph(style='List Bullet')
    run_label = p.add_run(label + " : ")
    run_label.font.name = 'Arial'
    run_label.font.size = Pt(12)
    run_label.font.bold = True
    run_text = p.add_run(text)
    run_text.font.name = 'Arial'
    run_text.font.size = Pt(12)

# Chapitre 5
add_page_break()
doc.add_heading('Chapitre 5 : Difficultes rencontrees et solutions', level=1)

doc.add_heading('5.1 Difficultes techniques', level=2)
add_normal_text(
    "Plusieurs obstacles techniques ont ete rencontres au cours du developpement :"
)
difficultes_tech = [
    ("Compatibilite SQLite / MySQL", "les fonctions TIMESTAMPDIFF et DATEDIFF, "
     "utilisees pour calculer les delais d'intervention, n'existent pas en SQLite. "
     "Solution : remplacement par des expressions basees sur julianday()."),
    ("Envoi d'emails non bloquant", "l'envoi de factures par email ne devait pas "
     "ralentir l'interface utilisateur. Solution : utilisation du systeme de files "
     "d'attente (queues) de Laravel avec dispatch de jobs asynchrones."),
    ("Generation de PDF", "la mise en forme des factures et bons de commande en PDF "
     "via DomPDF a necessite des ajustements (encodage des caracteres, disposition "
     "des tableaux)."),
]
for label, text in difficultes_tech:
    p = doc.add_paragraph(style='List Bullet')
    run_label = p.add_run(label + " : ")
    run_label.font.name = 'Arial'
    run_label.font.size = Pt(12)
    run_label.font.bold = True
    run_text = p.add_run(text)
    run_text.font.name = 'Arial'
    run_text.font.size = Pt(12)

doc.add_heading('5.2 Difficultes fonctionnelles', level=2)
add_normal_text(
    "Sur le plan fonctionnel, plusieurs points ont necessite des iterations :"
)
difficultes_fonc = [
    ("Definition des SLA", "determiner les delais appropriés par niveau de priorite "
     "a necessite plusieurs echanges avec la direction. Une interface d'administration "
     "a ete creee pour rendre ces parametres configurables."),
    ("Calcul fiscal", "l'integration de l'IR a 5,5 % et du net a percevoir dans la "
     "facturation a demande une comprehension precise de la fiscalite locale camerounaise."),
    ("Coherence des workflows", "assurer la coherence des transitions de statuts "
     "entre BC, factures et paiements (ex. : un BC annule ne peut pas generer de facture, "
     "une facture payee ne peut pas etre annulee)."),
]
for label, text in difficultes_fonc:
    p = doc.add_paragraph(style='List Bullet')
    run_label = p.add_run(label + " : ")
    run_label.font.name = 'Arial'
    run_label.font.size = Pt(12)
    run_label.font.bold = True
    run_text = p.add_run(text)
    run_text.font.name = 'Arial'
    run_text.font.size = Pt(12)

doc.add_heading('5.3 Ajustements et iterations', level=2)
add_normal_text(
    "La demarche iterative a permis d'integrer les retours au fil du developpement. "
    "Parmi les ajustements notables :"
)
ajustements = [
    ("Branche de correction", "creation d'une branche Git dediee (feature/bug_fixes) "
     "pour isoler et traiter les anomalies sans bloquer les developpements en cours."),
    ("Filtres de periode", "ajout de filtres par annee, semestre, trimestre et mois "
     "sur le dashboard, a la demande de la direction."),
    ("Ergonomie", "correction des problemes de largeur de pages, sidebar scrollable "
     "pour le menu admin, et validation du format telephone international (+XXXXXXXXXXX)."),
]
for label, text in ajustements:
    p = doc.add_paragraph(style='List Bullet')
    run_label = p.add_run(label + " : ")
    run_label.font.name = 'Arial'
    run_label.font.size = Pt(12)
    run_label.font.bold = True
    run_text = p.add_run(text)
    run_text.font.name = 'Arial'
    run_text.font.size = Pt(12)

# ============================================================
# CONCLUSION
# ============================================================
add_page_break()
doc.add_heading('Conclusion', level=1)
add_empty_lines(1)

doc.add_heading('Synthese', level=2)
add_normal_text(
    "Ce travail visait a repondre a la problematique suivante : en quoi la mise en "
    "place d'un outil integre de gestion du cycle de vente et du SAV contribue-t-elle "
    "a ameliorer le pilotage de la performance operationnelle et la satisfaction client ? "
    "L'application developpee apporte des reponses concretes sur trois plans :"
)
synthese_points = [
    ("Tracabilite", "le cycle de vente est desormais suivi de bout en bout, du "
     "premier contact client jusqu'au paiement final, avec un historique complet."),
    ("Qualite de service", "le suivi des tickets SAV avec SLA configurables et "
     "escalade automatique structure les interventions et mesure objectivement "
     "les delais de resolution."),
    ("Pilotage", "les tableaux de bord interactifs et les rapports de rentabilite "
     "fournissent a la direction des indicateurs fiables et actualises pour la "
     "prise de decision."),
]
for label, text in synthese_points:
    p = doc.add_paragraph(style='List Bullet')
    run_label = p.add_run(label + " : ")
    run_label.font.name = 'Arial'
    run_label.font.size = Pt(12)
    run_label.font.bold = True
    run_text = p.add_run(text)
    run_text.font.name = 'Arial'
    run_text.font.size = Pt(12)

doc.add_heading('Bilan personnel', level=2)
add_normal_text(
    "Ce stage m'a permis d'acquerir des competences a la fois techniques et "
    "manageriales. Sur le plan technique, j'ai approfondi ma maitrise de Laravel, "
    "Vue.js et Inertia.js, la conception de bases de donnees relationnelles et la "
    "generation de documents PDF. Sur le plan fonctionnel, j'ai developpe une "
    "comprehension fine des processus metier (cycle de vente, facturation, SAV) et "
    "de la fiscalite locale. Enfin, la conduite autonome du projet en teletravail "
    "a renforce mes capacites de gestion de projet agile, d'autonomie et de "
    "communication a distance."
)

doc.add_heading('Limites et perspectives', level=2)
add_normal_text(
    "Ce travail presente toutefois certaines limites :"
)
limites = [
    ("Environnement", "l'application n'a pas ete mise en production ; les tests "
     "ont ete realises avec des donnees simulees (seeders)."),
    ("Perimetre", "certains modules (gestion des stocks avancee, notifications push, "
     "application mobile) restent hors perimetre."),
    ("Tests", "les tests automatises restent limites aux tests fonctionnels de base."),
]
for label, text in limites:
    p = doc.add_paragraph(style='List Bullet')
    run_label = p.add_run(label + " : ")
    run_label.font.name = 'Arial'
    run_label.font.size = Pt(12)
    run_label.font.bold = True
    run_text = p.add_run(text)
    run_text.font.name = 'Arial'
    run_text.font.size = Pt(12)
add_normal_text(
    "En termes de perspectives, le deploiement en production sur un serveur avec "
    "MySQL/PostgreSQL constitue la prochaine etape. Des evolutions sont envisagees : "
    "integration d'un module de gestion des stocks, notifications par email/push, "
    "application mobile et connexion a un logiciel de comptabilite externe. La "
    "formation des utilisateurs et la redaction d'une documentation complete "
    "accompagneront cette mise en service."
)

# ============================================================
# BIBLIOGRAPHIE (section liminaire : pas d'en-tete, numerotation romaine)
# ============================================================
sect_biblio = add_section_break()
sect_biblio.header.is_linked_to_previous = False
for p_h in sect_biblio.header.paragraphs:
    p_h.clear()
sect_biblio.footer.is_linked_to_previous = False
for p_f in sect_biblio.footer.paragraphs:
    p_f_el = p_f._element
    p_f_el.getparent().remove(p_f_el)
f_p = sect_biblio.footer.add_paragraph()
f_p.alignment = WD_ALIGN_PARAGRAPH.RIGHT
f_p.paragraph_format.space_before = Pt(2)
f_p.paragraph_format.space_after = Pt(0)
fPr = f_p._element.get_or_add_pPr()
fBdr = OxmlElement('w:pBdr')
tb = OxmlElement('w:top')
tb.set(qn('w:val'), 'single')
tb.set(qn('w:sz'), '4')
tb.set(qn('w:space'), '1')
tb.set(qn('w:color'), 'C0C0C0')
fBdr.append(tb)
fPr.append(fBdr)
_add_page_field(f_p, fmt='roman')
setup_page_numbering(sect_biblio, fmt='roman', start=6)

doc.add_heading('Bibliographie', level=1)
add_empty_lines(1)

# Bibliographie formatee APA avec italiques et DOI
biblio_entries = [
    [
        ("DeLone, W. H. & McLean, E. R. (2003). ", False),
        ("The DeLone and McLean Model of Information Systems Success: A Ten-Year Update", True),
        (". ", False),
        ("Journal of Management Information Systems", True),
        (", 19(4), 9-30. https://doi.org/10.1080/07421222.2003.11045748", False),
    ],
    [
        ("Kaplan, R. S. & Norton, D. P. (1996). ", False),
        ("The Balanced Scorecard: Translating Strategy into Action", True),
        (". Harvard Business Press. ISBN 978-0-87584-651-4", False),
    ],
    [
        ("Laudon, K. C. & Laudon, J. P. (2020). ", False),
        ("Management des systemes d'information", True),
        (" (16e edition). Pearson. ISBN 978-2-3260-0234-0", False),
    ],
    [
        ("Parasuraman, A., Zeithaml, V. A. & Berry, L. L. (1988). ", False),
        ("SERVQUAL: A Multiple-Item Scale for Measuring Consumer Perceptions of Service Quality", True),
        (". ", False),
        ("Journal of Retailing", True),
        (", 64(1), 12-40. https://doi.org/10.1016/S0022-4359(99)80006-5", False),
    ],
    [
        ("Reix, R., Fallery, B., Kalika, M. & Rowe, F. (2016). ", False),
        ("Systemes d'information et management des organisations", True),
        (" (7e edition). Vuibert. ISBN 978-2-3110-4035-3", False),
    ],
]
for entry in biblio_entries:
    p = doc.add_paragraph()
    p.paragraph_format.left_indent = Cm(1)
    p.paragraph_format.first_line_indent = Cm(-1)
    for text, is_italic in entry:
        run = p.add_run(text)
        run.font.name = 'Arial'
        run.font.size = Pt(12)
        run.font.italic = is_italic

add_empty_lines(1)

# ============================================================
# WEBOGRAPHIE
# ============================================================
doc.add_heading('Webographie', level=1)
add_empty_lines(1)

webographie = [
    "Laravel — Documentation officielle. https://laravel.com/docs",
    "Vue.js 3 — Documentation officielle. https://vuejs.org/guide",
    "Inertia.js — Documentation officielle. https://inertiajs.com",
    "Tailwind CSS — Documentation officielle. https://tailwindcss.com/docs",
    "ApexCharts — Documentation officielle. https://apexcharts.com",
    "DomPDF — Documentation officielle. https://github.com/barryvdh/laravel-dompdf",
]

for ref in webographie:
    add_bibliography_entry(ref)

# ============================================================
# ANNEXES
# ============================================================
add_page_break()
doc.add_heading('Annexes', level=1)
add_empty_lines(1)

annexes = [
    ("Annexe A1", "Authentification et navigation", [
        "A1.1 — Page de connexion",
        "A1.2 — Sidebar admin (menu complet)",
        "A1.3 — Sidebar technicien (menu restreint)",
    ]),
    ("Annexe A2", "Gestion des clients", [
        "A2.1 — Liste des clients",
        "A2.2 — Formulaire de creation client",
        "A2.3 — Fiche client detaillee",
    ]),
    ("Annexe A3", "Catalogue produits", [
        "A3.1 — Liste des produits",
        "A3.2 — Formulaire creation produit",
        "A3.3 — Fiche produit",
    ]),
    ("Annexe A4", "Bons de commande", [
        "A4.1 — Liste des bons de commande",
        "A4.2 — Formulaire avec lignes dynamiques",
        "A4.3 — Detail d'un bon de commande",
        "A4.4 — Export PDF d'un bon de commande",
    ]),
    ("Annexe A5", "Facturation", [
        "A5.1 — Liste des factures",
        "A5.2 — Creation de facture",
        "A5.3 — Detail d'une facture",
        "A5.4 — Export PDF d'une facture",
        "A5.5 — Email envoye au client",
    ]),
    ("Annexe A6", "Paiements", [
        "A6.1 — Liste des paiements",
        "A6.2 — Enregistrement d'un paiement",
    ]),
    ("Annexe A7", "Garanties", [
        "A7.1 — Liste des garanties",
        "A7.2 — Detail d'une garantie",
    ]),
    ("Annexe A8", "Tickets SAV", [
        "A8.1 — Liste des tickets SAV",
        "A8.2 — Detail d'un ticket avec commentaires",
        "A8.3 — Creation d'un ticket",
    ]),
    ("Annexe A9", "Tableaux de bord et reporting", [
        "A9.1 — Dashboard principal avec KPIs",
        "A9.2 — Graphiques (evolution CA, categories)",
        "A9.3 — Panneaux d'alertes",
        "A9.4 — Rapport rentabilite par produit",
        "A9.5 — Rapport financier periodique",
        "A9.6 — Suivi des encaissements",
        "A9.7 — Reporting SAV",
    ]),
    ("Annexe A10", "Administration", [
        "A10.1 — Gestion des utilisateurs",
        "A10.2 — Creation d'un utilisateur",
        "A10.3 — Configuration des SLA",
    ]),
    ("Annexe A11", "Analyse des couts", [
        "A11.1 — Tableau recapitulatif des couts",
    ]),
    ("Annexe A12", "Direction", [
        "A12.1 — Synthese direction",
        "A12.2 — Rentabilite par client/categorie",
    ]),
    ("Annexe A13", "Elements techniques", [
        "A13.1 — Schema de la base de donnees (MCD/MLD)",
        "A13.2 — Diagramme d'architecture technique",
        "A13.3 — Diagramme de flux du cycle de vente",
        "A13.4 — Diagramme workflow tickets SAV",
    ]),
    ("Annexe A14", "Pages d'erreur", [
        "A14.1 — Page d'erreur 403",
        "A14.2 — Page d'erreur 404",
    ]),
    ("Annexe A15", "Roadmap du projet", [
        "A15.1 — Roadmap complete (4 phases)",
    ]),
]

for annexe_title, annexe_desc, items in annexes:
    doc.add_heading(f'{annexe_title} : {annexe_desc}', level=2)
    for item in items:
        add_normal_text(item)
        add_placeholder("[Inserer la capture d'ecran ici]")
        add_empty_lines(1)
    add_page_break()

# ============================================================
# TABLE DES MATIERES (tous les titres, niveaux 1 et 2)
# ============================================================
add_page_break()
doc.add_heading('Table des matieres', level=1)
add_empty_lines(1)

tdm_entries = [
    # (titre, page, niveau)  — niveau 1 = gras, niveau 2 = indent
    ("Sommaire", "i", 1),
    ("Remerciements", "ii", 1),
    ("Liste des abreviations", "iii", 1),
    ("Resume", "iv", 1),
    ("Abstract", "v", 1),
    ("Introduction", "1", 1),
    ("    Contexte professionnel", "1", 2),
    ("    Missions confiees", "1", 2),
    ("    Constat et problematique", "2", 2),
    ("    Justification de la problematique", "2", 2),
    ("    Annonce du plan", "2", 2),
    ("Chapitre 1 : Revue de litterature", "4", 1),
    ("    1.1 La digitalisation des processus metier dans les PME", "4", 2),
    ("    1.2 Le management du SAV comme levier de performance", "4", 2),
    ("    1.3 Les indicateurs de pilotage de la performance", "5", 2),
    ("Chapitre 2 : Methodologie", "5", 1),
    ("    2.1 Approche adoptee", "5", 2),
    ("    2.2 Outils et technologies choisis", "6", 2),
    ("    2.3 Recueil des besoins et modelisation", "6", 2),
    ("Chapitre 3 : Conception et architecture", "8", 1),
    ("    3.1 Architecture technique", "8", 2),
    ("    3.2 Modelisation des processus metier", "8", 2),
    ("    3.3 Gestion des roles et securite", "8", 2),
    ("Chapitre 4 : Fonctionnalites developpees", "9", 1),
    ("    4.1 Gestion du cycle de vente", "9", 2),
    ("    4.2 Gestion SAV et garanties", "10", 2),
    ("    4.3 Tableaux de bord et reporting", "10", 2),
    ("Chapitre 5 : Difficultes rencontrees et solutions", "11", 1),
    ("    5.1 Difficultes techniques", "11", 2),
    ("    5.2 Difficultes fonctionnelles", "12", 2),
    ("    5.3 Ajustements et iterations", "12", 2),
    ("Conclusion", "13", 1),
    ("    Synthese", "13", 2),
    ("    Bilan personnel", "13", 2),
    ("    Limites et perspectives", "14", 2),
    ("Bibliographie", "vi", 1),
    ("Webographie", "vii", 1),
    ("Annexes", "viii", 1),
    ("Table des matieres", "", 1),
]

tdm_table = doc.add_table(rows=len(tdm_entries), cols=2)
tdm_table.autofit = True
tbl = tdm_table._tbl
tblPr = tbl.tblPr if tbl.tblPr is not None else OxmlElement('w:tblPr')
tblBorders = OxmlElement('w:tblBorders')
for border_name in ['top', 'left', 'bottom', 'right', 'insideH', 'insideV']:
    b = OxmlElement(f'w:{border_name}')
    b.set(qn('w:val'), 'none')
    b.set(qn('w:sz'), '0')
    b.set(qn('w:space'), '0')
    b.set(qn('w:color'), 'auto')
    tblBorders.append(b)
tblPr.append(tblBorders)

for row_idx, (title, page, level) in enumerate(tdm_entries):
    cell_t = tdm_table.cell(row_idx, 0)
    cell_t.paragraphs[0].clear()
    p_t = cell_t.paragraphs[0]
    p_t.paragraph_format.space_before = Pt(2)
    p_t.paragraph_format.space_after = Pt(2)
    if level == 2:
        p_t.paragraph_format.left_indent = Cm(1)
    run_t = p_t.add_run(title.strip())
    run_t.font.name = 'Arial'
    run_t.font.size = Pt(10)
    run_t.font.bold = (level == 1)
    run_t.font.color.rgb = RGBColor(0, 51, 102) if level == 1 else RGBColor(51, 51, 51)

    cell_p = tdm_table.cell(row_idx, 1)
    cell_p.paragraphs[0].clear()
    p_p = cell_p.paragraphs[0]
    p_p.alignment = WD_ALIGN_PARAGRAPH.RIGHT
    p_p.paragraph_format.space_before = Pt(2)
    p_p.paragraph_format.space_after = Pt(2)
    run_p = p_p.add_run(page)
    run_p.font.name = 'Arial'
    run_p.font.size = Pt(10)
    run_p.font.bold = (level == 1)
    run_p.font.color.rgb = RGBColor(0, 51, 102) if level == 1 else RGBColor(51, 51, 51)

# ============================================================
# SAUVEGARDE
# ============================================================
output_path = os.path.join(os.path.dirname(os.path.dirname(os.path.abspath(__file__))), 'Memoire_M1_ServiceTracking.docx')
doc.save(output_path)
print(f"Document genere : {output_path}")
