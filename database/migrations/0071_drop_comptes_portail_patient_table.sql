-- Revision de vision produit du 10/07/2026 (voir preambule de docs/UI_UX_SPECIFICATIONS.md) :
-- le SGES est une plateforme professionnelle interne, le patient ne possede aucun compte.
-- Le Portail Patient (tache 2.8) est supprime : table d'authentification patient retiree.
-- Exception assumee a la regle "aucune suppression physique" (CLAUDE.md §12) : il s'agit de
-- la suppression structurelle d'une fonctionnalite entiere, pas d'un enregistrement metier.
DROP TABLE IF EXISTS comptes_portail_patient;
