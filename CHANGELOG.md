# Journal des modifications

Toutes les modifications notables de l'extension Fonds sont consignées ici.

Le format suit [Keep a Changelog](https://keepachangelog.com/fr/1.1.0/) et le projet adhère au [versionnage sémantique](https://semver.org/lang/fr/).

## [1.0.3] - 2026-12-24

### Modifié

- Un transfert et les deux mouvements de solde qu'il entraîne s'enregistrent ensemble, une seule fois. Interrompu, il reste en attente et repart au passage suivant.
- Le solde de l'émetteur est relu au moment du transfert. S'il ne suffit plus, ou si l'un des deux comptes a été supprimé, le transfert est marqué « échoué » et les suivants partent normalement.
- L'historique du solde de l'émetteur et du destinataire porte le numéro du transfert.
- Un client annule son transfert tant qu'il est en attente : le transfert passe à « annulé » et ne part pas. Un transfert terminé, échoué ou déjà annulé garde son état, et un message l'indique.
- Les réglages demandent des montants minimaux et un délai d'au moins 1, un dépôt minimal positif ou nul, et des montants maximaux au moins égaux à leur minimum. Un crédit et un transfert portent toujours sur un montant positif.

## [1.0.2] - 2026-12-24

### Modifié

- L'enregistrement des réglages demande la permission de gérer les extensions, comme la page qui les affiche.

## [1.0.1] - 2026-12-24

### Modifié

- Le paiement d'une facture de crédit remet sa ligne à la livraison de ClientXCMS, celle qu'utilise déjà la tâche planifiée `invoices:delivery`. Le solde est crédité dès le paiement.
- Une ligne de crédit déjà livrée n'est pas livrée de nouveau quand sa facture repasse à l'état « payée ».
- Chaque crédit issu d'une facture figure dans l'historique du solde du client, avec l'identifiant de la facture.

### Après la mise à jour

- Aucune migration, aucun réglage.
- ClientXCMS 2.18 ou supérieur est recommandé.
