SHELL := /bin/bash
COMPOSE ?= docker compose
VULN_PROJECT ?= faro-store-vulnerable
FIXED_PROJECT ?= faro-store-fixed
VULN_PORT ?= 8080
FIXED_PORT ?= 8081

.PHONY: help up up-fixed down down-fixed clean reset reset-fixed logs test test-fixed test-vulnerable exploit

help:
	@echo "Faro Store — commands"
	@echo "  make up             Starts the vulnerable version at http://127.0.0.1:$(VULN_PORT)"
	@echo "  make up-fixed       Starts the patched version at http://127.0.0.1:$(FIXED_PORT)"
	@echo "  make down           Stops both environments (keeps the database)"
	@echo "  make clean          Stops both environments and removes their volumes"
	@echo "  make reset          Resets the vulnerable database with seed data"
	@echo "  make reset-fixed    Resets the patched database with seed data"
	@echo "  make test           Starts both environments and runs functional and security tests"
	@echo "  make logs           Shows the logs of the vulnerable web service"

up:
	APP_PROFILE=vulnerable APP_PORT=$(VULN_PORT) $(COMPOSE) -p $(VULN_PROJECT) up -d --build

up-fixed:
	APP_PROFILE=fixed APP_PORT=$(FIXED_PORT) $(COMPOSE) -p $(FIXED_PROJECT) up -d --build

down:
	-$(COMPOSE) -p $(VULN_PROJECT) down
	-$(COMPOSE) -p $(FIXED_PROJECT) down

down-fixed:
	$(COMPOSE) -p $(FIXED_PROJECT) down

clean:
	-$(COMPOSE) -p $(VULN_PROJECT) down -v
	-$(COMPOSE) -p $(FIXED_PROJECT) down -v

reset:
	$(COMPOSE) -p $(VULN_PROJECT) exec -T web php bin/console.php reset

reset-fixed:
	$(COMPOSE) -p $(FIXED_PROJECT) exec -T web php bin/console.php reset

logs:
	$(COMPOSE) -p $(VULN_PROJECT) logs -f --tail=120 web

test: up up-fixed
	python3 tests/run_tests.py

test-vulnerable:
	FARO_MODES=vulnerable python3 tests/run_tests.py

test-fixed:
	FARO_MODES=fixed python3 tests/run_tests.py

exploit:
	python3 exploits/store_chain.py --base-url http://127.0.0.1:$(VULN_PORT) --cmd id
