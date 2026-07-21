# ============================================================
#  ANALYSE SCOLAIRE IA
# ------------------------------------------------------------
#  Application independante (rien a voir avec le systeme GRH).
#
#  Elle montre les 3 bibliotheques + un modele IA :
#    - NumPy        -> calcule tres vite avec les nombres
#    - Pandas       -> manipule des tableaux (comme Excel)
#    - Matplotlib   -> dessine des graphiques (PNG) + rapport PDF
#    - Scikit-learn -> modele IA qui predit la reussite a l'examen
#
#  Lancer :  python app.py           (menu interactif)
#            python app.py --demo    (tout executer d'un coup)
# ============================================================

import os
import sys
from datetime import datetime

import numpy as np                    # NumPy  : les nombres
import pandas as pd                   # Pandas : les tableaux
import matplotlib                     # Matplotlib : les graphiques
matplotlib.use("Agg")                 # mode "sans fenetre" : on enregistre en PNG
import matplotlib.pyplot as plt
from matplotlib.backends.backend_pdf import PdfPages   # pour le rapport PDF

from sklearn.ensemble import RandomForestClassifier   # le modele IA
from sklearn.model_selection import train_test_split
from sklearn.metrics import accuracy_score

# Pour bien afficher les accents dans la console Windows
if sys.stdout.encoding and sys.stdout.encoding.lower() not in ("utf-8", "utf8"):
    sys.stdout.reconfigure(encoding="utf-8")

# ------------------------------------------------------------
# Chemins et constantes
# ------------------------------------------------------------
DOSSIER      = os.path.dirname(os.path.abspath(__file__))
FICHIER_CSV  = os.path.join(DOSSIER, "eleves.csv")
DOSSIER_PNG  = os.path.join(DOSSIER, "graphiques")
FICHIER_PDF  = os.path.join(DOSSIER, "rapport.pdf")

MATIERES = ["Maths", "Français", "Physique", "Anglais", "Informatique"]

# Palette de couleurs (validee pour l'accessibilite)
BLEU    = "#2a78d6"   # serie principale
VIOLET  = "#4a3aa7"   # importance IA
ROUGE   = "#e34948"   # ligne de tendance / seuil
VERT_OK = "#0ca30c"   # statut "Admis"
ROUGE_KO = "#d03b3b"  # statut "Echec"
SURFACE = "#fcfcfb"   # fond des graphiques
ENCRE   = "#0b0b0b"   # texte principal
GRIS    = "#52514e"   # texte secondaire
GRILLE  = "#e1e0d9"   # lignes de grille

# Style commun a tous les graphiques
plt.rcParams.update({
    "font.family":      "Segoe UI",
    "figure.facecolor": SURFACE,
    "axes.facecolor":   SURFACE,
    "text.color":       ENCRE,
    "axes.labelcolor":  GRIS,
    "xtick.color":      GRIS,
    "ytick.color":      GRIS,
    "axes.edgecolor":   "#c3c2b7",
    "axes.grid":        True,
    "grid.color":       GRILLE,
    "grid.linewidth":   0.8,
    "axes.spines.top":   False,
    "axes.spines.right": False,
})


def titre(texte):
    """Affiche un titre de section bien visible dans la console."""
    print()
    print("=" * 60)
    print("  " + texte)
    print("=" * 60)


# ============================================================
#  1) LES DONNEES  (NumPy genere, Pandas range dans un tableau)
# ============================================================
def generer_donnees(nb_eleves=120):
    """Cree des donnees d'eleves realistes et les enregistre en CSV.

    NumPy sert ici a generer des milliers de nombres d'un coup
    (niveaux, notes, absences) sans ecrire une seule boucle.
    """
    rng = np.random.default_rng(42)   # generateur aleatoire (graine fixe = reproductible)

    prenoms = ["Ahmed", "Fatima", "Karim", "Soraya", "Omar", "Nadia", "Rachid",
               "Leila", "Yacine", "Amina", "Mehdi", "Sarah", "Bilal", "Imane",
               "Sofiane", "Lina", "Walid", "Meriem", "Adel", "Yasmine"]
    noms = ["Benali", "Mansouri", "Khelil", "Hamidi", "Saidi", "Bouzid",
            "Cherif", "Aouadi", "Ziani", "Brahimi", "Meziane", "Belkacem"]

    # Chaque eleve a un "niveau general" autour de 11/20
    niveau   = rng.normal(11, 3, nb_eleves).clip(4, 18)
    absences = rng.poisson(3, nb_eleves)          # jours d'absence dans l'annee

    donnees = {
        "Nom":      [f"{rng.choice(noms)} {rng.choice(prenoms)}" for _ in range(nb_eleves)],
        "Classe":   rng.choice(["3A", "3B", "4A", "4B"], nb_eleves),
        "Absences": absences,
    }

    # Note par matiere = niveau general + hasard - penalite d'absences
    for matiere in MATIERES:
        notes = niveau + rng.normal(0, 1.8, nb_eleves) - 0.25 * absences
        donnees[matiere] = notes.clip(0, 20).round(2)

    df = pd.DataFrame(donnees)        # <- le tableau Pandas (comme une feuille Excel)

    # Moyenne generale calculee par NumPy sur les 5 colonnes de notes
    df["Moyenne"] = df[MATIERES].mean(axis=1).round(2)

    # Reussite a l'examen final : depend de la moyenne et des absences,
    # avec une part de hasard (comme dans la vraie vie). C'est CETTE
    # colonne que le modele IA va apprendre a predire.
    proba_reussite = 1 / (1 + np.exp(-(0.85 * (df["Moyenne"] - 9.8)
                                       - 0.20 * (df["Absences"] - 3))))
    df["Reussite_Examen"] = np.where(rng.random(nb_eleves) < proba_reussite, "Oui", "Non")

    df.to_csv(FICHIER_CSV, index=False, encoding="utf-8-sig")
    print(f"-> {nb_eleves} élèves générés et enregistrés dans : {FICHIER_CSV}")
    print("   (vous pouvez ouvrir ce fichier avec Excel et modifier les notes !)")
    return df


def charger_donnees():
    """Charge le CSV s'il existe, sinon genere les donnees."""
    if os.path.exists(FICHIER_CSV):
        df = pd.read_csv(FICHIER_CSV, encoding="utf-8-sig")
        print(f"-> Données chargées depuis {FICHIER_CSV} ({len(df)} élèves)")
        return df
    return generer_donnees()


# ============================================================
#  2) PANDAS : le tableau, comme Excel
# ============================================================
def afficher_tableau(df):
    titre("PANDAS — Le tableau des élèves (comme Excel)")

    print("\n--- Les 8 premiers élèves (df.head) ---")
    print(df.head(8).to_string(index=False))

    print("\n--- Résumé automatique des colonnes de notes (df.describe) ---")
    print(df[MATIERES + ["Moyenne"]].describe().round(2).to_string())

    print("\n--- Filtre : les élèves avec une moyenne >= 14 ---")
    bons = df[df["Moyenne"] >= 14].sort_values("Moyenne", ascending=False)
    print(bons[["Nom", "Classe", "Moyenne", "Absences"]].to_string(index=False))

    print("\n--- Moyenne générale par classe (df.groupby) ---")
    par_classe = df.groupby("Classe")["Moyenne"].agg(["count", "mean", "min", "max"]).round(2)
    par_classe.columns = ["Nb élèves", "Moyenne", "Min", "Max"]
    print(par_classe.to_string())


# ============================================================
#  3) NUMPY : les statistiques calculées très vite
# ============================================================
def afficher_statistiques(df):
    titre("NUMPY — Statistiques calculées en une instruction")

    moyennes = df["Moyenne"].to_numpy()   # on passe de Pandas a un tableau NumPy

    print(f"\n  Nombre d'élèves     : {moyennes.size}")
    print(f"  Moyenne de l'école  : {np.mean(moyennes):.2f} / 20")
    print(f"  Médiane             : {np.median(moyennes):.2f} / 20")
    print(f"  Écart-type          : {np.std(moyennes):.2f}  (dispersion des notes)")
    print(f"  Meilleure moyenne   : {np.max(moyennes):.2f} / 20")
    print(f"  Moyenne la plus basse : {np.min(moyennes):.2f} / 20")
    print(f"  25% des élèves sont sous : {np.percentile(moyennes, 25):.2f} / 20")
    print(f"  25% des élèves dépassent : {np.percentile(moyennes, 75):.2f} / 20")

    nb_admis = int(np.sum(moyennes >= 10))    # NumPy compte d'un coup
    print(f"\n  Élèves avec moyenne >= 10 : {nb_admis} / {moyennes.size}"
          f"  ({100 * nb_admis / moyennes.size:.1f} %)")

    print("\n--- Top 5 des élèves ---")
    top5 = df.nlargest(5, "Moyenne")[["Nom", "Classe", "Moyenne"]]
    print(top5.to_string(index=False))


# ============================================================
#  4) MATPLOTLIB : les graphiques
#  Chaque fonction "figure_..." construit UN graphique et le
#  retourne : on peut alors l'enregistrer en PNG ou dans le PDF.
# ============================================================
def figure_moyenne_par_matiere(df):
    fig, ax = plt.subplots(figsize=(8, 5))
    valeurs = df[MATIERES].mean()
    barres = ax.bar(MATIERES, valeurs, color=BLEU, width=0.6)
    ax.bar_label(barres, fmt="%.1f", padding=3, color=GRIS)   # valeur au-dessus de chaque barre
    ax.set_ylim(0, 20)
    ax.set_ylabel("Note moyenne / 20")
    ax.set_title("Note moyenne par matière", color=ENCRE, fontsize=13, pad=12)
    ax.grid(axis="x", visible=False)
    fig.tight_layout()
    return fig


def figure_repartition_moyennes(df):
    fig, ax = plt.subplots(figsize=(8, 5))
    ax.hist(df["Moyenne"], bins=14, color=BLEU, edgecolor=SURFACE, linewidth=1.5)
    ax.axvline(10, color=ROUGE, linestyle="--", linewidth=2)
    ax.text(10.15, ax.get_ylim()[1] * 0.95, "Seuil 10/20", color=ROUGE, va="top")
    ax.set_xlabel("Moyenne générale / 20")
    ax.set_ylabel("Nombre d'élèves")
    ax.set_title("Répartition des moyennes générales", color=ENCRE, fontsize=13, pad=12)
    ax.grid(axis="x", visible=False)
    fig.tight_layout()
    return fig


def figure_reussite_examen(df):
    fig, ax = plt.subplots(figsize=(7, 5))
    comptes = df["Reussite_Examen"].value_counts()
    oui, non = int(comptes.get("Oui", 0)), int(comptes.get("Non", 0))
    ax.pie([oui, non],
           labels=[f"Admis : {oui} élèves", f"Échec : {non} élèves"],
           colors=[VERT_OK, ROUGE_KO],
           autopct="%1.0f%%", pctdistance=0.78,
           wedgeprops={"width": 0.42, "edgecolor": SURFACE, "linewidth": 2},
           textprops={"color": ENCRE})
    ax.set_title("Réussite à l'examen final", color=ENCRE, fontsize=13, pad=12)
    fig.tight_layout()
    return fig


def figure_absences_vs_moyenne(df):
    fig, ax = plt.subplots(figsize=(8, 5))
    ax.scatter(df["Absences"], df["Moyenne"], color=BLEU, s=45, alpha=0.7,
               edgecolors=SURFACE, linewidths=1)
    # Ligne de tendance calculee par NumPy (regression degre 1)
    pente, origine = np.polyfit(df["Absences"], df["Moyenne"], 1)
    x = np.array([df["Absences"].min(), df["Absences"].max()])
    ax.plot(x, pente * x + origine, color=ROUGE, linewidth=2,
            label=f"Tendance : {pente:.2f} point par jour d'absence")
    ax.set_xlabel("Jours d'absence")
    ax.set_ylabel("Moyenne générale / 20")
    ax.set_title("Plus d'absences = moyenne plus basse", color=ENCRE, fontsize=13, pad=12)
    ax.legend(frameon=False)
    fig.tight_layout()
    return fig


def figure_importance_ia(importances):
    fig, ax = plt.subplots(figsize=(8, 5))
    barres = ax.barh(importances.index, importances * 100, color=VIOLET, height=0.55)
    ax.bar_label(barres, fmt="%.1f %%", padding=4, color=GRIS)
    ax.set_xlabel("Importance dans la décision du modèle (%)")
    ax.set_title("IA : quels critères comptent le plus ?", color=ENCRE, fontsize=13, pad=12)
    ax.set_xlim(0, importances.max() * 100 * 1.25)
    ax.grid(axis="y", visible=False)
    fig.tight_layout()
    return fig


def generer_graphiques(df):
    titre("MATPLOTLIB — Génération des graphiques")
    os.makedirs(DOSSIER_PNG, exist_ok=True)

    graphiques = {
        "1_moyenne_par_matiere.png":  figure_moyenne_par_matiere(df),
        "2_repartition_moyennes.png": figure_repartition_moyennes(df),
        "3_reussite_examen.png":      figure_reussite_examen(df),
        "4_absences_vs_moyenne.png":  figure_absences_vs_moyenne(df),
    }
    for nom_fichier, fig in graphiques.items():
        fig.savefig(os.path.join(DOSSIER_PNG, nom_fichier), dpi=150)
        plt.close(fig)

    print(f"\n-> {len(graphiques)} graphiques enregistrés dans : {DOSSIER_PNG}")
    for nom_fichier in graphiques:
        print(f"   - {nom_fichier}")


# ============================================================
#  5) IA (scikit-learn) : predire la reussite a l'examen
# ============================================================
def entrainer_ia(df):
    """Entraine un modele "foret aleatoire" qui apprend, a partir des
    notes et des absences, a predire si l'eleve reussira l'examen."""
    titre("IA — Entraînement du modèle (RandomForest)")

    colonnes = MATIERES + ["Absences"]        # ce que le modele regarde
    X = df[colonnes]                          # les "questions" posees au modele
    y = df["Reussite_Examen"]                 # la "bonne reponse" a apprendre

    # 75% des eleves pour apprendre, 25% gardes de cote pour l'examen du modele
    X_app, X_test, y_app, y_test = train_test_split(
        X, y, test_size=0.25, random_state=42, stratify=y)

    modele = RandomForestClassifier(n_estimators=200, random_state=42)
    modele.fit(X_app, y_app)                  # <- l'apprentissage se passe ici

    precision = accuracy_score(y_test, modele.predict(X_test))
    print(f"\n  Élèves utilisés pour apprendre : {len(X_app)}")
    print(f"  Élèves gardés pour le test     : {len(X_test)}")
    print(f"  Précision du modèle sur le test : {precision * 100:.1f} %")
    print("  (le modèle n'avait jamais vu ces élèves de test)")

    # Quels criteres comptent le plus pour le modele ?
    importances = pd.Series(modele.feature_importances_, index=colonnes).sort_values()
    print("\n--- Importance de chaque critère pour la prédiction ---")
    for nom, val in importances.sort_values(ascending=False).items():
        print(f"  {nom:<13} {'#' * int(val * 50):<20} {val * 100:.1f} %")

    # On garde precision et importances SUR le modele pour le rapport PDF
    modele.precision_test = precision
    modele.importances_series = importances

    # Graphique de l'importance des criteres
    os.makedirs(DOSSIER_PNG, exist_ok=True)
    fig = figure_importance_ia(importances)
    fig.savefig(os.path.join(DOSSIER_PNG, "5_importance_criteres_ia.png"), dpi=150)
    plt.close(fig)
    print(f"\n-> Graphique enregistré : graphiques/5_importance_criteres_ia.png")

    return modele


def predire_eleve(modele, notes=None, absences=None):
    """Predit la reussite d'un NOUVEL eleve avec le modele entraine."""
    titre("IA — Prédiction pour un nouvel élève")

    if notes is None:                          # mode interactif : on demande les notes
        notes = []
        for matiere in MATIERES:
            while True:
                try:
                    note = float(input(f"  Note en {matiere} (0-20) : ").replace(",", "."))
                    if 0 <= note <= 20:
                        notes.append(note)
                        break
                except ValueError:
                    pass
                print("    -> Entrez un nombre entre 0 et 20.")
        while True:
            try:
                absences = int(input("  Jours d'absence : "))
                if absences >= 0:
                    break
            except ValueError:
                pass
            print("    -> Entrez un nombre entier positif.")
    else:                                      # mode demo : notes fournies
        for matiere, note in zip(MATIERES, notes):
            print(f"  Note en {matiere} : {note}")
        print(f"  Jours d'absence : {absences}")

    eleve = pd.DataFrame([notes + [absences]], columns=MATIERES + ["Absences"])
    moyenne = float(np.mean(notes))

    prediction = modele.predict(eleve)[0]
    probas = modele.predict_proba(eleve)[0]
    proba_oui = probas[list(modele.classes_).index("Oui")]

    print(f"\n  Moyenne de l'élève : {moyenne:.2f} / 20")
    print(f"  Chance de réussir l'examen selon l'IA : {proba_oui * 100:.0f} %")
    if prediction == "Oui":
        print("  Verdict de l'IA : ADMIS probable — continuez comme ça !")
    else:
        print("  Verdict de l'IA : ÉCHEC probable — soutien scolaire recommandé.")


# ============================================================
#  6) RAPPORT PDF : tout le bilan dans un seul fichier
# ============================================================
def generer_rapport_pdf(df, modele):
    """Assemble un rapport PDF complet : page de synthese + les 5
    graphiques. Matplotlib sait ecrire directement en PDF (PdfPages)."""
    titre("RAPPORT PDF — Génération du bilan complet")

    moyennes = df["Moyenne"].to_numpy()
    nb_admis_examen = int((df["Reussite_Examen"] == "Oui").sum())

    with PdfPages(FICHIER_PDF) as pdf:

        # ---- Page 1 : page de synthese (texte) ----
        fig = plt.figure(figsize=(11.69, 8.27))       # format A4 paysage
        fig.patch.set_facecolor(SURFACE)

        fig.text(0.5, 0.88, "Rapport d'analyse scolaire",
                 ha="center", fontsize=26, fontweight="bold", color=ENCRE)
        fig.text(0.5, 0.82, "NumPy  ·  Pandas  ·  Matplotlib  ·  Modèle IA (scikit-learn)",
                 ha="center", fontsize=12, color=GRIS)
        fig.text(0.5, 0.78, f"Généré le {datetime.now():%d/%m/%Y à %H:%M}",
                 ha="center", fontsize=10, color=GRIS)

        # Colonne de gauche : les chiffres cles
        stats = [
            ("Nombre d'élèves",          f"{moyennes.size}"),
            ("Moyenne de l'école",       f"{np.mean(moyennes):.2f} / 20"),
            ("Médiane",                  f"{np.median(moyennes):.2f} / 20"),
            ("Écart-type",               f"{np.std(moyennes):.2f}"),
            ("Moyenne >= 10",            f"{int(np.sum(moyennes >= 10))} élèves"),
            ("Admis à l'examen final",   f"{nb_admis_examen} / {len(df)}"),
            ("Précision du modèle IA",   f"{modele.precision_test * 100:.1f} %"),
        ]
        fig.text(0.10, 0.66, "Chiffres clés", fontsize=15, fontweight="bold", color=ENCRE)
        for i, (libelle, valeur) in enumerate(stats):
            y = 0.60 - i * 0.055
            fig.text(0.10, y, libelle, fontsize=11, color=GRIS)
            fig.text(0.38, y, valeur, fontsize=11, fontweight="bold", color=ENCRE)

        # Colonne de droite : top 5 des eleves
        fig.text(0.58, 0.66, "Top 5 des élèves", fontsize=15, fontweight="bold", color=ENCRE)
        top5 = df.nlargest(5, "Moyenne")
        for i, (_, eleve) in enumerate(top5.iterrows()):
            y = 0.60 - i * 0.055
            fig.text(0.58, y, f"{i + 1}. {eleve['Nom']}  ({eleve['Classe']})",
                     fontsize=11, color=GRIS)
            fig.text(0.87, y, f"{eleve['Moyenne']:.2f}", fontsize=11,
                     fontweight="bold", color=ENCRE)

        fig.text(0.5, 0.06, "Rapport généré automatiquement par app.py — Analyse Scolaire IA",
                 ha="center", fontsize=9, color=GRIS)
        pdf.savefig(fig)
        plt.close(fig)

        # ---- Pages suivantes : un graphique par page ----
        for construire_figure in [figure_moyenne_par_matiere,
                                  figure_repartition_moyennes,
                                  figure_reussite_examen,
                                  figure_absences_vs_moyenne]:
            fig = construire_figure(df)
            pdf.savefig(fig)
            plt.close(fig)

        # ---- Derniere page : importance des criteres pour l'IA ----
        fig = figure_importance_ia(modele.importances_series)
        pdf.savefig(fig)
        plt.close(fig)

    print(f"\n-> Rapport PDF de 6 pages enregistré : {FICHIER_PDF}")


# ============================================================
#  MENU PRINCIPAL
# ============================================================
def menu():
    df = charger_donnees()
    modele = None

    while True:
        print("\n" + "-" * 60)
        print("  ANALYSE SCOLAIRE IA — Menu")
        print("-" * 60)
        print("  1. Voir le tableau des élèves        (Pandas)")
        print("  2. Voir les statistiques             (NumPy)")
        print("  3. Générer les graphiques            (Matplotlib)")
        print("  4. Entraîner le modèle IA            (scikit-learn)")
        print("  5. Prédire la réussite d'un élève    (IA)")
        print("  6. Générer le rapport PDF complet")
        print("  7. Régénérer de nouvelles données")
        print("  0. Quitter")
        try:
            choix = input("\n  Votre choix : ").strip()
        except EOFError:
            break

        if choix == "1":
            afficher_tableau(df)
        elif choix == "2":
            afficher_statistiques(df)
        elif choix == "3":
            generer_graphiques(df)
        elif choix == "4":
            modele = entrainer_ia(df)
        elif choix == "5":
            if modele is None:
                print("\n  -> Entraînez d'abord le modèle (choix 4).")
            else:
                predire_eleve(modele)
        elif choix == "6":
            if modele is None:                # le rapport a besoin du modele :
                modele = entrainer_ia(df)     # on l'entraine automatiquement
            generer_rapport_pdf(df, modele)
        elif choix == "7":
            df = generer_donnees()
            modele = None
        elif choix == "0":
            print("\n  Au revoir !")
            break
        else:
            print("  -> Choix invalide.")


def demo():
    """Execute toute l'application d'un coup (sans menu)."""
    df = charger_donnees()
    afficher_tableau(df)
    afficher_statistiques(df)
    generer_graphiques(df)
    modele = entrainer_ia(df)
    # Exemple 1 : bon eleve, peu absent
    predire_eleve(modele, notes=[15, 14, 13.5, 16, 15], absences=1)
    # Exemple 2 : eleve en difficulte, souvent absent
    predire_eleve(modele, notes=[8, 7.5, 9, 6, 8.5], absences=9)
    # Et pour finir : le rapport PDF complet
    generer_rapport_pdf(df, modele)


if __name__ == "__main__":
    if "--demo" in sys.argv:
        demo()
    else:
        menu()
