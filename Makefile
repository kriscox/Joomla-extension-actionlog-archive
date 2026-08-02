SHELL := /bin/sh

.PHONY: all package clean packages/com_actionlogarchive.zip packages/actionlogarchive.zip

all: package

package: pkg_actionlogarchive.zip

pkg_actionlogarchive.zip: pkg_actionlogarchive.xml packages/com_actionlogarchive.zip packages/actionlogarchive.zip language/en-GB/pkg_actionlogarchive.sys.ini language/nl-BE/pkg_actionlogarchive.sys.ini
	@rm -f pkg_actionlogarchive.zip
	zip -r pkg_actionlogarchive.zip $+

packages/com_actionlogarchive.zip: components/com_actionlogarchive
	$(MAKE) -C components/com_actionlogarchive

packages/actionlogarchive.zip: plugins/actionlogarchive
	$(MAKE) -C plugins/actionlogarchive

clean:
	rm -f pkg_actionlogarchive.zip packages/*.zip
