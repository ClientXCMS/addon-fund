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
- Créditer son compte, transférer des fonds et annuler un transfert demandent un client connecté.
- Une demande de transfert reçoit la même réponse quelle que soit l'adresse saisie, et figure dans l'historique du client avec cette adresse. À l'échéance, elle passe à « échoué » sans mouvement de solde si aucun compte ne correspond.
- Quand les transferts entre comptes sont coupés dans les réglages, une nouvelle demande est refusée. Les transferts déjà en attente vont à leur terme.
- L'équipe annule un transfert en attente depuis la liste des transferts, avec la permission de gérer les extensions. L'annulation figure au journal des actions.
- La page des réglages s'enregistre, que les transferts entre comptes soient autorisés ou coupés, et la case montre le choix enregistré.
- Dans la liste des transferts, le nom du destinataire ouvre sa propre fiche.
- Le dépôt minimum demandé avant un transfert compte les crédits payés. Une facture de crédit en attente, annulée ou remboursée n'y entre pas.
- Ce dépôt minimum compte l'argent réellement versé : la part d'une facture de crédit réglée avec le solde du compte n'y entre pas.
- Un transfert refusé en donne la raison. Si la demande ne peut pas être enregistrée, le client est invité à réessayer et le détail est consigné dans le journal de l'application.
- Des demandes de transfert envoyées en même temps par un client sont traitées l'une après l'autre : la première est enregistrée, la suivante vers la même adresse est refusée tant que la première est en attente. Le solde est relu à chaque demande.
- Un crédit se paie avec un moyen de paiement actif, autre que le solde. Avec ClientXCMS 2.18 ou plus récent, le formulaire propose ceux qui acceptent la monnaie du client. Sans aucun moyen de paiement, un message remplace le formulaire.
- La facture d'un crédit s'enregistre avec sa ligne, ou pas du tout.
- L'achat de crédit accepte 6 demandes par minute et par client.

### Après la mise à jour

- La colonne `recipient_email` s'ajoute à la table `funds_transfers`. ClientXCMS 2.18 joue cette migration à la mise à jour de l'extension ; sur une version antérieure, lancez `php artisan migrate`. Tant que la colonne manque, une demande vers une adresse sans compte reçoit la même réponse, mais ne figure pas dans l'historique.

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
