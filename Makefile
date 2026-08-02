SHELL := /bin/sh

VERSION_SCRIPT := ./scripts/version.sh

.PHONY: all package clean release packages/com_actionlogarchive.zip packages/actionlogarchive.zip

all: package

package: pkg_actionlogarchive.zip

pkg_actionlogarchive.zip: pkg_actionlogarchive.xml script.php packages/com_actionlogarchive.zip packages/actionlogarchive.zip language/en-GB/pkg_actionlogarchive.sys.ini language/nl-BE/pkg_actionlogarchive.sys.ini
	@rm -f pkg_actionlogarchive.zip
	zip -r pkg_actionlogarchive.zip $+

packages/com_actionlogarchive.zip: components/com_actionlogarchive
	$(MAKE) -C components/com_actionlogarchive

packages/actionlogarchive.zip: plugins/actionlogarchive
	$(MAKE) -C plugins/actionlogarchive

release:
	@$(VERSION_SCRIPT) ensure-clean
	@new_version=`$(VERSION_SCRIPT) bump patch`; \
	echo "Bumped version to $$new_version"; \
	$(MAKE) pkg_actionlogarchive.zip; \
	git add pkg_actionlogarchive.xml \
		components/com_actionlogarchive/actionlogarchive.xml \
		plugins/actionlogarchive/actionlogarchive.xml \
		actionlogarchive_changelog.xml \
		actionlogarchive_update.xml; \
	git commit -m "Release $$new_version"; \
	git tag "$$new_version"; \
	git push origin HEAD; \
	git push origin "$$new_version"

clean:
	rm -f pkg_actionlogarchive.zip packages/*.zip
