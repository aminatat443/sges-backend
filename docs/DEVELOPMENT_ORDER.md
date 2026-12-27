# Ordre de developpement SGES

## Sequence

1. Audit et documentation.
2. Fondations PostgreSQL: types, tables, contraintes, index, sequences.
3. Migration des donnees et verification d'integrite.
4. Authentification JWT, refresh tokens, revocation et RBAC.
5. API CRUD transversale.
6. Migration des modules metier selon leurs dependances:
   etablissements, utilisateurs, patients, agenda, consultations, hospitalisations,
   urgences, traitements, stock, facturation, examens, documents et notifications.
7. Separation du frontend.
8. Integration API centralisee et gestion des sessions cote navigateur.
9. Tests fonctionnels, securite, responsive et deploiement.

## Dependance prioritaire

- Les modules patient et facturation doivent etre disponibles avant les consultations.
- Les consultations doivent preceder les traitements, ordonnances et examens dependants.
- Les modules hospitalisation et urgence dependent des ressources, chambres et lits.
