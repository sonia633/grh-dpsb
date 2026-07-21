# 🎓 Analyse Scolaire IA

> Application Python **indépendante** (séparée du système GRH) qui analyse les notes
> d'une école et **prédit la réussite des élèves grâce à un modèle IA**.

## 🧰 Les 4 briques

| Bibliothèque | Rôle dans l'application |
|--------------|-------------------------|
| **NumPy** | Calcule très vite avec les nombres : moyennes, médiane, écart-type, percentiles |
| **Pandas** | Gère le tableau des élèves (comme Excel) : tri, filtres, groupes par classe, CSV |
| **Matplotlib** | Dessine 5 graphiques PNG + un **rapport PDF de 6 pages** (`rapport.pdf`) |
| **scikit-learn** | Le **modèle IA** (forêt aléatoire) qui apprend à prédire la réussite à l'examen |

## 🚀 Installation et lancement

```bash
pip install -r requirements.txt

python app.py          # menu interactif
python app.py --demo   # tout exécuter d'un coup
```

## 📋 Le menu

```
1. Voir le tableau des élèves        (Pandas)
2. Voir les statistiques             (NumPy)
3. Générer les graphiques            (Matplotlib)
4. Entraîner le modèle IA            (scikit-learn)
5. Prédire la réussite d'un élève    (IA)
6. Générer le rapport PDF complet
7. Régénérer de nouvelles données
0. Quitter
```

## 🤖 Comment marche l'IA ?

1. L'application génère **120 élèves** (notes en 5 matières + absences) dans `eleves.csv`
   — vous pouvez ouvrir ce fichier avec **Excel** et modifier les notes.
2. Le modèle **apprend** sur 75 % des élèves : il découvre tout seul le lien entre
   les notes, les absences et la réussite à l'examen.
3. On le **teste** sur les 25 % d'élèves qu'il n'a jamais vus → il affiche sa précision.
4. Vous entrez les notes d'un **nouvel élève** → l'IA donne sa **chance de réussite en %**.

## 📊 Les graphiques générés (dossier `graphiques/`)

1. `1_moyenne_par_matiere.png` — note moyenne par matière
2. `2_repartition_moyennes.png` — histogramme des moyennes (seuil 10/20)
3. `3_reussite_examen.png` — part d'admis / échec
4. `4_absences_vs_moyenne.png` — impact des absences sur la moyenne (avec tendance)
5. `5_importance_criteres_ia.png` — les critères qui comptent le plus pour l'IA

## 📄 Le rapport PDF (`rapport.pdf`)

Le menu 6 (ou `--demo`) assemble un **PDF de 6 pages** :
une page de synthèse (chiffres clés, top 5, précision de l'IA) puis les 5 graphiques —
idéal à imprimer ou à envoyer.

## 📁 Fichiers

```
analyse_scolaire_ia/
├── app.py             # toute l'application (commentée en français)
├── eleves.csv         # les données (créé au premier lancement, modifiable dans Excel)
├── graphiques/        # les PNG générés
├── rapport.pdf        # le bilan complet en PDF (menu 6)
├── requirements.txt   # les bibliothèques à installer
└── README.md
```
