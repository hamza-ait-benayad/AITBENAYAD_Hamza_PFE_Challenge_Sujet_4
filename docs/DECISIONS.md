# Décisions de modélisation

## 1 décembre 2026 — Règles de modélisation retenues

- Une nouvelle édition d’un roman appartient à la même œuvre. L’édition porte les informations de publication et l’ISBN éventuel. Chaque exemplaire a son propre code-barres, son état et un site de rattachement.
- Un adhérent peut réserver une œuvre dont les exemplaires se trouvent dans l’autre site. La réservation précise le site de retrait choisi. Un transfert peut y acheminer un exemplaire, et ses dates d’envoi et de réception permettent de suivre le déplacement.
- Le site de retrait maintient l’exemplaire réservé pendant trois jours ouvrés à partir de sa mise à disposition. Le calcul du délai et l’attribution automatique relèvent du niveau 2.
- Une contribution relie une œuvre à une personne et précise son rôle. Une personne peut ainsi contribuer à plusieurs œuvres ou exercer plusieurs rôles.
- Lors de l’import Open Library, une fiche nouvelle peut être complétée manuellement. Pour une fiche existante, le bibliothécaire tranche les divergences avant toute modification et les champs vides de la source ne remplacent jamais des données locales.

## 2 décembre 2026 — Valeurs fixes du niveau 1

Le support d’une œuvre, l’état physique d’un exemplaire, le rôle d’un contributeur et le statut d’une réservation utilisent des énumérations PHP adossées à des chaînes. Les valeurs stockées restent stables lorsque les libellés français évoluent. Les formulaires HTML du back-office utilisent les cas des enums pour construire leurs listes et valider les valeurs reçues.

Les dates existantes permettent de déduire le retour d’un prêt et la réception d’un transfert. L’état physique d’un exemplaire décrit sa condition. Le statut de réservation est une valeur saisie au niveau 1.

## 2 décembre 2026 — Création d’un prêt

Un prêt est actif tant que sa date de retour est vide, même après l’échéance. La durée de la formule est exprimée en jours calendaires. Une formule dont le quota vaut zéro ne permet aucun emprunt. La création est réservée aux exemplaires en bon état, hors prêt actif et hors transfert en cours. La procédure de traitement des exemplaires abîmés ou perdus relève d’une étape ultérieure.

La création verrouille l’exemplaire puis l’adhérent dans une transaction MySQL avant de consulter les prêts actifs. Les champs qui déterminent le prêt et son échéance deviennent non modifiables après création.

## 2 décembre 2026 — Retour d’un prêt

L’action dédiée valide la date, verrouille le prêt dans la transaction et l’enregistre une seule fois. Une deuxième demande conserve la première date. Le prêt clôturé libère une place dans le quota de l’adhérent et l’exemplaire peut être prêté de nouveau s’il remplit les conditions.
