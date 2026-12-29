.PHONY: help
.DEFAULT_GOAL := help

help: ## Affiche cette aide
	@grep -E '^[a-zA-Z_-]+:.*?## .*$$' $(MAKEFILE_LIST) | sort | awk 'BEGIN {FS = ":.*?## "}; {printf "\033[36m%-30s\033[0m %s\n", $$1, $$2}'

##
## Qualité de code
##---------------------------------------------------------------------------

phpcs: ## Vérifie le code avec PHP CodeSniffer
	vendor/bin/phpcs

phpcs-fix:: ## Corrige automatiquement les erreurs de style
	vendor/bin/phpcbf

phpstan: ## Analyse statique avec PHPStan
	vendor/bin/phpstan analyse

lint: ## Valide la config YAML (contre config/schema.json), les templates Twig, les expressions et le conteneur
	php bin/console lint:yaml config --parse-tags
	php bin/console lint:twig templates
	php bin/console lint:expressions
	php bin/console lint:container

qa: phpcs phpstan lint ## Lance tous les outils de qualité (phpcs + phpstan + lint)

##
## Projet
##---------------------------------------------------------------------------

install: ## Installe les dépendances
	composer install

update: ## Met à jour les dépendances
	composer update

cache-clear: ## Vide le cache
	php bin/console cache:clear

cache-warmup: ## Préchauffe le cache
	php bin/console cache:warmup

##
## Base de données
##---------------------------------------------------------------------------

db-create: ## Crée la base de données
	php bin/console doctrine:database:create --if-not-exists

db-drop: ## Supprime la base de données
	php bin/console doctrine:database:drop --force --if-exists

db-migrate: ## Exécute les migrations
	php bin/console doctrine:migrations:migrate --no-interaction

db-diff: ## Génère une migration à partir des changements d'entités
	php bin/console doctrine:migrations:diff

db-rollback: ## Annule la dernière migration
	php bin/console doctrine:migrations:migrate prev --no-interaction

db-fixtures: ## Charge les fixtures
	php bin/console doctrine:fixtures:load --no-interaction

db-reset: db-drop db-create db-migrate db-fixtures ## Réinitialise complètement la base de données

db-test: ## Recrée la base de données de test (suffixe _test) avec les fixtures
	php bin/console doctrine:database:drop --force --if-exists --env=test
	php bin/console doctrine:database:create --env=test
	php bin/console doctrine:migrations:migrate --no-interaction --env=test
	php bin/console doctrine:schema:validate --env=test
	php bin/console doctrine:fixtures:load --no-interaction --env=test

##
## Tests
##---------------------------------------------------------------------------

test: ## Lance les tests
	php bin/phpunit

test-coverage: ## Lance les tests avec couverture de code
	XDEBUG_MODE=coverage php bin/phpunit --coverage-html var/coverage


##
## Assets
##---------------------------------------------------------------------------

assets-install: ## Installe les assets dans le répertoire public
	php bin/console assets:install

assets-compile: ## Compile les assets dans le répertoire public
	php bin/console asset-map:compile


##
## Messenger
##---------------------------------------------------------------------------

worker: ## Lance le worker Messenger (tâches planifiées)
	php bin/console messenger:consume scheduler_default -vv

##
## Serveur de développement
##---------------------------------------------------------------------------

serve: ## Démarre le serveur Symfony
	symfony server:start -d

serve-stop: ## Arrête le serveur Symfony
	symfony server:stop

serve-log: ## Affiche les logs du serveur
	symfony server:log
